<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tanggal gangguan sistem yang ditandai admin (UC-16, PBI-45 milik Seto). Tanggal freeze
 * tidak menambah streak, tetapi juga tidak memutusnya (subbab 2.2.4 proposal).
 */
class StreakFreeze extends Model
{
    protected $fillable = [
        'freeze_date',
        'reason',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'freeze_date' => 'date',
        ];
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
