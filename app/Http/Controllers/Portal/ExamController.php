<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\CbtExam;
use App\Models\CbtExamAnswer;
use App\Models\CbtExamAttempt;
use App\Models\CbtQuestion;
use App\Models\CbtQuestionOption;
use App\Models\StudentAcademic;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();
        $isStudent = (int) $user->usergroup_id === User::STUDENT_USERGROUP_ID;

        $query = CbtExam::with([
            'subject',
            'blueprint',
            'standardLink.standard',
            'standardLink.section',
            'attempts' => fn ($q) => $isStudent ? $q->where('student_id', $user->id)->latest('id') : $q->latest('id'),
        ])
            ->withCount('questions')
            ->where(function ($q) use ($isStudent, $user) {
                $q->where('is_published', true);
                if ($isStudent) {
                    $q->orWhereHas('attempts', fn ($a) => $a->where('student_id', $user->id));
                }
            })
            ->orderByDesc('id');

        if ($isStudent) {
            $classId = StudentAcademic::where('school_id', $schoolId)
                ->where('user_id', $user->id)
                ->latest('id')
                ->value('standardLink_id');

            if ($classId) {
                $query->where('standard_link_id', $classId);
            }
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }

        $exams = $query->paginate(12)->withQueryString();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        return view('portal.exams.index', compact('exams', 'subjects', 'isStudent'));
    }

    public function show(int $id): View
    {
        $exam = CbtExam::with(['subject', 'blueprint', 'teacher.userprofile', 'standardLink.standard', 'standardLink.section'])
            ->withCount('questions')
            ->findOrFail($id);

        $this->authorizeExamAccess($exam);

        $user = Auth::user();
        $attempts = CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->orderByDesc('attempt_number')
            ->get();

        $activeAttempt = $attempts->firstWhere('status', 'in_progress');

        return view('portal.exams.show', compact('exam', 'attempts', 'activeAttempt'));
    }

    public function start(int $id): RedirectResponse
    {
        $exam = CbtExam::withCount('questions')->findOrFail($id);
        $this->authorizeExamAccess($exam);

        if (! $exam->isAvailableNow() || $exam->questions_count === 0) {
            return back()->with('error', __('portal.no_data'));
        }

        $user = Auth::user();

        $existingInProgress = CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->where('status', 'in_progress')
            ->first();

        if ($existingInProgress) {
            if ($existingInProgress->isExpired()) {
                $this->finalizeAttempt($existingInProgress);

                return redirect()->route('lms.attempts.result', $existingInProgress->id)
                    ->with('info', __('portal.exam_expired'));
            }

            return redirect()->route('lms.attempts.take', $existingInProgress->id);
        }

        $attemptCount = CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->count();

        if ($attemptCount >= $exam->max_attempts) {
            return back()->with('error', __('portal.max_attempts_reached'));
        }

        $now = now();
        $expiresAt = $now->copy()->addMinutes((int) $exam->duration_minutes);
        if ($exam->ends_at && $expiresAt->gt($exam->ends_at)) {
            $expiresAt = $exam->ends_at->copy();
        }

        $attempt = CbtExamAttempt::create([
            'school_id' => $this->tenant->id(),
            'cbt_exam_id' => $exam->id,
            'student_id' => $user->id,
            'attempt_number' => $attemptCount + 1,
            'status' => 'in_progress',
            'started_at' => $now,
            'expires_at' => $expiresAt,
            'submission_token' => Str::random(40),
        ]);

        return redirect()->route('lms.attempts.take', $attempt->id);
    }

    public function take(int $attemptId): View|RedirectResponse
    {
        $attempt = CbtExamAttempt::with(['exam.subject', 'exam.questions.options', 'answers'])
            ->findOrFail($attemptId);

        $this->authorizeAttemptOwner($attempt);

        if ($attempt->status !== 'in_progress') {
            return redirect()->route('lms.attempts.result', $attempt->id);
        }

        if ($attempt->isExpired()) {
            $this->finalizeAttempt($attempt);

            return redirect()->route('lms.attempts.result', $attempt->id)
                ->with('info', __('portal.exam_expired'));
        }

        $questions = $attempt->exam->questions;

        if ($attempt->exam->shuffle_questions) {
            $questions = $questions->sortBy(fn ($q) => crc32($attempt->id.'-q-'.$q->id))->values();
        }
        if ($attempt->exam->shuffle_options) {
            $questions->each(function ($q) use ($attempt) {
                if ($q->question_type === 'multiple_choice') {
                    $q->setRelation('options', $q->options->sortBy(fn ($o) => crc32($attempt->id.'-o-'.$o->id))->values());
                }
            });
        }

        $savedAnswers = $attempt->answers->keyBy('question_id');
        $remainingSeconds = $attempt->remainingSeconds();

        return view('portal.exams.take', compact('attempt', 'questions', 'savedAnswers', 'remainingSeconds'));
    }

    public function questionImage(int $questionId)
    {
        $question = CbtQuestion::with('exam')->findOrFail($questionId);
        $this->authorizeExamAccess($question->exam);

        if (! $question->image_path || ! Storage::disk('local')->exists($question->image_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($question->image_path));
    }

    public function saveAnswer(Request $request, int $attemptId): JsonResponse
    {
        $attempt = CbtExamAttempt::findOrFail($attemptId);
        $this->authorizeAttemptOwner($attempt);

        if ($attempt->status !== 'in_progress') {
            return response()->json(['status' => 'already_submitted'], 409);
        }

        if ($attempt->isExpired()) {
            $this->finalizeAttempt($attempt);

            return response()->json([
                'status' => 'expired',
                'redirect' => route('lms.attempts.result', $attempt->id),
            ], 410);
        }

        $validated = $request->validate([
            'question_id' => ['required', 'integer'],
            'selected_option_id' => ['nullable', 'integer'],
            'essay_answer' => ['nullable', 'string', 'max:10000'],
        ]);

        $question = CbtQuestion::where('cbt_exam_id', $attempt->cbt_exam_id)
            ->where('id', $validated['question_id'])
            ->firstOrFail();

        $selectedOptionId = null;
        if (! empty($validated['selected_option_id'])) {
            $option = CbtQuestionOption::where('cbt_question_id', $question->id)
                ->where('id', $validated['selected_option_id'])
                ->firstOrFail();
            $selectedOptionId = $option->id;
        }

        CbtExamAnswer::updateOrCreate(
            [
                'attempt_id' => $attempt->id,
                'question_id' => $question->id,
            ],
            [
                'school_id' => $attempt->school_id,
                'selected_option_id' => $selectedOptionId,
                'essay_answer' => $validated['essay_answer'] ?? null,
            ]
        );

        return response()->json([
            'status' => 'saved',
            'remaining_seconds' => $attempt->remainingSeconds(),
        ]);
    }

    public function submit(Request $request, int $attemptId): RedirectResponse
    {
        $attempt = CbtExamAttempt::findOrFail($attemptId);
        $this->authorizeAttemptOwner($attempt);

        // Save any final form answers sent with submit POST
        $answersPayload = $request->input('answers', []);
        if (is_array($answersPayload) && $attempt->status === 'in_progress') {
            foreach ($answersPayload as $questionId => $value) {
                $question = CbtQuestion::where('cbt_exam_id', $attempt->cbt_exam_id)
                    ->where('id', (int) $questionId)
                    ->first();

                if (! $question) {
                    continue;
                }

                if ($question->question_type === 'multiple_choice' && is_numeric($value)) {
                    $optionExists = CbtQuestionOption::where('cbt_question_id', $question->id)
                        ->where('id', (int) $value)
                        ->exists();

                    if ($optionExists) {
                        CbtExamAnswer::updateOrCreate(
                            ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                            ['school_id' => $attempt->school_id, 'selected_option_id' => (int) $value]
                        );
                    }
                } elseif ($question->question_type === 'essay' && is_string($value)) {
                    CbtExamAnswer::updateOrCreate(
                        ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                        ['school_id' => $attempt->school_id, 'essay_answer' => $value]
                    );
                }
            }
        }

        $this->finalizeAttempt($attempt);

        return redirect()->route('lms.attempts.result', $attempt->id)
            ->with('success', __('portal.exam_submitted'));
    }

    public function result(int $attemptId): View
    {
        $attempt = CbtExamAttempt::with([
            'exam.subject',
            'exam.questions.options',
            'answers.selectedOption',
        ])->findOrFail($attemptId);

        $this->authorizeAttemptOwner($attempt, allowStaff: true);

        if ($attempt->status === 'in_progress') {
            abort(403, 'Attempt belum dikumpulkan.');
        }

        $answersByQuestion = $attempt->answers->keyBy('question_id');
        $isStaff = in_array((int) Auth::user()->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
            User::TEACHER_USERGROUP_ID,
        ], true);
        $canViewAnswers = $isStaff || (bool) $attempt->exam->show_result_immediately;

        return view('portal.exams.result', compact('attempt', 'answersByQuestion', 'canViewAnswers'));
    }

    private function finalizeAttempt(CbtExamAttempt $attempt): void
    {
        DB::transaction(function () use ($attempt) {
            $locked = CbtExamAttempt::where('id', $attempt->id)->lockForUpdate()->firstOrFail();

            // Idempotency guard: prevent duplicate grading/submission
            if ($locked->status !== 'in_progress') {
                return;
            }

            $exam = CbtExam::with(['questions.options'])->findOrFail($locked->cbt_exam_id);
            $answers = CbtExamAnswer::where('attempt_id', $locked->id)->get()->keyBy('question_id');

            $totalPoints = 0.0;
            $earnedPoints = 0.0;
            $hasEssay = false;

            foreach ($exam->questions as $question) {
                $totalPoints += (float) $question->points;
                $answer = $answers->get($question->id);

                if ($question->question_type === 'multiple_choice') {
                    $correctOption = $question->options->firstWhere('is_correct', true);
                    $isCorrect = $answer && $correctOption && (int) $answer->selected_option_id === (int) $correctOption->id;
                    $awarded = $isCorrect ? (float) $question->points : 0.0;
                    $earnedPoints += $awarded;

                    if ($answer) {
                        $answer->update([
                            'is_correct' => $isCorrect,
                            'points_awarded' => $awarded,
                        ]);
                    }
                } else {
                    $hasEssay = true;
                    if (! $answer) {
                        CbtExamAnswer::create([
                            'school_id' => $locked->school_id,
                            'attempt_id' => $locked->id,
                            'question_id' => $question->id,
                            'essay_answer' => null,
                            'is_correct' => null,
                            'points_awarded' => 0,
                        ]);
                    }
                }
            }

            $score = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0.0;

            $locked->update([
                'status' => $hasEssay ? 'submitted' : 'graded',
                'submitted_at' => now(),
                'total_points' => $totalPoints,
                'earned_points' => $earnedPoints,
                'score' => $score,
            ]);

            // Only auto-sync to StudentGrade immediately when there are NO essay questions waiting for teacher review
            if (! $hasEssay) {
                $existingGrade = StudentGrade::where('school_id', $locked->school_id)
                    ->where('student_id', $locked->student_id)
                    ->where('cbt_exam_id', $exam->id)
                    ->first();

                if (! $existingGrade || $score >= (float) $existingGrade->score) {
                    StudentGrade::updateOrCreate(
                        [
                            'school_id' => $locked->school_id,
                            'student_id' => $locked->student_id,
                            'cbt_exam_id' => $exam->id,
                        ],
                        [
                            'academic_year_id' => $exam->academic_year_id,
                            'semester_id' => $exam->semester_id,
                            'standard_link_id' => $exam->standard_link_id,
                            'subject_id' => $exam->subject_id,
                            'category' => $exam->type === 'practice' ? 'latihan' : $exam->type,
                            'title' => $exam->title,
                            'score' => $score,
                            'max_score' => 100,
                            'predicate' => StudentGrade::computePredicate($score),
                            'graded_by' => $exam->teacher_id,
                            'graded_at' => now(),
                        ]
                    );
                }
            }
        });
    }

    private function authorizeExamAccess(CbtExam $exam): void
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();

        if ((int) $exam->school_id !== $schoolId) {
            abort(404);
        }

        if ((int) $user->usergroup_id === User::STUDENT_USERGROUP_ID) {
            $classId = StudentAcademic::where('school_id', $schoolId)
                ->where('user_id', $user->id)
                ->latest('id')
                ->value('standardLink_id');

            if ($classId && (int) $exam->standard_link_id !== (int) $classId) {
                abort(403);
            }
        }
    }

    private function authorizeAttemptOwner(CbtExamAttempt $attempt, bool $allowStaff = false): void
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();

        if ((int) $attempt->school_id !== $schoolId) {
            abort(404);
        }

        if ((int) $attempt->student_id === (int) $user->id) {
            return;
        }

        if ($allowStaff && in_array((int) $user->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
            User::TEACHER_USERGROUP_ID,
        ], true)) {
            return;
        }

        abort(403);
    }
}
