<?php

namespace App\Services\Sync\Adapters;

use App\Models\TradingAccount;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use RuntimeException;

class StatementImportAdapter implements SyncAdapterInterface
{
    public function fetch(TradingAccount $account, array $context = []): array
    {
        $html = $context['html_content'] ?? '';
        $timezone = $context['timezone'] ?? 'UTC';

        if (trim($html) === '') {
            throw new RuntimeException('Konten file HTML statement MT4/MT5 kosong.');
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $rows = $xpath->query('//tr');

        $deals = [];
        $balanceOps = [];

        foreach ($rows as $tr) {
            $cells = [];
            foreach ($tr->getElementsByTagName('td') as $td) {
                $cells[] = trim(preg_replace('/\s+/', ' ', $td->textContent));
            }

            if (count($cells) < 5) {
                continue;
            }

            // Deteksi baris Balance (Deposit / Withdrawal) di MT4/MT5 statement
            $joined = strtolower(implode(' ', $cells));
            if (str_contains($joined, 'balance') && (str_contains($joined, 'deposit') || str_contains($joined, 'withdraw'))) {
                $amount = $this->extractLastFloat($cells);
                $time = $this->extractFirstDate($cells, $timezone);
                if ($amount !== null && $amount != 0.0 && $time !== null) {
                    $balanceOps[] = [
                        'external_ref' => 'STMT-BAL-'.sha1(implode('|', $cells)),
                        'type' => $amount >= 0 ? 'deposit' : 'withdrawal',
                        'amount' => abs($amount),
                        'occurred_at' => $time,
                        'note' => 'Impor Statement MT4/MT5',
                    ];
                }
                continue;
            }

            // Format standar baris Closed Trade MT4/MT5 HTML Statement (13-14 kolom):
            // [0] OpenTime | [1] Ticket | [2] Symbol | [3] Type (buy/sell) | [4] Volume | [5] OpenPrice | [6] SL | [7] TP | [8] CloseTime | [9] ClosePrice | [10] Commission | [11] Swap | [12] Profit
            if (count($cells) >= 13) {
                $typeRaw = strtolower($cells[3] ?? '');
                if (! in_array($typeRaw, ['buy', 'sell'], true)) {
                    continue;
                }

                $openTime = $this->parseMtDate($cells[0] ?? '', $timezone);
                $closeTime = $this->parseMtDate($cells[8] ?? '', $timezone);
                $symbol = strtoupper($cells[2] ?? '');
                $lot = $this->toFloat($cells[4] ?? '');
                $entryPrice = $this->toFloat($cells[5] ?? '');
                $exitPrice = $this->toFloat($cells[9] ?? '');

                if (! $openTime || ! $closeTime || $symbol === '' || ! $lot || ! $entryPrice) {
                    continue;
                }

                $sl = $this->toFloat($cells[6] ?? '');
                $tp = $this->toFloat($cells[7] ?? '');
                $commission = $this->toFloat($cells[10] ?? '') ?? 0.0;
                $swap = $this->toFloat($cells[11] ?? '') ?? 0.0;
                $profit = $this->toFloat($cells[12] ?? '') ?? 0.0;
                $ticket = preg_replace('/[^a-zA-Z0-9_-]/', '', $cells[1] ?? '');

                $deals[] = [
                    'external_position_id' => 'STMT-'.($ticket !== '' ? $ticket : sha1($symbol.$closeTime->timestamp.$entryPrice)),
                    'symbol' => $symbol,
                    'direction' => $typeRaw,
                    'open_time' => $openTime,
                    'close_time' => $closeTime,
                    'entry_price' => $entryPrice,
                    'exit_price' => $exitPrice,
                    'tp' => ($tp !== null && $tp > 0) ? $tp : null,
                    'sl' => ($sl !== null && $sl > 0) ? $sl : null,
                    'lot' => $lot,
                    'commission' => $commission,
                    'swap' => $swap,
                    'pnl_net' => $profit + $commission + $swap,
                    'source' => 'statement_import',
                ];
            }
        }

        return [
            'deals' => $deals,
            'balance_ops' => $balanceOps,
            'message' => 'Impor HTML Statement MT4/MT5 berhasil diproses.',
        ];
    }

    private function parseMtDate(string $raw, string $timezone): ?Carbon
    {
        $clean = preg_replace('/^(\d{4})\.(\d{2})\.(\d{2})/', '$1-$2-$3', trim($raw));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}/', $clean)) {
            return null;
        }
        try {
            return Carbon::parse($clean, $timezone)->setTimezone('UTC');
        } catch (\Throwable) {
            return null;
        }
    }

    private function extractFirstDate(array $cells, string $timezone): ?Carbon
    {
        foreach ($cells as $c) {
            $dt = $this->parseMtDate($c, $timezone);
            if ($dt !== null) {
                return $dt;
            }
        }
        return null;
    }

    private function extractLastFloat(array $cells): ?float
    {
        for ($i = count($cells) - 1; $i >= 0; $i--) {
            $val = $this->toFloat($cells[$i]);
            if ($val !== null) {
                return $val;
            }
        }
        return null;
    }

    private function toFloat(string $raw): ?float
    {
        $clean = str_replace([' ', ','], ['', ''], trim($raw));
        return is_numeric($clean) ? (float) $clean : null;
    }
}