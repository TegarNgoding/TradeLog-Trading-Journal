<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TradeTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public static function columns(): array
    {
        return [
            'No',
            'Pair',
            'Buy/Sell',
            'Waktu Buka',
            'Waktu Tutup',
            'Harga Masuk',
            'Harga Keluar',
            'TP',
            'SL',
            'Lot',
            'Risiko',
            'Komisi',
            'Swap',
            'PnL',
            'Kondisi Psikologis',
            'Skala Psikologi',
            'Strategi',
            'Alasan Entry',
            'Refleksi',
            'Saldo',
        ];
    }

    public function headings(): array
    {
        return self::columns();
    }

    public function array(): array
    {
        return [
            [
                1,
                'XAUUSD',
                'Buy',
                '2026-12-10 08:15:00',
                '2026-12-10 10:40:00',
                2640.00,
                2652.00,
                2655.00,
                2635.00,
                0.05,
                25.00,
                -0.35,
                0.00,
                59.65,
                'Tenang & Objektif',
                5,
                'Breakout & Retest',
                'Breakout resistance sesi London + retest valid di M15',
                'Sabar menunggu konfirmasi candle close, disiplin SL',
                1059.65,
            ],
            [
                2,
                'EURUSD',
                'Sell',
                '2026-12-11 13:30:00',
                '2026-12-11 14:15:00',
                1.05500,
                1.05700,
                1.05000,
                1.05700,
                0.10,
                20.00,
                -0.70,
                0.00,
                -20.70,
                'FOMO (Takut Tertinggal)',
                2,
                'Supply & Demand',
                'Masuk terburu-buru sebelum rilis data inflasi US',
                'Hindari entry menjelang high impact news',
                1038.95,
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '312E81'],
                ],
            ],
        ];
    }
}