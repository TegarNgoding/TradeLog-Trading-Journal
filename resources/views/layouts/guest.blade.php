<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — TradeLog</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48' fill='none'%3E%3Cpath d='M24 3L42.2 13.5V34.5L24 45L5.8 34.5V13.5Z' fill='%231b1725' stroke='%2367b9b5' stroke-width='2.5'/%3E%3Cpath d='M14 30L22.5 24.4L27.5 20.8L34.2 15.6' stroke='%2367b9b5' stroke-width='2.6' stroke-linecap='round'/%3E%3Ccircle cx='34.2' cy='15.6' r='2.4' fill='%23dce1de'/%3E%3C/svg%3E">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col justify-center px-4 py-10">
    <x-ui.toast />

    <div class="mx-auto w-full max-w-md">
        <a href="{{ url('/') }}" class="mb-6 flex items-center justify-center gap-3 group">
            <x-brand-logo class="h-11 w-11 transition-transform duration-200 group-hover:scale-105" />
            <div>
                <div class="text-lg font-bold tracking-tight text-slate-100 group-hover:text-indigo-400">TradeLog</div>
                <div class="text-xs text-slate-400">Trading Journal</div>
            </div>
        </a>

        <x-ui.card padding="p-6 sm:p-8">
            {{ $slot }}
        </x-ui.card>
    </div>
</body>
</html>