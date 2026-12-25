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
        Article::factory()->draft()->create(['author_id' => $admin->id, 'title' => 'Draf Daur Ulang', 'slug' => 'draf-daur-ulang', 'created_at' => '2026-11-25 09:00:00']);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin);
            $browser->waitForLocation('/admin')->clickLink('Kelola artikel')
                ->waitForLocation('/admin/artikel')
                ->assertSee('Kelola artikel.')
                ->assertSee(self::JUDUL_1)
                ->assertSee('Draf Daur Ulang')
                ->assertSee('20 Nov 2026');

            // Status Terbit atau Draf, serta tombol Ubah dan Hapus, tampil pada tiap artikel.
            $browser->assertSeeIn('[dusk="admin-article-row"][data-slug="'.self::SLUG_1.'"]', 'Terbit')
                ->assertSeeIn('[dusk="admin-article-row"][data-slug="draf-daur-ulang"]', 'Draf')
                ->assertPresent('@article-edit-'.self::SLUG_1)
                ->assertPresent('@article-delete-'.self::SLUG_1)
                ->assertPresent('@article-edit-draf-daur-ulang')
                ->assertPresent('@article-delete-draf-daur-ulang');

            // Terbaru di atas: draf yang dibuat 25 Nov 2026 sebelum artikel terbit 20 Nov 2026.
            $urutan = $browser->script("return [...document.querySelectorAll('[dusk=\"admin-article-row\"]')].map(el => el.dataset.slug);")[0];
            $this->assertSame(['draf-daur-ulang', self::SLUG_1], $urutan);
            $this->jeda($browser, 1500);
            $browser->screenshot('pbi35-tc09-kelola-artikel');
        });
    }

    public function test_pbi35_tc10_admin_menambah_artikel_dan_terbit_untuk_tamu(): void
    {
        $admin = $this->admin();
        $mahasiswa = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($admin, $mahasiswa) {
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
            $browser->screenshot('pbi35-tc10-tambah-artikel-terbit');

            // Langsung tampil untuk tamu (setelah keluar).
            $this->keluar($browser);
            $browser->waitForLocation('/login')->visit('/artikel')->waitFor('@article-link-hemat-air-di-kos')
                ->assertSee('Hemat Air di Kos');
            $this->jeda($browser);

            // Dan untuk mahasiswa.
            $this->masuk($browser, $mahasiswa);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitFor('@article-link-hemat-air-di-kos')
                ->assertSee('Hemat Air di Kos')
                ->assertSee('Kebiasaan kecil untuk menghemat air.');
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
                ->assertSee('Draf Rahasia')
                ->assertSeeIn('[dusk="admin-article-row"][data-slug="draf-rahasia"]', 'Draf');
            $this->jeda($browser, 1000);
            $browser->screenshot('pbi35-tc11-simpan-draf');

            $this->keluar($browser);
            $browser->waitForLocation('/login');
            $this->masuk($browser, $mahasiswa);
            $browser->waitForLocation('/dashboard')->visit('/artikel')->waitFor('@article-empty')
                ->assertDontSee('Draf Rahasia');
            $browser->visit('/artikel/draf-rahasia')->waitForText('404')->assertDontSee('Belum siap tayang.');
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
            $browser->clear('excerpt')->type('excerpt', 'Ringkasan yang sudah diperbarui.');
            $this->jeda($browser, 300);
            $browser->clear('content')->type('content', 'Isi yang sudah diperbarui.')
                ->click('@article-save')
                ->waitForLocation('/admin/artikel')
                ->assertSeeIn('@flash-success', 'Artikel berhasil diperbarui.')
                ->assertSee('Judul Setelah Diubah');
            $this->jeda($browser, 1000);
            $browser->screenshot('pbi35-tc12-ubah-artikel');

            $browser->visit('/artikel/'.self::SLUG_1)
                ->assertSeeIn('@article-title', 'Judul Setelah Diubah')
                ->assertSeeIn('@article-content', 'Isi yang sudah diperbarui.')
                ->assertSeeIn('@article-date', '20 Nov 2026');
            $this->jeda($browser);

            $browser->visit('/artikel')->waitFor('@article-card')->assertSee('Ringkasan yang sudah diperbarui.');
            $this->jeda($browser);

            // Draf yang diterbitkan mendapat tanggal terbit hari itu.
            Article::factory()->draft()->create(['author_id' => $admin->id, 'title' => 'Draf Akan Terbit', 'slug' => 'draf-akan-terbit', 'content' => 'Isi draf.']);
            $browser->visit('/admin/artikel')->waitFor('@article-edit-draf-akan-terbit')
                ->click('@article-edit-draf-akan-terbit')->waitFor('#title')
                ->select('status', 'terbit')->click('@article-save')
                ->waitForLocation('/admin/artikel')
                ->assertSeeIn('@flash-success', 'Artikel berhasil diperbarui.');
            $browser->visit('/artikel/draf-akan-terbit')
                ->assertSeeIn('@article-date', now()->translatedFormat('d M Y'));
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
            $browser->screenshot('pbi35-tc13-hapus-artikel');

            $browser->visit('/artikel')->waitFor('@article-empty')->assertDontSee(self::JUDUL_1);
            $this->jeda($browser);

            $browser->visit('/artikel/'.self::SLUG_1)->waitForText('404')->assertDontSee('Mulailah dari menghemat listrik.');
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
            // Perkecil tampilan supaya kedua pesan kesalahan terlihat dalam satu tangkapan layar.
            $browser->script("document.body.style.zoom = '0.7';");
            $browser->screenshot('pbi35-tc14-validasi-form');

            // Dua artikel berjudul sama tersimpan dengan slug berbeda (akhiran -2).
            foreach ([1, 2] as $ke) {
                $browser->visit('/admin/artikel/create')->waitFor('#title')
                    ->type('title', 'Judul Kembar')
                    ->type('content', 'Isi artikel kembar nomor '.$ke.'.')
                    ->select('status', 'terbit')->click('@article-save')
                    ->waitForLocation('/admin/artikel')->waitFor('@flash-success');
            }
            $this->assertSame(['judul-kembar', 'judul-kembar-2'], Article::where('title', 'Judul Kembar')->orderBy('id')->pluck('slug')->all());
            $this->jeda($browser, 1500);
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
            $browser->screenshot('pbi35-tc15-mahasiswa-403');

            // Permintaan langsung tambah, ubah, dan hapus ditolak (403) dan data tidak berubah.
            $id = Article::first()->id;
            $browser->visit('/artikel');
            $status = $browser->script(<<<JS
                const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
                const kirim = (url, method) => {
                    const x = new XMLHttpRequest();
                    x.open('POST', url, false);
                    x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    x.send(new URLSearchParams({_method: method, _token: token, title: 'Diretas', content: 'Diretas', status: 'terbit'}).toString());
                    return x.status;
                };
                return [kirim('/admin/artikel', 'POST'), kirim('/admin/artikel/$id', 'PUT'), kirim('/admin/artikel/$id', 'DELETE')];
                JS)[0];
            $this->assertSame([403, 403, 403], $status);
            $this->assertSame(1, Article::count());
            $this->assertSame(self::JUDUL_1, Article::first()->title);
        });
    }
}
