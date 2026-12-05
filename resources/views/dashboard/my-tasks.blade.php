@extends('layouts.app', [
    'title' => 'Tugas Saya',
    'breadcrumbs' => ['Tugas Saya' => null]
])

@section('content')
<div class="space-y-5">
    {{-- Compact Header + Summary Strip --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight">Tugas Saya</h1>
                    @if(Auth::user()->department)
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono border border-slate-200/80">
                            {{ Auth::user()->department->code }}
                        </span>
                        <span class="text-xs text-slate-500">{{ Auth::user()->department->name }}</span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @if($projects->count() > 1)
                    <form method="GET" action="{{ route('my-tasks.index') }}">
                        <select name="project_id"
                                onchange="this.form.submit()"
                                class="bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-blue-500 transition cursor-pointer">
                            <option value="">Semua Proyek ({{ $projects->count() }})</option>
                            @foreach($projects as $proj)
                                <option value="{{ $proj->id }}" {{ $selectedProject?->id === $proj->id ? 'selected' : '' }}>
                                    {{ $proj->project_name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <a href="{{ route('my-folders.index', $selectedProject ? ['project_id' => $selectedProject->id] : []) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-xs font-semibold shadow-2xs transition">
                    <span>Lihat Semua Folder</span>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>

        {{-- Quiet 1-Row Priority Metrics --}}
        <div class="px-5 py-2.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-3 flex-wrap text-xs">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $summary['revision_count'] > 0 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-white border-slate-200 text-slate-500' }}">
                    <span>Perlu Revisi</span>
                    <strong class="font-bold">{{ $summary['revision_count'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold {{ $summary['empty_required_count'] > 0 ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-white border-slate-200 text-slate-500' }}">
                    <span>Folder Wajib Kosong</span>
                    <strong class="font-bold">{{ $summary['empty_required_count'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 text-[11px] font-semibold">
                    <span>Menunggu Review</span>
                    <strong class="font-bold text-slate-900">{{ $summary['pending_count'] }}</strong>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-800 text-[11px] font-semibold">
                    <span>Terverifikasi</span>
                    <strong class="font-bold text-emerald-950">{{ $summary['approved_count'] }}</strong>
                </span>
            </div>

            <span class="text-[11px] text-slate-500 font-medium">
                Folder terisi: <strong class="text-slate-800">{{ $summary['filled_folders'] }} / {{ $summary['total_folders'] }}</strong>
            </span>
        </div>
    </div>

    {{-- SECTION 1: DOKUMEN PERLU REVISI SEGERA --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full {{ $revisionDocuments->isNotEmpty() ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
                <h2 class="text-sm font-bold text-slate-900">Dokumen Perlu Revisi</h2>
                <span class="text-xs font-semibold text-slate-400">({{ $revisionDocuments->count() }})</span>
            </div>
        </div>

        @if($revisionDocuments->isEmpty())
            <div class="px-5 py-6 text-xs text-slate-500 flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>Tidak ada dokumen yang memerlukan revisi saat ini.</span>
            </div>
        @else
            <div id="my-tasks-revisions-list" class="divide-y divide-slate-100">
                @foreach($revisionDocuments as $item)
                    @php
                        $doc = $item['document'];
                        $assignment = $item['assignment'];
                    @endphp
                    <div class="px-5 py-4 hover:bg-slate-50/70 transition flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-slate-900">{{ $doc->document_name }}</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Perlu Revisi</span>
                                </span>
                            </div>

                            <div class="text-xs text-slate-500 flex items-center gap-1.5 flex-wrap">
                                <span class="font-medium text-slate-700">{{ $item['folder_name'] }}</span>
                                <span class="text-slate-300">•</span>
                                <span>{{ $item['project_name'] }}</span>
                                @if($doc->reviewer)
                                    <span class="text-slate-300">•</span>
                                    <span>Reviewer: {{ $doc->reviewer->name }}</span>
                                @endif
                            </div>

                            @if($doc->review_notes)
                                <div class="mt-1.5 px-3 py-2 rounded-xl bg-amber-50/80 border border-amber-200/80 text-xs text-amber-950 leading-relaxed max-w-2xl">
                                    <span class="font-semibold">Catatan Revisi:</span> {{ $doc->review_notes }}
                                </div>
                            @endif
                        </div>

                        <div class="shrink-0 self-start md:self-center">
                            <a href="{{ route('department-folders.show', $assignment->id) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-2xs transition whitespace-nowrap">
                                <span>Perbaiki & Unggah</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
            <div id="my-tasks-revisions-pagination" class="hidden px-5 py-3 border-t border-slate-100 bg-slate-50/40"></div>
        @endif
    </div>

    {{-- SECTION 2: FOLDER WAJIB BELUM DIISI --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full {{ $emptyRequiredFolders->isNotEmpty() ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                <h2 class="text-sm font-bold text-slate-900">Folder Wajib Belum Diisi</h2>
                <span class="text-xs font-semibold text-slate-400">({{ $emptyRequiredFolders->count() }})</span>
            </div>
        </div>

        @if($emptyRequiredFolders->isEmpty())
            <div class="px-5 py-6 text-xs text-slate-500 flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>Seluruh folder wajib pada unit kerja Anda sudah memiliki berkas dokumen.</span>
            </div>
        @else
            <div id="my-tasks-empty-req-list" class="divide-y divide-slate-100">
                @foreach($emptyRequiredFolders as $assignment)
                    @php
                        $pFolder = $assignment->projectFolder;
                        $project = $pFolder?->isoProject;
                    @endphp
                    <div class="px-5 py-3.5 hover:bg-slate-50/70 transition flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-sm text-slate-900">{{ $pFolder?->folder_name }}</span>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/70">Wajib</span>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ $project?->project_name }}
                                @if($pFolder?->description)
                                    <span class="text-slate-300 mx-1">•</span>
                                    <span class="text-slate-400">{{ \Illuminate\Support\Str::limit($pFolder->description, 90) }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="shrink-0 self-start sm:self-center">
                            <a href="{{ route('department-folders.show', $assignment->id) }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-2xs transition whitespace-nowrap">
                                <span>Unggah Berkas</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
            <div id="my-tasks-empty-req-pagination" class="hidden px-5 py-3 border-t border-slate-100 bg-slate-50/40"></div>
        @endif
    </div>

    {{-- SECTION 3: FOLDER OPSIONAL / KUSTOM BELUM DIISI (COMPACT, SHOWN ONLY IF ANY) --}}
    @if($emptyOtherFolders->isNotEmpty())
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-800">Folder Opsional & Kustom Belum Diisi</h2>
                    <span class="text-xs font-semibold text-slate-400">({{ $emptyOtherFolders->count() }})</span>
                </div>
            </div>

            <div id="my-tasks-other-list" class="divide-y divide-slate-100">
                @foreach($emptyOtherFolders as $assignment)
                    @php
                        $pFolder = $assignment->projectFolder;
                        $isStd = $pFolder?->isStandard();
                    @endphp
                    <div class="px-5 py-3 hover:bg-slate-50/70 transition flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-xs text-slate-800">{{ $pFolder?->folder_name }}</span>
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-md {{ $isStd ? 'bg-amber-50 text-amber-700 border border-amber-200/70' : 'bg-purple-50 text-purple-700 border border-purple-200/70' }}">
                                    {{ $isStd ? 'Opsional' : 'Kustom' }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $pFolder?->isoProject?->project_name }}</div>
                        </div>

                        <a href="{{ route('department-folders.show', $assignment->id) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-xs font-semibold transition shrink-0">
                            <span>Buka Folder</span>
                        </a>
                    </div>
                @endforeach
            </div>
            <div id="my-tasks-other-pagination" class="hidden px-5 py-3 border-t border-slate-100 bg-slate-50/40"></div>
        </div>
    @endif

    {{-- SECTION 4: DOKUMEN SEDANG MENUNGGU REVIEW --}}
    @if($pendingDocuments->isNotEmpty())
        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    <h2 class="text-sm font-bold text-slate-900">Menunggu Review Konsultan</h2>
                    <span class="text-xs font-semibold text-slate-400">({{ $pendingDocuments->count() }})</span>
                </div>
            </div>

            <div id="my-tasks-pending-list" class="divide-y divide-slate-100">
                @foreach($pendingDocuments as $item)
                    @php
                        $doc = $item['document'];
                        $assignment = $item['assignment'];
                    @endphp
                    <div class="px-5 py-3 hover:bg-slate-50/70 transition flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-xs text-slate-900 truncate">{{ $doc->document_name }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                {{ $item['folder_name'] }} • Diunggah {{ $doc->created_at->format('d/m/Y') }}
                            </div>
                        </div>

                        <a href="{{ route('department-folders.show', $assignment->id) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold transition shrink-0">
                            <span>Lihat</span>
                        </a>
                    </div>
                @endforeach
            </div>
            <div id="my-tasks-pending-pagination" class="hidden px-5 py-3 border-t border-slate-100 bg-slate-50/40"></div>
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.BestQPaginator?.register({
            id: 'my-tasks-revisions',
            itemSelector: '#my-tasks-revisions-list > div',
            barId: 'my-tasks-revisions-pagination',
            perPage: 10,
            perPageOptions: [5, 10, 25],
            itemLabel: 'dokumen revisi',
        });

        window.BestQPaginator?.register({
            id: 'my-tasks-empty-req',
            itemSelector: '#my-tasks-empty-req-list > div',
            barId: 'my-tasks-empty-req-pagination',
            perPage: 10,
            perPageOptions: [5, 10, 25],
            itemLabel: 'folder wajib',
        });

        window.BestQPaginator?.register({
            id: 'my-tasks-other',
            itemSelector: '#my-tasks-other-list > div',
            barId: 'my-tasks-other-pagination',
            perPage: 10,
            perPageOptions: [5, 10, 25],
            itemLabel: 'folder',
        });

        window.BestQPaginator?.register({
            id: 'my-tasks-pending',
            itemSelector: '#my-tasks-pending-list > div',
            barId: 'my-tasks-pending-pagination',
            perPage: 10,
            perPageOptions: [5, 10, 25],
            itemLabel: 'dokumen',
        });
    });
</script>
@endsection
