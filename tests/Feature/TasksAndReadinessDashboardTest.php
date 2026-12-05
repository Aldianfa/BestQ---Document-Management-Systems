<?php

namespace Tests\Feature;

use App\Enums\DocumentReviewStatus;
use App\Enums\FolderType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\IsoProjectFolder;
use App\Models\IsoProjectFolderDocument;
use App\Models\IsoStandard;
use App\Models\IsoStandardFolder;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TasksAndReadinessDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $org;

    protected Organization $otherOrg;

    protected Department $deptBaak;

    protected Department $deptBauk;

    protected User $consultantAdmin;

    protected User $orgAdmin;

    protected User $otherOrgAdmin;

    protected User $picBaak;

    protected IsoProject $project;

    protected IsoProjectDepartmentFolder $baakReq1;

    protected IsoProjectDepartmentFolder $baakReq2;

    protected IsoProjectDepartmentFolder $baukReq1;

    protected IsoProjectDepartmentFolder $baukReq2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create(['name' => 'Universitas Nusantara', 'code' => 'UNU', 'is_active' => true]);
        $this->otherOrg = Organization::create(['name' => 'Institut Lain', 'code' => 'IL', 'is_active' => true]);

        $this->deptBaak = Department::create([
            'organization_id' => $this->org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAAK',
            'is_active' => true,
        ]);

        $this->deptBauk = Department::create([
            'organization_id' => $this->org->id,
            'name' => 'Biro Keuangan',
            'code' => 'BAUK',
            'is_active' => true,
        ]);

        $this->consultantAdmin = User::create([
            'name' => 'Konsultan Utama',
            'email' => 'consultant@bestq.test',
            'password' => bcrypt('password'),
            'role' => UserRole::ConsultantAdmin,
        ]);

        $this->orgAdmin = User::create([
            'name' => 'Admin UNU',
            'email' => 'admin@unu.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->org->id,
        ]);

        $this->otherOrgAdmin = User::create([
            'name' => 'Admin Lain',
            'email' => 'admin@il.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->otherOrg->id,
        ]);

        $this->picBaak = User::create([
            'name' => 'PIC BAAK',
            'email' => 'pic.baak@unu.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->org->id,
            'department_id' => $this->deptBaak->id,
        ]);

        $standard = IsoStandard::create(['name' => 'ISO 9001:2015', 'code' => 'ISO-9001', 'version' => '2015', 'is_active' => true]);

        $tplReq1 = IsoStandardFolder::create([
            'iso_standard_id' => $standard->id,
            'folder_name' => '01. Kebijakan Mutu',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $tplReq2 = IsoStandardFolder::create([
            'iso_standard_id' => $standard->id,
            'folder_name' => '02. Sasaran Mutu',
            'is_required' => true,
            'sort_order' => 2,
        ]);

        $this->project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $standard->id,
            'project_name' => 'Implementasi ISO 9001 UNU',
            'status' => ProjectStatus::Active,
        ]);

        $projFolder1 = IsoProjectFolder::create([
            'iso_project_id' => $this->project->id,
            'iso_standard_folder_id' => $tplReq1->id,
            'folder_name' => '01. Kebijakan Mutu',
            'folder_type' => FolderType::Standard,
            'sort_order' => 1,
        ]);

        $projFolder2 = IsoProjectFolder::create([
            'iso_project_id' => $this->project->id,
            'iso_standard_folder_id' => $tplReq2->id,
            'folder_name' => '02. Sasaran Mutu',
            'folder_type' => FolderType::Standard,
            'sort_order' => 2,
        ]);

        $this->baakReq1 = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder1->id,
            'department_id' => $this->deptBaak->id,
        ]);

        $this->baakReq2 = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder2->id,
            'department_id' => $this->deptBaak->id,
        ]);

        $this->baukReq1 = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder1->id,
            'department_id' => $this->deptBauk->id,
        ]);

        $this->baukReq2 = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder2->id,
            'department_id' => $this->deptBauk->id,
        ]);

        // BAAK has 1 revision doc in folder 1, and folder 2 is empty
        IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->baakReq1->id,
            'document_name' => 'Kebijakan Mutu BAAK',
            'drive_url' => 'https://drive.google.com/file/d/BAAK_DOC_1/view',
            'drive_file_id' => 'BAAK_DOC_1',
            'status' => DocumentReviewStatus::NeedsRevision,
            'review_notes' => 'Tambahkan tanda tangan rektor.',
            'reviewed_by' => $this->consultantAdmin->id,
            'reviewed_at' => now(),
            'created_by' => $this->picBaak->id,
        ]);

        // BAUK has 0 docs (not started)
    }

    public function test_department_pic_can_view_my_tasks_scoped_to_their_department(): void
    {
        $response = $this->actingAs($this->picBaak)->get(route('my-tasks.index'));

        $response->assertStatus(200);
        $response->assertSee('Tugas Saya');
        $response->assertSee('Kebijakan Mutu BAAK');
        $response->assertSee('Tambahkan tanda tangan rektor.');
        $response->assertSee('02. Sasaran Mutu');
        $response->assertSee('Perbaiki & Unggah', false);
        $response->assertSee('Unggah Berkas');
    }

    public function test_consultant_and_org_admin_can_view_my_tasks_review_queue_with_proper_scoping(): void
    {
        IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->baakReq2->id,
            'document_name' => 'Sasaran Mutu Baru Masuk',
            'drive_url' => 'https://drive.google.com/file/d/BAAK_PENDING_1/view',
            'drive_file_id' => 'BAAK_PENDING_1',
            'status' => DocumentReviewStatus::Pending,
            'created_by' => $this->picBaak->id,
        ]);

        IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->baakReq2->id,
            'document_name' => 'Sasaran Mutu Revisi Ulang',
            'drive_url' => 'https://drive.google.com/file/d/BAAK_RESUB_1/view',
            'drive_file_id' => 'BAAK_RESUB_1',
            'status' => DocumentReviewStatus::Pending,
            'resubmitted_at' => now(),
            'created_by' => $this->picBaak->id,
        ]);

        // Consultant Admin sees pending review queue (resubmitted prioritized first) and disconnected project
        $consultantResponse = $this->actingAs($this->consultantAdmin)->get(route('my-tasks.index'));
        $consultantResponse->assertStatus(200);
        $consultantResponse->assertSee('Antrean Review');
        $consultantResponse->assertSeeInOrder(['Sasaran Mutu Revisi Ulang', 'Sasaran Mutu Baru Masuk']);
        $consultantResponse->assertSee('Proyek Belum Terhubung Google Drive');

        // Same Org Admin sees their organization's pending docs
        $orgAdminResponse = $this->actingAs($this->orgAdmin)->get(route('my-tasks.index'));
        $orgAdminResponse->assertStatus(200);
        $orgAdminResponse->assertSee('Sasaran Mutu Revisi Ulang');

        // Other Org Admin does NOT see UNU's pending docs and gets 403 when filtering by UNU's project
        $otherOrgResponse = $this->actingAs($this->otherOrgAdmin)->get(route('my-tasks.index'));
        $otherOrgResponse->assertStatus(200);
        $otherOrgResponse->assertDontSee('Sasaran Mutu Revisi Ulang');

        $this->actingAs($this->otherOrgAdmin)
            ->get(route('my-tasks.index', ['project_id' => $this->project->id]))
            ->assertStatus(403);
    }

    public function test_pic_cannot_access_readiness(): void
    {
        $this->actingAs($this->picBaak)
            ->get(route('readiness.index'))
            ->assertStatus(403);

        $this->actingAs($this->picBaak)
            ->get(route('readiness.export'))
            ->assertStatus(403);
    }

    public function test_consultant_and_same_org_admin_can_view_readiness_with_lagging_units_first(): void
    {
        foreach ([$this->consultantAdmin, $this->orgAdmin] as $admin) {
            $response = $this->actingAs($admin)->get(route('readiness.index', ['project_id' => $this->project->id]));

            $response->assertStatus(200);
            $response->assertSee('Rekap Kesiapan Unit Kerja');
            $response->assertSee('Biro Keuangan');
            $response->assertSee('Biro Akademik');
            $response->assertSee('Belum Mulai');
            $response->assertSee('Ada Revisi');
            $response->assertSee('50%');
            // Lagging unit (BAUK 0%) should appear before BAAK (50%)
            $response->assertSeeInOrder(['Biro Keuangan', 'Biro Akademik']);
        }
    }

    public function test_other_org_admin_cannot_view_or_export_another_organizations_project_readiness(): void
    {
        $this->actingAs($this->otherOrgAdmin)
            ->get(route('readiness.index', ['project_id' => $this->project->id]))
            ->assertStatus(403);

        $this->actingAs($this->otherOrgAdmin)
            ->get(route('readiness.export', ['project_id' => $this->project->id]))
            ->assertStatus(403);
    }

    public function test_admin_can_export_readiness_recap_as_csv(): void
    {
        $response = $this->actingAs($this->orgAdmin)
            ->get(route('readiness.export', ['project_id' => $this->project->id]));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Kode Unit', $content);
        $this->assertStringContainsString('BAUK', $content);
        $this->assertStringContainsString('BAAK', $content);
        $this->assertStringContainsString('Belum Mulai', $content);
        $this->assertStringContainsString('Ada Revisi', $content);
    }
}
