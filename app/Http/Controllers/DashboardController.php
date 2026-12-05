<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\IsoProject;
use App\Services\DashboardAnalyticsService;
use App\Services\NotificationDispatchService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected DashboardAnalyticsService $dashboardService,
        protected NotificationDispatchService $notificationService,
    ) {
    }

    /**
     * Display the prioritized task dashboard ("Tugas Saya") tailored to the user's role.
     */
    public function myTasks(Request $request): View
    {
        $user = Auth::user();
        $projectId = $request->filled('project_id') ? (int) $request->input('project_id') : null;

        try {
            if ($user->isDepartmentPic()) {
                $data = $this->dashboardService->getPicTasksData($user, $projectId);

                return view('dashboard.my-tasks', $data);
            }

            $data = $this->dashboardService->getAdminTasksData($user, $projectId);

            return view('dashboard.admin-tasks', $data);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }
    }

    /**
     * Display department readiness recap ("Rekap Kesiapan Unit") for Consultant & Organization Admins.
     */
    public function readiness(Request $request): View
    {
        $user = Auth::user();
        $projectId = $request->filled('project_id') ? (int) $request->input('project_id') : null;

        try {
            $data = $this->dashboardService->getProjectReadinessData($user, $projectId);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        return view('dashboard.readiness', $data);
    }

    /**
     * Export department readiness recap as an Excel-compatible UTF-8 CSV file.
     */
    public function exportReadiness(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $projectId = $request->filled('project_id') ? (int) $request->input('project_id') : null;

        try {
            $data = $this->dashboardService->getProjectReadinessData($user, $projectId);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        $project = $data['selectedProject'];
        $slug = $project ? Str::slug($project->project_name) : 'proyek';
        $filename = "rekap-kesiapan-unit-{$slug}-" . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Microsoft Excel reads Indonesian text cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Unit',
                'Nama Unit Kerja',
                'Folder Wajib Terisi',
                'Total Folder Wajib',
                'Persentase Kelengkapan (%)',
                'Total Folder Terisi',
                'Total Folder Ditugaskan',
                'Total Berkas',
                'Menunggu Review',
                'Perlu Revisi',
                'Disetujui',
                'Status Kesiapan',
            ]);

            foreach ($data['departmentRows'] as $row) {
                fputcsv($handle, [
                    $row['department']->code,
                    $row['department']->name,
                    $row['required_filled'],
                    $row['required_total'],
                    $row['completion_percent'] . '%',
                    $row['filled_folders'],
                    $row['total_folders'],
                    $row['total_docs'],
                    $row['pending_docs'],
                    $row['revision_docs'],
                    $row['approved_docs'],
                    $row['readiness_label'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Send a readiness reminder email & in-app notification to a department's PICs.
     */
    public function remindDepartment(Request $request, IsoProject $project, Department $department): RedirectResponse
    {
        Gate::authorize('manageGoogleDrive', $project);

        if ((int) $department->organization_id !== (int) $project->organization_id) {
            abort(403, 'Departemen ini tidak termasuk dalam organisasi proyek terkait.');
        }

        $validated = $request->validate([
            'custom_note' => ['nullable', 'string', 'max:500'],
        ]);

        $sentCount = $this->notificationService->sendDepartmentReminder(
            project: $project,
            department: $department,
            sender: Auth::user(),
            customNote: $validated['custom_note'] ?? null,
        );

        if ($sentCount === 0) {
            return back()->withErrors([
                'reminder' => "Belum ada akun Department PIC yang terdaftar untuk unit {$department->name} ({$department->code}).",
            ]);
        }

        return back()->with(
            'status',
            "Pengingat berhasil dikirim ke {$sentCount} PIC unit {$department->name} ({$department->code}) melalui Email dan Notifikasi Aplikasi."
        );
    }
}
