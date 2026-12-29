<?php

use App\Http\Controllers\Portal\AnnouncementController;
use App\Http\Controllers\Portal\AssignmentController;
use App\Http\Controllers\Portal\BlueprintController;
use App\Http\Controllers\Portal\BrandingController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\ExamController;
use App\Http\Controllers\Portal\GradeController;
use App\Http\Controllers\Portal\MasterDataController;
use App\Http\Controllers\Portal\MaterialController;
use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\TeacherPortalController;
use Illuminate\Support\Facades\Route;

// Language switcher (Indonesian / English)
Route::post('/locale/{lang}', [PortalAuthController::class, 'switchLocale'])->name('portal.locale');

// Public tenant logo route (shared-hosting safe, no symlink needed)
Route::get('/portal/branding/logo', [BrandingController::class, 'logo'])->name('portal.branding.logo');

// Modern White-Label Auth & Student Registration
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [PortalAuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [PortalAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [PortalAuthController::class, 'register'])->name('register.submit');
    Route::post('/logout', [PortalAuthController::class, 'logout'])->middleware('auth')->name('logout');
});

// Modern Multi-Tenant LMS & CBT Portal
Route::prefix('lms')->name('lms.')->middleware(['auth', 'school.member'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // 1. Daftar Nilai
    Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');

    // 2. Materi Belajar
    Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
    Route::get('/materials/{id}', [MaterialController::class, 'show'])->name('materials.show');
    Route::get('/materials/{materialId}/attachments/{attachmentId}/download', [MaterialController::class, 'downloadAttachment'])
        ->name('materials.attachment.download');

    // 3. Kisi-Kisi Ujian
    Route::get('/blueprints', [BlueprintController::class, 'index'])->name('blueprints.index');
    Route::get('/blueprints/{id}', [BlueprintController::class, 'show'])->name('blueprints.show');

    // 4. Latihan & Ujian Online (CBT)
    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/exams/{id}', [ExamController::class, 'show'])->name('exams.show');
    Route::post('/exams/{id}/start', [ExamController::class, 'start'])->name('exams.start');
    Route::get('/questions/{questionId}/image', [ExamController::class, 'questionImage'])->name('questions.image');
    Route::get('/attempts/{attemptId}', [ExamController::class, 'take'])->name('attempts.take');
    Route::patch('/attempts/{attemptId}/answer', [ExamController::class, 'saveAnswer'])->name('attempts.answer');
    Route::post('/attempts/{attemptId}/submit', [ExamController::class, 'submit'])->name('attempts.submit');
    Route::get('/attempts/{attemptId}/result', [ExamController::class, 'result'])->name('attempts.result');

    // 5. Tugas / PR (Upload File & Foto Jawaban)
    Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::get('/assignments/{id}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::post('/assignments/{id}/submit', [AssignmentController::class, 'submit'])->name('assignments.submit');
    Route::get('/assignments/{id}/attachment', [AssignmentController::class, 'downloadAttachment'])->name('assignments.attachment');
    Route::get('/assignments/submissions/{submissionId}/download', [AssignmentController::class, 'downloadSubmission'])->name('assignments.submission.download');

    // Panel Guru (Switch Kelas Aktif, List Siswa, Materi, Kisi-Kisi, Ujian/Tryout & Bank Soal, Gradebook Excel, Rekap Wali Kelas)
    Route::get('/teacher', [TeacherPortalController::class, 'index'])->name('teacher.index');
    Route::post('/teacher/switch-context', [TeacherPortalController::class, 'switchContext'])->name('teacher.switch_context');
    Route::get('/teacher/homeroom', [TeacherPortalController::class, 'homeroom'])->name('teacher.homeroom');

    Route::post('/teacher/materials', [TeacherPortalController::class, 'storeMaterial'])->name('teacher.materials.store');
    Route::get('/teacher/materials/{id}/edit', [TeacherPortalController::class, 'editMaterial'])->name('teacher.materials.edit');
    Route::put('/teacher/materials/{id}', [TeacherPortalController::class, 'updateMaterial'])->name('teacher.materials.update');
    Route::patch('/teacher/materials/{id}/toggle-publish', [TeacherPortalController::class, 'toggleMaterialPublish'])->name('teacher.materials.toggle');
    Route::post('/teacher/materials/{id}/duplicate', [TeacherPortalController::class, 'duplicateMaterial'])->name('teacher.materials.duplicate');
    Route::delete('/teacher/materials/{id}', [TeacherPortalController::class, 'destroyMaterial'])->name('teacher.materials.destroy');

    Route::post('/teacher/blueprints', [TeacherPortalController::class, 'storeBlueprint'])->name('teacher.blueprints.store');
    Route::get('/teacher/blueprints/{id}/edit', [TeacherPortalController::class, 'editBlueprint'])->name('teacher.blueprints.edit');
    Route::put('/teacher/blueprints/{id}', [TeacherPortalController::class, 'updateBlueprint'])->name('teacher.blueprints.update');
    Route::patch('/teacher/blueprints/{id}/toggle-publish', [TeacherPortalController::class, 'toggleBlueprintPublish'])->name('teacher.blueprints.toggle');
    Route::post('/teacher/blueprints/{id}/duplicate', [TeacherPortalController::class, 'duplicateBlueprint'])->name('teacher.blueprints.duplicate');
    Route::delete('/teacher/blueprints/{id}', [TeacherPortalController::class, 'destroyBlueprint'])->name('teacher.blueprints.destroy');

    Route::post('/teacher/grade-categories', [TeacherPortalController::class, 'storeGradeCategory'])->name('teacher.grade_categories.store');
    Route::delete('/teacher/grade-categories/{id}', [TeacherPortalController::class, 'destroyGradeCategory'])->name('teacher.grade_categories.destroy');
    Route::post('/teacher/grades/bulk', [TeacherPortalController::class, 'bulkSaveGrades'])->name('teacher.grades.bulk');
    Route::get('/teacher/grades/export', [TeacherPortalController::class, 'exportGradesCsv'])->name('teacher.grades.export');
    Route::post('/teacher/grades', [TeacherPortalController::class, 'storeGrade'])->name('teacher.grades.store');

    Route::post('/teacher/exams', [TeacherPortalController::class, 'storeExam'])->name('teacher.exams.store');
    Route::get('/teacher/exams/{id}/edit', [TeacherPortalController::class, 'editExam'])->name('teacher.exams.edit');
    Route::put('/teacher/exams/{id}', [TeacherPortalController::class, 'updateExam'])->name('teacher.exams.update');
    Route::patch('/teacher/exams/{id}/toggle-publish', [TeacherPortalController::class, 'toggleExamPublish'])->name('teacher.exams.toggle');
    Route::post('/teacher/exams/{id}/duplicate', [TeacherPortalController::class, 'duplicateExam'])->name('teacher.exams.duplicate');
    Route::delete('/teacher/exams/{id}', [TeacherPortalController::class, 'destroyExam'])->name('teacher.exams.destroy');
    Route::get('/teacher/exams/{examId}/questions', [TeacherPortalController::class, 'manageExamQuestions'])->name('teacher.exams.questions');
    Route::post('/teacher/exams/{examId}/questions', [TeacherPortalController::class, 'storeExamQuestion'])->name('teacher.exams.questions.store');
    Route::get('/teacher/exams/{examId}/questions/template-csv', [TeacherPortalController::class, 'downloadQuestionsTemplate'])->name('teacher.exams.questions.template_csv');
    Route::post('/teacher/exams/{examId}/questions/import-csv', [TeacherPortalController::class, 'importQuestionsCsv'])->name('teacher.exams.questions.import_csv');
    Route::get('/teacher/exams/{examId}/questions/{questionId}/edit', [TeacherPortalController::class, 'editExamQuestion'])->name('teacher.exams.questions.edit');
    Route::put('/teacher/exams/{examId}/questions/{questionId}', [TeacherPortalController::class, 'updateExamQuestion'])->name('teacher.exams.questions.update');
    Route::delete('/teacher/exams/{examId}/questions/{questionId}', [TeacherPortalController::class, 'destroyExamQuestion'])->name('teacher.exams.questions.destroy');
    Route::post('/teacher/attempts/{attemptId}/grade-essay', [TeacherPortalController::class, 'gradeEssay'])->name('teacher.attempts.grade_essay');
    Route::delete('/teacher/attempts/{attemptId}/reset', [TeacherPortalController::class, 'resetAttempt'])->name('teacher.attempts.reset');

    // Tugas / PR (Guru)
    Route::post('/teacher/assignments', [AssignmentController::class, 'store'])->name('teacher.assignments.store');
    Route::patch('/teacher/assignments/{id}/toggle-publish', [AssignmentController::class, 'togglePublish'])->name('teacher.assignments.toggle');
    Route::delete('/teacher/assignments/{id}', [AssignmentController::class, 'destroy'])->name('teacher.assignments.destroy');
    Route::get('/teacher/assignments/{id}/submissions', [AssignmentController::class, 'submissions'])->name('teacher.assignments.submissions');
    Route::post('/teacher/assignments/submissions/{submissionId}/grade', [AssignmentController::class, 'gradeSubmission'])->name('teacher.assignments.submissions.grade');

    // Master Data Admin Sekolah (Guru, Siswa, Kelas, Mapel, Penugasan Guru, Import CSV, Reset Password)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/master', [MasterDataController::class, 'index'])->name('master');
        Route::post('/master/teachers', [MasterDataController::class, 'storeTeacher'])->name('master.teachers.store');
        Route::put('/master/teachers/{id}', [MasterDataController::class, 'updateTeacher'])->name('master.teachers.update');
        Route::post('/master/students', [MasterDataController::class, 'storeStudent'])->name('master.students.store');
        Route::put('/master/students/{id}', [MasterDataController::class, 'updateStudent'])->name('master.students.update');
        Route::post('/master/students/import-csv', [MasterDataController::class, 'importStudentsCsv'])->name('master.students.import_csv');
        Route::get('/master/students/template-csv', [MasterDataController::class, 'downloadStudentsTemplate'])->name('master.students.template_csv');
        Route::get('/master/students/export-csv', [MasterDataController::class, 'exportStudentsCsv'])->name('master.students.export_csv');
        Route::post('/master/students/promote-class', [MasterDataController::class, 'promoteStudentsClass'])->name('master.students.promote_class');
        Route::patch('/master/students/{id}/class', [MasterDataController::class, 'assignStudentClass'])->name('master.students.assign_class');
        Route::post('/master/users/{id}/reset-password', [MasterDataController::class, 'resetUserPassword'])->name('master.users.reset_password');
        Route::patch('/master/users/{id}/toggle-status', [MasterDataController::class, 'toggleUserStatus'])->name('master.users.toggle_status');
        Route::post('/master/classes', [MasterDataController::class, 'storeClass'])->name('master.classes.store');
        Route::put('/master/classes/{id}', [MasterDataController::class, 'updateClass'])->name('master.classes.update');
        Route::patch('/master/classes/{id}/toggle-status', [MasterDataController::class, 'toggleClassStatus'])->name('master.classes.toggle_status');
        Route::delete('/master/classes/{id}', [MasterDataController::class, 'destroyClass'])->name('master.classes.destroy');
        Route::post('/master/subjects', [MasterDataController::class, 'storeSubject'])->name('master.subjects.store');
        Route::put('/master/subjects/{id}', [MasterDataController::class, 'updateSubject'])->name('master.subjects.update');
        Route::patch('/master/subjects/{id}/toggle-status', [MasterDataController::class, 'toggleSubjectStatus'])->name('master.subjects.toggle_status');
        Route::post('/master/assignments', [MasterDataController::class, 'storeAssignment'])->name('master.assignments.store');
        Route::delete('/master/assignments/{id}', [MasterDataController::class, 'destroyAssignment'])->name('master.assignments.destroy');
        Route::post('/master/academic-years', [MasterDataController::class, 'storeAcademicYear'])->name('master.academic_years.store');
        Route::put('/master/academic-years/{id}', [MasterDataController::class, 'updateAcademicYear'])->name('master.academic_years.update');
        Route::patch('/master/academic-years/{id}/activate', [MasterDataController::class, 'activateAcademicYear'])->name('master.academic_years.activate');
        Route::delete('/master/academic-years/{id}', [MasterDataController::class, 'destroyAcademicYear'])->name('master.academic_years.destroy');
        Route::delete('/master/users/{id}', [MasterDataController::class, 'destroyUser'])->name('master.users.destroy');
        Route::delete('/master/subjects/{id}', [MasterDataController::class, 'destroySubject'])->name('master.subjects.destroy');

        // Pengumuman Sekolah
        Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::patch('/announcements/{id}/toggle-pin', [AnnouncementController::class, 'togglePin'])->name('announcements.toggle_pin');
        Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    // Pengaturan Bahasa, Ganti Password & White-Label Branding
    Route::get('/settings', [BrandingController::class, 'edit'])->name('settings.edit');
    Route::post('/settings/password', [BrandingController::class, 'updatePassword'])->name('settings.password.update');
    Route::post('/settings/branding', [BrandingController::class, 'update'])->name('settings.branding.update');
});
