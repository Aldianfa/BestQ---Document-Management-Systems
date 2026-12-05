<?php

namespace App\Contract\Repositories;

use App\Models\IsoProject;
use Illuminate\Database\Eloquent\Collection;

interface IsoProjectRepositoryContract
{
    /**
     * Get all projects for consultant admin overview.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForConsultant(): Collection;

    /**
     * Get all projects belonging to an organization.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForOrganization(int $organizationId): Collection;

    /**
     * Get all projects where the given department has assigned folders.
     *
     * @return Collection<int, IsoProject>
     */
    public function allForDepartment(int $departmentId): Collection;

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
