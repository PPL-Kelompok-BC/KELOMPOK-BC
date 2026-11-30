<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Claim;
use App\Models\User;
use App\Services\LeaderboardService;
use App\Services\StreakService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Jumlah challenge belum dikerjakan yang ditampilkan di dashboard. */
    public const TODO_LIMIT = 6;

    /**
     * Dashboard mahasiswa.
     * PBI-29: poin, streak, peringkat, total estimasi emisi.
     * PBI-30: challenge yang belum dikerjakan hari ini.
     * PBI-31: peringatan streak hampir terputus mulai pukul 18.00 WIB.
     */
    public function index(Request $request, LeaderboardService $leaderboard, StreakService $streaks): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $pending = Claim::query()
            ->where('user_id', $user->id)
            ->where('status', Claim::STATUS_PENDING)
            ->count();

        // Challenge aktif yang belum punya klaim (status apa pun) hari ini. Aturannya sama dengan
        // ClaimController: satu klaim per challenge per hari, jadi yang sudah diklaim tidak ditawarkan lagi.
        $today = today()->toDateString();
        $todoQuery = Challenge::active()->whereDoesntHave(
            'claims',
            fn ($claims) => $claims->where('user_id', $user->id)->whereDate('claim_date', $today)
        );

        return view('dashboard', [
            'user' => $user,
            'greeting' => $this->greeting(),
            'points' => (int) $user->total_points,
            'streak' => $streaks->currentStreak($user),
            'streakAtRisk' => $streaks->isAtRisk($user),
            'rank' => $leaderboard->rankOf($user),
            'participants' => $leaderboard->participantCount(),
            'co2e' => $this->formatCo2e($user->totalCo2eGram()),
            'pending' => $pending,
            'recentClaims' => Claim::with('challenge')->where('user_id', $user->id)->latest()->limit(4)->get(),
            'activeCount' => Challenge::active()->count(),
            'todoCount' => (clone $todoQuery)->count(),
            'todo' => $todoQuery->with('category')->orderByDesc('points')->orderBy('title')->limit(self::TODO_LIMIT)->get(),
        ]);
    }

    /** Dashboard admin: ringkasan angka utama. */
    public function admin(): View
    {
        return view('admin.dashboard', [
            'students' => User::where('role', User::ROLE_MAHASISWA)->where('is_active', true)->count(),
            'challenges' => Challenge::active()->count(),
            'pending' => Claim::where('status', Claim::STATUS_PENDING)->count(),
            'approved' => Claim::where('status', Claim::STATUS_APPROVED)->count(),
        ]);
    }

    /** Gram CO2e ditampilkan dalam kg bila sudah 1.000 g atau lebih (koma desimal). */
    private function formatCo2e(int $gram): array
    {
        if ($gram >= 1000) {
            return ['value' => rtrim(rtrim(number_format($gram / 1000, 1, ',', '.'), '0'), ',') ?: '0', 'unit' => 'kg'];
        }

        return ['value' => number_format($gram, 0, ',', '.'), 'unit' => 'g'];
    }

    private function greeting(): string
    {
        return match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }
}
