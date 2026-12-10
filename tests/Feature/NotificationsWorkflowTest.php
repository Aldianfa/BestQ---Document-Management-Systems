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
use App\Models\IsoStandardFolder;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\DepartmentReadinessReminderNotification;
use App\Notifications\DocumentReviewedNotification;
use App\Notifications\DocumentSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $org;

    protected Organization $otherOrg;

    protected Department $deptBaak;

    protected Department $deptBauk;

    protected User $consultantAdmin;

    protected User $orgAdmin;

    protected User $otherOrgAdmin;

    protected User $picBaak;

    protected User $picBauk;

    protected IsoProject $project;

    protected IsoProjectDepartmentFolder $baakAssignment;

    protected IsoProjectFolderDocument $document;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create(['name' => 'Universitas Nusantara', 'code' => 'UNU', 'is_active' => true]);
        $this->otherOrg = Organization::create(['name' => 'Institut Lain', 'code' => 'IL', 'is_active' => true]);

        $this->deptBaak = Department::create([
            'organization_id' => $this->org->id,
            'name' => 'Biro Akademik',
            'code' => 'BAAK',
            'is_active' => true,
        ]);

        $this->deptBauk = Department::create([
            'organization_id' => $this->org->id,
            'name' => 'Biro Keuangan',
            'code' => 'BAUK',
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
            'email' => 'admin@il.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::OrganizationAdmin,
            'organization_id' => $this->otherOrg->id,
        ]);

        $this->picBaak = User::create([
            'name' => 'PIC BAAK',
            'email' => 'pic.baak@unu.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->org->id,
            'department_id' => $this->deptBaak->id,
        ]);

        $this->picBauk = User::create([
            'name' => 'PIC BAUK',
            'email' => 'pic.bauk@unu.ac.id',
            'password' => bcrypt('password'),
            'role' => UserRole::DepartmentPic,
            'organization_id' => $this->org->id,
            'department_id' => $this->deptBauk->id,
        ]);

        $standard = IsoStandard::create(['name' => 'ISO 9001:2015', 'code' => 'ISO-9001', 'version' => '2015', 'is_active' => true]);

        $tplReq = IsoStandardFolder::create([
            'iso_standard_id' => $standard->id,
            'folder_name' => '01. Kebijakan Mutu',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $this->project = IsoProject::create([
            'organization_id' => $this->org->id,
            'iso_standard_id' => $standard->id,
            'project_name' => 'Implementasi ISO 9001 UNU',
            'status' => ProjectStatus::Active,
        ]);

        $projFolder = IsoProjectFolder::create([
            'iso_project_id' => $this->project->id,
            'iso_standard_folder_id' => $tplReq->id,
            'folder_name' => '01. Kebijakan Mutu',
            'folder_type' => FolderType::Standard,
            'sort_order' => 1,
        ]);

        $this->baakAssignment = IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder->id,
            'department_id' => $this->deptBaak->id,
        ]);

        IsoProjectDepartmentFolder::create([
            'iso_project_folder_id' => $projFolder->id,
            'department_id' => $this->deptBauk->id,
        ]);

        $this->document = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->baakAssignment->id,
            'document_name' => 'Kebijakan Mutu Akademik',
            'drive_url' => 'https://drive.google.com/file/d/DOC_NOTIF_1/view',
            'drive_file_id' => 'DOC_NOTIF_1',
            'status' => DocumentReviewStatus::Pending,
            'created_by' => $this->picBaak->id,
        ]);
    }

    public function test_reviewing_document_sends_database_and_mail_notification_to_department_pic(): void
    {
        Notification::fake();

        $this->actingAs($this->consultantAdmin)
            ->post(route('documents.review', $this->document->id), [
                'status' => 'needs_revision',
                'review_notes' => 'Perlu tanda tangan rektor pada halaman pengesahan.',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $this->picBaak,
            DocumentReviewedNotification::class,
            function (DocumentReviewedNotification $notification, array $channels): bool {
                return in_array('database', $channels, true)
                    && in_array('mail', $channels, true)
                    && $notification->document->review_notes === 'Perlu tanda tangan rektor pada halaman pengesahan.';
            }
        );

        Notification::assertNotSentTo($this->consultantAdmin, DocumentReviewedNotification::class);
        Notification::assertNotSentTo($this->picBauk, DocumentReviewedNotification::class);
    }

    public function test_submitting_and_resubmitting_document_notifies_consultant_and_same_org_admin(): void
    {
        Notification::fake();

        $this->document->update(['status' => DocumentReviewStatus::NeedsRevision]);

        $this->actingAs($this->picBaak)
            ->post(route('documents.resubmit', $this->document->id), [
                'notes' => 'Sudah ditandatangani rektor.',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            [$this->consultantAdmin, $this->orgAdmin],
            DocumentSubmittedNotification::class,
            fn (DocumentSubmittedNotification $n, array $channels): bool => $n->isResubmission
                && in_array('database', $channels, true)
                && in_array('mail', $channels, true)
        );

        Notification::assertNotSentTo($this->otherOrgAdmin, DocumentSubmittedNotification::class);
        Notification::assertNotSentTo($this->picBaak, DocumentSubmittedNotification::class);
    }

    public function test_admin_can_send_readiness_reminder_to_department_pics_and_unauthorized_users_are_blocked(): void
    {
        Notification::fake();

        $this->actingAs($this->picBaak)
            ->post(route('readiness.remind', [$this->project->id, $this->deptBauk->id]))
            ->assertStatus(403);

        $this->actingAs($this->otherOrgAdmin)
            ->post(route('readiness.remind', [$this->project->id, $this->deptBauk->id]))
            ->assertStatus(403);

        $this->actingAs($this->consultantAdmin)
            ->post(route('readiness.remind', [$this->project->id, $this->deptBauk->id]), [
                'custom_note' => 'Mohon dilengkapi minggu ini.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo(
            $this->picBauk,
            DepartmentReadinessReminderNotification::class,
            fn (DepartmentReadinessReminderNotification $n, array $channels): bool => in_array('01. Kebijakan Mutu', $n->emptyRequiredFolderNames, true)
                && $n->customNote === 'Mohon dilengkapi minggu ini.'
                && in_array('database', $channels, true)
                && in_array('mail', $channels, true)
        );

        Notification::assertNotSentTo($this->picBaak, DepartmentReadinessReminderNotification::class);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'department_reminder_sent',
            'iso_project_id' => $this->project->id,
            'user_id' => $this->consultantAdmin->id,
        ]);
    }

    public function test_user_can_view_open_and_mark_all_in_app_notifications_as_read(): void
    {
        // Trigger real database notification (mail uses array driver in phpunit.xml)
        $this->actingAs($this->consultantAdmin)
            ->post(route('documents.review', $this->document->id), [
                'status' => 'approved',
                'review_notes' => 'Bagus dan lengkap.',
            ])
            ->assertRedirect();

        $this->assertSame(1, $this->picBaak->unreadNotifications()->count());

        $indexResponse = $this->actingAs($this->picBaak)->get(route('notifications.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Dokumen disetujui: Kebijakan Mutu Akademik');

        $notif = $this->picBaak->unreadNotifications()->first();
        $openResponse = $this->actingAs($this->picBaak)->get(route('notifications.open', $notif->id));
        $openResponse->assertRedirect(route('department-folders.show', $this->baakAssignment->id));

        $this->assertSame(0, $this->picBaak->fresh()->unreadNotifications()->count());

        // Trigger another notification and test mark-all-read
        $this->actingAs($this->consultantAdmin)
            ->post(route('readiness.remind', [$this->project->id, $this->deptBaak->id]))
            ->assertRedirect();

        $this->assertSame(1, $this->picBaak->fresh()->unreadNotifications()->count());

        $this->actingAs($this->picBaak)
            ->post(route('notifications.read-all'))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $this->picBaak->fresh()->unreadNotifications()->count());
    }

    public function test_email_notifications_use_bestq_logo_instead_of_laravel_logo(): void
    {
        $doc = IsoProjectFolderDocument::create([
            'iso_project_department_folder_id' => $this->baakAssignment->id,
            'document_name' => 'Panduan Mutu 2026',
            'drive_url' => 'https://drive.google.com/file/d/FILE_BRAND_1/view',
            'status' => DocumentReviewStatus::NeedsRevision,
            'review_notes' => 'Perlu tanda tangan pengesahan.',
            'created_by' => $this->picBaak->id,
            'reviewed_by' => $this->consultantAdmin->id,
            'reviewed_at' => now(),
        ]);

        $notification = new DocumentReviewedNotification($doc, $this->consultantAdmin);
        $mailMessage = $notification->toMail($this->picBaak);
        $renderedHtml = (string) $mailMessage->render();

        $this->assertStringContainsString('images/bestq-logo.png', $renderedHtml);
        $this->assertStringContainsString('BestQ ISO DMS', $renderedHtml);
        $this->assertStringNotContainsString('laravel.com/img/notification-logo', $renderedHtml);
    }
}
