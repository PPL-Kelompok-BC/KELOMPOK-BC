<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LeaderboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * PBI-39: Menampilkan daftar akun pengguna
     * dan menyediakan pencarian berdasarkan username atau email.
     */
    public function index(Request $request): View
    {
        $keyword = $request->input('q');

        $users = User::query()
            ->select([
                'id',
                'name',
                'username',
                'email',
                'role',
                'is_active',
                'total_points',
            ])
            ->when($keyword, function ($query, $keyword) {
                $query->where(function ($search) use ($keyword) {
                    $search->where('username', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'keyword'));
    }

    /**
     * PBI-40: Menonaktifkan akun pengguna.
     */
    public function deactivate(
        User $user,
        LeaderboardService $leaderboardService
    ): RedirectResponse {
        // Admin tidak boleh menonaktifkan akunnya sendiri.
        if ($user->id === Auth::id()) {
            return back()->with(
                'error',
                'Anda tidak dapat menonaktifkan akun sendiri.'
            );
        }

        $user->deactivate();

        // Memperbarui data leaderboard.
        $leaderboardService->refresh();

        return back()->with(
            'success',
            'Akun pengguna berhasil dinonaktifkan.'
        );
    }

    /**
     * PBI-40: Mengaktifkan kembali akun pengguna.
     */
    public function activate(
        User $user,
        LeaderboardService $leaderboardService
    ): RedirectResponse {
        $user->activate();

        // Memperbarui data leaderboard.
        $leaderboardService->refresh();

        return back()->with(
            'success',
            'Akun pengguna berhasil diaktifkan kembali.'
        );
    }
}
