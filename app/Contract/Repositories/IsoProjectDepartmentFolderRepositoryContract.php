<?php

namespace App\Contract\Repositories;

use App\Models\IsoProjectDepartmentFolder;
use Illuminate\Database\Eloquent\Collection;

interface IsoProjectDepartmentFolderRepositoryContract
{
    /**
     * Get all department assignments for a specific project folder.
     *
     * @return Collection<int, IsoProjectDepartmentFolder>
     */
    public function getByFolder(int $projectFolderId): Collection;

    /**
     * Get all folder assignments for a department within a project.
     *
     * @return Collection<int, IsoProjectDepartmentFolder>
     */
    public function getByDepartmentAndProject(int $departmentId, int $projectId): Collection;

    /**
     * Find assignment by ID.
     */
    public function find(int $id): ?IsoProjectDepartmentFolder;

    /**
     * Find assignment with folder, project, and registered documents.
     */
    public function findWithDocuments(int $id): ?IsoProjectDepartmentFolder;

    /**
     * First or create department assignment (idempotent).
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $values
     */
    public function firstOrCreate(array $attributes, array $values = []): IsoProjectDepartmentFolder;

    /**
     * Bulk assign project folder to multiple departments idempotently.
     *
     * @param list<int> $departmentIds
     */
    public function bulkAssign(int $projectFolderId, array $departmentIds): int;
}
