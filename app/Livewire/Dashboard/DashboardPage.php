<?php

namespace App\Livewire\Dashboard;

use App\Models\BalanceTransaction;
use App\Models\RiskRule;
use App\Models\Trade;
use App\Services\BalanceCalculator;
use App\Services\MetricsService;
use App\Support\ActiveAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard — TradeLog')]
class DashboardPage extends Component
{
    public string $period = '30d'; // 7d, 30d, 90d, ytd, all

    #[On('account-changed')]
    public function refreshDashboard(): void
    {
        // Trigger re-render otomatis saat akun aktif berubah
    }

    public function render(BalanceCalculator $calculator, MetricsService $metricsService)
    {
        $user = Auth::user();
        $timezone = $user->timezone ?: 'Asia/Jakarta';
        $scopedIds = ActiveAccount::accountIds();
        $accounts = $user->tradingAccounts()->whereIn('id', $scopedIds)->get();

        $totalBalance = $accounts->sum(fn ($acc) => $calculator->currentBalance($acc));
        $startingCapital = (float) $accounts->sum('initial_balance');

        $periodStart = match ($this->period) {
            '7d' => now($timezone)->subDays(7)->startOfDay()->setTimezone('UTC'),
            '30d' => now($timezone)->subDays(30)->startOfDay()->setTimezone('UTC'),
            '90d' => now($timezone)->subDays(90)->startOfDay()->setTimezone('UTC'),
            'ytd' => now($timezone)->startOfYear()->setTimezone('UTC'),
            default => null,
        };

        $tradesQuery = Trade::with(['account', 'note.strategy'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed');

        if ($periodStart) {
            $tradesQuery->where('close_time', '>=', $periodStart);
        }

        $periodTrades = $tradesQuery->orderBy('close_time')->get();

        $cashFlows = BalanceTransaction::whereIn('account_id', $scopedIds)
            ->when($periodStart, fn ($q) => $q->where('occurred_at', '>=', $periodStart))
            ->get();

        $activeRule = $accounts->count() === 1
            ? RiskRule::where('account_id', $accounts->first()->id)->where('is_active', true)->first()
            : null;

        $kpi = $metricsService->summarizeTrades(
            $periodTrades,
            $startingCapital,
            $cashFlows,
            $periodStart,
            now('UTC'),
            $activeRule
        );

        $charts = $metricsService->buildChartSeries($periodTrades, $startingCapital, $timezone);

        $incompleteCount = Trade::whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->whereHas('note', fn ($q) => $q->where('is_complete', false))
            ->count();

        $recentTrades = Trade::with(['account', 'note.strategy'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->orderByDesc('close_time')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        // Cek peringatan batas harian hari ini
        $todayStart = now($timezone)->startOfDay()->setTimezone('UTC');
        $todayTrades = Trade::whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->where('close_time', '>=', $todayStart)
            ->get();
        $todayPnl = (float) $todayTrades->sum('pnl_net');
        $todayCount = $todayTrades->count();

        $riskAlerts = [];
        if ($activeRule) {
            if ($activeRule->max_trades_per_day && $todayCount >= $activeRule->max_trades_per_day) {
                $riskAlerts[] = "Batas transaksi harian tercapai ({$todayCount}/{$activeRule->max_trades_per_day} trade hari ini).";
            }
            if ($activeRule->max_daily_loss_pct && $startingCapital > 0) {
                $maxLossNominal = $startingCapital * ((float) $activeRule->max_daily_loss_pct / 100);
                if ($todayPnl < 0 && abs($todayPnl) >= $maxLossNominal) {
                    $riskAlerts[] = 'Batas kerugian harian ('.number_format((float) $activeRule->max_daily_loss_pct, 1).'%) telah terlewati hari ini!';
                }
            }
        }

        return view('livewire.dashboard.dashboard-page', [
            'accounts' => $accounts,
            'totalBalance' => $totalBalance,
            'kpi' => $kpi,
            'charts' => $charts,
            'incompleteCount' => $incompleteCount,
            'recentTrades' => $recentTrades,
            'riskAlerts' => $riskAlerts,
            'user' => $user,
        ]);
    }
}