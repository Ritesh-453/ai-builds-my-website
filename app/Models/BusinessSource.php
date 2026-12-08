<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessSource extends Model
{
    protected $fillable = [
        'business_id', 'type', 'label', 'url', 'access_status',
        'content_excerpt', 'http_status', 'error_message', 'checked_at',
    ];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime', 'http_status' => 'integer'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
