<?php

namespace App\Console\Commands;

use App\Jobs\SyncTradingAccountJob;
use App\Models\TradingAccount;
use Illuminate\Console\Command;

class DispatchAccountSyncsCommand extends Command
{
    protected $signature = 'tradelog:sync-accounts';

    protected $description = 'Jadwalkan sinkronisasi otomatis akun MT4/MT5 yang sudah melewati intervalnya';

    public function handle(): int
    {
        $accounts = TradingAccount::where('is_sync_enabled', true)
            ->where('connection_method', 'metaapi')
            ->get();

        $dispatched = 0;

        foreach ($accounts as $account) {
            $interval = max(1, (int) ($account->sync_interval_minutes ?: 5));
            $due = $account->last_synced_at === null
                || $account->last_synced_at->lte(now()->subMinutes($interval));

            if ($due) {
                SyncTradingAccountJob::dispatch($account);
                $dispatched++;
            }
        }

        $this->info("Dispatched {$dispatched} account sync job(s).");

        return self::SUCCESS;
    }
}