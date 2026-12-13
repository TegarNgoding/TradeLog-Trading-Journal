<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-base font-bold">Akun Trading & Integrasi MT4/MT5</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Hubungkan akun via MetaApi Cloud, EA Webhook MQL5, atau unggah HTML Statement resmi MT4/MT5.
            </p>
        </div>

        <button wire:click="openCreateModal" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-500 transition">
            + Tambah Akun Trading
        </button>
    </div>

    @if ($revealedWebhookToken)
        <x-ui.card class="border-emerald-500/40 bg-emerald-950/20">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1">
                    <div class="text-xs font-semibold text-emerald-400">Token Webhook EA (Salin & simpan di EA MT4/MT5 Anda):</div>
                    <div class="font-mono text-xs break-all text-slate-200">{{ $revealedWebhookToken }}</div>
                    <div class="text-[11px] text-slate-400">Endpoint POST: <code class="text-indigo-300">{{ route('api.webhook.mt') }}</code></div>
                </div>
                <button wire:click="$set('revealedWebhookToken', null)" class="text-xs text-slate-400 hover:text-white">Tutup</button>
            </div>
        </x-ui.card>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        @forelse ($accounts as $acc)
            <x-ui.card class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold">{{ $acc->name }}</h3>
                            <x-ui.badge variant="info">{{ $acc->platform }}</x-ui.badge>
                            @if ($acc->status === 'connected')
                                <x-ui.badge variant="success">Terhubung</x-ui.badge>
                            @elseif ($acc->status === 'error')
                                <x-ui.badge variant="danger">Error</x-ui.badge>
                            @else
                                <x-ui.badge variant="neutral">Siap</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-slate-400 mt-0.5">
                            {{ $acc->broker }} · Metode: <span class="uppercase font-mono text-[11px]">{{ $acc->connection_method }}</span>
                            @if ($acc->connection_method === 'metaapi')
                                · Tiap {{ $acc->sync_interval_minutes ?? 5 }} menit
                            @endif
                        </p>
                    </div>

                    <div class="text-right">
                        <div class="text-[11px] text-slate-400">Saldo Saat Ini</div>
                        <div class="font-numeric text-base font-bold">
                            {{ $acc->currency }} {{ number_format($acc->computed_balance, 2) }}
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between text-[11px] text-slate-400 border-t border-slate-200 dark:border-slate-800 pt-3">
                    <span>Total Trade: <strong class="text-slate-200 font-numeric">{{ $acc->trades_count }}</strong></span>
                    <span>
                        Sync Terakhir:
                        {{ $acc->last_synced_at ? $user->toUserTimezone($acc->last_synced_at)->format('d M Y H:i') : 'Belum pernah' }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    @if ($acc->connection_method === 'statement_import')
                        <button wire:click="openStatementModal({{ $acc->id }})" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                            Unggah HTML Statement
                        </button>
                    @elseif ($acc->connection_method === 'ea_webhook')
                        <button wire:click="downloadEaScript({{ $acc->id }})" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                            ↓ Unduh EA MQL5
                        </button>
                        <button wire:click="regenerateWebhookToken({{ $acc->id }})" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800">
                            Reset Token
                        </button>
                    @else
                        <button wire:click="syncNow({{ $acc->id }})" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">
                            <span wire:loading.remove wire:target="syncNow({{ $acc->id }})">↻ Sync Sekarang</span>
                            <span wire:loading wire:target="syncNow({{ $acc->id }})">Menyinkronkan...</span>
                        </button>
                    @endif

                    <button wire:click="toggleSync({{ $acc->id }})" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800">
                        {{ $acc->is_sync_enabled ? 'Jeda Sync' : 'Aktifkan Sync' }}
                    </button>

                    <button wire:click="openEditModal({{ $acc->id }})" class="rounded-lg border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:bg-slate-800">
                        Edit
                    </button>

                    <button wire:click="deleteAccount({{ $acc->id }})" wire:confirm="Hapus akun trading ini?" class="rounded-lg px-2.5 py-1.5 text-xs text-rose-400 hover:bg-rose-500/10">
                        Hapus
                    </button>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card class="lg:col-span-2 text-center py-10">
                <p class="text-sm text-slate-400">Belum ada akun trading terdaftar. Klik "+ Tambah Akun Trading" untuk memulai.</p>
            </x-ui.card>
        @endforelse
    </div>

    {{-- Riwayat Log Sinkronisasi --}}
    @if ($recentLogs->isNotEmpty())
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-3.5 dark:border-slate-800">
                <h3 class="text-sm font-bold">Riwayat Sinkronisasi Terbaru</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100/70 text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-2.5">Waktu</th>
                            <th class="px-4 py-2.5">Akun</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Trade Masuk</th>
                            <th class="px-4 py-2.5">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="px-4 py-2.5 font-numeric">{{ $user->toUserTimezone($log->started_at)->format('d M Y H:i:s') }}</td>
                                <td class="px-4 py-2.5">{{ $log->account?->name ?? '-' }}</td>
                                <td class="px-4 py-2.5">
                                    <x-ui.badge :variant="$log->status === 'success' ? 'success' : 'danger'">
                                        {{ strtoupper($log->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-2.5 text-right font-numeric">+{{ $log->trades_added }}</td>
                                <td class="px-4 py-2.5 text-slate-400">{{ $log->message }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif

    {{-- Modal Form Tambah/Edit Akun --}}
    @if ($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold">{{ $editingId ? 'Edit Akun Trading' : 'Tambah Akun Trading' }}</h3>
                    <button wire:click="$set('showFormModal', false)" class="text-slate-400 hover:text-white">&times;</button>
                </div>

                <form wire:submit="saveAccount" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Nama Akun *</label>
                            <input type="text" wire:model="name" placeholder="Exness Standard #1" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                            @error('name') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Broker *</label>
                            <input type="text" wire:model="broker" placeholder="Exness / IC Markets" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                            @error('broker') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Platform</label>
                            <select wire:model="platform" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                                <option value="MT5">MT5</option>
                                <option value="MT4">MT4</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Mata Uang</label>
                            <select wire:model="currency" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                                <option value="USD">USD</option>
                                <option value="IDR">IDR</option>
                                <option value="EUR">EUR</option>
                                <option value="GBP">GBP</option>
                                <option value="JPY">JPY</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Saldo Awal</label>
                            <input type="number" step="0.01" wire:model="initial_balance" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Metode Koneksi *</label>
                            <select wire:model.live="connection_method" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                                <option value="metaapi">MetaApi Cloud (Auto Poll)</option>
                                <option value="ea_webhook">EA Webhook (Real-time MT4/MT5)</option>
                                <option value="statement_import">Impor HTML Statement MT4/MT5</option>
                            </select>
                        </div>
                        @if ($connection_method === 'metaapi')
                            <div>
                                <label class="block text-xs font-medium mb-1">Interval Sync (Menit)</label>
                                <input type="number" min="1" max="1440" wire:model="sync_interval_minutes" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 font-numeric text-sm">
                            </div>
                        @endif
                    </div>

                    @if ($connection_method === 'metaapi')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">MetaApi Account ID</label>
                                <input type="text" wire:model="metaapi_account_id" placeholder="UUID akun MetaApi" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">MetaApi API Token</label>
                                <input type="password" wire:model="metaapi_token" placeholder="Biarkan kosong jika tetap" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" wire:click="$set('showFormModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs">Batal</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Unggah HTML Statement MT4/MT5 --}}
    @if ($showStatementModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold">Unggah Laporan HTML MT4/MT5</h3>
                    <button wire:click="$set('showStatementModal', false)" class="text-slate-400 hover:text-white">&times;</button>
                </div>

                <p class="text-xs text-slate-400">
                    Di terminal MT4/MT5, buka tab <strong>Account History</strong> → klik kanan → <strong>Save as Report (.html/.htm)</strong> lalu unggah file tersebut di sini.
                </p>

                <form wire:submit="uploadStatement" class="space-y-4">
                    <input type="file" wire:model="statementFile" accept=".html,.htm" class="block w-full text-xs text-slate-400 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white">
                    @error('statementFile') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showStatementModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs">Batal</button>
                        <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">Proses Statement</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>