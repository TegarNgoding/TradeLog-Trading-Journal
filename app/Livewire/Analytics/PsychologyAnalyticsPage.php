<?php

namespace App\Livewire\Analytics;

use App\Models\RiskRule;
use App\Models\Trade;
use App\Services\MetricsService;
use App\Support\ActiveAccount;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Analitik Psikologi & Disiplin')]
class PsychologyAnalyticsPage extends Component
{
    #[On('account-changed')]
    public function refreshAnalytics(): void {}

    public function render(MetricsService $metricsService)
    {
        $user = Auth::user();
        $scopedIds = ActiveAccount::accountIds();
        $accounts = $user->tradingAccounts()->whereIn('id', $scopedIds)->get();
        $startingCapital = (float) $accounts->sum('initial_balance');

        $trades = Trade::with(['note.strategy', 'account'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->orderBy('open_time')
            ->get();

        $activeRule = $accounts->count() === 1
            ? RiskRule::where('account_id', $accounts->first()->id)->where('is_active', true)->first()
            : null;

        $summary = $metricsService->summarizeTrades($trades, $startingCapital, null, null, null, $activeRule);
        $psychAnalysis = $metricsService->analyzePsychology($trades);

        return view('livewire.analytics.psychology-analytics-page', [
            'summary' => $summary,
            'psychAnalysis' => $psychAnalysis,
        ]);
    }
}