<?php

namespace Tests\Browser\Fitur\Jonathan;

use Tests\Browser\Fitur\FiturTestCase;

use App\Models\Streak;
use App\Models\StreakFreeze;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\Browser;

/**
 * Jonathan – PBI-26 (SCRUM-35, gabungan PBI-27): streak harian.
 * Alur A: streak bertambah saat klaim diterima. Alur B: Scheduler mengatur ulang streak yang terputus.
 */
class Jonathan_PBI26_StreakHarianTest extends FiturTestCase
{
    private function streak(User $user, int $current, int $longest, ?string $last): void
    {
        Streak::updateOrCreate(['user_id' => $user->id], [
            'current_streak' => $current,
            'longest_streak' => $longest,
            'last_active_date' => $last,
        ]);
    }

    /** TC-26-01 dan TC-26-02: klaim hari ini setelah klaim kemarin menaikkan streak 3 → 4; klaim kedua tidak menambah. */
    public function test_pbi26_tc01_tc02_streak_bertambah_saat_klaim_diterima_di_hari_baru(): void
    {
        $user = $this->mahasiswa();
        $this->streak($user, 3, 3, today()->subDay()->toDateString());
        $pertama = $this->challenge(null, ['title' => 'Pisahkan Sampah', 'points' => 10]);
        $kedua = $this->challenge(null, ['title' => 'Bawa Tumbler', 'points' => 15]);

        $this->browse(function (Browser $browser) use ($pertama, $kedua, $user) {
            // 1) Sebelum klaim: dashboard menampilkan streak 3 hari.
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '3 hari')
                ->waitForTextIn('@dashboard-streak', 'Terpanjang 3 hari');
            $this->jeda($browser, 1200);

            // 2) Kirim bukti; Hasil Klaim menampilkan streak 4 dan terpanjang 4.
            $browser->visit('/challenges/'.$pertama->id.'/claims')->attach('photo', $this->fotoPng(31));
            $this->jeda($browser, 800);
            $browser->press('Kirim bukti')->waitFor('@claim-result')
                ->assertSeeIn('@claim-result-streak', '4 hari')
                ->assertSeeIn('@claim-result-longest', 'Terpanjang 4 hari');
            $this->jeda($browser, 1500);

            // 3) Klaim kedua di hari yang sama: streak tetap 4.
            $browser->visit('/challenges/'.$kedua->id.'/claims')->attach('photo', $this->fotoPng(32));
            $this->jeda($browser, 800);
            $browser->press('Kirim bukti')->waitFor('@claim-result')
                ->assertSeeIn('@claim-result-streak', '4 hari');
            $this->jeda($browser, 1200);

            // 4) Dashboard ikut menampilkan streak baru.
            $browser->visit('/dashboard')->waitForTextIn('@dashboard-streak', '4 hari');
            $this->jeda($browser, 1500);
        });

        $streak = Streak::where('user_id', $user->id)->sole();
        $this->assertSame([4, 4, today()->toDateString()], [$streak->current_streak, $streak->longest_streak, $streak->last_active_date->toDateString()]);
    }

    /** TC-26-07 dan TC-26-08: Scheduler membuat streak 0 bila kemarin terlewat, kecuali kemarin tanggal freeze. */
    public function test_pbi26_tc07_tc08_scheduler_mengatur_ulang_streak_kecuali_tanggal_freeze(): void
    {
        $putus = $this->mahasiswa();
        $this->streak($putus, 4, 4, today()->subDays(2)->toDateString());

        $aman = $this->mahasiswa();
        $this->streak($aman, 2, 2, today()->subDays(2)->toDateString());
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($putus, $aman, $admin) {
            // Mahasiswa pertama: kemarin tanpa klaim dan bukan freeze -> streak menjadi 0.
            Artisan::call('streak:reset-missed');
            $this->masuk($browser, $putus);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '0 hari')
                ->waitForTextIn('@dashboard-streak', 'Terpanjang 4 hari');
            $this->jeda($browser, 1500);
            $this->keluar($browser);

            // Mahasiswa kedua: kemarin ditandai freeze -> streak tetap 2.
            $this->streak($aman, 2, 2, today()->subDays(2)->toDateString());
            StreakFreeze::create(['freeze_date' => today()->subDay()->toDateString(), 'reason' => 'Server tidak bisa diakses', 'marked_by' => $admin->id]);
            Artisan::call('streak:reset-missed');

            $this->masuk($browser, $aman);
            $browser->waitForLocation('/dashboard')->waitForTextIn('@dashboard-streak', '2 hari');
            $this->jeda($browser, 1500);
        });
    }
}
