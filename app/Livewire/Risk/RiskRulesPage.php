<?php

namespace App\Livewire\Risk;

use App\Models\RiskRule;
use App\Models\Trade;
use App\Support\ActiveAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Aturan Risiko & Target')]
class RiskRulesPage extends Component
{
    public ?int $accountId = null;
    public string $max_risk_per_trade_pct = '1.00';
    public string $max_daily_loss_pct = '3.00';
    public string $max_trades_per_day = '5';
    public string $monthly_profit_target = '500';
    public bool $is_active = true;

    public function mount(): void
    {
        $this->accountId = ActiveAccount::id() ?? Auth::user()->tradingAccounts()->value('id');
        $this->loadRule();
    }

    public function updatedAccountId(): void
    {
        $this->loadRule();
    }

    public function loadRule(): void
    {
        if (! $this->accountId) {
            return;
        }
        $rule = RiskRule::where('account_id', $this->accountId)->first();
        if ($rule) {
            $this->max_risk_per_trade_pct = (string) ($rule->max_risk_per_trade_pct ?? '');
            $this->max_daily_loss_pct = (string) ($rule->max_daily_loss_pct ?? '');
            $this->max_trades_per_day = (string) ($rule->max_trades_per_day ?? '');
            $this->monthly_profit_target = (string) ($rule->monthly_profit_target ?? '');
            $this->is_active = (bool) $rule->is_active;
        }
    }

    public function saveRule(): void
    {
        $user = Auth::user();
        $account = $user->tradingAccounts()->findOrFail($this->accountId);

        $validated = $this->validate([
            'max_risk_per_trade_pct' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'max_daily_loss_pct' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'max_trades_per_day' => ['nullable', 'integer', 'min:1', 'max:100'],
            'monthly_profit_target' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        RiskRule::updateOrCreate(
            ['account_id' => $account->id],
            [
                'max_risk_per_trade_pct' => $validated['max_risk_per_trade_pct'] !== '' ? $validated['max_risk_per_trade_pct'] : null,
                'max_daily_loss_pct' => $validated['max_daily_loss_pct'] !== '' ? $validated['max_daily_loss_pct'] : null,
                'max_trades_per_day' => $validated['max_trades_per_day'] !== '' ? (int) $validated['max_trades_per_day'] : null,
                'monthly_profit_target' => $validated['monthly_profit_target'] !== '' ? $validated['monthly_profit_target'] : null,
                'is_active' => $validated['is_active'],
            ]
        );

        $this->dispatch('notify', type: 'success', text: 'Aturan risiko & target berhasil disimpan.');
    }

    public function render()
    {
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';
        $accounts = $user->tradingAccounts()->orderBy('name')->get();
        $selectedAccount = $this->accountId ? $accounts->firstWhere('id', $this->accountId) : null;
        $rule = $selectedAccount ? RiskRule::where('account_id', $selectedAccount->id)->first() : null;

        $monthStartUtc = now($tz)->startOfMonth()->setTimezone('UTC');
        $monthPnl = $selectedAccount
            ? (float) Trade::where('account_id', $selectedAccount->id)
                ->where('status', 'closed')
                ->where('close_time', '>=', $monthStartUtc)
                ->sum('pnl_net')
            : 0.0;

        $targetProgressPct = ($rule && (float) $rule->monthly_profit_target > 0)
            ? round(($monthPnl / (float) $rule->monthly_profit_target) * 100, 1)
            : 0.0;

        return view('livewire.risk.risk-rules-page', [
            'accounts' => $accounts,
            'selectedAccount' => $selectedAccount,
            'rule' => $rule,
            'monthPnl' => $monthPnl,
            'targetProgressPct' => $targetProgressPct,
        ]);
    }
}