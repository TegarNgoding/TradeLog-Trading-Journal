<?php

namespace Database\Seeders;

use App\Models\BalanceTransaction;
use App\Models\Strategy;
use App\Models\Tag;
use App\Models\Trade;
use App\Models\TradeNote;
use App\Models\TradingAccount;
use App\Models\User;
use App\Services\BalanceCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(BalanceCalculator $calculator): void
    {
        $user = User::firstOrCreate(
            ['email' => 'trader@tradelog.id'],
            [
                'name' => 'Tegar Trader',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'timezone' => 'Asia/Jakarta',
                'base_currency' => 'USD',
                'theme' => 'dark',
            ]
        );

        $defaultStrategies = [
            ['name' => 'Breakout & Retest', 'color' => '#6366f1'],
            ['name' => 'Supply & Demand', 'color' => '#10b981'],
            ['name' => 'Trend Following EMA', 'color' => '#0ea5e9'],
        ];

        $strategies = [];
        foreach ($defaultStrategies as $strategy) {
            $strategies[] = Strategy::firstOrCreate(
                ['user_id' => $user->id, 'name' => $strategy['name']],
                ['color' => $strategy['color']]
            );
        }

        $defaultTags = [
            ['name' => 'Entry terlalu cepat', 'type' => 'mistake', 'color' => '#ef4444'],
            ['name' => 'Tidak pakai SL', 'type' => 'mistake', 'color' => '#dc2626'],
            ['name' => 'Over-lot / Over-risk', 'type' => 'mistake', 'color' => '#f97316'],
            ['name' => 'Geser SL menjauh', 'type' => 'mistake', 'color' => '#e11d48'],
        ];

        foreach ($defaultTags as $tag) {
            Tag::firstOrCreate(
                ['user_id' => $user->id, 'name' => $tag['name']],
                ['type' => $tag['type'], 'color' => $tag['color']]
            );
        }

        $account = TradingAccount::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Exness Raw Utama'],
            [
                'broker' => 'Exness',
                'platform' => 'MT5',
                'login' => '88102934',
                'server' => 'Exness-MT5Real7',
                'currency' => 'USD',
                'initial_balance' => 1000.00000,
                'connection_method' => 'metaapi',
                'status' => 'connected',
                'last_synced_at' => now(),
            ]
        );

        if ($account->trades()->count() === 0) {
            BalanceTransaction::create([
                'account_id' => $account->id,
                'type' => 'deposit',
                'amount' => 500.00000,
                'occurred_at' => now('UTC')->subDays(4),
                'note' => 'Topup modal awal sesi Desember',
                'source' => 'manual',
            ]);

            $t1 = Trade::create([
                'account_id' => $account->id,
                'external_position_id' => 'DEMO-1001',
                'symbol' => 'XAUUSD',
                'direction' => 'buy',
                'open_time' => now('UTC')->subDays(3)->setTime(8, 15),
                'close_time' => now('UTC')->subDays(3)->setTime(10, 40),
                'entry_price' => 2640.00,
                'exit_price' => 2652.00,
                'sl' => 2635.00,
                'tp' => 2655.00,
                'lot' => 0.05,
                'commission' => -0.35,
                'swap' => 0,
                'pnl_net' => 59.65,
                'source' => 'manual',
                'status' => 'closed',
            ]);
            TradeNote::create([
                'trade_id' => $t1->id,
                'psychology' => 'calm',
                'psychology_score' => 5,
                'strategy_id' => $strategies[0]->id,
                'entry_reason' => 'Breakout resistance sesi London diikuti retest bersih di M15.',
                'reflection' => 'Eksekusi sabar menunggu retest, SL terjaga ketat.',
                'is_complete' => true,
            ]);

            $t2 = Trade::create([
                'account_id' => $account->id,
                'external_position_id' => 'DEMO-1002',
                'symbol' => 'EURUSD',
                'direction' => 'sell',
                'open_time' => now('UTC')->subDays(2)->setTime(13, 30),
                'close_time' => now('UTC')->subDays(2)->setTime(14, 10),
                'entry_price' => 1.05500,
                'exit_price' => 1.05700,
                'sl' => 1.05700,
                'tp' => 1.05000,
                'lot' => 0.10,
                'commission' => -0.70,
                'swap' => 0,
                'pnl_net' => -20.70,
                'source' => 'manual',
                'status' => 'closed',
            ]);
            TradeNote::create([
                'trade_id' => $t2->id,
                'psychology' => 'fomo',
                'psychology_score' => 2,
                'strategy_id' => $strategies[1]->id,
                'entry_reason' => 'Masuk terburu-buru sebelum candle H1 tutup saat rilis berita US.',
                'reflection' => 'Hindari entry 15 menit menjelang news berdampak tinggi.',
                'is_complete' => true,
            ]);

            $t3 = Trade::create([
                'account_id' => $account->id,
                'external_position_id' => 'DEMO-1003',
                'symbol' => 'XAUUSD',
                'direction' => 'sell',
                'open_time' => now('UTC')->subDay()->setTime(15, 0),
                'close_time' => now('UTC')->subDay()->setTime(16, 25),
                'entry_price' => 2660.00,
                'exit_price' => 2648.00,
                'sl' => 2665.00,
                'tp' => 2645.00,
                'lot' => 0.05,
                'commission' => -0.35,
                'swap' => 0,
                'pnl_net' => 59.65,
                'source' => 'manual',
                'status' => 'closed',
            ]);
            TradeNote::create([
                'trade_id' => $t3->id,
                'is_complete' => false,
            ]);

            $calculator->recalculateAccount($account);
        }
    }
}