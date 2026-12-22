<div class="space-y-6">
    {{-- Header Breadcrumb & Status --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('journal.index') }}" wire:navigate class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                ← Kembali
            </a>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">{{ $trade->symbol }}</h2>
                    <x-ui.badge :variant="$trade->direction === 'buy' ? 'profit' : 'loss'">{{ strtoupper($trade->direction) }}</x-ui.badge>
                    @if ($isComplete)
                        <x-ui.badge variant="success">Lengkap</x-ui.badge>
                    @else
                        <x-ui.badge variant="warning">Perlu dilengkapi</x-ui.badge>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Akun: {{ $trade->account->name }} · {{ $trade->open_time->format('d M Y') }} · Sumber: <span class="font-numeric uppercase">{{ $trade->source }}</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('journal.index', ['edit' => $trade->id]) }}" wire:navigate class="rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                Edit Jurnal
            </a>
            <button type="button" wire:click="openOverrideModal" class="rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-700 hover:border-amber-500/60 hover:text-amber-700 dark:border-slate-700 dark:text-slate-300 dark:hover:text-amber-400">
                Koreksi Data (Override)
            </button>
        </div>
    </div>

    {{-- Ringkasan Data Trade --}}
    @php
        $pnl = (float) ($trade->pnl_net ?? 0);
        $rrValue = $trade->r_multiple ?? $trade->rr_ratio;
    @endphp
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">PnL Net</div>
            <div class="mt-1 font-numeric text-base font-bold {{ $pnl >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                {{ $trade->status === 'closed' ? ($pnl > 0 ? '+' : '').$user->formatMoney($pnl, $trade->account->currency) : 'Berjalan' }}
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">R:R / R-Multiple</div>
            <div class="mt-1 font-numeric text-base font-bold">
                {{ $rrValue !== null ? number_format((float) $rrValue, 2).'R' : 'N/A' }}
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Risiko</div>
            <div class="mt-1 font-numeric text-sm font-semibold">
                @if ($trade->risk_amount !== null)
                    {{ $user->formatMoney($trade->risk_amount, $trade->account->currency) }}
                    @if ($trade->risk_percent !== null)
                        <span class="text-xs text-slate-500 dark:text-slate-400">({{ number_format((float) $trade->risk_percent, 2) }}%)</span>
                    @endif
                @else
                    <span class="text-slate-500 dark:text-slate-400">N/A</span>
                @endif
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Lot Size</div>
            <div class="mt-1 font-numeric text-base font-bold">{{ rtrim(rtrim((string) $trade->lot, '0'), '.') }}</div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Entry → Exit</div>
            <div class="mt-1 font-numeric text-xs font-semibold">
                {{ rtrim(rtrim((string) $trade->entry_price, '0'), '.') }} → {{ $trade->exit_price ? rtrim(rtrim((string) $trade->exit_price, '0'), '.') : '-' }}
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500 dark:text-slate-400">Saldo Setelah</div>
            <div class="mt-1 font-numeric text-sm font-bold">
                {{ $trade->balance_after !== null ? $user->formatMoney($trade->balance_after, $trade->account->currency) : '-' }}
            </div>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Kolom Kiri: Evaluasi & Psikologi (Read-Only — diisi dari modal Jurnal) --}}
        <x-ui.card class="space-y-5 lg:col-span-2">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Evaluasi & Psikologi</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Data catatan yang diisi pada form jurnal. Klik <strong>Edit Jurnal</strong> di atas jika ingin memperbarui.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-950/70">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Kondisi Psikologis</div>
                    <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $displayPsychology ?: 'Belum diisi' }}</div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-950/70">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Skala Ketenangan</div>
                    <div class="mt-1 font-numeric text-sm font-semibold text-slate-900 dark:text-slate-100">
                        {{ $trade->note?->psychology_score ? $trade->note->psychology_score.' / 5' : '-' }}
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-950/70">
                    <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Strategi / Setup</div>
                    <div class="mt-1 text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $trade->note?->strategy?->name ?? 'Tanpa Strategi' }}</div>
                </div>
            </div>

            <div>
                <h4 class="mb-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Alasan Entry & Setup</h4>
                <div class="whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm text-slate-800 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-200">
                    {{ $displayEntryReason ?: 'Belum ada catatan alasan entry.' }}
                </div>
            </div>

            <div>
                <h4 class="mb-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">Refleksi Pasca-Trade</h4>
                <div class="whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm text-slate-800 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-200">
                    {{ $displayReflection ?: 'Belum ada refleksi.' }}
                </div>
            </div>

            @if ($trade->tags->isNotEmpty())
                <div>
                    <h4 class="mb-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Tag Evaluasi</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($trade->tags as $tag)
                            <span class="rounded-full border border-indigo-600/30 bg-indigo-500/10 px-3 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300">{{ $tag->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </x-ui.card>

        {{-- Kolom Kanan: Galeri Screenshot (Read-Only) & Audit Log --}}
        <div class="space-y-6">
            <x-ui.card>
                <h3 class="mb-3 text-sm font-bold text-slate-900 dark:text-slate-100">Screenshot Chart</h3>

                @if ($trade->attachments->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($trade->attachments as $att)
                            @php($imgUrl = route('screenshots.show', ['screenshot' => $att->id, 'source' => 'attachment']))
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950">
                                <a href="{{ $imgUrl }}" target="_blank" rel="noopener">
                                    <img src="{{ $imgUrl }}" alt="{{ $att->caption ?? 'Chart' }}" class="h-44 w-full object-cover transition hover:opacity-90">
                                </a>
                                <div class="px-3 py-2 text-[11px] text-slate-600 dark:text-slate-400">
                                    {{ $att->caption ?: 'Screenshot Chart' }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-slate-300 px-3 py-6 text-center text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        Belum ada screenshot untuk trade ini. Tambahkan lewat tombol <strong>Edit Jurnal</strong>.
                    </p>
                @endif
            </x-ui.card>

            @if ($auditLogs->isNotEmpty())
                <x-ui.card>
                    <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Riwayat Audit Log</h3>
                    <div class="space-y-2 text-[11px] text-slate-500 dark:text-slate-400">
                        @foreach ($auditLogs as $log)
                            <div class="border-l-2 border-indigo-600 pl-2">
                                <div class="font-medium text-slate-800 dark:text-slate-200">{{ $log->action }}</div>
                                <div>{{ $user->toUserTimezone($log->created_at)->format('d M Y H:i') }}</div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>

    {{-- Modal Controlled Override (FR-3.6) --}}
    @if ($showOverrideModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-xs">
            <x-ui.card class="w-full max-w-lg">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Koreksi Data Otomatis (Controlled Override)</h3>
                    <button type="button" wire:click="$set('showOverrideModal', false)" class="text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">&times;</button>
                </div>
                <p class="mb-4 text-xs text-slate-500 dark:text-slate-400">
                    Data asli tetap disimpan sebagai arsip. Setiap perubahan dicatat ke dalam <strong>Audit Log</strong>.
                </p>

                <form wire:submit="applyControlledOverride" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Alasan Koreksi (Wajib) *</label>
                        <input type="text" wire:model="override_reason" placeholder="Misal: Koreksi harga exit akibat selisih desimal" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        @error('override_reason') <p class="text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium">Status</label>
                            <select wire:model.live="ov_status" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                                <option value="closed">Closed</option>
                                <option value="open">Open</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">Lot Size</label>
                            <input type="number" step="0.01" wire:model="ov_lot" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium">Harga Entry</label>
                            <input type="number" step="0.00001" wire:model="ov_entry_price" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">Harga Exit</label>
                            <input type="number" step="0.00001" wire:model="ov_exit_price" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-medium">SL</label>
                            <input type="number" step="0.00001" wire:model="ov_sl" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">TP</label>
                            <input type="number" step="0.00001" wire:model="ov_tp" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">PnL Net</label>
                            <input type="number" step="0.01" wire:model="ov_pnl_net" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>
                    </div>

                    @if ($ov_status === 'closed')
                        <div>
                            <label class="mb-1 block text-xs font-medium">Waktu Tutup ({{ $user->timezone }})</label>
                            <input type="datetime-local" wire:model="ov_close_time" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 font-numeric text-xs text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showOverrideModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs text-slate-700 dark:border-slate-700 dark:text-slate-300">Batal</button>
                        <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-500">Simpan Override</button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    @endif
</div>