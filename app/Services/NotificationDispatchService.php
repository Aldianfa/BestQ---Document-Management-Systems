<?php

namespace App\Services;

use App\Enums\DocumentReviewStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\IsoProject;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\IsoProjectFolderDocument;
use App\Models\User;
use App\Notifications\DepartmentReadinessReminderNotification;
use App\Notifications\DocumentReviewedNotification;
use App\Notifications\DocumentSubmittedNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationDispatchService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ActivityLogService $activityLogService,
    ) {
    }

    /**
     * Notify department PICs (and original uploader) when a document is approved or marked needs revision.
     */
    public function notifyDocumentReviewed(IsoProjectFolderDocument $document, User $reviewer): void
    {
        $document->loadMissing([
            'creator',
            'departmentFolder.department',
            'departmentFolder.projectFolder.isoProject',
        ]);

        $project = $document->departmentFolder?->projectFolder?->isoProject;
        $deptId = $document->departmentFolder?->department_id;
        $recipients = collect();

        if ($deptId) {
            $pics = User::query()
                ->where('role', UserRole::DepartmentPic)
                ->where('department_id', $deptId)
                ->with('assignedClientProjects')
                ->get()
                ->filter(fn (User $pic) => ! $project || $pic->canAccessProject($project));
            $recipients = $recipients->merge($pics);
        }

        if ($document->creator) {
            $recipients->push($document->creator);
        }

        $recipients = $recipients
            ->unique('id')
            ->reject(fn (User $u) => (int) $u->id === (int) $reviewer->id)
            ->values();

        $this->sendSafely($recipients, new DocumentReviewedNotification($document, $reviewer));
    }

    /**
     * Notify Consultant Admins and Organization Admins when a document is uploaded or resubmitted.
     */
    public function notifyDocumentSubmitted(
        IsoProjectFolderDocument $document,
        ?User $actor = null,
        bool $isResubmission = false,
        ?string $resubmitNotes = null,
    ): void {
        $document->loadMissing([
            'departmentFolder.department',
            'departmentFolder.projectFolder.isoProject.consultants',
        ]);

        $project = $document->departmentFolder?->projectFolder?->isoProject;
        $orgId = $project?->organization_id;

        $recipients = collect();
        $assignedConsultants = $project?->consultants ?? collect();

        if ($assignedConsultants->isNotEmpty()) {
            $recipients = $recipients->merge($assignedConsultants);
        } else {
            $recipients = $recipients->merge(
                User::query()->where('role', UserRole::ConsultantAdmin)->get()
            );
        }

        if ($orgId && $project) {
            $orgAdmins = User::query()
                ->where('role', UserRole::OrganizationAdmin)
                ->where('organization_id', $orgId)
                ->with('assignedClientProjects')
                ->get()
                ->filter(fn (User $admin) => $admin->canAccessProject($project));
            $recipients = $recipients->merge($orgAdmins);
        }

        $recipients = $recipients
            ->unique('id')
            ->when($actor, fn ($col) => $col->reject(fn (User $u) => (int) $u->id === (int) $actor->id))
            ->values();

        $this->sendSafely(
            $recipients,
            new DocumentSubmittedNotification($document, $actor, $isResubmission, $resubmitNotes)
        );
    }

    /**
     * Send a manual readiness reminder to all Department PICs of a department within a project.
     */
    public function sendDepartmentReminder(
        IsoProject $project,
        Department $department,
        User $sender,
        ?string $customNote = null,
    ): int {
        $pics = User::query()
            ->where('role', UserRole::DepartmentPic)
            ->where('department_id', $department->id)
            ->get();

        if ($pics->isEmpty()) {
            return 0;
        }

        $assignments = IsoProjectDepartmentFolder::query()
            ->where('department_id', $department->id)
            ->whereHas('projectFolder', fn ($q) => $q->where('iso_project_id', $project->id))
            ->with(['projectFolder.isoStandardFolder', 'documents'])
            ->get();

        $emptyRequiredNames = [];
        $revisionCount = 0;

        foreach ($assignments as $assignment) {
            $projFolder = $assignment->projectFolder;
            $isRequired = $projFolder?->isStandard() && (bool) $projFolder?->isoStandardFolder?->is_required;

            if ($isRequired && $assignment->documents->isEmpty() && $projFolder) {
                $emptyRequiredNames[] = $projFolder->folder_name;
            }

            $revisionCount += $assignment->documents
                ->where('status', DocumentReviewStatus::NeedsRevision)
                ->count();
        }

        $notification = new DepartmentReadinessReminderNotification(
            project: $project,
            department: $department,
            sender: $sender,
            emptyRequiredFolderNames: $emptyRequiredNames,
            revisionDocsCount: $revisionCount,
            customNote: $customNote !== null ? trim($customNote) : null,
        );

        $this->sendSafely($pics, $notification);

        $this->activityLogService->log(
            action: 'department_reminder_sent',
            description: "{$sender->name} mengirim pengingat kelengkapan dokumen ke unit {$department->name} ({$department->code})",
            loggable: $department,
            userId: $sender->id,
            organizationId: $project->organization_id,
            isoProjectId: $project->id,
            metadata: [
                'department_name' => $department->name,
                'project_name' => $project->project_name,
                'recipients_count' => $pics->count(),
                'empty_required_count' => count($emptyRequiredNames),
                'revision_docs_count' => $revisionCount,
                'custom_note' => $customNote !== null ? trim($customNote) : null,
            ],
        );

        return $pics->count();
    }

    /**
     * Dispatch a notification to recipients without failing the main HTTP request if SMTP errors occur.
     *
     * @param iterable<int, User> $recipients
     */
    protected function sendSafely(iterable $recipients, Notification $notification): void
    {
        foreach ($recipients as $recipient) {
            try {
                $recipient->notify($notification);
            } catch (Throwable $e) {
                Log::warning('Notification delivery encountered an error.', [
                    'recipient_id' => $recipient->id,
                    'recipient_email' => $recipient->email,
                    'notification' => get_class($notification),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
