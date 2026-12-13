<div class="space-y-6">
    {{-- Header Breadcrumb & Status --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('journal.index') }}" wire:navigate class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-100 dark:border-slate-700 dark:hover:bg-slate-800">
                ← Kembali
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-bold">{{ $trade->symbol }}</h2>
                    <x-ui.badge :variant="$trade->direction === 'buy' ? 'profit' : 'loss'">{{ strtoupper($trade->direction) }}</x-ui.badge>
                    @if ($trade->note?->is_complete)
                        <x-ui.badge variant="success">Lengkap</x-ui.badge>
                    @else
                        <x-ui.badge variant="warning">Perlu dilengkapi</x-ui.badge>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Akun: {{ $trade->account->name }} · Trade #{{ $trade->trade_no ?? 'Open' }} · Sumber: <span class="uppercase font-numeric">{{ $trade->source }}</span>
                </p>
            </div>
        </div>

        <button type="button" wire:click="openOverrideModal" class="self-start sm:self-auto rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-600 hover:border-amber-500/50 hover:text-amber-400 dark:border-slate-700 dark:text-slate-300">
            Koreksi Data (Override)
        </button>
    </div>

    {{-- Ringkasan Data Otomatis (Read-Only) --}}
    @php $pnl = (float) ($trade->pnl_net ?? 0); @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3">
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500">PnL Net</div>
            <div class="mt-1 font-numeric text-base font-bold {{ $pnl >= 0 ? 'text-emerald-500' : 'text-rose-500' }}">
                {{ $trade->status === 'closed' ? ($pnl > 0 ? '+' : '').$user->formatMoney($pnl, $trade->account->currency) : 'Berjalan' }}
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500">R-Multiple</div>
            <div class="mt-1 font-numeric text-base font-bold">
                {{ $trade->r_multiple !== null ? number_format((float) $trade->r_multiple, 2).'R' : 'N/A' }}
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500">Risiko</div>
            <div class="mt-1 font-numeric text-sm font-semibold">
                @if ($trade->risk_amount !== null)
                    {{ $user->formatMoney($trade->risk_amount, $trade->account->currency) }}
                    <span class="text-xs text-slate-400">({{ number_format((float) $trade->risk_percent, 2) }}%)</span>
                @else
                    <span class="text-slate-500">N/A (Tanpa SL)</span>
                @endif
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500">Lot Size</div>
            <div class="mt-1 font-numeric text-base font-bold">{{ rtrim(rtrim((string) $trade->lot, '0'), '.') }}</div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500">Entry → Exit</div>
            <div class="mt-1 font-numeric text-xs font-semibold">
                {{ rtrim(rtrim((string) $trade->entry_price, '0'), '.') }} → {{ $trade->exit_price ? rtrim(rtrim((string) $trade->exit_price, '0'), '.') : '-' }}
            </div>
        </x-ui.card>
        <x-ui.card padding="p-4">
            <div class="text-[11px] text-slate-500">Saldo Setelah</div>
            <div class="mt-1 font-numeric text-sm font-bold">
                {{ $trade->balance_after !== null ? $user->formatMoney($trade->balance_after, $trade->account->currency) : '-' }}
            </div>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Kolom Kiri: Form 3 Data Manual (FR-3.2) --}}
        <x-ui.card class="lg:col-span-2">
            <h3 class="text-base font-bold mb-1">Evaluasi & Psikologi Trader</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-5">
                Lengkapi ketiga komponen berikut (Kondisi Psikologis, Alasan Entry, dan Refleksi) agar status trade menjadi <strong>Lengkap</strong>.
            </p>

            <form wire:submit="saveJournalNotes" class="space-y-5">
                {{-- 1. Kondisi Psikologis --}}
                <div>
                    <label class="block text-xs font-semibold mb-2">1. Kondisi Psikologis Saat Eksekusi *</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach ($psychologies as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('psychology', '{{ $key }}')"
                                class="rounded-xl border px-3 py-2 text-left text-xs transition {{ $psychology === $key ? 'border-indigo-500 bg-indigo-500/15 font-semibold text-indigo-300' : 'border-slate-300 dark:border-slate-800 hover:border-slate-600' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-3 flex items-center gap-2">
                        <span class="text-xs text-slate-400">Skala Ketenangan (1 = Kacau, 5 = Sangat Terkendali):</span>
                        <div class="flex gap-1.5">
                            @for ($s = 1; $s <= 5; $s++)
                                <button
                                    type="button"
                                    wire:click="$set('psychology_score', {{ $s }})"
                                    class="h-7 w-7 rounded-lg font-numeric text-xs font-bold transition {{ $psychology_score === $s ? 'bg-indigo-600 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}"
                                >
                                    {{ $s }}
                                </button>
                            @endfor
                        </div>
                    </div>
                </div>

                {{-- 2. Alasan Entry & Setup --}}
                <div class="space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <label class="block text-xs font-semibold">2. Alasan Entry & Setup *</label>
                        <select wire:model="strategy_id" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-950">
                            <option value="">-- Pilih Strategi --</option>
                            @foreach ($strategies as $strategy)
                                <option value="{{ $strategy->id }}">{{ $strategy->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <textarea rows="3" wire:model="entry_reason" placeholder="Jelaskan struktur market, konfirmasi timeframe, dan alasan masuk posisi..." class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950"></textarea>
                </div>

                {{-- 3. Refleksi & Tag Kesalahan --}}
                <div class="space-y-3">
                    <label class="block text-xs font-semibold">3. Refleksi Pasca-Trade *</label>
                    <textarea rows="3" wire:model="reflection" placeholder="Apa yang berjalan sesuai rencana? Apa yang perlu diperbaiki pada trade berikutnya?" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950"></textarea>

                    @if ($allTags->isNotEmpty())
                        <div>
                            <span class="block text-xs font-medium text-slate-400 mb-1.5">Tag Evaluasi / Kesalahan:</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($allTags as $tag)
                                    <label class="inline-flex items-center gap-1.5 rounded-full border border-slate-700 px-3 py-1 text-xs cursor-pointer hover:border-indigo-500">
                                        <input type="checkbox" value="{{ $tag->id }}" wire:model="selectedTags" class="rounded border-slate-600 bg-slate-950 text-indigo-600">
                                        <span>{{ $tag->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="pt-2">
                    <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500 transition">
                        Simpan Jurnal Trade
                    </button>
                </div>
            </form>
        </x-ui.card>

        {{-- Kolom Kanan: Detail Teknis & Upload Screenshot Chart --}}
        <div class="space-y-6">
            <x-ui.card>
                <h3 class="text-sm font-bold mb-3">Detail Eksekusi Broker</h3>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Waktu Buka</dt>
                        <dd class="font-numeric">{{ $user->toUserTimezone($trade->open_time)->format('d M Y H:i:s') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Waktu Tutup</dt>
                        <dd class="font-numeric">{{ $trade->close_time ? $user->toUserTimezone($trade->close_time)->format('d M Y H:i:s') : 'Masih Open' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Stop Loss (SL)</dt>
                        <dd class="font-numeric">{{ $trade->sl ? rtrim(rtrim((string) $trade->sl, '0'), '.') : '-' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Take Profit (TP)</dt>
                        <dd class="font-numeric">{{ $trade->tp ? rtrim(rtrim((string) $trade->tp, '0'), '.') : '-' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-400">Komisi / Swap</dt>
                        <dd class="font-numeric">{{ number_format((float) $trade->commission, 2) }} / {{ number_format((float) $trade->swap, 2) }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            {{-- Upload Screenshot Chart (FR-10.2) --}}
            <x-ui.card>
                <h3 class="text-sm font-bold mb-1">Screenshot Chart</h3>
                <p class="text-[11px] text-slate-400 mb-3">Maks 5 MB (JPG, PNG, WebP).</p>

                <form wire:submit="uploadScreenshot" class="space-y-2.5">
                    <input type="file" wire:model="screenshot" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-700">
                    @error('screenshot') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

                    <input type="text" wire:model="screenshot_caption" placeholder="Keterangan chart (misal: Entry M15)" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs text-white">

                    <button type="submit" class="w-full rounded-xl bg-slate-800 py-2 text-xs font-semibold text-white hover:bg-slate-700">
                        <span wire:loading.remove wire:target="uploadScreenshot">Unggah Screenshot</span>
                        <span wire:loading wire:target="uploadScreenshot">Mengunggah...</span>
                    </button>
                </form>

                @if ($trade->attachments->isNotEmpty())
                    <div class="mt-4 space-y-3">
                        @foreach ($trade->attachments as $att)
                            @php
                                [$disk, $relPath] = str_contains($att->path, ':') ? explode(':', $att->path, 2) : ['public', $att->path];
                                $imgUrl = \Illuminate\Support\Facades\Storage::disk($disk)->url($relPath);
                            @endphp
                            <div class="rounded-xl border border-slate-800 overflow-hidden bg-slate-950">
                                <a href="{{ $imgUrl }}" target="_blank">
                                    <img src="{{ $imgUrl }}" alt="{{ $att->caption ?? 'Chart' }}" class="w-full h-36 object-cover">
                                </a>
                                <div class="flex items-center justify-between px-3 py-2 text-[11px]">
                                    <span class="truncate text-slate-400">{{ $att->caption ?: 'Screenshot Chart' }}</span>
                                    <button type="button" wire:click="deleteAttachment({{ $att->id }})" class="text-rose-400 hover:underline">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            @if ($auditLogs->isNotEmpty())
                <x-ui.card>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Riwayat Audit Log</h3>
                    <div class="space-y-2 text-[11px] text-slate-400">
                        @foreach ($auditLogs as $log)
                            <div class="border-l-2 border-indigo-500 pl-2">
                                <div class="text-slate-200 font-medium">{{ $log->action }}</div>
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
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base font-bold">Koreksi Data Otomatis (Controlled Override)</h3>
                    <button type="button" wire:click="$set('showOverrideModal', false)" class="text-slate-400 hover:text-white">&times;</button>
                </div>
                <p class="text-xs text-slate-400 mb-4">
                    Data asli broker tetap disimpan sebagai arsip. Setiap perubahan dicatat ke dalam <strong>Audit Log</strong>.
                </p>

                <form wire:submit="applyControlledOverride" class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Alasan Koreksi (Wajib) *</label>
                        <input type="text" wire:model="override_reason" placeholder="Misal: Koreksi harga exit akibat selisih desimal" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                        @error('override_reason') <p class="text-[11px] text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Status</label>
                            <select wire:model.live="ov_status" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-white">
                                <option value="closed">Closed</option>
                                <option value="open">Open</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Lot Size</label>
                            <input type="number" step="0.01" wire:model="ov_lot" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Harga Entry</label>
                            <input type="number" step="0.00001" wire:model="ov_entry_price" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Harga Exit</label>
                            <input type="number" step="0.00001" wire:model="ov_exit_price" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">SL</label>
                            <input type="number" step="0.00001" wire:model="ov_sl" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">TP</label>
                            <input type="number" step="0.00001" wire:model="ov_tp" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">PnL Net</label>
                            <input type="number" step="0.01" wire:model="ov_pnl_net" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                        </div>
                    </div>

                    @if ($ov_status === 'closed')
                        <div>
                            <label class="block text-xs font-medium mb-1">Waktu Tutup ({{ $user->timezone }})</label>
                            <input type="datetime-local" wire:model="ov_close_time" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-xs text-white">
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showOverrideModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs text-slate-300">Batal</button>
                        <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-500">Simpan Override</button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    @endif
</div>