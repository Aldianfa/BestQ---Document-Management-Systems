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
                    <strong class="font-bold">{{ $summary['new_submission_count'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $summary['resubmitted_count'] > 0 ? 'bg-indigo-50 border-indigo-200 text-indigo-800' : 'bg-white border-slate-200 text-slate-500' }}">
                    <span>Revisi Ulang</span>
                    <strong class="font-bold">{{ $summary['resubmitted_count'] }}</strong>
                </span>
                <span class="text-slate-300">|</span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 text-[11px] font-semibold">
                    <span>Menunggu Perbaikan PIC</span>
                    <strong class="font-bold {{ $summary['revision_waiting_count'] > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ $summary['revision_waiting_count'] }}</strong>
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
                    Semua Antrean ({{ $summary['pending_count'] }})
                </button>
                <button type="button" onclick="filterAdminTasks('resubmitted')" data-task-filter="resubmitted"
                        class="admin-task-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                    Revisi Diajukan Ulang ({{ $summary['resubmitted_count'] }})
                </button>
                <button type="button" onclick="filterAdminTasks('new')" data-task-filter="new"
                        class="admin-task-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                    Dokumen Baru ({{ $summary['new_submission_count'] }})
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

        @if($pendingDocuments->isEmpty())
            <div class="px-5 py-10 text-center text-xs text-slate-500">
                <svg class="w-8 h-8 mx-auto text-emerald-500 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <div class="font-semibold text-slate-700">Semua dokumen telah ditinjau.</div>
                <p class="text-slate-400 mt-0.5">Tidak ada antrean dokumen yang menunggu review saat ini.</p>
            </div>
        @else
            <div>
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
                            <tr class="admin-task-row hover:bg-slate-50/70 transition-colors"
                                data-task-type="{{ $typeKey }}"
                                data-search="{{ strtolower($doc->document_name . ' ' . $item['folder_name'] . ' ' . $item['department_name'] . ' ' . $item['department_code'] . ' ' . $item['project_name']) }}">
                                <td class="py-3 px-4 align-top">
                                    <div class="font-bold text-slate-900 text-xs break-words leading-snug">{{ $doc->document_name }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1" title="{{ $item['folder_name'] }}">{{ $item['folder_name'] }}</div>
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
                                    <a href="{{ $targetUrl }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-2xs transition">
                                        <span>Periksa & Review</span>
                                    </a>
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

<script>
    let currentAdminTaskFilter = 'all';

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
