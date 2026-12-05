<?php

namespace App\Http\Controllers\Master;

use App\Contract\Repositories\IsoStandardRepositoryContract;
use App\Http\Controllers\Controller;
use App\Models\IsoStandardClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IsoStandardClauseController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected IsoStandardRepositoryContract $isoStandardRepository,
    ) {
    }

    /**
     * Store a newly created ISO clause under a standard.
     */
    public function store(Request $request, int $isoStandardId): RedirectResponse
    {
        $standard = $this->isoStandardRepository->find($isoStandardId);
        if (! $standard) {
            abort(404, 'Standar ISO tidak ditemukan.');
        }

        $validated = $request->validate([
            'clause_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('iso_standard_clauses', 'clause_code')
                    ->where('iso_standard_id', $isoStandardId),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_mandatory' => ['boolean'],
            'min_documents' => ['required', 'integer', 'min:1', 'max:50'],
            'sort_order' => ['nullable', 'integer'],
        ], [
            'clause_code.unique' => 'Kode klausul tersebut sudah terdaftar pada standar ISO ini.',
            'min_documents.min' => 'Target minimal dokumen tidak boleh kurang dari 1.',
        ]);

        IsoStandardClause::query()->create([
            'iso_standard_id' => $isoStandardId,
            'clause_code' => trim($validated['clause_code']),
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_mandatory' => $request->boolean('is_mandatory', true),
            'min_documents' => (int) $validated['min_documents'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return back()->with('status', "Klausul '{$validated['clause_code']} - {$validated['title']}' berhasil ditambahkan.");
    }

    /**
     * Update an existing ISO clause.
     */
    public function update(Request $request, IsoStandardClause $clause): RedirectResponse
    {
        $validated = $request->validate([
            'clause_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('iso_standard_clauses', 'clause_code')
                    ->where('iso_standard_id', $clause->iso_standard_id)
                    ->ignore($clause->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_mandatory' => ['boolean'],
            'min_documents' => ['required', 'integer', 'min:1', 'max:50'],
            'sort_order' => ['nullable', 'integer'],
        ], [
            'clause_code.unique' => 'Kode klausul tersebut sudah terdaftar pada standar ISO ini.',
            'min_documents.min' => 'Target minimal dokumen tidak boleh kurang dari 1.',
        ]);

        $clause->update([
            'clause_code' => trim($validated['clause_code']),
            'title' => trim($validated['title']),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'is_mandatory' => $request->boolean('is_mandatory'),
            'min_documents' => (int) $validated['min_documents'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return back()->with('status', "Klausul '{$clause->clause_code}' berhasil diperbarui.");
    }

    /**
     * Remove an ISO clause if not referenced by any active document.
     */
    public function destroy(IsoStandardClause $clause): RedirectResponse
    {
        if ($clause->documents()->exists()) {
            return back()->with('error', "Klausul '{$clause->clause_code}' tidak dapat dihapus karena masih tertaut pada dokumen proyek aktif.");
        }

        $code = $clause->clause_code;
        $clause->delete();

        return back()->with('status', "Klausul '{$code}' berhasil dihapus.");
    }
}
