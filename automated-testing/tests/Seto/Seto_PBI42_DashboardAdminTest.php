<?php

namespace Tests\Browser\Fitur\Seto;

use App\Models\Claim;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/** Seto - PBI-42: ringkasan statistik Dashboard Admin serta pembatasan hak akses. */
class Seto_PBI42_DashboardAdminTest extends FiturTestCase
{
    /** TC-42-01 Normal: menampilkan ringkasan mahasiswa, challenge, dan klaim di /admin. */
    public function test_tc42_01_admin_melihat_ringkasan_dashboard_admin(): void
    {
        $admin = $this->admin();
        $mhs1 = $this->mahasiswa(['total_points' => 40]);
        $mhs2 = $this->mahasiswa(['total_points' => 20]);

        $energi = $this->kategori('Energi');
        $transportasi = $this->kategori('Transportasi');

        $cEnergi = $this->challenge($energi, [
            'created_by' => $admin->id,
            'title' => 'Matikan Lampu Siang Hari',
            'points' => 20,
            'estimated_co2e_gram' => 600,
        ]);

        $cTransport = $this->challenge($transportasi, [
            'created_by' => $admin->id,
            'title' => 'Jalan Kaki ke Kampus',
            'points' => 30,
            'estimated_co2e_gram' => 1500,
        ]);

        Claim::create([
            'user_id' => $mhs1->id,
            'challenge_id' => $cEnergi->id,
            'proof_path' => 'claims/nov.jpg',
            'claim_date' => '2026-11-15',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 20,
            'co2e_awarded_gram' => 600,
        ]);

        Claim::create([
            'user_id' => $mhs1->id,
            'challenge_id' => $cEnergi->id,
            'proof_path' => 'claims/des1.jpg',
            'claim_date' => '2026-12-05',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 20,
            'co2e_awarded_gram' => 600,
        ]);

        Claim::create([
            'user_id' => $mhs2->id,
            'challenge_id' => $cTransport->id,
            'proof_path' => 'claims/des2.jpg',
            'claim_date' => '2026-12-08',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 30,
            'co2e_awarded_gram' => 1500,
        ]);

        Claim::create([
            'user_id' => $mhs2->id,
            'challenge_id' => $cEnergi->id,
            'proof_path' => 'claims/pending.jpg',
            'claim_date' => '2026-12-09',
            'status' => Claim::STATUS_PENDING,
            'needs_review' => true,
            'points_awarded' => 0,
            'co2e_awarded_gram' => 0,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->waitForText('DASHBOARD ADMIN & LAPORAN', 15)
                ->assertSee('Dari 2 pengguna terdaftar')
                ->assertSee('Dari 2 total challenge')
                ->assertSee('Dari 4 total klaim masuk')
                ->assertSee('Poin & emisi terverifikasi')
                ->assertSee('2,7 kg');
            $this->jeda($browser, 1200);
        });
    }

    /** TC-42-04 Eksepsi: tamu yang belum login diarahkan ke halaman /login. */
    public function test_tc42_04_tamu_diarahkan_ke_login_saat_mengakses_dashboard_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin')
                ->waitForLocation('/login', 15)
                ->assertPathIs('/login')
                ->assertSee('Masuk.');
            $this->jeda($browser, 1000);
        });
    }

    /** TC-42-05 Eksepsi: mahasiswa ditolak 403 Forbidden saat mengakses /admin. */
    public function test_tc42_05_mahasiswa_ditolak_403_di_dashboard_admin(): void
    {
        $mahasiswa = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $this->masuk($browser, $mahasiswa)
                ->waitForLocation('/dashboard', 15);
            $this->jeda($browser, 600);

            $browser->visit('/admin')->assertSee('403');
            $this->jeda($browser, 1000);
        });
    }
}