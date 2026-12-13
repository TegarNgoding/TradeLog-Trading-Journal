{{-- resources/views/layouts/guest.blade.php --}}
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk' }} — TradeLog</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex flex-col justify-center px-4 py-10">
    <x-ui.toast />

    <div class="mx-auto w-full max-w-md">
        <div class="mb-6 flex items-center justify-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 font-bold text-white shadow-md">
                TL
            </div>
            <div>
                <div class="text-lg font-bold tracking-tight">TradeLog</div>
                <div class="text-xs text-slate-400">Auto Trading Journal</div>
            </div>
        </div>

        <x-ui.card padding="p-6 sm:p-8">
            {{ $slot }}
        </x-ui.card>
    </div>
</body>
</html>