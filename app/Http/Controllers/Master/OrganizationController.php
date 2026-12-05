<?php

namespace App\Http\Controllers\Master;

use App\Contract\Repositories\OrganizationRepositoryContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected OrganizationRepositoryContract $organizationRepository,
    ) {
    }

    /**
     * Display a listing of master organizations.
     */
    public function index(): View
    {
        $organizations = $this->organizationRepository->all(false);

        return view('master.organizations.index', compact('organizations'));
    }

    /**
     * Store a newly created organization.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:organizations,code'],
            'is_active' => ['boolean'],
        ]);

        $this->organizationRepository->create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('master.organizations.index')
            ->with('status', "Organisasi '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Display organization details and department management.
     */
    public function show(int $id): View
    {
        $organization = $this->organizationRepository->findWithDepartments($id);

        if (! $organization) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        return view('master.organizations.show', compact('organization'));
    }

    /**
     * Update the specified organization.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $organization = $this->organizationRepository->find($id);

        if (! $organization) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:organizations,code,' . $id],
            'is_active' => ['boolean'],
        ]);

        $this->organizationRepository->update($id, [
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Data organisasi berhasil diperbarui.');
    }

    /**
     * Remove the specified organization.
     */
    public function destroy(int $id): RedirectResponse
    {
        $organization = $this->organizationRepository->find($id);

        if (! $organization) {
            abort(404, 'Organisasi tidak ditemukan.');
        }

        if ($organization->projects()->exists()) {
            return back()->with('error', 'Organisasi tidak dapat dihapus karena telah memiliki proyek ISO yang terdaftar.');
        }

        $this->organizationRepository->delete($id);

        return redirect()->route('master.organizations.index')
            ->with('status', "Organisasi '{$organization->name}' berhasil dihapus.");
    }
}
