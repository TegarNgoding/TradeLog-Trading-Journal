<?php

namespace App\Livewire\Journal;

use App\Models\Trade;
use App\Models\TradeAttachment;
use App\Models\TradeNote;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Jurnal Trading — TradeLog')]
class JournalIndexPage extends Component
{
    public string $selectedMonth = '';
    public string $initial_balance = '0';
    public bool $showTradeForm = false;

    // Data transaksi & evaluasi terpadu
    public ?int $editingTradeId = null;
    public string $trade_date = '';
    public string $symbol = 'XAUUSD';
    public string $direction = 'Buy';
    public string $entry_price = '';
    public string $tp_price = '';
    public string $sl_price = '';
    public string $exit_price = '';
    public string $lot = '0.05';
    public string $risk_amount = '';
    public string $pnl_net = '';
    public string $psychology_tag = 'Tenang';
    public $psychology_score = null;
    public string $strategy_id = '';
    public string $entry_reason = '';
    public string $reflection_notes = '';
    public array $selectedTags = [];
    public string $screenshot_caption = '';

    private mixed $cachedAccount = null;

    public array $pairPresets = [
        'XAUUSD', 'EURUSD', 'GBPUSD', 'USDJPY', 'AUDUSD', 'USDCHF', 'USDCAD',
        'XAGUSD', 'BTCUSD', 'ETHUSD', 'SOLUSD', 'US30', 'NAS100', 'SPX500',
        'GER40', 'BBCA', 'BBRI', 'TLKM',
    ];

    public array $psychPresets = [
        'Tenang', 'Percaya Diri', 'Santai', 'FOMO', 'Terburu-buru',
        'Serakah', 'Takut', 'Frustrasi', 'Balas Dendam', 'Ragu-ragu',
        'Tidak disiplin', 'Netral',
    ];

    public function mount(): void
    {
        $account = $this->resolveAccount();
        $this->initial_balance = number_format((float) $account->initial_balance, 2, '.', '');
        $this->trade_date = now()->toDateString();

        $editId = (int) request()->query('edit', 0);
        if ($editId > 0 && $account->trades()->whereKey($editId)->exists()) {
            $this->editTrade($editId);
        }
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showTradeForm = true;
    }

    public function closeTradeModal(): void
    {
        $this->resetForm();
        $this->showTradeForm = false;
    }

    public function saveInitialBalance(): void
    {
        $validated = $this->validate([
            'initial_balance' => ['required', 'numeric', 'min:0'],
        ]);

        $account = $this->resolveAccount();
        $account->update([
            'initial_balance' => round((float) $validated['initial_balance'], 2),
        ]);
        $account->recalculateBalance();

        session()->flash('status', 'Modal Awal diperbarui menjadi $'.number_format((float) $validated['initial_balance'], 2).'.');
    }

    public function saveTrade(array $uploadedScreenshots = []): void
    {
        $validated = $this->validate([
            'trade_date' => ['required', 'date'],
            'symbol' => ['required', 'string', 'max:30'],
            'direction' => ['required', 'in:Buy,Sell'],
            'entry_price' => ['required', 'numeric', 'min:0'],
            'tp_price' => ['nullable', 'numeric', 'min:0'],
            'sl_price' => ['nullable', 'numeric', 'min:0'],
            'exit_price' => ['required', 'numeric', 'min:0'],
            'lot' => ['required', 'numeric', 'min:0.01'],
            'risk_amount' => ['nullable', 'numeric', 'min:0'],
            'pnl_net' => ['required', 'numeric'],
            'psychology_tag' => ['nullable', 'string', 'max:100'],
            'psychology_score' => ['nullable', 'integer', 'min:1', 'max:5'],
            'strategy_id' => ['nullable', 'integer'],
            'entry_reason' => ['nullable', 'string', 'max:5000'],
            'reflection_notes' => ['nullable', 'string', 'max:5000'],
            'selectedTags' => ['array'],
            'selectedTags.*' => ['integer'],
            'screenshot_caption' => ['nullable', 'string', 'max:200'],
        ]);

        // Validasi screenshot sebelum menyimpan transaksi
        $parsedImages = [];
        if (! empty($uploadedScreenshots)) {
            if (count($uploadedScreenshots) > 5) {
                $this->addError('screenshots', 'Maksimal 5 screenshot per sekali simpan.');
                return;
            }

            foreach ($uploadedScreenshots as $item) {
                $dataUrl = is_array($item) ? (string) ($item['dataUrl'] ?? '') : '';
                if (! preg_match('/^data:(image\/(?:jpeg|png|webp));base64,(.+)$/s', $dataUrl, $matches)) {
                    $this->addError('screenshots', 'Format gambar harus JPG, PNG, atau WebP.');
                    return;
                }

                $binary = base64_decode(str_replace(["\r", "\n"], '', $matches[2]), true);
                if ($binary === false || strlen($binary) === 0) {
                    $this->addError('screenshots', 'Salah satu file gambar gagal dibaca.');
                    return;
                }

                if (strlen($binary) > 2 * 1024 * 1024) {
                    $this->addError('screenshots', 'Ukuran gambar setelah kompresi melebihi 2 MB.');
                    return;
                }

                $info = @getimagesizefromstring($binary);
                $realMime = is_array($info) ? ($info['mime'] ?? '') : '';
                if (! in_array($realMime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    $this->addError('screenshots', 'File yang dipilih bukan gambar valid (JPG/PNG/WebP).');
                    return;
                }

                $ext = match ($realMime) {
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                    default => 'jpg',
                };

                $parsedImages[] = [
                    'binary' => $binary,
                    'mime' => $realMime,
                    'ext' => $ext,
                ];
            }
        }

        $account = $this->resolveAccount();
        $date = Carbon::parse($validated['trade_date']);
        $symbol = strtoupper(trim($validated['symbol']));
        $entry = round((float) $validated['entry_price'], 5);
        $tp = filled($validated['tp_price']) ? round((float) $validated['tp_price'], 5) : null;
        $sl = filled($validated['sl_price']) ? round((float) $validated['sl_price'], 5) : null;
        $exit = round((float) $validated['exit_price'], 5);
        $psychTag = trim((string) $validated['psychology_tag']) ?: null;
        $entryReason = trim((string) $validated['entry_reason']) ?: null;
        $reflectionNotes = trim((string) $validated['reflection_notes']) ?: null;
        $strategyId = filled($validated['strategy_id'] ?? null) ? (int) $validated['strategy_id'] : null;
        $psychScore = filled($validated['psychology_score'] ?? null) ? (int) $validated['psychology_score'] : null;

        $data = [
            'account_id' => $account->id,
            'symbol' => $symbol,
            'normalized_symbol' => preg_replace('/[^A-Z0-9]/', '', $symbol) ?: $symbol,
            'direction' => strtolower($validated['direction']),
            'open_time' => $date->copy()->setTime(9, 0),
            'close_time' => $date->copy()->setTime(10, 0),
            'entry_price' => $entry,
            'tp_price' => $tp,
            'sl_price' => $sl,
            'exit_price' => $exit,
            'lot' => round((float) $validated['lot'], 2),
            'risk_amount' => filled($validated['risk_amount']) ? round((float) $validated['risk_amount'], 2) : null,
            'rr_ratio' => Trade::calculateRr($entry, $tp, $sl),
            'commission' => 0,
            'swap' => 0,
            'pnl_net' => round((float) $validated['pnl_net'], 2),
            'psychology_tag' => $psychTag,
            'entry_reason' => $entryReason,
            'reflection_notes' => $reflectionNotes,
            'period_label' => $date->locale('id')->translatedFormat('F Y'),
            'source' => 'manual',
            'status' => 'closed',
        ];

        $isEdit = $this->editingTradeId !== null;
        if ($isEdit) {
            $trade = $account->trades()->findOrFail($this->editingTradeId);
            $trade->update($data);
        } else {
            $trade = $account->trades()->create($data);
        }

        $warnings = [];

        // Sinkronisasi evaluasi ke trade_notes & trade_tag
        try {
            $validStrategyId = $strategyId
                ? Auth::user()->strategies()->whereKey($strategyId)->value('id')
                : null;

            $note = $trade->note ?? new TradeNote(['trade_id' => $trade->id]);
            $note->fill([
                'psychology' => $this->mapPsychologyKey($psychTag),
                'psychology_score' => $psychScore,
                'strategy_id' => $validStrategyId,
                'entry_reason' => $entryReason,
                'reflection' => $reflectionNotes,
            ]);
            $note->is_complete = filled($psychTag) && filled($entryReason) && filled($reflectionNotes);
            $note->save();

            $validTagIds = ! empty($validated['selectedTags'])
                ? Auth::user()->tags()->whereIn('id', $validated['selectedTags'])->pluck('id')->all()
                : [];
            $trade->tags()->sync($validTagIds);
        } catch (\Throwable $e) {
            report($e);
            $warnings[] = 'Catatan lanjutan gagal disinkronkan: '.$e->getMessage();
        }

        // Simpan screenshot secara permanen (Supabase S3 jika lengkap, fallback otomatis ke PostgreSQL)
        if (! empty($parsedImages)) {
            $caption = trim($this->screenshot_caption) ?: null;
            $hasSupabase = filled(config('filesystems.disks.supabase.bucket'))
                && filled(config('filesystems.disks.supabase.key'))
                && filled(config('filesystems.disks.supabase.secret'))
                && filled(config('filesystems.disks.supabase.endpoint'));

            $s3FallbackUsed = false;

            foreach ($parsedImages as $img) {
                $objectPath = 'trade-screenshots/'.$trade->id.'/'.Str::uuid()->toString().'.'.$img['ext'];
                $savedToS3 = false;

                if ($hasSupabase) {
                    try {
                        Storage::disk('supabase')->put($objectPath, $img['binary'], [
                            'ContentType' => $img['mime'],
                        ]);
                        TradeAttachment::create([
                            'trade_id' => $trade->id,
                            'path' => 'supabase:'.$objectPath,
                            'caption' => $caption,
                        ]);
                        $savedToS3 = true;
                    } catch (\Throwable $e) {
                        report($e);
                        $s3FallbackUsed = true;
                    }
                }

                if (! $savedToS3) {
                    try {
                        TradeAttachment::create([
                            'trade_id' => $trade->id,
                            'path' => 'db:'.$objectPath,
                            'caption' => $caption,
                            'mime_type' => $img['mime'],
                            'file_data' => base64_encode($img['binary']),
                        ]);
                    } catch (\Throwable $e) {
                        report($e);
                        $warnings[] = 'Screenshot gagal disimpan. Pastikan migrasi database terbaru sudah dijalankan (php artisan migrate --force). Detail: '.$e->getMessage();
                    }
                }
            }

            if ($s3FallbackUsed) {
                $warnings[] = 'Unggah ke Supabase S3 gagal, screenshot otomatis disimpan permanen di database.';
            }
        }

        $account->recalculateBalance();
        $this->resetForm();
        $this->showTradeForm = false;

        if (! empty($warnings)) {
            session()->flash('warning', 'Transaksi tersimpan. '.implode(' ', $warnings));
        } else {
            session()->flash('status', $isEdit ? 'Transaksi berhasil diperbarui.' : 'Transaksi baru berhasil disimpan ke jurnal.');
        }
    }

    public function editTrade(int $tradeId): void
    {
        $account = $this->resolveAccount();
        $t = $account->trades()->with(['note', 'tags'])->findOrFail($tradeId);

        $this->editingTradeId = $t->id;
        $this->trade_date = $t->open_time?->toDateString() ?? now()->toDateString();
        $this->symbol = $t->symbol;
        $this->direction = ucfirst(strtolower((string) $t->direction));
        $this->entry_price = (string) (float) $t->entry_price;
        $this->tp_price = $t->tp_price !== null ? (string) (float) $t->tp_price : '';
        $this->sl_price = $t->sl_price !== null ? (string) (float) $t->sl_price : '';
        $this->exit_price = (string) (float) $t->exit_price;
        $this->lot = (string) (float) $t->lot;
        $this->risk_amount = $t->risk_amount !== null ? (string) (float) $t->risk_amount : '';
        $this->pnl_net = number_format((float) $t->pnl_net, 2, '.', '');
        $this->psychology_tag = (string) ($t->psychology_tag ?: (TradeNote::PSYCHOLOGIES[$t->note?->psychology] ?? ''));
        $this->psychology_score = $t->note?->psychology_score;
        $this->strategy_id = $t->note?->strategy_id ? (string) $t->note->strategy_id : '';
        $this->entry_reason = (string) ($t->entry_reason ?: ($t->note?->entry_reason ?? ''));
        $this->reflection_notes = (string) ($t->reflection_notes ?: ($t->note?->reflection ?? ''));
        $this->selectedTags = $t->tags->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->screenshot_caption = '';
        $this->resetValidation();
        $this->showTradeForm = true;
    }

    public function deleteAttachment(int $attachmentId): void
    {
        if (! $this->editingTradeId) {
            return;
        }

        $account = $this->resolveAccount();
        $trade = $account->trades()->findOrFail($this->editingTradeId);
        $attachment = $trade->attachments()->select(['id', 'trade_id', 'path'])->findOrFail($attachmentId);

        [$disk, $relativePath] = str_contains($attachment->path, ':')
            ? explode(':', $attachment->path, 2)
            : ['public', $attachment->path];

        if ($disk !== 'db' && ($disk !== 'supabase' || filled(config('filesystems.disks.supabase.bucket')))) {
            try {
                Storage::disk($disk)->delete($relativePath);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $attachment->delete();
    }

    public function deleteTrade(int $tradeId): void
    {
        $account = $this->resolveAccount();
        $account->trades()->findOrFail($tradeId)->delete();
        $account->recalculateBalance();

        if ($this->editingTradeId === $tradeId) {
            $this->closeTradeModal();
        }

        session()->flash('status', 'Transaksi berhasil dihapus.');
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingTradeId', 'entry_price', 'tp_price', 'sl_price',
            'exit_price', 'risk_amount', 'pnl_net', 'psychology_score',
            'strategy_id', 'entry_reason', 'reflection_notes', 'selectedTags',
            'screenshot_caption',
        ]);
        $this->trade_date = now()->toDateString();
        $this->symbol = 'XAUUSD';
        $this->direction = 'Buy';
        $this->lot = '0.05';
        $this->psychology_tag = 'Tenang';
        $this->strategy_id = '';
        $this->resetValidation();
    }

    private function resolveAccount(): mixed
    {
        if ($this->cachedAccount === null) {
            $this->cachedAccount = Auth::user()->ensureDefaultAccount();
        }

        return $this->cachedAccount;
    }

    private function mapPsychologyKey(?string $raw): ?string
    {
        if (! filled($raw)) {
            return null;
        }

        $normalized = mb_strtolower(trim((string) $raw));

        return match ($normalized) {
            'calm', 'tenang', 'tenang & objektif' => 'calm',
            'confident', 'percaya diri' => 'confident',
            'fomo', 'takut ketinggalan' => 'fomo',
            'fear', 'takut', 'cemas', 'takut / cemas' => 'fear',
            'greed', 'serakah', 'maruk' => 'greed',
            'revenge', 'balas dendam', 'revenge trading' => 'revenge',
            'bored', 'bosan', 'bosan / asal entry' => 'bored',
            'hesitant', 'ragu-ragu', 'ragu ragu' => 'hesitant',
            default => null,
        };
    }

    public function render()
    {
        $account = $this->resolveAccount();

        $query = $account->trades()
            ->select([
                'id', 'account_id', 'symbol', 'direction', 'open_time',
                'entry_price', 'tp_price', 'sl_price', 'exit_price',
                'lot', 'risk_amount', 'rr_ratio', 'pnl_net', 'psychology_tag', 'status',
            ])
            ->orderBy('open_time')
            ->orderBy('id');

        if ($this->selectedMonth !== '') {
            $dt = Carbon::createFromFormat('Y-m', $this->selectedMonth);
            $query->whereYear('open_time', $dt->year)->whereMonth('open_time', $dt->month);
        }

        $trades = $query->get();

        if ($this->selectedMonth === '') {
            $availableMonths = $trades
                ->map(fn ($t) => $t->open_time?->format('Y-m'))
                ->filter()
                ->unique()
                ->sortDesc()
                ->values();
        } else {
            $availableMonths = $account->trades()
                ->orderByDesc('open_time')
                ->pluck('open_time')
                ->map(fn ($dt) => $dt ? Carbon::parse($dt)->format('Y-m') : null)
                ->filter()
                ->unique()
                ->sortDesc()
                ->values();
        }

        $running = 0.0;
        $rows = $trades->map(function ($t) use (&$running) {
            $running = round($running + (float) $t->pnl_net, 2);
            $t->running_balance = $running;
            return $t;
        });

        $totalTrades = $rows->count();
        $wins = $rows->filter(fn ($t) => (float) $t->pnl_net > 0);
        $losses = $rows->filter(fn ($t) => (float) $t->pnl_net < 0);
        $sumWin = round((float) $wins->sum('pnl_net'), 2);
        $sumLoss = round((float) $losses->sum('pnl_net'), 2);

        $summary = [
            'total' => $totalTrades,
            'wins' => $wins->count(),
            'losses' => $losses->count(),
            'win_rate' => $totalTrades > 0 ? round(($wins->count() / $totalTrades) * 100, 2) : 0.00,
            'total_pnl' => round((float) $rows->sum('pnl_net'), 2),
            'profit_factor' => abs($sumLoss) > 0 ? round($sumWin / abs($sumLoss), 2) : 0.00,
            'avg_win' => $wins->count() > 0 ? round($sumWin / $wins->count(), 2) : 0.00,
            'avg_loss' => $losses->count() > 0 ? round($sumLoss / $losses->count(), 2) : 0.00,
        ];

        $strategies = collect();
        $allTags = collect();
        $editingAttachments = collect();

        if ($this->showTradeForm) {
            try {
                $strategies = Auth::user()->strategies()->select(['id', 'name'])->orderBy('name')->get();
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                $allTags = Auth::user()->tags()->select(['id', 'name'])->orderBy('name')->get();
            } catch (\Throwable $e) {
                report($e);
            }

            if ($this->editingTradeId) {
                try {
                    $editingAttachments = TradeAttachment::where('trade_id', $this->editingTradeId)
                        ->select(['id', 'trade_id', 'path', 'caption'])
                        ->orderByDesc('id')
                        ->get();
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return view('livewire.journal.journal-index-page', [
            'account' => $account,
            'rows' => $rows->reverse()->values(),
            'availableMonths' => $availableMonths,
            'summary' => $summary,
            'strategies' => $strategies,
            'allTags' => $allTags,
            'editingAttachments' => $editingAttachments,
        ]);
    }
}