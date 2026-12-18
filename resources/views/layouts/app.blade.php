<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Sistem Manajemen Dokumen ISO' }} - BestQ ISO DMS</title>
    <link rel="icon" type="image/png" href="{{ asset('images/bestq-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="bg-[#f0f3f8] text-slate-800 font-sans antialiased h-full text-sm selection:bg-blue-100 selection:text-blue-900">

    @guest
        {{-- Simple Clean Guest Layout --}}
        <div class="min-h-screen flex flex-col justify-between bg-[#f0f3f8] p-4 sm:p-6">
            <header
                class="max-w-7xl w-full mx-auto bg-white rounded-2xl py-3.5 px-6 shadow-sm border border-slate-200/70 flex items-center justify-between">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/bestq-logo.png') }}" alt="BestQ DMS"
                        class="h-9 w-auto object-contain shrink-0">
                    <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>
                    <span class="hidden sm:inline text-xs font-medium text-slate-400">ISO Document &amp; Google Drive
                        Management</span>
                </div>
            </header>

            <main class="flex-1 max-w-7xl w-full mx-auto py-8 flex items-center justify-center">
                @yield('content')
            </main>

            <footer
                class="max-w-7xl w-full mx-auto text-xs text-slate-400 text-center py-2 flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-4">
                <span>&copy; {{ date('Y') }} BestQ Document Management System. Berkas tersimpan mandiri di Google
                    Drive.</span>
                <span class="hidden sm:inline text-slate-300">•</span>
                <div class="flex items-center gap-3">
                    <a href="{{ route('legal.privacy') }}" class="hover:text-slate-600 transition">Privacy Policy</a>
                    <a href="{{ route('legal.terms') }}" class="hover:text-slate-600 transition">Terms of Service</a>
                </div>
            </footer>
        </div>
    @else
        {{-- Authenticated Modern Layout (Clean White Floating Sidebar & Topbar) --}}
        <div class="flex h-screen overflow-hidden bg-[#f0f3f8] p-2 sm:p-3 gap-3">

            {{-- Mobile Backdrop --}}
            <div id="sidebar-backdrop" onclick="toggleSidebar(false)"
                class="fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-xs hidden lg:hidden transition-opacity"></div>

            {{-- Clean Light Sidebar --}}
            <aside id="main-sidebar"
                class="fixed inset-y-0 left-0 z-50 w-64 bg-white border border-slate-200/80 rounded-2xl flex flex-col shrink-0 transform -translate-x-full lg:translate-x-0 lg:static transition-all duration-200 ease-in-out shadow-sm lg:shadow-xs overflow-hidden">

                {{-- Brand Logo --}}
                <div class="h-18 flex items-center justify-between px-4 border-b border-slate-100 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center min-w-0 group">
                        <img src="{{ asset('images/bestq-logo.png') }}" alt="BestQ DMS"
                            class="h-9 w-auto object-contain shrink-0">
                    </a>

                    {{-- Close button for mobile --}}
                    <button type="button" onclick="toggleSidebar(false)"
                        class="lg:hidden text-slate-400 hover:text-slate-700 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Sidebar Nav Items --}}
                <nav class="flex-1 overflow-y-auto p-3 space-y-6">
                    {{-- Main Menu --}}
                    <div>
                        <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Menu Utama
                        </div>
                        <div class="space-y-1">
                            @if(Auth::user()->isAnyConsultant() || Auth::user()->isOrganizationAdmin())
                                <a href="{{ route('my-tasks.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('my-tasks.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('my-tasks.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                        </svg>
                                    </div>
                                    <span>Tugas Saya</span>
                                </a>

                                <a href="{{ route('projects.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('projects.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('projects.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                        </svg>
                                    </div>
                                    <span>Daftar Proyek ISO</span>
                                </a>

                                <a href="{{ route('readiness.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('readiness.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('readiness.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                        </svg>
                                    </div>
                                    <span>Rekap Kesiapan Unit</span>
                                </a>

                                <a href="{{ route('activity-logs.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('activity-logs.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('activity-logs.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <span>Log Aktivitas & Audit</span>
                                </a>
                            @endif

                            @if(Auth::user()->isDepartmentPic())
                                <a href="{{ route('my-tasks.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('my-tasks.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('my-tasks.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                        </svg>
                                    </div>
                                    <span>Tugas Saya</span>
                                </a>

                                <a href="{{ route('my-folders.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('my-folders.*') || request()->routeIs('department-folders.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('my-folders.*') || request()->routeIs('department-folders.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h4l2 2h4a2 2 0 012 2v1M5 19h14a2 2 0 002-2v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <span>Folder Penugasan Saya</span>
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Master Data Management (Consultant Admin) --}}
                    @if(Auth::user()->isConsultantAdmin())
                        <div>
                            <div class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                Master Data (Konsultan)
                            </div>
                            <div class="space-y-1">
                                <a href="{{ route('master.organizations.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('master.organizations.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('master.organizations.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                    </div>
                                    <span>Organisasi & Unit</span>
                                </a>

                                <a href="{{ route('master.iso-standards.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('master.iso-standards.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('master.iso-standards.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                    </div>
                                    <span>Standar ISO & Template</span>
                                </a>

                                <a href="{{ route('master.users.index') }}"
                                    class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('master.users.*') ? 'bg-blue-50 text-blue-600 font-bold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                                    <div
                                        class="w-7 h-7 rounded-lg flex items-center justify-center {{ request()->routeIs('master.users.*') ? 'bg-blue-600 text-white shadow-2xs' : 'text-slate-500' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                    </div>
                                    <span>Pengguna & Hak Akses</span>
                                </a>
                            </div>
                        </div>
                    @endif
                </nav>

                {{-- Sidebar Footer --}}
                <div class="p-3 border-t border-slate-100 shrink-0">
                    <div class="flex items-center justify-between p-2 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div
                                class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0 aspect-square">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold text-slate-900 truncate">{{ Auth::user()->name }}</div>
                                <div class="text-[10px] text-slate-400 truncate">{{ Auth::user()->role->label() }}</div>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="inline ml-1">
                            @csrf
                            <button type="submit" title="Keluar dari Sistem"
                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            {{-- Main Area Container --}}
            <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">

                {{-- Floating Top Navbar (Clean White Pill Style matching the reference) --}}
                <header
                    class="bg-white border border-slate-200/80 rounded-2xl h-16 flex items-center justify-between px-4 sm:px-6 shrink-0 z-30 shadow-xs mb-3">
                    <div class="flex items-center gap-3 min-w-0 mr-3">
                        {{-- Toggle Button --}}
                        <button type="button" id="sidebar-toggle-btn" onclick="toggleSidebar()"
                            class="p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer border border-slate-200/60 shrink-0"
                            title="Buka / Tutup Sidebar">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        {{-- Breadcrumbs / Page Context Navigation --}}
                        <nav class="flex items-center min-w-0">
                            @if(isset($breadcrumbs) && is_array($breadcrumbs) && count($breadcrumbs) > 0)
                                @php
                                    $crumbKeys = array_keys($breadcrumbs);
                                    $crumbCount = count($breadcrumbs);
                                    $lastLabel = $crumbKeys[$crumbCount - 1];
                                    $lastUrl = $breadcrumbs[$lastLabel];

                                    // Immediate parent (if more than 1 item)
                                    $parentLabel = $crumbCount > 1 ? $crumbKeys[$crumbCount - 2] : null;
                                    $parentUrl = $parentLabel ? $breadcrumbs[$parentLabel] : null;
                                @endphp

                                <div class="flex items-center gap-2 text-xs font-semibold min-w-0">
                                    @if($crumbCount === 1)
                                        {{-- Root Page Title --}}
                                        <span class="text-sm font-bold text-slate-900 truncate">
                                            {{ $lastLabel }}
                                        </span>
                                    @else
                                        {{-- Child Page: Immediate Parent Link + Current Page --}}
                                        @if($parentUrl)
                                            <a href="{{ $parentUrl }}"
                                                class="inline-flex items-center gap-1 text-slate-500 hover:text-blue-600 transition shrink-0 max-w-[150px] truncate"
                                                title="{{ $parentLabel }}">
                                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M15 19l-7-7 7-7" />
                                                </svg>
                                                <span class="truncate">{{ $parentLabel }}</span>
                                            </a>
                                        @else
                                            <span class="text-slate-500 truncate max-w-[130px]"
                                                title="{{ $parentLabel }}">{{ $parentLabel }}</span>
                                        @endif

                                        <span class="text-slate-300 shrink-0">/</span>

                                        <span class="text-slate-900 font-bold truncate max-w-[200px] sm:max-w-[320px]"
                                            title="{{ $lastLabel }}">
                                            {{ $lastLabel }}
                                        </span>
                                    @endif
                                </div>
                            @else
                                {{-- Default Page Title or Beranda --}}
                                <span class="text-sm font-bold text-slate-900">
                                    {{ $title ?? 'Beranda' }}
                                </span>
                            @endif
                        </nav>
                    </div>

                    {{-- Right Topbar Actions & User Chip --}}
                    <div class="flex items-center gap-3 shrink-0">
                        @if(Auth::user()->organization)
                            <div
                                class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100/90 border border-slate-200/80 text-xs font-semibold text-slate-700 shrink-0">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                <span class="truncate max-w-[140px]">{{ Auth::user()->organization->name }}</span>
                                @if(Auth::user()->department)
                                    <span class="text-slate-400">•</span>
                                    <span class="text-blue-700 truncate max-w-[120px]">{{ Auth::user()->department->name }}</span>
                                @endif
                            </div>
                        @endif

                        {{-- In-App Notification Bell Dropdown --}}
                        @php
                            $unreadNotifCount = Auth::user()->unreadNotifications()->count();
                            $recentNotifs = Auth::user()->notifications()->latest()->limit(6)->get();
                        @endphp
                        <div class="relative shrink-0" id="notif-dropdown-wrapper">
                            <button type="button" onclick="toggleNotifDropdown(event)" id="btn-notif-bell"
                                title="Notifikasi"
                                class="relative p-2 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 border border-slate-200/70 transition cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                @if($unreadNotifCount > 0)
                                    <span
                                        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center shadow-xs">
                                        {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                                    </span>
                                @endif
                            </button>

                            <div id="notif-dropdown-menu"
                                class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden z-50">
                                <div
                                    class="px-4 py-3 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-slate-900">Notifikasi</span>
                                        @if($unreadNotifCount > 0)
                                            <span
                                                class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-blue-100 text-blue-800">{{ $unreadNotifCount }}
                                                Baru</span>
                                        @endif
                                    </div>

                                    @if($unreadNotifCount > 0)
                                        <form method="POST" action="{{ route('notifications.read-all') }}">
                                            @csrf
                                            <button type="submit"
                                                class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 cursor-pointer">
                                                Tandai semua dibaca
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                    @forelse($recentNotifs as $notif)
                                        @php
                                            $nData = $notif->data;
                                            $isUnread = $notif->read_at === null;
                                        @endphp
                                        <a href="{{ route('notifications.open', $notif->id) }}"
                                            class="block px-4 py-3 hover:bg-slate-50 transition {{ $isUnread ? 'bg-blue-50/40' : '' }}">
                                            <div class="flex items-start gap-2.5">
                                                <span
                                                    class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $isUnread ? 'bg-blue-600' : 'bg-slate-200' }}"></span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-xs font-semibold text-slate-900 leading-snug line-clamp-2">
                                                        {{ $nData['title'] ?? 'Notifikasi Sistem' }}
                                                    </div>
                                                    @if(!empty($nData['message']))
                                                        <div class="text-[11px] text-slate-500 mt-0.5 line-clamp-2 leading-relaxed">
                                                            {{ $nData['message'] }}
                                                        </div>
                                                    @endif
                                                    <div class="text-[10px] text-slate-400 mt-1">
                                                        {{ $notif->created_at->diffForHumans() }}
                                                    </div>
                                                </div>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="px-4 py-8 text-center text-xs text-slate-400">
                                            Belum ada notifikasi.
                                        </div>
                                    @endforelse
                                </div>

                                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 text-center">
                                    <a href="{{ route('notifications.index') }}"
                                        class="text-xs font-semibold text-blue-600 hover:text-blue-700">
                                        Lihat Semua Notifikasi
                                    </a>
                                </div>
                            </div>
                        </div>

                        {{-- User Profile Avatar Chip --}}
                        <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200 shrink-0">
                            <div
                                class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0 aspect-square shadow-2xs">
                                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                            </div>
                            <div class="hidden sm:flex flex-col text-left min-w-0 max-w-[180px]">
                                <span class="text-xs font-bold text-slate-900 truncate leading-snug"
                                    title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</span>
                                <span
                                    class="text-[11px] font-medium text-slate-400 truncate leading-tight">{{ Auth::user()->role->label() }}</span>
                            </div>
                        </div>
                    </div>
                </header>

                {{-- Main Scrollable Workspace --}}
                <main class="flex-1 overflow-y-auto px-1 sm:px-2 pb-6">
                    {{-- Alert Messages --}}
                    <div class="w-full">
                        @if(session('status'))
                            <div
                                class="mb-4 bg-emerald-50 border border-emerald-200/80 p-4 rounded-2xl text-emerald-900 shadow-2xs flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="font-bold text-sm text-emerald-950">Berhasil:</span>
                                        <span class="text-sm text-emerald-800">{{ session('status') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if(session('error'))
                            <div
                                class="mb-4 bg-rose-50 border border-rose-200/80 p-4 rounded-2xl text-rose-900 shadow-2xs flex items-center gap-3">
                                <div
                                    class="w-8 h-8 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                                <div>
                                    <span class="font-bold text-sm text-rose-950">Peringatan:</span>
                                    <span class="text-sm text-rose-800">{{ session('error') }}</span>
                                </div>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="mb-4 bg-rose-50 border border-rose-200/80 p-4 rounded-2xl text-rose-900 shadow-2xs">
                                <div class="font-bold text-sm text-rose-950 mb-1 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Terdapat kesalahan input:</span>
                                </div>
                                <ul class="list-disc list-inside text-xs text-rose-800 space-y-0.5 ml-6">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- Page Content Injection --}}
                        @yield('content')
                    </div>

                    {{-- Clean Workspace Footer --}}
                    <footer
                        class="pt-8 pb-4 text-xs text-slate-400 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-200/60 mt-8">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-slate-600">BestQ ISO DMS</span>
                            <span>&copy; {{ date('Y') }}</span>
                            <span>•</span>
                            <span>Manajemen Struktur Folder & Tautan Google Drive</span>
                        </div>
                        <div>
                            Berkas fisik tersimpan mandiri di akun Google Drive organisasi mitra.
                        </div>
                    </footer>
                </main>
            </div>
        </div>

        {{-- Sidebar Toggle Script --}}
        <script>
            function toggleSidebar(forceState = null) {
                const sidebar = document.getElementById('main-sidebar');
                const backdrop = document.getElementById('sidebar-backdrop');
                const isMobile = window.innerWidth < 1024;

                if (isMobile) {
                    const isHidden = sidebar.classList.contains('-translate-x-full');
                    const shouldOpen = forceState !== null ? forceState : isHidden;

                    if (shouldOpen) {
                        sidebar.classList.remove('-translate-x-full');
                        backdrop.classList.remove('hidden');
                    } else {
                        sidebar.classList.add('-translate-x-full');
                        backdrop.classList.add('hidden');
                    }
                } else {
                    const isCollapsed = sidebar.classList.contains('lg:hidden');
                    const shouldCollapse = forceState !== null ? !forceState : !isCollapsed;

                    if (shouldCollapse) {
                        sidebar.classList.add('lg:hidden');
                        localStorage.setItem('bestq_sidebar_collapsed', 'true');
                    } else {
                        sidebar.classList.remove('lg:hidden');
                        localStorage.setItem('bestq_sidebar_collapsed', 'false');
                    }
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                if (window.innerWidth >= 1024) {
                    const savedState = localStorage.getItem('bestq_sidebar_collapsed');
                    if (savedState === 'true') {
                        document.getElementById('main-sidebar').classList.add('lg:hidden');
                    }
                }
            });

            function toggleNotifDropdown(event) {
                event.stopPropagation();
                const menu = document.getElementById('notif-dropdown-menu');
                if (menu) {
                    menu.classList.toggle('hidden');
                }
            }

            document.addEventListener('click', (event) => {
                const wrapper = document.getElementById('notif-dropdown-wrapper');
                const menu = document.getElementById('notif-dropdown-menu');
                if (wrapper && menu && !wrapper.contains(event.target)) {
                    menu.classList.add('hidden');
                }
            });
        </script>
    @endguest

</body>

</html>