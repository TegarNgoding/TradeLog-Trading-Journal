<?php

namespace App\Services;

use App\Models\Trade;
use App\Models\TradingAccount;
use Carbon\Carbon;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class ExcelJournalImportService
{
    /**
     * @return array{imported:int, skipped:int, sheets:array<int,string>, initial_balance:?float}
     */
    public function import(string $filePath, TradingAccount $account, bool $importInitialBalance = false, bool $skipDuplicates = true): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheetNames = $spreadsheet->getSheetNames();

        $initialBalance = $this->readInitialBalance($spreadsheet->getSheetByName('Dashboard'));
        if ($importInitialBalance && $initialBalance !== null && $initialBalance >= 0) {
            $account->update(['initial_balance' => round($initialBalance, 2)]);
        }

        $targetSheets = $this->resolveTradeSheets($sheetNames);
        $imported = 0;
        $skipped = 0;
        $processedSheetNames = [];

        foreach ($targetSheets as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            if (! $sheet) {
                continue;
            }

            $processedSheetNames[] = $sheetName;
            $maxRow = $sheet->getHighestDataRow();

            for ($row = 5; $row <= $maxRow; $row++) {
                $colA = trim((string) $this->rawCellValue($sheet, "A{$row}"));
                if (str_contains(mb_strtoupper($colA), 'RINGKASAN')) {
                    break;
                }

                $rawDate = $this->rawCellValue($sheet, "B{$row}");
                $symbol = strtoupper(trim((string) $this->rawCellValue($sheet, "C{$row}")));
                $rawDirection = strtolower(trim((string) $this->rawCellValue($sheet, "D{$row}")));
                $rawPnl = $this->numericCellValue($sheet, "L{$row}");

                // Lewati baris kosong
                if (($rawDate === null || $rawDate === '') && $symbol === '' && $rawPnl === null) {
                    continue;
                }

                $tradeDate = $this->parseExcelDate($rawDate);
                if (! $tradeDate || $symbol === '') {
                    $skipped++;
                    continue;
                }

                $direction = in_array($rawDirection, ['sell', 's'], true) ? 'sell' : 'buy';
                $entry = $this->numericCellValue($sheet, "E{$row}");
                $rawTp = $this->numericCellValue($sheet, "F{$row}");
                $rawSl = $this->numericCellValue($sheet, "G{$row}");
                $tp = ($rawTp !== null && $rawTp > 0) ? $rawTp : null;
                $sl = ($rawSl !== null && $rawSl > 0) ? $rawSl : null;
                $exit = $this->numericCellValue($sheet, "H{$row}");
                $lot = $this->numericCellValue($sheet, "I{$row}") ?? 0.01;
                $riskAmount = $this->numericCellValue($sheet, "J{$row}");
                $pnl = round($rawPnl ?? 0.0, 2);

                $rr = ($tp !== null && $sl !== null)
                    ? ($this->numericCellValue($sheet, "K{$row}") ?? Trade::calculateRr($entry, $tp, $sl))
                    : null;

                $psychology = trim((string) $this->rawCellValue($sheet, "N{$row}"));
                $entryReason = trim((string) $this->rawCellValue($sheet, "O{$row}"));
                $reflection = trim((string) $this->rawCellValue($sheet, "P{$row}"));
                $normalizedSymbol = preg_replace('/[^A-Z0-9]/', '', $symbol) ?: $symbol;

                if ($skipDuplicates) {
                    $exists = Trade::where('account_id', $account->id)
                        ->whereDate('open_time', $tradeDate->toDateString())
                        ->where('symbol', $symbol)
                        ->where('direction', $direction)
                        ->where('entry_price', round($entry ?? 0.0, 5))
                        ->where('exit_price', round($exit ?? 0.0, 5))
                        ->where('lot', round($lot, 2))
                        ->where('pnl_net', $pnl)
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }
                }

                Trade::create([
                    'account_id' => $account->id,
                    'symbol' => $symbol,
                    'normalized_symbol' => $normalizedSymbol,
                    'direction' => $direction,
                    'open_time' => $tradeDate->copy()->setTime(9, 0),
                    'close_time' => $tradeDate->copy()->setTime(10, 0),
                    'entry_price' => $entry !== null ? round($entry, 5) : 0,
                    'tp_price' => $tp !== null ? round($tp, 5) : null,
                    'sl_price' => $sl !== null ? round($sl, 5) : null,
                    'exit_price' => $exit !== null ? round($exit, 5) : 0,
                    'lot' => round($lot, 2),
                    'risk_amount' => $riskAmount !== null ? round($riskAmount, 2) : null,
                    'rr_ratio' => $rr !== null ? round($rr, 2) : null,
                    'commission' => 0,
                    'swap' => 0,
                    'pnl_net' => $pnl,
                    'psychology_tag' => $psychology !== '' ? $psychology : null,
                    'entry_reason' => $entryReason !== '' ? $entryReason : null,
                    'reflection_notes' => $reflection !== '' ? $reflection : null,
                    'period_label' => $tradeDate->locale('id')->translatedFormat('F Y'),
                    'source' => 'excel_import',
                    'status' => 'closed',
                ]);

                $imported++;
            }
        }

        $account->recalculateBalance();

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'sheets' => $processedSheetNames,
            'initial_balance' => $initialBalance !== null ? round($initialBalance, 2) : null,
        ];
    }

    /**
     * Ambil hanya sheet di antara MULAI dan AKHIR.
     * Jika tidak ada penanda MULAI/AKHIR, fallback ke sheet selain Panduan/Dashboard/Template.
     */
    private function resolveTradeSheets(array $sheetNames): array
    {
        $startIndex = null;
        $endIndex = null;

        foreach ($sheetNames as $index => $name) {
            $upper = mb_strtoupper(trim($name));
            if ($upper === 'MULAI') {
                $startIndex = $index;
            } elseif ($upper === 'AKHIR') {
                $endIndex = $index;
            }
        }

        if ($startIndex !== null && $endIndex !== null && $endIndex > $startIndex) {
            return array_slice($sheetNames, $startIndex + 1, $endIndex - $startIndex - 1);
        }

        return array_values(array_filter(
            $sheetNames,
            fn (string $name) => ! in_array(mb_strtoupper(trim($name)), ['PANDUAN', 'DASHBOARD', 'TEMPLATE', 'MULAI', 'AKHIR'], true)
        ));
    }

    private function readInitialBalance(?Worksheet $dashboard): ?float
    {
        if (! $dashboard) {
            return null;
        }

        return $this->numericCellValue($dashboard, 'B4');
    }

    private function rawCellValue(Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();

        if (is_string($value) && str_starts_with($value, '=')) {
            try {
                return $cell->getOldCalculatedValue();
            } catch (Throwable) {
                return null;
            }
        }

        return $value;
    }

    private function numericCellValue(Worksheet $sheet, string $coordinate): ?float
    {
        $raw = $this->rawCellValue($sheet, $coordinate);

        if ($raw === null || $raw === '' || (is_string($raw) && str_starts_with($raw, '#'))) {
            return null;
        }

        if (is_numeric($raw)) {
            return (float) $raw;
        }

        // Bersihkan format "$" atau koma spasi jika tersimpan sebagai teks
        $clean = str_replace(['$', ' ', ','], '', (string) $raw);

        return is_numeric($clean) ? (float) $clean : null;
    }

    private function parseExcelDate(mixed $raw): ?Carbon
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        try {
            if ($raw instanceof DateTimeInterface) {
                return Carbon::instance($raw);
            }

            if (is_numeric($raw)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw));
            }

            return Carbon::parse((string) $raw);
        } catch (Throwable) {
            return null;
        }
    }
}