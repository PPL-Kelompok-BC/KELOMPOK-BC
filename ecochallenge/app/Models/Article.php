<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** PBI-35: artikel edukasi. Isinya diisi lewat seeder. */
class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'thumbnail_path',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Terbit: ditandai terbit dan tanggal terbitnya sudah tiba. Draf tidak pernah tampil. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /** Alamat (slug) unik dari judul. Bila sudah dipakai, diberi akhiran -2, -3, dan seterusnya. */
    public static function uniqueSlug(string $title): string
    {
        $dasar = Str::slug(Str::limit($title, 200, '')) ?: 'artikel';
        $slug = $dasar;

        for ($urut = 2; static::where('slug', $slug)->exists(); $urut++) {
            $slug = $dasar.'-'.$urut;
        }

        return $slug;
    }

    /** Ringkasan di daftar. Bila kosong, dipakai potongan awal isi. */
    public function summary(): string
    {
        return filled($this->excerpt)
            ? $this->excerpt
            : Str::limit(Str::squish($this->content), 140);
    }
}
