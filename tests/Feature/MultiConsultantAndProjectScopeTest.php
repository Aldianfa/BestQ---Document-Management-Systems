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
use App\Models\IsoStandardClause;
use App\Models\IsoStandardFolder;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\DocumentSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MultiConsultantAndProjectScopeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $orgA;
    private Organization $orgB;
    private Department $deptA;
    private Department $deptB;
    private IsoStandard $standard;
    private IsoStandardClause $clause;
    private User $superAdmin;
    private User $consultantA;
    private User $consultantB;
    private IsoProject $projectA1;
    private IsoProject $projectA2;
    private IsoProject $projectB1;
    private IsoProjectFolderDocument $docA1;
    private IsoProjectDepartmentFolder $assignmentA1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orgA = Organization::create([
            'name' => 'Kampus Alpha',
            'code' => 'KA',
            'is_active' => true,
        ]);

        $this->orgB = Organization::create([
            'name' => 'Kampus Beta',
            'code' => 'KB',
            'is_active' => true,
        ]);

        $this->deptA = Department::create([
            'organization_id' => $this->orgA->id,
            'name' => 'Fakultas Teknik',
            'code' => 'FT',
            'is_active' => true,
        ]);

        $this->deptB = Department::create([
            'organization_id' => $this->orgB->id,
            'name' => 'Fakultas Ekonomi',
            'code' => 'FE',
            'is_active' => true,
        ]);

        $this->standard = IsoStandard::create([
            'code' => 'ISO-9001',
            'name' => 'ISO 9001:2015',
            'is_active' => true,
        ]);

        $this->clause = IsoStandardClause::create([
            'iso_standard_id' => $this->standard->id,
            'clause_code' => '4.1',
            'title' => 'Konteks Organisasi',
            'is_mandatory' => true,
            'min_documents' => 1,
            'sort_order' => 1,
        ]);

        IsoStandardFolder::create([
            'iso_standard_id' => $this->standard->id,
            'folder_name' => '01. Kebijakan Mutu',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $this->superAdmin = User::factory()->create([
            'name' => 'Direktur BestQ',
            'role' => UserRole::ConsultantAdmin,
        ]);

        $this->consultantA = User::factory()->create([
            'name' => 'Konsultan Andi',
            'role' => UserRole::Consultant,
        ]);

        $this->consultantB = User::factory()->create([
            'name' => 'Konsultan Budi',
            'role' => UserRole::Consultant,
        ]);

        $this->projectA1 = IsoProject::create([
            'organization_id' => $this->orgA->id,
            'iso_standard_id' => $this->standard->id,
            'project_name' => 'Proyek Alpha 1',
            'status' => ProjectStatus::Active,
        ]);

        $this->projectA2 = IsoProject::create([
            'organization_id' => $this->orgA->id,
            'iso_standard_id' => $this->standard->id,
            'project_name' => 'Proyek Alpha 2',
            'status' => ProjectStatus::Active,
        ]);

        $this->projectB1 = IsoProject::create([
            'organization_id' => $this->orgB->id,
            'iso_standard_id' => $this->standard->id,
            'project_name' => 'Proyek Beta 1',
            'status' => ProjectStatus::Active,
        ]);

        $folderA1 = IsoProjectFolder::create([
            'iso_project_id' => $this->projectA1->id,
            'folder_name' => '01. Kebijakan Mutu',
            'folder_type' => FolderType::Standard,
            'sort_order' => 1,
        ]);

        $this->assignmentA1 = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $folderA1->id,
            'department_id' => $this->deptA->id,
        ]);

        $folderA2 = IsoProjectFolder::create([
            'iso_project_id' => $this->projectA2->id,
            'folder_name' => '01. Kebijakan Mutu',
            'folder_type' => FolderType::Standard,
            'sort_order' => 1,
        ]);

        IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $folderA2->id,
            'department_id' => $this->deptA->id,
        ]);

        $folderB1 = IsoProjectFolder::create([
            'iso_project_id' => $this->projectB1->id,
            'folder_name' => '01. Kebijakan Mutu',
            'folder_type' => FolderType::Standard,
            'sort_order' => 1,
        ]);

        $assignmentB1 = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $folderB1->id,
            'department_id' => $this->deptB->id,
        ]);

        $this->docA1 = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->assignmentA1->id,
            'document_name' => 'Dokumen Alpha 1',
            'drive_url' => 'https://drive.google.com/file/d/alpha123/view',
            'status' => DocumentReviewStatus::Pending,
            'created_by' => $this->superAdmin->id,
        ]);

        IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $assignmentB1->id,
            'document_name' => 'Dokumen Beta 1',
            'drive_url' => 'https://drive.google.com/file/d/beta123/view',
            'status' => DocumentReviewStatus::Pending,
            'created_by' => $this->superAdmin->id,
        ]);
    }

    public function test_consultant_admin_can_assign_multiple_consultants_to_project(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('projects.store'), [
                'project_name' => 'Proyek Baru Multi Konsultan',
                'organization_id' => $this->orgA->id,
                'iso_standard_id' => $this->standard->id,
                'consultant_ids' => [$this->consultantA->id, $this->consultantB->id],
            ]);

        $response->assertRedirect();

        $created = IsoProject::query()->where('project_name', 'Proyek Baru Multi Konsultan')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            [$this->consultantA->id, $this->consultantB->id],
            $created->consultants()->pluck('users.id')->all()
        );
    }

    public function test_consultant_only_sees_assigned_projects_and_cannot_access_master_or_unassigned_projects(): void
    {
        $this->projectA1->consultants()->sync([$this->consultantA->id]);
        $this->projectB1->consultants()->sync([$this->consultantB->id]);

        $this->actingAs($this->consultantA)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Proyek Alpha 1')
            ->assertDontSee('Proyek Beta 1');

        $this->actingAs($this->consultantA)
            ->get(route('projects.show', $this->projectA1->id))
            ->assertOk();

        $this->actingAs($this->consultantA)
            ->get(route('projects.show', $this->projectB1->id))
            ->assertForbidden();

        $this->actingAs($this->consultantA)
            ->get(route('my-tasks.index'))
            ->assertOk()
            ->assertSee('Dokumen Alpha 1')
            ->assertDontSee('Dokumen Beta 1');

        $this->actingAs($this->consultantA)
            ->get(route('readiness.index', ['project_id' => $this->projectB1->id]))
            ->assertForbidden();

        $this->actingAs($this->consultantA)
            ->get(route('master.users.index'))
            ->assertForbidden();
    }

    public function test_multiple_assigned_consultants_can_review_documents_and_assess_clauses(): void
    {
        $this->projectA1->consultants()->sync([$this->consultantA->id, $this->consultantB->id]);

        $this->actingAs($this->consultantA)
            ->postJson(route('documents.review', $this->docA1->id), [
                'status' => DocumentReviewStatus::Approved->value,
                'sync_clauses' => '1',
                'clause_ids' => [$this->clause->id],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($this->consultantB)
            ->put(route('projects.clauses.assessment.update', [$this->projectA1->id, $this->clause->id]), [
                'override_status' => 'fulfilled',
                'notes' => 'Terverifikasi oleh konsultan kedua',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('iso_project_clause_assessments', [
            'iso_project_id' => $this->projectA1->id,
            'iso_standard_clause_id' => $this->clause->id,
            'override_status' => 'fulfilled',
            'assessed_by' => $this->consultantB->id,
        ]);
    }

    public function test_client_users_can_be_assigned_to_multiple_own_org_projects_and_are_scoped_to_them(): void
    {
        $orgAdmin = User::factory()->create([
            'name' => 'Admin Alpha',
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->orgA->id,
        ]);

        $pic = User::factory()->create([
            'name' => 'PIC FT Alpha',
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->orgA->id,
            'department_id' => $this->deptA->id,
        ]);

        // Assign orgAdmin and pic to projectA1 only (not projectA2)
        $this->actingAs($this->superAdmin)
            ->put(route('projects.members.sync', $this->projectA1->id), [
                'consultant_ids' => [$this->consultantA->id],
                'sync_client_users' => '1',
                'client_user_ids' => [$orgAdmin->id, $pic->id],
            ])
            ->assertRedirect();

        $this->actingAs($orgAdmin)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Proyek Alpha 1')
            ->assertDontSee('Proyek Alpha 2');

        $this->actingAs($orgAdmin)
            ->get(route('projects.show', $this->projectA2->id))
            ->assertForbidden();

        $this->actingAs($pic)
            ->get(route('projects.show', $this->projectA1->id))
            ->assertOk();

        $this->actingAs($pic)
            ->get(route('projects.show', $this->projectA2->id))
            ->assertForbidden();

        // Assign pic to projectA2 as well -> now pic can access both A1 and A2
        $pic->assignedClientProjects()->sync([$this->projectA1->id, $this->projectA2->id]);

        $this->actingAs($pic)
            ->get(route('projects.show', $this->projectA2->id))
            ->assertOk();
    }

    public function test_client_user_cannot_be_assigned_to_project_of_another_organization(): void
    {
        $picOrgB = User::factory()->create([
            'name' => 'PIC Beta',
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->orgB->id,
            'department_id' => $this->deptB->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->put(route('projects.members.sync', $this->projectA1->id), [
                'sync_client_users' => '1',
                'client_user_ids' => [$picOrgB->id],
            ])
            ->assertSessionHasErrors('client_user_ids');

        $this->actingAs($this->superAdmin)
            ->put(route('master.users.update', $picOrgB->id), [
                'name' => $picOrgB->name,
                'email' => $picOrgB->email,
                'role' => UserRole::DepartmentPic->value,
                'organization_id' => $this->orgB->id,
                'department_id' => $this->deptB->id,
                'sync_project_ids' => '1',
                'project_ids' => [$this->projectA1->id],
            ])
            ->assertSessionHasErrors('project_ids');
    }

    public function test_document_submission_notifies_only_assigned_consultants_of_that_project(): void
    {
        Notification::fake();

        $this->projectA1->consultants()->sync([$this->consultantA->id]);
        $this->projectB1->consultants()->sync([$this->consultantB->id]);

        $pic = User::factory()->create([
            'name' => 'PIC FT Alpha',
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->orgA->id,
            'department_id' => $this->deptA->id,
        ]);

        $this->actingAs($pic)
            ->post(route('documents.store', $this->assignmentA1->id), [
                'document_name' => 'SK Mutu Baru',
                'drive_url' => 'https://drive.google.com/file/d/skmutu123/view',
            ])
            ->assertRedirect();

        Notification::assertSentTo($this->consultantA, DocumentSubmittedNotification::class);
        Notification::assertNotSentTo($this->consultantB, DocumentSubmittedNotification::class);
    }
}
