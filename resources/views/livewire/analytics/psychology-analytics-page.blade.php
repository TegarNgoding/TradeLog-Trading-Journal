<div class="space-y-6">
    <div>
        <h2 class="text-base font-bold">Analitik Psikologi & Skor Disiplin Trader</h2>
        <p class="text-xs text-slate-400">Ukur dampak kondisi emosional dan deteksi pola revenge trading terhadap hasil PnL Anda.</p>
    </div>

    {{-- Skor Disiplin (0 - 100) --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
        <x-ui.card class="border-indigo-500/40 bg-indigo-950/15">
            <div class="text-xs text-indigo-300">Skor Disiplin Keseluruhan</div>
            <div class="mt-2 font-numeric text-3xl font-bold text-white">{{ $summary['discipline_score'] }}<span class="text-sm text-slate-400">/100</span></div>
            <div class="mt-1 text-[11px] text-slate-400">Gabungan kelengkapan jurnal, risiko & emosi</div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-400">Kelengkapan Jurnal (Bobot 40%)</div>
            <div class="mt-2 font-numeric text-xl font-bold">{{ $summary['discipline_breakdown']['journal_pct'] }}%</div>
            <div class="mt-1 text-[11px] text-slate-500">Trade dengan alasan, psikologi & refleksi</div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-400">Kepatuhan Risiko (Bobot 40%)</div>
            <div class="mt-2 font-numeric text-xl font-bold text-emerald-400">{{ $summary['discipline_breakdown']['risk_compliance_pct'] }}%</div>
            <div class="mt-1 text-[11px] text-slate-500">Sesuai batas risiko & jumlah trade harian</div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-400">Stabilitas Emosi (Bobot 20%)</div>
            <div class="mt-2 font-numeric text-xl font-bold">{{ $summary['discipline_breakdown']['emotional_control_pct'] }}%</div>
            <div class="mt-1 text-[11px] text-slate-500">Bebas FOMO, Revenge & Greed</div>
        </x-ui.card>
    </div>

    {{-- Detektor Revenge Trading --}}
    <x-ui.card class="border-amber-500/30">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-amber-300">Detektor Revenge Trading (≤ 30 Menit Setelah Loss)</h3>
                <p class="text-xs text-slate-400 mt-0.5">
                    Terdeteksi <strong class="text-white font-numeric">{{ $psychAnalysis['revenge_trades']->count() }}</strong> transaksi dibuka cepat setelah mengalami kerugian.
                </p>
            </div>
            <div class="text-right font-numeric">
                <div class="text-xs text-slate-400">Win Rate / Net PnL Revenge Trade</div>
                <div class="text-sm font-bold {{ $psychAnalysis['revenge_summary']['net_pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ $psychAnalysis['revenge_summary']['win_rate'] }}% · ${{ number_format($psychAnalysis['revenge_summary']['net_pnl'], 2) }}
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Tabel Performa per Kondisi Psikologis --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="border-b border-slate-800 px-5 py-3.5">
            <h3 class="text-sm font-bold">Performa Berdasarkan Kondisi Psikologis</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/60 text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Kondisi Psikologis</th>
                        <th class="px-4 py-3 text-right">Total Trade</th>
                        <th class="px-4 py-3 text-right">Win Rate</th>
                        <th class="px-4 py-3 text-right">Profit Factor</th>
                        <th class="px-4 py-3 text-right">Expectancy</th>
                        <th class="px-4 py-3 text-right">Total Net PnL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($psychAnalysis['by_emotion'] as $row)
                        <tr>
                            <td class="px-4 py-3 font-semibold">{{ $row['label'] }}</td>
                            <td class="px-4 py-3 text-right font-numeric">{{ $row['total_trades'] }}</td>
                            <td class="px-4 py-3 text-right font-numeric">{{ $row['win_rate'] }}%</td>
                            <td class="px-4 py-3 text-right font-numeric">{{ $row['profit_factor'] ?? '∞' }}</td>
                            <td class="px-4 py-3 text-right font-numeric">${{ number_format($row['expectancy'], 2) }}</td>
                            <td class="px-4 py-3 text-right font-numeric font-bold {{ $row['net_pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                ${{ number_format($row['net_pnl'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Belum ada catatan psikologi pada trade. Lengkapi catatan dari detail trade.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>