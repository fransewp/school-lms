<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolBranding;
use App\Models\SchoolDomain;
use App\Models\SchoolSetting;
use App\Models\SchoolUser;
use App\Models\Semester;
use App\Models\User;
use App\Models\Usergroup;
use App\Models\Userprofile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CleanAdminOnlySeeder extends Seeder
{
    public function run(): void
    {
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

        $schoolName = config('app.school_name', 'SMA Harapan Kediri');
        $portalTitle = config('app.school_portal_title') ?: ('Portal Belajar '.$schoolName);

        $school = School::updateOrCreate(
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
            ['school_id' => $school->id, 'is_primary' => true, 'verified_at' => now()]
        );

        SchoolBranding::updateOrCreate(
            ['school_id' => $school->id],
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
            ['school_id' => $school->id, 'key' => 'locale'],
            ['value' => 'id']
        );

        AcademicYear::where('school_id', $school->id)->update(['status' => 0]);

        $ay = AcademicYear::updateOrCreate(
            ['school_id' => $school->id, 'name' => '2026/2027'],
            [
                'description' => 'Tahun Pelajaran 2026/2027',
                'start_date' => '2026-07-13',
                'end_date' => '2027-06-20',
                'status' => 1,
            ]
        );

        Semester::updateOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $ay->id, 'semester_number' => 1],
            [
                'name' => 'Semester Ganjil 2026/2027',
                'start_date' => '2026-07-13',
                'end_date' => '2026-12-19',
                'is_active' => true,
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@smaharapan.co.id'],
            [
                'school_id' => $school->id,
                'usergroup_id' => User::SCHOOLADMIN_USERGROUP_ID,
                'name' => 'adminsekolah',
                'registration_number' => 'ADM-001',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'email_verified' => 1,
                'email_verified_at' => now(),
            ]
        );

        Userprofile::updateOrCreate(
            ['user_id' => $admin->id],
            [
                'school_id' => $school->id,
                'usergroup_id' => User::SCHOOLADMIN_USERGROUP_ID,
                'firstname' => 'Admin',
                'lastname' => 'Sekolah',
                'status' => 'active',
                'registration_number' => 'ADM-001',
            ]
        );

        SchoolUser::updateOrCreate(
            ['school_id' => $school->id, 'user_id' => $admin->id],
            [
                'usergroup_id' => User::SCHOOLADMIN_USERGROUP_ID,
                'role' => 'school_admin',
                'status' => 'active',
                'is_default' => true,
            ]
        );
    }
}
