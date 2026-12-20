<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI-35: artikel edukasi (TC-35-01 s.d. TC-35-08, Jira SCRUM-44).
 * TC-35-04 diubah: tamu melihat 3 artikel contoh, selebihnya perlu login.
 */
class ArticleTest extends TestCase
{
    use RefreshDatabase;

    private const JUDUL_1 = 'Mulai Hidup Ramah Lingkungan dari Kebiasaan Kecil';

    private const JUDUL_2 = 'Hemat Listrik di Kos';

    private User $admin;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-11-30 10:00:00');

        $this->admin = User::factory()->create(['name' => 'Admin EcoChallenge', 'role' => User::ROLE_ADMIN]);
        $this->mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
    }

    private function artikel(string $judul, string $slug, array $atribut = []): Article
    {
        return Article::factory()->create(array_merge([
            'author_id' => $this->admin->id,
            'title' => $judul,
            'slug' => $slug,
        ], $atribut));
    }

    private function artikel1(): Article
    {
        return $this->artikel(self::JUDUL_1, 'mulai-hidup-ramah-lingkungan', [
            'excerpt' => 'Langkah sederhana membangun kebiasaan ramah lingkungan.',
            'content' => "Mulailah dari menghemat listrik.\nBawa botol minum sendiri dan pilah sampahmu.",
            'published_at' => '2026-11-20 09:00:00',
        ]);
    }

    private function artikel2(): Article
    {
        return $this->artikel(self::JUDUL_2, 'hemat-listrik-di-kos', [
            'excerpt' => 'Kebiasaan kecil, tagihan lebih ringan.',
            'published_at' => '2026-11-22 09:00:00',
        ]);
    }

    private function artikelDraf(): Article
    {
        return $this->artikel('Draf Daur Ulang', 'draf-daur-ulang', ['is_published' => false, 'published_at' => null]);
    }

    public function test_tc35_01_daftar_menampilkan_judul_dan_ringkasan(): void
    {
        $this->artikel1();
        $this->artikel2();

        $this->actingAs($this->mahasiswa)->get('/artikel')
            ->assertOk()
            ->assertSee(self::JUDUL_1)
            ->assertSee('Langkah sederhana membangun kebiasaan ramah lingkungan.')
            ->assertSee(self::JUDUL_2)
            ->assertSee('Kebiasaan kecil, tagihan lebih ringan.');
    }

    public function test_tc35_02_artikel_terbaru_tampil_paling_atas(): void
    {
        $this->artikel1();
        $this->artikel2();

        $this->actingAs($this->mahasiswa)->get('/artikel')
            ->assertSeeInOrder([self::JUDUL_2, self::JUDUL_1]);
    }

    public function test_tc35_03_membaca_judul_tanggal_terbit_dan_isi_lengkap(): void
    {
        $this->artikel1();
        $this->actingAs($this->mahasiswa);

        $this->get('/artikel')->assertSee(route('articles.show', 'mulai-hidup-ramah-lingkungan'), false);

        $this->get('/artikel/mulai-hidup-ramah-lingkungan')
            ->assertOk()
            ->assertSee(self::JUDUL_1)
            ->assertSee('20 Nov 2026')
            ->assertSee('Mulailah dari menghemat listrik.')
            ->assertSee('Bawa botol minum sendiri dan pilah sampahmu.')
            ->assertSee(route('articles.index'), false);
    }

    /** Empat artikel terbit; tanggal terbit makin baru dari Satu ke Empat. */
    private function empatArtikel(): void
    {
        foreach ([
            ['Artikel Satu', 'artikel-satu', '2026-11-10'],
            ['Artikel Dua', 'artikel-dua', '2026-11-12'],
            ['Artikel Tiga', 'artikel-tiga', '2026-11-14'],
            ['Artikel Empat', 'artikel-empat', '2026-11-16'],
        ] as [$judul, $slug, $tanggal]) {
            $this->artikel($judul, $slug, [
                'excerpt' => 'Ringkasan '.$judul.'.',
                'content' => 'Isi lengkap '.$judul.'.',
                'published_at' => $tanggal.' 09:00:00',
            ]);
        }
    }

    public function test_tc35_04_tamu_melihat_tiga_artikel_contoh_dan_ajakan_masuk(): void
    {
        $this->empatArtikel();

        $this->get('/artikel')
            ->assertOk()
            ->assertSeeInOrder(['Artikel Empat', 'Artikel Tiga', 'Artikel Dua'])
            ->assertDontSee('Artikel Satu')
            ->assertSee('Masuk untuk lihat lebih banyak')
            ->assertSee(route('login'), false);
    }

    public function test_tc35_04_tamu_bisa_membaca_artikel_contoh(): void
    {
        $this->empatArtikel();

        $this->get('/artikel/artikel-dua')
            ->assertOk()
            ->assertSee('Artikel Dua')
            ->assertSee('Isi lengkap Artikel Dua.');
    }

    public function test_tc35_04_tamu_membuka_artikel_di_luar_contoh_diarahkan_ke_login(): void
    {
        $this->empatArtikel();

        $this->get('/artikel/artikel-satu')
            ->assertRedirect(route('login'))
            ->assertDontSee('Isi lengkap Artikel Satu.');
    }

    public function test_tc35_04_tamu_melihat_semua_bila_artikel_tidak_lebih_dari_tiga(): void
    {
        $this->artikel1();
        $this->artikel2();

        $this->get('/artikel')
            ->assertOk()
            ->assertSee(self::JUDUL_1)
            ->assertSee(self::JUDUL_2)
            ->assertDontSee('Masuk untuk lihat lebih banyak');
    }

    public function test_tc35_04_tamu_tidak_bisa_membuka_artikel_draf(): void
    {
        $this->artikelDraf();

        $this->get('/artikel/draf-daur-ulang')->assertNotFound();
    }

    public function test_tc35_04_mahasiswa_login_melihat_semua_artikel_tanpa_ajakan_masuk(): void
    {
        $this->empatArtikel();

        $this->actingAs($this->mahasiswa)->get('/artikel')
            ->assertOk()
            ->assertSee('Artikel Satu')
            ->assertSee('Artikel Empat')
            ->assertDontSee('Masuk untuk lihat lebih banyak');

        $this->get('/artikel/artikel-satu')->assertOk()->assertSee('Isi lengkap Artikel Satu.');
    }

    public function test_tc35_05_belum_ada_artikel_menampilkan_pesan_kosong(): void
    {
        $this->actingAs($this->mahasiswa)->get('/artikel')
            ->assertOk()
            ->assertSee('Belum ada artikel');
    }

    public function test_tc35_06_slug_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs($this->mahasiswa)->get('/artikel/tidak-ada')->assertNotFound();
    }

    public function test_tc35_07_artikel_tanpa_ringkasan_memakai_potongan_awal_isi(): void
    {
        $awal = 'Pilah sampah organik dan anorganik sejak dari kamar kos.';
        $akhir = 'Kalimat penutup yang berada jauh di belakang isi artikel.';

        $this->artikel('Memilah Sampah di Kampus', 'memilah-sampah-di-kampus', [
            'excerpt' => null,
            'content' => $awal.' '.str_repeat('Sediakan dua wadah terpisah. ', 12).$akhir,
            'published_at' => '2026-11-18 09:00:00',
        ]);

        $this->actingAs($this->mahasiswa)->get('/artikel')
            ->assertOk()
            ->assertSee('Memilah Sampah di Kampus')
            ->assertSee($awal)
            ->assertDontSee($akhir);
    }

    public function test_tc35_08_artikel_draf_tidak_tampil_dan_tidak_bisa_dibuka(): void
    {
        $this->artikel1();
        $this->artikelDraf();
        $this->actingAs($this->mahasiswa);

        $this->get('/artikel')->assertOk()->assertDontSee('Draf Daur Ulang');
        $this->get('/artikel/draf-daur-ulang')->assertNotFound();
    }
}
