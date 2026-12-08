<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessDocument extends Model
{
    protected $fillable = [
        'business_id', 'original_name', 'stored_path', 'mime_type',
        'size_bytes', 'file_type', 'processing_status', 'extracted_text',
        'extraction_metadata', 'error_message', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'extraction_metadata' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
