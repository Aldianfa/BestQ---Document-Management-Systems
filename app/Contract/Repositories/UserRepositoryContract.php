<?php

namespace App\Contract\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryContract
{
    /**
     * Get all users with organization and department relations.
     *
     * @return Collection<int, User>
     */
    public function all(): Collection;

    /**
     * Find user by ID.
     */
    public function find(int $id): ?User;

    /**
     * Create a new user.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): User;

    /**
     * Update user details.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool;

    /**
     * Delete a user.
     */
    public function delete(int $id): bool;
}
