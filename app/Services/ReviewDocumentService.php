<?php

namespace App\Services;

use App\Contract\Repositories\IsoProjectFolderDocumentRepositoryContract;
use App\Contract\Services\GoogleDriveServiceContract;
use App\Enums\DocumentReviewStatus;
use App\Models\IsoProjectFolderDocument;
use App\Models\IsoStandardClause;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

class ReviewDocumentService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected IsoProjectFolderDocumentRepositoryContract $documentRepository,
        protected ActivityLogService $activityLogService,
        protected GoogleDriveServiceContract $googleDriveService,
        protected NotificationDispatchService $notificationService,
    ) {
    }

    /**
     * Review and set status (Approved or NeedsRevision) for a document,
     * optionally syncing ISO clause mappings when controlled by Consultant/Admin.
     *
     * @param list<int>|null $clauseIds
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     */
    public function review(
        IsoProjectFolderDocument $document,
        User $reviewer,
        DocumentReviewStatus $status,
        ?string $notes = null,
        ?array $clauseIds = null,
    ): IsoProjectFolderDocument {
        // Enforce permissions: Consultant Admin or Organization Admin of the same org
        $project = $document->departmentFolder?->projectFolder?->isoProject;
        if (! $reviewer->isConsultantAdmin()) {
            if (! $reviewer->isOrganizationAdmin() || $reviewer->organization_id !== $project?->organization_id) {
                throw new AuthorizationException('Anda tidak memiliki wewenang untuk meninjau berkas dokumen ini.');
            }
        }

        if ($status === DocumentReviewStatus::Pending) {
            throw new InvalidArgumentException('Status penilaian harus berupa Disetujui atau Perlu Revisi.');
        }

        $notes = $notes !== null ? trim($notes) : null;
        if ($status === DocumentReviewStatus::NeedsRevision && empty($notes)) {
            throw new InvalidArgumentException('Catatan revisi wajib diisi jika meminta perbaikan berkas.');
        }

        $mappedClauseCodes = null;
        if ($clauseIds !== null) {
            $normalizedIds = array_values(array_unique(array_map('intval', $clauseIds)));
            $validClauses = IsoStandardClause::query()
                ->where('iso_standard_id', $project?->iso_standard_id)
                ->whereIn('id', $normalizedIds)
                ->orderBy('sort_order')
                ->orderBy('clause_code')
                ->get();

            if (count($normalizedIds) !== $validClauses->count()) {
                throw new InvalidArgumentException('Terdapat klausul ISO yang tidak sesuai dengan standar proyek ini.');
            }

            $document->clauses()->sync($validClauses->pluck('id')->all());
            $mappedClauseCodes = $validClauses->pluck('clause_code')->values()->all();
        }

        $document->update([
            'status' => $status,
            'review_notes' => $notes,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ]);

        $action = $status === DocumentReviewStatus::Approved ? 'document_approved' : 'document_needs_revision';
        $statusLabel = $status->label();
        $desc = "{$reviewer->name} ({$reviewer->role->label()}) menetapkan status '{$statusLabel}' pada dokumen '{$document->document_name}'";

        $logMetadata = [
            'status' => $status->value,
            'status_label' => $statusLabel,
            'review_notes' => $notes,
        ];
        if ($mappedClauseCodes !== null) {
            $logMetadata['clauses'] = $mappedClauseCodes;
        }

        $this->activityLogService->logDocumentAction(
            action: $action,
            document: $document,
            user: $reviewer,
            description: $desc,
            metadata: $logMetadata,
        );

        $updatedDocument = $document->fresh(['clauses']);
        $this->notificationService->notifyDocumentReviewed($updatedDocument, $reviewer);

        return $updatedDocument;
    }

    /**
     * Resubmit a document that was marked as needing revision, optionally uploading a new revised file.
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function resubmit(
        IsoProjectFolderDocument $document,
        User $user,
        ?string $notes = null,
        ?UploadedFile $file = null,
    ): IsoProjectFolderDocument {
        $deptFolder = $document->departmentFolder;

        // Enforce PIC or admin ownership
        if ($user->isDepartmentPic() && $user->department_id !== $deptFolder?->department_id) {
            throw new AuthorizationException('Anda hanya dapat mengajukan ulang berkas pada departemen Anda sendiri.');
        }

        $notes = $notes !== null ? trim($notes) : null;
        $previousFileId = $document->drive_file_id;
        $previousReviewNotes = $document->review_notes;

        $updatePayload = [
            'status' => DocumentReviewStatus::Pending,
            'resubmitted_at' => now(),
        ];

        $logMetadata = [
            'resubmit_notes' => $notes,
            'previous_review_notes' => $previousReviewNotes,
        ];

        if ($file !== null) {
            if (! $deptFolder) {
                throw new InvalidArgumentException('Penugasan folder departemen tidak ditemukan.');
            }

            $targetFolder = $this->googleDriveService->ensureDepartmentFolder($deptFolder);
            $deptFolder->loadMissing('projectFolder.isoProject.googleDriveConnection');
            $connection = $deptFolder->projectFolder?->isoProject?->googleDriveConnection;

            if (! $connection) {
                throw new RuntimeException('Proyek ini belum terhubung dengan Google Drive.');
            }

            $uploaded = $this->googleDriveService->uploadFile(
                connection: $connection,
                file: $file,
                parentFolderId: $targetFolder['id'],
                displayName: $document->document_name,
            );

            $updatePayload['drive_url'] = $uploaded['web_view_link'];
            $updatePayload['drive_file_id'] = $uploaded['file_id'];
            $updatePayload['original_filename'] = $uploaded['original_filename'];
            $updatePayload['mime_type'] = $uploaded['mime_type'];
            $updatePayload['file_size'] = $uploaded['file_size'];

            $logMetadata['previous_drive_file_id'] = $previousFileId;
            $logMetadata['new_drive_file_id'] = $uploaded['file_id'];
            $logMetadata['original_filename'] = $uploaded['original_filename'];
        }

        $document->update($updatePayload);

        $desc = $file !== null
            ? "{$user->name} mengunggah berkas revisi baru dan mengajukan ulang '{$document->document_name}' untuk ditinjau kembali"
            : "{$user->name} mengajukan ulang berkas '{$document->document_name}' untuk ditinjau kembali";

        $this->activityLogService->logDocumentAction(
            action: 'document_resubmitted',
            document: $document->fresh(),
            user: $user,
            description: $desc,
            metadata: $logMetadata,
        );

        $updatedDocument = $document->fresh();
        $this->notificationService->notifyDocumentSubmitted($updatedDocument, $user, true, $notes);

        return $updatedDocument;
    }
}
