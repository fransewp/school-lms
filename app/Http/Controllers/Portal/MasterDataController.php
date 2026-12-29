<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolUser;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use App\Models\Userprofile;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function index(Request $request): View
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $tab = $request->query('tab', 'teachers');
        if (! in_array($tab, ['teachers', 'students', 'classes', 'subjects', 'assignments', 'academic_years'], true)) {
            $tab = 'teachers';
        }

        $search = trim((string) $request->query('q', ''));
        $filterClassId = $request->filled('class_id') ? (int) $request->query('class_id') : null;
        $filterGender = in_array($request->query('gender'), ['male', 'female'], true) ? (string) $request->query('gender') : '';
        $filterStatus = in_array($request->query('status'), ['active', 'inactive'], true) ? (string) $request->query('status') : '';
        $filterTeacherId = $request->filled('teacher_id') ? (int) $request->query('teacher_id') : null;
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $academicYearsQuery = AcademicYear::where('school_id', $schoolId)->orderByDesc('status')->orderByDesc('id');
        $activeYear = (clone $academicYearsQuery)->where('status', 1)->first() ?? (clone $academicYearsQuery)->first();

        $allTeachers = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::TEACHER_USERGROUP_ID)
            ->with('userprofile')
            ->orderByDesc('id')
            ->get();

        $allClasses = StandardLink::where('school_id', $schoolId)
            ->with(['standard', 'section', 'teacher.userprofile', 'academicYear'])
            ->orderBy('id')
            ->get();

        $allSubjects = Subject::where('school_id', $schoolId)
            ->with(['standard', 'section', 'academicYear'])
            ->orderBy('name')
            ->get();

        $classStudentCounts = StudentAcademic::where('school_id', $schoolId)
            ->selectRaw('standardLink_id, COUNT(DISTINCT user_id) as total')
            ->groupBy('standardLink_id')
            ->pluck('total', 'standardLink_id');

        $teachersQuery = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::TEACHER_USERGROUP_ID)
            ->with('userprofile')
            ->when($tab === 'teachers' && $search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('email', 'like', "%{$search}%")
                        ->orWhere('registration_number', 'like', "%{$search}%")
                        ->orWhere('mobile_no', 'like', "%{$search}%")
                        ->orWhereHas('userprofile', fn ($p) => $p->where('firstname', 'like', "%{$search}%")->orWhere('lastname', 'like', "%{$search}%"));
                });
            })
            ->when($tab === 'teachers' && $filterGender !== '', fn ($q) => $q->whereHas('userprofile', fn ($p) => $p->where('gender', $filterGender)))
            ->when($tab === 'teachers' && $filterStatus !== '', fn ($q) => $q->where('status', $filterStatus))
            ->orderByDesc('id');

        $studentsQuery = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->with(['userprofile', 'studentAcademicLatest.standardLink.standard', 'studentAcademicLatest.standardLink.section'])
            ->when($tab === 'students' && $search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('email', 'like', "%{$search}%")
                        ->orWhere('registration_number', 'like', "%{$search}%")
                        ->orWhere('mobile_no', 'like', "%{$search}%")
                        ->orWhereHas('userprofile', fn ($p) => $p
                            ->where('firstname', 'like', "%{$search}%")
                            ->orWhere('lastname', 'like', "%{$search}%")
                            ->orWhere('EMIS_number', 'like', "%{$search}%")
                            ->orWhere('parent_name', 'like', "%{$search}%")
                            ->orWhere('alternate_no', 'like', "%{$search}%"));
                });
            })
            ->when($tab === 'students' && $filterClassId, function ($q) use ($schoolId, $filterClassId) {
                $studentIds = StudentAcademic::where('school_id', $schoolId)
                    ->where('standardLink_id', $filterClassId)
                    ->pluck('user_id');
                $q->whereIn('id', $studentIds);
            })
            ->when($tab === 'students' && $filterGender !== '', fn ($q) => $q->whereHas('userprofile', fn ($p) => $p->where('gender', $filterGender)))
            ->when($tab === 'students' && $filterStatus !== '', fn ($q) => $q->where('status', $filterStatus))
            ->orderByDesc('id');

        $classesQuery = StandardLink::where('school_id', $schoolId)
            ->with(['standard', 'section', 'teacher.userprofile', 'academicYear'])
            ->when($tab === 'classes' && $search !== '', function ($q) use ($search) {
                $q->where('stream', 'like', "%{$search}%")
                    ->orWhereHas('standard', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('section', fn ($s) => $s->where('name', 'like', "%{$search}%"));
            })
            ->when($tab === 'classes' && $filterStatus !== '', fn ($q) => $q->where('status', $filterStatus === 'active' ? 1 : 0))
            ->orderBy('id');

        $subjectsQuery = Subject::where('school_id', $schoolId)
            ->with(['standard', 'section', 'academicYear'])
            ->when($tab === 'subjects' && $search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
            ->when($tab === 'subjects' && $filterClassId, function ($q) use ($allClasses, $filterClassId) {
                $cls = $allClasses->firstWhere('id', $filterClassId);
                if ($cls) {
                    $q->where('standard_id', $cls->standard_id)->where('section_id', $cls->section_id);
                }
            })
            ->when($tab === 'subjects' && $filterStatus !== '', fn ($q) => $q->where('status', $filterStatus === 'active' ? 1 : 0))
            ->orderBy('name');

        $assignmentsQuery = Teacherlink::where('school_id', $schoolId)
            ->with(['teacher.userprofile', 'standardLink.standard', 'standardLink.section', 'subject'])
            ->when($tab === 'assignments' && $filterTeacherId, fn ($q) => $q->where('teacher_id', $filterTeacherId))
            ->when($tab === 'assignments' && $filterClassId, fn ($q) => $q->where('standardLink_id', $filterClassId))
            ->orderByDesc('id');

        $counts = [
            'teachers' => $allTeachers->count(),
            'students' => User::where('school_id', $schoolId)->where('usergroup_id', User::STUDENT_USERGROUP_ID)->count(),
            'classes' => $allClasses->count(),
            'subjects' => $allSubjects->count(),
            'assignments' => Teacherlink::where('school_id', $schoolId)->count(),
            'academic_years' => AcademicYear::where('school_id', $schoolId)->count(),
        ];

        $teachers = $teachersQuery->paginate($perPage)->withQueryString();
        $students = $studentsQuery->paginate($perPage)->withQueryString();
        $classesList = $classesQuery->paginate($perPage)->withQueryString();
        $subjectsList = $subjectsQuery->paginate($perPage)->withQueryString();
        $assignments = $assignmentsQuery->paginate($perPage)->withQueryString();
        $academicYears = $academicYearsQuery->paginate($perPage)->withQueryString();

        // Keep full collections for form dropdowns
        $classes = $allClasses;
        $subjects = $allSubjects;
        $teacherOptions = $allTeachers;

        $editId = $request->filled('edit_id') ? (int) $request->query('edit_id') : null;
        $editingTeacher = ($tab === 'teachers' && $editId) ? User::where('school_id', $schoolId)->where('usergroup_id', User::TEACHER_USERGROUP_ID)->with('userprofile')->find($editId) : null;
        $editingStudent = ($tab === 'students' && $editId) ? User::where('school_id', $schoolId)->where('usergroup_id', User::STUDENT_USERGROUP_ID)->with(['userprofile', 'studentAcademicLatest'])->find($editId) : null;
        $editingClass = ($tab === 'classes' && $editId) ? $allClasses->firstWhere('id', $editId) : null;
        $editingSubject = ($tab === 'subjects' && $editId) ? $allSubjects->firstWhere('id', $editId) : null;
        $editingAcademicYear = ($tab === 'academic_years' && $editId) ? AcademicYear::where('school_id', $schoolId)->find($editId) : null;

        return view('portal.admin.master', compact(
            'tab',
            'search',
            'filterClassId',
            'filterGender',
            'filterStatus',
            'filterTeacherId',
            'perPage',
            'classStudentCounts',
            'counts',
            'academicYears',
            'activeYear',
            'teachers',
            'teacherOptions',
            'students',
            'classes',
            'classesList',
            'subjects',
            'subjectsList',
            'assignments',
            'editingTeacher',
            'editingStudent',
            'editingClass',
            'editingSubject',
            'editingAcademicYear'
        ));
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'registration_number' => trim((string) $request->input('registration_number')) ?: null,
        ]);

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'registration_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'registration_number')->where('school_id', $schoolId)],
            'gender' => ['nullable', 'in:male,female'],
            'date_of_birth' => ['nullable', 'date'],
            'mobile_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'registration_number.unique' => 'NIP sudah terdaftar di sekolah ini.',
        ]);

        $parts = preg_split('/\s+/', trim($validated['fullname']), 2);
        $first = $parts[0] ?? $validated['fullname'];
        $last = $parts[1] ?? '';

        DB::transaction(function () use ($validated, $schoolId, $first, $last) {
            $username = $this->generateUniqueUsername($first);
            $nip = $validated['registration_number'] ?: ('NIP-'.date('Y').'-'.rand(100, 999));

            $user = User::create([
                'school_id' => $schoolId,
                'usergroup_id' => User::TEACHER_USERGROUP_ID,
                'name' => $username,
                'email' => strtolower($validated['email']),
                'mobile_no' => $validated['mobile_no'] ?? null,
                'registration_number' => $nip,
                'password' => Hash::make($validated['password'] ?: 'password123'),
                'status' => 'active',
                'email_verified' => 1,
                'email_verified_at' => now(),
            ]);

            Userprofile::create([
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'usergroup_id' => User::TEACHER_USERGROUP_ID,
                'firstname' => $first,
                'lastname' => $last,
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
                'status' => 'active',
                'registration_number' => $nip,
            ]);

            SchoolUser::create([
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'usergroup_id' => User::TEACHER_USERGROUP_ID,
                'role' => 'teacher',
                'status' => 'active',
                'is_default' => true,
            ]);
        });

        return redirect()->route('lms.admin.master', ['tab' => 'teachers'])
            ->with('success', 'Guru baru berhasil ditambahkan.');
    }

    public function updateTeacher(Request $request, int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $teacher = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::TEACHER_USERGROUP_ID)
            ->findOrFail($id);

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email,'.$teacher->id],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'in:male,female'],
            'date_of_birth' => ['nullable', 'date'],
            'mobile_no' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $parts = preg_split('/\s+/', trim($validated['fullname']), 2);
        $first = $parts[0] ?? $validated['fullname'];
        $last = $parts[1] ?? '';

        DB::transaction(function () use ($teacher, $validated, $schoolId, $first, $last) {
            $updateData = [
                'email' => strtolower($validated['email']),
                'mobile_no' => $validated['mobile_no'] ?? null,
                'registration_number' => $validated['registration_number'] ?: null,
            ];
            if (! empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }
            $teacher->update($updateData);

            Userprofile::updateOrCreate(
                ['user_id' => $teacher->id],
                [
                    'school_id' => $schoolId,
                    'usergroup_id' => User::TEACHER_USERGROUP_ID,
                    'firstname' => $first,
                    'lastname' => $last,
                    'gender' => $validated['gender'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'registration_number' => $validated['registration_number'] ?: null,
                    'status' => 'active',
                ]
            );
        });

        return redirect()->route('lms.admin.master', ['tab' => 'teachers'])
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function storeStudent(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'registration_number' => trim((string) $request->input('registration_number')) ?: null,
        ]);

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'registration_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'registration_number')->where('school_id', $schoolId)],
            'nisn' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'mobile_no' => ['nullable', 'string', 'max:30'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'standard_link_id' => ['required', 'integer'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
            'registration_number.unique' => 'NIS sudah terdaftar di sekolah ini.',
        ]);

        $class = StandardLink::where('school_id', $schoolId)->findOrFail($validated['standard_link_id']);
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $parts = preg_split('/\s+/', trim($validated['fullname']), 2);
        $first = $parts[0] ?? $validated['fullname'];
        $last = $parts[1] ?? '';

        DB::transaction(function () use ($validated, $schoolId, $class, $academicYear, $first, $last) {
            $username = $this->generateUniqueUsername($first);
            $nis = $validated['registration_number'] ?: ('NIS-'.date('Y').'-'.rand(1000, 9999));

            $user = User::create([
                'school_id' => $schoolId,
                'usergroup_id' => User::STUDENT_USERGROUP_ID,
                'name' => $username,
                'email' => strtolower($validated['email']),
                'mobile_no' => $validated['mobile_no'] ?? null,
                'registration_number' => $nis,
                'password' => Hash::make($validated['password'] ?: 'password123'),
                'status' => 'active',
                'email_verified' => 1,
                'email_verified_at' => now(),
            ]);

            Userprofile::create([
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'usergroup_id' => User::STUDENT_USERGROUP_ID,
                'firstname' => $first,
                'lastname' => $last,
                'gender' => $validated['gender'] ?? null,
                'birth_place' => $validated['birth_place'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'parent_name' => $validated['parent_name'] ?? null,
                'alternate_no' => $validated['parent_phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'EMIS_number' => $validated['nisn'] ?? null,
                'status' => 'active',
                'registration_number' => $nis,
            ]);

            SchoolUser::create([
                'school_id' => $schoolId,
                'user_id' => $user->id,
                'usergroup_id' => User::STUDENT_USERGROUP_ID,
                'role' => 'student',
                'status' => 'active',
                'is_default' => true,
            ]);

            StudentAcademic::create([
                'school_id' => $schoolId,
                'academic_year_id' => $academicYear->id,
                'user_id' => $user->id,
                'standardLink_id' => $class->id,
                'roll_number' => $nis,
            ]);
        });

        return redirect()->route('lms.admin.master', ['tab' => 'students'])
            ->with('success', 'Siswa baru berhasil ditambahkan.');
    }

    public function updateStudent(Request $request, int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $student = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->findOrFail($id);

        $validated = $request->validate([
            'fullname' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email,'.$student->id],
            'registration_number' => ['nullable', 'string', 'max:50'],
            'nisn' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'mobile_no' => ['nullable', 'string', 'max:30'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'standard_link_id' => ['required', 'integer'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $class = StandardLink::where('school_id', $schoolId)->findOrFail($validated['standard_link_id']);
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $parts = preg_split('/\s+/', trim($validated['fullname']), 2);
        $first = $parts[0] ?? $validated['fullname'];
        $last = $parts[1] ?? '';

        DB::transaction(function () use ($student, $validated, $schoolId, $class, $academicYear, $first, $last) {
            $updateData = [
                'email' => strtolower($validated['email']),
                'mobile_no' => $validated['mobile_no'] ?? null,
                'registration_number' => $validated['registration_number'] ?: null,
            ];
            if (! empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }
            $student->update($updateData);

            Userprofile::updateOrCreate(
                ['user_id' => $student->id],
                [
                    'school_id' => $schoolId,
                    'usergroup_id' => User::STUDENT_USERGROUP_ID,
                    'firstname' => $first,
                    'lastname' => $last,
                    'gender' => $validated['gender'] ?? null,
                    'birth_place' => $validated['birth_place'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'parent_name' => $validated['parent_name'] ?? null,
                    'alternate_no' => $validated['parent_phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'EMIS_number' => $validated['nisn'] ?? null,
                    'registration_number' => $validated['registration_number'] ?: null,
                    'status' => 'active',
                ]
            );

            StudentAcademic::updateOrCreate(
                [
                    'school_id' => $schoolId,
                    'academic_year_id' => $academicYear->id,
                    'user_id' => $student->id,
                ],
                [
                    'standardLink_id' => $class->id,
                    'roll_number' => $validated['registration_number'] ?: null,
                ]
            );
        });

        return redirect()->route('lms.admin.master', ['tab' => 'students'])
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'standard_name' => ['required', 'string', 'max:50'],
            'section_name' => ['required', 'string', 'max:50'],
            'stream' => ['nullable', 'string', 'max:50'],
            'class_teacher_id' => ['required', 'integer'],
        ]);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        // Ensure teacher belongs to active school
        User::where('school_id', $schoolId)->where('id', $validated['class_teacher_id'])->firstOrFail();

        $slug = 'sch-'.$schoolId.'-'.Str::slug($validated['standard_name']);
        $standard = Standard::firstOrCreate(
            ['school_id' => $schoolId, 'name' => trim($validated['standard_name'])],
            ['slug' => $slug, 'order' => 1, 'status' => 1]
        );

        $section = Section::firstOrCreate(
            ['school_id' => $schoolId, 'name' => trim($validated['section_name'])],
            ['status' => 1]
        );

        StandardLink::updateOrCreate(
            [
                'school_id' => $schoolId,
                'academic_year_id' => $academicYear->id,
                'standard_id' => $standard->id,
                'section_id' => $section->id,
            ],
            [
                'class_teacher_id' => $validated['class_teacher_id'],
                'stream' => $validated['stream'] ?? null,
                'status' => 1,
            ]
        );

        return redirect()->route('lms.admin.master', ['tab' => 'classes'])
            ->with('success', 'Kelas baru berhasil ditambahkan.');
    }

    public function updateClass(Request $request, int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $class = StandardLink::where('school_id', $schoolId)->findOrFail($id);

        $validated = $request->validate([
            'standard_name' => ['required', 'string', 'max:50'],
            'section_name' => ['required', 'string', 'max:50'],
            'stream' => ['nullable', 'string', 'max:50'],
            'class_teacher_id' => ['required', 'integer'],
        ]);

        User::where('school_id', $schoolId)->where('id', $validated['class_teacher_id'])->firstOrFail();

        $slug = 'sch-'.$schoolId.'-'.Str::slug($validated['standard_name']);
        $standard = Standard::firstOrCreate(
            ['school_id' => $schoolId, 'name' => trim($validated['standard_name'])],
            ['slug' => $slug, 'order' => 1, 'status' => 1]
        );

        $section = Section::firstOrCreate(
            ['school_id' => $schoolId, 'name' => trim($validated['section_name'])],
            ['status' => 1]
        );

        $class->update([
            'standard_id' => $standard->id,
            'section_id' => $section->id,
            'class_teacher_id' => $validated['class_teacher_id'],
            'stream' => $validated['stream'] ?? null,
        ]);

        return redirect()->route('lms.admin.master', ['tab' => 'classes'])
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function toggleClassStatus(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $class = StandardLink::where('school_id', $schoolId)->findOrFail($id);
        $next = $class->status ? 0 : 1;
        $class->update(['status' => $next]);

        return redirect()->route('lms.admin.master', ['tab' => 'classes'])
            ->with('success', $next ? 'Kelas diaktifkan kembali.' : 'Kelas dinonaktifkan.');
    }

    public function destroyClass(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        StandardLink::where('school_id', $schoolId)->findOrFail($id)->delete();

        return redirect()->route('lms.admin.master', ['tab' => 'classes'])
            ->with('success', 'Kelas berhasil dihapus.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:30'],
            'standard_link_ids' => ['required_without:standard_link_id', 'array', 'min:1'],
            'standard_link_ids.*' => ['integer'],
            'standard_link_id' => ['required_without:standard_link_ids', 'integer'],
            'type' => ['required', 'in:core,elective,exam'],
            'teacher_id' => ['nullable', 'integer'],
        ]);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $classIds = ! empty($validated['standard_link_ids'])
            ? array_values(array_unique(array_map('intval', $validated['standard_link_ids'])))
            : [(int) $validated['standard_link_id']];

        $classes = StandardLink::where('school_id', $schoolId)
            ->whereIn('id', $classIds)
            ->get();

        if ($classes->isEmpty()) {
            return back()->withErrors(['standard_link_ids' => 'Pilih minimal 1 kelas yang valid.'])->withInput();
        }

        $teacherId = null;
        if (! empty($validated['teacher_id'])) {
            $teacherId = User::where('school_id', $schoolId)->findOrFail($validated['teacher_id'])->id;
        }

        $subjectName = trim($validated['name']);
        $subjectCode = $validated['code'] ? strtoupper(trim($validated['code'])) : null;

        DB::transaction(function () use ($classes, $schoolId, $academicYear, $subjectName, $subjectCode, $validated, $teacherId) {
            foreach ($classes as $class) {
                $subject = Subject::updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'academic_year_id' => $academicYear->id,
                        'standard_id' => $class->standard_id,
                        'section_id' => $class->section_id,
                        'name' => $subjectName,
                    ],
                    [
                        'code' => $subjectCode,
                        'type' => $validated['type'],
                        'status' => 1,
                    ]
                );

                if ($teacherId) {
                    Teacherlink::updateOrCreate(
                        [
                            'school_id' => $schoolId,
                            'academic_year_id' => $academicYear->id,
                            'standardLink_id' => $class->id,
                            'subject_id' => $subject->id,
                            'teacher_id' => $teacherId,
                        ],
                        ['status' => 1]
                    );
                }
            }
        });

        $count = $classes->count();

        return redirect()->route('lms.admin.master', ['tab' => 'subjects'])
            ->with('success', "Mata pelajaran \"{$subjectName}\" berhasil ditambahkan ke {$count} kelas.");
    }

    public function updateSubject(Request $request, int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $subject = Subject::where('school_id', $schoolId)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:30'],
            'standard_link_id' => ['required', 'integer'],
            'type' => ['required', 'in:core,elective,exam'],
        ]);

        $class = StandardLink::where('school_id', $schoolId)->findOrFail($validated['standard_link_id']);

        $subject->update([
            'standard_id' => $class->standard_id,
            'section_id' => $class->section_id,
            'name' => trim($validated['name']),
            'code' => $validated['code'] ? strtoupper(trim($validated['code'])) : null,
            'type' => $validated['type'],
        ]);

        return redirect()->route('lms.admin.master', ['tab' => 'subjects'])
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function toggleSubjectStatus(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $subject = Subject::where('school_id', $schoolId)->findOrFail($id);
        $next = $subject->status ? 0 : 1;
        $subject->update(['status' => $next]);

        return redirect()->route('lms.admin.master', ['tab' => 'subjects'])
            ->with('success', $next ? 'Mata pelajaran diaktifkan.' : 'Mata pelajaran dinonaktifkan.');
    }

    public function storeAcademicYear(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'set_active' => ['nullable', 'boolean'],
        ]);

        $schoolId = $this->tenant->id();

        DB::transaction(function () use ($validated, $schoolId, $request) {
            if ($request->boolean('set_active')) {
                AcademicYear::where('school_id', $schoolId)->update(['status' => 0]);
            }

            AcademicYear::create([
                'school_id' => $schoolId,
                'name' => trim($validated['name']),
                'description' => 'Tahun Pelajaran '.trim($validated['name']),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $request->boolean('set_active') ? 1 : 0,
            ]);
        });

        return redirect()->route('lms.admin.master', ['tab' => 'academic_years'])
            ->with('success', 'Tahun ajaran baru berhasil ditambahkan.');
    }

    public function updateAcademicYear(Request $request, int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $ay = AcademicYear::where('school_id', $schoolId)->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'set_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $schoolId, $ay, $request) {
            if ($request->boolean('set_active')) {
                AcademicYear::where('school_id', $schoolId)->update(['status' => 0]);
            }

            $ay->update([
                'name' => trim($validated['name']),
                'description' => 'Tahun Pelajaran '.trim($validated['name']),
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'status' => $request->boolean('set_active') ? 1 : (int) $ay->status,
            ]);
        });

        return redirect()->route('lms.admin.master', ['tab' => 'academic_years'])
            ->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function activateAcademicYear(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $ay = AcademicYear::where('school_id', $schoolId)->findOrFail($id);

        DB::transaction(function () use ($schoolId, $ay) {
            AcademicYear::where('school_id', $schoolId)->update(['status' => 0]);
            $ay->update(['status' => 1]);
        });

        return redirect()->route('lms.admin.master', ['tab' => 'academic_years'])
            ->with('success', "Tahun ajaran {$ay->name} berhasil diaktifkan.");
    }

    public function destroyAcademicYear(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $ay = AcademicYear::where('school_id', $schoolId)->findOrFail($id);

        if ($ay->status) {
            return back()->with('error', 'Tidak dapat menghapus tahun ajaran yang sedang aktif.');
        }

        $ay->delete();

        return redirect()->route('lms.admin.master', ['tab' => 'academic_years'])
            ->with('success', 'Tahun ajaran berhasil dihapus.');
    }

    public function destroyUser(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $target = User::where('school_id', $schoolId)->findOrFail($id);

        if ((int) $target->id === (int) Auth::id()) {
            return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
        }

        $target->delete();

        return back()->with('success', 'Data pengguna berhasil dihapus.');
    }

    public function resetUserPassword(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $target = User::where('school_id', $schoolId)->findOrFail($id);
        $target->update(['password' => Hash::make('password123')]);

        return back()->with('success', "Password {$target->email} berhasil direset menjadi: password123");
    }

    public function toggleUserStatus(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $target = User::where('school_id', $schoolId)->findOrFail($id);

        if ((int) $target->id === (int) Auth::id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $nextStatus = $target->status === 'active' ? 'inactive' : 'active';

        DB::transaction(function () use ($target, $schoolId, $nextStatus) {
            $target->update(['status' => $nextStatus]);
            Userprofile::where('user_id', $target->id)->update(['status' => $nextStatus]);
            SchoolUser::where('school_id', $schoolId)
                ->where('user_id', $target->id)
                ->update(['status' => $nextStatus]);
        });

        return back()->with('success', $nextStatus === 'active'
            ? "Akun {$target->email} berhasil diaktifkan kembali."
            : "Akun {$target->email} berhasil dinonaktifkan (tidak dapat login).");
    }

    public function assignStudentClass(Request $request, int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'standard_link_id' => ['required', 'integer'],
        ]);

        $schoolId = $this->tenant->id();
        $student = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->findOrFail($id);

        $class = StandardLink::where('school_id', $schoolId)->findOrFail($validated['standard_link_id']);
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        StudentAcademic::updateOrCreate(
            [
                'school_id' => $schoolId,
                'academic_year_id' => $academicYear->id,
                'user_id' => $student->id,
            ],
            [
                'standardLink_id' => $class->id,
                'roll_number' => $student->registration_number,
            ]
        );

        return redirect()->route('lms.admin.master', ['tab' => 'students'])
            ->with('success', 'Kelas siswa berhasil diperbarui.');
    }

    public function downloadStudentsTemplate()
    {
        $this->ensureAdmin();

        $csv = "nama_lengkap,email,nis,nisn,gender,tanggal_lahir,no_hp_siswa,nama_ortu,no_hp_ortu,alamat,password\n".
               "Budi Santoso,budi.baru@smaharapan.co.id,NIS-2026-101,0081234561,male,2009-05-14,081234567890,Slamet Santoso,081234567891,Jl. Dhoho No. 10 Kediri,password123\n".
               "Ani Wijaya,ani.baru@smaharapan.co.id,NIS-2026-102,0081234562,female,2009-08-22,085612345678,Sri Rahayu,085612345679,Jl. Brawijaya No. 5 Kediri,password123\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-siswa.csv"',
        ]);
    }

    public function importStudentsCsv(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'standard_link_id' => ['required', 'integer'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $schoolId = $this->tenant->id();
        $class = StandardLink::where('school_id', $schoolId)->findOrFail($validated['standard_link_id']);
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Gagal membaca file CSV.');
        }

        $imported = 0;
        $skipped = 0;
        $rowIndex = 0;

        DB::transaction(function () use ($handle, $schoolId, $class, $academicYear, &$imported, &$skipped, &$rowIndex) {
            while (($row = fgetcsv($handle)) !== false) {
                $rowIndex++;
                if ($rowIndex === 1 && isset($row[1]) && str_contains(strtolower($row[1]), 'email')) {
                    continue; // skip header
                }
                $fullname = trim((string) ($row[0] ?? ''));
                $email = strtolower(trim((string) ($row[1] ?? '')));
                $nis = trim((string) ($row[2] ?? '')) ?: ('NIS-'.date('Y').'-'.rand(1000, 9999));

                // Support both 4-column legacy CSV and 11-column complete biodata CSV
                $isLegacy4Col = count($row) <= 4;
                $nisn = $isLegacy4Col ? null : (trim((string) ($row[3] ?? '')) ?: null);
                $rawGender = $isLegacy4Col ? '' : strtolower(trim((string) ($row[4] ?? '')));
                $gender = match ($rawGender) {
                    'l', 'lk', 'laki-laki', 'male', 'm' => 'male',
                    'p', 'pr', 'perempuan', 'female', 'f' => 'female',
                    default => null,
                };
                $dob = $isLegacy4Col ? null : (trim((string) ($row[5] ?? '')) ?: null);
                $mobileNo = $isLegacy4Col ? null : (trim((string) ($row[6] ?? '')) ?: null);
                $parentName = $isLegacy4Col ? null : (trim((string) ($row[7] ?? '')) ?: null);
                $parentPhone = $isLegacy4Col ? null : (trim((string) ($row[8] ?? '')) ?: null);
                $address = $isLegacy4Col ? null : (trim((string) ($row[9] ?? '')) ?: null);
                $rawPass = trim((string) ($isLegacy4Col ? ($row[3] ?? '') : ($row[10] ?? ''))) ?: 'password123';

                if ($fullname === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
                    $skipped++;
                    continue;
                }

                $parts = preg_split('/\s+/', $fullname, 2);
                $first = $parts[0] ?? $fullname;
                $last = $parts[1] ?? '';

                $user = User::create([
                    'school_id' => $schoolId,
                    'usergroup_id' => User::STUDENT_USERGROUP_ID,
                    'name' => $this->generateUniqueUsername($first),
                    'email' => $email,
                    'mobile_no' => $mobileNo,
                    'registration_number' => $nis,
                    'password' => Hash::make($rawPass),
                    'status' => 'active',
                    'email_verified' => 1,
                    'email_verified_at' => now(),
                ]);

                Userprofile::create([
                    'school_id' => $schoolId,
                    'user_id' => $user->id,
                    'usergroup_id' => User::STUDENT_USERGROUP_ID,
                    'firstname' => $first,
                    'lastname' => $last,
                    'gender' => $gender,
                    'date_of_birth' => $dob,
                    'parent_name' => $parentName,
                    'alternate_no' => $parentPhone,
                    'address' => $address,
                    'EMIS_number' => $nisn,
                    'status' => 'active',
                    'registration_number' => $nis,
                ]);

                SchoolUser::create([
                    'school_id' => $schoolId,
                    'user_id' => $user->id,
                    'usergroup_id' => User::STUDENT_USERGROUP_ID,
                    'role' => 'student',
                    'status' => 'active',
                    'is_default' => true,
                ]);

                StudentAcademic::create([
                    'school_id' => $schoolId,
                    'academic_year_id' => $academicYear->id,
                    'user_id' => $user->id,
                    'standardLink_id' => $class->id,
                    'roll_number' => $nis,
                ]);

                $imported++;
            }
        });

        fclose($handle);

        return redirect()->route('lms.admin.master', ['tab' => 'students'])
            ->with('success', "Import selesai: {$imported} siswa berhasil ditambahkan, {$skipped} baris dilewati.");
    }

    public function exportStudentsCsv(Request $request)
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        $filterClassId = $request->filled('class_id') ? (int) $request->query('class_id') : null;

        $students = User::where('school_id', $schoolId)
            ->where('usergroup_id', User::STUDENT_USERGROUP_ID)
            ->with(['userprofile', 'studentAcademicLatest.standardLink.standard', 'studentAcademicLatest.standardLink.section'])
            ->when($filterClassId, function ($q) use ($schoolId, $filterClassId) {
                $ids = StudentAcademic::where('school_id', $schoolId)
                    ->where('standardLink_id', $filterClassId)
                    ->pluck('user_id');
                $q->whereIn('id', $ids);
            })
            ->orderBy('id')
            ->get();

        $lines = ["nama_lengkap,email,nis,nisn,kelas,gender,tanggal_lahir,no_hp_siswa,nama_ortu,no_hp_ortu,alamat,status"];
        foreach ($students as $s) {
            $p = $s->userprofile;
            $sl = $s->studentAcademicLatest?->standardLink;
            $className = $sl ? trim(($sl->standard?->name ?? '').' '.($sl->section?->name ?? '')) : '';
            $row = [
                trim(($p?->firstname ?? $s->name).' '.($p?->lastname ?? '')),
                $s->email,
                $s->registration_number ?? '',
                $p?->EMIS_number ?? '',
                $className,
                $p?->gender ?? '',
                $p?->date_of_birth?->format('Y-m-d') ?? '',
                $s->mobile_no ?? '',
                $p?->parent_name ?? '',
                $p?->alternate_no ?? '',
                $p?->address ?? '',
                $s->status ?? 'active',
            ];
            $lines[] = implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', (string) $v).'"', $row));
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="data-siswa-'.date('Ymd').'.csv"',
        ]);
    }

    public function promoteStudentsClass(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'source_class_id' => ['required', 'integer', 'different:target_class_id'],
            'target_class_id' => ['required', 'integer'],
        ], [
            'source_class_id.different' => 'Kelas asal dan kelas tujuan harus berbeda.',
        ]);

        $schoolId = $this->tenant->id();
        $source = StandardLink::where('school_id', $schoolId)->findOrFail($validated['source_class_id']);
        $target = StandardLink::where('school_id', $schoolId)->findOrFail($validated['target_class_id']);
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        $studentIds = StudentAcademic::where('school_id', $schoolId)
            ->where('standardLink_id', $source->id)
            ->pluck('user_id')
            ->unique()
            ->all();

        $moved = 0;
        DB::transaction(function () use ($studentIds, $schoolId, $academicYear, $target, &$moved) {
            foreach ($studentIds as $sid) {
                $stu = User::where('school_id', $schoolId)->where('status', 'active')->find($sid);
                if (! $stu) {
                    continue;
                }
                StudentAcademic::updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'academic_year_id' => $academicYear->id,
                        'user_id' => $stu->id,
                    ],
                    [
                        'standardLink_id' => $target->id,
                        'roll_number' => $stu->registration_number,
                    ]
                );
                $moved++;
            }
        });

        return redirect()->route('lms.admin.master', ['tab' => 'students', 'class_id' => $target->id])
            ->with('success', "Berhasil memindahkan {$moved} siswa aktif ke kelas {$target->standard?->name} {$target->section?->name}.");
    }

    public function destroySubject(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        Subject::where('school_id', $schoolId)->findOrFail($id)->delete();

        return redirect()->route('lms.admin.master', ['tab' => 'subjects'])
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'teacher_id' => ['required', 'integer'],
            'standard_link_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
        ]);

        $schoolId = $this->tenant->id();
        $academicYear = AcademicYear::where('school_id', $schoolId)->where('status', 1)->firstOrFail();

        User::where('school_id', $schoolId)
            ->where('usergroup_id', User::TEACHER_USERGROUP_ID)
            ->findOrFail($validated['teacher_id']);
        $class = StandardLink::where('school_id', $schoolId)->findOrFail($validated['standard_link_id']);
        $subject = Subject::where('school_id', $schoolId)->findOrFail($validated['subject_id']);

        if ((int) $subject->standard_id !== (int) $class->standard_id || (int) $subject->section_id !== (int) $class->section_id) {
            return back()
                ->withErrors(['subject_id' => 'Mata pelajaran yang dipilih tidak termasuk dalam kelas tersebut.'])
                ->withInput();
        }

        Teacherlink::updateOrCreate(
            [
                'school_id' => $schoolId,
                'academic_year_id' => $academicYear->id,
                'standardLink_id' => $validated['standard_link_id'],
                'subject_id' => $validated['subject_id'],
                'teacher_id' => $validated['teacher_id'],
            ],
            ['status' => 1]
        );

        return redirect()->route('lms.admin.master', ['tab' => 'assignments'])
            ->with('success', 'Penugasan guru ke kelas & mata pelajaran berhasil disimpan.');
    }

    public function destroyAssignment(int $id): RedirectResponse
    {
        $this->ensureAdmin();

        $schoolId = $this->tenant->id();
        Teacherlink::where('school_id', $schoolId)->findOrFail($id)->delete();

        return redirect()->route('lms.admin.master', ['tab' => 'assignments'])
            ->with('success', 'Penugasan guru berhasil dihapus.');
    }

    private function generateUniqueUsername(string $base): string
    {
        $prefix = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $base)) ?: 'user';
        do {
            $candidate = $prefix.rand(1000, 99999);
        } while (User::withTrashed()->where('name', $candidate)->exists());

        return $candidate;
    }

    private function ensureAdmin(): void
    {
        $user = Auth::user();
        if (! in_array((int) $user->usergroup_id, [
            User::SITEADMIN_USERGROUP_ID,
            User::SCHOOLADMIN_USERGROUP_ID,
        ], true)) {
            abort(403, 'Hanya Admin Sekolah yang dapat mengakses Master Data.');
        }
    }
}
