<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * PBI-35 (tambahan): admin mengelola artikel edukasi (tambah, ubah, hapus, draf atau terbit).
 * Pembatasan hanya-admin dipasang di route (middleware role:admin) dan di ArticleRequest.
 */
class AdminArticleController extends Controller
{
    /** TC-35-09: semua artikel termasuk draf, terbaru di atas. */
    public function index(): View
    {
        $articles = Article::query()
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();

        return view('admin.articles.index', compact('articles'));
    }

    public function create(): View
    {
        return view('admin.articles.create');
    }

    /** TC-35-10 dan TC-35-11: simpan artikel baru sebagai terbit atau draf. */
    public function store(ArticleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $terbit = $request->isPublishing();

        Article::create([
            'author_id' => $request->user()->id,
            'title' => $data['title'],
            'slug' => Article::uniqueSlug($data['title']),
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'],
            'is_published' => $terbit,
            'published_at' => $terbit ? now() : null,
        ]);

        return redirect()
            ->route('admin.articles.index')
            ->with('success', $terbit ? 'Artikel berhasil diterbitkan.' : 'Artikel berhasil disimpan sebagai draf.');
    }

    public function edit(Article $article): View
    {
        return view('admin.articles.edit', compact('article'));
    }

    /**
     * TC-35-12: ubah artikel. Alamat (slug) tidak berubah agar tautan lama tetap berlaku.
     * Artikel yang sudah terbit mempertahankan tanggal terbitnya, draf yang diterbitkan memakai hari ini.
     */
    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        $data = $request->validated();
        $terbit = $request->isPublishing();

        $article->update([
            'title' => $data['title'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'],
            'is_published' => $terbit,
            'published_at' => $terbit ? ($article->published_at ?? now()) : null,
        ]);

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Artikel berhasil diperbarui.');
    }

    /** TC-35-13: hapus artikel. */
    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Artikel berhasil dihapus.');
    }
}
