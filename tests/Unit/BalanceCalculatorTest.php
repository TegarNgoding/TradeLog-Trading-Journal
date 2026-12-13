<?php

namespace Tests\Unit;

use App\Models\BalanceTransaction;
use App\Models\Trade;
use App\Models\TradingAccount;
use App\Models\User;
use App\Services\BalanceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_calculates_chronological_balance_with_deposits_and_withdrawals(): void
    {
        $user = User::factory()->create();
        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'Test Account',
            'broker' => 'Exness',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 1000,
        ]);

        // Trade 1: Win +100 -> saldo 1100
        $trade1 = Trade::create([
            'account_id' => $account->id,
            'symbol' => 'XAUUSD',
            'direction' => 'buy',
            'open_time' => '2026-12-01 08:00:00',
            'close_time' => '2026-12-01 09:00:00',
            'entry_price' => 2600,
            'exit_price' => 2610,
            'sl' => 2595, // risk = 5 * 100 * 0.1 = 50 USD -> R = 100/50 = 2.0R
            'lot' => 0.10,
            'pnl_net' => 100,
            'status' => 'closed',
        ]);

        // Deposit +500 pada 2 Des -> saldo menjadi 1600 sebelum Trade 2
        BalanceTransaction::create([
            'account_id' => $account->id,
            'type' => 'deposit',
            'amount' => 500,
            'occurred_at' => '2026-12-02 10:00:00',
        ]);

        // Trade 2: Loss -40 -> saldo 1560 (bukan 1060)
        $trade2 = Trade::create([
            'account_id' => $account->id,
            'symbol' => 'XAUUSD',
            'direction' => 'sell',
            'open_time' => '2026-12-03 08:00:00',
            'close_time' => '2026-12-03 09:00:00',
            'entry_price' => 2620,
            'exit_price' => 2624,
            'sl' => 2624, // risk = 4 * 100 * 0.1 = 40 USD -> R = -40/40 = -1.0R
            'lot' => 0.10,
            'pnl_net' => -40,
            'status' => 'closed',
        ]);

        // Withdraw -200 pada 4 Des -> saldo akhir 1360
        BalanceTransaction::create([
            'account_id' => $account->id,
            'type' => 'withdrawal',
            'amount' => 200,
            'occurred_at' => '2026-12-04 10:00:00',
        ]);

        $calculator = new BalanceCalculator();
        $calculator->recalculateAccount($account);

        $trade1->refresh();
        $trade2->refresh();

        $this->assertEquals(1, $trade1->trade_no);
        $this->assertEquals('1100.00000', $trade1->balance_after);
        $this->assertEquals('50.00000', $trade1->risk_amount);
        $this->assertEquals('2.00000', $trade1->r_multiple);
        $this->assertEquals('win', $trade1->result);

        $this->assertEquals(2, $trade2->trade_no);
        $this->assertEquals('1560.00000', $trade2->balance_after);
        $this->assertEquals('-1.00000', $trade2->r_multiple);
        $this->assertEquals('loss', $trade2->result);

        $this->assertEquals('1360.00000', $calculator->currentBalance($account));
    }

    public function test_breakeven_classification_within_zero_point_one_percent(): void
    {
        $user = User::factory()->create();
        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'BE Test',
            'broker' => 'IC Markets',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 1000, // 0.1% = 1.00 USD
        ]);

        $trade = Trade::create([
            'account_id' => $account->id,
            'symbol' => 'EURUSD',
            'direction' => 'buy',
            'open_time' => '2026-12-01 08:00:00',
            'close_time' => '2026-12-01 08:30:00',
            'entry_price' => 1.05000,
            'exit_price' => 1.05008,
            'lot' => 0.10,
            'pnl_net' => 0.80, // <= 1.00 USD -> breakeven
            'status' => 'closed',
        ]);

        (new BalanceCalculator())->recalculateAccount($account);
        $this->assertEquals('breakeven', $trade->fresh()->result);
    }
}