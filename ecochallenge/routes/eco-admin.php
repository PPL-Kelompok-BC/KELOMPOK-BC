<?php

use App\Http\Controllers\Admin\StreakFreezeController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminChallengeController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// PBI-05 sampai PBI-11: Pengelolaan kategori dan challenge.
Route::middleware(['auth', 'active'])->group(function () {

    // PBI-05: Menampilkan daftar kategori challenge.
    Route::get('/admin/categories', [AdminCategoryController::class, 'index'])
        ->name('admin.categories.index');

    // PBI-06: Menambah kategori challenge baru.
    Route::post('/admin/categories', [AdminCategoryController::class, 'store'])
        ->name('admin.categories.store');

    // PBI-07: Mengubah kategori.
    Route::put('/admin/categories/{category}', [AdminCategoryController::class, 'update'])
        ->name('admin.categories.update');

    // PBI-07: Menghapus kategori.
    Route::delete('/admin/categories/{category}', [AdminCategoryController::class, 'destroy'])
        ->name('admin.categories.destroy');

    // PBI-08: Menampilkan daftar challenge.
    Route::get('/admin/challenges', [AdminChallengeController::class, 'index'])
        ->name('admin.challenges.index');

    // PBI-09: Menampilkan form tambah challenge.
    Route::get('/admin/challenges/create', [AdminChallengeController::class, 'create'])
        ->name('admin.challenges.create');

    // PBI-09: Menyimpan challenge baru.
    Route::post('/admin/challenges', [AdminChallengeController::class, 'store'])
        ->name('admin.challenges.store');

    // PBI-10: Menampilkan form edit challenge.
    Route::get('/admin/challenges/{challenge}/edit', [AdminChallengeController::class, 'edit'])
        ->name('admin.challenges.edit');

    // PBI-10: Menyimpan perubahan challenge.
    Route::put('/admin/challenges/{challenge}', [AdminChallengeController::class, 'update'])
        ->name('admin.challenges.update');

    // PBI-11: Menonaktifkan challenge.
    Route::post('/admin/challenges/{challenge}/deactivate', [AdminChallengeController::class, 'deactivate'])
        ->name('admin.challenges.deactivate');

    // PBI-11: Mengaktifkan kembali challenge.
    Route::post('/admin/challenges/{challenge}/activate', [AdminChallengeController::class, 'activate'])
        ->name('admin.challenges.activate');

    // PBI-45: Mengelola tanggal freeze streak oleh admin.
    Route::get('/admin/streak-freezes', [StreakFreezeController::class, 'index'])
        ->name('admin.streak-freezes.index');

    Route::post('/admin/streak-freezes', [StreakFreezeController::class, 'store'])
        ->name('admin.streak-freezes.store');

    Route::patch('/admin/streak-freezes/{streakFreeze}/resolve', [StreakFreezeController::class, 'resolve'])
        ->name('admin.streak-freezes.resolve');
});

// PBI-44: Mengunduh laporan rekap dashboard admin dalam format PDF per periode.
Route::middleware(['auth', 'active', 'role:admin'])
    ->get('/admin/dashboard/report-pdf', [DashboardController::class, 'downloadReportPdf'])
    ->name('admin.dashboard.report-pdf');

// PBI-39 dan PBI-40: Pengelolaan akun pengguna oleh admin.
Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin/users')
    ->name('admin.users.')
    ->group(function () {

        // PBI-39: Menampilkan daftar akun beserta fitur pencarian.
        Route::get('/', [AdminUserController::class, 'index'])
            ->name('index');

        // PBI-40: Menonaktifkan akun pengguna.
        Route::patch('/{user}/deactivate', [AdminUserController::class, 'deactivate'])
            ->name('deactivate');

        // PBI-40: Mengaktifkan kembali akun pengguna.
        Route::patch('/{user}/activate', [AdminUserController::class, 'activate'])
            ->name('activate');
    });