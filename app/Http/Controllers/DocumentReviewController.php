<?php

namespace App\Http\Controllers;

use App\Enums\DocumentReviewStatus;
use App\Models\IsoProjectFolderDocument;
use App\Services\ReviewDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use RuntimeException;

class DocumentReviewController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ReviewDocumentService $reviewService,
    ) {
    }

    /**
     * Submit review result (Approve or Request Revision) for a document.
     */
    public function review(Request $request, IsoProjectFolderDocument $document): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Gate::authorize('review', $document);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,needs_revision'],
            'review_notes' => ['nullable', 'string', 'max:2000', 'required_if:status,needs_revision'],
            'sync_clauses' => ['nullable', 'boolean'],
            'clause_ids' => ['nullable', 'array'],
            'clause_ids.*' => ['integer'],
        ], [
            'status.required' => 'Keputusan review wajib dipilih.',
            'review_notes.required_if' => 'Catatan revisi wajib diisi jika Anda meminta perbaikan berkas.',
        ]);

        try {
            $statusEnum = DocumentReviewStatus::from($validated['status']);
            $clauseIds = $request->boolean('sync_clauses') || $request->has('clause_ids')
                ? ($validated['clause_ids'] ?? [])
                : null;

            $updatedDocument = $this->reviewService->review(
                document: $document,
                reviewer: Auth::user(),
                status: $statusEnum,
                notes: $validated['review_notes'] ?? null,
                clauseIds: $clauseIds,
            );

            $msg = $statusEnum === DocumentReviewStatus::Approved
                ? "Dokumen '{$document->document_name}' berhasil diverifikasi dan disetujui."
                : "Catatan revisi untuk dokumen '{$document->document_name}' berhasil dikirim ke unit terkait.";

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'status' => $statusEnum->value,
                    'status_label' => $statusEnum->label(),
                    'reviewer_name' => Auth::user()->name,
                    'reviewed_at' => now()->format('d/m/Y H:i'),
                    'review_notes' => $validated['review_notes'] ?? null,
                    'clauses' => $updatedDocument->clauses->map(fn ($clause) => [
                        'id' => $clause->id,
                        'clause_code' => $clause->clause_code,
                        'title' => $clause->title,
                    ])->values()->all(),
                ]);
            }

            return back()->with('status', $msg);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->withErrors(['review_notes' => $e->getMessage()]);
        }
    }

    /**
     * Resubmit a revised document reference for re-review, optionally uploading a new file to Google Drive.
     */
    public function resubmit(Request $request, IsoProjectFolderDocument $document): RedirectResponse
    {
        Gate::authorize('resubmit', $document);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'document_file' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,csv,txt'],
        ], [
            'document_file.max' => 'Ukuran berkas revisi maksimal 20 MB.',
            'document_file.mimes' => 'Format berkas tidak didukung. Gunakan PDF, Word, Excel, PowerPoint, gambar, CSV, atau TXT.',
        ]);

        try {
            $this->reviewService->resubmit(
                document: $document,
                user: Auth::user(),
                notes: $validated['notes'] ?? null,
                file: $request->file('document_file'),
            );

            return back()->with('status', "Berkas dokumen '{$document->document_name}' berhasil diajukan ulang untuk ditinjau.");
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
