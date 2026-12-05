<?php

namespace App\Http\Controllers;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Contract\Repositories\IsoStandardFolderRepositoryContract;
use App\Enums\FolderType;
use App\Services\AddOptionalStandardFolderService;
use App\Services\CreateCustomProjectFolderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class ProjectFolderController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected IsoProjectRepositoryContract $isoProjectRepository,
        protected IsoProjectFolderRepositoryContract $isoProjectFolderRepository,
        protected IsoStandardFolderRepositoryContract $isoStandardFolderRepository,
        protected DepartmentRepositoryContract $departmentRepository,
        protected AddOptionalStandardFolderService $addOptionalFolderService,
        protected CreateCustomProjectFolderService $createCustomFolderService,
    ) {
    }

    /**
     * Display folder configuration screen for a project.
     */
    public function index(int $projectId): View
    {
        $project = $this->isoProjectRepository->find($projectId);
        if (! $project) {
            abort(404, 'Proyek ISO tidak ditemukan.');
        }

        Gate::authorize('view', $project);

        // Fetch all instantiated project folders with assignments
        $folders = $this->isoProjectFolderRepository->getByProject($projectId);

        // Group into Required Standard, Optional Standard, and Custom
        $requiredStandardFolders = $folders->filter(
            fn ($f) => $f->folder_type === FolderType::Standard && $f->isoStandardFolder?->is_required === true
        );

        $optionalStandardFolders = $folders->filter(
            fn ($f) => $f->folder_type === FolderType::Standard && $f->isoStandardFolder?->is_required === false
        );

        $customFolders = $folders->filter(
            fn ($f) => $f->folder_type === FolderType::Custom
        );

        // Available optional standard templates not yet added to this project
        $availableOptionalTemplates = $this->isoStandardFolderRepository->getAvailableOptionalForProject(
            $project->iso_standard_id,
            $project->id
        );

        // Active departments for assignment selection
        $activeDepartments = $this->departmentRepository->getByOrganization($project->organization_id, true);

        return view('projects.folders.index', compact(
            'project',
            'requiredStandardFolders',
            'optionalStandardFolders',
            'customFolders',
            'availableOptionalTemplates',
            'activeDepartments'
        ));
    }

    /**
     * Add an optional standard folder template to the project.
     */
    public function addOptional(Request $request, int $projectId): RedirectResponse
    {
        $project = $this->isoProjectRepository->find($projectId);
        if (! $project) {
            abort(404, 'Proyek tidak ditemukan.');
        }

        Gate::authorize('configureFolders', $project);

        $validated = $request->validate([
            'iso_standard_folder_id' => ['required', 'integer', 'exists:iso_standard_folders,id'],
            'assignment_mode' => ['required', 'in:all,selected'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
        ]);

        try {
            $folder = $this->addOptionalFolderService->add(
                $projectId,
                $validated['iso_standard_folder_id'],
                $validated['assignment_mode'],
                $validated['department_ids'] ?? []
            );

            return back()->with('status', "Folder opsional '{$folder->folder_name}' berhasil ditambahkan ke proyek.");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Create a project-scoped custom folder.
     */
    public function createCustom(Request $request, int $projectId): RedirectResponse
    {
        $project = $this->isoProjectRepository->find($projectId);
        if (! $project) {
            abort(404, 'Proyek tidak ditemukan.');
        }

        Gate::authorize('configureFolders', $project);

        $validated = $request->validate([
            'folder_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assignment_mode' => ['required', 'in:all,selected'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['integer', 'exists:departments,id'],
        ]);

        try {
            $folder = $this->createCustomFolderService->create(
                $projectId,
                $validated['folder_name'],
                $validated['description'] ?? null,
                $validated['assignment_mode'],
                $validated['department_ids'] ?? []
            );

            return back()->with('status', "Folder kustom '{$folder->folder_name}' berhasil dibuat.");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
