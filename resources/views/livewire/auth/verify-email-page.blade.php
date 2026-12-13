{{-- resources/views/livewire/auth/verify-email-page.blade.php --}}
<div class="space-y-4">
    <h2 class="text-lg font-semibold">Verifikasi Alamat Email</h2>
    <p class="text-xs text-slate-400 leading-relaxed">
        Kami telah mengirimkan tautan verifikasi ke <strong class="text-slate-200">{{ auth()->user()->email }}</strong>. Silakan klik tautan tersebut untuk mengaktifkan akun Anda.
    </p>
    <div class="flex items-center justify-between pt-2">
        <button type="button" wire:click="resend" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
            Kirim Ulang Tautan
        </button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-xs text-slate-400 hover:text-white">Keluar</button>
        </form>
    </div>
</div>