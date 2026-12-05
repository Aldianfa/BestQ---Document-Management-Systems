@extends('layouts.app', [
    'title' => 'Daftar Proyek ISO',
    'breadcrumbs' => ['Daftar Proyek ISO' => null]
])

@section('content')
<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Proyek ISO</h1>
            <p class="text-sm text-slate-500 mt-1">
                Pantau implementasi standar ISO, struktur folder Google Drive, dan penugasan unit kerja secara terpusat.
            </p>
        </div>

        @if(Auth::user()->isConsultantAdmin())
            <div>
                <button type="button" 
                        onclick="document.getElementById('modal-create-project').classList.remove('hidden')"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Buat Proyek ISO Baru</span>
                </button>
            </div>
        @endif
    </div>

    {{-- Metric Summary Cards (Inspired by Clean Dashboard Reference) --}}
    @php
        $totalProjects = $projects->count();
        $activeProjects = $projects->where('status.value', 'active')->count();
        $totalFoldersSum = $projects->sum(fn($p) => $p->folders_count ?? $p->folders->count());
        $distinctOrgs = $projects->pluck('organization_id')->unique()->count();
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card 1: Royal Blue Primary Card --}}
        <div class="bg-blue-600 text-white rounded-3xl p-6 shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center justify-between text-blue-100 text-xs font-semibold uppercase tracking-wider">
                    <span>Proyek Aktif Berjalan</span>
                    <span class="bg-white/20 text-white px-2 py-0.5 rounded-full text-2xs font-bold">Realtime</span>
                </div>
                <div class="mt-4 text-4xl font-extrabold tracking-tight">
                    {{ $activeProjects }} <span class="text-xl font-normal text-blue-200">/ {{ $totalProjects }}</span>
                </div>
                <div class="mt-2 inline-flex items-center gap-1.5 bg-white/15 px-2.5 py-1 rounded-full text-xs font-medium text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                    <span>{{ $totalProjects > 0 ? round(($activeProjects / $totalProjects) * 100) : 0 }}% Status Aktif</span>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-white/15 flex items-center justify-between text-xs text-blue-100 relative z-10">
                <span>Total Folder: <strong>{{ $totalFoldersSum }}</strong></span>
                <span>Institusi: <strong>{{ $distinctOrgs }}</strong></span>
            </div>

            {{-- Subtle Background Accent Circle --}}
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
        </div>

        {{-- Card 2: Institusi Klien --}}
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Institusi Terdaftar</span>
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $distinctOrgs }}
                </div>
                <p class="text-xs text-slate-500 mt-1">Institusi klien yang terhubung ke proyek</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Total Mitra</span>
                <span class="font-bold text-slate-800">{{ $organizations->count() }} Institusi</span>
            </div>
        </div>

        {{-- Card 3: Standar ISO --}}
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Standar ISO Digunakan</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $isoStandards->count() }}
                </div>
                <p class="text-xs text-slate-500 mt-1">ISO 9001, 27001, 21001, dll.</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Katalog Acuan</span>
                <span class="font-bold text-slate-800">Tersertifikasi</span>
            </div>
        </div>

        {{-- Card 4: Total Folder Terstruktur --}}
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Folder Dokumen ISO</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $totalFoldersSum }}
                </div>
                <p class="text-xs text-slate-500 mt-1">Terdistribusi ke departemen PIC</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Konsep Penyimpanan</span>
                <span class="font-bold text-slate-800">Google Drive DMS</span>
            </div>
        </div>
    </div>

    {{-- Projects Table Card --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-xs overflow-hidden" x-data="{ searchQuery: '', statusFilter: 'all' }">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Daftar Proyek Terdaftar</h2>
                <span class="bg-blue-50 text-blue-700 text-xs font-bold px-2.5 py-0.5 rounded-full border border-blue-100">
                    {{ $projects->count() }} Proyek
                </span>
            </div>

            {{-- Search & Filter Controls --}}
            <div class="flex flex-wrap items-center gap-3">
                {{-- Search Box --}}
                <div class="relative w-full sm:w-64">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text" 
                           x-model="searchQuery"
                           placeholder="Cari nama proyek / institusi..."
                           class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>

                {{-- Status Filter Pills --}}
                <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button type="button" 
                            @click="statusFilter = 'all'"
                            :class="statusFilter === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Semua
                    </button>
                    <button type="button" 
                            @click="statusFilter = 'active'"
                            :class="statusFilter === 'active' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Aktif
                    </button>
                    <button type="button" 
                            @click="statusFilter = 'completed'"
                            :class="statusFilter === 'completed' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Selesai
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3.5 px-6 w-14 text-center">No</th>
                        <th class="py-3.5 px-6">Nama Proyek</th>
                        <th class="py-3.5 px-6">Institusi Klien</th>
                        <th class="py-3.5 px-6">Standar ISO</th>
                        <th class="py-3.5 px-6 text-center">Jumlah Folder</th>
                        <th class="py-3.5 px-6 text-center">Status</th>
                        <th class="py-3.5 px-6 text-center w-48">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($projects as $index => $project)
                        <tr class="hover:bg-blue-50/30 transition-colors"
                            x-show="(statusFilter === 'all' || statusFilter === '{{ $project->status->value }}') && 
                                    (searchQuery === '' || '{{ strtolower(addslashes($project->project_name . ' ' . ($project->organization?->name ?? '') . ' ' . ($project->isoStandard?->name ?? ''))) }}'.includes(searchQuery.toLowerCase()))">
                            <td class="py-4 px-6 text-center font-medium text-slate-400 text-xs">
                                {{ $index + 1 }}
                            </td>
                            <td class="py-4 px-6">
                                <a href="{{ route('projects.show', $project->id) }}" class="font-bold text-slate-900 hover:text-blue-600 transition">
                                    {{ $project->project_name }}
                                </a>
                                @if($project->start_date && $project->end_date)
                                    <div class="text-xs text-slate-400 font-normal mt-0.5 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>{{ $project->start_date->format('d/m/Y') }} s/d {{ $project->end_date->format('d/m/Y') }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-semibold text-slate-800">{{ $project->organization?->name }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $project->organization?->code }}</div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200">
                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                    <span>{{ $project->isoStandard?->name }}</span>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 font-semibold px-2.5 py-1 rounded-full text-xs border border-blue-100">
                                    <svg class="w-3.5 h-3.5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" />
                                    </svg>
                                    <span>{{ $project->folders_count ?? $project->folders->count() }} Folder</span>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                @if($project->status->value === 'active')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>{{ $project->status->label() }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>{{ $project->status->label() }}</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if(Auth::user()->isConsultantAdmin())
                                        <a href="{{ route('projects.folders.index', $project->id) }}" 
                                           class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold px-3 py-1.5 rounded-xl text-xs transition border border-blue-200/60">
                                            <span>Kelola Folder</span>
                                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>
                                    @else
                                        <a href="{{ route('projects.show', $project->id) }}" 
                                           class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold px-3 py-1.5 rounded-xl text-xs transition border border-blue-200/60">
                                            <span>Lihat Detail</span>
                                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 px-6 text-center text-slate-400 text-sm">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                </svg>
                                <p class="text-sm font-semibold text-slate-600">Belum ada proyek ISO yang tersedia.</p>
                                @if(Auth::user()->isConsultantAdmin())
                                    <p class="text-xs text-slate-400 mt-1">Klik tombol "Buat Proyek ISO Baru" untuk memulai proyek baru.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal: Buat Proyek ISO Baru (Consultant Admin) --}}
@if(Auth::user()->isConsultantAdmin())
    <div id="modal-create-project" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Buat Proyek ISO Baru</h3>
                        <p class="text-xs text-slate-500">Mulai implementasi sistem manajemen ISO baru</p>
                    </div>
                </div>
                <button type="button" 
                        onclick="document.getElementById('modal-create-project').classList.add('hidden')"
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    ✕
                </button>
            </div>

            <form method="POST" action="{{ route('projects.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="project_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Nama Proyek <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           id="project_name" 
                           name="project_name" 
                           required 
                           placeholder="Contoh: Implementasi ISO 9001:2015 TA 2026/2027"
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>

                <div>
                    <label for="organization_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Organisasi / Institusi <span class="text-rose-500">*</span>
                    </label>
                    <select id="organization_id" 
                            name="organization_id" 
                            required 
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                        <option value="">-- Pilih Organisasi --</option>
                        @foreach($organizations as $org)
                            <option value="{{ $org->id }}">{{ $org->name }} ({{ $org->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="iso_standard_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Standar ISO <span class="text-rose-500">*</span>
                    </label>
                    <select id="iso_standard_id" 
                            name="iso_standard_id" 
                            required 
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                        <option value="">-- Pilih Standar ISO --</option>
                        @foreach($isoStandards as $std)
                            <option value="{{ $std->id }}">{{ $std->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-400 mt-1.5 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-blue-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Folder standar berstatus wajib akan dibuat dan ditugaskan otomatis ke seluruh unit kerja aktif.</span>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Tanggal Mulai
                        </label>
                        <input type="date" 
                               id="start_date" 
                               name="start_date" 
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    </div>
                    <div>
                        <label for="end_date" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                            Tanggal Selesai
                        </label>
                        <input type="date" 
                               id="end_date" 
                               name="end_date" 
                               class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" 
                            onclick="document.getElementById('modal-create-project').classList.add('hidden')"
                            class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                        Batal
                    </button>
                    <button type="submit" 
                            class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                        Simpan & Generate Folder
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
