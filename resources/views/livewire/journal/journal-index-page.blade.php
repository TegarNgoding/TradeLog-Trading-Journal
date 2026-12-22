<div class="space-y-6">
    {{-- Header, Modal Awal & Tombol Tambah Jurnal --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">Catatan Jurnal Trade</h2>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                Klik langsung baris trade untuk membuka detail lengkap — R:R, Hasil, dan Saldo Berjalan terhitung otomatis.
            </p>
        </div>

        <div class="flex flex-wrap items-end gap-3">
            <form wire:submit="saveInitialBalance" class="flex items-end gap-2 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Modal Awal ($)</label>
                    <input type="number" step="0.01" wire:model="initial_balance"
                           class="mt-1 w-32 rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-1.5 font-numeric text-sm text-slate-900 focus:border-indigo-600 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">
                    Simpan
                </button>
                <div class="border-l border-slate-200 pl-3 text-right dark:border-slate-800">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Saldo Saat Ini</p>
                    <p class="font-numeric text-sm font-bold text-emerald-700 dark:text-emerald-400">${{ number_format((float) $account->current_balance, 2) }}</p>
                </div>
            </form>

            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex h-11 items-center gap-2 rounded-xl bg-indigo-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                <span>Tambah Jurnal</span>
            </button>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    @if (session('warning'))
        <div class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
            {{ session('warning') }}
        </div>
    @endif

    {{-- Filter Periode & Ekspor --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <label class="text-xs font-medium text-slate-500 dark:text-slate-400">Filter Periode:</label>
            <select wire:model.live="selectedMonth" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                <option value="">Semua Periode</option>
                @foreach ($availableMonths as $ym)
                    <option value="{{ $ym }}">
                        {{ \Carbon\Carbon::createFromFormat('Y-m', $ym)->locale('id')->translatedFormat('F Y') }}
                    </option>
                @endforeach
            </select>
            <span wire:loading wire:target="selectedMonth" class="text-xs text-slate-500 dark:text-slate-400">Memuat...</span>
        </div>

        <a href="{{ route('export.excel', $selectedMonth ? ['month' => $selectedMonth] : []) }}"
           class="rounded-lg border border-emerald-600/30 bg-emerald-600/15 px-3.5 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-600/25 dark:text-emerald-300">
            Export Excel (.xlsx) {{ $selectedMonth ? 'Bulan Ini' : 'Semua Periode' }}
        </a>
    </div>

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-8">
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Total Trade</p>
            <p class="font-numeric text-lg font-bold text-slate-900 dark:text-slate-100">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Win Rate</p>
            <p class="font-numeric text-lg font-bold text-slate-900 dark:text-slate-100">{{ number_format($summary['win_rate'], 2) }}%</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Menang</p>
            <p class="font-numeric text-lg font-bold text-emerald-700 dark:text-emerald-400">{{ $summary['wins'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Kalah</p>
            <p class="font-numeric text-lg font-bold text-rose-700 dark:text-rose-400">{{ $summary['losses'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Total PnL</p>
            <p class="font-numeric text-lg font-bold {{ $summary['total_pnl'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                {{ $summary['total_pnl'] < 0 ? '-$' : '$' }}{{ number_format(abs($summary['total_pnl']), 2) }}
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Profit Factor</p>
            <p class="font-numeric text-lg font-bold text-slate-900 dark:text-slate-100">{{ number_format($summary['profit_factor'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Avg Profit</p>
            <p class="font-numeric text-lg font-bold text-emerald-700 dark:text-emerald-400">${{ number_format($summary['avg_win'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/90">
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Avg Loss</p>
            <p class="font-numeric text-lg font-bold text-rose-700 dark:text-rose-400">-${{ number_format(abs($summary['avg_loss']), 2) }}</p>
        </div>
    </div>

    {{-- Tabel Trade Log (Klik langsung baris untuk membuka Detail) --}}
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900/90">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs text-slate-700 dark:divide-slate-800 dark:text-slate-300">
            <thead class="bg-slate-100 text-[11px] uppercase text-slate-600 dark:bg-slate-800/80 dark:text-slate-300">
                <tr>
                    <th class="px-3 py-3">No</th>
                    <th class="px-3 py-3">Tanggal</th>
                    <th class="px-3 py-3">Pair</th>
                    <th class="px-3 py-3">Arah</th>
                    <th class="px-3 py-3">Entry / TP / SL / Exit</th>
                    <th class="px-3 py-3">Lot</th>
                    <th class="px-3 py-3">Risiko</th>
                    <th class="px-3 py-3">R:R</th>
                    <th class="px-3 py-3">PnL ($)</th>
                    <th class="px-3 py-3">Hasil</th>
                    <th class="px-3 py-3">Psikologi</th>
                    <th class="px-3 py-3">Saldo Berjalan</th>
                    <th class="px-3 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800/70">
                @forelse ($rows as $i => $row)
                    @php
                        $detailUrl = route('journal.show', $row);
                        $res = $row->result_label;
                    @endphp
                    <tr
                        wire:key="trade-row-{{ $row->id }}"
                        onclick="if (!event.target.closest('button, a, input, select, textarea')) { if (window.Livewire?.navigate) { Livewire.navigate('{{ $detailUrl }}'); } else { window.location.href = '{{ $detailUrl }}'; } }"
                        onkeydown="if (event.key === 'Enter' && !event.target.closest('button, a')) { if (window.Livewire?.navigate) { Livewire.navigate('{{ $detailUrl }}'); } else { window.location.href = '{{ $detailUrl }}'; } }"
                        tabindex="0"
                        role="link"
                        title="Klik untuk membuka detail {{ $row->symbol }} ({{ $row->open_time?->format('Y-m-d') ?? '-' }})"
                        class="cursor-pointer transition hover:bg-slate-100/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-600 dark:hover:bg-slate-800/50"
                    >
                        <td class="px-3 py-2.5 font-numeric">{{ $rows->count() - $i }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-numeric">{{ $row->open_time?->format('Y-m-d') ?? '-' }}</td>
                        <td class="px-3 py-2.5 font-semibold text-slate-900 dark:text-slate-100">{{ $row->symbol }}</td>
                        <td class="px-3 py-2.5 font-semibold uppercase {{ strtolower((string) $row->direction) === 'buy' ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                            {{ $row->direction }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-mono text-[11px]">
                            E: {{ rtrim(rtrim(number_format((float) $row->entry_price, 5, '.', ''), '0'), '.') }}<br>
                            TP: {{ $row->tp_price !== null ? rtrim(rtrim(number_format((float) $row->tp_price, 5, '.', ''), '0'), '.') : '-' }} |
                            SL: {{ $row->sl_price !== null ? rtrim(rtrim(number_format((float) $row->sl_price, 5, '.', ''), '0'), '.') : '-' }}<br>
                            X: {{ rtrim(rtrim(number_format((float) $row->exit_price, 5, '.', ''), '0'), '.') }}
                        </td>
                        <td class="px-3 py-2.5 font-numeric">{{ number_format((float) $row->lot, 2) }}</td>
                        <td class="px-3 py-2.5 font-numeric">{{ $row->risk_amount !== null ? '$'.number_format((float) $row->risk_amount, 2) : '-' }}</td>
                        <td class="px-3 py-2.5 font-numeric">{{ $row->rr_ratio !== null ? number_format((float) $row->rr_ratio, 2).'R' : '-' }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-numeric font-semibold {{ (float) $row->pnl_net > 0 ? 'text-emerald-700 dark:text-emerald-400' : ((float) $row->pnl_net < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400') }}">
                            {{ (float) $row->pnl_net < 0 ? '-$' : '$' }}{{ number_format(abs((float) $row->pnl_net), 2) }}
                        </td>
                        <td class="px-3 py-2.5">
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $res === 'Profit' ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : ($res === 'Loss' ? 'bg-rose-500/15 text-rose-700 dark:text-rose-400' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300') }}">
                                {{ $res }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5">{{ $row->psychology_tag ?? '-' }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-numeric {{ $row->running_balance >= 0 ? 'text-slate-800 dark:text-slate-200' : 'text-rose-700 dark:text-rose-400' }}">
                            {{ $row->running_balance < 0 ? '-$' : '$' }}{{ number_format(abs($row->running_balance), 2) }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-right" @click.stop>
                            <button type="button" wire:click="editTrade({{ $row->id }})" class="font-medium text-amber-700 hover:underline dark:text-amber-400">Edit</button>
                            <button type="button" wire:click="deleteTrade({{ $row->id }})" wire:confirm="Hapus transaksi ini?" class="ml-2.5 font-medium text-rose-700 hover:underline dark:text-rose-400">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                            Belum ada transaksi. Klik tombol <strong>+ Tambah Jurnal</strong> di atas atau impor file Excel lewat menu Impor / Ekspor.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Modal Form Tambah / Edit Jurnal Terpadu (R:R dihitung instan di browser) --}}
    @if ($showTradeForm)
        <div
            x-data="{
                entry: '{{ $entry_price }}',
                tp: '{{ $tp_price }}',
                sl: '{{ $sl_price }}',
                get previewRr() {
                    const e = parseFloat(this.entry);
                    const t = parseFloat(this.tp);
                    const s = parseFloat(this.sl);
                    if (isNaN(e) || isNaN(t) || isNaN(s)) return null;
                    const risk = Math.abs(e - s);
                    if (risk <= 0) return null;
                    return (Math.abs(t - e) / risk).toFixed(2);
                }
            }"
            x-on:keydown.escape.window="$wire.closeTradeModal()"
            @click.self="$wire.closeTradeModal()"
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-950/75 p-4 backdrop-blur-xs sm:py-8"
        >
            <div class="w-full max-w-4xl rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">
                            {{ $editingTradeId ? 'Edit Catatan Jurnal' : 'Tambah Jurnal Baru' }}
                        </h3>
                        <span x-show="previewRr !== null" x-cloak class="rounded-full bg-indigo-500/15 px-3 py-0.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                            R:R otomatis: <span x-text="previewRr"></span>R
                        </span>
                    </div>
                    <button
                        type="button"
                        wire:click="closeTradeModal"
                        aria-label="Tutup form"
                        class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveTrade" class="space-y-6 p-5">
                    {{-- Bagian 1: Data Transaksi --}}
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">1. Data Transaksi</h4>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-6">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Tanggal *</label>
                                <input type="date" wire:model="trade_date" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @error('trade_date') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Pair / Instrumen *</label>
                                <input type="text" list="pair-options" wire:model="symbol" placeholder="XAUUSD"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm uppercase text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                <datalist id="pair-options">
                                    @foreach ($pairPresets as $pair)
                                        <option value="{{ $pair }}"></option>
                                    @endforeach
                                </datalist>
                                @error('symbol') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Arah *</label>
                                <select wire:model="direction" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                    <option value="Buy">Buy</option>
                                    <option value="Sell">Sell</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Lot / Size *</label>
                                <input type="number" step="0.01" wire:model="lot" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @error('lot') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Risiko ($)</label>
                                <input type="number" step="0.01" wire:model="risk_amount" placeholder="50.00" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-indigo-700 dark:text-indigo-300">PnL ($) *</label>
                                <input type="number" step="0.01" wire:model="pnl_net" placeholder="-50 / 100"
                                       class="mt-1 w-full rounded-lg border border-indigo-600/60 bg-slate-50 px-3 py-2 font-numeric text-sm text-slate-900 dark:bg-slate-950 dark:text-slate-100">
                                @error('pnl_net') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Harga Entry *</label>
                                <input type="number" step="0.00001" wire:model="entry_price" x-on:input="entry = $event.target.value"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @error('entry_price') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Harga TP</label>
                                <input type="number" step="0.00001" wire:model="tp_price" x-on:input="tp = $event.target.value"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Harga SL</label>
                                <input type="number" step="0.00001" wire:model="sl_price" x-on:input="sl = $event.target.value"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Harga Exit *</label>
                                <input type="number" step="0.00001" wire:model="exit_price"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                @error('exit_price') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Strategi / Setup</label>
                                <select wire:model="strategy_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                    <option value="">-- Tanpa Strategi --</option>
                                    @foreach ($strategies as $strategy)
                                        <option value="{{ $strategy->id }}">{{ $strategy->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 2: Evaluasi & Psikologi --}}
                    <div class="space-y-4 border-t border-slate-200 pt-5 dark:border-slate-800">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">2. Evaluasi & Psikologi</h4>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Kondisi Psikologis (pilih / ketik bebas)</label>
                                <input type="text" list="psych-options" wire:model="psychology_tag" placeholder="Tenang / Terburu-buru / FOMO"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                <datalist id="psych-options">
                                    @foreach ($psychPresets as $tag)
                                        <option value="{{ $tag }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Skala Ketenangan (1 = Kacau, 5 = Sangat Terkendali)</label>
                                <div class="mt-1.5 flex items-center gap-2">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <button
                                            type="button"
                                            wire:click="$set('psychology_score', {{ (int) $psychology_score === $s ? 'null' : $s }})"
                                            class="h-9 w-9 rounded-lg font-numeric text-xs font-bold transition {{ (int) $psychology_score === $s ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                                        >
                                            {{ $s }}
                                        </button>
                                    @endfor
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Alasan Entry</label>
                                <textarea rows="3" wire:model="entry_reason" placeholder="Contoh: OB di M15 + konfirmasi CHOCH di M1..."
                                          class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"></textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300">Refleksi / Catatan Pasca-Trade</label>
                                <textarea rows="3" wire:model="reflection_notes" placeholder="Apa yang berjalan baik dan perlu diperbaiki?"
                                          class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"></textarea>
                            </div>
                        </div>

                        @if ($allTags->isNotEmpty())
                            <div>
                                <span class="mb-1.5 block text-xs font-medium text-slate-600 dark:text-slate-300">Tag Evaluasi / Kesalahan</span>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($allTags as $tag)
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-slate-300 px-3 py-1 text-xs text-slate-700 hover:border-indigo-600 dark:border-slate-700 dark:text-slate-300">
                                            <input type="checkbox" value="{{ $tag->id }}" wire:model="selectedTags" class="rounded border-slate-400 text-indigo-600 dark:border-slate-600 dark:bg-slate-950">
                                            <span>{{ $tag->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Bagian 3: Screenshot Chart --}}
                    <div class="space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">3. Screenshot Chart</h4>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">Opsional · JPG/PNG/WebP · Maks 5 file (5 MB/file)</span>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <div>
                                <input type="file" wire:model="screenshots" multiple accept="image/png,image/jpeg,image/webp"
                                       class="block w-full text-xs text-slate-500 dark:text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-200 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-800 hover:file:bg-slate-300 dark:file:bg-slate-800 dark:file:text-slate-100 dark:hover:file:bg-slate-700">
                                <div wire:loading wire:target="screenshots" class="mt-1 text-xs text-indigo-600 dark:text-indigo-400">Memproses gambar...</div>
                                @error('screenshots') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                                @error('screenshots.*') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                            </div>

                            <input type="text" wire:model="screenshot_caption" placeholder="Keterangan screenshot (opsional, misal: Entry M15)"
                                   class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>

                        @if (is_array($screenshots) && ! empty($screenshots))
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ($screenshots as $idx => $file)
                                    @php
                                        $previewUrl = null;
                                        try { $previewUrl = $file->temporaryUrl(); } catch (\Throwable) {}
                                    @endphp
                                    <div class="relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-950">
                                        @if ($previewUrl)
                                            <img src="{{ $previewUrl }}" alt="Preview" class="h-24 w-full object-cover">
                                        @else
                                            <div class="flex h-24 items-center justify-center px-2 text-center text-[11px] text-slate-500">{{ method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : 'File' }}</div>
                                        @endif
                                        <button type="button" wire:click="removeTempScreenshot({{ $idx }})" class="absolute right-1.5 top-1.5 rounded-md bg-slate-950/75 px-1.5 py-0.5 text-[10px] font-semibold text-white hover:bg-rose-600">
                                            ×
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($editingAttachments->isNotEmpty())
                            <div class="pt-1">
                                <p class="mb-2 text-[11px] font-medium text-slate-500 dark:text-slate-400">Screenshot tersimpan:</p>
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    @foreach ($editingAttachments as $att)
                                        @php
                                            $imgUrl = route('screenshots.show', ['screenshot' => $att->id, 'source' => 'attachment']);
                                        @endphp
                                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
                                            <a href="{{ $imgUrl }}" target="_blank" rel="noopener">
                                                <img src="{{ $imgUrl }}" alt="{{ $att->caption ?? 'Chart' }}" loading="lazy" class="h-24 w-full object-cover">
                                            </a>
                                            <div class="flex items-center justify-between gap-2 px-2 py-1.5 text-[11px]">
                                                <span class="truncate text-slate-500 dark:text-slate-400">{{ $att->caption ?: 'Chart' }}</span>
                                                <button type="button" wire:click="deleteAttachment({{ $att->id }})" wire:confirm="Hapus screenshot ini?" class="shrink-0 font-medium text-rose-600 hover:underline dark:text-rose-400">Hapus</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Footer Tombol Modal --}}
                    <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                        <button type="button" wire:click="closeTradeModal" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveTrade,screenshots" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveTrade">{{ $editingTradeId ? 'Simpan Perubahan' : 'Simpan ke Jurnal' }}</span>
                            <span wire:loading wire:target="saveTrade">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>