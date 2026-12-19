<?php

namespace App\Livewire\ImportExport;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Impor & Ekspor — TradeLog')]
class ImportExportPage extends Component
{
    public string $exportMonth = '';

    public function render()
    {
        $account = Auth::user()->ensureDefaultAccount();
        $months = $account->trades()
            ->orderByDesc('open_time')
            ->get(['open_time'])
            ->map(fn ($t) => $t->open_time->format('Y-m'))
            ->unique()
            ->values();

        return view('livewire.import-export.import-export-page', [
            'account' => $account,
            'months' => $months,
            'tradeCount' => $account->trades()->count(),
        ]);
    }
}