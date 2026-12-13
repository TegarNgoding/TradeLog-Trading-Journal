<?php

namespace App\Livewire\Journal;

use App\Models\AuditLog;
use App\Models\Trade;
use App\Models\TradeAttachment;
use App\Models\TradeNote;
use App\Services\BalanceCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Detail Trade')]
class TradeDetailPage extends Component
{
    use AuthorizesRequests, WithFileUploads;

    public Trade $trade;

    // 3 Input Manual (FR-3.2)
    public string $psychology = '';
    public ?int $psychology_score = null;
    public ?int $strategy_id = null;
    public string $entry_reason = '';
    public string $reflection = '';
    public array $selectedTags = [];

    // Upload Screenshot (FR-10.2: maks 5MB, JPG/PNG/WebP)
    public $screenshot;
    public string $screenshot_caption = '';

    // Controlled Override Data Otomatis (FR-3.6)
    public bool $showOverrideModal = false;
    public string $override_reason = '';
    public string $ov_entry_price = '';
    public string $ov_exit_price = '';
    public string $ov_tp = '';
    public string $ov_sl = '';
    public string $ov_lot = '';
    public string $ov_pnl_net = '';
    public string $ov_status = 'closed';
    public string $ov_close_time = '';

    public function mount(Trade $trade): void
    {
        $this->authorize('view', $trade);
        $this->trade = $trade->load(['account', 'note', 'tags', 'attachments']);

        $this->psychology = (string) ($this->trade->note?->psychology ?? '');
        $this->psychology_score = $this->trade->note?->psychology_score;
        $this->strategy_id = $this->trade->note?->strategy_id;
        $this->entry_reason = (string) ($this->trade->note?->entry_reason ?? '');
        $this->reflection = (string) ($this->trade->note?->reflection ?? '');
        $this->selectedTags = $this->trade->tags->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function saveJournalNotes(): void
    {
        $this->authorize('update', $this->trade);

        $validated = $this->validate([
            'psychology' => ['nullable', 'string', 'max:30'],
            'psychology_score' => ['nullable', 'integer', 'min:1', 'max:5'],
            'strategy_id' => ['nullable', 'integer'],
            'entry_reason' => ['nullable', 'string', 'max:5000'],
            'reflection' => ['nullable', 'string', 'max:5000'],
            'selectedTags' => ['array'],
            'selectedTags.*' => ['integer'],
        ]);

        $note = $this->trade->note ?? new TradeNote(['trade_id' => $this->trade->id]);
        $note->fill([
            'psychology' => $validated['psychology'] ?: null,
            'psychology_score' => $validated['psychology_score'],
            'strategy_id' => $validated['strategy_id'],
            'entry_reason' => $validated['entry_reason'] ?: null,
            'reflection' => $validated['reflection'] ?: null,
        ]);
        $note->is_complete = $note->evaluateCompleteness();
        $note->save();

        $validTagIds = Auth::user()->tags()->whereIn('id', $validated['selectedTags'])->pluck('id')->all();
        $this->trade->tags()->sync($validTagIds);

        $this->trade->load(['note', 'tags']);

        $statusText = $note->is_complete
            ? 'Catatan jurnal disimpan — Status: Lengkap.'
            : 'Catatan disimpan — Status masih "Perlu dilengkapi" (lengkapi 3 kolom utama).';

        $this->dispatch('notify', type: 'success', text: $statusText);
    }

    public function uploadScreenshot(): void
    {
        $this->authorize('update', $this->trade);

        $this->validate([
            'screenshot' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'screenshot_caption' => ['nullable', 'string', 'max:200'],
        ]);

        $disk = filled(config('filesystems.disks.supabase.bucket')) ? 'supabase' : 'public';
        $path = $this->screenshot->store("trade-screenshots/{$this->trade->id}", $disk);

        TradeAttachment::create([
            'trade_id' => $this->trade->id,
            'path' => $disk.':'.$path,
            'caption' => $this->screenshot_caption ?: null,
        ]);

        $this->reset(['screenshot', 'screenshot_caption']);
        $this->trade->load('attachments');
        $this->dispatch('notify', type: 'success', text: 'Screenshot chart berhasil diunggah.');
    }

    public function deleteAttachment(int $attachmentId): void
    {
        $this->authorize('update', $this->trade);
        $attachment = $this->trade->attachments()->findOrFail($attachmentId);

        [$disk, $relativePath] = str_contains($attachment->path, ':')
            ? explode(':', $attachment->path, 2)
            : ['public', $attachment->path];

        Storage::disk($disk)->delete($relativePath);
        $attachment->delete();

        $this->trade->load('attachments');
        $this->dispatch('notify', type: 'success', text: 'Screenshot dihapus.');
    }

    public function openOverrideModal(): void
    {
        $this->authorize('update', $this->trade);
        $tz = Auth::user()->timezone ?: 'Asia/Jakarta';

        $this->override_reason = '';
        $this->ov_entry_price = rtrim(rtrim((string) $this->trade->entry_price, '0'), '.');
        $this->ov_exit_price = $this->trade->exit_price ? rtrim(rtrim((string) $this->trade->exit_price, '0'), '.') : '';
        $this->ov_tp = $this->trade->tp ? rtrim(rtrim((string) $this->trade->tp, '0'), '.') : '';
        $this->ov_sl = $this->trade->sl ? rtrim(rtrim((string) $this->trade->sl, '0'), '.') : '';
        $this->ov_lot = rtrim(rtrim((string) $this->trade->lot, '0'), '.');
        $this->ov_pnl_net = $this->trade->pnl_net !== null ? rtrim(rtrim((string) $this->trade->pnl_net, '0'), '.') : '0';
        $this->ov_status = $this->trade->status;
        $this->ov_close_time = $this->trade->close_time
            ? Auth::user()->toUserTimezone($this->trade->close_time)->format('Y-m-d\TH:i')
            : now($tz)->format('Y-m-d\TH:i');

        $this->showOverrideModal = true;
    }

    public function applyControlledOverride(BalanceCalculator $calculator): void
    {
        $this->authorize('update', $this->trade);
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';

        $validated = $this->validate([
            'override_reason' => ['required', 'string', 'min:5', 'max:255'],
            'ov_entry_price' => ['required', 'numeric', 'gt:0'],
            'ov_exit_price' => ['required_if:ov_status,closed', 'nullable', 'numeric', 'gt:0'],
            'ov_tp' => ['nullable', 'numeric', 'gt:0'],
            'ov_sl' => ['nullable', 'numeric', 'gt:0'],
            'ov_lot' => ['required', 'numeric', 'gt:0'],
            'ov_pnl_net' => ['required_if:ov_status,closed', 'nullable', 'numeric'],
            'ov_status' => ['required', 'in:open,closed'],
            'ov_close_time' => ['required_if:ov_status,closed', 'nullable', 'date'],
        ]);

        $oldValues = $this->trade->only(['entry_price', 'exit_price', 'tp', 'sl', 'lot', 'pnl_net', 'status', 'close_time']);

        // Simpan snapshot data asli broker bila belum pernah di-snapshot (FR-3.6)
        $rawBroker = $this->trade->raw_broker_data ?? ['original_snapshot' => $oldValues];

        $closeUtc = ($validated['ov_status'] === 'closed' && filled($validated['ov_close_time']))
            ? Carbon::parse($validated['ov_close_time'], $tz)->setTimezone('UTC')
            : null;

        $this->trade->update([
            'entry_price' => $validated['ov_entry_price'],
            'exit_price' => $validated['ov_status'] === 'closed' ? $validated['ov_exit_price'] : null,
            'tp' => $validated['ov_tp'] ?: null,
            'sl' => $validated['ov_sl'] ?: null,
            'lot' => $validated['ov_lot'],
            'pnl_net' => $validated['ov_status'] === 'closed' ? $validated['ov_pnl_net'] : null,
            'status' => $validated['ov_status'],
            'close_time' => $closeUtc,
            'raw_broker_data' => $rawBroker,
        ]);

        $calculator->recalculateAccount($this->trade->account);

        AuditLog::record(
            $user->id,
            'trade',
            $this->trade->id,
            'controlled_override: '.$validated['override_reason'],
            $oldValues,
            $this->trade->fresh()->only(['entry_price', 'exit_price', 'tp', 'sl', 'lot', 'pnl_net', 'status', 'close_time'])
        );

        $this->trade = $this->trade->fresh(['account', 'note', 'tags', 'attachments']);
        $this->showOverrideModal = false;
        $this->dispatch('notify', type: 'success', text: 'Override terkontrol diterapkan dan dicatat dalam Audit Log.');
    }

    public function render()
    {
        return view('livewire.journal.trade-detail-page', [
            'user' => Auth::user(),
            'psychologies' => TradeNote::PSYCHOLOGIES,
            'strategies' => Auth::user()->strategies()->orderBy('name')->get(),
            'allTags' => Auth::user()->tags()->orderBy('name')->get(),
            'auditLogs' => AuditLog::where('entity', 'trade')
                ->where('entity_id', $this->trade->id)
                ->latest()
                ->get(),
        ]);
    }
}