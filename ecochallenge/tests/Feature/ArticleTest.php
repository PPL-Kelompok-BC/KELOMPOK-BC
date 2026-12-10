<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** PBI-35: artikel edukasi (TC-35-01 s.d. TC-35-08, Jira SCRUM-44). */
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

    public function test_tc35_04_tamu_diarahkan_ke_login(): void
    {
        $this->artikel1();

        foreach (['/artikel', '/artikel/mulai-hidup-ramah-lingkungan'] as $url) {
            $this->get($url)
                ->assertStatus(302)
                ->assertRedirect(route('login'))
                ->assertDontSee('Mulailah dari menghemat listrik.');
        }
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
