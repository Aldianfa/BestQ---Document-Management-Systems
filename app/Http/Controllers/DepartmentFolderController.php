<?php

namespace App\Http\Controllers;

use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Models\IsoProjectDepartmentFolder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DepartmentFolderController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected IsoProjectDepartmentFolderRepositoryContract $assignmentRepository,
        protected IsoProjectRepositoryContract $projectRepository,
    ) {
    }

    /**
     * Display all folders assigned to the current PIC's department.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        // If user is a Department PIC, default to their department
        $departmentId = $user->department_id;

        // If consultant or org admin wants to view specific department folders
        if (($user->isConsultantAdmin() || $user->isOrganizationAdmin()) && $request->filled('department_id')) {
            $departmentId = (int) $request->input('department_id');
        }

        if (! $departmentId) {
            abort(403, 'Anda belum ditugaskan ke departemen mana pun.');
        }

        $projects = $this->projectRepository->allForDepartment($departmentId);

        $selectedProjectId = $request->input('project_id', $projects->first()?->id);

        $assignments = $selectedProjectId
            ? $this->assignmentRepository->getByDepartmentAndProject($departmentId, (int) $selectedProjectId)
            : collect();

        $selectedProject = $selectedProjectId
            ? $this->projectRepository->find((int) $selectedProjectId)
            : null;

        return view('my-folders.index', compact(
            'projects',
            'selectedProject',
            'assignments',
            'departmentId'
        ));
    }

    /**
     * Display a specific folder assignment and its registered document links.
     */
    public function show(int $assignmentId): View
    {
        $assignment = $this->assignmentRepository->findWithDocuments($assignmentId);
        if (! $assignment) {
            abort(404, 'Penugasan folder departemen tidak ditemukan.');
        }

        Gate::authorize('view', $assignment);

        return view('my-folders.show', compact('assignment'));
    }
}
