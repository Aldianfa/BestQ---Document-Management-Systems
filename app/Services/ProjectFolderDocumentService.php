<?php

namespace App\Services;

use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderDocumentRepositoryContract;
use App\Contract\Services\GoogleDriveServiceContract;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\IsoProjectFolderDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

class ProjectFolderDocumentService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected IsoProjectDepartmentFolderRepositoryContract $departmentFolderRepository,
        protected IsoProjectFolderDocumentRepositoryContract $documentRepository,
        protected GoogleDriveUrlValidator $urlValidator,
        protected ActivityLogService $activityLogService,
        protected GoogleDriveServiceContract $googleDriveService,
        protected NotificationDispatchService $notificationService,
    ) {
    }

    /**
     * Upload a physical document directly to the project's connected Google Drive
     * and register the document record under the department folder assignment.
     *
     * @param array{
     *     document_name?: string|null,
     *     description?: string|null
     * } $data
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function uploadDocument(
        int $departmentFolderId,
        UploadedFile $file,
        array $data = [],
        ?int $userId = null,
    ): IsoProjectFolderDocument {
        $departmentFolder = $this->departmentFolderRepository->find($departmentFolderId);
        if (! $departmentFolder) {
            throw new InvalidArgumentException('Penugasan folder departemen tidak ditemukan.');
        }

        $documentName = trim((string) ($data['document_name'] ?? ''));
        if ($documentName === '') {
            $documentName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        }

        if ($documentName === '') {
            throw new InvalidArgumentException('Nama dokumen wajib diisi.');
        }

        $targetFolder = $this->googleDriveService->ensureDepartmentFolder($departmentFolder);
        $departmentFolder->loadMissing('projectFolder.isoProject.googleDriveConnection');
        $connection = $departmentFolder->projectFolder?->isoProject?->googleDriveConnection;

        if (! $connection) {
            throw new RuntimeException('Proyek ini belum terhubung dengan Google Drive.');
        }

        $uploaded = $this->googleDriveService->uploadFile(
            connection: $connection,
            file: $file,
            parentFolderId: $targetFolder['id'],
            displayName: $documentName,
        );

        $created = $this->documentRepository->create([
            'iso_project_department_folder_id' => $departmentFolderId,
            'document_name' => $documentName,
            'drive_url' => $uploaded['web_view_link'],
            'drive_file_id' => $uploaded['file_id'],
            'original_filename' => $uploaded['original_filename'],
            'mime_type' => $uploaded['mime_type'],
            'file_size' => $uploaded['file_size'],
            'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null,
            'created_by' => $userId,
        ]);

        $inheritedClauseCodes = $this->attachDefaultFolderClauses($departmentFolder, $created);

        $user = $userId ? User::find($userId) : null;
        $this->activityLogService->logDocumentAction(
            action: 'document_submitted',
            document: $created,
            user: $user,
            description: ($user ? "{$user->name} mengunggah" : 'Unggahan') . " dokumen '{$created->document_name}' ke Google Drive",
            metadata: [
                'upload_method' => 'google_drive_upload',
                'original_filename' => $uploaded['original_filename'],
                'file_size' => $uploaded['file_size'],
                'drive_file_id' => $uploaded['file_id'],
                'inherited_clauses' => $inheritedClauseCodes,
            ],
        );

        $this->notificationService->notifyDocumentSubmitted($created, $user, false);

        return $created;
    }

    /**
     * Register a new Google Drive document reference under a department folder assignment.
     *
     * @param array{
     *     document_name: string,
     *     drive_url: string,
     *     description?: string|null
     * } $data
     *
     * @throws InvalidArgumentException
     */
    public function addDocument(int $departmentFolderId, array $data, ?int $userId = null): IsoProjectFolderDocument
    {
        $departmentFolder = $this->departmentFolderRepository->find($departmentFolderId);
        if (! $departmentFolder) {
            throw new InvalidArgumentException('Penugasan folder departemen tidak ditemukan.');
        }

        $documentName = trim($data['document_name'] ?? '');
        if ($documentName === '') {
            throw new InvalidArgumentException('Nama dokumen wajib diisi.');
        }

        $rawUrl = $data['drive_url'] ?? '';
        $normalizedUrl = $this->urlValidator->normalize($rawUrl);
        $extractedFileId = $this->urlValidator->extractFileId($normalizedUrl);

        $created = $this->documentRepository->create([
            'iso_project_department_folder_id' => $departmentFolderId,
            'document_name' => $documentName,
            'drive_url' => $normalizedUrl,
            'drive_file_id' => $extractedFileId,
            'description' => isset($data['description']) ? trim((string) $data['description']) : null,
            'created_by' => $userId,
        ]);

        $inheritedClauseCodes = $this->attachDefaultFolderClauses($departmentFolder, $created);

        $user = $userId ? User::find($userId) : null;
        $this->activityLogService->logDocumentAction(
            action: 'document_submitted',
            document: $created,
            user: $user,
            description: ($user ? "{$user->name} mendaftarkan" : 'Pendaftaran') . " dokumen '{$created->document_name}'",
            metadata: [
                'inherited_clauses' => $inheritedClauseCodes,
            ],
        );

        $this->notificationService->notifyDocumentSubmitted($created, $user, false);

        return $created;
    }

    /**
     * Update an existing document metadata, Google Drive link, or upload a new replacement file.
     *
     * @param array{
     *     document_name?: string,
     *     drive_url?: string|null,
     *     description?: string|null
     * } $data
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function updateDocument(
        int $documentId,
        array $data,
        ?int $userId = null,
        ?UploadedFile $replacementFile = null,
    ): bool {
        $document = $this->documentRepository->find($documentId);
        if (! $document) {
            throw new InvalidArgumentException('Referensi dokumen tidak ditemukan.');
        }

        $payload = [];

        if (array_key_exists('document_name', $data)) {
            $name = trim((string) $data['document_name']);
            if ($name === '') {
                throw new InvalidArgumentException('Nama dokumen tidak boleh kosong.');
            }
            $payload['document_name'] = $name;
        }

        if ($replacementFile !== null) {
            $departmentFolder = $document->departmentFolder;
            if (! $departmentFolder) {
                throw new InvalidArgumentException('Penugasan folder departemen tidak ditemukan.');
            }

            $targetFolder = $this->googleDriveService->ensureDepartmentFolder($departmentFolder);
            $departmentFolder->loadMissing('projectFolder.isoProject.googleDriveConnection');
            $connection = $departmentFolder->projectFolder?->isoProject?->googleDriveConnection;

            if (! $connection) {
                throw new RuntimeException('Proyek ini belum terhubung dengan Google Drive.');
            }

            $displayName = $payload['document_name'] ?? $document->document_name;
            $uploaded = $this->googleDriveService->uploadFile(
                connection: $connection,
                file: $replacementFile,
                parentFolderId: $targetFolder['id'],
                displayName: $displayName,
            );

            $payload['drive_url'] = $uploaded['web_view_link'];
            $payload['drive_file_id'] = $uploaded['file_id'];
            $payload['original_filename'] = $uploaded['original_filename'];
            $payload['mime_type'] = $uploaded['mime_type'];
            $payload['file_size'] = $uploaded['file_size'];
        } elseif (array_key_exists('drive_url', $data) && filled($data['drive_url'])) {
            $normalizedUrl = $this->urlValidator->normalize((string) $data['drive_url']);
            $payload['drive_url'] = $normalizedUrl;
            $payload['drive_file_id'] = $this->urlValidator->extractFileId($normalizedUrl);
        }

        if (array_key_exists('description', $data)) {
            $payload['description'] = $data['description'] !== null ? trim((string) $data['description']) : null;
        }

        if (empty($payload)) {
            return true;
        }

        $updated = $this->documentRepository->update($documentId, $payload);
        if ($updated) {
            $user = $userId ? User::find($userId) : null;
            $this->activityLogService->logDocumentAction(
                action: 'document_updated',
                document: $document->fresh(),
                user: $user,
                description: ($user ? "{$user->name} memperbarui" : 'Pembaruan') . " dokumen '{$document->document_name}'",
                metadata: ['changes' => array_keys($payload)],
            );
        }

        return $updated;
    }

    /**
     * Remove a document reference from ISO DMS.
     * Note: This strictly soft-deletes the ISO DMS reference record only;
     * the physical Google Drive file is NEVER modified or deleted.
     *
     * @throws InvalidArgumentException
     */
    public function deleteDocument(int $documentId, ?int $userId = null): bool
    {
        $document = $this->documentRepository->find($documentId);
        if (! $document) {
            throw new InvalidArgumentException('Referensi dokumen tidak ditemukan.');
        }

        $user = $userId ? User::find($userId) : null;
        $this->activityLogService->logDocumentAction(
            action: 'document_deleted',
            document: $document,
            user: $user,
            description: ($user ? "{$user->name} menghapus referensi" : 'Penghapusan referensi') . " dokumen '{$document->document_name}'",
        );

        return $this->documentRepository->delete($documentId);
    }

    /**
     * Automatically inherit default ISO clauses from the folder's standard template.
     *
     * @return list<string>
     */
    private function attachDefaultFolderClauses(
        IsoProjectDepartmentFolder $departmentFolder,
        IsoProjectFolderDocument $document,
    ): array {
        $departmentFolder->loadMissing('projectFolder.isoStandardFolder.clauses');
        $defaultClauses = $departmentFolder->projectFolder?->isoStandardFolder?->clauses;

        if (! $defaultClauses || $defaultClauses->isEmpty()) {
            return [];
        }

        $document->clauses()->sync($defaultClauses->pluck('id')->all());

        return $defaultClauses->pluck('clause_code')->values()->all();
    }
}
