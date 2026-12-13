<div>
    <h2 class="text-lg font-semibold mb-1">Buat Akun TradeLog</h2>
    <p class="text-xs text-slate-400 mb-6">Konfigurasi profil dasar Anda untuk jurnaling otomatis.</p>

    <form wire:submit="register" class="space-y-4">
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Lengkap</label>
            <input type="text" wire:model="name" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            @error('name') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Email</label>
            <input type="email" wire:model="email" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            @error('email') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Zona Waktu</label>
                <select wire:model="timezone" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
                    <option value="Asia/Jakarta">Asia/Jakarta (WIB)</option>
                    <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
                    <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
                    <option value="UTC">UTC</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Mata Uang Dasar</label>
                <select wire:model="base_currency" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
                    <option value="USD">USD ($)</option>
                    <option value="IDR">IDR (Rp)</option>
                    <option value="EUR">EUR (€)</option>
                    <option value="GBP">GBP (£)</option>
                    <option value="JPY">JPY (¥)</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Kata Sandi</label>
            <input type="password" wire:model="password" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            @error('password') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Konfirmasi Kata Sandi</label>
            <input type="password" wire:model="password_confirmation" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
        </div>

        <button type="submit" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition">
            Daftar Akun
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-slate-400">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" wire:navigate class="font-medium text-indigo-400 hover:underline">Masuk</a>
    </p>
</div>