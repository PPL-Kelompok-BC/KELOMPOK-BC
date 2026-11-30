<?php

namespace Tests\Browser\Fitur\Najmi;

use App\Models\Claim;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Najmi – dashboard mahasiswa (Sprint 2): PBI-29 ringkasan, PBI-30 challenge belum dikerjakan.
 * PBI-31 (peringatan streak pukul 18.00 WIB) bergantung pada jam server, jadi diuji dengan jam
 * tiruan di tests/Feature/DashboardTest.php, bukan di browser.
 */
class Najmi_PBI29_PBI31_DashboardTest extends FiturTestCase
{
    public function test_pbi29_dashboard_menampilkan_poin_streak_peringkat_dan_estimasi_emisi(): void
    {
        $user = $this->mahasiswa(['total_points' => 120]);
        $challenge = $this->challenge(null, ['estimated_co2e_gram' => 500]);
        Claim::create([
            'user_id' => $user->id, 'challenge_id' => $challenge->id, 'proof_path' => 'x.jpg',
            'claim_date' => today()->subDay()->toDateString(), 'status' => Claim::STATUS_APPROVED,
            'points_awarded' => 20, 'co2e_awarded_gram' => 500, 'needs_review' => false,
        ]);
        DB::table('streaks')->insert([
            'user_id' => $user->id, 'current_streak' => 3, 'longest_streak' => 3,
            'last_active_date' => today()->subDay()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')
                ->waitForText('TOTAL POIN')
                ->assertSee('120')
                ->assertSee('STREAK')->assertSee('3 hari')
                ->assertSee('PERINGKAT')->assertSee('#1')
                ->assertSee('ESTIMASI CO₂E')->assertSee('500 g');
            $this->jeda($browser, 1200);
        });
    }

    public function test_pbi30_challenge_yang_sudah_diklaim_hari_ini_hilang_dan_muncul_pesan_selesai(): void
    {
        $user = $this->mahasiswa();
        $satu = $this->challenge(null, ['title' => 'Naik Angkot ke Kampus']);
        $dua = $this->challenge(null, ['title' => 'Matikan Lampu Kamar']);

        $this->browse(function (Browser $browser) use ($user, $satu, $dua) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')
                ->assertSeeIn('[data-todo-challenge]', 'Naik Angkot ke Kampus');
            $this->jeda($browser, 800);

            foreach ([$satu, $dua] as $challenge) {
                Claim::create([
                    'user_id' => $user->id, 'challenge_id' => $challenge->id, 'proof_path' => 'x.jpg',
                    'claim_date' => today()->toDateString(), 'status' => Claim::STATUS_PENDING, 'needs_review' => true,
                ]);
            }

            $browser->refresh()->waitFor('[data-todo-selesai]')
                ->assertSee('Challenge hari ini selesai')
                ->assertMissing('[data-todo-challenge]');
            $this->jeda($browser, 1200);
        });
    }
}
