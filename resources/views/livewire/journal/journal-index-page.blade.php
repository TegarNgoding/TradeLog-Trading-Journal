<div class="space-y-6">
    {{-- Header & Modal Awal --}}
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white">Jurnal Trading Manual</h1>
            <p class="text-sm text-slate-400">
                Catat setiap trade dengan kolom yang sama persis seperti spreadsheet Anda — R:R, Hasil, dan Saldo Berjalan terhitung otomatis.
            </p>
        </div>

        <form wire:submit="saveInitialBalance" class="flex items-end gap-2 rounded-xl border border-slate-800 bg-slate-900/80 p-3">
            <div>
                <label class="block text-[11px] font-medium text-slate-400">Modal Awal ($)</label>
                <input type="number" step="0.01" wire:model="initial_balance"
                       class="mt-1 w-32 rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-sm text-white focus:border-indigo-500 focus:outline-none">
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                Simpan
            </button>
            <div class="border-l border-slate-800 pl-3 text-right">
                <p class="text-[11px] text-slate-400">Saldo Saat Ini</p>
                <p class="text-sm font-bold text-emerald-400">${{ number_format((float) $account->current_balance, 2) }}</p>
            </div>
        </form>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    {{-- Form Tambah / Edit Trade Manual --}}
    <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-base font-semibold text-white">
                {{ $editingTradeId ? 'Edit Transaksi' : 'Tambah Transaksi Baru' }}
            </h2>
            @if ($this->previewRr !== null)
                <span class="rounded-full bg-indigo-500/15 px-3 py-1 text-xs font-semibold text-indigo-300">
                    Rasio R:R otomatis: {{ number_format($this->previewRr, 2) }}R
                </span>
            @endif
        </div>

        <form wire:submit="saveTrade" class="grid grid-cols-1 gap-4 md:grid-cols-6">
            <div>
                <label class="block text-xs text-slate-300">Tanggal</label>
                <input type="date" wire:model="trade_date" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                @error('trade_date') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs text-slate-300">Pair / Instrumen</label>
                <input type="text" list="pair-options" wire:model="symbol" placeholder="XAUUSD"
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm uppercase text-white">
                <datalist id="pair-options">
                    @foreach ($pairPresets as $pair)
                        <option value="{{ $pair }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div>
                <label class="block text-xs text-slate-300">Arah</label>
                <select wire:model="direction" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="Buy">Buy</option>
                    <option value="Sell">Sell</option>
                </select>
            </div>

            <div>
                <label class="block text-xs text-slate-300">Lot / Size</label>
                <input type="number" step="0.01" wire:model="lot" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div>
                <label class="block text-xs text-slate-300">Risiko ($)</label>
                <input type="number" step="0.01" wire:model="risk_amount" placeholder="50.00" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-indigo-300">PnL ($)</label>
                <input type="number" step="0.01" wire:model="pnl_net" placeholder="-50.00 / 100.00"
                       class="mt-1 w-full rounded-lg border border-indigo-500/60 bg-slate-950 px-3 py-2 text-sm text-white">
                @error('pnl_net') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs text-slate-300">Harga Entry</label>
                <input type="number" step="0.00001" wire:model.live="entry_price" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div>
                <label class="block text-xs text-slate-300">Harga TP</label>
                <input type="number" step="0.00001" wire:model.live="tp_price" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div>
                <label class="block text-xs text-slate-300">Harga SL</label>
                <input type="number" step="0.00001" wire:model.live="sl_price" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div>
                <label class="block text-xs text-slate-300">Harga Exit</label>
                <input type="number" step="0.00001" wire:model="exit_price" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs text-slate-300">Kondisi Psikologis (dropdown / ketik bebas)</label>
                <input type="text" list="psych-options" wire:model="psychology_tag" placeholder="Tenang / Terburu-buru / FOMO"
                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                <datalist id="psych-options">
                    @foreach ($psychPresets as $tag)
                        <option value="{{ $tag }}"></option>
                    @endforeach
                </datalist>
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs text-slate-300">Alasan Entry</label>
                <textarea rows="2" wire:model="entry_reason" placeholder="Contoh: OB di M15 + konfirmasi CHOCH di M1..."
                          class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></textarea>
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs text-slate-300">Refleksi / Catatan</label>
                <textarea rows="2" wire:model="reflection_notes" placeholder="Evaluasi setelah trade selesai..."
                          class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></textarea>
            </div>

            <div class="flex items-center gap-3 md:col-span-6">
                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                    {{ $editingTradeId ? 'Simpan Perubahan' : 'Simpan ke Jurnal' }}
                </button>
                @if ($editingTradeId)
                    <button type="button" wire:click="resetForm" class="rounded-xl border border-slate-700 px-4 py-2.5 text-sm text-slate-300 hover:bg-slate-800">
                        Batal
                    </button>
                @endif
            </div>
        </form>
    </div>

    {{-- Filter Periode & Ringkasan --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <label class="text-xs text-slate-400">Filter Periode:</label>
            <select wire:model.live="selectedMonth" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white">
                <option value="">Semua Periode</option>
                @foreach ($availableMonths as $ym)
                    <option value="{{ $ym }}">
                        {{ \Carbon\Carbon::createFromFormat('Y-m', $ym)->locale('id')->translatedFormat('F Y') }}
                    </option>
                @endforeach
            </select>
        </div>

        <a href="{{ route('export.excel', $selectedMonth ? ['month' => $selectedMonth] : []) }}"
           class="rounded-lg bg-emerald-600/20 px-3.5 py-2 text-xs font-semibold text-emerald-300 hover:bg-emerald-600/30">
            Export Excel (.xlsx) {{ $selectedMonth ? 'Bulan Ini' : 'Semua Periode' }}
        </a>
    </div>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-8">
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Total Trade</p>
            <p class="text-lg font-bold text-white">{{ $summary['total'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Win Rate</p>
            <p class="text-lg font-bold text-white">{{ number_format($summary['win_rate'], 2) }}%</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Menang</p>
            <p class="text-lg font-bold text-emerald-400">{{ $summary['wins'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Kalah</p>
            <p class="text-lg font-bold text-rose-400">{{ $summary['losses'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Total PnL</p>
            <p class="text-lg font-bold {{ $summary['total_pnl'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                {{ $summary['total_pnl'] < 0 ? '-$' : '$' }}{{ number_format(abs($summary['total_pnl']), 2) }}
            </p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Profit Factor</p>
            <p class="text-lg font-bold text-white">{{ number_format($summary['profit_factor'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Avg Profit</p>
            <p class="text-lg font-bold text-emerald-400">${{ number_format($summary['avg_win'], 2) }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
            <p class="text-[11px] text-slate-400">Avg Loss</p>
            <p class="text-lg font-bold text-rose-400">-${{ number_format(abs($summary['avg_loss']), 2) }}</p>
        </div>
    </div>

    {{-- Tabel Trade Log --}}
    <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900/80 shadow-xl">
        <table class="min-w-full divide-y divide-slate-800 text-left text-xs text-slate-300">
            <thead class="bg-slate-800/80 text-[11px] uppercase text-slate-300">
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
            <tbody class="divide-y divide-slate-800/70">
                @forelse ($rows as $i => $row)
                    <tr class="hover:bg-slate-800/40">
                        <td class="px-3 py-2.5">{{ $rows->count() - $i }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5">{{ $row->open_time->format('Y-m-d') }}</td>
                        <td class="px-3 py-2.5 font-semibold text-white">{{ $row->symbol }}</td>
                        <td class="px-3 py-2.5 uppercase {{ strtolower($row->direction) === 'buy' ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $row->direction }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-mono text-[11px]">
                            E: {{ rtrim(rtrim(number_format((float) $row->entry_price, 5, '.', ''), '0'), '.') }}<br>
                            TP: {{ $row->tp_price !== null ? rtrim(rtrim(number_format((float) $row->tp_price, 5, '.', ''), '0'), '.') : '-' }} |
                            SL: {{ $row->sl_price !== null ? rtrim(rtrim(number_format((float) $row->sl_price, 5, '.', ''), '0'), '.') : '-' }}<br>
                            X: {{ rtrim(rtrim(number_format((float) $row->exit_price, 5, '.', ''), '0'), '.') }}
                        </td>
                        <td class="px-3 py-2.5">{{ number_format((float) $row->lot, 2) }}</td>
                        <td class="px-3 py-2.5">{{ $row->risk_amount !== null ? '$'.number_format((float) $row->risk_amount, 2) : '-' }}</td>
                        <td class="px-3 py-2.5">{{ $row->rr_ratio !== null ? number_format((float) $row->rr_ratio, 2).'R' : '-' }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-semibold {{ (float) $row->pnl_net > 0 ? 'text-emerald-400' : ((float) $row->pnl_net < 0 ? 'text-rose-400' : 'text-slate-400') }}">
                            {{ (float) $row->pnl_net < 0 ? '-$' : '$' }}{{ number_format(abs((float) $row->pnl_net), 2) }}
                        </td>
                        <td class="px-3 py-2.5">
                            @php($res = $row->result_label)
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $res === 'Profit' ? 'bg-emerald-500/15 text-emerald-400' : ($res === 'Loss' ? 'bg-rose-500/15 text-rose-400' : 'bg-slate-700 text-slate-300') }}">
                                {{ $res }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5">{{ $row->psychology_tag ?? '-' }}</td>
                        <td class="whitespace-nowrap px-3 py-2.5 font-mono {{ $row->running_balance >= 0 ? 'text-slate-200' : 'text-rose-400' }}">
                            {{ $row->running_balance < 0 ? '-$' : '$' }}{{ number_format(abs($row->running_balance), 2) }}
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 text-right">
                            <a href="{{ route('journal.show', $row) }}" class="text-indigo-400 hover:underline">Detail</a>
                            <button type="button" wire:click="editTrade({{ $row->id }})" class="ml-2 text-amber-400 hover:underline">Edit</button>
                            <button type="button" wire:click="deleteTrade({{ $row->id }})" wire:confirm="Hapus transaksi ini?" class="ml-2 text-rose-400 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="px-4 py-8 text-center text-slate-500">
                            Belum ada transaksi. Tambah manual di form atas atau impor file Excel Anda di menu Impor & Ekspor.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>