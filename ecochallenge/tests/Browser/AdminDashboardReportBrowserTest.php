<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Challenge;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminDashboardReportBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function loginViaForm(Browser $browser, string $email, string $password): Browser
    {
        $browser->logout();
        $browser->driver->manage()->deleteAllCookies();

        return $browser->visit('/login')
            ->waitForText('Masuk.', 15)
            ->pause(1200)
            ->type('email', $email)
            ->pause(1000)
            ->type('password', $password)
            ->pause(1000)
            ->press('Masuk');
    }

    private function setDateInput(Browser $browser, string $inputId, string $isoDate): void
    {
        $browser->script(
            "const el = document.getElementById('{$inputId}');" .
            "el.focus();" .
            "el.value = '{$isoDate}';" .
            "el.dispatchEvent(new Event('input', { bubbles: true }));" .
            "el.dispatchEvent(new Event('change', { bubbles: true }));"
        );
    }

    /** PBI-42, PBI-43, & PBI-44 Normal: Ringkasan statistik, filter periode, dan unduh PDF. */
    public function test_pbi42_43_44_admin_melihat_statistik_filter_rekap_dan_unduh_pdf(): void
    {
        $admin = User::create([
            'name' => 'Admin EcoChallenge',
            'username' => 'admin',
            'email' => 'admin@ecochallenge.test',
            'password' => bcrypt('Admin123!'),
            'role' => 'admin',
            'is_active' => true,
            'total_points' => 0,
        ]);

        $mhs1 = User::create([
            'name' => 'Mahasiswa Aktif 1',
            'username' => 'mhs.aktif1',
            'email' => 'mhs1@ecochallenge.test',
            'password' => bcrypt('Mahasiswa123!'),
            'role' => 'mahasiswa',
            'is_active' => true,
            'total_points' => 40,
        ]);

        $mhs2 = User::create([
            'name' => 'Mahasiswa Aktif 2',
            'username' => 'mhs.aktif2',
            'email' => 'mhs2@ecochallenge.test',
            'password' => bcrypt('Mahasiswa123!'),
            'role' => 'mahasiswa',
            'is_active' => true,
            'total_points' => 20,
        ]);

        $energi = Category::create([
            'name' => 'Energi',
            'description' => 'Penghematan energi listrik',
            'is_active' => true,
        ]);

        $transportasi = Category::create([
            'name' => 'Transportasi',
            'description' => 'Transportasi rendah emisi',
            'is_active' => true,
        ]);

        $cEnergi = Challenge::create([
            'category_id' => $energi->id,
            'created_by' => $admin->id,
            'title' => 'Matikan Lampu Siang Hari',
            'description' => 'Hemat listrik ruangan',
            'difficulty' => 'mudah',
            'points' => 20,
            'is_active' => true,
            'proof_criteria' => 'Foto saklar lampu mati',
            'estimated_co2e_gram' => 600,
            'emission_source' => 'Estimasi PLN',
        ]);

        $cTransport = Challenge::create([
            'category_id' => $transportasi->id,
            'created_by' => $admin->id,
            'title' => 'Jalan Kaki ke Kampus',
            'description' => 'Tanpa kendaraan bermotor',
            'difficulty' => 'mudah',
            'points' => 30,
            'is_active' => true,
            'proof_criteria' => 'Foto rute jalan kaki',
            'estimated_co2e_gram' => 1500,
            'emission_source' => 'Estimasi BBM',
        ]);

        // Klaim bulan November 2026 (di luar filter Desember)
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

        // Klaim bulan Desember 2026 (masuk filter Desember)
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

        // Klaim masih pending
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

        $this->browse(function (Browser $browser) {
            // 1. Login Admin & cek PBI-42 (Ringkasan Statistik)
            $this->loginViaForm($browser, 'admin@ecochallenge.test', 'Admin123!')
                ->waitForLocation('/admin', 15)
                ->waitForText('DASHBOARD ADMIN & LAPORAN', 15)
                ->assertSee('Dari 2 pengguna terdaftar')
                ->assertSee('Dari 2 total challenge')
                ->assertSee('Dari 4 total klaim masuk')
                ->assertSee('Poin & emisi terverifikasi')
                ->assertSee('2,7 kg')
                ->pause(2500);

            // 2. Scroll ke bagian Rekap Kategori & terapkan filter tanggal (PBI-43)
            $browser->scrollIntoView('#judul-rekap-kategori')
                ->pause(1500);

            $this->setDateInput($browser, 'start_date', '2026-12-01');
            $browser->pause(1500);

            $this->setDateInput($browser, 'end_date', '2026-12-10');
            $browser->pause(1500)
                ->press('Terapkan Filter')
                ->waitForText('Reset Periode', 15)
                ->assertSee('600 g')
                ->assertSee('1,5 kg')
                ->assertSee('2,1 kg')
                ->pause(2500);

            // 3. Klik tombol Unduh Laporan PDF sesuai periode terfilter (PBI-44)
            $pdfHref = (string) $browser->attribute('a[href*="/admin/dashboard/report-pdf"]', 'href');
            $this->assertStringContainsString('start_date=2026-12-01', $pdfHref);
            $this->assertStringContainsString('end_date=2026-12-10', $pdfHref);

            $browser->clickLink('Unduh Laporan PDF')
                ->pause(3000);

            // 4. Reset periode kembali ke semua periode
            $browser->clickLink('Reset Periode')
                ->waitForText('Semua Periode', 15)
                ->assertSee('2,7 kg')
                ->pause(2500);
        });
    }

    /** PBI-43 Eksepsi: Tanggal akhir sebelum tanggal mulai menampilkan pesan validasi. */
    public function test_pbi43_eksepsi_tanggal_akhir_sebelum_tanggal_mulai_ditolak(): void
    {
        User::create([
            'name' => 'Admin EcoChallenge',
            'username' => 'admin',
            'email' => 'admin@ecochallenge.test',
            'password' => bcrypt('Admin123!'),
            'role' => 'admin',
            'is_active' => true,
            'total_points' => 0,
        ]);

        $this->browse(function (Browser $browser) {
            $this->loginViaForm($browser, 'admin@ecochallenge.test', 'Admin123!')
                ->waitForLocation('/admin', 15)
                ->scrollIntoView('#judul-rekap-kategori')
                ->pause(1500);

            $this->setDateInput($browser, 'start_date', '2026-12-15');
            $browser->pause(1200);

            $this->setDateInput($browser, 'end_date', '2026-12-01');
            $browser->pause(1200)
                ->press('Terapkan Filter')
                ->waitForText('Tanggal akhir harus sama dengan atau setelah tanggal mulai.', 15)
                ->assertSee('Tanggal akhir harus sama dengan atau setelah tanggal mulai.')
                ->pause(2500);
        });
    }

    /** PBI-42–44 Eksepsi: Mahasiswa tidak dapat mengakses halaman Dashboard Admin (403). */
    public function test_pbi42_44_eksepsi_mahasiswa_ditolak_403_di_dashboard_admin(): void
    {
        User::create([
            'name' => 'Mahasiswa Uji',
            'username' => 'mahasiswa.uji',
            'email' => 'mahasiswa@ecochallenge.test',
            'password' => bcrypt('Mahasiswa123!'),
            'role' => 'mahasiswa',
            'is_active' => true,
            'total_points' => 0,
        ]);

        $this->browse(function (Browser $browser) {
            $this->loginViaForm($browser, 'mahasiswa@ecochallenge.test', 'Mahasiswa123!')
                ->waitForLocation('/dashboard', 15)
                ->pause(1500)
                ->visit('/admin')
                ->assertSee('403')
                ->pause(2500);
        });
    }
}