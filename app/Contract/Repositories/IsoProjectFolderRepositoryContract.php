<?php

namespace App\Contract\Repositories;

use App\Models\IsoProjectFolder;
use Illuminate\Database\Eloquent\Collection;

interface IsoProjectFolderRepositoryContract
{
    /**
     * Get all folders belonging to a project.
     *
     * @return Collection<int, IsoProjectFolder>
     */
    public function getByProject(int $projectId): Collection;

    /**
     * Find project folder by ID.
     */
    public function find(int $id): ?IsoProjectFolder;

    /**
     * Find project folder with its department assignments and document counts.
     */
    public function findWithAssignments(int $id): ?IsoProjectFolder;

    /**
     * Create a project folder snapshot.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoProjectFolder;

    /**
     * First or create project folder (for idempotent generation).
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $values
     */
    public function firstOrCreate(array $attributes, array $values = []): IsoProjectFolder;

    /**
     * Check if a project folder already exists for a standard folder template.
     */
    public function existsForTemplate(int $projectId, int $templateId): bool;
}
