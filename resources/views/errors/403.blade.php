<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 — Akses Ditolak | TradeLog</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-6">
    <div class="max-w-md w-full rounded-2xl border border-slate-800 bg-slate-900 p-8 text-center space-y-4">
        <div class="inline-flex rounded-full bg-rose-500/15 px-3 py-1 font-mono text-xs font-bold text-rose-400">ERROR 403</div>
        <h1 class="text-xl font-bold">Akses Tidak Diizinkan</h1>
        <p class="text-xs text-slate-400">Anda tidak memiliki izin untuk membuka sumber daya atau akun trading ini.</p>
        <a href="{{ url('/dashboard') }}" class="inline-block rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500">
            Kembali ke Dashboard
        </a>
    </div>
</body>
</html>