<?php

namespace Tests\Feature;

use App\Livewire\DailyJournal\DailyJournalPage;
use App\Livewire\Risk\RiskRulesPage;
use App\Models\Trade;
use App\Models\TradeNote;
use App\Models\TradingAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class M5AnalyticsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_access_all_analytics_reports_calendar_risk_and_daily_journal_pages(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'Primary M5 Account',
            'broker' => 'Exness',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 1000,
        ]);

        $t1 = Trade::create([
            'account_id' => $account->id,
            'symbol' => 'XAUUSD',
            'normalized_symbol' => 'XAUUSD',
            'direction' => 'buy',
            'open_time' => now('UTC')->subHours(3),
            'close_time' => now('UTC')->subHours(2),
            'entry_price' => 2640,
            'exit_price' => 2630,
            'lot' => 0.10,
            'pnl_net' => -100,
            'status' => 'closed',
        ]);
        TradeNote::create(['trade_id' => $t1->id, 'psychology' => 'calm', 'is_complete' => true]);

        // Trade kedua dibuka 10 menit setelah loss -> terdeteksi Revenge Trading
        $t2 = Trade::create([
            'account_id' => $account->id,
            'symbol' => 'XAUUSD',
            'normalized_symbol' => 'XAUUSD',
            'direction' => 'sell',
            'open_time' => now('UTC')->subHours(2)->addMinutes(10),
            'close_time' => now('UTC')->subHour(),
            'entry_price' => 2632,
            'exit_price' => 2640,
            'lot' => 0.10,
            'pnl_net' => -80,
            'status' => 'closed',
        ]);
        TradeNote::create(['trade_id' => $t2->id, 'psychology' => 'revenge', 'is_complete' => true]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Kurva Ekuitas');
        $this->actingAs($user)->get(route('reports.index'))->assertOk()->assertSee('Rekap & Laporan Performa');
        $this->actingAs($user)->get(route('reports.pdf'))->assertOk();
        $this->actingAs($user)->get(route('calendar.index'))->assertOk()->assertSee('Kalender PnL Heatmap');
        $this->actingAs($user)->get(route('analytics.psychology'))->assertOk()->assertSee('Detektor Revenge Trading');

        Livewire::actingAs($user)
            ->test(RiskRulesPage::class)
            ->set('accountId', $account->id)
            ->set('max_risk_per_trade_pct', '1.5')
            ->set('max_daily_loss_pct', '4.0')
            ->set('max_trades_per_day', '3')
            ->set('monthly_profit_target', '1000')
            ->call('saveRule');

        $this->assertDatabaseHas('risk_rules', [
            'account_id' => $account->id,
            'max_trades_per_day' => 3,
        ]);

        Livewire::actingAs($user)
            ->test(DailyJournalPage::class)
            ->set('date', '2026-12-13')
            ->set('market_bias', 'bullish')
            ->set('pre_market_plan', 'Fokus buy on pullback XAUUSD')
            ->set('post_market_review', 'Disiplin menunggu konfirmasi')
            ->call('saveJournal');

        $this->assertDatabaseHas('daily_journals', [
            'user_id' => $user->id,
            'market_bias' => 'bullish',
        ]);
    }
}