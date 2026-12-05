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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IsoClauseMappingTest extends TestCase
{
    use RefreshDatabase;

    private User $consultant;
    private User $orgAdmin;
    private User $pic;
    private Organization $org;
    private Department $dept;
    private IsoStandard $standard;
    private IsoStandard $otherStandard;
    private IsoProject $project;
    private IsoStandardFolder $templateFolder;
    private IsoProjectDepartmentFolder $assignment;
    private IsoStandardClause $clause21;
    private IsoStandardClause $clause31;
    private IsoStandardClause $otherStandardClause;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create([
            'name' => 'Universitas Uji Mutu',
            'code' => 'UUM',
            'is_active' => true,
        ]);

        $this->dept = Department::create([
            'organization_id' => $this->org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAAK',
            'is_active' => true,
        ]);

        $this->consultant = User::factory()->create([
            'role' => UserRole::ConsultantAdmin,
            'organization_id' => null,
            'department_id' => null,
        ]);

        $this->orgAdmin = User::factory()->create([
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->org->id,
            'department_id' => null,
        ]);

        $this->pic = User::factory()->create([
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->org->id,
            'department_id' => $this->dept->id,
        ]);

        $this->standard = IsoStandard::create([
            'name' => 'ISO 9001:2015',
            'code' => 'ISO-9001-TEST',
            'version' => '2015',
            'is_active' => true,
        ]);

        $this->otherStandard = IsoStandard::create([
            'name' => 'ISO 27001:2022',
            'code' => 'ISO-27001-TEST',
            'version' => '2022',
            'is_active' => true,
        ]);

        $this->clause21 = IsoStandardClause::create([
            'iso_standard_id' => $this->standard->id,
            'clause_code' => '2.1',
            'title' => 'Bukti Audit Internal',
            'is_mandatory' => true,
            'min_documents' => 2,
            'sort_order' => 1,
        ]);

        $this->clause31 = IsoStandardClause::create([
            'iso_standard_id' => $this->standard->id,
            'clause_code' => '3.1',
            'title' => 'Kebijakan Mutu',
            'is_mandatory' => true,
            'min_documents' => 1,
            'sort_order' => 2,
        ]);

        $this->otherStandardClause = IsoStandardClause::create([
            'iso_standard_id' => $this->otherStandard->id,
            'clause_code' => 'A.5.1',
            'title' => 'Kebijakan Keamanan Informasi',
            'is_mandatory' => true,
            'min_documents' => 1,
            'sort_order' => 1,
        ]);

        $this->templateFolder = IsoStandardFolder::create([
            'iso_standard_id' => $this->standard->id,
            'folder_name' => 'Folder A - Mutu & Audit',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $this->templateFolder->clauses()->sync([$this->clause21->id, $this->clause31->id]);

        $this->project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $this->standard->id,
            'project_name' => 'Implementasi ISO 9001 2026',
            'status' => ProjectStatus::Active,
        ]);

        $projectFolder = IsoProjectFolder::create([
            'iso_project_id' => $this->project->id,
            'iso_standard_folder_id' => $this->templateFolder->id,
            'folder_name' => $this->templateFolder->folder_name,
            'folder_type' => FolderType::Standard,
            'sort_order' => 1,
        ]);

        $this->assignment = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projectFolder->id,
            'department_id' => $this->dept->id,
        ]);
    }

    public function test_consultant_can_manage_master_clauses_and_default_folder_clauses(): void
    {
        $response = $this->actingAs($this->consultant)->post(
            route('master.iso-standard-clauses.store', $this->standard->id),
            [
                'clause_code' => '9.3',
                'title' => 'Tinjauan Manajemen',
                'description' => 'Daftar hadir dan notula RTM',
                'is_mandatory' => '1',
                'min_documents' => 2,
                'sort_order' => 3,
            ]
        );

        $response->assertRedirect();
        $created = IsoStandardClause::where('iso_standard_id', $this->standard->id)
            ->where('clause_code', '9.3')
            ->first();

        $this->assertNotNull($created);
        $this->assertSame(2, $created->min_documents);

        // Update folder template default clauses
        $this->actingAs($this->consultant)->put(
            route('master.iso-standard-folders.update', $this->templateFolder->id),
            [
                'folder_name' => $this->templateFolder->folder_name,
                'is_required' => '1',
                'sort_order' => 1,
                'clause_ids' => [$this->clause21->id, $created->id, $this->otherStandardClause->id],
            ]
        )->assertRedirect();

        // Cross-standard clause is silently filtered out; only same-standard clauses are synced
        $syncedIds = $this->templateFolder->fresh('clauses')->clauses->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$this->clause21->id, $created->id], $syncedIds);

        // Delete unused clause succeeds
        $this->actingAs($this->consultant)->delete(
            route('master.iso-standard-clauses.destroy', $created->id)
        )->assertRedirect();
        $this->assertDatabaseMissing('iso_standard_clauses', ['id' => $created->id]);
    }

    public function test_pic_document_automatically_inherits_folder_default_clauses_and_ignores_pic_clause_input(): void
    {
        $response = $this->actingAs($this->pic)->post(
            route('documents.store', $this->assignment->id),
            [
                'document_name' => 'Dokumen 1',
                'drive_url' => 'https://drive.google.com/file/d/FILE_AUTO_CLAUSE_001/view',
                'clause_ids' => [$this->otherStandardClause->id],
            ]
        );

        $response->assertRedirect();

        $doc = IsoProjectFolderDocument::where('document_name', 'Dokumen 1')->first();
        $this->assertNotNull($doc);

        $docClauseIds = $doc->clauses()->pluck('iso_standard_clauses.id')->all();
        $this->assertEqualsCanonicalizing([$this->clause21->id, $this->clause31->id], $docClauseIds);

        // PIC folder view renders read-only clause tags
        $this->actingAs($this->pic)
            ->get(route('department-folders.show', $this->assignment->id))
            ->assertOk()
            ->assertSee('2.1')
            ->assertSee('3.1');
    }

    public function test_consultant_can_update_document_clauses_during_ajax_review_and_rejects_cross_standard_clause(): void
    {
        $doc = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->assignment->id,
            'document_name' => 'Manual Mutu 2026',
            'drive_url' => 'https://drive.google.com/file/d/FILE_REVIEW_001/view',
            'status' => DocumentReviewStatus::Pending,
            'created_by' => $this->pic->id,
        ]);
        $doc->clauses()->sync([$this->clause21->id, $this->clause31->id]);

        // Cross-standard clause should return 422
        $this->actingAs($this->consultant)
            ->postJson(route('documents.review', $doc->id), [
                'status' => 'approved',
                'sync_clauses' => true,
                'clause_ids' => [$this->otherStandardClause->id],
            ])
            ->assertStatus(422);

        // Valid adjustment: keep only 2.1, drop 3.1
        $res = $this->actingAs($this->consultant)
            ->postJson(route('documents.review', $doc->id), [
                'status' => 'approved',
                'sync_clauses' => true,
                'clause_ids' => [$this->clause21->id],
            ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'approved')
            ->assertJsonCount(1, 'clauses')
            ->assertJsonPath('clauses.0.clause_code', '2.1');

        $this->assertEquals([$this->clause21->id], $doc->fresh('clauses')->clauses->pluck('id')->all());
    }

    public function test_clause_compliance_matrix_evaluates_min_documents_and_manual_override_cara_2(): void
    {
        $doc1 = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->assignment->id,
            'document_name' => 'Jadwal Audit Internal',
            'drive_url' => 'https://drive.google.com/file/d/FILE_MAT_001/view',
            'status' => DocumentReviewStatus::Approved,
            'created_by' => $this->pic->id,
            'reviewed_by' => $this->consultant->id,
            'reviewed_at' => now(),
        ]);
        $doc1->clauses()->sync([$this->clause21->id]);

        // With 1 approved doc out of min_documents=2 on clause 2.1 -> partial; clause 3.1 -> gap -> 0% mandatory fulfilled
        $viewRes = $this->actingAs($this->consultant)->get(route('projects.show', $this->project->id));
        $viewRes->assertOk()
            ->assertSee('Sebagian Terpenuhi')
            ->assertSee('1/2')
            ->assertSee('Matriks Klausul (0%)');

        // PIC cannot manually override clause status
        $this->actingAs($this->pic)->put(
            route('projects.clauses.assessment.update', [$this->project->id, $this->clause21->id]),
            [
                'override_status' => 'fulfilled',
                'notes' => 'Coba override',
            ]
        )->assertForbidden();

        // Consultant applies manual override: 1 combined PDF already covers both requirements for 2.1
        $this->actingAs($this->consultant)->put(
            route('projects.clauses.assessment.update', [$this->project->id, $this->clause21->id]),
            [
                'override_status' => 'fulfilled',
                'notes' => '1 PDF gabungan sudah memuat jadwal dan laporan hasil AMI.',
            ]
        )->assertRedirect();

        // Now 1 of 2 mandatory clauses is fulfilled -> 50%
        $this->actingAs($this->consultant)
            ->get(route('projects.show', $this->project->id))
            ->assertOk()
            ->assertSee('Matriks Klausul (50%)')
            ->assertSee('Verifikasi Manual')
            ->assertSee('1 PDF gabungan sudah memuat jadwal dan laporan hasil AMI.');

        // Export CSV reflects manual verification and evidence document
        $csvRes = $this->actingAs($this->orgAdmin)->get(route('projects.clauses.export', $this->project->id));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('2.1', $csvContent);
        $this->assertStringContainsString('Verifikasi Manual', $csvContent);
        $this->assertStringContainsString('Jadwal Audit Internal', $csvContent);

        // Reset back to auto mode -> returns to 0% (partial on 2.1)
        $this->actingAs($this->consultant)->put(
            route('projects.clauses.assessment.update', [$this->project->id, $this->clause21->id]),
            [
                'override_status' => 'auto',
            ]
        )->assertRedirect();

        $this->actingAs($this->consultant)
            ->get(route('projects.show', $this->project->id))
            ->assertOk()
            ->assertSee('Matriks Klausul (0%)');
    }
}
