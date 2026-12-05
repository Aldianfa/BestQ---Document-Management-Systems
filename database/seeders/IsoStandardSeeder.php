<?php

namespace Database\Seeders;

use App\Models\IsoStandard;
use App\Models\IsoStandardClause;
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

        $iso9001ClausesData = [
            ['clause_code' => '4.1', 'title' => 'Memahami Organisasi dan Konteksnya', 'description' => 'Analisis isu internal/eksternal dan rencana strategis organisasi.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 1],
            ['clause_code' => '4.2', 'title' => 'Kebutuhan dan Harapan Pihak Berkepentingan', 'description' => 'Identifikasi pemangku kepentingan serta persyaratan yang relevan.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 2],
            ['clause_code' => '5.2', 'title' => 'Kebijakan Mutu', 'description' => 'Dokumen kebijakan mutu resmi yang disahkan pimpinan dan dikomunikasikan.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 3],
            ['clause_code' => '6.1', 'title' => 'Tindakan Mengatasi Risiko dan Peluang', 'description' => 'Daftar identifikasi risiko, evaluasi dampak, dan rencana mitigasi.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 4],
            ['clause_code' => '6.2', 'title' => 'Sasaran Mutu dan Perencanaan Pencapaiannya', 'description' => 'Sasaran mutu terukur, indikator kinerja (IKU), dan rencana pencapaian.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 5],
            ['clause_code' => '7.1', 'title' => 'Sumber Daya & Pemeliharaan Infrastruktur', 'description' => 'Pemeliharaan sarana prasarana, kalibrasi alat, dan pengelolaan fasilitas.', 'is_mandatory' => false, 'min_documents' => 1, 'sort_order' => 6],
            ['clause_code' => '7.5', 'title' => 'Informasi Terdokumentasi', 'description' => 'Pengendalian SOP, instruksi kerja, formulir kerja, dan rekaman mutu.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 7],
            ['clause_code' => '8.5', 'title' => 'Produksi dan Penyediaan Jasa', 'description' => 'Prosedur operasional layanan inti dan pengendalian proses kerja.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 8],
            ['clause_code' => '9.1', 'title' => 'Pemantauan, Pengukuran, Analisis, dan Evaluasi', 'description' => 'Hasil survei kepuasan pemangku kepentingan dan evaluasi capaian mutu.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 9],
            ['clause_code' => '9.2', 'title' => 'Audit Internal', 'description' => 'Program/jadwal audit internal, laporan hasil AMI, dan daftar temuan.', 'is_mandatory' => true, 'min_documents' => 2, 'sort_order' => 10],
            ['clause_code' => '9.3', 'title' => 'Tinjauan Manajemen', 'description' => 'Materi rapat tinjauan manajemen (RTM), daftar hadir, dan notula keputusan.', 'is_mandatory' => true, 'min_documents' => 2, 'sort_order' => 11],
            ['clause_code' => '10.2', 'title' => 'Ketidaksesuaian dan Tindakan Korektif', 'description' => 'Formulir KTS, analisis akar masalah, dan bukti tindak lanjut perbaikan.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 12],
        ];

        $iso9001ClauseMap = [];
        foreach ($iso9001ClausesData as $clause) {
            $model = IsoStandardClause::firstOrCreate(
                [
                    'iso_standard_id' => $iso9001->id,
                    'clause_code' => $clause['clause_code'],
                ],
                [
                    'title' => $clause['title'],
                    'description' => $clause['description'],
                    'is_mandatory' => $clause['is_mandatory'],
                    'min_documents' => $clause['min_documents'],
                    'sort_order' => $clause['sort_order'],
                ]
            );
            $iso9001ClauseMap[$clause['clause_code']] = $model->id;
        }

        $iso9001Folders = [
            // Required Folders (Wajib)
            [
                'folder_name' => '01. Dokumen Kebijakan Mutu & Rencana Strategis',
                'description' => 'Berisi kebijakan mutu pimpinan, visi misi, manual mutu, dan rencana strategis tahunan.',
                'is_required' => true,
                'sort_order' => 1,
                'default_clauses' => ['4.1', '5.2'],
            ],
            [
                'folder_name' => '02. Sasaran Mutu & Indikator Kinerja Utama (IKU)',
                'description' => 'Target sasaran mutu tiap departemen beserta matriks pengukuran ketercapaian berkala.',
                'is_required' => true,
                'sort_order' => 2,
                'default_clauses' => ['6.2'],
            ],
            [
                'folder_name' => '03. Prosedur Operasional Standar (SOP) & Instruksi Kerja',
                'description' => 'Koleksi SOP resmi yang disahkan, bagan alur proses (flowchart), dan formulir kerja operasional.',
                'is_required' => true,
                'sort_order' => 3,
                'default_clauses' => ['7.5', '8.5'],
            ],
            [
                'folder_name' => '04. Laporan Hasil Audit Mutu Internal (AMI)',
                'description' => 'Daftar temuan audit internal, formulir ketidaksesuaian (KTS), dan rencana tindak lanjut koreksi.',
                'is_required' => true,
                'sort_order' => 4,
                'default_clauses' => ['9.2', '10.2'],
            ],
            [
                'folder_name' => '05. Tinjauan Manajemen & Notula Evaluasi Pimpinan',
                'description' => 'Materi presentasi rapat tinjauan manajemen (RTM), daftar hadir, dan notula keputusan evaluasi.',
                'is_required' => true,
                'sort_order' => 5,
                'default_clauses' => ['9.3'],
            ],

            // Optional Folders (Opsional)
            [
                'folder_name' => '06. Identifikasi Risiko & Mitigasi Peluang Departemen',
                'description' => 'Matriks analisis risiko operasional dan rencana penanggulangan dampak risiko.',
                'is_required' => false,
                'sort_order' => 6,
                'default_clauses' => ['6.1'],
            ],
            [
                'folder_name' => '07. Hasil Survei Kepuasan Pemangku Kepentingan',
                'description' => 'Laporan kuesioner kepuasan mahasiswa, dosen, tenaga kependidikan, atau mitra industri.',
                'is_required' => false,
                'sort_order' => 7,
                'default_clauses' => ['4.2', '9.1'],
            ],
            [
                'folder_name' => '08. Benchmarking & Bukti Kerjasama Eksternal',
                'description' => 'Dokumen studi tiru, laporan perbandingan performa, dan nota kesepahaman (MoU) eksternal.',
                'is_required' => false,
                'sort_order' => 8,
                'default_clauses' => ['4.2'],
            ],
            [
                'folder_name' => '09. Log Kalibrasi & Pemeliharaan Sarana Prasarana',
                'description' => 'Jadwal pemeliharaan berkala, bukti kalibrasi alat laboratorium, dan inventaris fasilitas.',
                'is_required' => false,
                'sort_order' => 9,
                'default_clauses' => ['7.1'],
            ],
        ];

        foreach ($iso9001Folders as $folder) {
            $folderModel = IsoStandardFolder::firstOrCreate(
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

            $clauseIds = collect($folder['default_clauses'])
                ->map(fn (string $code) => $iso9001ClauseMap[$code] ?? null)
                ->filter()
                ->values()
                ->all();

            if (! empty($clauseIds)) {
                $folderModel->clauses()->syncWithoutDetaching($clauseIds);
            }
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

        $iso27001ClausesData = [
            ['clause_code' => '5.2', 'title' => 'Kebijakan Keamanan Informasi', 'description' => 'Kebijakan keamanan informasi resmi yang disahkan manajemen.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 1],
            ['clause_code' => '6.1', 'title' => 'Penilaian & Penanganan Risiko Keamanan Informasi', 'description' => 'Risk assessment, Statement of Applicability (SoA), dan risk treatment plan.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 2],
            ['clause_code' => 'A.5.9', 'title' => 'Inventarisasi Informasi dan Aset Terkait', 'description' => 'Daftar aset kritis beserta pemilik aset dan klasifikasinya.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 3],
            ['clause_code' => 'A.5.15', 'title' => 'Kontrol Akses', 'description' => 'Prosedur hak akses, matriks peran, dan review akun pengguna.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 4],
            ['clause_code' => 'A.5.24', 'title' => 'Perencanaan & Penanganan Insiden Keamanan Informasi', 'description' => 'SOP penanganan insiden, log insiden, dan hasil uji kerentanan.', 'is_mandatory' => true, 'min_documents' => 1, 'sort_order' => 5],
            ['clause_code' => 'A.5.30', 'title' => 'Kesiapan TIK untuk Kelangsungan Bisnis (BCP/DRP)', 'description' => 'Rencana backup/recovery, jadwal simulasi DRP, dan bukti uji pemulihan.', 'is_mandatory' => false, 'min_documents' => 1, 'sort_order' => 6],
            ['clause_code' => '9.2', 'title' => 'Audit Internal SMKI', 'description' => 'Laporan audit internal keamanan informasi dan verifikasi temuan.', 'is_mandatory' => true, 'min_documents' => 2, 'sort_order' => 7],
        ];

        $iso27001ClauseMap = [];
        foreach ($iso27001ClausesData as $clause) {
            $model = IsoStandardClause::firstOrCreate(
                [
                    'iso_standard_id' => $iso27001->id,
                    'clause_code' => $clause['clause_code'],
                ],
                [
                    'title' => $clause['title'],
                    'description' => $clause['description'],
                    'is_mandatory' => $clause['is_mandatory'],
                    'min_documents' => $clause['min_documents'],
                    'sort_order' => $clause['sort_order'],
                ]
            );
            $iso27001ClauseMap[$clause['clause_code']] = $model->id;
        }

        $iso27001Folders = [
            [
                'folder_name' => '01. Kebijakan Keamanan Informasi & Pedoman Privasi',
                'description' => 'Kebijakan tata kelola data, klasifikasi kerahasiaan informasi, dan persetujuan non-disclosure.',
                'is_required' => true,
                'sort_order' => 1,
                'default_clauses' => ['5.2'],
            ],
            [
                'folder_name' => '02. Daftar Inventarisasi Aset Kritis & Penanggung Jawab',
                'description' => 'Inventaris server, basis data, aplikasi, repositori kode, dan perangkat keras departemen.',
                'is_required' => true,
                'sort_order' => 2,
                'default_clauses' => ['A.5.9', '6.1'],
            ],
            [
                'folder_name' => '03. Prosedur Kontrol Akses & Keamanan Fisik',
                'description' => 'Hak akses peran, kebijakan kata sandi, log akses ruang server, dan keamanan perangkat kerja.',
                'is_required' => true,
                'sort_order' => 3,
                'default_clauses' => ['A.5.15'],
            ],
            [
                'folder_name' => '04. Laporan Insiden Keamanan & Audit Kerentanan',
                'description' => 'Catatan pelaporan insiden peretasan/kebocoran data dan hasil pengetesan kerentanan (vulnerability test).',
                'is_required' => true,
                'sort_order' => 4,
                'default_clauses' => ['A.5.24', '9.2'],
            ],
            [
                'folder_name' => '05. Rencana Kelangsungan Bisnis & Penanggulangan Bencana (BCP/DRP)',
                'description' => 'SOP pencadangan data (backup recovery), simulasi kegagalan sistem, dan kontak darurat.',
                'is_required' => false,
                'sort_order' => 5,
                'default_clauses' => ['A.5.30'],
            ],
        ];

        foreach ($iso27001Folders as $folder) {
            $folderModel = IsoStandardFolder::firstOrCreate(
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

            $clauseIds = collect($folder['default_clauses'])
                ->map(fn (string $code) => $iso27001ClauseMap[$code] ?? null)
                ->filter()
                ->values()
                ->all();

            if (! empty($clauseIds)) {
                $folderModel->clauses()->syncWithoutDetaching($clauseIds);
            }
        }
    }
}
