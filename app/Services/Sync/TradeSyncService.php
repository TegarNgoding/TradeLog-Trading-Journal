<?php

namespace App\Services\Sync;

use App\Models\BalanceTransaction;
use App\Models\SyncLog;
use App\Models\Trade;
use App\Models\TradeNote;
use App\Models\TradingAccount;
use App\Notifications\NewTradeNeedsJournalingNotification;
use App\Services\BalanceCalculator;
use App\Services\ImportService;
use App\Services\Sync\Adapters\EaWebhookAdapter;
use App\Services\Sync\Adapters\MetaApiAdapter;
use App\Services\Sync\Adapters\StatementImportAdapter;
use App\Services\Sync\Adapters\SyncAdapterInterface;
use Illuminate\Support\Collection;
use RuntimeException;
use Throwable;

class TradeSyncService
{
    public function __construct(
        protected BalanceCalculator $calculator,
        protected ImportService $importService,
        protected MetaApiAdapter $metaApiAdapter,
        protected EaWebhookAdapter $eaWebhookAdapter,
        protected StatementImportAdapter $statementImportAdapter,
    ) {}

    /**
     * Sinkronisasi satu akun trading menggunakan adapter yang sesuai.
     *
     * @param  array<string, mixed>  $context
     */
    public function syncAccount(TradingAccount $account, array $context = []): SyncLog
    {
        $startedAt = now();

        try {
            $adapter = $this->resolveAdapter($account->connection_method);
            $result = $adapter->fetch($account, $context);

            $newTrades = collect();
            $balanceAdded = 0;

            foreach ($result['balance_ops'] as $op) {
                $exists = BalanceTransaction::where('account_id', $account->id)
                    ->where('external_ref', $op['external_ref'])
                    ->exists();

                if (! $exists) {
                    BalanceTransaction::create([
                        'account_id' => $account->id,
                        'type' => $op['type'],
                        'amount' => $op['amount'],
                        'occurred_at' => $op['occurred_at'],
                        'note' => $op['note'],
                        'external_ref' => $op['external_ref'],
                    ]);
                    $balanceAdded++;
                }
            }

            foreach ($result['deals'] as $deal) {
                if ($this->isDuplicateTrade($account, $deal)) {
                    continue;
                }

                $trade = Trade::create([
                    'account_id' => $account->id,
                    'external_position_id' => $deal['external_position_id'],
                    'symbol' => $deal['symbol'],
                    'normalized_symbol' => BalanceCalculator::normalizeSymbol($deal['symbol']),
                    'direction' => $deal['direction'],
                    'open_time' => $deal['open_time'],
                    'close_time' => $deal['close_time'],
                    'entry_price' => $deal['entry_price'],
                    'exit_price' => $deal['exit_price'],
                    'tp' => $deal['tp'],
                    'sl' => $deal['sl'],
                    'initial_sl' => $deal['sl'],
                    'lot' => $deal['lot'],
                    'commission' => $deal['commission'],
                    'swap' => $deal['swap'],
                    'pnl_net' => $deal['pnl_net'],
                    'source' => $deal['source'],
                    'status' => 'closed',
                ]);

                TradeNote::create([
                    'trade_id' => $trade->id,
                    'is_complete' => false,
                ]);

                $newTrades->push($trade);
            }

            if ($newTrades->isNotEmpty() || $balanceAdded > 0) {
                $this->calculator->recalculateAccount($account);
            }

            $account->update([
                'status' => 'connected',
                'last_synced_at' => now(),
            ]);

            if ($newTrades->isNotEmpty()) {
                $this->notifyOwnerOfNewTrades($account, $newTrades);
            }

            return SyncLog::create([
                'account_id' => $account->id,
                'started_at' => $startedAt,
                'finished_at' => now(),
                'status' => 'success',
                'trades_added' => $newTrades->count(),
                'message' => $result['message']." (+{$newTrades->count()} trade baru)",
            ]);
        } catch (Throwable $e) {
            $account->update(['status' => 'error']);

            return SyncLog::create([
                'account_id' => $account->id,
                'started_at' => $startedAt,
                'finished_at' => now(),
                'status' => 'failed',
                'trades_added' => 0,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function resolveAdapter(string $method): SyncAdapterInterface
    {
        return match ($method) {
            'metaapi' => $this->metaApiAdapter,
            'ea_webhook' => $this->eaWebhookAdapter,
            'statement_import' => $this->statementImportAdapter,
            default => throw new RuntimeException("Metode sinkronisasi '{$method}' tidak dikenali."),
        };
    }

    private function isDuplicateTrade(TradingAccount $account, array $deal): bool
    {
        if (filled($deal['external_position_id'])) {
            $byTicket = Trade::where('account_id', $account->id)
                ->where('external_position_id', $deal['external_position_id'])
                ->exists();
            if ($byTicket) {
                return true;
            }
        }

        // Cek apakah sudah pernah diimpor dari Excel/CSV agar tidak ganda (FR-6.6)
        $matched = $this->importService->findMatchingTrade(
            $account->id,
            $deal['symbol'],
            $deal['close_time'],
            (float) $deal['entry_price'],
            (float) $deal['lot']
        );

        if ($matched !== null) {
            if (str_starts_with((string) $matched->external_position_id, 'IMP-') && filled($deal['external_position_id'])) {
                $matched->update(['external_position_id' => $deal['external_position_id']]);
            }
            return true;
        }

        return false;
    }

    private function notifyOwnerOfNewTrades(TradingAccount $account, Collection $newTrades): void
    {
        $user = $account->user;
        if (! $user) {
            return;
        }

        if ($user->notify_email_new_trade || ($user->notify_telegram_new_trade && filled($user->telegram_chat_id))) {
            $user->notify(new NewTradeNeedsJournalingNotification($account, $newTrades));
        }
    }
}