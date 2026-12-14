<?php

namespace Tests\Browser\Fitur\Jonathan;

use Tests\Browser\Fitur\FiturTestCase;

use App\Models\Challenge;
use App\Models\Claim;
use App\Models\Streak;
use App\Models\StreakFreeze;
use App\Models\User;
use App\Services\ClaimService;
use Laravel\Dusk\Browser;

/**
 * Jonathan – PBI-28 (SCRUM-37): streak dihitung ulang saat klaim dibatalkan admin.
 * Nama tes test_tc28_XX_ = nomor test case di kartu Jira. TC-28-04 (longest terkoreksi) dan
 * TC-28-05 (gagal di tengah proses) diuji di PHPUnit StreakRecalculateTest.
 *
 * Tombol "Batalkan klaim" di halaman admin adalah bagian PBI-38 (Alexander) dan belum ada,
 * jadi pembatalan dipanggil langsung lewat ClaimService::cancel() — fungsi yang nanti dipakai
 * tombol itu. Hasilnya diperiksa dari sisi mahasiswa di browser (dashboard).
 */
class Jonathan_PBI28_HitungUlangStreakTest extends FiturTestCase
{
    /** Klaim yang sudah diterima, $hariLalu hari sebelum hari ini (0 = hari ini), dibuat langsung di basis data. */
    private function klaimDiterima(User $user, int $hariLalu, string $judul): Claim
    {
        $challenge = $this->challenge(null, ['title' => $judul, 'points' => 10]);
        $tanggal = today()->subDays($hariLalu)->toDateString();

        return Claim::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'bukti/'.$challenge->id.'.jpg',
            'photo_hash' => hash('sha256', 'foto-'.$challenge->id),
            'needs_review' => false,
            'claim_date' => $tanggal,
            'status' => Claim::STATUS_APPROVED,
            'points_awarded' => 10,
            'co2e_awarded_gram' => 100,
        ]);
    }

    private function streak(User $user, int $current, int $longest, int $terakhirHariLalu): void
    {
        Streak::updateOrCreate(['user_id' => $user->id], [
            'current_streak' => $current,
            'longest_streak' => $longest,
            'last_active_date' => today()->subDays($terakhirHariLalu)->toDateString(),
        ]);
    }

    private function batalkan(Claim $claim): void
    {
        // Pakai akun admin yang sudah ada di tes ini; buat baru bila belum ada.
        $admin = User::where('role', User::ROLE_ADMIN)->first() ?? $this->admin();
        app(ClaimService::class)->cancel($claim, 'Foto tidak sesuai kriteria', $admin);
    }

    /**
     * TC-28-01: klaim Senin dan Selasa (streak 2). Hari ini Rabu, admin membatalkan klaim Selasa
     * → streak 0, terpanjang 1, tanggal terakhir aktif Senin.
     */
    public function test_tc28_01_batalkan_satu_satunya_klaim_kemarin_streak_putus(): void
    {
        $user = $this->mahasiswa(['total_points' => 20]);
        $this->klaimDiterima($user, 2, 'Matikan Lampu');            // "Senin"
        $selasa = $this->klaimDiterima($user, 1, 'Bawa Tumbler');   // "Selasa" (kemarin)
        $this->streak($user, 2, 2, 1);

        $this->browse(function (Browser $browser) use ($user, $selasa) {
            // 1) Sebelum pembatalan: streak 2 hari.
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '2 hari');
            $this->jeda($browser, 1200);

            // 2) Admin membatalkan klaim kemarin, lalu mahasiswa memuat ulang dashboard.
            $this->batalkan($selasa);
            $browser->refresh()
                ->waitForTextIn('@dashboard-streak', '0 hari')
                ->waitForTextIn('@dashboard-streak', 'Terpanjang 1 hari');
            $this->jeda($browser, 1500);
        });

        $streak = Streak::where('user_id', $user->id)->sole();
        $this->assertSame([0, 1, today()->subDays(2)->toDateString()], [$streak->current_streak, $streak->longest_streak, $streak->last_active_date->toDateString()]);
        $this->assertSame(Claim::STATUS_REJECTED, $selasa->fresh()->status);
        $this->assertSame(10, $user->fresh()->total_points);
    }

    /**
     * TC-28-02: dua klaim diterima hari ini (streak 3). Admin membatalkan salah satunya
     * → streak tetap 3 karena hari ini masih ada klaim yang diterima; terpanjang tidak berubah.
     */
    public function test_tc28_02_batalkan_satu_dari_dua_klaim_di_hari_yang_sama_streak_tetap(): void
    {
        $user = $this->mahasiswa(['total_points' => 20]);
        $this->klaimDiterima($user, 2, 'Matikan Lampu');
        $this->klaimDiterima($user, 1, 'Bawa Tas Belanja');
        $this->streak($user, 2, 2, 1);
        $pertama = $this->challenge(null, ['title' => 'Pisahkan Sampah', 'points' => 10]);
        $kedua = $this->challenge(null, ['title' => 'Bawa Tumbler', 'points' => 10]);

        $this->browse(function (Browser $browser) use ($user, $pertama, $kedua) {
            // 1) Mahasiswa mengirim dua klaim hari ini lewat halaman klaim: streak 2 → 3, lalu tetap 3.
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '2 hari');

            foreach ([[$pertama, 41], [$kedua, 42]] as [$challenge, $warna]) {
                $browser->visit('/challenges/'.$challenge->id.'/claims')->attach('photo', $this->fotoPng($warna));
                $this->jeda($browser, 800);
                $browser->press('Kirim bukti')->waitFor('@claim-result')
                    ->assertSeeIn('@claim-result-streak', '3 hari');
                $this->jeda($browser, 1000);
            }

            // 2) Admin membatalkan salah satu klaim hari ini.
            $this->batalkan(Claim::where('user_id', $user->id)->where('challenge_id', $kedua->id)->sole());

            // 3) Dashboard mahasiswa: streak tetap 3 hari.
            $browser->visit('/dashboard')
                ->waitForTextIn('@dashboard-streak', '3 hari')
                ->waitForTextIn('@dashboard-streak', 'Terpanjang 3 hari');
            $this->jeda($browser, 1500);
        });

        $streak = Streak::where('user_id', $user->id)->sole();
        $this->assertSame([3, 3], [$streak->current_streak, $streak->longest_streak]);
        $this->assertSame(30, $user->fresh()->total_points); // 20 + 10 + 10 - 10
    }

    /**
     * TC-28-03: klaim Selasa, Kamis, dan Jumat; Rabu tanggal freeze. Pada Jumat admin membatalkan
     * klaim Jumat → streak 2 (Kamis dan Selasa), Rabu dilewati karena freeze.
     */
    public function test_tc28_03_hitung_ulang_melewati_tanggal_freeze(): void
    {
        $user = $this->mahasiswa(['total_points' => 30]);
        $admin = $this->admin();
        $this->klaimDiterima($user, 3, 'Matikan Lampu');           // "Selasa"
        $this->klaimDiterima($user, 1, 'Bawa Tas Belanja');        // "Kamis" (kemarin)
        $jumat = $this->klaimDiterima($user, 0, 'Pisahkan Sampah'); // "Jumat" (hari ini)
        StreakFreeze::create(['freeze_date' => today()->subDays(2)->toDateString(), 'reason' => 'Server tidak bisa diakses', 'marked_by' => $admin->id]); // "Rabu"
        $this->streak($user, 3, 3, 0);

        $this->browse(function (Browser $browser) use ($user, $jumat) {
            // 1) Sebelum pembatalan: streak 3 hari (Selasa, [Rabu freeze], Kamis, Jumat).
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '3 hari');
            $this->jeda($browser, 1200);

            // 2) Admin membatalkan klaim hari ini; streak dihitung ulang dan melewati Rabu (freeze).
            $this->batalkan($jumat);
            $browser->refresh()->waitForTextIn('@dashboard-streak', '2 hari');
            $this->jeda($browser, 1500);
        });

        $streak = Streak::where('user_id', $user->id)->sole();
        $this->assertSame(2, $streak->current_streak);
        $this->assertSame(today()->subDay()->toDateString(), $streak->last_active_date->toDateString());
    }
}
