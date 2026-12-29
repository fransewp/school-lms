<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtExamAnswer;
use App\Models\CbtExamAttempt;
use App\Models\CbtQuestion;
use App\Models\CbtQuestionOption;
use App\Models\ExamBlueprint;
use App\Models\GradeCategory;
use App\Models\LmsAssignment;
use App\Models\Material;
use App\Models\MaterialAttachment;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TeacherPortalController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function switchContext(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $key = (string) $request->input('assignment_key', '');
        $assignments = $this->getAllowedAssignments($this->tenant->id(), Auth::user());

        if ($key === 'all') {
            $request->session()->put('teacher_active_assignment', 'all');
        } elseif ($assignments->firstWhere('key', $key)) {
            $request->session()->put('teacher_active_assignment', $key);
        }

        $redirectTo = (string) $request->input('redirect_to', '');
        if ($redirectTo !== '' && str_starts_with($redirectTo, '/lms') && ! str_starts_with($redirectTo, '//')) {
            // Strip stale assignment_key/class_id query params so new session context takes effect cleanly
            $parts = parse_url($redirectTo);
            $path = $parts['path'] ?? '/lms/teacher';
            parse_str($parts['query'] ?? '', $query);
            unset($query['assignment_key'], $query['class_id']);
            $cleanUrl = $path.(empty($query) ? '' : '?'.http_build_query($query));

            return redirect($cleanUrl);
        }

        $tab = $request->input('tab', 'students');

        return redirect()->route('lms.teacher.index', ['tab' => $tab]);
    }

    public function index(Request $request): View
    {
        $this->ensureStaff();

        $schoolId = $this->tenant->id();
        $user = Auth::user();
        $isTeacherOnly = (int) $user->usergroup_id === User::TEACHER_USERGROUP_ID;

        $tab = $request->query('tab', 'students');
        if (! in_array($tab, ['students', 'exams', 'assignments', 'materials', 'blueprints', 'grades'], true)) {
            $tab = 'students';
        }

        $assignments = $this->getAllowedAssignments($schoolId, $user);
        $allowedClassIds = $assignments->pluck('standard_link_id')->unique()->values()->all();
        $allowedSubjectIds = $assignments->pluck('subject_id')->unique()->values()->all();

        // Active Class & Subject Switcher (persisted in session for focused workflow across tabs)
        if ($request->filled('assignment_key')) {
            $reqKey = (string) $request->query('assignment_key');
            if ($reqKey === 'all' || $assignments->firstWhere('key', $reqKey)) {
                $request->session()->put('teacher_active_assignment', $reqKey);
            }
        }

        $sessionKey = (string) $request->session()->get('teacher_active_assignment', '');
        $isAllContext = $sessionKey === 'all';
        $activeAssignment = $isAllContext
            ? null
            : ($assignments->firstWhere('key', $sessionKey) ?? $assignments->first());

        $classes = StandardLink::where('school_id', $schoolId)
            ->when($isTeacherOnly, fn ($q) => $q->whereIn('id', $allowedClassIds ?: [-1]))
            ->with(['standard', 'section'])
            ->orderBy('id')
            ->get();

        $selectedClassId = $request->filled('class_id')
            ? (int) $request->input('class_id')
            : ($activeAssignment ? $activeAssignment->standard_link_id : null);

        $studentIdsQuery = StudentAcademic::where('school_id', $schoolId);
        if ($selectedClassId) {
            $studentIdsQuery->where('standardLink_id', $selectedClassId);
        } elseif ($isTeacherOnly) {
            $studentIdsQuery->whereIn('standardLink_id', $allowedClassIds ?: [-1]);
        }
        $enrolledStudentIds = $studentIdsQuery->pluck('user_id')->unique()->all();

        $students = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->when($isTeacherOnly || $selectedClassId, fn ($q) => $q->whereIn('id', $enrolledStudentIds ?: [-1]))
            ->with(['userprofile', 'studentAcademicLatest.standardLink.standard', 'studentAcademicLatest.standardLink.section'])
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $studentAverages = StudentGrade::where('school_id', $schoolId)
            ->when($activeAssignment, fn ($q) => $q->where('subject_id', $activeAssignment->subject_id))
            ->when(! $activeAssignment && $isTeacherOnly, fn ($q) => $q->whereIn('subject_id', $allowedSubjectIds ?: [-1]))
            ->selectRaw('student_id, AVG(score) as avg_score, COUNT(*) as total_grades')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        $materials = Material::with(['subject', 'standardLink.standard', 'standardLink.section', 'attachments'])
            ->when($activeAssignment, fn ($q) => $q->where('standard_link_id', $activeAssignment->standard_link_id)->where('subject_id', $activeAssignment->subject_id))
            ->when(! $activeAssignment && $isTeacherOnly, fn ($q) => $q->whereIn('subject_id', $allowedSubjectIds ?: [-1]))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $blueprintBaseQuery = ExamBlueprint::with(['subject', 'standardLink.standard', 'standardLink.section'])
            ->when($activeAssignment, fn ($q) => $q->where('standard_link_id', $activeAssignment->standard_link_id)->where('subject_id', $activeAssignment->subject_id))
            ->when(! $activeAssignment && $isTeacherOnly, fn ($q) => $q->whereIn('subject_id', $allowedSubjectIds ?: [-1]))
            ->latest();

        $blueprintOptions = (clone $blueprintBaseQuery)->get();
        $blueprints = $blueprintBaseQuery->paginate(12)->withQueryString();

        $exams = CbtExam::with(['subject', 'standardLink.standard', 'standardLink.section', 'blueprint'])
            ->withCount(['questions', 'attempts'])
            ->when($activeAssignment, fn ($q) => $q->where('standard_link_id', $activeAssignment->standard_link_id)->where('subject_id', $activeAssignment->subject_id))
            ->when(! $activeAssignment && $isTeacherOnly, fn ($q) => $q->whereIn('subject_id', $allowedSubjectIds ?: [-1]))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $lmsAssignments = LmsAssignment::with(['subject', 'standardLink.standard', 'standardLink.section'])
            ->withCount('submissions')
            ->when($activeAssignment, fn ($q) => $q->where('standard_link_id', $activeAssignment->standard_link_id)->where('subject_id', $activeAssignment->subject_id))
            ->when(! $activeAssignment && $isTeacherOnly, fn ($q) => $q->whereIn('subject_id', $allowedSubjectIds ?: [-1]))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $recentGrades = StudentGrade::with(['student.userprofile', 'subject', 'standardLink.standard', 'standardLink.section', 'gradeCategory'])
            ->when($activeAssignment, fn ($q) => $q->where('standard_link_id', $activeAssignment->standard_link_id)->where('subject_id', $activeAssignment->subject_id))
            ->when(! $activeAssignment && $isTeacherOnly, fn ($q) => $q->whereIn('subject_id', $allowedSubjectIds ?: [-1]))
            ->latest('graded_at')
            ->limit(25)
            ->get();

        // Gradebook Excel Matrix uses activeAssignment (or first assignment if "all" mode)
        $selectedAssignment = $activeAssignment ?? $assignments->first();
        $gradeCategories = collect();
        $gradebookStudents = collect();
        $gradeMatrix = [];

        if ($selectedAssignment) {
            $gradeCategories = GradeCategory::where('school_id', $schoolId)
                ->where('standard_link_id', $selectedAssignment->standard_link_id)
                ->where('subject_id', $selectedAssignment->subject_id)
                ->orderBy('order_no')
                ->orderBy('id')
                ->get();

            $classStudentIds = StudentAcademic::where('school_id', $schoolId)
                ->where('standardLink_id', $selectedAssignment->standard_link_id)
                ->pluck('user_id')
                ->unique()
                ->all();

            $gradebookStudents = User::where('school_id', $schoolId)
                ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
                ->whereIn('id', $classStudentIds ?: [-1])
                ->with('userprofile')
                ->orderBy('id')
                ->get();

            $existingMatrixGrades = StudentGrade::where('school_id', $schoolId)
                ->where('standard_link_id', $selectedAssignment->standard_link_id)
                ->where('subject_id', $selectedAssignment->subject_id)
                ->whereNotNull('grade_category_id')
                ->get();

            foreach ($existingMatrixGrades as $eg) {
                $gradeMatrix[$eg->student_id][$eg->grade_category_id] = $eg->score;
            }
        }

        return view('portal.teacher.index', compact(
            'tab',
            'isTeacherOnly',
            'assignments',
            'activeAssignment',
            'isAllContext',
            'classes',
            'selectedClassId',
            'students',
            'studentAverages',
            'materials',
            'blueprints',
            'blueprintOptions',
            'exams',
            'lmsAssignments',
            'recentGrades',
            'selectedAssignment',
            'gradeCategories',
            'gradebookStudents',
            'gradeMatrix'
        ));
    }

    // ==================== REKAP WALI KELAS (READ-ONLY LINTAS MAPEL) ====================

    public function homeroom(Request $request): View
    {
        $this->ensureStaff();

        $schoolId = $this->tenant->id();
        $user = Auth::user();
        $isTeacherOnly = (int) $user->usergroup_id === User::TEACHER_USERGROUP_ID;

        $homeroomClasses = StandardLink::where('school_id', $schoolId)
            ->when($isTeacherOnly, fn ($q) => $q->where('class_teacher_id', $user->id))
            ->with(['standard', 'section', 'teacher.userprofile'])
            ->orderBy('id')
            ->get();

        if ($isTeacherOnly && $homeroomClasses->isEmpty()) {
            abort(403, 'Halaman ini khusus untuk Wali Kelas.');
        }

        $selectedClassId = $request->filled('class_id')
            ? (int) $request->input('class_id')
            : ($homeroomClasses->first()?->id);

        $selectedClass = $homeroomClasses->firstWhere('id', $selectedClassId) ?? $homeroomClasses->first();

        $students = collect();
        $subjects = collect();
        $matrix = [];

        if ($selectedClass) {
            $studentIds = StudentAcademic::where('school_id', $schoolId)
                ->where('standardLink_id', $selectedClass->id)
                ->pluck('user_id')
                ->unique()
                ->all();

            $students = User::where('school_id', $schoolId)
                ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
                ->whereIn('id', $studentIds ?: [-1])
                ->with('userprofile')
                ->orderBy('id')
                ->get();

            $subjects = Subject::where('school_id', $schoolId)
                ->where('standard_id', $selectedClass->standard_id)
                ->where('section_id', $selectedClass->section_id)
                ->orderBy('name')
                ->get();

            $allGrades = StudentGrade::where('school_id', $schoolId)
                ->where('standard_link_id', $selectedClass->id)
                ->get();

            // Include any subject that has grades even if section_id differed
            $gradeSubjectIds = $allGrades->pluck('subject_id')->unique()->diff($subjects->pluck('id'));
            if ($gradeSubjectIds->isNotEmpty()) {
                $subjects = $subjects->merge(
                    Subject::where('school_id', $schoolId)->whereIn('id', $gradeSubjectIds)->get()
                );
            }

            foreach ($allGrades->groupBy('student_id') as $stuId => $stuGrades) {
                foreach ($stuGrades->groupBy('subject_id') as $subId => $subGrades) {
                    $matrix[$stuId][$subId] = round((float) $subGrades->avg('score'), 1);
                }
            }
        }

        return view('portal.teacher.homeroom', compact(
            'homeroomClasses',
            'selectedClass',
            'students',
            'subjects',
            'matrix'
        ));
    }

    // ==================== MATERI (CREATE, EDIT, TOGGLE, DUPLICATE, DELETE) ====================

    public function storeMaterial(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,txt', 'max:10240'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();
        $isPublished = $request->has('is_published') ? $request->boolean('is_published') : true;

        $material = Material::create([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYear->id,
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_id' => Auth::id(),
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']).'-'.Str::lower(Str::random(5)),
            'summary' => $validated['summary'] ?? null,
            'content' => $validated['content'],
            'youtube_url' => $validated['youtube_url'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store("schools/{$schoolId}/materials", 'local');

            MaterialAttachment::create([
                'school_id' => $schoolId,
                'material_id' => $material->id,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'uploaded_by' => Auth::id(),
            ]);
        }

        return redirect()->route('lms.teacher.index', ['tab' => 'materials'])
            ->with('success', 'Materi pembelajaran berhasil ditambahkan.');
    }

    public function editMaterial(int $id): View
    {
        $this->ensureStaff();

        $material = Material::with(['subject', 'standardLink.standard', 'standardLink.section', 'attachments'])->findOrFail($id);
        $this->assertCanManageClassSubject((int) $material->standard_link_id, (int) $material->subject_id);
        $assignments = $this->getAllowedAssignments($this->tenant->id(), Auth::user());

        return view('portal.teacher.edit_material', compact('material', 'assignments'));
    }

    public function updateMaterial(Request $request, int $id): RedirectResponse
    {
        $this->ensureStaff();

        $material = Material::findOrFail($id);
        $this->assertCanManageClassSubject((int) $material->standard_link_id, (int) $material->subject_id);

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,txt', 'max:10240'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);
        $isPublished = $request->boolean('is_published');

        $material->update([
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'content' => $validated['content'],
            'youtube_url' => $validated['youtube_url'] ?? null,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($material->published_at ?? now()) : null,
        ]);

        if ($request->hasFile('attachment')) {
            $schoolId = $this->tenant->id();
            $file = $request->file('attachment');
            $path = $file->store("schools/{$schoolId}/materials", 'local');

            MaterialAttachment::create([
                'school_id' => $schoolId,
                'material_id' => $material->id,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'uploaded_by' => Auth::id(),
            ]);
        }

        return redirect()->route('lms.teacher.index', ['tab' => 'materials'])
            ->with('success', 'Materi berhasil diperbarui.');
    }

    public function toggleMaterialPublish(int $id): RedirectResponse
    {
        $this->ensureStaff();

        $material = Material::findOrFail($id);
        $this->assertCanManageClassSubject((int) $material->standard_link_id, (int) $material->subject_id);

        $next = ! $material->is_published;
        $material->update([
            'is_published' => $next,
            'published_at' => $next ? now() : null,
        ]);

        return back()->with('success', $next ? 'Materi dipublikasikan ke siswa.' : 'Materi diubah ke Draft (tersembunyi dari siswa).');
    }

    public function duplicateMaterial(Request $request, int $id): RedirectResponse
    {
        $this->ensureStaff();

        $source = Material::with('attachments')->findOrFail($id);
        $this->assertCanManageClassSubject((int) $source->standard_link_id, (int) $source->subject_id);

        $validated = $request->validate(['target_assignment_key' => ['required', 'string']]);
        [$targetClassId, $targetSubjectId] = $this->parseAndAuthorizeAssignment($validated['target_assignment_key']);

        DB::transaction(function () use ($source, $targetClassId, $targetSubjectId) {
            $copy = Material::create([
                'school_id' => $source->school_id,
                'academic_year_id' => $source->academic_year_id,
                'semester_id' => $source->semester_id,
                'standard_link_id' => $targetClassId,
                'subject_id' => $targetSubjectId,
                'teacher_id' => Auth::id(),
                'title' => $source->title,
                'slug' => Str::slug($source->title).'-'.Str::lower(Str::random(5)),
                'summary' => $source->summary,
                'content' => $source->content,
                'youtube_url' => $source->youtube_url,
                'is_published' => false,
                'published_at' => null,
            ]);

            foreach ($source->attachments as $att) {
                MaterialAttachment::create([
                    'school_id' => $source->school_id,
                    'material_id' => $copy->id,
                    'original_name' => $att->original_name,
                    'file_path' => $att->file_path,
                    'mime_type' => $att->mime_type,
                    'file_size' => $att->file_size,
                    'uploaded_by' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('lms.teacher.index', ['tab' => 'materials'])
            ->with('success', 'Materi berhasil disalin ke kelas tujuan (status: Draft).');
    }

    public function destroyMaterial(int $id): RedirectResponse
    {
        $this->ensureStaff();
        $material = Material::findOrFail($id);
        $this->assertCanManageClassSubject((int) $material->standard_link_id, (int) $material->subject_id);
        $material->delete();

        return redirect()->route('lms.teacher.index', ['tab' => 'materials'])->with('success', 'Materi berhasil dihapus.');
    }

    // ==================== KISI-KISI MULTI-INDIKATOR (CREATE, EDIT, TOGGLE, DUPLICATE, DELETE) ====================

    public function storeBlueprint(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'title' => ['required', 'string', 'max:200'],
            'exam_category' => ['required', 'in:latihan,ulangan_harian,uts,uas,tryout'],
            'description' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);
        $indicators = $this->extractIndicators($request);

        if (empty($indicators)) {
            return back()->withErrors(['competency' => 'Minimal isi 1 baris indikator kisi-kisi.'])->withInput();
        }

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        ExamBlueprint::create([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYear->id,
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_id' => Auth::id(),
            'title' => $validated['title'],
            'exam_category' => $validated['exam_category'],
            'description' => $validated['description'] ?? null,
            'indicators' => $indicators,
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : true,
        ]);

        return redirect()->route('lms.teacher.index', ['tab' => 'blueprints'])
            ->with('success', 'Kisi-kisi ujian ('.count($indicators).' indikator) berhasil ditambahkan.');
    }

    public function editBlueprint(int $id): View
    {
        $this->ensureStaff();

        $blueprint = ExamBlueprint::with(['subject', 'standardLink.standard', 'standardLink.section'])->findOrFail($id);
        $this->assertCanManageClassSubject((int) $blueprint->standard_link_id, (int) $blueprint->subject_id);
        $assignments = $this->getAllowedAssignments($this->tenant->id(), Auth::user());

        return view('portal.teacher.edit_blueprint', compact('blueprint', 'assignments'));
    }

    public function updateBlueprint(Request $request, int $id): RedirectResponse
    {
        $this->ensureStaff();

        $blueprint = ExamBlueprint::findOrFail($id);
        $this->assertCanManageClassSubject((int) $blueprint->standard_link_id, (int) $blueprint->subject_id);

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'title' => ['required', 'string', 'max:200'],
            'exam_category' => ['required', 'in:latihan,ulangan_harian,uts,uas,tryout'],
            'description' => ['nullable', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);
        $indicators = $this->extractIndicators($request);

        if (empty($indicators)) {
            return back()->withErrors(['competency' => 'Minimal isi 1 baris indikator kisi-kisi.'])->withInput();
        }

        $blueprint->update([
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'title' => $validated['title'],
            'exam_category' => $validated['exam_category'],
            'description' => $validated['description'] ?? null,
            'indicators' => $indicators,
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()->route('lms.teacher.index', ['tab' => 'blueprints'])
            ->with('success', 'Kisi-kisi ujian berhasil diperbarui.');
    }

    public function toggleBlueprintPublish(int $id): RedirectResponse
    {
        $this->ensureStaff();

        $bp = ExamBlueprint::findOrFail($id);
        $this->assertCanManageClassSubject((int) $bp->standard_link_id, (int) $bp->subject_id);

        $next = ! $bp->is_published;
        $bp->update(['is_published' => $next]);

        return back()->with('success', $next ? 'Kisi-kisi dipublikasikan ke siswa.' : 'Kisi-kisi diubah ke Draft.');
    }

    public function duplicateBlueprint(Request $request, int $id): RedirectResponse
    {
        $this->ensureStaff();

        $source = ExamBlueprint::findOrFail($id);
        $this->assertCanManageClassSubject((int) $source->standard_link_id, (int) $source->subject_id);

        $validated = $request->validate(['target_assignment_key' => ['required', 'string']]);
        [$targetClassId, $targetSubjectId] = $this->parseAndAuthorizeAssignment($validated['target_assignment_key']);

        ExamBlueprint::create([
            'school_id' => $source->school_id,
            'academic_year_id' => $source->academic_year_id,
            'semester_id' => $source->semester_id,
            'standard_link_id' => $targetClassId,
            'subject_id' => $targetSubjectId,
            'teacher_id' => Auth::id(),
            'title' => $source->title,
            'exam_category' => $source->exam_category,
            'description' => $source->description,
            'indicators' => $source->indicators,
            'is_published' => false,
        ]);

        return redirect()->route('lms.teacher.index', ['tab' => 'blueprints'])
            ->with('success', 'Kisi-kisi berhasil disalin ke kelas tujuan (status: Draft).');
    }

    public function destroyBlueprint(int $id): RedirectResponse
    {
        $this->ensureStaff();
        $bp = ExamBlueprint::findOrFail($id);
        $this->assertCanManageClassSubject((int) $bp->standard_link_id, (int) $bp->subject_id);
        $bp->delete();

        return redirect()->route('lms.teacher.index', ['tab' => 'blueprints'])->with('success', 'Kisi-kisi berhasil dihapus.');
    }

    // ==================== GRADEBOOK EXCEL & NILAI ====================

    public function storeGrade(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'assignment_key' => ['required', 'string'],
            'category' => ['required', 'in:tugas,ulangan_harian,latihan,uts,uas,praktik'],
            'title' => ['required', 'string', 'max:200'],
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        User::where('school_id', $schoolId)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->findOrFail($validated['student_id']);

        $score = (float) $validated['score'];

        StudentGrade::create([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYear->id,
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'student_id' => $validated['student_id'],
            'category' => $validated['category'],
            'title' => $validated['title'],
            'score' => $score,
            'max_score' => 100,
            'predicate' => StudentGrade::computePredicate($score),
            'notes' => $validated['notes'] ?? null,
            'graded_by' => Auth::id(),
            'graded_at' => now(),
        ]);

        return redirect()->route('lms.teacher.index', ['tab' => 'grades'])
            ->with('success', 'Nilai siswa berhasil disimpan.');
    }

    public function storeGradeCategory(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'name' => ['required', 'string', 'max:100'],
            'weight' => ['required', 'numeric', 'min:1', 'max:100'],
            'max_score' => ['nullable', 'numeric', 'min:1', 'max:100'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();
        $nextOrder = ((int) GradeCategory::where('standard_link_id', $classId)->where('subject_id', $subjectId)->max('order_no')) + 1;

        GradeCategory::create([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYear->id,
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'name' => trim($validated['name']),
            'weight' => (float) $validated['weight'],
            'max_score' => (float) ($validated['max_score'] ?? 100),
            'order_no' => $nextOrder,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('lms.teacher.index', ['tab' => 'grades', 'assignment_key' => $validated['assignment_key']])
            ->with('success', 'Kategori penilaian baru berhasil ditambahkan.');
    }

    public function destroyGradeCategory(int $id): RedirectResponse
    {
        $this->ensureStaff();

        $cat = GradeCategory::findOrFail($id);
        $this->assertCanManageClassSubject((int) $cat->standard_link_id, (int) $cat->subject_id);
        $assignmentKey = $cat->standard_link_id.':'.$cat->subject_id;
        $cat->delete();

        return redirect()->route('lms.teacher.index', ['tab' => 'grades', 'assignment_key' => $assignmentKey])
            ->with('success', 'Kategori penilaian berhasil dihapus.');
    }

    public function bulkSaveGrades(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'scores' => ['nullable', 'array'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $categories = GradeCategory::where('school_id', $schoolId)
            ->where('standard_link_id', $classId)
            ->where('subject_id', $subjectId)
            ->get()
            ->keyBy('id');

        $validStudentIds = StudentAcademic::where('school_id', $schoolId)
            ->where('standardLink_id', $classId)
            ->pluck('user_id')
            ->flip()
            ->all();

        $savedCount = 0;

        DB::transaction(function () use ($validated, $schoolId, $academicYear, $classId, $subjectId, $categories, $validStudentIds, &$savedCount) {
            foreach (($validated['scores'] ?? []) as $studentId => $catScores) {
                $sid = (int) $studentId;
                if (! isset($validStudentIds[$sid]) || ! is_array($catScores)) {
                    continue;
                }

                foreach ($catScores as $catId => $rawScore) {
                    $cid = (int) $catId;
                    $category = $categories->get($cid);
                    if (! $category || $rawScore === null || $rawScore === '') {
                        continue;
                    }

                    $score = max(0, min(100, (float) $rawScore));

                    StudentGrade::updateOrCreate(
                        [
                            'school_id' => $schoolId,
                            'student_id' => $sid,
                            'grade_category_id' => $cid,
                        ],
                        [
                            'academic_year_id' => $academicYear->id,
                            'standard_link_id' => $classId,
                            'subject_id' => $subjectId,
                            'category' => Str::slug($category->name, '_'),
                            'title' => $category->name,
                            'score' => $score,
                            'max_score' => $category->max_score,
                            'predicate' => StudentGrade::computePredicate($score),
                            'graded_by' => Auth::id(),
                            'graded_at' => now(),
                        ]
                    );
                    $savedCount++;
                }
            }
        });

        return redirect()->route('lms.teacher.index', ['tab' => 'grades', 'assignment_key' => $validated['assignment_key']])
            ->with('success', "{$savedCount} nilai berhasil disimpan secara massal.");
    }

    public function exportGradesCsv(Request $request)
    {
        $this->ensureStaff();

        $assignmentKey = (string) $request->query('assignment_key', '');
        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($assignmentKey);

        $schoolId = $this->tenant->id();
        $subject = Subject::where('school_id', $schoolId)->findOrFail($subjectId);
        $class = StandardLink::where('school_id', $schoolId)->with(['standard', 'section'])->findOrFail($classId);

        $categories = GradeCategory::where('school_id', $schoolId)
            ->where('standard_link_id', $classId)
            ->where('subject_id', $subjectId)
            ->orderBy('order_no')
            ->get();

        $studentIds = StudentAcademic::where('school_id', $schoolId)
            ->where('standardLink_id', $classId)
            ->pluck('user_id')
            ->unique()
            ->all();

        $students = User::where('school_id', $schoolId)
            ->whereIn('id', $studentIds ?: [-1])
            ->with('userprofile')
            ->orderBy('id')
            ->get();

        $grades = StudentGrade::where('school_id', $schoolId)
            ->where('standard_link_id', $classId)
            ->where('subject_id', $subjectId)
            ->whereNotNull('grade_category_id')
            ->get();

        $matrix = [];
        foreach ($grades as $g) {
            $matrix[$g->student_id][$g->grade_category_id] = $g->score;
        }

        $headers = ['NIS', 'Nama Siswa'];
        foreach ($categories as $cat) {
            $headers[] = $cat->name.' ('.$cat->weight.'%)';
        }
        $headers[] = 'Rata-Rata';
        $headers[] = 'Predikat';

        $lines = [implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $headers))];

        foreach ($students as $stu) {
            $name = trim(($stu->userprofile?->firstname ?? $stu->name).' '.($stu->userprofile?->lastname ?? ''));
            $row = [$stu->registration_number ?: '-', $name];
            $weightedSum = 0.0;
            $weightTotal = 0.0;

            foreach ($categories as $cat) {
                $val = $matrix[$stu->id][$cat->id] ?? null;
                $row[] = $val !== null ? (string) $val : '';
                if ($val !== null) {
                    $weightedSum += ((float) $val * (float) $cat->weight);
                    $weightTotal += (float) $cat->weight;
                }
            }

            $avg = $weightTotal > 0 ? round($weightedSum / $weightTotal, 1) : 0;
            $row[] = (string) $avg;
            $row[] = StudentGrade::computePredicate($avg);
            $lines[] = implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $row));
        }

        $filename = 'nilai-'.Str::slug($class->standard?->name.'-'.$class->section?->name.'-'.$subject->name).'.csv';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // ==================== UJIAN & TRYOUT (CREATE, EDIT, TOGGLE, DUPLICATE, DELETE) ====================

    public function storeExam(Request $request): RedirectResponse
    {
        $this->ensureStaff();

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'blueprint_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:practice,quiz,tryout,uts,uas'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'passing_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'show_result_immediately' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $blueprintId = null;
        if (! empty($validated['blueprint_id'])) {
            $bp = ExamBlueprint::where('school_id', $schoolId)->find($validated['blueprint_id']);
            $blueprintId = $bp?->id;
        }

        $exam = CbtExam::create([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYear->id,
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'blueprint_id' => $blueprintId,
            'teacher_id' => Auth::id(),
            'title' => $validated['title'],
            'type' => $validated['type'],
            'instructions' => $validated['instructions'] ?? 'Kerjakan soal dengan jujur dan teliti.',
            'duration_minutes' => (int) $validated['duration_minutes'],
            'passing_score' => (float) $validated['passing_score'],
            'max_attempts' => (int) $validated['max_attempts'],
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'show_result_immediately' => $request->has('show_result_immediately') ? $request->boolean('show_result_immediately') : true,
            'is_published' => $request->has('is_published') ? $request->boolean('is_published') : true,
        ]);

        return redirect()->route('lms.teacher.exams.questions', $exam->id)
            ->with('success', 'Ujian / Tryout berhasil dibuat! Silakan tambahkan soal di bawah ini.');
    }

    public function editExam(int $id): View
    {
        $this->ensureStaff();

        $exam = CbtExam::with(['subject', 'standardLink.standard', 'standardLink.section'])->findOrFail($id);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $assignments = $this->getAllowedAssignments($this->tenant->id(), Auth::user());
        $blueprints = ExamBlueprint::where('school_id', $this->tenant->id())->latest()->get();

        return view('portal.teacher.edit_exam', compact('exam', 'assignments', 'blueprints'));
    }

    public function updateExam(Request $request, int $id): RedirectResponse
    {
        $this->ensureStaff();

        $exam = CbtExam::findOrFail($id);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $validated = $request->validate([
            'assignment_key' => ['required', 'string'],
            'blueprint_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:practice,quiz,tryout,uts,uas'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'passing_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'show_result_immediately' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        [$classId, $subjectId] = $this->parseAndAuthorizeAssignment($validated['assignment_key']);

        $exam->update([
            'standard_link_id' => $classId,
            'subject_id' => $subjectId,
            'blueprint_id' => $validated['blueprint_id'] ?: null,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'instructions' => $validated['instructions'] ?? null,
            'duration_minutes' => (int) $validated['duration_minutes'],
            'passing_score' => (float) $validated['passing_score'],
            'max_attempts' => (int) $validated['max_attempts'],
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'show_result_immediately' => $request->has('show_result_immediately') ? $request->boolean('show_result_immediately') : true,
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()->route('lms.teacher.index', ['tab' => 'exams'])
            ->with('success', 'Pengaturan ujian berhasil diperbarui.');
    }

    public function toggleExamPublish(int $id): RedirectResponse
    {
        $this->ensureStaff();

        $exam = CbtExam::findOrFail($id);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $next = ! $exam->is_published;
        $exam->update(['is_published' => $next]);

        return back()->with('success', $next ? 'Ujian dipublikasikan ke siswa.' : 'Ujian diubah ke Draft (tersembunyi dari siswa).');
    }

    public function duplicateExam(Request $request, int $id): RedirectResponse
    {
        $this->ensureStaff();

        $source = CbtExam::with(['questions.options'])->findOrFail($id);
        $this->assertCanManageClassSubject((int) $source->standard_link_id, (int) $source->subject_id);

        $validated = $request->validate(['target_assignment_key' => ['required', 'string']]);
        [$targetClassId, $targetSubjectId] = $this->parseAndAuthorizeAssignment($validated['target_assignment_key']);

        $copy = DB::transaction(function () use ($source, $targetClassId, $targetSubjectId) {
            $newExam = CbtExam::create([
                'school_id' => $source->school_id,
                'academic_year_id' => $source->academic_year_id,
                'semester_id' => $source->semester_id,
                'standard_link_id' => $targetClassId,
                'subject_id' => $targetSubjectId,
                'blueprint_id' => null,
                'teacher_id' => Auth::id(),
                'title' => $source->title,
                'type' => $source->type,
                'instructions' => $source->instructions,
                'duration_minutes' => $source->duration_minutes,
                'passing_score' => $source->passing_score,
                'max_attempts' => $source->max_attempts,
                'shuffle_questions' => $source->shuffle_questions,
                'shuffle_options' => $source->shuffle_options,
                'show_result_immediately' => $source->show_result_immediately,
                'starts_at' => $source->starts_at,
                'ends_at' => $source->ends_at,
                'is_published' => false,
            ]);

            foreach ($source->questions as $q) {
                $newQ = CbtQuestion::create([
                    'school_id' => $source->school_id,
                    'cbt_exam_id' => $newExam->id,
                    'question_type' => $q->question_type,
                    'question_text' => $q->question_text,
                    'explanation' => $q->explanation,
                    'points' => $q->points,
                    'order_no' => $q->order_no,
                ]);

                foreach ($q->options as $opt) {
                    CbtQuestionOption::create([
                        'school_id' => $source->school_id,
                        'cbt_question_id' => $newQ->id,
                        'label' => $opt->label,
                        'option_text' => $opt->option_text,
                        'is_correct' => $opt->is_correct,
                        'order_no' => $opt->order_no,
                    ]);
                }
            }

            return $newExam;
        });

        return redirect()->route('lms.teacher.exams.questions', $copy->id)
            ->with('success', 'Paket ujian beserta seluruh soal berhasil disalin ke kelas tujuan (status: Draft).');
    }

    public function destroyExam(int $id): RedirectResponse
    {
        $this->ensureStaff();
        $exam = CbtExam::findOrFail($id);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);
        $exam->delete();

        return redirect()->route('lms.teacher.index', ['tab' => 'exams'])->with('success', 'Paket ujian berhasil dihapus.');
    }

    // ==================== SOAL, MONITORING UJIAN, ANALISIS & RESET ATTEMPT ====================

    public function manageExamQuestions(Request $request, int $examId): View
    {
        $this->ensureStaff();

        $schoolId = $this->tenant->id();
        $exam = CbtExam::with([
            'subject',
            'standardLink.standard',
            'standardLink.section',
            'questions.options',
        ])->findOrFail($examId);

        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $allAttempts = CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->with(['student.userprofile', 'answers.question'])
            ->latest('id')
            ->get();

        // Filter tampilan hasil: 'latest' (default 1 baris/siswa), 'pending' (hanya yg belum dikoreksi), 'all' (semua percobaan)
        $attemptView = (string) $request->query('attempt_view', 'latest');
        if (! in_array($attemptView, ['latest', 'pending', 'all'], true)) {
            $attemptView = 'latest';
        }

        $latestPerStudent = $allAttempts->unique('student_id')->values();
        $attempts = match ($attemptView) {
            'pending' => $latestPerStudent->filter(fn ($a) => $a->status === 'submitted')->values(),
            'all' => $allAttempts,
            default => $latestPerStudent,
        };

        $attemptCountByStudent = $allAttempts->groupBy('student_id')->map->count();
        $allAttemptsCount = $allAttempts->count();

        // Daftar siswa kelas untuk mendeteksi siapa yang BELUM mengerjakan
        $classStudentIds = StudentAcademic::where('school_id', $schoolId)
            ->where('standardLink_id', $exam->standard_link_id)
            ->pluck('user_id')
            ->unique()
            ->all();

        $attemptedStudentIds = $allAttempts->pluck('student_id')->unique()->all();
        $notStartedIds = array_values(array_diff($classStudentIds, $attemptedStudentIds));

        $notStartedStudents = User::where('school_id', $schoolId)
            ->whereIn('id', $notStartedIds ?: [-1])
            ->with('userprofile')
            ->orderBy('id')
            ->get();

        // Ringkasan tuntas vs remedial (hanya dari percobaan yang sudah final/graded)
        $bestGradedPerStudent = $allAttempts->where('status', 'graded')
            ->groupBy('student_id')
            ->map(fn ($group) => (float) $group->max('score'));

        $pendingGradeCount = $latestPerStudent->where('status', 'submitted')->count();
        $passedCount = $bestGradedPerStudent->filter(fn ($s) => $s >= (float) $exam->passing_score)->count();
        $remedialCount = $bestGradedPerStudent->filter(fn ($s) => $s < (float) $exam->passing_score)->count();

        // Analisis butir soal singkat (% jawaban benar per soal PG)
        $submittedAttemptIds = $allAttempts->whereIn('status', ['submitted', 'graded'])->pluck('id')->all();
        $questionStats = [];
        if (! empty($submittedAttemptIds)) {
            $rawStats = CbtExamAnswer::whereIn('attempt_id', $submittedAttemptIds)
                ->selectRaw('question_id, COUNT(*) as total_answered, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct_count')
                ->groupBy('question_id')
                ->get()
                ->keyBy('question_id');

            foreach ($exam->questions as $q) {
                $st = $rawStats->get($q->id);
                if ($st && (int) $st->total_answered > 0) {
                    $questionStats[$q->id] = [
                        'total' => (int) $st->total_answered,
                        'correct' => (int) $st->correct_count,
                        'percent' => round(((int) $st->correct_count / (int) $st->total_answered) * 100),
                    ];
                }
            }
        }

        return view('portal.teacher.exam_questions', compact(
            'exam',
            'attempts',
            'allAttemptsCount',
            'attemptView',
            'attemptCountByStudent',
            'notStartedStudents',
            'pendingGradeCount',
            'passedCount',
            'remedialCount',
            'questionStats'
        ));
    }

    public function storeExamQuestion(Request $request, int $examId): RedirectResponse
    {
        $this->ensureStaff();

        $exam = CbtExam::findOrFail($examId);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $validated = $request->validate([
            'question_type' => ['required', 'in:multiple_choice,essay'],
            'question_text' => ['required', 'string', 'max:5000'],
            'question_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'points' => ['required', 'numeric', 'min:1', 'max:100'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'option_a' => ['required_if:question_type,multiple_choice', 'nullable', 'string', 'max:1000'],
            'option_b' => ['required_if:question_type,multiple_choice', 'nullable', 'string', 'max:1000'],
            'option_c' => ['nullable', 'string', 'max:1000'],
            'option_d' => ['nullable', 'string', 'max:1000'],
            'option_e' => ['nullable', 'string', 'max:1000'],
            'correct_label' => ['required_if:question_type,multiple_choice', 'nullable', 'in:A,B,C,D,E'],
        ]);

        $imagePath = null;
        if ($request->hasFile('question_image')) {
            $imagePath = $request->file('question_image')->store("schools/{$exam->school_id}/examinations", 'local');
        }

        DB::transaction(function () use ($exam, $validated, $imagePath) {
            $nextOrder = ((int) CbtQuestion::where('cbt_exam_id', $exam->id)->max('order_no')) + 1;

            $question = CbtQuestion::create([
                'school_id' => $exam->school_id,
                'cbt_exam_id' => $exam->id,
                'question_type' => $validated['question_type'],
                'question_text' => $validated['question_text'],
                'image_path' => $imagePath,
                'explanation' => $validated['explanation'] ?? null,
                'points' => (float) $validated['points'],
                'order_no' => $nextOrder,
            ]);

            if ($validated['question_type'] === 'multiple_choice') {
                $this->syncQuestionOptions($question, $validated);
            }
        });

        return back()->with('success', 'Soal berhasil ditambahkan ke paket ujian.');
    }

    public function downloadQuestionsTemplate(int $examId)
    {
        $this->ensureStaff();

        $exam = CbtExam::findOrFail($examId);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $csv = "tipe,pertanyaan,bobot,opsi_a,opsi_b,opsi_c,opsi_d,opsi_e,kunci,pembahasan\n".
               "multiple_choice,\"Berapakah hasil dari \$2^3 + \\sqrt{16}\$?\",20,10,12,14,16,,B,\"\$2^3 = 8\$ dan \$\\sqrt{16} = 4\$, sehingga \$8 + 4 = 12\$\"\n".
               "essay,\"Jelaskan langkah menyelesaikan persamaan kuadrat \$x^2 - 5x + 6 = 0\$!\",20,,,,,,,\"Faktorkan menjadi \$(x-2)(x-3)=0\$, sehingga \$x=2\$ atau \$x=3\$\"\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-soal.csv"',
        ]);
    }

    public function importQuestionsCsv(Request $request, int $examId): RedirectResponse
    {
        $this->ensureStaff();

        $exam = CbtExam::findOrFail($examId);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Gagal membaca file CSV soal.');
        }

        $imported = 0;
        $skipped = 0;
        $rowIdx = 0;

        DB::transaction(function () use ($handle, $exam, &$imported, &$skipped, &$rowIdx) {
            $nextOrder = ((int) CbtQuestion::where('cbt_exam_id', $exam->id)->max('order_no')) + 1;

            while (($row = fgetcsv($handle)) !== false) {
                $rowIdx++;
                if ($rowIdx === 1 && isset($row[0]) && str_contains(strtolower($row[0]), 'tipe')) {
                    continue;
                }

                $rawType = strtolower(trim((string) ($row[0] ?? 'multiple_choice')));
                $type = in_array($rawType, ['essay', 'uraian'], true) ? 'essay' : 'multiple_choice';
                $text = trim((string) ($row[1] ?? ''));
                $points = (float) ($row[2] ?? 20);
                if ($points <= 0 || $points > 100) {
                    $points = 20;
                }

                if ($text === '') {
                    $skipped++;
                    continue;
                }

                $optA = trim((string) ($row[3] ?? ''));
                $optB = trim((string) ($row[4] ?? ''));
                if ($type === 'multiple_choice' && ($optA === '' || $optB === '')) {
                    $skipped++;
                    continue;
                }

                $correctLabel = strtoupper(trim((string) ($row[8] ?? 'A')));
                if (! in_array($correctLabel, ['A', 'B', 'C', 'D', 'E'], true)) {
                    $correctLabel = 'A';
                }

                $question = CbtQuestion::create([
                    'school_id' => $exam->school_id,
                    'cbt_exam_id' => $exam->id,
                    'question_type' => $type,
                    'question_text' => $text,
                    'explanation' => trim((string) ($row[9] ?? '')) ?: null,
                    'points' => $points,
                    'order_no' => $nextOrder++,
                ]);

                if ($type === 'multiple_choice') {
                    $this->syncQuestionOptions($question, [
                        'option_a' => $optA,
                        'option_b' => $optB,
                        'option_c' => trim((string) ($row[5] ?? '')) ?: null,
                        'option_d' => trim((string) ($row[6] ?? '')) ?: null,
                        'option_e' => trim((string) ($row[7] ?? '')) ?: null,
                        'correct_label' => $correctLabel,
                    ]);
                }

                $imported++;
            }
        });

        fclose($handle);

        return back()->with('success', "Import soal selesai: {$imported} soal berhasil ditambahkan, {$skipped} baris dilewati.");
    }

    public function editExamQuestion(int $examId, int $questionId): View
    {
        $this->ensureStaff();

        $exam = CbtExam::with(['subject', 'standardLink.standard', 'standardLink.section'])->findOrFail($examId);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $question = CbtQuestion::with('options')->where('cbt_exam_id', $exam->id)->findOrFail($questionId);
        $optionsByLabel = $question->options->keyBy('label');
        $correctLabel = $question->options->firstWhere('is_correct', true)?->label ?? 'A';

        return view('portal.teacher.edit_question', compact('exam', 'question', 'optionsByLabel', 'correctLabel'));
    }

    public function updateExamQuestion(Request $request, int $examId, int $questionId): RedirectResponse
    {
        $this->ensureStaff();

        $exam = CbtExam::findOrFail($examId);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        $question = CbtQuestion::where('cbt_exam_id', $exam->id)->findOrFail($questionId);

        $validated = $request->validate([
            'question_type' => ['required', 'in:multiple_choice,essay'],
            'question_text' => ['required', 'string', 'max:5000'],
            'question_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['nullable', 'boolean'],
            'points' => ['required', 'numeric', 'min:1', 'max:100'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'option_a' => ['required_if:question_type,multiple_choice', 'nullable', 'string', 'max:1000'],
            'option_b' => ['required_if:question_type,multiple_choice', 'nullable', 'string', 'max:1000'],
            'option_c' => ['nullable', 'string', 'max:1000'],
            'option_d' => ['nullable', 'string', 'max:1000'],
            'option_e' => ['nullable', 'string', 'max:1000'],
            'correct_label' => ['required_if:question_type,multiple_choice', 'nullable', 'in:A,B,C,D,E'],
        ]);

        $imagePath = $question->image_path;
        if ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('local')->delete($imagePath);
            $imagePath = null;
        }
        if ($request->hasFile('question_image')) {
            if ($imagePath) {
                Storage::disk('local')->delete($imagePath);
            }
            $imagePath = $request->file('question_image')->store("schools/{$exam->school_id}/examinations", 'local');
        }

        DB::transaction(function () use ($question, $validated, $imagePath) {
            $question->update([
                'question_type' => $validated['question_type'],
                'question_text' => $validated['question_text'],
                'image_path' => $imagePath,
                'explanation' => $validated['explanation'] ?? null,
                'points' => (float) $validated['points'],
            ]);

            if ($validated['question_type'] === 'multiple_choice') {
                $this->syncQuestionOptions($question, $validated);
            } else {
                CbtQuestionOption::where('cbt_question_id', $question->id)->delete();
            }
        });

        return redirect()->route('lms.teacher.exams.questions', $exam->id)
            ->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroyExamQuestion(int $examId, int $questionId): RedirectResponse
    {
        $this->ensureStaff();

        $exam = CbtExam::findOrFail($examId);
        $this->assertCanManageClassSubject((int) $exam->standard_link_id, (int) $exam->subject_id);

        CbtQuestion::where('cbt_exam_id', $exam->id)->findOrFail($questionId)->delete();

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    public function gradeEssay(Request $request, int $attemptId): RedirectResponse
    {
        $this->ensureStaff();

        $attempt = CbtExamAttempt::with(['exam.questions', 'answers.question'])->findOrFail($attemptId);
        $this->assertCanManageClassSubject((int) $attempt->exam->standard_link_id, (int) $attempt->exam->subject_id);

        $validated = $request->validate([
            'essay_points' => ['required', 'array'],
            'essay_feedback' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($attempt, $validated) {
            foreach ($validated['essay_points'] as $answerId => $pts) {
                $ans = CbtExamAnswer::where('attempt_id', $attempt->id)->find((int) $answerId);
                if (! $ans) {
                    continue;
                }
                $maxPts = (float) ($ans->question?->points ?? 100);
                $awarded = max(0, min($maxPts, (float) $pts));
                $ans->update([
                    'points_awarded' => $awarded,
                    'is_correct' => $awarded >= ($maxPts * 0.6),
                    'teacher_feedback' => $validated['essay_feedback'][$answerId] ?? null,
                ]);
            }

            $totalPoints = (float) $attempt->exam->questions->sum('points');
            $earnedPoints = (float) CbtExamAnswer::where('attempt_id', $attempt->id)->sum('points_awarded');
            $score = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0.0;

            $attempt->update([
                'status' => 'graded',
                'total_points' => $totalPoints,
                'earned_points' => $earnedPoints,
                'score' => $score,
            ]);

            StudentGrade::updateOrCreate(
                [
                    'school_id' => $attempt->school_id,
                    'student_id' => $attempt->student_id,
                    'cbt_exam_id' => $attempt->cbt_exam_id,
                ],
                [
                    'academic_year_id' => $attempt->exam->academic_year_id,
                    'standard_link_id' => $attempt->exam->standard_link_id,
                    'subject_id' => $attempt->exam->subject_id,
                    'category' => $attempt->exam->type === 'practice' ? 'latihan' : $attempt->exam->type,
                    'title' => $attempt->exam->title,
                    'score' => $score,
                    'max_score' => 100,
                    'predicate' => StudentGrade::computePredicate($score),
                    'graded_by' => Auth::id(),
                    'graded_at' => now(),
                ]
            );
        });

        return back()->with('success', 'Nilai essay berhasil disimpan dan skor akhir diperbarui.');
    }

    public function resetAttempt(int $attemptId): RedirectResponse
    {
        $this->ensureStaff();

        $attempt = CbtExamAttempt::with('exam')->findOrFail($attemptId);
        $this->assertCanManageClassSubject((int) $attempt->exam->standard_link_id, (int) $attempt->exam->subject_id);

        DB::transaction(function () use ($attempt) {
            CbtExamAnswer::where('attempt_id', $attempt->id)->delete();
            $attempt->delete();
        });

        return back()->with('success', 'Percobaan ujian siswa berhasil direset. Siswa kini dapat mengerjakan ulang.');
    }

    // ==================== HELPERS ====================

    private function syncQuestionOptions(CbtQuestion $question, array $validated): void
    {
        $options = [
            'A' => $validated['option_a'] ?? null,
            'B' => $validated['option_b'] ?? null,
            'C' => $validated['option_c'] ?? null,
            'D' => $validated['option_d'] ?? null,
            'E' => $validated['option_e'] ?? null,
        ];

        $existing = CbtQuestionOption::where('cbt_question_id', $question->id)->get()->keyBy('label');
        $order = 1;

        foreach ($options as $label => $text) {
            if ($text === null || trim($text) === '') {
                if ($existing->has($label)) {
                    $existing->get($label)->delete();
                }
                continue;
            }

            CbtQuestionOption::updateOrCreate(
                ['cbt_question_id' => $question->id, 'label' => $label],
                [
                    'school_id' => $question->school_id,
                    'option_text' => trim($text),
                    'is_correct' => strtoupper((string) $validated['correct_label']) === $label,
                    'order_no' => $order++,
                ]
            );
        }
    }

    /**
     * Supports both multi-row array inputs (competency[], indicator[], ...) and legacy single-row inputs.
     *
     * @return array<int, array<string, string>>
     */
    private function extractIndicators(Request $request): array
    {
        $competencies = $request->input('competency', []);
        $indicators = $request->input('indicator', []);
        $levels = $request->input('level', []);
        $forms = $request->input('question_form', []);
        $numbers = $request->input('question_numbers', []);

        if (! is_array($competencies)) {
            $competencies = [$competencies];
            $indicators = [$indicators];
            $levels = [$levels];
            $forms = [$forms];
            $numbers = [$numbers];
        }

        $result = [];
        foreach ($competencies as $idx => $comp) {
            $compStr = trim((string) $comp);
            $indStr = trim((string) ($indicators[$idx] ?? ''));
            if ($compStr === '' && $indStr === '') {
                continue;
            }
            $result[] = [
                'competency' => $compStr,
                'indicator' => $indStr,
                'level' => trim((string) ($levels[$idx] ?? 'L2')) ?: 'L2',
                'form' => trim((string) ($forms[$idx] ?? 'Pilihan Ganda')) ?: 'Pilihan Ganda',
                'numbers' => trim((string) ($numbers[$idx] ?? '-')) ?: '-',
            ];
        }

        return $result;
    }

    private function getAllowedAssignments(int $schoolId, User $user): Collection
    {
        if ((int) $user->usergroup_id === User::TEACHER_USERGROUP_ID) {
            return Teacherlink::where('school_id', $schoolId)
                ->where('teacher_id', $user->id)
                ->with(['standardLink.standard', 'standardLink.section', 'subject'])
                ->get()
                ->filter(fn ($tl) => $tl->standardLink && $tl->subject)
                ->map(fn ($tl) => (object) [
                    'key' => $tl->standardLink_id.':'.$tl->subject_id,
                    'standard_link_id' => (int) $tl->standardLink_id,
                    'subject_id' => (int) $tl->subject_id,
                    'class_name' => trim(($tl->standardLink->standard?->name ?? '').' '.($tl->standardLink->section?->name ?? '')),
                    'subject_name' => $tl->subject->name,
                ])
                ->unique('key')
                ->values();
        }

        $classes = StandardLink::where('school_id', $schoolId)->with(['standard', 'section'])->get();
        $subjects = Subject::where('school_id', $schoolId)->orderBy('name')->get();

        $pairs = collect();
        foreach ($classes as $cls) {
            foreach ($subjects as $sub) {
                if ((int) $sub->standard_id === (int) $cls->standard_id && (int) $sub->section_id === (int) $cls->section_id) {
                    $pairs->push((object) [
                        'key' => $cls->id.':'.$sub->id,
                        'standard_link_id' => (int) $cls->id,
                        'subject_id' => (int) $sub->id,
                        'class_name' => trim(($cls->standard?->name ?? '').' '.($cls->section?->name ?? '')),
                        'subject_name' => $sub->name,
                    ]);
                }
            }
        }

        if ($pairs->isEmpty()) {
            foreach ($classes as $cls) {
                foreach ($subjects as $sub) {
                    $pairs->push((object) [
                        'key' => $cls->id.':'.$sub->id,
                        'standard_link_id' => (int) $cls->id,
                        'subject_id' => (int) $sub->id,
                        'class_name' => trim(($cls->standard?->name ?? '').' '.($cls->section?->name ?? '')),
                        'subject_name' => $sub->name,
                    ]);
                }
            }
        }

        return $pairs->unique('key')->values();
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseAndAuthorizeAssignment(string $assignmentKey): array
    {
        $parts = explode(':', $assignmentKey);
        if (count($parts) !== 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            abort(422, 'Pilihan kelas dan mata pelajaran tidak valid.');
        }

        $classId = (int) $parts[0];
        $subjectId = (int) $parts[1];

        $this->assertCanManageClassSubject($classId, $subjectId);

        return [$classId, $subjectId];
    }

    private function assertCanManageClassSubject(int $classId, int $subjectId): void
    {
        $schoolId = $this->tenant->id();
        $user = Auth::user();

        StandardLink::where('school_id', $schoolId)->findOrFail($classId);
        Subject::where('school_id', $schoolId)->findOrFail($subjectId);

        if ((int) $user->usergroup_id === User::TEACHER_USERGROUP_ID) {
            $assigned = Teacherlink::where('school_id', $schoolId)
                ->where('teacher_id', $user->id)
                ->where('standardLink_id', $classId)
                ->where('subject_id', $subjectId)
                ->exists();

            if (! $assigned) {
                abort(403, 'Anda hanya dapat mengelola kelas dan mata pelajaran yang ditugaskan kepada Anda.');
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
}
