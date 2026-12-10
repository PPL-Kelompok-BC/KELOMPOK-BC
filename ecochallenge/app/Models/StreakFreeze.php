<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tanggal gangguan sistem yang ditandai admin (UC-16, PBI-45 milik Seto). Tanggal freeze
 * tidak menambah streak, tetapi juga tidak memutusnya (subbab 2.2.4 proposal).
 */
class StreakFreeze extends Model
{
    use HasFactory;

    protected $fillable = [
        'freeze_date',
        'reason',
        'marked_by',
    ];

    protected function casts(): array
    {
        return [
            'freeze_date' => 'date:Y-m-d',
        ];
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public static function isFrozen(Carbon|string $date): bool
    {
        $normalizedDate = $date instanceof Carbon
            ? $date->copy()->timezone('Asia/Jakarta')->toDateString()
            : Carbon::parse($date, 'Asia/Jakarta')->toDateString();

        return static::whereDate('freeze_date', $normalizedDate)->exists();
    }
}