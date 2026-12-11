<?php

namespace App\Http\Controllers\Master;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Contract\Repositories\UserRepositoryContract;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\IsoProject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected UserRepositoryContract $userRepository,
        protected OrganizationRepositoryContract $organizationRepository,
        protected DepartmentRepositoryContract $departmentRepository,
    ) {
    }

    /**
     * Display a listing of system users.
     */
    public function index(): View
    {
        $users = $this->userRepository->all()->load(['assignedProjects', 'assignedClientProjects']);
        $organizations = $this->organizationRepository->all(true);
        $projects = IsoProject::query()
            ->select(['id', 'project_name', 'organization_id'])
            ->orderBy('project_name')
            ->get();

        return view('master.users.index', compact('users', 'organizations', 'projects'));
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', new Enum(UserRole::class)],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'project_ids' => ['nullable', 'array'],
            'project_ids.*' => ['integer', 'exists:iso_projects,id'],
        ]);

        $role = UserRole::from($validated['role']);
        $isClientRole = in_array($role, [UserRole::OrganizationAdmin, UserRole::DepartmentPic], true);
        $organizationId = $isClientRole ? ($validated['organization_id'] ?? null) : null;
        $departmentId = $role === UserRole::DepartmentPic ? ($validated['department_id'] ?? null) : null;
        $validProjectIds = $this->resolveValidatedClientProjectIds(
            role: $role,
            organizationId: $organizationId ? (int) $organizationId : null,
            projectIds: $validated['project_ids'] ?? [],
        );

        /** @var User $created */
        $created = $this->userRepository->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'organization_id' => $organizationId,
            'department_id' => $departmentId,
        ]);

        $created->assignedClientProjects()->sync($validProjectIds);

        return redirect()->route('master.users.index')
            ->with('status', "Pengguna '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $user = $this->userRepository->find($id);

        if (! $user) {
            abort(404, 'Pengguna tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $id],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', new Enum(UserRole::class)],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'project_ids' => ['nullable', 'array'],
            'project_ids.*' => ['integer', 'exists:iso_projects,id'],
        ]);

        $role = UserRole::from($validated['role']);
        $isClientRole = in_array($role, [UserRole::OrganizationAdmin, UserRole::DepartmentPic], true);
        $organizationId = $isClientRole ? ($validated['organization_id'] ?? null) : null;
        $departmentId = $role === UserRole::DepartmentPic ? ($validated['department_id'] ?? null) : null;
        $validProjectIds = $this->resolveValidatedClientProjectIds(
            role: $role,
            organizationId: $organizationId ? (int) $organizationId : null,
            projectIds: $validated['project_ids'] ?? [],
        );

        $payload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'organization_id' => $organizationId,
            'department_id' => $departmentId,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $this->userRepository->update($id, $payload);

        if (! $isClientRole) {
            $user->assignedClientProjects()->sync([]);
        } elseif ($request->has('sync_project_ids')) {
            $user->assignedClientProjects()->sync($validProjectIds);
        }

        return back()->with('status', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Validate that client project assignments strictly belong to the user's own organization.
     *
     * @param list<int|string> $projectIds
     * @return list<int>
     */
    protected function resolveValidatedClientProjectIds(UserRole $role, ?int $organizationId, array $projectIds): array
    {
        $normalizedIds = array_values(array_unique(array_map('intval', $projectIds)));
        if (empty($normalizedIds)) {
            return [];
        }

        if (! in_array($role, [UserRole::OrganizationAdmin, UserRole::DepartmentPic], true) || ! $organizationId) {
            return [];
        }

        $matchingIds = IsoProject::query()
            ->whereIn('id', $normalizedIds)
            ->where('organization_id', $organizationId)
            ->pluck('id')
            ->all();

        if (count($matchingIds) !== count($normalizedIds)) {
            throw ValidationException::withMessages([
                'project_ids' => 'Proyek yang dipilih harus berasal dari organisasi/kampus pengguna tersebut.',
            ]);
        }

        return $matchingIds;
    }

    /**
     * Remove the specified user.
     */
    public function destroy(int $id): RedirectResponse
    {
        $user = $this->userRepository->find($id);

        if (! $user) {
            abort(404, 'Pengguna tidak ditemukan.');
        }

        if (auth()->id() === $id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $this->userRepository->delete($id);

        return redirect()->route('master.users.index')
            ->with('status', "Pengguna '{$user->name}' berhasil dihapus.");
    }
}
