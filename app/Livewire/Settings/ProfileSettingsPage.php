<?php

namespace App\Livewire\Settings;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use PragmaRX\Google2FALaravel\Facade as Google2FA;

#[Layout('layouts.app')]
#[Title('Pengaturan Profil')]
class ProfileSettingsPage extends Component
{
    public string $name = '';
    public string $email = '';
    public string $timezone = 'Asia/Jakarta';
    public string $base_currency = 'USD';
    public string $theme = 'dark';
    public bool $notify_email_new_trade = true;
    public bool $notify_telegram_new_trade = false;
    public string $telegram_chat_id = '';

    // Ubah password
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    // 2FA TOTP
    public ?string $pendingSecret = null;
    public ?string $qrCodeSvg = null;
    public string $twoFactorCode = '';
    public array $recoveryCodes = [];

    // Hapus akun
    public string $delete_password = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->timezone = $user->timezone;
        $this->base_currency = $user->base_currency;
        $this->theme = $user->theme;
        $this->notify_email_new_trade = (bool) ($user->notify_email_new_trade ?? true);
        $this->notify_telegram_new_trade = (bool) ($user->notify_telegram_new_trade ?? false);
        $this->telegram_chat_id = (string) ($user->telegram_chat_id ?? '');
    }

    public function updateProfile(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'timezone' => ['required', 'timezone:all'],
            'base_currency' => ['required', 'in:USD,IDR,EUR,GBP,JPY'],
            'theme' => ['required', 'in:dark,light'],
        ]);

        $emailChanged = $validated['email'] !== $user->email;
        $user->fill($validated);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $this->dispatch('theme-changed', theme: $this->theme);
        $this->dispatch('notify', type: 'success', text: 'Preferensi profil berhasil disimpan.');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'confirmed', Password::defaults()],
        ]);

        Auth::user()->update([
            'password' => Hash::make($this->new_password),
        ]);

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        $this->dispatch('notify', type: 'success', text: 'Kata sandi berhasil diperbarui.');
    }

    public function beginTwoFactorSetup(): void
    {
        $user = Auth::user();
        $this->pendingSecret = Google2FA::generateSecretKey();
        $this->qrCodeSvg = Google2FA::getQRCodeInline(
            config('app.name'),
            $user->email,
            $this->pendingSecret
        );
    }

    public function confirmTwoFactorSetup(): void
    {
        $this->validate(['twoFactorCode' => ['required', 'digits:6']]);

        if (! $this->pendingSecret || ! Google2FA::verifyKey($this->pendingSecret, $this->twoFactorCode)) {
            throw ValidationException::withMessages([
                'twoFactorCode' => 'Kode verifikasi 6-digit tidak cocok.',
            ]);
        }

        $codes = collect(range(1, 8))
            ->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))
            ->all();

        Auth::user()->forceFill([
            'two_factor_secret' => $this->pendingSecret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->recoveryCodes = $codes;
        $this->pendingSecret = null;
        $this->qrCodeSvg = null;
        $this->twoFactorCode = '';

        $this->dispatch('notify', type: 'success', text: 'Autentikasi Dua Faktor (2FA) berhasil diaktifkan.');
    }

    public function disableTwoFactor(): void
    {
        Auth::user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->recoveryCodes = [];
        $this->dispatch('notify', type: 'success', text: 'Autentikasi Dua Faktor (2FA) dinonaktifkan.');
    }

    public function deleteAccount()
    {
        $this->validate(['delete_password' => ['required', 'current_password']]);

        $user = Auth::user();
        Auth::logout();
        $user->delete();

        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Akun dan seluruh data Anda telah dihapus permanen.');
    }

    public function render()
    {
        return view('livewire.settings.profile-settings-page', [
            'timezones' => [
                'Asia/Jakarta' => 'Asia/Jakarta (WIB / UTC+7)',
                'Asia/Makassar' => 'Asia/Makassar (WITA / UTC+8)',
                'Asia/Jayapura' => 'Asia/Jayapura (WIT / UTC+9)',
                'Asia/Singapore' => 'Asia/Singapore (SGT / UTC+8)',
                'Europe/London' => 'Europe/London (Sesi London)',
                'America/New_York' => 'America/New_York (Sesi New York)',
                'UTC' => 'UTC (Universal)',
            ],
        ]);
    }
}