<?php

namespace App\Contract\Repositories;

use App\Models\IsoProjectFolderDocument;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface IsoProjectFolderDocumentRepositoryContract
{
    /**
     * Get documents for an assignment with pagination.
     *
     * @return LengthAwarePaginator<IsoProjectFolderDocument>
     */
    public function paginateByDepartmentFolder(int $departmentFolderId, int $perPage = 15): LengthAwarePaginator;

    /**
     * Get all active documents for an assignment.
     *
     * @return Collection<int, IsoProjectFolderDocument>
     */
    public function getByDepartmentFolder(int $departmentFolderId): Collection;

    /**
     * Find document reference by ID.
     */
    public function find(int $id): ?IsoProjectFolderDocument;

    /**
     * Create a document reference.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoProjectFolderDocument;

    /**
     * Update a document reference.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;

    /**
     * Soft delete a document reference.
     */
    public function delete(int $id): bool;
}
