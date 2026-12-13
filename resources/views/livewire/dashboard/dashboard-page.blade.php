<div class="space-y-6">
    {{-- Header Filter Periode --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-bold">Ringkasan Performa Trading</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Menampilkan {{ $accounts->count() }} akun aktif · Zona waktu {{ $user->timezone }}
            </p>
        </div>

        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
            @foreach (['7d' => '7 Hari', '30d' => '30 Hari', '90d' => '90 Hari', 'ytd' => 'YTD', 'all' => 'Semua'] as $key => $label)
                <button
                    wire:click="$set('period', '{{ $key }}')"
                    class="rounded-lg px-3 py-1.5 text-xs font-medium transition {{ $period === $key ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Banner Peringatan Aturan Risiko (FR-9) --}}
    @foreach ($riskAlerts as $alert)
        <div class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-300">
            ⚠ {{ $alert }}
        </div>
    @endforeach

    {{-- Baris 1: 4 Kartu KPI Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Saldo Saat Ini</div>
            <div class="mt-2 text-xl font-bold font-numeric">${{ number_format($totalBalance, 2) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">TWR: <span class="font-numeric {{ $kpi['twr_pct'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">{{ $kpi['twr_pct'] >= 0 ? '+' : '' }}{{ $kpi['twr_pct'] }}%</span></div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Total PnL Net</div>
            <div class="mt-2 text-xl font-bold font-numeric {{ $kpi['net_pnl'] >= 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                {{ $kpi['net_pnl'] >= 0 ? '+' : '' }}${{ number_format($kpi['net_pnl'], 2) }}
            </div>
            <div class="mt-1 text-[11px] text-slate-400">{{ $kpi['total_trades'] }} trade tertutup</div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Win Rate & Profit Factor</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl font-bold font-numeric">{{ number_format($kpi['win_rate'], 1) }}%</span>
                <span class="text-xs font-numeric text-indigo-400">PF {{ $kpi['profit_factor'] ?? '∞' }}</span>
            </div>
            <div class="mt-1 text-[11px] text-slate-400">{{ $kpi['wins'] }}W · {{ $kpi['losses'] }}L · {{ $kpi['breakevens'] }}BE</div>
        </x-ui.card>

        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Skor Disiplin & Quick Fill</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-xl font-bold font-numeric text-emerald-400">{{ $kpi['discipline_score'] }}/100</span>
                <span class="text-xs font-numeric text-amber-400">{{ $incompleteCount }} belum lengkap</span>
            </div>
            <div class="mt-1 text-[11px] text-slate-400">
                <a href="{{ route('journal.quick-fill') }}" wire:navigate class="text-indigo-400 hover:underline">Buka antrean Quick Fill →</a>
            </div>
        </x-ui.card>
    </div>

    {{-- Baris 2: Metrik Lanjutan (Expectancy, Max Drawdown, Payoff, Streak) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-400">Expectancy / Trade</div>
            <div class="mt-1 font-numeric text-base font-bold {{ $kpi['expectancy'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                ${{ number_format($kpi['expectancy'], 2) }}
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-400">Max Drawdown</div>
            <div class="mt-1 font-numeric text-base font-bold text-rose-400">
                -${{ number_format($kpi['max_drawdown_amount'], 2) }} ({{ $kpi['max_drawdown_pct'] }}%)
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-400">Payoff Ratio (Avg W/L)</div>
            <div class="mt-1 font-numeric text-base font-bold">{{ $kpi['payoff_ratio'] ?? '∞' }}</div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-400">Streak Terpanjang</div>
            <div class="mt-1 font-numeric text-base font-bold">
                <span class="text-emerald-400">{{ $kpi['max_win_streak'] }}W</span> / <span class="text-rose-400">{{ $kpi['max_loss_streak'] }}L</span>
            </div>
        </x-ui.card>
    </div>

    {{-- Baris 3: Grafik Interaktif Equity Curve & Daily PnL --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4" wire:key="dashboard-charts-{{ $period }}-{{ md5(json_encode($charts)) }}">
        <x-ui.card class="lg:col-span-2">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold">Kurva Ekuitas (Equity Curve)</h3>
                <span class="text-[11px] text-slate-400">Saldo berjalan kumulatif</span>
            </div>
            <div
                x-data="{
                    init() {
                        if (typeof ApexCharts === 'undefined') return;
                        new ApexCharts(this.$refs.el, {
                            chart: { type: 'area', height: 260, toolbar: { show: false }, background: 'transparent', foreColor: '#94a3b8' },
                            series: [{ name: 'Ekuitas', data: @js($charts['equity_values']) }],
                            xaxis: { categories: @js($charts['equity_labels']), labels: { show: false } },
                            stroke: { curve: 'smooth', width: 2.5, colors: ['#6366f1'] },
                            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02 } },
                            dataLabels: { enabled: false },
                            grid: { borderColor: '#1e293b' },
                            theme: { mode: 'dark' }
                        }).render();
                    }
                }"
            >
                <div x-ref="el"></div>
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold">PnL Harian</h3>
                <span class="text-[11px] text-slate-400">Profit vs Loss</span>
            </div>
            <div
                x-data="{
                    init() {
                        if (typeof ApexCharts === 'undefined') return;
                        const vals = @js($charts['daily_values']);
                        new ApexCharts(this.$refs.el, {
                            chart: { type: 'bar', height: 260, toolbar: { show: false }, background: 'transparent', foreColor: '#94a3b8' },
                            series: [{ name: 'PnL', data: vals }],
                            xaxis: { categories: @js($charts['daily_labels']) },
                            plotOptions: {
                                bar: {
                                    borderRadius: 4,
                                    colors: {
                                        ranges: [
                                            { from: -999999999, to: -0.0001, color: '#f43f5e' },
                                            { from: 0, to: 999999999, color: '#10b981' }
                                        ]
                                    }
                                }
                            },
                            dataLabels: { enabled: false },
                            grid: { borderColor: '#1e293b' },
                            theme: { mode: 'dark' }
                        }).render();
                    }
                }"
            >
                <div x-ref="el"></div>
            </div>
        </x-ui.card>
    </div>

    {{-- Baris 4: Tabel 10 Trade Terakhir --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
            <h3 class="text-sm font-bold">10 Trade Terakhir</h3>
            <a href="{{ route('journal.index') }}" wire:navigate class="text-xs font-medium text-indigo-400 hover:underline">Lihat Semua Jurnal →</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-100/70 text-slate-500 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 font-medium">Waktu</th>
                        <th class="px-4 py-3 font-medium">Pair</th>
                        <th class="px-4 py-3 font-medium">Arah</th>
                        <th class="px-4 py-3 font-medium text-right">PnL Net</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800/80">
                    @forelse ($recentTrades as $trade)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-numeric text-slate-400">
                                {{ $trade->close_time ? $user->toUserTimezone($trade->close_time)->format('d M Y H:i') : '-' }}
                            </td>
                            <td class="px-4 py-3 font-bold">{{ $trade->symbol }}</td>
                            <td class="px-4 py-3 uppercase">
                                <x-ui.badge :variant="$trade->direction === 'buy' ? 'success' : 'danger'">
                                    {{ $trade->direction }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-right font-numeric font-semibold {{ $trade->pnl_net >= 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                                {{ $trade->pnl_net >= 0 ? '+' : '' }}{{ number_format((float) $trade->pnl_net, 2) }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($trade->note?->is_complete)
                                    <x-ui.badge variant="success">Lengkap</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning">Belum Lengkap</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('journal.show', $trade) }}" wire:navigate class="text-indigo-400 hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">
                                Belum ada trade tercatat. Tambahkan akun trading dan catat trade pertama Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>