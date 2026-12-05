@extends('layouts.app', [
    'title' => 'Konfigurasi Folder - ' . $project->project_name,
    'breadcrumbs' => [
        'Daftar Proyek ISO' => route('projects.index'),
        $project->project_name => route('projects.show', $project->id),
        'Konfigurasi Folder' => null
    ]
])

@section('content')
<div class="space-y-6">
    
    {{-- Google Drive Style Top Control Bar --}}
    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5 flex-wrap text-xs">
                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 border border-blue-200/60 px-3 py-1 rounded-full font-semibold uppercase">
                    {{ $project->isoStandard?->name }}
                </span>
                <span class="text-slate-300">•</span>
                <span class="text-slate-600 font-medium">{{ $project->organization?->name }}</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Konfigurasi Struktur Folder Proyek</h1>
            <p class="text-xs text-slate-500 mt-1">
                Atur folder standar (wajib & opsional) serta folder kustom untuk penugasan pengumpulan berkas unit kerja.
            </p>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            {{-- View Mode Switcher: Grid vs List --}}
            <div class="bg-slate-100 p-1 rounded-xl border border-slate-200/80 flex items-center gap-1 shadow-2xs">
                <button type="button" 
                        id="btn-folder-grid" 
                        onclick="setProjFolderView('grid')"
                        title="Tampilan Grid (Kotak)" 
                        class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer bg-white text-blue-600 shadow-2xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span class="hidden sm:inline">Grid</span>
                </button>
                <button type="button" 
                        id="btn-folder-list" 
                        onclick="setProjFolderView('list')"
                        title="Tampilan List (Daftar)" 
                        class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer text-slate-500 hover:text-slate-800">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span class="hidden sm:inline">List</span>
                </button>
            </div>

            <button type="button" 
                    onclick="document.getElementById('modal-create-custom-folder').classList.remove('hidden')"
                    class="bg-purple-600 hover:bg-purple-700 text-white font-semibold py-2.5 px-4 rounded-xl shadow-xs hover:shadow transition text-xs sm:text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Folder Kustom</span>
            </button>
        </div>
    </div>

    {{-- SECTION A: Folder Standar Wajib --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full bg-blue-600"></span>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wide">
                    Bagian A: Folder Standar Wajib (Auto-Generated)
                </h2>
                <span class="bg-blue-50 text-blue-700 border border-blue-200/60 text-xs font-semibold px-2 py-0.5 rounded-full">
                    {{ $requiredStandardFolders->count() }} Folder
                </span>
            </div>
        </div>

        {{-- Grid View for Section A --}}
        <div class="grid-section grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse($requiredStandardFolders as $folder)
                <div class="pf-req-card bg-white border border-slate-200/90 hover:border-blue-500 rounded-2xl p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            {{-- Google Blue Folder Icon --}}
                            <div class="w-12 h-10 shrink-0 text-blue-600">
                                <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                    <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#1A73E8" fill-opacity="0.2"/>
                                    <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#1A73E8"/>
                                </svg>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/60">
                                Wajib
                            </span>
                        </div>

                        <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-2">
                            {{ $folder->folder_name }}
                        </h3>

                        <p class="text-xs text-slate-400 line-clamp-2 mt-1 leading-relaxed">
                            {{ $folder->description ?? 'Tidak ada keterangan khusus.' }}
                        </p>
                    </div>

                    <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>{{ $folder->department_folders_count ?? $folder->departmentFolders->count() }} Unit</span>
                        </span>
                        <span class="text-slate-400 text-[11px]">Auto-Gen</span>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-8 text-center text-slate-400 text-xs bg-white rounded-2xl border border-slate-200">
                    Tidak ada folder standar wajib.
                </div>
            @endforelse
        </div>

        {{-- List View for Section A (Zero Horizontal Slide) --}}
        <div class="list-section hidden bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
            <div>
                <table class="w-full table-fixed text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                            <th class="py-3 px-4">Folder &amp; Keterangan</th>
                            <th class="py-3 px-3 w-28 text-center">Unit</th>
                            <th class="py-3 px-4 w-24 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($requiredStandardFolders as $folder)
                            <tr class="pf-req-row hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 align-top">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <div class="w-6 h-5 shrink-0 text-blue-600 mt-0.5">
                                            <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                                <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#1A73E8" fill-opacity="0.2"/>
                                                <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#1A73E8"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="font-semibold text-slate-900 text-xs sm:text-sm break-words leading-snug">{{ $folder->folder_name }}</div>
                                            @if($folder->description)
                                                <div class="text-xs text-slate-400 line-clamp-1 mt-0.5">{{ $folder->description }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-center text-xs text-slate-700 font-medium align-top">
                                    {{ $folder->department_folders_count ?? $folder->departmentFolders->count() }} Unit
                                </td>
                                <td class="py-3 px-4 text-center align-top">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/60">
                                        Wajib
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div id="pf-req-pagination" class="hidden bg-white border border-slate-200/90 rounded-2xl px-5 py-3 shadow-xs"></div>
    </div>

    {{-- SECTION B: Folder Standar Opsional --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full bg-amber-500"></span>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wide">
                    Bagian B: Folder Standar Opsional (Tersedia / Ditambahkan)
                </h2>
                <span class="bg-amber-50 text-amber-800 border border-amber-200/60 text-xs font-semibold px-2 py-0.5 rounded-full">
                    {{ $optionalStandardFolders->count() }} Aktif / {{ $availableOptionalTemplates->count() }} Tersedia
                </span>
            </div>
        </div>

        {{-- Already Added Optional Folders --}}
        @if($optionalStandardFolders->isNotEmpty())
            <div class="grid-section grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($optionalStandardFolders as $optFolder)
                    <div class="bg-white border border-amber-200/80 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-3">
                                {{-- Google Amber Folder Icon --}}
                                <div class="w-12 h-10 shrink-0 text-amber-500">
                                    <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                        <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#F4B400" fill-opacity="0.2"/>
                                        <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#F4B400"/>
                                    </svg>
                                </div>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/60">
                                    Opsional
                                </span>
                            </div>

                            <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-2">
                                {{ $optFolder->folder_name }}
                            </h3>

                            <p class="text-xs text-slate-400 line-clamp-2 mt-1 leading-relaxed">
                                {{ $optFolder->description ?? 'Tidak ada keterangan khusus.' }}
                            </p>
                        </div>

                        <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <span>{{ $optFolder->department_folders_count ?? $optFolder->departmentFolders->count() }} Unit</span>
                            </span>
                            <span class="text-emerald-700 font-semibold text-[11px]">Aktif</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Available Templates to Add --}}
        @if($availableOptionalTemplates->isNotEmpty())
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-xs">
                <div class="text-xs font-bold uppercase text-slate-700 tracking-wider mb-3">Pilihan Template Opsional Yang Dapat Ditambahkan:</div>
                <div id="pf-opt-avail-list" class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden">
                    @foreach($availableOptionalTemplates as $template)
                        <div class="p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-slate-50/80 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-7 shrink-0 text-amber-500">
                                    <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                        <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#F4B400" fill-opacity="0.2"/>
                                        <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#F4B400"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="font-semibold text-slate-900 text-sm">{{ $template->folder_name }}</div>
                                    <div class="text-xs text-slate-400 mt-0.5">{{ $template->description ?? 'Tidak ada keterangan.' }}</div>
                                </div>
                            </div>
                            <button type="button" 
                                    onclick="openAddOptionalModal({{ $template->id }}, '{{ addslashes($template->folder_name) }}')"
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-3 py-1.5 rounded-xl shadow-2xs text-xs cursor-pointer transition flex items-center gap-1.5 whitespace-nowrap self-start sm:self-auto">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tambahkan ke Proyek</span>
                            </button>
                        </div>
                    @endforeach
                </div>
                <div id="pf-opt-avail-pagination" class="hidden pt-3 mt-3 border-t border-slate-100"></div>
            </div>
        @endif
    </div>

    {{-- SECTION C: Folder Kustom Proyek --}}
    <div class="space-y-4">
        <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full bg-purple-600"></span>
                <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wide">
                    Bagian C: Folder Kustom Proyek
                </h2>
                <span class="bg-purple-50 text-purple-700 border border-purple-200/60 text-xs font-semibold px-2 py-0.5 rounded-full">
                    {{ $customFolders->count() }} Folder Kustom
                </span>
            </div>
        </div>

        {{-- Grid View for Section C --}}
        <div class="grid-section grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse($customFolders as $cFolder)
                <div class="pf-custom-card bg-white border border-slate-200/90 hover:border-purple-500 rounded-2xl p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-3">
                            {{-- Google Purple Folder Icon --}}
                            <div class="w-12 h-10 shrink-0 text-purple-600">
                                <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                    <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#9333EA" fill-opacity="0.2"/>
                                    <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#9333EA"/>
                                </svg>
                            </div>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200/60">
                                Kustom
                            </span>
                        </div>

                        <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-2">
                            {{ $cFolder->folder_name }}
                        </h3>

                        <p class="text-xs text-slate-400 line-clamp-2 mt-1 leading-relaxed">
                            {{ $cFolder->description ?? 'Tidak ada keterangan khusus.' }}
                        </p>
                    </div>

                    <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>{{ $cFolder->department_folders_count ?? $cFolder->departmentFolders->count() }} Unit</span>
                        </span>
                        <span class="text-purple-700 font-semibold text-[11px]">Kustom</span>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-8 text-center text-slate-400 text-xs bg-white rounded-2xl border border-slate-200">
                    Belum ada folder kustom yang dibuat untuk proyek ini.
                </div>
            @endforelse
        </div>

        {{-- List View for Section C (Zero Horizontal Slide) --}}
        <div class="list-section hidden bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
            <div>
                <table class="w-full table-fixed text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                            <th class="py-3 px-4">Folder &amp; Keterangan</th>
                            <th class="py-3 px-3 w-28 text-center">Unit</th>
                            <th class="py-3 px-4 w-24 text-center">Tipe</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($customFolders as $cFolder)
                            <tr class="pf-custom-row hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 align-top">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <div class="w-6 h-5 shrink-0 text-purple-600 mt-0.5">
                                            <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                                <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#9333EA" fill-opacity="0.2"/>
                                                <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#9333EA"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="font-semibold text-slate-900 text-xs sm:text-sm break-words leading-snug">{{ $cFolder->folder_name }}</div>
                                            @if($cFolder->description)
                                                <div class="text-xs text-slate-400 line-clamp-1 mt-0.5">{{ $cFolder->description }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-center text-xs text-slate-700 font-medium align-top">
                                    {{ $cFolder->department_folders_count ?? $cFolder->departmentFolders->count() }} Unit
                                </td>
                                <td class="py-3 px-4 text-center align-top">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 border border-purple-200/60">
                                        Kustom
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div id="pf-custom-pagination" class="hidden bg-white border border-slate-200/90 rounded-2xl px-5 py-3 shadow-xs"></div>
    </div>
</div>

{{-- MODAL: Add Optional Standard Folder --}}
<div id="modal-add-optional" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Tambahkan Folder Standar Opsional</h3>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-add-optional').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('projects.standard-folders.store', $project->id) }}" class="space-y-4">
            @csrf
            <input type="hidden" id="opt_iso_standard_folder_id" name="iso_standard_folder_id">

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Folder Template
                </label>
                <div id="opt_folder_name_display" class="font-semibold text-slate-900 text-sm bg-slate-50 p-3 rounded-xl border border-slate-200 flex items-center gap-2.5">
                    <div class="w-7 h-6 shrink-0 text-amber-500">
                        <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                            <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#F4B400" fill-opacity="0.2"/>
                            <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#F4B400"/>
                        </svg>
                    </div>
                    <span></span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-2">
                    Mode Penugasan Departemen <span class="text-rose-500">*</span>
                </label>
                <div class="space-y-2 text-sm">
                    <label class="flex items-center gap-2.5 p-3 border border-slate-200 rounded-xl hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="assignment_mode" value="all" checked onchange="toggleDeptSelection('optional', false)" class="text-blue-600">
                        <span class="font-medium text-slate-800">Tugaskan ke Seluruh Departemen Aktif ({{ $activeDepartments->count() }} Unit)</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 border border-slate-200 rounded-xl hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="assignment_mode" value="selected" onchange="toggleDeptSelection('optional', true)" class="text-blue-600">
                        <span class="font-medium text-slate-800">Pilih Departemen Tertentu Saja</span>
                    </label>
                </div>
            </div>

            <div id="dept-selection-optional" class="hidden border border-slate-200 p-3.5 rounded-xl bg-slate-50 space-y-2">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Daftar Departemen:</div>
                <div class="max-h-40 overflow-y-auto space-y-1.5 text-xs pr-1">
                    @foreach($activeDepartments as $dept)
                        <label class="flex items-center gap-2.5 cursor-pointer bg-white p-2 border border-slate-200 rounded-lg hover:bg-slate-50">
                            <input type="checkbox" name="department_ids[]" value="{{ $dept->id }}" class="text-blue-600 rounded">
                            <span class="font-medium text-slate-800">{{ $dept->name }}</span>
                            <span class="text-slate-400 font-mono text-[11px]">({{ $dept->code }})</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-add-optional').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Tambahkan Folder
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Create Custom Project Folder --}}
<div id="modal-create-custom-folder" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Buat Folder Kustom Proyek</h3>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-custom-folder').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('projects.custom-folders.store', $project->id) }}" class="space-y-4">
            @csrf

            <div>
                <label for="custom_folder_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Folder Kustom <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="custom_folder_name" 
                       name="folder_name" 
                       required 
                       placeholder="Contoh: Dokumen Bukti Fisik Akreditasi BAN-PT"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="custom_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Deskripsi / Petunjuk Pengisian
                </label>
                <textarea id="custom_description" 
                          name="description" 
                          rows="3" 
                          placeholder="Jelaskan jenis berkas yang harus ditautkan ke folder ini..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-2">
                    Mode Penugasan Departemen <span class="text-rose-500">*</span>
                </label>
                <div class="space-y-2 text-sm">
                    <label class="flex items-center gap-2.5 p-3 border border-slate-200 rounded-xl hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="assignment_mode" value="all" checked onchange="toggleDeptSelection('custom', false)" class="text-blue-600">
                        <span class="font-medium text-slate-800">Tugaskan ke Seluruh Departemen Aktif ({{ $activeDepartments->count() }} Unit)</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-3 border border-slate-200 rounded-xl hover:bg-slate-50 cursor-pointer">
                        <input type="radio" name="assignment_mode" value="selected" onchange="toggleDeptSelection('custom', true)" class="text-blue-600">
                        <span class="font-medium text-slate-800">Pilih Departemen Tertentu Saja</span>
                    </label>
                </div>
            </div>

            <div id="dept-selection-custom" class="hidden border border-slate-200 p-3.5 rounded-xl bg-slate-50 space-y-2">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1">Pilih Departemen Penerima Penugasan:</div>
                <div class="max-h-40 overflow-y-auto space-y-1.5 text-xs pr-1">
                    @foreach($activeDepartments as $dept)
                        <label class="flex items-center gap-2.5 cursor-pointer bg-white p-2 border border-slate-200 rounded-lg hover:bg-slate-50">
                            <input type="checkbox" name="department_ids[]" value="{{ $dept->id }}" class="text-blue-600 rounded">
                            <span class="font-medium text-slate-800">{{ $dept->name }}</span>
                            <span class="text-slate-400 font-mono text-[11px]">({{ $dept->code }})</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-create-custom-folder').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-purple-600 hover:bg-purple-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Folder Kustom
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function setProjFolderView(mode) {
        const gridSections = document.querySelectorAll('.grid-section');
        const listSections = document.querySelectorAll('.list-section');
        const btnGrid = document.getElementById('btn-folder-grid');
        const btnList = document.getElementById('btn-folder-list');

        if (mode === 'grid') {
            gridSections.forEach(el => el.classList.remove('hidden'));
            listSections.forEach(el => el.classList.add('hidden'));

            btnGrid.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.remove('text-slate-500');

            btnList.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.add('text-slate-500');
            localStorage.setItem('bestq_proj_folder_view', 'grid');
        } else {
            gridSections.forEach(el => el.classList.add('hidden'));
            listSections.forEach(el => el.classList.remove('hidden'));

            btnList.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.remove('text-slate-500');

            btnGrid.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.add('text-slate-500');
            localStorage.setItem('bestq_proj_folder_view', 'list');
        }
    }

    function openAddOptionalModal(templateId, folderName) {
        document.getElementById('opt_iso_standard_folder_id').value = templateId;
        const displayElem = document.getElementById('opt_folder_name_display');
        displayElem.querySelector('span').textContent = folderName;
        document.getElementById('modal-add-optional').classList.remove('hidden');
    }

    function toggleDeptSelection(context, show) {
        const target = document.getElementById('dept-selection-' + context);
        if (show) {
            target.classList.remove('hidden');
        } else {
            target.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const saved = localStorage.getItem('bestq_proj_folder_view') || 'grid';
        setProjFolderView(saved);

        window.BestQPaginator?.register({
            id: 'pf-req',
            itemSelector: '.pf-req-card',
            secondaryItemSelector: '.pf-req-row',
            barId: 'pf-req-pagination',
            perPage: 8,
            perPageOptions: [8, 12, 24],
            itemLabel: 'folder wajib',
        });

        window.BestQPaginator?.register({
            id: 'pf-opt-avail',
            itemSelector: '#pf-opt-avail-list > div',
            barId: 'pf-opt-avail-pagination',
            perPage: 8,
            perPageOptions: [8, 15, 30],
            itemLabel: 'template opsional',
        });

        window.BestQPaginator?.register({
            id: 'pf-custom',
            itemSelector: '.pf-custom-card',
            secondaryItemSelector: '.pf-custom-row',
            barId: 'pf-custom-pagination',
            perPage: 8,
            perPageOptions: [8, 12, 24],
            itemLabel: 'folder kustom',
        });
    });
</script>
@endsection
