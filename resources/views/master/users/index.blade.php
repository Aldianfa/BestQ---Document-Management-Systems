@extends('layouts.app', [
    'title' => 'Master Pengguna',
    'breadcrumbs' => ['Master Pengguna' => null]
])

@section('content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Akun Pengguna & Hak Akses</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola hak akses pengguna: Consultant Admin, Organization Admin, atau Department PIC.
            </p>
        </div>

        <div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-user').classList.remove('hidden')"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-xl shadow-xs hover:shadow transition text-sm flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>Tambah Pengguna Baru</span>
            </button>
        </div>
    </div>

    {{-- Metric Summary Cards --}}
    @php
        $totalUsers = $users->count();
        $consultantAdmins = $users->filter(fn($u) => $u->isConsultantAdmin())->count();
        $orgAdmins = $users->filter(fn($u) => $u->isOrganizationAdmin())->count();
        $deptPics = $users->filter(fn($u) => $u->isDepartmentPic())->count();
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-blue-600 text-white rounded-3xl p-6 shadow-sm flex flex-col justify-between relative overflow-hidden">
            <div class="relative z-10">
                <div class="flex items-center justify-between text-blue-100 text-xs font-semibold uppercase tracking-wider">
                    <span>Total Pengguna</span>
                    <span class="bg-white/20 text-white px-2 py-0.5 rounded-full text-2xs font-bold">Akun</span>
                </div>
                <div class="mt-4 text-4xl font-extrabold tracking-tight">
                    {{ $totalUsers }} <span class="text-lg font-normal text-blue-200">User</span>
                </div>
                <p class="text-xs text-blue-100 mt-1">Semua pengguna terdaftar</p>
            </div>
            <div class="mt-6 pt-4 border-t border-white/15 flex items-center justify-between text-xs text-blue-100 relative z-10">
                <span>Status Kredensial</span>
                <span class="font-bold text-white">Terverifikasi</span>
            </div>
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-white/10 rounded-full blur-xl pointer-events-none"></div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Consultant Admin</span>
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $consultantAdmins }}
                </div>
                <p class="text-xs text-slate-500 mt-1">Hak akses superadmin lintas mitra</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Otoritas</span>
                <span class="font-bold text-slate-800">Penuh (Global)</span>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Organization Admin</span>
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $orgAdmins }}
                </div>
                <p class="text-xs text-slate-500 mt-1">Asesor internal & pimpinan institusi</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Otoritas</span>
                <span class="font-bold text-slate-800">Institusi</span>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Department PIC</span>
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                </div>
                <div class="mt-4 text-3xl font-extrabold text-slate-900 tracking-tight">
                    {{ $deptPics }}
                </div>
                <p class="text-xs text-slate-500 mt-1">Penanggung jawab berkas unit</p>
            </div>
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Otoritas</span>
                <span class="font-bold text-slate-800">Unit Kerja</span>
            </div>
        </div>
    </div>

    {{-- Users Table Card --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-xs overflow-hidden" x-data="{ searchQuery: '', roleFilter: 'all' }">
        <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-bold text-slate-900 tracking-tight">Daftar Akun Pengguna</h2>
                <span class="bg-blue-50 text-blue-700 text-xs font-bold px-2.5 py-0.5 rounded-full border border-blue-100">
                    {{ $users->count() }} Pengguna
                </span>
            </div>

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
                           placeholder="Cari nama atau email..."
                           class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>

                {{-- Role Filter Pills --}}
                <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button type="button" 
                            @click="roleFilter = 'all'"
                            :class="roleFilter === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                        Semua
                    </button>
                    <button type="button" 
                            @click="roleFilter = 'consultant_admin'"
                            :class="roleFilter === 'consultant_admin' ? 'bg-white text-amber-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                        Consultant
                    </button>
                    <button type="button" 
                            @click="roleFilter = 'organization_admin'"
                            :class="roleFilter === 'organization_admin' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                        Org Admin
                    </button>
                    <button type="button" 
                            @click="roleFilter = 'department_pic'"
                            :class="roleFilter === 'department_pic' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                            class="px-2.5 py-1.5 rounded-lg transition cursor-pointer">
                        Dept PIC
                    </button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3.5 px-6 w-14 text-center">No</th>
                        <th class="py-3.5 px-6">Nama Pengguna</th>
                        <th class="py-3.5 px-6">Email Akun</th>
                        <th class="py-3.5 px-6 w-48 text-center">Peran (Role)</th>
                        <th class="py-3.5 px-6">Institusi & Unit</th>
                        <th class="py-3.5 px-6 w-44 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $idx => $user)
                        <tr class="hover:bg-blue-50/30 transition-colors"
                            x-show="(roleFilter === 'all' || roleFilter === '{{ $user->role->value }}') && 
                                    (searchQuery === '' || '{{ strtolower(addslashes($user->name . ' ' . $user->email . ' ' . ($user->organization?->name ?? ''))) }}'.includes(searchQuery.toLowerCase()))">
                            <td class="py-4 px-6 text-center font-medium text-slate-400 text-xs">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-2xl bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center shrink-0 border border-blue-100">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div class="font-bold text-slate-900">
                                        {{ $user->name }}
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-600 font-mono">
                                {{ $user->email }}
                            </td>
                            <td class="py-4 px-6 text-center whitespace-nowrap">
                                @if($user->isConsultantAdmin())
                                    <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 border border-amber-200/70 font-semibold px-2.5 py-1 rounded-lg text-xs whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Consultant Admin</span>
                                    </span>
                                @elseif($user->isOrganizationAdmin())
                                    <span class="inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-800 border border-indigo-200/70 font-semibold px-2.5 py-1 rounded-lg text-xs whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                        <span>Organization Admin</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-semibold px-2.5 py-1 rounded-lg text-xs whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Department PIC</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-xs">
                                @if($user->organization)
                                    <div class="font-bold text-slate-800">{{ $user->organization->name }}</div>
                                @else
                                    <span class="text-slate-400 italic">Konsultan Independen (Lintas Institusi)</span>
                                @endif

                                @if($user->department)
                                    <div class="text-slate-500 mt-0.5 flex items-center gap-1">
                                        <span>Unit:</span>
                                        <span class="font-medium text-slate-700">{{ $user->department->name }}</span>
                                        <span class="text-slate-400 font-mono">({{ $user->department->code }})</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <button type="button" 
                                            onclick="openEditUserModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->email) }}', '{{ $user->role->value }}', '{{ $user->organization_id }}', '{{ $user->department_id }}')"
                                            class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1.5 rounded-xl text-xs font-medium cursor-pointer shadow-2xs transition">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        <span>Edit</span>
                                    </button>

                                    @if(Auth::id() !== $user->id)
                                        <form method="POST" action="{{ route('master.users.destroy', $user->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?')">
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
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-6 text-center text-slate-400 text-sm">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <span class="font-semibold text-slate-600">Belum ada akun pengguna yang terdaftar.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL: Create User --}}
<div id="modal-create-user" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tambah Akun Pengguna Baru</h3>
                    <p class="text-xs text-slate-500">Daftarkan kredensial login dan atur peran sistem</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-create-user').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form method="POST" action="{{ route('master.users.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="create_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Lengkap & Gelar <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="create_name" 
                       name="name" 
                       required 
                       placeholder="Contoh: Dra. Siti Rahmah, M.Si."
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="create_email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Alamat Email <span class="text-rose-500">*</span>
                </label>
                <input type="email" 
                       id="create_email" 
                       name="email" 
                       required 
                       placeholder="nama@institusi.ac.id"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="create_password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                <input type="password" 
                       id="create_password" 
                       name="password" 
                       required 
                       placeholder="Minimal 6 karakter"
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="create_role" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Peran Pengguna (Role) <span class="text-rose-500">*</span>
                </label>
                <select id="create_role" 
                        name="role" 
                        required 
                        class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    <option value="consultant_admin">Consultant Admin (Akses Penuh Seluruh Proyek & Master Data)</option>
                    <option value="organization_admin">Organization Admin (Pengelola Organisasi / Asesor Internal)</option>
                    <option value="department_pic">Department PIC (Pengelola Berkas Departemen Tertentu)</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="create_org_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Organisasi Asal
                    </label>
                    <select id="create_org_id" 
                            name="organization_id" 
                            onchange="updateDeptDropdown('create')"
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                        <option value="">-- Kosongkan (Konsultan) --</option>
                        @foreach($organizations as $org)
                            <option value="{{ $org->id }}" data-depts='@json($org->departments)'>
                                {{ $org->name }} ({{ $org->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="create_dept_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Departemen / Unit PIC
                    </label>
                    <select id="create_dept_id" 
                            name="department_id" 
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                        <option value="">-- Pilih Departemen --</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-create-user').classList.add('hidden')"
                        class="bg-white hover:bg-slate-50 text-slate-700 font-semibold px-4 py-2.5 rounded-xl border border-slate-300 text-sm cursor-pointer transition">
                    Batal
                </button>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-xl shadow-xs text-sm cursor-pointer transition">
                    Simpan Akun
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Edit User --}}
<div id="modal-edit-user" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5 animate-in fade-in duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Perbarui Akun Pengguna</h3>
                    <p class="text-xs text-slate-500">Ubah identitas, peran, atau unit penugasan</p>
                </div>
            </div>
            <button type="button" 
                    onclick="document.getElementById('modal-edit-user').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                ✕
            </button>
        </div>

        <form id="form-edit-user" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Nama Lengkap & Gelar <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="edit_name" 
                       name="name" 
                       required 
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="edit_email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Alamat Email <span class="text-rose-500">*</span>
                </label>
                <input type="email" 
                       id="edit_email" 
                       name="email" 
                       required 
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="edit_password" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Kata Sandi Baru (Kosongkan jika tidak diubah)
                </label>
                <input type="password" 
                       id="edit_password" 
                       name="password" 
                       placeholder="Minimal 6 karakter..."
                       class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            </div>

            <div>
                <label for="edit_role" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                    Peran Pengguna (Role) <span class="text-rose-500">*</span>
                </label>
                <select id="edit_role" 
                        name="role" 
                        required 
                        class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    <option value="consultant_admin">Consultant Admin</option>
                    <option value="organization_admin">Organization Admin</option>
                    <option value="department_pic">Department PIC</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit_org_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Organisasi Asal
                    </label>
                    <select id="edit_org_id" 
                            name="organization_id" 
                            onchange="updateDeptDropdown('edit')"
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                        <option value="">-- Kosongkan (Konsultan) --</option>
                        @foreach($organizations as $org)
                            <option value="{{ $org->id }}" data-depts='@json($org->departments)'>
                                {{ $org->name }} ({{ $org->code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="edit_dept_id" class="block text-xs font-semibold text-slate-700 uppercase tracking-wide mb-1.5">
                        Departemen / Unit PIC
                    </label>
                    <select id="edit_dept_id" 
                            name="department_id" 
                            class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                        <option value="">-- Pilih Departemen --</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" 
                        onclick="document.getElementById('modal-edit-user').classList.add('hidden')"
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
    function updateDeptDropdown(context, targetDeptId = null) {
        const orgSelect = document.getElementById(context + '_org_id');
        const deptSelect = document.getElementById(context + '_dept_id');
        const selectedOption = orgSelect.options[orgSelect.selectedIndex];

        deptSelect.innerHTML = '<option value="">-- Pilih Departemen --</option>';

        if (selectedOption && selectedOption.dataset.depts) {
            try {
                const depts = JSON.parse(selectedOption.dataset.depts);
                depts.forEach(dept => {
                    const opt = document.createElement('option');
                    opt.value = dept.id;
                    opt.textContent = dept.name + ' (' + dept.code + ')';
                    if (targetDeptId && targetDeptId == dept.id) {
                        opt.selected = true;
                    }
                    deptSelect.appendChild(opt);
                });
            } catch (e) {
                console.error(e);
            }
        }
    }

    function openEditUserModal(id, name, email, role, orgId, deptId) {
        document.getElementById('form-edit-user').action = '/master/users/' + id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_password').value = '';
        document.getElementById('edit_role').value = role;
        document.getElementById('edit_org_id').value = orgId || '';
        
        updateDeptDropdown('edit', deptId);
        
        document.getElementById('modal-edit-user').classList.remove('hidden');
    }
</script>
@endsection
