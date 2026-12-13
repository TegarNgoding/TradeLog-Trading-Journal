<?php

namespace Tests\Feature;

use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\RegisterPage;
use App\Livewire\Settings\ProfileSettingsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class M1FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_redirect_to_verification(): void
    {
        Livewire::test(RegisterPage::class)
            ->set('name', 'Tegar')
            ->set('email', 'tegar@example.com')
            ->set('password', 'Password123!')
            ->set('password_confirmation', 'Password123!')
            ->set('timezone', 'Asia/Jakarta')
            ->set('base_currency', 'USD')
            ->call('register')
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', [
            'email' => 'tegar@example.com',
            'timezone' => 'Asia/Jakarta',
            'base_currency' => 'USD',
            'theme' => 'dark',
        ]);
    }

    public function test_verified_user_can_login_and_access_dashboard(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        Livewire::test(LoginPage::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Saldo Saat Ini')
            ->assertSee('10 Trade Terakhir');
    }

    public function test_user_can_update_profile_preferences(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'timezone' => 'Asia/Jakarta',
            'base_currency' => 'USD',
            'theme' => 'dark',
        ]);

        Livewire::actingAs($user)
            ->test(ProfileSettingsPage::class)
            ->set('timezone', 'America/New_York')
            ->set('base_currency', 'IDR')
            ->set('theme', 'light')
            ->call('updateProfile')
            ->assertDispatched('theme-changed', theme: 'light');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'timezone' => 'America/New_York',
            'base_currency' => 'IDR',
            'theme' => 'light',
        ]);
    }
}