<?php

namespace App\Services\Sync\Adapters;

use App\Models\TradingAccount;
use Carbon\Carbon;

class EaWebhookAdapter implements SyncAdapterInterface
{
    public function fetch(TradingAccount $account, array $context = []): array
    {
        $payload = $context['payload'] ?? [];
        $timezone = $context['broker_timezone'] ?? 'UTC';

        $rawTrades = $payload['trades'] ?? (isset($payload['symbol']) ? [$payload] : []);
        $rawBalanceOps = $payload['balance_operations'] ?? [];

        $deals = [];
        foreach ($rawTrades as $row) {
            $symbol = strtoupper(trim((string) ($row['symbol'] ?? '')));
            if ($symbol === '') {
                continue;
            }

            $dirRaw = strtolower(trim((string) ($row['direction'] ?? $row['type'] ?? 'buy')));
            $direction = in_array($dirRaw, ['sell', 'short', '1'], true) ? 'sell' : 'buy';

            $closeTime = isset($row['close_time'])
                ? Carbon::parse($row['close_time'], $timezone)->setTimezone('UTC')
                : now('UTC');
            $openTime = isset($row['open_time'])
                ? Carbon::parse($row['open_time'], $timezone)->setTimezone('UTC')
                : $closeTime->copy();

            $commission = (float) ($row['commission'] ?? 0);
            $swap = (float) ($row['swap'] ?? 0);
            $grossProfit = (float) ($row['profit'] ?? 0);
            $pnlNet = isset($row['pnl_net'])
                ? (float) $row['pnl_net']
                : ($grossProfit + $commission + $swap);

            $ticket = (string) ($row['position_id'] ?? $row['ticket'] ?? sha1($symbol.$closeTime->timestamp.($row['entry_price'] ?? 0)));

            $deals[] = [
                'external_position_id' => 'EA-'.$ticket,
                'symbol' => $symbol,
                'direction' => $direction,
                'open_time' => $openTime,
                'close_time' => $closeTime,
                'entry_price' => (float) ($row['entry_price'] ?? $row['open_price'] ?? 0),
                'exit_price' => isset($row['exit_price']) ? (float) $row['exit_price'] : (isset($row['close_price']) ? (float) $row['close_price'] : null),
                'tp' => isset($row['tp']) && (float) $row['tp'] > 0 ? (float) $row['tp'] : null,
                'sl' => isset($row['sl']) && (float) $row['sl'] > 0 ? (float) $row['sl'] : null,
                'lot' => (float) ($row['lot'] ?? $row['volume'] ?? 0),
                'commission' => $commission,
                'swap' => $swap,
                'pnl_net' => $pnlNet,
                'source' => 'ea_webhook',
            ];
        }

        $balanceOps = [];
        foreach ($rawBalanceOps as $op) {
            $amount = (float) ($op['amount'] ?? 0);
            if ($amount == 0.0) {
                continue;
            }
            $type = strtolower((string) ($op['type'] ?? ($amount >= 0 ? 'deposit' : 'withdrawal')));
            $balanceOps[] = [
                'external_ref' => 'EA-BAL-'.($op['ticket'] ?? sha1(json_encode($op))),
                'type' => $type === 'withdrawal' || $amount < 0 ? 'withdrawal' : 'deposit',
                'amount' => abs($amount),
                'occurred_at' => isset($op['time']) ? Carbon::parse($op['time'], $timezone)->setTimezone('UTC') : now('UTC'),
                'note' => (string) ($op['comment'] ?? 'Webhook EA MT4/MT5'),
            ];
        }

        return [
            'deals' => $deals,
            'balance_ops' => $balanceOps,
            'message' => 'Payload EA Webhook berhasil diproses.',
        ];
    }
}