<?php

namespace App\Http\Controllers\Master;

use App\Contract\Repositories\IsoStandardFolderRepositoryContract;
use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Http\Controllers\Controller;
use App\Models\IsoStandardClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IsoStandardFolderController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected IsoStandardFolderRepositoryContract $folderTemplateRepository,
        protected IsoStandardRepositoryContract $isoStandardRepository,
    ) {
    }

    /**
     * Store a newly created folder template under an ISO standard.
     */
    public function store(Request $request, int $isoStandardId): RedirectResponse
    {
        $standard = $this->isoStandardRepository->find($isoStandardId);
        if (! $standard) {
            abort(404, 'Standar ISO tidak ditemukan.');
        }

        $validated = $request->validate([
            'folder_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_required' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
            'clause_ids' => ['nullable', 'array'],
            'clause_ids.*' => ['integer'],
        ]);

        $template = $this->folderTemplateRepository->create([
            'iso_standard_id' => $isoStandardId,
            'folder_name' => trim($validated['folder_name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_required' => $request->boolean('is_required'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        $validClauseIds = IsoStandardClause::query()
            ->where('iso_standard_id', $isoStandardId)
            ->whereIn('id', $validated['clause_ids'] ?? [])
            ->pluck('id')
            ->all();

        $template->clauses()->sync($validClauseIds);

        return back()->with('status', "Template folder '{$validated['folder_name']}' berhasil ditambahkan ke standar.");
    }

    /**
     * Update the specified folder template.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $template = $this->folderTemplateRepository->find($id);
        if (! $template) {
            abort(404, 'Template folder tidak ditemukan.');
        }

        $validated = $request->validate([
            'folder_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_required' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
            'clause_ids' => ['nullable', 'array'],
            'clause_ids.*' => ['integer'],
        ]);

        $this->folderTemplateRepository->update($id, [
            'folder_name' => trim($validated['folder_name']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_required' => $request->boolean('is_required'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        $validClauseIds = IsoStandardClause::query()
            ->where('iso_standard_id', $template->iso_standard_id)
            ->whereIn('id', $validated['clause_ids'] ?? [])
            ->pluck('id')
            ->all();

        $template->clauses()->sync($validClauseIds);

        return back()->with('status', 'Template folder berhasil diperbarui.');
    }

    /**
     * Remove the specified folder template.
     */
    public function destroy(int $id): RedirectResponse
    {
        $template = $this->folderTemplateRepository->find($id);
        if (! $template) {
            abort(404, 'Template folder tidak ditemukan.');
        }

        if ($template->projectFolders()->exists()) {
            return back()->with('error', 'Template folder tidak dapat dihapus karena telah di-instansiasi ke dalam proyek ISO aktif.');
        }

        $this->folderTemplateRepository->delete($id);

        return back()->with('status', "Template folder '{$template->folder_name}' berhasil dihapus.");
    }
}
