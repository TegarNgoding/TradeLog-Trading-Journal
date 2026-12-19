<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
            'exit_price' => 'decimal:5',
            'tp' => 'decimal:5',
            'sl' => 'decimal:5',
            'initial_sl' => 'decimal:5',
            'tp_price' => 'decimal:5',
            'sl_price' => 'decimal:5',
            'lot' => 'decimal:2',
            'risk_amount' => 'decimal:2',
            'risk_percent' => 'decimal:5',
            'commission' => 'decimal:2',
            'swap' => 'decimal:2',
            'pnl_net' => 'decimal:2',
            'r_multiple' => 'decimal:5',
            'rr_ratio' => 'decimal:2',
            'balance_after' => 'decimal:5',
            'raw_broker_data' => 'array',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TradingAccount::class, 'account_id');
    }

    public function note(): HasOne
    {
        return $this->hasOne(TradeNote::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'trade_tag');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TradeAttachment::class);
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