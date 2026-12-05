<?php

namespace App\Repositories;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;

class DepartmentRepository implements DepartmentRepositoryContract
{
    /**
     * Get departments belonging to an organization.
     *
     * @return Collection<int, Department>
     */
    public function getByOrganization(int $organizationId, bool $onlyActive = true): Collection
    {
        return Department::query()
            ->where('organization_id', $organizationId)
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('name')
            ->get();
    }

    /**
     * Find department by ID.
     */
    public function find(int $id): ?Department
    {
        return Department::query()->find($id);
    }

    /**
     * Create a new department.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Department
    {
        return Department::query()->create($data);
    }

    /**
     * Update a department.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $department = $this->find($id);

        if (! $department) {
            return false;
        }

        return $department->update($data);
    }

    /**
     * Delete a department.
     */
    public function delete(int $id): bool
    {
        $department = $this->find($id);

        if (! $department) {
            return false;
        }

        return (bool) $department->delete();
    }

    /**
     * Validate that all department IDs belong to the given organization.
     *
     * @param list<int> $departmentIds
     */
    public function validateDepartmentsBelongToOrganization(array $departmentIds, int $organizationId): bool
    {
        if (empty($departmentIds)) {
            return false;
        }

        $count = Department::query()
            ->where('organization_id', $organizationId)
            ->whereIn('id', $departmentIds)
            ->where('is_active', true)
            ->count();

        return $count === count(array_unique($departmentIds));
    }
}
