<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Streak mahasiswa.
 *
 * Bagian baca untuk dashboard (PBI-29 dan PBI-31): streak saat ini dan peringatan
 * "streak hampir terputus". Logika pembaruan streak (update, resetMissed, hitung ulang)
 * ditambahkan Jonathan di PBI-26 s.d. PBI-28 pada kelas yang sama.
 */
class StreakService
{
    /** Zona waktu patokan streak (WIB), sesuai aturan subbab 2.2.4 proposal. */
    public const TIMEZONE = 'Asia/Jakarta';

    /** Peringatan mulai tampil pukul 18.00 WIB. */
    public const WARNING_HOUR = 18;

    /** Streak berjalan milik pengguna; 0 bila belum punya catatan streak. */
    public function currentStreak(User $user): int
    {
        return (int) DB::table('streaks')->where('user_id', $user->getKey())->value('current_streak');
    }

    /**
     * Apakah streak pengguna hampir terputus: sudah pukul 18.00 WIB atau lebih, streak minimal 1,
     * dan belum ada klaim DITERIMA hari ini (klaim yang masih menunggu belum dihitung).
     */
    public function isAtRisk(User $user, ?CarbonInterface $now = null): bool
    {
        $now = ($now ?? now())->copy()->setTimezone(self::TIMEZONE);

        if ($now->hour < self::WARNING_HOUR) {
            return false;
        }

        if ($this->currentStreak($user) < 1) {
            return false;
        }

        return ! Claim::query()
            ->where('user_id', $user->getKey())
            ->where('status', Claim::STATUS_APPROVED)
            ->whereDate('claim_date', $now->toDateString())
            ->exists();
    }
}
