<?php

namespace App\Livewire\DailyJournal;

use App\Models\DailyJournal;
use App\Models\Trade;
use App\Support\ActiveAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Jurnal Harian Trader')]
class DailyJournalPage extends Component
{
    #[Url]
    public string $date = '';

    public string $market_bias = 'neutral';
    public string $pre_market_plan = '';
    public string $post_market_review = '';
    public string $lessons_learned = '';
    public int $mood_score = 4;

    public function mount(): void
    {
        $tz = Auth::user()->timezone ?: 'Asia/Jakarta';
        if ($this->date === '') {
            $this->date = now($tz)->format('Y-m-d');
        }
        $this->loadEntry();
    }

    public function updatedDate(): void
    {
        $this->loadEntry();
    }

    public function loadEntry(): void
    {
        $entry = DailyJournal::where('user_id', Auth::id())
            ->whereDate('journal_date', $this->date)
            ->first();

        $this->market_bias = $entry?->market_bias ?? 'neutral';
        $this->pre_market_plan = (string) ($entry?->pre_market_plan ?? '');
        $this->post_market_review = (string) ($entry?->post_market_review ?? '');
        $this->lessons_learned = (string) ($entry?->lessons_learned ?? '');
        $this->mood_score = (int) ($entry?->mood_score ?? 4);
    }

public function saveJournal(): void
    {
        $validated = $this->validate([
            'date' => ['required', 'date'],
            'market_bias' => ['required', 'in:bullish,bearish,ranging,volatile,neutral'],
            'pre_market_plan' => ['nullable', 'string', 'max:5000'],
            'post_market_review' => ['nullable', 'string', 'max:5000'],
            'lessons_learned' => ['nullable', 'string', 'max:5000'],
            'mood_score' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        DailyJournal::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'date' => $validated['date'],
            ],
            [
                'account_id' => ActiveAccount::id() ?? Auth::user()->tradingAccounts()->value('id'),
                'journal_date' => $validated['date'],
                'market_bias' => $validated['market_bias'],
                'pre_market_plan' => $validated['pre_market_plan'],
                'post_market_review' => $validated['post_market_review'],
                'lessons_learned' => $validated['lessons_learned'],
                'mood_score' => $validated['mood_score'],
            ]
        );

        $this->dispatch('notify', type: 'success', text: "Jurnal harian tanggal {$this->date} berhasil disimpan.");
    }

    public function render()
    {
        $user = Auth::user();
        $tz = $user->timezone ?: 'Asia/Jakarta';
        $scopedIds = ActiveAccount::accountIds();

        $dayStart = Carbon::parse($this->date, $tz)->startOfDay()->setTimezone('UTC');
        $dayEnd = Carbon::parse($this->date, $tz)->endOfDay()->setTimezone('UTC');

        $dayTrades = Trade::whereIn('account_id', $scopedIds)
            ->where('status', 'closed')
            ->whereBetween('close_time', [$dayStart, $dayEnd])
            ->orderBy('close_time')
            ->get();

        $recentEntries = DailyJournal::where('user_id', $user->id)
            ->orderByDesc('journal_date')
            ->limit(10)
            ->get();

        return view('livewire.daily-journal.daily-journal-page', [
            'dayTrades' => $dayTrades,
            'dayPnl' => round((float) $dayTrades->sum('pnl_net'), 2),
            'recentEntries' => $recentEntries,
        ]);
    }
}