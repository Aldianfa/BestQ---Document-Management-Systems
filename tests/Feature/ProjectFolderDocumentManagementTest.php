<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\IsoProjectFolder;
use App\Models\IsoProjectFolderDocument;
use App\Models\IsoStandard;
use App\Models\Organization;
use App\Models\User;
use App\Services\ProjectFolderDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ProjectFolderDocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected IsoProjectDepartmentFolder $assignment;
    protected User $picUser;

    protected function setUp(): void
    {
        parent::setUp();

        $org = Organization::create([
            'name' => 'Universitas Indonesia',
            'code' => 'UI',
            'is_active' => true,
        ]);

        $dept = Department::create([
            'organization_id' => $org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAK',
            'is_active' => true,
        ]);

        $this->picUser = User::create([
            'name' => 'Ahmad PIC',
            'email' => 'ahmad@ui.ac.id',
            'password' => bcrypt('secret123'),
            'role' => 'department_pic',
            'organization_id' => $org->id,
            'department_id' => $dept->id,
        ]);

        $standard = IsoStandard::create([
            'name' => 'ISO 9001:2015',
            'code' => 'ISO-9001-2015',
            'is_active' => true,
        ]);

        $project = IsoProject::create([
            'organization_id' => $org->id,
            'iso_standard_id' => $standard->id,
            'project_name' => 'Implementasi ISO 9001',
        ]);

        $projectFolder = IsoProjectFolder::create([
            'iso_project_id' => $project->id,
            'folder_name' => 'SOP Akademik',
            'folder_type' => 'custom',
        ]);

        $this->assignment = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projectFolder->id,
            'department_id' => $dept->id,
        ]);
    }

    public function test_can_add_document_reference_with_valid_drive_url(): void
    {
        $service = app(ProjectFolderDocumentService::class);

        $document = $service->addDocument(
            $this->assignment->id,
            [
                'document_name' => 'SOP Penerimaan Mahasiswa Baru 2026',
                'drive_url' => 'https://drive.google.com/file/d/1Xyz9876Abcd/view?usp=sharing',
                'description' => 'SOP resmi penerimaan mahasiswa baru',
            ],
            $this->picUser->id
        );

        $this->assertInstanceOf(IsoProjectFolderDocument::class, $document);
        $this->assertEquals('SOP Penerimaan Mahasiswa Baru 2026', $document->document_name);
        $this->assertEquals('1Xyz9876Abcd', $document->drive_file_id);
        $this->assertEquals($this->picUser->id, $document->created_by);

        $this->assertDatabaseHas('iso_project_folder_documents', [
            'id' => $document->id,
            'document_name' => 'SOP Penerimaan Mahasiswa Baru 2026',
            'drive_file_id' => '1Xyz9876Abcd',
            'deleted_at' => null,
        ]);
    }

    public function test_rejects_invalid_google_drive_url(): void
    {
        $service = app(ProjectFolderDocumentService::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tautan harus berupa URL Google Drive atau Google Docs yang valid dan menggunakan HTTPS.');

        $service->addDocument(
            $this->assignment->id,
            [
                'document_name' => 'Dokumen Berbahaya',
                'drive_url' => 'http://unsecure-storage.com/file.docx',
            ],
            $this->picUser->id
        );
    }

    public function test_can_update_document_reference(): void
    {
        $service = app(ProjectFolderDocumentService::class);

        $document = $service->addDocument(
            $this->assignment->id,
            [
                'document_name' => 'Nama Awal Dokumen',
                'drive_url' => 'https://docs.google.com/document/d/DOC_123/edit',
            ],
            $this->picUser->id
        );

        $updated = $service->updateDocument($document->id, [
            'document_name' => 'Nama Dokumen Diperbarui',
            'drive_url' => 'https://docs.google.com/document/d/DOC_NEW_456/edit',
            'description' => 'Keterangan baru',
        ]);

        $this->assertTrue($updated);
        $this->assertDatabaseHas('iso_project_folder_documents', [
            'id' => $document->id,
            'document_name' => 'Nama Dokumen Diperbarui',
            'drive_file_id' => 'DOC_NEW_456',
        ]);
    }

    public function test_can_soft_delete_document_reference(): void
    {
        $service = app(ProjectFolderDocumentService::class);

        $document = $service->addDocument(
            $this->assignment->id,
            [
                'document_name' => 'Dokumen Akan Dihapus',
                'drive_url' => 'https://docs.google.com/document/d/DOC_123/edit',
            ],
            $this->picUser->id
        );

        $deleted = $service->deleteDocument($document->id);

        $this->assertTrue($deleted);
        // Excluded from standard queries
        $this->assertNull(IsoProjectFolderDocument::find($document->id));
        // Still exists in database with soft delete (for audit recovery)
        $this->assertDatabaseHas('iso_project_folder_documents', [
            'id' => $document->id,
        ]);
        $this->assertNotNull(IsoProjectFolderDocument::withTrashed()->find($document->id)->deleted_at);
    }
}
