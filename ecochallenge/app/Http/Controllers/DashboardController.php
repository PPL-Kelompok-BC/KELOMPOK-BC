<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Challenge;
use App\Models\Claim;
use App\Models\User;
use App\Services\LeaderboardService;
use App\Services\StreakService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Jumlah challenge belum dikerjakan yang ditampilkan di dashboard. */
    public const TODO_LIMIT = 6;

    /** Format tampilan tanggal periode pada laporan admin. */
    private const PERIOD_DATE_FORMAT = 'd M Y';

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

        $today = today()->toDateString();
        $todoQuery = Challenge::active()->whereDoesntHave(
            'claims',
            fn ($claims) => $claims->where('user_id', $user->id)->whereDate('claim_date', $today)
        );

        return view('dashboard', [
            'user' => $user,
            'greeting' => $this->greeting(),
            'points' => (int) $user->total_points,
            'streak' => $streaks->summaryFor($user),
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

    /**
     * Dashboard admin & laporan (PBI-42, PBI-43, PBI-44 / SCRUM-51).
     */
    public function admin(Request $request): View
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
        ]);

        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        return view('admin.dashboard', $this->buildAdminReportData($startDate, $endDate));
    }

    /**
     * Mengunduh laporan rekapitulasi dashboard admin dalam format PDF per periode (PBI-44).
     */
    public function downloadReportPdf(Request $request): Response
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
        ]);

        $startDate = $validated['start_date'] ?? null;
        $endDate = $validated['end_date'] ?? null;

        $reportData = array_merge($this->buildAdminReportData($startDate, $endDate), [
            'printedBy' => $request->user()->name,
            'printedAt' => now('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB',
        ]);

        $periodSlug = match (true) {
            $startDate !== null && $endDate !== null => "{$startDate}-sd-{$endDate}",
            $startDate !== null => "mulai-{$startDate}",
            $endDate !== null => "sampai-{$endDate}",
            default => 'semua-periode',
        };

        $pdf = Pdf::loadView('admin.reports.dashboard-pdf', $reportData)
            ->setPaper('a4', 'portrait');

        return $pdf->download("laporan-rekap-ecochallenge-{$periodSlug}.pdf");
    }

    /**
     * Menyusun ringkasan statistik dan rekap per kategori untuk dashboard maupun PDF.
     */
    private function buildAdminReportData(?string $startDate, ?string $endDate): array
    {
        $approvedStatsByCategory = Claim::query()
            ->join('challenges', 'claims.challenge_id', '=', 'challenges.id')
            ->where('claims.status', Claim::STATUS_APPROVED)
            ->when($startDate, fn ($query) => $query->whereDate('claims.claim_date', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('claims.claim_date', '<=', $endDate))
            ->selectRaw('challenges.category_id as category_id, COUNT(claims.id) as approved_count, COALESCE(SUM(claims.co2e_awarded_gram), 0) as total_co2e_gram')
            ->groupBy('challenges.category_id')
            ->get()
            ->keyBy('category_id');

        /** @var Collection<int, Category> $categories */
        $categories = Category::query()
            ->withCount(['challenges as active_challenges_count' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $categoryRecaps = $categories->map(function (Category $category) use ($approvedStatsByCategory) {
            $stat = $approvedStatsByCategory->get($category->id);
            $approvedCount = (int) ($stat->approved_count ?? 0);
            $co2eGram = (int) ($stat->total_co2e_gram ?? 0);

            return [
                'id' => $category->id,
                'name' => $category->name,
                'active_challenges_count' => (int) $category->active_challenges_count,
                'approved_claims_count' => $approvedCount,
                'co2e_gram' => $co2eGram,
                'co2e' => $this->formatCo2e($co2eGram),
            ];
        });

        $periodApprovedCount = (int) $categoryRecaps->sum('approved_claims_count');
        $periodCo2eGram = (int) $categoryRecaps->sum('co2e_gram');

        return [
            'students' => User::where('role', User::ROLE_MAHASISWA)->where('is_active', true)->count(),
            'totalUsers' => User::where('role', User::ROLE_MAHASISWA)->count(),
            'challenges' => Challenge::active()->count(),
            'totalChallenges' => Challenge::count(),
            'pending' => Claim::where('status', Claim::STATUS_PENDING)->count(),
            'approved' => Claim::where('status', Claim::STATUS_APPROVED)->count(),
            'totalClaims' => Claim::count(),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'periodLabel' => $this->formatPeriodLabel($startDate, $endDate),
            'categoryRecaps' => $categoryRecaps,
            'periodApprovedCount' => $periodApprovedCount,
            'periodCo2eGram' => $periodCo2eGram,
            'periodCo2e' => $this->formatCo2e($periodCo2eGram),
        ];
    }

    private function formatPeriodLabel(?string $startDate, ?string $endDate): string
    {
        if ($startDate && $endDate) {
            return Carbon::parse($startDate)->translatedFormat(self::PERIOD_DATE_FORMAT)
                . ' s.d. '
                . Carbon::parse($endDate)->translatedFormat(self::PERIOD_DATE_FORMAT);
        }

        if ($startDate) {
            return 'Mulai ' . Carbon::parse($startDate)->translatedFormat(self::PERIOD_DATE_FORMAT);
        }

        if ($endDate) {
            return 'Sampai ' . Carbon::parse($endDate)->translatedFormat(self::PERIOD_DATE_FORMAT);
        }

        return 'Semua Periode';
    }

    /** Gram CO2e ditampilkan dalam kg bila sudah 1.000 g atau lebih (koma desimal). */
    private function formatCo2e(int $gram): array
    {
        if ($gram >= 1000) {
            $value = rtrim(rtrim(number_format($gram / 1000, 1, ',', '.'), '0'), ',') ?: '0';

            return ['value' => $value, 'unit' => 'kg'];
        }

        $value = number_format($gram, 0, ',', '.');

        return ['value' => $value, 'unit' => 'g'];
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