<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-bold">Kalender PnL Heatmap — {{ $monthTitle }}</h2>
            <p class="text-xs text-slate-400">
                Total PnL Bulan Ini:
                <span class="font-numeric font-bold {{ $monthPnl >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ $monthPnl >= 0 ? '+' : '' }}${{ number_format($monthPnl, 2) }}
                </span>
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button wire:click="previousMonth" class="rounded-xl border border-slate-700 px-3 py-1.5 text-xs hover:bg-slate-800">← Bulan Lalu</button>
            <button wire:click="nextMonth" class="rounded-xl border border-slate-700 px-3 py-1.5 text-xs hover:bg-slate-800">Bulan Depan →</button>
        </div>
    </div>

    <x-ui.card padding="p-3 sm:p-5" class="overflow-x-auto">
        <div class="min-w-[700px]">
            <div class="grid grid-cols-8 gap-2 text-center text-[11px] font-semibold text-slate-400 mb-2">
                <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div>Min</div>
                <div class="text-indigo-400">Rekap Minggu</div>
            </div>

            <div class="space-y-2">
                @foreach ($weeks as $wIdx => $week)
                    <div class="grid grid-cols-8 gap-2">
                        @foreach ($week['days'] as $cell)
                            @php
                                $bgClass = 'border-slate-800/70 bg-slate-950/40';
                                if ($cell['in_month'] && $cell['count'] > 0) {
                                    $bgClass = $cell['pnl'] >= 0
                                        ? ($cell['intensity'] > 0.5 ? 'border-emerald-500/60 bg-emerald-500/25' : 'border-emerald-500/35 bg-emerald-500/12')
                                        : ($cell['intensity'] > 0.5 ? 'border-rose-500/60 bg-rose-500/25' : 'border-rose-500/35 bg-rose-500/12');
                                }
                            @endphp
                            <button
                                type="button"
                                wire:click="selectDate('{{ $cell['date'] }}')"
                                class="h-20 rounded-xl border p-2 text-left flex flex-col justify-between transition hover:ring-1 hover:ring-indigo-400 {{ $bgClass }} {{ $cell['in_month'] ? '' : 'opacity-35' }} {{ $selectedDate === $cell['date'] ? 'ring-2 ring-indigo-500' : '' }}"
                            >
                                <span class="font-numeric text-[11px] text-slate-400">{{ $cell['day'] }}</span>
                                @if ($cell['count'] > 0)
                                    <div>
                                        <div class="font-numeric text-xs font-bold {{ $cell['pnl'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">
                                            {{ $cell['pnl'] >= 0 ? '+' : '' }}${{ number_format($cell['pnl'], 2) }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">{{ $cell['count'] }} trade</div>
                                    </div>
                                @endif
                            </button>
                        @endforeach

                        {{-- Kolom Ringkasan Mingguan --}}
                        <div class="h-20 rounded-xl border border-slate-800 bg-slate-900/90 p-2 flex flex-col justify-between">
                            <span class="text-[10px] text-slate-400">Minggu #{{ $wIdx + 1 }}</span>
                            <div>
                                <div class="font-numeric text-xs font-bold {{ $week['week_pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                    {{ $week['week_pnl'] >= 0 ? '+' : '' }}${{ number_format($week['week_pnl'], 2) }}
                                </div>
                                <div class="text-[10px] text-slate-500">{{ $week['week_trades'] }} trade</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-ui.card>

    {{-- Detail Tanggal Terpilih --}}
    @if ($selectedDate)
        <x-ui.card class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold">Detail Transaksi Tanggal {{ $selectedDate }}</h3>
                <a href="{{ route('daily-journal.index', ['date' => $selectedDate]) }}" wire:navigate class="text-xs text-indigo-400 hover:underline">
                    {{ $selectedDayJournal ? 'Lihat / Edit Jurnal Harian →' : '+ Tulis Jurnal Harian →' }}
                </a>
            </div>

            @if ($selectedDayTrades->isEmpty())
                <p class="text-xs text-slate-400">Tidak ada transaksi tertutup pada tanggal ini.</p>
            @else
                <div class="divide-y divide-slate-800">
                    @foreach ($selectedDayTrades as $t)
                        <div class="py-2.5 flex items-center justify-between text-xs">
                            <div>
                                <span class="font-bold">{{ $t->symbol }}</span>
                                <span class="uppercase text-slate-400 ml-1.5">{{ $t->direction }} · {{ $t->lot }} lot</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-numeric font-bold {{ $t->pnl_net >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                    ${{ number_format((float) $t->pnl_net, 2) }}
                                </span>
                                <a href="{{ route('journal.show', $t) }}" wire:navigate class="text-indigo-400 hover:underline">Buka</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @endif
</div>