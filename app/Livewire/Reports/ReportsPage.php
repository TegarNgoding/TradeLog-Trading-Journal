<?php

namespace App\Livewire\Reports;

use App\Models\BalanceTransaction;
use App\Models\Trade;
use App\Services\MetricsService;
use App\Support\ActiveAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Rekap & Laporan Performa')]
class ReportsPage extends Component
{
    public string $timeframe = 'monthly'; // daily, weekly, monthly, yearly, custom
    public string $customStart = '';
    public string $customEnd = '';

    public function mount(): void
    {
        $tz = Auth::user()->timezone ?: 'Asia/Jakarta';
        $this->customStart = now($tz)->startOfMonth()->format('Y-m-d');
        $this->customEnd = now($tz)->format('Y-m-d');
    }

    #[On('account-changed')]
    public function refreshReport(): void {}

    public function resolveDateRanges(string $timezone): array
    {
        $now = now($timezone);

        return match ($this->timeframe) {
            'daily' => [
                $now->copy()->startOfDay()->setTimezone('UTC'),
                $now->copy()->endOfDay()->setTimezone('UTC'),
                $now->copy()->subDay()->startOfDay()->setTimezone('UTC'),
                $now->copy()->subDay()->endOfDay()->setTimezone('UTC'),
                'Hari Ini vs Kemarin',
            ],
            'weekly' => [
                $now->copy()->startOfWeek()->setTimezone('UTC'),
                $now->copy()->endOfWeek()->setTimezone('UTC'),
                $now->copy()->subWeek()->startOfWeek()->setTimezone('UTC'),
                $now->copy()->subWeek()->endOfWeek()->setTimezone('UTC'),
                'Minggu Ini vs Minggu Lalu',
            ],
            'yearly' => [
                $now->copy()->startOfYear()->setTimezone('UTC'),
                $now->copy()->endOfYear()->setTimezone('UTC'),
                $now->copy()->subYear()->startOfYear()->setTimezone('UTC'),
                $now->copy()->subYear()->endOfYear()->setTimezone('UTC'),
                'Tahun Ini vs Tahun Lalu',
            ],
            'custom' => (function () use ($timezone) {
                $start = Carbon::parse($this->customStart ?: now($timezone)->startOfMonth()->format('Y-m-d'), $timezone)->startOfDay()->setTimezone('UTC');
                $end = Carbon::parse($this->customEnd ?: now($timezone)->format('Y-m-d'), $timezone)->endOfDay()->setTimezone('UTC');
                $days = max(1, $start->diffInDays($end) + 1);
                return [
                    $start,
                    $end,
                    $start->copy()->subDays($days),
                    $start->copy()->subSecond(),
                    "Periode {$this->customStart} s/d {$this->customEnd}",
                ];
            })(),
            default => [
                $now->copy()->startOfMonth()->setTimezone('UTC'),
                $now->copy()->endOfMonth()->setTimezone('UTC'),
                $now->copy()->subMonthNoOverflow()->startOfMonth()->setTimezone('UTC'),
                $now->copy()->subMonthNoOverflow()->endOfMonth()->setTimezone('UTC'),
                'Bulan Ini vs Bulan Lalu',
            ],
        };
    }

    public function render(MetricsService $metricsService)
    {
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';
        $scopedIds = ActiveAccount::accountIds();
        $startingCapital = (float) $user->tradingAccounts()->whereIn('id', $scopedIds)->sum('initial_balance');

        [$curStart, $curEnd, $prevStart, $prevEnd, $periodLabel] = $this->resolveDateRanges($tz);

        $currentTrades = Trade::with(['account', 'note.strategy'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->whereBetween('close_time', [$curStart, $curEnd])
            ->orderBy('close_time')
            ->get();

        $previousTrades = Trade::with(['account', 'note.strategy'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->whereBetween('close_time', [$prevStart, $prevEnd])
            ->orderBy('close_time')
            ->get();

        $cashFlows = BalanceTransaction::whereIn('account_id', $scopedIds)->get();

        $currentSummary = $metricsService->summarizeTrades($currentTrades, $startingCapital, $cashFlows, $curStart, $curEnd);
        $previousSummary = $metricsService->summarizeTrades($previousTrades, $startingCapital, $cashFlows, $prevStart, $prevEnd);

        $deltas = [
            'net_pnl' => MetricsService::deltaPercent($currentSummary['net_pnl'], $previousSummary['net_pnl']),
            'win_rate' => round($currentSummary['win_rate'] - $previousSummary['win_rate'], 1),
            'total_trades' => MetricsService::deltaPercent($currentSummary['total_trades'], $previousSummary['total_trades']),
            'expectancy' => MetricsService::deltaPercent($currentSummary['expectancy'], $previousSummary['expectancy']),
        ];

        $breakdowns = $metricsService->buildBreakdowns($currentTrades, $tz);

        return view('livewire.reports.reports-page', [
            'periodLabel' => $periodLabel,
            'currentSummary' => $currentSummary,
            'previousSummary' => $previousSummary,
            'deltas' => $deltas,
            'breakdowns' => $breakdowns,
            'curStartStr' => $curStart->copy()->setTimezone($tz)->format('Y-m-d'),
            'curEndStr' => $curEnd->copy()->setTimezone($tz)->format('Y-m-d'),
        ]);
    }
}