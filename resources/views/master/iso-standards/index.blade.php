@extends('layouts.app', [
    'title' => 'Master Standar ISO',
    'breadcrumbs' => ['Master Standar ISO' => null]
])

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Katalog Standar ISO & Kerangka Acuan</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola master standar ISO (ISO 9001, 27001, 21001) dan master template folder wajib/opsional.
            </p>
        </div>

        <div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-standard').classList.remove('hidden')"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Standar ISO Baru</span>
            </button>
        </div>
    </div>

    {{-- Metric Summary Cards --}}
    @php
        $totalStandards = $standards->count();
        $activeStandards = $standards->where('is_active', true)->count();
        $totalTemplates = $standards->sum(fn($s) => $s->folderTemplates->count());
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-blue-600 text-white rounded-3xl p-6 shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center justify-between text-blue-100 text-xs font-semibold uppercase tracking-wider">
                    <span>Standar Terakreditasi</span>
                    <span class="bg-white/20 text-white px-2 py-0.5 rounded-full text-2xs font-bold">Katalog</span>
                </div>
                <div class="mt-4 text-4xl font-extrabold tracking-tight">
                    {{ $totalStandards }} <span class="text-lg font-normal text-blue-200">Standar</span>
                </div>
                <p class="text-xs text-blue-100 mt-1">Kerangka acuan audit dan dokumentasi mutu</p>
            </div>
            <div class="mt-6 pt-4 border-t border-white/15 flex items-center justify-between text-xs text-blue-100 relative z-10">
                <span>Status Aktif</span>
                <span class="font-bold text-white">{{ $activeStandards }} Standar</span>
            </div>
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Master Template Folder</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $totalTemplates }}
                </div>
                <p class="text-xs text-slate-500 mt-1">Template klausul wajib & opsional tersimpan</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Rata-rata Klausul</span>
                <span class="font-bold text-slate-800">{{ $totalStandards > 0 ? round($totalTemplates / $totalStandards) : 0 }} Klausul/Standar</span>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pewarisan Otomatis Proyek</span>
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    Siap Pakai
                </div>
                <p class="text-xs text-slate-500 mt-1">Proyek baru otomatis menduplikasi seluruh klausul</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Standardisasi</span>
                <span class="font-bold text-emerald-600">Konsisten</span>
            </div>
        </div>
    </div>

    {{-- Standards Table Card --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Daftar Standar ISO</h2>
                <span class="bg-blue-50 text-blue-700 text-xs font-bold px-2.5 py-0.5 rounded-full border border-blue-100">
                    {{ $standards->count() }} Standar
                </span>
            </div>

            {{-- Search Box --}}
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" 
                       id="master-stds-search"
                       oninput="applyMasterStdsFilter()"
                       placeholder="Cari nama standar atau kode..."
                       class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>
        </div>

        <div>
            <table class="w-full table-fixed text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3 px-4">Standar ISO</th>
                        <th class="py-3 px-3 w-32 text-center">Template</th>
                        <th class="py-3 px-3 w-24 text-center">Status</th>
                        <th class="py-3 px-4 w-52 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($standards as $idx => $std)
                        <tr class="master-std-row hover:bg-blue-50/30 transition-colors"
                            data-search="{{ strtolower($std->name . ' ' . $std->code . ' ' . ($std->version ?? '')) }}">
                            <td class="py-3.5 px-4 align-top">
                                <a href="{{ route('master.iso-standards.show', $std->id) }}" class="font-bold text-slate-900 hover:text-blue-600 transition text-xs sm:text-sm break-words leading-snug">
                                    {{ $std->name }}
                                </a>
                                <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                    <span class="inline-block bg-slate-100 text-slate-700 font-mono font-semibold px-1.5 py-0.5 rounded-md text-[11px] border border-slate-200">
                                        {{ $std->code }}
                                    </span>
                                    @if($std->version)
                                        <span class="text-[11px] text-slate-500 font-mono">v{{ $std->version }}</span>
                                    @endif
                                </div>
                                @if($std->description)
                                    <div class="text-xs text-slate-400 font-normal mt-1 line-clamp-1">{{ $std->description }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-center align-top">
                                <span class="inline-flex items-center px-2 py-0.5 bg-blue-50 text-blue-700 font-semibold rounded-md text-xs border border-blue-100 whitespace-nowrap">
                                    {{ $std->folderTemplates->count() }} Template
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center align-top">
                                @if($std->is_active)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-semibold rounded-md bg-slate-100 text-slate-600 border border-slate-200">
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right align-top">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('master.iso-standards.show', $std->id) }}" 
                                       class="inline-flex items-center gap-1 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold px-2.5 py-1 rounded-lg text-xs transition border border-blue-200/60 whitespace-nowrap">
                                        <span>Kelola Template</span>
                                    </a>
                                    <button type="button" 
                                            onclick="openEditStandardModal({{ $std->id }}, '{{ addslashes($std->name) }}', '{{ addslashes($std->code) }}', '{{ addslashes($std->version ?? '') }}', '{{ addslashes($std->description ?? '') }}', {{ $std->is_active ? 'true' : 'false' }})"
                                            class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                        <span>Edit</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center text-slate-400 text-sm">
                                <span class="font-semibold text-slate-600">Belum ada standar ISO yang terdaftar.</span>
                            </td>
                        </tr>
                        <tr id="master-stds-empty-filter" class="hidden">
                            <td colspan="4" class="py-10 px-6 text-center text-slate-400 text-xs">
                                Tidak ada standar ISO yang cocok dengan kata pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div id="master-stds-pagination" class="hidden px-6 py-3.5 border-t border-slate-100 bg-slate-50/40"></div>
    </div>
</div>

{{-- MODAL: Create Standard --}}
<div id="modal-create-standard" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tambah Standar ISO Baru</h3>
                    <p class="text-xs text-slate-500">Daftarkan acuan standar sertifikasi manajemen</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-standard').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('master.iso-standards.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="std_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Standar ISO <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="std_name" 
                       name="name" 
                       required 
                       placeholder="Contoh: ISO 9001:2015 - Sistem Manajemen Mutu"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="std_code" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Kode Standar <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           id="std_code" 
                           name="code" 
                           required 
                           placeholder="Contoh: ISO-9001-2015"
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div>
                    <label for="std_version" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Versi Tahun
                    </label>
                    <input type="text" 
                           id="std_version" 
                           name="version" 
                           placeholder="Contoh: 2015"
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
            </div>

            <div>
                <label for="std_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Deskripsi Standar
                </label>
                <textarea id="std_description" 
                          name="description" 
                          rows="3" 
                          placeholder="Jelaskan ruang lingkup dan fokus penerapan standar ISO ini..."
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="create_std_active" name="is_active" value="1" checked
                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                <label for="create_std_active" class="text-sm font-medium text-slate-800">
                    Status Standar ISO Aktif
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-create-standard').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Standar ISO
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Edit Standard --}}
<div id="modal-edit-standard" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Perbarui Standar ISO</h3>
                    <p class="text-xs text-slate-500">Ubah konfigurasi standar dan versi acuan</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-edit-standard').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-edit-standard" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_std_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Standar ISO <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="edit_std_name" 
                       name="name" 
                       required 
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit_std_code" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Kode Standar <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           id="edit_std_code" 
                           name="code" 
                           required 
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
                <div>
                    <label for="edit_std_version" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Versi Tahun
                    </label>
                    <input type="text" 
                           id="edit_std_version" 
                           name="version" 
                           class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
            </div>

            <div>
                <label for="edit_std_description" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Deskripsi Standar
                </label>
                <textarea id="edit_std_description" 
                          name="description" 
                          rows="3" 
                          class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"></textarea>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="edit_std_is_active" name="is_active" value="1"
                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                <label for="edit_std_is_active" class="text-sm font-medium text-slate-800">
                    Status Standar ISO Aktif
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-edit-standard').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditStandardModal(id, name, code, version, desc, isActive) {
        document.getElementById('form-edit-standard').action = '/master/iso-standards/' + id;
        document.getElementById('edit_std_name').value = name;
        document.getElementById('edit_std_code').value = code;
        document.getElementById('edit_std_version').value = version;
        document.getElementById('edit_std_description').value = desc;
        document.getElementById('edit_std_is_active').checked = isActive;
        document.getElementById('modal-edit-standard').classList.remove('hidden');
    }

    function applyMasterStdsFilter() {
        const q = (document.getElementById('master-stds-search')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.master-std-row');
        let matched = 0;

        rows.forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            const ok = q === '' || hay.includes(q);
            row.classList.toggle('hidden', !ok);
            if (ok) matched++;
        });

        const emptyRow = document.getElementById('master-stds-empty-filter');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', !(rows.length > 0 && matched === 0));
        }

        window.BestQPaginator?.refresh('master-stds', true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        window.BestQPaginator?.register({
            id: 'master-stds',
            itemSelector: '.master-std-row',
            barId: 'master-stds-pagination',
            perPage: 10,
            itemLabel: 'standar ISO',
        });
    });
</script>
@endsection
