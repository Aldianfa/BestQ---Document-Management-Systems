<?php

namespace App\Notifications;

use App\Models\Department;
use App\Models\IsoProject;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DepartmentReadinessReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the queued notification may be attempted.
     */
    public int $tries = 3;

    /**
     * Create a new notification instance.
     *
     * @param list<string> $emptyRequiredFolderNames
     */
    public function __construct(
        public IsoProject $project,
        public Department $department,
        public User $sender,
        public array $emptyRequiredFolderNames = [],
        public int $revisionDocsCount = 0,
        public ?string $customNote = null,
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
        $emptyCount = count($this->emptyRequiredFolderNames);
        $actionUrl = route('my-tasks.index', ['project_id' => $this->project->id]);

        $mail = (new MailMessage)
            ->subject("[BestQ DMS] Pengingat Kelengkapan Dokumen ISO - {$this->department->code}")
            ->greeting("Halo {$notifiable->name},")
            ->line("{$this->sender->name} mengirimkan pengingat kelengkapan dokumen untuk unit {$this->department->name} ({$this->department->code}) pada proyek {$this->project->project_name}.");

        if ($this->revisionDocsCount > 0) {
            $mail->line("Dokumen yang perlu segera direvisi: {$this->revisionDocsCount} dokumen.");
        }

        if ($emptyCount > 0) {
            $previewNames = array_slice($this->emptyRequiredFolderNames, 0, 5);
            $listText = implode(', ', $previewNames);
            if ($emptyCount > 5) {
                $listText .= ', dan ' . ($emptyCount - 5) . ' folder lainnya';
            }
            $mail->line("Folder wajib yang belum diisi ({$emptyCount} folder): {$listText}.");
        }

        if (filled($this->customNote)) {
            $mail->line("Pesan Tambahan: \"{$this->customNote}\"");
        }

        return $mail
            ->action('Buka Daftar Tugas Saya', $actionUrl)
            ->line('Mohon segera melengkapi dokumen yang diperlukan agar proses pendampingan ISO berjalan sesuai jadwal.')
            ->salutation('Salam, Tim BestQ ISO DMS');
    }

    /**
     * Get the array representation of the notification stored in the database.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $emptyCount = count($this->emptyRequiredFolderNames);
        $parts = [];
        if ($this->revisionDocsCount > 0) {
            $parts[] = "{$this->revisionDocsCount} dokumen perlu revisi";
        }
        if ($emptyCount > 0) {
            $parts[] = "{$emptyCount} folder wajib belum diisi";
        }
        $summaryText = ! empty($parts)
            ? implode(' dan ', $parts)
            : 'Mohon periksa kelengkapan berkas unit Anda';

        $message = filled($this->customNote)
            ? "{$this->sender->name}: {$this->customNote} ({$summaryText})."
            : "{$this->sender->name} mengingatkan: {$summaryText} pada {$this->project->project_name}.";

        return [
            'category' => 'department_reminder',
            'badge_tone' => 'amber',
            'badge_label' => 'Pengingat',
            'title' => "Pengingat Dokumen ISO ({$this->department->code})",
            'message' => $message,
            'action_url' => route('my-tasks.index', ['project_id' => $this->project->id]),
            'project_name' => $this->project->project_name,
            'department_name' => $this->department->name,
            'actor_name' => $this->sender->name,
        ];
    }
}
