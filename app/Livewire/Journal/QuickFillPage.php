<?php

namespace App\Livewire\Journal;

use App\Models\Trade;
use App\Models\TradeNote;
use App\Support\ActiveAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Quick Fill Jurnal')]
class QuickFillPage extends Component
{
    public array $skippedIds = [];

    public string $psychology = '';
    public ?int $psychology_score = null;
    public ?int $strategy_id = null;
    public string $entry_reason = '';
    public string $reflection = '';
    public array $selectedTags = [];

    public function mount(): void
    {
        $this->loadCurrentTradeFields();
    }

    #[On('account-changed')]
    public function onAccountChanged(): void
    {
        $this->skippedIds = [];
        $this->loadCurrentTradeFields();
    }

    public function saveAndNext(): void
    {
        $trade = $this->currentTrade();
        if (! $trade) {
            return;
        }

        $validated = $this->validate([
            'psychology' => ['required', 'string', 'max:30'],
            'psychology_score' => ['nullable', 'integer', 'min:1', 'max:5'],
            'strategy_id' => ['nullable', 'integer'],
            'entry_reason' => ['required', 'string', 'min:3', 'max:5000'],
            'reflection' => ['required', 'string', 'min:3', 'max:5000'],
            'selectedTags' => ['array'],
            'selectedTags.*' => ['integer'],
        ], [
            'psychology.required' => 'Pilih kondisi psikologis terlebih dahulu.',
            'entry_reason.required' => 'Isi alasan entry secara singkat.',
            'reflection.required' => 'Isi refleksi singkat untuk trade ini.',
        ]);

        $note = $trade->note ?? new TradeNote(['trade_id' => $trade->id]);
        $note->fill([
            'psychology' => $validated['psychology'],
            'psychology_score' => $validated['psychology_score'],
            'strategy_id' => $validated['strategy_id'],
            'entry_reason' => $validated['entry_reason'],
            'reflection' => $validated['reflection'],
        ]);
        $note->is_complete = $note->evaluateCompleteness();
        $note->save();

        $validTagIds = Auth::user()->tags()->whereIn('id', $validated['selectedTags'])->pluck('id')->all();
        $trade->tags()->sync($validTagIds);

        $this->dispatch('notify', type: 'success', text: "Trade #{$trade->trade_no} ({$trade->symbol}) dilengkapi!");
        $this->loadCurrentTradeFields();
    }

    public function skipCurrent(): void
    {
        $trade = $this->currentTrade();
        if ($trade) {
            $this->skippedIds[] = $trade->id;
        }
        $this->loadCurrentTradeFields();
    }

    public function resetSkipped(): void
    {
        $this->skippedIds = [];
        $this->loadCurrentTradeFields();
    }

    private function incompleteQuery()
    {
        $scopedIds = ActiveAccount::accountIds();

        return Trade::with(['account', 'note', 'tags'])
            ->whereIn('account_id', $scopedIds)
            ->where(function ($q) {
                $q->whereDoesntHave('note')
                    ->orWhereHas('note', fn ($nq) => $nq->where('is_complete', false));
            })
            ->orderByDesc('close_time')
            ->orderByDesc('open_time')
            ->orderByDesc('id');
    }

    private function currentTrade(): ?Trade
    {
        return $this->incompleteQuery()
            ->when(! empty($this->skippedIds), fn ($q) => $q->whereNotIn('id', $this->skippedIds))
            ->first();
    }

    private function loadCurrentTradeFields(): void
    {
        $this->resetValidation();
        $trade = $this->currentTrade();

        if (! $trade) {
            $this->reset(['psychology', 'psychology_score', 'strategy_id', 'entry_reason', 'reflection', 'selectedTags']);
            return;
        }

        $this->psychology = (string) ($trade->note?->psychology ?? '');
        $this->psychology_score = $trade->note?->psychology_score;
        $this->strategy_id = $trade->note?->strategy_id;
        $this->entry_reason = (string) ($trade->note?->entry_reason ?? '');
        $this->reflection = (string) ($trade->note?->reflection ?? '');
        $this->selectedTags = $trade->tags->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function render()
    {
        $totalIncomplete = $this->incompleteQuery()->count();
        $trade = $this->currentTrade();

        return view('livewire.journal.quick-fill-page', [
            'trade' => $trade,
            'totalIncomplete' => $totalIncomplete,
            'psychologies' => TradeNote::PSYCHOLOGIES,
            'strategies' => Auth::user()->strategies()->orderBy('name')->get(),
            'allTags' => Auth::user()->tags()->orderBy('name')->get(),
            'user' => Auth::user(),
        ]);
    }
}