<?php

namespace Tests\Browser\Fitur\Hafidz;

use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Hafidz - PBI-41: Login Akun Nonaktif.
 * SCRUM-48, FR-11, UC-02.
 */
class Hafidz_PBI41_LoginAkunNonaktifTest extends FiturTestCase
{
    /**
     * TC-41-01 (Normal)
     * Akun mahasiswa nonaktif ditolak saat login.
     */
    public function test_tc_41_01_akun_nonaktif_ditolak_saat_login(): void
    {
        $mahasiswa = $this->mahasiswa([
            'name' => 'Budi Pengguna',
            'username' => 'budi.s',
            'email' => 'budi.s@test.com',
            'is_active' => false,
        ]);

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $this->masuk($browser, $mahasiswa);

            $browser->waitForText('Akun Anda dinonaktifkan, hubungi admin')
                ->assertPathIs('/login')
                ->assertSee('Akun Anda dinonaktifkan, hubungi admin');

            $this->jeda($browser, 1200);
        });
    }

    /**
     * TC-41-02 (Normal)
     * Akun mahasiswa aktif tetap dapat login.
     */
    public function test_tc_41_02_akun_aktif_dapat_login(): void
    {
        $mahasiswa = $this->mahasiswa([
            'name' => 'Raka Pengguna',
            'username' => 'raka.k',
            'email' => 'raka.k@test.com',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $this->masuk($browser, $mahasiswa);

            $browser->waitForLocation('/dashboard')
                ->assertPathIs('/dashboard');

            $this->jeda($browser, 1200);
        });
    }

    /**
     * TC-41-03 (Exception)
     * Sesi mahasiswa berakhir ketika akun dinonaktifkan oleh admin.
     */
    public function test_tc_41_03_sesi_berakhir_setelah_akun_dinonaktifkan(): void
    {
        $mahasiswa = $this->mahasiswa([
            'name' => 'Dina Pengguna',
            'username' => 'dina.n',
            'email' => 'dina.n@test.com',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            // Mahasiswa login terlebih dahulu.
            $this->masuk($browser, $mahasiswa);

            $browser->waitForLocation('/dashboard')
                ->assertPathIs('/dashboard');

            // Simulasikan admin menonaktifkan akun Dina.
            $mahasiswa->fresh()->update([
                'is_active' => false,
            ]);

            // Mahasiswa membuka halaman lain setelah akunnya dinonaktifkan.
            $browser->visit('/profil')
                ->waitForText('Akun Anda dinonaktifkan, hubungi admin')
                ->assertPathIs('/login')
                ->assertSee('Akun Anda dinonaktifkan, hubungi admin');

            $this->jeda($browser, 1500);
        });
    }
}
