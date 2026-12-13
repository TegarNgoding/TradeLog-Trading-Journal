<?php

namespace App\Livewire\Accounts;

use App\Models\AuditLog;
use App\Models\SyncLog;
use App\Models\TradingAccount;
use App\Services\BalanceCalculator;
use App\Services\Sync\TradeSyncService;
use App\Support\ActiveAccount;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Akun Trading & Sinkronisasi')]
class AccountsPage extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public bool $showFormModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $broker = '';
    public string $platform = 'MT5';
    public string $login = '';
    public string $server = '';
    public string $currency = 'USD';
    public string $initial_balance = '0';
    public string $connection_method = 'metaapi';
    public int $sync_interval_minutes = 5;
    public string $investor_password = '';
    public string $metaapi_token = '';
    public string $metaapi_account_id = '';

    public ?string $revealedWebhookToken = null;

    // Modal Statement Import HTML MT4/MT5
    public bool $showStatementModal = false;
    public ?int $statementAccountId = null;
    public $statementFile;

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->currency = Auth::user()->base_currency ?: 'USD';
        $this->showFormModal = true;
    }

    public function openEditModal(int $accountId): void
    {
        $account = Auth::user()->tradingAccounts()->findOrFail($accountId);
        $this->authorize('update', $account);

        $creds = $account->credentials_encrypted ?? [];

        $this->editingId = $account->id;
        $this->name = $account->name;
        $this->broker = $account->broker;
        $this->platform = $account->platform;
        $this->login = (string) ($account->login ?? '');
        $this->server = (string) ($account->server ?? '');
        $this->currency = $account->currency;
        $this->initial_balance = rtrim(rtrim((string) $account->initial_balance, '0'), '.') ?: '0';
        $this->connection_method = $account->connection_method;
        $this->sync_interval_minutes = (int) ($account->sync_interval_minutes ?: 5);
        $this->metaapi_account_id = (string) ($creds['metaapi_account_id'] ?? '');
        $this->investor_password = '';
        $this->metaapi_token = '';
        $this->showFormModal = true;
    }

    public function saveAccount(BalanceCalculator $calculator): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'broker' => ['required', 'string', 'max:100'],
            'platform' => ['required', 'in:MT4,MT5'],
            'login' => ['nullable', 'string', 'max:60'],
            'server' => ['nullable', 'string', 'max:120'],
            'currency' => ['required', 'in:USD,IDR,EUR,GBP,JPY'],
            'initial_balance' => ['required', 'numeric', 'min:0'],
            'connection_method' => ['required', 'in:metaapi,ea_webhook,statement_import'],
            'sync_interval_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'investor_password' => ['nullable', 'string', 'max:255'],
            'metaapi_token' => ['nullable', 'string', 'max:500'],
            'metaapi_account_id' => ['nullable', 'string', 'max:120'],
        ]);

        $user = Auth::user();

        if ($this->editingId) {
            $account = $user->tradingAccounts()->findOrFail($this->editingId);
            $this->authorize('update', $account);

            $credentials = $account->credentials_encrypted ?? [];
            if (filled($this->investor_password)) {
                $credentials['investor_password'] = $this->investor_password;
            }
            if (filled($this->metaapi_token)) {
                $credentials['metaapi_token'] = $this->metaapi_token;
            }
            if (filled($this->metaapi_account_id)) {
                $credentials['metaapi_account_id'] = $this->metaapi_account_id;
            }

            $webhookToken = $account->webhook_token;
            if ($validated['connection_method'] === 'ea_webhook' && ! $webhookToken) {
                $webhookToken = Str::random(48);
                $this->revealedWebhookToken = $webhookToken;
            }

            $account->update([
                'name' => $validated['name'],
                'broker' => $validated['broker'],
                'platform' => $validated['platform'],
                'login' => $validated['login'] ?: null,
                'server' => $validated['server'] ?: null,
                'currency' => $validated['currency'],
                'initial_balance' => $validated['initial_balance'],
                'connection_method' => $validated['connection_method'],
                'sync_interval_minutes' => $validated['sync_interval_minutes'],
                'credentials_encrypted' => ! empty($credentials) ? $credentials : null,
                'webhook_token' => $webhookToken,
            ]);

            $calculator->recalculateAccount($account);
            AuditLog::record($user->id, 'trading_account', $account->id, 'updated');
            $this->dispatch('notify', type: 'success', text: 'Akun trading berhasil diperbarui.');
        } else {
            $credentials = [];
            if (filled($this->investor_password)) {
                $credentials['investor_password'] = $this->investor_password;
            }
            if (filled($this->metaapi_token)) {
                $credentials['metaapi_token'] = $this->metaapi_token;
            }
            if (filled($this->metaapi_account_id)) {
                $credentials['metaapi_account_id'] = $this->metaapi_account_id;
            }

            $webhookToken = $validated['connection_method'] === 'ea_webhook'
                ? Str::random(48)
                : null;

            $account = $user->tradingAccounts()->create([
                'name' => $validated['name'],
                'broker' => $validated['broker'],
                'platform' => $validated['platform'],
                'login' => $validated['login'] ?: null,
                'server' => $validated['server'] ?: null,
                'currency' => $validated['currency'],
                'initial_balance' => $validated['initial_balance'],
                'connection_method' => $validated['connection_method'],
                'sync_interval_minutes' => $validated['sync_interval_minutes'],
                'credentials_encrypted' => ! empty($credentials) ? $credentials : null,
                'webhook_token' => $webhookToken,
                'status' => $validated['connection_method'] === 'statement_import' ? 'connected' : 'disconnected',
            ]);

            if ($webhookToken) {
                $this->revealedWebhookToken = $webhookToken;
            }

            AuditLog::record($user->id, 'trading_account', $account->id, 'created');
            $this->dispatch('notify', type: 'success', text: 'Akun trading baru berhasil ditambahkan.');
        }

        $this->showFormModal = false;
        $this->resetForm();
        $this->dispatch('accounts-updated');
    }

    public function syncNow(int $accountId, TradeSyncService $syncService): void
    {
        $account = Auth::user()->tradingAccounts()->findOrFail($accountId);
        $this->authorize('update', $account);

        if ($account->connection_method === 'statement_import') {
            $this->openStatementModal($account->id);
            return;
        }

        if ($account->connection_method === 'ea_webhook') {
            $this->dispatch('notify', type: 'success', text: 'Akun EA Webhook menerima data otomatis setiap kali posisi ditutup di terminal MT4/MT5.');
            return;
        }

        $log = $syncService->syncAccount($account);

        $this->dispatch(
            'notify',
            type: $log->status === 'success' ? 'success' : 'error',
            text: $log->message
        );
    }

    public function openStatementModal(int $accountId): void
    {
        $account = Auth::user()->tradingAccounts()->findOrFail($accountId);
        $this->authorize('update', $account);

        $this->statementAccountId = $account->id;
        $this->statementFile = null;
        $this->showStatementModal = true;
    }

    public function uploadStatement(TradeSyncService $syncService): void
    {
        $this->validate([
            'statementAccountId' => ['required', 'integer'],
            'statementFile' => ['required', 'file', 'mimes:html,htm,txt', 'max:10240'],
        ]);

        $user = Auth::user();
        $account = $user->tradingAccounts()->findOrFail($this->statementAccountId);
        $this->authorize('update', $account);

        $html = $this->statementFile->get();
        $log = $syncService->syncAccount($account, [
            'html_content' => $html,
            'timezone' => $user->timezone ?: 'Asia/Jakarta',
        ]);

        $this->showStatementModal = false;
        $this->statementFile = null;

        $this->dispatch(
            'notify',
            type: $log->status === 'success' ? 'success' : 'error',
            text: $log->message
        );
    }

    public function downloadEaScript(int $accountId)
    {
        $account = Auth::user()->tradingAccounts()->findOrFail($accountId);
        $this->authorize('view', $account);

        $webhookUrl = route('api.webhook.mt');
        $token = $account->webhook_token ?: 'ISI_TOKEN_WEBHOOK_ANDA';

        $mq5 = <<<MQL5
//+------------------------------------------------------------------+
//|                                               TradeLogSyncEA.mq5 |
//|                        Auto Sync Deal MT5 -> TradeLog Web App    |
//+------------------------------------------------------------------+
#property strict
input string InpWebhookUrl = "{$webhookUrl}";
input string InpWebhookToken = "{$token}";

void OnTradeTransaction(const MqlTradeTransaction& trans,
                        const MqlTradeRequest& request,
                        const MqlTradeResult& result)
{
   if(trans.type != TRADE_TRANSACTION_DEAL_ADD) return;
   if(!HistoryDealSelect(trans.deal)) return;

   long entry = HistoryDealGetInteger(trans.deal, DEAL_ENTRY);
   if(entry != DEAL_ENTRY_OUT && entry != DEAL_ENTRY_INOUT) return;

   string symbol = HistoryDealGetString(trans.deal, DEAL_SYMBOL);
   long dealType = HistoryDealGetInteger(trans.deal, DEAL_TYPE);
   string direction = (dealType == DEAL_TYPE_SELL) ? "buy" : "sell";
   double lot = HistoryDealGetDouble(trans.deal, DEAL_VOLUME);
   double price = HistoryDealGetDouble(trans.deal, DEAL_PRICE);
   double profit = HistoryDealGetDouble(trans.deal, DEAL_PROFIT);
   double comm = HistoryDealGetDouble(trans.deal, DEAL_COMMISSION);
   double swap = HistoryDealGetDouble(trans.deal, DEAL_SWAP);
   long posId = HistoryDealGetInteger(trans.deal, DEAL_POSITION_ID);
   string closeTime = TimeToString((datetime)HistoryDealGetInteger(trans.deal, DEAL_TIME), TIME_DATE|TIME_SECONDS);

   string json = StringFormat(
      "{\\"trades\\":[{\\"position_id\\":\\"%I64d\\",\\"symbol\\":\\"%s\\",\\"direction\\":\\"%s\\",\\"close_time\\":\\"%s\\",\\"entry_price\\":%.5f,\\"exit_price\\":%.5f,\\"lot\\":%.2f,\\"profit\\":%.2f,\\"commission\\":%.2f,\\"swap\\":%.2f}]}",
      posId, symbol, direction, closeTime, price, price, lot, profit, comm, swap
   );

   char post[];
   char res[];
   string resHeaders;
   StringToCharArray(json, post, 0, StringLen(json));
   string headers = "Content-Type: application/json\\r\\nX-Webhook-Token: " + InpWebhookToken + "\\r\\n";
   WebRequest("POST", InpWebhookUrl, headers, 5000, post, res, resHeaders);
}
MQL5;

        return response()->streamDownload(function () use ($mq5) {
            echo $mq5;
        }, 'TradeLogSyncEA_'.$account->id.'.mq5', ['Content-Type' => 'text/plain']);
    }

    public function toggleSync(int $accountId): void
    {
        $account = Auth::user()->tradingAccounts()->findOrFail($accountId);
        $this->authorize('update', $account);

        $account->update(['is_sync_enabled' => ! $account->is_sync_enabled]);
        $this->dispatch('notify', type: 'success', text: $account->is_sync_enabled ? 'Sinkronisasi diaktifkan.' : 'Sinkronisasi dijeda.');
    }

    public function regenerateWebhookToken(int $accountId): void
    {
        $account = Auth::user()->tradingAccounts()->findOrFail($accountId);
        $this->authorize('update', $account);

        $token = Str::random(48);
        $account->update(['webhook_token' => $token]);
        $this->revealedWebhookToken = $token;
        $this->dispatch('notify', type: 'success', text: 'Token webhook baru dibuat. Segera perbarui pengaturan EA Anda.');
    }

    public function deleteAccount(int $accountId): void
    {
        $account = Auth::user()->tradingAccounts()->findOrFail($accountId);
        $this->authorize('delete', $account);

        if (ActiveAccount::id() === $account->id) {
            ActiveAccount::set(null);
        }

        AuditLog::record(Auth::id(), 'trading_account', $account->id, 'soft_deleted', ['name' => $account->name]);
        $account->delete();

        $this->dispatch('accounts-updated');
        $this->dispatch('notify', type: 'success', text: 'Akun trading telah dihapus.');
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->broker = '';
        $this->platform = 'MT5';
        $this->login = '';
        $this->server = '';
        $this->initial_balance = '0';
        $this->connection_method = 'metaapi';
        $this->sync_interval_minutes = 5;
        $this->investor_password = '';
        $this->metaapi_token = '';
        $this->metaapi_account_id = '';
        $this->resetValidation();
    }

    public function render(BalanceCalculator $calculator)
    {
        $user = Auth::user();
        $accounts = $user
            ->tradingAccounts()
            ->withCount('trades')
            ->latest()
            ->get()
            ->map(function (TradingAccount $account) use ($calculator) {
                $account->computed_balance = $calculator->currentBalance($account);
                return $account;
            });

        $recentLogs = SyncLog::with('account')
            ->whereIn('account_id', $accounts->pluck('id'))
            ->latest('id')
            ->limit(10)
            ->get();

        return view('livewire.accounts.accounts-page', [
            'accounts' => $accounts,
            'recentLogs' => $recentLogs,
            'user' => $user,
        ]);
    }
}