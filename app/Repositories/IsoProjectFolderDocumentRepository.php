<?php

namespace App\Repositories;

use App\Contract\Repositories\IsoProjectFolderDocumentRepositoryContract;
use App\Models\IsoProjectFolderDocument;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class IsoProjectFolderDocumentRepository implements IsoProjectFolderDocumentRepositoryContract
{
    /**
     * Get documents for an assignment with pagination.
     *
     * @return LengthAwarePaginator<IsoProjectFolderDocument>
     */
    public function paginateByDepartmentFolder(int $departmentFolderId, int $perPage = 15): LengthAwarePaginator
    {
        return IsoProjectFolderDocument::query()
            ->where('iso_project_department_folder_id', $departmentFolderId)
            ->with('creator')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Get all active documents for an assignment.
     *
     * @return Collection<int, IsoProjectFolderDocument>
     */
    public function getByDepartmentFolder(int $departmentFolderId): Collection
    {
        return IsoProjectFolderDocument::query()
            ->where('iso_project_department_folder_id', $departmentFolderId)
            ->with('creator')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Find document reference by ID.
     */
    public function find(int $id): ?IsoProjectFolderDocument
    {
        return IsoProjectFolderDocument::query()
            ->with(['departmentFolder.projectFolder', 'creator'])
            ->find($id);
    }

    /**
     * Create a document reference.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoProjectFolderDocument
    {
        return IsoProjectFolderDocument::query()->create($data);
    }

    /**
     * Update a document reference.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $document = $this->find($id);

        if (! $document) {
            return false;
        }

        return $document->update($data);
    }

    /**
     * Soft delete a document reference.
     */
    public function delete(int $id): bool
    {
        $document = $this->find($id);

        if (! $document) {
            return false;
        }

        return (bool) $document->delete();
    }
}
