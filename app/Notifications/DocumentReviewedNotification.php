<?php

namespace App\Notifications;

use App\Enums\DocumentReviewStatus;
use App\Models\IsoProjectFolderDocument;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentReviewedNotification extends Notification implements ShouldQueue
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
        public User $reviewer,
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
        $folderName = $assignment?->projectFolder?->folder_name ?? 'Folder ISO';
        $projectName = $assignment?->projectFolder?->isoProject?->project_name ?? 'Proyek ISO';
        $actionUrl = $assignment
            ? route('department-folders.show', $assignment->id)
            : route('my-tasks.index');

        $isRevision = $this->document->status === DocumentReviewStatus::NeedsRevision;
        $subject = $isRevision
            ? "[BestQ DMS] Perlu Revisi: {$this->document->document_name}"
            : "[BestQ DMS] Dokumen Disetujui: {$this->document->document_name}";

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Halo {$notifiable->name},");

        if ($isRevision) {
            $mail->line("Dokumen Anda telah ditinjau oleh {$this->reviewer->name} dan memerlukan perbaikan (Perlu Revisi).")
                ->line("Dokumen: {$this->document->document_name}")
                ->line("Folder: {$folderName}")
                ->line("Proyek: {$projectName}");

            if (filled($this->document->review_notes)) {
                $mail->line("Catatan Revisi: \"{$this->document->review_notes}\"");
            }

            $mail->action('Perbaiki & Unggah Revisi', $actionUrl)
                ->line('Silakan unggah berkas hasil perbaikan melalui BestQ DMS agar dapat segera ditinjau ulang.');
        } else {
            $mail->line("Dokumen Anda telah diverifikasi dan disetujui oleh {$this->reviewer->name}.")
                ->line("Dokumen: {$this->document->document_name}")
                ->line("Folder: {$folderName}")
                ->line("Proyek: {$projectName}");

            if (filled($this->document->review_notes)) {
                $mail->line("Catatan Reviewer: \"{$this->document->review_notes}\"");
            }

            $mail->action('Lihat Dokumen di BestQ DMS', $actionUrl)
                ->line('Terima kasih atas kelengkapan dokumen unit kerja Anda.');
        }

        return $mail->salutation('Salam, Tim BestQ ISO DMS');
    }

    /**
     * Get the array representation of the notification stored in the database.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $assignment = $this->document->departmentFolder;
        $folderName = $assignment?->projectFolder?->folder_name ?? 'Folder ISO';
        $projectName = $assignment?->projectFolder?->isoProject?->project_name ?? 'Proyek ISO';
        $isRevision = $this->document->status === DocumentReviewStatus::NeedsRevision;

        return [
            'category' => $isRevision ? 'document_needs_revision' : 'document_approved',
            'badge_tone' => $isRevision ? 'amber' : 'emerald',
            'badge_label' => $isRevision ? 'Perlu Revisi' : 'Disetujui',
            'title' => $isRevision
                ? "Revisi diminta: {$this->document->document_name}"
                : "Dokumen disetujui: {$this->document->document_name}",
            'message' => $isRevision
                ? ($this->document->review_notes ? "Catatan {$this->reviewer->name}: {$this->document->review_notes}" : "{$this->reviewer->name} meminta perbaikan pada dokumen ini.")
                : "Diverifikasi oleh {$this->reviewer->name} pada folder {$folderName}.",
            'action_url' => $assignment
                ? route('department-folders.show', $assignment->id)
                : route('my-tasks.index'),
            'document_name' => $this->document->document_name,
            'folder_name' => $folderName,
            'project_name' => $projectName,
            'actor_name' => $this->reviewer->name,
        ];
    }
}
