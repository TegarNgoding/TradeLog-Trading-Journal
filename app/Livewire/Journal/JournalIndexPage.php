<?php

namespace App\Livewire\Journal;

use App\Models\AuditLog;
use App\Models\Trade;
use App\Models\TradeNote;
use App\Services\BalanceCalculator;
use App\Support\ActiveAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Jurnal Trade')]
class JournalIndexPage extends Component
{
    use WithPagination;

    // Filter & Pencarian Tabel (FR-3.1)
    public string $search = '';
    public string $filterSymbol = '';
    public string $filterDirection = '';
    public string $filterResult = '';
    public string $filterCompleteness = '';
    public string $filterTag = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $sortField = 'close_time';
    public string $sortDirection = 'desc';

    // Modal Tambah Trade Manual (FR-3.7)
    public bool $showManualModal = false;
    public ?int $manual_account_id = null;
    public string $manual_status = 'closed';
    public string $manual_symbol = 'XAUUSD';
    public string $manual_direction = 'buy';
    public string $manual_open_time = '';
    public string $manual_close_time = '';
    public string $manual_entry_price = '';
    public string $manual_exit_price = '';
    public string $manual_tp = '';
    public string $manual_sl = '';
    public string $manual_lot = '0.10';
    public string $manual_gross_profit = '0';
    public string $manual_commission = '0';
    public string $manual_swap = '0';
    public string $manual_psychology = '';
    public ?int $manual_psychology_score = null;
    public ?int $manual_strategy_id = null;
    public string $manual_entry_reason = '';
    public string $manual_reflection = '';

    #[On('account-changed')]
    public function onAccountChanged(): void
    {
        $this->resetPage();
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'filterSymbol', 'filterDirection', 'filterResult', 'filterCompleteness', 'filterTag', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, ['trade_no', 'close_time', 'pnl_net', 'r_multiple', 'symbol'], true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'desc';
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterSymbol', 'filterDirection', 'filterResult', 'filterCompleteness', 'filterTag', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function openManualTradeModal(): void
    {
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';

        $this->manual_account_id = ActiveAccount::id() ?? $user->tradingAccounts()->value('id');
        $this->manual_status = 'closed';
        $this->manual_symbol = 'XAUUSD';
        $this->manual_direction = 'buy';
        $this->manual_open_time = now($tz)->subHour()->format('Y-m-d\TH:i');
        $this->manual_close_time = now($tz)->format('Y-m-d\TH:i');
        $this->manual_entry_price = '';
        $this->manual_exit_price = '';
        $this->manual_tp = '';
        $this->manual_sl = '';
        $this->manual_lot = '0.10';
        $this->manual_gross_profit = '0';
        $this->manual_commission = '0';
        $this->manual_swap = '0';
        $this->manual_psychology = '';
        $this->manual_psychology_score = null;
        $this->manual_strategy_id = null;
        $this->manual_entry_reason = '';
        $this->manual_reflection = '';
        $this->resetValidation();
        $this->showManualModal = true;
    }

    public function saveManualTrade(BalanceCalculator $calculator): void
    {
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';

        $validated = $this->validate([
            'manual_account_id' => ['required', 'integer'],
            'manual_status' => ['required', 'in:open,closed'],
            'manual_symbol' => ['required', 'string', 'max:30'],
            'manual_direction' => ['required', 'in:buy,sell'],
            'manual_open_time' => ['required', 'date'],
            'manual_close_time' => ['required_if:manual_status,closed', 'nullable', 'date'],
            'manual_entry_price' => ['required', 'numeric', 'gt:0'],
            'manual_exit_price' => ['required_if:manual_status,closed', 'nullable', 'numeric', 'gt:0'],
            'manual_tp' => ['nullable', 'numeric', 'gt:0'],
            'manual_sl' => ['nullable', 'numeric', 'gt:0'],
            'manual_lot' => ['required', 'numeric', 'gt:0'],
            'manual_gross_profit' => ['required', 'numeric'],
            'manual_commission' => ['nullable', 'numeric'],
            'manual_swap' => ['nullable', 'numeric'],
            'manual_psychology' => ['nullable', 'string', 'max:30'],
            'manual_psychology_score' => ['nullable', 'integer', 'min:1', 'max:5'],
            'manual_strategy_id' => ['nullable', 'integer'],
            'manual_entry_reason' => ['nullable', 'string'],
            'manual_reflection' => ['nullable', 'string'],
        ]);

        $account = $user->tradingAccounts()->findOrFail($validated['manual_account_id']);

        $openUtc = Carbon::parse($validated['manual_open_time'], $tz)->setTimezone('UTC');
        $closeUtc = ($validated['manual_status'] === 'closed' && filled($validated['manual_close_time']))
            ? Carbon::parse($validated['manual_close_time'], $tz)->setTimezone('UTC')
            : null;

        $commission = (float) ($validated['manual_commission'] ?: 0);
        $swap = (float) ($validated['manual_swap'] ?: 0);
        $gross = (float) $validated['manual_gross_profit'];
        $pnlNet = $validated['manual_status'] === 'closed'
            ? number_format($gross + $commission + $swap, 5, '.', '')
            : null;

        $symbol = strtoupper(trim($validated['manual_symbol']));

        $trade = Trade::create([
            'account_id' => $account->id,
            'symbol' => $symbol,
            'normalized_symbol' => BalanceCalculator::normalizeSymbol($symbol),
            'direction' => $validated['manual_direction'],
            'open_time' => $openUtc,
            'close_time' => $closeUtc,
            'entry_price' => $validated['manual_entry_price'],
            'exit_price' => $validated['manual_status'] === 'closed' ? $validated['manual_exit_price'] : null,
            'tp' => $validated['manual_tp'] ?: null,
            'sl' => $validated['manual_sl'] ?: null,
            'initial_sl' => $validated['manual_sl'] ?: null,
            'lot' => $validated['manual_lot'],
            'commission' => $commission,
            'swap' => $swap,
            'pnl_net' => $pnlNet,
            'source' => 'manual',
            'status' => $validated['manual_status'],
        ]);

        $note = new TradeNote([
            'trade_id' => $trade->id,
            'psychology' => $validated['manual_psychology'] ?: null,
            'psychology_score' => $validated['manual_psychology_score'],
            'strategy_id' => $validated['manual_strategy_id'],
            'entry_reason' => $validated['manual_entry_reason'] ?: null,
            'reflection' => $validated['manual_reflection'] ?: null,
        ]);
        $note->is_complete = $note->evaluateCompleteness();
        $note->save();

        $calculator->recalculateAccount($account);
        AuditLog::record($user->id, 'trade', $trade->id, 'manual_created', null, ['symbol' => $symbol, 'pnl_net' => $pnlNet]);

        $this->showManualModal = false;
        $this->dispatch('notify', type: 'success', text: 'Trade manual berhasil dicatat ke jurnal.');
    }

    public function render()
    {
        $user = Auth::user();
        $scopedIds = ActiveAccount::accountIds();
        $tz = $user->timezone ?: 'Asia/Jakarta';

        // Posisi yang masih berjalan (open) ditampilkan terpisah (FR-3.5)
        $openTrades = Trade::with(['account', 'note.strategy', 'tags'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'open')
            ->orderByDesc('open_time')
            ->get();

        // Query jurnal trade closed
        $query = Trade::with(['account', 'note.strategy', 'tags'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed');

        if (filled($this->search)) {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('symbol', 'ilike', $term)
                    ->orWhere('normalized_symbol', 'ilike', $term)
                    ->orWhereHas('note', function ($nq) use ($term) {
                        $nq->where('entry_reason', 'ilike', $term)
                            ->orWhere('reflection', 'ilike', $term);
                    });
            });
        }

        if (filled($this->filterSymbol)) {
            $query->where('normalized_symbol', $this->filterSymbol);
        }

        if (filled($this->filterDirection)) {
            $query->where('direction', $this->filterDirection);
        }

        if (filled($this->filterResult)) {
            $query->where('result', $this->filterResult);
        }

        if ($this->filterCompleteness === 'complete') {
            $query->whereHas('note', fn ($q) => $q->where('is_complete', true));
        } elseif ($this->filterCompleteness === 'incomplete') {
            $query->where(function ($q) {
                $q->whereDoesntHave('note')
                    ->orWhereHas('note', fn ($nq) => $nq->where('is_complete', false));
            });
        }

        if (filled($this->filterTag)) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', (int) $this->filterTag));
        }

        if (filled($this->dateFrom)) {
            $fromUtc = Carbon::parse($this->dateFrom.' 00:00:00', $tz)->setTimezone('UTC');
            $query->where('close_time', '>=', $fromUtc);
        }

        if (filled($this->dateTo)) {
            $toUtc = Carbon::parse($this->dateTo.' 23:59:59', $tz)->setTimezone('UTC');
            $query->where('close_time', '<=', $toUtc);
        }

        $trades = $query
            ->orderBy($this->sortField, $this->sortDirection)
            ->orderByDesc('id')
            ->paginate(20);

        $availableSymbols = Trade::whereIn('account_id', $scopedIds)
            ->whereNotNull('normalized_symbol')
            ->distinct()
            ->orderBy('normalized_symbol')
            ->pluck('normalized_symbol');

        $incompleteCount = Trade::whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->where(function ($q) {
                $q->whereDoesntHave('note')
                    ->orWhereHas('note', fn ($nq) => $nq->where('is_complete', false));
            })
            ->count();

        return view('livewire.journal.journal-index-page', [
            'trades' => $trades,
            'openTrades' => $openTrades,
            'availableSymbols' => $availableSymbols,
            'incompleteCount' => $incompleteCount,
            'accounts' => $user->tradingAccounts()->orderBy('name')->get(),
            'strategies' => $user->strategies()->orderBy('name')->get(),
            'tags' => $user->tags()->orderBy('name')->get(),
            'psychologies' => TradeNote::PSYCHOLOGIES,
            'user' => $user,
        ]);
    }
}