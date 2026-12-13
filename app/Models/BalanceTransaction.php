<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalanceTransaction extends Model
{
    protected $fillable = [
        'account_id',
        'type',
        'amount',
        'occurred_at',
        'note',
        'source',
        'external_deal_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:5',
            'occurred_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TradingAccount::class, 'account_id');
    }
}