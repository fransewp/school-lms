<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('materials')) {
            Schema::create('materials', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('academic_year_id');
                $table->unsignedBigInteger('semester_id')->nullable();
                $table->unsignedInteger('standard_link_id');
                $table->unsignedInteger('subject_id');
                $table->unsignedInteger('teacher_id');
                $table->string('title');
                $table->string('slug');
                $table->text('summary')->nullable();
                $table->longText('content')->nullable();
                $table->string('youtube_url')->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $table->foreign('semester_id')->references('id')->on('semesters')->onDelete('set null');
                $table->foreign('standard_link_id')->references('id')->on('standards_link')->onDelete('cascade');
                $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
                $table->foreign('teacher_id')->references('id')->on('users')->onDelete('cascade');

                $table->index(['school_id', 'standard_link_id', 'subject_id']);
                $table->index(['school_id', 'is_published']);
            });
        }

        if (! Schema::hasTable('material_attachments')) {
            Schema::create('material_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('material_id');
                $table->string('original_name');
                $table->string('file_path');
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->unsignedInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('material_id')->references('id')->on('materials')->onDelete('cascade');
                $table->index(['school_id', 'material_id']);
            });
        }

        if (! Schema::hasTable('exam_blueprints')) {
            Schema::create('exam_blueprints', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('academic_year_id');
                $table->unsignedBigInteger('semester_id')->nullable();
                $table->unsignedInteger('standard_link_id');
                $table->unsignedInteger('subject_id');
                $table->unsignedInteger('teacher_id');
                $table->string('title');
                $table->string('exam_category', 40)->default('latihan');
                $table->text('description')->nullable();
                $table->json('indicators')->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $table->foreign('semester_id')->references('id')->on('semesters')->onDelete('set null');
                $table->foreign('standard_link_id')->references('id')->on('standards_link')->onDelete('cascade');
                $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
                $table->foreign('teacher_id')->references('id')->on('users')->onDelete('cascade');

                $table->index(['school_id', 'standard_link_id', 'subject_id']);
            });
        }

        if (! Schema::hasTable('cbt_exams')) {
            Schema::create('cbt_exams', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('academic_year_id');
                $table->unsignedBigInteger('semester_id')->nullable();
                $table->unsignedInteger('standard_link_id');
                $table->unsignedInteger('subject_id');
                $table->unsignedBigInteger('blueprint_id')->nullable();
                $table->unsignedInteger('teacher_id');
                $table->string('title');
                $table->string('type', 30)->default('practice');
                $table->text('instructions')->nullable();
                $table->unsignedInteger('duration_minutes')->default(30);
                $table->decimal('passing_score', 5, 2)->default(75.00);
                $table->unsignedTinyInteger('max_attempts')->default(3);
                $table->boolean('shuffle_questions')->default(false);
                $table->boolean('shuffle_options')->default(false);
                $table->boolean('show_result_immediately')->default(true);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $table->foreign('semester_id')->references('id')->on('semesters')->onDelete('set null');
                $table->foreign('standard_link_id')->references('id')->on('standards_link')->onDelete('cascade');
                $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
                $table->foreign('blueprint_id')->references('id')->on('exam_blueprints')->onDelete('set null');
                $table->foreign('teacher_id')->references('id')->on('users')->onDelete('cascade');

                $table->index(['school_id', 'standard_link_id', 'is_published']);
            });
        }

        if (! Schema::hasTable('cbt_questions')) {
            Schema::create('cbt_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('cbt_exam_id');
                $table->string('question_type', 30)->default('multiple_choice');
                $table->text('question_text');
                $table->text('explanation')->nullable();
                $table->decimal('points', 6, 2)->default(10.00);
                $table->unsignedInteger('order_no')->default(1);
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('cbt_exam_id')->references('id')->on('cbt_exams')->onDelete('cascade');
                $table->index(['school_id', 'cbt_exam_id', 'order_no']);
            });
        }

        if (! Schema::hasTable('cbt_question_options')) {
            Schema::create('cbt_question_options', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('cbt_question_id');
                $table->string('label', 5);
                $table->text('option_text');
                $table->boolean('is_correct')->default(false);
                $table->unsignedInteger('order_no')->default(1);
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('cbt_question_id')->references('id')->on('cbt_questions')->onDelete('cascade');
                $table->index(['school_id', 'cbt_question_id']);
            });
        }

        if (! Schema::hasTable('cbt_exam_attempts')) {
            Schema::create('cbt_exam_attempts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('cbt_exam_id');
                $table->unsignedInteger('student_id');
                $table->unsignedTinyInteger('attempt_number')->default(1);
                $table->string('status', 20)->default('in_progress');
                $table->timestamp('started_at');
                $table->timestamp('expires_at');
                $table->timestamp('submitted_at')->nullable();
                $table->decimal('total_points', 8, 2)->default(0);
                $table->decimal('earned_points', 8, 2)->default(0);
                $table->decimal('score', 6, 2)->default(0);
                $table->string('submission_token', 64)->nullable()->unique();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('cbt_exam_id')->references('id')->on('cbt_exams')->onDelete('cascade');
                $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
                $table->index(['school_id', 'cbt_exam_id', 'student_id']);
            });
        }

        if (! Schema::hasTable('cbt_exam_answers')) {
            Schema::create('cbt_exam_answers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedBigInteger('attempt_id');
                $table->unsignedBigInteger('question_id');
                $table->unsignedBigInteger('selected_option_id')->nullable();
                $table->text('essay_answer')->nullable();
                $table->boolean('is_correct')->nullable();
                $table->decimal('points_awarded', 6, 2)->default(0);
                $table->text('teacher_feedback')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('attempt_id')->references('id')->on('cbt_exam_attempts')->onDelete('cascade');
                $table->foreign('question_id')->references('id')->on('cbt_questions')->onDelete('cascade');
                $table->foreign('selected_option_id')->references('id')->on('cbt_question_options')->onDelete('set null');
                $table->unique(['attempt_id', 'question_id']);
                $table->index(['school_id', 'attempt_id']);
            });
        }

        if (! Schema::hasTable('student_grades')) {
            Schema::create('student_grades', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('academic_year_id');
                $table->unsignedBigInteger('semester_id')->nullable();
                $table->unsignedInteger('standard_link_id');
                $table->unsignedInteger('subject_id');
                $table->unsignedInteger('student_id');
                $table->unsignedBigInteger('cbt_exam_id')->nullable();
                $table->string('category', 40)->default('latihan');
                $table->string('title');
                $table->decimal('score', 6, 2)->default(0);
                $table->decimal('max_score', 6, 2)->default(100);
                $table->string('predicate', 5)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedInteger('graded_by')->nullable();
                $table->timestamp('graded_at')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $table->foreign('semester_id')->references('id')->on('semesters')->onDelete('set null');
                $table->foreign('standard_link_id')->references('id')->on('standards_link')->onDelete('cascade');
                $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
                $table->foreign('student_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('cbt_exam_id')->references('id')->on('cbt_exams')->onDelete('set null');
                $table->index(['school_id', 'student_id', 'subject_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_grades');
        Schema::dropIfExists('cbt_exam_answers');
        Schema::dropIfExists('cbt_exam_attempts');
        Schema::dropIfExists('cbt_question_options');
        Schema::dropIfExists('cbt_questions');
        Schema::dropIfExists('cbt_exams');
        Schema::dropIfExists('exam_blueprints');
        Schema::dropIfExists('material_attachments');
        Schema::dropIfExists('materials');
    }
};
