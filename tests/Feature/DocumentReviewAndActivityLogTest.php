<?php

namespace Tests\Feature;

use App\Enums\DocumentReviewStatus;
use App\Enums\FolderType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\IsoProjectFolder;
use App\Models\IsoProjectFolderDocument;
use App\Models\IsoStandard;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentReviewAndActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $consultantAdmin;
    protected User $orgAdmin;
    protected User $deptPic;
    protected Organization $org;
    protected Department $dept;
    protected IsoProject $project;
    protected IsoProjectDepartmentFolder $deptFolder;
    protected IsoProjectFolderDocument $document;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create(['name' => 'Universitas Indonesia Hebat', 'code' => 'UIH']);
        $this->dept = Department::create(['organization_id' => $this->org->id, 'name' => 'Biro Akademik', 'code' => 'BAAK', 'is_active' => true]);

        $this->consultantAdmin = User::create([
            'name' => 'Konsultan Senior',
            'email' => 'consultant@test.id',
            'password' => bcrypt('password'),
            'role' => UserRole::ConsultantAdmin,
        ]);

        $this->orgAdmin = User::create([
            'name' => 'Admin Kampus',
            'email' => 'orgadmin@test.id',
            'password' => bcrypt('password'),
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->org->id,
        ]);

        $this->deptPic = User::create([
            'name' => 'PIC Akademik',
            'email' => 'pic@test.id',
            'password' => bcrypt('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->org->id,
            'department_id' => $this->dept->id,
        ]);

        $standard = IsoStandard::create(['name' => 'ISO 9001:2015', 'code' => 'ISO-9001', 'version' => '2015']);
        $this->project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $standard->id,
            'project_name' => 'Proyek Sertifikasi 2026',
            'status' => ProjectStatus::Active,
        ]);

        $projFolder = IsoProjectFolder::create([
            'iso_project_id' => $this->project->id,
            'folder_name' => '01. Prosedur Mutu Akademik',
            'folder_type' => FolderType::Custom,
        ]);

        $this->deptFolder = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder->id,
            'department_id' => $this->dept->id,
            'status' => 'pending',
        ]);

        $this->document = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->deptFolder->id,
            'document_name' => 'SOP Pendaftaran Mahasiswa',
            'drive_url' => 'https://drive.google.com/file/d/1a2b3c4d5e/view',
            'drive_file_id' => '1a2b3c4d5e',
            'created_by' => $this->deptPic->id,
            'status' => DocumentReviewStatus::Pending,
        ]);
    }

    public function test_consultant_admin_can_approve_document(): void
    {
        $response = $this->actingAs($this->consultantAdmin)
            ->post("/documents/{$this->document->id}/review", [
                'status' => 'approved',
                'review_notes' => 'Dokumen sudah sesuai dan lengkap.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->document->refresh();
        $this->assertEquals(DocumentReviewStatus::Approved, $this->document->status);
        $this->assertEquals($this->consultantAdmin->id, $this->document->reviewed_by);
        $this->assertNotNull($this->document->reviewed_at);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document_approved',
            'user_id' => $this->consultantAdmin->id,
            'iso_project_id' => $this->project->id,
            'loggable_id' => $this->document->id,
        ]);
    }

    public function test_consultant_admin_can_request_revision_with_notes(): void
    {
        $response = $this->actingAs($this->consultantAdmin)
            ->post("/documents/{$this->document->id}/review", [
                'status' => 'needs_revision',
                'review_notes' => 'Harap lengkapi tanda tangan pengesahan dari Dekan.',
            ]);

        $response->assertRedirect();
        $this->document->refresh();

        $this->assertEquals(DocumentReviewStatus::NeedsRevision, $this->document->status);
        $this->assertEquals('Harap lengkapi tanda tangan pengesahan dari Dekan.', $this->document->review_notes);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document_needs_revision',
            'user_id' => $this->consultantAdmin->id,
        ]);
    }

    public function test_request_revision_requires_notes(): void
    {
        $response = $this->actingAs($this->consultantAdmin)
            ->post("/documents/{$this->document->id}/review", [
                'status' => 'needs_revision',
                'review_notes' => '',
            ]);

        $response->assertSessionHasErrors('review_notes');
        $this->document->refresh();
        $this->assertEquals(DocumentReviewStatus::Pending, $this->document->status);
    }

    public function test_department_pic_cannot_review_documents(): void
    {
        $response = $this->actingAs($this->deptPic)
            ->post("/documents/{$this->document->id}/review", [
                'status' => 'approved',
                'review_notes' => 'Saya approve sendiri',
            ]);

        $response->assertStatus(403);
    }

    public function test_department_pic_can_resubmit_document_after_revision(): void
    {
        // Mark document as needing revision first
        $this->document->update([
            'status' => DocumentReviewStatus::NeedsRevision,
            'review_notes' => 'Mohon tanda tangan',
            'reviewed_by' => $this->consultantAdmin->id,
        ]);

        $response = $this->actingAs($this->deptPic)
            ->post("/documents/{$this->document->id}/resubmit", [
                'notes' => 'Sudah dilengkapi tanda tangan Dekan di halaman 2.',
            ]);

        $response->assertRedirect();
        $this->document->refresh();

        $this->assertEquals(DocumentReviewStatus::Pending, $this->document->status);
        $this->assertNotNull($this->document->resubmitted_at);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'document_resubmitted',
            'user_id' => $this->deptPic->id,
            'loggable_id' => $this->document->id,
        ]);
    }

    public function test_organization_admin_can_view_activity_logs_scoped_to_their_organization(): void
    {
        // Log in this org
        ActivityLog::create([
            'organization_id' => $this->org->id,
            'iso_project_id' => $this->project->id,
            'action' => 'document_submitted',
            'description' => 'Dokumen 1 didaftarkan',
            'created_at' => now(),
        ]);

        // Log in another org
        $otherOrg = Organization::create(['name' => 'Kampus Lain', 'code' => 'KL']);
        ActivityLog::create([
            'organization_id' => $otherOrg->id,
            'action' => 'document_submitted',
            'description' => 'Dokumen Kampus Lain didaftarkan',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->orgAdmin)->get('/activity-logs');

        $response->assertStatus(200);
        $response->assertSee('Dokumen 1 didaftarkan');
        $response->assertDontSee('Dokumen Kampus Lain didaftarkan');
    }

    public function test_department_pic_cannot_access_activity_logs(): void
    {
        $response = $this->actingAs($this->deptPic)->get('/activity-logs');
        $response->assertStatus(403);
    }

    public function test_consultant_admin_sees_all_activity_logs(): void
    {
        ActivityLog::create([
            'organization_id' => $this->org->id,
            'action' => 'document_submitted',
            'description' => 'Aktivitas Org A',
            'created_at' => now(),
        ]);

        $otherOrg = Organization::create(['name' => 'Kampus Lain', 'code' => 'KL']);
        ActivityLog::create([
            'organization_id' => $otherOrg->id,
            'action' => 'document_submitted',
            'description' => 'Aktivitas Org B',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->consultantAdmin)->get('/activity-logs');

        $response->assertStatus(200);
        $response->assertSee('Aktivitas Org A');
        $response->assertSee('Aktivitas Org B');
    }

    public function test_consultant_admin_can_review_document_via_ajax(): void
    {
        $response = $this->actingAs($this->consultantAdmin)->postJson("/documents/{$this->document->id}/review", [
            'status' => 'approved',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'approved',
            'reviewer_name' => 'Konsultan Senior',
        ]);

        $this->assertEquals(DocumentReviewStatus::Approved, $this->document->fresh()->status);
    }

    public function test_project_show_displays_department_first_review_workflow(): void
    {
        $response = $this->actingAs($this->consultantAdmin)->get("/projects/{$this->project->id}");

        $response->assertStatus(200);
        $response->assertSee('Penilaian Dokumen per Departemen');
        $response->assertSee('BAAK');
        $response->assertSee('Biro Akademik');
        $response->assertSee($this->document->document_name);
        $response->assertSee('Menunggu Review');
    }
}
