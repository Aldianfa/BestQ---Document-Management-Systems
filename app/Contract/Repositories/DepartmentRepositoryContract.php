<?php

namespace App\Contract\Repositories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;

interface DepartmentRepositoryContract
{
    /**
     * Get departments belonging to an organization.
     *
     * @return Collection<int, Department>
     */
    public function getByOrganization(int $organizationId, bool $onlyActive = true): Collection;

    /**
     * Find department by ID.
     */
    public function find(int $id): ?Department;

    /**
     * Create a new department.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Department;

    /**
     * Update a department.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;

    /**
     * Delete a department.
     */
    public function delete(int $id): bool;

    /**
     * Validate that all department IDs belong to the given organization.
     *
     * @param list<int> $departmentIds
     */
    public function validateDepartmentsBelongToOrganization(array $departmentIds, int $organizationId): bool;
}
