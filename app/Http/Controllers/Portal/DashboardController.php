<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtExamAttempt;
use App\Models\ExamBlueprint;
use App\Models\LmsAssignment;
use App\Models\Material;
use App\Models\SchoolAnnouncement;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();
        $isStudent = (int) $user->usergroup_id === User::STUDENT_USERGROUP_ID;
        $isTeacher = (int) $user->usergroup_id === User::TEACHER_USERGROUP_ID;
        $isAdmin = in_array((int) $user->usergroup_id, [User::SITEADMIN_USERGROUP_ID, User::SCHOOLADMIN_USERGROUP_ID], true);

        $activeYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->first()
            ?? AcademicYear::where('school_id', $schoolId)->latest('id')->first();

        $adminData = null;
        $teacherData = null;
        $studentData = null;

        if ($isAdmin) {
            $adminData = $this->buildAdminDashboard($schoolId);
        } elseif ($isTeacher) {
            $teacherData = $this->buildTeacherDashboard($schoolId, $user, $request);
        } else {
            $studentData = $this->buildStudentDashboard($schoolId, $user);
        }

        $announcementsQuery = SchoolAnnouncement::where('school_id', $schoolId)
            ->orderByDesc('is_pinned')
            ->latest('published_at');

        if ($isTeacher) {
            $announcementsQuery->whereIn('audience', ['all', 'teachers']);
        } elseif ($isStudent) {
            $announcementsQuery->whereIn('audience', ['all', 'students']);
        }
        $announcements = $announcementsQuery->limit(4)->get();

        return view('portal.dashboard', compact(
            'user',
            'isStudent',
            'isTeacher',
            'isAdmin',
            'activeYear',
            'announcements',
            'adminData',
            'teacherData',
            'studentData'
        ));
    }

    private function buildAdminDashboard(int $schoolId): array
    {
        $teachersTotal = User::where('school_id', $schoolId)->where('usergroup_id', User::TEACHER_USERGROUP_ID)->count();
        $teachersActive = User::where('school_id', $schoolId)->where('usergroup_id', User::TEACHER_USERGROUP_ID)->where('status', 'active')->count();

        $studentsTotal = User::where('school_id', $schoolId)->where('usergroup_id', User::STUDENT_USERGROUP_ID)->count();
        $studentsMale = User::where('school_id', $schoolId)->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->whereHas('userprofile', fn ($q) => $q->where('gender', 'male'))->count();
        $studentsFemale = User::where('school_id', $schoolId)->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->whereHas('userprofile', fn ($q) => $q->where('gender', 'female'))->count();

        $classes = StandardLink::where('school_id', $schoolId)
            ->with(['standard', 'section', 'teacher.userprofile'])
            ->orderBy('id')
            ->get();

        $classCounts = StudentAcademic::where('school_id', $schoolId)
            ->selectRaw('standardLink_id, COUNT(DISTINCT user_id) as total')
            ->groupBy('standardLink_id')
            ->pluck('total', 'standardLink_id');

        $classGradeStats = StudentGrade::where('school_id', $schoolId)
            ->selectRaw('standard_link_id, AVG(score) as avg_score, COUNT(*) as grades_count, SUM(CASE WHEN score >= 75 THEN 1 ELSE 0 END) as passed_count')
            ->groupBy('standard_link_id')
            ->get()
            ->keyBy('standard_link_id');

        $classBreakdown = $classes->map(function ($cls) use ($classCounts, $classGradeStats) {
            $gs = $classGradeStats->get($cls->id);
            $gradesCount = (int) ($gs?->grades_count ?? 0);
            $passedCount = (int) ($gs?->passed_count ?? 0);

            return (object) [
                'id' => $cls->id,
                'name' => trim(($cls->standard?->name ?? '').' '.($cls->section?->name ?? '')),
                'homeroom' => trim(($cls->teacher?->userprofile?->firstname ?? $cls->teacher?->name ?? '-').' '.($cls->teacher?->userprofile?->lastname ?? '')),
                'students_count' => (int) ($classCounts[$cls->id] ?? 0),
                'avg_score' => $gradesCount > 0 ? round((float) $gs->avg_score, 1) : null,
                'pass_rate' => $gradesCount > 0 ? round(($passedCount / $gradesCount) * 100, 1) : null,
                'grades_count' => $gradesCount,
            ];
        });

        $subjectsCount = Subject::where('school_id', $schoolId)->count();
        $assignmentsCount = Teacherlink::where('school_id', $schoolId)->count();
        $materialsCount = Material::where('school_id', $schoolId)->where('is_published', true)->count();
        $examsCount = CbtExam::where('school_id', $schoolId)->where('is_published', true)->count();
        $avgSchoolScore = round((float) (StudentGrade::where('school_id', $schoolId)->avg('score') ?? 0), 1);

        $topStudents = $this->getTopStudents($schoolId, null, null, 5);

        // Monitoring Aktivitas Guru
        $teacherUsers = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::TEACHER_USERGROUP_ID)
            ->with('userprofile')
            ->orderBy('id')
            ->get();

        $tlCounts = Teacherlink::where('school_id', $schoolId)->selectRaw('teacher_id, COUNT(*) as total')->groupBy('teacher_id')->pluck('total', 'teacher_id');
        $matCounts = Material::where('school_id', $schoolId)->selectRaw('teacher_id, COUNT(*) as total')->groupBy('teacher_id')->pluck('total', 'teacher_id');
        $assCounts = LmsAssignment::where('school_id', $schoolId)->selectRaw('teacher_id, COUNT(*) as total')->groupBy('teacher_id')->pluck('total', 'teacher_id');
        $exmCounts = CbtExam::where('school_id', $schoolId)->selectRaw('teacher_id, COUNT(*) as total')->groupBy('teacher_id')->pluck('total', 'teacher_id');
        $grdCounts = StudentGrade::where('school_id', $schoolId)->selectRaw('graded_by, COUNT(*) as total')->groupBy('graded_by')->pluck('total', 'graded_by');

        $teacherActivity = $teacherUsers->map(fn ($t) => (object) [
            'name' => trim(($t->userprofile?->firstname ?? $t->name).' '.($t->userprofile?->lastname ?? '')),
            'status' => $t->status,
            'assignments_count' => (int) ($tlCounts[$t->id] ?? 0),
            'materials_count' => (int) ($matCounts[$t->id] ?? 0),
            'tasks_count' => (int) ($assCounts[$t->id] ?? 0),
            'exams_count' => (int) ($exmCounts[$t->id] ?? 0),
            'grades_count' => (int) ($grdCounts[$t->id] ?? 0),
        ]);

        return [
            'teachers_total' => $teachersTotal,
            'teachers_active' => $teachersActive,
            'students_total' => $studentsTotal,
            'students_male' => $studentsMale,
            'students_female' => $studentsFemale,
            'classes_count' => $classes->count(),
            'subjects_count' => $subjectsCount,
            'assignments_count' => $assignmentsCount,
            'materials_count' => $materialsCount,
            'exams_count' => $examsCount,
            'avg_school_score' => $avgSchoolScore,
            'class_breakdown' => $classBreakdown,
            'max_class_students' => max(1, (int) $classBreakdown->max('students_count')),
            'top_students' => $topStudents,
            'teacher_activity' => $teacherActivity,
        ];
    }

    private function buildTeacherDashboard(int $schoolId, User $user, Request $request): array
    {
        $teacherLinks = Teacherlink::where('school_id', $schoolId)
            ->where('teacher_id', $user->id)
            ->with(['standardLink.standard', 'standardLink.section', 'subject'])
            ->get();

        $assignments = $teacherLinks->filter(fn ($tl) => $tl->standardLink && $tl->subject)->map(fn ($tl) => (object) [
            'key' => $tl->standardLink_id.':'.$tl->subject_id,
            'standard_link_id' => (int) $tl->standardLink_id,
            'subject_id' => (int) $tl->subject_id,
            'class_name' => trim(($tl->standardLink->standard?->name ?? '').' '.($tl->standardLink->section?->name ?? '')),
            'subject_name' => $tl->subject->name,
        ])->unique('key')->values();

        $sessionKey = (string) $request->session()->get('teacher_active_assignment', '');
        $activeAssignment = $sessionKey === 'all'
            ? null
            : ($assignments->firstWhere('key', $sessionKey) ?? $assignments->first());

        $classIds = $activeAssignment
            ? [$activeAssignment->standard_link_id]
            : $assignments->pluck('standard_link_id')->unique()->values()->all();

        $subjectIds = $activeAssignment
            ? [$activeAssignment->subject_id]
            : $assignments->pluck('subject_id')->unique()->values()->all();

        $studentIds = StudentAcademic::where('school_id', $schoolId)
            ->whereIn('standardLink_id', $classIds ?: [-1])
            ->pluck('user_id')
            ->unique()
            ->values()
            ->all();

        $students = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->whereIn('id', $studentIds ?: [-1])
            ->with(['userprofile', 'studentAcademicLatest.standardLink.standard', 'studentAcademicLatest.standardLink.section'])
            ->get()
            ->keyBy('id');

        // Grades & distribution
        $gradesQuery = StudentGrade::where('school_id', $schoolId)
            ->whereIn('standard_link_id', $classIds ?: [-1])
            ->whereIn('subject_id', $subjectIds ?: [-1]);

        $allScores = (clone $gradesQuery)->pluck('score');
        $averageScore = $allScores->isNotEmpty() ? round((float) $allScores->avg(), 1) : 0.0;
        $passedGradesCount = $allScores->filter(fn ($s) => (float) $s >= 75)->count();
        $passRate = $allScores->isNotEmpty() ? round(($passedGradesCount / $allScores->count()) * 100, 1) : 0.0;

        $distribution = [
            'A' => $allScores->filter(fn ($s) => (float) $s >= 90)->count(),
            'B' => $allScores->filter(fn ($s) => (float) $s >= 80 && (float) $s < 90)->count(),
            'C' => $allScores->filter(fn ($s) => (float) $s >= 70 && (float) $s < 80)->count(),
            'D' => $allScores->filter(fn ($s) => (float) $s < 70)->count(),
        ];
        $maxDist = max(1, max($distribution));

        // Published Exams & Pending Student Tracking ("Total orang yang belum kerjakan ujian/tugas")
        $publishedExams = CbtExam::where('school_id', $schoolId)
            ->where('is_published', true)
            ->whereIn('standard_link_id', $classIds ?: [-1])
            ->whereIn('subject_id', $subjectIds ?: [-1])
            ->with(['subject', 'standardLink.standard', 'standardLink.section'])
            ->withCount('questions')
            ->latest()
            ->get();

        $examIds = $publishedExams->pluck('id')->all();
        $submittedAttempts = CbtExamAttempt::where('school_id', $schoolId)
            ->whereIn('exam_id', $examIds ?: [-1])
            ->whereIn('status', ['submitted', 'graded'])
            ->get()
            ->groupBy('exam_id');

        $classStudentMap = StudentAcademic::where('school_id', $schoolId)
            ->whereIn('standardLink_id', $classIds ?: [-1])
            ->get()
            ->groupBy('standardLink_id')
            ->map(fn ($rows) => $rows->pluck('user_id')->unique()->values()->all());

        $pendingStudentUniqueIds = [];
        $examProgress = $publishedExams->take(5)->map(function ($ex) use ($classStudentMap, $submittedAttempts, $students, &$pendingStudentUniqueIds) {
            $enrolledIds = $classStudentMap->get($ex->standard_link_id, []);
            $doneIds = ($submittedAttempts->get($ex->id) ?? collect())->pluck('student_id')->unique()->all();
            $missingIds = array_values(array_diff($enrolledIds, $doneIds));
            foreach ($missingIds as $mid) {
                $pendingStudentUniqueIds[$mid] = true;
            }

            $missingNames = collect($missingIds)->take(4)->map(function ($id) use ($students) {
                $u = $students->get($id);
                return $u ? trim(($u->userprofile?->firstname ?? $u->name).' '.($u->userprofile?->lastname ?? '')) : 'Siswa';
            })->values()->all();

            $total = count($enrolledIds);
            $done = count(array_intersect($enrolledIds, $doneIds));

            return (object) [
                'exam' => $ex,
                'total_students' => $total,
                'done_count' => $done,
                'missing_count' => count($missingIds),
                'completion_pct' => $total > 0 ? round(($done / $total) * 100) : 0,
                'missing_names' => $missingNames,
            ];
        });

        // Also count total pending across ALL published exams
        foreach ($publishedExams->slice(5) as $ex) {
            $enrolledIds = $classStudentMap->get($ex->standard_link_id, []);
            $doneIds = ($submittedAttempts->get($ex->id) ?? collect())->pluck('student_id')->unique()->all();
            foreach (array_diff($enrolledIds, $doneIds) as $mid) {
                $pendingStudentUniqueIds[$mid] = true;
            }
        }

        // Top 5 Students & Remedial Students (< 75)
        $topStudents = $this->getTopStudents($schoolId, $classIds ?: [-1], $subjectIds ?: [-1], 5);
        $remedialStudents = $this->getRemedialStudents($schoolId, $classIds ?: [-1], $subjectIds ?: [-1], 5);

        $materialsCount = Material::where('school_id', $schoolId)
            ->whereIn('standard_link_id', $classIds ?: [-1])
            ->whereIn('subject_id', $subjectIds ?: [-1])
            ->count();

        $blueprintsCount = ExamBlueprint::where('school_id', $schoolId)
            ->whereIn('standard_link_id', $classIds ?: [-1])
            ->whereIn('subject_id', $subjectIds ?: [-1])
            ->count();

        // Per-class & subject summary (grouped per class so teacher can compare classes directly)
        $perClassSummary = $assignments->map(function ($asg) use ($schoolId, $classStudentMap) {
            $stuIds = $classStudentMap->get($asg->standard_link_id, []);
            $grades = StudentGrade::where('school_id', $schoolId)
                ->where('standard_link_id', $asg->standard_link_id)
                ->where('subject_id', $asg->subject_id)
                ->pluck('score');

            $avg = $grades->isNotEmpty() ? round((float) $grades->avg(), 1) : null;
            $passRate = $grades->isNotEmpty()
                ? round(($grades->filter(fn ($s) => (float) $s >= 75)->count() / $grades->count()) * 100, 1)
                : null;

            return (object) [
                'key' => $asg->key,
                'class_name' => $asg->class_name,
                'subject_name' => $asg->subject_name,
                'students_count' => count($stuIds),
                'avg_score' => $avg,
                'pass_rate' => $passRate,
            ];
        });

        return [
            'active_assignment' => $activeAssignment,
            'assignments_count' => $assignments->count(),
            'per_class_summary' => $perClassSummary,
            'students_count' => $students->count(),
            'pending_students_count' => count($pendingStudentUniqueIds),
            'average_score' => $averageScore,
            'pass_rate' => $passRate,
            'total_grades_count' => $allScores->count(),
            'exams_count' => $publishedExams->count(),
            'materials_count' => $materialsCount,
            'blueprints_count' => $blueprintsCount,
            'distribution' => $distribution,
            'max_dist' => $maxDist,
            'exam_progress' => $examProgress,
            'top_students' => $topStudents,
            'remedial_students' => $remedialStudents,
        ];
    }

    private function buildStudentDashboard(int $schoolId, User $user): array
    {
        $studentAcademic = StudentAcademic::where('school_id', $schoolId)
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        $standardLink = $studentAcademic
            ? StandardLink::where('school_id', $schoolId)
                ->with(['standard', 'section', 'teacher.userprofile'])
                ->find($studentAcademic->standardLink_id)
            : null;

        $materialsQuery = Material::with(['subject', 'teacher.userprofile'])
            ->where('is_published', true);
        $blueprintsQuery = ExamBlueprint::with(['subject'])
            ->where('is_published', true);
        $examsQuery = CbtExam::with(['subject'])
            ->withCount('questions')
            ->where('is_published', true);

        if ($standardLink) {
            $materialsQuery->where('standard_link_id', $standardLink->id);
            $blueprintsQuery->where('standard_link_id', $standardLink->id);
            $examsQuery->where('standard_link_id', $standardLink->id);
        }

        $allExams = (clone $examsQuery)->latest()->get();
        $completedExamIds = CbtExamAttempt::where('school_id', $schoolId)
            ->where('student_id', $user->id)
            ->whereIn('status', ['submitted', 'graded'])
            ->pluck('exam_id')
            ->unique()
            ->all();

        $pendingExams = $allExams->filter(fn ($ex) => ! in_array($ex->id, $completedExamIds, true))->values();

        $gradesQuery = StudentGrade::where('school_id', $schoolId)
            ->where('student_id', $user->id)
            ->with('subject');

        $allGrades = (clone $gradesQuery)->latest('graded_at')->get();
        $averageScore = $allGrades->isNotEmpty() ? round((float) $allGrades->avg('score'), 1) : 0.0;

        $subjectAverages = $allGrades->groupBy('subject_id')->map(fn ($items) => (object) [
            'subject_name' => $items->first()->subject?->name ?? 'Mapel',
            'avg' => round((float) $items->avg('score'), 1),
            'count' => $items->count(),
        ])->sortByDesc('avg')->values();

        return [
            'standard_link' => $standardLink,
            'average_score' => $averageScore,
            'materials_count' => (clone $materialsQuery)->count(),
            'blueprints_count' => (clone $blueprintsQuery)->count(),
            'exams_count' => $allExams->count(),
            'pending_exams_count' => $pendingExams->count(),
            'completed_exams_count' => count($completedExamIds),
            'pending_exams' => $pendingExams->take(4),
            'recent_materials' => (clone $materialsQuery)->latest('published_at')->limit(4)->get(),
            'recent_blueprints' => (clone $blueprintsQuery)->latest()->limit(4)->get(),
            'recent_grades' => $allGrades->take(5),
            'subject_averages' => $subjectAverages,
        ];
    }

    private function getTopStudents(int $schoolId, ?array $classIds, ?array $subjectIds, int $limit)
    {
        $rows = StudentGrade::where('school_id', $schoolId)
            ->when($classIds !== null, fn ($q) => $q->whereIn('standard_link_id', $classIds))
            ->when($subjectIds !== null, fn ($q) => $q->whereIn('subject_id', $subjectIds))
            ->selectRaw('student_id, AVG(score) as avg_score, COUNT(*) as grades_count')
            ->groupBy('student_id')
            ->orderByDesc('avg_score')
            ->limit($limit)
            ->get();

        $studentMap = User::where('school_id', $schoolId)
            ->whereIn('id', $rows->pluck('student_id')->all() ?: [-1])
            ->with(['userprofile', 'studentAcademicLatest.standardLink.standard', 'studentAcademicLatest.standardLink.section'])
            ->get()
            ->keyBy('id');

        return $rows->map(function ($r) use ($studentMap) {
            $u = $studentMap->get($r->student_id);
            $sl = $u?->studentAcademicLatest?->standardLink;
            return (object) [
                'name' => $u ? trim(($u->userprofile?->firstname ?? $u->name).' '.($u->userprofile?->lastname ?? '')) : 'Siswa',
                'class_name' => $sl ? trim(($sl->standard?->name ?? '').' '.($sl->section?->name ?? '')) : '-',
                'avg_score' => round((float) $r->avg_score, 1),
                'grades_count' => (int) $r->grades_count,
            ];
        });
    }

    private function getRemedialStudents(int $schoolId, array $classIds, array $subjectIds, int $limit)
    {
        $rows = StudentGrade::where('school_id', $schoolId)
            ->whereIn('standard_link_id', $classIds)
            ->whereIn('subject_id', $subjectIds)
            ->selectRaw('student_id, AVG(score) as avg_score, COUNT(*) as grades_count')
            ->groupBy('student_id')
            ->havingRaw('AVG(score) < 75')
            ->orderBy('avg_score')
            ->limit($limit)
            ->get();

        $studentMap = User::where('school_id', $schoolId)
            ->whereIn('id', $rows->pluck('student_id')->all() ?: [-1])
            ->with(['userprofile', 'studentAcademicLatest.standardLink.standard', 'studentAcademicLatest.standardLink.section'])
            ->get()
            ->keyBy('id');

        return $rows->map(function ($r) use ($studentMap) {
            $u = $studentMap->get($r->student_id);
            $sl = $u?->studentAcademicLatest?->standardLink;
            return (object) [
                'name' => $u ? trim(($u->userprofile?->firstname ?? $u->name).' '.($u->userprofile?->lastname ?? '')) : 'Siswa',
                'class_name' => $sl ? trim(($sl->standard?->name ?? '').' '.($sl->section?->name ?? '')) : '-',
                'avg_score' => round((float) $r->avg_score, 1),
                'grades_count' => (int) $r->grades_count,
            ];
        });
    }
}
