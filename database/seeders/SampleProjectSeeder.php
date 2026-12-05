<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoStandard;
use App\Models\IsoStandardFolder;
use App\Models\Organization;
use App\Models\User;
use App\Services\AddOptionalStandardFolderService;
use App\Services\CreateCustomProjectFolderService;
use App\Services\CreateIsoProjectService;
use App\Services\ProjectFolderDocumentService;
use Illuminate\Database\Seeder;

class SampleProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $org = Organization::where('code', 'UNS-TEK')->first();
        $standard = IsoStandard::where('code', 'ISO-9001-2015')->first();

        if (! $org || ! $standard) {
            return;
        }

        // Avoid duplicating demo project
        $existing = IsoProject::where('organization_id', $org->id)
            ->where('iso_standard_id', $standard->id)
            ->first();

        if ($existing) {
            return;
        }

        $createService = app(CreateIsoProjectService::class);
        $result = $createService->create([
            'organization_id' => $org->id,
            'iso_standard_id' => $standard->id,
            'project_name' => 'Implementasi Sistem Manajemen Mutu ISO 9001:2015 TA 2026/2027',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
        ]);

        /** @var IsoProject $project */
        $project = $result['project'];

        // 1. Add Optional Standard Folder
        $optionalTemplate = IsoStandardFolder::where('iso_standard_id', $standard->id)
            ->where('is_required', false)
            ->first();

        if ($optionalTemplate) {
            $optionalService = app(AddOptionalStandardFolderService::class);
            $optionalService->add($project->id, $optionalTemplate->id, 'all');
        }

        // 2. Add Custom Project Folder
        $customService = app(CreateCustomProjectFolderService::class);
        $customService->create(
            $project->id,
            '10. Berkas Sinkronisasi Akreditasi LAM & BAN-PT',
            'Folder kustom penampung bukti fisik akreditasi institusi dan program studi.',
            'all'
        );

        // 3. Register a few realistic Google Drive document links for BAAK
        $baak = Department::where('organization_id', $org->id)->where('code', 'BAAK')->first();
        $picBaak = User::where('email', 'pic.akademik@kampus.ac.id')->first();

        if ($baak) {
            $docService = app(ProjectFolderDocumentService::class);

            // Find first required folder assignment for BAAK
            $firstFolder = $project->folders()->where('sort_order', 1)->first();
            if ($firstFolder) {
                $assignment = $firstFolder->departmentFolders()->where('department_id', $baak->id)->first();
                if ($assignment) {
                    $docService->addDocument($assignment->id, [
                        'document_name' => 'Manual Mutu Pelayanan Akademik BAAK 2026',
                        'drive_url' => 'https://docs.google.com/document/d/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms/edit',
                        'description' => 'Pedoman manual mutu pelayanan mahasiswa dan dosen semester genap 2026.',
                    ], $picBaak?->id);
                }
            }

            // Find SOP folder assignment for BAAK
            $sopFolder = $project->folders()->where('sort_order', 3)->first();
            if ($sopFolder) {
                $sopAssignment = $sopFolder->departmentFolders()->where('department_id', $baak->id)->first();
                if ($sopAssignment) {
                    $docService->addDocument($sopAssignment->id, [
                        'document_name' => 'SOP-BAAK-01 Registrasi Ulang & KRS Mahasiswa',
                        'drive_url' => 'https://drive.google.com/file/d/1Fg2Hj3Kl4Mn5Op6Qr7St8Uv9Wx0Yz1Ab/view?usp=sharing',
                        'description' => 'Diagram alir dan prosedur resmi pengisian Kartu Rencana Studi daring.',
                    ], $picBaak?->id);

                    $docService->addDocument($sopAssignment->id, [
                        'document_name' => 'SOP-BAAK-02 Layanan Legalisir Ijazah & Transkrip',
                        'drive_url' => 'https://drive.google.com/file/d/1Ab2Cd3Ef4Gh5Ij6Kl7Mn8Op9Qr0St1Uv/view?usp=sharing',
                        'description' => 'Standar waktu penyelesaian legalisir dokumen kelulusan.',
                    ], $picBaak?->id);
                }
            }
        }
    }
}
