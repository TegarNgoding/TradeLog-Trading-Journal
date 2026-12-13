<?php

namespace App\Livewire\Balance;

use App\Models\AuditLog;
use App\Models\BalanceTransaction;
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
#[Title('Saldo & Arus Kas')]
class BalanceTransactionsPage extends Component
{
    use WithPagination;

    public ?int $editingId = null;
    public ?int $account_id = null;
    public string $type = 'deposit';
    public string $amount = '';
    public string $occurred_at = '';
    public string $note = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->account_id = ActiveAccount::id() ?? $user->tradingAccounts()->value('id');
        $this->occurred_at = now($user->timezone ?: 'Asia/Jakarta')->format('Y-m-d\TH:i');
    }

    #[On('account-changed')]
    public function onAccountChanged(?int $accountId): void
    {
        if ($accountId) {
            $this->account_id = $accountId;
        }
        $this->resetPage();
    }

    public function editTransaction(int $id): void
    {
        $user = Auth::user();
        $tx = BalanceTransaction::whereIn('account_id', $user->tradingAccounts()->pluck('id'))->findOrFail($id);

        $this->editingId = $tx->id;
        $this->account_id = $tx->account_id;
        $this->type = $tx->type;
        $this->amount = rtrim(rtrim((string) $tx->amount, '0'), '.') ?: '0';
        $this->occurred_at = $user->toUserTimezone($tx->occurred_at)->format('Y-m-d\TH:i');
        $this->note = (string) ($tx->note ?? '');
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->amount = '';
        $this->note = '';
        $this->occurred_at = now(Auth::user()->timezone ?: 'Asia/Jakarta')->format('Y-m-d\TH:i');
    }

    public function saveTransaction(BalanceCalculator $calculator): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'account_id' => ['required', 'integer'],
            'type' => ['required', 'in:deposit,withdrawal'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'occurred_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $account = $user->tradingAccounts()->findOrFail($validated['account_id']);
        $utcTime = Carbon::parse($validated['occurred_at'], $user->timezone ?: 'Asia/Jakarta')->setTimezone('UTC');

        if ($this->editingId) {
            $tx = BalanceTransaction::whereIn('account_id', $user->tradingAccounts()->pluck('id'))
                ->findOrFail($this->editingId);
            $oldAccount = $tx->account;
            $oldValues = $tx->only(['account_id', 'type', 'amount', 'occurred_at', 'note']);

            $tx->update([
                'account_id' => $account->id,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'occurred_at' => $utcTime,
                'note' => $validated['note'] ?: null,
            ]);

            if ($oldAccount->id !== $account->id) {
                $calculator->recalculateAccount($oldAccount);
            }
            $calculator->recalculateAccount($account);

            AuditLog::record($user->id, 'balance_transaction', $tx->id, 'updated', $oldValues, $tx->only(['account_id', 'type', 'amount', 'occurred_at', 'note']));
            $this->dispatch('notify', type: 'success', text: 'Transaksi saldo diperbarui dan saldo berjalan dihitung ulang.');
        } else {
            $tx = BalanceTransaction::create([
                'account_id' => $account->id,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'occurred_at' => $utcTime,
                'note' => $validated['note'] ?: null,
                'source' => 'manual',
            ]);

            $calculator->recalculateAccount($account);
            AuditLog::record($user->id, 'balance_transaction', $tx->id, 'created', null, $tx->only(['account_id', 'type', 'amount', 'occurred_at', 'note']));
            $this->dispatch('notify', type: 'success', text: ucfirst($validated['type']).' berhasil dicatat dan saldo berjalan diperbarui.');
        }

        $this->cancelEdit();
    }

    public function deleteTransaction(int $id, BalanceCalculator $calculator): void
    {
        $user = Auth::user();
        $tx = BalanceTransaction::whereIn('account_id', $user->tradingAccounts()->pluck('id'))->findOrFail($id);
        $account = $tx->account;

        AuditLog::record($user->id, 'balance_transaction', $tx->id, 'deleted', $tx->only(['type', 'amount', 'occurred_at', 'note']));
        $tx->delete();

        $calculator->recalculateAccount($account);
        $this->dispatch('notify', type: 'success', text: 'Transaksi saldo dihapus dan saldo berjalan diperbarui.');
    }

    public function render(BalanceCalculator $calculator)
    {
        $user = Auth::user();
        $accounts = $user->tradingAccounts()->orderBy('name')->get();
        $scopedIds = ActiveAccount::accountIds();

        $transactions = BalanceTransaction::with('account')
            ->whereIn('account_id', $scopedIds)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(15);

        $scopedAccounts = $accounts->whereIn('id', $scopedIds);
        $totalDeposits = BalanceTransaction::whereIn('account_id', $scopedIds)->where('type', 'deposit')->sum('amount');
        $totalWithdrawals = BalanceTransaction::whereIn('account_id', $scopedIds)->where('type', 'withdrawal')->sum('amount');
        $totalCurrentBalance = $scopedAccounts->reduce(
            fn (float $carry, $acc) => $carry + (float) $calculator->currentBalance($acc),
            0.0
        );

        return view('livewire.balance.balance-transactions-page', [
            'accounts' => $accounts,
            'transactions' => $transactions,
            'totalDeposits' => $totalDeposits,
            'totalWithdrawals' => $totalWithdrawals,
            'totalCurrentBalance' => $totalCurrentBalance,
            'user' => $user,
        ]);
    }
}