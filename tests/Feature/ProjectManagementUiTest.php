<?php

namespace Tests\Feature;

use App\Enums\FolderType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoStandard;
use App\Models\IsoStandardFolder;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProjectManagementUiTest extends TestCase
{
    use RefreshDatabase;

    protected User $consultant;
    protected User $orgAdmin;
    protected User $deptPic;
    protected Organization $org;
    protected Department $dept;
    protected IsoStandard $standard;
    protected IsoStandardFolder $requiredTemplate;
    protected IsoStandardFolder $optionalTemplate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create([
            'name' => 'Universitas Indonesia',
            'code' => 'UI',
            'is_active' => true,
        ]);

        $this->dept = Department::create([
            'organization_id' => $this->org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAK',
            'is_active' => true,
        ]);

        $this->standard = IsoStandard::create([
            'name' => 'ISO 9001:2015',
            'code' => 'ISO-9001-2015',
            'is_active' => true,
        ]);

        $this->requiredTemplate = IsoStandardFolder::create([
            'iso_standard_id' => $this->standard->id,
            'folder_name' => 'Manual Mutu Wajib',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $this->optionalTemplate = IsoStandardFolder::create([
            'iso_standard_id' => $this->standard->id,
            'folder_name' => 'Survei Kepuasan Opsional',
            'is_required' => false,
            'sort_order' => 2,
        ]);

        $this->consultant = User::create([
            'name' => 'Consultant Admin',
            'email' => 'consultant@bestq.id',
            'password' => Hash::make('password'),
            'role' => UserRole::ConsultantAdmin,
        ]);

        $this->orgAdmin = User::create([
            'name' => 'Org Admin UI',
            'email' => 'admin.org@ui.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->org->id,
        ]);

        $this->deptPic = User::create([
            'name' => 'PIC BAAK',
            'email' => 'pic.akademik@ui.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->org->id,
            'department_id' => $this->dept->id,
        ]);
    }

    public function test_consultant_admin_can_create_project_and_required_folders_are_generated(): void
    {
        $response = $this->actingAs($this->consultant)->post('/projects', [
            'project_name' => 'Proyek ISO UI 2026',
            'organization_id' => $this->org->id,
            'iso_standard_id' => $this->standard->id,
        ]);

        $project = IsoProject::where('project_name', 'Proyek ISO UI 2026')->first();
        $this->assertNotNull($project);

        $response->assertRedirect("/projects/{$project->id}/folders");
        $this->assertDatabaseHas('iso_project_folders', [
            'iso_project_id' => $project->id,
            'folder_name' => 'Manual Mutu Wajib',
        ]);
    }

    public function test_dept_pic_cannot_create_project(): void
    {
        $response = $this->actingAs($this->deptPic)->post('/projects', [
            'project_name' => 'Proyek Ilegal',
            'organization_id' => $this->org->id,
            'iso_standard_id' => $this->standard->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_consultant_can_add_optional_standard_folder(): void
    {
        $project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $this->standard->id,
            'project_name' => 'Proyek Uji',
        ]);

        $response = $this->actingAs($this->consultant)->post("/projects/{$project->id}/standard-folders", [
            'iso_standard_folder_id' => $this->optionalTemplate->id,
            'assignment_mode' => 'all',
        ]);

        $response->assertSessionHas('status');
        $this->assertDatabaseHas('iso_project_folders', [
            'iso_project_id' => $project->id,
            'iso_standard_folder_id' => $this->optionalTemplate->id,
            'folder_type' => FolderType::Standard->value,
        ]);
    }

    public function test_consultant_can_create_custom_project_folder(): void
    {
        $project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $this->standard->id,
            'project_name' => 'Proyek Uji',
        ]);

        $response = $this->actingAs($this->consultant)->post("/projects/{$project->id}/custom-folders", [
            'folder_name' => 'Dokumen Khusus Rektor',
            'description' => 'Arsip rektorat',
            'assignment_mode' => 'all',
        ]);

        $response->assertSessionHas('status');
        $this->assertDatabaseHas('iso_project_folders', [
            'iso_project_id' => $project->id,
            'folder_name' => 'Dokumen Khusus Rektor',
            'folder_type' => FolderType::Custom->value,
        ]);
    }

    public function test_dept_pic_cannot_configure_folders(): void
    {
        $project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $this->standard->id,
            'project_name' => 'Proyek Uji',
        ]);

        $response = $this->actingAs($this->deptPic)->post("/projects/{$project->id}/custom-folders", [
            'folder_name' => 'Folder Tidak Sah',
            'assignment_mode' => 'all',
        ]);

        $response->assertStatus(403);
    }
}
