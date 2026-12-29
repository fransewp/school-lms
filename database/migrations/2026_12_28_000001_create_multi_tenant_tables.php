<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('school_domains')) {
            Schema::create('school_domains', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->string('domain')->unique();
                $table->boolean('is_primary')->default(false);
                $table->boolean('is_custom')->default(false);
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->index(['school_id', 'is_primary']);
            });
        }

        if (! Schema::hasTable('school_brandings')) {
            Schema::create('school_brandings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->unique();
                $table->string('portal_title')->nullable();
                $table->string('school_logo')->nullable();
                $table->string('favicon')->nullable();
                $table->string('primary_color', 20)->default('#2563eb');
                $table->string('secondary_color', 20)->default('#0f172a');
                $table->string('login_background')->nullable();
                $table->string('welcome_message')->nullable();
                $table->text('description')->nullable();
                $table->text('address')->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('school_settings')) {
            Schema::create('school_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->string('key', 100);
                $table->text('value')->nullable();
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->unique(['school_id', 'key']);
            });
        }

        if (! Schema::hasTable('school_user')) {
            Schema::create('school_user', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('usergroup_id')->nullable();
                $table->string('role', 40)->default('student');
                $table->string('status', 20)->default('active');
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->unique(['school_id', 'user_id']);
                $table->index(['user_id', 'status']);
                $table->index(['school_id', 'role']);
            });
        }

        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->string('code', 30);
                $table->string('name');
                $table->boolean('status')->default(true);
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->unique(['school_id', 'code']);
            });
        }

        if (! Schema::hasTable('semesters')) {
            Schema::create('semesters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id');
                $table->unsignedInteger('academic_year_id');
                $table->string('name');
                $table->unsignedTinyInteger('semester_number')->default(1);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->boolean('is_active')->default(false);
                $table->timestamps();

                $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
                $table->foreign('academic_year_id')->references('id')->on('academic_years')->onDelete('cascade');
                $table->index(['school_id', 'academic_year_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('school_user');
        Schema::dropIfExists('school_settings');
        Schema::dropIfExists('school_brandings');
        Schema::dropIfExists('school_domains');
    }
};
