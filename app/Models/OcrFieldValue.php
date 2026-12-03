<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OcrFieldValue extends Model
{
    protected $fillable = [
        'ocr_document_id',
        'section',
        'field_key',
        'label',
        'value_text',
        'value_numeric',
        'value_date',
        'confidence',
        'verified_value',
        'is_verified',
        'verified_by_admin_id',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'value_numeric' => 'decimal:2',
            'value_date' => 'date',
            'confidence' => 'decimal:2',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(OcrDocument::class, 'ocr_document_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by_admin_id');
    }

    public function effectiveValue(): ?string
    {
        if ($this->verified_value !== null) {
            return $this->verified_value;
        }

        if ($this->value_text !== null) {
            return $this->value_text;
        }

        if ($this->value_numeric !== null) {
            return (string) $this->value_numeric;
        }

        if ($this->value_date !== null) {
            return $this->value_date->toDateString();
        }

        return null;
    }
}
