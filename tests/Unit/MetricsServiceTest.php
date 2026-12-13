<?php

namespace Tests\Unit;

use App\Models\BalanceTransaction;
use App\Models\Trade;
use App\Services\BalanceCalculator;
use App\Services\MetricsService;
use Carbon\Carbon;
use Tests\TestCase;

class MetricsServiceTest extends TestCase
{
    public function test_it_calculates_profit_factor_expectancy_and_max_drawdown(): void
    {
        $service = new MetricsService(new BalanceCalculator());

        $trades = collect([
            new Trade(['entry_price' => 1.10, 'lot' => 0.1, 'pnl_net' => 200, 'close_time' => Carbon::parse('2026-12-01 10:00:00')]),
            new Trade(['entry_price' => 1.10, 'lot' => 0.1, 'pnl_net' => -80, 'close_time' => Carbon::parse('2026-12-02 10:00:00')]),
            new Trade(['entry_price' => 1.10, 'lot' => 0.1, 'pnl_net' => -70, 'close_time' => Carbon::parse('2026-12-03 10:00:00')]),
            new Trade(['entry_price' => 1.10, 'lot' => 0.1, 'pnl_net' => 250, 'close_time' => Carbon::parse('2026-12-04 10:00:00')]),
        ]);

        $summary = $service->summarizeTrades($trades, 1000.0);

        $this->assertEquals(50.0, $summary['win_rate']);
        $this->assertEquals(3.0, $summary['profit_factor']);
        $this->assertEquals(75.0, $summary['expectancy']);
        $this->assertEquals(150.0, $summary['max_drawdown_amount']);
        $this->assertEquals(12.5, $summary['max_drawdown_pct']);
    }

    public function test_time_weighted_return_is_unaffected_by_mid_period_deposit(): void
    {
        $service = new MetricsService(new BalanceCalculator());

        $trades = collect([
            new Trade(['entry_price' => 2600, 'lot' => 0.1, 'pnl_net' => 100, 'close_time' => Carbon::parse('2026-12-02 10:00:00')]),
            new Trade(['entry_price' => 2600, 'lot' => 0.1, 'pnl_net' => 200, 'close_time' => Carbon::parse('2026-12-05 10:00:00')]),
        ]);

        $cashFlows = collect([
            new BalanceTransaction(['type' => 'deposit', 'amount' => 900, 'occurred_at' => Carbon::parse('2026-12-03 10:00:00')]),
        ]);

        $twr = $service->calculateTimeWeightedReturn($trades, $cashFlows, 1000.0);
        $this->assertEquals(21.0, $twr);
    }
}