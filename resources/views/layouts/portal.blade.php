@php
    $user = auth()->user()?->loadMissing(['role', 'department']);
    $isStaff = $user?->isStaff() ?? false;
    $isSupervisor = $user?->isSupervisor() ?? false;
    $unreadCount = $user ? $user->unreadAppNotifications()->count() : 0;
    $dropdownNotifications = $user ? $user->appNotifications()->orderByDesc('created_at')->limit(5)->get() : collect();
    $incomingOpenCount = $isStaff ? \App\Models\Ticket::query()->where('status', \App\Models\Ticket::STATUS_OPEN)->count() : 0;
    $pendingUsersCount = $isStaff ? \App\Models\User::query()->where('account_status', \App\Models\User::STATUS_PENDING)->count() : 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Talas Bogor</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pemkab-bogor.png') }}">
    @vite(['resources/css/app.css'])
    <script src="{{ asset('js/portal.js') }}" defer></script>
</head>
<body class="min-h-screen bg-[#f6f5f0] text-[#10231b] antialiased selection:bg-[#1b4332] selection:text-white">
    <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-[#081710]/60 backdrop-blur-xs lg:hidden"></div>

    <!-- Institutional Bogor Forest Sidebar (Selaras dengan Tema TALAS BOGOR) -->
    <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-[#1b4332]/40 bg-[#0b2017] text-white transition-transform duration-200 lg:translate-x-0">
        <!-- Brand Lockup -->
        <a href="{{ route('beranda') }}" class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-4 group">
            <img src="{{ asset('images/logo-pemkab-bogor.png') }}"
                 alt="Logo Pemkab Bogor"
                 width="34"
                 height="38"
                 class="h-9 w-auto shrink-0 object-contain">
            <div class="min-w-0">
                <p class="font-display truncate text-sm font-bold tracking-tight text-white group-hover:text-[#d49b35] transition">TALAS BOGOR</p>
                <p class="truncate text-[11px] text-[#a3b8ad]">Portal Layanan &amp; Tiket</p>
            </div>
        </a>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
            @if ($isStaff)
                @php
                    $isTicketSectionActive = request()->routeIs('staff.tickets.*') || request()->routeIs('staff.assignments.*');
                    $isWebsiteSectionActive = request()->routeIs('staff.websites.*');
                    $isWebsiteMenuOpen = $isWebsiteSectionActive || request()->routeIs('staff.dashboard');
                    $websiteSubmenus = [
                        ['slug' => 'kabupaten', 'label' => 'Website Kabupaten'],
                        ['slug' => 'dinas', 'label' => 'Website Dinas'],
                        ['slug' => 'kecamatan', 'label' => 'Website Kecamatan'],
                        ['slug' => 'kelurahan', 'label' => 'Website Kelurahan'],
                        ['slug' => 'desa', 'label' => 'Website Desa'],
                        ['slug' => 'lainnya', 'label' => 'Website Lainnya'],
                    ];
                @endphp

                <x-nav-item :href="route('staff.dashboard')" :active="request()->routeIs('staff.dashboard')" label="Ringkasan Dashboard">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>
                </x-nav-item>

                <p class="px-3 pt-3 pb-1 text-[10.5px] font-bold uppercase tracking-wider text-[#d49b35]/80">Menu Utama</p>

                {{-- 1. Data Tiket Layanan --}}
                <div>
                    <div class="talas-transition group flex items-center justify-between rounded-lg {{ $isTicketSectionActive ? 'bg-[#1b4332] text-white font-bold shadow-xs ring-1 ring-white/20 border-l-2 border-[#d49b35]' : 'font-medium text-[#d6ded7] hover:bg-white/10 hover:text-white' }}">
                        <a href="{{ route('staff.tickets.index') }}" class="flex flex-1 items-center gap-2.5 min-w-0 px-3 py-2 text-[13px]">
                            <span class="shrink-0 transition-colors {{ $isTicketSectionActive ? 'text-[#d49b35]' : 'text-[#a3b8ad] group-hover:text-white' }}">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 0 1 0 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 0 1 0-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" /></svg>
                            </span>
                            <span class="truncate">Data Tiket Layanan</span>
                        </a>
                        @if ($incomingOpenCount > 0)
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[10px] font-bold tabular-nums {{ $isTicketSectionActive ? 'bg-[#d49b35] text-[#0b2017]' : 'bg-[#1b4332] text-white ring-1 ring-white/20' }}">
                                {{ $incomingOpenCount > 99 ? '99+' : $incomingOpenCount }}
                            </span>
                        @endif
                        <button type="button"
                                data-sidebar-submenu="submenu-tiket"
                                aria-expanded="{{ $isTicketSectionActive ? 'true' : 'false' }}"
                                aria-label="Buka submenu Data Tiket Layanan"
                                class="mr-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[#a3b8ad] hover:bg-white/10 hover:text-white cursor-pointer">
                            <svg data-submenu-chevron class="h-3.5 w-3.5 transition-transform duration-150 {{ $isTicketSectionActive ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </button>
                    </div>
                    <div id="submenu-tiket" class="{{ $isTicketSectionActive ? '' : 'hidden' }} mt-1 ml-4 space-y-0.5 border-l border-white/15 pl-2.5">
                        <a href="{{ route('staff.tickets.incoming') }}" class="flex items-center justify-between rounded-md px-2.5 py-1.5 text-xs {{ request()->routeIs('staff.tickets.incoming') ? 'bg-white/10 font-bold text-[#d49b35]' : 'text-[#c7d7cd] hover:bg-white/5 hover:text-white' }}">
                            <span>Permohonan Masuk</span>
                            @if ($incomingOpenCount > 0)
                                <span class="rounded-full bg-[#d49b35]/20 px-1.5 py-0.2 text-[10px] font-bold text-[#f2c66d] tabular-nums">{{ $incomingOpenCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('staff.tickets.index') }}" class="block rounded-md px-2.5 py-1.5 text-xs {{ request()->routeIs('staff.tickets.index') || request()->routeIs('staff.tickets.show') ? 'bg-white/10 font-bold text-[#d49b35]' : 'text-[#c7d7cd] hover:bg-white/5 hover:text-white' }}">
                            Semua E-Tiket
                        </a>
                        <a href="{{ route('staff.tickets.my') }}" class="block rounded-md px-2.5 py-1.5 text-xs {{ request()->routeIs('staff.tickets.my') ? 'bg-white/10 font-bold text-[#d49b35]' : 'text-[#c7d7cd] hover:bg-white/5 hover:text-white' }}">
                            Tugas Bidang Saya
                        </a>
                        <a href="{{ route('staff.assignments.index') }}" class="block rounded-md px-2.5 py-1.5 text-xs {{ request()->routeIs('staff.assignments.*') ? 'bg-white/10 font-bold text-[#d49b35]' : 'text-[#c7d7cd] hover:bg-white/5 hover:text-white' }}">
                            Penugasan Teknisi
                        </a>
                        <a href="{{ route('staff.tickets.offtask') }}" class="block rounded-md px-2.5 py-1.5 text-xs {{ request()->routeIs('staff.tickets.offtask') ? 'bg-white/10 font-bold text-[#d49b35]' : 'text-[#c7d7cd] hover:bg-white/5 hover:text-white' }}">
                            Riwayat Layanan (DB)
                        </a>
                    </div>
                </div>

                {{-- 2. Data Aplikasi --}}
                <x-nav-item :href="route('staff.aplikasi.index')" :active="request()->routeIs('staff.aplikasi.*')" label="Data Aplikasi">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" /></svg>
                </x-nav-item>

                {{-- 3. Data Website Instansi (Query Database + 6 Sub Menu) --}}
                <div>
                    <div class="talas-transition group flex items-center justify-between rounded-lg {{ $isWebsiteSectionActive ? 'bg-[#1b4332] text-white font-bold shadow-xs ring-1 ring-white/20 border-l-2 border-[#d49b35]' : 'font-medium text-[#d6ded7] hover:bg-white/10 hover:text-white' }}">
                        <a href="{{ route('staff.websites.index') }}" class="flex flex-1 items-center gap-2.5 min-w-0 px-3 py-2 text-[13px]">
                            <span class="shrink-0 transition-colors {{ $isWebsiteSectionActive ? 'text-[#d49b35]' : 'text-[#a3b8ad] group-hover:text-white' }}">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" /></svg>
                            </span>
                            <span class="truncate">Data Website Instansi</span>
                        </a>
                        <button type="button"
                                data-sidebar-submenu="submenu-website"
                                aria-expanded="{{ $isWebsiteMenuOpen ? 'true' : 'false' }}"
                                aria-label="Buka submenu Data Website Instansi"
                                class="mr-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[#a3b8ad] hover:bg-white/10 hover:text-white cursor-pointer">
                            <svg data-submenu-chevron class="h-3.5 w-3.5 transition-transform duration-150 {{ $isWebsiteMenuOpen ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </button>
                    </div>
                    <div id="submenu-website" class="{{ $isWebsiteMenuOpen ? '' : 'hidden' }} mt-1 ml-4 space-y-0.5 border-l border-white/15 pl-2.5">
                        @foreach ($websiteSubmenus as $sub)
                            @php($isSubActive = request()->routeIs('staff.websites.category') && request()->route('kategori') === $sub['slug'])
                            <a href="{{ route('staff.websites.category', $sub['slug']) }}"
                               class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs {{ $isSubActive ? 'bg-white/10 font-bold text-[#d49b35]' : 'text-[#c7d7cd] hover:bg-white/5 hover:text-white' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $isSubActive ? 'bg-[#d49b35]' : 'bg-white/30' }}" aria-hidden="true"></span>
                                <span class="truncate">{{ $sub['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                {{-- 4. Data Email Bogorkab --}}
                <x-nav-item :href="route('staff.emails.index')" :active="request()->routeIs('staff.emails.*')" label="Data Email Bogorkab">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                </x-nav-item>

                <p class="px-3 pt-4 pb-1 text-[10.5px] font-bold uppercase tracking-wider text-[#d49b35]/80">Administrasi &amp; Laporan</p>
                <x-nav-item :href="route('staff.categories.index')" :active="request()->routeIs('staff.categories.*')" label="Katalog Layanan">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" /></svg>
                </x-nav-item>
                <x-nav-item :href="route('staff.employees.index')" :active="request()->routeIs('staff.employees.*')" label="Akun Instansi & Admin" :badge="$pendingUsersCount">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Z" /></svg>
                </x-nav-item>
                <x-nav-item :href="route('staff.reports.index')" :active="request()->routeIs('staff.reports.*')" label="Laporan & Ekspor">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" /></svg>
                </x-nav-item>
                @if ($isSupervisor)
                    <x-nav-item :href="route('staff.settings.index')" :active="request()->routeIs('staff.settings.*')" label="Pengaturan SLA & FAQ">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 0 1 1.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.559.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.894.149c-.424.07-.764.383-.929.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 0 1-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 0 1-.12-1.45l.527-.737c.25-.35.272-.806.108-1.204-.165-.397-.506-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 0 1 .12-1.45l.773-.773a1.125 1.125 0 0 1 1.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                    </x-nav-item>
                @endif
                <p class="px-3 pt-4 pb-1 text-[10.5px] font-bold uppercase tracking-wider text-[#d49b35]/80">Akun</p>
                <x-nav-item :href="route('staff.notifications.index')" :active="request()->routeIs('staff.notifications.*')" label="Notifikasi" :badge="$unreadCount">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                </x-nav-item>
                <x-nav-item :href="route('staff.profile.show')" :active="request()->routeIs('staff.profile.*')" label="Profil Admin">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                </x-nav-item>
            @else
                <p class="px-3 pb-1 text-[10.5px] font-bold uppercase tracking-wider text-[#d49b35]/80">Menu Utama</p>
                <x-nav-item :href="route('pegawai.dashboard')" :active="request()->routeIs('pegawai.dashboard')" label="Beranda">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" /></svg>
                </x-nav-item>
                @if ($user?->department?->instansi_type === 'SKPD' && $user?->department?->legacy_instansi_id)
                    <x-nav-item :href="route('pegawai.aplikasi.index')" :active="request()->routeIs('pegawai.aplikasi.*')" label="Data Aplikasi">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" /></svg>
                    </x-nav-item>
                    <x-nav-item :href="route('pegawai.emails.index')" :active="request()->routeIs('pegawai.emails.*')" label="Data Email">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                    </x-nav-item>
                @endif
                <x-nav-item :href="route('pegawai.tickets.create')" :active="request()->routeIs('pegawai.tickets.create')" label="Ajukan Layanan Baru">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                </x-nav-item>
                <x-nav-item :href="route('pegawai.tickets.index')" :active="request()->routeIs('pegawai.tickets.index') || request()->routeIs('pegawai.tickets.show')" label="Daftar Pengajuan Saya">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" /></svg>
                </x-nav-item>

                <p class="px-3 pt-4 pb-1 text-[10.5px] font-bold uppercase tracking-wider text-[#d49b35]/80">Bantuan &amp; Akun</p>
                <x-nav-item :href="route('pegawai.faq.index')" :active="request()->routeIs('pegawai.faq.*')" label="Syarat & Panduan">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" /></svg>
                </x-nav-item>
                <x-nav-item :href="route('pegawai.notifications.index')" :active="request()->routeIs('pegawai.notifications.*')" label="Pemberitahuan" :badge="$unreadCount">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                </x-nav-item>
                <x-nav-item :href="route('pegawai.profile.show')" :active="request()->routeIs('pegawai.profile.*')" label="Profil Saya">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                </x-nav-item>
            @endif
        </nav>

        <!-- Bottom User Card & Logout -->
        <div class="border-t border-white/10 bg-[#081710] p-3.5 space-y-2.5">
            <div class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#1b4332] text-xs font-bold text-white ring-1 ring-white/20">
                    {{ $user?->initials() }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-xs font-bold text-white">{{ $user?->name }}</p>
                    <p class="truncate text-[10.5px] text-[#a3b8ad]">{{ $user?->department?->name ?? 'Pemkab Bogor' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route($isStaff ? 'staff.logout' : 'pegawai.logout') }}">
                @csrf
                <button type="submit" class="talas-transition flex w-full items-center justify-center gap-2 rounded-lg border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-bold text-[#d6ded7] hover:bg-white/20 hover:text-white cursor-pointer">
                    <svg class="h-3.5 w-3.5 text-[#d49b35]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    <span>Keluar Sesi</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace Column -->
    <div class="flex min-h-screen flex-col lg:pl-64">
        <!-- Elevated Top Header -->
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-[#d6ded7] bg-white/95 backdrop-blur-sm px-4 sm:px-6 shadow-[0_1px_2px_rgba(16,35,27,0.04)]">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" data-sidebar-toggle class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-[#3f5249] hover:bg-[#edf2ed] lg:hidden cursor-pointer" aria-label="Buka menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <div class="min-w-0">
                    <h1 class="font-display truncate text-sm font-bold text-[#10231b] sm:text-base">@yield('header', 'Dashboard')</h1>
                    @hasSection('subheader')
                        <p class="hidden truncate text-xs text-[#3f5249] sm:block">@yield('subheader')</p>
                    @else
                        <p class="hidden truncate text-[11px] font-medium text-[#3f5249] sm:block">{{ now()->translatedFormat('l, d F Y') }} &middot; {{ $isStaff ? 'Diskominfo Kabupaten Bogor' : ($user?->department?->name ?? 'Operator Instansi') }}</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <a href="{{ route('beranda') }}" class="hidden md:inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed] hover:text-[#10231b] transition">
                    <span>Beranda TALAS</span>
                </a>

                @if ($isStaff && $incomingOpenCount > 0)
                    <a href="{{ route('staff.tickets.incoming') }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-lg border border-[#b45309]/30 bg-[#fbf4e4] px-3 py-1.5 text-xs font-bold text-[#784f14] hover:bg-[#f6e8c8] transition">
                        <span class="h-2 w-2 rounded-full bg-[#926018]"></span>
                        <span class="tabular-nums">{{ $incomingOpenCount }} Permohonan Baru</span>
                    </a>
                @endif

                <!-- Notification Popover -->
                <div class="relative">
                    <button type="button" data-dropdown-toggle="notif-dropdown" class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-[#3f5249] transition hover:bg-[#edf2ed] hover:text-[#10231b] cursor-pointer" aria-label="Notifikasi">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        @if ($unreadCount > 0)
                            <span class="absolute -top-1 -right-1 flex h-4.5 min-w-4.5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white ring-2 ring-white tabular-nums">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>

                    <div id="notif-dropdown" data-dropdown-menu class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-xl border border-[#d6ded7] bg-white shadow-xl overflow-hidden z-50">
                        <div class="flex items-center justify-between border-b border-[#e5ebe6] bg-[#f8faf8] px-4 py-3">
                            <span class="text-xs font-bold text-[#10231b]">Notifikasi Terbaru ({{ $unreadCount }})</span>
                            @if ($unreadCount > 0)
                                <form method="POST" action="{{ route($isStaff ? 'staff.notifications.read-all' : 'pegawai.notifications.read-all') }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold text-[#1b4332] hover:underline cursor-pointer">Tandai dibaca</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-72 divide-y divide-[#e5ebe6] overflow-y-auto">
                            @forelse ($dropdownNotifications as $notif)
                                <form method="POST" action="{{ route($isStaff ? 'staff.notifications.read' : 'pegawai.notifications.read', $notif) }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-start gap-2.5 px-4 py-3 text-left transition hover:bg-[#f8faf8] {{ $notif->is_read ? 'opacity-65' : 'bg-[#edf2ed]/60' }} cursor-pointer">
                                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notif->is_read ? 'bg-[#cfd9d2]' : 'bg-[#1b4332]' }}"></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-bold text-[#10231b]">{{ $notif->title }}</p>
                                            <p class="mt-0.5 line-clamp-2 text-xs text-[#3f5249]">{{ $notif->message }}</p>
                                            <p class="mt-1 text-[11px] text-[#6b7d73]">{{ $notif->created_at?->diffForHumans() }}</p>
                                        </div>
                                    </button>
                                </form>
                            @empty
                                <p class="px-4 py-8 text-center text-xs text-[#3f5249]">Belum ada notifikasi baru.</p>
                            @endforelse
                        </div>
                        <a href="{{ route($isStaff ? 'staff.notifications.index' : 'pegawai.notifications.index') }}" class="block border-t border-[#e5ebe6] bg-[#f8faf8] px-4 py-2.5 text-center text-xs font-bold text-[#1b4332] hover:bg-[#edf2ed]">
                            Buka Pusat Notifikasi &rarr;
                        </a>
                    </div>
                </div>

                <!-- Compact Profile Pill -->
                <a href="{{ route($isStaff ? 'staff.profile.show' : 'pegawai.profile.show') }}" class="hidden md:inline-flex items-center gap-2 rounded-lg border border-[#d6ded7] bg-[#f8faf8] px-2.5 py-1.5 transition hover:border-[#1b4332] hover:bg-[#edf2ed]">
                    <span class="flex h-6 w-6 items-center justify-center rounded bg-[#1b4332] text-[10px] font-bold text-white">
                        {{ $user?->initials() }}
                    </span>
                    <span class="max-w-[140px] truncate text-xs font-bold text-[#10231b]">{{ $user?->name }}</span>
                </a>
            </div>
        </header>

        <!-- Main Workspace Content -->
        <main class="flex-1 p-4 sm:p-6 max-w-[1400px] w-full mx-auto">
            @if (session('success'))
                <div class="mb-5 flex items-center gap-2.5 rounded-xl border border-[#1b4332]/30 bg-[#edf2ed] px-4 py-3 text-xs font-semibold text-[#10231b]">
                    <svg class="h-4 w-4 shrink-0 text-[#1b4332]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-[#b45309]/40 bg-[#fffbeb] px-4 py-3 text-xs text-[#78350f]">
                    <p class="font-bold">Periksa kembali data yang diinput:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @if ($isStaff)
        {{-- Modal Reusable untuk Detail Record Database Admin --}}
        <div id="admin-record-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-[#081710]/70 p-4 backdrop-blur-[1px]">
            <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-[#d6ded7] border-t-4 border-t-[#1b4332] bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-[#e5ebe6] bg-[#f8faf8] px-6 py-4">
                    <div class="min-w-0">
                        <h3 data-admin-modal-title class="font-display truncate text-base font-bold text-[#10231b]">Detail Data</h3>
                        <p data-admin-modal-subtitle class="mt-0.5 truncate text-xs text-[#3f5249]"></p>
                    </div>
                    <button type="button" data-modal-close class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#d6ded7] bg-white text-base leading-none text-[#3f5249] hover:bg-[#edf2ed] hover:text-[#10231b] cursor-pointer" aria-label="Tutup">&times;</button>
                </div>
                <div class="flex-1 overflow-y-auto px-6 py-5">
                    <dl data-admin-modal-fields class="grid grid-cols-1 gap-3 sm:grid-cols-2"></dl>
                </div>
                <div class="flex items-center justify-end gap-2.5 border-t border-[#e5ebe6] bg-[#f8faf8] px-6 py-3.5">
                    <button type="button" data-modal-close class="rounded-lg border border-[#cfd9d2] bg-white px-4 py-2 text-xs font-semibold text-[#3f5249] hover:bg-[#edf2ed] cursor-pointer">Tutup</button>
                    <a data-admin-modal-link href="#" target="_blank" rel="noopener noreferrer" class="hidden items-center gap-1.5 rounded-lg bg-[#1b4332] px-4 py-2 text-xs font-bold text-white hover:bg-[#143325]">
                        <span>Buka Tautan</span>
                    </a>
                </div>
            </div>
        </div>
    @endif
</body>
</html>
