<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.tailwindcss.com"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    </head>
    <body class="font-sans antialiased">
    <div x-data="{ sidebarOpen: false }" class="flex h-screen overflow-hidden bg-white">

        <!-- Backdrop Overlay (Mobile Only) -->
        <div x-show="sidebarOpen" 
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false" 
             class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden"
             style="display: none;"></div>

        <!-- Sidebar -->
        <div :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" 
             class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/60 flex flex-col shrink-0 h-full transition-transform duration-300 -translate-x-full lg:translate-x-0 lg:static lg:h-full">
            <!-- Brand logo / title (Height h-16 matches Top Bar exactly!) -->
            <div class="h-16 px-6 border-b border-slate-150 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3">
                    <!-- Clean and Modern SIDI Logo Icon -->
                    <div class="w-9 h-9 rounded-xl bg-purple-600 flex items-center justify-center shadow-md shadow-purple-600/20 shrink-0">
                        <svg class="w-5.5 h-5.5 text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 3.5L20.5 18H3.5L12 3.5Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" fill="none"/>
                            <rect x="11.25" y="13.5" width="1.5" height="3" fill="currentColor" rx="0.5"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-black text-slate-800 tracking-wider uppercase leading-none">
                            SIDI
                        </h2>
                        <p class="text-[7px] text-slate-400 font-bold tracking-wider uppercase mt-1 leading-none">Sistem Informasi Disposisi Internal</p>
                    </div>
                </div>
                <!-- Close Sidebar Button (Mobile Only) -->
                <button @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                    <svg class="w-5.5 h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Sidebar Navigation Content -->
            <div class="flex-1 p-6 flex flex-col justify-between overflow-y-auto">
                <!-- Navigation List -->
                <ul class="space-y-1.5">
                    @if(auth()->user()->role == 'admin')
                        <li>
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"></path>
                                </svg>
                                Dashboard
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('user.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('user.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('user.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                </svg>
                                Manajemen User
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('bidang.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('bidang.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('bidang.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                                Manajemen Bidang
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('kode-arsip.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('kode-arsip.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('kode-arsip.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                                Kode Arsip
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('settings.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('settings.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                Pengaturan
                            </a>
                        </li>
                    @endif

                    @if(in_array(auth()->user()->role, ['arsiparis_umum', 'arsiparis_bidang', 'ajudan', 'pimpinan'], true))
                        <li>
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"></path>
                                </svg>
                                Dashboard
                            </a>
                        </li>
                    @endif

                    @php
                        $suratMasukBadge = 0;
                        $disposisiBadge = 0;
                        $currentUser = auth()->user();
                        if ($currentUser->role === 'ajudan') {
                            $suratMasukBadge = \App\Models\SuratMasuk::where('status', 'menunggu_verifikasi_ajudan')->count()
                                + \App\Models\SuratMasuk::where('status', 'sudah_didisposisi')
                                    ->whereHas('disposisis', fn ($q) => $q->whereNull('parent_id')->whereNull('dikembalikan_ke_admin_at'))
                                    ->count();
                        } elseif ($currentUser->role === 'pimpinan') {
                            $suratMasukBadge = \App\Models\SuratMasuk::where('status', 'menunggu_disposisi')->count();
                        } elseif ($currentUser->role === 'arsiparis_umum') {
                            $suratMasukBadge = \App\Models\SuratMasuk::where('status', 'sudah_didisposisi')
                                ->whereNull('diteruskan_unit_at')
                                ->whereHas('disposisis', fn ($q) => $q->whereNull('parent_id')->whereNotNull('dikembalikan_ke_admin_at'))
                                ->count();
                        }

                        if ($currentUser->isKabid()) {
                            $disposisiBadge = \App\Models\DisposisiPenerima::where('status', 'menunggu_terima')
                                ->where(function ($q) use ($currentUser) {
                                    $q->where('user_id', $currentUser->id)
                                        ->orWhere(function ($qb) use ($currentUser) {
                                            $qb->where('bidang_id', $currentUser->bidang_id)
                                                ->whereNull('user_id')
                                                ->whereHas('disposisi.suratMasuk', fn ($qs) => $qs->whereNotNull('diteruskan_unit_at'));
                                        });
                                })->count();
                        } elseif ($currentUser->isKasi() || $currentUser->isStaff()) {
                            $disposisiBadge = \App\Models\DisposisiPenerima::where('user_id', $currentUser->id)
                                ->where('status', 'menunggu_terima')
                                ->count();
                        }

                        $suratKeluarBadge = match ($currentUser->role) {
                            'arsiparis_umum' => \App\Models\SuratKeluar::where('status', 'menunggu_penomoran')->count(),
                            'kabid' => \App\Models\SuratKeluar::where('status', 'menunggu_ttd_kabid')->where('bidang_id', $currentUser->bidang_id)->count(),
                            'ajudan' => \App\Models\SuratKeluar::where('status', 'menunggu_verifikasi_ajudan')->count(),
                            'pimpinan' => \App\Models\SuratKeluar::where('status', 'menunggu_ttd_pimpinan')->count(),
                            'arsiparis_bidang' => \App\Models\SuratKeluar::where('bidang_id', $currentUser->bidang_id)->whereIn('status', ['menunggu_upload_final', 'ditandatangani', 'revisi'])->count(),
                            default => 0,
                        };
                    @endphp
                    <li>
                        <a href="{{ route('surat-masuk.index') }}" class="flex items-center justify-between gap-2 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('surat-masuk.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('surat-masuk.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                </svg>
                                Surat Masuk
                            </span>
                            @if($suratMasukBadge > 0)
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-rose-500 text-white">
                                    {{ $suratMasukBadge }}
                                </span>
                            @endif
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('disposisi.index') }}" class="flex items-center justify-between gap-2 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('disposisi.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('disposisi.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                                </svg>
                                Disposisi
                            </span>
                            @if($disposisiBadge > 0)
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-500 text-white">
                                    {{ $disposisiBadge }}
                                </span>
                            @endif
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('surat-keluar.index') }}" class="flex items-center justify-between gap-2 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('surat-keluar.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('surat-keluar.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                                </svg>
                                Surat Keluar
                            </span>
                            @if($suratKeluarBadge > 0)
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-indigo-600 text-white">
                                    {{ $suratKeluarBadge }}
                                </span>
                            @endif
                        </a>
                    </li>

                    @if(in_array(auth()->user()->role, ['admin', 'arsiparis_umum', 'ajudan', 'pimpinan'], true))
                        <li>
                            <a href="{{ route('laporan.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('laporan.*') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('laporan.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                Laporan Agenda
                            </a>
                        </li>
                    @endif

                    @if(auth()->user()->role == 'kabid' || auth()->user()->role == 'kasi')
                        <li>
                            <a href="{{ route('kabid.dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('kabid.dashboard') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('kabid.dashboard') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"></path>
                                </svg>
                                {{ auth()->user()->role == 'kasi' ? 'Dashboard Kasi' : 'Dashboard Kabid' }}
                            </a>
                        </li>
                    @endif

                    @if(auth()->user()->role == 'staff')
                        <li>
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-[11px] font-bold transition-all duration-200 {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-600' : 'hover:bg-slate-50 hover:text-slate-800 text-slate-500' }}">
                                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4zM14 16a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2v-4z"></path>
                                </svg>
                                Dashboard Staff
                            </a>
                        </li>
                    @endif
                </ul>

                <!-- Logout -->
                <div class="border-t border-slate-100 pt-4 mt-auto">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full px-4 py-3 text-[11px] font-bold rounded-xl text-slate-500 hover:text-slate-805 hover:bg-slate-50 transition-all flex items-center gap-3">
                            <svg class="w-4 h-4 shrink-0 text-slate-450" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            Logout Akun
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Content Pane -->
        <div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-50/60">

            <!-- Sticky Header Navbar Wrapper (Unified / Flush with Sidebar) -->
            <div class="h-16 bg-white border-b border-slate-200/60 px-4 sm:px-6 flex items-center justify-between shrink-0">
                <!-- Left Side: Burger Menu Button & Institution Name Badge -->
                <div class="flex items-center gap-3">
                    <!-- Toggle Sidebar Button (Mobile Only) -->
                    <button @click="sidebarOpen = true" class="lg:hidden p-1.5 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-blue-50/50 text-blue-700 text-[10px] font-bold uppercase tracking-wider rounded-full border border-blue-100">
                        <span class="w-1.5 h-1.5 bg-blue-500 rounded-full"></span>
                        <span class="hidden md:inline">Dinas Kelautan dan Perikanan Prov. Sumatera Selatan</span>
                        <span class="md:hidden">DKP Prov. Sumsel</span>
                    </div>
                </div>

                <!-- Right Side: Alerts & User Profile Info -->
                <div class="flex items-center gap-5">
                    <!-- User Information Card -->
                    <div class="flex items-center gap-3">
                        <div class="text-right hidden sm:block">
                            <h4 class="text-xs font-bold text-slate-805 leading-tight">
                                {{ auth()->user()->name }}
                            </h4>
                            <p class="text-[9px] text-slate-450 uppercase tracking-wider font-semibold mt-0.5">
                                {{ auth()->user()->role_label }}@if(auth()->user()->bidang) — {{ auth()->user()->bidang->nama_bidang }}@endif
                            </p>
                        </div>
                        <div class="w-8 h-8 rounded-full overflow-hidden border border-slate-200/80 bg-slate-50 flex items-center justify-center">
                            <svg class="w-4.5 h-4.5 text-slate-400" fill="currentColor" viewBox="0 0 24 24">
                                <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Scrollable Content Container -->
            <div class="flex-1 overflow-y-auto p-6">
                @yield('content')
            </div>

        </div>

    </div>
</body>
</html>
