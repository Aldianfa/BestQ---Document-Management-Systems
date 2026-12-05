<?php

namespace App\Contract\Repositories;

use App\Models\IsoStandardFolder;
use Illuminate\Database\Eloquent\Collection;

interface IsoStandardFolderRepositoryContract
{
    /**
     * Get required templates for an ISO standard.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getRequiredByStandard(int $isoStandardId): Collection;

    /**
     * Get optional templates for an ISO standard.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getOptionalByStandard(int $isoStandardId): Collection;

    /**
     * Get optional templates for an ISO standard that have NOT yet been added to a project.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getAvailableOptionalForProject(int $isoStandardId, int $projectId): Collection;

    /**
     * Find template by ID.
     */
    public function find(int $id): ?IsoStandardFolder;

    /**
     * Get all folder templates belonging to an ISO standard.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getByStandard(int $isoStandardId): Collection;

    /**
     * Create a new folder template.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoStandardFolder;

    /**
     * Update a folder template.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;

    /**
     * Delete a folder template.
     */
    public function delete(int $id): bool;
}
