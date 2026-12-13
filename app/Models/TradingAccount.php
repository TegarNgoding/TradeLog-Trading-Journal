<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TradingAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'broker',
        'platform',
        'login',
        'server',
        'currency',
        'initial_balance',
        'connection_method',
        'credentials_encrypted',
        'webhook_token',
        'is_sync_enabled',
        'sync_interval_minutes',
        'last_synced_at',
        'status',
    ];

    protected $hidden = [
        'credentials_encrypted',
        'webhook_token',
    ];

    protected function casts(): array
    {
        return [
            'initial_balance' => 'decimal:5',
            'credentials_encrypted' => 'encrypted:array',
            'is_sync_enabled' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trades(): HasMany
    {
        return $this->hasMany(Trade::class, 'account_id');
    }

    public function balanceTransactions(): HasMany
    {
        return $this->hasMany(BalanceTransaction::class, 'account_id');
    }

    public function riskRule(): HasOne
    {
        return $this->hasOne(RiskRule::class, 'account_id');
    }

    public function dailyJournals(): HasMany
    {
        return $this->hasMany(DailyJournal::class, 'account_id');
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class, 'account_id');
    }
}