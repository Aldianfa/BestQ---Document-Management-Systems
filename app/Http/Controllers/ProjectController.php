<?php

namespace App\Http\Controllers;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Contract\Services\GoogleDriveServiceContract;
use App\Enums\UserRole;
use App\Models\IsoProject;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ClauseComplianceService;
use App\Services\CreateIsoProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    /**
     * Create a new controller instance with repository contracts.
     */
    public function __construct(
        protected IsoProjectRepositoryContract $isoProjectRepository,
        protected OrganizationRepositoryContract $organizationRepository,
        protected IsoStandardRepositoryContract $isoStandardRepository,
        protected CreateIsoProjectService $createProjectService,
        protected GoogleDriveServiceContract $googleDriveService,
        protected ClauseComplianceService $clauseComplianceService,
        protected ActivityLogService $activityLogService,
    ) {
    }

    /**
     * Display a listing of ISO projects according to role.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', IsoProject::class);

        $user = Auth::user();

        $projects = $this->isoProjectRepository->allForUser($user);

        $organizations = $user->isConsultantAdmin()
            ? $this->organizationRepository->all(true)
            : collect();

        $isoStandards = $user->isConsultantAdmin()
            ? $this->isoStandardRepository->all(true)
            : collect();

        $consultants = $user->isConsultantAdmin()
            ? User::query()
                ->whereIn('role', [UserRole::Consultant, UserRole::ConsultantAdmin])
                ->orderBy('role')
                ->orderBy('name')
                ->get()
            : collect();

        return view('projects.index', compact('projects', 'organizations', 'isoStandards', 'consultants'));
    }

    /**
     * Store a newly created project and generate required folders.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', IsoProject::class);

        $validated = $request->validate([
            'project_name' => ['required', 'string', 'max:255'],
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'iso_standard_id' => ['required', 'integer', 'exists:iso_standards,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'consultant_ids' => ['nullable', 'array'],
            'consultant_ids.*' => ['integer', 'exists:users,id'],
        ]);

        try {
            $result = $this->createProjectService->create($validated);
            $generation = $result['generation'];

            return redirect()->route('projects.folders.index', $result['project']->id)
                ->with('status', "Proyek berhasil dibuat. {$generation['folders_count']} folder standar wajib dan {$generation['assignments_count']} penugasan departemen telah di-generate secara otomatis.");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['project_name' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified project overview.
     */
    public function show(int $id): View
    {
        $project = $this->isoProjectRepository->findWithFoldersAndAssignments($id);
        if (! $project) {
            abort(404, 'Proyek tidak ditemukan.');
        }

        Gate::authorize('view', $project);

        $project->loadMissing(['consultants', 'assignedUsers.department']);

        $isGoogleDriveConfigured = $this->googleDriveService->isConfigured();
        $clauseMatrix = $this->clauseComplianceService->buildForProject($project);
        $projectClauses = $project->isoStandard?->clauses ?? collect();

        $availableConsultants = Auth::user()->isConsultantAdmin()
            ? User::query()
                ->whereIn('role', [UserRole::Consultant, UserRole::ConsultantAdmin])
                ->orderBy('role')
                ->orderBy('name')
                ->get()
            : collect();

        $availableOrgUsers = Auth::user()->isConsultantAdmin()
            ? User::query()
                ->where('organization_id', $project->organization_id)
                ->whereIn('role', [UserRole::OrganizationAdmin, UserRole::DepartmentPic])
                ->with('department')
                ->orderBy('role')
                ->orderBy('name')
                ->get()
            : collect();

        return view('projects.show', compact(
            'project',
            'isGoogleDriveConfigured',
            'clauseMatrix',
            'projectClauses',
            'availableConsultants',
            'availableOrgUsers',
        ));
    }

    /**
     * Sync assigned consultants and organization users for the project (Consultant Admin only).
     */
    public function syncMembers(Request $request, int $id): RedirectResponse
    {
        $project = $this->isoProjectRepository->find($id);
        if (! $project) {
            abort(404, 'Proyek tidak ditemukan.');
        }

        Gate::authorize('update', $project);

        $validated = $request->validate([
            'consultant_ids' => ['nullable', 'array'],
            'consultant_ids.*' => ['integer', 'exists:users,id'],
            'client_user_ids' => ['nullable', 'array'],
            'client_user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $requestedConsultantIds = array_values(array_unique(array_map('intval', $validated['consultant_ids'] ?? [])));
        $validConsultantIds = empty($requestedConsultantIds)
            ? []
            : User::query()
                ->whereIn('id', $requestedConsultantIds)
                ->whereIn('role', [UserRole::Consultant, UserRole::ConsultantAdmin])
                ->pluck('id')
                ->all();

        $requestedClientIds = array_values(array_unique(array_map('intval', $validated['client_user_ids'] ?? [])));
        $validClientIds = [];
        if (! empty($requestedClientIds)) {
            $validClientIds = User::query()
                ->whereIn('id', $requestedClientIds)
                ->where('organization_id', $project->organization_id)
                ->whereIn('role', [UserRole::OrganizationAdmin, UserRole::DepartmentPic])
                ->pluck('id')
                ->all();

            if (count($validClientIds) !== count($requestedClientIds)) {
                return back()->withErrors([
                    'client_user_ids' => 'User organisasi yang dipilih harus berasal dari organisasi/kampus pemilik proyek ini.',
                ]);
            }
        }

        $project->consultants()->sync($validConsultantIds);

        if ($request->has('sync_client_users')) {
            $project->assignedUsers()->sync($validClientIds);
        }

        $actor = Auth::user();
        $this->activityLogService->log(
            action: 'project_members_updated',
            description: "{$actor->name} memperbarui penugasan tim pada proyek '{$project->project_name}'.",
            loggable: $project,
            userId: $actor->id,
            organizationId: $project->organization_id,
            isoProjectId: $project->id,
            metadata: [
                'consultant_ids' => $validConsultantIds,
                'client_user_ids' => $request->has('sync_client_users') ? $validClientIds : null,
            ],
        );

        return back()->with('status', 'Penugasan tim konsultan dan akses user proyek berhasil diperbarui.');
    }

    /**
     * Export the project's Clause Compliance Matrix as a UTF-8 BOM CSV file.
     */
    public function exportClauseMatrix(int $id): StreamedResponse
    {
        $project = $this->isoProjectRepository->findWithFoldersAndAssignments($id);
        if (! $project) {
            abort(404, 'Proyek tidak ditemukan.');
        }

        Gate::authorize('view', $project);

        $matrix = $this->clauseComplianceService->buildForProject($project);
        $slug = Str::slug($project->project_name ?: 'proyek-iso');
        $filename = "matriks-klausul-{$slug}-" . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($project, $matrix): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM for clean Excel opening on Windows
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Proyek',
                'Standar ISO',
                'Kode Klausul',
                'Judul Klausul',
                'Sifat',
                'Target Min. Dokumen',
                'Dokumen Terverifikasi',
                'Menunggu Review',
                'Perlu Revisi',
                'Status Akhir',
                'Mode Penilaian',
                'Catatan Konsultan',
                'Daftar Dokumen Bukti',
            ]);

            foreach ($matrix['rows'] as $row) {
                $clause = $row['clause'];
                $evidenceSummary = collect($row['documents'])
                    ->map(fn (array $item) => sprintf(
                        '%s (%s - %s)',
                        $item['document']->document_name,
                        $item['department_code'],
                        $item['document']->status->label()
                    ))
                    ->implode('; ');

                fputcsv($out, [
                    $project->project_name,
                    $project->isoStandard?->name ?? '-',
                    $clause->clause_code,
                    $clause->title,
                    $clause->is_mandatory ? 'Wajib' : 'Opsional',
                    $row['min_documents'],
                    $row['approved_count'],
                    $row['pending_count'],
                    $row['revision_count'],
                    $row['status_label'],
                    $row['is_manual_override'] ? 'Verifikasi Manual' : 'Otomatis',
                    $row['assessment_notes'] ?? '-',
                    $evidenceSummary !== '' ? $evidenceSummary : '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
