<?php

namespace Tests\Browser\Fitur\Jonathan;

use Tests\Browser\Fitur\FiturTestCase;

use App\Models\Challenge;
use App\Models\Claim;
use App\Models\Streak;
use App\Models\User;
use App\Services\ClaimService;
use Laravel\Dusk\Browser;

/**
 * Jonathan – PBI-28 (SCRUM-37): streak dihitung ulang saat klaim dibatalkan admin.
 *
 * Tombol "Batalkan klaim" di halaman admin adalah bagian PBI-38 (Alexander) dan belum ada,
 * jadi pembatalan dipanggil langsung lewat ClaimService::cancel() — fungsi yang nanti dipakai
 * tombol itu. Hasilnya diperiksa dari sisi mahasiswa di browser (dashboard).
 */
class Jonathan_PBI28_HitungUlangStreakTest extends FiturTestCase
{
    /** Klaim yang sudah diterima pada tanggal tertentu (dibuat langsung di basis data). */
    private function klaimDiterima(User $user, Challenge $challenge, string $tanggal): Claim
    {
        return Claim::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'bukti/'.$tanggal.'.jpg',
            'photo_hash' => hash('sha256', $user->id.$tanggal.$challenge->id),
            'needs_review' => false,
            'claim_date' => $tanggal,
            'status' => Claim::STATUS_APPROVED,
            'points_awarded' => $challenge->points,
            'co2e_awarded_gram' => 100,
        ]);
    }

    private function batalkan(Claim $claim): void
    {
        app(ClaimService::class)->cancel($claim, 'Foto tidak sesuai kriteria', $this->admin());
    }

    /** TC-28-02 versi browser: klaim hari ini dibatalkan → streak kembali ke nilai sebelum klaim itu, poin ikut berkurang. */
    public function test_pbi28_klaim_hari_ini_dibatalkan_streak_dan_poin_kembali(): void
    {
        $user = $this->mahasiswa(['total_points' => 20]);
        $this->klaimDiterima($user, $this->challenge(null, ['title' => 'Matikan Lampu', 'points' => 10]), today()->subDays(2)->toDateString());
        $this->klaimDiterima($user, $this->challenge(null, ['title' => 'Bawa Tas Belanja', 'points' => 10]), today()->subDay()->toDateString());
        Streak::updateOrCreate(['user_id' => $user->id], ['current_streak' => 2, 'longest_streak' => 2, 'last_active_date' => today()->subDay()->toDateString()]);
        $hariIni = $this->challenge(null, ['title' => 'Pisahkan Sampah', 'points' => 10]);

        $this->browse(function (Browser $browser) use ($user, $hariIni) {
            // 1) Mahasiswa klaim hari ini: streak 2 → 3, poin 20 → 30.
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '2 hari');
            $this->jeda($browser, 1000);

            $browser->visit('/challenges/'.$hariIni->id.'/claims')->attach('photo', $this->fotoPng(41));
            $this->jeda($browser, 800);
            $browser->press('Kirim bukti')->waitFor('@claim-result')
                ->assertSeeIn('@claim-result-streak', '3 hari')
                ->assertSeeIn('@claim-result-total', '30');
            $this->jeda($browser, 1500);

            // 2) Admin membatalkan klaim hari ini.
            $this->batalkan(Claim::where('user_id', $user->id)->where('challenge_id', $hariIni->id)->sole());

            // 3) Dashboard mahasiswa: streak kembali 2 hari (dihitung ulang dari klaim yang masih diterima).
            $browser->visit('/dashboard')->waitForTextIn('@dashboard-streak', '2 hari');
            $this->jeda($browser, 1500);
        });

        $streak = Streak::where('user_id', $user->id)->sole();
        $this->assertSame(2, $streak->current_streak);
        $this->assertSame(20, $user->fresh()->total_points);
    }

    /** TC-28-01 versi browser: satu-satunya klaim kemarin dibatalkan → streak putus jadi 0. */
    public function test_pbi28_klaim_kemarin_dibatalkan_streak_putus(): void
    {
        $user = $this->mahasiswa(['total_points' => 20]);
        $this->klaimDiterima($user, $this->challenge(null, ['title' => 'Matikan Lampu', 'points' => 10]), today()->subDays(2)->toDateString());
        $kemarin = $this->klaimDiterima($user, $this->challenge(null, ['title' => 'Bawa Tumbler', 'points' => 10]), today()->subDay()->toDateString());
        Streak::updateOrCreate(['user_id' => $user->id], ['current_streak' => 2, 'longest_streak' => 2, 'last_active_date' => today()->subDay()->toDateString()]);

        $this->browse(function (Browser $browser) use ($user, $kemarin) {
            // 1) Sebelum pembatalan: streak 2 hari.
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '2 hari');
            $this->jeda($browser, 1200);

            // 2) Admin membatalkan klaim kemarin, lalu mahasiswa memuat ulang dashboard.
            $this->batalkan($kemarin);
            $browser->refresh()
                ->waitForTextIn('@dashboard-streak', '0 hari')
                ->waitForTextIn('@dashboard-streak', 'Terpanjang 1 hari');
            $this->jeda($browser, 1500);
        });

        $this->assertSame(0, Streak::where('user_id', $user->id)->sole()->current_streak);
        $this->assertSame(Claim::STATUS_REJECTED, $kemarin->fresh()->status);
    }
}
