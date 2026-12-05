<?php

namespace Tests\Feature;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Enums\FolderType;
use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoStandard;
use App\Models\IsoStandardFolder;
use App\Models\Organization;
use App\Services\AddOptionalStandardFolderService;
use App\Services\CreateCustomProjectFolderService;
use App\Services\CreateIsoProjectService;
use App\Services\GenerateRequiredProjectFoldersService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class IsoProjectFolderGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $organization;
    protected IsoStandard $isoStandard;
    protected Department $activeDept1;
    protected Department $activeDept2;
    protected Department $inactiveDept;
    protected IsoStandardFolder $requiredFolder1;
    protected IsoStandardFolder $requiredFolder2;
    protected IsoStandardFolder $optionalFolder;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create Organization & Departments
        $this->organization = Organization::create([
            'name' => 'Universitas Indonesia',
            'code' => 'UI',
            'is_active' => true,
        ]);

        $this->activeDept1 = Department::create([
            'organization_id' => $this->organization->id,
            'name' => 'Biro Akademik',
            'code' => 'BAK',
            'is_active' => true,
        ]);

        $this->activeDept2 = Department::create([
            'organization_id' => $this->organization->id,
            'name' => 'Biro Keuangan',
            'code' => 'BKEU',
            'is_active' => true,
        ]);

        $this->inactiveDept = Department::create([
            'organization_id' => $this->organization->id,
            'name' => 'Unit Nonaktif',
            'code' => 'UNON',
            'is_active' => false,
        ]);

        // 2. Create ISO Standard & Folder Templates
        $this->isoStandard = IsoStandard::create([
            'name' => 'ISO 9001:2015',
            'code' => 'ISO-9001-2015',
            'version' => '2015',
            'is_active' => true,
        ]);

        $this->requiredFolder1 = IsoStandardFolder::create([
            'iso_standard_id' => $this->isoStandard->id,
            'folder_name' => 'Dokumen Mutu',
            'description' => 'Pedoman mutu instansi',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $this->requiredFolder2 = IsoStandardFolder::create([
            'iso_standard_id' => $this->isoStandard->id,
            'folder_name' => 'SOP Departemen',
            'description' => 'Standar operasional prosedur',
            'is_required' => true,
            'sort_order' => 2,
        ]);

        $this->optionalFolder = IsoStandardFolder::create([
            'iso_standard_id' => $this->isoStandard->id,
            'folder_name' => 'Benchmarking Eksternal',
            'description' => 'Dokumen komparasi eksternal',
            'is_required' => false,
            'sort_order' => 3,
        ]);
    }

    public function test_creates_project_and_generates_required_folders_for_active_departments(): void
    {
        $service = app(CreateIsoProjectService::class);

        $result = $service->create([
            'organization_id' => $this->organization->id,
            'iso_standard_id' => $this->isoStandard->id,
            'project_name' => 'Implementasi ISO 9001 UI 2026',
        ]);

        /** @var IsoProject $project */
        $project = $result['project'];
        $generation = $result['generation'];

        // 2 required folders created
        $this->assertEquals(2, $generation['folders_count']);
        // 2 required folders * 2 active departments = 4 assignments
        $this->assertEquals(4, $generation['assignments_count']);

        // Assert database records
        $this->assertDatabaseCount('iso_project_folders', 2);
        $this->assertDatabaseCount('iso_project_department_folders', 4);

        // Verify inactive department was NOT assigned
        $this->assertDatabaseMissing('iso_project_department_folders', [
            'department_id' => $this->inactiveDept->id,
        ]);

        // Verify optional folder was NOT generated
        $this->assertDatabaseMissing('iso_project_folders', [
            'iso_project_id' => $project->id,
            'iso_standard_folder_id' => $this->optionalFolder->id,
        ]);
    }

    public function test_folder_generation_is_strictly_idempotent(): void
    {
        $createService = app(CreateIsoProjectService::class);
        $result = $createService->create([
            'organization_id' => $this->organization->id,
            'iso_standard_id' => $this->isoStandard->id,
            'project_name' => 'Implementasi ISO 9001 UI 2026',
        ]);

        $project = $result['project'];

        // Run generation again on the same project
        $generator = app(GenerateRequiredProjectFoldersService::class);
        $secondReport = $generator->generate($project);

        // Zero new folders and zero new assignments
        $this->assertEquals(0, $secondReport['new_folders_count']);
        $this->assertEquals(0, $secondReport['new_assignments_count']);

        // Total count in database remains unchanged
        $this->assertDatabaseCount('iso_project_folders', 2);
        $this->assertDatabaseCount('iso_project_department_folders', 4);
    }

    public function test_can_add_optional_standard_folder_to_all_departments(): void
    {
        $createService = app(CreateIsoProjectService::class);
        $result = $createService->create([
            'organization_id' => $this->organization->id,
            'iso_standard_id' => $this->isoStandard->id,
            'project_name' => 'Implementasi ISO 9001 UI 2026',
        ]);
        $project = $result['project'];

        $optionalService = app(AddOptionalStandardFolderService::class);
        $folder = $optionalService->add($project->id, $this->optionalFolder->id, 'all');

        $this->assertEquals('Benchmarking Eksternal', $folder->folder_name);
        $this->assertEquals(FolderType::Standard, $folder->folder_type);
        $this->assertDatabaseCount('iso_project_folders', 3);
        // 4 initial + 2 new assignments = 6
        $this->assertDatabaseCount('iso_project_department_folders', 6);
    }

    public function test_can_add_optional_standard_folder_to_selected_departments_only(): void
    {
        $createService = app(CreateIsoProjectService::class);
        $result = $createService->create([
            'organization_id' => $this->organization->id,
            'iso_standard_id' => $this->isoStandard->id,
            'project_name' => 'Implementasi ISO 9001 UI 2026',
        ]);
        $project = $result['project'];

        $optionalService = app(AddOptionalStandardFolderService::class);
        // Only assign to activeDept1
        $folder = $optionalService->add(
            $project->id,
            $this->optionalFolder->id,
            'selected',
            [$this->activeDept1->id]
        );

        $this->assertDatabaseHas('iso_project_department_folders', [
            'iso_project_folder_id' => $folder->id,
            'department_id' => $this->activeDept1->id,
        ]);

        $this->assertDatabaseMissing('iso_project_department_folders', [
            'iso_project_folder_id' => $folder->id,
            'department_id' => $this->activeDept2->id,
        ]);
    }

    public function test_rejects_adding_duplicate_optional_standard_folder(): void
    {
        $createService = app(CreateIsoProjectService::class);
        $result = $createService->create([
            'organization_id' => $this->organization->id,
            'iso_standard_id' => $this->isoStandard->id,
            'project_name' => 'Implementasi ISO 9001 UI 2026',
        ]);
        $project = $result['project'];

        $optionalService = app(AddOptionalStandardFolderService::class);
        $optionalService->add($project->id, $this->optionalFolder->id, 'all');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Folder standar ini sudah pernah ditambahkan ke proyek ini.');

        // Second addition must fail
        $optionalService->add($project->id, $this->optionalFolder->id, 'all');
    }

    public function test_can_create_custom_project_folder(): void
    {
        $createService = app(CreateIsoProjectService::class);
        $result = $createService->create([
            'organization_id' => $this->organization->id,
            'iso_standard_id' => $this->isoStandard->id,
            'project_name' => 'Implementasi ISO 9001 UI 2026',
        ]);
        $project = $result['project'];

        $customService = app(CreateCustomProjectFolderService::class);
        $customFolder = $customService->create(
            $project->id,
            'Dokumen Tambahan Rektorat',
            'Arsip khusus rektorat',
            'selected',
            [$this->activeDept1->id]
        );

        $this->assertEquals('Dokumen Tambahan Rektorat', $customFolder->folder_name);
        $this->assertEquals(FolderType::Custom, $customFolder->folder_type);
        $this->assertNull($customFolder->iso_standard_folder_id);

        $this->assertDatabaseHas('iso_project_department_folders', [
            'iso_project_folder_id' => $customFolder->id,
            'department_id' => $this->activeDept1->id,
        ]);
    }
}
