<div>
    <h2 class="text-lg font-semibold mb-1">Masuk ke Jurnal Anda</h2>
    <p class="text-xs text-slate-400 mb-6">Pantau performa trading secara otomatis dan terukur.</p>

    <form wire:submit="login" class="space-y-4">
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Email</label>
            <input type="email" wire:model="email" required autofocus class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            @error('email') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-medium text-slate-300">Kata Sandi</label>
                <a href="{{ route('password.request') }}" wire:navigate class="text-xs text-indigo-400 hover:underline">Lupa sandi?</a>
            </div>
            <input type="password" wire:model="password" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-400">
            <input type="checkbox" wire:model="remember" class="rounded border-slate-700 bg-slate-950 text-indigo-600">
            <span>Ingat sesi saya</span>
        </label>

        <button type="submit" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition">
            <span wire:loading.remove>Masuk</span>
            <span wire:loading>Memproses...</span>
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-slate-400">
        Belum punya akun?
        <a href="{{ route('register') }}" wire:navigate class="font-medium text-indigo-400 hover:underline">Daftar sekarang</a>
    </p>
</div>