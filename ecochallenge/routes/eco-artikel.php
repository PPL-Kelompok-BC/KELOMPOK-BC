<?php

use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\ArticleController;
use Illuminate\Support\Facades\Route;

// Artikel edukasi (PBI-35). Tamu hanya melihat artikel contoh, selebihnya untuk pengguna yang sudah login.
Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');

// PBI-35 (tambahan): admin mengelola artikel (tambah, ubah, hapus, draf atau terbit).
Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin/artikel')
    ->name('admin.articles.')
    ->group(function () {
        Route::get('/', [AdminArticleController::class, 'index'])->name('index');
        Route::get('/create', [AdminArticleController::class, 'create'])->name('create');
        Route::post('/', [AdminArticleController::class, 'store'])->name('store');
        Route::get('/{article}/edit', [AdminArticleController::class, 'edit'])->name('edit');
        Route::put('/{article}', [AdminArticleController::class, 'update'])->name('update');
        Route::delete('/{article}', [AdminArticleController::class, 'destroy'])->name('destroy');
    });
