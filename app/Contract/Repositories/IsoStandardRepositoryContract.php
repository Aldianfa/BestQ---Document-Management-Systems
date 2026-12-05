<?php

namespace App\Contract\Repositories;

use App\Models\IsoStandard;
use Illuminate\Database\Eloquent\Collection;

interface IsoStandardRepositoryContract
{
    /**
     * Get all ISO standards.
     *
     * @return Collection<int, IsoStandard>
     */
    public function all(bool $onlyActive = true): Collection;

    /**
     * Find ISO standard by ID.
     */
    public function find(int $id): ?IsoStandard;

    /**
     * Find standard with its folder templates.
     */
    public function findWithTemplates(int $id): ?IsoStandard;

    /**
     * Create a new ISO standard.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoStandard;

    /**
     * Update an ISO standard.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;

    /**
     * Delete an ISO standard.
     */
    public function delete(int $id): bool;
}
