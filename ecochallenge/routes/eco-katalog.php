<?php

use App\Http\Controllers\ChallengeController;
use Illuminate\Support\Facades\Route;

// Katalog challenge (PBI-12 s.d. PBI-14).
// Hanya dapat diakses pengguna yang sudah login dan akunnya aktif.
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/challenges', [ChallengeController::class, 'index'])->name('challenges.index');
    Route::get('/challenges/{challenge}', [ChallengeController::class, 'show'])->name('challenges.show');
});
