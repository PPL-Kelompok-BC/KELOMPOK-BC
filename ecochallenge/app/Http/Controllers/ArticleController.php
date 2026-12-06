<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\View\View;

class ArticleController extends Controller
{
    /** PBI-35 (UC-10): daftar artikel terbit, terbaru di atas. */
    public function index(): View
    {
        $articles = Article::published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return view('articles.index', compact('articles'));
    }

    /** PBI-35 (UC-10): baca satu artikel. Slug tidak dikenal atau draf menampilkan 404. */
    public function show(string $slug): View
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        return view('articles.show', compact('article'));
    }
}
