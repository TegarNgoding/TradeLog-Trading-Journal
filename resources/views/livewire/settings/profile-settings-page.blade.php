<div class="space-y-6 max-w-3xl">
    {{-- Preferensi Profil, Zona Waktu, Mata Uang & Tema --}}
    <x-ui.card>
        <h2 class="text-base font-semibold mb-1">Profil & Preferensi Tampilan</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">Atur zona waktu tampilan trade, mata uang dasar laporan, dan tema antarmuka.</p>

        <form wire:submit="updateProfile" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1.5">Nama</label>
                    <input type="text" wire:model="name" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                    @error('name') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1.5">Email</label>
                    <input type="email" wire:model="email" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                    @error('email') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1.5">Zona Waktu</label>
                    <select wire:model="timezone" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                        @foreach ($timezones as $tz => $label)
                            <option value="{{ $tz }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1.5">Mata Uang Dasar</label>
                    <select wire:model="base_currency" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                        <option value="USD">USD ($)</option>
                        <option value="IDR">IDR (Rp)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                        <option value="JPY">JPY (¥)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1.5">Tema Antarmuka</label>
                    <select wire:model="theme" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                        <option value="dark">Mode Gelap (Default)</option>
                        <option value="light">Mode Terang</option>
                    </select>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 transition">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </x-ui.card>

    {{-- Keamanan: Autentikasi Dua Faktor (2FA TOTP) --}}
    <x-ui.card>
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold mb-1">Autentikasi Dua Faktor (2FA TOTP)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Tambahkan lapisan keamanan ekstra saat login menggunakan Google Authenticator atau Authy.</p>
            </div>
            @if (auth()->user()->hasTwoFactorEnabled())
                <x-ui.badge variant="success">Aktif</x-ui.badge>
            @else
                <x-ui.badge variant="neutral">Nonaktif</x-ui.badge>
            @endif
        </div>

        <div class="mt-4">
            @if (auth()->user()->hasTwoFactorEnabled())
                @if (count($recoveryCodes) > 0)
                    <div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-xs">
                        <p class="font-semibold text-amber-400 mb-2">Simpan kode pemulihan berikut di tempat aman:</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 font-numeric">
                            @foreach ($recoveryCodes as $code)
                                <span class="rounded bg-slate-950 px-2 py-1 text-slate-200">{{ $code }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <button type="button" wire:click="disableTwoFactor" class="rounded-xl border border-rose-500/40 px-4 py-2 text-xs font-semibold text-rose-500 hover:bg-rose-500/10">
                    Nonaktifkan 2FA
                </button>
            @elseif ($qrCodeSvg)
                <div class="space-y-4 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                    <p class="text-xs text-slate-400">1. Pindai QR code ini di aplikasi autentikator Anda, lalu masukkan kode 6-digit untuk konfirmasi.</p>
                    <div class="inline-block rounded-xl bg-white p-3">
                        {!! $qrCodeSvg !!}
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3 max-w-sm">
                        <input type="text" maxlength="6" wire:model="twoFactorCode" placeholder="123456" class="rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2 font-numeric text-sm text-white">
                        <button type="button" wire:click="confirmTwoFactorSetup" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-500">
                            Konfirmasi 2FA
                        </button>
                    </div>
                    @error('twoFactorCode') <p class="text-xs text-rose-500">{{ $message }}</p> @enderror
                </div>
            @else
                <button type="button" wire:click="beginTwoFactorSetup" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-700">
                    Aktifkan 2FA
                </button>
            @endif
        </div>
    </x-ui.card>

    {{-- Ubah Kata Sandi --}}
    <x-ui.card>
        <h2 class="text-base font-semibold mb-4">Ubah Kata Sandi</h2>
        <form wire:submit="updatePassword" class="space-y-4 max-w-md">
            <div>
                <label class="block text-xs font-medium mb-1.5">Kata Sandi Saat Ini</label>
                <input type="password" wire:model="current_password" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                @error('current_password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium mb-1.5">Kata Sandi Baru</label>
                <input type="password" wire:model="new_password" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                @error('new_password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-medium mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input type="password" wire:model="new_password_confirmation" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
            </div>
            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                Perbarui Kata Sandi
            </button>
        </form>
    </x-ui.card>

    {{-- Zona Bahaya: Hapus Akun (NFR Privasi) --}}
    <x-ui.card class="border-rose-500/30">
        <h2 class="text-base font-semibold text-rose-500 mb-1">Hapus Akun Permanen</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Seluruh akun trading, riwayat jurnal, catatan psikologi, dan lampiran akan dihapus secara permanen.</p>
        <form wire:submit="deleteAccount" class="flex flex-col sm:flex-row gap-3 max-w-md">
            <input type="password" wire:model="delete_password" placeholder="Masukkan kata sandi konfirmasi" class="flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
            <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-500">
                Hapus Akun
            </button>
        </form>
        @error('delete_password') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
    </x-ui.card>
</div>