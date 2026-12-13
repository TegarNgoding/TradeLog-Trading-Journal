<?php

namespace App\Jobs;

use App\Models\TradingAccount;
use App\Services\Sync\TradeSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncTradingAccountJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Exponential backoff (detik) saat broker/API sementara gagal.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function __construct(
        public TradingAccount $account
    ) {}

    public function handle(TradeSyncService $syncService): void
    {
        if (! $this->account->is_sync_enabled || $this->account->connection_method !== 'metaapi') {
            return;
        }

        $syncService->syncAccount($this->account);
    }
}