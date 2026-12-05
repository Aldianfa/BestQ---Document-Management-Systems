@extends('layouts.app', [
    'title' => 'Master Organisasi',
    'breadcrumbs' => ['Master Organisasi' => null]
])

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Master Organisasi & Institusi Klien</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola data institusi klien, perguruan tinggi, serta hierarki unit kerja yang mengimplementasikan ISO DMS.
            </p>
        </div>

        <div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-org').classList.remove('hidden')"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Organisasi Baru</span>
            </button>
        </div>
    </div>

    {{-- Metric Summary Cards --}}
    @php
        $totalOrgs = $organizations->count();
        $activeOrgs = $organizations->where('is_active', true)->count();
        $totalDepts = $organizations->sum(fn($o) => $o->departments->count());
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-blue-600 text-white rounded-3xl p-6 shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center justify-between text-blue-100 text-xs font-semibold uppercase tracking-wider">
                    <span>Institusi Terdaftar</span>
                    <span class="bg-white/20 text-white px-2 py-0.5 rounded-full text-2xs font-bold">Klien</span>
                </div>
                <div class="mt-4 text-4xl font-extrabold tracking-tight">
                    {{ $totalOrgs }} <span class="text-lg font-normal text-blue-200">Mitra</span>
                </div>
                <p class="text-xs text-blue-100 mt-1">Institusi pengguna sistem manajemen ISO</p>
            </div>
            <div class="mt-6 pt-4 border-t border-white/15 flex items-center justify-between text-xs text-blue-100 relative z-10">
                <span>Status Aktif</span>
                <span class="font-bold text-white">{{ $activeOrgs }} Aktif</span>
            </div>
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Unit / Departemen</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $totalDepts }}
                </div>
                <p class="text-xs text-slate-500 mt-1">Fakultas, program studi, unit pelaksana, biro</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Rata-rata per Mitra</span>
                <span class="font-bold text-slate-800">{{ $totalOrgs > 0 ? round($totalDepts / $totalOrgs, 1) : 0 }} Unit</span>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Kepatuhan Lisensi</span>
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    100%
                </div>
                <p class="text-xs text-slate-500 mt-1">Multi-tenant isolasi data antar organisasi</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Keamanan Data</span>
                <span class="font-bold text-emerald-600">Terproteksi</span>
            </div>
        </div>
    </div>

    {{-- Organizations Table Card --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Daftar Organisasi</h2>
                <span class="bg-blue-50 text-blue-700 text-xs font-bold px-2.5 py-0.5 rounded-full border border-blue-100">
                    {{ $organizations->count() }} Terdaftar
                </span>
            </div>

            {{-- Search Input --}}
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" 
                       id="master-orgs-search"
                       oninput="applyMasterOrgsFilter()"
                       placeholder="Cari nama institusi atau kode..."
                       class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>
        </div>

        <div>
            <table class="w-full table-fixed text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3 px-4">Organisasi &amp; Kode</th>
                        <th class="py-3 px-3 w-28 text-center">Unit Kerja</th>
                        <th class="py-3 px-3 w-24 text-center">Status</th>
                        <th class="py-3 px-4 w-48 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($organizations as $idx => $org)
                        <tr class="master-org-row hover:bg-blue-50/30 transition-colors"
                            data-search="{{ strtolower($org->name . ' ' . $org->code) }}">
                            <td class="py-3.5 px-4 align-top">
                                <a href="{{ route('master.organizations.show', $org->id) }}" class="group flex items-start gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs border border-blue-100 shrink-0 mt-0.5">
                                        {{ strtoupper(substr($org->code, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-slate-900 group-hover:text-blue-600 transition text-xs sm:text-sm break-words leading-snug">
                                            {{ $org->name }}
                                        </div>
                                        <span class="inline-block mt-1 bg-slate-100 text-slate-700 font-mono font-semibold px-1.5 py-0.5 rounded-md text-[11px] border border-slate-200">
                                            {{ $org->code }}
                                        </span>
                                    </div>
                                </a>
                            </td>
                            <td class="py-3.5 px-3 text-center align-top">
                                <span class="inline-flex items-center px-2 py-0.5 bg-blue-50 text-blue-700 font-semibold rounded-md text-xs border border-blue-100 whitespace-nowrap">
                                    {{ $org->departments->count() }} Unit
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center align-top">
                                @if($org->is_active)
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
                                    <a href="{{ route('master.organizations.show', $org->id) }}" 
                                       class="inline-flex items-center gap-1 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold px-2.5 py-1 rounded-lg text-xs transition border border-blue-200/60 whitespace-nowrap">
                                        <span>Kelola Unit</span>
                                    </a>
                                    <button type="button" 
                                            onclick="openEditOrgModal({{ $org->id }}, '{{ addslashes($org->name) }}', '{{ addslashes($org->code) }}', {{ $org->is_active ? 'true' : 'false' }})"
                                            class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                        <span>Edit</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center text-slate-400 text-sm">
                                <span class="font-semibold text-slate-600">Belum ada organisasi yang terdaftar.</span>
                            </td>
                        </tr>
                        <tr id="master-orgs-empty-filter" class="hidden">
                            <td colspan="4" class="py-10 px-6 text-center text-slate-400 text-xs">
                                Tidak ada organisasi yang cocok dengan kata pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div id="master-orgs-pagination" class="hidden px-6 py-3.5 border-t border-slate-100 bg-slate-50/40"></div>
    </div>
</div>

{{-- MODAL: Create Organization --}}
<div id="modal-create-org" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tambah Organisasi Baru</h3>
                    <p class="text-xs text-slate-500">Daftarkan institusi atau perguruan tinggi mitra</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-org').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form action="{{ route('master.organizations.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Organisasi / Institusi <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" required placeholder="Contoh: Universitas Sains dan Teknologi"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Kode Singkatan <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="code" required placeholder="Contoh: UNS-TEK"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                <p class="text-xs text-slate-400 mt-1">Kode unik untuk identifikasi institusi.</p>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-create-org').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition flex items-center gap-1.5">
                    <span>Simpan Organisasi</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Edit Organization --}}
<div id="modal-edit-org" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ubah Data Organisasi</h3>
                    <p class="text-xs text-slate-500">Perbarui identitas dan status aktif</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-edit-org').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-edit-org" action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Organisasi <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="edit-org-name" name="name" required
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Kode Singkatan <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="edit-org-code" name="code" required
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="edit-org-active" name="is_active" value="1"
                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                <label for="edit-org-active" class="text-sm font-medium text-slate-800">
                    Status Organisasi Aktif
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-edit-org').classList.add('hidden')"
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
    function openEditOrgModal(id, name, code, isActive) {
        document.getElementById('form-edit-org').action = '/master/organizations/' + id;
        document.getElementById('edit-org-name').value = name;
        document.getElementById('edit-org-code').value = code;
        document.getElementById('edit-org-active').checked = isActive;
        document.getElementById('modal-edit-org').classList.remove('hidden');
    }

    function applyMasterOrgsFilter() {
        const q = (document.getElementById('master-orgs-search')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.master-org-row');
        let matched = 0;

        rows.forEach(row => {
            const hay = row.getAttribute('data-search') || '';
            const ok = q === '' || hay.includes(q);
            row.classList.toggle('hidden', !ok);
            if (ok) matched++;
        });

        const emptyRow = document.getElementById('master-orgs-empty-filter');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', !(rows.length > 0 && matched === 0));
        }

        window.BestQPaginator?.refresh('master-orgs', true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        window.BestQPaginator?.register({
            id: 'master-orgs',
            itemSelector: '.master-org-row',
            barId: 'master-orgs-pagination',
            perPage: 10,
            itemLabel: 'organisasi',
        });
    });
</script>
@endsection
