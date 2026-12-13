<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TradeNote extends Model
{
    public const PSYCHOLOGIES = [
        'calm' => 'Tenang & Objektif',
        'confident' => 'Percaya Diri',
        'fomo' => 'FOMO (Takut Tertinggal)',
        'fear' => 'Takut / Cemas',
        'greed' => 'Serakah (Greed)',
        'revenge' => 'Revenge Trading',
        'bored' => 'Bosan / Asal Entry',
        'hesitant' => 'Ragu-ragu',
    ];

    protected $fillable = [
        'trade_id',
        'psychology',
        'psychology_score',
        'entry_reason',
        'reflection',
        'strategy_id',
        'is_complete',
    ];

    protected function casts(): array
    {
        return [
            'psychology_score' => 'integer',
            'is_complete' => 'boolean',
        ];
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }

    public function strategy(): BelongsTo
    {
        return $this->belongsTo(Strategy::class);
    }

    public function evaluateCompleteness(): bool
    {
        return filled($this->psychology)
            && filled($this->entry_reason)
            && filled($this->reflection);
    }
}