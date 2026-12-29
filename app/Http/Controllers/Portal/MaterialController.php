<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialAttachment;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();
        $isStudent = (int) $user->usergroup_id === User::STUDENT_USERGROUP_ID;

        $query = Material::with(['subject', 'teacher.userprofile', 'standardLink.standard', 'standardLink.section', 'attachments'])
            ->where('is_published', true)
            ->orderByDesc('published_at')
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

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('summary', 'like', "%{$term}%");
            });
        }

        $materials = $query->paginate(12)->withQueryString();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        return view('portal.materials.index', compact('materials', 'subjects', 'isStudent'));
    }

    public function show(int $id): View
    {
        $material = Material::with(['subject', 'teacher.userprofile', 'standardLink.standard', 'standardLink.section', 'attachments'])
            ->findOrFail($id);

        $this->authorizeMaterialAccess($material);

        return view('portal.materials.show', compact('material'));
    }

    public function downloadAttachment(int $materialId, int $attachmentId): StreamedResponse
    {
        $material = Material::findOrFail($materialId);
        $this->authorizeMaterialAccess($material);

        $attachment = MaterialAttachment::where('material_id', $material->id)
            ->findOrFail($attachmentId);

        if (! Storage::disk('local')->exists($attachment->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    private function authorizeMaterialAccess(Material $material): void
    {
        $user = Auth::user();
        $schoolId = $this->tenant->id();

        if ((int) $material->school_id !== $schoolId) {
            abort(404);
        }

        if ((int) $user->usergroup_id === User::STUDENT_USERGROUP_ID) {
            $classId = StudentAcademic::where('school_id', $schoolId)
                ->where('user_id', $user->id)
                ->latest('id')
                ->value('standardLink_id');

            if ($classId && (int) $material->standard_link_id !== (int) $classId) {
                abort(403);
            }
        }
    }
}
