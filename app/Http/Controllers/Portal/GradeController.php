<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();
        $isStudent = (int) $user->usergroup_id === User::STUDENT_USERGROUP_ID;

        $query = StudentGrade::with(['subject', 'gradeCategory', 'student.userprofile', 'standardLink.standard', 'standardLink.section'])
            ->orderByDesc('graded_at')
            ->orderByDesc('id');

        if ($isStudent) {
            $query->where('student_id', $user->id);
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        $allGrades = (clone $query)->get();
        $grades = $query->paginate(15)->withQueryString();

        $summary = [
            'average' => $allGrades->count() > 0 ? round((float) $allGrades->avg('score'), 1) : 0,
            'highest' => $allGrades->count() > 0 ? round((float) $allGrades->max('score'), 1) : 0,
            'passed_count' => $allGrades->where('score', '>=', 75)->count(),
            'total_count' => $allGrades->count(),
        ];

        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $gradesBySubject = $allGrades->groupBy(fn ($g) => $g->subject?->name ?? 'Lainnya')->map(function ($items, $subjectName) {
            $avg = round((float) $items->avg('score'), 1);

            return (object) [
                'subject_name' => $subjectName,
                'average' => $avg,
                'predicate' => StudentGrade::computePredicate($avg),
                'items' => $items,
            ];
        });

        return view('portal.grades.index', compact('grades', 'gradesBySubject', 'summary', 'subjects', 'isStudent'));
    }
}
