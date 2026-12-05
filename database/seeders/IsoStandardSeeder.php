<?php

namespace Database\Seeders;

use App\Models\IsoStandard;
use App\Models\IsoStandardFolder;
use Illuminate\Database\Seeder;

class IsoStandardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. ISO 9001:2015 - Sistem Manajemen Mutu
        $iso9001 = IsoStandard::firstOrCreate(
            ['code' => 'ISO-9001-2015'],
            [
                'name' => 'ISO 9001:2015 - Sistem Manajemen Mutu',
                'version' => '2015',
                'description' => 'Standar internasional untuk sistem manajemen mutu (QMS) berorientasi pada kepuasan pelanggan dan peningkatan berkelanjutan.',
                'is_active' => true,
            ]
        );

        $iso9001Folders = [
            // Required Folders (Wajib)
            [
                'folder_name' => '01. Dokumen Kebijakan Mutu & Rencana Strategis',
                'description' => 'Berisi kebijakan mutu pimpinan, visi misi, manual mutu, dan rencana strategis tahunan.',
                'is_required' => true,
                'sort_order' => 1,
            ],
            [
                'folder_name' => '02. Sasaran Mutu & Indikator Kinerja Utama (IKU)',
                'description' => 'Target sasaran mutu tiap departemen beserta matriks pengukuran ketercapaian berkala.',
                'is_required' => true,
                'sort_order' => 2,
            ],
            [
                'folder_name' => '03. Prosedur Operasional Standar (SOP) & Instruksi Kerja',
                'description' => 'Koleksi SOP resmi yang disahkan, bagan alur proses (flowchart), dan formulir kerja operasional.',
                'is_required' => true,
                'sort_order' => 3,
            ],
            [
                'folder_name' => '04. Laporan Hasil Audit Mutu Internal (AMI)',
                'description' => 'Daftar temuan audit internal, formulir ketidaksesuaian (KTS), dan rencana tindak lanjut koreksi.',
                'is_required' => true,
                'sort_order' => 4,
            ],
            [
                'folder_name' => '05. Tinjauan Manajemen & Notula Evaluasi Pimpinan',
                'description' => 'Materi presentasi rapat tinjauan manajemen (RTM), daftar hadir, dan notula keputusan evaluasi.',
                'is_required' => true,
                'sort_order' => 5,
            ],

            // Optional Folders (Opsional)
            [
                'folder_name' => '06. Identifikasi Risiko & Mitigasi Peluang Departemen',
                'description' => 'Matriks analisis risiko operasional dan rencana penanggulangan dampak risiko.',
                'is_required' => false,
                'sort_order' => 6,
            ],
            [
                'folder_name' => '07. Hasil Survei Kepuasan Pemangku Kepentingan',
                'description' => 'Laporan kuesioner kepuasan mahasiswa, dosen, tenaga kependidikan, atau mitra industri.',
                'is_required' => false,
                'sort_order' => 7,
            ],
            [
                'folder_name' => '08. Benchmarking & Bukti Kerjasama Eksternal',
                'description' => 'Dokumen studi tiru, laporan perbandingan performa, dan nota kesepahaman (MoU) eksternal.',
                'is_required' => false,
                'sort_order' => 8,
            ],
            [
                'folder_name' => '09. Log Kalibrasi & Pemeliharaan Sarana Prasarana',
                'description' => 'Jadwal pemeliharaan berkala, bukti kalibrasi alat laboratorium, dan inventaris fasilitas.',
                'is_required' => false,
                'sort_order' => 9,
            ],
        ];

        foreach ($iso9001Folders as $folder) {
            IsoStandardFolder::firstOrCreate(
                [
                    'iso_standard_id' => $iso9001->id,
                    'folder_name' => $folder['folder_name'],
                ],
                [
                    'description' => $folder['description'],
                    'is_required' => $folder['is_required'],
                    'sort_order' => $folder['sort_order'],
                ]
            );
        }

        // 2. ISO 27001:2022 - Sistem Manajemen Keamanan Informasi
        $iso27001 = IsoStandard::firstOrCreate(
            ['code' => 'ISO-27001-2022'],
            [
                'name' => 'ISO 27001:2022 - Keamanan Informasi',
                'version' => '2022',
                'description' => 'Standar internasional untuk pengelolaan keamanan aset informasi, data privasi, dan ketahanan siber organisasi.',
                'is_active' => true,
            ]
        );

        $iso27001Folders = [
            [
                'folder_name' => '01. Kebijakan Keamanan Informasi & Pedoman Privasi',
                'description' => 'Kebijakan tata kelola data, klasifikasi kerahasiaan informasi, dan persetujuan non-disclosure.',
                'is_required' => true,
                'sort_order' => 1,
            ],
            [
                'folder_name' => '02. Daftar Inventarisasi Aset Kritis & Penanggung Jawab',
                'description' => 'Inventaris server, basis data, aplikasi, repositori kode, dan perangkat keras departemen.',
                'is_required' => true,
                'sort_order' => 2,
            ],
            [
                'folder_name' => '03. Prosedur Kontrol Akses & Keamanan Fisik',
                'description' => 'Hak akses peran, kebijakan kata sandi, log akses ruang server, dan keamanan perangkat kerja.',
                'is_required' => true,
                'sort_order' => 3,
            ],
            [
                'folder_name' => '04. Laporan Insiden Keamanan & Audit Kerentanan',
                'description' => 'Catatan pelaporan insiden peretasan/kebocoran data dan hasil pengetesan kerentanan (vulnerability test).',
                'is_required' => true,
                'sort_order' => 4,
            ],
            [
                'folder_name' => '05. Rencana Kelangsungan Bisnis & Penanggulangan Bencana (BCP/DRP)',
                'description' => 'SOP pencadangan data (backup recovery), simulasi kegagalan sistem, dan kontak darurat.',
                'is_required' => false,
                'sort_order' => 5,
            ],
        ];

        foreach ($iso27001Folders as $folder) {
            IsoStandardFolder::firstOrCreate(
                [
                    'iso_standard_id' => $iso27001->id,
                    'folder_name' => $folder['folder_name'],
                ],
                [
                    'description' => $folder['description'],
                    'is_required' => $folder['is_required'],
                    'sort_order' => $folder['sort_order'],
                ]
            );
        }
    }
}
