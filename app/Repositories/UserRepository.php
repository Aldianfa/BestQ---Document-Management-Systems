<?php

namespace App\Repositories;

use App\Contract\Repositories\UserRepositoryContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryContract
{
    /**
     * Get all users with organization and department relations.
     *
     * @return Collection<int, User>
     */
    public function all(): Collection
    {
        return User::query()
            ->with(['organization', 'department'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Find user by ID.
     */
    public function find(int $id): ?User
    {
        return User::query()
            ->with(['organization', 'department'])
            ->find($id);
    }

    /**
     * Create a new user.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    /**
     * Update user details.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $user = $this->find($id);

        if (! $user) {
            return false;
        }

        return $user->update($data);
    }

    /**
     * Delete a user.
     */
    public function delete(int $id): bool
    {
        $user = $this->find($id);

        if (! $user) {
            return false;
        }

        return (bool) $user->delete();
    }
}
