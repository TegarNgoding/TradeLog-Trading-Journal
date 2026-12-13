<div class="space-y-6">
    {{-- Bagian 1: Ekspor Data & Template Unduhan (FR-6.7 & FR-13) --}}
    <x-ui.card>
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="text-base font-bold">Ekspor Jurnal & Template Impor</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Format ekspor Excel & CSV identik dengan template impor sehingga dapat diimpor ulang kapan saja tanpa kehilangan struktur.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('export.template') }}" class="rounded-xl border border-indigo-500/40 bg-indigo-500/10 px-3.5 py-2 text-xs font-semibold text-indigo-400 hover:bg-indigo-500/20">
                    ↓ Template Excel (.xlsx)
                </a>
                <a href="{{ route('export.excel') }}" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-500">
                    ↓ Ekspor Excel (.xlsx)
                </a>
                <a href="{{ route('export.csv') }}" class="rounded-xl bg-slate-800 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-700">
                    ↓ Ekspor CSV
                </a>
                <a href="{{ route('export.json') }}" class="rounded-xl border border-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-300 hover:bg-slate-800">
                    ↓ Full Backup (.json)
                </a>
            </div>
        </div>
    </x-ui.card>

    {{-- Bagian 2: Wizard Impor Jurnal Excel / CSV (FR-6) --}}
    <x-ui.card>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-200 pb-4 dark:border-slate-800">
            <div>
                <h2 class="text-base font-bold">Wizard Impor Jurnal Lama (.xlsx / .csv)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Langkah {{ $step }} dari 3:
                    @if ($step === 1) Unggah Berkas & Pilih Akun Tujuan
                    @elseif ($step === 2) Pemetaan Kolom & Validasi Preview (20 Baris Pertama)
                    @else Progres Antrean (Queue) & Laporan Hasil Impor
                    @endif
                </p>
            </div>

            @if ($step > 1)
                <button type="button" wire:click="resetWizard" class="self-start sm:self-auto text-xs text-slate-400 hover:text-white">
                    ← Mulai Ulang Wizard
                </button>
            @endif
        </div>

        {{-- STEP 1: Upload Berkas & Pilih Akun Tujuan (FR-6.1, FR-6.5) --}}
        @if ($step === 1)
            <form wire:submit="analyzeUploadedFile" class="mt-5 space-y-4 max-w-2xl">
                @if ($accounts->isEmpty())
                    <p class="text-xs text-amber-400">Anda belum memiliki akun trading. Buat akun terlebih dahulu di menu Akun & Sinkronisasi.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium mb-1.5">Akun Trading Tujuan *</label>
                            <select wire:model="targetAccountId" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->platform }} · {{ $acc->currency }})</option>
                                @endforeach
                            </select>
                            @error('targetAccountId') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-medium mb-1.5">Perbarui Saldo Awal Akun (Opsional)</label>
                            <input type="number" step="0.01" wire:model="initialBalanceOverride" placeholder="Biarkan kosong jika tetap" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-numeric text-sm dark:border-slate-700 dark:bg-slate-950">
                            @error('initialBalanceOverride') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1.5">Pilih Berkas Excel (.xlsx) atau CSV *</label>
                        <input type="file" wire:model="spreadsheetFile" accept=".xlsx,.csv,text/csv" class="block w-full text-xs text-slate-400 file:mr-4 file:rounded-xl file:border-0 file:bg-indigo-600 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-white hover:file:bg-indigo-500">
                        @error('spreadsheetFile') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500 transition">
                            <span wire:loading.remove wire:target="analyzeUploadedFile">Lanjut ke Pemetaan Kolom →</span>
                            <span wire:loading wire:target="analyzeUploadedFile">Membaca & Memvalidasi Berkas...</span>
                        </button>
                    </div>
                @endif
            </form>
        @endif

        {{-- STEP 2: Pemetaan Kolom & Preview Validasi 20 Baris (FR-6.2, FR-6.3, FR-6.4) --}}
        @if ($step === 2)
            <div class="mt-5 space-y-6">
                @error('mapping')
                    <div class="rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-xs text-rose-300">
                        {{ $message }}
                    </div>
                @enderror

                <div>
                    <h3 class="text-sm font-semibold mb-1">Pemetaan Kolom</h3>
                    <p class="text-xs text-slate-400 mb-3">Sistem telah mencocokkan nama header secara otomatis. Sesuaikan bila ada kolom yang berbeda.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach ($targetFields as $field => $meta)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 dark:border-slate-800 dark:bg-slate-950/70">
                                <label class="block text-[11px] font-medium mb-1 {{ $meta['required'] ? 'text-indigo-400' : 'text-slate-400' }}">
                                    {{ $meta['label'] }}
                                </label>
                                <select wire:model.live="mapping.{{ $field }}" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs dark:border-slate-700 dark:bg-slate-900">
                                    <option value="">-- Abaikan --</option>
                                    @foreach ($headers as $colIdx => $headerName)
                                        <option value="{{ $colIdx }}">{{ $headerName }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Ringkasan Validasi --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="rounded-xl bg-slate-950/60 p-3 border border-slate-800">
                        <div class="text-[11px] text-slate-400">Total Baris</div>
                        <div class="font-numeric text-base font-bold mt-0.5">{{ $previewSummary['total'] }}</div>
                    </div>
                    <div class="rounded-xl bg-emerald-500/10 p-3 border border-emerald-500/30">
                        <div class="text-[11px] text-emerald-400">Siap Diimpor</div>
                        <div class="font-numeric text-base font-bold text-emerald-400 mt-0.5">{{ $previewSummary['valid'] }}</div>
                    </div>
                    <div class="rounded-xl bg-amber-500/10 p-3 border border-amber-500/30">
                        <div class="text-[11px] text-amber-400">Duplikat (Dilewati)</div>
                        <div class="font-numeric text-base font-bold text-amber-400 mt-0.5">{{ $previewSummary['duplicate'] }}</div>
                    </div>
                    <div class="rounded-xl bg-rose-500/10 p-3 border border-rose-500/30">
                        <div class="text-[11px] text-rose-400">Baris Error</div>
                        <div class="font-numeric text-base font-bold text-rose-400 mt-0.5">{{ $previewSummary['error'] }}</div>
                    </div>
                </div>

                {{-- Tabel Preview 20 Baris Pertama --}}
                <div>
                    <h3 class="text-sm font-semibold mb-2">Preview 20 Baris Pertama</h3>
                    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-100 text-slate-500 dark:bg-slate-950 dark:text-slate-400">
                                <tr>
                                    <th class="px-3 py-2.5">Baris</th>
                                    <th class="px-3 py-2.5">Status</th>
                                    <th class="px-3 py-2.5">Pair</th>
                                    <th class="px-3 py-2.5">Arah</th>
                                    <th class="px-3 py-2.5 text-right">Entry</th>
                                    <th class="px-3 py-2.5 text-right">Lot</th>
                                    <th class="px-3 py-2.5 text-right">PnL</th>
                                    <th class="px-3 py-2.5">Keterangan Validasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                @foreach ($previewData as $row)
                                    <tr>
                                        <td class="px-3 py-2 font-numeric text-slate-400">#{{ $row['row_number'] }}</td>
                                        <td class="px-3 py-2">
                                            @if ($row['status'] === 'valid')
                                                <x-ui.badge variant="success">Valid</x-ui.badge>
                                            @elseif ($row['status'] === 'duplicate')
                                                <x-ui.badge variant="warning">Duplikat</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="danger">Error</x-ui.badge>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 font-semibold">{{ $row['data']['symbol'] ?: '-' }}</td>
                                        <td class="px-3 py-2 uppercase">{{ $row['data']['direction'] ?: '-' }}</td>
                                        <td class="px-3 py-2 text-right font-numeric">{{ $row['data']['entry_price'] ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right font-numeric">{{ $row['data']['lot'] ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right font-numeric">{{ $row['data']['pnl_net'] ?? '-' }}</td>
                                        <td class="px-3 py-2 text-rose-400">
                                            {{ ! empty($row['errors']) ? implode('; ', $row['errors']) : 'Siap dimigrasi' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" wire:click="resetWizard" class="rounded-xl border border-slate-700 px-4 py-2 text-xs text-slate-300">
                        Batal
                    </button>
                    <button type="button" wire:click="startQueuedImport" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500">
                        Jalankan Impor Sekarang ({{ $previewSummary['valid'] }} Baris Valid)
                    </button>
                </div>
            </div>
        @endif

        {{-- STEP 3: Progres Antrean & Laporan Hasil (FR-6.8) --}}
        @if ($step === 3 && $activeBatch)
            <div
                @if (in_array($activeBatch->status, ['pending', 'processing'], true)) wire:poll.2s @endif
                class="mt-5 space-y-5"
            >
                <div class="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/70 p-4">
                    <div>
                        <span class="text-xs text-slate-400">Status Antrean (Batch #{{ $activeBatch->id }}):</span>
                        <div class="mt-1 flex items-center gap-2">
                            @if ($activeBatch->status === 'completed')
                                <x-ui.badge variant="success">Selesai</x-ui.badge>
                            @elseif ($activeBatch->status === 'failed')
                                <x-ui.badge variant="danger">Gagal</x-ui.badge>
                            @else
                                <x-ui.badge variant="info">Sedang Memproses di Queue...</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    @if ($activeBatch->status === 'completed')
                        <a href="{{ route('journal.index') }}" wire:navigate class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                            Lihat Hasil di Jurnal →
                        </a>
                    @endif
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="rounded-xl border border-slate-800 p-3">
                        <div class="text-[11px] text-slate-400">Total Diproses</div>
                        <div class="font-numeric text-lg font-bold mt-0.5">{{ $activeBatch->rows_total }}</div>
                    </div>
                    <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3">
                        <div class="text-[11px] text-emerald-400">Berhasil Masuk</div>
                        <div class="font-numeric text-lg font-bold text-emerald-400 mt-0.5">{{ $activeBatch->rows_ok }}</div>
                    </div>
                    <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3">
                        <div class="text-[11px] text-amber-400">Dilewati (Duplikat)</div>
                        <div class="font-numeric text-lg font-bold text-amber-400 mt-0.5">{{ $activeBatch->rows_skipped }}</div>
                    </div>
                    <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3">
                        <div class="text-[11px] text-rose-400">Gagal Validasi</div>
                        <div class="font-numeric text-lg font-bold text-rose-400 mt-0.5">{{ $activeBatch->rows_failed }}</div>
                    </div>
                </div>

                @if (! empty($activeBatch->error_report))
                    <div>
                        <h4 class="text-xs font-semibold text-rose-400 mb-2">Laporan Baris Gagal</h4>
                        <div class="max-h-48 overflow-y-auto rounded-xl border border-rose-500/30 bg-rose-950/20 p-3 text-xs space-y-1">
                            @foreach ($activeBatch->error_report as $err)
                                <div class="font-numeric text-rose-300">
                                    Baris #{{ $err['row'] }}: {{ implode(', ', $err['errors']) }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </x-ui.card>

    {{-- Bagian 3: Riwayat Batch Impor --}}
    @if ($recentBatches->isNotEmpty())
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-sm font-bold">Riwayat Impor Terakhir</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100/70 text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-2.5">Waktu</th>
                            <th class="px-4 py-2.5">Akun</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Berhasil</th>
                            <th class="px-4 py-2.5 text-right">Dilewati</th>
                            <th class="px-4 py-2.5 text-right">Gagal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($recentBatches as $b)
                            <tr>
                                <td class="px-4 py-2.5 font-numeric">{{ $user->toUserTimezone($b->created_at)->format('d M Y H:i') }}</td>
                                <td class="px-4 py-2.5">{{ $b->account?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 uppercase font-numeric">{{ $b->status }}</td>
                                <td class="px-4 py-2.5 text-right font-numeric text-emerald-500">{{ $b->rows_ok }}</td>
                                <td class="px-4 py-2.5 text-right font-numeric text-amber-500">{{ $b->rows_skipped }}</td>
                                <td class="px-4 py-2.5 text-right font-numeric text-rose-500">{{ $b->rows_failed }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>