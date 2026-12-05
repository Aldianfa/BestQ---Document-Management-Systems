<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\IsoProjectFolder;
use App\Models\IsoProjectFolderDocument;
use App\Models\IsoStandard;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DepartmentPicDocumentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $picBaak;
    protected User $picBauk;
    protected IsoProjectDepartmentFolder $assignmentBaak;
    protected IsoProjectDepartmentFolder $assignmentBauk;

    protected function setUp(): void
    {
        parent::setUp();

        $org = Organization::create([
            'name' => 'Universitas Indonesia',
            'code' => 'UI',
            'is_active' => true,
        ]);

        $deptBaak = Department::create([
            'organization_id' => $org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAAK',
            'is_active' => true,
        ]);

        $deptBauk = Department::create([
            'organization_id' => $org->id,
            'name' => 'Biro Keuangan',
            'code' => 'BAUK',
            'is_active' => true,
        ]);

        $this->picBaak = User::create([
            'name' => 'Siti BAAK',
            'email' => 'pic.baak@ui.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $org->id,
            'department_id' => $deptBaak->id,
        ]);

        $this->picBauk = User::create([
            'name' => 'Agus BAUK',
            'email' => 'pic.bauk@ui.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $org->id,
            'department_id' => $deptBauk->id,
        ]);

        $standard = IsoStandard::create([
            'name' => 'ISO 9001:2015',
            'code' => 'ISO-9001-2015',
            'is_active' => true,
        ]);

        $project = IsoProject::create([
            'organization_id' => $org->id,
            'iso_standard_id' => $standard->id,
            'project_name' => 'Implementasi ISO 9001 UI',
        ]);

        $folder = IsoProjectFolder::create([
            'iso_project_id' => $project->id,
            'folder_name' => 'SOP Layanan',
            'folder_type' => 'custom',
        ]);

        $this->assignmentBaak = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $folder->id,
            'department_id' => $deptBaak->id,
        ]);

        $this->assignmentBauk = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $folder->id,
            'department_id' => $deptBauk->id,
        ]);
    }

    public function test_pic_can_view_assigned_folder_page(): void
    {
        $response = $this->actingAs($this->picBaak)->get("/department-folders/{$this->assignmentBaak->id}");
        $response->assertStatus(200);
        $response->assertSee('SOP Layanan');
        $response->assertSee('Biro Akademik');
    }

    public function test_pic_can_register_google_drive_document_link(): void
    {
        $response = $this->actingAs($this->picBaak)->post("/department-folders/{$this->assignmentBaak->id}/documents", [
            'document_name' => 'SOP Pengisian KRS Mahasiswa',
            'drive_url' => 'https://drive.google.com/file/d/FILE_ID_12345/view?usp=sharing',
            'description' => 'SOP pengisian KRS daring.',
        ]);

        $response->assertSessionHas('status');
        $this->assertDatabaseHas('iso_project_folder_documents', [
            'iso_project_department_folder_id' => $this->assignmentBaak->id,
            'document_name' => 'SOP Pengisian KRS Mahasiswa',
            'drive_file_id' => 'FILE_ID_12345',
            'created_by' => $this->picBaak->id,
        ]);
    }

    public function test_pic_cannot_access_or_add_documents_to_other_departments_folder(): void
    {
        // picBaak attempts to access BAUK assignment
        $responseView = $this->actingAs($this->picBaak)->get("/department-folders/{$this->assignmentBauk->id}");
        $responseView->assertStatus(403);

        // picBaak attempts to post document to BAUK assignment
        $responsePost = $this->actingAs($this->picBaak)->post("/department-folders/{$this->assignmentBauk->id}/documents", [
            'document_name' => 'Dokumen Ilegal',
            'drive_url' => 'https://drive.google.com/file/d/FILE_ID_12345/view',
        ]);
        $responsePost->assertStatus(403);
    }

    public function test_pic_can_update_own_department_document(): void
    {
        $doc = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->assignmentBaak->id,
            'document_name' => 'Judul Lama',
            'drive_url' => 'https://docs.google.com/document/d/OLD_DOC/edit',
            'created_by' => $this->picBaak->id,
        ]);

        $response = $this->actingAs($this->picBaak)->put("/documents/{$doc->id}", [
            'document_name' => 'Judul Baru yang Disahkan',
            'drive_url' => 'https://docs.google.com/document/d/NEW_DOC/edit',
            'description' => 'Revisi 01',
        ]);

        $response->assertSessionHas('status');
        $this->assertDatabaseHas('iso_project_folder_documents', [
            'id' => $doc->id,
            'document_name' => 'Judul Baru yang Disahkan',
            'drive_file_id' => 'NEW_DOC',
        ]);
    }

    public function test_pic_can_delete_document_reference_safely(): void
    {
        $doc = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->assignmentBaak->id,
            'document_name' => 'Dokumen Dihapus',
            'drive_url' => 'https://docs.google.com/document/d/DOC_TEST/edit',
            'created_by' => $this->picBaak->id,
        ]);

        $response = $this->actingAs($this->picBaak)->delete("/documents/{$doc->id}");
        $response->assertSessionHas('status');

        $this->assertSoftDeleted('iso_project_folder_documents', [
            'id' => $doc->id,
        ]);
    }
}
