<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Performa Trading — TradeLog</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        h1 { font-size: 18px; margin-bottom: 2px; color: #1e1b4b; }
        .sub { color: #64748b; font-size: 10px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; font-weight: bold; }
        .right { text-align: right; }
        .pos { color: #059669; font-weight: bold; }
        .neg { color: #e11d48; font-weight: bold; }
    </style>
</head>
<body>
    <h1>TradeLog — Laporan Rekap Performa Trading</h1>
    <div class="sub">Trader: {{ $user->name }} ({{ $user->email }}) · Periode: {{ $startStr }} s/d {{ $endStr }} ({{ $user->timezone }})</div>

    <table>
        <tr>
            <th>Total Trade</th>
            <th>Win Rate</th>
            <th>Profit Factor</th>
            <th>Expectancy</th>
            <th>Max Drawdown</th>
            <th>Net PnL</th>
        </tr>
        <tr>
            <td>{{ $summary['total_trades'] }} ({{ $summary['wins'] }}W/{{ $summary['losses'] }}L)</td>
            <td>{{ $summary['win_rate'] }}%</td>
            <td>{{ $summary['profit_factor'] ?? '∞' }}</td>
            <td>${{ number_format($summary['expectancy'], 2) }}</td>
            <td class="neg">-${{ number_format($summary['max_drawdown_amount'], 2) }} ({{ $summary['max_drawdown_pct'] }}%)</td>
            <td class="{{ $summary['net_pnl'] >= 0 ? 'pos' : 'neg' }}">${{ number_format($summary['net_pnl'], 2) }}</td>
        </tr>
    </table>

    <h3>Daftar Transaksi Tertutup</h3>
    <table>
        <thead>
            <tr>
                <th>Waktu Tutup</th>
                <th>Pair</th>
                <th>Arah</th>
                <th class="right">Lot</th>
                <th class="right">Entry</th>
                <th class="right">Exit</th>
                <th class="right">PnL Net</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($trades as $t)
                <tr>
                    <td>{{ $t->close_time ? $user->toUserTimezone($t->close_time)->format('Y-m-d H:i') : '-' }}</td>
                    <td>{{ $t->symbol }}</td>
                    <td>{{ strtoupper($t->direction) }}</td>
                    <td class="right">{{ number_format((float) $t->lot, 2) }}</td>
                    <td class="right">{{ $t->entry_price }}</td>
                    <td class="right">{{ $t->exit_price ?? '-' }}</td>
                    <td class="right {{ $t->pnl_net >= 0 ? 'pos' : 'neg' }}">${{ number_format((float) $t->pnl_net, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>