<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TradeAttachment extends Model
{
    protected $fillable = ['trade_id', 'path', 'caption', 'mime_type', 'file_data'];

    protected $hidden = ['file_data'];

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }
}