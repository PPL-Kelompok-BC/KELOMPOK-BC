<?php

namespace Tests\Browser\Fitur\Fakhrezi;

use App\Models\Article;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Fakhrezi – PBI-35: artikel edukasi (Jira SCRUM-44).
 * Tes browser untuk TC-35-02, TC-35-06, TC-35-07, dan TC-35-08, melengkapi TC-35-01, 03, 04, 05
 * (Fakhrezi_PBI35_ArtikelTest) dan TC-35-09 s.d. TC-35-15 (Fakhrezi_PBI35_KelolaArtikelTest),
 * sehingga ke-15 test case PBI ini punya tes browser.
 */
class Fakhrezi_PBI35_ArtikelPelengkapTest extends FiturTestCase
{
    private const JUDUL_1 = 'Mulai Hidup Ramah Lingkungan dari Kebiasaan Kecil';

    private const JUDUL_2 = 'Hemat Listrik di Kos';

    private function artikel(User $admin, string $judul, string $slug, array $atribut = []): Article
    {
        return Article::factory()->create(array_merge([
            'author_id' => $admin->id,
            'title' => $judul,
            'slug' => $slug,
            'excerpt' => 'Ringkasan '.$judul.'.',
            'content' => 'Isi lengkap '.$judul.'.',
        ], $atribut));
    }

    public function test_pbi35_tc02_artikel_terbaru_tampil_paling_atas(): void
    {
        $admin = $this->admin();
        $this->artikel($admin, self::JUDUL_1, 'mulai-hidup-ramah-lingkungan', ['published_at' => '2026-11-20 09:00:00']);
        $this->artikel($admin, self::JUDUL_2, 'hemat-listrik-di-kos', ['published_at' => '2026-11-22 09:00:00']);
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitFor('@article-card');
            $this->jeda($browser);

            // "Hemat Listrik di Kos" (22 Nov) harus muncul sebelum "Mulai Hidup Ramah Lingkungan..." (20 Nov).
            $urutan = $browser->script("return [...document.querySelectorAll('[dusk=\"article-card\"]')].map(el => el.dataset.slug);")[0];
            $this->assertSame(['hemat-listrik-di-kos', 'mulai-hidup-ramah-lingkungan'], $urutan);
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc02-artikel-terbaru-di-atas');
        });
    }

    public function test_pbi35_tc06_slug_tidak_dikenal_menghasilkan_404(): void
    {
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/artikel/tidak-ada')
                ->waitForText('404')
                ->assertDontSee('Isi lengkap');
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc06-slug-tidak-dikenal-404');
        });
    }

    public function test_pbi35_tc07_artikel_tanpa_ringkasan_memakai_potongan_awal_isi(): void
    {
        $awal = 'Pilah sampah organik dan anorganik sejak dari kamar kos.';
        $akhir = 'Kalimat penutup yang berada jauh di belakang isi artikel.';

        $this->artikel($this->admin(), 'Memilah Sampah di Kampus', 'memilah-sampah-di-kampus', [
            'excerpt' => null,
            'content' => $awal.' '.str_repeat('Sediakan dua wadah terpisah. ', 12).$akhir,
            'published_at' => '2026-11-18 09:00:00',
        ]);
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user, $awal, $akhir) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitFor('@article-card')
                ->assertSee('Memilah Sampah di Kampus')
                ->assertSee($awal)
                ->assertDontSee($akhir);
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc07-tanpa-ringkasan');
        });
    }

    public function test_pbi35_tc08_artikel_draf_tidak_tampil_dan_tidak_bisa_dibuka(): void
    {
        $admin = $this->admin();
        $this->artikel($admin, self::JUDUL_1, 'mulai-hidup-ramah-lingkungan', ['published_at' => '2026-11-20 09:00:00']);
        $this->artikel($admin, 'Draf Daur Ulang', 'draf-daur-ulang', ['is_published' => false, 'published_at' => null]);
        $user = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($user) {
            $this->masuk($browser, $user);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitFor('@article-card')
                ->assertSee(self::JUDUL_1)
                ->assertDontSee('Draf Daur Ulang');
            $this->jeda($browser);
            $browser->screenshot('pbi35-tc08-draf-tidak-tampil');

            $browser->visit('/artikel/draf-daur-ulang')->waitForText('404')
                ->assertDontSee('Isi lengkap Draf Daur Ulang.');
            $this->jeda($browser, 1500);
        });
    }
}
