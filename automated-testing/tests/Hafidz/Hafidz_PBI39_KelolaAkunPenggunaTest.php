<?php

namespace Tests\Browser\Fitur\Hafidz;

use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Hafidz - PBI-39: Kelola Akun Pengguna.
 * SCRUM-48, FR-11, UC-14.
 */
class Hafidz_PBI39_KelolaAkunPenggunaTest extends FiturTestCase
{
    /**
     * TC-39-01 (Normal)
     * Admin membuka halaman Kelola Akun.
     * Tabel menampilkan informasi akun lengkap.
     */
    public function test_tc_39_01_admin_melihat_daftar_akun_lengkap(): void
    {
        $admin = $this->admin();

        $this->mahasiswa([
            'name' => 'Raka Pengguna',
            'username' => 'raka.k',
            'email' => 'raka.k@test.com',
            'is_active' => true,
        ]);

        $this->mahasiswa([
            'name' => 'Dina Pengguna',
            'username' => 'dina.n',
            'email' => 'dina.n@test.com',
            'is_active' => true,
        ]);

        $this->mahasiswa([
            'name' => 'Jojo Pengguna',
            'username' => 'jojo.green',
            'email' => 'jojo.green@test.com',
            'is_active' => true,
        ]);

        $this->mahasiswa([
            'name' => 'Budi Pengguna',
            'username' => 'budi.s',
            'email' => 'budi.s@test.com',
            'is_active' => false,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);

            $browser->waitForLocation('/admin')
                ->visit('/admin/users')
                ->waitForText('Kelola Akun Pengguna')
                ->assertSee('raka.k')
                ->assertSee('dina.n')
                ->assertSee('jojo.green')
                ->assertSee('budi.s')
                ->assertSee('raka.k@test.com')
                ->assertSee('Mahasiswa')
                ->assertSee('Aktif')
                ->assertSee('Nonaktif');

            $this->jeda($browser, 1200);
        });
    }

    /**
     * TC-39-02 (Normal)
     * Admin mencari akun menggunakan username yang tersedia.
     */
    public function test_tc_39_02_admin_mencari_username_yang_ada(): void
    {
        $admin = $this->admin();

        $this->mahasiswa([
            'name' => 'Raka Pengguna',
            'username' => 'raka.k',
            'email' => 'raka.k@test.com',
        ]);

        $this->mahasiswa([
            'name' => 'Dina Pengguna',
            'username' => 'dina.n',
            'email' => 'dina.n@test.com',
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);

            $browser->waitForLocation('/admin')
                ->visit('/admin/users')
                ->waitForText('Raka Pengguna');

            $browser->type('q', 'raka.k')
                ->press('Cari')
                ->waitForText('raka.k')
                ->assertSee('Raka Pengguna')
                ->assertDontSee('Dina Pengguna');

            $this->jeda($browser, 1200);
        });
    }

    /**
     * TC-39-03 (Eksepsi)
     * Pencarian username yang tidak tersedia.
     */
    public function test_tc_39_03_username_tidak_ditemukan(): void
    {
        $admin = $this->admin();

        $this->mahasiswa([
            'name' => 'Raka Pengguna',
            'username' => 'raka.k',
            'email' => 'raka.k@test.com',
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);

            $browser->waitForLocation('/admin')
                ->visit('/admin/users')
                ->waitForText('Kelola Akun Pengguna');

            $browser->type('q', 'tidakada')
                ->press('Cari')
                ->waitForText('Akun tidak ditemukan')
                ->assertSee('Akun tidak ditemukan')
                ->assertDontSee('raka.k');

            $this->jeda($browser, 1200);
        });
    }
}
