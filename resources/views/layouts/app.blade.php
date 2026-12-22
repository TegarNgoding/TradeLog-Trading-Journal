<!DOCTYPE html>
<html lang="id" class="{{ auth()->user()?->theme === 'light' ? '' : 'dark' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — TradeLog</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48' fill='none'%3E%3Cpath d='M24 3L42.2 13.5V34.5L24 45L5.8 34.5V13.5Z' fill='%231b1725' stroke='%2367b9b5' stroke-width='2.5'/%3E%3Cpath d='M14 30L22.5 24.4L27.5 20.8L34.2 15.6' stroke='%2367b9b5' stroke-width='2.6' stroke-linecap='round'/%3E%3Ccircle cx='34.2' cy='15.6' r='2.4' fill='%23dce1de'/%3E%3C/svg%3E">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{
        sidebarOpen: localStorage.getItem('tl_sidebar_open') !== 'false',
        mobileMenuOpen: false,
        toggleSidebar() {
            this.sidebarOpen = !this.sidebarOpen;
            localStorage.setItem('tl_sidebar_open', this.sidebarOpen);
        }
    }"
    x-on:theme-changed.window="document.documentElement.classList.toggle('dark', $event.detail.theme === 'dark')"
    x-on:livewire:navigated.window="mobileMenuOpen = false"
    class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 pb-20 lg:pb-0"
>
    <x-ui.toast />

    @php
        $navItems = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard'],
            ['label' => 'Jurnal Trade', 'route' => 'journal.index', 'pattern' => 'journal.*'],
            ['label' => 'Rekap & Laporan', 'route' => 'reports.index', 'pattern' => 'reports.*'],
            ['label' => 'Kalender PnL', 'route' => 'calendar.index', 'pattern' => 'calendar.*'],
            ['label' => 'Analitik Psikologi', 'route' => 'analytics.psychology', 'pattern' => 'analytics.*'],
            ['label' => 'Saldo (Deposit/WD)', 'route' => 'balance.index', 'pattern' => 'balance.*'],
            ['label' => 'Impor / Ekspor', 'route' => 'import-export.index', 'pattern' => 'import-export.*'],
            ['label' => 'Aturan Risiko', 'route' => 'risk.index', 'pattern' => 'risk.*'],
            ['label' => 'Jurnal Harian', 'route' => 'daily-journal.index', 'pattern' => 'daily-journal.*'],
            ['label' => 'Pengaturan', 'route' => 'settings.profile', 'pattern' => 'settings.*'],
        ];
    @endphp

    <div class="flex min-h-screen">
        {{-- Backdrop Drawer Mobile --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition.opacity
            @click="mobileMenuOpen = false"
            class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar Desktop (Collapsible) & Drawer Mobile --}}
        <aside
            :class="[
                sidebarOpen ? 'lg:translate-x-0' : 'lg:-translate-x-full',
                mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'
            ]"
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-[#dde3df] transition-transform duration-200 ease-in-out dark:border-slate-800/80 dark:bg-[#16131f]"
        >
            <div class="flex h-16 items-center justify-between gap-2 border-b border-slate-200 px-5 dark:border-slate-800">
                <a href="{{ route('dashboard') }}" wire:navigate class="group flex min-w-0 items-center gap-3">
                    <x-brand-logo class="h-9 w-9 transition-transform duration-200 group-hover:scale-105" />
                    <div class="min-w-0">
                        <span class="block text-base font-bold leading-tight tracking-tight text-slate-900 group-hover:text-indigo-600 dark:text-slate-100 dark:group-hover:text-indigo-400">TradeLog</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">Trading Journal</span>
                    </div>
                </a>

                {{-- Tombol Tutup di Mobile --}}
                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    aria-label="Tutup menu"
                    class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-200/70 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100 lg:hidden"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        wire:navigate
                        @click="mobileMenuOpen = false"
                        class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs($item['pattern']) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70' }}"
                    >
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-slate-200 p-4 dark:border-slate-800">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->timezone }} · {{ auth()->user()->base_currency }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-500/10 dark:text-rose-400">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Area --}}
        <div
            :class="sidebarOpen ? 'lg:pl-64' : 'lg:pl-0'"
            class="flex min-w-0 flex-1 flex-col transition-[padding] duration-200 ease-in-out"
        >
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-2 border-b border-slate-200 bg-white/85 px-4 backdrop-blur-md sm:px-6 dark:border-slate-800 dark:bg-slate-950/85">
                <div class="flex min-w-0 items-center gap-2.5">
                    {{-- Toggle Sidebar Desktop --}}
                    <button
                        type="button"
                        @click="toggleSidebar()"
                        :aria-expanded="sidebarOpen.toString()"
                        aria-label="Buka atau tutup sidebar"
                        title="Buka / tutup sidebar"
                        class="hidden lg:inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-800/70 dark:hover:text-slate-100"
                    >
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M9 4v16"/>
                        </svg>
                    </button>

                    {{-- Toggle Drawer Mobile --}}
                    <button
                        type="button"
                        @click="mobileMenuOpen = true"
                        aria-label="Buka menu navigasi"
                        class="inline-flex lg:hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <path d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>

                    {{-- Logo ke Dashboard saat Mobile atau saat Sidebar Desktop Ditutup --}}
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex lg:hidden shrink-0 items-center gap-2">
                        <x-brand-logo class="h-8 w-8" />
                    </a>
                    <a
                        href="{{ route('dashboard') }}"
                        wire:navigate
                        x-show="!sidebarOpen"
                        x-cloak
                        class="hidden lg:flex shrink-0 items-center gap-2 pr-2 mr-1 border-r border-slate-200 dark:border-slate-800"
                    >
                        <x-brand-logo class="h-8 w-8" />
                        <span class="text-sm font-bold tracking-tight text-slate-900 dark:text-slate-100">TradeLog</span>
                    </a>

                    <h1 class="truncate text-sm font-semibold tracking-tight sm:text-lg">{{ $title ?? 'Dashboard' }}</h1>
                </div>

                <div class="flex items-center gap-2.5">
                    <livewire:components.account-switcher />
                    <a href="{{ route('settings.profile') }}" wire:navigate class="hidden sm:inline text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                        Profil
                    </a>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Bottom Navigation Mobile --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around border-t border-slate-200 bg-white/95 py-2 backdrop-blur-md lg:hidden dark:border-slate-800 dark:bg-slate-900/95">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('dashboard') ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Dashboard</span>
        </a>
        <a href="{{ route('journal.index') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('journal.*') ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Jurnal</span>
        </a>
        <a href="{{ route('balance.index') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('balance.*') ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Saldo</span>
        </a>
        <button type="button" @click="mobileMenuOpen = true" class="flex flex-col items-center gap-0.5 text-[11px] font-medium text-slate-500 dark:text-slate-400">
            <span>Menu</span>
        </button>
    </nav>
</body>
</html>