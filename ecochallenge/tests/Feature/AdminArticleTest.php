<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** PBI-35 (tambahan): admin mengelola artikel (TC-35-09 s.d. TC-35-15, Jira SCRUM-44). */
class AdminArticleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-11-30 10:00:00');

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
    }

    private function dataForm(array $atribut = []): array
    {
        return array_merge([
            'title' => 'Hemat Air di Kos',
            'excerpt' => 'Kebiasaan kecil untuk menghemat air.',
            'content' => 'Matikan keran saat menyikat gigi.',
            'status' => 'terbit',
        ], $atribut);
    }

    private function artikelTerbit(string $judul = 'Mulai Hidup Ramah Lingkungan dari Kebiasaan Kecil', string $slug = 'mulai-hidup-ramah-lingkungan', string $tanggal = '2026-11-20 09:00:00'): Article
    {
        return Article::factory()->create([
            'author_id' => $this->admin->id,
            'title' => $judul,
            'slug' => $slug,
            'published_at' => $tanggal,
        ]);
    }

    private function artikelDraf(string $judul = 'Draf Daur Ulang', string $slug = 'draf-daur-ulang'): Article
    {
        return Article::factory()->draft()->create(['author_id' => $this->admin->id, 'title' => $judul, 'slug' => $slug]);
    }

    public function test_tc35_09_admin_melihat_semua_artikel_termasuk_draf(): void
    {
        $this->artikelTerbit('Artikel Lama', 'artikel-lama', '2026-11-10 09:00:00');
        $this->artikelTerbit('Artikel Baru', 'artikel-baru', '2026-11-22 09:00:00');
        $this->artikelDraf();

        $this->actingAs($this->admin)->get('/admin/artikel')
            ->assertOk()
            ->assertSee('Kelola artikel.')
            ->assertSeeInOrder(['Artikel Baru', 'Artikel Lama'])
            ->assertSee('Draf Daur Ulang')
            ->assertSee('Terbit')
            ->assertSee('Draf')
            ->assertSee('22 Nov 2026')
            ->assertSee('Ubah')
            ->assertSee('Hapus');
    }

    public function test_tc35_09_daftar_kosong_menampilkan_pesan(): void
    {
        $this->actingAs($this->admin)->get('/admin/artikel')
            ->assertOk()
            ->assertSee('Belum ada artikel');
    }

    public function test_tc35_10_admin_menambah_artikel_dan_menerbitkannya(): void
    {
        $this->actingAs($this->admin)->post('/admin/artikel', $this->dataForm())
            ->assertRedirect(route('admin.articles.index'))
            ->assertSessionHas('success', 'Artikel berhasil diterbitkan.');

        $this->assertDatabaseHas('articles', [
            'title' => 'Hemat Air di Kos',
            'slug' => 'hemat-air-di-kos',
            'author_id' => $this->admin->id,
            'is_published' => true,
            'published_at' => '2026-11-30 10:00:00',
        ]);

        $this->get('/admin/artikel')->assertSee('Hemat Air di Kos');

        // Langsung tampil untuk mahasiswa dan tamu.
        $this->get('/artikel')->assertOk()->assertSee('Hemat Air di Kos');
        auth()->logout();
        $this->get('/artikel')->assertOk()->assertSee('Hemat Air di Kos');
        $this->get('/artikel/hemat-air-di-kos')->assertOk()->assertSee('Matikan keran saat menyikat gigi.');
    }

    public function test_tc35_10_ringkasan_boleh_kosong(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/artikel', $this->dataForm(['excerpt' => '']))
            ->assertRedirect(route('admin.articles.index'));

        $this->assertDatabaseHas('articles', ['slug' => 'hemat-air-di-kos', 'excerpt' => null]);
    }

    public function test_tc35_11_admin_menyimpan_artikel_sebagai_draf(): void
    {
        $this->actingAs($this->admin)->post('/admin/artikel', $this->dataForm(['status' => 'draf']))
            ->assertRedirect(route('admin.articles.index'))
            ->assertSessionHas('success', 'Artikel berhasil disimpan sebagai draf.');

        $this->assertDatabaseHas('articles', [
            'slug' => 'hemat-air-di-kos',
            'is_published' => false,
            'published_at' => null,
        ]);

        $this->get('/admin/artikel')->assertSee('Hemat Air di Kos')->assertSee('Draf');

        $this->actingAs($this->mahasiswa)->get('/artikel')->assertOk()->assertDontSee('Hemat Air di Kos');
        $this->get('/artikel/hemat-air-di-kos')->assertNotFound();
    }

    public function test_tc35_12_admin_mengubah_artikel_terbit_dan_tanggal_terbit_tetap(): void
    {
        $artikel = $this->artikelTerbit();

        $this->actingAs($this->admin)->get("/admin/artikel/{$artikel->id}/edit")
            ->assertOk()
            ->assertSee('Mulai Hidup Ramah Lingkungan dari Kebiasaan Kecil');

        $this->put("/admin/artikel/{$artikel->id}", $this->dataForm(['title' => 'Judul Baru', 'content' => 'Isi baru artikel.']))
            ->assertRedirect(route('admin.articles.index'))
            ->assertSessionHas('success', 'Artikel berhasil diperbarui.');

        $artikel->refresh();
        $this->assertSame('Judul Baru', $artikel->title);
        $this->assertSame('mulai-hidup-ramah-lingkungan', $artikel->slug, 'Alamat artikel tidak berubah saat judul diubah.');
        $this->assertSame('2026-11-20 09:00:00', $artikel->published_at->toDateTimeString());

        $this->get('/artikel/mulai-hidup-ramah-lingkungan')->assertOk()->assertSee('Judul Baru')->assertSee('Isi baru artikel.');
    }

    public function test_tc35_12_draf_yang_diterbitkan_mendapat_tanggal_hari_ini(): void
    {
        $draf = $this->artikelDraf();

        $this->actingAs($this->admin)
            ->put("/admin/artikel/{$draf->id}", $this->dataForm(['title' => 'Draf Daur Ulang', 'status' => 'terbit']))
            ->assertRedirect(route('admin.articles.index'));

        $draf->refresh();
        $this->assertTrue($draf->is_published);
        $this->assertSame('2026-11-30 10:00:00', $draf->published_at->toDateTimeString());
        $this->get('/artikel/draf-daur-ulang')->assertOk();
    }

    public function test_tc35_12_artikel_terbit_bisa_dikembalikan_menjadi_draf(): void
    {
        $artikel = $this->artikelTerbit();

        $this->actingAs($this->admin)
            ->put("/admin/artikel/{$artikel->id}", $this->dataForm(['status' => 'draf']))
            ->assertRedirect(route('admin.articles.index'));

        $this->assertDatabaseHas('articles', ['id' => $artikel->id, 'is_published' => false, 'published_at' => null]);
        $this->get('/artikel/mulai-hidup-ramah-lingkungan')->assertNotFound();
    }

    public function test_tc35_13_admin_menghapus_artikel(): void
    {
        $artikel = $this->artikelTerbit();

        $this->actingAs($this->admin)->delete("/admin/artikel/{$artikel->id}")
            ->assertRedirect(route('admin.articles.index'))
            ->assertSessionHas('success', 'Artikel berhasil dihapus.');

        $this->assertDatabaseMissing('articles', ['id' => $artikel->id]);
        $this->get('/admin/artikel')->assertDontSee('Mulai Hidup Ramah Lingkungan');
        $this->get('/artikel')->assertDontSee('Mulai Hidup Ramah Lingkungan');
        $this->get('/artikel/mulai-hidup-ramah-lingkungan')->assertNotFound();
    }

    public function test_tc35_14_judul_dan_isi_wajib_diisi(): void
    {
        $this->actingAs($this->admin)
            ->from('/admin/artikel/create')
            ->post('/admin/artikel', $this->dataForm(['title' => '', 'content' => '']))
            ->assertRedirect('/admin/artikel/create')
            ->assertSessionHasErrors([
                'title' => 'Judul artikel wajib diisi.',
                'content' => 'Isi artikel wajib diisi.',
            ]);

        $this->assertDatabaseCount('articles', 0);

        $this->get('/admin/artikel/create')->assertOk();
    }

    public function test_tc35_14_status_harus_terbit_atau_draf(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/artikel', $this->dataForm(['status' => 'lainnya']))
            ->assertSessionHasErrors(['status' => 'Status artikel harus terbit atau draf.']);

        $this->assertDatabaseCount('articles', 0);
    }

    public function test_tc35_14_judul_sama_menghasilkan_alamat_yang_berbeda(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/artikel', $this->dataForm());
        $this->post('/admin/artikel', $this->dataForm());
        $this->post('/admin/artikel', $this->dataForm());

        $this->assertSame(
            ['hemat-air-di-kos', 'hemat-air-di-kos-2', 'hemat-air-di-kos-3'],
            Article::orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_tc35_15_tamu_diarahkan_ke_login(): void
    {
        $artikel = $this->artikelTerbit();

        $this->get('/admin/artikel')->assertRedirect(route('login'));
        $this->get('/admin/artikel/create')->assertRedirect(route('login'));
        $this->post('/admin/artikel', $this->dataForm())->assertRedirect(route('login'));
        $this->put("/admin/artikel/{$artikel->id}", $this->dataForm())->assertRedirect(route('login'));
        $this->delete("/admin/artikel/{$artikel->id}")->assertRedirect(route('login'));

        $this->assertDatabaseCount('articles', 1);
    }

    public function test_tc35_15_mahasiswa_tidak_boleh_mengelola_artikel(): void
    {
        $artikel = $this->artikelTerbit();
        $this->actingAs($this->mahasiswa);

        $this->get('/admin/artikel')->assertForbidden();
        $this->get('/admin/artikel/create')->assertForbidden();
        $this->get("/admin/artikel/{$artikel->id}/edit")->assertForbidden();
        $this->post('/admin/artikel', $this->dataForm())->assertForbidden();
        $this->put("/admin/artikel/{$artikel->id}", $this->dataForm(['title' => 'Diretas']))->assertForbidden();
        $this->delete("/admin/artikel/{$artikel->id}")->assertForbidden();

        $this->assertDatabaseCount('articles', 1);
        $this->assertDatabaseHas('articles', ['id' => $artikel->id, 'title' => 'Mulai Hidup Ramah Lingkungan dari Kebiasaan Kecil']);
    }
}
