<div class="max-w-xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold">Quick Fill Mode</h2>
            <p class="text-xs text-slate-400">Antrean cepat untuk melengkapi jurnal trade Anda.</p>
        </div>
        <x-ui.badge :variant="$totalIncomplete > 0 ? 'warning' : 'success'">
            {{ $totalIncomplete }} Tersisa
        </x-ui.badge>
    </div>

    @if (! $trade)
        <x-ui.card class="text-center py-12 space-y-3">
            @if ($totalIncomplete > 0)
                <h3 class="text-base font-bold">Semua antrean saat ini sudah dilewati</h3>
                <p class="text-xs text-slate-400">Masih ada {{ $totalIncomplete }} trade yang belum lengkap.</p>
                <button type="button" wire:click="resetSkipped" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">
                    Tampilkan Ulang Trade yang Dilewati
                </button>
            @else
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-400 font-bold text-lg">
                    ✓
                </div>
                <h3 class="text-base font-bold">Seluruh Jurnal Sudah Lengkap!</h3>
                <p class="text-xs text-slate-400">Disiplin luar biasa. Tidak ada trade yang menunggu evaluasi.</p>
                <div class="pt-2">
                    <a href="{{ route('journal.index') }}" wire:navigate class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">
                        Lihat Semua Jurnal
                    </a>
                </div>
            @endif
        </x-ui.card>
    @else
        {{-- Kartu Ringkas Trade Aktif --}}
        @php $pnl = (float) ($trade->pnl_net ?? 0); @endphp
        <x-ui.card class="border-indigo-500/30 bg-slate-900">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="font-numeric text-xs text-slate-400">#{{ $trade->trade_no ?? 'Open' }}</span>
                    <span class="text-base font-bold">{{ $trade->symbol }}</span>
                    <x-ui.badge :variant="$trade->direction === 'buy' ? 'profit' : 'loss'">{{ strtoupper($trade->direction) }}</x-ui.badge>
                </div>
                <div class="font-numeric text-base font-bold {{ $pnl >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                    {{ $trade->status === 'closed' ? ($pnl > 0 ? '+' : '').$user->formatMoney($pnl, $trade->account->currency) : 'OPEN' }}
                </div>
            </div>

            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] font-numeric text-slate-400">
                <span>{{ $trade->account->name }}</span>
                <span>{{ $trade->r_multiple !== null ? number_format((float) $trade->r_multiple, 2).'R' : 'R: N/A' }}</span>
                <span>{{ $user->toUserTimezone($trade->close_time ?? $trade->open_time)->format('d M Y H:i') }}</span>
            </div>
        </x-ui.card>

        {{-- Form Cepat 1 Layar --}}
        <x-ui.card>
            <form wire:submit="saveAndNext" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold mb-2">1. Kondisi Psikologis *</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($psychologies as $key => $label)
                            <button
                                type="button"
                                wire:click="$set('psychology', '{{ $key }}')"
                                class="rounded-xl border px-3 py-2.5 text-left text-xs transition {{ $psychology === $key ? 'border-indigo-500 bg-indigo-500/20 font-semibold text-white' : 'border-slate-800 bg-slate-950/60 text-slate-300' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    @error('psychology') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror

                    <div class="mt-2.5 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Skor Ketenangan (1–5):</span>
                        <div class="flex gap-1.5">
                            @for ($s = 1; $s <= 5; $s++)
                                <button
                                    type="button"
                                    wire:click="$set('psychology_score', {{ $s }})"
                                    class="h-8 w-8 rounded-lg font-numeric text-xs font-bold {{ $psychology_score === $s ? 'bg-indigo-600 text-white' : 'bg-slate-800 text-slate-300' }}"
                                >
                                    {{ $s }}
                                </button>
                            @endfor
                        </div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold">2. Alasan Entry *</label>
                        <select wire:model="strategy_id" class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1 text-xs text-white">
                            <option value="">Strategi (Opsional)</option>
                            @foreach ($strategies as $strategy)
                                <option value="{{ $strategy->id }}">{{ $strategy->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <textarea rows="2" wire:model="entry_reason" placeholder="Setup & alasan masuk posisi..." class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></textarea>
                    @error('entry_reason') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold mb-1.5">3. Refleksi *</label>
                    <textarea rows="2" wire:model="reflection" placeholder="Evaluasi eksekusi & pelajaran..." class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></textarea>
                    @error('reflection') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                @if ($allTags->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($allTags as $tag)
                            <label class="inline-flex items-center gap-1 rounded-full border border-slate-700 px-2.5 py-1 text-[11px] cursor-pointer">
                                <input type="checkbox" value="{{ $tag->id }}" wire:model="selectedTags" class="rounded border-slate-600 bg-slate-950 text-indigo-600">
                                <span>{{ $tag->name }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif

                <div class="flex items-center gap-2 pt-2">
                    <button type="button" wire:click="skipCurrent" class="rounded-xl border border-slate-700 px-4 py-3 text-xs font-medium text-slate-300">
                        Lewati
                    </button>
                    <button type="submit" class="flex-1 rounded-xl bg-indigo-600 py-3 text-xs font-semibold text-white hover:bg-indigo-500 transition">
                        Simpan & Lanjut Trade Berikutnya →
                    </button>
                </div>
            </form>
        </x-ui.card>
    @endif
</div>