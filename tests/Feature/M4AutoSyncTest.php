<?php

namespace Tests\Feature;

use App\Livewire\Accounts\AccountsPage;
use App\Models\BalanceTransaction;
use App\Models\SyncLog;
use App\Models\Trade;
use App\Models\TradingAccount;
use App\Models\User;
use App\Notifications\NewTradeNeedsJournalingNotification;
use App\Services\Sync\TradeSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class M4AutoSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_ea_webhook_endpoint_validates_token_creates_trade_and_blocks_duplicates(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'notify_email_new_trade' => true,
        ]);

        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'EA Live MT5',
            'broker' => 'Exness',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 1000,
            'connection_method' => 'ea_webhook',
            'webhook_token' => 'secret-webhook-token-12345',
            'is_sync_enabled' => true,
        ]);

        // Token salah -> 401
        $this->postJson(route('api.webhook.mt'), [], ['X-Webhook-Token' => 'wrong-token'])
            ->assertStatus(401);

        $payload = [
            'trades' => [
                [
                    'position_id' => '987654321',
                    'symbol' => 'XAUUSDm',
                    'direction' => 'buy',
                    'open_time' => '2026-12-10 09:00:00',
                    'close_time' => '2026-12-10 10:15:00',
                    'entry_price' => 2645.00,
                    'exit_price' => 2655.00,
                    'lot' => 0.10,
                    'profit' => 100.00,
                    'commission' => -0.70,
                    'swap' => 0.00,
                ],
            ],
        ];

        // Kirim pertama -> sukses & masuk antrean Quick Fill (is_complete = false)
        $this->postJson(route('api.webhook.mt'), $payload, ['X-Webhook-Token' => 'secret-webhook-token-12345'])
            ->assertOk()
            ->assertJson(['ok' => true, 'trades_added' => 1]);

        $trade = Trade::where('account_id', $account->id)->firstOrFail();
        $this->assertEquals('XAUUSD', $trade->normalized_symbol);
        $this->assertEquals('ea_webhook', $trade->source);
        $this->assertEquals('1099.30000', $trade->balance_after);
        $this->assertFalse($trade->note->is_complete);

        Notification::assertSentTo($user, NewTradeNeedsJournalingNotification::class);

        // Kirim ulang payload yang sama -> diabaikan (trades_added = 0)
        $this->postJson(route('api.webhook.mt'), $payload, ['X-Webhook-Token' => 'secret-webhook-token-12345'])
            ->assertOk()
            ->assertJson(['ok' => true, 'trades_added' => 0]);

        $this->assertEquals(1, Trade::where('account_id', $account->id)->count());
    }

    public function test_metaapi_adapter_syncs_deals_and_broker_balance_operations(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'MetaApi Cloud Account',
            'broker' => 'IC Markets',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 500,
            'connection_method' => 'metaapi',
            'credentials_encrypted' => [
                'metaapi_token' => 'fake-metaapi-jwt',
                'metaapi_account_id' => 'meta-uuid-001',
            ],
            'is_sync_enabled' => true,
        ]);

        Http::fake([
            '*history-deals*' => Http::response([
                [
                    'id' => 'deal-bal-1',
                    'type' => 'DEAL_TYPE_BALANCE',
                    'profit' => 500.00,
                    'time' => '2026-12-09T08:00:00.000Z',
                    'comment' => 'Deposit via Broker',
                ],
                [
                    'id' => 'deal-trade-1',
                    'positionId' => 'POS-555',
                    'symbol' => 'EURUSD',
                    'type' => 'DEAL_TYPE_SELL',
                    'entryType' => 'DEAL_ENTRY_OUT',
                    'openTime' => '2026-12-10T12:00:00.000Z',
                    'time' => '2026-12-10T13:30:00.000Z',
                    'openPrice' => 1.05000,
                    'price' => 1.05400,
                    'volume' => 0.10,
                    'profit' => 40.00,
                    'commission' => -0.70,
                    'swap' => 0.00,
                ],
            ], 200),
        ]);

        $log = app(TradeSyncService::class)->syncAccount($account);

        $this->assertEquals('success', $log->status);
        $this->assertEquals(1, $log->trades_added);
        $this->assertEquals(1, BalanceTransaction::where('account_id', $account->id)->count());

        $trade = Trade::where('account_id', $account->id)->firstOrFail();
        // Saldo awal 500 + deposit 500 + PnL 39.30 = 1039.30
        $this->assertEquals('1039.30000', $trade->balance_after);
    }

    public function test_html_statement_import_and_scheduler_dispatch(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $account = TradingAccount::create([
            'user_id' => $user->id,
            'name' => 'MT4 Statement Account',
            'broker' => 'XM',
            'platform' => 'MT4',
            'currency' => 'USD',
            'initial_balance' => 1000,
            'connection_method' => 'statement_import',
        ]);

        $html = <<<HTML
        <table>
            <tr>
                <td>2026.12.11 09:00:00</td><td>100231</td><td>GBPUSD</td><td>buy</td><td>0.20</td>
                <td>1.27000</td><td>1.26500</td><td>1.28000</td><td>2026.12.11 11:20:00</td>
                <td>1.27500</td><td>-1.40</td><td>0.00</td><td>100.00</td>
            </tr>
        </table>
        HTML;

        $file = UploadedFile::fake()->createWithContent('Statement.html', $html);

        Livewire::actingAs($user)
            ->test(AccountsPage::class)
            ->call('openStatementModal', $account->id)
            ->set('statementFile', $file)
            ->call('uploadStatement');

        $this->assertDatabaseHas('trades', [
            'account_id' => $account->id,
            'external_position_id' => 'STMT-100231',
            'symbol' => 'GBPUSD',
            'source' => 'statement_import',
        ]);

        $this->artisan('tradelog:sync-accounts')->assertSuccessful();
        $this->assertTrue(SyncLog::where('account_id', $account->id)->exists());
    }
}