<?php

namespace App\Repositories;

use App\Contract\Repositories\IsoStandardFolderRepositoryContract;
use App\Models\IsoProjectFolder;
use App\Models\IsoStandardFolder;
use Illuminate\Database\Eloquent\Collection;

class IsoStandardFolderRepository implements IsoStandardFolderRepositoryContract
{
    /**
     * Get required templates for an ISO standard.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getRequiredByStandard(int $isoStandardId): Collection
    {
        return IsoStandardFolder::query()
            ->where('iso_standard_id', $isoStandardId)
            ->where('is_required', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Get optional templates for an ISO standard.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getOptionalByStandard(int $isoStandardId): Collection
    {
        return IsoStandardFolder::query()
            ->where('iso_standard_id', $isoStandardId)
            ->where('is_required', false)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Get optional templates for an ISO standard that have NOT yet been added to a project.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getAvailableOptionalForProject(int $isoStandardId, int $projectId): Collection
    {
        $existingFolderTemplateIds = IsoProjectFolder::query()
            ->where('iso_project_id', $projectId)
            ->whereNotNull('iso_standard_folder_id')
            ->pluck('iso_standard_folder_id');

        return IsoStandardFolder::query()
            ->where('iso_standard_id', $isoStandardId)
            ->where('is_required', false)
            ->whereNotIn('id', $existingFolderTemplateIds)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Find template by ID.
     */
    public function find(int $id): ?IsoStandardFolder
    {
        return IsoStandardFolder::query()->find($id);
    }

    /**
     * Get all folder templates belonging to an ISO standard.
     *
     * @return Collection<int, IsoStandardFolder>
     */
    public function getByStandard(int $isoStandardId): Collection
    {
        return IsoStandardFolder::query()
            ->where('iso_standard_id', $isoStandardId)
            ->with('clauses')
            ->orderBy('sort_order')
            ->orderBy('folder_name')
            ->get();
    }

    /**
     * Create a new folder template.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoStandardFolder
    {
        return IsoStandardFolder::query()->create($data);
    }

    /**
     * Update a folder template.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $template = $this->find($id);

        if (! $template) {
            return false;
        }

        return $template->update($data);
    }

    /**
     * Delete a folder template.
     */
    public function delete(int $id): bool
    {
        $template = $this->find($id);

        if (! $template) {
            return false;
        }

        return (bool) $template->delete();
    }
}
