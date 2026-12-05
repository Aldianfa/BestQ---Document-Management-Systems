<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $org = Organization::where('code', 'UNS-TEK')->first();
        $baak = Department::where('organization_id', $org?->id)->where('code', 'BAAK')->first();
        $bauk = Department::where('organization_id', $org?->id)->where('code', 'BAUK')->first();
        $lpmi = Department::where('organization_id', $org?->id)->where('code', 'LPMI')->first();

        $defaultPassword = Hash::make('password');

        // 1. Consultant Admin
        User::firstOrCreate(
            ['email' => 'consultant@bestq.id'],
            [
                'name' => 'Ir. Hendra Wijaya, M.M. (Consultant Lead)',
                'password' => $defaultPassword,
                'role' => UserRole::ConsultantAdmin,
                'organization_id' => null,
                'department_id' => null,
            ]
        );

        // 2. Organization Admin
        User::firstOrCreate(
            ['email' => 'admin.org@kampus.ac.id'],
            [
                'name' => 'Dr. Bambang Sutrisno (Wakil Rektor / Admin Org)',
                'password' => $defaultPassword,
                'role' => UserRole::OrganizationAdmin,
                'organization_id' => $org?->id,
                'department_id' => null,
            ]
        );

        // 3. Department PIC 1 (Akademik)
        User::firstOrCreate(
            ['email' => 'pic.akademik@kampus.ac.id'],
            [
                'name' => 'Dra. Siti Rahmah (PIC BAAK)',
                'password' => $defaultPassword,
                'role' => UserRole::DepartmentPic,
                'organization_id' => $org?->id,
                'department_id' => $baak?->id,
            ]
        );

        // 4. Department PIC 2 (Keuangan)
        User::firstOrCreate(
            ['email' => 'pic.keuangan@kampus.ac.id'],
            [
                'name' => 'Drs. Agus Haryanto, Ak. (PIC BAUK)',
                'password' => $defaultPassword,
                'role' => UserRole::DepartmentPic,
                'organization_id' => $org?->id,
                'department_id' => $bauk?->id,
            ]
        );

        // 5. Department PIC 3 (Penjaminan Mutu)
        User::firstOrCreate(
            ['email' => 'pic.lpmi@kampus.ac.id'],
            [
                'name' => 'Prof. Dr. Suryanto (Ketua LPMI)',
                'password' => $defaultPassword,
                'role' => UserRole::DepartmentPic,
                'organization_id' => $org?->id,
                'department_id' => $lpmi?->id,
            ]
        );
    }
}
