<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Streak;
use App\Models\StreakFreeze;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Streak harian (PBI-26, SCRUM-35, gabungan PBI-27) sesuai rumus subbab 2.2.4 proposal.
 *
 * - Tanggal aktif: tanggal (WIB) yang punya minimal satu klaim berstatus diterima.
 * - Tanggal freeze: tanggal gangguan sistem di tabel streak_freezes (PBI-45). Tidak menambah
 *   streak, tetapi juga tidak memutusnya.
 * - Alur A (recordActiveDay): dijalankan di dalam transaksi klaim saat klaim diterima.
 * - Alur B (resetMissed): dijalankan Scheduler pukul 00.05 WIB.
 * - Hitung ulang saat klaim dibatalkan adalah PBI-28 (SCRUM-37), belum di sini.
 */
class StreakService
{
        public const TIMEZONE = 'Asia/Jakarta';
    public const WARNING_HOUR = 18;
    /**
     * Alur A, dipanggil DI DALAM transaksi klaim agar klaim, poin, dan streak tersimpan
     * bersama atau tidak sama sekali.
     *
     * SAAT klaim diterima pada tanggal d (L = last_active_date):
     *   JIKA L = d                                        -> streak tidak berubah
     *   JIKA L = d - 1, ATAU semua tanggal L+1..d-1 freeze -> current_streak + 1
     *   JIKA TIDAK                                        -> current_streak = 1
     *   longest_streak = max(longest_streak, current_streak), L = d
     */
    public function recordActiveDay(int $userId, CarbonInterface $date): Streak
    {
        $d = $this->day($date);

        // Kunci baris agar dua klaim bersamaan tidak sama-sama menaikkan streak.
        $streak = Streak::query()->where('user_id', $userId)->lockForUpdate()->first()
            ?? Streak::create(['user_id' => $userId, 'current_streak' => 0, 'longest_streak' => 0]);

        $last = $streak->last_active_date ? $this->day($streak->last_active_date) : null;

        // L = d: klaim kedua di hari yang sama. Tanggal yang lebih lama dari L (mis. klaim lama
        // yang diterima kembali) tidak mengubah streak di sini; hitung ulangnya bagian PBI-28.
        if ($last !== null && $d->lessThanOrEqualTo($last)) {
            return $streak;
        }

        $current = ($last !== null && $this->connected($last, $d))
            ? $streak->current_streak + 1
            : 1;

        $streak->update([
            'current_streak' => $current,
            'longest_streak' => max($streak->longest_streak, $current),
            'last_active_date' => $d->toDateString(),
        ]);

        return $streak;
    }

    /**
     * Alur B, Scheduler pukul 00.05 WIB. Untuk setiap mahasiswa dengan current_streak > 0:
     * bila kemarin bukan tanggal aktif dan bukan tanggal freeze, current_streak menjadi 0.
     *
     * Diperiksa seluruh tanggal setelah L sampai kemarin, bukan hanya kemarin, supaya hasilnya
     * tetap benar walaupun Scheduler sempat tidak berjalan beberapa hari. Menjalankannya dua kali
     * untuk tanggal yang sama tidak mengubah hasil. longest_streak tidak pernah dikurangi.
     *
     * @return int jumlah streak yang diatur ulang
     */
    public function resetMissed(?CarbonInterface $today = null): int
    {
        $today = $this->day($today ?? now());
        $yesterday = $today->subDay();
        $reset = 0;

        Streak::query()
            ->where('current_streak', '>', 0)
            ->where(fn ($q) => $q->whereNull('last_active_date')
                ->orWhereDate('last_active_date', '<', $yesterday->toDateString()))
            ->each(function (Streak $streak) use ($today, &$reset) {
                $last = $streak->last_active_date ? $this->day($streak->last_active_date) : null;

                if ($last === null || ! $this->connected($last, $today)) {
                    $streak->update(['current_streak' => 0]);
                    $reset++;
                }
            });

        return $reset;
    }

    /**
     * Angka streak untuk ditampilkan (Hasil Klaim, dashboard). Bila Scheduler belum sempat
     * berjalan, streak yang sebenarnya sudah terputus tetap ditampilkan 0.
     *
     * @return array{current:int, longest:int}
     */
    public function summaryFor(User $user, ?CarbonInterface $today = null): array
    {
        $streak = $user->streak()->first();

        if ($streak === null) {
            return ['current' => 0, 'longest' => 0];
        }

        $last = $streak->last_active_date ? $this->day($streak->last_active_date) : null;
        $alive = $last !== null && $this->connected($last, $this->day($today ?? now()));

        return [
            'current' => $alive ? $streak->current_streak : 0,
            'longest' => $streak->longest_streak,
        ];
    }

    /**
     * Benar bila tidak ada tanggal di antara $last dan $day, atau semua tanggal $last+1 .. $day-1
     * adalah tanggal freeze. $day sendiri tidak ikut diperiksa.
     */
    public function connected(CarbonImmutable $last, CarbonImmutable $day): bool
    {
        $between = (int) $last->diffInDays($day) - 1;

        if ($between <= 0) {
            return true;
        }

        $frozen = StreakFreeze::query()
            ->whereDate('freeze_date', '>=', $last->addDay()->toDateString())
            ->whereDate('freeze_date', '<=', $day->subDay()->toDateString())
            ->count();

        return $frozen === $between;
    }

    public function isAtRisk(User $user, ?CarbonInterface $now = null): bool
    {
        $now = ($now ?? now())->copy()->setTimezone(self::TIMEZONE);

        if ($now->hour < self::WARNING_HOUR) {
            return false;
        }

        if ($this->summaryFor($user, $now)['current'] < 1) {
            return false;
        }

        return ! Claim::query()
            ->where('user_id', $user->getKey())
            ->where('status', Claim::STATUS_APPROVED)
            ->whereDate('claim_date', $now->toDateString())
            ->exists();
    }
    /** Tanggal kalender di zona waktu aplikasi (Asia/Jakarta), tanpa jam. */
    private function day(CarbonInterface|string $date): CarbonImmutable
    {
        $tz = config('app.timezone');

        if ($date instanceof CarbonInterface) {
            return CarbonImmutable::parse($date->copy()->setTimezone($tz)->toDateString(), $tz);
        }

        return CarbonImmutable::parse($date, $tz)->startOfDay();
    }
}
