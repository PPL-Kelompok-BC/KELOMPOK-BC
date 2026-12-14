<?php

namespace Tests\Browser\Fitur\Hafidz;

use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Hafidz - PBI-40: Kelola Akun Pengguna.
 * SCRUM-48, FR-11, UC-14.
 */
class Hafidz_PBI40_KelolaAkunPenggunaTest extends FiturTestCase
{
    /**
     * TC-40-01 (Normal)
     * Admin menonaktifkan akun mahasiswa.
     */
    public function test_tc_40_01_admin_menonaktifkan_akun_mahasiswa(): void
    {
        $admin = $this->admin();

        $mahasiswa = $this->mahasiswa([
            'name' => 'Budi Pengguna',
            'username' => 'budi.s',
            'email' => 'budi.s@test.com',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);

            $browser->waitForLocation('/admin')
                ->visit('/admin/users')
                ->waitForText('Kelola Akun Pengguna')
                ->assertSee('budi.s')
                ->assertSee('Nonaktifkan')
                ->press('Nonaktifkan')
                ->acceptDialog()
                ->waitForText('Akun pengguna berhasil dinonaktifkan.')
                ->assertSee('Nonaktif')
                ->assertSee('Aktifkan');

            $this->jeda($browser, 1200);
        });

        $this->assertDatabaseHas('users', [
            'id' => $mahasiswa->id,
            'is_active' => false,
        ]);
    }

    /**
     * TC-40-02 (Normal)
     * Admin mengaktifkan kembali akun mahasiswa.
     */
    public function test_tc_40_02_admin_mengaktifkan_kembali_akun_mahasiswa(): void
    {
        $admin = $this->admin();

        $mahasiswa = $this->mahasiswa([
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
                ->assertSee('budi.s')
                ->assertSee('Nonaktif')
                ->press('Aktifkan')
                ->acceptDialog()
                ->waitForText('Akun pengguna berhasil diaktifkan kembali.')
                ->assertSee('Aktif')
                ->assertSee('Nonaktifkan');

            $this->jeda($browser, 1200);
        });

        $this->assertDatabaseHas('users', [
            'id' => $mahasiswa->id,
            'is_active' => true,
        ]);
    }

    /**
     * TC-40-03 (Exception)
     * Admin tidak dapat menonaktifkan akun sendiri melalui tampilan.
     */
    public function test_tc_40_03_admin_tidak_dapat_menonaktifkan_akun_sendiri(): void
    {
        $admin = $this->admin([
            'username' => 'admin.uji',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);

            $browser->waitForLocation('/admin')
                ->visit('/admin/users')
                ->waitForText('Kelola Akun Pengguna')
                ->assertSee('admin.uji')
                ->assertSee('Akun sendiri')
                ->assertDontSee('Nonaktifkan');

            $this->jeda($browser, 1200);
        });

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'is_active' => true,
        ]);
    }
}
