<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ExamBlueprint;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BlueprintController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();
        $isStudent = (int) $user->usergroup_id === User::STUDENT_USERGROUP_ID;

        $query = ExamBlueprint::with(['subject', 'teacher.userprofile', 'standardLink.standard', 'standardLink.section', 'exams'])
            ->where('is_published', true)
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

        $blueprints = $query->paginate(12)->withQueryString();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        return view('portal.blueprints.index', compact('blueprints', 'subjects', 'isStudent'));
    }

    public function show(int $id): View
    {
        $blueprint = ExamBlueprint::with(['subject', 'teacher.userprofile', 'standardLink.standard', 'standardLink.section', 'exams'])
            ->findOrFail($id);

        $user = Auth::user();
        $schoolId = $this->tenant->id();

        if ((int) $blueprint->school_id !== $schoolId) {
            abort(404);
        }

        if ((int) $user->usergroup_id === User::STUDENT_USERGROUP_ID) {
            $classId = StudentAcademic::where('school_id', $schoolId)
                ->where('user_id', $user->id)
                ->latest('id')
                ->value('standardLink_id');

            if ($classId && (int) $blueprint->standard_link_id !== (int) $classId) {
                abort(403);
            }
        }

        return view('portal.blueprints.show', compact('blueprint'));
    }
}
