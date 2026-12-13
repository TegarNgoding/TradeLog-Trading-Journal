<div class="space-y-6">
    {{-- Header & Aksi Cepat --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold">Jurnal Trade</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Data eksekusi & metrik risiko dihitung otomatis. Lengkapi kondisi psikologis, alasan entry, dan refleksi.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($incompleteCount > 0)
                <a href="{{ route('journal.quick-fill') }}" wire:navigate class="inline-flex items-center gap-2 rounded-xl border border-amber-500/40 bg-amber-500/10 px-3.5 py-2 text-xs font-semibold text-amber-400 hover:bg-amber-500/20">
                    <span>Quick Fill ({{ $incompleteCount }})</span>
                </a>
            @endif
            <button type="button" wire:click="openManualTradeModal" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 transition">
                + Tambah Trade Manual
            </button>
        </div>
    </div>

    {{-- Posisi Berjalan (Open Trades) - FR-3.5 --}}
    @if ($openTrades->isNotEmpty())
        <x-ui.card class="border-indigo-500/30">
            <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-indigo-500 animate-pulse"></span>
                    <h3 class="text-sm font-bold">Posisi Masih Berjalan ({{ $openTrades->count() }})</h3>
                </div>
                <span class="text-[11px] text-slate-400">Isi alasan entry & psikologi sebelum posisi ditutup</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($openTrades as $open)
                    <a href="{{ route('journal.show', $open) }}" wire:navigate class="block rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 hover:border-indigo-500/50 transition dark:border-slate-800 dark:bg-slate-950/70">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm">{{ $open->symbol }}</span>
                                <x-ui.badge :variant="$open->direction === 'buy' ? 'profit' : 'loss'">
                                    {{ strtoupper($open->direction) }}
                                </x-ui.badge>
                            </div>
                            <span class="font-numeric text-xs text-slate-400">{{ rtrim(rtrim((string) $open->lot, '0'), '.') }} lot</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-xs text-slate-400 font-numeric">
                            <span>Entry: {{ rtrim(rtrim((string) $open->entry_price, '0'), '.') }}</span>
                            <span>SL: {{ $open->sl ? rtrim(rtrim((string) $open->sl, '0'), '.') : '-' }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-[11px]">
                            <span class="text-slate-500">{{ $user->toUserTimezone($open->open_time)->format('d M H:i') }}</span>
                            <span class="text-indigo-400 font-medium">Isi Catatan Awal →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Filter & Pencarian (FR-3.1) --}}
    <x-ui.card padding="p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari pair, alasan entry, refleksi..." class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
            </div>

            <div>
                <select wire:model.live="filterSymbol" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                    <option value="">Semua Pair</option>
                    @foreach ($availableSymbols as $sym)
                        <option value="{{ $sym }}">{{ $sym }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select wire:model.live="filterDirection" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                    <option value="">Semua Arah</option>
                    <option value="buy">Buy</option>
                    <option value="sell">Sell</option>
                </select>
            </div>

            <div>
                <select wire:model.live="filterResult" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                    <option value="">Semua Hasil</option>
                    <option value="win">Win</option>
                    <option value="loss">Loss</option>
                    <option value="breakeven">Breakeven</option>
                </select>
            </div>

            <div>
                <select wire:model.live="filterCompleteness" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-950">
                    <option value="">Semua Status</option>
                    <option value="incomplete">Perlu Dilengkapi</option>
                    <option value="complete">Lengkap</option>
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <input type="date" wire:model.live="dateFrom" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950">
                <span class="text-slate-400">s/d</span>
                <input type="date" wire:model.live="dateTo" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950">

                <select wire:model.live="filterTag" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950">
                    <option value="">Semua Tag</option>
                    @foreach ($tags as $tag)
                        <option value="{{ $tag->id }}">{{ $tag->name }}</option>
                    @endforeach
                </select>
            </div>

            <button type="button" wire:click="resetFilters" class="text-xs text-slate-400 hover:text-indigo-400">
                Reset Filter
            </button>
        </div>
    </x-ui.card>

    {{-- Tabel Jurnal Trade (Sticky Header) --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto max-h-[70vh]">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 z-10 border-b border-slate-200 bg-slate-100 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                    <tr>
                        <th class="px-3.5 py-3 font-medium cursor-pointer" wire:click="sortBy('trade_no')">#</th>
                        <th class="px-3.5 py-3 font-medium cursor-pointer" wire:click="sortBy('close_time')">Waktu Close</th>
                        <th class="px-3.5 py-3 font-medium cursor-pointer" wire:click="sortBy('symbol')">Pair</th>
                        <th class="px-3.5 py-3 font-medium">Arah</th>
                        <th class="px-3.5 py-3 font-medium text-right">Entry / Exit</th>
                        <th class="px-3.5 py-3 font-medium text-right">Lot</th>
                        <th class="px-3.5 py-3 font-medium text-right cursor-pointer" wire:click="sortBy('pnl_net')">PnL Net</th>
                        <th class="px-3.5 py-3 font-medium text-right cursor-pointer" wire:click="sortBy('r_multiple')">R</th>
                        <th class="px-3.5 py-3 font-medium text-right">Saldo</th>
                        <th class="px-3.5 py-3 font-medium">Psikologi</th>
                        <th class="px-3.5 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800/80">
                    @forelse ($trades as $trade)
                        @php
                            $pnl = (float) ($trade->pnl_net ?? 0);
                            $isComplete = (bool) $trade->note?->is_complete;
                        @endphp
                        <tr class="hover:bg-slate-100/70 dark:hover:bg-slate-800/40 transition">
                            <td class="px-3.5 py-3 font-numeric text-slate-400">
                                <a href="{{ route('journal.show', $trade) }}" wire:navigate class="hover:text-indigo-400 font-semibold">
                                    #{{ $trade->trade_no ?? '-' }}
                                </a>
                            </td>
                            <td class="px-3.5 py-3 font-numeric whitespace-nowrap">
                                <a href="{{ route('journal.show', $trade) }}" wire:navigate class="hover:underline">
                                    {{ $trade->close_time ? $user->toUserTimezone($trade->close_time)->format('d M Y H:i') : '-' }}
                                </a>
                            </td>
                            <td class="px-3.5 py-3 font-semibold whitespace-nowrap">
                                <a href="{{ route('journal.show', $trade) }}" wire:navigate class="hover:text-indigo-400">
                                    {{ $trade->symbol }}
                                </a>
                            </td>
                            <td class="px-3.5 py-3">
                                <x-ui.badge :variant="$trade->direction === 'buy' ? 'profit' : 'loss'">
                                    {{ strtoupper($trade->direction) }}
                                </x-ui.badge>
                            </td>
                            <td class="px-3.5 py-3 text-right font-numeric whitespace-nowrap text-slate-500 dark:text-slate-300">
                                {{ rtrim(rtrim((string) $trade->entry_price, '0'), '.') }} → {{ $trade->exit_price ? rtrim(rtrim((string) $trade->exit_price, '0'), '.') : '-' }}
                            </td>
                            <td class="px-3.5 py-3 text-right font-numeric">
                                {{ rtrim(rtrim((string) $trade->lot, '0'), '.') }}
                            </td>
                            <td class="px-3.5 py-3 text-right font-numeric font-bold whitespace-nowrap {{ $trade->result === 'breakeven' ? 'text-slate-400' : ($pnl >= 0 ? 'text-emerald-500' : 'text-rose-500') }}">
                                {{ $pnl > 0 ? '+' : '' }}{{ $user->formatMoney($pnl, $trade->account->currency) }}
                            </td>
                            <td class="px-3.5 py-3 text-right font-numeric whitespace-nowrap">
                                {{ $trade->r_multiple !== null ? number_format((float) $trade->r_multiple, 2).'R' : 'N/A' }}
                            </td>
                            <td class="px-3.5 py-3 text-right font-numeric whitespace-nowrap">
                                {{ $trade->balance_after !== null ? $user->formatMoney($trade->balance_after, $trade->account->currency) : '-' }}
                            </td>
                            <td class="px-3.5 py-3 whitespace-nowrap">
                                @if ($trade->note?->psychology)
                                    <span class="text-slate-300">{{ $psychologies[$trade->note->psychology] ?? $trade->note->psychology }}</span>
                                @else
                                    <span class="text-slate-500 italic">Belum diisi</span>
                                @endif
                            </td>
                            <td class="px-3.5 py-3 whitespace-nowrap">
                                <a href="{{ route('journal.show', $trade) }}" wire:navigate>
                                    @if ($isComplete)
                                        <x-ui.badge variant="success">Lengkap</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning">Perlu dilengkapi</x-ui.badge>
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-12 text-center text-slate-500">
                                Belum ada data trade yang sesuai filter. Klik <strong>+ Tambah Trade Manual</strong> atau hubungkan akun MetaTrader Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($trades->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $trades->links() }}
            </div>
        @endif
    </x-ui.card>

    {{-- Modal Tambah Trade Manual (FR-3.7) --}}
    @if ($showManualModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-xs">
            <x-ui.card class="w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold">Tambah Trade Manual</h3>
                        <p class="text-[11px] text-slate-400">Trade dicatat dengan sumber <code class="font-numeric">manual</code> dan otomatis menghitung risiko & saldo berjalan.</p>
                    </div>
                    <button type="button" wire:click="$set('showManualModal', false)" class="text-slate-400 hover:text-white">&times;</button>
                </div>

                @if ($accounts->isEmpty())
                    <p class="text-xs text-amber-400">Anda belum memiliki akun trading. Buat akun terlebih dahulu di menu Akun & Sinkronisasi.</p>
                @else
                    <form wire:submit="saveManualTrade" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Akun Trading *</label>
                                <select wire:model="manual_account_id" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                                    @foreach ($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Status Posisi *</label>
                                <select wire:model.live="manual_status" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                                    <option value="closed">Sudah Ditutup (Closed)</option>
                                    <option value="open">Masih Berjalan (Open)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Pair / Simbol *</label>
                                <input type="text" wire:model="manual_symbol" placeholder="XAUUSD" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white uppercase">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Arah *</label>
                                <select wire:model="manual_direction" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                                    <option value="buy">BUY</option>
                                    <option value="sell">SELL</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Waktu Buka ({{ $user->timezone }}) *</label>
                                <input type="datetime-local" wire:model="manual_open_time" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                            </div>
                            @if ($manual_status === 'closed')
                                <div>
                                    <label class="block text-xs font-medium mb-1">Waktu Tutup ({{ $user->timezone }}) *</label>
                                    <input type="datetime-local" wire:model="manual_close_time" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Harga Entry *</label>
                                <input type="number" step="0.00001" wire:model="manual_entry_price" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                                @error('manual_entry_price') <p class="text-[11px] text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Harga Exit</label>
                                <input type="number" step="0.00001" wire:model="manual_exit_price" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                                @error('manual_exit_price') <p class="text-[11px] text-rose-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Stop Loss (SL)</label>
                                <input type="number" step="0.00001" wire:model="manual_sl" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Take Profit (TP)</label>
                                <input type="number" step="0.00001" wire:model="manual_tp" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Lot Size *</label>
                                <input type="number" step="0.01" wire:model="manual_lot" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                            </div>
                        </div>

                        @if ($manual_status === 'closed')
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium mb-1">Gross Profit/Loss *</label>
                                    <input type="number" step="0.01" wire:model="manual_gross_profit" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium mb-1">Komisi</label>
                                    <input type="number" step="0.01" wire:model="manual_commission" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium mb-1">Swap</label>
                                    <input type="number" step="0.01" wire:model="manual_swap" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                                </div>
                            </div>
                        @endif

                        <div class="border-t border-slate-800 pt-3 space-y-3">
                            <p class="text-xs font-semibold text-indigo-400">Catatan Jurnal (Opsional — bisa dilengkapi belakangan)</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium mb-1">Kondisi Psikologis</label>
                                    <select wire:model="manual_psychology" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                                        <option value="">-- Pilih Kondisi --</option>
                                        @foreach ($psychologies as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium mb-1">Skala Emosi (1–5)</label>
                                    <select wire:model="manual_psychology_score" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                                        <option value="">-- Skor --</option>
                                        @for ($i = 1; $i <= 5; $i++)
                                            <option value="{{ $i }}">{{ $i }} / 5</option>
                                        @endfor
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium mb-1">Strategi / Setup</label>
                                    <select wire:model="manual_strategy_id" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                                        <option value="">-- Pilih Strategi --</option>
                                        @foreach ($strategies as $strategy)
                                            <option value="{{ $strategy->id }}">{{ $strategy->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-medium mb-1">Alasan Entry</label>
                                <textarea rows="2" wire:model="manual_entry_reason" placeholder="Konfirmasi teknikal/fundamental saat entry..." class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white"></textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-medium mb-1">Refleksi</label>
                                <textarea rows="2" wire:model="manual_reflection" placeholder="Evaluasi eksekusi, disiplin SL/TP, dan pelajaran..." class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white"></textarea>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="$set('showManualModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs text-slate-300">Batal</button>
                            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">Simpan Trade</button>
                        </div>
                    </form>
                @endif
            </x-ui.card>
        </div>
    @endif
</div>