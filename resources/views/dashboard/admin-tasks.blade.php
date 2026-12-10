@extends('layouts.app', [
    'title' => 'Tugas Saya',
    'breadcrumbs' => ['Tugas Saya' => null]
])

@section('content')
<div class="space-y-5">
    {{-- Compact Header + Project Filter + Summary Strip --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Tugas Saya — Antrean Review</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Daftar dokumen yang menunggu verifikasi Anda lintas proyek dan unit kerja.
                </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap shrink-0">
                @if($projects->count() > 1)
                    <form method="GET" action="{{ route('my-tasks.index') }}">
                        <select name="project_id"
                                onchange="this.form.submit()"
                                class="bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-blue-500 transition cursor-pointer max-w-xs">
                            <option value="">Semua Proyek ({{ $projects->count() }})</option>
                            @foreach($projects as $proj)
                                <option value="{{ $proj->id }}" {{ $selectedProject?->id === $proj->id ? 'selected' : '' }}>
                                    {{ $proj->project_name }} ({{ $proj->organization?->code }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <a href="{{ route('readiness.index', $selectedProject ? ['project_id' => $selectedProject->id] : []) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-xs font-semibold shadow-2xs transition">
                    <span>Rekap Kesiapan Unit</span>
                </a>
            </div>
        </div>

        {{-- 1-Row Priority Metrics (Mutually Exclusive) --}}
        <div class="px-5 py-2.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-3 flex-wrap text-xs">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $summary['new_submission_count'] > 0 ? 'bg-blue-50 border-blue-200 text-blue-800' : 'bg-white border-slate-200 text-slate-500' }}">
                    <span>Dokumen Baru</span>
                    <strong id="summary-new-count" class="font-bold">{{ $summary['new_submission_count'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $summary['resubmitted_count'] > 0 ? 'bg-indigo-50 border-indigo-200 text-indigo-800' : 'bg-white border-slate-200 text-slate-500' }}">
                    <span>Revisi Ulang</span>
                    <strong id="summary-resubmitted-count" class="font-bold">{{ $summary['resubmitted_count'] }}</strong>
                </span>
                <span class="text-slate-300">|</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 text-[11px] font-semibold">
                    <span>Menunggu Perbaikan PIC</span>
                    <strong id="summary-revision-waiting-count" class="font-bold {{ $summary['revision_waiting_count'] > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $summary['revision_waiting_count'] }}</strong>
                </span>
            </div>

            @if($summary['disconnected_projects_count'] > 0)
                <span class="text-[11px] font-semibold text-amber-700">
                    {{ $summary['disconnected_projects_count'] }} proyek belum terhubung Google Drive
                </span>
            @endif
        </div>
    </div>

    {{-- SECTION 1: PROYEK BELUM TERHUBUNG GOOGLE DRIVE (IF ANY) --}}
    @if($disconnectedProjects->isNotEmpty())
        <div class="bg-white border border-amber-200/90 rounded-2xl shadow-xs overflow-hidden">
            <div class="px-5 py-3 bg-amber-50/60 border-b border-amber-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-amber-900">Proyek Belum Terhubung Google Drive</h2>
                    <span class="text-xs font-semibold text-amber-700">({{ $disconnectedProjects->count() }})</span>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($disconnectedProjects as $proj)
                    <div class="px-5 py-3 hover:bg-slate-50/70 transition flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="font-semibold text-xs text-slate-900 truncate">{{ $proj->project_name }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ $proj->organization?->name }} ({{ $proj->organization?->code }}) • {{ $proj->isoStandard?->name }}
                            </div>
                        </div>
                        <a href="{{ route('projects.show', $proj->id) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-2xs transition shrink-0 self-start sm:self-center">
                            <span>Hubungkan Drive</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- SECTION 2: ANTREAN DOKUMEN MENUNGGU REVIEW --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-center gap-1.5 flex-wrap">
                <button type="button" onclick="filterAdminTasks('all')" data-task-filter="all"
                        class="admin-task-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs">
                    Semua Antrean (<span id="filter-count-all">{{ $summary['pending_count'] }}</span>)
                </button>
                <button type="button" onclick="filterAdminTasks('resubmitted')" data-task-filter="resubmitted"
                        class="admin-task-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                    Revisi Diajukan Ulang (<span id="filter-count-resubmitted">{{ $summary['resubmitted_count'] }}</span>)
                </button>
                <button type="button" onclick="filterAdminTasks('new')" data-task-filter="new"
                        class="admin-task-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                    Dokumen Baru (<span id="filter-count-new">{{ $summary['new_submission_count'] }}</span>)
                </button>
            </div>

            <div class="relative w-full md:w-64 shrink-0">
                <input type="text"
                       id="admin-task-search"
                       oninput="applyAdminTaskFilters()"
                       placeholder="Cari dokumen, unit, atau folder..."
                       class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 transition">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
        </div>

        <div id="admin-tasks-empty-all" class="{{ $pendingDocuments->isEmpty() ? '' : 'hidden' }} px-5 py-10 text-center text-xs text-slate-500">
            <svg class="w-8 h-8 mx-auto text-emerald-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <div class="font-semibold text-slate-700">Semua dokumen telah ditinjau.</div>
            <p class="text-slate-400 mt-0.5">Tidak ada antrean dokumen yang menunggu review saat ini.</p>
        </div>

        @if($pendingDocuments->isNotEmpty())
            <div id="admin-tasks-table-wrap">
                <table class="w-full table-fixed text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 uppercase tracking-wider font-semibold">
                            <th class="py-3 px-4">Dokumen &amp; Folder</th>
                            <th class="py-3 px-3 w-48">Unit, Proyek &amp; Masuk</th>
                            <th class="py-3 px-2 text-center w-32">Tipe Antrean</th>
                            <th class="py-3 px-4 text-right w-36">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($pendingDocuments as $item)
                            @php
                                $doc = $item['document'];
                                $typeKey = $item['is_resubmitted'] ? 'resubmitted' : 'new';
                                $targetUrl = $item['project_id']
                                    ? route('projects.show', $item['project_id']) . ($item['department_id'] ? '#dept-' . $item['department_id'] : '')
                                    : route('projects.index');
                            @endphp
                            <tr id="admin-task-row-{{ $doc->id }}"
                                class="admin-task-row hover:bg-slate-50/70 transition-colors"
                                data-doc-id="{{ $doc->id }}"
                                data-task-type="{{ $typeKey }}"
                                data-search="{{ strtolower($doc->document_name . ' ' . $item['folder_name'] . ' ' . $item['department_name'] . ' ' . $item['department_code'] . ' ' . $item['project_name']) }}">
                                <td class="py-3 px-4 align-top">
                                    <div class="font-bold text-slate-900 text-xs break-words leading-snug">{{ $doc->document_name }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1" title="{{ $item['folder_name'] }}">{{ $item['folder_name'] }}</div>
                                    @if($doc->clauses->isNotEmpty())
                                        <div class="mt-1 flex items-center gap-1 flex-wrap">
                                            @foreach($doc->clauses as $c)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                                                      title="{{ $c->clause_code }} - {{ $c->title }}">
                                                    {{ $c->clause_code }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3 px-3 align-top">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200/80 shrink-0">{{ $item['department_code'] }}</span>
                                        <span class="font-semibold text-slate-800 truncate" title="{{ $item['department_name'] }}">{{ $item['department_name'] }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 truncate mt-0.5" title="{{ $item['project_name'] }}">
                                        {{ $item['project_name'] }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 truncate mt-0.5">
                                        {{ ($doc->resubmitted_at ?? $doc->created_at)->format('d/m/Y') }} • {{ $doc->creator?->name ?? 'PIC Unit' }}
                                    </div>
                                </td>

                                <td class="py-3 px-2 text-center align-top whitespace-nowrap">
                                    @if($item['is_resubmitted'])
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                            <span>Revisi Ulang</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-blue-50 text-blue-800 border border-blue-200/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                            <span>Baru Masuk</span>
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-right align-top whitespace-nowrap">
                                    <button type="button"
                                            data-doc-id="{{ $doc->id }}"
                                            data-doc-name="{{ $doc->document_name }}"
                                            data-drive-url="{{ $doc->drive_url }}"
                                            data-doc-status="{{ $doc->status->value }}"
                                            data-review-notes="{{ $doc->review_notes ?? '' }}"
                                            data-dept-name="{{ $item['department_name'] }}"
                                            data-folder-name="{{ $item['folder_name'] }}"
                                            data-project-url="{{ $targetUrl }}"
                                            data-clause-ids='@json($item['clause_ids'])'
                                            data-default-clause-ids='@json($item['default_clause_ids'])'
                                            data-standard-clauses='@json($item['standard_clauses'])'
                                            onclick="openAdminTaskReviewModal(this)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-2xs transition cursor-pointer">
                                        <span>Periksa &amp; Review</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div id="admin-task-filter-empty" class="hidden py-8 text-center text-xs text-slate-400">
                    Tidak ada dokumen antrean yang sesuai dengan filter.
                </div>
            </div>
            <div id="admin-tasks-pagination" class="hidden px-5 py-3.5 border-t border-slate-100 bg-slate-50/40"></div>
        @endif
    </div>
</div>

{{-- MODAL: SIDE-BY-SIDE IN-APP DOCUMENT PREVIEW & REVIEW --}}
<div id="modal-side-by-side-review" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-2 sm:p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-6xl w-full h-[90vh] shadow-2xl flex flex-col overflow-hidden">
        {{-- Modal Topbar --}}
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-200/60 shadow-2xs">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15zM7 13h10v1.5H7V13zm0 3h10v1.5H7V16zm0-6h5v1.5H7V10z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 id="sb_modal_doc_title" class="text-sm font-bold text-slate-900 truncate max-w-md">Nama Dokumen</h3>
                        <span id="sb_modal_dept_badge" class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-100 text-blue-800">Unit</span>
                    </div>
                    <div id="sb_modal_folder_title" class="text-2xs text-slate-500 truncate max-w-md">Folder ISO</div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a id="sb_modal_project_link"
                   href="#"
                   class="hidden sm:inline-flex items-center gap-1 px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 transition"
                   title="Buka halaman detail proyek">
                    <span>Buka Proyek</span>
                </a>

                <a id="sb_modal_external_link"
                   href="#"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 transition"
                   title="Buka dokumen di tab baru Google Drive">
                    <span>Buka Tab Baru</span>
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                </a>

                <button type="button"
                        onclick="closeAdminTaskReviewModal()"
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-200 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Modal Body: Split Screen --}}
        <div class="flex-1 min-h-0 flex flex-col lg:flex-row divide-y lg:divide-y-0 lg:divide-x divide-slate-200">
            {{-- Left: In-App Google Drive Preview --}}
            <div class="flex-1 lg:w-7/12 xl:w-2/3 h-full bg-slate-900 flex flex-col relative">
                <div class="px-4 py-1.5 bg-slate-800 text-slate-300 text-[11px] font-medium flex items-center justify-between shrink-0">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span>Pratinjau Langsung Dokumen (Google Drive Embedded)</span>
                    </span>
                    <span class="text-2xs text-slate-400">Jika pratinjau terhalang izin akun, buka via tab baru</span>
                </div>

                <div class="flex-1 relative bg-slate-100">
                    <iframe id="sb_preview_iframe"
                            src=""
                            class="w-full h-full border-0"
                            allow="autoplay"></iframe>
                </div>
            </div>

            {{-- Right: Decision & ISO Clause Form --}}
            <div class="w-full lg:w-5/12 xl:w-1/3 h-full bg-slate-50/50 p-5 flex flex-col justify-between overflow-y-auto overscroll-contain">
                <form id="form-admin-task-review" onsubmit="submitAdminTaskReview(event)" method="POST" action="" class="space-y-4">
                    @csrf
                    <input type="hidden" name="sync_clauses" value="1">

                    <div>
                        <div class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-1.5">Evaluasi Kepatuhan Dokumen</div>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            Periksa kesesuaian isi dokumen pada pratinjau di samping kiri terhadap persyaratan klausul standar ISO.
                        </p>
                    </div>

                    {{-- Decision Radio Cards --}}
                    <div class="space-y-2.5">
                        <label class="relative flex flex-col p-3.5 border rounded-2xl cursor-pointer hover:bg-emerald-50/50 transition border-slate-200 bg-white has-checked:border-emerald-500 has-checked:bg-emerald-50/50 shadow-2xs">
                            <div class="flex items-center gap-2.5">
                                <input type="radio" name="status" value="approved" id="sb_status_approved" class="text-emerald-600 focus:ring-emerald-500 w-4 h-4" required>
                                <span class="text-xs font-bold text-emerald-950">Setujui Dokumen (Approved)</span>
                            </div>
                            <span class="text-[11px] text-slate-500 mt-1 pl-6 leading-relaxed">
                                Dokumen telah valid, lengkap, dan memenuhi standar klausul ISO yang ditentukan.
                            </span>
                        </label>

                        <label class="relative flex flex-col p-3.5 border rounded-2xl cursor-pointer hover:bg-amber-50/50 transition border-slate-200 bg-white has-checked:border-amber-500 has-checked:bg-amber-50/50 shadow-2xs">
                            <div class="flex items-center gap-2.5">
                                <input type="radio" name="status" value="needs_revision" id="sb_status_revision" class="text-amber-600 focus:ring-amber-500 w-4 h-4" required>
                                <span class="text-xs font-bold text-amber-950">Minta Revisi (Needs Revision)</span>
                            </div>
                            <span class="text-[11px] text-slate-500 mt-1 pl-6 leading-relaxed">
                                Terdapat kekurangan data, bukti dukung, atau format yang wajib diperbaiki unit kerja.
                            </span>
                        </label>
                    </div>

                    {{-- ISO Clauses Mapping Selector (Dynamic per Document's Standard) --}}
                    <div id="sb_clause_section" class="hidden p-3.5 bg-white border border-slate-200 rounded-2xl space-y-2.5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Klausul ISO Terkait
                            </label>
                            <span id="sb_clause_selected_count" class="text-[11px] font-semibold text-indigo-700">0 dipilih</span>
                        </div>

                        <div id="sb_selected_clauses_chips" class="flex items-center gap-1.5 flex-wrap min-h-[24px]">
                            <span class="text-[11px] text-slate-400 italic">Belum ada klausul dipilih</span>
                        </div>

                        <div class="relative">
                            <input type="text"
                                   id="sb_clause_search"
                                   oninput="filterAdminReviewClauseList(this.value)"
                                   placeholder="Cari kode atau judul klausul (mis. 9.2)..."
                                   class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>

                        <div id="sb_clause_checkbox_list" class="max-h-44 overflow-y-auto overscroll-contain border border-slate-200/80 rounded-xl p-1.5 space-y-1 bg-slate-50"></div>
                    </div>

                    {{-- Review Notes Field --}}
                    <div>
                        <label for="sb_review_notes_input" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Catatan Review &amp; Instruksi Perbaikan
                        </label>
                        <textarea id="sb_review_notes_input"
                                  name="review_notes"
                                  rows="4"
                                  placeholder="Tuliskan catatan detail atau masukan perbaikan untuk PIC unit kerja..."
                                  class="w-full bg-white border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
                        <p class="text-[11px] text-slate-400 mt-1">Wajib diisi apabila Anda meminta revisi berkas.</p>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="pt-3 border-t border-slate-200/80 flex items-center justify-end gap-3">
                        <button type="button"
                                onclick="closeAdminTaskReviewModal()"
                                class="bg-white hover:bg-slate-100 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-xs cursor-pointer transition">
                            Tutup
                        </button>
                        <button type="submit"
                                id="btn-submit-admin-review"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-xs cursor-pointer transition flex items-center gap-2">
                            <span>Simpan Keputusan Review</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- TOAST NOTIFICATION --}}
<div id="admin-toast-notification" class="fixed bottom-5 right-5 z-50 hidden transition-all duration-300">
    <div id="admin-toast-box" class="flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold bg-emerald-600 text-white">
        <span id="admin-toast-message">Notifikasi</span>
    </div>
</div>

<script>
    let currentAdminTaskFilter = 'all';
    let currentReviewingTaskDocId = null;

    function escapeAdminHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function convertDrivePreviewUrl(rawUrl) {
        if (!rawUrl) return '';
        const url = rawUrl.trim();
        if (url.includes('/preview')) return url;
        if (url.includes('drive.google.com/file/d/')) {
            return url.replace(/\/view(\?.*)?$/, '/preview');
        }
        if (url.includes('docs.google.com/') && url.includes('/edit')) {
            return url.replace(/\/edit(\?.*)?$/, '/preview');
        }
        return url;
    }

    function openAdminTaskReviewModal(btn) {
        const docId = Number(btn.getAttribute('data-doc-id'));
        const docName = btn.getAttribute('data-doc-name') || '';
        const driveUrl = btn.getAttribute('data-drive-url') || '';
        const docStatus = btn.getAttribute('data-doc-status') || 'pending';
        const reviewNotes = btn.getAttribute('data-review-notes') || '';
        const deptName = btn.getAttribute('data-dept-name') || 'Unit';
        const folderName = btn.getAttribute('data-folder-name') || 'Folder ISO';
        const projectUrl = btn.getAttribute('data-project-url') || '#';

        let clauseIds = [];
        let defaultClauseIds = [];
        let standardClauses = [];
        try { clauseIds = JSON.parse(btn.getAttribute('data-clause-ids') || '[]'); } catch (e) { clauseIds = []; }
        try { defaultClauseIds = JSON.parse(btn.getAttribute('data-default-clause-ids') || '[]'); } catch (e) { defaultClauseIds = []; }
        try { standardClauses = JSON.parse(btn.getAttribute('data-standard-clauses') || '[]'); } catch (e) { standardClauses = []; }

        currentReviewingTaskDocId = docId;

        const form = document.getElementById('form-admin-task-review');
        form.action = `/documents/${docId}/review`;
        document.getElementById('sb_modal_doc_title').textContent = docName;
        document.getElementById('sb_modal_dept_badge').textContent = deptName;
        document.getElementById('sb_modal_folder_title').textContent = folderName;
        document.getElementById('sb_modal_external_link').href = driveUrl;
        document.getElementById('sb_modal_project_link').href = projectUrl;
        document.getElementById('sb_review_notes_input').value = reviewNotes;
        document.getElementById('sb_preview_iframe').src = convertDrivePreviewUrl(driveUrl);

        document.getElementById('sb_status_approved').checked = docStatus === 'approved';
        document.getElementById('sb_status_revision').checked = docStatus === 'needs_revision';

        const clauseSection = document.getElementById('sb_clause_section');
        const clauseListEl = document.getElementById('sb_clause_checkbox_list');
        const searchEl = document.getElementById('sb_clause_search');
        if (searchEl) searchEl.value = '';

        if (standardClauses.length > 0) {
            const selectedSet = new Set(clauseIds.map(Number));
            const defaultSet = new Set(defaultClauseIds.map(Number));

            clauseListEl.innerHTML = standardClauses.map(c => {
                const cId = Number(c.id);
                const checked = selectedSet.has(cId) ? 'checked' : '';
                const isSuggested = defaultSet.has(cId);
                const hay = escapeAdminHtml(`${c.clause_code} ${c.title}`.toLowerCase());
                const code = escapeAdminHtml(c.clause_code);
                const title = escapeAdminHtml(c.title);

                return `
                    <label class="sb-clause-option flex items-start gap-2 px-2 py-1.5 rounded-lg hover:bg-white cursor-pointer text-xs"
                           data-search="${hay}"
                           data-clause-id="${cId}">
                        <input type="checkbox"
                               name="clause_ids[]"
                               value="${cId}"
                               data-clause-code="${code}"
                               data-clause-title="${title}"
                               ${checked}
                               onchange="renderAdminSelectedClauseChips()"
                               class="sb-clause-cb mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span class="min-w-0 flex-1 leading-snug">
                            <span class="font-mono font-bold text-indigo-700">${code}</span>
                            <span class="text-slate-700"> &mdash; ${title}</span>
                            ${isSuggested ? '<span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/70">Saran Folder</span>' : ''}
                        </span>
                    </label>
                `;
            }).join('');

            clauseSection.classList.remove('hidden');
            renderAdminSelectedClauseChips();
        } else {
            clauseListEl.innerHTML = '';
            clauseSection.classList.add('hidden');
        }

        document.getElementById('modal-side-by-side-review').classList.remove('hidden');
    }

    function closeAdminTaskReviewModal() {
        document.getElementById('modal-side-by-side-review').classList.add('hidden');
        document.getElementById('sb_preview_iframe').src = '';
    }

    function filterAdminReviewClauseList(query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll('#sb_clause_checkbox_list .sb-clause-option').forEach(opt => {
            const hay = opt.getAttribute('data-search') || '';
            opt.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    }

    function renderAdminSelectedClauseChips() {
        const container = document.getElementById('sb_selected_clauses_chips');
        const counter = document.getElementById('sb_clause_selected_count');
        if (!container) return;

        const checked = Array.from(document.querySelectorAll('#sb_clause_checkbox_list .sb-clause-cb:checked'));
        if (counter) counter.textContent = `${checked.length} dipilih`;

        if (checked.length === 0) {
            container.innerHTML = '<span class="text-[11px] text-slate-400 italic">Belum ada klausul dipilih</span>';
            return;
        }

        container.innerHTML = checked.map(cb => {
            const id = Number(cb.value);
            const code = escapeAdminHtml(cb.getAttribute('data-clause-code') || '');
            const title = escapeAdminHtml(cb.getAttribute('data-clause-title') || '');
            return `
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80" title="${code} - ${title}">
                    <span>${code}</span>
                    <button type="button" onclick="uncheckAdminReviewClause(${id})" class="text-indigo-400 hover:text-indigo-800 cursor-pointer leading-none ml-0.5" aria-label="Hapus klausul ${code}">&times;</button>
                </span>
            `;
        }).join('');
    }

    function uncheckAdminReviewClause(clauseId) {
        const cb = document.querySelector(`#sb_clause_checkbox_list .sb-clause-cb[value="${clauseId}"]`);
        if (cb) {
            cb.checked = false;
            renderAdminSelectedClauseChips();
        }
    }

    async function submitAdminTaskReview(e) {
        e.preventDefault();
        const form = document.getElementById('form-admin-task-review');
        const submitBtn = document.getElementById('btn-submit-admin-review');
        const originalHtml = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>Menyimpan...</span>';

        const formData = new FormData(form);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || formData.get('_token')
                },
                body: formData
            });

            if (response.ok) {
                const data = await response.json();
                closeAdminTaskReviewModal();
                showAdminToast(data.message || 'Keputusan review berhasil disimpan.', 'success');

                const reviewedRow = document.getElementById(`admin-task-row-${currentReviewingTaskDocId}`);
                if (reviewedRow) {
                    reviewedRow.remove();
                }

                if (data.status === 'needs_revision') {
                    const revWaitingEl = document.getElementById('summary-revision-waiting-count');
                    if (revWaitingEl) {
                        const nextVal = (parseInt(revWaitingEl.textContent || '0', 10) || 0) + 1;
                        revWaitingEl.textContent = String(nextVal);
                        revWaitingEl.classList.remove('text-slate-700');
                        revWaitingEl.classList.add('text-amber-700');
                    }
                }

                recalculateAdminTaskQueueCounters();
                applyAdminTaskFilters();
            } else {
                const errData = await response.json().catch(() => null);
                const errMsg = errData?.message || errData?.errors?.review_notes?.[0] || 'Terjadi kesalahan saat menyimpan review.';
                showAdminToast(errMsg, 'error');
            }
        } catch (err) {
            form.submit();
            return;
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
        }
    }

    function recalculateAdminTaskQueueCounters() {
        const rows = Array.from(document.querySelectorAll('.admin-task-row'));
        const total = rows.length;
        const resubmitted = rows.filter(r => r.getAttribute('data-task-type') === 'resubmitted').length;
        const newCount = total - resubmitted;

        const elNewSummary = document.getElementById('summary-new-count');
        const elResubSummary = document.getElementById('summary-resubmitted-count');
        const elAllFilter = document.getElementById('filter-count-all');
        const elResubFilter = document.getElementById('filter-count-resubmitted');
        const elNewFilter = document.getElementById('filter-count-new');

        if (elNewSummary) elNewSummary.textContent = String(newCount);
        if (elResubSummary) elResubSummary.textContent = String(resubmitted);
        if (elAllFilter) elAllFilter.textContent = String(total);
        if (elResubFilter) elResubFilter.textContent = String(resubmitted);
        if (elNewFilter) elNewFilter.textContent = String(newCount);

        if (total === 0) {
            document.getElementById('admin-tasks-table-wrap')?.classList.add('hidden');
            document.getElementById('admin-tasks-pagination')?.classList.add('hidden');
            document.getElementById('admin-tasks-empty-all')?.classList.remove('hidden');
        }
    }

    function showAdminToast(message, type = 'success') {
        const toast = document.getElementById('admin-toast-notification');
        const box = document.getElementById('admin-toast-box');
        const msg = document.getElementById('admin-toast-message');
        if (!toast || !box || !msg) return;

        msg.textContent = message;
        box.className = type === 'error'
            ? 'flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold bg-rose-600 text-white'
            : 'flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold bg-emerald-600 text-white';

        toast.classList.remove('hidden');
        setTimeout(() => toast.classList.add('hidden'), 4000);
    }

    function filterAdminTasks(type) {
        currentAdminTaskFilter = type;

        document.querySelectorAll('.admin-task-filter-btn').forEach(btn => {
            if (btn.getAttribute('data-task-filter') === type) {
                btn.className = 'admin-task-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs';
            } else {
                btn.className = 'admin-task-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80';
            }
        });

        applyAdminTaskFilters();
    }

    function applyAdminTaskFilters() {
        const query = (document.getElementById('admin-task-search')?.value || '').toLowerCase().trim();
        let visible = 0;

        document.querySelectorAll('.admin-task-row').forEach(row => {
            const rowType = row.getAttribute('data-task-type');
            const rowText = row.getAttribute('data-search') || '';
            const matchType = currentAdminTaskFilter === 'all' || rowType === currentAdminTaskFilter;
            const matchSearch = query === '' || rowText.includes(query);

            if (matchType && matchSearch) {
                row.classList.remove('hidden');
                visible++;
            } else {
                row.classList.add('hidden');
            }
        });

        const emptyNotice = document.getElementById('admin-task-filter-empty');
        if (emptyNotice) {
            if (visible === 0 && document.querySelectorAll('.admin-task-row').length > 0) {
                emptyNotice.classList.remove('hidden');
            } else {
                emptyNotice.classList.add('hidden');
            }
        }

        window.BestQPaginator?.refresh('admin-tasks', true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        window.BestQPaginator?.register({
            id: 'admin-tasks',
            itemSelector: '.admin-task-row',
            barId: 'admin-tasks-pagination',
            perPage: 10,
            itemLabel: 'dokumen',
        });
    });
</script>
@endsection
