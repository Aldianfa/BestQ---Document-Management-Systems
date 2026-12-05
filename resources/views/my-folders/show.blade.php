@php
    $pFolder = $assignment->projectFolder;
    $project = $pFolder?->isoProject;
    $dept = $assignment->department;
    $isStd = $pFolder?->isStandard();
    $isReq = $isStd && $pFolder?->isoStandardFolder?->is_required;
    $driveConnection = $project?->googleDriveConnection;
    $driveConnected = $driveConnection !== null;
@endphp

@extends('layouts.app', [
    'title' => $pFolder?->folder_name . ' - ' . $dept?->name,
    'breadcrumbs' => [
        'Drive Dokumen ISO' => route('my-folders.index', ['project_id' => $project?->id]),
        $pFolder?->folder_name => null
    ]
])

@section('content')
<div class="space-y-6">
    
    {{-- Google Drive Header & Path Bar --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            {{-- Context Info Chips --}}
            <div class="flex items-center gap-2 mb-2 flex-wrap text-xs">
                <span class="text-slate-500 font-medium">{{ $project?->project_name }}</span>
                <span class="text-slate-300">•</span>
                <span class="text-emerald-700 font-semibold bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200/60">{{ $dept?->name }}</span>
            </div>

            <div class="flex items-center gap-3">
                {{-- Folder Icon --}}
                @if($isReq)
                    <div class="w-10 h-8 shrink-0 text-blue-600">
                        <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                            <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#1A73E8" fill-opacity="0.2"/>
                            <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#1A73E8"/>
                        </svg>
                    </div>
                @elseif($isStd)
                    <div class="w-10 h-8 shrink-0 text-amber-500">
                        <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                            <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#F4B400" fill-opacity="0.2"/>
                            <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#F4B400"/>
                        </svg>
                    </div>
                @else
                    <div class="w-10 h-8 shrink-0 text-purple-600">
                        <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                            <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#9333EA" fill-opacity="0.2"/>
                            <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#9333EA"/>
                        </svg>
                    </div>
                @endif

                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                    {{ $pFolder?->folder_name }}
                </h1>
            </div>

            @if($pFolder?->description)
                <p class="text-xs text-slate-500 mt-2 max-w-3xl leading-relaxed">
                    {{ $pFolder->description }}
                </p>
            @endif

            @php
                $folderDefaultClauses = $pFolder?->isoStandardFolder?->clauses ?? collect();
            @endphp
            @if($folderDefaultClauses->isNotEmpty())
                <div class="mt-2.5 flex items-center gap-1.5 flex-wrap">
                    <span class="text-[11px] font-semibold text-slate-400">Klausul Folder:</span>
                    @foreach($folderDefaultClauses as $clause)
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                              title="{{ $clause->clause_code }} - {{ $clause->title }}">
                            {{ $clause->clause_code }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Primary Action Buttons --}}
        <div class="flex items-center gap-2 flex-wrap shrink-0">
            @if($assignment->drive_folder_url)
                <a href="{{ $assignment->drive_folder_url }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="bg-white hover:bg-slate-50 text-slate-700 font-semibold py-2.5 px-3.5 rounded-xl border border-slate-200/90 shadow-2xs transition text-xs flex items-center gap-1.5 whitespace-nowrap">
                    <span>Buka Folder di Drive</span>
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                </a>
            @endif

            @if($driveConnected)
                <button type="button" 
                        onclick="document.getElementById('modal-add-document').classList.remove('hidden')"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Unggah Dokumen</span>
                </button>
            @else
                <button type="button"
                        disabled
                        title="Proyek belum terhubung ke Google Drive"
                        class="bg-slate-200 text-slate-500 font-semibold py-2.5 px-4 rounded-xl text-sm flex items-center gap-2 cursor-not-allowed whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Unggah Dokumen</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Google Drive Connection Status Banner --}}
    @if($driveConnected)
        <div class="bg-blue-50/60 border border-blue-200/80 p-4 rounded-2xl text-xs text-blue-950 flex items-start gap-3 shadow-2xs">
            <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                </svg>
            </div>
            <div class="leading-relaxed">
                <strong class="font-bold text-blue-900">Terhubung ke Google Drive Instansi ({{ $driveConnection->google_email }}):</strong>
                Berkas yang Anda unggah di sini akan otomatis tersimpan di folder Google Drive proyek dan diatur izin bacanya untuk keperluan review konsultan. Menghapus dokumen di aplikasi ini tidak akan menghapus berkas fisik di Google Drive.
            </div>
        </div>
    @else
        <div class="bg-amber-50/80 border border-amber-200 p-4 rounded-2xl text-xs text-amber-950 flex items-start gap-3 shadow-2xs">
            <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="leading-relaxed">
                <strong class="font-bold text-amber-900">Google Drive Proyek Belum Terhubung:</strong>
                Unggah dokumen belum dapat dilakukan karena proyek ini belum dihubungkan ke akun Google Drive instansi. Silakan hubungi Admin Organisasi atau Consultant Admin untuk menghubungkan Google Drive pada halaman proyek.
            </div>
        </div>
    @endif

    {{-- Controls: Search + List/Grid Toggle --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        {{-- Search Input --}}
        <div class="relative max-w-md w-full">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input type="text" 
                   id="doc-search-input" 
                   oninput="filterDocuments()" 
                   placeholder="Cari dokumen di folder ini..."
                   class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200/90 rounded-xl text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 shadow-2xs transition">
        </div>

        {{-- Switcher --}}
        <div class="bg-slate-100 p-1 rounded-xl border border-slate-200/80 flex items-center gap-1 shadow-2xs self-end sm:self-auto">
            <button type="button" 
                    id="btn-doc-grid" 
                    onclick="setDocView('grid')"
                    title="Tampilan Grid (Kotak)" 
                    class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer bg-white text-blue-600 shadow-2xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span class="hidden sm:inline">Grid</span>
            </button>
            <button type="button" 
                    id="btn-doc-list" 
                    onclick="setDocView('list')"
                    title="Tampilan List (Daftar)" 
                    class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer text-slate-500 hover:text-slate-800">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span class="hidden sm:inline">List</span>
            </button>
        </div>
    </div>

    {{-- VIEW 1: GOOGLE DRIVE DOCUMENT GRID VIEW (Default) --}}
    <div id="doc-grid-container" class="space-y-4">
        <div class="flex items-center justify-between text-xs font-semibold text-slate-400 uppercase tracking-wider px-1">
            <span>Berkas Dokumen</span>
            <span id="doc-count-label">{{ $assignment->documents->count() }} Dokumen Terdaftar</span>
        </div>

        <div id="doc-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse($assignment->documents as $doc)
                <div class="doc-card group relative bg-white border border-slate-200/90 hover:border-blue-500 rounded-3xl p-5 shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between"
                     data-name="{{ strtolower($doc->document_name) }}">
                    
                    <div>
                        {{-- Card Header: File Icon + Review Status Tag (Left) & Actions (Right) --}}
                        <div class="flex items-start justify-between gap-3 mb-3.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                {{-- Google Docs File Icon --}}
                                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100 group-hover:scale-105 transition-transform shadow-2xs">
                                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15zM7 13h10v1.5H7V13zm0 3h10v1.5H7V16zm0-6h5v1.5H7V10z"/>
                                    </svg>
                                </div>

                                {{-- Status Tag Minimalis --}}
                                <div class="min-w-0">
                                    @if($doc->isApproved())
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-2xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80"
                                              title="Diverifikasi oleh {{ $doc->reviewer?->name ?? 'Reviewer' }} pada {{ $doc->reviewed_at?->format('d/m/Y') }}">
                                            <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>Terverifikasi</span>
                                        </span>
                                    @elseif($doc->needsRevision())
                                        <button type="button" 
                                                onclick="openRevisionNotesModal('{{ addslashes($doc->document_name) }}', '{{ addslashes($doc->reviewer?->name ?? 'Reviewer') }}', '{{ $doc->reviewed_at?->format('d/m/Y H:i') }}', '{{ addslashes($doc->review_notes ?? '') }}')"
                                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 hover:bg-amber-100 transition cursor-pointer"
                                                title="Klik untuk membaca catatan revisi">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Perlu Revisi</span>
                                            <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-2xs font-semibold bg-blue-50 text-blue-800 border border-blue-200/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                            <span>Menunggu Review</span>
                                        </span>
                                    @endif

                                    @if($doc->resubmitted_at && $doc->isPending())
                                        <div class="text-[10px] text-slate-400 font-medium mt-0.5">
                                            (Revisi diajukan)
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Actions (Review, Edit, Delete) --}}
                            <div class="flex items-center gap-1 shrink-0">
                                @if(Auth::user()->isConsultantAdmin() || Auth::user()->isOrganizationAdmin())
                                    <button type="button" 
                                            onclick="openReviewDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}', '{{ addslashes($doc->drive_url) }}', '{{ $doc->status->value }}', '{{ addslashes($doc->review_notes ?? '') }}')"
                                            title="Review Dokumen"
                                            class="px-2 py-1 text-xs font-semibold bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg border border-blue-200/60 transition cursor-pointer flex items-center gap-1 shadow-2xs">
                                        <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Review</span>
                                    </button>
                                @endif

                                @can('update', $doc)
                                    <button type="button" 
                                            onclick="openEditDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}', '{{ addslashes($doc->drive_url) }}', '{{ addslashes($doc->description ?? '') }}')"
                                            title="Ubah Dokumen" 
                                            class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                @endcan

                                @can('delete', $doc)
                                    <button type="button" 
                                            onclick="openDeleteDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}')"
                                            title="Hapus Referensi" 
                                            class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                @endcan
                            </div>
                        </div>

                        {{-- Document Title & Description --}}
                        <h3 class="font-bold text-slate-900 group-hover:text-blue-600 text-sm leading-snug line-clamp-2 transition-colors">
                            {{ $doc->document_name }}
                        </h3>

                        @if($doc->description)
                            <p class="text-xs text-slate-400 line-clamp-2 mt-1.5 leading-relaxed">
                                {{ $doc->description }}
                            </p>
                        @endif

                        @if($doc->formattedFileSize())
                            <div class="mt-2 text-[11px] text-slate-400 font-mono truncate">
                                {{ $doc->original_filename ?? $doc->document_name }} • {{ $doc->formattedFileSize() }}
                            </div>
                        @endif

                        @if($doc->clauses->isNotEmpty())
                            <div class="mt-2.5 flex items-center gap-1 flex-wrap">
                                @foreach($doc->clauses as $clause)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                                          title="Klausul {{ $clause->clause_code }}: {{ $clause->title }}">
                                        {{ $clause->clause_code }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Bottom Section: Creator Meta + Action Buttons --}}
                    <div class="pt-3.5 mt-3 border-t border-slate-100 flex flex-col gap-2.5">
                        {{-- Creator & Date Info (Spacious, full width) --}}
                        <div class="flex items-center justify-between text-[11px] text-slate-400">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <div class="w-4 h-4 rounded-full bg-slate-100 text-slate-600 font-bold text-[9px] flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($doc->creator?->name ?? 'P', 0, 1)) }}
                                </div>
                                <span class="text-slate-600 font-medium truncate" title="{{ $doc->creator?->name ?? 'Pengguna' }}">
                                    {{ $doc->creator?->name ?? 'Pengguna' }}
                                </span>
                            </div>
                            <span class="shrink-0 text-slate-400 font-mono ml-2">{{ $doc->created_at->format('d/m/Y') }}</span>
                        </div>

                        {{-- Action Buttons Row --}}
                        <div class="flex items-center gap-2">
                            @if(Auth::user()->isDepartmentPic() && $doc->needsRevision())
                                <button type="button" 
                                        onclick="openResubmitDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}')"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold py-1.5 px-2.5 rounded-xl text-xs transition border border-emerald-200/80 cursor-pointer shadow-2xs"
                                        title="Ajukan Ulang Revisi">
                                    <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Ajukan Ulang</span>
                                </button>
                            @endif

                            <a href="{{ $doc->drive_url }}" 
                               target="_blank" 
                               rel="noopener noreferrer"
                               class="{{ (Auth::user()->isDepartmentPic() && $doc->needsRevision()) ? 'flex-initial' : 'w-full' }} inline-flex items-center justify-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold py-1.5 px-3 rounded-xl text-xs transition border border-blue-200/80 shadow-2xs">
                                <span>Buka</span>
                                <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16 text-center bg-white border border-slate-200/90 rounded-2xl p-8">
                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <p class="text-base font-bold text-slate-700">Belum ada dokumen di folder ini</p>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ $driveConnected ? 'Klik tombol "Unggah Dokumen" untuk mengunggah berkas langsung ke Google Drive proyek.' : 'Hubungi Admin Organisasi atau Konsultan untuk menghubungkan Google Drive proyek terlebih dahulu.' }}
                    </p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- VIEW 2: GOOGLE DRIVE DOCUMENT LIST VIEW (Zero Horizontal Slide) --}}
    <div id="doc-list-container" class="hidden bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div>
            <table class="w-full table-fixed text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3 px-4">Dokumen</th>
                        <th class="py-3 px-3 text-center w-36">Status</th>
                        <th class="py-3 px-4 text-right w-52">Aksi</th>
                    </tr>
                </thead>
                <tbody id="doc-list-body" class="divide-y divide-slate-100">
                    @forelse($assignment->documents as $doc)
                        <tr class="doc-row hover:bg-slate-50/80 transition-colors group"
                            data-name="{{ strtolower($doc->document_name) }}">
                            
                            {{-- Document Title, Description, Clauses & Creator Meta --}}
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100 shadow-2xs mt-0.5">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15zM7 13h10v1.5H7V13zm0 3h10v1.5H7V16zm0-6h5v1.5H7V10z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-slate-900 group-hover:text-blue-600 transition-colors text-xs sm:text-sm break-words leading-snug">
                                            {{ $doc->document_name }}
                                        </div>
                                        @if($doc->description)
                                            <div class="text-xs text-slate-400 line-clamp-1 mt-0.5">{{ $doc->description }}</div>
                                        @endif
                                        <div class="mt-1 text-[11px] text-slate-400 flex items-center gap-1.5 flex-wrap">
                                            <span class="font-medium text-slate-600">{{ $doc->creator?->name ?? 'Pengguna' }}</span>
                                            <span>•</span>
                                            <span>{{ $doc->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                        @if($doc->clauses->isNotEmpty())
                                            <div class="mt-1.5 flex items-center gap-1 flex-wrap">
                                                @foreach($doc->clauses as $clause)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                                                          title="Klausul {{ $clause->clause_code }}: {{ $clause->title }}">
                                                        {{ $clause->clause_code }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Status Review Column --}}
                            <td class="py-3.5 px-3 text-center align-top">
                                @if($doc->isApproved())
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80 whitespace-nowrap"
                                          title="Diverifikasi oleh {{ $doc->reviewer?->name ?? 'Reviewer' }} ({{ $doc->reviewed_at?->format('d/m/Y') }})">
                                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Terverifikasi</span>
                                    </span>
                                @elseif($doc->needsRevision())
                                    <button type="button" 
                                            onclick="openRevisionNotesModal('{{ addslashes($doc->document_name) }}', '{{ addslashes($doc->reviewer?->name ?? 'Reviewer') }}', '{{ $doc->reviewed_at?->format('d/m/Y H:i') }}', '{{ addslashes($doc->review_notes ?? '') }}')"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 hover:bg-amber-100 transition cursor-pointer whitespace-nowrap"
                                            title="Klik untuk membaca catatan revisi">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Perlu Revisi</span>
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-blue-50 text-blue-800 border border-blue-200/80 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        <span>Menunggu Review</span>
                                    </span>
                                @endif
                            </td>

                            {{-- Combined Drive & Management Actions --}}
                            <td class="py-3.5 px-4 text-right align-top">
                                <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                    <a href="{{ $doc->drive_url }}" 
                                       target="_blank" 
                                       rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold px-2 py-1 rounded-lg text-xs transition border border-blue-200/60 shadow-2xs">
                                        <span>Buka</span>
                                        <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>

                                    @if(Auth::user()->isConsultantAdmin() || Auth::user()->isOrganizationAdmin())
                                        <button type="button" 
                                                onclick="openReviewDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}', '{{ addslashes($doc->drive_url) }}', '{{ $doc->status->value }}', '{{ addslashes($doc->review_notes ?? '') }}')"
                                                class="px-2 py-1 text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition cursor-pointer"
                                                title="Review Dokumen">
                                            Review
                                        </button>
                                    @endif

                                    @if(Auth::user()->isDepartmentPic() && $doc->needsRevision())
                                        <button type="button" 
                                                onclick="openResubmitDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}')"
                                                class="px-2 py-1 text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg border border-emerald-200/60 transition cursor-pointer"
                                                title="Ajukan Ulang">
                                            Ajukan
                                        </button>
                                    @endif

                                    @can('update', $doc)
                                        <button type="button" 
                                                onclick="openEditDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}', '{{ addslashes($doc->drive_url) }}', '{{ addslashes($doc->description ?? '') }}')"
                                                class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition cursor-pointer"
                                                title="Edit">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                    @endcan

                                    @can('delete', $doc)
                                        <button type="button" 
                                                onclick="openDeleteDocModal({{ $doc->id }}, '{{ addslashes($doc->document_name) }}')"
                                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                                                title="Hapus">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-12 text-center text-slate-400 text-sm">
                                Belum ada dokumen di folder ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div id="my-folder-docs-pagination" class="hidden bg-white border border-slate-200/90 rounded-2xl px-5 py-3 shadow-xs"></div>
</div>

{{-- MODAL: Upload Document to Google Drive --}}
<div id="modal-add-document" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Unggah Dokumen ke Google Drive</h3>
                    <p class="text-xs text-slate-500">Berkas otomatis masuk ke folder {{ $pFolder?->folder_name }}</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-add-document').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-add-document" method="POST" action="{{ route('documents.store', $assignment->id) }}" enctype="multipart/form-data" class="space-y-4" onsubmit="setUploadButtonLoading('btn-upload-doc-submit', 'Mengunggah ke Drive...')">
            @csrf

            <div>
                <label for="add_document_file" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Pilih Berkas Dokumen <span class="text-rose-500">*</span>
                </label>
                <input type="file"
                       id="add_document_file"
                       name="document_file"
                       required
                       accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.csv,.txt"
                       onchange="autoFillDocumentName(this)"
                       class="w-full border border-dashed border-slate-300 hover:border-blue-400 rounded-xl px-3.5 py-3 text-xs text-slate-700 bg-slate-50/70 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer transition">
                <p class="text-[11px] text-slate-400 mt-1.5">
                    Format didukung: PDF, Word, Excel, PowerPoint, gambar, CSV, TXT. Maksimal 20 MB.
                </p>
            </div>

            <div>
                <label for="add_document_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Dokumen <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="add_document_name" 
                       name="document_name" 
                       required 
                       placeholder="Contoh: SOP-BAAK-01 Prosedur Registrasi Mahasiswa Baru"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="add_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Keterangan Tambahan (Opsional)
                </label>
                <textarea id="add_description" 
                          name="description" 
                          rows="3" 
                          placeholder="Tambahkan catatan nomor revisi, tanggal pengesahan, atau ringkasan berkas..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-add-document').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit"
                        id="btn-upload-doc-submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Unggah ke Google Drive
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Edit Document Metadata or Replace File --}}
<div id="modal-edit-document" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Perbarui Data Dokumen</h3>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-edit-document').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-edit-document" method="POST" action="" enctype="multipart/form-data" class="space-y-4" onsubmit="setUploadButtonLoading('btn-edit-doc-submit', 'Menyimpan...')">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_document_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Dokumen <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="edit_document_name" 
                       name="document_name" 
                       required 
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            @if($driveConnected)
                <div>
                    <label for="edit_document_file" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Unggah Berkas Pengganti (Opsional)
                    </label>
                    <input type="file"
                           id="edit_document_file"
                           name="document_file"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.csv,.txt"
                           class="w-full border border-dashed border-slate-300 hover:border-blue-400 rounded-xl px-3.5 py-2.5 text-xs text-slate-700 bg-slate-50/70 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-700 file:text-white hover:file:bg-slate-800 cursor-pointer transition">
                    <p class="text-[11px] text-slate-400 mt-1">
                        Biarkan kosong jika hanya mengubah nama atau keterangan. Mengunggah berkas baru akan membuat file baru di Google Drive (file lama tetap tersimpan).
                    </p>
                </div>
            @endif

            <div>
                <label for="edit_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Keterangan Tambahan
                </label>
                <textarea id="edit_description" 
                          name="description" 
                          rows="3" 
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-edit-document').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit"
                        id="btn-edit-doc-submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Delete Document Confirmation --}}
<div id="modal-delete-document" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-rose-200 rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-rose-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-rose-950">Konfirmasi Penghapusan</h3>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-delete-document').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <div class="space-y-3 text-sm text-slate-600">
            <p>
                Apakah Anda yakin ingin menghapus referensi dokumen ini dari ISO DMS?
                <strong id="delete_doc_title" class="block font-semibold text-slate-900 mt-2 p-3 bg-slate-50 border border-slate-200 rounded-xl"></strong>
            </p>

            <div class="bg-emerald-50 border border-emerald-200 p-3.5 rounded-xl text-xs text-emerald-900 leading-relaxed flex items-start gap-2.5">
                <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <span><strong>Catatan Keamanan:</strong> Tindakan ini HANYA menghapus tautan dari ISO DMS. Berkas asli di Google Drive tetap aman dan tidak akan terhapus.</span>
            </div>
        </div>

        <form id="form-delete-document" method="POST" action="">
            @csrf
            @method('DELETE')

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-delete-document').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-rose-600 hover:bg-rose-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Ya, Hapus Referensi Ini
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Review Document (Consultant / Org Admin) --}}
<div id="modal-review-document" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Peninjauan Dokumen ISO</h3>
                    <p class="text-xs text-slate-500">Evaluasi kesesuaian berkas dengan standar klausul</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-review-document').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-review-document" method="POST" action="" class="space-y-4">
            @csrf

            <div class="p-3.5 bg-slate-50 border border-slate-200/80 rounded-2xl">
                <div class="text-xs font-bold text-slate-900 line-clamp-2" id="review_doc_name"></div>
                <div class="mt-2 flex items-center gap-2">
                    <a id="review_doc_link" href="#" target="_blank" rel="noopener noreferrer" 
                       class="inline-flex items-center gap-1.5 text-xs text-blue-600 hover:text-blue-800 font-semibold transition">
                        <span>Buka & Periksa di Google Drive</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                    Keputusan Penilaian <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="relative flex flex-col p-3 border rounded-2xl cursor-pointer hover:bg-emerald-50/50 transition border-slate-200 has-checked:border-emerald-500 has-checked:bg-emerald-50/40">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="status" value="approved" id="review_status_approved" class="text-emerald-600 focus:ring-emerald-500 w-4 h-4" required>
                            <span class="text-xs font-bold text-emerald-900">Setujui Dokumen</span>
                        </div>
                        <span class="text-[11px] text-slate-500 mt-1 pl-6">Dokumen telah sesuai dan lolos verifikasi standar ISO.</span>
                    </label>

                    <label class="relative flex flex-col p-3 border rounded-2xl cursor-pointer hover:bg-amber-50/50 transition border-slate-200 has-checked:border-amber-500 has-checked:bg-amber-50/40">
                        <div class="flex items-center gap-2">
                            <input type="radio" name="status" value="needs_revision" id="review_status_revision" class="text-amber-600 focus:ring-amber-500 w-4 h-4" required>
                            <span class="text-xs font-bold text-amber-900">Minta Revisi</span>
                        </div>
                        <span class="text-[11px] text-slate-500 mt-1 pl-6">Ada kekurangan data, format, atau lampiran yang perlu diperbaiki.</span>
                    </label>
                </div>
            </div>

            <div>
                <label for="review_notes_input" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan Review & Instruksi Perbaikan
                </label>
                <textarea id="review_notes_input" 
                          name="review_notes" 
                          rows="3" 
                          placeholder="Tuliskan masukan atau hal yang perlu direvisi oleh PIC unit kerja..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
                <p class="text-[11px] text-slate-400 mt-1">Wajib diisi jika Anda memilih opsi "Minta Revisi".</p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-review-document').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-xs cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-xs cursor-pointer transition">
                    Simpan Keputusan Review
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Resubmit Document (Department PIC) --}}
<div id="modal-resubmit-document" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ajukan Ulang Revisi</h3>
                    <p class="text-xs text-slate-500">Kirim kembali berkas setelah dilakukan perbaikan</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-resubmit-document').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-resubmit-document" method="POST" action="" enctype="multipart/form-data" class="space-y-4" onsubmit="setUploadButtonLoading('btn-resubmit-doc-submit', 'Mengunggah Revisi...')">
            @csrf

            <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl">
                <div class="text-xs font-bold text-slate-900" id="resubmit_doc_name"></div>
                <p class="text-[11px] text-slate-500 mt-1">
                    {{ $driveConnected ? 'Unggah berkas revisi baru untuk menggantikan berkas aktif yang akan ditinjau ulang konsultan. File versi sebelumnya tetap tersimpan aman di Google Drive.' : 'Pastikan berkas revisi sudah diperbarui sebelum mengajukan ulang.' }}
                </p>
            </div>

            @if($driveConnected)
                <div>
                    <label for="resubmit_document_file" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Unggah Berkas Revisi Baru <span class="text-rose-500">*</span>
                    </label>
                    <input type="file"
                           id="resubmit_document_file"
                           name="document_file"
                           required
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.csv,.txt"
                           class="w-full border border-dashed border-slate-300 hover:border-emerald-400 rounded-xl px-3.5 py-2.5 text-xs text-slate-700 bg-slate-50/70 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer transition">
                    <p class="text-[11px] text-slate-400 mt-1">Maksimal 20 MB (PDF, Word, Excel, PowerPoint, gambar, CSV, TXT).</p>
                </div>
            @endif

            <div>
                <label for="resubmit_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan Perbaikan (Opsional)
                </label>
                <textarea id="resubmit_notes" 
                          name="notes" 
                          rows="3" 
                          placeholder="Jelaskan secara singkat bagian apa saja yang telah Anda perbaiki..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-resubmit-document').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-xs cursor-pointer transition">
                    Batal
                </button>
                <button type="submit"
                        id="btn-resubmit-doc-submit"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-xs cursor-pointer transition">
                    Ajukan Ulang Berkas
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: View Revision Notes (Popup) --}}
<div id="modal-view-revision-notes" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl space-y-4 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Catatan Revisi Dokumen</h3>
                    <div class="text-[11px] text-slate-500" id="view_note_reviewer"></div>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-view-revision-notes').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <div>
            <div class="text-xs font-bold text-slate-900 mb-1" id="view_note_doc_name"></div>
            <div class="p-3.5 bg-amber-50/70 border border-amber-200/80 rounded-2xl text-xs text-amber-900 leading-relaxed whitespace-pre-line" id="view_note_content"></div>
        </div>

        <div class="flex items-center justify-end pt-2">
            <button type="button" 
                    onclick="document.getElementById('modal-view-revision-notes').classList.add('hidden')"
                    class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2 rounded-xl border border-slate-300 text-xs cursor-pointer transition">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- Scripts for Document View Mode & Filter --}}
<script>
    function setDocView(mode) {
        const grid = document.getElementById('doc-grid-container');
        const list = document.getElementById('doc-list-container');
        const btnGrid = document.getElementById('btn-doc-grid');
        const btnList = document.getElementById('btn-doc-list');

        if (mode === 'grid') {
            grid.classList.remove('hidden');
            list.classList.add('hidden');

            btnGrid.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.remove('text-slate-500');

            btnList.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.add('text-slate-500');
            localStorage.setItem('bestq_doc_view_mode', 'grid');
        } else {
            grid.classList.add('hidden');
            list.classList.remove('hidden');

            btnList.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.remove('text-slate-500');

            btnGrid.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.add('text-slate-500');
            localStorage.setItem('bestq_doc_view_mode', 'list');
        }
    }

    function filterDocuments() {
        const query = document.getElementById('doc-search-input').value.toLowerCase().trim();
        const cards = document.querySelectorAll('.doc-card');
        const rows = document.querySelectorAll('.doc-row');
        let count = 0;

        cards.forEach(card => {
            const name = card.dataset.name || '';
            const ok = !query || name.includes(query);
            card.classList.toggle('hidden', !ok);
            if (ok) {
                count++;
            }
        });

        rows.forEach(row => {
            const name = row.dataset.name || '';
            const ok = !query || name.includes(query);
            row.classList.toggle('hidden', !ok);
        });

        document.getElementById('doc-count-label').textContent = count + ' Dokumen Terdaftar';
        window.BestQPaginator?.refresh('my-folder-docs', true);
    }

    function autoFillDocumentName(input) {
        const nameField = document.getElementById('add_document_name');
        if (!nameField || !input.files || !input.files[0]) return;
        if (nameField.value.trim() === '') {
            const filename = input.files[0].name;
            const lastDot = filename.lastIndexOf('.');
            nameField.value = lastDot > 0 ? filename.substring(0, lastDot) : filename;
        }
    }

    function setUploadButtonLoading(buttonId, loadingText) {
        const btn = document.getElementById(buttonId);
        if (!btn) return;
        btn.disabled = true;
        btn.textContent = loadingText;
        btn.classList.add('opacity-75', 'cursor-wait');
    }

    function openEditDocModal(docId, name, url, desc) {
        document.getElementById('form-edit-document').action = '/documents/' + docId;
        document.getElementById('edit_document_name').value = name;
        const fileInput = document.getElementById('edit_document_file');
        if (fileInput) fileInput.value = '';
        document.getElementById('edit_description').value = desc;
        document.getElementById('modal-edit-document').classList.remove('hidden');
    }

    function openDeleteDocModal(docId, name) {
        document.getElementById('form-delete-document').action = '/documents/' + docId;
        document.getElementById('delete_doc_title').textContent = name;
        document.getElementById('modal-delete-document').classList.remove('hidden');
    }

    function openReviewDocModal(docId, name, url, currentStatus, currentNotes) {
        document.getElementById('form-review-document').action = '/documents/' + docId + '/review';
        document.getElementById('review_doc_name').textContent = name;
        document.getElementById('review_doc_link').href = url;
        document.getElementById('review_notes_input').value = currentNotes || '';
        if (currentStatus === 'approved') {
            document.getElementById('review_status_approved').checked = true;
        } else if (currentStatus === 'needs_revision') {
            document.getElementById('review_status_revision').checked = true;
        } else {
            document.getElementById('review_status_approved').checked = false;
            document.getElementById('review_status_revision').checked = false;
        }
        document.getElementById('modal-review-document').classList.remove('hidden');
    }

    function openResubmitDocModal(docId, name) {
        document.getElementById('form-resubmit-document').action = '/documents/' + docId + '/resubmit';
        document.getElementById('resubmit_doc_name').textContent = name;
        document.getElementById('resubmit_notes').value = '';
        document.getElementById('modal-resubmit-document').classList.remove('hidden');
    }

    function openRevisionNotesModal(name, reviewer, date, notes) {
        document.getElementById('view_note_doc_name').textContent = name;
        document.getElementById('view_note_reviewer').textContent = 'Oleh: ' + reviewer + (date ? ' (' + date + ')' : '');
        document.getElementById('view_note_content').textContent = notes || 'Tidak ada catatan khusus yang disertakan.';
        document.getElementById('modal-view-revision-notes').classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedMode = localStorage.getItem('bestq_doc_view_mode') || 'grid';
        setDocView(savedMode);

        window.BestQPaginator?.register({
            id: 'my-folder-docs',
            itemSelector: '.doc-card',
            secondaryItemSelector: '.doc-row',
            barId: 'my-folder-docs-pagination',
            perPage: 12,
            perPageOptions: [8, 12, 24, 48],
            itemLabel: 'dokumen',
        });
    });
</script>
@endsection
