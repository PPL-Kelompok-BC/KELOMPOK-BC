<?php

namespace Tests\Browser\Fitur\Fakhrezi;

use App\Models\Claim;
use App\Models\Streak;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Fakhrezi – PBI-32 s.d. PBI-34: riwayat aktivitas (Jira SCRUM-41).
 * Tes browser untuk TC-32-01 s.d. TC-32-06. TC-32-07 dan TC-32-08 ada di Fakhrezi_PBI32_RiwayatPelengkapTest.
 */
class Fakhrezi_PBI32_RiwayatTest extends FiturTestCase
{
    private const ALASAN = 'Foto tidak sesuai kriteria';

    private function klaim(User $user, string $judul, int $hariLalu, int $poin, int $gram,
        string $status = Claim::STATUS_APPROVED, ?string $alasan = null): Claim
    {
        $challenge = $this->challenge(null, ['title' => $judul, 'points' => $poin, 'estimated_co2e_gram' => $gram]);

        return Claim::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'claim_date' => today()->subDays($hariLalu)->toDateString(),
            'status' => $status,
            'points_awarded' => $poin,
            'co2e_awarded_gram' => $gram,
            'cancel_reason' => $alasan,
        ]);
    }

    /**
     * Data uji sesuai Jira: dua klaim Diterima dan satu Dibatalkan, total poin 30,
     * emisi 700 gram, streak 2.
     *
     * @return array{0: User, 1: array<int, Claim>}
     */
    private function akunA(): array
    {
        $a = $this->mahasiswa(['total_points' => 30]);
        Streak::updateOrCreate(['user_id' => $a->id], [
            'current_streak' => 2, 'longest_streak' => 2, 'last_active_date' => today(),
        ]);

        return [$a, [
            1 => $this->klaim($a, 'Berjalan Kaki ke Kampus', 3, 20, 500),
            2 => $this->klaim($a, 'Bawa Tumbler', 2, 10, 200),
            3 => $this->klaim($a, 'Hemat Listrik', 1, 15, 100, Claim::STATUS_REJECTED, self::ALASAN),
        ]];
    }

    private function bukaRiwayat(Browser $browser, User $user): Browser
    {
        $this->masuk($browser, $user);
        $browser->waitForLocation('/dashboard')->visit('/claims')->waitForText('Klaim saya');
        $this->jeda($browser);

        return $browser;
    }

    public function test_pbi32_tc01_daftar_klaim_terbaru_di_atas(): void
    {
        [$a, $klaim] = $this->akunA();

        $this->browse(function (Browser $browser) use ($a, $klaim) {
            $this->bukaRiwayat($browser, $a);

            $judul = $browser->script("return [...document.querySelectorAll('li[data-claim]')].map(li => li.innerText.split('\\n')[0]);")[0];
            $this->assertSame(['Hemat Listrik', 'Bawa Tumbler', 'Berjalan Kaki ke Kampus'], $judul);

            $browser->assertSeeIn('@history-claim-'.$klaim[1]->id, $klaim[1]->claim_date->translatedFormat('d M Y'))
                ->assertSeeIn('@history-claim-'.$klaim[1]->id, '20 poin')
                ->assertSeeIn('@history-claim-'.$klaim[1]->id, '500 g CO₂e')
                ->assertSeeIn('@history-claim-'.$klaim[1]->id, 'Diterima');
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi32-riwayat');
        });
    }

    public function test_pbi32_tc02_klaim_dibatalkan_menampilkan_alasan(): void
    {
        [$a, $klaim] = $this->akunA();

        $this->browse(function (Browser $browser) use ($a, $klaim) {
            $this->bukaRiwayat($browser, $a)
                ->assertSeeIn('@history-claim-'.$klaim[3]->id, 'Dibatalkan')
                ->assertSeeIn('@history-claim-'.$klaim[3]->id, self::ALASAN);
            $this->jeda($browser, 1500);
        });
    }

    /** Poin, streak, dan total emisi di riwayat harus sama dengan yang tampil di dashboard. */
    public function test_pbi32_tc03_ringkasan_sama_dengan_dashboard(): void
    {
        [$a] = $this->akunA();

        $this->browse(function (Browser $browser) use ($a) {
            $this->bukaRiwayat($browser, $a)
                ->assertSeeIn('@history-points', '30')
                ->assertSeeIn('@history-streak', '2 hari')
                ->assertSeeIn('@history-co2e', '700 g');
            $this->jeda($browser, 1500);

            $browser->visit('/dashboard')->waitFor('@dashboard-streak', 10)
                ->assertSeeIn('section[aria-label="Ringkasan"]', '30')
                ->assertSeeIn('section[aria-label="Ringkasan"]', '700 g')
                ->assertSeeIn('@dashboard-streak', '2 hari');
            $this->jeda($browser, 1500);
        });
    }

    public function test_pbi32_tc04_tamu_diarahkan_ke_login(): void
    {
        $this->akunA();

        $this->browse(function (Browser $browser) {
            $browser->visit('/claims')->waitForLocation('/login')
                ->assertDontSee('Berjalan Kaki ke Kampus');
            $this->jeda($browser);
        });
    }

    public function test_pbi32_tc05_tanpa_klaim_menampilkan_pesan_dan_total_nol(): void
    {
        $c = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($c) {
            $this->bukaRiwayat($browser, $c)
                ->assertSeeIn('@history-empty', 'Belum ada aktivitas')
                ->assertSeeIn('@history-points', '0')
                ->assertSeeIn('@history-co2e', '0 g');
            $this->jeda($browser, 1500);
        });
    }

    public function test_pbi32_tc06_klaim_diterima_tidak_menampilkan_alasan(): void
    {
        [$a, $klaim] = $this->akunA();

        $this->browse(function (Browser $browser) use ($a, $klaim) {
            $this->bukaRiwayat($browser, $a)
                ->assertDontSeeIn('@history-claim-'.$klaim[1]->id, 'Alasan')
                ->assertDontSeeIn('@history-claim-'.$klaim[2]->id, 'Alasan');
            $this->jeda($browser, 1500);
        });
    }
}
