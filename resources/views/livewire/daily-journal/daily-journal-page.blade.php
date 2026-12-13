<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-4">
        <x-ui.card>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-800 pb-4 mb-4">
                <div>
                    <h2 class="text-base font-bold">Jurnal Harian (Pre-Market & Post-Market)</h2>
                    <p class="text-xs text-slate-400">Catat rencana analisis sebelum sesi dimulai dan evaluasi kedisiplinan setelah sesi berakhir.</p>
                </div>
                <input type="date" wire:model.live="date" class="rounded-xl border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs">
            </div>

            <form wire:submit="saveJournal" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Market Bias / Outlook</label>
                        <select wire:model="market_bias" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                            <option value="neutral">Netral / Menunggu Konfirmasi</option>
                            <option value="bullish">Bullish</option>
                            <option value="bearish">Bearish</option>
                            <option value="ranging">Ranging / Sideways</option>
                            <option value="volatile">High Volatility (News)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Skor Mood & Fokus (1–5)</label>
                        <select wire:model="mood_score" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                            <option value="5">5 — Sangat Fokus & Tenang</option>
                            <option value="4">4 — Baik & Terkontrol</option>
                            <option value="3">3 — Cukup / Biasa</option>
                            <option value="2">2 — Kurang Fokus / Lelah</option>
                            <option value="1">1 — Emosional / Tidak Siap Trading</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1">Rencana Pre-Market & Level Kunci</label>
                    <textarea rows="3" wire:model="pre_market_plan" placeholder="Area SnD / SnR penting, jadwal high-impact news, skenario validasi..." class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1">Evaluasi Post-Market</label>
                    <textarea rows="3" wire:model="post_market_review" placeholder="Apakah eksekusi sesuai trading plan hari ini?" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium mb-1">Pelajaran Utama (Lessons Learned)</label>
                    <textarea rows="2" wire:model="lessons_learned" placeholder="Hal yang perlu dipertahankan atau diperbaiki besok..." class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm"></textarea>
                </div>

                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500">
                    Simpan Jurnal Harian
                </button>
            </form>
        </x-ui.card>
    </div>

    <div class="space-y-4">
        <x-ui.card>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Ringkasan Trade {{ $date }}</h3>
            <div class="font-numeric text-lg font-bold {{ $dayPnl >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                {{ $dayPnl >= 0 ? '+' : '' }}${{ number_format($dayPnl, 2) }}
            </div>
            <p class="text-[11px] text-slate-400 mb-3">{{ $dayTrades->count() }} trade tertutup hari ini</p>

            <div class="space-y-1.5 text-xs">
                @foreach ($dayTrades as $t)
                    <div class="flex justify-between rounded-lg bg-slate-950/70 px-2.5 py-1.5">
                        <span class="font-semibold">{{ $t->symbol }} ({{ strtoupper($t->direction) }})</span>
                        <span class="font-numeric {{ $t->pnl_net >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                            ${{ number_format((float) $t->pnl_net, 2) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card>
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Catatan Harian Terakhir</h3>
            <div class="space-y-1.5">
                @forelse ($recentEntries as $entry)
                    <button wire:click="$set('date', '{{ $entry->journal_date->format('Y-m-d') }}')" class="w-full text-left rounded-lg px-2.5 py-2 text-xs hover:bg-slate-800 flex items-center justify-between">
                        <span class="font-numeric">{{ $entry->journal_date->format('d M Y') }}</span>
                        <span class="uppercase text-[10px] text-indigo-400">{{ $entry->market_bias }}</span>
                    </button>
                @empty
                    <p class="text-xs text-slate-500">Belum ada jurnal harian tersimpan.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>
</div>