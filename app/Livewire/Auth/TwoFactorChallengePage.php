<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use PragmaRX\Google2FALaravel\Facade as Google2FA;

#[Layout('layouts.guest')]
#[Title('Verifikasi 2FA')]
class TwoFactorChallengePage extends Component
{
    public string $code = '';
    public string $recovery_code = '';
    public bool $useRecovery = false;

    public function mount()
    {
        if (! session()->has('login.id')) {
            return redirect()->route('login');
        }
    }

    public function verify()
    {
        $user = User::find(session('login.id'));

        if (! $user) {
            return redirect()->route('login');
        }

        if ($this->useRecovery) {
            $this->validate(['recovery_code' => ['required', 'string']]);
            $codes = $user->two_factor_recovery_codes ?? [];

            if (! in_array(trim($this->recovery_code), $codes, true)) {
                throw ValidationException::withMessages([
                    'recovery_code' => 'Kode pemulihan tidak valid.',
                ]);
            }

            $user->forceFill([
                'two_factor_recovery_codes' => array_values(array_diff($codes, [trim($this->recovery_code)])),
            ])->save();
        } else {
            $this->validate(['code' => ['required', 'digits:6']]);

            if (! Google2FA::verifyKey($user->two_factor_secret, $this->code)) {
                throw ValidationException::withMessages([
                    'code' => 'Kode autentikator 6-digit salah atau kedaluwarsa.',
                ]);
            }
        }

        $remember = (bool) session('login.remember', false);
        session()->forget(['login.id', 'login.remember']);

        Auth::login($user, $remember);
        session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.two-factor-challenge-page');
    }
}