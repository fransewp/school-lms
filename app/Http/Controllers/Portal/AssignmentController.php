<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\StudentAcademic;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    // ==================== STUDENT VIEWS ====================

    public function index(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();
        $isStudent = (int) $user->usergroup_id === User::STUDENT_USERGROUP_ID;

        $query = LmsAssignment::with([
            'subject',
            'teacher.userprofile',
            'standardLink.standard',
            'standardLink.section',
            'submissions' => fn ($q) => $isStudent ? $q->where('student_id', $user->id) : $q,
        ])
            ->where(function ($q) use ($isStudent, $user) {
                $q->where('is_published', true);
                if ($isStudent) {
                    $q->orWhereHas('submissions', fn ($s) => $s->where('student_id', $user->id));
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

        $assignments = $query->paginate(12)->withQueryString();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        return view('portal.assignments.index', compact('assignments', 'subjects', 'isStudent'));
    }

    public function show(int $id): View
    {
        $assignment = LmsAssignment::with(['subject', 'teacher.userprofile', 'standardLink.standard', 'standardLink.section'])
            ->findOrFail($id);

        $this->authorizeStudentOrStaff($assignment);

        $submission = LmsAssignmentSubmission::where('lms_assignment_id', $assignment->id)
            ->where('student_id', Auth::id())
            ->first();

        return view('portal.assignments.show', compact('assignment', 'submission'));
    }

    public function submit(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        if ((int) $user->usergroup_id !== User::STUDENT_USERGROUP_ID) {
            abort(403, 'Hanya siswa yang dapat mengumpulkan tugas.');
        }

        $assignment = LmsAssignment::findOrFail($id);
        $this->authorizeStudentOrStaff($assignment);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
            'submission_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp,zip', 'max:10240'],
        ]);

        if (empty($validated['notes']) && ! $request->hasFile('submission_file')) {
            return back()->withErrors(['submission_file' => 'Lampirkan file/foto jawaban atau tulis catatan jawaban Anda.']);
        }

        $existing = LmsAssignmentSubmission::where('lms_assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        $fileData = [];
        if ($request->hasFile('submission_file')) {
            if ($existing?->file_path) {
                Storage::disk('local')->delete($existing->file_path);
            }
            $file = $request->file('submission_file');
            $path = $file->store("schools/{$assignment->school_id}/submissions", 'local');
            $fileData = [
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_mime' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ];
        }

        $isLate = $assignment->due_at !== null && now()->gt($assignment->due_at);

        LmsAssignmentSubmission::updateOrCreate(
            [
                'lms_assignment_id' => $assignment->id,
                'student_id' => $user->id,
            ],
            array_merge([
                'school_id' => $assignment->school_id,
                'notes' => $validated['notes'] ?? null,
                'submitted_at' => now(),
                'is_late' => $isLate,
            ], $fileData)
        );

        return back()->with('success', $isLate
            ? 'Tugas berhasil dikumpulkan (tercatat terlambat melewati batas waktu).'
            : 'Tugas berhasil dikumpulkan!');
    }

    public function downloadAttachment(int $id)
    {
        $assignment = LmsAssignment::findOrFail($id);
        $this->authorizeStudentOrStaff($assignment);

        if (! $assignment->attachment_path || ! Storage::disk('local')->exists($assignment->attachment_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($assignment->attachment_path, $assignment->attachment_name ?: 'lampiran-tugas');
    }

    public function downloadSubmission(int $submissionId)
    {
        $submission = LmsAssignmentSubmission::with('assignment')->findOrFail($submissionId);
        $user = Auth::user();
        $isStaff = in_array((int) $user->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
            User::TEACHER_USERGROUP_ID,
        ], true);

        if ((int) $submission->school_id !== $this->tenant->id()) {
            abort(404);
        }

        if (! $isStaff && (int) $submission->student_id !== (int) $user->id) {
            abort(403);
        }

        if ($isStaff && (int) $user->usergroup_id === User::TEACHER_USERGROUP_ID) {
            $this->assertTeacherCanManage((int) $submission->assignment->standard_link_id, (int) $submission->assignment->subject_id);
        }

        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($submission->file_path, $submission->file_name ?: 'jawaban-siswa');
    }

    // ==================== TEACHER MANAGEMENT ====================

    public function store(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,webp', 'max:10240'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignmentKey($validated['assignment_key']);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = $file->store("schools/{$schoolId}/assignments", 'local');
            $attachmentName = $file->getClientOriginalName();
        }

        LmsAssignment::create([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYear->id,
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_id' => Auth::id(),
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'due_at' => $validated['due_at'] ?? null,
            'max_score' => (float) ($validated['max_score'] ?? 100),
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : true,
        ]);

        return redirect()->route('lms.teacher.index', ['tab' => 'assignments'])
            ->with('success', 'Tugas / PR baru berhasil dibuat.');
    }

    public function togglePublish(int $id): RedirectResponse
    {
        $this->ensureStaff();

        $assignment = LmsAssignment::findOrFail($id);
        $this->assertTeacherCanManage((int) $assignment->standard_link_id, (int) $assignment->subject_id);

        $next = ! $assignment->is_published;
        $assignment->update(['is_published' => $next]);

        return back()->with('success', $next ? 'Tugas dipublikasikan ke siswa.' : 'Tugas diubah ke Draft.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->ensureStaff();

        $assignment = LmsAssignment::findOrFail($id);
        $this->assertTeacherCanManage((int) $assignment->standard_link_id, (int) $assignment->subject_id);

        if ($assignment->attachment_path) {
            Storage::disk('local')->delete($assignment->attachment_path);
        }
        $assignment->delete();

        return redirect()->route('lms.teacher.index', ['tab' => 'assignments'])
            ->with('success', 'Tugas berhasil dihapus.');
    }

    public function submissions(int $id): View
    {
        $this->ensureStaff();

        $schoolId = $this->tenant->id();
        $assignment = LmsAssignment::with(['subject', 'standardLink.standard', 'standardLink.section'])
            ->findOrFail($id);

        $this->assertTeacherCanManage((int) $assignment->standard_link_id, (int) $assignment->subject_id);

        $submissions = LmsAssignmentSubmission::where('lms_assignment_id', $assignment->id)
            ->with('student.userprofile')
            ->orderByDesc('submitted_at')
            ->get();

        $classStudentIds = StudentAcademic::where('school_id', $schoolId)
            ->where('standardLink_id', $assignment->standard_link_id)
            ->pluck('user_id')
            ->unique()
            ->all();

        $submittedIds = $submissions->pluck('student_id')->unique()->all();
        $missingIds = array_values(array_diff($classStudentIds, $submittedIds));

        $missingStudents = User::where('school_id', $schoolId)
            ->whereIn('id', $missingIds ?: [-1])
            ->with('userprofile')
            ->orderBy('id')
            ->get();

        return view('portal.teacher.assignment_submissions', compact('assignment', 'submissions', 'missingStudents'));
    }

    public function gradeSubmission(Request $request, int $submissionId): RedirectResponse
    {
        $this->ensureStaff();

        $submission = LmsAssignmentSubmission::with('assignment')->findOrFail($submissionId);
        $assignment = $submission->assignment;
        $this->assertTeacherCanManage((int) $assignment->standard_link_id, (int) $assignment->subject_id);

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:'.($assignment->max_score ?: 100)],
            'teacher_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $score = (float) $validated['score'];

        DB::transaction(function () use ($submission, $assignment, $validated, $score) {
            $submission->update([
                'score' => $score,
                'teacher_feedback' => $validated['teacher_feedback'] ?? null,
                'graded_by' => Auth::id(),
                'graded_at' => now(),
            ]);

            StudentGrade::updateOrCreate(
                [
                    'school_id' => $assignment->school_id,
                    'student_id' => $submission->student_id,
                    'subject_id' => $assignment->subject_id,
                    'category' => 'tugas',
                    'title' => $assignment->title,
                ],
                [
                    'academic_year_id' => $assignment->academic_year_id,
                    'standard_link_id' => $assignment->standard_link_id,
                    'score' => $score,
                    'max_score' => $assignment->max_score ?: 100,
                    'predicate' => StudentGrade::computePredicate($score),
                    'remarks' => $validated['teacher_feedback'] ?? null,
                    'graded_by' => Auth::id(),
                    'graded_at' => now(),
                ]
            );
        });

        return back()->with('success', 'Nilai tugas berhasil disimpan dan masuk ke Daftar Nilai siswa.');
    }

    // ==================== HELPERS ====================

    private function authorizeStudentOrStaff(LmsAssignment $assignment): void
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();

        if ((int) $assignment->school_id !== $schoolId) {
            abort(404);
        }

        if ((int) $user->usergroup_id === User::STUDENT_USERGROUP_ID) {
            $classId = StudentAcademic::where('school_id', $schoolId)
                ->where('user_id', $user->id)
                ->latest('id')
                ->value('standardLink_id');

            if ($classId && (int) $assignment->standard_link_id !== (int) $classId) {
                abort(403);
            }
        }
    }

    private function ensureStaff(): void
    {
        $user = Auth::user();
        if (! in_array((int) $user->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
            User::TEACHER_USERGROUP_ID,
        ], true)) {
            abort(403);
        }
    }

    private function parseAndAuthorizeAssignmentKey(string $key): array
    {
        $parts = explode(':', $key);
        if (count($parts) !== 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            abort(422, 'Format kelas & mapel tidak valid.');
        }

        $classId = (int) $parts[0];
        $subjectId = (int) $parts[1];
        $this->assertTeacherCanManage($classId, $subjectId);

        return [$classId, $subjectId];
    }

    private function assertTeacherCanManage(int $classId, int $subjectId): void
    {
        $user = Auth::user();
        if ((int) $user->usergroup_id !== User::TEACHER_USERGROUP_ID) {
            return;
        }

        $allowed = Teacherlink::where('school_id', $this->tenant->id())
            ->where('teacher_id', $user->id)
            ->where('standardLink_id', $classId)
            ->where('subject_id', $subjectId)
            ->exists();

        if (! $allowed) {
            abort(403, 'Anda hanya dapat mengelola tugas pada kelas dan mata pelajaran yang ditugaskan.');
        }
    }
}
