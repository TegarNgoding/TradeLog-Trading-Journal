<?php

namespace App\Services;

use App\Models\Trade;
use App\Models\TradingAccount;
use Illuminate\Support\Facades\DB;

class BalanceCalculator
{
    /**
     * Hitung ulang nomor urut trade, metrik risiko/hasil, dan saldo berjalan
     * secara kronologis (menggabungkan deposit/withdraw dan trade closed).
     */
    public function recalculateAccount(TradingAccount $account): void
    {
        DB::transaction(function () use ($account) {
            $runningBalance = $this->toDecimal($account->initial_balance);

            $cashflows = $account->balanceTransactions()
                ->orderBy('occurred_at')
                ->orderBy('id')
                ->get()
                ->map(fn ($tx) => [
                    'type' => 'cashflow',
                    'timestamp' => $tx->occurred_at?->timestamp ?? 0,
                    'id' => $tx->id,
                    'model' => $tx,
                ]);

            $closedTrades = $account->trades()
                ->where('status', 'closed')
                ->orderByRaw('COALESCE(close_time, open_time) ASC')
                ->orderBy('id')
                ->get()
                ->map(fn ($trade) => [
                    'type' => 'trade',
                    'timestamp' => ($trade->close_time ?? $trade->open_time)?->timestamp ?? 0,
                    'id' => $trade->id,
                    'model' => $trade,
                ]);

            // Gabungkan arus kas & closed trade secara kronologis;
            // pada timestamp yang sama, arus kas diproses sebelum trade.
            $timeline = $cashflows->concat($closedTrades)->sort(function (array $a, array $b) {
                if ($a['timestamp'] !== $b['timestamp']) {
                    return $a['timestamp'] <=> $b['timestamp'];
                }
                if ($a['type'] !== $b['type']) {
                    return $a['type'] === 'cashflow' ? -1 : 1;
                }
                return $a['id'] <=> $b['id'];
            });

            $tradeNumber = 0;

            foreach ($timeline as $event) {
                if ($event['type'] === 'cashflow') {
                    $tx = $event['model'];
                    $amount = $this->toDecimal($tx->amount);
                    $runningBalance = $tx->type === 'deposit'
                        ? $this->add($runningBalance, $amount)
                        : $this->sub($runningBalance, $amount);
                    continue;
                }

                /** @var Trade $trade */
                $trade = $event['model'];
                $tradeNumber++;
                $balanceBefore = $runningBalance;

                $pnlNet = $this->toDecimal($trade->pnl_net ?? '0');
                $riskAmount = $this->resolveRiskAmount($trade);
                $riskPercent = ($riskAmount !== null && $this->comp($balanceBefore, '0') > 0)
                    ? $this->mul($this->div($riskAmount, $balanceBefore), '100')
                    : null;

                $result = $this->classifyResult($pnlNet, $balanceBefore);
                $rMultiple = ($riskAmount !== null && $this->comp($riskAmount, '0') > 0)
                    ? $this->div($pnlNet, $riskAmount)
                    : null;

                $runningBalance = $this->add($runningBalance, $pnlNet);

                $trade->forceFill([
                    'trade_no' => $tradeNumber,
                    'normalized_symbol' => self::normalizeSymbol($trade->symbol),
                    'risk_amount' => $riskAmount !== null ? $this->round5($riskAmount) : null,
                    'risk_percent' => $riskPercent !== null ? $this->round5($riskPercent) : null,
                    'result' => $result,
                    'r_multiple' => $rMultiple !== null ? $this->round5($rMultiple) : null,
                    'balance_after' => $this->round5($runningBalance),
                ])->saveQuietly();
            }

            // Perbarui estimasi risiko pada posisi yang masih berjalan (open)
            $openTrades = $account->trades()->where('status', 'open')->get();
            foreach ($openTrades as $openTrade) {
                $riskAmount = $this->resolveRiskAmount($openTrade);
                $riskPercent = ($riskAmount !== null && $this->comp($runningBalance, '0') > 0)
                    ? $this->mul($this->div($riskAmount, $runningBalance), '100')
                    : null;

                $openTrade->forceFill([
                    'trade_no' => null,
                    'normalized_symbol' => self::normalizeSymbol($openTrade->symbol),
                    'risk_amount' => $riskAmount !== null ? $this->round5($riskAmount) : null,
                    'risk_percent' => $riskPercent !== null ? $this->round5($riskPercent) : null,
                    'balance_after' => null,
                ])->saveQuietly();
            }
        });
    }

    /**
     * Hitung saldo aktual akun saat ini.
     */
    public function currentBalance(TradingAccount $account): string
    {
        $balance = $this->toDecimal($account->initial_balance);

        $deposits = $account->balanceTransactions()->where('type', 'deposit')->sum('amount');
        $withdrawals = $account->balanceTransactions()->where('type', 'withdrawal')->sum('amount');
        $closedPnl = $account->trades()->where('status', 'closed')->sum('pnl_net');

        $balance = $this->add($balance, $this->toDecimal($deposits));
        $balance = $this->sub($balance, $this->toDecimal($withdrawals));
        $balance = $this->add($balance, $this->toDecimal($closedPnl));

        return $this->round5($balance);
    }

    /**
     * Klasifikasi Win / Loss / Breakeven (ambang default 0,1% dari saldo sebelum trade).
     */
    public function classifyResult(string $pnlNet, string $balanceBefore): string
    {
        $absPnl = $this->abs($pnlNet);
        $threshold = $this->comp($balanceBefore, '0') > 0
            ? $this->mul($balanceBefore, '0.001')
            : '0';

        if ($this->comp($absPnl, $threshold) <= 0) {
            return 'breakeven';
        }

        return $this->comp($pnlNet, '0') > 0 ? 'win' : 'loss';
    }

    /**
     * Hitung risiko USD dari |entry - SL| * contract_multiplier * lot jika SL tersedia.
     */
    public function resolveRiskAmount(Trade $trade): ?string
    {
        $sl = $trade->sl ?? $trade->initial_sl;

        if ($sl === null || $this->comp($this->toDecimal($sl), '0') <= 0) {
            return $trade->risk_amount !== null && $this->comp($this->toDecimal($trade->risk_amount), '0') > 0
                ? $this->toDecimal($trade->risk_amount)
                : null;
        }

        $entry = $this->toDecimal($trade->entry_price);
        $stopLoss = $this->toDecimal($sl);
        $lot = $this->toDecimal($trade->lot);

        $priceDiff = $this->abs($this->sub($entry, $stopLoss));
        if ($this->comp($priceDiff, '0') === 0 || $this->comp($lot, '0') <= 0) {
            return null;
        }

        $multiplier = self::contractMultiplier($trade->symbol);

        return $this->mul($this->mul($priceDiff, $multiplier), $lot);
    }

    /**
     * Normalisasi sufiks simbol antar broker (misal XAUUSDm, EURUSD.pro -> XAUUSD, EURUSD).
     */
    public static function normalizeSymbol(string $symbol): string
    {
        $clean = strtoupper(trim($symbol));
        $clean = preg_replace('/(\.PRO|\.RAW|\.ECN|\.STD|_I|\.M|M|C)$/i', '', $clean) ?: $clean;

        return $clean;
    }

    /**
     * Pengali nilai per 1.00 pergerakan harga untuk 1.00 lot standar.
     */
    public static function contractMultiplier(string $symbol): string
    {
        $norm = self::normalizeSymbol($symbol);

        if (str_contains($norm, 'XAU') || str_contains($norm, 'GOLD')) {
            return '100';
        }
        if (str_contains($norm, 'XAG') || str_contains($norm, 'SILVER')) {
            return '5000';
        }
        if (str_ends_with($norm, 'JPY')) {
            return '1000';
        }
        if (preg_match('/^(US30|NAS100|USTEC|SPX500|US500|GER40|DE40|UK100|BTC|ETH)/', $norm)) {
            return '1';
        }

        return '100000';
    }

    private function toDecimal(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '0.00000000';
        }

        return number_format((float) $value, 8, '.', '');
    }

    private function round5(string $value): string
    {
        return number_format((float) $value, 5, '.', '');
    }

    private function add(string $a, string $b): string
    {
        return function_exists('bcadd')
            ? bcadd($a, $b, 8)
            : number_format((float) $a + (float) $b, 8, '.', '');
    }

    private function sub(string $a, string $b): string
    {
        return function_exists('bcsub')
            ? bcsub($a, $b, 8)
            : number_format((float) $a - (float) $b, 8, '.', '');
    }

    private function mul(string $a, string $b): string
    {
        return function_exists('bcmul')
            ? bcmul($a, $b, 8)
            : number_format((float) $a * (float) $b, 8, '.', '');
    }

    private function div(string $a, string $b): string
    {
        if ($this->comp($b, '0') === 0) {
            return '0.00000000';
        }

        return function_exists('bcdiv')
            ? bcdiv($a, $b, 8)
            : number_format((float) $a / (float) $b, 8, '.', '');
    }

    private function abs(string $a): string
    {
        return str_starts_with($a, '-') ? substr($a, 1) : $a;
    }

    private function comp(string $a, string $b): int
    {
        if (function_exists('bccomp')) {
            return bccomp($a, $b, 8);
        }

        $fa = round((float) $a, 8);
        $fb = round((float) $b, 8);

        return $fa <=> $fb;
    }
}