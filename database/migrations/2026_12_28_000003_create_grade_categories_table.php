<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('grade_categories')) {
            Schema::create('grade_categories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('academic_year_id');
                $table->unsignedInteger('standard_link_id');
                $table->unsignedInteger('subject_id');
                $table->string('name', 100);
                $table->decimal('weight', 5, 2)->default(100);
                $table->decimal('max_score', 6, 2)->default(100);
                $table->unsignedInteger('order_no')->default(1);
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $table->foreign('standard_link_id')->references('id')->on('standards_link')->onDelete('cascade');
                $table->foreign('subject_id')->references('id')->on('subjects')->onDelete('cascade');
                $table->index(['school_id', 'standard_link_id', 'subject_id']);
            });
        }

        if (Schema::hasTable('student_grades') && ! Schema::hasColumn('student_grades', 'grade_category_id')) {
            Schema::table('student_grades', function (Blueprint $table) {
                $table->unsignedBigInteger('grade_category_id')->nullable()->after('cbt_exam_id');
                $table->foreign('grade_category_id')->references('id')->on('grade_categories')->onDelete('set null');
                $table->index(['school_id', 'grade_category_id', 'student_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_grades') && Schema::hasColumn('student_grades', 'grade_category_id')) {
            Schema::table('student_grades', function (Blueprint $table) {
                $table->dropForeign(['grade_category_id']);
                $table->dropColumn('grade_category_id');
            });
        }

        Schema::dropIfExists('grade_categories');
    }
};
