<?php

use App\Http\Controllers\ArticleController;
use Illuminate\Support\Facades\Route;

// Artikel edukasi (PBI-35). Hanya untuk pengguna yang sudah login.
Route::middleware('auth')->group(function () {
    Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');
});
