<?php

namespace Tests\Feature\MultiTenancy;

use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtExamAttempt;
use App\Models\CbtQuestion;
use App\Models\ExamBlueprint;
use App\Models\GradeCategory;
use App\Models\Material;
use App\Models\School;
use App\Models\Section;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\PilotKediriSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalLmsAndTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PilotKediriSeeder::class);
    }

    public function test_student_can_register_and_access_all_four_core_features(): void
    {
        $schoolA = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $classX = StandardLink::where('school_id', $schoolA->id)->firstOrFail();

        $registerResponse = $this->post('/portal/register?school=sma-harapan-kediri', [
            'fullname' => 'Bima Sakti',
            'email' => 'bima.baru@smaharapan.sch.id',
            'registration_number' => 'NIS-2026-999',
            'standard_link_id' => $classX->id,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $registerResponse->assertRedirect('/lms');
        $this->assertAuthenticated();

        // 1. Daftar Nilai
        $this->get('/lms/grades')->assertOk();
        // 2. Materi Belajar
        $this->get('/lms/materials')->assertOk()->assertSee('Eksponen dan Logaritma');
        // 3. Kisi-Kisi Ujian
        $this->get('/lms/blueprints')->assertOk()->assertSee('Kisi-Kisi Latihan UTS Matematika Wajib');
        // 4. Latihan Ujian
        $this->get('/lms/exams')->assertOk()->assertSee('Latihan Ujian: Eksponen & Logaritma');
    }

    public function test_student_can_complete_cbt_practice_exam_and_grade_is_recorded(): void
    {
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();
        $exam = CbtExam::withoutGlobalScope('tenant')
            ->where('title', 'Latihan Ujian: Eksponen & Logaritma')
            ->with('questions.options')
            ->firstOrFail();

        $this->actingAs($student);

        // Start attempt
        $startRes = $this->post("/lms/exams/{$exam->id}/start?school=sma-harapan-kediri");
        $attempt = CbtExamAttempt::withoutGlobalScope('tenant')
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->latest('id')
            ->firstOrFail();

        $startRes->assertRedirect("/lms/attempts/{$attempt->id}");

        // Prepare all correct answers
        $answers = [];
        foreach ($exam->questions as $q) {
            $correct = $q->options->firstWhere('is_correct', true);
            $answers[$q->id] = $correct->id;

            // Test autosave endpoint
            $this->patchJson("/lms/attempts/{$attempt->id}/answer?school=sma-harapan-kediri", [
                'question_id' => $q->id,
                'selected_option_id' => $correct->id,
            ])->assertOk()->assertJson(['status' => 'saved']);
        }

        // Submit exam
        $this->post("/lms/attempts/{$attempt->id}/submit?school=sma-harapan-kediri", [
            'answers' => $answers,
        ])->assertRedirect("/lms/attempts/{$attempt->id}/result");

        $attempt->refresh();
        $this->assertEquals(100.0, $attempt->score);
        $this->assertEquals('graded', $attempt->status);

        // Verify grade auto-synced to StudentGrade
        $this->assertDatabaseHas('student_grades', [
            'student_id' => $student->id,
            'cbt_exam_id' => $exam->id,
            'score' => 100.0,
            'predicate' => 'A',
        ]);
    }

    public function test_cross_tenant_isolation_blocks_school_a_user_from_school_b_materials(): void
    {
        $studentA = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();

        // Create isolated School B inside test to verify multi-tenant security
        $schoolB = School::create([
            'name' => 'SMK Nusantara Kediri',
            'slug' => 'smk-nusantara-kediri',
            'email' => 'info@smknusantara.sch.id',
            'phone' => '0354-771234',
            'status' => 1,
        ]);
        $ayB = AcademicYear::create([
            'school_id' => $schoolB->id,
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-20',
            'status' => 1,
        ]);
        $teacherB = User::create([
            'school_id' => $schoolB->id,
            'usergroup_id' => User::TEACHER_USERGROUP_ID,
            'name' => 'rinaguru2',
            'email' => 'rina.guru@smknusantara.sch.id',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);
        $stdB = Standard::create(['school_id' => $schoolB->id, 'slug' => 'smk-x', 'name' => 'X', 'order' => 1, 'status' => 1]);
        $secB = Section::create(['school_id' => $schoolB->id, 'name' => 'RPL 1', 'status' => 1]);
        $classB = StandardLink::create([
            'school_id' => $schoolB->id,
            'academic_year_id' => $ayB->id,
            'standard_id' => $stdB->id,
            'section_id' => $secB->id,
            'class_teacher_id' => $teacherB->id,
            'status' => 1,
        ]);
        $subjB = Subject::create([
            'school_id' => $schoolB->id,
            'academic_year_id' => $ayB->id,
            'standard_id' => $stdB->id,
            'section_id' => $secB->id,
            'name' => 'Pemrograman Web',
            'code' => 'RPL-1',
            'type' => 'core',
            'status' => 1,
        ]);
        $materialB = Material::withoutGlobalScope('tenant')->create([
            'school_id' => $schoolB->id,
            'academic_year_id' => $ayB->id,
            'standard_link_id' => $classB->id,
            'subject_id' => $subjB->id,
            'teacher_id' => $teacherB->id,
            'title' => 'Materi Privat Sekolah B',
            'slug' => 'materi-privat-sekolah-b',
            'content' => 'Rahasia Sekolah B',
            'is_published' => true,
            'published_at' => now(),
        ]);

        // Student A logged in under School A context tries to read School B material ID directly
        $this->actingAs($studentA)
            ->get("/lms/materials/{$materialB->id}?school=sma-harapan-kediri")
            ->assertNotFound();

        // Student A tries to access School B context directly -> rejected with 403
        $this->actingAs($studentA)
            ->getJson('/lms/materials?school=smk-nusantara-kediri')
            ->assertForbidden();
    }

    public function test_teacher_is_strictly_restricted_to_assigned_subjects_and_can_create_exams_with_questions(): void
    {
        $schoolA = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $classX = StandardLink::where('school_id', $schoolA->id)->firstOrFail();
        $math = Subject::where('school_id', $schoolA->id)->where('name', 'Matematika Wajib')->firstOrFail();
        $physics = Subject::where('school_id', $schoolA->id)->where('name', 'Fisika')->firstOrFail();
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();

        // 1. Multi-subject teacher (Pak Budi teaches Math & Physics) can create Tryout + Question in Math & Physics
        $budi = User::where('email', 'guru@smaharapan.co.id')->firstOrFail();
        $this->actingAs($budi);

        $this->get('/lms/teacher?tab=students')
            ->assertOk()
            ->assertSeeText('siswa@smaharapan.co.id')
            ->assertSee('MATEMATIKA WAJIB', false)
            ->assertSee('FISIKA', false);

        $createExamRes = $this->post('/lms/teacher/exams', [
            'assignment_key' => "{$classX->id}:{$math->id}",
            'title' => 'Tryout Matematika Bab 2',
            'type' => 'tryout',
            'duration_minutes' => 30,
            'passing_score' => 75,
            'max_attempts' => 2,
        ]);

        $newExam = CbtExam::withoutGlobalScope('tenant')->where('title', 'Tryout Matematika Bab 2')->firstOrFail();
        $createExamRes->assertRedirect("/lms/teacher/exams/{$newExam->id}/questions");

        $this->post("/lms/teacher/exams/{$newExam->id}/questions", [
            'question_type' => 'multiple_choice',
            'question_text' => 'Berapakah hasil 10 + 15?',
            'points' => 100,
            'option_a' => '20',
            'option_b' => '25',
            'option_c' => '30',
            'option_d' => '35',
            'correct_label' => 'B',
            'explanation' => '10 + 15 = 25',
        ])->assertRedirect();

        $this->assertDatabaseHas('cbt_questions', [
            'cbt_exam_id' => $newExam->id,
            'question_text' => 'Berapakah hasil 10 + 15?',
        ]);

        // Input nilai Fisika (juga diampu Pak Budi) -> sukses
        $this->post('/lms/teacher/grades', [
            'assignment_key' => "{$classX->id}:{$physics->id}",
            'student_id' => $student->id,
            'category' => 'tugas',
            'title' => 'Tugas Fisika Vektor',
            'score' => 90,
        ])->assertRedirect('/lms/teacher?tab=grades');

        // 2. Guru lain yang TIDAK ditugaskan di Matematika Wajib -> WAJIB 403 saat coba input nilai / buat ujian Math
        $admin = User::where('email', 'admin@smaharapan.co.id')->firstOrFail();
        $this->actingAs($admin)->post('/lms/admin/master/teachers', [
            'fullname' => 'Rina Inggris',
            'email' => 'rina.inggris@smaharapan.co.id',
        ]);
        $englishTeacher = User::where('email', 'rina.inggris@smaharapan.co.id')->firstOrFail();

        $this->actingAs($englishTeacher)
            ->post('/lms/teacher/grades', [
                'assignment_key' => "{$classX->id}:{$math->id}",
                'student_id' => $student->id,
                'category' => 'tugas',
                'title' => 'Nilai Ilegal',
                'score' => 100,
            ])
            ->assertForbidden();

        $this->actingAs($englishTeacher)
            ->post('/lms/teacher/exams', [
                'assignment_key' => "{$classX->id}:{$math->id}",
                'title' => 'Ujian Ilegal',
                'type' => 'tryout',
                'duration_minutes' => 20,
                'passing_score' => 75,
                'max_attempts' => 1,
            ])
            ->assertForbidden();
    }

    public function test_admin_can_manage_master_data_and_student_is_forbidden(): void
    {
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();
        $this->actingAs($student)->get('/lms/admin/master')->assertForbidden();

        $admin = User::where('email', 'admin@smaharapan.co.id')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/lms/admin/master')->assertOk()->assertSee('Master Data');

        // Tambah Guru
        $this->post('/lms/admin/master/teachers', [
            'fullname' => 'Dewi Lestari, S.Pd.',
            'email' => 'dewi.guru@smaharapan.co.id',
            'registration_number' => 'NIP-2026-002',
        ])->assertRedirect('/lms/admin/master?tab=teachers');

        $newTeacher = User::where('email', 'dewi.guru@smaharapan.co.id')->firstOrFail();
        $this->assertEquals('NIP-2026-002', $newTeacher->registration_number);
        $this->get('/lms/admin/master?tab=teachers')->assertSee('NIP-2026-002');

        // Edit Guru (nama, email, NIP)
        $this->put("/lms/admin/master/teachers/{$newTeacher->id}", [
            'fullname' => 'Dewi Lestari, M.Pd.',
            'email' => 'dewi.updated@smaharapan.co.id',
            'registration_number' => 'NIP-2026-999',
        ])->assertRedirect('/lms/admin/master?tab=teachers');

        $this->assertDatabaseHas('users', [
            'id' => $newTeacher->id,
            'email' => 'dewi.updated@smaharapan.co.id',
            'registration_number' => 'NIP-2026-999',
        ]);

        // Tambah Kelas
        $this->post('/lms/admin/master/classes', [
            'standard_name' => 'XII',
            'section_name' => 'IPA 2',
            'stream' => 'MIPA',
            'class_teacher_id' => $newTeacher->id,
        ])->assertRedirect('/lms/admin/master?tab=classes');

        $newClass = StandardLink::where('class_teacher_id', $newTeacher->id)->firstOrFail();

        // Tambah Mata Pelajaran ke Banyak Kelas Sekaligus (Multi-Select)
        $existingClassX = StandardLink::where('school_id', $admin->school_id)->orderBy('id')->firstOrFail();
        $this->post('/lms/admin/master/subjects', [
            'name' => 'Bahasa Inggris',
            'code' => 'BIG',
            'standard_link_ids' => [$existingClassX->id, $newClass->id],
            'type' => 'core',
            'teacher_id' => $newTeacher->id,
        ])->assertRedirect('/lms/admin/master?tab=subjects');

        $this->assertEquals(2, Subject::where('code', 'BIG')->count());

        // Tambah Siswa
        $this->post('/lms/admin/master/students', [
            'fullname' => 'Raka Pratama',
            'email' => 'raka.siswa@smaharapan.co.id',
            'registration_number' => 'NIS-2026-777',
            'standard_link_id' => $newClass->id,
        ])->assertRedirect('/lms/admin/master?tab=students');

        $this->assertDatabaseHas('users', [
            'email' => 'raka.siswa@smaharapan.co.id',
            'registration_number' => 'NIS-2026-777',
        ]);

        // Nonaktifkan Guru -> status menjadi inactive dan tidak bisa login
        $this->patch("/lms/admin/master/users/{$newTeacher->id}/toggle-status")->assertRedirect();
        $this->assertEquals('inactive', $newTeacher->fresh()->status);

        // Nonaktifkan & Hapus Kelas
        $this->patch("/lms/admin/master/classes/{$newClass->id}/toggle-status")->assertRedirect();
        $this->assertEquals(0, (int) $newClass->fresh()->status);
        $this->delete("/lms/admin/master/classes/{$newClass->id}")->assertRedirect();
        $this->assertSoftDeleted('standards_link', ['id' => $newClass->id]);

        // Nonaktifkan & Hapus Mapel
        $bigSubject = Subject::where('code', 'BIG')->firstOrFail();
        $this->patch("/lms/admin/master/subjects/{$bigSubject->id}/toggle-status")->assertRedirect();
        $this->assertEquals(0, (int) $bigSubject->fresh()->status);
        $this->delete("/lms/admin/master/subjects/{$bigSubject->id}")->assertRedirect();
        $this->assertSoftDeleted('subjects', ['id' => $bigSubject->id]);
    }

    public function test_all_three_demo_roles_can_login_successfully(): void
    {
        foreach ([
            'siswa@smaharapan.co.id',
            'guru@smaharapan.co.id',
            'admin@smaharapan.co.id',
        ] as $email) {
            $res = $this->post('/portal/login', [
                'login' => $email,
                'password' => 'password123',
            ]);

            $res->assertRedirect('/lms');
            $this->get('/lms')->assertOk();
            $this->post('/portal/logout')->assertRedirect('/portal/login');
        }
    }

    public function test_excel_gradebook_categories_bulk_save_export_and_password_change(): void
    {
        $schoolA = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $classX = StandardLink::where('school_id', $schoolA->id)->firstOrFail();
        $math = Subject::where('school_id', $schoolA->id)->where('name', 'Matematika Wajib')->firstOrFail();
        $budi = User::where('email', 'guru@smaharapan.co.id')->firstOrFail();
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();
        $admin = User::where('email', 'admin@smaharapan.co.id')->firstOrFail();

        // 1. Guru buat kategori penilaian baru + simpan nilai massal gaya Excel + Export CSV
        $this->actingAs($budi);

        $this->post('/lms/teacher/grade-categories', [
            'assignment_key' => "{$classX->id}:{$math->id}",
            'name' => 'UAS Ganjil',
            'weight' => 30,
        ])->assertRedirect();

        $cat = GradeCategory::withoutGlobalScope('tenant')->where('name', 'UAS Ganjil')->firstOrFail();

        $this->post('/lms/teacher/grades/bulk', [
            'assignment_key' => "{$classX->id}:{$math->id}",
            'scores' => [
                $student->id => [
                    $cat->id => 94,
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('student_grades', [
            'student_id' => $student->id,
            'grade_category_id' => $cat->id,
            'score' => 94,
            'predicate' => 'A',
        ]);

        $exportRes = $this->get("/lms/teacher/grades/export?assignment_key={$classX->id}:{$math->id}");
        $exportRes->assertOk();
        $this->assertStringContainsString('UAS Ganjil', $exportRes->getContent());
        $this->assertStringContainsString('94', $exportRes->getContent());

        // 2. Siswa ganti password sendiri -> login ulang pakai password baru
        $this->actingAs($student)
            ->post('/lms/settings/password', [
                'current_password' => 'password123',
                'password' => 'newpass999',
                'password_confirmation' => 'newpass999',
            ])->assertRedirect();

        $this->post('/portal/logout');
        $this->post('/portal/login', [
            'login' => 'siswa@smaharapan.co.id',
            'password' => 'newpass999',
        ])->assertRedirect('/lms');

        // 3. Admin reset password siswa kembali ke password123 & download template CSV
        $this->actingAs($admin)
            ->post("/lms/admin/master/users/{$student->id}/reset-password")
            ->assertRedirect();

        $this->actingAs($admin)
            ->get('/lms/admin/master/students/template-csv')
            ->assertOk();
    }

    public function test_teacher_cannot_modify_school_branding_and_has_complete_teacher_workflow(): void
    {
        $schoolA = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $classX = StandardLink::where('school_id', $schoolA->id)->firstOrFail();
        $math = Subject::where('school_id', $schoolA->id)->where('name', 'Matematika Wajib')->firstOrFail();
        $physics = Subject::where('school_id', $schoolA->id)->where('name', 'Fisika')->firstOrFail();
        $budi = User::where('email', 'guru@smaharapan.co.id')->firstOrFail();
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();
        $admin = User::where('email', 'admin@smaharapan.co.id')->firstOrFail();

        // 1. Guru DILARANG (403) mengubah Branding Sekolah; Admin BOLEH
        $this->actingAs($budi)
            ->post('/lms/settings/branding', [
                'portal_title' => 'Dibajak Guru',
                'primary_color' => '#ff0000',
                'secondary_color' => '#000000',
                'locale' => 'id',
            ])
            ->assertForbidden();

        $this->actingAs($budi)
            ->get('/lms/settings')
            ->assertOk()
            ->assertDontSee('Warna Utama (Primary Hex)');

        $this->actingAs($admin)
            ->post('/lms/settings/branding', [
                'portal_title' => 'Portal Resmi SMA Harapan',
                'primary_color' => '#1d4ed8',
                'secondary_color' => '#0f172a',
                'locale' => 'id',
            ])
            ->assertRedirect();

        // 2. Kisi-Kisi Multi-Indikator + Edit + Draft/Publish
        $this->actingAs($budi)
            ->post('/lms/teacher/blueprints', [
                'assignment_key' => "{$classX->id}:{$math->id}",
                'title' => 'Kisi-Kisi UAS Multi Indikator',
                'exam_category' => 'uas',
                'competency' => ['KD 3.1 Eksponen', 'KD 3.2 Logaritma', 'KD 3.3 SPLTV'],
                'indicator' => ['Menyederhanakan pangkat', 'Menghitung logaritma', 'Menyelesaikan SPLTV'],
                'level' => ['L1', 'L2', 'L3'],
                'question_form' => ['PG', 'PG', 'Essay'],
                'question_numbers' => ['1-5', '6-10', '11-12'],
                'is_published' => '0',
            ])
            ->assertRedirect('/lms/teacher?tab=blueprints');

        $bp = ExamBlueprint::withoutGlobalScope('tenant')->where('title', 'Kisi-Kisi UAS Multi Indikator')->firstOrFail();
        $this->assertCount(3, $bp->indicators);
        $this->assertFalse($bp->is_published);

        $this->actingAs($budi)->patch("/lms/teacher/blueprints/{$bp->id}/toggle-publish")->assertRedirect();
        $this->assertTrue($bp->fresh()->is_published);

        // 3. Duplikat Ujian + Seluruh Soalnya ke Mapel/Kelas Lain & Edit Soal
        $examMath = CbtExam::withoutGlobalScope('tenant')->where('title', 'Latihan Ujian: Eksponen & Logaritma')->withCount('questions')->firstOrFail();

        $this->actingAs($budi)
            ->post("/lms/teacher/exams/{$examMath->id}/duplicate", [
                'target_assignment_key' => "{$classX->id}:{$physics->id}",
            ])
            ->assertRedirect();

        $copiedExam = CbtExam::withoutGlobalScope('tenant')
            ->where('subject_id', $physics->id)
            ->where('title', $examMath->title)
            ->withCount('questions')
            ->firstOrFail();

        $this->assertFalse($copiedExam->is_published);
        $this->assertEquals($examMath->questions_count, $copiedExam->questions_count);

        $firstQ = CbtQuestion::withoutGlobalScope('tenant')->where('cbt_exam_id', $copiedExam->id)->firstOrFail();
        $this->actingAs($budi)
            ->put("/lms/teacher/exams/{$copiedExam->id}/questions/{$firstQ->id}", [
                'question_type' => 'multiple_choice',
                'question_text' => 'Pertanyaan hasil edit guru',
                'points' => 25,
                'option_a' => 'Opsi 1',
                'option_b' => 'Opsi 2',
                'correct_label' => 'A',
                'explanation' => 'Pembahasan baru',
            ])
            ->assertRedirect("/lms/teacher/exams/{$copiedExam->id}/questions");

        $this->assertDatabaseHas('cbt_questions', [
            'id' => $firstQ->id,
            'question_text' => 'Pertanyaan hasil edit guru',
        ]);

        // 4. Monitoring Ujian (Belum Mengerjakan) + Reset Attempt
        $this->actingAs($student)->post("/lms/exams/{$examMath->id}/start");
        $attempt = CbtExamAttempt::withoutGlobalScope('tenant')
            ->where('cbt_exam_id', $examMath->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->actingAs($budi)
            ->get("/lms/teacher/exams/{$examMath->id}/questions")
            ->assertOk()
            ->assertSee('Belum Mengerjakan');

        $this->actingAs($budi)
            ->delete("/lms/teacher/attempts/{$attempt->id}/reset")
            ->assertRedirect();

        $this->assertDatabaseMissing('cbt_exam_attempts', ['id' => $attempt->id]);

        // 5. Rekap Wali Kelas: Pak Budi (wali kelas X IPA 1) BOLEH akses; Guru non-wali kelas DITOLAK (403)
        $this->actingAs($budi)
            ->get('/lms/teacher/homeroom')
            ->assertOk()
            ->assertSee('MATEMATIKA WAJIB', false)
            ->assertSee('FISIKA', false);

        $this->actingAs($admin)->post('/lms/admin/master/teachers', [
            'fullname' => 'Guru Bukan Wali',
            'email' => 'nonwali@smaharapan.co.id',
        ]);
        $nonHomeroomTeacher = User::where('email', 'nonwali@smaharapan.co.id')->firstOrFail();

        $this->actingAs($nonHomeroomTeacher)
            ->get('/lms/teacher/homeroom')
            ->assertForbidden();
    }

    public function test_teacher_can_switch_active_class_and_subject_context_across_tabs(): void
    {
        $schoolA = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $budi = User::where('email', 'guru@smaharapan.co.id')->firstOrFail();
        $classXI = StandardLink::where('school_id', $schoolA->id)->orderByDesc('id')->firstOrFail();
        $mathXI = Subject::where('school_id', $schoolA->id)->where('code', 'MTK-XI')->firstOrFail();

        $this->actingAs($budi);

        // Default fokus ke kelas pertama (X IPA 1 -> melihat siswa X IPA 1, tidak melihat siswa XI IPA 1)
        // dan dropdown switcher kelas aktif tampil di navbar atas
        $this->get('/lms/teacher?tab=students')
            ->assertOk()
            ->assertSee('navbar-class-switch')
            ->assertSee('siswa@smaharapan.co.id')
            ->assertDontSee('fajar.xi@smaharapan.co.id');

        // Switch kelas aktif ke XI IPA 1 — Matematika Wajib
        $this->post('/lms/teacher/switch-context', [
            'assignment_key' => "{$classXI->id}:{$mathXI->id}",
            'tab' => 'students',
        ])->assertRedirect('/lms/teacher?tab=students');

        // Sekarang fokus ke XI IPA 1 -> melihat siswa XI IPA 1, tidak melihat siswa X IPA 1
        $this->get('/lms/teacher?tab=students')
            ->assertOk()
            ->assertSee('fajar.xi@smaharapan.co.id')
            ->assertDontSee('siswa@smaharapan.co.id');
    }

    public function test_dual_language_defaults_to_indonesian_and_can_switch_to_english(): void
    {
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();

        $this->actingAs($student)
            ->get('/lms/grades?school=sma-harapan-kediri')
            ->assertOk()
            ->assertSee('Daftar Nilai');

        $this->actingAs($student)
            ->post('/locale/en')
            ->assertRedirect();

        $this->actingAs($student)
            ->get('/lms/grades?school=sma-harapan-kediri')
            ->assertOk()
            ->assertSee('Grades');
    }

    public function test_cbt_pro_csv_import_shuffle_and_hidden_answer_keys(): void
    {
        $school = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $teacher = User::where('email', 'guru@smaharapan.co.id')->firstOrFail();
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();
        $classX = StandardLink::where('school_id', $school->id)->orderBy('id')->firstOrFail();
        $mathX = Subject::where('school_id', $school->id)->where('code', 'MTK-X')->firstOrFail();

        // Teacher creates UTS with shuffle + hidden answer keys
        $this->actingAs($teacher)->post('/lms/teacher/exams', [
            'assignment_key' => "{$classX->id}:{$mathX->id}",
            'title' => 'UTS Matematika Rahasia',
            'type' => 'uts',
            'duration_minutes' => 60,
            'passing_score' => 75,
            'max_attempts' => 1,
            'shuffle_questions' => 1,
            'shuffle_options' => 1,
            'show_result_immediately' => 0,
            'is_published' => 1,
        ])->assertRedirect();

        $exam = CbtExam::withoutGlobalScope('tenant')->where('title', 'UTS Matematika Rahasia')->firstOrFail();
        $this->assertTrue($exam->shuffle_questions);
        $this->assertTrue($exam->shuffle_options);
        $this->assertFalse($exam->show_result_immediately);

        // Bulk import questions via CSV
        $csvContent = "tipe,pertanyaan,bobot,opsi_a,opsi_b,opsi_c,opsi_d,opsi_e,kunci,pembahasan\n".
            "multiple_choice,\"Hasil \$2^3\$ adalah?\",50,6,8,10,12,,B,\"2x2x2=8\"\n".
            "multiple_choice,\"Hasil \$\\sqrt{9}\$ adalah?\",50,2,3,4,5,,B,\"Akar 9 adalah 3\"\n";
        $csvFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('soal.csv', $csvContent);

        $this->actingAs($teacher)
            ->post("/lms/teacher/exams/{$exam->id}/questions/import-csv", ['csv_file' => $csvFile])
            ->assertRedirect();

        $this->assertEquals(2, $exam->questions()->count());

        // Student starts and submits exam -> answer keys must be hidden
        $this->actingAs($student)->post("/lms/exams/{$exam->id}/start")->assertRedirect();
        $attempt = CbtExamAttempt::withoutGlobalScope('tenant')
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $this->actingAs($student)->get("/lms/attempts/{$attempt->id}")->assertOk();
        $this->actingAs($student)->post("/lms/attempts/{$attempt->id}/submit", ['answers' => []])
            ->assertRedirect("/lms/attempts/{$attempt->id}/result");

        $this->actingAs($student)->get("/lms/attempts/{$attempt->id}/result")
            ->assertOk()
            ->assertSee('Kunci Jawaban')
            ->assertSee('Disembunyikan Sementara')
            ->assertDontSee('2x2x2=8');
    }

    public function test_assignments_module_full_lifecycle_and_grade_sync(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $school = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $teacher = User::where('email', 'guru@smaharapan.co.id')->firstOrFail();
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();
        $classX = StandardLink::where('school_id', $school->id)->orderBy('id')->firstOrFail();
        $mathX = Subject::where('school_id', $school->id)->where('code', 'MTK-X')->firstOrFail();

        // Teacher creates assignment
        $this->actingAs($teacher)->post('/lms/teacher/assignments', [
            'assignment_key' => "{$classX->id}:{$mathX->id}",
            'title' => 'PR Persamaan Kuadrat Hal 12',
            'description' => 'Foto hasil pekerjaan di buku tulis.',
            'max_score' => 100,
            'is_published' => 1,
        ])->assertRedirect('/lms/teacher?tab=assignments');

        $assignment = \App\Models\LmsAssignment::withoutGlobalScope('tenant')
            ->where('title', 'PR Persamaan Kuadrat Hal 12')
            ->firstOrFail();

        // Student views and submits file + notes
        $this->actingAs($student)->get('/lms/assignments')->assertOk()->assertSee('PR Persamaan Kuadrat Hal 12');

        $photo = \Illuminate\Http\UploadedFile::fake()->create('jawaban.pdf', 120, 'application/pdf');
        $this->actingAs($student)->post("/lms/assignments/{$assignment->id}/submit", [
            'notes' => 'Sudah selesai dikerjakan Pak.',
            'submission_file' => $photo,
        ])->assertRedirect();

        $submission = \App\Models\LmsAssignmentSubmission::withoutGlobalScope('tenant')
            ->where('lms_assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        // Teacher grades submission -> auto-synced to student_grades
        $this->actingAs($teacher)->get("/lms/teacher/assignments/{$assignment->id}/submissions")->assertOk();
        $this->actingAs($teacher)->post("/lms/teacher/assignments/submissions/{$submission->id}/grade", [
            'score' => 92,
            'teacher_feedback' => 'Sangat rapi dan benar!',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_grades', [
            'student_id' => $student->id,
            'subject_id' => $mathX->id,
            'category' => 'tugas',
            'title' => 'PR Persamaan Kuadrat Hal 12',
            'score' => 92,
        ]);
    }

    public function test_admin_pro_announcements_export_promotion_and_student_profile(): void
    {
        $school = School::where('slug', 'sma-harapan-kediri')->firstOrFail();
        $admin = User::where('email', 'admin@smaharapan.co.id')->firstOrFail();
        $student = User::where('email', 'siswa@smaharapan.co.id')->firstOrFail();
        $classes = StandardLink::where('school_id', $school->id)->orderBy('id')->get();
        $classX = $classes->first();
        $classXI = $classes->last();

        // Admin creates school announcement for students
        $this->actingAs($admin)->post('/lms/admin/announcements', [
            'title' => 'Libur Awal Semester',
            'content' => 'Sekolah libur hari Senin depan.',
            'audience' => 'students',
            'is_pinned' => 1,
        ])->assertRedirect('/lms/admin/announcements');

        // Student sees announcement on dashboard & profile card in settings
        $this->actingAs($student)->get('/lms')->assertOk()->assertSee('Libur Awal Semester');
        $this->actingAs($student)->get('/lms/settings')->assertOk()->assertSee('Profil &amp; Biodata Siswa', false);

        // Admin dashboard shows teacher activity monitoring
        $this->actingAs($admin)->get('/lms')->assertOk()->assertSee('Monitoring Aktivitas Guru');

        // Admin exports students CSV
        $this->actingAs($admin)->get('/lms/admin/master/students/export-csv')
            ->assertOk()
            ->assertSee('siswa@smaharapan.co.id');

        // Admin promotes class X students to class XI
        $this->actingAs($admin)->post('/lms/admin/master/students/promote-class', [
            'source_class_id' => $classX->id,
            'target_class_id' => $classXI->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('student_academics', [
            'user_id' => $student->id,
            'standardLink_id' => $classXI->id,
        ]);
    }
}
