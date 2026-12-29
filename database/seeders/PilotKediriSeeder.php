<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\CbtExam;
use App\Models\CbtQuestion;
use App\Models\CbtQuestionOption;
use App\Models\Department;
use App\Models\ExamBlueprint;
use App\Models\GradeCategory;
use App\Models\Material;
use App\Models\MaterialAttachment;
use App\Models\School;
use App\Models\SchoolBranding;
use App\Models\SchoolDomain;
use App\Models\SchoolSetting;
use App\Models\SchoolUser;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Standard;
use App\Models\StandardLink;
use App\Models\StudentAcademic;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\Teacherlink;
use App\Models\User;
use App\Models\Usergroup;
use App\Models\Userprofile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class PilotKediriSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure required Usergroups exist
        $groups = [
            1 => 'siteadmin',
            2 => 'sitesubadmin',
            3 => 'schooladmin',
            4 => 'schoolsubadmin',
            5 => 'teacher',
            6 => 'student',
            7 => 'parent',
        ];
        foreach ($groups as $id => $name) {
            Usergroup::updateOrCreate(['id' => $id], ['name' => $name]);
        }

        $password = Hash::make('password123');

        $schoolName = config('app.school_name', 'SMA Harapan Kediri');
        $portalTitle = config('app.school_portal_title') ?: ('Portal Belajar '.$schoolName);

        // ============================================================
        // SEKOLAH 1: Primary Pilot School (Nama dari .env SCHOOL_NAME)
        // ============================================================
        $schoolA = School::updateOrCreate(
            ['slug' => 'sma-harapan-kediri'],
            [
                'name' => $schoolName,
                'email' => 'info@smaharapan.co.id',
                'phone' => '0354-681234',
                'address' => 'Jl. Dhoho No. 45, Kota Kediri, Jawa Timur',
                'pincode' => '64123',
                'status' => 1,
            ]
        );

        SchoolDomain::updateOrCreate(
            ['domain' => 'smaharapan.localhost'],
            ['school_id' => $schoolA->id, 'is_primary' => true, 'verified_at' => now()]
        );

        SchoolBranding::updateOrCreate(
            ['school_id' => $schoolA->id],
            [
                'portal_title' => $portalTitle,
                'primary_color' => '#2563eb',
                'secondary_color' => '#0f172a',
                'welcome_message' => 'Belajar Cerdas, Berprestasi, dan Berkarakter',
                'description' => 'Sistem Manajemen Akademik & LMS Resmi '.$schoolName.'.',
                'address' => 'Jl. Dhoho No. 45, Kota Kediri, Jawa Timur',
                'phone' => '0354-681234',
                'email' => 'info@smaharapan.co.id',
            ]
        );

        SchoolSetting::updateOrCreate(
            ['school_id' => $schoolA->id, 'key' => 'locale'],
            ['value' => 'id']
        );

        // Tahun Ajaran, Semester, Jurusan
        $ayA = AcademicYear::updateOrCreate(
            ['school_id' => $schoolA->id, 'name' => '2026/2027'],
            ['description' => 'Tahun Pelajaran 2026/2027', 'start_date' => '2026-07-13', 'end_date' => '2027-06-20', 'status' => 1]
        );

        $semA = Semester::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'semester_number' => 1],
            ['name' => 'Semester Ganjil 2026/2027', 'start_date' => '2026-07-13', 'end_date' => '2026-12-19', 'is_active' => true]
        );

        Department::updateOrCreate(['school_id' => $schoolA->id, 'code' => 'MIPA'], ['name' => 'Matematika dan Ilmu Pengetahuan Alam', 'status' => true]);
        Department::updateOrCreate(['school_id' => $schoolA->id, 'code' => 'IPS'], ['name' => 'Ilmu Pengetahuan Sosial', 'status' => true]);

        // Admin Sekolah A
        $adminA = $this->createUserWithProfile($schoolA->id, User::SCHOOLADMIN_USERGROUP_ID, 'school_admin', 'Admin', 'SMA Harapan', 'admin@smaharapan.co.id', 'ADM-001', $password);

        // 1 Guru Utama (Pak Budi Santoso)
        $teacherA = $this->createUserWithProfile($schoolA->id, User::TEACHER_USERGROUP_ID, 'teacher', 'Budi', 'Santoso, S.Pd.', 'guru@smaharapan.co.id', 'NIP-19870512001', $password);

        // Tingkat, Rombel, dan Kelas (StandardLink)
        $stdX = Standard::updateOrCreate(['school_id' => $schoolA->id, 'slug' => 'sma-harapan-x'], ['name' => 'X', 'order' => 1, 'status' => 1]);
        $stdXI = Standard::updateOrCreate(['school_id' => $schoolA->id, 'slug' => 'sma-harapan-xi'], ['name' => 'XI', 'order' => 2, 'status' => 1]);
        $secIpa1 = Section::updateOrCreate(['school_id' => $schoolA->id, 'name' => 'IPA 1'], ['status' => 1]);

        $classX = StandardLink::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standard_id' => $stdX->id, 'section_id' => $secIpa1->id],
            ['class_teacher_id' => $teacherA->id, 'no_of_students' => 30, 'stream' => 'MIPA', 'status' => 1]
        );
        $classXI = StandardLink::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standard_id' => $stdXI->id, 'section_id' => $secIpa1->id],
            ['class_teacher_id' => $teacherA->id, 'no_of_students' => 28, 'stream' => 'MIPA', 'status' => 1]
        );

        // Mata Pelajaran
        $subjMath = Subject::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standard_id' => $stdX->id, 'section_id' => $secIpa1->id, 'name' => 'Matematika Wajib'],
            ['code' => 'MTK-X', 'type' => 'core', 'status' => 1]
        );
        $subjPhysics = Subject::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standard_id' => $stdX->id, 'section_id' => $secIpa1->id, 'name' => 'Fisika'],
            ['code' => 'FIS-X', 'type' => 'core', 'status' => 1]
        );
        $subjMathXI = Subject::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standard_id' => $stdXI->id, 'section_id' => $secIpa1->id, 'name' => 'Matematika Wajib'],
            ['code' => 'MTK-XI', 'type' => 'core', 'status' => 1]
        );

        // Penugasan Guru (1 guru mengajar beberapa mapel & beberapa kelas)
        Teacherlink::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standardLink_id' => $classX->id, 'subject_id' => $subjMath->id, 'teacher_id' => $teacherA->id],
            ['status' => 1]
        );
        Teacherlink::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standardLink_id' => $classX->id, 'subject_id' => $subjPhysics->id, 'teacher_id' => $teacherA->id],
            ['status' => 1]
        );
        Teacherlink::updateOrCreate(
            ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'standardLink_id' => $classXI->id, 'subject_id' => $subjMathXI->id, 'teacher_id' => $teacherA->id],
            ['status' => 1]
        );

        // Murid Dummy SMA Harapan (Kelas X IPA 1)
        $studentsData = [
            ['Andi', 'Pratama', 'siswa@smaharapan.co.id', 'NIS-2026-001'],
            ['Siti', 'Aisyah', 'siti@smaharapan.co.id', 'NIS-2026-002'],
            ['Dimas', 'Saputra', 'dimas@smaharapan.co.id', 'NIS-2026-003'],
            ['Putri', 'Maharani', 'putri@smaharapan.co.id', 'NIS-2026-004'],
        ];

        $students = [];
        foreach ($studentsData as [$first, $last, $email, $nis]) {
            $stu = $this->createUserWithProfile($schoolA->id, User::STUDENT_USERGROUP_ID, 'student', $first, $last, $email, $nis, $password);
            StudentAcademic::updateOrCreate(
                ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'user_id' => $stu->id],
                ['standardLink_id' => $classX->id, 'roll_number' => $nis]
            );
            $students[] = $stu;
        }

        // Murid Dummy Kelas XI IPA 1 (agar guru bisa langsung coba Switch Kelas)
        foreach ([
            ['Fajar', 'Nugroho', 'fajar.xi@smaharapan.co.id', 'NIS-2025-101'],
            ['Nadia', 'Kusuma', 'nadia.xi@smaharapan.co.id', 'NIS-2025-102'],
        ] as [$first, $last, $email, $nis]) {
            $stuXI = $this->createUserWithProfile($schoolA->id, User::STUDENT_USERGROUP_ID, 'student', $first, $last, $email, $nis, $password);
            StudentAcademic::updateOrCreate(
                ['school_id' => $schoolA->id, 'academic_year_id' => $ayA->id, 'user_id' => $stuXI->id],
                ['standardLink_id' => $classXI->id, 'roll_number' => $nis]
            );
        }

        // Materi Pembelajaran Dummy
        $mat1 = Material::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'slug' => 'eksponen-dan-logaritma-dasar'],
            [
                'academic_year_id' => $ayA->id,
                'semester_id' => $semA->id,
                'standard_link_id' => $classX->id,
                'subject_id' => $subjMath->id,
                'teacher_id' => $teacherA->id,
                'title' => 'Bab 1: Eksponen dan Logaritma',
                'summary' => 'Memahami sifat-sifat bilangan berpangkat (eksponen), persamaan eksponen sederhana, dan konsep dasar logaritma.',
                'content' => "1. Pengertian Eksponen\nJika a adalah bilangan real dan n adalah bilangan bulat positif, maka a^n menyatakan perkalian berulang a sebanyak n faktor.\n\n2. Sifat-Sifat Eksponen:\n- a^m × a^n = a^(m+n)\n- a^m / a^n = a^(m-n)\n- (a^m)^n = a^(m×n)\n- a^0 = 1 (untuk a ≠ 0)\n\n3. Pengertian Logaritma:\nLogaritma adalah kebalikan (invers) dari eksponen. Jika a^c = b, maka ^a log b = c.\nContoh: 2^3 = 8 maka ^2 log 8 = 3.",
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_published' => true,
                'published_at' => now()->subDays(2),
            ]
        );

        // Contoh File Lampiran Privat per Tenant
        $sampleRelPath = "schools/{$schoolA->id}/materials/modul-eksponen-logaritma.txt";
        Storage::disk('local')->put($sampleRelPath, "MODUL RINGKAS MATEMATIKA WAJIB KELAS X\nBab 1: Eksponen dan Logaritma\nDisusun oleh: Budi Santoso, S.Pd. (SMA Harapan Kediri)\n");
        MaterialAttachment::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'material_id' => $mat1->id, 'original_name' => 'Modul-Eksponen-Logaritma.txt'],
            [
                'file_path' => $sampleRelPath,
                'mime_type' => 'text/plain',
                'file_size' => strlen("MODUL RINGKAS MATEMATIKA WAJIB KELAS X\nBab 1: Eksponen dan Logaritma\nDisusun oleh: Budi Santoso, S.Pd. (SMA Harapan Kediri)\n"),
                'uploaded_by' => $teacherA->id,
            ]
        );

        Material::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'slug' => 'gerak-lurus-beraturan-dan-berubah-beraturan'],
            [
                'academic_year_id' => $ayA->id,
                'semester_id' => $semA->id,
                'standard_link_id' => $classX->id,
                'subject_id' => $subjPhysics->id,
                'teacher_id' => $teacherA->id,
                'title' => 'Bab 2: Kinematika Gerak Lurus (GLB & GLBB)',
                'summary' => 'Konsep jarak, perpindahan, kecepatan, percepatan, serta rumus dasar GLB dan GLBB.',
                'content' => "1. Gerak Lurus Beraturan (GLB)\nKecepatan benda konstan (v tetap, a = 0).\nRumus: s = v × t\n\n2. Gerak Lurus Berubah Beraturan (GLBB)\nPercepatan benda konstan (a tetap).\nRumus utama:\n- vt = v0 + a × t\n- s = v0 × t + 1/2 × a × t^2\n- vt^2 = v0^2 + 2 × a × s",
                'youtube_url' => null,
                'is_published' => true,
                'published_at' => now()->subDay(),
            ]
        );

        // Kisi-Kisi Ujian Dummy
        $bpMath = ExamBlueprint::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'title' => 'Kisi-Kisi Latihan UTS Matematika Wajib Kelas X'],
            [
                'academic_year_id' => $ayA->id,
                'semester_id' => $semA->id,
                'standard_link_id' => $classX->id,
                'subject_id' => $subjMath->id,
                'teacher_id' => $teacherA->id,
                'exam_category' => 'uts',
                'description' => 'Panduan materi dan indikator soal yang akan diujikan pada Latihan & UTS Semester Ganjil.',
                'indicators' => [
                    [
                        'competency' => '3.1 Sifat-Sifat Eksponen',
                        'indicator' => 'Siswa dapat menyederhanakan operasi perkalian dan pembagian bilangan berpangkat.',
                        'level' => 'L1 (Pemahaman)',
                        'form' => 'Pilihan Ganda',
                        'numbers' => 'No. 1 - 2 (40%)',
                    ],
                    [
                        'competency' => '3.2 Persamaan Eksponen',
                        'indicator' => 'Siswa dapat menentukan nilai x pada persamaan eksponen sederhana.',
                        'level' => 'L2 (Aplikasi)',
                        'form' => 'Pilihan Ganda',
                        'numbers' => 'No. 3 (20%)',
                    ],
                    [
                        'competency' => '3.3 Konsep & Sifat Logaritma',
                        'indicator' => 'Siswa dapat menghitung nilai logaritma berdasarkan hubungan eksponen.',
                        'level' => 'L2 (Aplikasi)',
                        'form' => 'Pilihan Ganda',
                        'numbers' => 'No. 4 - 5 (40%)',
                    ],
                ],
                'is_published' => true,
            ]
        );

        $bpPhys = ExamBlueprint::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'title' => 'Kisi-Kisi Latihan Ulangan Harian Fisika: GLB & GLBB'],
            [
                'academic_year_id' => $ayA->id,
                'semester_id' => $semA->id,
                'standard_link_id' => $classX->id,
                'subject_id' => $subjPhysics->id,
                'teacher_id' => $teacherA->id,
                'exam_category' => 'ulangan_harian',
                'description' => 'Kisi-kisi soal kinematika gerak lurus untuk persiapan ulangan harian.',
                'indicators' => [
                    [
                        'competency' => '3.4 Gerak Lurus Beraturan (GLB)',
                        'indicator' => 'Menghitung jarak tempuh benda dengan kecepatan tetap.',
                        'level' => 'L1 (Pemahaman)',
                        'form' => 'Pilihan Ganda',
                        'numbers' => 'No. 1 - 2 (50%)',
                    ],
                    [
                        'competency' => '3.4 Gerak Lurus Berubah Beraturan (GLBB)',
                        'indicator' => 'Menentukan kecepatan akhir dan percepatan benda pada GLBB.',
                        'level' => 'L2 (Aplikasi)',
                        'form' => 'Pilihan Ganda',
                        'numbers' => 'No. 3 - 4 (50%)',
                    ],
                ],
                'is_published' => true,
            ]
        );

        // Latihan Ujian CBT 1: Matematika Wajib
        $examMath = CbtExam::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'title' => 'Latihan Ujian: Eksponen & Logaritma'],
            [
                'academic_year_id' => $ayA->id,
                'semester_id' => $semA->id,
                'standard_link_id' => $classX->id,
                'subject_id' => $subjMath->id,
                'blueprint_id' => $bpMath->id,
                'teacher_id' => $teacherA->id,
                'type' => 'practice',
                'instructions' => 'Kerjakan soal dengan teliti. Jawaban tersimpan otomatis dan nilai langsung keluar setelah dikumpulkan.',
                'duration_minutes' => 20,
                'passing_score' => 75,
                'max_attempts' => 5,
                'show_result_immediately' => true,
                'is_published' => true,
            ]
        );

        if ($examMath->questions()->withoutGlobalScope('tenant')->count() === 0) {
            $mathQuestions = [
                [
                    'text' => 'Hasil dari 2^3 × 2^4 adalah ...',
                    'explanation' => 'Berdasarkan sifat a^m × a^n = a^(m+n), maka 2^3 × 2^4 = 2^(3+4) = 2^7 = 128.',
                    'options' => [
                        ['A', '64', false],
                        ['B', '128', true],
                        ['C', '256', false],
                        ['D', '32', false],
                    ],
                ],
                [
                    'text' => 'Bentuk sederhana dari (3^5) / (3^2) adalah ...',
                    'explanation' => 'Sifat pembagian eksponen: a^m / a^n = a^(m-n), sehingga 3^(5-2) = 3^3 = 27.',
                    'options' => [
                        ['A', '9', false],
                        ['B', '18', false],
                        ['C', '27', true],
                        ['D', '81', false],
                    ],
                ],
                [
                    'text' => 'Nilai x yang memenuhi persamaan 2^(x+1) = 16 adalah ...',
                    'explanation' => '16 = 2^4, sehingga x + 1 = 4 → x = 3.',
                    'options' => [
                        ['A', '2', false],
                        ['B', '3', true],
                        ['C', '4', false],
                        ['D', '5', false],
                    ],
                ],
                [
                    'text' => 'Nilai dari ^2 log 32 adalah ...',
                    'explanation' => 'Karena 2^5 = 32, maka ^2 log 32 = 5.',
                    'options' => [
                        ['A', '4', false],
                        ['B', '5', true],
                        ['C', '6', false],
                        ['D', '16', false],
                    ],
                ],
                [
                    'text' => 'Nilai dari 5^0 + 3^1 adalah ...',
                    'explanation' => '5^0 = 1 dan 3^1 = 3, sehingga 1 + 3 = 4.',
                    'options' => [
                        ['A', '3', false],
                        ['B', '4', true],
                        ['C', '5', false],
                        ['D', '8', false],
                    ],
                ],
            ];

            foreach ($mathQuestions as $i => $qData) {
                $q = CbtQuestion::create([
                    'school_id' => $schoolA->id,
                    'cbt_exam_id' => $examMath->id,
                    'question_type' => 'multiple_choice',
                    'question_text' => $qData['text'],
                    'explanation' => $qData['explanation'],
                    'points' => 20,
                    'order_no' => $i + 1,
                ]);
                foreach ($qData['options'] as $j => [$label, $text, $correct]) {
                    CbtQuestionOption::create([
                        'school_id' => $schoolA->id,
                        'cbt_question_id' => $q->id,
                        'label' => $label,
                        'option_text' => $text,
                        'is_correct' => $correct,
                        'order_no' => $j + 1,
                    ]);
                }
            }
        }

        // Latihan Ujian CBT 2: Fisika
        $examPhys = CbtExam::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'title' => 'Latihan Ujian: Gerak Lurus (GLB & GLBB)'],
            [
                'academic_year_id' => $ayA->id,
                'semester_id' => $semA->id,
                'standard_link_id' => $classX->id,
                'subject_id' => $subjPhysics->id,
                'blueprint_id' => $bpPhys->id,
                'teacher_id' => $teacherA->id,
                'type' => 'practice',
                'instructions' => 'Pilih satu jawaban yang paling benar berdasarkan konsep GLB dan GLBB.',
                'duration_minutes' => 15,
                'passing_score' => 75,
                'max_attempts' => 5,
                'show_result_immediately' => true,
                'is_published' => true,
            ]
        );

        if ($examPhys->questions()->withoutGlobalScope('tenant')->count() === 0) {
            $physQuestions = [
                [
                    'text' => 'Sebuah mobil melaju dengan kecepatan tetap 20 m/s selama 10 detik. Jarak yang ditempuh adalah ...',
                    'explanation' => 'Pada GLB, s = v × t = 20 × 10 = 200 meter.',
                    'options' => [
                        ['A', '100 meter', false],
                        ['B', '200 meter', true],
                        ['C', '300 meter', false],
                        ['D', '20 meter', false],
                    ],
                ],
                [
                    'text' => 'Ciri utama Gerak Lurus Beraturan (GLB) adalah ...',
                    'explanation' => 'Pada GLB kecepatan tetap dan percepatan bernilai nol (a = 0).',
                    'options' => [
                        ['A', 'Percepatan selalu bertambah', false],
                        ['B', 'Kecepatan tetap dan percepatan nol', true],
                        ['C', 'Lintasan melingkar', false],
                        ['D', 'Kecepatan selalu nol', false],
                    ],
                ],
                [
                    'text' => 'Benda mula-mula diam (v0 = 0) lalu dipercepat 4 m/s² selama 5 detik. Kecepatan akhirnya adalah ...',
                    'explanation' => 'vt = v0 + a × t = 0 + 4 × 5 = 20 m/s.',
                    'options' => [
                        ['A', '9 m/s', false],
                        ['B', '15 m/s', false],
                        ['C', '20 m/s', true],
                        ['D', '25 m/s', false],
                    ],
                ],
                [
                    'text' => 'Satuan SI untuk percepatan adalah ...',
                    'explanation' => 'Percepatan adalah perubahan kecepatan per satuan waktu, satuannya m/s².',
                    'options' => [
                        ['A', 'm/s', false],
                        ['B', 'm/s²', true],
                        ['C', 'Newton', false],
                        ['D', 'Joule', false],
                    ],
                ],
            ];

            foreach ($physQuestions as $i => $qData) {
                $q = CbtQuestion::create([
                    'school_id' => $schoolA->id,
                    'cbt_exam_id' => $examPhys->id,
                    'question_type' => 'multiple_choice',
                    'question_text' => $qData['text'],
                    'explanation' => $qData['explanation'],
                    'points' => 25,
                    'order_no' => $i + 1,
                ]);
                foreach ($qData['options'] as $j => [$label, $text, $correct]) {
                    CbtQuestionOption::create([
                        'school_id' => $schoolA->id,
                        'cbt_question_id' => $q->id,
                        'label' => $label,
                        'option_text' => $text,
                        'is_correct' => $correct,
                        'order_no' => $j + 1,
                    ]);
                }
            }
        }

        // Kategori Penilaian Awal (Grade Categories untuk Gradebook gaya Excel)
        $catMathTugas = GradeCategory::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'standard_link_id' => $classX->id, 'subject_id' => $subjMath->id, 'name' => 'Tugas 1'],
            ['academic_year_id' => $ayA->id, 'weight' => 25, 'max_score' => 100, 'order_no' => 1, 'created_by' => $teacherA->id]
        );
        $catMathUH = GradeCategory::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'standard_link_id' => $classX->id, 'subject_id' => $subjMath->id, 'name' => 'UH 1'],
            ['academic_year_id' => $ayA->id, 'weight' => 35, 'max_score' => 100, 'order_no' => 2, 'created_by' => $teacherA->id]
        );
        $catMathUTS = GradeCategory::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'standard_link_id' => $classX->id, 'subject_id' => $subjMath->id, 'name' => 'UTS'],
            ['academic_year_id' => $ayA->id, 'weight' => 40, 'max_score' => 100, 'order_no' => 3, 'created_by' => $teacherA->id]
        );
        $catPhysPraktik = GradeCategory::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'standard_link_id' => $classX->id, 'subject_id' => $subjPhysics->id, 'name' => 'Praktikum 1'],
            ['academic_year_id' => $ayA->id, 'weight' => 50, 'max_score' => 100, 'order_no' => 1, 'created_by' => $teacherA->id]
        );
        $catPhysTugas = GradeCategory::withoutGlobalScope('tenant')->updateOrCreate(
            ['school_id' => $schoolA->id, 'standard_link_id' => $classX->id, 'subject_id' => $subjPhysics->id, 'name' => 'Tugas 1'],
            ['academic_year_id' => $ayA->id, 'weight' => 50, 'max_score' => 100, 'order_no' => 2, 'created_by' => $teacherA->id]
        );

        // Contoh Daftar Nilai Awal untuk Andi
        $andi = $students[0];
        $initialGrades = [
            [$subjMath->id, $catMathTugas->id, 'tugas', 'Tugas 1: Latihan Sifat Eksponen', 88, 'Sangat baik, rapi dalam langkah penyelesaian.'],
            [$subjMath->id, $catMathUH->id, 'ulangan_harian', 'Ulangan Harian 1: Eksponen', 82, 'Tuntas, tingkatkan ketelitian pada logaritma.'],
            [$subjMath->id, $catMathUTS->id, 'uts', 'UTS Semester Ganjil', 85, 'Konsisten.'],
            [$subjPhysics->id, $catPhysPraktik->id, 'praktik', 'Praktikum Pengukuran Jangka Sorong', 92, 'Hasil pengukuran sangat presisi.'],
            [$subjPhysics->id, $catPhysTugas->id, 'tugas', 'Tugas 1: Analisis Grafik GLB', 74, 'Perlu latihan tambahan pada konversi satuan.'],
        ];
        foreach ($initialGrades as [$subId, $catId, $cat, $title, $score, $notes]) {
            StudentGrade::withoutGlobalScope('tenant')->updateOrCreate(
                ['school_id' => $schoolA->id, 'student_id' => $andi->id, 'grade_category_id' => $catId],
                [
                    'academic_year_id' => $ayA->id,
                    'semester_id' => $semA->id,
                    'standard_link_id' => $classX->id,
                    'subject_id' => $subId,
                    'category' => $cat,
                    'title' => $title,
                    'score' => $score,
                    'max_score' => 100,
                    'predicate' => StudentGrade::computePredicate($score),
                    'notes' => $notes,
                    'graded_by' => $teacherA->id,
                    'graded_at' => now()->subDays(rand(1, 7)),
                ]
            );
        }
    }

    private function createUserWithProfile(
        int $schoolId,
        int $usergroupId,
        string $role,
        string $firstName,
        string $lastName,
        string $email,
        string $regNo,
        string $password
    ): User {
        $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $firstName.$lastName)).$schoolId;

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'school_id' => $schoolId,
                'usergroup_id' => $usergroupId,
                'name' => $username,
                'registration_number' => $regNo,
                'password' => $password,
                'status' => 'active',
                'email_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        Userprofile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'school_id' => $schoolId,
                'usergroup_id' => $usergroupId,
                'firstname' => $firstName,
                'lastname' => $lastName,
                'status' => 'active',
                'registration_number' => $regNo,
            ]
        );

        SchoolUser::updateOrCreate(
            ['school_id' => $schoolId, 'user_id' => $user->id],
            [
                'usergroup_id' => $usergroupId,
                'role' => $role,
                'status' => 'active',
                'is_default' => true,
            ]
        );

        return $user;
    }
}
