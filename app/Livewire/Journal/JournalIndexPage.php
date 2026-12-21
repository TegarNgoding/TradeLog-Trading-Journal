<?php

namespace App\Livewire\Journal;

use App\Models\Trade;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Jurnal Trading — TradeLog')]
class JournalIndexPage extends Component
{
    public string $selectedMonth = '';
    public string $initial_balance = '0';

    // Form input manual (persis kolom jurnal Excel Anda)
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
    public string $entry_reason = '';
    public string $reflection_notes = '';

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
        $account = Auth::user()->ensureDefaultAccount();
        $this->initial_balance = number_format((float) $account->initial_balance, 2, '.', '');
        $this->trade_date = now()->toDateString();
    }

    public function saveInitialBalance(): void
    {
        $validated = $this->validate([
            'initial_balance' => ['required', 'numeric', 'min:0'],
        ]);

        $account = Auth::user()->ensureDefaultAccount();
        $account->update([
            'initial_balance' => round((float) $validated['initial_balance'], 2),
        ]);
        $account->recalculateBalance();

        session()->flash('status', 'Modal Awal diperbarui menjadi $'.number_format((float) $validated['initial_balance'], 2).'.');
    }

    public function saveTrade(): void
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
            'entry_reason' => ['nullable', 'string', 'max:5000'],
            'reflection_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $account = Auth::user()->ensureDefaultAccount();
        $date = Carbon::parse($validated['trade_date']);
        $symbol = strtoupper(trim($validated['symbol']));
        $entry = round((float) $validated['entry_price'], 5);
        $tp = filled($validated['tp_price']) ? round((float) $validated['tp_price'], 5) : null;
        $sl = filled($validated['sl_price']) ? round((float) $validated['sl_price'], 5) : null;
        $exit = round((float) $validated['exit_price'], 5);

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
            'psychology_tag' => trim((string) $validated['psychology_tag']) ?: null,
            'entry_reason' => trim((string) $validated['entry_reason']) ?: null,
            'reflection_notes' => trim((string) $validated['reflection_notes']) ?: null,
            'period_label' => $date->locale('id')->translatedFormat('F Y'),
            'source' => 'manual',
            'status' => 'closed',
        ];

        if ($this->editingTradeId) {
            $trade = $account->trades()->findOrFail($this->editingTradeId);
            $trade->update($data);
            session()->flash('status', 'Transaksi berhasil diperbarui.');
        } else {
            $account->trades()->create($data);
            session()->flash('status', 'Transaksi manual berhasil disimpan ke jurnal.');
        }

        $account->recalculateBalance();
        $this->resetForm();
    }

    public function editTrade(int $tradeId): void
    {
        $account = Auth::user()->ensureDefaultAccount();
        $t = $account->trades()->findOrFail($tradeId);

        $this->editingTradeId = $t->id;
        $this->trade_date = $t->open_time->toDateString();
        $this->symbol = $t->symbol;
        $this->direction = ucfirst(strtolower((string) $t->direction));
        $this->entry_price = (string) (float) $t->entry_price;
        $this->tp_price = $t->tp_price !== null ? (string) (float) $t->tp_price : '';
        $this->sl_price = $t->sl_price !== null ? (string) (float) $t->sl_price : '';
        $this->exit_price = (string) (float) $t->exit_price;
        $this->lot = (string) (float) $t->lot;
        $this->risk_amount = $t->risk_amount !== null ? (string) (float) $t->risk_amount : '';
        $this->pnl_net = number_format((float) $t->pnl_net, 2, '.', '');
        $this->psychology_tag = (string) ($t->psychology_tag ?? '');
        $this->entry_reason = (string) ($t->entry_reason ?? '');
        $this->reflection_notes = (string) ($t->reflection_notes ?? '');
    }

    public function deleteTrade(int $tradeId): void
    {
        $account = Auth::user()->ensureDefaultAccount();
        $account->trades()->findOrFail($tradeId)->delete();
        $account->recalculateBalance();

        if ($this->editingTradeId === $tradeId) {
            $this->resetForm();
        }

        session()->flash('status', 'Transaksi berhasil dihapus.');
    }

    public function resetForm(): void
    {
        $this->reset([
            'editingTradeId', 'entry_price', 'tp_price', 'sl_price',
            'exit_price', 'risk_amount', 'pnl_net', 'entry_reason', 'reflection_notes',
        ]);
        $this->trade_date = now()->toDateString();
        $this->symbol = 'XAUUSD';
        $this->direction = 'Buy';
        $this->lot = '0.05';
        $this->psychology_tag = 'Tenang';
        $this->resetValidation();
    }

    public function getPreviewRrProperty(): ?float
    {
        return Trade::calculateRr(
            is_numeric($this->entry_price) ? (float) $this->entry_price : null,
            is_numeric($this->tp_price) ? (float) $this->tp_price : null,
            is_numeric($this->sl_price) ? (float) $this->sl_price : null,
        );
    }

    public function render()
    {
        $account = Auth::user()->ensureDefaultAccount();

        $availableMonths = $account->trades()
            ->orderByDesc('open_time')
            ->get(['open_time'])
            ->map(fn ($t) => $t->open_time->format('Y-m'))
            ->unique()
            ->values();

        $query = $account->trades()->orderBy('open_time')->orderBy('id');
        if ($this->selectedMonth !== '') {
            $dt = Carbon::createFromFormat('Y-m', $this->selectedMonth);
            $query->whereYear('open_time', $dt->year)->whereMonth('open_time', $dt->month);
        }

        $trades = $query->get();

        // Hitung Saldo Berjalan & Ringkasan Periode (dibulatkan 2 desimal)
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

return view('livewire.journal.journal-index-page', [
            'account' => $account,
            'rows' => $rows->reverse()->values(),
            'availableMonths' => $availableMonths,
            'summary' => $summary,
        ]);
    }
}