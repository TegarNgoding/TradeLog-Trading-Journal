<?php

namespace Tests\Feature;

use App\Livewire\Balance\BalanceTransactionsPage;
use App\Livewire\Journal\JournalIndexPage;
use App\Livewire\Journal\TradeDetailPage;
use App\Models\Trade;
use App\Models\TradingAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class M2CoreJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_account_and_quick_fill_pages_are_not_available_or_linked(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Quick Fill')
            ->assertDontSee('Akun &amp; Sinkronisasi');

        $this->get('/quick-fill')->assertNotFound();
        $this->get('/accounts')->assertNotFound();
    }

    public function test_user_can_record_a_manual_trade_and_balance_transaction(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'Demo MT5',
            'broker' => 'Exness',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 1000,
        ]);

        // 1. Catat Deposit +500
        Livewire::actingAs($user)
            ->test(BalanceTransactionsPage::class)
            ->set('account_id', $account->id)
            ->set('type', 'deposit')
            ->set('amount', '500')
            ->set('occurred_at', '2026-12-10 09:00')
            ->call('saveTransaction');

        // 2. Tambah trade manual tanpa catatan lengkap
        Livewire::actingAs($user)
            ->test(JournalIndexPage::class)
            ->call('openManualTradeModal')
            ->set('manual_account_id', $account->id)
            ->set('manual_status', 'closed')
            ->set('manual_symbol', 'XAUUSD')
            ->set('manual_direction', 'buy')
            ->set('manual_open_time', '2026-12-10 10:00')
            ->set('manual_close_time', '2026-12-10 11:00')
            ->set('manual_entry_price', '2650')
            ->set('manual_exit_price', '2660')
            ->set('manual_sl', '2645')
            ->set('manual_lot', '0.10')
            ->set('manual_gross_profit', '100')
            ->call('saveManualTrade');

        $trade = Trade::where('account_id', $account->id)->firstOrFail();
        $this->assertEquals('1600.00000', $trade->balance_after);
        $this->assertFalse($trade->note->is_complete);

        // Controlled Override mencatat audit log
        Livewire::actingAs($user)
            ->test(TradeDetailPage::class, ['trade' => $trade])
            ->call('openOverrideModal')
            ->set('override_reason', 'Koreksi komisi manual')
            ->set('ov_pnl_net', '95')
            ->call('applyControlledOverride');

        $this->assertEquals('1595.00000', $trade->fresh()->balance_after);
        $this->assertDatabaseHas('audit_logs', [
            'entity' => 'trade',
            'entity_id' => $trade->id,
        ]);
    }
}
