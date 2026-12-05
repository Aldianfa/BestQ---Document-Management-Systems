<?php

namespace App\Services;

use App\Contract\Services\GoogleDriveServiceContract;
use App\Models\IsoProjectDepartmentFolder;
use App\Models\ProjectGoogleDriveConnection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleDriveService implements GoogleDriveServiceContract
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://www.googleapis.com/oauth2/v2/userinfo';

    private const DRIVE_FILES_URL = 'https://www.googleapis.com/drive/v3/files';

    private const DRIVE_UPLOAD_URL = 'https://www.googleapis.com/upload/drive/v3/files';

    /**
     * Determine whether Google Drive OAuth credentials are configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.google_drive.client_id'))
            && filled(config('services.google_drive.client_secret'));
    }

    /**
     * Build the Google OAuth 2.0 authorization URL.
     */
    public function buildAuthorizationUrl(string $state, ?string $redirectUri = null): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Google Drive (Client ID / Client Secret) belum diisi pada .env.');
        }

        $scopes = config('services.google_drive.scopes', [
            'https://www.googleapis.com/auth/drive.file',
            'https://www.googleapis.com/auth/userinfo.email',
        ]);

        $params = [
            'client_id' => config('services.google_drive.client_id'),
            'redirect_uri' => $this->resolveRedirectUri($redirectUri),
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ];

        return self::AUTH_URL . '?' . http_build_query($params);
    }

    /**
     * Exchange an OAuth authorization code for tokens and Google account email.
     *
     * @return array{
     *     access_token: string,
     *     refresh_token: ?string,
     *     expires_in: int,
     *     google_email: string
     * }
     */
    public function exchangeAuthorizationCode(string $code, ?string $redirectUri = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Konfigurasi Google Drive (Client ID / Client Secret) belum diisi pada .env.');
        }

        $tokenResponse = Http::asForm()
            ->timeout(20)
            ->post(self::TOKEN_URL, [
                'code' => $code,
                'client_id' => config('services.google_drive.client_id'),
                'client_secret' => config('services.google_drive.client_secret'),
                'redirect_uri' => $this->resolveRedirectUri($redirectUri),
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenResponse->successful()) {
            $errorDetail = $tokenResponse->json('error_description') ?? $tokenResponse->json('error') ?? $tokenResponse->body();
            throw new RuntimeException('Gagal menukar kode otorisasi Google Drive: ' . $errorDetail);
        }

        $accessToken = (string) $tokenResponse->json('access_token');
        if ($accessToken === '') {
            throw new RuntimeException('Google tidak mengembalikan access token yang valid.');
        }

        $userInfoResponse = Http::withToken($accessToken)
            ->timeout(15)
            ->get(self::USERINFO_URL);

        if (! $userInfoResponse->successful() || blank($userInfoResponse->json('email'))) {
            throw new RuntimeException('Gagal membaca alamat email akun Google yang terhubung.');
        }

        return [
            'access_token' => $accessToken,
            'refresh_token' => $tokenResponse->json('refresh_token') ? (string) $tokenResponse->json('refresh_token') : null,
            'expires_in' => (int) ($tokenResponse->json('expires_in') ?? 3600),
            'google_email' => (string) $userInfoResponse->json('email'),
        ];
    }

    /**
     * Retrieve a valid access token, refreshing automatically when expired.
     */
    public function getValidAccessToken(ProjectGoogleDriveConnection $connection): string
    {
        if (! $connection->isTokenExpired() && filled($connection->access_token)) {
            return (string) $connection->access_token;
        }

        if (blank($connection->refresh_token)) {
            throw new RuntimeException('Sesi Google Drive proyek telah berakhir. Silakan hubungkan ulang Google Drive pada halaman proyek.');
        }

        $response = Http::asForm()
            ->timeout(20)
            ->post(self::TOKEN_URL, [
                'client_id' => config('services.google_drive.client_id'),
                'client_secret' => config('services.google_drive.client_secret'),
                'refresh_token' => $connection->refresh_token,
                'grant_type' => 'refresh_token',
            ]);

        if (! $response->successful() || blank($response->json('access_token'))) {
            $errorDetail = $response->json('error_description') ?? $response->json('error') ?? 'Token dicabut atau kedaluwarsa.';
            throw new RuntimeException('Gagal memperbarui sesi Google Drive proyek (' . $errorDetail . '). Silakan hubungkan ulang Google Drive proyek.');
        }

        $newToken = (string) $response->json('access_token');
        $expiresIn = (int) ($response->json('expires_in') ?? 3600);

        $connection->update([
            'access_token' => $newToken,
            'token_expires_at' => now()->addSeconds($expiresIn),
        ]);

        return $newToken;
    }

    /**
     * Find an existing folder under the given parent or create it idempotently.
     *
     * @return array{id: string, web_view_link: string}
     */
    public function findOrCreateFolder(
        ProjectGoogleDriveConnection $connection,
        string $folderName,
        ?string $parentFolderId = null,
    ): array {
        $accessToken = $this->getValidAccessToken($connection);
        $cleanName = $this->sanitizeDriveName($folderName);
        $escapedName = str_replace(['\\', "'"], ['\\\\', "\\'"], $cleanName);

        $parentClause = $parentFolderId !== null
            ? "'{$parentFolderId}' in parents"
            : "'root' in parents";

        $query = "name = '{$escapedName}' and mimeType = 'application/vnd.google-apps.folder' and trashed = false and {$parentClause}";

        $searchResponse = Http::withToken($accessToken)
            ->timeout(20)
            ->get(self::DRIVE_FILES_URL, [
                'q' => $query,
                'fields' => 'files(id,name,webViewLink)',
                'pageSize' => 1,
            ]);

        if ($searchResponse->successful()) {
            $existing = $searchResponse->json('files.0');
            if (is_array($existing) && ! empty($existing['id'])) {
                $folderId = (string) $existing['id'];

                return [
                    'id' => $folderId,
                    'web_view_link' => (string) ($existing['webViewLink'] ?? "https://drive.google.com/drive/folders/{$folderId}"),
                ];
            }
        }

        $metadata = [
            'name' => $cleanName,
            'mimeType' => 'application/vnd.google-apps.folder',
        ];

        if ($parentFolderId !== null) {
            $metadata['parents'] = [$parentFolderId];
        }

        $createResponse = Http::withToken($accessToken)
            ->timeout(20)
            ->post(self::DRIVE_FILES_URL . '?fields=id,name,webViewLink', $metadata);

        if (! $createResponse->successful() || blank($createResponse->json('id'))) {
            $errorMessage = $createResponse->json('error.message') ?? $createResponse->body();
            throw new RuntimeException('Gagal membuat folder di Google Drive: ' . $errorMessage);
        }

        $folderId = (string) $createResponse->json('id');

        return [
            'id' => $folderId,
            'web_view_link' => (string) ($createResponse->json('webViewLink') ?? "https://drive.google.com/drive/folders/{$folderId}"),
        ];
    }

    /**
     * Ensure the Google Drive folder hierarchy exists for a department folder assignment.
     *
     * @return array{id: string, web_view_link: string}
     */
    public function ensureDepartmentFolder(IsoProjectDepartmentFolder $assignment): array
    {
        $assignment->loadMissing([
            'projectFolder.isoProject.googleDriveConnection',
            'department',
        ]);

        $projectFolder = $assignment->projectFolder;
        $project = $projectFolder?->isoProject;
        $department = $assignment->department;
        $connection = $project?->googleDriveConnection;

        if (! $project || ! $projectFolder || ! $department) {
            throw new RuntimeException('Data proyek, folder, atau departemen tidak lengkap.');
        }

        if (! $connection) {
            throw new RuntimeException('Proyek ini belum terhubung dengan Google Drive. Silakan hubungi Admin Organisasi atau Konsultan untuk menghubungkan Google Drive proyek terlebih dahulu.');
        }

        if (filled($assignment->drive_folder_id)) {
            $folderId = (string) $assignment->drive_folder_id;

            return [
                'id' => $folderId,
                'web_view_link' => (string) ($assignment->drive_folder_url ?? "https://drive.google.com/drive/folders/{$folderId}"),
            ];
        }

        $rootFolderId = $connection->root_folder_id;
        if (blank($rootFolderId)) {
            $rootFolder = $this->findOrCreateFolder($connection, "BestQ DMS - {$project->project_name}");
            $connection->update([
                'root_folder_id' => $rootFolder['id'],
                'root_folder_url' => $rootFolder['web_view_link'],
            ]);
            $rootFolderId = $rootFolder['id'];
        }

        $departmentFolderName = trim("{$department->code} - {$department->name}");
        $departmentFolder = $this->findOrCreateFolder($connection, $departmentFolderName, $rootFolderId);

        $clauseFolder = $this->findOrCreateFolder($connection, $projectFolder->folder_name, $departmentFolder['id']);

        $assignment->update([
            'drive_folder_id' => $clauseFolder['id'],
            'drive_folder_url' => $clauseFolder['web_view_link'],
        ]);

        return $clauseFolder;
    }

    /**
     * Upload a file to Google Drive inside the target folder and set link-viewer permission.
     *
     * @return array{
     *     file_id: string,
     *     web_view_link: string,
     *     original_filename: string,
     *     mime_type: string,
     *     file_size: int
     * }
     */
    public function uploadFile(
        ProjectGoogleDriveConnection $connection,
        UploadedFile $file,
        string $parentFolderId,
        ?string $displayName = null,
    ): array {
        $accessToken = $this->getValidAccessToken($connection);

        $originalFilename = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $mimeType = $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream');
        $fileSize = (int) ($file->getSize() ?: 0);

        $targetName = $this->buildDriveFileName($displayName, $originalFilename, $extension);
        $fileContents = file_get_contents($file->getRealPath());

        if ($fileContents === false) {
            throw new RuntimeException('Gagal membaca file yang diunggah.');
        }

        $boundary = 'bestq_dms_' . Str::random(24);
        $metadataJson = json_encode([
            'name' => $targetName,
            'parents' => [$parentFolderId],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $multipartBody = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . "{$metadataJson}\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$mimeType}\r\n\r\n"
            . "{$fileContents}\r\n"
            . "--{$boundary}--";

        $uploadResponse = Http::withToken($accessToken)
            ->timeout(60)
            ->withBody($multipartBody, "multipart/related; boundary={$boundary}")
            ->post(self::DRIVE_UPLOAD_URL . '?uploadType=multipart&fields=id,name,webViewLink,mimeType,size');

        if (! $uploadResponse->successful() || blank($uploadResponse->json('id'))) {
            $errorMessage = $uploadResponse->json('error.message') ?? $uploadResponse->body();
            throw new RuntimeException('Gagal mengunggah file ke Google Drive: ' . $errorMessage);
        }

        $fileId = (string) $uploadResponse->json('id');
        $webViewLink = (string) ($uploadResponse->json('webViewLink') ?? "https://drive.google.com/file/d/{$fileId}/view");

        $this->setAnyoneViewerPermission($accessToken, $fileId);

        return [
            'file_id' => $fileId,
            'web_view_link' => $webViewLink,
            'original_filename' => $originalFilename,
            'mime_type' => (string) ($uploadResponse->json('mimeType') ?? $mimeType),
            'file_size' => (int) ($uploadResponse->json('size') ?? $fileSize),
        ];
    }

    /**
     * Grant read-only link permission so embedded document preview works for reviewers.
     */
    protected function setAnyoneViewerPermission(string $accessToken, string $fileId): void
    {
        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->post(self::DRIVE_FILES_URL . "/{$fileId}/permissions", [
                'role' => 'reader',
                'type' => 'anyone',
            ]);

        if (! $response->successful()) {
            Log::warning('Failed to set anyone-viewer permission on Google Drive file.', [
                'file_id' => $fileId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }
    }

    /**
     * Resolve the OAuth redirect URI from explicit argument, config, or named route.
     */
    protected function resolveRedirectUri(?string $redirectUri = null): string
    {
        if (filled($redirectUri)) {
            return (string) $redirectUri;
        }

        $configured = config('services.google_drive.redirect_uri');
        if (filled($configured)) {
            return (string) $configured;
        }

        return route('google-drive.callback');
    }

    /**
     * Sanitize folder or file names for Google Drive.
     */
    protected function sanitizeDriveName(string $name): string
    {
        $sanitized = trim(preg_replace('/[\r\n\t]+/', ' ', $name) ?? '');

        return $sanitized !== '' ? $sanitized : 'Untitled';
    }

    /**
     * Build a clean filename for Drive while preserving the original file extension.
     */
    protected function buildDriveFileName(?string $displayName, string $originalFilename, string $extension): string
    {
        $base = filled($displayName) ? $this->sanitizeDriveName((string) $displayName) : $this->sanitizeDriveName($originalFilename);
        $base = str_replace(['/', '\\'], '-', $base);

        if ($extension !== '' && ! str_ends_with(strtolower($base), '.' . strtolower($extension))) {
            return "{$base}.{$extension}";
        }

        return $base;
    }
}
