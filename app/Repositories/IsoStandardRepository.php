<?php

namespace App\Repositories;

use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Models\IsoStandard;
use Illuminate\Database\Eloquent\Collection;

class IsoStandardRepository implements IsoStandardRepositoryContract
{
    /**
     * Get all ISO standards.
     *
     * @return Collection<int, IsoStandard>
     */
    public function all(bool $onlyActive = true): Collection
    {
        return IsoStandard::query()
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('name')
            ->get();
    }

    /**
     * Find ISO standard by ID.
     */
    public function find(int $id): ?IsoStandard
    {
        return IsoStandard::query()->find($id);
    }

    /**
     * Find standard with its folder templates.
     */
    public function findWithTemplates(int $id): ?IsoStandard
    {
        return IsoStandard::query()
            ->with(['folderTemplates' => fn ($query) => $query->orderBy('sort_order')])
            ->find($id);
    }

    /**
     * Create a new ISO standard.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): IsoStandard
    {
        return IsoStandard::query()->create($data);
    }

    /**
     * Update an ISO standard.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $standard = $this->find($id);

        if (! $standard) {
            return false;
        }

        return $standard->update($data);
    }

    /**
     * Delete an ISO standard.
     */
    public function delete(int $id): bool
    {
        $standard = $this->find($id);

        if (! $standard) {
            return false;
        }

        return (bool) $standard->delete();
    }
}
