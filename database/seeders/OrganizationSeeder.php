<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Organization;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Primary Demo Organization
        $org = Organization::firstOrCreate(
            ['code' => 'UNS-TEK'],
            [
                'name' => 'Universitas Sains dan Teknologi Nusantara',
                'is_active' => true,
            ]
        );

        $departments = [
            [
                'name' => 'Biro Administrasi Akademik & Kemahasiswaan',
                'code' => 'BAAK',
                'is_active' => true,
            ],
            [
                'name' => 'Biro Administrasi Umum dan Keuangan',
                'code' => 'BAUK',
                'is_active' => true,
            ],
            [
                'name' => 'Lembaga Penjaminan Mutu Internal',
                'code' => 'LPMI',
                'is_active' => true,
            ],
            [
                'name' => 'Lembaga Penelitian dan Pengabdian Masyarakat',
                'code' => 'LPPM',
                'is_active' => true,
            ],
            [
                'name' => 'Fakultas Teknologi Informasi',
                'code' => 'FTI',
                'is_active' => true,
            ],
            [
                'name' => 'Fakultas Ekonomi dan Bisnis',
                'code' => 'FEB',
                'is_active' => true,
            ],
            [
                'name' => 'Unit Pelaksana Teknis Perpustakaan',
                'code' => 'UPT-PERPUS',
                'is_active' => true,
            ],
            [
                'name' => 'Pusat Pengembangan Karir (Nonaktif)',
                'code' => 'PPK-OLD',
                'is_active' => false,
            ],
        ];

        foreach ($departments as $deptData) {
            Department::firstOrCreate(
                [
                    'organization_id' => $org->id,
                    'code' => $deptData['code'],
                ],
                [
                    'name' => $deptData['name'],
                    'is_active' => $deptData['is_active'],
                ]
            );
        }

        // 2. Second Organization (for multi-tenant boundary testing)
        $org2 = Organization::firstOrCreate(
            ['code' => 'POLTEK-MEGA'],
            [
                'name' => 'Politeknik Mega Mandiri',
                'is_active' => true,
            ]
        );

        Department::firstOrCreate(
            [
                'organization_id' => $org2->id,
                'code' => 'JUR-TI',
            ],
            [
                'name' => 'Jurusan Teknik Informatika',
                'is_active' => true,
            ]
        );

        Department::firstOrCreate(
            [
                'organization_id' => $org2->id,
                'code' => 'BAG-KEU',
            ],
            [
                'name' => 'Bagian Keuangan & Umum',
                'is_active' => true,
            ]
        );
    }
}
