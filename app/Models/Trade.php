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

    protected $fillable = [
        'account_id',
        'trade_no',
        'external_position_id',
        'symbol',
        'normalized_symbol',
        'direction',
        'open_time',
        'close_time',
        'entry_price',
        'exit_price',
        'tp',
        'sl',
        'initial_sl',
        'lot',
        'risk_amount',
        'risk_percent',
        'commission',
        'swap',
        'pnl_net',
        'result',
        'r_multiple',
        'balance_after',
        'source',
        'status',
        'raw_broker_data',
    ];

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
            'lot' => 'decimal:5',
            'risk_amount' => 'decimal:5',
            'risk_percent' => 'decimal:5',
            'commission' => 'decimal:5',
            'swap' => 'decimal:5',
            'pnl_net' => 'decimal:5',
            'r_multiple' => 'decimal:5',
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
}