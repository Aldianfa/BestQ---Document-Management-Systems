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
                Kelola hak akses pengguna: Consultant Admin, Consultant, Organization Admin, atau Department PIC.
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
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-xs overflow-hidden">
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
                           id="master-users-search"
                           oninput="applyMasterUsersFilter()"
                           placeholder="Cari nama atau email..."
                           class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>

                {{-- Role Filter Pills --}}
                <div class="inline-flex items-center bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button type="button" 
                            data-role-filter="all"
                            onclick="setMasterUsersRoleFilter('all')"
                            class="master-user-role-btn px-2.5 py-1.5 rounded-lg transition cursor-pointer bg-white text-slate-900 shadow-2xs">
                        Semua
                    </button>
                    <button type="button" 
                            data-role-filter="consultant_admin"
                            onclick="setMasterUsersRoleFilter('consultant_admin')"
                            class="master-user-role-btn px-2.5 py-1.5 rounded-lg transition cursor-pointer text-slate-600 hover:text-slate-900">
                        Super Admin
                    </button>
                    <button type="button" 
                            data-role-filter="consultant"
                            onclick="setMasterUsersRoleFilter('consultant')"
                            class="master-user-role-btn px-2.5 py-1.5 rounded-lg transition cursor-pointer text-slate-600 hover:text-slate-900">
                        Consultant
                    </button>
                    <button type="button" 
                            data-role-filter="organization_admin"
                            onclick="setMasterUsersRoleFilter('organization_admin')"
                            class="master-user-role-btn px-2.5 py-1.5 rounded-lg transition cursor-pointer text-slate-600 hover:text-slate-900">
                        Org Admin
                    </button>
                    <button type="button" 
                            data-role-filter="department_pic"
                            onclick="setMasterUsersRoleFilter('department_pic')"
                            class="master-user-role-btn px-2.5 py-1.5 rounded-lg transition cursor-pointer text-slate-600 hover:text-slate-900">
                        Dept PIC
                    </button>
                </div>
            </div>
        </div>

        <div>
            <table class="w-full table-fixed text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                        <th class="py-3 px-4">Pengguna &amp; Email</th>
                        <th class="py-3 px-3 w-40 text-center">Peran</th>
                        <th class="py-3 px-4 w-56">Institusi &amp; Unit</th>
                        <th class="py-3 px-4 w-36 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $idx => $user)
                        <tr class="master-user-row hover:bg-blue-50/30 transition-colors"
                            data-role="{{ $user->role->value }}"
                            data-search="{{ strtolower($user->name . ' ' . $user->email . ' ' . ($user->organization?->name ?? '') . ' ' . ($user->department?->name ?? '')) }}">
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center shrink-0 border border-blue-100 mt-0.5">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-slate-900 text-xs sm:text-sm break-words leading-snug">
                                            {{ $user->name }}
                                        </div>
                                        <div class="text-xs text-slate-500 font-mono truncate mt-0.5" title="{{ $user->email }}">
                                            {{ $user->email }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-3 text-center align-top whitespace-nowrap">
                                @if($user->isConsultantAdmin())
                                    <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 border border-amber-200/70 font-semibold px-2 py-0.5 rounded-md text-xs whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Consultant Admin</span>
                                    </span>
                                @elseif($user->isConsultant())
                                    <span class="inline-flex items-center gap-1.5 bg-sky-50 text-sky-800 border border-sky-200/70 font-semibold px-2 py-0.5 rounded-md text-xs whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                        <span>Consultant</span>
                                    </span>
                                @elseif($user->isOrganizationAdmin())
                                    <span class="inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-800 border border-indigo-200/70 font-semibold px-2 py-0.5 rounded-md text-xs whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                        <span>Organization Admin</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-semibold px-2 py-0.5 rounded-md text-xs whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Department PIC</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs align-top">
                                @if($user->organization)
                                    <div class="font-bold text-slate-800 break-words leading-snug">{{ $user->organization->name }}</div>
                                @elseif($user->isConsultant())
                                    <span class="text-sky-700 font-medium">Konsultan Proyek ({{ $user->assignedProjects->count() }} proyek)</span>
                                @else
                                    <span class="text-slate-400 italic">Konsultan Admin (Lintas Institusi)</span>
                                @endif

                                @if($user->department)
                                    <div class="text-slate-500 mt-0.5 truncate" title="{{ $user->department->name }} ({{ $user->department->code }})">
                                        {{ $user->department->name }} <span class="font-mono text-slate-400">({{ $user->department->code }})</span>
                                    </div>
                                @endif

                                @if(($user->isOrganizationAdmin() || $user->isDepartmentPic()) && $user->assignedClientProjects->isNotEmpty())
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach($user->assignedClientProjects as $proj)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[10px] font-semibold">
                                                {{ $proj->project_name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right align-top">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button" 
                                            data-assigned-projects='@json($user->assignedClientProjects->pluck("id")->values())'
                                            onclick="openEditUserModal({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ addslashes($user->email) }}', '{{ $user->role->value }}', '{{ $user->organization_id }}', '{{ $user->department_id }}', this)"
                                            class="inline-flex items-center gap-1 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200/80 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                        <span>Edit</span>
                                    </button>

                                    @if(Auth::id() !== $user->id)
                                        <form method="POST" action="{{ route('master.users.destroy', $user->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="inline-flex items-center gap-1 bg-white hover:bg-rose-50 text-rose-600 hover:text-rose-700 border border-slate-200/80 hover:border-rose-200 px-2.5 py-1 rounded-lg text-xs font-medium cursor-pointer shadow-2xs transition">
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center text-slate-400 text-sm">
                                <span class="font-semibold text-slate-600">Belum ada akun pengguna yang terdaftar.</span>
                            </td>
                        </tr>
                        <tr id="master-users-empty-filter" class="hidden">
                            <td colspan="4" class="py-10 px-6 text-center text-slate-400 text-xs">
                                Tidak ada pengguna yang cocok dengan pencarian atau filter peran.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div id="master-users-pagination" class="hidden px-6 py-3.5 border-t border-slate-100 bg-slate-50/40"></div>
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
                        onchange="refreshProjectScopeBox('create')"
                        class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    <option value="consultant_admin">Consultant Admin (Super Admin & Master Data)</option>
                    <option value="consultant">Consultant (Konsultan ISO — Hanya Proyek Ditugaskan)</option>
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

            <div id="create_project_scope_box" class="hidden rounded-2xl border border-slate-200 bg-slate-50/80 p-3.5 space-y-2">
                <div class="text-xs font-semibold text-slate-700">Batasi Akses ke Proyek Tertentu (Opsional)</div>
                <p class="text-[11px] text-slate-500">Kosongkan agar bisa mengakses seluruh proyek organisasinya, atau centang proyek tertentu saja.</p>
                <div id="create_project_checkboxes" class="max-h-32 overflow-y-auto space-y-1.5 pt-1"></div>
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
            <input type="hidden" name="sync_project_ids" value="1">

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
                        onchange="refreshProjectScopeBox('edit')"
                        class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                    <option value="consultant_admin">Consultant Admin</option>
                    <option value="consultant">Consultant</option>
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

            <div id="edit_project_scope_box" class="hidden rounded-2xl border border-slate-200 bg-slate-50/80 p-3.5 space-y-2">
                <div class="text-xs font-semibold text-slate-700">Batasi Akses ke Proyek Tertentu (Opsional)</div>
                <p class="text-[11px] text-slate-500">Kosongkan agar bisa mengakses seluruh proyek organisasinya, atau centang proyek tertentu saja.</p>
                <div id="edit_project_checkboxes" class="max-h-32 overflow-y-auto space-y-1.5 pt-1"></div>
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
    const masterOrgProjects = @json($projects);

    function refreshProjectScopeBox(context, selectedProjectIds = []) {
        const roleEl = document.getElementById(context + '_role');
        const orgEl = document.getElementById(context + '_org_id');
        const boxEl = document.getElementById(context + '_project_scope_box');
        const listEl = document.getElementById(context + '_project_checkboxes');
        if (!roleEl || !orgEl || !boxEl || !listEl) return;

        const role = roleEl.value;
        const orgId = parseInt(orgEl.value || '0', 10);
        const isClientRole = role === 'organization_admin' || role === 'department_pic';

        if (!isClientRole || !orgId) {
            boxEl.classList.add('hidden');
            listEl.innerHTML = '';
            return;
        }

        const orgProjects = masterOrgProjects.filter(p => Number(p.organization_id) === orgId);
        boxEl.classList.remove('hidden');

        if (orgProjects.length === 0) {
            listEl.innerHTML = '<div class="text-[11px] text-slate-400 italic">Organisasi ini belum memiliki proyek ISO.</div>';
            return;
        }

        const selectedSet = new Set((selectedProjectIds || []).map(Number));
        listEl.innerHTML = orgProjects.map(p => {
            const checked = selectedSet.has(Number(p.id)) ? 'checked' : '';
            return `<label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input type="checkbox" name="project_ids[]" value="${p.id}" ${checked} class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>${p.project_name}</span>
            </label>`;
        }).join('');
    }

    function updateDeptDropdown(context, targetDeptId = null, selectedProjectIds = []) {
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

        refreshProjectScopeBox(context, selectedProjectIds);
    }

    function openEditUserModal(id, name, email, role, orgId, deptId, btnEl = null) {
        document.getElementById('form-edit-user').action = '/master/users/' + id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_email').value = email;
        document.getElementById('edit_password').value = '';
        document.getElementById('edit_role').value = role;
        document.getElementById('edit_org_id').value = orgId || '';

        let assignedProjectIds = [];
        if (btnEl && btnEl.dataset.assignedProjects) {
            try {
                assignedProjectIds = JSON.parse(btnEl.dataset.assignedProjects) || [];
            } catch (e) {
                assignedProjectIds = [];
            }
        }

        updateDeptDropdown('edit', deptId, assignedProjectIds);
        
        document.getElementById('modal-edit-user').classList.remove('hidden');
    }

    let currentMasterUserRole = 'all';

    function setMasterUsersRoleFilter(role) {
        currentMasterUserRole = role;
        document.querySelectorAll('.master-user-role-btn').forEach(btn => {
            const active = btn.getAttribute('data-role-filter') === role;
            btn.className = active
                ? 'master-user-role-btn px-2.5 py-1.5 rounded-lg transition cursor-pointer bg-white text-slate-900 shadow-2xs'
                : 'master-user-role-btn px-2.5 py-1.5 rounded-lg transition cursor-pointer text-slate-600 hover:text-slate-900';
        });
        applyMasterUsersFilter();
    }

    function applyMasterUsersFilter() {
        const q = (document.getElementById('master-users-search')?.value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.master-user-row');
        let matched = 0;

        rows.forEach(row => {
            const role = row.getAttribute('data-role') || '';
            const hay = row.getAttribute('data-search') || '';
            const ok = (currentMasterUserRole === 'all' || role === currentMasterUserRole) && (q === '' || hay.includes(q));
            row.classList.toggle('hidden', !ok);
            if (ok) matched++;
        });

        const emptyRow = document.getElementById('master-users-empty-filter');
        if (emptyRow) {
            emptyRow.classList.toggle('hidden', !(rows.length > 0 && matched === 0));
        }

        window.BestQPaginator?.refresh('master-users', true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        window.BestQPaginator?.register({
            id: 'master-users',
            itemSelector: '.master-user-row',
            barId: 'master-users-pagination',
            perPage: 10,
            itemLabel: 'pengguna',
        });
    });
</script>
@endsection
