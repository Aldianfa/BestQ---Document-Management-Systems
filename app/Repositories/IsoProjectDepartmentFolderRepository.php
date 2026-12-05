<?php

namespace App\Repositories;

use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Models\IsoProjectDepartmentFolder;
use Illuminate\Database\Eloquent\Collection;

class IsoProjectDepartmentFolderRepository implements IsoProjectDepartmentFolderRepositoryContract
{
    /**
     * Get all department assignments for a specific project folder.
     *
     * @return Collection<int, IsoProjectDepartmentFolder>
     */
    public function getByFolder(int $projectFolderId): Collection
    {
        return IsoProjectDepartmentFolder::query()
            ->where('iso_project_folder_id', $projectFolderId)
            ->with(['department'])
            ->withCount('documents')
            ->get();
    }

    /**
     * Get all folder assignments for a department within a project.
     *
     * @return Collection<int, IsoProjectDepartmentFolder>
     */
    public function getByDepartmentAndProject(int $departmentId, int $projectId): Collection
    {
        return IsoProjectDepartmentFolder::query()
            ->where('department_id', $departmentId)
            ->whereHas('projectFolder', fn ($query) => $query->where('iso_project_id', $projectId))
            ->with([
                'projectFolder.isoStandardFolder',
                'documents' => fn ($query) => $query->latest(),
            ])
            ->withCount('documents')
            ->get();
    }

    /**
     * Find assignment by ID.
     */
    public function find(int $id): ?IsoProjectDepartmentFolder
    {
        return IsoProjectDepartmentFolder::query()->find($id);
    }

    /**
     * Find assignment with folder, project, and registered documents.
     */
    public function findWithDocuments(int $id): ?IsoProjectDepartmentFolder
    {
        return IsoProjectDepartmentFolder::query()
            ->with([
                'projectFolder.isoProject.organization',
                'projectFolder.isoProject.googleDriveConnection',
                'projectFolder.isoStandardFolder.clauses',
                'department',
                'documents.creator',
                'documents.reviewer',
                'documents.clauses',
            ])
            ->find($id);
    }

    /**
     * First or create department assignment (idempotent).
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $values
     */
    public function firstOrCreate(array $attributes, array $values = []): IsoProjectDepartmentFolder
    {
        return IsoProjectDepartmentFolder::query()->firstOrCreate($attributes, $values);
    }

    /**
     * Bulk assign project folder to multiple departments idempotently.
     *
     * @param list<int> $departmentIds
     */
    public function bulkAssign(int $projectFolderId, array $departmentIds): int
    {
        $createdCount = 0;

        foreach ($departmentIds as $departmentId) {
            $assignment = $this->firstOrCreate([
                'iso_project_folder_id' => $projectFolderId,
                'department_id' => $departmentId,
            ]);

            if ($assignment->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        return $createdCount;
    }
}
