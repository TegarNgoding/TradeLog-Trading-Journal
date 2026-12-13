<?php

namespace Tests\Feature;

use App\Livewire\Accounts\AccountsPage;
use App\Livewire\Balance\BalanceTransactionsPage;
use App\Livewire\Journal\JournalIndexPage;
use App\Livewire\Journal\QuickFillPage;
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

    public function test_user_can_create_trading_account_with_encrypted_credentials(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        Livewire::actingAs($user)
            ->test(AccountsPage::class)
            ->call('openCreateModal')
            ->set('name', 'Akun Utama')
            ->set('broker', 'Exness')
            ->set('platform', 'MT5')
            ->set('login', '12345678')
            ->set('server', 'Exness-MT5Real')
            ->set('currency', 'USD')
            ->set('initial_balance', '2000')
            ->set('connection_method', 'metaapi')
            ->set('investor_password', 'RahasiaInvestor99')
            ->call('saveAccount');

        $account = TradingAccount::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals('RahasiaInvestor99', $account->credentials_encrypted['investor_password']);

        // Pastikan investor password tidak pernah tampil di UI
        $this->actingAs($user)
            ->get(route('accounts.index'))
            ->assertOk()
            ->assertSee('Akun Utama')
            ->assertDontSee('RahasiaInvestor99');
    }

    public function test_manual_trade_deposit_and_quick_fill_flow(): void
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

        // 3. Lengkapi via Quick Fill
        Livewire::actingAs($user)
            ->test(QuickFillPage::class)
            ->set('psychology', 'calm')
            ->set('psychology_score', 5)
            ->set('entry_reason', 'Breakout struktur H1')
            ->set('reflection', 'Sesuai trading plan')
            ->call('saveAndNext');

        $this->assertTrue($trade->note->fresh()->is_complete);

        // 4. Controlled Override mencatat audit log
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