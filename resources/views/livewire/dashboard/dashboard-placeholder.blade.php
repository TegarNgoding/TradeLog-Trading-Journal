{{-- resources/views/livewire/dashboard/dashboard-placeholder.blade.php --}}
<div class="space-y-6">
    @if ($incompleteTradesCount > 0)
        <x-ui.card class="border-amber-500/40 bg-amber-500/5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-amber-400">
                        {{ $incompleteTradesCount }} Trade Belum Dilengkapi
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Lengkapi kondisi psikologis, alasan entry, dan refleksi dalam hitungan detik menggunakan Quick Fill.
                    </p>
                </div>
                <a href="{{ route('journal.quick-fill') }}" wire:navigate class="self-start sm:self-auto rounded-xl bg-amber-500 px-4 py-2 text-xs font-semibold text-slate-950 hover:bg-amber-400">
                    Mulai Quick Fill →
                </a>
            </div>
        </x-ui.card>
    @endif

    {{-- Kartu Ringkas Metrik Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Saldo Saat Ini</div>
            <div class="mt-2 text-xl font-bold font-numeric">{{ $user->formatMoney($currentBalance) }}</div>
            <div class="mt-1 text-[11px] text-slate-400">{{ $accounts->count() }} Akun aktif</div>
        </x-ui.card>
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Total PnL Net</div>
            <div class="mt-2 text-xl font-bold font-numeric {{ $totalPnl >= 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                {{ $totalPnl > 0 ? '+' : '' }}{{ $user->formatMoney($totalPnl) }}
            </div>
            <div class="mt-1 text-[11px] text-slate-400">Di luar deposit/withdrawal</div>
        </x-ui.card>
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Win Rate</div>
            <div class="mt-2 text-xl font-bold font-numeric">{{ number_format($winRate, 1) }}%</div>
            <div class="mt-1 text-[11px] text-slate-400">Grafik lengkap hadir di M5</div>
        </x-ui.card>
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Perlu Dilengkapi</div>
            <div class="mt-2 text-xl font-bold font-numeric text-amber-500">{{ $incompleteTradesCount }} Trade</div>
            <div class="mt-1 text-[11px] text-slate-400">
                <a href="{{ route('journal.quick-fill') }}" wire:navigate class="text-indigo-400 hover:underline">Buka antrean Quick Fill</a>
            </div>
        </x-ui.card>
    </div>

    {{-- 10 Trade Terakhir --}}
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
                        @php $pnl = (float) ($trade->pnl_net ?? 0); @endphp
                        <tr>
                            <td class="px-4 py-3 font-numeric whitespace-nowrap">
                                {{ $user->toUserTimezone($trade->close_time ?? $trade->open_time)->format('d M Y H:i') }}
                            </td>
                            <td class="px-4 py-3 font-semibold">{{ $trade->symbol }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$trade->direction === 'buy' ? 'profit' : 'loss'">{{ strtoupper($trade->direction) }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-right font-numeric font-bold {{ $pnl >= 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                                {{ $trade->status === 'closed' ? ($pnl > 0 ? '+' : '').$user->formatMoney($pnl, $trade->account->currency) : 'Open' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($trade->note?->is_complete)
                                    <x-ui.badge variant="success">Lengkap</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning">Perlu dilengkapi</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('journal.show', $trade) }}" wire:navigate class="text-indigo-400 font-medium hover:underline">
                                    {{ $trade->note?->is_complete ? 'Detail' : 'Lengkapi Sekarang' }}
                                </a>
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