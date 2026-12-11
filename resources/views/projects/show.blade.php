@extends('layouts.app', [
    'title' => $project->project_name,
    'breadcrumbs' => [
        'Daftar Proyek ISO' => route('projects.index'),
        $project->project_name => null
    ]
])

@section('content')
@php
    $departmentsData = $project->organization?->activeDepartments->map(function ($dept) use ($project) {
        $folderAssignments = collect();
        foreach ($project->folders as $folder) {
            $assignment = $folder->departmentFolders->firstWhere('department_id', $dept->id);
            if ($assignment) {
                $folderAssignments->push([
                    'folder' => $folder,
                    'assignment' => $assignment,
                    'documents' => $assignment->documents,
                ]);
            }
        }

        $docsCount = $folderAssignments->sum(fn($fa) => $fa['documents']->count());
        $pendingCount = $folderAssignments->sum(fn($fa) => $fa['documents']->where('status', \App\Enums\DocumentReviewStatus::Pending)->count());
        $approvedCount = $folderAssignments->sum(fn($fa) => $fa['documents']->where('status', \App\Enums\DocumentReviewStatus::Approved)->count());
        $revisionCount = $folderAssignments->sum(fn($fa) => $fa['documents']->where('status', \App\Enums\DocumentReviewStatus::NeedsRevision)->count());

        return [
            'department' => $dept,
            'folderAssignments' => $folderAssignments,
            'docsCount' => $docsCount,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'revisionCount' => $revisionCount,
        ];
    }) ?? collect();

    $allDocs = $project->folders->flatMap(fn($f) => $f->departmentFolders->flatMap(fn($df) => $df->documents));
    $totalDocsCount = $allDocs->count();
    $approvedDocsCount = $allDocs->where('status', \App\Enums\DocumentReviewStatus::Approved)->count();
    $needsRevisionDocsCount = $allDocs->where('status', \App\Enums\DocumentReviewStatus::NeedsRevision)->count();
    $pendingDocsCount = $allDocs->where('status', \App\Enums\DocumentReviewStatus::Pending)->count();

    // Default active department: first with pending reviews, or the first department
    $firstPendingDept = $departmentsData->firstWhere('pendingCount', '>', 0);
    $defaultDeptId = $firstPendingDept ? $firstPendingDept['department']->id : ($departmentsData->first()['department']->id ?? null);
@endphp

<div class="space-y-4">
    {{-- Minimal Project Header --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        {{-- Row 1: Clean Title, Quiet Meta & Single Primary Action --}}
        <div class="px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight leading-snug">
                        {{ $project->project_name }}
                    </h1>
                    @if($project->status->value === 'active')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>{{ $project->status->label() }}</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-semibold rounded-md bg-slate-100 text-slate-600 border border-slate-200 shrink-0">
                            <span>{{ $project->status->label() }}</span>
                        </span>
                    @endif
                </div>

                <div class="text-xs text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                    <span class="font-medium text-slate-700">{{ $project->organization?->name }}</span>
                    <span class="text-slate-300">•</span>
                    <span>{{ $project->isoStandard?->name }}</span>
                    @if($project->start_date || $project->end_date)
                        <span class="text-slate-300">•</span>
                        <span>{{ $project->start_date ? $project->start_date->format('d/m/Y') : '-' }} - {{ $project->end_date ? $project->end_date->format('d/m/Y') : '-' }}</span>
                    @endif
                </div>
                @if($project->consultants->isNotEmpty())
                    <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                        <span class="text-[11px] font-semibold text-slate-500">Konsultan:</span>
                        @foreach($project->consultants as $c)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200/70 text-[11px] font-semibold">
                                {{ $c->name }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-2 shrink-0 self-start sm:self-auto flex-wrap">
                @if(Auth::user()->isConsultantAdmin())
                    <button type="button"
                            onclick="document.getElementById('modal-project-members').classList.remove('hidden')"
                            class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 font-semibold py-2 px-3.5 rounded-xl shadow-2xs transition text-xs inline-flex items-center gap-1.5 cursor-pointer">
                        <span>Atur Tim Proyek</span>
                    </button>
                @endif

                @can('configureFolders', $project)
                    <a href="{{ route('projects.folders.index', $project->id) }}" 
                       class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-3.5 rounded-xl shadow-xs hover:shadow transition text-xs inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                        </svg>
                        <span>Kelola Folder</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Row 2: Calm Utility Bar (Google Drive + View Switcher) --}}
        <div class="px-5 py-2.5 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 text-xs">
            {{-- Left: Google Drive Connection --}}
            <div class="flex items-center gap-2 flex-wrap min-w-0">
                @can('manageGoogleDrive', $project)
                    @php
                        $driveConnection = $project->googleDriveConnection;
                        $driveConfigured = $isGoogleDriveConfigured ?? false;
                    @endphp
                    <svg class="w-4 h-4 shrink-0 {{ $driveConnection ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>

                    @if($driveConnection)
                        <span class="font-medium text-slate-700 truncate max-w-[220px]" title="Google Drive Terhubung: {{ $driveConnection->google_email }}">
                            {{ $driveConnection->google_email }}
                        </span>
                        @if($driveConnection->root_folder_url)
                            <a href="{{ $driveConnection->root_folder_url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-700 font-semibold transition">
                                <span>Buka Drive</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        @endif
                        <span class="text-slate-300">•</span>
                        <button type="button"
                                onclick="document.getElementById('modal-disconnect-drive').classList.remove('hidden')"
                                class="text-slate-500 hover:text-rose-600 font-medium cursor-pointer transition">
                            Putuskan
                        </button>
                    @else
                        <span class="text-slate-500">Google Drive belum terhubung</span>
                        <a href="{{ $driveConfigured ? route('projects.google-drive.connect', $project->id) : '#' }}"
                           @if(! $driveConfigured) onclick="return false;" aria-disabled="true" title="Isi GOOGLE_DRIVE_CLIENT_ID dan GOOGLE_DRIVE_CLIENT_SECRET pada .env" @endif
                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold transition {{ $driveConfigured ? 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer' : 'bg-slate-200 text-slate-500 cursor-not-allowed' }}">
                            <span>Hubungkan Google Drive</span>
                        </a>
                    @endif
                @endcan
            </div>

            {{-- Right: Clean Mode Switcher --}}
            <div class="bg-slate-200/60 p-0.5 rounded-lg flex items-center gap-0.5 shrink-0 self-start sm:self-auto flex-wrap">
                <button type="button" 
                        id="btn-mode-dept" 
                        onclick="switchMainMode('dept')"
                        class="px-2.5 py-1 rounded-md text-xs font-semibold transition cursor-pointer bg-white text-blue-600 shadow-2xs">
                    Per Unit
                </button>
                <button type="button" 
                        id="btn-mode-clauses" 
                        onclick="switchMainMode('clauses')"
                        class="px-2.5 py-1 rounded-md text-xs font-semibold transition cursor-pointer text-slate-600 hover:text-slate-900">
                    Matriks Klausul ({{ $clauseMatrix['summary']['compliance_percent'] }}%)
                </button>
                <button type="button" 
                        id="btn-mode-folders" 
                        onclick="switchMainMode('folders')"
                        class="px-2.5 py-1 rounded-md text-xs font-semibold transition cursor-pointer text-slate-600 hover:text-slate-900">
                    Master Folder ({{ $project->folders->count() }})
                </button>
            </div>
        </div>
    </div>

    {{-- SECTION: PENILAIAN DOKUMEN PER DEPARTEMEN --}}
    <div>
        <h2 class="sr-only">Penilaian Dokumen per Departemen</h2>

        {{-- SPLIT SCREEN 2 KOLOM (MASTER-DETAIL) --}}
        <div id="view-department-review" class="flex flex-col lg:flex-row items-start gap-5">
            
            {{-- KOLOM KIRI: DAFTAR DEPARTEMEN VERTICAL (MASTER PANE) --}}
            <div class="w-full lg:w-72 xl:w-80 shrink-0 bg-white border border-slate-200/90 rounded-2xl shadow-xs p-3.5 flex flex-col">
                <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-slate-100">
                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">Unit Kerja</span>
                    <span class="text-xs font-semibold text-slate-400">{{ $departmentsData->count() }} Unit</span>
                </div>

                {{-- Department Search Filter --}}
                <div class="mb-2.5">
                    <div class="relative">
                        <input type="text" 
                               id="dept-search-input" 
                               oninput="filterDepartmentsList(this.value)"
                               placeholder="Cari unit..." 
                               class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 transition">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>

                {{-- Vertical Department Cards List --}}
                <div id="dept-cards-list" class="space-y-1.5 overflow-y-auto max-h-[680px] pr-0.5 scrollbar-thin">
                    @forelse($departmentsData as $dData)
                        @php
                            $dept = $dData['department'];
                            $isDefault = $defaultDeptId === $dept->id;
                        @endphp
                        <button type="button" 
                                onclick="selectDepartment({{ $dept->id }})"
                                id="dept-card-btn-{{ $dept->id }}"
                                data-dept-id="{{ $dept->id }}"
                                data-name="{{ strtolower($dept->name) }}"
                                data-code="{{ strtolower($dept->code) }}"
                                class="dept-card-btn w-full text-left p-2.5 rounded-xl border transition-all cursor-pointer flex items-center justify-between gap-2.5 {{ $isDefault ? 'bg-blue-50/70 border-blue-500 shadow-2xs ring-1 ring-blue-500/20' : 'bg-white hover:bg-slate-50/90 border-slate-200/80' }}">
                            
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div id="dept-avatar-{{ $dept->id }}" 
                                     class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors {{ $isDefault ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-500' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>

                                <div class="min-w-0">
                                    <div id="dept-name-{{ $dept->id }}" class="font-semibold text-xs truncate leading-snug {{ $isDefault ? 'text-blue-900' : 'text-slate-800' }}" title="{{ $dept->name }}">
                                        {{ $dept->name }}
                                    </div>

                                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap text-[11px] text-slate-400">
                                        <span class="font-mono text-[10px] text-slate-500">{{ $dept->code }}</span>
                                        <span>•</span>
                                        <span id="side-doc-count-{{ $dept->id }}">{{ $dData['docsCount'] }} Berkas</span>

                                        <span id="side-pending-wrap-{{ $dept->id }}" class="{{ $dData['pendingCount'] > 0 ? 'inline-flex' : 'hidden' }} items-center gap-1">
                                            <span>•</span>
                                            <span id="side-pending-badge-{{ $dept->id }}" class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 leading-none">
                                                <span id="side-pending-text-{{ $dept->id }}">{{ $dData['pendingCount'] }} Review</span>
                                            </span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    @empty
                        <div class="py-8 text-center text-slate-400 text-xs">Belum ada unit kerja terdaftar.</div>
                    @endforelse
                </div>
            </div>

            {{-- KOLOM KANAN: DETAIL FOLDER & DOKUMEN UNIT TERPILIH (DETAIL PANE) --}}
            <div class="flex-1 min-w-0 w-full space-y-3">
                <div id="department-panes">
                    @foreach($departmentsData as $dData)
                        @php
                            $dept = $dData['department'];
                            $isDefault = $defaultDeptId === $dept->id;
                        @endphp
                        <div id="dept-pane-{{ $dept->id }}" class="dept-pane {{ $isDefault ? '' : 'hidden' }} space-y-3" data-dept-id="{{ $dept->id }}">
                            
                            {{-- Unified Clean Unit Header + Filter & Folder Controls --}}
                            <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
                                {{-- Top Row: Unit Title + Search Folder --}}
                                <div class="px-4 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <h3 class="text-base font-bold text-slate-900 truncate" title="{{ $dept->name }}">{{ $dept->name }}</h3>
                                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono border border-slate-200/80 shrink-0">{{ $dept->code }}</span>
                                    </div>

                                    <div class="relative w-full sm:w-56 shrink-0">
                                        <input type="text" 
                                               id="folder-search-{{ $dept->id }}" 
                                               oninput="filterFoldersList('{{ $dept->id }}', this.value)"
                                               placeholder="Cari folder..." 
                                               class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 transition">
                                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                    </div>
                                </div>

                                {{-- Bottom Row: Status Filter Tabs (Left) + Quiet Folder Controls (Right) --}}
                                <div class="px-4 py-2.5 bg-slate-50/70 border-t border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-2.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <button type="button" 
                                                onclick="filterDocumentsByStatus('all')" 
                                                data-status-filter="all"
                                                class="doc-filter-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs">
                                            <span>Semua</span>
                                            <span id="filter-count-all-{{ $dept->id }}" class="doc-filter-count text-[11px] font-bold text-white/90">{{ $dData['docsCount'] }}</span>
                                        </button>

                                        <button type="button" 
                                                onclick="filterDocumentsByStatus('pending')" 
                                                data-status-filter="pending"
                                                class="doc-filter-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                                            <span class="doc-filter-dot w-1.5 h-1.5 rounded-full bg-blue-500" data-default-dot="bg-blue-500"></span>
                                            <span>Menunggu Review</span>
                                            <span id="filter-count-pending-{{ $dept->id }}" class="doc-filter-count text-[11px] font-bold text-slate-500">{{ $dData['pendingCount'] }}</span>
                                        </button>

                                        <button type="button" 
                                                onclick="filterDocumentsByStatus('needs_revision')" 
                                                data-status-filter="needs_revision"
                                                class="doc-filter-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                                            <span class="doc-filter-dot w-1.5 h-1.5 rounded-full bg-amber-500" data-default-dot="bg-amber-500"></span>
                                            <span>Revisi</span>
                                            <span id="filter-count-revision-{{ $dept->id }}" class="doc-filter-count text-[11px] font-bold text-slate-500">{{ $dData['revisionCount'] }}</span>
                                        </button>

                                        <button type="button" 
                                                onclick="filterDocumentsByStatus('approved')" 
                                                data-status-filter="approved"
                                                class="doc-filter-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                                            <span class="doc-filter-dot w-1.5 h-1.5 rounded-full bg-emerald-500" data-default-dot="bg-emerald-500"></span>
                                            <span>Disetujui</span>
                                            <span id="filter-count-approved-{{ $dept->id }}" class="doc-filter-count text-[11px] font-bold text-slate-500">{{ $dData['approvedCount'] }}</span>
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-1.5 text-xs shrink-0 flex-wrap">
                                        @if($projectClauses->isNotEmpty())
                                            <select id="clause-filter-{{ $dept->id }}"
                                                    onchange="filterDocumentsByClause(this.value)"
                                                    aria-label="Filter berdasarkan klausul ISO"
                                                    class="px-2 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 text-[11px] font-semibold focus:outline-none focus:border-blue-500 max-w-[175px] cursor-pointer">
                                                <option value="all">Semua Klausul</option>
                                                @foreach($projectClauses as $pClause)
                                                    <option value="{{ $pClause->id }}">{{ $pClause->clause_code }} - {{ \Illuminate\Support\Str::limit($pClause->title, 26) }}</option>
                                                @endforeach
                                            </select>
                                        @endif

                                        <button type="button" 
                                                id="btn-toggle-empty-{{ $dept->id }}"
                                                onclick="toggleHideEmptyFolders('{{ $dept->id }}')"
                                                data-hidden="false"
                                                class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-[11px] font-semibold transition cursor-pointer"
                                                title="Sembunyikan folder yang belum memiliki berkas">
                                            <span id="label-toggle-empty-{{ $dept->id }}">Sembunyikan Kosong</span>
                                        </button>

                                        <button type="button" 
                                                onclick="expandAllFolders('{{ $dept->id }}')"
                                                class="px-2 py-1 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 text-[11px] font-semibold transition cursor-pointer"
                                                title="Buka semua folder">
                                            Buka
                                        </button>

                                        <button type="button" 
                                                onclick="collapseAllFolders('{{ $dept->id }}')"
                                                class="px-2 py-1 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-200/60 text-[11px] font-semibold transition cursor-pointer"
                                                title="Tutup semua folder">
                                            Tutup
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Folder Cards Container --}}
                            <div id="folders-container-{{ $dept->id }}" class="space-y-3">
                                {{-- Empty Search State Notice --}}
                                <div id="folder-search-empty-{{ $dept->id }}" class="hidden py-8 text-center text-slate-400 text-xs bg-white rounded-2xl border border-dashed border-slate-200">
                                    Tidak ada folder yang cocok dengan kriteria pencarian.
                                </div>

                                @forelse($dData['folderAssignments'] as $fa)
                                    @php
                                        $folder = $fa['folder'];
                                        $assignment = $fa['assignment'];
                                        $documents = $fa['documents'];
                                        $isStd = $folder->isStandard();
                                        $isReq = $isStd && $folder->isoStandardFolder?->is_required;
                                        $folderPending = $documents->where('status', \App\Enums\DocumentReviewStatus::Pending)->count();
                                        $isExpanded = $folderPending > 0;
                                    @endphp

                                    <div class="folder-card bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden transition-all duration-150" 
                                         id="folder-card-{{ $dept->id }}-{{ $folder->id }}"
                                         data-folder-id="{{ $folder->id }}"
                                         data-folder-name="{{ strtolower($folder->folder_name) }}"
                                         data-doc-count="{{ $documents->count() }}"
                                         data-pending-count="{{ $folderPending }}">
                                        
                                        {{-- Folder Card Header (Clickable Accordion Trigger) --}}
                                        <div onclick="toggleFolderAccordion('{{ $dept->id }}', '{{ $folder->id }}')"
                                             role="button"
                                             tabindex="0"
                                             class="p-4 sm:p-4.5 border-b border-slate-100 bg-slate-50/50 hover:bg-slate-100/70 transition cursor-pointer flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 select-none">
                                            <div class="flex items-center gap-3 min-w-0">
                                                {{-- Google Drive Folder Icon --}}
                                                <div class="w-9 h-8 shrink-0 {{ $isReq ? 'text-blue-600' : ($isStd ? 'text-amber-500' : 'text-purple-600') }}">
                                                    <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                                        <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="currentColor" fill-opacity="0.2"/>
                                                        <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="currentColor"/>
                                                    </svg>
                                                </div>

                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <h4 class="font-bold text-slate-900 text-sm sm:text-base">{{ $folder->folder_name }}</h4>
                                                        @if($isReq)
                                                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/60">Wajib</span>
                                                        @elseif($isStd)
                                                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/60">Opsional</span>
                                                        @else
                                                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200/60">Kustom</span>
                                                        @endif
                                                    </div>
                                                    <p class="text-xs text-slate-400 mt-0.5 truncate max-w-xl">{{ $folder->description ?? 'Tidak ada keterangan khusus.' }}</p>
                                                </div>
                                            </div>

                                            {{-- Folder Doc Stats Pill & Chevron Indicator --}}
                                            <div class="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
                                                <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 shadow-2xs">
                                                    {{ $documents->count() }} Berkas
                                                </span>

                                                <span id="folder-pending-badge-{{ $dept->id }}-{{ $folder->id }}"
                                                      class="{{ $folderPending > 0 ? '' : 'hidden' }} text-xs font-bold px-2.5 py-1 rounded-lg bg-blue-100 text-blue-800 border border-blue-200 shadow-2xs">
                                                    {{ $folderPending }} Menunggu Review
                                                </span>

                                                <div class="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 ml-1">
                                                    <svg id="folder-chevron-{{ $dept->id }}-{{ $folder->id }}" 
                                                         class="w-4 h-4 transition-transform duration-200 {{ $isExpanded ? 'rotate-180' : '' }}" 
                                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- In-Place Documents List Inside Folder (Collapsed by default unless pending > 0) --}}
                                        <div id="folder-body-{{ $dept->id }}-{{ $folder->id }}" 
                                             class="folder-body p-4 sm:p-5 {{ $isExpanded ? '' : 'hidden' }}">
                                            @if($documents->isEmpty())
                                                <div class="py-6 text-center text-slate-400 text-xs bg-slate-50/50 rounded-xl border border-dashed border-slate-200">
                                                    Unit {{ $dept->name }} belum mengunggah dokumen pada folder ini.
                                                </div>
                                            @else
                                                <div>
                                                    <table class="w-full table-fixed text-left border-collapse text-xs">
                                                        <thead>
                                                            <tr class="text-slate-400 font-semibold uppercase tracking-wider border-b border-slate-100">
                                                                <th class="pb-2.5 pl-1 pr-3">Dokumen</th>
                                                                <th class="pb-2.5 px-2 text-center w-32">Status</th>
                                                                <th class="pb-2.5 pl-2 pr-1 text-right w-48">Aksi</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="divide-y divide-slate-100">
                                                            @foreach($documents as $doc)
                                                                @php
                                                                    $docClauseIds = $doc->clauses->pluck('id')->values()->all();
                                                                    $folderDefaultClauseIds = $folder->isoStandardFolder?->clauses?->pluck('id')->values()->all() ?? [];
                                                                @endphp
                                                                <tr id="doc-row-{{ $doc->id }}" 
                                                                    data-status="{{ $doc->status->value }}"
                                                                    data-clause-ids="{{ implode(',', $docClauseIds) }}"
                                                                    class="doc-row hover:bg-slate-50/70 transition-colors group">
                                                                    
                                                                    {{-- Document Name, Clauses & Uploader Meta --}}
                                                                    <td class="py-3 pl-1 pr-3 align-top">
                                                                        <div class="flex items-start gap-2.5 min-w-0">
                                                                            <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100 shadow-2xs mt-0.5">
                                                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor">
                                                                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15zM7 13h10v1.5H7V13zm0 3h10v1.5H7V16zm0-6h5v1.5H7V10z"/>
                                                                                </svg>
                                                                            </div>
                                                                            <div class="min-w-0 flex-1">
                                                                                <div class="font-bold text-slate-900 group-hover:text-blue-600 transition-colors text-xs break-words leading-snug">
                                                                                    {{ $doc->document_name }}
                                                                                </div>
                                                                                @if($doc->description)
                                                                                    <div class="text-[11px] text-slate-400 line-clamp-1 mt-0.5">{{ $doc->description }}</div>
                                                                                @endif
                                                                                <div class="mt-1 text-[11px] text-slate-400 flex items-center gap-1.5 flex-wrap">
                                                                                    <span class="font-medium text-slate-600">{{ $doc->creator?->name ?? 'PIC Unit' }}</span>
                                                                                    <span>•</span>
                                                                                    <span>{{ $doc->created_at->format('d/m/Y') }}</span>
                                                                                </div>
                                                                                @if($projectClauses->isNotEmpty())
                                                                                    <div id="doc-clauses-container-{{ $doc->id }}" class="mt-1.5 flex items-center gap-1 flex-wrap">
                                                                                        @forelse($doc->clauses as $c)
                                                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                                                                                                  title="Klausul {{ $c->clause_code }}: {{ $c->title }}">
                                                                                                {{ $c->clause_code }}
                                                                                            </span>
                                                                                        @empty
                                                                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-slate-100 text-slate-400 border border-slate-200/70">
                                                                                                Belum dipetakan
                                                                                            </span>
                                                                                        @endforelse
                                                                                    </div>
                                                                                @endif
                                                                            </div>
                                                                        </div>
                                                                    </td>

                                                                    {{-- Status Review Column --}}
                                                                    <td class="py-3 px-2 text-center align-top">
                                                                        <div id="status-badge-container-{{ $doc->id }}">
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
                                                                        </div>
                                                                    </td>

                                                                    {{-- Combined Drive & Review Actions (Zero Slide) --}}
                                                                    <td class="py-3 pl-2 pr-1 text-right align-top">
                                                                        <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                                                            <a href="{{ $doc->drive_url }}" 
                                                                               target="_blank" 
                                                                               rel="noopener noreferrer" 
                                                                               class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition font-semibold text-[11px]"
                                                                               title="Buka berkas di Google Drive (Tab Baru)">
                                                                                <span>Drive</span>
                                                                                <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                                                                </svg>
                                                                            </a>

                                                                            @if(Auth::user()->isAnyConsultant() || Auth::user()->isOrganizationAdmin())
                                                                                <button type="button"
                                                                                        id="btn-review-doc-{{ $doc->id }}"
                                                                                        data-doc-id="{{ $doc->id }}"
                                                                                        data-doc-name="{{ $doc->document_name }}"
                                                                                        data-drive-url="{{ $doc->drive_url }}"
                                                                                        data-doc-status="{{ $doc->status->value }}"
                                                                                        data-review-notes="{{ $doc->review_notes ?? '' }}"
                                                                                        data-dept-name="{{ $dept->name }}"
                                                                                        data-folder-name="{{ $folder->folder_name }}"
                                                                                        data-dept-id="{{ $dept->id }}"
                                                                                        data-assignment-id="{{ $assignment->id }}"
                                                                                        data-clause-ids='@json($docClauseIds)'
                                                                                        data-default-clause-ids='@json($folderDefaultClauseIds)'
                                                                                        onclick="openSideBySideReviewFromButton(this)"
                                                                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[11px] font-semibold shadow-2xs transition cursor-pointer whitespace-nowrap">
                                                                                    <span id="btn-review-label-{{ $doc->id }}">{{ $doc->isApproved() ? 'Ubah Review' : 'Preview & Review' }}</span>
                                                                                </button>
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>

                                                    {{-- Filter Empty Notice inside Folder (Hidden by default, shown when filtering) --}}
                                                    <div class="filter-empty-row hidden py-4 text-center text-slate-400 text-xs italic">
                                                        Tidak ada berkas dengan status ini pada folder ini.
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-12 text-center text-slate-400 text-sm bg-white rounded-2xl border border-slate-200">
                                        Belum ada folder yang ditugaskan ke unit ini.
                                    </div>
                                @endforelse
                            </div>
                            <div id="dept-folders-pagination-{{ $dept->id }}" class="hidden bg-white border border-slate-200/90 rounded-2xl px-4 py-3 shadow-xs"></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- VIEW MODE 2: MATRIKS KEPATUHAN KLAUSUL ISO --}}
        <div id="view-clause-matrix" class="hidden space-y-4">
            @php
                $cmSummary = $clauseMatrix['summary'];
                $cmRows = $clauseMatrix['rows'];
                $canAssessClauses = Auth::user()->isAnyConsultant() || Auth::user()->isOrganizationAdmin();
            @endphp

            {{-- Summary Strip + Export CSV --}}
            <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-xs space-y-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">Matriks Kepatuhan Klausul {{ $project->isoStandard?->code ?? 'ISO' }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Tolak ukur pemenuhan klausul berdasarkan dokumen terverifikasi (target minimal dokumen + verifikasi akhir konsultan).
                        </p>
                    </div>
                    <a href="{{ route('projects.clauses.export', $project->id) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/90 text-xs font-semibold shadow-2xs transition self-start md:self-auto shrink-0">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Export CSV Matriks Klausul</span>
                    </a>
                </div>

                {{-- Metric Cards --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                    <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200/70">
                        <div class="text-[11px] font-semibold text-blue-700">Kepatuhan Klausul Wajib</div>
                        <div class="text-xl font-bold text-blue-950 mt-0.5">{{ $cmSummary['compliance_percent'] }}%</div>
                        <div class="text-[11px] text-blue-700/80">{{ $cmSummary['fulfilled_mandatory_clauses'] }} / {{ $cmSummary['mandatory_clauses'] }} klausul wajib</div>
                    </div>
                    <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/70">
                        <div class="text-[11px] font-semibold text-emerald-700">Terpenuhi</div>
                        <div class="text-xl font-bold text-emerald-950 mt-0.5">{{ $cmSummary['fulfilled_count'] }}</div>
                        <div class="text-[11px] text-emerald-700/80">Siap audit</div>
                    </div>
                    <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200/70">
                        <div class="text-[11px] font-semibold text-amber-800">Sebagian</div>
                        <div class="text-xl font-bold text-amber-950 mt-0.5">{{ $cmSummary['partial_count'] }}</div>
                        <div class="text-[11px] text-amber-700/80">Belum capai target</div>
                    </div>
                    <div class="p-3 rounded-xl bg-sky-50/60 border border-sky-200/70">
                        <div class="text-[11px] font-semibold text-sky-700">Dalam Review</div>
                        <div class="text-xl font-bold text-sky-950 mt-0.5">{{ $cmSummary['in_review_count'] + $cmSummary['needs_revision_count'] }}</div>
                        <div class="text-[11px] text-sky-700/80">Menunggu / revisi</div>
                    </div>
                    <div class="p-3 rounded-xl bg-rose-50/60 border border-rose-200/70">
                        <div class="text-[11px] font-semibold text-rose-700">Belum Ada Bukti</div>
                        <div class="text-xl font-bold text-rose-950 mt-0.5">{{ $cmSummary['gap_count'] }}</div>
                        <div class="text-[11px] text-rose-700/80">Gap perlu diisi</div>
                    </div>
                </div>

                {{-- Filter Bar for Clause Matrix --}}
                <div class="pt-3 border-t border-slate-100 flex flex-col md:flex-row md:items-center md:justify-between gap-2.5">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" onclick="filterClauseMatrix('all')" data-cm-filter="all"
                                class="cm-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs">
                            Semua ({{ $cmSummary['total_clauses'] }})
                        </button>
                        <button type="button" onclick="filterClauseMatrix('gap')" data-cm-filter="gap"
                                class="cm-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                            Belum Ada Bukti ({{ $cmSummary['gap_count'] }})
                        </button>
                        <button type="button" onclick="filterClauseMatrix('partial')" data-cm-filter="partial"
                                class="cm-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                            Sebagian ({{ $cmSummary['partial_count'] }})
                        </button>
                        <button type="button" onclick="filterClauseMatrix('in_review')" data-cm-filter="in_review"
                                class="cm-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                            Dalam Review ({{ $cmSummary['in_review_count'] + $cmSummary['needs_revision_count'] }})
                        </button>
                        <button type="button" onclick="filterClauseMatrix('fulfilled')" data-cm-filter="fulfilled"
                                class="cm-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80">
                            Terpenuhi ({{ $cmSummary['fulfilled_count'] }})
                        </button>
                    </div>

                    <div class="relative w-full md:w-64 shrink-0">
                        <input type="text"
                               id="cm-search-input"
                               oninput="applyClauseMatrixFilters()"
                               placeholder="Cari kode atau judul klausul..."
                               class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 transition">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Clause Accordion Rows --}}
            <div id="cm-rows-container" class="space-y-2.5">
                <div id="cm-empty-filter" class="hidden py-10 text-center text-slate-400 text-xs bg-white rounded-2xl border border-dashed border-slate-200">
                    Tidak ada klausul yang cocok dengan filter saat ini.
                </div>

                @forelse($cmRows as $row)
                    @php
                        $cl = $row['clause'];
                        $st = $row['status'];
                        $badgeClass = match ($st) {
                            'fulfilled' => 'bg-emerald-50 text-emerald-800 border-emerald-200/80',
                            'partial' => 'bg-amber-50 text-amber-800 border-amber-200/80',
                            'in_review' => 'bg-blue-50 text-blue-800 border-blue-200/80',
                            'needs_revision' => 'bg-orange-50 text-orange-800 border-orange-200/80',
                            default => 'bg-rose-50 text-rose-700 border-rose-200/80',
                        };
                    @endphp
                    <div class="cm-clause-card bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden"
                         data-cm-status="{{ $st }}"
                         data-cm-search="{{ strtolower($cl->clause_code . ' ' . $cl->title . ' ' . ($cl->description ?? '')) }}">

                        {{-- Clause Row Header --}}
                        <div onclick="toggleClauseMatrixRow({{ $cl->id }})"
                             role="button"
                             tabindex="0"
                             class="p-4 hover:bg-slate-50/70 transition cursor-pointer flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 select-none">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg font-mono text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70 shrink-0">
                                    {{ $cl->clause_code }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="font-bold text-slate-900 text-sm">{{ $cl->title }}</h4>
                                        @if($cl->is_mandatory)
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wide bg-blue-50 text-blue-700 border border-blue-200/70">Wajib</span>
                                        @else
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-medium uppercase tracking-wide bg-slate-100 text-slate-600 border border-slate-200/80">Opsional</span>
                                        @endif
                                        @if($row['is_manual_override'])
                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200/70"
                                                  title="Verifikasi manual oleh {{ $row['assessed_by_name'] ?? 'Konsultan' }}{{ $row['assessment_notes'] ? ': ' . $row['assessment_notes'] : '' }}">
                                                Verifikasi Manual
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                                        <span><strong>{{ $row['approved_count'] }}/{{ $row['min_documents'] }}</strong> Terverifikasi</span>
                                        <span class="text-slate-300">•</span>
                                        <span>{{ $row['total_documents'] }} Total Dokumen</span>
                                        @if($row['contributing_units_count'] > 0)
                                            <span class="text-slate-300">•</span>
                                            <span>{{ $row['contributing_units_count'] }} Unit ({{ implode(', ', array_slice($row['contributing_units'], 0, 3)) }}{{ $row['contributing_units_count'] > 3 ? ', ...' : '' }})</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 self-start lg:self-auto shrink-0">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold border {{ $badgeClass }}">
                                    {{ $row['status_label'] }}
                                </span>

                                @if($canAssessClauses)
                                    <button type="button"
                                            onclick="event.stopPropagation(); openClauseAssessmentModal({{ $cl->id }}, '{{ addslashes($cl->clause_code) }}', '{{ addslashes($cl->title) }}', '{{ $row['override_status'] ?? 'auto' }}', '{{ addslashes($row['assessment_notes'] ?? '') }}', {{ $row['approved_count'] }}, {{ $row['min_documents'] }})"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200/90 text-xs font-semibold transition cursor-pointer shadow-2xs">
                                        Atur Status
                                    </button>
                                @endif

                                <div class="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400">
                                    <svg id="cm-chevron-{{ $cl->id }}" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                        </div>

                        {{-- Clause Accordion Body: Evidence Documents --}}
                        <div id="cm-body-{{ $cl->id }}" class="hidden border-t border-slate-100 bg-slate-50/40 p-4 space-y-3">
                            @if($cl->description)
                                <p class="text-xs text-slate-500 leading-relaxed">{{ $cl->description }}</p>
                            @endif

                            @if($row['is_manual_override'] && $row['assessment_notes'])
                                <div class="p-3 rounded-xl bg-purple-50/70 border border-purple-200/70 text-xs text-purple-950">
                                    <div class="font-semibold text-purple-900">
                                        Catatan Verifikasi Manual ({{ $row['assessed_by_name'] ?? 'Konsultan' }}{{ $row['assessed_at'] ? ' • ' . $row['assessed_at']->format('d/m/Y H:i') : '' }}):
                                    </div>
                                    <div class="mt-0.5 text-purple-900/90">{{ $row['assessment_notes'] }}</div>
                                </div>
                            @endif

                            @if(empty($row['documents']))
                                <div class="py-5 text-center text-xs text-slate-400 bg-white rounded-xl border border-dashed border-slate-200">
                                    Belum ada dokumen yang dikaitkan ke klausul {{ $cl->clause_code }}.
                                </div>
                            @else
                                <div class="bg-white rounded-xl border border-slate-200/80 overflow-hidden">
                                    <table class="w-full table-fixed text-left border-collapse text-xs">
                                        <thead>
                                            <tr class="bg-slate-50/80 border-b border-slate-100 text-slate-400 uppercase tracking-wider font-semibold">
                                                <th class="py-2.5 px-3">Dokumen &amp; Folder</th>
                                                <th class="py-2.5 px-3 w-36">Unit Kerja</th>
                                                <th class="py-2.5 px-2 w-28 text-center">Status</th>
                                                <th class="py-2.5 px-3 w-36 text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach($row['documents'] as $ev)
                                                @php
                                                    $evDoc = $ev['document'];
                                                    $evClauseIds = $evDoc->clauses->pluck('id')->values()->all();
                                                @endphp
                                                <tr class="hover:bg-slate-50/70">
                                                    <td class="py-2.5 px-3">
                                                        <div class="font-semibold text-slate-900 break-words leading-snug">{{ $evDoc->document_name }}</div>
                                                        <div class="text-[11px] text-slate-400 truncate mt-0.5" title="{{ $ev['folder_name'] }}">{{ $ev['folder_name'] }}</div>
                                                    </td>
                                                    <td class="py-2.5 px-3 text-slate-600">
                                                        <span class="font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700">{{ $ev['department_code'] }}</span>
                                                        <div class="text-[11px] text-slate-500 truncate mt-0.5" title="{{ $ev['department_name'] }}">{{ $ev['department_name'] }}</div>
                                                    </td>
                                                    <td class="py-2.5 px-2 text-center">
                                                        @if($evDoc->isApproved())
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80 whitespace-nowrap">Terverifikasi</span>
                                                        @elseif($evDoc->needsRevision())
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 whitespace-nowrap">Perlu Revisi</span>
                                                        @else
                                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-blue-50 text-blue-800 border border-blue-200/80 whitespace-nowrap">Menunggu</span>
                                                        @endif
                                                    </td>
                                                    <td class="py-2.5 px-3 text-right">
                                                        <div class="inline-flex items-center justify-end gap-1.5">
                                                            <a href="{{ $evDoc->drive_url }}" target="_blank" rel="noopener noreferrer"
                                                               class="px-2 py-1 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold transition">
                                                                Drive
                                                            </a>
                                                            @if($canAssessClauses)
                                                                <button type="button"
                                                                        data-doc-id="{{ $evDoc->id }}"
                                                                        data-doc-name="{{ $evDoc->document_name }}"
                                                                        data-drive-url="{{ $evDoc->drive_url }}"
                                                                        data-doc-status="{{ $evDoc->status->value }}"
                                                                        data-review-notes="{{ $evDoc->review_notes ?? '' }}"
                                                                        data-dept-name="{{ $ev['department_name'] }}"
                                                                        data-folder-name="{{ $ev['folder_name'] }}"
                                                                        data-dept-id="{{ $ev['department_id'] }}"
                                                                        data-assignment-id="{{ $ev['assignment_id'] }}"
                                                                        data-clause-ids='@json($evClauseIds)'
                                                                        data-default-clause-ids="[]"
                                                                        onclick="openSideBySideReviewFromButton(this)"
                                                                        class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold cursor-pointer transition">
                                                                    Review
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-slate-400 text-sm bg-white rounded-2xl border border-slate-200">
                        Standar ISO proyek ini belum memiliki daftar klausul. Consultant Admin dapat menambahkannya di menu Master Standar ISO.
                    </div>
                @endforelse
            </div>
            <div id="cm-pagination" class="hidden bg-white border border-slate-200/90 rounded-2xl px-5 py-3 shadow-xs"></div>
        </div>

        {{-- VIEW MODE 3: STRUKTUR MASTER FOLDER (OVERVIEW PROYEK) --}}
        <div id="view-master-folders" class="hidden space-y-4">
            <div class="flex items-center justify-between px-1">
                <span class="text-xs font-semibold text-slate-500">Menampilkan seluruh konfigurasi folder aktif pada proyek ini.</span>

                {{-- Grid/List Switcher --}}
                <div class="bg-slate-100 p-1 rounded-xl border border-slate-200/80 flex items-center gap-1 shadow-2xs">
                    <button type="button" 
                            id="btn-show-grid" 
                            onclick="setShowFolderView('grid')"
                            class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer bg-white text-blue-600 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span class="hidden sm:inline">Grid</span>
                    </button>
                    <button type="button" 
                            id="btn-show-list" 
                            onclick="setShowFolderView('list')"
                            class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer text-slate-500 hover:text-slate-800">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span class="hidden sm:inline">List</span>
                    </button>
                </div>
            </div>

            {{-- Grid View --}}
            <div id="show-grid-view" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                @forelse($project->folders as $folder)
                    @php
                        $isStd = $folder->isStandard();
                        $isReq = $isStd && $folder->isoStandardFolder?->is_required;
                        $docSum = $folder->departmentFolders->sum(fn($df) => $df->documents->count());
                    @endphp
                    <div class="proj-master-folder-card bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-3">
                                <div class="w-12 h-10 shrink-0 {{ $isReq ? 'text-blue-600' : ($isStd ? 'text-amber-500' : 'text-purple-600') }}">
                                    <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                        <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="currentColor" fill-opacity="0.2"/>
                                        <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="currentColor"/>
                                    </svg>
                                </div>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full {{ $isReq ? 'bg-blue-50 text-blue-700' : ($isStd ? 'bg-amber-50 text-amber-700' : 'bg-purple-50 text-purple-700') }}">
                                    {{ $isReq ? 'Wajib' : ($isStd ? 'Opsional' : 'Kustom') }}
                                </span>
                            </div>
                            <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-2">{{ $folder->folder_name }}</h3>
                            <p class="text-xs text-slate-400 line-clamp-2 mt-1 leading-relaxed">{{ $folder->description ?? 'Tidak ada keterangan khusus.' }}</p>
                        </div>
                        <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ $folder->departmentFolders->count() }} Unit</span>
                            <span class="font-semibold text-slate-800">{{ $docSum }} Berkas</span>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full py-12 text-center text-slate-400 text-sm bg-white rounded-2xl border border-slate-200">
                        Belum ada folder yang dikonfigurasi pada proyek ini.
                    </div>
                @endforelse
            </div>

            {{-- List View --}}
            <div id="show-list-view" class="hidden bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
                <table class="w-full table-fixed text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                            <th class="py-3 px-4">Nama Folder</th>
                            <th class="py-3 px-3 w-24 text-center">Tipe</th>
                            <th class="py-3 px-3 w-24 text-center">Unit</th>
                            <th class="py-3 px-4 w-28 text-center">Berkas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($project->folders as $folder)
                            @php
                                $isStd = $folder->isStandard();
                                $isReq = $isStd && $folder->isoStandardFolder?->is_required;
                                $docSum = $folder->departmentFolders->sum(fn($df) => $df->documents->count());
                            @endphp
                            <tr class="proj-master-folder-row hover:bg-slate-50/80 transition-colors">
                                <td class="py-3.5 px-4 font-semibold text-slate-900 text-xs break-words">
                                    <span>{{ $folder->folder_name }}</span>
                                </td>
                                <td class="py-3.5 px-3 text-center">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md {{ $isReq ? 'bg-blue-50 text-blue-700' : ($isStd ? 'bg-amber-50 text-amber-700' : 'bg-purple-50 text-purple-700') }}">
                                        {{ $isReq ? 'Wajib' : ($isStd ? 'Opsional' : 'Kustom') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3 text-center text-xs text-slate-700 font-medium">
                                    {{ $folder->departmentFolders->count() }} Unit
                                </td>
                                <td class="py-3.5 px-4 text-center font-semibold text-slate-900 text-xs">
                                    {{ $docSum }} Berkas
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div id="proj-master-folders-pagination" class="hidden bg-white border border-slate-200/90 rounded-2xl px-5 py-3 shadow-xs"></div>
        </div>
    </div>
</div>

{{-- MODAL: KONFIRMASI PUTUSKAN KONEKSI GOOGLE DRIVE PROYEK --}}
@can('manageGoogleDrive', $project)
    @if($project->googleDriveConnection)
        <div id="modal-disconnect-drive" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white border border-slate-200 rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Putuskan Koneksi Google Drive?</h3>
                    <button type="button"
                            onclick="document.getElementById('modal-disconnect-drive').classList.add('hidden')"
                            class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                        ✕
                    </button>
                </div>

                <div class="space-y-3 text-xs text-slate-600 leading-relaxed">
                    <p>
                        Anda akan memutus koneksi Google Drive <strong class="text-slate-900">{{ $project->googleDriveConnection->google_email }}</strong> dari proyek <strong class="text-slate-900">{{ $project->project_name }}</strong>.
                    </p>
                    <div class="p-3 bg-emerald-50 border border-emerald-200/80 rounded-xl text-emerald-900">
                        <strong>Berkas Tetap Aman:</strong> Memutus koneksi tidak akan menghapus folder atau file apa pun yang sudah tersimpan di Google Drive instansi. Anda dapat menghubungkan kembali kapan saja.
                    </div>
                </div>

                <form method="POST" action="{{ route('projects.google-drive.disconnect', $project->id) }}" class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    @csrf
                    @method('DELETE')
                    <button type="button"
                            onclick="document.getElementById('modal-disconnect-drive').classList.add('hidden')"
                            class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2 rounded-xl border border-slate-300 text-xs cursor-pointer transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="bg-rose-600 hover:bg-rose-700 text-white font-semibold px-4 py-2 rounded-xl text-xs shadow-2xs cursor-pointer transition">
                        Ya, Putuskan Koneksi
                    </button>
                </form>
            </div>
        </div>
    @endif
@endcan

{{-- MODAL: SIDE-BY-SIDE IN-APP DOCUMENT PREVIEW & REVIEW (FEATURE 1) --}}
<div id="modal-side-by-side-review" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-2 sm:p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-6xl w-full h-[90vh] shadow-2xl flex flex-col overflow-hidden">
        
        {{-- Modal Topbar --}}
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-200/60 shadow-2xs">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1 7V3.5L18.5 9H15zM7 13h10v1.5H7V13zm0 3h10v1.5H7V16zm0-6h5v1.5H7V10z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 id="sb_modal_doc_title" class="text-sm font-bold text-slate-900 truncate max-w-md">Nama Dokumen</h3>
                        <span id="sb_modal_dept_badge" class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-blue-100 text-blue-800">BAAK</span>
                    </div>
                    <div id="sb_modal_folder_title" class="text-2xs text-slate-500 truncate max-w-md">Folder ISO</div>
                </div>
            </div>

            <div class="flex items-center gap-2">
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
                        onclick="closeSideBySideReviewModal()" 
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-200 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Modal Body: Split Screen (Left: Live Drive Preview, Right: Review Form) --}}
        <div class="flex-1 min-h-0 flex flex-col lg:flex-row divide-y lg:divide-y-0 lg:divide-x divide-slate-200">
            
            {{-- Sisi Kiri: In-App Document Preview (65% width) --}}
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

            {{-- Sisi Kanan: Panel Keputusan Penilaian (35% width) --}}
            <div class="w-full lg:w-5/12 xl:w-1/3 h-full bg-slate-50/50 p-5 flex flex-col justify-between overflow-y-auto">
                <form id="form-side-by-side-review" onsubmit="submitInPlaceReview(event)" method="POST" action="" class="space-y-4">
                    @csrf
                    <input type="hidden" name="sync_clauses" value="1">

                    <div>
                        <div class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2">Evaluasi Kepatuhan Dokumen</div>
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

                    {{-- ISO Clauses Mapping Selector (Consultant / Org Admin Full Control) --}}
                    @if($projectClauses->isNotEmpty())
                        <div class="p-3.5 bg-white border border-slate-200 rounded-2xl space-y-2.5 shadow-2xs">
                            <div class="flex items-center justify-between gap-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                    Klausul ISO Terkait
                                </label>
                                <span id="sb_clause_selected_count" class="text-[11px] font-semibold text-indigo-700">0 dipilih</span>
                            </div>

                            {{-- Selected Clauses Chips (Quick Remove) --}}
                            <div id="sb_selected_clauses_chips" class="flex items-center gap-1.5 flex-wrap min-h-[24px]">
                                <span class="text-[11px] text-slate-400 italic">Belum ada klausul dipilih</span>
                            </div>

                            {{-- Instant Clause Search --}}
                            <div class="relative">
                                <input type="text"
                                       id="sb_clause_search"
                                       oninput="filterReviewClauseList(this.value)"
                                       placeholder="Cari kode atau judul klausul (mis. 9.2)..."
                                       class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 transition">
                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>

                            {{-- Compact Scrollable Checkbox List --}}
                            <div id="sb_clause_checkbox_list" class="max-h-44 overflow-y-auto overscroll-contain border border-slate-200/80 rounded-xl p-1.5 space-y-1 bg-slate-50">
                                @foreach($projectClauses as $pClause)
                                    <label class="sb-clause-option flex items-start gap-2 px-2 py-1.5 rounded-lg hover:bg-white cursor-pointer text-xs"
                                           data-search="{{ strtolower($pClause->clause_code . ' ' . $pClause->title) }}"
                                           data-clause-id="{{ $pClause->id }}">
                                        <input type="checkbox"
                                               name="clause_ids[]"
                                               value="{{ $pClause->id }}"
                                               data-clause-code="{{ $pClause->clause_code }}"
                                               data-clause-title="{{ $pClause->title }}"
                                               onchange="renderSelectedReviewClauseChips()"
                                               class="sb-clause-cb mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                        <span class="min-w-0 flex-1 leading-snug">
                                            <span class="font-mono font-bold text-indigo-700">{{ $pClause->clause_code }}</span>
                                            <span class="text-slate-700"> — {{ $pClause->title }}</span>
                                            <span class="sb-folder-suggest-badge hidden ml-1 px-1.5 py-0.5 rounded text-[9px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/70">Saran Folder</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Review Notes Field --}}
                    <div>
                        <label for="sb_review_notes_input" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Catatan Review & Instruksi Perbaikan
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
                                onclick="closeSideBySideReviewModal()" 
                                class="bg-white hover:bg-slate-100 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-xs cursor-pointer transition">
                            Tutup
                        </button>
                        <button type="submit" 
                                id="btn-submit-review"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-xs cursor-pointer transition flex items-center gap-2">
                            <span>Simpan Keputusan Review</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- MODAL: BACA CATATAN REVISI DOKUMEN --}}
<div id="modal-view-revision-notes" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-amber-200 rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-amber-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-200/60 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-amber-950">Catatan Perbaikan / Revisi</h3>
                    <p class="text-[11px] text-amber-700" id="vrn_reviewer_meta"></p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-view-revision-notes').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <div class="space-y-2">
            <div class="text-xs font-semibold text-slate-700" id="vrn_doc_name"></div>
            <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-4 text-xs text-amber-950 whitespace-pre-wrap leading-relaxed font-sans" id="vrn_notes_content">
            </div>
        </div>

        <div class="text-right pt-2 border-t border-slate-100">
            <button type="button" 
                    onclick="document.getElementById('modal-view-revision-notes').classList.add('hidden')"
                    class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- MODAL: ATUR TIM PROYEK (CONSULTANT & USER ORGANISASI) --}}
@if(Auth::user()->isConsultantAdmin())
    <div id="modal-project-members" class="hidden fixed inset-0 z-50 bg-slate-900/55 flex items-center justify-center p-4">
        <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Atur Tim Konsultan &amp; User Proyek</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $project->project_name }} ({{ $project->organization?->name }})</p>
                </div>
                <button type="button" onclick="document.getElementById('modal-project-members').classList.add('hidden')"
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('projects.members.sync', $project->id) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="sync_client_users" value="1">

                <div>
                    <div class="text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">Konsultan Penanggung Jawab</div>
                    <div class="max-h-36 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-1.5">
                        @forelse($availableConsultants as $consultant)
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" name="consultant_ids[]" value="{{ $consultant->id }}"
                                       {{ $project->consultants->contains('id', $consultant->id) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span class="font-medium">{{ $consultant->name }}</span>
                                <span class="text-[10px] text-slate-400">({{ $consultant->role->label() }})</span>
                            </label>
                        @empty
                            <div class="text-xs text-slate-400 italic">Belum ada akun konsultan terdaftar.</div>
                        @endforelse
                    </div>
                </div>

                <div>
                    <div class="text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">User Organisasi (Opsional — Pembatasan Proyek)</div>
                    <p class="text-[11px] text-slate-500 mb-1.5">User yang dicentang hanya dapat mengakses proyek yang ditugaskan kepadanya di organisasi ini.</p>
                    <div class="max-h-36 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-1.5">
                        @forelse($availableOrgUsers as $orgUser)
                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" name="client_user_ids[]" value="{{ $orgUser->id }}"
                                       {{ $project->assignedUsers->contains('id', $orgUser->id) ? 'checked' : '' }}
                                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span class="font-medium">{{ $orgUser->name }}</span>
                                <span class="text-[10px] text-slate-400">({{ $orgUser->role->label() }}{{ $orgUser->department ? ' - ' . $orgUser->department->code : '' }})</span>
                            </label>
                        @empty
                            <div class="text-xs text-slate-400 italic">Belum ada Org Admin / Dept PIC pada organisasi ini.</div>
                        @endforelse
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('modal-project-members').classList.add('hidden')"
                            class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Tim Proyek</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- MODAL: VERIFIKASI AKHIR / ATUR STATUS KLAUSUL (CARA 2) --}}
@if(Auth::user()->isAnyConsultant() || Auth::user()->isOrganizationAdmin())
    <div id="modal-clause-assessment" class="hidden fixed inset-0 z-50 bg-slate-900/55 flex items-center justify-center p-4">
        <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Verifikasi Akhir Status Klausul</h3>
                    <p id="ca_clause_subtitle" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="document.getElementById('modal-clause-assessment').classList.add('hidden')"
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">✕</button>
            </div>

            <div id="ca_progress_info" class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-700"></div>

            <form id="form-clause-assessment" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-2">
                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer has-checked:border-blue-500 has-checked:bg-blue-50/40 transition">
                        <input type="radio" name="override_status" value="auto" id="ca_mode_auto" class="mt-0.5 text-blue-600 focus:ring-blue-500">
                        <div class="text-xs">
                            <div class="font-bold text-slate-900">Otomatis (Ikuti Target Minimal Dokumen)</div>
                            <div class="text-slate-500 mt-0.5">Status dihitung otomatis dari jumlah dokumen terverifikasi terhadap target klausul.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-white hover:bg-emerald-50/40 cursor-pointer has-checked:border-emerald-500 has-checked:bg-emerald-50/50 transition">
                        <input type="radio" name="override_status" value="fulfilled" id="ca_mode_fulfilled" class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                        <div class="text-xs">
                            <div class="font-bold text-emerald-950">Tandai Terpenuhi (Verifikasi Manual)</div>
                            <div class="text-slate-500 mt-0.5">Gunakan jika misalnya 1 file PDF gabungan sudah memuat lengkap seluruh bukti klausul ini.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-white hover:bg-amber-50/40 cursor-pointer has-checked:border-amber-500 has-checked:bg-amber-50/50 transition">
                        <input type="radio" name="override_status" value="partial" id="ca_mode_partial" class="mt-0.5 text-amber-600 focus:ring-amber-500">
                        <div class="text-xs">
                            <div class="font-bold text-amber-950">Tahan di Sebagian Terpenuhi (Manual)</div>
                            <div class="text-slate-500 mt-0.5">Gunakan jika secara jumlah sudah cukup, namun substansi bukti masih perlu tambahan dokumen.</div>
                        </div>
                    </label>
                </div>

                <div>
                    <label for="ca_notes" class="block text-xs font-semibold uppercase tracking-wide text-slate-700 mb-1.5">
                        Catatan Audit Konsultan
                    </label>
                    <textarea id="ca_notes" name="notes" rows="3"
                              placeholder="Contoh: 1 berkas PDF RTM sudah memuat daftar hadir, materi, dan notula secara lengkap."
                              class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('modal-clause-assessment').classList.add('hidden')"
                            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-2xs cursor-pointer transition">
                        Simpan Status Klausul
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- TOAST NOTIFICATION --}}
<div id="toast-notification" class="fixed bottom-5 right-5 z-50 hidden transition-all duration-300">
    <div id="toast-box" class="flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold bg-emerald-600 text-white">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <span id="toast-message">Notifikasi</span>
    </div>
</div>

<script>
    let currentReviewingDocId = null;
    let currentDeptId = {{ $defaultDeptId ?? 'null' }};
    let currentAssignmentId = null;
    let currentStatusFilter = 'all';
    let currentClauseFilter = 'all';
    let currentClauseMatrixFilter = 'all';
    let currentMainMode = 'dept';
    let clauseMatrixNeedsRefresh = false;

    // Convert standard Google Drive link into an iframe embed preview URL
    function convertToGoogleDrivePreviewUrl(rawUrl) {
        if (!rawUrl) return '';
        let url = rawUrl.trim();

        // If it already contains /preview, return it
        if (url.includes('/preview')) return url;

        // Pattern: https://drive.google.com/file/d/FILE_ID/view... -> /preview
        if (url.includes('drive.google.com/file/d/')) {
            return url.replace(/\/view(\?.*)?$/, '/preview');
        }

        // Pattern: docs.google.com/document|spreadsheets|presentation/d/FILE_ID/edit... -> /preview
        if (url.includes('docs.google.com/') && url.includes('/edit')) {
            return url.replace(/\/edit(\?.*)?$/, '/preview');
        }

        return url;
    }

    // Switch main view mode: Department Review vs Clause Matrix vs Master Folders
    function switchMainMode(mode) {
        if (mode === 'clauses' && clauseMatrixNeedsRefresh) {
            localStorage.setItem('bestq_proj_view_mode', 'clauses');
            window.location.reload();
            return;
        }

        const validMode = ['dept', 'clauses', 'folders'].includes(mode) ? mode : 'dept';
        currentMainMode = validMode;

        const views = {
            dept: document.getElementById('view-department-review'),
            clauses: document.getElementById('view-clause-matrix'),
            folders: document.getElementById('view-master-folders'),
        };
        const buttons = {
            dept: document.getElementById('btn-mode-dept'),
            clauses: document.getElementById('btn-mode-clauses'),
            folders: document.getElementById('btn-mode-folders'),
        };

        Object.keys(views).forEach(key => {
            const viewEl = views[key];
            const btnEl = buttons[key];
            if (key === validMode) {
                if (viewEl) viewEl.classList.remove('hidden');
                if (btnEl) {
                    btnEl.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
                    btnEl.classList.remove('text-slate-600');
                }
            } else {
                if (viewEl) viewEl.classList.add('hidden');
                if (btnEl) {
                    btnEl.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
                    btnEl.classList.add('text-slate-600');
                }
            }
        });

        localStorage.setItem('bestq_proj_view_mode', validMode);
    }

    // Filter documents by ISO Clause in Per Unit view
    function filterDocumentsByClause(clauseId) {
        currentClauseFilter = clauseId || 'all';
        document.querySelectorAll('select[id^="clause-filter-"]').forEach(sel => {
            sel.value = currentClauseFilter;
        });
        filterDocumentsByStatus(currentStatusFilter);
    }

    // Clause Matrix Tab Helpers
    function toggleClauseMatrixRow(clauseId) {
        const body = document.getElementById(`cm-body-${clauseId}`);
        const chevron = document.getElementById(`cm-chevron-${clauseId}`);
        if (!body) return;

        const isHidden = body.classList.contains('hidden');
        body.classList.toggle('hidden', !isHidden);
        if (chevron) {
            chevron.classList.toggle('rotate-180', isHidden);
        }
    }

    function filterClauseMatrix(status) {
        currentClauseMatrixFilter = status || 'all';

        document.querySelectorAll('.cm-filter-btn').forEach(btn => {
            const btnFilter = btn.getAttribute('data-cm-filter');
            if (btnFilter === currentClauseMatrixFilter) {
                btn.className = 'cm-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs';
            } else {
                btn.className = 'cm-filter-btn px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80';
            }
        });

        applyClauseMatrixFilters();
    }

    function applyClauseMatrixFilters() {
        const q = (document.getElementById('cm-search-input')?.value || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.cm-clause-card');
        let visible = 0;

        cards.forEach(card => {
            const st = card.getAttribute('data-cm-status') || 'gap';
            const searchHaystack = card.getAttribute('data-cm-search') || '';

            const matchesStatus = currentClauseMatrixFilter === 'all'
                || (currentClauseMatrixFilter === 'in_review'
                    ? (st === 'in_review' || st === 'needs_revision')
                    : st === currentClauseMatrixFilter);
            const matchesQuery = q === '' || searchHaystack.includes(q);

            if (matchesStatus && matchesQuery) {
                card.classList.remove('hidden');
                visible++;
            } else {
                card.classList.add('hidden');
            }
        });

        const emptyNotice = document.getElementById('cm-empty-filter');
        if (emptyNotice) {
            emptyNotice.classList.toggle('hidden', !(cards.length > 0 && visible === 0));
        }

        window.BestQPaginator?.refresh('proj-clause-matrix', true);
    }

    function openClauseAssessmentModal(clauseId, clauseCode, clauseTitle, currentOverride, notes, approvedCount, minDocuments) {
        const form = document.getElementById('form-clause-assessment');
        if (!form) return;

        form.action = `/projects/{{ $project->id }}/clauses/${clauseId}/assessment`;
        document.getElementById('ca_clause_subtitle').textContent = `Klausul ${clauseCode} — ${clauseTitle}`;
        document.getElementById('ca_progress_info').innerHTML = `Progres otomatis saat ini: <strong>${approvedCount} / ${minDocuments}</strong> dokumen terverifikasi tertaut pada klausul <strong>${escapeHtml(clauseCode)}</strong>.`;
        document.getElementById('ca_notes').value = notes || '';

        const mode = currentOverride === 'fulfilled' ? 'fulfilled' : (currentOverride === 'partial' ? 'partial' : 'auto');
        document.getElementById('ca_mode_auto').checked = mode === 'auto';
        document.getElementById('ca_mode_fulfilled').checked = mode === 'fulfilled';
        document.getElementById('ca_mode_partial').checked = mode === 'partial';

        document.getElementById('modal-clause-assessment').classList.remove('hidden');
    }

    // Switch between departments in Master-Detail Split Screen
    function selectDepartment(deptId) {
        currentDeptId = deptId;

        // Update Department Cards in Left Column
        document.querySelectorAll('.dept-card-btn').forEach(btn => {
            const isTarget = btn.getAttribute('data-dept-id') == deptId;
            const targetId = btn.getAttribute('data-dept-id');
            const avatar = document.getElementById(`dept-avatar-${targetId}`);
            const name = document.getElementById(`dept-name-${targetId}`);

            if (isTarget) {
                btn.className = 'dept-card-btn w-full text-left p-2.5 rounded-xl border transition-all cursor-pointer flex items-center justify-between gap-2.5 bg-blue-50/70 border-blue-500 shadow-2xs ring-1 ring-blue-500/20';
                if (avatar) avatar.className = 'w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors bg-blue-600 text-white';
                if (name) name.className = 'font-semibold text-xs truncate leading-snug text-blue-900';
            } else {
                btn.className = 'dept-card-btn w-full text-left p-2.5 rounded-xl border transition-all cursor-pointer flex items-center justify-between gap-2.5 bg-white hover:bg-slate-50/90 border-slate-200/80';
                if (avatar) avatar.className = 'w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors bg-slate-100 text-slate-500';
                if (name) name.className = 'font-semibold text-xs truncate leading-snug text-slate-800';
            }
        });

        // Update Right Column Panes
        document.querySelectorAll('.dept-pane').forEach(pane => {
            pane.classList.add('hidden');
        });
        const targetPane = document.getElementById(`dept-pane-${deptId}`);
        if (targetPane) {
            targetPane.classList.remove('hidden');
            // Re-apply filter on new pane
            filterDocumentsByStatus(currentStatusFilter);
        }

        // Store hash & storage
        window.location.hash = `dept-${deptId}`;
        localStorage.setItem('bestq_selected_dept_id', deptId);
    }

    // Filter documents by status (Quick Status Filter)
    function filterDocumentsByStatus(status) {
        currentStatusFilter = status;

        const activePane = document.getElementById(`dept-pane-${currentDeptId}`);
        if (!activePane) return;

        // Update Filter Button styles inside active pane (including high-contrast dot & counter)
        activePane.querySelectorAll('.doc-filter-btn').forEach(btn => {
            const btnFilter = btn.getAttribute('data-status-filter');
            const isActive = btnFilter === status;
            const dotEl = btn.querySelector('.doc-filter-dot');
            const countEl = btn.querySelector('.doc-filter-count');

            if (isActive) {
                btn.className = 'doc-filter-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-blue-600 text-white shadow-2xs';
                if (dotEl) {
                    dotEl.className = 'doc-filter-dot w-1.5 h-1.5 rounded-full bg-white/90';
                }
                if (countEl) {
                    countEl.className = 'doc-filter-count text-[11px] font-bold text-white/90';
                }
            } else {
                btn.className = 'doc-filter-btn inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold transition cursor-pointer bg-white hover:bg-slate-100 text-slate-600 border border-slate-200/80';
                if (dotEl) {
                    const defaultDot = dotEl.getAttribute('data-default-dot') || 'bg-slate-400';
                    dotEl.className = `doc-filter-dot w-1.5 h-1.5 rounded-full ${defaultDot}`;
                }
                if (countEl) {
                    countEl.className = 'doc-filter-count text-[11px] font-bold text-slate-500';
                }
            }
        });

        let totalVisibleInPane = 0;

        // Loop through folders in active pane
        activePane.querySelectorAll('.folder-card').forEach(folderCard => {
            let visibleInFolder = 0;
            const rows = folderCard.querySelectorAll('.doc-row');
            const emptyNotice = folderCard.querySelector('.filter-empty-row');
            const folderId = folderCard.getAttribute('data-folder-id');
            const body = document.getElementById(`folder-body-${currentDeptId}-${folderId}`);
            const chevron = document.getElementById(`folder-chevron-${currentDeptId}-${folderId}`);

            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status');
                const rowClauseAttr = row.getAttribute('data-clause-ids') || '';
                const rowClauses = rowClauseAttr === '' ? [] : rowClauseAttr.split(',');

                const matchesStatus = status === 'all' || rowStatus === status;
                const matchesClause = currentClauseFilter === 'all' || rowClauses.includes(String(currentClauseFilter));

                if (matchesStatus && matchesClause) {
                    row.classList.remove('hidden');
                    visibleInFolder++;
                    totalVisibleInPane++;
                } else {
                    row.classList.add('hidden');
                }
            });

            folderCard.setAttribute('data-status-match-count', String(visibleInFolder));

            if (emptyNotice) {
                if (rows.length > 0 && visibleInFolder === 0) {
                    emptyNotice.classList.remove('hidden');
                } else {
                    emptyNotice.classList.add('hidden');
                }
            }

            // Auto-expand folder if status or clause filtered and has matching documents
            if ((status !== 'all' || currentClauseFilter !== 'all') && body) {
                if (visibleInFolder > 0) {
                    body.classList.remove('hidden');
                    if (chevron) chevron.classList.add('rotate-180');
                } else {
                    body.classList.add('hidden');
                    if (chevron) chevron.classList.remove('rotate-180');
                }
            }
        });

        // Re-evaluate folder card visibility combining status filter, hide-empty toggle, and search query
        applyFolderCardVisibility(currentDeptId);

        // Update counter
        const counter = document.getElementById(`filtered-doc-counter-${currentDeptId}`);
        if (counter) {
            if (status === 'all') {
                counter.textContent = `Menampilkan semua (${totalVisibleInPane} berkas)`;
            } else {
                counter.textContent = `Menampilkan ${totalVisibleInPane} berkas tersaring`;
            }
        }
    }

    // Unified visibility evaluator for folder cards (status filter + hide empty + folder search)
    function applyFolderCardVisibility(deptId) {
        const container = document.getElementById(`folders-container-${deptId}`);
        if (!container) return;

        const searchInput = document.getElementById(`folder-search-${deptId}`);
        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        const btnToggleEmpty = document.getElementById(`btn-toggle-empty-${deptId}`);
        const hideEmpty = btnToggleEmpty ? btnToggleEmpty.getAttribute('data-hidden') === 'true' : false;

        const cards = container.querySelectorAll('.folder-card');
        let visibleFolders = 0;

        cards.forEach(card => {
            const name = card.getAttribute('data-folder-name') || '';
            const docCount = parseInt(card.getAttribute('data-doc-count') || '0', 10);
            const matchAttr = card.getAttribute('data-status-match-count');
            const statusMatchCount = matchAttr !== null ? parseInt(matchAttr, 10) : docCount;

            const matchesSearch = q === '' || name.includes(q);
            const matchesEmptyRule = !hideEmpty || docCount > 0;
            const hasDocLevelFilter = currentStatusFilter !== 'all' || currentClauseFilter !== 'all';
            const matchesDocFilter = !hasDocLevelFilter || statusMatchCount > 0;

            if (matchesSearch && matchesEmptyRule && matchesDocFilter) {
                card.classList.remove('hidden');
                visibleFolders++;
            } else {
                card.classList.add('hidden');
            }
        });

        const emptyNotice = document.getElementById(`folder-search-empty-${deptId}`);
        if (emptyNotice) {
            if (cards.length > 0 && visibleFolders === 0) {
                const statusLabels = {
                    pending: 'Menunggu Review',
                    needs_revision: 'Revisi',
                    approved: 'Disetujui',
                };
                const statusLabel = statusLabels[currentStatusFilter] || '';

                if (currentClauseFilter !== 'all' && currentStatusFilter !== 'all') {
                    emptyNotice.textContent = `Tidak ada berkas dengan status ${statusLabel} yang tertaut ke klausul terpilih pada unit kerja ini.`;
                } else if (currentClauseFilter !== 'all') {
                    emptyNotice.textContent = 'Tidak ada berkas yang tertaut ke klausul terpilih pada unit kerja ini.';
                } else if (currentStatusFilter !== 'all' && q !== '') {
                    emptyNotice.textContent = `Tidak ada folder yang cocok dengan pencarian "${q}" dan memiliki berkas berstatus ${statusLabel}.`;
                } else if (currentStatusFilter !== 'all') {
                    emptyNotice.textContent = `Tidak ada berkas dengan status ${statusLabel} pada unit kerja ini.`;
                } else if (q !== '') {
                    emptyNotice.textContent = `Tidak ada folder yang cocok dengan pencarian "${q}".`;
                } else if (hideEmpty) {
                    emptyNotice.textContent = 'Semua folder pada unit kerja ini masih kosong (belum ada berkas diunggah).';
                } else {
                    emptyNotice.textContent = 'Tidak ada folder yang cocok dengan kriteria filter.';
                }
                emptyNotice.classList.remove('hidden');
            } else {
                emptyNotice.classList.add('hidden');
            }
        }

        window.BestQPaginator?.refresh(`dept-folders-${deptId}`, true);
    }

    // Toggle single folder accordion
    function toggleFolderAccordion(deptId, folderId) {
        const body = document.getElementById(`folder-body-${deptId}-${folderId}`);
        const chevron = document.getElementById(`folder-chevron-${deptId}-${folderId}`);
        if (!body) return;

        const isHidden = body.classList.contains('hidden');
        if (isHidden) {
            body.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            body.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    }

    // Expand all folders in a department
    function expandAllFolders(deptId) {
        const container = document.getElementById(`folders-container-${deptId}`);
        if (!container) return;

        container.querySelectorAll('.folder-body').forEach(body => {
            body.classList.remove('hidden');
        });
        container.querySelectorAll('svg[id^="folder-chevron-"]').forEach(chevron => {
            chevron.classList.add('rotate-180');
        });
    }

    // Collapse all folders in a department
    function collapseAllFolders(deptId) {
        const container = document.getElementById(`folders-container-${deptId}`);
        if (!container) return;

        container.querySelectorAll('.folder-body').forEach(body => {
            body.classList.add('hidden');
        });
        container.querySelectorAll('svg[id^="folder-chevron-"]').forEach(chevron => {
            chevron.classList.remove('rotate-180');
        });
    }

    // Toggle hide/show empty folders (doc count == 0)
    function toggleHideEmptyFolders(deptId) {
        const btn = document.getElementById(`btn-toggle-empty-${deptId}`);
        const label = document.getElementById(`label-toggle-empty-${deptId}`);
        const isCurrentlyHiding = btn.getAttribute('data-hidden') === 'true';
        const newHideState = !isCurrentlyHiding;
        btn.setAttribute('data-hidden', newHideState ? 'true' : 'false');

        if (newHideState) {
            btn.className = 'px-2.5 py-1 rounded-lg border border-blue-300 bg-blue-50 text-blue-700 text-[11px] font-semibold transition cursor-pointer';
            if (label) label.textContent = 'Tampilkan Semua';
        } else {
            btn.className = 'px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-[11px] font-semibold transition cursor-pointer';
            if (label) label.textContent = 'Sembunyikan Kosong';
        }

        applyFolderCardVisibility(deptId);
    }

    // Live search filter for folder list
    function filterFoldersList(deptId, query) {
        applyFolderCardVisibility(deptId);
    }

    // Quick client-side search filter for left column departments
    function filterDepartmentsList(query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll('.dept-card-btn').forEach(card => {
            const name = card.getAttribute('data-name') || '';
            const code = card.getAttribute('data-code') || '';
            if (name.includes(q) || code.includes(q)) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
    }

    // Open Side-by-Side In-App Review Modal (Feature 1 + ISO Clause Mapping)
    function openSideBySideReviewModal(docId, docName, driveUrl, currentStatus, reviewNotes, deptName, folderName, deptId, assignmentId, clauseIds = [], defaultClauseIds = []) {
        currentReviewingDocId = docId;
        if (deptId) {
            currentDeptId = deptId;
        }
        currentAssignmentId = assignmentId;

        const modal = document.getElementById('modal-side-by-side-review');
        const form = document.getElementById('form-side-by-side-review');

        form.action = `/documents/${docId}/review`;
        document.getElementById('sb_modal_doc_title').textContent = docName;
        document.getElementById('sb_modal_dept_badge').textContent = deptName;
        document.getElementById('sb_modal_folder_title').textContent = folderName;
        document.getElementById('sb_modal_external_link').href = driveUrl;
        document.getElementById('sb_review_notes_input').value = reviewNotes || '';

        // Load In-App Google Drive Preview
        const previewUrl = convertToGoogleDrivePreviewUrl(driveUrl);
        const iframe = document.getElementById('sb_preview_iframe');
        iframe.src = previewUrl;

        // Set radio status
        if (currentStatus === 'approved') {
            document.getElementById('sb_status_approved').checked = true;
        } else if (currentStatus === 'needs_revision') {
            document.getElementById('sb_status_revision').checked = true;
        } else {
            document.getElementById('sb_status_approved').checked = false;
            document.getElementById('sb_status_revision').checked = false;
        }

        // Sync ISO Clause checkboxes & folder suggestion badges
        const selectedSet = new Set((clauseIds || []).map(Number));
        const defaultSet = new Set((defaultClauseIds || []).map(Number));
        const searchEl = document.getElementById('sb_clause_search');
        if (searchEl) {
            searchEl.value = '';
            filterReviewClauseList('');
        }

        document.querySelectorAll('.sb-clause-option').forEach(opt => {
            const cId = Number(opt.getAttribute('data-clause-id'));
            const cb = opt.querySelector('.sb-clause-cb');
            const suggestBadge = opt.querySelector('.sb-folder-suggest-badge');
            if (cb) {
                cb.checked = selectedSet.has(cId);
            }
            if (suggestBadge) {
                suggestBadge.classList.toggle('hidden', !defaultSet.has(cId));
            }
        });
        renderSelectedReviewClauseChips();

        modal.classList.remove('hidden');
    }

    function filterReviewClauseList(query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll('.sb-clause-option').forEach(opt => {
            const hay = opt.getAttribute('data-search') || '';
            opt.classList.toggle('hidden', q !== '' && !hay.includes(q));
        });
    }

    function renderSelectedReviewClauseChips() {
        const container = document.getElementById('sb_selected_clauses_chips');
        const counter = document.getElementById('sb_clause_selected_count');
        if (!container) return;

        const checked = Array.from(document.querySelectorAll('.sb-clause-cb:checked'));
        if (counter) {
            counter.textContent = `${checked.length} dipilih`;
        }

        if (checked.length === 0) {
            container.innerHTML = '<span class="text-[11px] text-slate-400 italic">Belum ada klausul dipilih</span>';
            return;
        }

        container.innerHTML = checked.map(cb => {
            const id = Number(cb.value);
            const code = escapeHtml(cb.getAttribute('data-clause-code') || '');
            const title = escapeHtml(cb.getAttribute('data-clause-title') || '');
            return `
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200/80" title="${code} - ${title}">
                    <span>${code}</span>
                    <button type="button" onclick="uncheckReviewClause(${id})" class="text-indigo-400 hover:text-indigo-800 cursor-pointer leading-none ml-0.5" aria-label="Hapus klausul ${code}">&times;</button>
                </span>
            `;
        }).join('');
    }

    function uncheckReviewClause(clauseId) {
        const cb = document.querySelector(`.sb-clause-cb[value="${clauseId}"]`);
        if (cb) {
            cb.checked = false;
            renderSelectedReviewClauseChips();
        }
    }

    function closeSideBySideReviewModal() {
        const modal = document.getElementById('modal-side-by-side-review');
        modal.classList.add('hidden');
        // Unload iframe to save memory
        document.getElementById('sb_preview_iframe').src = '';
    }

    // Submit In-Place Review via AJAX (Zero Page Jumping!)
    async function submitInPlaceReview(e) {
        e.preventDefault();
        const form = document.getElementById('form-side-by-side-review');
        const submitBtn = document.getElementById('btn-submit-review');
        const originalBtnHtml = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span>Menyimpan...</span>
        `;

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
                closeSideBySideReviewModal();
                showToast(data.message || 'Keputusan review berhasil disimpan.', 'success');

                // Update row status badge & clauses in real time!
                updateDocBadgeInPlace(currentReviewingDocId, data.status, data.reviewer_name, data.reviewed_at, data.review_notes, data.clauses || null);

                clauseMatrixNeedsRefresh = true;
                if (currentMainMode === 'clauses') {
                    setTimeout(() => window.location.reload(), 350);
                }

            } else {
                const errData = await response.json().catch(() => null);
                const errMsg = errData?.message || errData?.errors?.review_notes?.[0] || 'Terjadi kesalahan saat menyimpan review.';
                showToast(errMsg, 'error');
            }
        } catch (err) {
            // Fallback: normal submit if fetch fails
            form.submit();
            return;
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
        }
    }

    // Open Side-by-Side Review Modal using live data-* attributes on the button
    function openSideBySideReviewFromButton(btn) {
        let clauseIds = [];
        let defaultClauseIds = [];
        try {
            clauseIds = JSON.parse(btn.getAttribute('data-clause-ids') || '[]');
        } catch (e) {
            clauseIds = [];
        }
        try {
            defaultClauseIds = JSON.parse(btn.getAttribute('data-default-clause-ids') || '[]');
        } catch (e) {
            defaultClauseIds = [];
        }

        openSideBySideReviewModal(
            parseInt(btn.getAttribute('data-doc-id'), 10),
            btn.getAttribute('data-doc-name') || '',
            btn.getAttribute('data-drive-url') || '',
            btn.getAttribute('data-doc-status') || 'pending',
            btn.getAttribute('data-review-notes') || '',
            btn.getAttribute('data-dept-name') || '',
            btn.getAttribute('data-folder-name') || '',
            parseInt(btn.getAttribute('data-dept-id'), 10),
            parseInt(btn.getAttribute('data-assignment-id'), 10),
            clauseIds,
            defaultClauseIds
        );
    }

    // Real-Time In-Place DOM Badge, Clause Tags & All Counters Update
    function updateDocBadgeInPlace(docId, newStatus, reviewerName, reviewedAt, notes, clauses = null) {
        const row = document.getElementById(`doc-row-${docId}`);
        if (row) {
            row.setAttribute('data-status', newStatus);
            if (Array.isArray(clauses)) {
                row.setAttribute('data-clause-ids', clauses.map(c => c.id).join(','));
            }
        }

        const reviewBtn = document.getElementById(`btn-review-doc-${docId}`);
        const reviewLabel = document.getElementById(`btn-review-label-${docId}`);
        const docTitle = reviewBtn ? (reviewBtn.getAttribute('data-doc-name') || '') : '';
        if (reviewBtn) {
            reviewBtn.setAttribute('data-doc-status', newStatus);
            reviewBtn.setAttribute('data-review-notes', notes || '');
            if (Array.isArray(clauses)) {
                reviewBtn.setAttribute('data-clause-ids', JSON.stringify(clauses.map(c => c.id)));
            }
        }
        if (reviewLabel) {
            reviewLabel.textContent = newStatus === 'approved' ? 'Ubah Review' : 'Preview & Review';
        }

        const clausesContainer = document.getElementById(`doc-clauses-container-${docId}`);
        if (clausesContainer && Array.isArray(clauses)) {
            if (clauses.length === 0) {
                clausesContainer.innerHTML = `
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-medium bg-slate-100 text-slate-400 border border-slate-200/70">
                        Belum dipetakan
                    </span>
                `;
            } else {
                clausesContainer.innerHTML = clauses.map(c => `
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                          title="Klausul ${escapeHtml(c.clause_code)}: ${escapeHtml(c.title)}">
                        ${escapeHtml(c.clause_code)}
                    </span>
                `).join('');
            }
        }

        const container = document.getElementById(`status-badge-container-${docId}`);
        if (container) {
            if (newStatus === 'approved') {
                container.innerHTML = `
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200/80"
                          title="Diverifikasi oleh ${escapeHtml(reviewerName)} (${reviewedAt})">
                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Terverifikasi</span>
                    </span>
                `;
            } else if (newStatus === 'needs_revision') {
                const escapedTitle = escapeHtml(docTitle);
                const escapedName = escapeHtml(reviewerName);
                const escapedNotes = escapeHtml(notes || '');
                container.innerHTML = `
                    <button type="button" 
                            onclick="openRevisionNotesModal('${escapedTitle}', '${escapedName}', '${reviewedAt}', '${escapedNotes}')"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200/80 hover:bg-amber-100 transition cursor-pointer"
                            title="Klik untuk membaca catatan revisi">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span>Perlu Revisi</span>
                        <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </button>
                `;
            }
        }

        // Recalculate all folder, department, sidebar, filter, and project counters in real time
        recalculateAllReviewCounters();

        // Re-apply active status filter (also collapses folders that no longer have matching rows)
        filterDocumentsByStatus(currentStatusFilter);
    }

    function recalculateAllReviewCounters() {
        let projectPending = 0;
        let projectApproved = 0;
        let projectRevision = 0;

        document.querySelectorAll('.dept-pane').forEach(pane => {
            const deptId = pane.getAttribute('data-dept-id');
            let deptTotal = 0;
            let deptPending = 0;
            let deptApproved = 0;
            let deptRevision = 0;

            pane.querySelectorAll('.folder-card').forEach(folderCard => {
                const folderId = folderCard.getAttribute('data-folder-id');
                let folderPending = 0;

                folderCard.querySelectorAll('.doc-row').forEach(row => {
                    const st = row.getAttribute('data-status');
                    deptTotal++;
                    if (st === 'approved') {
                        deptApproved++;
                        projectApproved++;
                    } else if (st === 'needs_revision') {
                        deptRevision++;
                        projectRevision++;
                    } else {
                        deptPending++;
                        folderPending++;
                        projectPending++;
                    }
                });

                folderCard.setAttribute('data-pending-count', String(folderPending));

                const folderBadge = document.getElementById(`folder-pending-badge-${deptId}-${folderId}`);
                if (folderBadge) {
                    if (folderPending > 0) {
                        folderBadge.textContent = `${folderPending} Menunggu Review`;
                        folderBadge.classList.remove('hidden');
                    } else {
                        folderBadge.classList.add('hidden');
                    }
                }
            });

            // Update left sidebar department pending badge
            const sideWrap = document.getElementById(`side-pending-wrap-${deptId}`);
            const sideText = document.getElementById(`side-pending-text-${deptId}`);
            if (sideWrap && sideText) {
                if (deptPending > 0) {
                    sideText.textContent = `${deptPending} Review`;
                    sideWrap.classList.remove('hidden');
                    sideWrap.classList.add('inline-flex');
                } else {
                    sideWrap.classList.add('hidden');
                    sideWrap.classList.remove('inline-flex');
                }
            }

            // Update department header chips
            const chipPending = document.getElementById(`dept-stat-pending-${deptId}`);
            const chipApproved = document.getElementById(`dept-stat-approved-${deptId}`);
            const chipRevision = document.getElementById(`dept-stat-revision-${deptId}`);
            if (chipPending) chipPending.textContent = `${deptPending} Menunggu Review`;
            if (chipApproved) chipApproved.textContent = `${deptApproved} Disetujui`;
            if (chipRevision) {
                if (deptRevision > 0) {
                    chipRevision.textContent = `${deptRevision} Revisi`;
                    chipRevision.classList.remove('hidden');
                } else {
                    chipRevision.classList.add('hidden');
                }
            }

            // Update quick filter button badges
            const fAll = document.getElementById(`filter-count-all-${deptId}`);
            const fPending = document.getElementById(`filter-count-pending-${deptId}`);
            const fRevision = document.getElementById(`filter-count-revision-${deptId}`);
            const fApproved = document.getElementById(`filter-count-approved-${deptId}`);
            if (fAll) fAll.textContent = String(deptTotal);
            if (fPending) fPending.textContent = String(deptPending);
            if (fRevision) fRevision.textContent = String(deptRevision);
            if (fApproved) fApproved.textContent = String(deptApproved);
        });

        // Update top project summary counters
        const statPending = document.getElementById('stat-pending-count');
        const statApproved = document.getElementById('stat-approved-count');
        const statRevision = document.getElementById('stat-revision-count');
        if (statPending) statPending.textContent = String(projectPending);
        if (statApproved) statApproved.textContent = String(projectApproved);
        if (statRevision) statRevision.textContent = String(projectRevision);
    }

    // Open Revision Notes Modal
    function openRevisionNotesModal(docTitle, reviewerName, reviewedAt, notes) {
        document.getElementById('vrn_doc_name').textContent = docTitle || 'Dokumen ISO';
        document.getElementById('vrn_reviewer_meta').textContent = `Ditinjau oleh ${reviewerName || 'Reviewer'} (${reviewedAt || '-'})`;
        document.getElementById('vrn_notes_content').textContent = notes || 'Tidak ada catatan khusus yang dilampirkan.';
        document.getElementById('modal-view-revision-notes').classList.remove('hidden');
    }

    // Toast Notification helper
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast-notification');
        const toastBox = document.getElementById('toast-box');
        const toastMsg = document.getElementById('toast-message');

        toastMsg.textContent = message;
        if (type === 'error') {
            toastBox.className = 'flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold bg-rose-600 text-white';
        } else {
            toastBox.className = 'flex items-center gap-3 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold bg-emerald-600 text-white';
        }

        toast.classList.remove('hidden');
        setTimeout(() => {
            toast.classList.add('hidden');
        }, 4000);
    }

    function setShowFolderView(mode) {
        const gridView = document.getElementById('show-grid-view');
        const listView = document.getElementById('show-list-view');
        const btnGrid = document.getElementById('btn-show-grid');
        const btnList = document.getElementById('btn-show-list');

        if (mode === 'grid') {
            gridView.classList.remove('hidden');
            listView.classList.add('hidden');
            btnGrid.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.remove('text-slate-500');
            btnList.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.add('text-slate-500');
            localStorage.setItem('bestq_show_folder_view', 'grid');
        } else {
            gridView.classList.add('hidden');
            listView.classList.remove('hidden');
            btnList.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.remove('text-slate-500');
            btnGrid.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.add('text-slate-500');
            localStorage.setItem('bestq_show_folder_view', 'list');
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Restore main mode (dept by default)
        const savedMode = localStorage.getItem('bestq_proj_view_mode') || 'dept';
        switchMainMode(savedMode);

        // Restore selected department
        const hash = window.location.hash;
        if (hash && hash.startsWith('#dept-')) {
            const deptId = hash.replace('#dept-', '');
            selectDepartment(deptId);
        } else {
            const savedDept = localStorage.getItem('bestq_selected_dept_id');
            if (savedDept && document.getElementById(`dept-pane-${savedDept}`)) {
                selectDepartment(savedDept);
            } else if (currentDeptId) {
                selectDepartment(currentDeptId);
            }
        }

        // Restore sub folder view
        const savedSubView = localStorage.getItem('bestq_show_folder_view') || 'grid';
        setShowFolderView(savedSubView);

        // Register pagination for per-department folder lists, clause matrix, and master folders
        document.querySelectorAll('.dept-pane').forEach(pane => {
            const deptId = pane.getAttribute('data-dept-id');
            if (!deptId) return;
            window.BestQPaginator?.register({
                id: `dept-folders-${deptId}`,
                itemSelector: `#folders-container-${deptId} .folder-card`,
                barId: `dept-folders-pagination-${deptId}`,
                perPage: 10,
                perPageOptions: [5, 10, 25],
                itemLabel: 'folder',
            });
        });

        window.BestQPaginator?.register({
            id: 'proj-clause-matrix',
            itemSelector: '.cm-clause-card',
            barId: 'cm-pagination',
            perPage: 10,
            perPageOptions: [10, 25, 50],
            itemLabel: 'klausul',
        });

        window.BestQPaginator?.register({
            id: 'proj-master-folders',
            itemSelector: '.proj-master-folder-card',
            secondaryItemSelector: '.proj-master-folder-row',
            barId: 'proj-master-folders-pagination',
            perPage: 12,
            perPageOptions: [8, 12, 24, 48],
            itemLabel: 'folder',
        });
    });
</script>
@endsection
