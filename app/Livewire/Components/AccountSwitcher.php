<?php

namespace App\Livewire\Components;

use App\Support\ActiveAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class AccountSwitcher extends Component
{
    public string $selectedAccountId = '';

    public function mount(): void
    {
        $activeId = ActiveAccount::id();
        $this->selectedAccountId = $activeId ? (string) $activeId : '';
    }

    public function updatedSelectedAccountId(string $value): void
    {
        $id = $value === '' ? null : (int) $value;
        ActiveAccount::set($id);
        $this->dispatch('account-changed', accountId: $id);
    }

    #[On('accounts-updated')]
    public function refreshList(): void
    {
        $activeId = ActiveAccount::id();
        $this->selectedAccountId = $activeId ? (string) $activeId : '';
    }

    public function render()
    {
        return view('livewire.components.account-switcher', [
            'accounts' => Auth::user()?->tradingAccounts()->orderBy('name')->get() ?? collect(),
        ]);
    }
}