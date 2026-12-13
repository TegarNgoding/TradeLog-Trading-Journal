<?php

namespace App\Services\Sync\Adapters;

use App\Models\TradingAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MetaApiAdapter implements SyncAdapterInterface
{
    public function fetch(TradingAccount $account, array $context = []): array
    {
        $creds = $account->credentials_encrypted ?? [];
        $token = $creds['metaapi_token'] ?? config('services.metaapi.token');
        $metaApiAccountId = $creds['metaapi_account_id'] ?? $account->login;

        if (blank($token) || blank($metaApiAccountId)) {
            throw new RuntimeException('Kredensial MetaApi belum lengkap (API Token atau Account ID kosong).');
        }

        $baseUrl = rtrim((string) config('services.metaapi.base_url'), '/');
        $startTime = ($account->last_synced_at
            ? $account->last_synced_at->copy()->subMinutes(10)
            : now('UTC')->subDays(30)
        )->toIso8601String();
        $endTime = now('UTC')->addMinutes(2)->toIso8601String();

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(25)
            ->get("{$baseUrl}/users/current/accounts/{$metaApiAccountId}/history-deals/time/{$startTime}/{$endTime}");

        if ($response->failed()) {
            throw new RuntimeException('Gagal terhubung ke MetaApi (HTTP '.$response->status().'): '.$response->body());
        }

        $rawDeals = $response->json();
        if (! is_array($rawDeals)) {
            $rawDeals = $rawDeals['deals'] ?? [];
        }

        $deals = [];
        $balanceOps = [];

        foreach ($rawDeals as $item) {
            $type = strtoupper((string) ($item['type'] ?? ''));
            $timeRaw = $item['time'] ?? $item['brokerTime'] ?? null;
            $occurredAt = $timeRaw ? Carbon::parse($timeRaw, 'UTC') : now('UTC');

            // Operasi deposit / withdrawal broker
            if (str_contains($type, 'BALANCE')) {
                $profit = (float) ($item['profit'] ?? 0);
                if (abs($profit) > 0) {
                    $balanceOps[] = [
                        'external_ref' => 'META-BAL-'.($item['id'] ?? sha1(json_encode($item))),
                        'type' => $profit >= 0 ? 'deposit' : 'withdrawal',
                        'amount' => abs($profit),
                        'occurred_at' => $occurredAt,
                        'note' => (string) ($item['comment'] ?? 'Sinkronisasi saldo dari broker'),
                    ];
                }
                continue;
            }

            // Hanya proses deal keluar (closing position)
            $entryType = strtoupper((string) ($item['entryType'] ?? 'DEAL_ENTRY_OUT'));
            if (! in_array($entryType, ['DEAL_ENTRY_OUT', 'DEAL_ENTRY_INOUT', 'OUT'], true)) {
                continue;
            }

            $direction = str_contains($type, 'SELL') ? 'buy' : 'sell'; // Deal OUT SELL menutup posisi BUY
            if (isset($item['positionDirection'])) {
                $direction = strtolower((string) $item['positionDirection']) === 'sell' ? 'sell' : 'buy';
            }

            $symbol = strtoupper((string) ($item['symbol'] ?? ''));
            if ($symbol === '') {
                continue;
            }

            $deals[] = [
                'external_position_id' => (string) ($item['positionId'] ?? $item['id']),
                'symbol' => $symbol,
                'direction' => $direction,
                'open_time' => isset($item['openTime']) ? Carbon::parse($item['openTime'], 'UTC') : $occurredAt,
                'close_time' => $occurredAt,
                'entry_price' => (float) ($item['openPrice'] ?? $item['price'] ?? 0),
                'exit_price' => (float) ($item['price'] ?? 0),
                'tp' => isset($item['takeProfit']) ? (float) $item['takeProfit'] : null,
                'sl' => isset($item['stopLoss']) ? (float) $item['stopLoss'] : null,
                'lot' => (float) ($item['volume'] ?? 0),
                'commission' => (float) ($item['commission'] ?? 0),
                'swap' => (float) ($item['swap'] ?? 0),
                'pnl_net' => (float) ($item['profit'] ?? 0) + (float) ($item['commission'] ?? 0) + (float) ($item['swap'] ?? 0),
                'source' => 'metaapi',
            ];
        }

        return [
            'deals' => $deals,
            'balance_ops' => $balanceOps,
            'message' => 'Sinkronisasi MetaApi berhasil.',
        ];
    }
}