<?php

namespace Database\Seeders;

use App\Models\BalanceTransaction;
use App\Models\DailyJournal;
use App\Models\RiskRule;
use App\Models\Strategy;
use App\Models\Tag;
use App\Models\Trade;
use App\Models\TradeNote;
use App\Models\TradingAccount;
use App\Models\User;
use App\Services\BalanceCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoTradingSeeder extends Seeder
{
    public function run(BalanceCalculator $calculator): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@tradelog.test'],
            [
                'name' => 'Demo Trader Pro',
                'password' => Hash::make('Password123!'),
                'email_verified_at' => now(),
                'timezone' => 'Asia/Jakarta',
                'base_currency' => 'USD',
                'theme' => 'dark',
                'notify_email_new_trade' => true,
            ]
        );

        $liveAccount = TradingAccount::updateOrCreate(
            ['user_id' => $user->id, 'name' => 'Exness Pro Live'],
            [
                'broker' => 'Exness',
                'platform' => 'MT5',
                'login' => '88412091',
                'server' => 'Exness-MT5Real12',
                'currency' => 'USD',
                'initial_balance' => 2000.00,
                'connection_method' => 'ea_webhook',
                'webhook_token' => 'demo-webhook-token-tradelog-2026',
                'status' => 'connected',
                'is_sync_enabled' => true,
                'last_synced_at' => now()->subMinutes(12),
            ]
        );

        $propAccount = TradingAccount::updateOrCreate(
            ['user_id' => $user->id, 'name' => 'FTMO 10K Challenge'],
            [
                'broker' => 'FTMO',
                'platform' => 'MT5',
                'login' => '51092344',
                'server' => 'FTMO-Demo2',
                'currency' => 'USD',
                'initial_balance' => 10000.00,
                'connection_method' => 'statement_import',
                'status' => 'connected',
                'is_sync_enabled' => true,
            ]
        );

        $sBreakout = Strategy::firstOrCreate(['user_id' => $user->id, 'name' => 'London Session Breakout'], ['description' => 'Breakout range Asia pada pembukaan sesi London']);
        $sPullback = Strategy::firstOrCreate(['user_id' => $user->id, 'name' => 'SMC Orderblock Pullback'], ['description' => 'Retest area demand/supply H1 konfirmasi M15']);
        $sScalp = Strategy::firstOrCreate(['user_id' => $user->id, 'name' => 'NY Overlap Momentum'], ['description' => 'Entry searah tren utama saat overlap London–New York']);

        $tagAPlus = Tag::firstOrCreate(['user_id' => $user->id, 'name' => 'A+ Setup'], ['color' => '#10b981']);
        $tagNews = Tag::firstOrCreate(['user_id' => $user->id, 'name' => 'High Impact News'], ['color' => '#f59e0b']);
        $tagEarly = Tag::firstOrCreate(['user_id' => $user->id, 'name' => 'Early Exit'], ['color' => '#6366f1']);

        RiskRule::updateOrCreate(
            ['account_id' => $liveAccount->id],
            [
                'max_risk_per_trade_pct' => 1.50,
                'max_daily_loss_pct' => 4.00,
                'max_trades_per_day' => 4,
                'monthly_profit_target' => 800.00,
                'is_active' => true,
            ]
        );

        BalanceTransaction::firstOrCreate(
            ['account_id' => $liveAccount->id, 'external_ref' => 'DEMO-DEP-01'],
            [
                'type' => 'deposit',
                'amount' => 500.00,
                'occurred_at' => now('UTC')->subDays(12),
                'note' => 'Top up modal sesi Desember',
            ]
        );

        $samples = [
            ['XAUUSD', 'buy', 0.10, 2635.00, 2648.50, 135.00, -0.70, $sPullback->id, 'calm', true, 18],
            ['EURUSD', 'sell', 0.25, 1.05600, 1.05250, 87.50, -1.75, $sBreakout->id, 'confident', true, 16],
            ['XAUUSD', 'sell', 0.10, 2652.00, 2658.00, -60.00, -0.70, $sScalp->id, 'fomo', true, 15],
            ['GBPUSD', 'buy', 0.20, 1.26800, 1.27350, 110.00, -1.40, $sPullback->id, 'calm', true, 13],
            ['USDJPY', 'buy', 0.20, 151.200, 151.850, 85.80, -1.40, $sBreakout->id, 'confident', true, 11],
            ['XAUUSD', 'buy', 0.15, 2640.00, 2633.00, -105.00, -1.05, $sScalp->id, 'anxious', true, 9],
            ['XAUUSD', 'sell', 0.15, 2631.50, 2637.00, -82.50, -1.05, $sScalp->id, 'revenge', true, 9],
            ['EURUSD', 'buy', 0.30, 1.04900, 1.05420, 156.00, -2.10, $sPullback->id, 'calm', true, 7],
            ['GBPUSD', 'sell', 0.20, 1.27500, 1.26900, 120.00, -1.40, $sBreakout->id, 'confident', true, 5],
            ['XAUUSD', 'buy', 0.15, 2644.00, 2659.00, 225.00, -1.05, $sPullback->id, 'calm', true, 3],
            ['USDJPY', 'sell', 0.20, 152.400, 151.750, 85.50, -1.40, $sBreakout->id, 'calm', true, 2],
            ['XAUUSD', 'buy', 0.10, 2656.00, 2663.50, 75.00, -0.70, $sScalp->id, 'confident', false, 1],
        ];

        foreach ($samples as $idx => [$sym, $dir, $lot, $entry, $exit, $gross, $comm, $stratId, $psych, $complete, $daysAgo]) {
            $closeTime = now('UTC')->subDays($daysAgo)->setTime(14, 30)->addMinutes($idx * 15);
            $openTime = $closeTime->copy()->subMinutes(55);

            $trade = Trade::updateOrCreate(
                ['account_id' => $liveAccount->id, 'external_position_id' => 'DEMO-POS-'.($idx + 1)],
                [
                    'symbol' => $sym,
                    'normalized_symbol' => BalanceCalculator::normalizeSymbol($sym),
                    'direction' => $dir,
                    'open_time' => $openTime,
                    'close_time' => $closeTime,
                    'entry_price' => $entry,
                    'exit_price' => $exit,
                    'lot' => $lot,
                    'commission' => $comm,
                    'swap' => 0,
                    'pnl_net' => $gross + $comm,
                    'risk_amount' => 35.00,
                    'source' => 'ea_webhook',
                    'status' => 'closed',
                ]
            );

TradeNote::updateOrCreate(
                ['trade_id' => $trade->id],
                [
                    'strategy_id' => $stratId,
                    'psychology' => $psych,
                    'entry_reason' => $complete ? 'Konfirmasi struktur market H1 dan retest level kunci dengan rasio RR minimal 1:2.' : null,
                    'reflection' => $complete ? ($gross >= 0 ? 'Eksekusi sabar sesuai trading plan.' : 'Terlalu terburu-buru masuk sebelum candle tutup.') : null,
                    'is_complete' => $complete,
                ]
            );

            $trade->tags()->sync($gross >= 0 ? [$tagAPlus->id] : [$tagEarly->id]);
        }

        // 4 trade pada akun FTMO Challenge
        for ($i = 1; $i <= 4; $i++) {
            $closeTime = now('UTC')->subDays($i * 2)->setTime(15, 0);
            $pnl = $i === 2 ? -120.00 : (180.00 * $i);
            $t = Trade::updateOrCreate(
                ['account_id' => $propAccount->id, 'external_position_id' => "FTMO-{$i}"],
                [
                    'symbol' => 'EURUSD',
                    'normalized_symbol' => 'EURUSD',
                    'direction' => $i % 2 === 0 ? 'sell' : 'buy',
                    'open_time' => $closeTime->copy()->subHour(),
                    'close_time' => $closeTime,
                    'entry_price' => 1.05100,
                    'exit_price' => 1.05450,
                    'lot' => 0.50,
                    'commission' => -3.50,
                    'swap' => 0,
                    'pnl_net' => $pnl,
                    'risk_amount' => 100.00,
                    'source' => 'statement_import',
                    'status' => 'closed',
                ]
            );

TradeNote::updateOrCreate(
                ['trade_id' => $t->id],
                [
                    'strategy_id' => $sBreakout->id,
                    'psychology' => 'calm',
                    'entry_reason' => 'Breakout sesi London dengan volume konfirmasi.',
                    'reflection' => 'Manajemen risiko terkendali 1%.',
                    'is_complete' => true,
                ]
            );
            $t->tags()->sync([$tagNews->id]);
        }

        DailyJournal::updateOrCreate(
            ['user_id' => $user->id, 'date' => now('Asia/Jakarta')->format('Y-m-d')],
            [
                'account_id' => $liveAccount->id,
                'journal_date' => now('Asia/Jakarta')->format('Y-m-d'),
                'market_bias' => 'bullish',
                'pre_market_plan' => 'Fokus cari peluang buy XAUUSD di area demand 2642–2645 menjelang sesi New York.',
                'post_market_review' => 'Disiplin menunggu konfirmasi M15 dan tidak overtrade.',
                'lessons_learned' => 'Kualitas setup jauh lebih penting daripada frekuensi transaksi.',
                'mood_score' => 5,
            ]
        );

        $calculator->recalculateAccount($liveAccount);
        $calculator->recalculateAccount($propAccount);
    }
}