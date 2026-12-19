<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Impor & Ekspor Excel</h1>
        <p class="text-sm text-slate-400">
            Unggah file workbook Trading Journal (.xlsx) dengan format MULAI–AKHIR Anda, atau ekspor kembali seluruh data ke Excel lengkap dengan rumus & grafik Dashboard.
        </p>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Impor Excel (HTTP POST langsung agar stabil di Vercel) --}}
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-xl">
            <h2 class="text-lg font-semibold text-white">Impor Jurnal Excel (.xlsx)</h2>
            <p class="mt-1 text-xs text-slate-400">
                Mendukung penuh workbook Anda (<code class="text-indigo-300">Oktober_2026.xlsx</code>, <code class="text-indigo-300">November_2026.xlsx</code>, <code class="text-indigo-300">Desember_2026.xlsx</code>). Hanya sheet di antara tab <strong>MULAI</strong> dan <strong>AKHIR</strong> yang dibaca.
            </p>

            <form action="{{ route('import.excel') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-300">Pilih File Excel (.xlsx / .xls)</label>
                    <input type="file" name="excel_file" accept=".xlsx,.xls" required
                           class="mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 p-2.5 text-sm text-slate-200 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-indigo-500">
                    @error('excel_file') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="skip_duplicates" value="1" checked class="rounded border-slate-700 bg-slate-950 text-indigo-600">
                    Lewati transaksi yang sudah pernah diimpor (cegah duplikat).
                </label>

                <label class="flex items-center gap-2 text-xs text-slate-300">
                    <input type="checkbox" name="import_initial_balance" value="1" class="rounded border-slate-700 bg-slate-950 text-indigo-600">
                    Perbarui Modal Awal ($) sesuai sel <code class="text-indigo-300">Dashboard!B4</code> file ini.
                </label>

                <button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                    Unggah & Impor ke Jurnal
                </button>
            </form>
        </div>

        {{-- Ekspor Excel & Cadangan --}}
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-xl">
            <h2 class="text-lg font-semibold text-white">Ekspor Workbook Trading Journal</h2>
            <p class="mt-1 text-xs text-slate-400">
                Total transaksi saat ini: <strong class="text-white">{{ $tradeCount }}</strong> trade. File hasil ekspor berisi tab <strong>Panduan</strong>, <strong>Dashboard</strong> (+ grafik), <strong>MULAI</strong>, sheet tiap bulan, <strong>AKHIR</strong>, dan <strong>Template</strong>.
            </p>

            <div class="mt-5 space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-300">Pilih Periode Ekspor</label>
                    <select wire:model.live="exportMonth" class="mt-1.5 w-full rounded-xl border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white">
                        <option value="">Semua Periode (multi-tab per bulan)</option>
                        @foreach ($months as $ym)
                            <option value="{{ $ym }}">
                                {{ \Carbon\Carbon::createFromFormat('Y-m', $ym)->locale('id')->translatedFormat('F Y') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <a href="{{ route('export.excel', $exportMonth ? ['month' => $exportMonth] : []) }}"
                   class="block w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-emerald-500">
                    Download Excel (.xlsx)
                </a>

                <div class="grid grid-cols-1 gap-2 pt-2 sm:grid-cols-3">
                    <a href="{{ route('export.template') }}" class="rounded-xl border border-slate-700 px-3 py-2 text-center text-xs font-medium text-slate-200 hover:bg-slate-800">
                        Template Kosong (.xlsx)
                    </a>
                    <a href="{{ route('export.csv') }}" class="rounded-xl border border-slate-700 px-3 py-2 text-center text-xs font-medium text-slate-200 hover:bg-slate-800">
                        Export CSV
                    </a>
                    <a href="{{ route('export.json') }}" class="rounded-xl border border-slate-700 px-3 py-2 text-center text-xs font-medium text-slate-200 hover:bg-slate-800">
                        Backup JSON
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>