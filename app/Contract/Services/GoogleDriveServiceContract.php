<?php

namespace App\Contract\Services;

use App\Models\IsoProjectDepartmentFolder;
use App\Models\ProjectGoogleDriveConnection;
use Illuminate\Http\UploadedFile;

interface GoogleDriveServiceContract
{
    /**
     * Determine whether Google Drive OAuth credentials are configured.
     */
    public function isConfigured(): bool;

    /**
     * Build the Google OAuth 2.0 authorization URL.
     */
    public function buildAuthorizationUrl(string $state, ?string $redirectUri = null): string;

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
    public function exchangeAuthorizationCode(string $code, ?string $redirectUri = null): array;

    /**
     * Retrieve a valid access token, refreshing automatically when expired.
     */
    public function getValidAccessToken(ProjectGoogleDriveConnection $connection): string;

    /**
     * Find an existing folder under the given parent or create it idempotently.
     *
     * @return array{id: string, web_view_link: string}
     */
    public function findOrCreateFolder(
        ProjectGoogleDriveConnection $connection,
        string $folderName,
        ?string $parentFolderId = null,
    ): array;

    /**
     * Ensure the Google Drive folder hierarchy exists for a department folder assignment.
     *
     * @return array{id: string, web_view_link: string}
     */
    public function ensureDepartmentFolder(IsoProjectDepartmentFolder $assignment): array;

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
    ): array;
}
