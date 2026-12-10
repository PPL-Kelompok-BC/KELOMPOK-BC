<?php

namespace Tests\Browser\Fitur\Fakhrezi;

use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Fakhrezi – melengkapi test case Jira PBI-23 (TC-23-01..03), PBI-24 (TC-24-01, TC-24-03..05), dan
 * PBI-25 (TC-25-01 s.d. TC-25-06) yang belum tercakup di Fakhrezi_PBI23_PBI25_ProfilTest.
 * TC-24-02 ada di ProfilTest. TC-23-04 dan seluruh PBI-25 juga diuji di sisi server dengan PHPUnit
 * (ecochallenge/tests/Feature/ProfileTest.php).
 */
class Fakhrezi_PBI23_PBI25_KasusEksepsiJiraTest extends FiturTestCase
{
    use JedaPelan;

    private function perluGd(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Ekstensi GD belum aktif; layanan foto profil butuh GD.');
        }
    }

    /** Berkas gambar uji berukuran tertentu (warna polos, jadi berkasnya kecil). */
    private function gambarUji(string $jenis, int $lebar, int $tinggi, string $nama): string
    {
        $dir = storage_path('app/dusk-fixtures');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, imagecolorallocate($gambar, 34, 139, 34));

        $path = $dir.DIRECTORY_SEPARATOR.$nama;
        $jenis === 'png' ? imagepng($gambar, $path) : imagejpeg($gambar, $path, 90);

        return $path;
    }

    /** Path foto di database, plus lebar, tinggi, dan tipe berkas yang benar-benar tersimpan di penyimpanan. */
    private function infoFotoTersimpan(User $user): array
    {
        $path = $user->fresh()->profile_photo_path;
        $this->assertNotNull($path, 'profile_photo_path harus terisi.');

        $disk = Storage::disk(ProfilePhotoService::DISK);
        $this->assertTrue($disk->exists($path), 'Berkas foto harus ada di penyimpanan.');

        [$lebar, $tinggi, $tipe] = getimagesizefromstring($disk->get($path));

        return [$path, $lebar, $tinggi, $tipe];
    }

    /** PBI-23 TC-23-01: profil lengkap dengan foto menampilkan nama, username, email, dan foto sekaligus. */
    public function test_pbi23_tc01_profil_lengkap_menampilkan_nama_username_email_dan_foto(): void
    {
        $this->perluGd();
        $user = $this->mahasiswa(['name' => 'Raka Pratama', 'username' => 'raka_eco', 'email' => 'raka@ecochallenge.test']);

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')->attach('@photo', $this->fotoJpeg(33));
            $this->jeda($browser, 500);
            $browser->click('@save-photo')->waitForLocation('/profil')->waitForText('Foto profil berhasil diperbarui.');

            // Muat ulang halaman profil: semua data dan foto harus tampil bersamaan.
            $browser->visit('/profil')
                ->assertSeeIn('@profile-name', 'Raka Pratama')
                ->assertSeeIn('@profile-username', '@raka_eco')
                ->assertSeeIn('@profile-email', 'raka@ecochallenge.test')
                ->assertPresent('@profile-photo');
            $this->jeda($browser, 1200);
        });
    }

    /** PBI-23 TC-23-02: tamu membuka halaman profil diarahkan ke login. */
    public function test_pbi23_tc02_tamu_membuka_profil_diarahkan_ke_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/profil')->waitForText('Masuk.')->assertPathIs('/login')->assertDontSee('Edit profil');
            $this->jeda($browser, 1000);
        });
    }

    /** PBI-23 TC-23-03: mahasiswa tanpa foto melihat avatar default berisi inisial. */
    public function test_pbi23_tc03_tanpa_foto_menampilkan_avatar_inisial(): void
    {
        $user = $this->mahasiswa(['name' => 'Nadia Putri', 'username' => 'nadia_hijau', 'email' => 'nadia@ecochallenge.test']);

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil');
            $browser->assertSeeIn('@profile-name', 'Nadia Putri')
                ->assertSeeIn('@profile-username', '@nadia_hijau')
                ->assertSeeIn('@profile-email', 'nadia@ecochallenge.test')
                ->assertMissing('@profile-photo')
                ->assertSee('NP');
            $this->jeda($browser, 1200);
        });
    }

    /**
     * PBI-23 TC-23-01 / PBI-25 TC-25-01: foto JPG 2000 x 1500 tersimpan terkompresi (JPEG 512 x 384)
     * dan menggantikan avatar inisial di profil.
     */
    public function test_pbi23_tc01_dan_pbi25_tc01_foto_jpg_tersimpan_dan_tampil_di_profil(): void
    {
        $this->perluGd();
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);

            // Langkah 1: form unggah tampil dan profil masih memakai avatar inisial.
            $browser->waitForLocation('/dashboard')->visit('/profil')->assertMissing('@profile-photo');
            $browser->visit('/profil/edit')->assertPresent('@photo');
            $this->jeda($browser, 800);

            // Langkah 2: unggah foto.jpg lalu diarahkan ke profil dengan pesan berhasil.
            $browser->attach('@photo', $this->gambarUji('jpg', 2000, 1500, 'foto.jpg'));
            $this->jeda($browser);
            $browser->click('@save-photo')->waitForLocation('/profil')
                ->waitForText('Foto profil berhasil diperbarui.');

            // Langkah 4: foto baru tampil menggantikan avatar inisial.
            $browser->assertPresent('@profile-photo');
            $this->jeda($browser, 1200);
        });

        // Langkah 3: berkas JPEG 512 x 384 piksel di profile-photos/{id}/.
        [$path, $lebar, $tinggi, $tipe] = $this->infoFotoTersimpan($user);
        $this->assertStringStartsWith('profile-photos/'.$user->id.'/', $path);
        $this->assertSame(IMAGETYPE_JPEG, $tipe);
        $this->assertSame(512, $lebar);
        $this->assertSame(384, $tinggi);
    }

    /** PBI-24 TC-24-01: mengubah nama, username, dan email; username baru tampil di leaderboard. */
    public function test_pbi24_tc01_ubah_nama_username_email_dan_username_baru_tampil_di_leaderboard(): void
    {
        $user = $this->mahasiswa(['name' => 'Raka Pratama', 'username' => 'raka_eco', 'email' => 'raka@ecochallenge.test', 'total_points' => 40]);

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')
                ->assertInputValue('@name', 'Raka Pratama')
                ->assertInputValue('@username', 'raka_eco')
                ->assertInputValue('@email', 'raka@ecochallenge.test');
            $this->jeda($browser, 600);

            $browser->type('@name', 'Raka P.')->type('@username', 'raka_hijau')->type('@email', 'raka.p@ecochallenge.test');
            $this->jeda($browser);
            $browser->click('@save-profile')->waitForLocation('/profil')
                ->assertSeeIn('@profile-status', 'Profil berhasil diperbarui.')
                ->assertSeeIn('@profile-name', 'Raka P.')
                ->assertSeeIn('@profile-username', '@raka_hijau')
                ->assertSeeIn('@profile-email', 'raka.p@ecochallenge.test');
            $this->jeda($browser, 800);

            $browser->visit('/leaderboard')->waitForText('POSISI KAMU')->assertSee('raka_hijau')->assertDontSee('raka_eco');
            $this->jeda($browser, 1200);
        });
    }

    /** PBI-24 TC-24-03: email milik akun lain dan format email salah ditolak, email lama tetap. */
    public function test_pbi24_tc03_email_orang_lain_dan_format_salah_ditolak(): void
    {
        $this->mahasiswa(['name' => 'Nadia Putri', 'username' => 'nadia_hijau', 'email' => 'nadia@ecochallenge.test']);
        $user = $this->mahasiswa(['name' => 'Raka Pratama', 'username' => 'raka_eco', 'email' => 'raka@ecochallenge.test']);

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')->type('@email', 'nadia@ecochallenge.test');
            $this->jeda($browser);
            $browser->click('@save-profile')->waitForText('Email sudah dipakai akun lain.');
            $this->jeda($browser, 1000);

            $browser->type('@email', 'raka-tanpa-at');
            $this->jeda($browser);
            $browser->click('@save-profile')->waitForText('Format email tidak valid.');
            $this->jeda($browser, 1000);
        });

        $this->assertSame('raka@ecochallenge.test', $user->fresh()->email, 'Email lama harus tetap.');
    }

    /** PBI-24 TC-24-04: username dengan karakter terlarang ditolak, username lama tetap. */
    public function test_pbi24_tc04_username_karakter_terlarang_ditolak(): void
    {
        $user = $this->mahasiswa(['name' => 'Raka Pratama', 'username' => 'raka_eco', 'email' => 'raka@ecochallenge.test']);

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')->type('@username', 'raka eco!');
            $this->jeda($browser);
            $browser->click('@save-profile')
                ->waitForText('Username hanya boleh berisi huruf kecil, angka, titik, dan garis bawah.');
            $this->jeda($browser, 1200);
        });

        $this->assertSame('raka_eco', $user->fresh()->username, 'Username lama harus tetap.');
    }

    /** PBI-24 TC-24-05: menyimpan ulang username dan email sendiri tidak dianggap duplikat. */
    public function test_pbi24_tc05_menyimpan_data_sendiri_tidak_ditolak(): void
    {
        $user = $this->mahasiswa(['name' => 'Raka Pratama', 'username' => 'raka_eco', 'email' => 'raka@ecochallenge.test']);

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')->type('@name', 'Raka Pratama S.');
            $this->jeda($browser);

            $browser->click('@save-profile')->waitForLocation('/profil')
                ->assertSeeIn('@profile-status', 'Profil berhasil diperbarui.')
                ->assertDontSee('sudah dipakai')
                ->assertSeeIn('@profile-name', 'Raka Pratama S.')
                ->assertSeeIn('@profile-username', '@raka_eco')
                ->assertSeeIn('@profile-email', 'raka@ecochallenge.test');
            $this->jeda($browser, 1200);
        });
    }

    /** PBI-25 TC-25-03: foto PNG 1200 x 1200 diterima dan disimpan sebagai JPEG 512 x 512. */
    public function test_pbi25_tc03_foto_png_diterima_dan_disimpan_sebagai_jpeg(): void
    {
        $this->perluGd();
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')
                ->attach('@photo', $this->gambarUji('png', 1200, 1200, 'foto.png'));
            $this->jeda($browser);
            $browser->click('@save-photo')->waitForLocation('/profil')
                ->waitForText('Foto profil berhasil diperbarui.')->assertPresent('@profile-photo');
            $this->jeda($browser, 1200);
        });

        [$path, $lebar, $tinggi, $tipe] = $this->infoFotoTersimpan($user);
        $this->assertStringEndsWith('.jpg', $path, 'Berkas harus berekstensi .jpg.');
        $this->assertSame(IMAGETYPE_JPEG, $tipe);
        $this->assertSame(512, $lebar);
        $this->assertSame(512, $tinggi);
    }

    /** PBI-25 TC-25-04: mengganti foto menghapus berkas foto lama dari penyimpanan. */
    public function test_pbi25_tc04_mengganti_foto_menghapus_foto_lama(): void
    {
        $this->perluGd();
        $user = $this->mahasiswa();
        $fotoLama = null;

        $this->browse(function (Browser $browser) use ($user, &$fotoLama) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')
                ->attach('@photo', $this->gambarUji('jpg', 800, 600, 'lama.jpg'));
            $this->jeda($browser, 500);
            $browser->click('@save-photo')->waitForLocation('/profil')->waitForText('Foto profil berhasil diperbarui.');
            $fotoLama = $user->fresh()->profile_photo_path;
            $this->jeda($browser, 800);

            $browser->visit('/profil/edit')->attach('@photo', $this->gambarUji('jpg', 2000, 1500, 'foto.jpg'));
            $this->jeda($browser);
            $browser->click('@save-photo')->waitForLocation('/profil')->waitForText('Foto profil berhasil diperbarui.');
            $this->jeda($browser, 1200);
        });

        $fotoBaru = $user->fresh()->profile_photo_path;
        $disk = Storage::disk(ProfilePhotoService::DISK);

        $this->assertNotNull($fotoLama);
        $this->assertNotSame($fotoLama, $fotoBaru, 'profile_photo_path harus berisi path baru.');
        $this->assertFalse($disk->exists($fotoLama), 'Foto lama harus sudah terhapus.');
        $this->assertTrue($disk->exists($fotoBaru), 'Foto baru harus ada.');
    }

    /** PBI-25 TC-25-06: foto profil bisa dibuka pengguna yang login, tetapi tidak oleh tamu. */
    public function test_pbi25_tc06_foto_bisa_dibuka_pengguna_login_tetapi_tidak_oleh_tamu(): void
    {
        $this->perluGd();
        $akunA = $this->mahasiswa(['name' => 'Raka Pratama', 'username' => 'raka_eco']);
        $akunB = $this->mahasiswa(['name' => 'Nadia Putri', 'username' => 'nadia_hijau']);

        $this->browse(function (Browser $browser) use ($akunA, $akunB) {
            // Akun A mengunggah foto.
            $this->masuk($browser, $akunA);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')
                ->attach('@photo', $this->gambarUji('jpg', 800, 600, 'foto-a.jpg'));
            $this->jeda($browser, 500);
            $browser->click('@save-photo')->waitForLocation('/profil')->waitForText('Foto profil berhasil diperbarui.');
            $this->jeda($browser, 800);
            $browser->logout();

            // Langkah 1: Akun B (sudah login) membuka URL foto Akun A, gambar terbuka.
            $urlFoto = '/pengguna/'.$akunA->id.'/foto';
            $this->masuk($browser, $akunB);
            $browser->waitForLocation('/dashboard')->visit($urlFoto)
                ->assertPathIs($urlFoto)->assertPresent('img')->assertDontSee('Masuk.');
            $this->jeda($browser, 1500);

            // Langkah 2: tamu (tanpa sesi login) membuka URL yang sama dan diarahkan ke login.
            // Parameter ?tamu=1 mencegah browser memakai gambar dari cache sehingga permintaan sampai ke server.
            $browser->driver->manage()->deleteAllCookies();
            $browser->visit($urlFoto.'?tamu=1')->waitForText('Masuk.')->assertPathIs('/login');
            $this->jeda($browser, 1500);
        });
    }

    /** PBI-25 TC-25-02: berkas PDF ditolak dan foto lama tetap dipakai. */
    public function test_pbi25_tc02_berkas_bukan_jpg_png_ditolak_dan_foto_lama_tetap(): void
    {
        $this->perluGd();
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')->attach('@photo', $this->fotoJpeg(32));
            $browser->click('@save-photo')->waitForLocation('/profil')->waitForText('Foto profil berhasil diperbarui.');
            $fotoLama = $user->fresh()->profile_photo_path;
            $this->jeda($browser);

            $browser->visit('/profil/edit')->attach('@photo', $this->berkasPdf());
            $this->jeda($browser, 500);
            $browser->click('@save-photo')->waitForText('Foto harus berformat JPG atau PNG.');
            $this->jeda($browser, 1000);

            $this->assertSame($fotoLama, $user->fresh()->profile_photo_path, 'Foto lama harus tetap dipakai.');
            $browser->visit('/profil')->assertPresent('@profile-photo');
        });
    }

    /** PBI-25 TC-25-05: foto lebih dari 2 MB ditolak. */
    public function test_pbi25_tc05_foto_lebih_dari_2_mb_ditolak(): void
    {
        $this->perluGd();
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/profil/edit')->attach('@photo', $this->fotoPngBesar());
            $this->jeda($browser, 800);
            $browser->click('@save-photo')->waitForText('maksimal 2 MB');
            $this->jeda($browser, 1000);
        });

        $this->assertNull($user->fresh()->profile_photo_path);
    }
}
