<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Lupa Kata Sandi')]
class ForgotPasswordPage extends Component
{
    public string $email = '';

    public function sendResetLink(): void
    {
        $this->validate(['email' => ['required', 'email']]);

        Password::sendResetLink(['email' => $this->email]);
        $this->dispatch('notify', type: 'success', text: 'Jika email terdaftar, tautan reset kata sandi telah dikirim.');
        $this->reset('email');
    }

    public function render()
    {
        return view('livewire.auth.forgot-password-page');
    }
}