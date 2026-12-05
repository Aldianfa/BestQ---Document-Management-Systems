<?php

namespace App\Http\Controllers\Master;

use App\Contract\Repositories\IsoStandardFolderRepositoryContract;
use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IsoStandardController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected IsoStandardRepositoryContract $isoStandardRepository,
        protected IsoStandardFolderRepositoryContract $folderTemplateRepository,
    ) {
    }

    /**
     * Display a listing of master ISO standards.
     */
    public function index(): View
    {
        $standards = $this->isoStandardRepository->all(false);

        return view('master.iso-standards.index', compact('standards'));
    }

    /**
     * Store a newly created ISO standard.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:iso_standards,code'],
            'version' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $this->isoStandardRepository->create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'version' => isset($validated['version']) ? trim($validated['version']) : null,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('master.iso-standards.index')
            ->with('status', "Standar ISO '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Display standard details and folder templates management.
     */
    public function show(int $id): View
    {
        $standard = $this->isoStandardRepository->find($id);

        if (! $standard) {
            abort(404, 'Standar ISO tidak ditemukan.');
        }

        $templates = $this->folderTemplateRepository->getByStandard($id);
        $clauses = $standard->clauses()
            ->withCount(['standardFolders', 'documents'])
            ->get();

        return view('master.iso-standards.show', compact('standard', 'templates', 'clauses'));
    }

    /**
     * Update the specified ISO standard.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $standard = $this->isoStandardRepository->find($id);

        if (! $standard) {
            abort(404, 'Standar ISO tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:iso_standards,code,' . $id],
            'version' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $this->isoStandardRepository->update($id, [
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'version' => isset($validated['version']) ? trim($validated['version']) : null,
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Data standar ISO berhasil diperbarui.');
    }

    /**
     * Remove the specified ISO standard.
     */
    public function destroy(int $id): RedirectResponse
    {
        $standard = $this->isoStandardRepository->find($id);

        if (! $standard) {
            abort(404, 'Standar ISO tidak ditemukan.');
        }

        if ($standard->projects()->exists()) {
            return back()->with('error', 'Standar ISO tidak dapat dihapus karena telah digunakan dalam proyek ISO aktif.');
        }

        $this->isoStandardRepository->delete($id);

        return redirect()->route('master.iso-standards.index')
            ->with('status', "Standar ISO '{$standard->name}' berhasil dihapus.");
    }
}
