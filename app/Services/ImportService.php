<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ImportBatch;
use App\Models\Strategy;
use App\Models\Trade;
use App\Models\TradeNote;
use App\Models\TradingAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToArray;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class ImportService
{
    public function __construct(
        protected BalanceCalculator $calculator
    ) {}

    /**
     * Daftar field aplikasi yang dapat dipetakan pada wizard impor (FR-6.3).
     */
    public static function targetFields(): array
    {
        return [
            'trade_no' => ['label' => 'No Trade', 'required' => false],
            'symbol' => ['label' => 'Pair / Simbol *', 'required' => true],
            'direction' => ['label' => 'Buy / Sell *', 'required' => true],
            'open_time' => ['label' => 'Waktu Buka', 'required' => false],
            'close_time' => ['label' => 'Waktu Tutup *', 'required' => true],
            'entry_price' => ['label' => 'Harga Masuk (Entry) *', 'required' => true],
            'exit_price' => ['label' => 'Harga Keluar (Exit)', 'required' => false],
            'tp' => ['label' => 'Take Profit (TP)', 'required' => false],
            'sl' => ['label' => 'Stop Loss (SL)', 'required' => false],
            'lot' => ['label' => 'Lot Size *', 'required' => true],
            'risk_amount' => ['label' => 'Risiko (USD)', 'required' => false],
            'commission' => ['label' => 'Komisi', 'required' => false],
            'swap' => ['label' => 'Swap', 'required' => false],
            'pnl_net' => ['label' => 'PnL Net *', 'required' => true],
            'psychology' => ['label' => 'Kondisi Psikologis', 'required' => false],
            'psychology_score' => ['label' => 'Skala Psikologi (1-5)', 'required' => false],
            'strategy' => ['label' => 'Strategi / Setup', 'required' => false],
            'entry_reason' => ['label' => 'Alasan Entry', 'required' => false],
            'reflection' => ['label' => 'Refleksi', 'required' => false],
            'balance_after' => ['label' => 'Saldo', 'required' => false],
        ];
    }

    /**
     * Ekstrak header dan seluruh baris data mentah dari berkas .xlsx / .csv.
     */
    public function readSpreadsheet(string $disk, string $path): array
    {
        $import = new class implements ToArray {
            public function array(array $array): void {}
        };

        $sheets = Excel::toArray($import, $path, $disk);
        $rows = $sheets[0] ?? [];

        // Buang baris benar-benar kosong di bagian awal
        while (! empty($rows) && $this->isRowEmpty($rows[0])) {
            array_shift($rows);
        }

        if (empty($rows)) {
            return ['headers' => [], 'rows' => []];
        }

        $rawHeaders = array_shift($rows);
        $headers = [];
        foreach ($rawHeaders as $idx => $h) {
            $label = trim((string) ($h ?? ''));
            $headers[$idx] = $label !== '' ? $label : 'Kolom '.($idx + 1);
        }

        $dataRows = array_values(array_filter($rows, fn (array $r) => ! $this->isRowEmpty($r)));

        return [
            'headers' => $headers,
            'rows' => $dataRows,
        ];
    }

    /**
     * Saran pemetaan kolom otomatis berdasarkan nama header Excel/CSV (FR-6.2).
     */
    public function suggestMapping(array $headers): array
    {
        $aliases = [
            'trade_no' => ['no', 'no.', 'trade no', 'nomor', 'ticket', '#'],
            'symbol' => ['pair', 'symbol', 'simbol', 'item', 'instrument', 'pair / simbol'],
            'direction' => ['buy/sell', 'direction', 'arah', 'type', 'side', 'posisi', 'order'],
            'open_time' => ['open time', 'waktu buka', 'open date', 'tanggal buka', 'entry time'],
            'close_time' => ['close time', 'waktu tutup', 'close date', 'tanggal', 'date', 'time', 'waktu'],
            'entry_price' => ['harga masuk', 'entry price', 'entry', 'open price', 'price open'],
            'exit_price' => ['harga keluar', 'exit price', 'exit', 'close price', 'price close'],
            'tp' => ['tp', 'take profit', 't/p'],
            'sl' => ['sl', 'stop loss', 's/l'],
            'lot' => ['lot', 'lots', 'lot size', 'volume', 'size'],
            'risk_amount' => ['risiko', 'risk', 'risk usd', 'risiko (usd)'],
            'commission' => ['komisi', 'commission', 'comm'],
            'swap' => ['swap', 'rollover'],
            'pnl_net' => ['pnl', 'pnl net', 'profit', 'net profit', 'hasil usd', 'profit/loss'],
            'psychology' => ['kondisi psikologis', 'psikologi', 'psychology', 'emosi', 'emotion'],
            'psychology_score' => ['skala psikologi', 'psychology score', 'skor psikologi'],
            'strategy' => ['strategi', 'strategy', 'setup'],
            'entry_reason' => ['alasan entry', 'entry reason', 'alasan', 'reason', 'setup note'],
            'reflection' => ['refleksi', 'reflection', 'evaluasi', 'notes', 'catatan'],
            'balance_after' => ['saldo', 'balance', 'saldo berjalan', 'balance after'],
        ];

        $mapping = [];
        $usedColumns = [];

        foreach ($aliases as $field => $keywords) {
            $mapping[$field] = '';
            foreach ($headers as $colIndex => $headerName) {
                if (in_array($colIndex, $usedColumns, true)) {
                    continue;
                }
                $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $headerName)));
                if (in_array($normalized, $keywords, true)) {
                    $mapping[$field] = (string) $colIndex;
                    $usedColumns[] = $colIndex;
                    break;
                }
            }
        }

        return $mapping;
    }

    /**
     * Validasi & hasilkan preview 20 baris pertama sebelum eksekusi impor (FR-6.4).
     */
    public function previewRows(array $rows, array $mapping, TradingAccount $account, string $timezone, int $limit = 20): array
    {
        $preview = [];
        $seenFingerprints = [];
        $summary = ['total' => count($rows), 'valid' => 0, 'duplicate' => 0, 'error' => 0];

        foreach ($rows as $index => $rawRow) {
            $rowNumber = $index + 2; // Baris ke-1 adalah header
            $parsed = $this->parseAndValidateRow($rawRow, $mapping, $account, $timezone, $seenFingerprints);

            if ($parsed['status'] === 'valid') {
                $summary['valid']++;
                $seenFingerprints[$parsed['fingerprint']] = true;
            } elseif ($parsed['status'] === 'duplicate') {
                $summary['duplicate']++;
            } else {
                $summary['error']++;
            }

            if (count($preview) < $limit) {
                $preview[] = [
                    'row_number' => $rowNumber,
                    'status' => $parsed['status'],
                    'errors' => $parsed['errors'],
                    'data' => $parsed['data'],
                ];
            }
        }

        return [
            'rows' => $preview,
            'summary' => $summary,
        ];
    }
/**
     * Jalankan proses impor penuh di dalam Queue Job (FR-6.5, FR-6.6, FR-6.8).
     */
    public function processBatch(ImportBatch $batch): void
    {
        $batch->update(['status' => 'processing']);

        try {
            $account = $batch->account()->firstOrFail();
            $user = $batch->user()->firstOrFail();
            $timezone = $user->timezone ?: 'Asia/Jakarta';

            [$disk, $relativePath] = str_contains($batch->file_path, ':')
                ? explode(':', $batch->file_path, 2)
                : ['local', $batch->file_path];

            $extracted = $this->readSpreadsheet($disk, $relativePath);
            $rows = $extracted['rows'];
            $meta = $batch->mapping_json ?? [];
            $mapping = $meta['columns'] ?? $meta;

            if (isset($meta['initial_balance']) && $meta['initial_balance'] !== '' && $meta['initial_balance'] !== null) {
                $account->update(['initial_balance' => (float) $meta['initial_balance']]);
            }

            $total = count($rows);
            $ok = 0;
            $failed = 0;
            $skipped = 0;
            $errorReport = [];
            $seenFingerprints = [];

            foreach ($rows as $index => $rawRow) {
                $rowNumber = $index + 2;
                $parsed = $this->parseAndValidateRow($rawRow, $mapping, $account, $timezone, $seenFingerprints);

                if ($parsed['status'] === 'duplicate') {
                    $skipped++;
                    continue;
                }

                if ($parsed['status'] === 'error') {
                    $failed++;
                    $errorReport[] = [
                        'row' => $rowNumber,
                        'errors' => $parsed['errors'],
                    ];
                    continue;
                }

                $data = $parsed['data'];
                $seenFingerprints[$parsed['fingerprint']] = true;

                $strategyId = null;
                if (filled($data['strategy'])) {
                    $strategy = Strategy::firstOrCreate(
                        ['user_id' => $user->id, 'name' => trim($data['strategy'])],
                        ['color' => '#6366f1']
                    );
                    $strategyId = $strategy->id;
                }

                $trade = Trade::create([
                    'account_id' => $account->id,
                    'external_position_id' => 'IMP-'.$parsed['fingerprint'],
                    'symbol' => $data['symbol'],
                    'normalized_symbol' => BalanceCalculator::normalizeSymbol($data['symbol']),
                    'direction' => $data['direction'],
                    'open_time' => $data['open_time'],
                    'close_time' => $data['close_time'],
                    'entry_price' => $data['entry_price'],
                    'exit_price' => $data['exit_price'],
                    'tp' => $data['tp'],
                    'sl' => $data['sl'],
                    'initial_sl' => $data['sl'],
                    'lot' => $data['lot'],
                    'risk_amount' => $data['risk_amount'],
                    'commission' => $data['commission'],
                    'swap' => $data['swap'],
                    'pnl_net' => $data['pnl_net'],
                    'source' => 'import',
                    'status' => 'closed',
                ]);

                $note = new TradeNote([
                    'trade_id' => $trade->id,
                    'psychology' => $data['psychology'],
                    'psychology_score' => $data['psychology_score'],
                    'strategy_id' => $strategyId,
                    'entry_reason' => $data['entry_reason'],
                    'reflection' => $data['reflection'],
                ]);
                $note->is_complete = $note->evaluateCompleteness();
                $note->save();

                $ok++;
            }

            if ($ok > 0 || isset($meta['initial_balance'])) {
                $this->calculator->recalculateAccount($account);
            }

            $batch->update([
                'status' => 'completed',
                'rows_total' => $total,
                'rows_ok' => $ok,
                'rows_failed' => $failed,
                'rows_skipped' => $skipped,
                'error_report' => $errorReport,
            ]);

            AuditLog::record($user->id, 'import_batch', $batch->id, 'completed', null, [
                'rows_total' => $total,
                'rows_ok' => $ok,
                'rows_skipped' => $skipped,
                'rows_failed' => $failed,
            ]);
        } catch (Throwable $e) {
            $batch->update([
                'status' => 'failed',
                'error_report' => [['row' => 0, 'errors' => [$e->getMessage()]]],
            ]);
        }
    }

    /**
     * Pencocokan trade impor dengan data broker (pair + waktu + harga) agar tidak terduplikasi (FR-6.6).
     */
    public function findMatchingTrade(int $accountId, string $symbol, Carbon $closeTime, float $entryPrice, float $lot): ?Trade
    {
        $normalized = BalanceCalculator::normalizeSymbol($symbol);
        $from = $closeTime->copy()->subSeconds(60);
        $to = $closeTime->copy()->addSeconds(60);

        return Trade::where('account_id', $accountId)
            ->where('normalized_symbol', $normalized)
            ->whereBetween('close_time', [$from, $to])
            ->whereRaw('ABS(entry_price - ?) <= 0.001', [$entryPrice])
            ->whereRaw('ABS(lot - ?) <= 0.001', [$lot])
            ->first();
    }

    private function parseAndValidateRow(array $rawRow, array $mapping, TradingAccount $account, string $timezone, array $seenFingerprints): array
    {
        $errors = [];

        $getVal = function (string $field) use ($rawRow, $mapping): mixed {
            $col = $mapping[$field] ?? '';
            if ($col === '' || $col === null) {
                return null;
            }
            return $rawRow[(int) $col] ?? null;
        };

        $symbolRaw = trim((string) ($getVal('symbol') ?? ''));
        $symbol = strtoupper($symbolRaw);
        if ($symbol === '') {
            $errors[] = 'Kolom Pair/Simbol wajib diisi.';
        }

        $directionRaw = strtolower(trim((string) ($getVal('direction') ?? '')));
        $direction = match (true) {
            in_array($directionRaw, ['buy', 'long', '0', 'b'], true) => 'buy',
            in_array($directionRaw, ['sell', 'short', '1', 's'], true) => 'sell',
            default => null,
        };
        if ($direction === null) {
            $errors[] = "Arah '{$directionRaw}' tidak valid (gunakan Buy atau Sell).";
        }

        $entryPrice = $this->parseNumber($getVal('entry_price'));
        if ($entryPrice === null || $entryPrice <= 0) {
            $errors[] = 'Harga Masuk harus berupa angka lebih dari 0.';
        }

        $exitPrice = $this->parseNumber($getVal('exit_price'));
        $tp = $this->parseNumber($getVal('tp'));
        $sl = $this->parseNumber($getVal('sl'));
        $riskAmount = $this->parseNumber($getVal('risk_amount'));
        $commission = $this->parseNumber($getVal('commission')) ?? 0.0;
        $swap = $this->parseNumber($getVal('swap')) ?? 0.0;

        $lot = $this->parseNumber($getVal('lot'));
        if ($lot === null || $lot <= 0) {
            $errors[] = 'Lot Size harus berupa angka lebih dari 0.';
        }

        $pnlNet = $this->parseNumber($getVal('pnl_net'));
        if ($pnlNet === null) {
            $errors[] = 'PnL Net wajib berupa angka valid.';
        }

        $closeTime = $this->parseDateTime($getVal('close_time'), $timezone);
        $openTime = $this->parseDateTime($getVal('open_time'), $timezone);

        if ($closeTime === null && $openTime !== null) {
            $closeTime = $openTime->copy();
        }
        if ($openTime === null && $closeTime !== null) {
            $openTime = $closeTime->copy();
        }
        if ($closeTime === null) {
            $errors[] = 'Format Waktu Tutup tidak valid (gunakan YYYY-MM-DD HH:MM).';
        }

        $psychologyRaw = trim((string) ($getVal('psychology') ?? ''));
        $psychology = $this->normalizePsychology($psychologyRaw);

        $scoreRaw = $this->parseNumber($getVal('psychology_score'));
        $psychologyScore = ($scoreRaw !== null && $scoreRaw >= 1 && $scoreRaw <= 5) ? (int) $scoreRaw : null;

        $strategy = trim((string) ($getVal('strategy') ?? '')) ?: null;
        $entryReason = trim((string) ($getVal('entry_reason') ?? '')) ?: null;
        $reflection = trim((string) ($getVal('reflection') ?? '')) ?: null;

        $data = [
            'symbol' => $symbol,
            'direction' => $direction,
            'open_time' => $openTime,
            'close_time' => $closeTime,
            'entry_price' => $entryPrice,
            'exit_price' => $exitPrice,
            'tp' => $tp,
            'sl' => $sl,
            'lot' => $lot,
            'risk_amount' => $riskAmount,
            'commission' => $commission,
            'swap' => $swap,
            'pnl_net' => $pnlNet,
            'psychology' => $psychology,
            'psychology_score' => $psychologyScore,
            'strategy' => $strategy,
            'entry_reason' => $entryReason,
            'reflection' => $reflection,
        ];

        if (! empty($errors)) {
            return [
                'status' => 'error',
                'errors' => $errors,
                'fingerprint' => null,
                'data' => $data,
            ];
        }

        $normSymbol = BalanceCalculator::normalizeSymbol($symbol);
        $fingerprint = sha1(implode('|', [
            $account->id,
            $normSymbol,
            $direction,
            $closeTime->format('Y-m-d H:i'),
            number_format((float) $entryPrice, 5, '.', ''),
            number_format((float) $lot, 5, '.', ''),
            number_format((float) $pnlNet, 5, '.', ''),
        ]));

        if (isset($seenFingerprints[$fingerprint])) {
            return [
                'status' => 'duplicate',
                'errors' => ['Baris duplikat di dalam file impor.'],
                'fingerprint' => $fingerprint,
                'data' => $data,
            ];
        }

        $alreadyExists = Trade::where('account_id', $account->id)
            ->where(function ($q) use ($fingerprint, $normSymbol, $closeTime, $entryPrice, $lot) {
                $q->where('external_position_id', 'IMP-'.$fingerprint)
                    ->orWhere(function ($sub) use ($normSymbol, $closeTime, $entryPrice, $lot) {
                        $sub->where('normalized_symbol', $normSymbol)
                            ->whereBetween('close_time', [$closeTime->copy()->subSeconds(60), $closeTime->copy()->addSeconds(60)])
                            ->whereRaw('ABS(entry_price - ?) <= 0.001', [$entryPrice])
                            ->whereRaw('ABS(lot - ?) <= 0.001', [$lot]);
                    });
            })
            ->exists();

        if ($alreadyExists) {
            return [
                'status' => 'duplicate',
                'errors' => ['Trade sudah tercatat di jurnal akun ini.'],
                'fingerprint' => $fingerprint,
                'data' => $data,
            ];
        }

        return [
            'status' => 'valid',
            'errors' => [],
            'fingerprint' => $fingerprint,
            'data' => $data,
        ];
    }

    private function parseNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $clean = trim((string) $value);
        $clean = str_replace(['$', 'Rp', '€', '£', '¥', ' '], '', $clean);
        if ($clean === '' || $clean === '-') {
            return null;
        }

        // Tangani format angka dengan pemisah ribuan
        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    private function parseDateTime(mixed $value, string $timezone): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value) && (float) $value > 20000) {
                $dt = ExcelDate::excelToDateTimeObject((float) $value);
                return Carbon::instance($dt)->shiftTimezone($timezone)->setTimezone('UTC');
            }

            $raw = trim((string) $value);
            // Format umum MT4/MT5: 2026.12.10 14:30:00
            $normalized = preg_replace('/^(\d{4})\.(\d{2})\.(\d{2})/', '$1-$2-$3', $raw);

            return Carbon::parse($normalized, $timezone)->setTimezone('UTC');
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizePsychology(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        $lower = strtolower($raw);
        if (array_key_exists($lower, TradeNote::PSYCHOLOGIES)) {
            return $lower;
        }

        return match (true) {
            str_contains($lower, 'tenang') || str_contains($lower, 'calm') => 'calm',
            str_contains($lower, 'percaya') || str_contains($lower, 'confident') => 'confident',
            str_contains($lower, 'fomo') => 'fomo',
            str_contains($lower, 'takut') || str_contains($lower, 'fear') => 'fear',
            str_contains($lower, 'serakah') || str_contains($lower, 'greed') => 'greed',
            str_contains($lower, 'revenge') || str_contains($lower, 'balas') => 'revenge',
            str_contains($lower, 'bosan') || str_contains($lower, 'bored') => 'bored',
            str_contains($lower, 'ragu') || str_contains($lower, 'hesitant') => 'hesitant',
            default => null,
        };
    }

    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) ($cell ?? '')) !== '') {
                return false;
            }
        }
        return true;
    }
}