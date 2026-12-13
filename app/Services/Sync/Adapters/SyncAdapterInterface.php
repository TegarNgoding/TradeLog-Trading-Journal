<?php

namespace App\Services\Sync\Adapters;

use App\Models\TradingAccount;

interface SyncAdapterInterface
{
    /**
     * Mengambil dan menormalkan data deal tertutup serta operasi saldo dari sumber eksternal.
     *
     * @param  TradingAccount  $account
     * @param  array<string, mixed>  $context
     * @return array{
     *     deals: array<int, array<string, mixed>>,
     *     balance_ops: array<int, array<string, mixed>>,
     *     message: string
     * }
     */
    public function fetch(TradingAccount $account, array $context = []): array;
}