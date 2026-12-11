<?php

namespace App\Notifications;

use App\Models\IsoProjectFolderDocument;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentSubmittedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the queued notification may be attempted.
     */
    public int $tries = 3;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public IsoProjectFolderDocument $document,
        public ?User $actor = null,
        public bool $isResubmission = false,
        public ?string $resubmitNotes = null,
    ) {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $assignment = $this->document->departmentFolder;
        $dept = $assignment?->department;
        $folderName = $assignment?->projectFolder?->folder_name ?? 'Folder ISO';
        $project = $assignment?->projectFolder?->isoProject;
        $actorName = $this->actor?->name ?? 'PIC Unit';
        $deptLabel = $dept ? "{$dept->name} ({$dept->code})" : 'Unit Kerja';

        $actionUrl = $project
            ? route('projects.show', $project->id) . ($dept ? "#dept-{$dept->id}" : '')
            : route('my-tasks.index');

        $subject = $this->isResubmission
            ? "[BestQ DMS] Revisi Diajukan Ulang: {$this->document->document_name}"
            : "[BestQ DMS] Dokumen Baru Masuk: {$this->document->document_name}";

        $intro = $this->isResubmission
            ? "{$actorName} dari {$deptLabel} telah mengunggah berkas revisi dan mengajukan ulang dokumen untuk ditinjau."
            : "{$actorName} dari {$deptLabel} telah mengunggah dokumen baru yang menunggu review Anda.";

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Halo {$notifiable->name},")
            ->line($intro)
            ->line("Dokumen: {$this->document->document_name}")
            ->line("Folder: {$folderName}")
            ->line('Proyek: ' . ($project?->project_name ?? 'Proyek ISO'));

        if (filled($this->resubmitNotes)) {
            $mail->line("Catatan Perbaikan PIC: \"{$this->resubmitNotes}\"");
        }

        return $mail
            ->action('Periksa & Review Dokumen', $actionUrl)
            ->salutation('Salam, Tim BestQ ISO DMS');
    }

    /**
     * Get the array representation of the notification stored in the database.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $assignment = $this->document->departmentFolder;
        $dept = $assignment?->department;
        $folderName = $assignment?->projectFolder?->folder_name ?? 'Folder ISO';
        $project = $assignment?->projectFolder?->isoProject;
        $actorName = $this->actor?->name ?? 'PIC Unit';
        $deptCode = $dept?->code ?? 'Unit';

        return [
            'category' => $this->isResubmission ? 'document_resubmitted' : 'document_submitted',
            'badge_tone' => $this->isResubmission ? 'indigo' : 'blue',
            'badge_label' => $this->isResubmission ? 'Revisi Ulang' : 'Dokumen Baru',
            'title' => $this->isResubmission
                ? "Revisi ulang [{$deptCode}]: {$this->document->document_name}"
                : "Dokumen baru [{$deptCode}]: {$this->document->document_name}",
            'message' => $this->isResubmission
                ? "{$actorName} mengajukan ulang berkas pada folder {$folderName}."
                : "{$actorName} mengunggah berkas baru pada folder {$folderName}.",
            'action_url' => $project
                ? route('projects.show', $project->id) . ($dept ? "#dept-{$dept->id}" : '')
                : route('my-tasks.index'),
            'document_name' => $this->document->document_name,
            'folder_name' => $folderName,
            'department_name' => $dept?->name,
            'project_name' => $project?->project_name,
            'actor_name' => $actorName,
        ];
    }
}
