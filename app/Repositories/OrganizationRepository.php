<?php

namespace App\Repositories;

use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Collection;

class OrganizationRepository implements OrganizationRepositoryContract
{
    /**
     * Get all active organizations.
     *
     * @return Collection<int, Organization>
     */
    public function all(bool $onlyActive = true): Collection
    {
        return Organization::query()
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('name')
            ->get();
    }

    /**
     * Find organization by ID.
     */
    public function find(int $id): ?Organization
    {
        return Organization::query()->find($id);
    }

    /**
     * Find organization with active departments.
     */
    public function findWithDepartments(int $id): ?Organization
    {
        return Organization::query()
            ->with(['activeDepartments' => fn ($query) => $query->orderBy('name')])
            ->find($id);
    }

    /**
     * Create a new organization.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Organization
    {
        return Organization::query()->create($data);
    }

    /**
     * Update an organization.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $organization = $this->find($id);

        if (! $organization) {
            return false;
        }

        return $organization->update($data);
    }

    /**
     * Delete an organization.
     */
    public function delete(int $id): bool
    {
        $organization = $this->find($id);

        if (! $organization) {
            return false;
        }

        return (bool) $organization->delete();
    }
}
