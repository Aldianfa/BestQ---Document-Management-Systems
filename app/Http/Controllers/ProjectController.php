<?php

namespace App\Http\Controllers;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Contract\Services\GoogleDriveServiceContract;
use App\Models\IsoProject;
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
    ) {
    }

    /**
     * Display a listing of ISO projects according to role.
     */
    public function index(): View
    {
        Gate::authorize('viewAny', IsoProject::class);

        $user = Auth::user();

        if ($user->isConsultantAdmin()) {
            $projects = $this->isoProjectRepository->allForConsultant();
        } elseif ($user->isOrganizationAdmin() && $user->organization_id) {
            $projects = $this->isoProjectRepository->allForOrganization($user->organization_id);
        } elseif ($user->isDepartmentPic() && $user->department_id) {
            $projects = $this->isoProjectRepository->allForDepartment($user->department_id);
        } else {
            $projects = collect();
        }

        $organizations = $user->isConsultantAdmin()
            ? $this->organizationRepository->all(true)
            : collect();

        $isoStandards = $user->isConsultantAdmin()
            ? $this->isoStandardRepository->all(true)
            : collect();

        return view('projects.index', compact('projects', 'organizations', 'isoStandards'));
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

        $isGoogleDriveConfigured = $this->googleDriveService->isConfigured();
        $clauseMatrix = $this->clauseComplianceService->buildForProject($project);
        $projectClauses = $project->isoStandard?->clauses ?? collect();

        return view('projects.show', compact(
            'project',
            'isGoogleDriveConfigured',
            'clauseMatrix',
            'projectClauses',
        ));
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
