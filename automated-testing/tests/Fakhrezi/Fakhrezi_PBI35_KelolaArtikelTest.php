<?php

namespace Tests\Browser\Fitur\Fakhrezi;

use App\Models\Article;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/**
 * Fakhrezi – PBI-35 (tambahan): admin mengelola artikel (Jira SCRUM-44, TC-35-09 s.d. TC-35-15).
 */
class Fakhrezi_PBI35_KelolaArtikelTest extends FiturTestCase
{
    private const JUDUL_1 = 'Mulai Hidup Ramah Lingkungan dari Kebiasaan Kecil';

    private const SLUG_1 = 'mulai-hidup-ramah-lingkungan';

    private function artikelTerbit(User $admin): Article
    {
        return Article::factory()->create([
            'author_id' => $admin->id,
            'title' => self::JUDUL_1,
            'slug' => self::SLUG_1,
            'excerpt' => 'Langkah sederhana membangun kebiasaan ramah lingkungan.',
            'content' => 'Mulailah dari menghemat listrik.',
            'published_at' => '2026-11-20 09:00:00',
        ]);
    }

    public function test_pbi35_tc09_admin_melihat_daftar_kelola_artikel_termasuk_draf(): void
    {
        $admin = $this->admin();
        $this->artikelTerbit($admin);
        Article::factory()->draft()->create(['author_id' => $admin->id, 'title' => 'Draf Daur Ulang', 'slug' => 'draf-daur-ulang']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);
            $browser->waitForLocation('/admin')->clickLink('Kelola artikel')
                ->waitForLocation('/admin/artikel')
                ->assertSee('Kelola artikel.')
                ->assertSee(self::JUDUL_1)
                ->assertSee('Draf Daur Ulang')
                ->assertSee('20 Nov 2026');
            $this->jeda($browser, 1500);

            $browser->screenshot('pbi35-admin-kelola-artikel');
        });
    }

    public function test_pbi35_tc10_admin_menambah_artikel_dan_terbit_untuk_tamu(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);
            $browser->waitForLocation('/admin')->visit('/admin/artikel')->waitFor('@article-add')
                ->click('@article-add')->waitForLocation('/admin/artikel/create');
            $this->jeda($browser);

            $browser->type('title', 'Hemat Air di Kos');
            $this->jeda($browser, 300);
            $browser->type('excerpt', 'Kebiasaan kecil untuk menghemat air.');
            $this->jeda($browser, 300);
            $browser->type('content', 'Matikan keran saat menyikat gigi.');
            $this->jeda($browser, 300);
            $browser->select('status', 'terbit')->click('@article-save')
                ->waitForLocation('/admin/artikel')
                ->assertSeeIn('@flash-success', 'Artikel berhasil diterbitkan.')
                ->assertSee('Hemat Air di Kos');
            $this->jeda($browser, 1500);

            // Langsung tampil untuk tamu (setelah keluar).
            $this->keluar($browser);
            $browser->waitForLocation('/login')->visit('/artikel')->waitFor('@article-link-hemat-air-di-kos')
                ->assertSee('Hemat Air di Kos');
            $this->jeda($browser);
        });
    }

    public function test_pbi35_tc11_draf_tidak_tampil_untuk_mahasiswa(): void
    {
        $admin = $this->admin();
        $mahasiswa = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($admin, $mahasiswa) {
            $this->masuk($browser, $admin);
            $browser->waitForLocation('/admin')->visit('/admin/artikel/create')->waitFor('#title');
            $browser->type('title', 'Draf Rahasia')->type('content', 'Belum siap tayang.')
                ->select('status', 'draf')->click('@article-save')
                ->waitForLocation('/admin/artikel')
                ->assertSeeIn('@flash-success', 'Artikel berhasil disimpan sebagai draf.')
                ->assertSee('Draf Rahasia');
            $this->jeda($browser, 1000);

            $this->keluar($browser);
            $browser->waitForLocation('/login');
            $this->masuk($browser, $mahasiswa);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitFor('@article-empty')
                ->assertDontSee('Draf Rahasia');
            $browser->visit('/artikel/draf-rahasia')->assertDontSee('Belum siap tayang.');
            $this->jeda($browser);
        });
    }

    public function test_pbi35_tc12_admin_mengubah_artikel(): void
    {
        $admin = $this->admin();
        $this->artikelTerbit($admin);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);
            $browser->waitForLocation('/admin')->visit('/admin/artikel')->waitFor('@article-edit-'.self::SLUG_1)
                ->click('@article-edit-'.self::SLUG_1)->waitFor('#title');
            $this->jeda($browser);

            $browser->clear('title')->type('title', 'Judul Setelah Diubah');
            $this->jeda($browser, 300);
            $browser->clear('content')->type('content', 'Isi yang sudah diperbarui.')
                ->click('@article-save')
                ->waitForLocation('/admin/artikel')
                ->assertSeeIn('@flash-success', 'Artikel berhasil diperbarui.')
                ->assertSee('Judul Setelah Diubah');
            $this->jeda($browser, 1000);

            $browser->visit('/artikel/'.self::SLUG_1)
                ->assertSeeIn('@article-title', 'Judul Setelah Diubah')
                ->assertSeeIn('@article-content', 'Isi yang sudah diperbarui.')
                ->assertSeeIn('@article-date', '20 Nov 2026');
            $this->jeda($browser);
        });
    }

    public function test_pbi35_tc13_admin_menghapus_artikel(): void
    {
        $admin = $this->admin();
        $this->artikelTerbit($admin);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);
            $browser->waitForLocation('/admin')->visit('/admin/artikel')->waitFor('@article-delete-'.self::SLUG_1);
            $this->jeda($browser);

            $browser->click('@article-delete-'.self::SLUG_1)->acceptDialog()
                ->waitForLocation('/admin/artikel')
                ->assertSeeIn('@flash-success', 'Artikel berhasil dihapus.')
                ->assertDontSee(self::JUDUL_1)
                ->assertPresent('@admin-article-empty');
            $this->jeda($browser, 1000);

            $browser->visit('/artikel')->waitFor('@article-empty')->assertDontSee(self::JUDUL_1);
            $this->jeda($browser);
        });
    }

    public function test_pbi35_tc14_form_artikel_menolak_judul_dan_isi_kosong(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);
            $browser->waitForLocation('/admin')->visit('/admin/artikel/create')->waitFor('#title');
            $this->jeda($browser);

            $browser->click('@article-save')
                ->waitFor('@error-title')
                ->assertSeeIn('@error-title', 'Judul artikel wajib diisi.')
                ->assertSeeIn('@error-content', 'Isi artikel wajib diisi.');
            $this->jeda($browser, 1500);

            $browser->screenshot('pbi35-admin-form-artikel-error');
        });
    }

    public function test_pbi35_tc15_tamu_dan_mahasiswa_tidak_bisa_membuka_kelola_artikel(): void
    {
        $this->artikelTerbit($this->admin());
        $mahasiswa = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            // Tamu diarahkan ke login.
            $browser->visit('/admin/artikel')->waitForLocation('/login');
            $this->jeda($browser);

            // Setelah login, mahasiswa dibawa kembali ke alamat tadi dan mendapat 403.
            $this->masuk($browser, $mahasiswa);
            $browser->waitForText('403')
                ->assertDontSee('Kelola artikel.');
            $this->jeda($browser, 1500);
        });
    }
}
