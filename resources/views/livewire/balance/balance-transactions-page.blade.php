<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Total Deposit</div>
            <div class="mt-1.5 font-numeric text-xl font-bold text-emerald-500">
                +{{ $user->formatMoney($totalDeposits) }}
            </div>
        </x-ui.card>
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Total Withdrawal</div>
            <div class="mt-1.5 font-numeric text-xl font-bold text-rose-500">
                -{{ $user->formatMoney($totalWithdrawals) }}
            </div>
        </x-ui.card>
        <x-ui.card>
            <div class="text-xs text-slate-500 dark:text-slate-400">Saldo Berjalan Saat Ini</div>
            <div class="mt-1.5 font-numeric text-xl font-bold">
                {{ $user->formatMoney($totalCurrentBalance) }}
            </div>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Tambah / Tarik Saldo --}}
        <x-ui.card class="lg:col-span-1 h-fit">
            <h2 class="text-base font-bold mb-1">{{ $editingId ? 'Edit Transaksi Saldo' : 'Catat Deposit / Withdrawal' }}</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                Arus kas tidak dihitung sebagai profit dan otomatis memperbarui saldo berjalan seluruh trade sesudahnya.
            </p>

            @if ($accounts->isEmpty())
                <p class="text-xs text-amber-400">Silakan buat akun trading terlebih dahulu di menu Akun & Sinkronisasi.</p>
            @else
                <form wire:submit="saveTransaction" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-medium mb-1">Akun Trading *</label>
                        <select wire:model="account_id" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Jenis Transaksi *</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" wire:click="$set('type', 'deposit')" class="rounded-xl border py-2 text-xs font-semibold transition {{ $type === 'deposit' ? 'border-emerald-500 bg-emerald-500/15 text-emerald-400' : 'border-slate-700 text-slate-400' }}">
                                + Deposit
                            </button>
                            <button type="button" wire:click="$set('type', 'withdrawal')" class="rounded-xl border py-2 text-xs font-semibold transition {{ $type === 'withdrawal' ? 'border-rose-500 bg-rose-500/15 text-rose-400' : 'border-slate-700 text-slate-400' }}">
                                − Withdrawal
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Jumlah *</label>
                        <input type="number" step="0.01" min="0.01" wire:model="amount" placeholder="500.00" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-numeric text-sm dark:border-slate-700 dark:bg-slate-950">
                        @error('amount') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Waktu Transaksi ({{ $user->timezone }}) *</label>
                        <input type="datetime-local" wire:model="occurred_at" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-numeric text-sm dark:border-slate-700 dark:bg-slate-950">
                        @error('occurred_at') <p class="mt-1 text-xs text-rose-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Catatan</label>
                        <input type="text" wire:model="note" placeholder="Misal: Topup modal bulan ini" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" class="flex-1 rounded-xl bg-indigo-600 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500">
                            {{ $editingId ? 'Perbarui Transaksi' : 'Simpan Transaksi' }}
                        </button>
                        @if ($editingId)
                            <button type="button" wire:click="cancelEdit" class="rounded-xl border border-slate-700 px-3 py-2.5 text-xs">Batal</button>
                        @endif
                    </div>
                </form>
            @endif
        </x-ui.card>

        {{-- Riwayat Transaksi Saldo --}}
        <x-ui.card class="lg:col-span-2 overflow-hidden" padding="p-0">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <h3 class="text-sm font-bold">Riwayat Deposit & Withdrawal</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-100/70 text-slate-500 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 font-medium">Waktu</th>
                            <th class="px-4 py-3 font-medium">Akun</th>
                            <th class="px-4 py-3 font-medium">Tipe</th>
                            <th class="px-4 py-3 font-medium text-right">Jumlah</th>
                            <th class="px-4 py-3 font-medium">Catatan</th>
                            <th class="px-4 py-3 font-medium text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800/80">
                        @forelse ($transactions as $tx)
                            <tr class="hover:bg-slate-100/50 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-numeric whitespace-nowrap">
                                    {{ $user->toUserTimezone($tx->occurred_at)->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3">{{ $tx->account->name }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :variant="$tx->type === 'deposit' ? 'profit' : 'loss'">
                                        {{ $tx->type === 'deposit' ? 'Deposit' : 'Withdrawal' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-right font-numeric font-semibold {{ $tx->type === 'deposit' ? 'text-emerald-500' : 'text-rose-500' }}">
                                    {{ $tx->type === 'deposit' ? '+' : '-' }}{{ $user->formatMoney($tx->amount, $tx->account->currency) }}
                                </td>
                                <td class="px-4 py-3 text-slate-500 dark:text-slate-400 max-w-[180px] truncate">{{ $tx->note ?: '-' }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button" wire:click="editTransaction({{ $tx->id }})" class="text-indigo-400 hover:underline">Edit</button>
                                    <button type="button" wire:click="deleteTransaction({{ $tx->id }})" wire:confirm="Hapus transaksi saldo ini?" class="text-rose-500 hover:underline">Hapus</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada riwayat deposit atau withdrawal.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                    {{ $transactions->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</div>