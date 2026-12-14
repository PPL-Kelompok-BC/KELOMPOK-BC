<?php

namespace Tests\Browser\Fitur\Jonathan;

use Tests\Browser\Fitur\FiturTestCase;

use App\Models\Claim;
use Laravel\Dusk\Browser;

/** Jonathan – PBI-19 (SCRUM-31): poin bertambah otomatis saat klaim diterima. */
class Jonathan_PBI19_PoinOtomatisTest extends FiturTestCase
{
    public function test_poin_bertambah_otomatis_dan_peringkat_naik_setelah_klaim_disetujui(): void
    {
        // Proposal UC-06 + PBI-19: klaim challenge 10 poin yang lolos verifikasi langsung diterima,
        // dan total poin naik dari 20 menjadi 30 dalam satu transaksi.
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
            $this->jeda($browser, 1500);

            // 3) Poin dan peringkat baru terlihat di dashboard dan leaderboard (PBI-20).
            $browser->visit('/dashboard')->waitForText('#1')->assertSee('30');
            $this->jeda($browser, 1200);

            $browser->visit('/leaderboard')->waitForText('POSISI KAMU')->assertSee('Kamu memimpin papan peringkat');
            $this->jeda($browser, 1500);
        });

        $this->assertSame(30, $user->fresh()->total_points);
        $this->assertSame('approved', Claim::where('user_id', $user->id)->sole()->status);
    }
}
