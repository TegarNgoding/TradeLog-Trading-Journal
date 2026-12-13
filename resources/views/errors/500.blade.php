<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 — Gangguan Server | TradeLog</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-6">
    <div class="max-w-md w-full rounded-2xl border border-slate-800 bg-slate-900 p-8 text-center space-y-4">
        <div class="inline-flex rounded-full bg-amber-500/15 px-3 py-1 font-mono text-xs font-bold text-amber-400">ERROR 500</div>
        <h1 class="text-xl font-bold">Terjadi Kesalahan Internal</h1>
        <p class="text-xs text-slate-400">Sistem sedang mengalami kendala sementara. Silakan muat ulang beberapa saat lagi.</p>
        <a href="{{ url('/dashboard') }}" class="inline-block rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500">
            Muat Ulang Dashboard
        </a>
    </div>
</body>
</html>