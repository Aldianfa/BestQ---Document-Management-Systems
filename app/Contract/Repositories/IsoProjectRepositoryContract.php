<?php

namespace App\Contract\Repositories;

use App\Models\IsoProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface IsoProjectRepositoryContract
{
    /**
     * Get all projects accessible by the given user according to role and project assignments.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForUser(User $user): Collection;

    /**
     * Get all projects for consultant admin overview.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForConsultant(): Collection;

    /**
     * Get all projects assigned to a specific Consultant user.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForAssignedConsultant(int $userId): Collection;

    /**
     * Get all projects belonging to an organization (optionally scoped by user assignments).
     *
     * @return Collection<int, IsoProject>
     */
    public function allForOrganization(int $organizationId, ?User $user = null): Collection;

    /**
     * Get all projects where the given department has assigned folders (optionally scoped by user assignments).
     *
     * @return Collection<int, IsoProject>
     */
    public function allForDepartment(int $departmentId, ?User $user = null): Collection;

    /**
     * Find project by ID.
     */
    public function find(int $id): ?IsoProject;

    /**
     * Find project with full folder tree and department assignments.
     */
    public function findWithFoldersAndAssignments(int $id): ?IsoProject;

    /**
     * Create a new project.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoProject;

    /**
     * Update project metadata.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;
}
