<?php

namespace App\Http\Controllers\Master;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Contract\Repositories\UserRepositoryContract;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Enum;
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
        $users = $this->userRepository->all();
        $organizations = $this->organizationRepository->all(true);

        return view('master.users.index', compact('users', 'organizations'));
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
        ]);

        $this->userRepository->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'organization_id' => $validated['organization_id'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
        ]);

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
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'organization_id' => $validated['organization_id'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $this->userRepository->update($id, $payload);

        return back()->with('status', 'Data pengguna berhasil diperbarui.');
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
