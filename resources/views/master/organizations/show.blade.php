@extends('layouts.app', [
    'title' => 'Departemen - ' . $organization->name,
    'breadcrumbs' => [
        'Master Organisasi' => route('master.organizations.index'),
        $organization->name => null
    ]
])

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="inline-block bg-slate-100 text-slate-700 font-mono font-semibold px-2.5 py-0.5 rounded-lg text-xs border border-slate-200">
                    {{ $organization->code }}
                </span>
                @if($organization->is_active)
                    <span class="inline-flex items-center gap-1.5 px-3 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Organisasi Aktif</span>
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                        <span>Nonaktif</span>
                    </span>
                @endif
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $organization->name }}</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola unit kerja, fakultas, program studi, atau biro yang menjadi penanggung jawab berkas ISO DMS.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('master.organizations.index') }}" 
               class="bg-white hover:bg-slate-50 text-slate-700 font-semibold py-2.5 px-4 rounded-xl border border-slate-300 shadow-2xs text-sm transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali</span>
            </a>
            <button type="button" 
                    onclick="document.getElementById('modal-create-dept').classList.remove('hidden')"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Departemen Baru</span>
            </button>
        </div>
    </div>

    {{-- Metric Summary Cards --}}
    @php
        $totalDepts = $organization->departments->count();
        $activeDepts = $organization->departments->where('is_active', true)->count();
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-blue-600 text-white rounded-3xl p-6 shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center justify-between text-blue-100 text-xs font-semibold uppercase tracking-wider">
                    <span>Total Unit Kerja</span>
                    <span class="bg-white/20 text-white px-2 py-0.5 rounded-full text-2xs font-bold">{{ $organization->code }}</span>
                </div>
                <div class="mt-4 text-4xl font-extrabold tracking-tight">
                    {{ $totalDepts }} <span class="text-lg font-normal text-blue-200">Unit</span>
                </div>
                <p class="text-xs text-blue-100 mt-1">Departemen penanggung jawab dokumen ISO</p>
            </div>
            <div class="mt-6 pt-4 border-t border-white/15 flex items-center justify-between text-xs text-blue-100 relative z-10">
                <span>Unit Aktif</span>
                <span class="font-bold text-white">{{ $activeDepts }} Unit</span>
            </div>
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Tingkat Keaktifan</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $totalDepts > 0 ? round(($activeDepts / $totalDepts) * 100) : 100 }}%
                </div>
                <p class="text-xs text-slate-500 mt-1">Persentase unit yang beroperasi aktif</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Status Operasional</span>
                <span class="font-bold text-emerald-600">Optimal</span>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pemetaan Folder Standar</span>
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    Otomatis
                </div>
                <p class="text-xs text-slate-500 mt-1">Folder wajib langsung dibuatkan untuk tiap unit</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Sinkronisasi Google Drive</span>
                <span class="font-bold text-slate-800">Aktif</span>
            </div>
        </div>
    </div>

    {{-- Departments Table Card --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-xs overflow-hidden" x-data="{ searchQuery: '' }">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Daftar Departemen / Unit Kerja</h2>
                <span class="bg-blue-50 text-blue-700 text-xs font-bold px-2.5 py-0.5 rounded-full border border-blue-100">
                    {{ $organization->departments->count() }} Unit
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
                       x-model="searchQuery"
                       placeholder="Cari nama departemen atau kode..."
                       class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3.5 px-6 w-14 text-center">No</th>
                        <th class="py-3.5 px-6">Nama Departemen / Unit</th>
                        <th class="py-3.5 px-6 w-36 text-center">Kode</th>
                        <th class="py-3.5 px-6 w-36 text-center">Status</th>
                        <th class="py-3.5 px-6 w-44 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($organization->departments as $idx => $dept)
                        <tr class="hover:bg-blue-50/30 transition-colors"
                            x-show="searchQuery === '' || '{{ strtolower(addslashes($dept->name . ' ' . $dept->code)) }}'.includes(searchQuery.toLowerCase())">
                            <td class="py-4 px-6 text-center font-medium text-slate-400 text-xs">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-4 px-6 font-bold text-slate-900">
                                {{ $dept->name }}
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="inline-block bg-slate-100 text-slate-700 font-mono font-semibold px-2.5 py-1 rounded-lg text-xs border border-slate-200">
                                    {{ $dept->code }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                @if($dept->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" 
                                            onclick="openEditDeptModal({{ $dept->id }}, '{{ addslashes($dept->name) }}', '{{ addslashes($dept->code) }}', {{ $dept->is_active ? 'true' : 'false' }})"
                                            class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1.5 rounded-xl text-xs font-medium cursor-pointer shadow-2xs transition">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>Edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('master.departments.destroy', $dept->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus departemen ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="inline-flex items-center gap-1 bg-white hover:bg-rose-50 text-rose-600 hover:text-rose-700 border border-slate-200/80 hover:border-rose-200 px-2.5 py-1.5 rounded-xl text-xs font-medium cursor-pointer shadow-2xs transition">
                                            <svg class="w-3.5 h-3.5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-6 text-center text-slate-400 text-sm">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <span class="font-semibold text-slate-600">Belum ada departemen yang ditambahkan ke organisasi ini.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL: Create Department --}}
<div id="modal-create-dept" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tambah Departemen Baru</h3>
                    <p class="text-xs text-slate-500">Unit kerja baru di {{ $organization->name }}</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-dept').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('master.departments.store', $organization->id) }}" class="space-y-4">
            @csrf

            <div>
                <label for="dept_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Departemen / Unit <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="dept_name" 
                       name="name" 
                       required 
                       placeholder="Contoh: Lembaga Penjaminan Mutu Internal"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="dept_code" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Kode Singkatan <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="dept_code" 
                       name="code" 
                       required 
                       placeholder="Contoh: LPMI"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="dept_is_active" name="is_active" value="1" checked
                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                <label for="dept_is_active" class="text-sm font-medium text-slate-800">
                    Status Departemen Aktif
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-create-dept').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Departemen
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Edit Department --}}
<div id="modal-edit-dept" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ubah Data Departemen</h3>
                    <p class="text-xs text-slate-500">Perbarui informasi unit kerja</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-edit-dept').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-edit-dept" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_dept_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Departemen / Unit <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="edit_dept_name" 
                       name="name" 
                       required 
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="edit_dept_code" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Kode Singkatan <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="edit_dept_code" 
                       name="code" 
                       required 
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input type="checkbox" id="edit_dept_is_active" name="is_active" value="1"
                       class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                <label for="edit_dept_is_active" class="text-sm font-medium text-slate-800">
                    Status Departemen Aktif
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-edit-dept').classList.add('hidden')"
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
    function openEditDeptModal(id, name, code, isActive) {
        document.getElementById('form-edit-dept').action = '/master/departments/' + id;
        document.getElementById('edit_dept_name').value = name;
        document.getElementById('edit_dept_code').value = code;
        document.getElementById('edit_dept_is_active').checked = isActive;
        document.getElementById('modal-edit-dept').classList.remove('hidden');
    }
</script>
@endsection
