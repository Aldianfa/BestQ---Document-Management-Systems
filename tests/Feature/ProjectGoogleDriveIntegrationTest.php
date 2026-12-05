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
use App\Models\Organization;
use App\Models\ProjectGoogleDriveConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProjectGoogleDriveIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $org;

    protected Organization $otherOrg;

    protected Department $dept;

    protected User $consultantAdmin;

    protected User $orgAdmin;

    protected User $otherOrgAdmin;

    protected User $deptPic;

    protected IsoProject $project;

    protected IsoProjectDepartmentFolder $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.google_drive.client_id', 'test-client-id.apps.googleusercontent.com');
        Config::set('services.google_drive.client_secret', 'test-client-secret');
        Config::set('services.google_drive.redirect_uri', 'http://localhost:8000/google-drive/callback');

        $this->org = Organization::create(['name' => 'Universitas Nusantara', 'code' => 'UNU', 'is_active' => true]);
        $this->otherOrg = Organization::create(['name' => 'Politeknik Lain', 'code' => 'PL', 'is_active' => true]);

        $this->dept = Department::create([
            'organization_id' => $this->org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAAK',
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
            'email' => 'admin@pl.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->otherOrg->id,
        ]);

        $this->deptPic = User::create([
            'name' => 'PIC BAAK',
            'email' => 'pic.baak@unu.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->org->id,
            'department_id' => $this->dept->id,
        ]);

        $standard = IsoStandard::create([
            'name' => 'ISO 9001:2015',
            'code' => 'ISO-9001',
            'version' => '2015',
            'is_active' => true,
        ]);

        $this->project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $standard->id,
            'project_name' => 'Implementasi ISO 9001 UNU',
            'status' => ProjectStatus::Active,
        ]);

        $projFolder = IsoProjectFolder::create([
            'iso_project_id' => $this->project->id,
            'folder_name' => '03. Prosedur Operasional (SOP)',
            'folder_type' => FolderType::Custom,
        ]);

        $this->assignment = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder->id,
            'department_id' => $this->dept->id,
            'status' => 'pending',
        ]);
    }

    public function test_consultant_and_same_org_admin_can_initiate_google_drive_connect(): void
    {
        foreach ([$this->consultantAdmin, $this->orgAdmin] as $admin) {
            $response = $this->actingAs($admin)
                ->get(route('projects.google-drive.connect', $this->project->id));

            $response->assertRedirect();
            $location = (string) $response->headers->get('Location');
            $this->assertStringContainsString('https://accounts.google.com/o/oauth2/v2/auth', $location);
            $this->assertStringContainsString('drive.file', $location);
            $this->assertStringContainsString('access_type=offline', $location);
            $this->assertNotNull(session('google_drive_oauth_state.nonce'));
            $this->assertSame($this->project->id, session('google_drive_oauth_state.project_id'));
        }
    }

    public function test_other_org_admin_and_pic_cannot_manage_project_google_drive(): void
    {
        foreach ([$this->otherOrgAdmin, $this->deptPic] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('projects.google-drive.connect', $this->project->id))
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->delete(route('projects.google-drive.disconnect', $this->project->id))
                ->assertStatus(403);
        }
    }

    public function test_oauth_callback_stores_encrypted_tokens_and_creates_project_root_folder(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.test-access-token',
                'refresh_token' => '1//test-refresh-token',
                'expires_in' => 3600,
            ], 200),
            'https://www.googleapis.com/oauth2/v2/userinfo' => Http::response([
                'email' => 'mutu@unu.ac.id',
            ], 200),
            'https://www.googleapis.com/drive/v3/files*' => Http::sequence()
                ->push(['files' => []], 200)
                ->push([
                    'id' => 'ROOT_DRIVE_FOLDER_123',
                    'name' => 'BestQ DMS - Implementasi ISO 9001 UNU',
                    'webViewLink' => 'https://drive.google.com/drive/folders/ROOT_DRIVE_FOLDER_123',
                ], 200),
        ]);

        $response = $this->actingAs($this->orgAdmin)
            ->withSession([
                'google_drive_oauth_state' => [
                    'nonce' => 'valid-oauth-nonce-123',
                    'project_id' => $this->project->id,
                ],
            ])
            ->get(route('google-drive.callback', [
                'state' => 'valid-oauth-nonce-123',
                'code' => 'auth-code-xyz',
            ]));

        $response->assertRedirect(route('projects.show', $this->project->id));
        $response->assertSessionHas('status');

        $connection = ProjectGoogleDriveConnection::where('iso_project_id', $this->project->id)->first();
        $this->assertNotNull($connection);
        $this->assertSame('mutu@unu.ac.id', $connection->google_email);
        $this->assertSame('ya29.test-access-token', $connection->access_token);
        $this->assertSame('1//test-refresh-token', $connection->refresh_token);
        $this->assertSame('ROOT_DRIVE_FOLDER_123', $connection->root_folder_id);
        $this->assertSame('https://drive.google.com/drive/folders/ROOT_DRIVE_FOLDER_123', $connection->root_folder_url);

        // Ensure raw DB column is encrypted, not plaintext
        $rawAccessToken = \Illuminate\Support\Facades\DB::table('project_google_drive_connections')
            ->where('id', $connection->id)
            ->value('access_token');
        $this->assertNotSame('ya29.test-access-token', $rawAccessToken);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'google_drive_connected',
            'iso_project_id' => $this->project->id,
            'user_id' => $this->orgAdmin->id,
        ]);
    }

    public function test_oauth_callback_rejects_invalid_state(): void
    {
        $response = $this->actingAs($this->orgAdmin)
            ->withSession([
                'google_drive_oauth_state' => [
                    'nonce' => 'expected-nonce',
                    'project_id' => $this->project->id,
                ],
            ])
            ->get(route('google-drive.callback', [
                'state' => 'tampered-nonce',
                'code' => 'auth-code-xyz',
            ]));

        $response->assertRedirect(route('projects.index'));
        $response->assertSessionHasErrors('google_drive');
        $this->assertDatabaseCount('project_google_drive_connections', 0);
    }

    public function test_pic_upload_provisions_folders_on_demand_and_uploads_file_with_viewer_permission(): void
    {
        ProjectGoogleDriveConnection::create([
            'iso_project_id' => $this->project->id,
            'connected_by' => $this->orgAdmin->id,
            'google_email' => 'mutu@unu.ac.id',
            'access_token' => 'ya29.valid-token',
            'refresh_token' => '1//valid-refresh',
            'token_expires_at' => now()->addHour(),
            'root_folder_id' => 'ROOT_123',
            'root_folder_url' => 'https://drive.google.com/drive/folders/ROOT_123',
        ]);

        Http::fake([
            'https://www.googleapis.com/drive/v3/files/DRIVE_FILE_999/permissions' => Http::response(['id' => 'anyoneWithLink'], 200),
            'https://www.googleapis.com/drive/v3/files?*' => Http::sequence()
                ->push(['files' => []], 200)
                ->push(['id' => 'DEPT_FOLDER_456', 'webViewLink' => 'https://drive.google.com/drive/folders/DEPT_FOLDER_456'], 200)
                ->push(['files' => []], 200)
                ->push(['id' => 'CLAUSE_FOLDER_789', 'webViewLink' => 'https://drive.google.com/drive/folders/CLAUSE_FOLDER_789'], 200),
            'https://www.googleapis.com/upload/drive/v3/files*' => Http::response([
                'id' => 'DRIVE_FILE_999',
                'name' => 'SOP Registrasi KRS.pdf',
                'webViewLink' => 'https://drive.google.com/file/d/DRIVE_FILE_999/view',
                'mimeType' => 'application/pdf',
                'size' => 15360,
            ], 200),
        ]);

        $file = UploadedFile::fake()->create('sop-krs.pdf', 15, 'application/pdf');

        $response = $this->actingAs($this->deptPic)
            ->post(route('documents.store', $this->assignment->id), [
                'document_name' => 'SOP Registrasi KRS',
                'document_file' => $file,
                'description' => 'Versi resmi 2026',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $this->assignment->refresh();
        $this->assertSame('CLAUSE_FOLDER_789', $this->assignment->drive_folder_id);
        $this->assertSame('https://drive.google.com/drive/folders/CLAUSE_FOLDER_789', $this->assignment->drive_folder_url);

        $this->assertDatabaseHas('iso_project_folder_documents', [
            'iso_project_department_folder_id' => $this->assignment->id,
            'document_name' => 'SOP Registrasi KRS',
            'drive_file_id' => 'DRIVE_FILE_999',
            'drive_url' => 'https://drive.google.com/file/d/DRIVE_FILE_999/view',
            'original_filename' => 'sop-krs.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 15360,
        ]);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://www.googleapis.com/drive/v3/files/DRIVE_FILE_999/permissions'
                && $request['role'] === 'reader'
                && $request['type'] === 'anyone';
        });
    }

    public function test_pic_upload_fails_gracefully_when_project_has_no_google_drive_connection(): void
    {
        $file = UploadedFile::fake()->create('sop-krs.pdf', 10, 'application/pdf');

        $response = $this->actingAs($this->deptPic)
            ->post(route('documents.store', $this->assignment->id), [
                'document_name' => 'SOP Tanpa Drive',
                'document_file' => $file,
            ]);

        $response->assertSessionHasErrors('document_file');
        $this->assertDatabaseCount('iso_project_folder_documents', 0);
    }

    public function test_resubmit_with_new_file_uploads_new_drive_file_and_resets_status_to_pending(): void
    {
        ProjectGoogleDriveConnection::create([
            'iso_project_id' => $this->project->id,
            'connected_by' => $this->orgAdmin->id,
            'google_email' => 'mutu@unu.ac.id',
            'access_token' => 'ya29.expired-token',
            'refresh_token' => '1//valid-refresh-token',
            'token_expires_at' => now()->subMinutes(10),
            'root_folder_id' => 'ROOT_123',
            'root_folder_url' => 'https://drive.google.com/drive/folders/ROOT_123',
        ]);

        $this->assignment->update([
            'drive_folder_id' => 'CLAUSE_FOLDER_789',
            'drive_folder_url' => 'https://drive.google.com/drive/folders/CLAUSE_FOLDER_789',
        ]);

        $doc = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->assignment->id,
            'document_name' => 'SOP Registrasi KRS',
            'drive_url' => 'https://drive.google.com/file/d/OLD_FILE_111/view',
            'drive_file_id' => 'OLD_FILE_111',
            'created_by' => $this->deptPic->id,
            'status' => DocumentReviewStatus::NeedsRevision,
            'review_notes' => 'Tambahkan tanda tangan dekan.',
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.refreshed-token',
                'expires_in' => 3600,
            ], 200),
            'https://www.googleapis.com/upload/drive/v3/files*' => Http::response([
                'id' => 'NEW_REVISED_FILE_222',
                'name' => 'SOP Registrasi KRS.pdf',
                'webViewLink' => 'https://drive.google.com/file/d/NEW_REVISED_FILE_222/view',
                'mimeType' => 'application/pdf',
                'size' => 20480,
            ], 200),
            'https://www.googleapis.com/drive/v3/files/NEW_REVISED_FILE_222/permissions' => Http::response(['id' => 'anyoneWithLink'], 200),
        ]);

        $revisedFile = UploadedFile::fake()->create('sop-krs-rev1.pdf', 20, 'application/pdf');

        $response = $this->actingAs($this->deptPic)
            ->post(route('documents.resubmit', $doc->id), [
                'document_file' => $revisedFile,
                'notes' => 'Sudah ditambahkan tanda tangan dekan.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $doc->refresh();
        $this->assertSame(DocumentReviewStatus::Pending, $doc->status);
        $this->assertSame('NEW_REVISED_FILE_222', $doc->drive_file_id);
        $this->assertSame('https://drive.google.com/file/d/NEW_REVISED_FILE_222/view', $doc->drive_url);
        $this->assertSame('sop-krs-rev1.pdf', $doc->original_filename);
        $this->assertNotNull($doc->resubmitted_at);

        // Verify token refresh occurred
        $connection = $this->project->googleDriveConnection()->first();
        $this->assertSame('ya29.refreshed-token', $connection->access_token);
    }

    public function test_disconnect_and_document_delete_never_delete_remote_google_drive_files(): void
    {
        ProjectGoogleDriveConnection::create([
            'iso_project_id' => $this->project->id,
            'connected_by' => $this->orgAdmin->id,
            'google_email' => 'mutu@unu.ac.id',
            'access_token' => 'ya29.valid-token',
            'refresh_token' => '1//valid-refresh',
            'token_expires_at' => now()->addHour(),
            'root_folder_id' => 'ROOT_123',
        ]);

        $this->assignment->update(['drive_folder_id' => 'CLAUSE_FOLDER_789']);

        $doc = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->assignment->id,
            'document_name' => 'Dokumen Aman',
            'drive_url' => 'https://drive.google.com/file/d/SAFE_FILE_1/view',
            'drive_file_id' => 'SAFE_FILE_1',
            'created_by' => $this->deptPic->id,
        ]);

        Http::fake();

        // Soft-delete document in DMS
        $this->actingAs($this->deptPic)
            ->delete(route('documents.destroy', $doc->id))
            ->assertRedirect();

        $this->assertSoftDeleted('iso_project_folder_documents', ['id' => $doc->id]);

        // Disconnect Drive from project
        $this->actingAs($this->orgAdmin)
            ->delete(route('projects.google-drive.disconnect', $this->project->id))
            ->assertRedirect(route('projects.show', $this->project->id));

        $this->assertDatabaseCount('project_google_drive_connections', 0);
        $this->assertNull($this->assignment->fresh()->drive_folder_id);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'google_drive_disconnected',
            'iso_project_id' => $this->project->id,
        ]);

        // Zero remote HTTP calls should have been made for delete/disconnect
        Http::assertNothingSent();
    }
}
