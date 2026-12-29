<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('userprofiles', 'parent_name')) {
            Schema::table('userprofiles', function (Blueprint $table) {
                $table->string('parent_name', 120)->nullable()->after('alternate_no');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('userprofiles', 'parent_name')) {
            Schema::table('userprofiles', function (Blueprint $table) {
                $table->dropColumn('parent_name');
            });
        }
    }
};
