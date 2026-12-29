<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cbt_questions', 'image_path')) {
            Schema::table('cbt_questions', function (Blueprint $table) {
                $table->string('image_path', 255)->nullable()->after('question_text');
            });
        }

        if (! Schema::hasTable('lms_assignments')) {
            Schema::create('lms_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('academic_year_id')->nullable();
                $table->unsignedBigInteger('standard_link_id')->index();
                $table->unsignedBigInteger('subject_id')->index();
                $table->unsignedBigInteger('teacher_id')->index();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->string('attachment_path', 255)->nullable();
                $table->string('attachment_name', 255)->nullable();
                $table->timestamp('due_at')->nullable();
                $table->decimal('max_score', 6, 2)->default(100);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lms_assignment_submissions')) {
            Schema::create('lms_assignment_submissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('lms_assignment_id')->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->text('notes')->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->string('file_mime', 100)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->boolean('is_late')->default(false);
                $table->decimal('score', 6, 2)->nullable();
                $table->text('teacher_feedback')->nullable();
                $table->unsignedBigInteger('graded_by')->nullable();
                $table->timestamp('graded_at')->nullable();
                $table->timestamps();

                $table->unique(['lms_assignment_id', 'student_id'], 'lms_assign_sub_unique');
            });
        }

        if (! Schema::hasTable('school_announcements')) {
            Schema::create('school_announcements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('title', 200);
                $table->text('content');
                $table->string('audience', 20)->default('all'); // all, teachers, students
                $table->boolean('is_pinned')->default(false);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_announcements');
        Schema::dropIfExists('lms_assignment_submissions');
        Schema::dropIfExists('lms_assignments');

        if (Schema::hasColumn('cbt_questions', 'image_path')) {
            Schema::table('cbt_questions', function (Blueprint $table) {
                $table->dropColumn('image_path');
            });
        }
    }
};
