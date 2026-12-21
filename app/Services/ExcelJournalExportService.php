<?php

namespace App\Services;

use App\Models\TradingAccount;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelJournalExportService
{
    private const PAIR_LIST = '"EURUSD,GBPUSD,USDJPY,AUDUSD,USDCHF,USDCAD,XAUUSD,XAGUSD,BTCUSD,ETHUSD,SOLUSD,US30,NAS100,SPX500,GER40,BBCA,BBRI,TLKM,Lainnya"';
    private const DIR_LIST = '"Buy,Sell"';
    private const PSYCH_LIST = '"Tenang,Percaya Diri,FOMO,Serakah,Takut,Frustrasi,Balas Dendam,Ragu-ragu,Netral,Lainnya"';
    private const USD_FMT = '"$"#,##0.00;[Red]"-$"#,##0.00';

    public function download(TradingAccount $account, ?string $month = null, bool $templateOnly = false): StreamedResponse
    {
        $spreadsheet = $templateOnly
            ? $this->buildTemplateWorkbook($account)
            : $this->buildFullWorkbook($account, $month);

        $fileName = match (true) {
            $templateOnly => 'Template_Trading_Journal.xlsx',
            filled($month) => 'Jurnal_Trading_'.Carbon::createFromFormat('Y-m', $month)->locale('id')->translatedFormat('F_Y').'.xlsx',
            default => 'Jurnal_Trading_Lengkap_'.now()->format('Y-m-d').'.xlsx',
        };

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->setIncludeCharts(true);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function buildTemplateWorkbook(TradingAccount $account): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $this->buildPanduanSheet($spreadsheet->getActiveSheet());

        $dashboard = $spreadsheet->createSheet();
        $dashboard->setTitle('Dashboard');

        $mulai = $spreadsheet->createSheet();
        $this->buildMarkerSheet($mulai, 'MULAI', 'PENANDA AWAL — JANGAN DIHAPUS/DIPINDAH');

        $periodName = now()->locale('id')->translatedFormat('F Y');
        $periodSheet = $spreadsheet->createSheet();
        $this->buildTradeLogSheet($periodSheet, $periodName, collect(), 30);

        $akhir = $spreadsheet->createSheet();
        $this->buildMarkerSheet($akhir, 'AKHIR', 'PENANDA AKHIR — JANGAN DIHAPUS/DIPINDAH');

        $template = $spreadsheet->createSheet();
        $this->buildTradeLogSheet($template, 'Template', collect(), 30, true);

        $this->buildDashboardSheet($dashboard, (float) $account->initial_balance, [
            ['name' => $periodName, 'summary_row' => 37],
        ], 34);

        $spreadsheet->setActiveSheetIndex(1);

        return $spreadsheet;
    }

    private function buildFullWorkbook(TradingAccount $account, ?string $month = null): Spreadsheet
    {
        $query = $account->trades()->orderBy('open_time')->orderBy('id');
        if (filled($month)) {
            $date = Carbon::createFromFormat('Y-m', $month);
            $query->whereYear('open_time', $date->year)->whereMonth('open_time', $date->month);
        }

        $trades = $query->get();
        $grouped = $trades->groupBy(fn ($t) => $t->open_time->format('Y-m'));

        if ($grouped->isEmpty()) {
            return $this->buildTemplateWorkbook($account);
        }

        $maxDataRows = max(30, $grouped->map->count()->max());
        $globalLastRow = 4 + $maxDataRows;

        $spreadsheet = new Spreadsheet();
        $this->buildPanduanSheet($spreadsheet->getActiveSheet());

        $dashboard = $spreadsheet->createSheet();
        $dashboard->setTitle('Dashboard');

        $mulai = $spreadsheet->createSheet();
        $this->buildMarkerSheet($mulai, 'MULAI', 'PENANDA AWAL — JANGAN DIHAPUS/DIPINDAH');

        $periodMeta = [];
        foreach ($grouped as $ym => $periodTrades) {
            $sheetTitle = mb_substr(Carbon::createFromFormat('Y-m', $ym)->locale('id')->translatedFormat('F Y'), 0, 31);
            $ws = $spreadsheet->createSheet();
            $summaryStartRow = $this->buildTradeLogSheet($ws, $sheetTitle, $periodTrades->values(), $maxDataRows);

            $periodMeta[] = [
                'name' => $sheetTitle,
                'summary_row' => $summaryStartRow,
            ];
        }

        $akhir = $spreadsheet->createSheet();
        $this->buildMarkerSheet($akhir, 'AKHIR', 'PENANDA AKHIR — JANGAN DIHAPUS/DIPINDAH');

        $template = $spreadsheet->createSheet();
        $this->buildTradeLogSheet($template, 'Template', collect(), $maxDataRows, true);

        $this->buildDashboardSheet($dashboard, (float) $account->initial_balance, $periodMeta, $globalLastRow);
        $spreadsheet->setActiveSheetIndex(1);

        return $spreadsheet;
    }

    private function buildPanduanSheet(Worksheet $sheet): void
    {
        $sheet->setTitle('Panduan');
        $sheet->getColumnDimension('A')->setWidth(4);
        $sheet->getColumnDimension('B')->setWidth(95);

        $sheet->mergeCells('A1:B1');
        $sheet->setCellValue('A1', '📖  PANDUAN PENGGUNAAN — TRADING JOURNAL');
        $this->styleBanner($sheet, 'A1:B1', 'FF1E293B', 15);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $sections = [
            [3, '📁 Struktur Workbook', [
                '• Dashboard — ringkasan & progress tracker dari SEMUA periode trading kamu.',
                '• MULAI dan AKHIR — dua tab penanda tipis. JANGAN dihapus atau dipindah posisinya.',
                '  Semua sheet trade log di ANTARA kedua penanda ini otomatis terhitung ke Dashboard.',
                '• Template — lembar kosong master. Gandakan lembar ini setiap kali mulai periode baru.',
            ]],
            [9, '🎨 Keterangan Warna & Format', [
                '• Teks BIRU — kolom input manual (tanggal, pair, harga, PnL, psikologi, dst).',
                '• Teks HITAM — hasil rumus otomatis (Rasio R:R, Hasil, Saldo Berjalan) — jangan ditimpa.',
                '• Hijau pada kolom Hasil/PnL — trade profit. Merah — trade loss. Abu-abu — BEP.',
            ]],
            [14, '📋 Penjelasan Kolom & Impor Ulang ke TradeLog', [
                '• Kolom A–Q identik dengan format TradeLog sehingga file ini dapat langsung diimpor kembali.',
                '• Risiko ($) — dana yang direlakan hilang jika SL terkena (bukan PnL akhir).',
                '• Kondisi Psikologis — tersedia dropdown preset, namun kamu tetap bisa mengetik label bebas.',
                '• Isi Modal Awal ($) di Dashboard sel B4 agar Saldo Saat Ini dan grafik akurat.',
            ]],
        ];

        foreach ($sections as [$startRow, $heading, $lines]) {
            $sheet->mergeCells("A{$startRow}:B{$startRow}");
            $sheet->setCellValue("A{$startRow}", $heading);
            $this->styleBanner($sheet, "A{$startRow}:B{$startRow}", 'FF4F46E5', 11);
            $sheet->getRowDimension($startRow)->setRowHeight(24);

            foreach ($lines as $i => $line) {
                $r = $startRow + 1 + $i;
                $sheet->setCellValue("B{$r}", $line);
                $sheet->getStyle("B{$r}")->getAlignment()->setWrapText(true);
            }
        }
    }

    private function buildMarkerSheet(Worksheet $sheet, string $title, string $text): void
    {
        $sheet->setTitle($title);
        $sheet->setCellValue('A1', $text);
        $sheet->getColumnDimension('A')->setWidth(45);
        $sheet->getStyle('A1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF475569');
    }

    private function buildDashboardSheet(Worksheet $sheet, float $initialBalance, array $periods, int $globalLastRow): void
    {
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', '📊  DASHBOARD — PROGRESS TRACKER');
        $this->styleBanner($sheet, 'A1:G1', 'FF1E293B', 16);
        $sheet->getRowDimension(1)->setRowHeight(34);

        $sheet->mergeCells('A2:G2');
        $sheet->setCellValue('A2', 'Terhitung otomatis dari semua sheet periode di antara MULAI dan AKHIR.');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setARGB('FF475569');

        $sheet->setCellValue('A4', 'Modal Awal ($)');
        $sheet->setCellValue('B4', round($initialBalance, 2));
        $sheet->getStyle('B4')->getNumberFormat()->setFormatCode(self::USD_FMT);
        $sheet->getStyle('B4')->getFont()->setBold(true)->getColor()->setARGB('FF1D4ED8');

        $sheet->setCellValue('D4', 'Saldo Saat Ini ($)');
        $sheet->setCellValue('E4', '=B4+B9');
        $sheet->getStyle('E4')->getNumberFormat()->setFormatCode(self::USD_FMT);
        $sheet->getStyle('E4')->getFont()->setBold(true);

        $sheet->mergeCells('A6:E6');
        $sheet->setCellValue('A6', '📈  STATISTIK KESELURUHAN (Semua Periode)');
        $this->styleBanner($sheet, 'A6:E6', 'FF4F46E5', 11);

        $stats = [
            [7, 'Total Trade', "=COUNT(MULAI:AKHIR!L5:L{$globalLastRow})", '0', 'Win Rate', "=IFERROR(SUM(MULAI:AKHIR!R5:R{$globalLastRow})/COUNT(MULAI:AKHIR!L5:L{$globalLastRow}),0)", '0.00%'],
            [8, 'Menang', "=SUM(MULAI:AKHIR!R5:R{$globalLastRow})", '0', 'Kalah', "=SUM(MULAI:AKHIR!S5:S{$globalLastRow})", '0'],
            [9, 'Total PnL', "=SUM(MULAI:AKHIR!L5:L{$globalLastRow})", self::USD_FMT, 'Profit Factor', "=IFERROR(SUM(MULAI:AKHIR!T5:T{$globalLastRow})/ABS(SUM(MULAI:AKHIR!U5:U{$globalLastRow})),0)", '0.00'],
            [10, 'Rata-rata Profit', "=IFERROR(SUM(MULAI:AKHIR!T5:T{$globalLastRow})/SUM(MULAI:AKHIR!R5:R{$globalLastRow}),0)", self::USD_FMT, 'Rata-rata Loss', "=IFERROR(SUM(MULAI:AKHIR!U5:U{$globalLastRow})/SUM(MULAI:AKHIR!S5:S{$globalLastRow}),0)", self::USD_FMT],
            [11, 'Trade Terbaik', "=IFERROR(MAX(MULAI:AKHIR!L5:L{$globalLastRow}),0)", self::USD_FMT, 'Trade Terburuk', "=IFERROR(MIN(MULAI:AKHIR!L5:L{$globalLastRow}),0)", self::USD_FMT],
        ];

        foreach ($stats as [$r, $l1, $f1, $fmt1, $l2, $f2, $fmt2]) {
            $sheet->setCellValue("A{$r}", $l1);
            $sheet->setCellValue("B{$r}", $f1);
            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode($fmt1);
            $sheet->getStyle("A{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF3F4F6');

            $sheet->setCellValue("D{$r}", $l2);
            $sheet->setCellValue("E{$r}", $f2);
            $sheet->getStyle("E{$r}")->getNumberFormat()->setFormatCode($fmt2);
            $sheet->getStyle("D{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF3F4F6');
        }

        $sheet->mergeCells('A13:E13');
        $sheet->setCellValue('A13', '🗓  RINGKASAN PER PERIODE');
        $this->styleBanner($sheet, 'A13:E13', 'FF4F46E5', 11);

        $headers = ['A14' => 'Periode', 'B14' => 'Total Trade', 'C14' => 'Win Rate', 'D14' => 'Total PnL ($)', 'E14' => 'Saldo Kumulatif ($)'];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }
        $this->styleBanner($sheet, 'A14:E14', 'FF1E293B', 10);

        $row = 15;
        foreach ($periods as $idx => $period) {
            $quoted = "'".str_replace("'", "''", $period['name'])."'";
            $sr = $period['summary_row'];

            $sheet->setCellValue("A{$row}", $period['name']);
            $sheet->setCellValue("B{$row}", "={$quoted}!C{$sr}");
            $sheet->setCellValue("C{$row}", "={$quoted}!F{$sr}");
            $sheet->setCellValue("D{$row}", "={$quoted}!C".($sr + 2));
            $sheet->setCellValue("E{$row}", $idx === 0 ? "=\$B\$4+D{$row}" : '=E'.($row - 1)."+D{$row}");

            $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('0.00%');
            $sheet->getStyle("D{$row}:E{$row}")->getNumberFormat()->setFormatCode(self::USD_FMT);
            $row++;
        }

        $lastPeriodRow = max(15, $row - 1);
        $noteRow = $lastPeriodRow + 2;
        $sheet->mergeCells("A{$noteRow}:E{$noteRow}");
        $sheet->setCellValue("A{$noteRow}", 'Catatan: tambah baris baru di sini setiap kali menambah periode. Salin rumus dari baris sebelumnya lalu ganti nama sheet-nya.');
        $sheet->getStyle("A{$noteRow}")->getFont()->setItalic(true)->setSize(9)->getColor()->setARGB('FF6B7280');

        foreach (['A' => 22, 'B' => 16, 'C' => 14, 'D' => 20, 'E' => 22, 'F' => 4, 'G' => 4] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        if (count($periods) > 0) {
            $categories = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "Dashboard!\$A\$15:\$A\${$lastPeriodRow}", null, count($periods)),
            ];
            $values = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "Dashboard!\$E\$15:\$E\${$lastPeriodRow}", null, count($periods)),
            ];
            $labels = [
                new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, 'Dashboard!$E$14', null, 1),
            ];

            $series = new DataSeries(
                DataSeries::TYPE_LINECHART,
                DataSeries::GROUPING_STANDARD,
                range(0, count($values) - 1),
                $labels,
                $categories,
                $values
            );

            $plotArea = new PlotArea(null, [$series]);
            $legend = new Legend(Legend::POSITION_BOTTOM, null, false);
            $title = new Title('Progress Saldo per Periode');

            $chart = new Chart('equity_progress', $title, $legend, $plotArea, true, 0, null, null);
            $chart->setTopLeftPosition('A'.($noteRow + 2));
            $chart->setBottomRightPosition('G'.($noteRow + 17));
            $sheet->addChart($chart);
        }
    }

    /**
     * @return int Baris pertama ringkasan periode (baris Total Trade)
     */
    private function buildTradeLogSheet(
        Worksheet $sheet,
        string $title,
        Collection $trades,
        int $dataRowCount = 30,
        bool $includeExample = false
    ): int {
        $sheet->setTitle($title);
        $lastRow = 4 + $dataRowCount;

        $sheet->mergeCells('A1:Q1');
        $sheet->setCellValue('A1', '🧾  TRADE LOG — '.($includeExample ? 'NAMA PERIODE' : mb_strtoupper($title)));
        $this->styleBanner($sheet, 'A1:Q1', 'FF1E293B', 16);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $sheet->mergeCells('A2:Q2');
        $sheet->setCellValue('A2', 'Isi kolom berwarna BIRU secara manual. Kolom lainnya (Rasio R:R, Hasil, Saldo Berjalan) terisi otomatis — jangan diubah.');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF475569');

        $headers = [
            'No', 'Tanggal', 'Pair / Instrumen', 'Arah', 'Harga Entry', 'Harga TP', 'Harga SL',
            'Harga Exit', 'Lot / Size', 'Risiko ($)', 'Rasio R:R', 'PnL ($)', 'Hasil',
            'Kondisi Psikologis', 'Alasan Entry', 'Refleksi / Catatan', 'Saldo Berjalan ($)',
        ];

        foreach ($headers as $i => $text) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$col}4", $text);
        }
        $this->styleBanner($sheet, 'A4:Q4', 'FF1E293B', 10);
        $sheet->getRowDimension(4)->setRowHeight(26);

        $dvPair = $this->makeListValidation(self::PAIR_LIST, false);
        $dvDir = $this->makeListValidation(self::DIR_LIST, true);
        $dvPsych = $this->makeListValidation(self::PSYCH_LIST, false);

        for ($idx = 0; $idx < $dataRowCount; $idx++) {
            $r = 5 + $idx;
            $zebra = $idx % 2 === 1 ? 'FFF9FAFB' : 'FFFFFFFF';
            $sheet->getStyle("A{$r}:Q{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($zebra);

            // Rumus otomatis kolom A, K, M, Q + helper tersembunyi R..U
            $sheet->setCellValue("A{$r}", "=IF(B{$r}=\"\",\"\",ROW()-4)");
            $sheet->setCellValue("K{$r}", "=IFERROR(IF(OR(F{$r}=\"\",G{$r}=\"\",E{$r}=\"\"),\"\",ROUND(ABS(F{$r}-E{$r})/ABS(E{$r}-G{$r}),2)),\"\")");
            $sheet->setCellValue("M{$r}", "=IF(L{$r}=\"\",\"\",IF(L{$r}>0,\"Profit\",IF(L{$r}<0,\"Loss\",\"BEP\")))");
            $sheet->setCellValue("Q{$r}", "=IF(L{$r}=\"\",\"\",SUM(\$L\$5:L{$r}))");
            $sheet->setCellValue("R{$r}", "=IF(L{$r}=\"\",0,IF(L{$r}>0,1,0))");
            $sheet->setCellValue("S{$r}", "=IF(L{$r}=\"\",0,IF(L{$r}<0,1,0))");
            $sheet->setCellValue("T{$r}", "=IF(R{$r}=1,L{$r},0)");
            $sheet->setCellValue("U{$r}", "=IF(S{$r}=1,L{$r},0)");

            if ($idx < $trades->count()) {
                $t = $trades[$idx];
                $sheet->setCellValue("B{$r}", ExcelDate::PHPToExcel($t->open_time->copy()->startOfDay()));
                $sheet->setCellValue("C{$r}", $t->symbol);
                $sheet->setCellValue("D{$r}", ucfirst(strtolower((string) $t->direction)));
                $sheet->setCellValue("E{$r}", (float) $t->entry_price);
                $sheet->setCellValue("F{$r}", $t->tp_price !== null ? (float) $t->tp_price : null);
                $sheet->setCellValue("G{$r}", $t->sl_price !== null ? (float) $t->sl_price : null);
                $sheet->setCellValue("H{$r}", (float) $t->exit_price);
                $sheet->setCellValue("I{$r}", (float) $t->lot);
                $sheet->setCellValue("J{$r}", $t->risk_amount !== null ? (float) $t->risk_amount : null);
                $sheet->setCellValue("L{$r}", round((float) $t->pnl_net, 2));
                $sheet->setCellValue("N{$r}", $t->psychology_tag);
                $sheet->setCellValue("O{$r}", $t->entry_reason);
                $sheet->setCellValue("P{$r}", $t->reflection_notes);
            } elseif ($includeExample && $idx === 0) {
                $sheet->setCellValue("B{$r}", ExcelDate::PHPToExcel(Carbon::create(2026, 1, 1)));
                $sheet->setCellValue("C{$r}", 'EURUSD');
                $sheet->setCellValue("D{$r}", 'Buy');
                $sheet->setCellValue("E{$r}", 1.1);
                $sheet->setCellValue("F{$r}", 1.105);
                $sheet->setCellValue("G{$r}", 1.098);
                $sheet->setCellValue("H{$r}", 1.105);
                $sheet->setCellValue("I{$r}", 0.1);
                $sheet->setCellValue("J{$r}", 20);
                $sheet->setCellValue("L{$r}", 50);
                $sheet->setCellValue("N{$r}", 'Tenang');
                $sheet->setCellValue("O{$r}", 'Contoh: breakout support/resistance + konfirmasi');
                $sheet->setCellValue("P{$r}", 'Contoh: hapus baris ini lalu isi transaksi asli Anda.');
            }

            // Styling teks biru untuk kolom input & hitam untuk kolom rumus
            foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'L', 'N', 'O', 'P'] as $col) {
                $sheet->getStyle("{$col}{$r}")->getFont()->getColor()->setARGB('FF1D4ED8');
            }
            foreach (['A', 'K', 'M', 'Q'] as $col) {
                $sheet->getStyle("{$col}{$r}")->getFont()->getColor()->setARGB('FF1F2937');
            }

            $sheet->getStyle("B{$r}")->getNumberFormat()->setFormatCode('yyyy-mm-dd');
            $sheet->getStyle("E{$r}:H{$r}")->getNumberFormat()->setFormatCode('#,##0.00000');
            $sheet->getStyle("I{$r}")->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle("J{$r}")->getNumberFormat()->setFormatCode(self::USD_FMT);
            $sheet->getStyle("K{$r}")->getNumberFormat()->setFormatCode('0.00"R"');
            $sheet->getStyle("L{$r}")->getNumberFormat()->setFormatCode(self::USD_FMT);
            $sheet->getStyle("Q{$r}")->getNumberFormat()->setFormatCode(self::USD_FMT);
            $sheet->getStyle("O{$r}:P{$r}")->getAlignment()->setWrapText(true);

            $sheet->getCell("C{$r}")->setDataValidation(clone $dvPair);
            $sheet->getCell("D{$r}")->setDataValidation(clone $dvDir);
            $sheet->getCell("N{$r}")->setDataValidation(clone $dvPsych);
        }

        // Border tipis tabel data
        $sheet->getStyle("A4:Q{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE5E7EB');

        // Conditional formatting kolom PnL (L) & Hasil (M)
        $condPnlWin = new Conditional();
        $condPnlWin->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_GREATERTHAN)->addCondition('0');
        $condPnlWin->getStyle()->getFont()->getColor()->setARGB('FF16A34A');

        $condPnlLoss = new Conditional();
        $condPnlLoss->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_LESSTHAN)->addCondition('0');
        $condPnlLoss->getStyle()->getFont()->getColor()->setARGB('FFDC2626');
        $sheet->getStyle("L5:L{$lastRow}")->setConditionalStyles([$condPnlWin, $condPnlLoss]);

        $sheet->getStyle("M5:M{$lastRow}")->setConditionalStyles([
            $this->makeBadgeConditional('"Profit"', 'FFDCFCE7', 'FF16A34A'),
            $this->makeBadgeConditional('"Loss"', 'FFFEE2E2', 'FFDC2626'),
            $this->makeBadgeConditional('"BEP"', 'FFF3F4F6', 'FF6B7280'),
        ]);

        // Sembunyikan kolom helper R..U
        foreach (['R', 'S', 'T', 'U'] as $col) {
            $sheet->getColumnDimension($col)->setVisible(false);
        }

        // Blok Ringkasan Periode Ini
        $bannerRow = $lastRow + 2;
        $sheet->mergeCells("A{$bannerRow}:F{$bannerRow}");
        $sheet->setCellValue("A{$bannerRow}", '📈  RINGKASAN PERIODE INI');
        $this->styleBanner($sheet, "A{$bannerRow}:F{$bannerRow}", 'FF4F46E5', 11);

        $sr = $bannerRow + 1;
        $summaryRows = [
            [$sr, 'Total Trade', "=COUNT(L5:L{$lastRow})", '0', 'Win Rate', "=IFERROR(SUM(R5:R{$lastRow})/COUNT(L5:L{$lastRow}),0)", '0.00%'],
            [$sr + 1, 'Menang', "=SUM(R5:R{$lastRow})", '0', 'Kalah', "=SUM(S5:S{$lastRow})", '0'],
            [$sr + 2, 'Total PnL', "=SUM(L5:L{$lastRow})", self::USD_FMT, 'Profit Factor', "=IFERROR(SUM(T5:T{$lastRow})/ABS(SUM(U5:U{$lastRow})),0)", '0.00'],
            [$sr + 3, 'Rata-rata Profit', "=IFERROR(SUM(T5:T{$lastRow})/SUM(R5:R{$lastRow}),0)", self::USD_FMT, 'Rata-rata Loss', "=IFERROR(SUM(U5:U{$lastRow})/SUM(S5:S{$lastRow}),0)", self::USD_FMT],
        ];

        foreach ($summaryRows as [$r, $l1, $f1, $fmt1, $l2, $f2, $fmt2]) {
            $sheet->mergeCells("A{$r}:B{$r}");
            $sheet->setCellValue("A{$r}", $l1);
            $sheet->setCellValue("C{$r}", $f1);
            $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode($fmt1);
            $sheet->getStyle("A{$r}:B{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF3F4F6');

            $sheet->mergeCells("D{$r}:E{$r}");
            $sheet->setCellValue("D{$r}", $l2);
            $sheet->setCellValue("F{$r}", $f2);
            $sheet->getStyle("F{$r}")->getNumberFormat()->setFormatCode($fmt2);
            $sheet->getStyle("D{$r}:E{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFF3F4F6');
        }

        // Lebar kolom persis nyaman dibaca
        $widths = [
            'A' => 5, 'B' => 13, 'C' => 15, 'D' => 9, 'E' => 13, 'F' => 13, 'G' => 13,
            'H' => 13, 'I' => 10, 'J' => 12, 'K' => 11, 'L' => 13, 'M' => 10,
            'N' => 18, 'O' => 36, 'P' => 36, 'Q' => 16,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A5');

        return $sr;
    }

    private function styleBanner(Worksheet $sheet, string $range, string $argb, int $size): void
    {
        $style = $sheet->getStyle($range);
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($argb);
        $style->getFont()->setBold(true)->setSize($size)->getColor()->setARGB('FFFFFFFF');
        $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    private function makeListValidation(string $formula, bool $strict): DataValidation
    {
        $dv = new DataValidation();
        $dv->setType(DataValidation::TYPE_LIST);
        $dv->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $dv->setAllowBlank(true);
        $dv->setShowDropDown(true);
        $dv->setShowErrorMessage($strict);
        $dv->setFormula1($formula);

        return $dv;
    }

    private function makeBadgeConditional(string $quotedText, string $bgArgb, string $fontArgb): Conditional
    {
        $cond = new Conditional();
        $cond->setConditionType(Conditional::CONDITION_CELLIS)
            ->setOperatorType(Conditional::OPERATOR_EQUAL)
            ->addCondition($quotedText);
        $cond->getStyle()->getFont()->setBold(true)->getColor()->setARGB($fontArgb);
        $cond->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($bgArgb);
        $cond->getStyle()->getFill()->getEndColor()->setARGB($bgArgb);

        return $cond;
    }
}