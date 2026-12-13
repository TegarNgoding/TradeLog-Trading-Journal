<?php

namespace App\Http\Controllers;

use App\Exports\TradesJournalExport;
use App\Exports\TradeTemplateExport;
use App\Models\BalanceTransaction;
use App\Models\DailyJournal;
use App\Models\RiskRule;
use App\Models\Trade;
use App\Support\ActiveAccount;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function downloadTemplate(): BinaryFileResponse
    {
        return Excel::download(
            new TradeTemplateExport(),
            'TradeLog_Template_Impor.xlsx',
            ExcelFormat::XLSX
        );
    }

    public function exportExcel(): BinaryFileResponse
    {
        $user = Auth::user();
        $trades = $this->scopedTrades();
        $filename = 'TradeLog_Jurnal_'.now($user->timezone)->format('Y-m-d').'.xlsx';

        return Excel::download(
            new TradesJournalExport($trades, $user),
            $filename,
            ExcelFormat::XLSX
        );
    }

    public function exportCsv(): BinaryFileResponse
    {
        $user = Auth::user();
        $trades = $this->scopedTrades();
        $filename = 'TradeLog_Jurnal_'.now($user->timezone)->format('Y-m-d').'.csv';

        return Excel::download(
            new TradesJournalExport($trades, $user),
            $filename,
            ExcelFormat::CSV
        );
    }

    public function exportJsonBackup(): Response
    {
        $user = Auth::user();
        $accountIds = $user->tradingAccounts()->pluck('id');

        $payload = [
            'exported_at_utc' => now('UTC')->toIso8601String(),
            'app' => 'TradeLog v1.0',
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'timezone' => $user->timezone,
                'base_currency' => $user->base_currency,
                'theme' => $user->theme,
            ],
            'strategies' => $user->strategies()->get(['id', 'name', 'description', 'color']),
            'tags' => $user->tags()->get(['id', 'name', 'type', 'color']),
            'trading_accounts' => $user->tradingAccounts()->get([
                'id', 'name', 'broker', 'platform', 'login', 'server',
                'currency', 'initial_balance', 'connection_method', 'status',
            ]),
            'balance_transactions' => BalanceTransaction::whereIn('account_id', $accountIds)->get(),
            'risk_rules' => RiskRule::whereIn('account_id', $accountIds)->get(),
            'daily_journals' => DailyJournal::whereIn('account_id', $accountIds)->get(),
            'trades' => Trade::with(['note', 'tags:id,name'])
                ->whereIn('account_id', $accountIds)
                ->orderBy('account_id')
                ->orderBy('trade_no')
                ->get(),
        ];

        $filename = 'TradeLog_Full_Backup_'.now($user->timezone)->format('Y-m-d').'.json';

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function scopedTrades()
    {
        $scopedIds = ActiveAccount::accountIds();

        return Trade::with(['account', 'note.strategy', 'tags'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->orderBy('close_time')
            ->orderBy('id')
            ->get();
    }
}