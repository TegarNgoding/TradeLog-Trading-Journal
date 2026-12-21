<?php

namespace App\Services;

use App\Models\BalanceTransaction;
use App\Models\RiskRule;
use App\Models\Trade;
use App\Models\TradeNote;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MetricsService
{
    public function __construct(
        protected BalanceCalculator $calculator
    ) {}

    /**
     * Hitung ringkasan KPI lengkap dari koleksi trade tertutup.
     *
     * @param  Collection<int, Trade>  $trades
     * @param  Collection<int, BalanceTransaction>|null  $cashFlows
     */
    public function summarizeTrades(
        Collection $trades,
        float $startingCapital = 0.0,
        ?Collection $cashFlows = null,
        ?Carbon $periodStart = null,
        ?Carbon $periodEnd = null,
        ?RiskRule $riskRule = null
    ): array {
        $sorted = $trades->sortBy(fn (Trade $t) => ($t->close_time?->timestamp ?? 0).'-'.$t->id)->values();

        $totalTrades = $sorted->count();
        $wins = 0;
        $losses = 0;
        $breakevens = 0;
        $grossProfit = 0.0;
        $grossLoss = 0.0;
        $netPnl = 0.0;

        $maxWinStreak = 0;
        $maxLossStreak = 0;
        $curWinStreak = 0;
        $curLossStreak = 0;

        $rMultiples = [];

        foreach ($sorted as $trade) {
            $pnl = (float) ($trade->pnl_net ?? 0);
            $netPnl += $pnl;
            $outcome = $this->classifyTrade($trade);

            if ($outcome === 'win') {
                $wins++;
                $grossProfit += $pnl;
                $curWinStreak++;
                $curLossStreak = 0;
                $maxWinStreak = max($maxWinStreak, $curWinStreak);
            } elseif ($outcome === 'loss') {
                $losses++;
                $grossLoss += abs($pnl);
                $curLossStreak++;
                $curWinStreak = 0;
                $maxLossStreak = max($maxLossStreak, $curLossStreak);
            } else {
                $breakevens++;
                $curWinStreak = 0;
                $curLossStreak = 0;
            }

            if ((float) ($trade->risk_amount ?? 0) > 0) {
                $rMultiples[] = $pnl / (float) $trade->risk_amount;
            }
        }

        $decisiveCount = $wins + $losses;
        $winRate = $decisiveCount > 0 ? ($wins / $decisiveCount) * 100 : 0.0;
        $lossRate = $decisiveCount > 0 ? ($losses / $decisiveCount) * 100 : 0.0;

        $avgWin = $wins > 0 ? $grossProfit / $wins : 0.0;
        $avgLoss = $losses > 0 ? $grossLoss / $losses : 0.0;
        $payoffRatio = $avgLoss > 0 ? $avgWin / $avgLoss : ($avgWin > 0 ? null : 0.0);

        $profitFactor = $grossLoss > 0
            ? $grossProfit / $grossLoss
            : ($grossProfit > 0 ? null : 0.0);

        // Expectancy per trade = (Win% * AvgWin) - (Loss% * AvgLoss)
        $expectancy = (($winRate / 100) * $avgWin) - (($lossRate / 100) * $avgLoss);
        $avgRMultiple = count($rMultiples) > 0 ? array_sum($rMultiples) / count($rMultiples) : null;

        // Equity Curve & Max Drawdown (berbasis cumulative trading PnL + startingCapital agar bebas distorsi deposit/WD)
        $drawdown = $this->calculateMaxDrawdown($sorted, $startingCapital);

        // Time-Weighted Return (TWR %) memisahkan efek arus kas deposit/withdrawal
        $twrPct = $this->calculateTimeWeightedReturn(
            $sorted,
            $cashFlows ?? collect(),
            $startingCapital,
            $periodStart,
            $periodEnd
        );

        // Discipline Score (0-100)
        $discipline = $this->calculateDisciplineScore($sorted, $startingCapital, $riskRule);

        return [
            'total_trades' => $totalTrades,
            'wins' => $wins,
            'losses' => $losses,
            'breakevens' => $breakevens,
            'win_rate' => round($winRate, 2),
            'gross_profit' => round($grossProfit, 2),
            'gross_loss' => round($grossLoss, 2),
            'net_pnl' => round($netPnl, 2),
            'avg_win' => round($avgWin, 2),
            'avg_loss' => round($avgLoss, 2),
            'payoff_ratio' => $payoffRatio !== null ? round($payoffRatio, 2) : null,
            'profit_factor' => $profitFactor !== null ? round($profitFactor, 2) : null,
            'expectancy' => round($expectancy, 2),
            'avg_r_multiple' => $avgRMultiple !== null ? round($avgRMultiple, 2) : null,
            'max_drawdown_amount' => $drawdown['amount'],
            'max_drawdown_pct' => $drawdown['pct'],
            'twr_pct' => $twrPct,
            'max_win_streak' => $maxWinStreak,
            'max_loss_streak' => $maxLossStreak,
            'discipline_score' => $discipline['score'],
            'discipline_breakdown' => $discipline,
        ];
    }

    /**
     * Klasifikasi hasil trade: win, loss, atau breakeven (toleransi ±0.1% dari nilai posisi).
     */
    public function classifyTrade(Trade $trade): string
    {
        $pnl = (float) ($trade->pnl_net ?? 0);
        if (abs($pnl) < 0.00001) {
            return 'breakeven';
        }

        $notional = abs((float) $trade->entry_price * (float) $trade->lot);
        if ($notional > 0 && (abs($pnl) / $notional) <= 0.001 && abs($pnl) <= 1.0) {
            return 'breakeven';
        }

        return $pnl > 0 ? 'win' : 'loss';
    }

    /**
     * Hitung Max Drawdown (nominal & persentase) dari kurva ekuitas trading murni.
     */
    public function calculateMaxDrawdown(Collection $sortedTrades, float $startingCapital = 0.0): array
    {
        $equity = $startingCapital;
        $peak = $startingCapital;
        $maxDdAmount = 0.0;
        $maxDdPct = 0.0;

        foreach ($sortedTrades as $trade) {
            $equity += (float) ($trade->pnl_net ?? 0);

            if ($equity > $peak) {
                $peak = $equity;
            }

            $dd = $peak - $equity;
            if ($dd > $maxDdAmount) {
                $maxDdAmount = $dd;
                $maxDdPct = $peak > 0 ? ($dd / $peak) * 100 : 0.0;
            }
        }

        return [
            'amount' => round($maxDdAmount, 2),
            'pct' => round($maxDdPct, 2),
        ];
    }

    /**
     * Time-Weighted Return (TWR %):
     * Membagi periode pada setiap kejadian deposit/withdrawal sehingga arus kas eksternal
     * tidak mendistorsi persentase imbal hasil trading.
     */
    public function calculateTimeWeightedReturn(
        Collection $sortedTrades,
        Collection $cashFlows,
        float $initialCapital,
        ?Carbon $periodStart = null,
        ?Carbon $periodEnd = null
    ): float {
        $events = [];

        foreach ($sortedTrades as $t) {
            $ts = $t->close_time?->timestamp ?? 0;
            if ($periodStart && $ts < $periodStart->timestamp) {
                $initialCapital += (float) $t->pnl_net;
                continue;
            }
            if ($periodEnd && $ts > $periodEnd->timestamp) {
                continue;
            }
            $events[] = [
                'ts' => $ts,
                'order' => 1,
                'kind' => 'pnl',
                'amount' => (float) ($t->pnl_net ?? 0),
            ];
        }

        foreach ($cashFlows as $cf) {
            $ts = $cf->occurred_at?->timestamp ?? 0;
            $signed = $cf->type === 'deposit' ? (float) $cf->amount : -(float) $cf->amount;
            if ($periodStart && $ts < $periodStart->timestamp) {
                $initialCapital += $signed;
                continue;
            }
            if ($periodEnd && $ts > $periodEnd->timestamp) {
                continue;
            }
            $events[] = [
                'ts' => $ts,
                'order' => 0,
                'kind' => 'cashflow',
                'amount' => $signed,
            ];
        }

        usort($events, fn ($a, $b) => $a['ts'] === $b['ts']
            ? $a['order'] <=> $b['order']
            : $a['ts'] <=> $b['ts']
        );

        $equity = max(0.0, $initialCapital);
        $subPeriodStartEquity = $equity;
        $compoundFactor = 1.0;

        foreach ($events as $ev) {
            if ($ev['kind'] === 'pnl') {
                $equity += $ev['amount'];
            } else {
                // Tutup sub-periode sebelum arus kas terjadi
                if ($subPeriodStartEquity > 0) {
                    $subReturn = ($equity - $subPeriodStartEquity) / $subPeriodStartEquity;
                    $compoundFactor *= (1.0 + $subReturn);
                }
                $equity += $ev['amount'];
                $subPeriodStartEquity = max(0.0, $equity);
            }
        }

        // Tutup sub-periode terakhir
        if ($subPeriodStartEquity > 0) {
            $subReturn = ($equity - $subPeriodStartEquity) / $subPeriodStartEquity;
            $compoundFactor *= (1.0 + $subReturn);
        }

        return round(($compoundFactor - 1.0) * 100, 2);
    }

    /**
     * Hitung Skor Disiplin Trader (0 - 100):
     * - 40% Kelengkapan Jurnal (entry_reason, psychology, reflection)
     * - 40% Kepatuhan Aturan Risiko (risiko per trade & batas transaksi harian)
     * - 20% Stabilitas Emosi (rasio trade dengan emosi terkontrol vs impulsif)
     */
    public function calculateDisciplineScore(Collection $trades, float $startingCapital = 0.0, ?RiskRule $rule = null): array
    {
        $total = $trades->count();
        if ($total === 0) {
            return [
                'score' => 100,
                'journal_pct' => 100.0,
                'risk_compliance_pct' => 100.0,
                'emotional_control_pct' => 100.0,
            ];
        }

        // 1. Kelengkapan catatan jurnal (40 poin) — dukung TradeNote maupun kolom manual di tabel trades
        $completeCount = $trades->filter(fn (Trade $t) => $this->hasCompleteJournal($t))->count();
        $journalPct = ($completeCount / $total) * 100;

        // 2. Kepatuhan aturan risiko (40 poin)
        $violations = 0;
        $baseCap = max(1.0, $startingCapital);

        if ($rule && $rule->is_active) {
            if ($rule->max_risk_per_trade_pct !== null) {
                $maxRiskNominal = $baseCap * ((float) $rule->max_risk_per_trade_pct / 100);
                foreach ($trades as $t) {
                    $riskUsed = (float) ($t->risk_amount ?? ($t->pnl_net < 0 ? abs((float) $t->pnl_net) : 0));
                    if ($riskUsed > $maxRiskNominal + 0.01) {
                        $violations++;
                    }
                }
            }

            if ($rule->max_trades_per_day !== null) {
                $byDay = $trades->groupBy(fn (Trade $t) => $t->close_time?->format('Y-m-d') ?? 'unknown');
                foreach ($byDay as $dayTrades) {
                    if ($dayTrades->count() > (int) $rule->max_trades_per_day) {
                        $violations += ($dayTrades->count() - (int) $rule->max_trades_per_day);
                    }
                }
            }
        }

        $riskCompliancePct = max(0.0, (($total - min($total, $violations)) / $total) * 100);

        // 3. Stabilitas emosi (20 poin) — mencakup tag impulsif Inggris & Indonesia
        $impulsiveStates = ['fomo', 'revenge', 'greed', 'terburu_buru', 'maksa'];
        $impulsiveCount = $trades->filter(function (Trade $t) use ($impulsiveStates) {
            $resolved = $this->resolvePsychology($t);

            return $resolved !== null && in_array($resolved['key'], $impulsiveStates, true);
        })->count();
        $emotionalControlPct = (($total - $impulsiveCount) / $total) * 100;

        $score = (int) round(($journalPct * 0.40) + ($riskCompliancePct * 0.40) + ($emotionalControlPct * 0.20));

        return [
            'score' => max(0, min(100, $score)),
            'journal_pct' => round($journalPct, 1),
            'risk_compliance_pct' => round($riskCompliancePct, 1),
            'emotional_control_pct' => round($emotionalControlPct, 1),
        ];
    }

    /**
     * Data serialisasi untuk ApexCharts di Dashboard.
     */
    public function buildChartSeries(Collection $trades, float $startingCapital = 0.0, string $timezone = 'Asia/Jakarta'): array
    {
        $sorted = $trades->sortBy(fn (Trade $t) => ($t->close_time?->timestamp ?? 0).'-'.$t->id)->values();

        $equityLabels = ['Awal'];
        $equityValues = [round($startingCapital, 2)];
        $running = $startingCapital;

        $dailyMap = [];

        foreach ($sorted as $t) {
            $pnl = (float) ($t->pnl_net ?? 0);
            $running += $pnl;

            $localTime = $t->close_time ? $t->close_time->copy()->setTimezone($timezone) : now($timezone);
            $equityLabels[] = $localTime->format('d M H:i');
            $equityValues[] = round($running, 2);

            $dayKey = $localTime->format('Y-m-d');
            if (! isset($dailyMap[$dayKey])) {
                $dailyMap[$dayKey] = [
                    'label' => $localTime->format('d M'),
                    'pnl' => 0.0,
                ];
            }
            $dailyMap[$dayKey]['pnl'] += $pnl;
        }

        $dailyLabels = array_column($dailyMap, 'label');
        $dailyValues = array_map(fn ($v) => round($v, 2), array_column($dailyMap, 'pnl'));

        return [
            'equity_labels' => $equityLabels,
            'equity_values' => $equityValues,
            'daily_labels' => $dailyLabels,
            'daily_values' => $dailyValues,
        ];
    }

    /**
     * Breakdown performa berdasarkan Pair, Strategi, dan Sesi Trading.
     */
    public function buildBreakdowns(Collection $trades, string $timezone = 'Asia/Jakarta'): array
    {
        // 1. Per Pair
        $byPair = $trades->groupBy(fn (Trade $t) => $t->normalized_symbol ?: $t->symbol)
            ->map(function (Collection $group, string $symbol) {
                $s = $this->summarizeTrades($group);
                return array_merge(['name' => $symbol], $s);
            })
            ->sortByDesc('net_pnl')
            ->values();

        // 2. Per Strategi
        $byStrategy = $trades->groupBy(fn (Trade $t) => $t->note?->strategy?->name ?? 'Tanpa Strategi')
            ->map(function (Collection $group, string $strategyName) {
                $s = $this->summarizeTrades($group);
                return array_merge(['name' => $strategyName], $s);
            })
            ->sortByDesc('net_pnl')
            ->values();

        // 3. Per Sesi Trading (UTC hour)
        $bySession = $trades->groupBy(function (Trade $t) {
            $hour = (int) ($t->open_time ?? $t->close_time ?? now('UTC'))->copy()->setTimezone('UTC')->format('H');
            return match (true) {
                $hour >= 0 && $hour < 7 => 'Asia (Tokyo/Sydney)',
                $hour >= 7 && $hour < 12 => 'London Open',
                $hour >= 12 && $hour < 16 => 'Overlap London–NY',
                $hour >= 16 && $hour < 21 => 'New York',
                default => 'Late NY / Rollover',
            };
        })->map(function (Collection $group, string $session) {
            $s = $this->summarizeTrades($group);
            return array_merge(['name' => $session], $s);
        })->sortByDesc('net_pnl')->values();

        return [
            'by_pair' => $byPair,
            'by_strategy' => $byStrategy,
            'by_session' => $bySession,
        ];
    }

    /**
     * Analitik Psikologi & Deteksi Revenge Trading (entry <= 30 menit setelah loss).
     */
    public function analyzePsychology(Collection $trades): array
    {
        $sorted = $trades->sortBy(fn (Trade $t) => ($t->open_time ?? $t->close_time)?->timestamp ?? 0)->values();

        $grouped = [];
        foreach ($sorted as $trade) {
            $resolved = $this->resolvePsychology($trade);
            if (! $resolved) {
                continue;
            }

            $key = $resolved['key'];
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'key' => $key,
                    'label' => $resolved['label'],
                    'trades' => collect(),
                ];
            }

            $grouped[$key]['trades']->push($trade);
        }

        $byEmotion = [];
        foreach ($grouped as $bucket) {
            $summary = $this->summarizeTrades($bucket['trades']);
            $byEmotion[] = array_merge([
                'key' => $bucket['key'],
                'label' => $bucket['label'],
            ], $summary);
        }

        usort($byEmotion, fn ($a, $b) => $b['net_pnl'] <=> $a['net_pnl']);

        // Deteksi Revenge Trading: posisi dibuka <= 30 menit setelah trade sebelumnya rugi
        $revengeTrades = collect();
        $prevTrade = null;

        foreach ($sorted as $trade) {
            if ($prevTrade && (float) $prevTrade->pnl_net < 0 && $prevTrade->close_time && $trade->open_time) {
                $diffMinutes = $prevTrade->close_time->diffInMinutes($trade->open_time, false);
                if ($diffMinutes >= 0 && $diffMinutes <= 30) {
                    $revengeTrades->push($trade);
                }
            }
            $prevTrade = $trade;
        }

        return [
            'by_emotion' => $byEmotion,
            'revenge_trades' => $revengeTrades,
            'revenge_summary' => $this->summarizeTrades($revengeTrades),
        ];
    }

    /**
     * Hitung persentase perubahan antar periode (untuk indikator ↑/↓ % di Rekap).
     */
    public static function deltaPercent(float $current, float $previous): ?float
    {
        if (abs($previous) < 0.0001) {
            return abs($current) < 0.0001 ? 0.0 : null;
        }

        return round((($current - $previous) / abs($previous)) * 100, 1);
    }

    private function hasCompleteJournal(Trade $trade): bool
    {
        if ($trade->note?->is_complete) {
            return true;
        }

        return filled($trade->psychology_tag)
            && filled($trade->entry_reason)
            && filled($trade->reflection_notes);
    }

    /**
     * @return array{key:string, label:string}|null
     */
    private function resolvePsychology(Trade $trade): ?array
    {
        $raw = filled($trade->note?->psychology)
            ? trim((string) $trade->note->psychology)
            : trim((string) ($trade->psychology_tag ?? ''));

        if ($raw === '') {
            return null;
        }

        $clean = preg_replace('/\s+/', ' ', $raw) ?: $raw;
        $normalized = mb_strtolower($clean);

        return match ($normalized) {
            'calm', 'tenang', 'tenang & objektif' => ['key' => 'calm', 'label' => TradeNote::PSYCHOLOGIES['calm']],
            'confident', 'percaya diri' => ['key' => 'confident', 'label' => TradeNote::PSYCHOLOGIES['confident']],
            'fomo', 'takut ketinggalan' => ['key' => 'fomo', 'label' => TradeNote::PSYCHOLOGIES['fomo']],
            'fear', 'takut', 'cemas', 'takut / cemas' => ['key' => 'fear', 'label' => TradeNote::PSYCHOLOGIES['fear']],
            'greed', 'serakah', 'maruk' => ['key' => 'greed', 'label' => TradeNote::PSYCHOLOGIES['greed']],
            'revenge', 'balas dendam', 'revenge trading' => ['key' => 'revenge', 'label' => TradeNote::PSYCHOLOGIES['revenge']],
            'bored', 'bosan', 'bosan / asal entry' => ['key' => 'bored', 'label' => TradeNote::PSYCHOLOGIES['bored']],
            'hesitant', 'ragu-ragu', 'ragu ragu' => ['key' => 'hesitant', 'label' => TradeNote::PSYCHOLOGIES['hesitant']],
            default => [
                'key' => Str::slug($normalized, '_') ?: 'lainnya',
                'label' => TradeNote::PSYCHOLOGIES[$normalized] ?? $clean,
            ],
        };
    }
}