@extends('layouts.app', ['title' => 'Masuk ke Sistem'])

@section('content')
<div class="max-w-md mx-auto my-6 sm:my-10">
    {{-- Card Container --}}
    <div class="bg-white border border-slate-200/80 rounded-3xl shadow-sm p-7 sm:p-9">
        {{-- Header --}}
        <div class="mb-7 text-center">
            <div class="w-14 h-14 rounded-2xl bg-blue-600 text-white font-extrabold text-xl mx-auto flex items-center justify-center shadow-sm mb-4">
                BQ
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Masuk ke Sistem ISO DMS</h1>
            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                Dokumentasi & Sistem Manajemen ISO Terstandarisasi Google Drive
            </p>
        </div>

        {{-- Login Form --}}
        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wide text-slate-700 mb-1.5">
                    Alamat Email <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                        </svg>
                    </div>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="{{ old('email') }}" 
                           required 
                           autofocus 
                           placeholder="nama@institusi.ac.id"
                           class="w-full pl-10 pr-3.5 py-2.5 border border-slate-300 rounded-xl bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wide text-slate-700 mb-1.5">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required 
                           placeholder="••••••••"
                           class="w-full pl-10 pr-3.5 py-2.5 border border-slate-300 rounded-xl bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                </div>
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                    <span class="text-xs text-slate-600 font-medium">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <div class="pt-2">
                <button type="submit" 
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-xl shadow-xs hover:shadow text-sm cursor-pointer transition flex items-center justify-center gap-2">
                    <span>Masuk ke Akun</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Development Quick Login Helper for Testing Roles --}}
    @if(isset($testUsers) && $testUsers->isNotEmpty())
        <div class="mt-6 bg-white border border-slate-200/80 rounded-3xl p-6 shadow-xs">
            <div class="flex items-center gap-2 mb-2 pb-2.5 border-b border-slate-100">
                <div class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-800">
                    Akses Cepat Pengujian Peran
                </div>
            </div>
            <p class="text-xs text-slate-500 mb-3.5">
                Klik salah satu akun di bawah untuk langsung beralih hak akses:
            </p>
            <div class="space-y-2">
                @foreach($testUsers as $testUser)
                    <form method="POST" action="{{ route('quick-login', $testUser->id) }}">
                        @csrf
                        <button type="submit" 
                                class="w-full text-left bg-white hover:bg-blue-50/50 hover:border-blue-300 border border-slate-200/90 p-3 rounded-2xl text-xs transition cursor-pointer flex items-center justify-between gap-3 group shadow-2xs">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl font-bold text-xs flex items-center justify-center shrink-0 border transition-colors {{ $testUser->isConsultantAdmin() ? 'bg-amber-50 text-amber-700 border-amber-200/80 group-hover:bg-amber-600 group-hover:text-white' : ($testUser->isOrganizationAdmin() ? 'bg-indigo-50 text-indigo-700 border-indigo-200/80 group-hover:bg-indigo-600 group-hover:text-white' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80 group-hover:bg-emerald-600 group-hover:text-white') }}">
                                    {{ strtoupper(substr($testUser->name, 0, 2)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 group-hover:text-blue-700 transition truncate text-xs">
                                        {{ $testUser->name }}
                                    </div>
                                    <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-semibold tracking-wide border {{ $testUser->isConsultantAdmin() ? 'bg-amber-50 text-amber-800 border-amber-200/70' : ($testUser->isOrganizationAdmin() ? 'bg-indigo-50 text-indigo-800 border-indigo-200/70' : 'bg-emerald-50 text-emerald-800 border-emerald-200/70') }}">
                                            {{ $testUser->role->label() }}
                                        </span>
                                        <span class="text-slate-300">•</span>
                                        <span class="text-[11px] text-slate-400 font-mono truncate">
                                            {{ $testUser->email }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="w-7 h-7 rounded-lg bg-slate-50 group-hover:bg-blue-100/70 text-slate-400 group-hover:text-blue-600 flex items-center justify-center shrink-0 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
