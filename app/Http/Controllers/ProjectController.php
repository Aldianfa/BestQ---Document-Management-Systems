<?php

namespace App\Http\Controllers;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Contract\Services\GoogleDriveServiceContract;
use App\Models\IsoProject;
use App\Services\CreateIsoProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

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

        return view('projects.show', compact('project', 'isGoogleDriveConfigured'));
    }
}
