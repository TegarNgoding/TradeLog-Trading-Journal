<?php

namespace App\Livewire\Dashboard;

use App\Models\Trade;
use App\Services\BalanceCalculator;
use App\Support\ActiveAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class DashboardPlaceholder extends Component
{
    #[On('account-changed')]
    public function refreshDashboard(): void
    {
        // Trigger re-render saat filter akun berubah
    }

    public function render(BalanceCalculator $calculator)
    {
        $user = Auth::user();
        $scopedIds = ActiveAccount::accountIds();
        $accounts = $user->tradingAccounts()->whereIn('id', $scopedIds)->get();

        $currentBalance = $accounts->reduce(
            fn (float $carry, $acc) => $carry + (float) $calculator->currentBalance($acc),
            0.0
        );

        $closedTrades = Trade::whereIn('account_id', $scopedIds)->where('status', 'closed');
        $totalClosed = (clone $closedTrades)->count();
        $wins = (clone $closedTrades)->where('result', 'win')->count();
        $totalPnl = (float) (clone $closedTrades)->sum('pnl_net');
        $winRate = $totalClosed > 0 ? ($wins / $totalClosed) * 100 : 0.0;

        $incompleteTradesCount = Trade::whereIn('account_id', $scopedIds)
            ->where(function ($q) {
                $q->whereDoesntHave('note')
                    ->orWhereHas('note', fn ($nq) => $nq->where('is_complete', false));
            })
            ->count();

        $recentTrades = Trade::with(['account', 'note'])
            ->whereIn('account_id', $scopedIds)
            ->orderByDesc('close_time')
            ->orderByDesc('open_time')
            ->limit(10)
            ->get();

        return view('livewire.dashboard.dashboard-placeholder', [
            'user' => $user,
            'accounts' => $accounts,
            'currentBalance' => $currentBalance,
            'totalPnl' => $totalPnl,
            'winRate' => $winRate,
            'incompleteTradesCount' => $incompleteTradesCount,
            'recentTrades' => $recentTrades,
        ]);
    }
}