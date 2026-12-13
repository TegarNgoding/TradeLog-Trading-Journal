<?php

namespace App\Http\Controllers;

use App\Models\BalanceTransaction;
use App\Models\Trade;
use App\Services\MetricsService;
use App\Support\ActiveAccount;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportPdfController extends Controller
{
    public function download(Request $request, MetricsService $metricsService)
    {
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';
        $scopedIds = ActiveAccount::accountIds();

        $startStr = $request->query('start', now($tz)->startOfMonth()->format('Y-m-d'));
        $endStr = $request->query('end', now($tz)->format('Y-m-d'));

        $startUtc = Carbon::parse($startStr, $tz)->startOfDay()->setTimezone('UTC');
        $endUtc = Carbon::parse($endStr, $tz)->endOfDay()->setTimezone('UTC');

        $startingCapital = (float) $user->tradingAccounts()->whereIn('id', $scopedIds)->sum('initial_balance');

        $trades = Trade::with(['account', 'note.strategy'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->whereBetween('close_time', [$startUtc, $endUtc])
            ->orderBy('close_time')
            ->get();

        $cashFlows = BalanceTransaction::whereIn('account_id', $scopedIds)->get();
        $summary = $metricsService->summarizeTrades($trades, $startingCapital, $cashFlows, $startUtc, $endUtc);
        $breakdowns = $metricsService->buildBreakdowns($trades, $tz);

        $data = [
            'user' => $user,
            'startStr' => $startStr,
            'endStr' => $endStr,
            'summary' => $summary,
            'breakdowns' => $breakdowns,
            'trades' => $trades,
        ];

        if (class_exists(Pdf::class)) {
            return Pdf::loadView('pdf.performance-report', $data)
                ->setPaper('a4', 'portrait')
                ->download("TradeLog_Laporan_{$startStr}_sd_{$endStr}.pdf");
        }

        return response()->view('pdf.performance-report', $data);
    }
}