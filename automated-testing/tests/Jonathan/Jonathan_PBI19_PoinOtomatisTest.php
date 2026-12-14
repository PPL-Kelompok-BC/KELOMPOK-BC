<?php

namespace Tests\Browser\Fitur\Jonathan;

use Tests\Browser\Fitur\FiturTestCase;

use App\Models\Claim;
use Laravel\Dusk\Browser;

/** Jonathan – PBI-19 (SCRUM-31): poin bertambah otomatis saat klaim diterima. */
class Jonathan_PBI19_PoinOtomatisTest extends FiturTestCase
{
    /**
     * TC-19-01: mahasiswa 20 poin mengirim bukti valid untuk challenge 10 poin → klaim diterima, total 30.
     * TC-19-02: halaman Hasil Klaim menampilkan poin klaim, total poin, peringkat, dan total estimasi emisi.
     * (TC-19-03 s.d. TC-19-05 diuji di PHPUnit karena butuh memaksa kegagalan di server.)
     */
    public function test_tc19_01_tc19_02_poin_bertambah_dan_hasil_klaim_menampilkan_poin_peringkat_emisi(): void
    {
        $user = $this->mahasiswa(['total_points' => 20]);
        $this->mahasiswa(['total_points' => 25]);
        $challenge = $this->challenge(null, ['title' => 'Pisahkan Sampah', 'points' => 10]);

        $this->browse(function (Browser $browser) use ($user, $challenge) {
            // 1) Sebelum klaim: 20 poin, peringkat #2.
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->waitForText('#2')->assertSee('20');
            $this->jeda($browser, 1200);

            // 2) Mahasiswa mengirim bukti; klaim langsung diterima dan halaman Hasil Klaim tampil.
            $browser->visit('/challenges/'.$challenge->id.'/claims')
                ->attach('photo', $this->fotoPng(11));
            $this->jeda($browser, 800);
            $browser->press('Kirim bukti')
                ->waitFor('@claim-result')
                ->assertSee('Diterima')
                ->assertSeeIn('@claim-status-message', 'Klaim diterima. +10 poin ditambahkan.')
                ->assertSeeIn('@claim-result-total', '30');

            // TC-19-02: kartu Hasil Klaim lengkap (poin klaim, peringkat, total emisi).
            $browser->assertSeeIn('@claim-result', '+10')
                ->assertSeeIn('@claim-result', 'Peringkat')
                ->assertSeeIn('@claim-result', '#1')
                ->assertSeeIn('@claim-result', 'Total estimasi emisi');
            $this->jeda($browser, 1500);

            // 3) Poin dan peringkat baru terlihat di dashboard dan leaderboard (PBI-20).
            $browser->visit('/dashboard')->waitForText('#1')->assertSee('30');
            $this->jeda($browser, 1200);

            $browser->visit('/leaderboard')->waitForText('POSISI KAMU')->assertSee('Kamu memimpin papan peringkat');
            $this->jeda($browser, 1500);
        });

        $this->assertSame(30, $user->fresh()->total_points);
        $klaim = Claim::where('user_id', $user->id)->sole();
        $this->assertSame('approved', $klaim->status);
        $this->assertSame(10, (int) $klaim->points_awarded);
    }
}
