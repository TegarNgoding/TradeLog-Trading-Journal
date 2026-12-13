<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'file_path',
        'mapping_json',
        'status',
        'rows_total',
        'rows_ok',
        'rows_failed',
        'rows_skipped',
        'error_report',
    ];

    protected function casts(): array
    {
        return [
            'mapping_json' => 'array',
            'error_report' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(TradingAccount::class, 'account_id');
    }
}