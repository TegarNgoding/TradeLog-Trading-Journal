<?php

namespace App\Exports;

use App\Models\TradeNote;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TradesJournalExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(
        protected Collection $trades,
        protected User $user
    ) {}

    public function collection(): Collection
    {
        return $this->trades;
    }

    public function headings(): array
    {
        return TradeTemplateExport::columns();
    }

    public function map($trade): array
    {
        $psychKey = $trade->note?->psychology;
        $psychLabel = $psychKey ? (TradeNote::PSYCHOLOGIES[$psychKey] ?? $psychKey) : '';

        return [
            $trade->trade_no,
            $trade->symbol,
            ucfirst($trade->direction),
            $trade->open_time ? $this->user->toUserTimezone($trade->open_time)->format('Y-m-d H:i:s') : '',
            $trade->close_time ? $this->user->toUserTimezone($trade->close_time)->format('Y-m-d H:i:s') : '',
            (float) $trade->entry_price,
            $trade->exit_price !== null ? (float) $trade->exit_price : '',
            $trade->tp !== null ? (float) $trade->tp : '',
            $trade->sl !== null ? (float) $trade->sl : '',
            (float) $trade->lot,
            $trade->risk_amount !== null ? (float) $trade->risk_amount : '',
            (float) $trade->commission,
            (float) $trade->swap,
            $trade->pnl_net !== null ? (float) $trade->pnl_net : '',
            $psychLabel,
            $trade->note?->psychology_score ?? '',
            $trade->note?->strategy?->name ?? '',
            $trade->note?->entry_reason ?? '',
            $trade->note?->reflection ?? '',
            $trade->balance_after !== null ? (float) $trade->balance_after : '',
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