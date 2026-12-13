<div class="space-y-6">
    {{-- Header & Kontrol Periode --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <h2 class="text-base font-bold">Rekap & Laporan Performa ({{ $periodLabel }})</h2>
            <p class="text-xs text-slate-400">Perbandingan periode berjalan terhadap periode sebelumnya beserta rincian Pair, Strategi & Sesi.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl border border-slate-800 bg-slate-900 p-1">
                @foreach (['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan', 'yearly' => 'Tahunan', 'custom' => 'Kustom'] as $k => $lbl)
                    <button wire:click="$set('timeframe', '{{ $k }}')" class="rounded-lg px-2.5 py-1.5 text-xs font-medium {{ $timeframe === $k ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white' }}">
                        {{ $lbl }}
                    </button>
                @endforeach
            </div>

            <a href="{{ route('reports.pdf', ['start' => $curStartStr, 'end' => $curEndStr]) }}" class="rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-500">
                ↓ Unduh Laporan PDF
            </a>
        </div>
    </div>

    @if ($timeframe === 'custom')
        <x-ui.card padding="p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] text-slate-400 mb-1">Dari Tanggal</label>
                    <input type="date" wire:model.live="customStart" class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] text-slate-400 mb-1">Sampai Tanggal</label>
                    <input type="date" wire:model.live="customEnd" class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs">
                </div>
            </div>
        </x-ui.card>
    @endif

    {{-- Kartu Perbandingan Periode (↑/↓ %) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card>
            <div class="text-xs text-slate-400">PnL Net Periode</div>
            <div class="mt-2 font-numeric text-xl font-bold {{ $currentSummary['net_pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                ${{ number_format($currentSummary['net_pnl'], 2) }}
            </div>
            <div class="mt-1 text-[11px] font-numeric">
                @if ($deltas['net_pnl'] !== null)
                    <span class="{{ $deltas['net_pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                        {{ $deltas['net_pnl'] >= 0 ? '↑ +' : '↓ ' }}{{ $deltas['net_pnl'] }}%
                    </span>
                @else
                    <span class="text-slate-500">Periode pembanding $0</span>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-400">Win Rate</div>
            <div class="mt-2 font-numeric text-xl font-bold">{{ $currentSummary['win_rate'] }}%</div>
            <div class="mt-1 text-[11px] font-numeric {{ $deltas['win_rate'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                {{ $deltas['win_rate'] >= 0 ? '↑ +' : '↓ ' }}{{ $deltas['win_rate'] }}% poin
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-400">Profit Factor & TWR</div>
            <div class="mt-2 font-numeric text-xl font-bold">
                PF {{ $currentSummary['profit_factor'] ?? '∞' }}
            </div>
            <div class="mt-1 text-[11px] font-numeric text-indigo-400">
                TWR: {{ $currentSummary['twr_pct'] >= 0 ? '+' : '' }}{{ $currentSummary['twr_pct'] }}%
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-400">Total Trade & Expectancy</div>
            <div class="mt-2 font-numeric text-xl font-bold">{{ $currentSummary['total_trades'] }} Trade</div>
            <div class="mt-1 text-[11px] font-numeric text-slate-400">
                Expectancy: ${{ number_format($currentSummary['expectancy'], 2) }}/trade
            </div>
        </x-ui.card>
    </div>

    {{-- 3 Tabel Breakdown: Pair, Strategi, dan Sesi Trading --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        @foreach ([
            'Performa per Pair' => $breakdowns['by_pair'],
            'Performa per Strategi' => $breakdowns['by_strategy'],
            'Performa per Sesi' => $breakdowns['by_session'],
        ] as $title => $items)
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-slate-800 px-4 py-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-300">{{ $title }}</h3>
                </div>
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-950/60 text-slate-400">
                        <tr>
                            <th class="px-3.5 py-2">Kategori</th>
                            <th class="px-3.5 py-2 text-right">WR</th>
                            <th class="px-3.5 py-2 text-right">Net PnL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($items as $row)
                            <tr>
                                <td class="px-3.5 py-2.5 font-medium">
                                    {{ $row['name'] }}
                                    <span class="block text-[10px] text-slate-500">{{ $row['total_trades'] }} trade</span>
                                </td>
                                <td class="px-3.5 py-2.5 text-right font-numeric">{{ $row['win_rate'] }}%</td>
                                <td class="px-3.5 py-2.5 text-right font-numeric font-semibold {{ $row['net_pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                    ${{ number_format($row['net_pnl'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-slate-500">Belum ada data pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-ui.card>
        @endforeach
    </div>
</div>