<?php

namespace App\Livewire\Calendar;

use App\Models\DailyJournal;
use App\Models\Trade;
use App\Support\ActiveAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kalender PnL Heatmap')]
class PnlCalendarPage extends Component
{
    public int $year;
    public int $month;
    public ?string $selectedDate = null;

    public function mount(): void
    {
        $now = now(Auth::user()->timezone ?: 'Asia/Jakarta');
        $this->year = (int) $now->year;
        $this->month = (int) $now->month;
    }

    #[On('account-changed')]
    public function refreshCalendar(): void {}

    public function previousMonth(): void
    {
        $dt = Carbon::create($this->year, $this->month, 1)->subMonth();
        $this->year = $dt->year;
        $this->month = $dt->month;
        $this->selectedDate = null;
    }

    public function nextMonth(): void
    {
        $dt = Carbon::create($this->year, $this->month, 1)->addMonth();
        $this->year = $dt->year;
        $this->month = $dt->month;
        $this->selectedDate = null;
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
    }

    public function render()
    {
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';
        $scopedIds = ActiveAccount::accountIds();

        $monthStartLocal = Carbon::create($this->year, $this->month, 1, 0, 0, 0, $tz);
        $monthEndLocal = $monthStartLocal->copy()->endOfMonth();

        $trades = Trade::with(['account', 'note.strategy'])
            ->whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->whereBetween('close_time', [
                $monthStartLocal->copy()->setTimezone('UTC'),
                $monthEndLocal->copy()->setTimezone('UTC'),
            ])
            ->orderBy('close_time')
            ->get();

        $dailyStats = [];
        $maxAbsPnl = 1.0;

        foreach ($trades as $t) {
            $dayKey = $t->close_time->copy()->setTimezone($tz)->format('Y-m-d');
            if (! isset($dailyStats[$dayKey])) {
                $dailyStats[$dayKey] = ['pnl' => 0.0, 'count' => 0, 'trades' => collect()];
            }
            $dailyStats[$dayKey]['pnl'] += (float) $t->pnl_net;
            $dailyStats[$dayKey]['count']++;
            $dailyStats[$dayKey]['trades']->push($t);
            $maxAbsPnl = max($maxAbsPnl, abs($dailyStats[$dayKey]['pnl']));
        }

        // Susun grid mingguan (Senin - Minggu) + rekap mingguan
        $gridStart = $monthStartLocal->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEndLocal->copy()->endOfWeek(Carbon::SUNDAY);

        $weeks = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $days = [];
            $weekPnl = 0.0;
            $weekTrades = 0;

            for ($i = 0; $i < 7; $i++) {
                $key = $cursor->format('Y-m-d');
                $stat = $dailyStats[$key] ?? null;
                $pnl = $stat ? round($stat['pnl'], 2) : 0.0;
                $count = $stat ? $stat['count'] : 0;

                if ($cursor->month === $this->month) {
                    $weekPnl += $pnl;
                    $weekTrades += $count;
                }

                $days[] = [
                    'date' => $key,
                    'day' => $cursor->day,
                    'in_month' => $cursor->month === $this->month,
                    'pnl' => $pnl,
                    'count' => $count,
                    'intensity' => $count > 0 ? min(1.0, abs($pnl) / $maxAbsPnl) : 0.0,
                ];
                $cursor->addDay();
            }

            $weeks[] = [
                'days' => $days,
                'week_pnl' => round($weekPnl, 2),
                'week_trades' => $weekTrades,
            ];
        }

        $selectedDayTrades = $this->selectedDate && isset($dailyStats[$this->selectedDate])
            ? $dailyStats[$this->selectedDate]['trades']
            : collect();

        $selectedDayJournal = $this->selectedDate
            ? DailyJournal::where('user_id', $user->id)->whereDate('journal_date', $this->selectedDate)->first()
            : null;

        return view('livewire.calendar.pnl-calendar-page', [
            'monthTitle' => $monthStartLocal->translatedFormat('F Y'),
            'weeks' => $weeks,
            'monthPnl' => round((float) $trades->sum('pnl_net'), 2),
            'selectedDayTrades' => $selectedDayTrades,
            'selectedDayJournal' => $selectedDayJournal,
            'user' => $user,
        ]);
    }
}