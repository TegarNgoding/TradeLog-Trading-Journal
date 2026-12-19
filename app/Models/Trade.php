<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trade extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'open_time' => 'datetime',
            'close_time' => 'datetime',
            'entry_price' => 'decimal:5',
            'tp_price' => 'decimal:5',
            'sl_price' => 'decimal:5',
            'exit_price' => 'decimal:5',
            'lot' => 'decimal:2',
            'risk_amount' => 'decimal:2',
            'rr_ratio' => 'decimal:2',
            'commission' => 'decimal:2',
            'swap' => 'decimal:2',
            'pnl_net' => 'decimal:2',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function screenshots(): HasMany
    {
        return $this->hasMany(TradeScreenshot::class);
    }

    public function getResultLabelAttribute(): string
    {
        $pnl = round((float) $this->pnl_net, 2);

        return match (true) {
            $pnl > 0 => 'Profit',
            $pnl < 0 => 'Loss',
            default => 'BEP',
        };
    }

    public static function calculateRr(?float $entry, ?float $tp, ?float $sl): ?float
    {
        if ($entry === null || $tp === null || $sl === null) {
            return null;
        }

        $risk = abs($entry - $sl);
        if ($risk <= 0.0) {
            return null;
        }

        return round(abs($tp - $entry) / $risk, 2);
    }
}