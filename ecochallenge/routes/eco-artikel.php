<?php

use App\Http\Controllers\ArticleController;
use Illuminate\Support\Facades\Route;

// Artikel edukasi (PBI-35). Tamu hanya melihat artikel contoh, selebihnya untuk pengguna yang sudah login.
Route::get('/artikel', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('articles.show');
