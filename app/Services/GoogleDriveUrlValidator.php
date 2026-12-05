<?php

namespace App\Services;

use InvalidArgumentException;

class GoogleDriveUrlValidator
{
    /**
     * Allowed Google Drive and Google Docs hosts.
     *
     * @var list<string>
     */
    protected const ALLOWED_HOSTS = [
        'drive.google.com',
        'docs.google.com',
    ];

    /**
     * Validate whether the URL is a syntactically valid and allowed Google Drive / Docs URL.
     */
    public function isValid(string $url): bool
    {
        $parsed = parse_url(trim($url));

        if (! is_array($parsed)) {
            return false;
        }

        // Scheme must be strictly HTTPS
        if (! isset($parsed['scheme']) || strtolower($parsed['scheme']) !== 'https') {
            return false;
        }

        // Host must be present and exist in allowed list
        if (! isset($parsed['host'])) {
            return false;
        }

        $host = strtolower($parsed['host']);
        if (! in_array($host, self::ALLOWED_HOSTS, true)) {
            return false;
        }

        // Must not contain user credentials (SSRF / credential leakage protection)
        if (isset($parsed['user']) || isset($parsed['pass'])) {
            return false;
        }

        // Must contain a path
        if (empty($parsed['path'])) {
            return false;
        }

        return true;
    }

    /**
     * Extract Google Drive file/document ID from recognized URL patterns.
     */
    public function extractFileId(string $url): ?string
    {
        if (! $this->isValid($url)) {
            return null;
        }

        $trimmed = trim($url);

        // Standard /d/{fileId}/ pattern (Docs, Sheets, Slides, Drive Files)
        // e.g. drive.google.com/file/d/FILE_ID/view
        // e.g. docs.google.com/document/d/FILE_ID/edit
        // e.g. docs.google.com/spreadsheets/d/FILE_ID/edit
        if (preg_match('#/(?:file|document|spreadsheets|presentation)/d/([a-zA-Z0-9_-]+)#', $trimmed, $matches)) {
            return $matches[1];
        }

        // Folder pattern: drive.google.com/drive/folders/{folderId}
        if (preg_match('#/drive/folders/([a-zA-Z0-9_-]+)#', $trimmed, $matches)) {
            return $matches[1];
        }

        // Query parameter pattern: ?id={fileId}
        // e.g. drive.google.com/open?id=FILE_ID
        // e.g. drive.google.com/uc?id=FILE_ID
        $query = parse_url($trimmed, PHP_URL_QUERY);
        if ($query) {
            parse_str($query, $queryParams);
            if (! empty($queryParams['id']) && is_string($queryParams['id'])) {
                if (preg_match('/^[a-zA-Z0-9_-]+$/', $queryParams['id'])) {
                    return $queryParams['id'];
                }
            }
        }

        return null;
    }

    /**
     * Normalize URL by trimming whitespace.
     * Throws InvalidArgumentException if URL is invalid.
     *
     * @throws InvalidArgumentException
     */
    public function normalize(string $url): string
    {
        $trimmed = trim($url);

        if (! $this->isValid($trimmed)) {
            throw new InvalidArgumentException('Tautan harus berupa URL Google Drive atau Google Docs yang valid dan menggunakan HTTPS.');
        }

        return $trimmed;
    }
}
