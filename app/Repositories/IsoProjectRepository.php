<?php

namespace App\Repositories;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Models\IsoProject;
use Illuminate\Database\Eloquent\Collection;

class IsoProjectRepository implements IsoProjectRepositoryContract
{
    /**
     * Get all projects for consultant admin overview.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForConsultant(): Collection
    {
        return IsoProject::query()
            ->with(['organization', 'isoStandard', 'googleDriveConnection'])
            ->withCount('folders')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get all projects belonging to an organization.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForOrganization(int $organizationId): Collection
    {
        return IsoProject::query()
            ->where('organization_id', $organizationId)
            ->with(['organization', 'isoStandard', 'googleDriveConnection'])
            ->withCount('folders')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get all projects where the given department has assigned folders.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForDepartment(int $departmentId): Collection
    {
        return IsoProject::query()
            ->whereHas('folders.departmentFolders', fn ($query) => $query->where('department_id', $departmentId))
            ->with(['organization', 'isoStandard'])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Find project by ID.
     */
    public function find(int $id): ?IsoProject
    {
        return IsoProject::query()
            ->with(['organization', 'isoStandard'])
            ->find($id);
    }

    /**
     * Find project with full folder tree and department assignments.
     */
    public function findWithFoldersAndAssignments(int $id): ?IsoProject
    {
        return IsoProject::query()
            ->with([
                'organization.activeDepartments',
                'isoStandard.clauses',
                'clauseAssessments.assessor',
                'googleDriveConnection.connectedBy',
                'folders' => fn ($query) => $query->orderBy('sort_order')->orderBy('folder_name'),
                'folders.isoStandardFolder.clauses',
                'folders.departmentFolders.department',
                'folders.departmentFolders.documents.reviewer',
                'folders.departmentFolders.documents.creator',
                'folders.departmentFolders.documents.clauses',
            ])
            ->find($id);
    }

    /**
     * Create a new project.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoProject
    {
        return IsoProject::query()->create($data);
    }

    /**
     * Update project metadata.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $project = $this->find($id);

        if (! $project) {
            return false;
        }

        return $project->update($data);
    }
}
