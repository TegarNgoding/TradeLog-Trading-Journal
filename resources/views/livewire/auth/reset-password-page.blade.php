{{-- resources/views/livewire/auth/reset-password-page.blade.php --}}
<div>
    <h2 class="text-lg font-semibold mb-4">Buat Kata Sandi Baru</h2>

    <form wire:submit="resetPassword" class="space-y-4">
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Email</label>
            <input type="email" wire:model="email" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white">
            @error('email') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Kata Sandi Baru</label>
            <input type="password" wire:model="password" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white">
            @error('password') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-300 mb-1.5">Konfirmasi Kata Sandi Baru</label>
            <input type="password" wire:model="password_confirmation" required class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white">
        </div>
        <button type="submit" class="w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
            Simpan Kata Sandi Baru
        </button>
    </form>
</div>