<?php

namespace Tests\Browser\Fitur\Fakhrezi;

use App\Models\Article;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Fakhrezi – PBI-35: artikel edukasi (Jira SCRUM-44).
 * Tes browser untuk TC-35-01, TC-35-03, TC-35-04, dan TC-35-05.
 * TC-35-04 diubah: tamu melihat 3 artikel contoh, selebihnya perlu login.
 */
class Fakhrezi_PBI35_ArtikelTest extends FiturTestCase
{
    private const JUDUL_1 = 'Mulai Hidup Ramah Lingkungan dari Kebiasaan Kecil';

    private const JUDUL_2 = 'Hemat Listrik di Kos';

    private const SLUG_1 = 'mulai-hidup-ramah-lingkungan';

    /** Data uji sesuai Jira: artikel 1 terbit 20 Nov 2026, artikel 2 terbit 22 Nov 2026. */
    private function duaArtikel(User $admin): void
    {
        Article::factory()->create([
            'author_id' => $admin->id,
            'title' => self::JUDUL_1,
            'slug' => self::SLUG_1,
            'excerpt' => 'Langkah sederhana membangun kebiasaan ramah lingkungan.',
            'content' => "Mulailah dari menghemat listrik.\nBawa botol minum sendiri dan pilah sampahmu.",
            'published_at' => '2026-11-20 09:00:00',
        ]);

        Article::factory()->create([
            'author_id' => $admin->id,
            'title' => self::JUDUL_2,
            'slug' => 'hemat-listrik-di-kos',
            'excerpt' => 'Kebiasaan kecil, tagihan lebih ringan.',
            'published_at' => '2026-11-22 09:00:00',
        ]);
    }

    public function test_pbi35_tc01_daftar_menampilkan_judul_dan_ringkasan(): void
    {
        $this->duaArtikel($this->admin());
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitForText('Artikel edukasi lingkungan.');
            $this->jeda($browser);

            $browser->assertSee(self::JUDUL_1)
                ->assertSee('Langkah sederhana membangun kebiasaan ramah lingkungan.')
                ->assertSee(self::JUDUL_2)
                ->assertSee('Kebiasaan kecil, tagihan lebih ringan.');
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc01-daftar-artikel');
        });
    }

    public function test_pbi35_tc03_membuka_artikel_menampilkan_judul_tanggal_dan_isi(): void
    {
        $this->duaArtikel($this->admin());
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitFor('@article-link-'.self::SLUG_1);
            $this->jeda($browser);

            $browser->click('@article-link-'.self::SLUG_1)
                ->waitForLocation('/artikel/'.self::SLUG_1)
                ->assertSeeIn('@article-title', self::JUDUL_1)
                ->assertSeeIn('@article-date', '20 Nov 2026')
                ->assertSeeIn('@article-content', 'Mulailah dari menghemat listrik.')
                ->assertSeeIn('@article-content', 'Bawa botol minum sendiri dan pilah sampahmu.');
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc03-baca-artikel');

            // Tautan kembali ke daftar tersedia dan berfungsi.
            $browser->click('@article-back')->waitForLocation('/artikel')->assertSee(self::JUDUL_2);
            $this->jeda($browser);
        });
    }

    /** Dua artikel Jira ditambah dua artikel lama, jadi total empat artikel terbit. */
    private function empatArtikel(User $admin): void
    {
        $this->duaArtikel($admin);

        foreach ([['Artikel Satu', 'artikel-satu', '2026-11-10'], ['Artikel Dua', 'artikel-dua', '2026-11-12']] as [$judul, $slug, $tanggal]) {
            Article::factory()->create([
                'author_id' => $admin->id,
                'title' => $judul,
                'slug' => $slug,
                'excerpt' => 'Ringkasan '.$judul.'.',
                'content' => 'Isi lengkap '.$judul.'.',
                'published_at' => $tanggal.' 09:00:00',
            ]);
        }
    }

    public function test_pbi35_tc04_tamu_melihat_tiga_artikel_contoh_dan_ajakan_masuk(): void
    {
        $this->empatArtikel($this->admin());

        $this->browse(function (Browser $browser) {
            // Tiga terbaru: Hemat Listrik (22 Nov), Mulai Hidup (20 Nov), Artikel Dua (12 Nov). Artikel Satu tidak tampil.
            $browser->visit('/artikel')->waitFor('@article-guest-cta')
                ->assertSee(self::JUDUL_2)
                ->assertSee(self::JUDUL_1)
                ->assertSee('Artikel Dua')
                ->assertDontSee('Artikel Satu')
                ->assertSeeIn('@article-guest-cta', 'Masuk untuk lihat lebih banyak');
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc04-tamu-artikel-contoh');

            // Artikel contoh bisa dibaca tamu.
            $browser->click('@article-link-'.self::SLUG_1)
                ->waitForLocation('/artikel/'.self::SLUG_1)
                ->assertSeeIn('@article-content', 'Mulailah dari menghemat listrik.');
            $this->jeda($browser);

            // Artikel di luar contoh diarahkan ke halaman login.
            $browser->visit('/artikel/artikel-satu')->waitForLocation('/login')
                ->assertDontSee('Isi lengkap Artikel Satu.');
            $this->jeda($browser);

            // Ajakan masuk membawa tamu ke halaman login.
            $browser->visit('/artikel')->waitFor('@article-guest-login')
                ->click('@article-guest-login')->waitForLocation('/login');
            $this->jeda($browser);
        });
    }

    public function test_pbi35_tc05_belum_ada_artikel_menampilkan_pesan_kosong(): void
    {
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/artikel')
                ->waitFor('@article-empty')
                ->assertSeeIn('@article-empty', 'Belum ada artikel');
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc05-belum-ada-artikel');
        });
    }
}
