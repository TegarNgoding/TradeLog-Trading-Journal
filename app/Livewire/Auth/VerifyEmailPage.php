<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Verifikasi Email')]
class VerifyEmailPage extends Component
{
    public function resend(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectRoute('dashboard');
            return;
        }

        Auth::user()->sendEmailVerificationNotification();
        $this->dispatch('notify', type: 'success', text: 'Tautan verifikasi baru telah dikirim ke email Anda.');
    }

    public function render()
    {
        return view('livewire.auth.verify-email-page');
    }
}