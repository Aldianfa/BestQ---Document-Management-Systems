<?php

namespace App\Http\Controllers;

use App\Contract\Services\GoogleDriveServiceContract;
use App\Models\IsoProject;
use App\Models\ProjectGoogleDriveConnection;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Throwable;

class ProjectGoogleDriveController extends Controller
{
    private const SESSION_STATE_KEY = 'google_drive_oauth_state';

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected GoogleDriveServiceContract $googleDriveService,
        protected ActivityLogService $activityLogService,
    ) {
    }

    /**
     * Redirect an authorized admin to Google OAuth 2.0 consent screen for a project.
     */
    public function connect(Request $request, IsoProject $project): RedirectResponse
    {
        Gate::authorize('manageGoogleDrive', $project);

        if (! $this->googleDriveService->isConfigured()) {
            return redirect()->route('projects.show', $project->id)
                ->withErrors(['google_drive' => 'Kredensial Google Drive (GOOGLE_DRIVE_CLIENT_ID dan GOOGLE_DRIVE_CLIENT_SECRET) belum diisi di file .env.']);
        }

        $nonce = Str::random(40);
        $request->session()->put(self::SESSION_STATE_KEY, [
            'nonce' => $nonce,
            'project_id' => $project->id,
        ]);

        $authUrl = $this->googleDriveService->buildAuthorizationUrl($nonce);

        return redirect()->away($authUrl);
    }

    /**
     * Handle Google OAuth 2.0 callback, store encrypted tokens, and create the project root folder.
     */
    public function callback(Request $request): RedirectResponse
    {
        $sessionState = $request->session()->pull(self::SESSION_STATE_KEY);
        $projectId = is_array($sessionState) ? ($sessionState['project_id'] ?? null) : null;
        $expectedNonce = is_array($sessionState) ? ($sessionState['nonce'] ?? null) : null;

        if (! $projectId || ! $expectedNonce || ! hash_equals((string) $expectedNonce, (string) $request->query('state'))) {
            return redirect()->route('projects.index')
                ->withErrors(['google_drive' => 'Sesi otorisasi Google Drive tidak valid atau sudah kedaluwarsa. Silakan ulangi proses koneksi.']);
        }

        $project = IsoProject::find($projectId);
        if (! $project) {
            return redirect()->route('projects.index')
                ->withErrors(['google_drive' => 'Proyek ISO tidak ditemukan.']);
        }

        Gate::authorize('manageGoogleDrive', $project);

        if ($request->filled('error')) {
            return redirect()->route('projects.show', $project->id)
                ->withErrors(['google_drive' => 'Koneksi Google Drive dibatalkan oleh pengguna (' . $request->query('error') . ').']);
        }

        $code = (string) $request->query('code');
        if ($code === '') {
            return redirect()->route('projects.show', $project->id)
                ->withErrors(['google_drive' => 'Kode otorisasi Google Drive tidak diterima.']);
        }

        try {
            $tokenData = $this->googleDriveService->exchangeAuthorizationCode($code);

            $existingConnection = $project->googleDriveConnection;
            $refreshToken = $tokenData['refresh_token'] ?? $existingConnection?->refresh_token;

            if (blank($refreshToken)) {
                return redirect()->route('projects.show', $project->id)
                    ->withErrors(['google_drive' => 'Google tidak mengembalikan refresh token. Silakan cabut akses aplikasi di akun Google Anda lalu hubungkan ulang.']);
            }

            $connection = ProjectGoogleDriveConnection::updateOrCreate(
                ['iso_project_id' => $project->id],
                [
                    'connected_by' => Auth::id(),
                    'google_email' => $tokenData['google_email'],
                    'access_token' => $tokenData['access_token'],
                    'refresh_token' => $refreshToken,
                    'token_expires_at' => now()->addSeconds($tokenData['expires_in']),
                ]
            );

            $isDifferentAccount = $existingConnection && $existingConnection->google_email !== $tokenData['google_email'];
            if (blank($connection->root_folder_id) || $isDifferentAccount) {
                $rootFolder = $this->googleDriveService->findOrCreateFolder(
                    $connection,
                    "BestQ DMS - {$project->project_name}"
                );

                $connection->update([
                    'root_folder_id' => $rootFolder['id'],
                    'root_folder_url' => $rootFolder['web_view_link'],
                ]);

                if ($isDifferentAccount) {
                    $project->folders()->each(function ($folder): void {
                        $folder->departmentFolders()->update([
                            'drive_folder_id' => null,
                            'drive_folder_url' => null,
                        ]);
                    });
                }
            }

            $user = Auth::user();
            $this->activityLogService->log(
                action: 'google_drive_connected',
                description: ($user ? "{$user->name} menghubungkan" : 'Koneksi') . " Google Drive ({$tokenData['google_email']}) ke proyek '{$project->project_name}'",
                loggable: $project,
                userId: Auth::id(),
                organizationId: $project->organization_id,
                isoProjectId: $project->id,
                metadata: [
                    'google_email' => $tokenData['google_email'],
                    'root_folder_id' => $connection->root_folder_id,
                    'project_name' => $project->project_name,
                ],
            );

            return redirect()->route('projects.show', $project->id)
                ->with('status', "Google Drive ({$tokenData['google_email']}) berhasil dihubungkan ke proyek ini dan folder induk proyek telah disiapkan.");
        } catch (Throwable $e) {
            return redirect()->route('projects.show', $project->id)
                ->withErrors(['google_drive' => $e->getMessage()]);
        }
    }

    /**
     * Disconnect Google Drive from a project without deleting any files in Google Drive.
     */
    public function disconnect(IsoProject $project): RedirectResponse
    {
        Gate::authorize('manageGoogleDrive', $project);

        $connection = $project->googleDriveConnection;
        if (! $connection) {
            return redirect()->route('projects.show', $project->id)
                ->with('status', 'Proyek ini memang belum terhubung ke Google Drive.');
        }

        $email = $connection->google_email;
        $connection->delete();

        $project->folders()->each(function ($folder): void {
            $folder->departmentFolders()->update([
                'drive_folder_id' => null,
                'drive_folder_url' => null,
            ]);
        });

        $user = Auth::user();
        $this->activityLogService->log(
            action: 'google_drive_disconnected',
            description: ($user ? "{$user->name} memutus" : 'Pemutusan') . " koneksi Google Drive ({$email}) dari proyek '{$project->project_name}'",
            loggable: $project,
            userId: Auth::id(),
            organizationId: $project->organization_id,
            isoProjectId: $project->id,
            metadata: [
                'google_email' => $email,
                'project_name' => $project->project_name,
            ],
        );

        return redirect()->route('projects.show', $project->id)
            ->with('status', "Koneksi Google Drive ({$email}) telah diputuskan. Seluruh folder dan berkas di Google Drive tetap aman.");
    }
}
