<div class="space-y-6 max-w-4xl">
    <div>
        <h2 class="text-base font-bold">Aturan Manajemen Risiko & Target Profit</h2>
        <p class="text-xs text-slate-400">Tetapkan batasan risiko per akun untuk menjaga disiplin dan memantau progres target bulanan.</p>
    </div>

    <x-ui.card>
        <form wire:submit="saveRule" class="space-y-4">
            <div>
                <label class="block text-xs font-medium mb-1">Akun Trading</label>
                <select wire:model.live="accountId" class="w-full sm:w-80 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                    @foreach ($accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium mb-1">Maks. Risiko per Trade (%)</label>
                    <input type="number" step="0.1" wire:model="max_risk_per_trade_pct" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Maks. Kerugian Harian (%)</label>
                    <input type="number" step="0.1" wire:model="max_daily_loss_pct" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Maks. Jumlah Trade per Hari</label>
                    <input type="number" min="1" wire:model="max_trades_per_day" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Target Profit Bulanan ({{ $selectedAccount?->currency ?? 'USD' }})</label>
                    <input type="number" step="1" wire:model="monthly_profit_target" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-sm">
                </div>
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-300">
                <input type="checkbox" wire:model="is_active" class="rounded border-slate-700 bg-slate-950 text-indigo-600">
                Aktifkan peringatan & perhitungan skor disiplin untuk aturan ini
            </label>

            <div>
                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500">
                    Simpan Aturan Risiko
                </button>
            </div>
        </form>
    </x-ui.card>

    @if ($rule && (float) $rule->monthly_profit_target > 0)
        <x-ui.card class="space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold">Progres Target Profit Bulan Ini</span>
                <span class="font-numeric font-bold text-indigo-400">
                    ${{ number_format($monthPnl, 2) }} / ${{ number_format((float) $rule->monthly_profit_target, 2) }} ({{ $targetProgressPct }}%)
                </span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-800">
                <div class="h-full bg-indigo-500 transition-all" style="width: {{ max(0, min(100, $targetProgressPct)) }}%"></div>
            </div>
        </x-ui.card>
    @endif
</div>