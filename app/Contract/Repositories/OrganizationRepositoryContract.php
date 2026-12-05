<?php

namespace App\Contract\Repositories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Collection;

interface OrganizationRepositoryContract
{
    /**
     * Get all active organizations.
     *
     * @return Collection<int, Organization>
     */
    public function all(bool $onlyActive = true): Collection;

    /**
     * Find organization by ID.
     */
    public function find(int $id): ?Organization;

    /**
     * Find organization with active departments.
     */
    public function findWithDepartments(int $id): ?Organization;

    /**
     * Create a new organization.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Organization;

    /**
     * Update an organization.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;

    /**
     * Delete an organization.
     */
    public function delete(int $id): bool;
}
