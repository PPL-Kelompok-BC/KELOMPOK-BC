<?php

namespace Tests\Browser\Fitur\Jonathan;

use Tests\Browser\Fitur\FiturTestCase;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;

/**
 * Jonathan – PBI-03 (SCRUM-23): registrasi akun mahasiswa.
 * Nama tes test_tcXX_ = nomor test case di kartu Jira (TC-01 s.d. TC-04b, TC-13);
 * test_tambahan_ = pengecekan tampilan/validasi di luar test case Jira.
 */
class Jonathan_PBI03_RegistrasiTest extends FiturTestCase
{
    public function test_tambahan_formulir_kosong_menampilkan_pesan_kesalahan_per_kolom(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')->waitForText('Buat akunmu.');
            $this->jeda($browser);

            $browser->press('Daftar')->waitFor('#username-error');
            $this->jeda($browser);

            $browser->assertPresent('#name-error')
                ->assertPresent('#username-error')
                ->assertPresent('#email-error')
                ->assertPresent('#password-error');
            $this->jeda($browser, 1200);
        });
    }

    public function test_tambahan_pratinjau_username_dan_penguat_kata_sandi_bereaksi_saat_mengetik(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register');

            $browser->type('username', 'Rani.Hijau');
            $this->jeda($browser);
            $browser->assertSee('@rani.hijau');

            $browser->type('password', 'abc');
            $this->jeda($browser);
            $browser->assertSee('Lemah');

            $browser->type('password', 'Abc12345!x');
            $this->jeda($browser);
            $browser->assertSee('Baik');

            $browser->type('password_confirmation', 'beda');
            $this->jeda($browser);
            $browser->assertSee('Kata sandi belum sama');

            $browser->type('password_confirmation', 'Abc12345!x');
            $this->jeda($browser);
            $browser->assertSee('Kata sandi cocok');
            $this->jeda($browser, 1000);
        });
    }

    public function test_tambahan_tombol_lihat_sandi_mengubah_tipe_kolom(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')->type('password', 'rahasia123');
            $this->jeda($browser);
            $browser->assertAttribute('#password', 'type', 'password');

            $browser->click('button[aria-label="Tampilkan kata sandi"]');
            $this->jeda($browser);
            $browser->assertAttribute('#password', 'type', 'text');
        });
    }

    public function test_tc01_registrasi_valid_lalu_masuk_ke_dashboard_mahasiswa(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register');
            $this->jeda($browser, 400);

            $browser->type('name', 'Rani Hijau');
            $this->jeda($browser, 400);
            $browser->type('username', 'rani.hijau');
            $this->jeda($browser, 400);
            $browser->type('email', 'rani@student.telkomuniversity.ac.id');
            $this->jeda($browser, 400);
            $browser->type('password', self::KATA_SANDI);
            $this->jeda($browser, 400);
            $browser->type('password_confirmation', self::KATA_SANDI);
            $this->jeda($browser);

            $browser->press('Daftar')
                ->waitForLocation('/dashboard')
                ->waitForText('DASHBOARD MAHASISWA')
                ->waitForText('Rani Hijau')
                ->assertSee('DASHBOARD MAHASISWA');
            $this->jeda($browser, 1500);
        });

        $this->assertDatabaseHas('users', ['username' => 'rani.hijau', 'role' => 'mahasiswa', 'is_active' => 1]);
    }

    public function test_tc02_tc03_email_dan_username_yang_sudah_dipakai_ditolak(): void
    {
        $ada = $this->mahasiswa(['username' => 'sudah.ada', 'email' => 'sudah@ada.test']);

        $this->browse(function (Browser $browser) use ($ada) {
            $browser->visit('/register')
                ->type('name', 'Orang Lain')
                ->type('username', $ada->username)
                ->type('email', $ada->email)
                ->type('password', self::KATA_SANDI)
                ->type('password_confirmation', self::KATA_SANDI);
            $this->jeda($browser);

            $browser->press('Daftar')->waitFor('#username-error');
            $this->jeda($browser);

            $browser->assertSee('Username sudah dipakai. Pilih username lain.')
                ->assertSee('Email sudah terdaftar. Gunakan email lain atau masuk.');
            $this->jeda($browser, 1200);
        });
    }

    public function test_tambahan_username_dengan_huruf_besar_atau_spasi_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')
                ->type('name', 'Rani')
                ->type('username', 'Rani Hijau!')
                ->type('email', 'rani.baru@student.telkomuniversity.ac.id')
                ->type('password', self::KATA_SANDI)
                ->type('password_confirmation', self::KATA_SANDI);
            $this->jeda($browser);

            $browser->press('Daftar')->waitFor('#username-error');
            $browser->assertSee('Username hanya boleh berisi huruf kecil, angka, titik, dan garis bawah.');
            $this->jeda($browser, 1200);
        });
    }

    // ===== Kasus uji tambahan dari test case Jira =====

    /** PBI-03 TC-01: akun tersimpan dengan kata sandi ter-hash dan streak awal bernilai 0. */
    public function test_tc01_akun_tersimpan_dengan_kata_sandi_ter_hash(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')->waitForText('Buat akunmu.')
                ->type('name', 'Rani Hijau')->type('username', 'rani.hash')
                ->type('email', 'rani.hash@student.telkomuniversity.ac.id')
                ->type('password', self::KATA_SANDI)->type('password_confirmation', self::KATA_SANDI);
            $this->jeda($browser);
            $browser->press('Daftar')->waitForLocation('/dashboard')->waitForText('DASHBOARD MAHASISWA');
            $this->jeda($browser, 1000);
        });

        $user = User::where('username', 'rani.hash')->firstOrFail();
        $this->assertNotSame(self::KATA_SANDI, $user->password, 'Kata sandi tidak boleh tersimpan polos.');
        $this->assertTrue(Hash::check(self::KATA_SANDI, $user->password));
        $this->assertSame('mahasiswa', $user->role);
        $this->assertSame(0, (int) $user->total_points);
    }

    /**
     * PBI-03 TC-01 (bagian streak): sesuai UC-01 langkah 5 di proposal, registrasi membuat baris
     * streak awal bernilai 0 bersamaan dengan akun.
     */
    public function test_tc01_baris_streak_awal_nol_dibuat_saat_registrasi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')->waitForText('Buat akunmu.')
                ->type('name', 'Rani Streak')->type('username', 'rani.streak')
                ->type('email', 'rani.streak@student.telkomuniversity.ac.id')
                ->type('password', self::KATA_SANDI)->type('password_confirmation', self::KATA_SANDI);
            $this->jeda($browser);
            $browser->press('Daftar')->waitForLocation('/dashboard')->waitForText('DASHBOARD MAHASISWA');
        });

        $user = User::where('username', 'rani.streak')->firstOrFail();
        $baris = DB::table('streaks')->where('user_id', $user->id)->first();

        $this->assertNotNull($baris, 'Baris streak awal harus dibuat saat registrasi (UC-01 langkah 5).');
        $this->assertSame(0, (int) $baris->current_streak);
        $this->assertSame(0, (int) $baris->longest_streak);
    }

    /** PBI-03 TC-04: kata sandi 5 karakter ditolak. */
    public function test_tc04_kata_sandi_kurang_dari_8_karakter_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')->waitForText('Buat akunmu.')
                ->type('name', 'Rani')->type('username', 'rani.pendek')
                ->type('email', 'pendek@student.telkomuniversity.ac.id')
                ->type('password', 'abc12')->type('password_confirmation', 'abc12');
            $this->jeda($browser);
            $browser->press('Daftar')->waitFor('#password-error')
                ->assertSee('Kata sandi minimal 8 karakter.');
            $this->jeda($browser, 1000);
        });

        $this->assertDatabaseMissing('users', ['username' => 'rani.pendek']);
    }

    /** PBI-03 TC-04: konfirmasi kata sandi berbeda ditolak. */
    public function test_tc04b_konfirmasi_kata_sandi_tidak_cocok_ditolak(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')->waitForText('Buat akunmu.')
                ->type('name', 'Rani')->type('username', 'rani.beda')
                ->type('email', 'beda@student.telkomuniversity.ac.id')
                ->type('password', self::KATA_SANDI)->type('password_confirmation', 'Berbeda12345!');
            $this->jeda($browser);
            $browser->press('Daftar')->waitFor('#password-error')
                ->assertSee('Konfirmasi kata sandi tidak sama.');
            $this->jeda($browser, 1000);
        });

        $this->assertDatabaseMissing('users', ['username' => 'rani.beda']);
    }

    /** TC-13: permintaan registrasi yang disisipi role=admin tetap menghasilkan akun Mahasiswa, dan /admin ditolak 403. */
    public function test_tc13_registrasi_tidak_bisa_membuat_akun_admin(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')->waitForText('Buat akunmu.')
                ->type('name', 'Penyusup')->type('username', 'penyusup')
                ->type('email', 'penyusup@student.telkomuniversity.ac.id')
                ->type('password', self::KATA_SANDI)->type('password_confirmation', self::KATA_SANDI);

            // Sisipkan kolom tersembunyi role=admin ke formulir, seolah-olah permintaannya dimanipulasi.
            $browser->script("document.querySelector('form[action$=\"register\"]').insertAdjacentHTML('beforeend', '<input type=hidden name=role value=admin>');");
            $this->jeda($browser);
            $browser->press('Daftar')->waitForLocation('/dashboard')->waitForText('DASHBOARD MAHASISWA');

            $browser->visit('/admin')->assertSee('403');
            $this->jeda($browser, 1200);
        });

        $this->assertSame('mahasiswa', User::where('username', 'penyusup')->sole()->role);
    }
}
