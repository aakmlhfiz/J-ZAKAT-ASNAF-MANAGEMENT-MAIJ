<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HadKifayahSetting extends Model
{
    protected $table = 'had_kifayah_settings';

    protected $fillable = [
        'kategori',
        'subkategori',
        'lokasi',
        'status_rumah',
        'nilai',
        'status',
        'updated_by_admin_id',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function updatedBy()
    {
        return $this->belongsTo(Admin::class, 'updated_by_admin_id');
    }
}
