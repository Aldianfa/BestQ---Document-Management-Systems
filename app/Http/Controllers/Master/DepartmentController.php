<?php

namespace App\Http\Controllers\Master;

use App\Contract\Repositories\DepartmentRepositoryContract;
use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected DepartmentRepositoryContract $departmentRepository,
        protected OrganizationRepositoryContract $organizationRepository,
    ) {
    }

    /**
     * Store a newly created department under an organization.
     */
    public function store(Request $request, int $organizationId): RedirectResponse
    {
        $org = $this->organizationRepository->find($organizationId);
        if (! $org) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $this->departmentRepository->create([
            'organization_id' => $organizationId,
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', "Departemen '{$validated['name']}' berhasil ditambahkan ke organisasi.");
    }

    /**
     * Update the specified department.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $dept = $this->departmentRepository->find($id);
        if (! $dept) {
            abort(404, 'Departemen tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $this->departmentRepository->update($id, [
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Data departemen berhasil diperbarui.');
    }

    /**
     * Remove the specified department.
     */
    public function destroy(int $id): RedirectResponse
    {
        $dept = $this->departmentRepository->find($id);
        if (! $dept) {
            abort(404, 'Departemen tidak ditemukan.');
        }

        if ($dept->folderAssignments()->exists()) {
            return back()->with('error', 'Departemen tidak dapat dihapus karena telah memiliki penugasan folder proyek.');
        }

        $this->departmentRepository->delete($id);

        return back()->with('status', "Departemen '{$dept->name}' berhasil dihapus.");
    }
}
