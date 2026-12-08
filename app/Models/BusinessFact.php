<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessFact extends Model
{
    protected $fillable = [
        'business_id', 'fact_key', 'label', 'value', 'normalized_value',
        'evidence', 'source_kind', 'source_reference', 'source_label',
        'source_url', 'extraction_confidence', 'review_status',
        'is_conflicting', 'confirmed_value', 'review_note', 'reviewed_at',
        'extraction_batch',
    ];

    protected function casts(): array
    {
        return [
            'extraction_confidence' => 'float',
            'is_conflicting' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function getDisplayValueAttribute(): string
    {
        return $this->confirmed_value ?? $this->value;
    }
}
