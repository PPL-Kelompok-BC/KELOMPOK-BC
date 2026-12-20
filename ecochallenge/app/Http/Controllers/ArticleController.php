<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ArticleController extends Controller
{
    /** Jumlah artikel terbaru yang boleh dilihat dan dibaca tamu (belum login). */
    public const GUEST_SAMPLE_LIMIT = 3;

    /**
     * PBI-35 (UC-10): daftar artikel terbit, terbaru di atas.
     * Tamu hanya melihat artikel contoh, mahasiswa dan admin melihat semuanya.
     */
    public function index(): View
    {
        $guest = auth()->guest();

        $articles = $guest
            ? $this->latestPublished()->limit(self::GUEST_SAMPLE_LIMIT)->get()
            : $this->latestPublished()->get();

        $hasMore = $guest && Article::published()->count() > self::GUEST_SAMPLE_LIMIT;

        return view('articles.index', compact('articles', 'guest', 'hasMore'));
    }

    /**
     * PBI-35 (UC-10): baca satu artikel. Slug tidak dikenal atau draf menampilkan 404.
     * Tamu yang membuka artikel di luar contoh diarahkan ke halaman login.
     */
    public function show(string $slug): View|RedirectResponse
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        if (auth()->guest() && ! $this->isGuestSample($article)) {
            return redirect()->guest(route('login'));
        }

        return view('articles.show', compact('article'));
    }

    /** Artikel terbit, terbaru di atas. */
    private function latestPublished(): Builder
    {
        return Article::published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    private function isGuestSample(Article $article): bool
    {
        return $this->latestPublished()
            ->limit(self::GUEST_SAMPLE_LIMIT)
            ->pluck('id')
            ->contains($article->id);
    }
}
