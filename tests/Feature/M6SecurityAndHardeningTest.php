<?php

namespace Tests\Feature;

use App\Models\Trade;
use App\Models\TradeScreenshot;
use App\Models\TradingAccount;
use App\Models\User;
use Database\Seeders\DemoTradingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class M6SecurityAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_strict_multi_tenant_isolation_blocks_cross_user_access(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $intruder = User::factory()->create(['email_verified_at' => now()]);

        $account = TradingAccount::create([
            'user_id' => $owner->id,
            'name' => 'Private Live Account',
            'broker' => 'Exness',
            'platform' => 'MT5',
            'currency' => 'USD',
            'initial_balance' => 5000,
        ]);

        $trade = Trade::create([
            'account_id' => $account->id,
            'symbol' => 'XAUUSD',
            'normalized_symbol' => 'XAUUSD',
            'direction' => 'buy',
            'open_time' => now('UTC')->subHour(),
            'close_time' => now('UTC'),
            'entry_price' => 2650,
            'exit_price' => 2660,
            'lot' => 0.10,
            'pnl_net' => 100,
            'status' => 'closed',
        ]);

        Storage::disk('local')->put('screenshots/secret-chart.png', 'fake-image-bytes');
        $screenshot = TradeScreenshot::create([
            'trade_id' => $trade->id,
            'file_path' => 'screenshots/secret-chart.png',
            'caption' => 'Setup rahasia',
        ]);

        // Intruder tidak boleh bisa melihat detail trade maupun file screenshot milik Owner
        $this->actingAs($intruder)
            ->get(route('journal.show', $trade))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->get(route('screenshots.show', $screenshot))
            ->assertForbidden();

        // Owner sah dapat mengakses keduanya
        $this->actingAs($owner)
            ->get(route('journal.show', $trade))
            ->assertOk();

        $this->actingAs($owner)
            ->get(route('screenshots.show', $screenshot))
            ->assertOk();
    }

    public function test_security_headers_are_attached_to_web_responses(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_demo_trading_seeder_populates_complete_dataset(): void
    {
        $this->seed(DemoTradingSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'demo@tradelog.test']);
        $this->assertEquals(2, TradingAccount::count());
        $this->assertEquals(16, Trade::count());
    }
}