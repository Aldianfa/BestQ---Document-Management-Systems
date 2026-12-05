@extends('layouts.app', [
    'title' => 'Log Aktivitas & Audit',
    'breadcrumbs' => ['Log Aktivitas & Audit' => null]
])

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Log Aktivitas & Audit Trail</h1>
            <p class="text-sm text-slate-500 mt-1">
                Rekam jejak seluruh pendaftaran, evaluasi review, dan verifikasi dokumen ISO untuk pemenuhan klausul ketertelusuran (traceability).
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60 shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>Audit Trail ISO 9001:2015 Aktif</span>
            </span>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
        <form method="GET" action="{{ route('activity-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            {{-- Search Box --}}
            <div>
                <label for="search" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Pencarian
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           value="{{ $filters['search'] ?? '' }}" 
                           placeholder="Nama berkas / pengguna..."
                           class="w-full pl-9 pr-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
            </div>

            {{-- Project Filter --}}
            <div>
                <label for="project_id" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Proyek ISO
                </label>
                <select id="project_id" 
                        name="project_id" 
                        class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    <option value="">-- Semua Proyek --</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" {{ ($filters['project_id'] ?? null) == $p->id ? 'selected' : '' }}>
                            {{ $p->project_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Action Type Filter --}}
            <div>
                <label for="action" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Tipe Peristiwa
                </label>
                <select id="action" 
                        name="action" 
                        class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    <option value="">-- Semua Aktivitas --</option>
                    <option value="document_submitted" {{ ($filters['action'] ?? null) === 'document_submitted' ? 'selected' : '' }}>Pendaftaran Dokumen Baru</option>
                    <option value="document_approved" {{ ($filters['action'] ?? null) === 'document_approved' ? 'selected' : '' }}>Dokumen Disetujui (Approved)</option>
                    <option value="document_needs_revision" {{ ($filters['action'] ?? null) === 'document_needs_revision' ? 'selected' : '' }}>Permintaan Revisi (Needs Revision)</option>
                    <option value="document_resubmitted" {{ ($filters['action'] ?? null) === 'document_resubmitted' ? 'selected' : '' }}>Pengajuan Ulang Revisi</option>
                    <option value="document_updated" {{ ($filters['action'] ?? null) === 'document_updated' ? 'selected' : '' }}>Pembaruan Data Dokumen</option>
                    <option value="document_deleted" {{ ($filters['action'] ?? null) === 'document_deleted' ? 'selected' : '' }}>Penghapusan Referensi</option>
                </select>
            </div>

            {{-- Actions Filter Buttons --}}
            <div class="flex items-center gap-2">
                <button type="submit" 
                        class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-xl shadow-xs transition text-xs cursor-pointer flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <span>Filter</span>
                </button>
                <a href="{{ route('activity-logs.index') }}" 
                   class="bg-white hover:bg-slate-50 text-slate-600 font-semibold py-2 px-3 rounded-xl border border-slate-200 transition text-xs cursor-pointer shadow-2xs">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Activity Logs Table Card --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Riwayat Catatan Aktivitas</h2>
                <span class="bg-blue-50 text-blue-700 text-xs font-bold px-2.5 py-0.5 rounded-full border border-blue-100">
                    {{ $logs->total() }} Peristiwa
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3.5 px-6 w-36">Waktu</th>
                        <th class="py-3.5 px-6 w-44">Pengguna</th>
                        <th class="py-3.5 px-6 w-36 text-center">Tipe Aksi</th>
                        <th class="py-3.5 px-6">Dokumen & Rincian</th>
                        <th class="py-3.5 px-6 w-48">Proyek / Organisasi</th>
                        <th class="py-3.5 px-6 w-24 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        @php
                            $actionLabel = match($log->action) {
                                'document_approved' => 'Disetujui',
                                'document_needs_revision' => 'Minta Revisi',
                                'document_resubmitted' => 'Revisi Diajukan',
                                'document_submitted' => 'Dokumen Masuk',
                                'document_updated' => 'Pembaruan',
                                'document_deleted' => 'Dihapus',
                                'google_drive_connected' => 'Drive Terhubung',
                                'google_drive_disconnected' => 'Drive Diputus',
                                'department_reminder_sent' => 'Pengingat PIC',
                                default => $log->action,
                            };
                            $docTitle = $log->metadata['document_name'] ?? null;
                            $logPayload = [
                                'id' => $log->id,
                                'date' => $log->created_at->format('d/m/Y H:i:s') . ' WIB',
                                'user_name' => $log->user?->name ?? 'Sistem',
                                'user_role' => $log->user?->role->label() ?? 'Otomatis',
                                'action_type' => $log->action,
                                'action_label' => $actionLabel,
                                'document_name' => $docTitle,
                                'folder_name' => $log->metadata['folder_name'] ?? null,
                                'department_name' => $log->metadata['department_name'] ?? null,
                                'project_name' => $log->isoProject?->project_name ?? ($log->metadata['project_name'] ?? '-'),
                                'organization_name' => $log->organization?->name ?? '-',
                                'review_notes' => $log->metadata['review_notes'] ?? null,
                                'description' => $log->description,
                            ];
                        @endphp
                        <tr class="hover:bg-blue-50/20 transition-colors">
                            {{-- Timestamp --}}
                            <td class="py-3.5 px-6 text-xs text-slate-500 font-medium">
                                <div class="font-bold text-slate-800">{{ $log->created_at->format('d/m/Y') }}</div>
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $log->created_at->format('H:i:s') }} WIB</div>
                            </td>

                            {{-- User Avatar & Name --}}
                            <td class="py-3.5 px-6">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center shrink-0 border border-blue-100">
                                        {{ $log->user ? strtoupper(substr($log->user->name, 0, 2)) : 'SY' }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 truncate max-w-[140px]" title="{{ $log->user?->name ?? 'Sistem' }}">
                                            {{ $log->user?->name ?? 'Sistem' }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            {{ $log->user?->role->label() ?? 'Otomatis' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Action Badge --}}
                            <td class="py-3.5 px-6 text-center whitespace-nowrap">
                                @if($log->action === 'document_approved')
                                    <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>Disetujui</span>
                                    </span>
                                @elseif($log->action === 'document_needs_revision')
                                    <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Minta Revisi</span>
                                    </span>
                                @elseif($log->action === 'document_resubmitted')
                                    <span class="inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-800 border border-indigo-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <svg class="w-3 h-3 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Revisi Diajukan</span>
                                    </span>
                                @elseif($log->action === 'document_submitted')
                                    <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-800 border border-blue-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                        <span>Dokumen Masuk</span>
                                    </span>
                                @elseif($log->action === 'document_updated')
                                    <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-800 border border-slate-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <span>Pembaruan</span>
                                    </span>
                                @elseif($log->action === 'document_deleted')
                                    <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-800 border border-rose-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <span>Dihapus</span>
                                    </span>
                                @elseif($log->action === 'google_drive_connected')
                                    <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Drive Terhubung</span>
                                    </span>
                                @elseif($log->action === 'google_drive_disconnected')
                                    <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 border border-slate-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <span>Drive Diputus</span>
                                    </span>
                                @elseif($log->action === 'department_reminder_sent')
                                    <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 border border-amber-200/80 font-semibold px-2 py-0.5 rounded-md text-2xs">
                                        <span>Pengingat PIC</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md text-2xs">
                                        {{ $log->action }}
                                    </span>
                                @endif
                            </td>

                            {{-- Document & Summary (Compact, no table stretching!) --}}
                            <td class="py-3.5 px-6 text-xs text-slate-700 max-w-xs md:max-w-sm">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15zM7 13h10v1.5H7V13zm0 3h10v1.5H7V16zm0-6h5v1.5H7V10z"/>
                                        </svg>
                                    </div>
                                    <div class="font-bold text-slate-900 truncate" title="{{ $docTitle ?: $log->description }}">
                                        {{ $docTitle ?: $log->description }}
                                    </div>
                                </div>

                                {{-- Context path (Folder / Unit) in 1 compact line --}}
                                @if(!empty($log->metadata['folder_name']) || !empty($log->metadata['department_name']))
                                    <div class="text-[11px] text-slate-400 truncate mt-1 pl-8">
                                        <span>{{ $log->metadata['department_name'] ?? 'Unit' }}</span>
                                        <span class="mx-1">•</span>
                                        <span>{{ $log->metadata['folder_name'] ?? 'Folder' }}</span>
                                    </div>
                                @endif

                                {{-- Review Notes: Compact Snippet with Click-to-view in Modal --}}
                                @if(!empty($log->metadata['review_notes']))
                                    <div class="mt-1.5 pl-8">
                                        <button type="button" 
                                                onclick='openLogDetailModal(@json($logPayload))'
                                                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-2xs font-medium bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/80 transition cursor-pointer max-w-full group"
                                                title="Klik untuk membaca catatan lengkap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                            <span class="font-bold shrink-0">Catatan:</span>
                                            <span class="truncate italic max-w-[160px] sm:max-w-[200px]">"{{ $log->metadata['review_notes'] }}"</span>
                                            <svg class="w-3 h-3 text-amber-700 shrink-0 opacity-70 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </button>
                                    </div>
                                @endif
                            </td>

                            {{-- Project & Organization --}}
                            <td class="py-3.5 px-6 text-xs">
                                @if($log->isoProject)
                                    <div class="font-bold text-slate-800 line-clamp-1" title="{{ $log->isoProject->project_name }}">{{ $log->isoProject->project_name }}</div>
                                @endif
                                @if($log->organization)
                                    <div class="text-[11px] text-slate-500 font-medium mt-0.5 truncate" title="{{ $log->organization->name }}">{{ $log->organization->name }}</div>
                                @endif
                            </td>

                            {{-- Action: Open Detail Modal --}}
                            <td class="py-3.5 px-6 text-center">
                                <button type="button" 
                                        onclick='openLogDetailModal(@json($logPayload))'
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 shadow-2xs transition cursor-pointer"
                                        title="Lihat rincian lengkap log aktivitas ini">
                                    <span>Detail</span>
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-6 text-center text-slate-400 text-sm">
                                <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="font-semibold text-slate-600">Belum ada catatan aktivitas yang tercatat.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($logs->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $logs->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>

{{-- MODAL: RINCIAN LENGKAP LOG AKTIVITAS AUDIT TRAIL --}}
<div id="modal-log-detail" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden animate-in fade-in duration-150">
        {{-- Modal Header --}}
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-200/60 shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900 leading-tight">Rincian Log Aktivitas</h3>
                    <p id="mld_date" class="text-2xs text-slate-500 font-mono mt-0.5">-</p>
                </div>
            </div>
            <button type="button" onclick="closeLogDetailModal()" class="w-7 h-7 rounded-lg hover:bg-slate-200/70 text-slate-400 hover:text-slate-700 flex items-center justify-center transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Modal Body --}}
        <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto">
            {{-- Status & User Grid --}}
            <div class="grid grid-cols-2 gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200/70 text-xs">
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Pengguna / Aktor</span>
                    <div id="mld_user_name" class="font-bold text-slate-900">-</div>
                    <div id="mld_user_role" class="text-2xs text-slate-500 mt-0.5">-</div>
                </div>
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Tipe Aksi</span>
                    <div id="mld_action_badge" class="mt-0.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-2xs font-semibold bg-slate-100 text-slate-700">-</span>
                    </div>
                </div>
            </div>

            {{-- Document & Folder Location --}}
            <div class="space-y-2 text-xs">
                <div>
                    <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Dokumen Terkait</span>
                    <div class="p-3 bg-white rounded-xl border border-slate-200 font-semibold text-slate-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15zM7 13h10v1.5H7V13zm0 3h10v1.5H7V16zm0-6h5v1.5H7V10z"/>
                        </svg>
                        <span id="mld_doc_name" class="truncate">-</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Unit Kerja</span>
                        <div id="mld_dept" class="font-medium text-slate-800 text-xs">-</div>
                    </div>
                    <div>
                        <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Folder ISO</span>
                        <div id="mld_folder" class="font-medium text-slate-800 text-xs">-</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                    <div>
                        <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Proyek ISO</span>
                        <div id="mld_project" class="font-medium text-slate-800 text-xs">-</div>
                    </div>
                    <div>
                        <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Institusi / Organisasi</span>
                        <div id="mld_org" class="font-medium text-slate-800 text-xs">-</div>
                    </div>
                </div>
            </div>

            {{-- Full Review Notes (Shown if exists) --}}
            <div id="mld_notes_container" class="hidden">
                <span class="text-2xs font-bold uppercase tracking-wider text-amber-700 block mb-1">Catatan Review & Instruksi Perbaikan</span>
                <div class="p-3.5 bg-amber-50 border border-amber-200/80 rounded-2xl text-amber-950 text-xs leading-relaxed whitespace-pre-wrap font-sans">
                    <p id="mld_notes_text">-</p>
                </div>
            </div>

            {{-- Full System Description Statement --}}
            <div>
                <span class="text-2xs font-bold uppercase tracking-wider text-slate-400 block mb-1">Pernyataan Sistem Lengkap</span>
                <p id="mld_description" class="text-xs text-slate-600 bg-slate-50 p-3 rounded-xl border border-slate-200/60 leading-relaxed italic">
                    -
                </p>
            </div>
        </div>

        {{-- Modal Footer --}}
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="closeLogDetailModal()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition cursor-pointer shadow-2xs">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
    function openLogDetailModal(payload) {
        document.getElementById('mld_date').textContent = payload.date || '-';
        document.getElementById('mld_user_name').textContent = payload.user_name || 'Sistem';
        document.getElementById('mld_user_role').textContent = payload.user_role || 'Otomatis';
        
        // Badge
        const badgeContainer = document.getElementById('mld_action_badge');
        let badgeColor = 'bg-slate-100 text-slate-700 border-slate-200';
        if (payload.action_type === 'document_approved') {
            badgeColor = 'bg-emerald-50 text-emerald-800 border-emerald-200/80';
        } else if (payload.action_type === 'document_needs_revision') {
            badgeColor = 'bg-amber-50 text-amber-800 border-amber-200/80';
        } else if (payload.action_type === 'document_resubmitted') {
            badgeColor = 'bg-indigo-50 text-indigo-800 border-indigo-200/80';
        } else if (payload.action_type === 'document_submitted') {
            badgeColor = 'bg-blue-50 text-blue-800 border-blue-200/80';
        }
        badgeContainer.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-2xs font-semibold border ${badgeColor}">${payload.action_label}</span>`;

        document.getElementById('mld_doc_name').textContent = payload.document_name || payload.description || '-';
        document.getElementById('mld_dept').textContent = payload.department_name || '-';
        document.getElementById('mld_folder').textContent = payload.folder_name || '-';
        document.getElementById('mld_project').textContent = payload.project_name || '-';
        document.getElementById('mld_org').textContent = payload.organization_name || '-';
        document.getElementById('mld_description').textContent = payload.description || '-';

        // Review notes
        const notesContainer = document.getElementById('mld_notes_container');
        if (payload.review_notes) {
            document.getElementById('mld_notes_text').textContent = payload.review_notes;
            notesContainer.classList.remove('hidden');
        } else {
            notesContainer.classList.add('hidden');
        }

        document.getElementById('modal-log-detail').classList.remove('hidden');
    }

    function closeLogDetailModal() {
        document.getElementById('modal-log-detail').classList.add('hidden');
    }
</script>
@endsection
