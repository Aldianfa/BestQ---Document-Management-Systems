<?php

namespace App\Repositories;

use App\Contract\Repositories\IsoProjectFolderRepositoryContract;
use App\Models\IsoProjectFolder;
use Illuminate\Database\Eloquent\Collection;

class IsoProjectFolderRepository implements IsoProjectFolderRepositoryContract
{
    /**
     * Get all folders belonging to a project.
     *
     * @return Collection<int, IsoProjectFolder>
     */
    public function getByProject(int $projectId): Collection
    {
        return IsoProjectFolder::query()
            ->where('iso_project_id', $projectId)
            ->with(['isoStandardFolder'])
            ->withCount('departmentFolders')
            ->orderBy('sort_order')
            ->orderBy('folder_name')
            ->get();
    }

    /**
     * Find project folder by ID.
     */
    public function find(int $id): ?IsoProjectFolder
    {
        return IsoProjectFolder::query()->find($id);
    }

    /**
     * Find project folder with its department assignments and document counts.
     */
    public function findWithAssignments(int $id): ?IsoProjectFolder
    {
        return IsoProjectFolder::query()
            ->with([
                'isoProject.organization',
                'isoStandardFolder',
                'departmentFolders.department',
                'departmentFolders.documents',
            ])
            ->find($id);
    }

    /**
     * Create a project folder snapshot.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoProjectFolder
    {
        return IsoProjectFolder::query()->create($data);
    }

    /**
     * First or create project folder (for idempotent generation).
     *
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $values
     */
    public function firstOrCreate(array $attributes, array $values = []): IsoProjectFolder
    {
        return IsoProjectFolder::query()->firstOrCreate($attributes, $values);
    }

    /**
     * Check if a project folder already exists for a standard folder template.
     */
    public function existsForTemplate(int $projectId, int $templateId): bool
    {
        return IsoProjectFolder::query()
            ->where('iso_project_id', $projectId)
            ->where('iso_standard_folder_id', $templateId)
            ->exists();
    }
}
