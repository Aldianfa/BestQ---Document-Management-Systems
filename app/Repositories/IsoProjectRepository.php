<?php

namespace App\Repositories;

use App\Contract\Repositories\IsoProjectRepositoryContract;
use App\Models\IsoProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class IsoProjectRepository implements IsoProjectRepositoryContract
{
    /**
     * Get all projects accessible by the given user according to role and project assignments.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForUser(User $user): Collection
    {
        if ($user->isConsultantAdmin()) {
            return $this->allForConsultant();
        }

        if ($user->isConsultant()) {
            return $this->allForAssignedConsultant($user->id);
        }

        if ($user->isOrganizationAdmin() && $user->organization_id) {
            return $this->allForOrganization($user->organization_id, $user);
        }

        if ($user->isDepartmentPic() && $user->department_id) {
            return $this->allForDepartment($user->department_id, $user);
        }

        return new Collection();
    }

    /**
     * Get all projects for consultant admin overview.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForConsultant(): Collection
    {
        return IsoProject::query()
            ->with(['organization', 'isoStandard', 'googleDriveConnection', 'consultants', 'assignedUsers'])
            ->withCount('folders')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get all projects assigned to a specific Consultant user.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForAssignedConsultant(int $userId): Collection
    {
        return IsoProject::query()
            ->whereHas('consultants', fn ($query) => $query->where('users.id', $userId))
            ->with(['organization', 'isoStandard', 'googleDriveConnection', 'consultants', 'assignedUsers'])
            ->withCount('folders')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Get all projects belonging to an organization (optionally scoped by user assignments).
     *
     * @return Collection<int, IsoProject>
     */
    public function allForOrganization(int $organizationId, ?User $user = null): Collection
    {
        $query = IsoProject::query()
            ->where('organization_id', $organizationId)
            ->with(['organization', 'isoStandard', 'googleDriveConnection', 'consultants', 'assignedUsers'])
            ->withCount('folders')
            ->orderByDesc('created_at');

        if ($user && $user->hasRestrictedProjectScope()) {
            $query->whereHas('assignedUsers', fn ($q) => $q->where('users.id', $user->id));
        }

        return $query->get();
    }

    /**
     * Get all projects where the given department has assigned folders (optionally scoped by user assignments).
     *
     * @return Collection<int, IsoProject>
     */
    public function allForDepartment(int $departmentId, ?User $user = null): Collection
    {
        $query = IsoProject::query()
            ->whereHas('folders.departmentFolders', fn ($query) => $query->where('department_id', $departmentId))
            ->with(['organization', 'isoStandard', 'consultants'])
            ->orderByDesc('created_at');

        if ($user) {
            if ($user->organization_id) {
                $query->where('organization_id', $user->organization_id);
            }

            if ($user->hasRestrictedProjectScope()) {
                $query->whereHas('assignedUsers', fn ($q) => $q->where('users.id', $user->id));
            }
        }

        return $query->get();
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
