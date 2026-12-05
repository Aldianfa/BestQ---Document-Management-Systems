<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/projects');
        $response->assertRedirect('/login');
    }

    public function test_can_view_login_page(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk ke Sistem ISO DMS');
    }

    public function test_consultant_admin_redirected_to_projects_after_login(): void
    {
        $user = User::create([
            'name' => 'Consultant Admin',
            'email' => 'consultant@bestq.id',
            'password' => Hash::make('password'),
            'role' => UserRole::ConsultantAdmin,
        ]);

        $response = $this->post('/login', [
            'email' => 'consultant@bestq.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/projects');
        $this->assertAuthenticatedAs($user);
    }

    public function test_department_pic_redirected_to_my_folders_after_login(): void
    {
        $org = Organization::create([
            'name' => 'Universitas Indonesia',
            'code' => 'UI',
        ]);

        $dept = Department::create([
            'organization_id' => $org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAK',
        ]);

        $user = User::create([
            'name' => 'Siti PIC',
            'email' => 'pic.akademik@ui.ac.id',
            'password' => Hash::make('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $org->id,
            'department_id' => $dept->id,
        ]);

        $response = $this->post('/login', [
            'email' => 'pic.akademik@ui.ac.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/my-folders');
        $this->assertAuthenticatedAs($user);
    }

    public function test_quick_login_works(): void
    {
        $user = User::create([
            'name' => 'Consultant Admin',
            'email' => 'consultant@bestq.id',
            'password' => Hash::make('password'),
            'role' => UserRole::ConsultantAdmin,
        ]);

        $response = $this->post("/quick-login/{$user->id}");

        $response->assertRedirect('/projects');
        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::create([
            'name' => 'User',
            'email' => 'user@bestq.id',
            'password' => Hash::make('password'),
            'role' => UserRole::ConsultantAdmin,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
