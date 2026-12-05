<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\IsoStandard;
use App\Models\IsoStandardFolder;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $consultant;
    protected User $orgAdmin;
    protected User $deptPic;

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
            'organization_id' => $org->id,
        ]);

        $this->deptPic = User::create([
            'name' => 'PIC BAAK',
            'email' => 'pic.akademik@ui.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $org->id,
            'department_id' => $dept->id,
        ]);
    }

    public function test_consultant_admin_can_perform_organization_crud(): void
    {
        // 1. Index
        $response = $this->actingAs($this->consultant)->get('/master/organizations');
        $response->assertStatus(200);

        // 2. Store
        $response = $this->actingAs($this->consultant)->post('/master/organizations', [
            'name' => 'Institut Teknologi Bandung',
            'code' => 'ITB',
            'is_active' => 1,
        ]);
        $response->assertRedirect('/master/organizations');
        $this->assertDatabaseHas('organizations', ['code' => 'ITB']);

        $org = Organization::where('code', 'ITB')->first();

        // 3. Update
        $response = $this->actingAs($this->consultant)->put("/master/organizations/{$org->id}", [
            'name' => 'Institut Teknologi Bandung (Ganesha)',
            'code' => 'ITB',
            'is_active' => 1,
        ]);
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('organizations', ['name' => 'Institut Teknologi Bandung (Ganesha)']);

        // 4. Delete
        $response = $this->actingAs($this->consultant)->delete("/master/organizations/{$org->id}");
        $response->assertRedirect('/master/organizations');
        $this->assertDatabaseMissing('organizations', ['id' => $org->id]);
    }

    public function test_consultant_admin_can_perform_department_crud(): void
    {
        $org = Organization::where('code', 'UI')->first();

        // 1. Store Department under Organization
        $response = $this->actingAs($this->consultant)->post("/master/organizations/{$org->id}/departments", [
            'name' => 'Fakultas Kedokteran',
            'code' => 'FK',
            'is_active' => 1,
        ]);
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('departments', ['code' => 'FK', 'organization_id' => $org->id]);

        $dept = Department::where('code', 'FK')->first();

        // 2. Update Department
        $response = $this->actingAs($this->consultant)->put("/master/departments/{$dept->id}", [
            'name' => 'Fakultas Kedokteran UI',
            'code' => 'FK-UI',
            'is_active' => 1,
        ]);
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('departments', ['code' => 'FK-UI']);

        // 3. Delete Department
        $response = $this->actingAs($this->consultant)->delete("/master/departments/{$dept->id}");
        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('departments', ['id' => $dept->id]);
    }

    public function test_consultant_admin_can_perform_iso_standard_crud(): void
    {
        // 1. Store
        $response = $this->actingAs($this->consultant)->post('/master/iso-standards', [
            'name' => 'ISO 21001:2018 - Sistem Manajemen Organisasi Pendidikan',
            'code' => 'ISO-21001-2018',
            'version' => '2018',
            'description' => 'Standar pendidikan tinggi',
            'is_active' => 1,
        ]);
        $response->assertRedirect('/master/iso-standards');
        $this->assertDatabaseHas('iso_standards', ['code' => 'ISO-21001-2018']);

        $std = IsoStandard::where('code', 'ISO-21001-2018')->first();

        // 2. Update
        $response = $this->actingAs($this->consultant)->put("/master/iso-standards/{$std->id}", [
            'name' => 'ISO 21001:2018 EOMS',
            'code' => 'ISO-21001-2018',
            'version' => '2018',
            'is_active' => 1,
        ]);
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('iso_standards', ['name' => 'ISO 21001:2018 EOMS']);

        // 3. Delete
        $response = $this->actingAs($this->consultant)->delete("/master/iso-standards/{$std->id}");
        $response->assertRedirect('/master/iso-standards');
        $this->assertDatabaseMissing('iso_standards', ['id' => $std->id]);
    }

    public function test_consultant_admin_can_perform_folder_template_crud(): void
    {
        $std = IsoStandard::create([
            'name' => 'ISO Test',
            'code' => 'ISO-TEST',
            'is_active' => true,
        ]);

        // 1. Store template
        $response = $this->actingAs($this->consultant)->post("/master/iso-standards/{$std->id}/folders", [
            'folder_name' => '01. Panduan Pembelajaran',
            'description' => 'Buku pedoman kurikulum',
            'is_required' => 1,
            'sort_order' => 1,
        ]);
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('iso_standard_folders', ['folder_name' => '01. Panduan Pembelajaran']);

        $tmpl = IsoStandardFolder::where('folder_name', '01. Panduan Pembelajaran')->first();

        // 2. Update template
        $response = $this->actingAs($this->consultant)->put("/master/iso-standard-folders/{$tmpl->id}", [
            'folder_name' => '01. Panduan Pembelajaran Diperbarui',
            'description' => 'Deskripsi baru',
            'is_required' => 0,
            'sort_order' => 5,
        ]);
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('iso_standard_folders', [
            'folder_name' => '01. Panduan Pembelajaran Diperbarui',
            'is_required' => false,
            'sort_order' => 5,
        ]);

        // 3. Delete template
        $response = $this->actingAs($this->consultant)->delete("/master/iso-standard-folders/{$tmpl->id}");
        $response->assertSessionHas('status');
        $this->assertDatabaseMissing('iso_standard_folders', ['id' => $tmpl->id]);
    }

    public function test_consultant_admin_can_perform_user_crud(): void
    {
        $org = Organization::where('code', 'UI')->first();

        // 1. Store
        $response = $this->actingAs($this->consultant)->post('/master/users', [
            'name' => 'User Baru Demo',
            'email' => 'user.baru@ui.ac.id',
            'password' => 'secret123',
            'role' => 'organization_admin',
            'organization_id' => $org->id,
        ]);
        $response->assertRedirect('/master/users');
        $this->assertDatabaseHas('users', ['email' => 'user.baru@ui.ac.id']);

        $newUser = User::where('email', 'user.baru@ui.ac.id')->first();

        // 2. Update
        $response = $this->actingAs($this->consultant)->put("/master/users/{$newUser->id}", [
            'name' => 'User Baru Demo Diperbarui',
            'email' => 'user.baru@ui.ac.id',
            'role' => 'organization_admin',
            'organization_id' => $org->id,
        ]);
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('users', ['name' => 'User Baru Demo Diperbarui']);

        // 3. Delete
        $response = $this->actingAs($this->consultant)->delete("/master/users/{$newUser->id}");
        $response->assertRedirect('/master/users');
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    }

    public function test_non_consultants_cannot_access_master_data(): void
    {
        // Organization Admin
        $response = $this->actingAs($this->orgAdmin)->get('/master/organizations');
        $response->assertStatus(403);

        $response = $this->actingAs($this->orgAdmin)->get('/master/iso-standards');
        $response->assertStatus(403);

        $response = $this->actingAs($this->orgAdmin)->get('/master/users');
        $response->assertStatus(403);

        // Department PIC
        $response = $this->actingAs($this->deptPic)->get('/master/organizations');
        $response->assertStatus(403);

        $response = $this->actingAs($this->deptPic)->get('/master/iso-standards');
        $response->assertStatus(403);

        $response = $this->actingAs($this->deptPic)->get('/master/users');
        $response->assertStatus(403);
    }
}
