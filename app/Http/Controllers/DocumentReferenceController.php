<?php

namespace App\Http\Controllers;

use App\Contract\Repositories\IsoProjectDepartmentFolderRepositoryContract;
use App\Contract\Repositories\IsoProjectFolderDocumentRepositoryContract;
use App\Services\ProjectFolderDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use RuntimeException;

class DocumentReferenceController extends Controller
{
    private const ALLOWED_MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,csv,txt';

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected IsoProjectDepartmentFolderRepositoryContract $assignmentRepository,
        protected IsoProjectFolderDocumentRepositoryContract $documentRepository,
        protected ProjectFolderDocumentService $documentService,
    ) {
    }

    /**
     * Store a newly uploaded Google Drive document (or legacy manual URL link).
     */
    public function store(Request $request, int $assignmentId): RedirectResponse
    {
        $assignment = $this->assignmentRepository->find($assignmentId);
        if (! $assignment) {
            abort(404, 'Penugasan folder tidak ditemukan.');
        }

        Gate::authorize('manageDocuments', $assignment);

        if ($request->hasFile('document_file') || ! $request->filled('drive_url')) {
            $validated = $request->validate([
                'document_name' => ['nullable', 'string', 'max:255'],
                'document_file' => ['required', 'file', 'max:20480', 'mimes:' . self::ALLOWED_MIMES],
                'description' => ['nullable', 'string', 'max:1000'],
            ], [
                'document_file.required' => 'Berkas dokumen wajib dipilih untuk diunggah.',
                'document_file.max' => 'Ukuran berkas maksimal 20 MB.',
                'document_file.mimes' => 'Format berkas tidak didukung. Gunakan PDF, Word, Excel, PowerPoint, gambar, CSV, atau TXT.',
            ]);

            try {
                $this->documentService->uploadDocument(
                    departmentFolderId: $assignmentId,
                    file: $request->file('document_file'),
                    data: $validated,
                    userId: Auth::id(),
                );

                return back()->with('status', 'Berkas dokumen berhasil diunggah ke Google Drive dan didaftarkan ke folder ini.');
            } catch (InvalidArgumentException|RuntimeException $e) {
                return back()->withInput()->withErrors(['document_file' => $e->getMessage()]);
            }
        }

        $validated = $request->validate([
            'document_name' => ['required', 'string', 'max:255'],
            'drive_url' => ['required', 'url'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->documentService->addDocument(
                $assignmentId,
                $validated,
                Auth::id()
            );

            return back()->with('status', 'Tautan dokumen Google Drive berhasil didaftarkan ke folder ini.');
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['drive_url' => $e->getMessage()]);
        }
    }

    /**
     * Update an existing document metadata, link, or replacement file.
     */
    public function update(Request $request, int $documentId): RedirectResponse
    {
        $document = $this->documentRepository->find($documentId);
        if (! $document) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        Gate::authorize('update', $document);

        $validated = $request->validate([
            'document_name' => ['required', 'string', 'max:255'],
            'document_file' => ['nullable', 'file', 'max:20480', 'mimes:' . self::ALLOWED_MIMES],
            'drive_url' => ['nullable', 'url'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'document_file.max' => 'Ukuran berkas maksimal 20 MB.',
            'document_file.mimes' => 'Format berkas tidak didukung. Gunakan PDF, Word, Excel, PowerPoint, gambar, CSV, atau TXT.',
        ]);

        try {
            $this->documentService->updateDocument(
                documentId: $documentId,
                data: $validated,
                userId: Auth::id(),
                replacementFile: $request->file('document_file'),
            );

            return back()->with('status', 'Data dokumen berhasil diperbarui.');
        } catch (InvalidArgumentException|RuntimeException $e) {
            $field = $request->hasFile('document_file') ? 'document_file' : 'drive_url';

            return back()->withInput()->withErrors([$field => $e->getMessage()]);
        }
    }

    /**
     * Remove a document reference from ISO DMS.
     */
    public function destroy(int $documentId): RedirectResponse
    {
        $document = $this->documentRepository->find($documentId);
        if (! $document) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        Gate::authorize('delete', $document);

        try {
            $this->documentService->deleteDocument($documentId, Auth::id());

            return back()->with('status', 'Referensi dokumen berhasil dihapus dari sistem ISO DMS. (File asli Anda di Google Drive tetap aman dan tidak terhapus).');
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
