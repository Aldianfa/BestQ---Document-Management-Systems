@extends('layouts.app', [
    'title' => 'Folder Penugasan Departemen',
    'breadcrumbs' => ['Drive Dokumen ISO' => null]
])

@section('content')
<div class="space-y-6">
    
    {{-- Google Drive Style Top Control Bar --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        {{-- Location / Project Selector --}}
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center shrink-0">
                {{-- Google Drive Multi-color Icon / Logo --}}
                <svg class="w-6 h-6" viewBox="0 0 87.3 78" xmlns="http://www.w3.org/2000/svg">
                    <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                    <path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44c-.8 1.4-1.2 2.95-1.2 4.5h27.5z" fill="#00ac47"/>
                    <path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
                    <path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
                    <path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
                    <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Drive Dokumen Departemen</span>
                    <span class="text-slate-300">•</span>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>{{ Auth::user()->department?->name ?? 'Departemen Terkait' }}</span>
                    </span>
                </div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight mt-0.5">
                    {{ $selectedProject ? $selectedProject->project_name : 'Semua Folder Dokumen' }}
                </h1>
            </div>
        </div>

        {{-- Right Controls: Project Picker & View Mode Switcher --}}
        <div class="flex items-center gap-3 flex-wrap">
            @if($projects->count() > 1)
                <form method="GET" action="{{ route('my-folders.index') }}" class="flex items-center">
                    <select name="project_id" 
                            onchange="this.form.submit()" 
                            class="bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition cursor-pointer">
                        @foreach($projects as $proj)
                            <option value="{{ $proj->id }}" {{ $selectedProject?->id === $proj->id ? 'selected' : '' }}>
                                {{ $proj->project_name }} ({{ $proj->isoStandard?->name }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            {{-- View Switcher: List vs Grid Toggle (Google Drive Style) --}}
            <div class="bg-slate-100 p-1 rounded-xl border border-slate-200/80 flex items-center gap-1 shadow-2xs">
                <button type="button" 
                        id="btn-view-grid" 
                        onclick="setFolderView('grid')"
                        title="Tampilan Grid (Kotak)" 
                        class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer bg-white text-blue-600 shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span class="hidden sm:inline">Grid</span>
                </button>
                <button type="button" 
                        id="btn-view-list" 
                        onclick="setFolderView('list')"
                        title="Tampilan List (Daftar)" 
                        class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer text-slate-500 hover:text-slate-800">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span class="hidden sm:inline">List</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Filter Chips & Search Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        {{-- Search Input --}}
        <div class="relative max-w-md w-full">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input type="text" 
                   id="folder-search-input" 
                   oninput="filterFolders()" 
                   placeholder="Cari nama folder..."
                   class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200/90 rounded-xl text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 shadow-2xs transition">
        </div>

        {{-- Type Filter Chips --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <button type="button" onclick="setFolderTypeFilter('all')" id="chip-filter-all"
                    class="filter-chip px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer bg-blue-600 hover:bg-blue-700 text-white border-blue-600 shadow-2xs">
                Semua ({{ $assignments->count() }})
            </button>
            <button type="button" onclick="setFolderTypeFilter('required')" id="chip-filter-required"
                    class="filter-chip px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 border-slate-200/90">
                Standar Wajib
            </button>
            <button type="button" onclick="setFolderTypeFilter('optional')" id="chip-filter-optional"
                    class="filter-chip px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 border-slate-200/90">
                Standar Opsional
            </button>
            <button type="button" onclick="setFolderTypeFilter('custom')" id="chip-filter-custom"
                    class="filter-chip px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 border-slate-200/90">
                Kustom
            </button>
        </div>
    </div>

    {{-- VIEW 1: GOOGLE DRIVE GRID VIEW (Default) --}}
    <div id="view-grid-container" class="space-y-4">
        <div class="flex items-center justify-between text-xs font-semibold text-slate-400 uppercase tracking-wider px-1">
            <span>Folder Dokumen ISO</span>
            <span id="folder-count-label">{{ $assignments->count() }} Folder</span>
        </div>

        <div id="folder-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse($assignments as $assignment)
                @php
                    $pFolder = $assignment->projectFolder;
                    $isStd = $pFolder?->isStandard();
                    $isReq = $isStd && $pFolder?->isoStandardFolder?->is_required;
                    $typeKey = $isStd ? ($isReq ? 'required' : 'optional') : 'custom';
                    $docsCount = $assignment->documents_count ?? $assignment->documents->count();
                @endphp

                <div class="folder-card group relative bg-white border border-slate-200/90 hover:border-blue-500 rounded-2xl p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-150 cursor-pointer flex flex-col justify-between"
                     data-name="{{ strtolower($pFolder?->folder_name ?? '') }}"
                     data-type="{{ $typeKey }}"
                     onclick="window.location='{{ route('department-folders.show', $assignment->id) }}'">
                    
                    {{-- Top Row: Google Drive Folder Icon + Folder Type Badge --}}
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            {{-- Iconic Google Drive Styled Folder SVG --}}
                            @if($isReq)
                                {{-- Google Blue Folder --}}
                                <div class="w-12 h-10 shrink-0 text-blue-600 group-hover:scale-105 transition-transform">
                                    <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                        <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#1A73E8" fill-opacity="0.2"/>
                                        <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#1A73E8"/>
                                    </svg>
                                </div>
                            @elseif($isStd)
                                {{-- Google Amber Folder --}}
                                <div class="w-12 h-10 shrink-0 text-amber-500 group-hover:scale-105 transition-transform">
                                    <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                        <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#F4B400" fill-opacity="0.2"/>
                                        <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#F4B400"/>
                                    </svg>
                                </div>
                            @else
                                {{-- Google Purple / Custom Folder --}}
                                <div class="w-12 h-10 shrink-0 text-purple-600 group-hover:scale-105 transition-transform">
                                    <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                        <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#9333EA" fill-opacity="0.2"/>
                                        <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#9333EA"/>
                                    </svg>
                                </div>
                            @endif

                            {{-- Badge --}}
                            @if($isReq)
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/60">
                                    Wajib
                                </span>
                            @elseif($isStd)
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/60">
                                    Opsional
                                </span>
                            @else
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200/60">
                                    Kustom
                                </span>
                            @endif
                        </div>

                        {{-- Folder Name --}}
                        <h3 class="font-bold text-slate-900 group-hover:text-blue-600 text-sm leading-snug line-clamp-2 transition-colors">
                            {{ $pFolder?->folder_name }}
                        </h3>

                        {{-- Folder Description --}}
                        <p class="text-xs text-slate-400 line-clamp-2 mt-1 leading-relaxed">
                            {{ $pFolder?->description ?? 'Tidak ada keterangan khusus.' }}
                        </p>
                    </div>

                    {{-- Bottom Footer: Document Count & Action Indicator --}}
                    <div class="pt-4 mt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                            {{-- Document icon --}}
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>{{ $docsCount }} Dokumen</span>
                        </span>

                        <span class="text-blue-600 font-semibold opacity-0 group-hover:opacity-100 transition-opacity flex items-center gap-1">
                            <span>Buka</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-16 text-center bg-white border border-slate-200/90 rounded-2xl p-8">
                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z" />
                    </svg>
                    <p class="text-base font-bold text-slate-700">Belum ada folder yang ditugaskan</p>
                    <p class="text-xs text-slate-400 mt-1">Belum ada penugasan folder ISO untuk departemen Anda pada proyek ini.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- VIEW 2: GOOGLE DRIVE LIST VIEW (Zero Horizontal Slide) --}}
    <div id="view-list-container" class="hidden bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div>
            <table class="w-full table-fixed text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3 px-4">Folder</th>
                        <th class="py-3 px-3 w-24 text-center">Tipe</th>
                        <th class="py-3 px-3 w-28 text-center">Berkas</th>
                        <th class="py-3 px-4 w-24 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="folder-list-body" class="divide-y divide-slate-100">
                    @forelse($assignments as $assignment)
                        @php
                            $pFolder = $assignment->projectFolder;
                            $isStd = $pFolder?->isStandard();
                            $isReq = $isStd && $pFolder?->isoStandardFolder?->is_required;
                            $typeKey = $isStd ? ($isReq ? 'required' : 'optional') : 'custom';
                            $docsCount = $assignment->documents_count ?? $assignment->documents->count();
                        @endphp
                        <tr class="folder-row hover:bg-slate-50/80 transition-colors cursor-pointer group"
                            data-name="{{ strtolower($pFolder?->folder_name ?? '') }}"
                            data-type="{{ $typeKey }}"
                            onclick="window.location='{{ route('department-folders.show', $assignment->id) }}'">
                            
                            {{-- Folder Name & Description --}}
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    @if($isReq)
                                        <div class="w-7 h-6 shrink-0 text-blue-600 mt-0.5">
                                            <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                                <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#1A73E8" fill-opacity="0.2"/>
                                                <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#1A73E8"/>
                                            </svg>
                                        </div>
                                    @elseif($isStd)
                                        <div class="w-7 h-6 shrink-0 text-amber-500 mt-0.5">
                                            <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                                <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#F4B400" fill-opacity="0.2"/>
                                                <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#F4B400"/>
                                            </svg>
                                        </div>
                                    @else
                                        <div class="w-7 h-6 shrink-0 text-purple-600 mt-0.5">
                                            <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                                <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#9333EA" fill-opacity="0.2"/>
                                                <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                    @endif

                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-slate-900 group-hover:text-blue-600 transition-colors text-xs sm:text-sm break-words leading-snug">
                                            {{ $pFolder?->folder_name }}
                                        </div>
                                        @if($pFolder?->description)
                                            <div class="text-xs text-slate-400 line-clamp-1 mt-0.5">{{ $pFolder->description }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Folder Type Badge --}}
                            <td class="py-3.5 px-3 text-center align-top">
                                @if($isReq)
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/60">
                                        Wajib
                                    </span>
                                @elseif($isStd)
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/60">
                                        Opsional
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200/60">
                                        Kustom
                                    </span>
                                @endif
                            </td>

                            {{-- Document Count --}}
                            <td class="py-3.5 px-3 text-center align-top">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 whitespace-nowrap">
                                    {{ $docsCount }} Berkas
                                </span>
                            </td>

                            {{-- Action --}}
                            <td class="py-3.5 px-4 text-right align-top">
                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 group-hover:text-blue-800 whitespace-nowrap">
                                    <span>Buka</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-slate-400 text-sm">
                                Belum ada folder penugasan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div id="my-folders-pagination" class="hidden bg-white border border-slate-200/90 rounded-2xl px-5 py-3 shadow-xs"></div>
</div>

{{-- Google Drive View Mode Switcher & Filter Scripts --}}
<script>
    let currentTypeFilter = 'all';

    function setFolderView(mode) {
        const gridContainer = document.getElementById('view-grid-container');
        const listContainer = document.getElementById('view-list-container');
        const btnGrid = document.getElementById('btn-view-grid');
        const btnList = document.getElementById('btn-view-list');

        if (mode === 'grid') {
            gridContainer.classList.remove('hidden');
            listContainer.classList.add('hidden');
            
            btnGrid.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.remove('text-slate-500');

            btnList.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.add('text-slate-500');
            localStorage.setItem('bestq_folder_view_mode', 'grid');
        } else {
            gridContainer.classList.add('hidden');
            listContainer.classList.remove('hidden');

            btnList.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.remove('text-slate-500');

            btnGrid.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.add('text-slate-500');
            localStorage.setItem('bestq_folder_view_mode', 'list');
        }
    }

    function setFolderTypeFilter(type) {
        currentTypeFilter = type;
        const activeClass = 'filter-chip px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer bg-blue-600 hover:bg-blue-700 text-white border-blue-600 shadow-2xs';
        const inactiveClass = 'filter-chip px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 border-slate-200/90';

        document.querySelectorAll('.filter-chip').forEach(chip => {
            chip.className = inactiveClass;
        });

        const activeChip = document.getElementById('chip-filter-' + type);
        if (activeChip) {
            activeChip.className = activeClass;
        }

        filterFolders();
    }

    function filterFolders() {
        const query = document.getElementById('folder-search-input').value.toLowerCase().trim();
        const cards = document.querySelectorAll('.folder-card');
        const rows = document.querySelectorAll('.folder-row');
        let visibleCount = 0;

        cards.forEach(card => {
            const name = card.dataset.name || '';
            const type = card.dataset.type || '';
            const matchQuery = !query || name.includes(query);
            const matchType = currentTypeFilter === 'all' || type === currentTypeFilter;

            const ok = matchQuery && matchType;
            card.classList.toggle('hidden', !ok);
            if (ok) {
                visibleCount++;
            }
        });

        rows.forEach(row => {
            const name = row.dataset.name || '';
            const type = row.dataset.type || '';
            const matchQuery = !query || name.includes(query);
            const matchType = currentTypeFilter === 'all' || type === currentTypeFilter;

            row.classList.toggle('hidden', !(matchQuery && matchType));
        });

        document.getElementById('folder-count-label').textContent = visibleCount + ' Folder';
        window.BestQPaginator?.refresh('my-folders', true);
    }

    // Initialize saved view preference on load
    document.addEventListener('DOMContentLoaded', () => {
        const savedView = localStorage.getItem('bestq_folder_view_mode') || 'grid';
        setFolderView(savedView);

        window.BestQPaginator?.register({
            id: 'my-folders',
            itemSelector: '.folder-card',
            secondaryItemSelector: '.folder-row',
            barId: 'my-folders-pagination',
            perPage: 12,
            perPageOptions: [8, 12, 24, 48],
            itemLabel: 'folder',
        });
    });
</script>
@endsection
