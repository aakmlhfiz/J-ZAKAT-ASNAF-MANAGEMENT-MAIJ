<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OcrDocument extends Model
{
    protected $fillable = [
        'admin_id',
        'original_filename',
        'stored_path',
        'mime_type',
        'file_size',
        'page_count',
        'status',
        'engine',
        'file_hash',
        'confidence',
        'raw_result',
        'sections',
        'error_message',
        'applied_to_type',
        'applied_to_id',
        'applied_by_admin_id',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'page_count' => 'integer',
            'confidence' => 'decimal:2',
            'raw_result' => 'array',
            'sections' => 'array',
            'applied_at' => 'datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'applied_by_admin_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(OcrFieldValue::class)->orderBy('section')->orderBy('id');
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'processing'], true);
    }
}
