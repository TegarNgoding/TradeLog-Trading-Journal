<!DOCTYPE html>
<html lang="id" class="{{ auth()->user()?->theme === 'light' ? '' : 'dark' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — TradeLog</title>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-on:theme-changed.window="document.documentElement.classList.toggle('dark', $event.detail.theme === 'dark')"
    class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 pb-20 lg:pb-0"
>
    <x-ui.toast />

    @php
        $navItems = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard', 'milestone' => null],
            ['label' => 'Jurnal Trade', 'route' => 'journal.index', 'pattern' => 'journal.index', 'milestone' => null],
            ['label' => 'Quick Fill', 'route' => 'journal.quick-fill', 'pattern' => 'journal.quick-fill', 'milestone' => null],
            ['label' => 'Rekap & Laporan', 'route' => null, 'pattern' => '', 'milestone' => 'null'],
            ['label' => 'Kalender PnL', 'route' => null, 'pattern' => '', 'milestone' => 'null'],
            ['label' => 'Analitik Psikologi', 'route' => null, 'pattern' => '', 'milestone' => 'null'],
            ['label' => 'Saldo (Deposit/WD)', 'route' => 'balance.index', 'pattern' => 'balance.*', 'milestone' => null],
            ['label' => 'Impor / Ekspor', 'route' => 'import-export.index', 'pattern' => 'import-export.*', 'milestone' => null],
            ['label' => 'Akun & Sinkronisasi', 'route' => 'accounts.index', 'pattern' => 'accounts.*', 'milestone' => null],
            ['label' => 'Aturan Risiko', 'route' => null, 'pattern' => '', 'milestone' => 'null'],
            ['label' => 'Jurnal Harian', 'route' => null, 'pattern' => '', 'milestone' => 'null'],
            ['label' => 'Pengaturan', 'route' => 'settings.profile', 'pattern' => 'settings.*', 'milestone' => null],
        ];
    @endphp

    <div class="flex min-h-screen">
        {{-- Sidebar Desktop --}}
        <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 border-r border-slate-200 bg-white dark:border-slate-800/80 dark:bg-slate-900">
            <div class="flex h-16 items-center gap-3 px-6 border-b border-slate-200 dark:border-slate-800">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 font-bold text-white shadow-sm">
                    TL
                </div>
                <div>
                    <span class="text-base font-bold tracking-tight">TradeLog</span>
                    <span class="block text-[11px] text-slate-500 dark:text-slate-400">Auto Trading Journal</span>
                </div>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                @foreach ($navItems as $item)
                    @if ($item['route'])
                        <a
                            href="{{ route($item['route']) }}"
                            wire:navigate
                            class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs($item['pattern']) ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/70' }}"
                        >
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @else
                        <div
                            title="Akan diaktifkan pada {{ $item['milestone'] }}"
                            class="flex items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400 dark:text-slate-500 cursor-not-allowed"
                        >
                            <span>{{ $item['label'] }}</span>
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-mono dark:bg-slate-800">{{ $item['milestone'] }}</span>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="border-t border-slate-200 p-4 dark:border-slate-800">
                <div class="flex items-center justify-between">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->timezone }} · {{ auth()->user()->base_currency }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-500 hover:bg-rose-500/10">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Area --}}
        <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-2 border-b border-slate-200 bg-white/80 px-4 backdrop-blur-md sm:px-6 dark:border-slate-800 dark:bg-slate-950/80">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="flex lg:hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white">TL</div>
                    <h1 class="text-sm sm:text-lg font-semibold tracking-tight truncate">{{ $title ?? 'Dashboard' }}</h1>
                </div>

                <div class="flex items-center gap-2.5">
                    <livewire:components.account-switcher />
                    <a href="{{ route('settings.profile') }}" wire:navigate class="hidden sm:inline text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">
                        Profil
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Bottom Navigation Mobile (Responsif 375px) --}}
    <nav class="fixed bottom-0 inset-x-0 z-40 flex lg:hidden items-center justify-around border-t border-slate-200 bg-white/95 py-2 backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/95">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('dashboard') ? 'text-indigo-500' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Dashboard</span>
        </a>
        <a href="{{ route('journal.index') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('journal.index') || request()->routeIs('journal.show') ? 'text-indigo-500' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Jurnal</span>
        </a>
        <a href="{{ route('journal.quick-fill') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('journal.quick-fill') ? 'text-indigo-500' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Quick Fill</span>
        </a>
        <a href="{{ route('balance.index') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('balance.*') ? 'text-indigo-500' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Saldo</span>
        </a>
        <a href="{{ route('accounts.index') }}" wire:navigate class="flex flex-col items-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('accounts.*') ? 'text-indigo-500' : 'text-slate-500 dark:text-slate-400' }}">
            <span>Akun</span>
        </a>
    </nav>
</body>
</html>