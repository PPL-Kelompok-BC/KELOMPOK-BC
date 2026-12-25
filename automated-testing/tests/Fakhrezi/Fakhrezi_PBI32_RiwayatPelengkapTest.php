<?php

namespace Tests\Browser\Fitur\Fakhrezi;

use App\Models\Claim;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Fakhrezi – PBI-32 s.d. PBI-34: riwayat aktivitas (Jira SCRUM-41).
 * Tes browser untuk TC-32-07 dan TC-32-08, melengkapi TC-32-01 s.d. TC-32-06
 * (Fakhrezi_PBI32_RiwayatTest), sehingga ke-8 test case PBI ini punya tes browser.
 */
class Fakhrezi_PBI32_RiwayatPelengkapTest extends FiturTestCase
{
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

    public function test_pbi32_tc07_parameter_url_tidak_membuka_riwayat_akun_lain(): void
    {
        $a = $this->mahasiswa(['total_points' => 30]);
        $b = $this->mahasiswa(['total_points' => 5]);
        $this->klaim($a, 'Berjalan Kaki ke Kampus', 3, 20, 500);
        $klaimB = $this->klaim($b, 'Pilah Sampah Milik B', 1, 5, 100);

        $this->browse(function (Browser $browser) use ($a, $klaimB, $b) {
            $this->masuk($browser, $a);
            $browser->waitForLocation('/dashboard')->visit('/claims?user_id='.$b->id)->waitForText('Klaim saya')
                ->assertSee('Berjalan Kaki ke Kampus')
                ->assertDontSee('Pilah Sampah Milik B');
            $this->jeda($browser, 1500);

            // Detail klaim milik B ditolak (aplikasi memakai 404 agar klaim orang lain tidak terungkap).
            $browser->visit('/claims/'.$klaimB->id)->waitForText('404')
                ->assertDontSee('Pilah Sampah Milik B');
            $this->jeda($browser, 1500);
        });
    }

    public function test_pbi32_tc08_total_tidak_menghitung_klaim_dibatalkan(): void
    {
        $a = $this->mahasiswa(['total_points' => 30]);
        $this->klaim($a, 'Berjalan Kaki ke Kampus', 3, 20, 500);
        $this->klaim($a, 'Bawa Tumbler', 2, 10, 200);
        $this->klaim($a, 'Hemat Listrik', 1, 15, 100, Claim::STATUS_REJECTED, 'Foto tidak sesuai kriteria');

        $this->browse(function (Browser $browser) use ($a) {
            $this->masuk($browser, $a);
            $browser->waitForLocation('/dashboard')->visit('/claims')->waitForText('Klaim saya')
                ->assertSeeIn('@history-points', '30')
                ->assertSeeIn('@history-co2e', '700 g');
            $this->jeda($browser, 1500);
        });
    }
}
