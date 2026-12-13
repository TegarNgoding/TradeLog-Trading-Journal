<div>
    <h2 class="text-lg font-semibold mb-1">Verifikasi Dua Faktor</h2>
    <p class="text-xs text-slate-400 mb-6">
        {{ $useRecovery ? 'Masukkan salah satu kode pemulihan darurat Anda.' : 'Masukkan kode 6-digit dari aplikasi autentikator Anda.' }}
    </p>

    <form wire:submit="verify" class="space-y-4">
        @if (! $useRecovery)
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Kode Autentikator (6-Digit)</label>
                <input type="text" inputmode="numeric" maxlength="6" wire:model="code" autofocus class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-center font-numeric text-lg tracking-widest text-white focus:border-indigo-500 focus:outline-none">
                @error('code') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>
        @else
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1.5">Kode Pemulihan</label>
                <input type="text" wire:model="recovery_code" placeholder="XXXXX-XXXXX" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 font-numeric text-sm text-white focus:border-indigo-500 focus:outline-none">
                @error('recovery_code') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>
        @endif

        <button type="submit" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition">
            Verifikasi & Masuk
        </button>
    </form>

    <button type="button" wire:click="$toggle('useRecovery')" class="mt-4 w-full text-center text-xs text-indigo-400 hover:underline">
        {{ $useRecovery ? 'Gunakan kode aplikasi autentikator' : 'Gunakan kode pemulihan darurat' }}
    </button>
</div>