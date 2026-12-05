@extends('layouts.app', [
    'title' => 'Template Folder - ' . $standard->name,
    'breadcrumbs' => [
        'Master Standar ISO' => route('master.iso-standards.index'),
        $standard->name => null
    ]
])

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="bg-white border border-slate-200/90 p-6 rounded-2xl shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="w-11 h-11 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="inline-block bg-slate-100 text-slate-700 font-mono font-semibold px-2 py-0.5 rounded text-xs border border-slate-200">
                        {{ $standard->code }}
                    </span>
                    @if($standard->version)
                        <span class="text-xs text-slate-500 font-semibold">• Versi {{ $standard->version }}</span>
                    @endif
                    @if($standard->is_active)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Standar Aktif</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            <span>Nonaktif</span>
                        </span>
                    @endif
                </div>
                <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $standard->name }}</h1>
                <p class="text-sm text-slate-500 mt-1 max-w-3xl">
                    {{ $standard->description ?? 'Kelola master template folder standar ini. Template berstatus wajib akan dibuat otomatis saat proyek baru didaftarkan.' }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('master.iso-standards.index') }}" 
               class="bg-white hover:bg-slate-50 text-slate-700 font-medium py-2.5 px-4 rounded-xl border border-slate-300 shadow-2xs text-sm transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali</span>
            </a>
            <button type="button"
                    id="btn-open-create-clause"
                    onclick="document.getElementById('modal-create-clause').classList.remove('hidden')"
                    class="hidden bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Klausul ISO</span>
            </button>
            <button type="button" 
                    id="btn-open-create-template"
                    onclick="document.getElementById('modal-create-template').classList.remove('hidden')"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Template Folder</span>
            </button>
        </div>
    </div>

    {{-- Section Tab Switcher: Template Folder vs Klausul ISO --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-1">
        <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80 shadow-2xs self-start">
            <button type="button"
                    id="btn-tab-templates"
                    onclick="setStandardSection('templates')"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 cursor-pointer bg-white text-blue-600 shadow-2xs">
                <span>Template Folder</span>
                <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] font-bold">{{ $templates->count() }}</span>
            </button>
            <button type="button"
                    id="btn-tab-clauses"
                    onclick="setStandardSection('clauses')"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold transition flex items-center gap-2 cursor-pointer text-slate-600 hover:text-slate-900">
                <span>Klausul ISO</span>
                <span class="px-1.5 py-0.5 rounded-md bg-slate-200/70 text-slate-600 text-[11px] font-bold">{{ $clauses->count() }}</span>
            </button>
        </div>

        <div id="template-view-switcher" class="bg-slate-100 p-1 rounded-xl border border-slate-200/80 flex items-center gap-1 shadow-2xs self-start sm:self-auto">
            <button type="button" 
                    id="btn-template-grid" 
                    onclick="setTemplateView('grid')"
                    class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer bg-white text-blue-600 shadow-2xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span class="hidden sm:inline">Grid</span>
            </button>
            <button type="button" 
                    id="btn-template-list" 
                    onclick="setTemplateView('list')"
                    class="p-2 rounded-lg text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer text-slate-500 hover:text-slate-800">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <span class="hidden sm:inline">List</span>
            </button>
        </div>
    </div>

    <div id="section-templates">

    {{-- GRID VIEW: Google Drive Template Folder Cards --}}
    <div id="template-grid-view" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse($templates as $tmpl)
            <div class="master-tmpl-card bg-white border border-slate-200/90 hover:border-blue-500 rounded-2xl p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-150 flex flex-col justify-between group">
                <div>
                    <div class="flex items-start justify-between gap-3 mb-3">
                        {{-- Folder Icon --}}
                        @if($tmpl->is_required)
                            <div class="w-12 h-10 shrink-0 text-blue-600">
                                <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                    <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#1A73E8" fill-opacity="0.2"/>
                                    <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#1A73E8"/>
                                </svg>
                            </div>
                        @else
                            <div class="w-12 h-10 shrink-0 text-amber-500">
                                <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                    <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="#F4B400" fill-opacity="0.2"/>
                                    <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="#F4B400"/>
                                </svg>
                            </div>
                        @endif

                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-mono font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                #{{ $tmpl->sort_order }}
                            </span>
                            @if($tmpl->is_required)
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200/60">
                                    Wajib
                                </span>
                            @else
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/60">
                                    Opsional
                                </span>
                            @endif
                        </div>
                    </div>

                    <h3 class="font-bold text-slate-900 group-hover:text-blue-600 text-sm leading-snug line-clamp-2 transition-colors">
                        {{ $tmpl->folder_name }}
                    </h3>

                    <p class="text-xs text-slate-400 line-clamp-2 mt-1 leading-relaxed">
                        {{ $tmpl->description ?? 'Tidak ada keterangan khusus.' }}
                    </p>

                    @if($tmpl->clauses->isNotEmpty())
                        <div class="mt-2.5 flex items-center gap-1 flex-wrap">
                            @foreach($tmpl->clauses as $c)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                                      title="{{ $c->clause_code }} - {{ $c->title }}">
                                    {{ $c->clause_code }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Card Actions --}}
                <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-end gap-1.5">
                    <button type="button" 
                            onclick="openEditTemplateModal({{ $tmpl->id }}, '{{ addslashes($tmpl->folder_name) }}', '{{ addslashes($tmpl->description ?? '') }}', {{ $tmpl->is_required ? 'true' : 'false' }}, {{ $tmpl->sort_order }}, {{ json_encode($tmpl->clauses->pluck('id')->values()) }})"
                            class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Edit</span>
                    </button>
                    <form method="POST" action="{{ route('master.iso-standard-folders.destroy', $tmpl->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus template folder ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                                class="inline-flex items-center gap-1 bg-white hover:bg-rose-50 text-rose-600 hover:text-rose-700 border border-slate-200/80 hover:border-rose-200 px-2.5 py-1.5 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                            <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center text-slate-400 text-sm bg-white rounded-2xl border border-slate-200">
                Belum ada template folder untuk standar ISO ini.
            </div>
        @endforelse
    </div>

    {{-- LIST VIEW: Table View (Zero Horizontal Slide) --}}
    <div id="template-list-view" class="hidden bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
        <div>
            <table class="w-full table-fixed text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3 px-4">Folder Template &amp; Keterangan</th>
                        <th class="py-3 px-3 w-40">Default Klausul</th>
                        <th class="py-3 px-3 w-24 text-center">Tipe</th>
                        <th class="py-3 px-4 w-36 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($templates as $tmpl)
                        <tr class="master-tmpl-row hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="w-7 h-6 shrink-0 mt-0.5 {{ $tmpl->is_required ? 'text-blue-600' : 'text-amber-500' }}">
                                        <svg viewBox="0 0 40 32" fill="none" class="w-full h-full">
                                            <path d="M3.5 7C3.5 4.79086 5.29086 3 7.5 3H14C15.0609 3 16.0783 3.42143 16.8284 4.17157L19.6569 7H33.5C35.7091 7 37.5 8.79086 37.5 11V26C37.5 28.2091 35.7091 30 33.5 30H7.5C5.29086 30 3.5 28.2091 3.5 26V7Z" fill="currentColor" fill-opacity="0.2"/>
                                            <path d="M2.5 11C2.5 9.34315 3.84315 8 5.5 8H34.5C36.1569 8 37.5 9.34315 37.5 11V25C37.5 27.7614 35.2614 30 32.5 30H7.5C4.73858 30 2.5 27.7614 2.5 25V11Z" fill="currentColor"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-slate-900 text-xs sm:text-sm break-words leading-snug">
                                            <span class="font-mono text-[11px] text-slate-400 mr-1">#{{ $tmpl->sort_order }}</span>{{ $tmpl->folder_name }}
                                        </div>
                                        @if($tmpl->description)
                                            <div class="text-xs text-slate-500 line-clamp-2 mt-0.5 leading-relaxed">{{ $tmpl->description }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 align-top">
                                @if($tmpl->clauses->isNotEmpty())
                                    <div class="flex items-center gap-1 flex-wrap">
                                        @foreach($tmpl->clauses as $c)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[11px] font-mono font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                                                  title="{{ $c->clause_code }} - {{ $c->title }}">
                                                {{ $c->clause_code }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-center align-top">
                                @if($tmpl->is_required)
                                    <span class="inline-flex items-center bg-blue-50 text-blue-700 border border-blue-200/60 font-semibold px-2 py-0.5 rounded-md text-xs">
                                        Wajib
                                    </span>
                                @else
                                    <span class="inline-flex items-center bg-amber-50 text-amber-700 border border-amber-200/60 font-medium px-2 py-0.5 rounded-md text-xs">
                                        Opsional
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right align-top">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button" 
                                            onclick="openEditTemplateModal({{ $tmpl->id }}, '{{ addslashes($tmpl->folder_name) }}', '{{ addslashes($tmpl->description ?? '') }}', {{ $tmpl->is_required ? 'true' : 'false' }}, {{ $tmpl->sort_order }}, {{ json_encode($tmpl->clauses->pluck('id')->values()) }})"
                                            class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                        <span>Edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('master.iso-standard-folders.destroy', $tmpl->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus template folder ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="inline-flex items-center gap-1 bg-white hover:bg-rose-50 text-rose-600 hover:text-rose-700 border border-slate-200/80 hover:border-rose-200 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center text-slate-400 text-sm">
                                Belum ada template folder untuk standar ISO ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div id="master-templates-pagination" class="hidden mt-4 bg-white border border-slate-200/90 rounded-2xl px-5 py-3 shadow-xs"></div>
    </div>

    {{-- SECTION: Master Klausul ISO --}}
    <div id="section-clauses" class="hidden space-y-4">
        @if($clauses->isNotEmpty())
            <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                <div class="relative w-full sm:max-w-md">
                    <input type="text"
                           id="master-clause-search"
                           oninput="filterMasterClauseTable(this.value)"
                           placeholder="Cari kode atau judul klausul ISO..."
                           class="w-full pl-9 pr-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <span id="master-clause-count" class="text-xs font-medium text-slate-500 px-1">
                    Menampilkan {{ $clauses->count() }} klausul
                </span>
            </div>
        @endif

        <div class="bg-white border border-slate-200/90 rounded-2xl shadow-xs overflow-hidden">
            <div>
                <table class="w-full table-fixed text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                            <th class="py-3 px-4 w-24">Kode</th>
                            <th class="py-3 px-4">Judul &amp; Panduan Bukti</th>
                            <th class="py-3 px-3 w-36 text-center">Sifat &amp; Target</th>
                            <th class="py-3 px-3 w-28 text-center">Penggunaan</th>
                            <th class="py-3 px-4 w-36 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($clauses as $clause)
                            <tr class="master-clause-row hover:bg-slate-50/80"
                                data-search="{{ strtolower($clause->clause_code . ' ' . $clause->title . ' ' . ($clause->description ?? '')) }}">
                                <td class="py-3.5 px-4 align-top">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                        {{ $clause->clause_code }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-semibold text-slate-900 text-xs sm:text-sm break-words leading-snug">{{ $clause->title }}</div>
                                    @if($clause->description)
                                        <p class="text-xs text-slate-500 mt-0.5 leading-relaxed line-clamp-2">{{ $clause->description }}</p>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-center align-top">
                                    <div class="flex flex-col items-center gap-1">
                                        @if($clause->is_mandatory)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200/70">Wajib</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200/70">Opsional</span>
                                        @endif
                                        <span class="text-[11px] font-semibold text-slate-600">Min. {{ $clause->min_documents }} Dok</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 text-center align-top text-xs text-slate-500">
                                    <div>{{ $clause->standard_folders_count }} Folder</div>
                                    <div>{{ $clause->documents_count }} Dok</div>
                                </td>
                                <td class="py-3.5 px-4 text-right align-top">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                onclick="openEditClauseModal({{ $clause->id }}, '{{ addslashes($clause->clause_code) }}', '{{ addslashes($clause->title) }}', '{{ addslashes($clause->description ?? '') }}', {{ $clause->is_mandatory ? 'true' : 'false' }}, {{ $clause->min_documents }}, {{ $clause->sort_order }})"
                                                class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('master.iso-standard-clauses.destroy', $clause->id) }}" onsubmit="return confirm('Yakin ingin menghapus klausul {{ addslashes($clause->clause_code) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 bg-white hover:bg-rose-50 text-rose-600 border border-slate-200/80 hover:border-rose-200 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr id="master-clause-search-empty" class="hidden">
                                <td colspan="5" class="py-10 px-6 text-center text-slate-400 text-xs">
                                    Tidak ada klausul yang cocok dengan kata pencarian.
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-6 text-center text-slate-400 text-sm">
                                    Belum ada daftar klausul ISO untuk standar ini. Klik "Tambah Klausul ISO" untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div id="master-clauses-pagination" class="hidden px-5 py-3.5 border-t border-slate-100 bg-slate-50/40"></div>
        </div>
    </div>
</div>

{{-- MODAL: Create Template Folder --}}
<div id="modal-create-template" class="hidden fixed inset-0 z-50 bg-slate-900/55 flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto overscroll-contain p-6 shadow-xl space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Tambah Template Folder Baru</h3>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-template').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('master.iso-standard-folders.store', $standard->id) }}" class="space-y-4">
            @csrf

            <div>
                <label for="tmpl_folder_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Folder Template <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="tmpl_folder_name" 
                       name="folder_name" 
                       required 
                       placeholder="Contoh: 01. Dokumen Kebijakan Mutu"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="tmpl_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Deskripsi / Panduan Berkas
                </label>
                <textarea id="tmpl_description" 
                          name="description" 
                          rows="3" 
                          placeholder="Jelaskan jenis dokumen yang harus ditautkan ke folder ini..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="tmpl_sort_order" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Nomor Urutan Tampilan
                    </label>
                    <input type="number" 
                           id="tmpl_sort_order" 
                           name="sort_order" 
                           value="1" 
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div class="flex items-center pt-5">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_required" value="1" checked 
                               class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                        <span class="text-sm font-medium text-slate-800">Wajib (Auto-Generate)</span>
                    </label>
                </div>
            </div>

            @if($clauses->isNotEmpty())
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">
                            Default Klausul ISO (Auto-Inherit Dokumen)
                        </label>
                        <span id="create-tmpl-clause-count" class="text-[11px] font-semibold text-indigo-700">0 dipilih</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mb-2">
                        Dokumen yang diunggah PIC ke folder ini otomatis mewarisi klausul berikut sebelum diverifikasi Konsultan.
                    </p>
                    <div class="relative mb-2">
                        <input type="text"
                               id="create-tmpl-clause-search"
                               oninput="filterTemplateClauseOptions('create', this.value)"
                               placeholder="Cari kode atau judul klausul (mis. 5.2, audit)..."
                               class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-blue-500">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <div class="max-h-48 overflow-y-auto overscroll-contain border border-slate-200 rounded-xl p-2 space-y-1 bg-slate-50">
                        @foreach($clauses as $clause)
                            <label class="create-tmpl-clause-opt flex items-start gap-2 text-xs text-slate-700 cursor-pointer hover:bg-white p-1.5 rounded-lg"
                                   data-search="{{ strtolower($clause->clause_code . ' ' . $clause->title) }}">
                                <input type="checkbox"
                                       name="clause_ids[]"
                                       value="{{ $clause->id }}"
                                       onchange="updateTemplateClauseSelectedCount('create')"
                                       class="create-tmpl-clause-cb mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>
                                    <span class="font-mono font-bold text-indigo-700">{{ $clause->clause_code }}</span>
                                    <span class="text-slate-600"> — {{ $clause->title }}</span>
                                </span>
                            </label>
                        @endforeach
                        <div id="create-tmpl-clause-empty" class="hidden py-3 text-center text-[11px] text-slate-400">
                            Klausul tidak ditemukan.
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-create-template').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Template
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Edit Template Folder --}}
<div id="modal-edit-template" class="hidden fixed inset-0 z-50 bg-slate-900/55 flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto overscroll-contain p-6 shadow-xl space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Perbarui Template Folder</h3>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-edit-template').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-edit-template" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_tmpl_folder_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Folder Template <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="edit_tmpl_folder_name" 
                       name="folder_name" 
                       required 
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="edit_tmpl_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Deskripsi / Panduan Berkas
                </label>
                <textarea id="edit_tmpl_description" 
                          name="description" 
                          rows="3" 
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit_tmpl_sort_order" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Nomor Urutan Tampilan
                    </label>
                    <input type="number" 
                           id="edit_tmpl_sort_order" 
                           name="sort_order" 
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div class="flex items-center pt-5">
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" id="edit_tmpl_is_required" name="is_required" value="1" 
                               class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                        <span class="text-sm font-medium text-slate-800">Wajib (Auto-Generate)</span>
                    </label>
                </div>
            </div>

            @if($clauses->isNotEmpty())
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide">
                            Default Klausul ISO (Auto-Inherit Dokumen)
                        </label>
                        <span id="edit-tmpl-clause-count" class="text-[11px] font-semibold text-indigo-700">0 dipilih</span>
                    </div>
                    <div class="relative mb-2">
                        <input type="text"
                               id="edit-tmpl-clause-search"
                               oninput="filterTemplateClauseOptions('edit', this.value)"
                               placeholder="Cari kode atau judul klausul (mis. 5.2, audit)..."
                               class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-blue-500">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <div class="max-h-48 overflow-y-auto overscroll-contain border border-slate-200 rounded-xl p-2 space-y-1 bg-slate-50">
                        @foreach($clauses as $clause)
                            <label class="edit-tmpl-clause-opt flex items-start gap-2 text-xs text-slate-700 cursor-pointer hover:bg-white p-1.5 rounded-lg"
                                   data-search="{{ strtolower($clause->clause_code . ' ' . $clause->title) }}">
                                <input type="checkbox"
                                       name="clause_ids[]"
                                       value="{{ $clause->id }}"
                                       onchange="updateTemplateClauseSelectedCount('edit')"
                                       class="edit-tmpl-clause-cb mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span>
                                    <span class="font-mono font-bold text-indigo-700">{{ $clause->clause_code }}</span>
                                    <span class="text-slate-600"> — {{ $clause->title }}</span>
                                </span>
                            </label>
                        @endforeach
                        <div id="edit-tmpl-clause-empty" class="hidden py-3 text-center text-[11px] text-slate-400">
                            Klausul tidak ditemukan.
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-edit-template').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Create ISO Clause --}}
<div id="modal-create-clause" class="hidden fixed inset-0 z-50 bg-slate-900/55 flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-900">Tambah Klausul ISO Baru</h3>
            <button type="button" onclick="document.getElementById('modal-create-clause').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">✕</button>
        </div>

        <form method="POST" action="{{ route('master.iso-standard-clauses.store', $standard->id) }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="clause_code" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Kode Klausul <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="clause_code" name="clause_code" required placeholder="Contoh: 9.2"
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div class="col-span-2">
                    <label for="clause_title" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Judul Klausul <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="clause_title" name="title" required placeholder="Contoh: Audit Internal"
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
            </div>

            <div>
                <label for="clause_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Panduan Bukti Dokumen
                </label>
                <textarea id="clause_description" name="description" rows="2" placeholder="Jelaskan dokumen bukti yang dibutuhkan untuk memenuhi klausul ini..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="clause_min_documents" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Min. Dokumen <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="clause_min_documents" name="min_documents" value="1" min="1" max="50" required
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div>
                    <label for="clause_sort_order" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Urutan
                    </label>
                    <input type="number" id="clause_sort_order" name="sort_order" value="{{ $clauses->count() + 1 }}"
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div class="flex items-center pt-5">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_mandatory" value="1" checked class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                        <span class="text-sm font-medium text-slate-800">Wajib Audit</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modal-create-clause').classList.add('hidden')" class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">Batal</button>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">Simpan Klausul</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Edit ISO Clause --}}
<div id="modal-edit-clause" class="hidden fixed inset-0 z-50 bg-slate-900/55 flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl max-w-lg w-full p-6 shadow-xl space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-900">Perbarui Klausul ISO</h3>
            <button type="button" onclick="document.getElementById('modal-edit-clause').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition cursor-pointer">✕</button>
        </div>

        <form id="form-edit-clause" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="edit_clause_code" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Kode Klausul <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="edit_clause_code" name="clause_code" required
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div class="col-span-2">
                    <label for="edit_clause_title" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Judul Klausul <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="edit_clause_title" name="title" required
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
            </div>

            <div>
                <label for="edit_clause_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Panduan Bukti Dokumen
                </label>
                <textarea id="edit_clause_description" name="description" rows="2"
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="edit_clause_min_documents" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Min. Dokumen <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" id="edit_clause_min_documents" name="min_documents" min="1" max="50" required
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div>
                    <label for="edit_clause_sort_order" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Urutan
                    </label>
                    <input type="number" id="edit_clause_sort_order" name="sort_order"
                           class="w-full border border-slate-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div class="flex items-center pt-5">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="edit_clause_is_mandatory" name="is_mandatory" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                        <span class="text-sm font-medium text-slate-800">Wajib Audit</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modal-edit-clause').classList.add('hidden')" class="bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">Batal</button>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function setStandardSection(section) {
        const secTemplates = document.getElementById('section-templates');
        const secClauses = document.getElementById('section-clauses');
        const btnTemplates = document.getElementById('btn-tab-templates');
        const btnClauses = document.getElementById('btn-tab-clauses');
        const viewSwitcher = document.getElementById('template-view-switcher');
        const btnAddTemplate = document.getElementById('btn-open-create-template');
        const btnAddClause = document.getElementById('btn-open-create-clause');

        if (section === 'clauses') {
            secTemplates.classList.add('hidden');
            secClauses.classList.remove('hidden');
            viewSwitcher.classList.add('hidden');
            btnAddTemplate.classList.add('hidden');
            btnAddClause.classList.remove('hidden');

            btnClauses.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnClauses.classList.remove('text-slate-600');
            btnTemplates.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnTemplates.classList.add('text-slate-600');
            localStorage.setItem('bestq_std_section', 'clauses');
        } else {
            secTemplates.classList.remove('hidden');
            secClauses.classList.add('hidden');
            viewSwitcher.classList.remove('hidden');
            btnAddTemplate.classList.remove('hidden');
            btnAddClause.classList.add('hidden');

            btnTemplates.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnTemplates.classList.remove('text-slate-600');
            btnClauses.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnClauses.classList.add('text-slate-600');
            localStorage.setItem('bestq_std_section', 'templates');
        }
    }

    function setTemplateView(mode) {
        const grid = document.getElementById('template-grid-view');
        const list = document.getElementById('template-list-view');
        const btnGrid = document.getElementById('btn-template-grid');
        const btnList = document.getElementById('btn-template-list');

        if (mode === 'grid') {
            grid.classList.remove('hidden');
            list.classList.add('hidden');

            btnGrid.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.remove('text-slate-500');

            btnList.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.add('text-slate-500');
            localStorage.setItem('bestq_tmpl_view', 'grid');
        } else {
            grid.classList.add('hidden');
            list.classList.remove('hidden');

            btnList.classList.add('bg-white', 'text-blue-600', 'shadow-2xs');
            btnList.classList.remove('text-slate-500');

            btnGrid.classList.remove('bg-white', 'text-blue-600', 'shadow-2xs');
            btnGrid.classList.add('text-slate-500');
            localStorage.setItem('bestq_tmpl_view', 'list');
        }
    }

    function filterMasterClauseTable(query) {
        const q = (query || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.master-clause-row');
        let visible = 0;

        rows.forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            const match = q === '' || hay.includes(q);
            row.classList.toggle('hidden', !match);
            if (match) visible++;
        });

        const countEl = document.getElementById('master-clause-count');
        if (countEl) {
            countEl.textContent = `Menampilkan ${visible} klausul`;
        }

        const emptyRow = document.getElementById('master-clause-search-empty');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', !(rows.length > 0 && visible === 0));
        }

        window.BestQPaginator?.refresh('master-clauses', true);
    }

    function filterTemplateClauseOptions(mode, query) {
        const q = (query || '').toLowerCase().trim();
        const opts = document.querySelectorAll(`.${mode}-tmpl-clause-opt`);
        let visible = 0;

        opts.forEach(opt => {
            const hay = opt.getAttribute('data-search') || '';
            const match = q === '' || hay.includes(q);
            opt.classList.toggle('hidden', !match);
            if (match) visible++;
        });

        const emptyEl = document.getElementById(`${mode}-tmpl-clause-empty`);
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', !(opts.length > 0 && visible === 0));
        }
    }

    function updateTemplateClauseSelectedCount(mode) {
        const checkedCount = document.querySelectorAll(`.${mode}-tmpl-clause-cb:checked`).length;
        const countEl = document.getElementById(`${mode}-tmpl-clause-count`);
        if (countEl) {
            countEl.textContent = `${checkedCount} dipilih`;
        }
    }

    function openEditTemplateModal(id, name, desc, isRequired, sortOrder, clauseIds = []) {
        document.getElementById('form-edit-template').action = '/master/iso-standard-folders/' + id;
        document.getElementById('edit_tmpl_folder_name').value = name;
        document.getElementById('edit_tmpl_description').value = desc;
        document.getElementById('edit_tmpl_is_required').checked = isRequired;
        document.getElementById('edit_tmpl_sort_order').value = sortOrder;

        const searchEl = document.getElementById('edit-tmpl-clause-search');
        if (searchEl) {
            searchEl.value = '';
            filterTemplateClauseOptions('edit', '');
        }

        const selectedSet = new Set((clauseIds || []).map(Number));
        document.querySelectorAll('.edit-tmpl-clause-cb').forEach(cb => {
            cb.checked = selectedSet.has(Number(cb.value));
        });
        updateTemplateClauseSelectedCount('edit');

        document.getElementById('modal-edit-template').classList.remove('hidden');
    }

    function openEditClauseModal(id, code, title, desc, isMandatory, minDocuments, sortOrder) {
        document.getElementById('form-edit-clause').action = '/master/iso-standard-clauses/' + id;
        document.getElementById('edit_clause_code').value = code;
        document.getElementById('edit_clause_title').value = title;
        document.getElementById('edit_clause_description').value = desc;
        document.getElementById('edit_clause_is_mandatory').checked = isMandatory;
        document.getElementById('edit_clause_min_documents').value = minDocuments;
        document.getElementById('edit_clause_sort_order').value = sortOrder;
        document.getElementById('modal-edit-clause').classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const savedSection = localStorage.getItem('bestq_std_section') || 'templates';
        setStandardSection(savedSection);

        const saved = localStorage.getItem('bestq_tmpl_view') || 'grid';
        setTemplateView(saved);

        window.BestQPaginator?.register({
            id: 'master-templates',
            itemSelector: '.master-tmpl-card',
            secondaryItemSelector: '.master-tmpl-row',
            barId: 'master-templates-pagination',
            perPage: 12,
            perPageOptions: [8, 12, 24, 48],
            itemLabel: 'template folder',
        });

        window.BestQPaginator?.register({
            id: 'master-clauses',
            itemSelector: '.master-clause-row',
            barId: 'master-clauses-pagination',
            perPage: 10,
            perPageOptions: [10, 25, 50],
            itemLabel: 'klausul',
        });
    });
</script>
@endsection
