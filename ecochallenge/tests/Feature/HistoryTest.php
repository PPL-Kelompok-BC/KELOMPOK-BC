<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Challenge;
use App\Models\Claim;
use App\Models\Streak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** PBI-32 s.d. PBI-34: riwayat aktivitas (TC-32-01 s.d. TC-32-08, Jira SCRUM-41). */
class HistoryTest extends TestCase
{
    use RefreshDatabase;

    private const ALASAN = 'Foto tidak sesuai kriteria';

    private User $a;

    private User $b;

    /** @var array<int, Claim> klaim milik A sesuai data uji Jira: nomor 1, 2, 3 */
    private array $klaimA;

    private Claim $klaimB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-12-05 10:00:00');

        $this->a = $this->mahasiswa('mhs.a', 30);
        $this->b = $this->mahasiswa('mhs.b', 99);

        Streak::updateOrCreate(['user_id' => $this->a->id], [
            'current_streak' => 2, 'longest_streak' => 2, 'last_active_date' => today(),
        ]);

        $this->klaimA = [
            1 => $this->klaim($this->a, 'Berjalan Kaki ke Kampus', '2026-12-01', 20, 500),
            2 => $this->klaim($this->a, 'Bawa Tumbler', '2026-12-02', 10, 200),
            // Dibatalkan: poin dan emisi sengaja tetap tersimpan untuk memastikan tidak ikut dihitung.
            3 => $this->klaim($this->a, 'Hemat Listrik', '2026-12-03', 15, 100, Claim::STATUS_REJECTED, self::ALASAN),
        ];
        $this->klaimB = $this->klaim($this->b, 'Pilah Sampah Milik B', '2026-12-04', 99, 900);
    }

    private function mahasiswa(string $username, int $poin): User
    {
        return User::factory()->create([
            'username' => $username,
            'email' => $username.'@student.telkomuniversity.ac.id',
            'role' => User::ROLE_MAHASISWA,
            'total_points' => $poin,
        ]);
    }

    private function klaim(User $user, string $judul, string $tanggal, int $poin, int $gram,
        string $status = Claim::STATUS_APPROVED, ?string $alasan = null): Claim
    {
        $kategori = Category::firstOrCreate(['name' => 'Energi']);
        $challenge = Challenge::create([
            'category_id' => $kategori->id,
            'created_by' => $user->id,
            'title' => $judul,
            'description' => 'Deskripsi',
            'difficulty' => 'mudah',
            'points' => $poin,
            'is_active' => true,
            'proof_criteria' => 'Foto',
            'estimated_co2e_gram' => $gram,
            'emission_source' => 'Contoh',
        ]);

        return Claim::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'claim_date' => $tanggal,
            'status' => $status,
            'points_awarded' => $poin,
            'co2e_awarded_gram' => $gram,
            'cancel_reason' => $alasan,
        ]);
    }

    /** Teks satu baris klaim saja, tanpa tag HTML. */
    private function baris(string $html, Claim $claim): string
    {
        $this->assertSame(1, preg_match('/<li data-claim="'.$claim->id.'".*?<\/li>/s', $html, $cocok), 'Baris klaim tidak ditemukan.');

        return trim(preg_replace('/\s+/', ' ', strip_tags($cocok[0])));
    }

    private function riwayat(User $user, string $url = '/claims')
    {
        return $this->actingAs($user)->get($url)->assertOk();
    }

    public function test_tc32_01_daftar_klaim_terbaru_di_atas_dengan_tanggal_poin_emisi_status(): void
    {
        $respons = $this->riwayat($this->a)
            ->assertSeeInOrder(['Hemat Listrik', 'Bawa Tumbler', 'Berjalan Kaki ke Kampus']);

        $baris = $this->baris($respons->getContent(), $this->klaimA[1]);
        foreach (['Berjalan Kaki ke Kampus', '01 Des 2026', '20 poin', '500 g CO₂e', 'Diterima'] as $teks) {
            $this->assertStringContainsString($teks, $baris);
        }
    }

    public function test_tc32_02_klaim_dibatalkan_menampilkan_status_dan_alasan(): void
    {
        $baris = $this->baris($this->riwayat($this->a)->getContent(), $this->klaimA[3]);

        $this->assertStringContainsString('Dibatalkan', $baris);
        $this->assertStringContainsString(self::ALASAN, $baris);
        $this->assertStringContainsString('0 poin', $baris);
    }

    /**
     * Total emisi di dashboard baru ada setelah PBI-29 (Najmi) masuk main, jadi yang dibandingkan
     * dengan dashboard di sini adalah poin dan streak.
     */
    public function test_tc32_03_ringkasan_sama_dengan_dashboard(): void
    {
        $riwayat = $this->riwayat($this->a);
        $ringkasan = $riwayat->viewData('summary');

        $this->assertSame(30, $ringkasan['points']);
        $this->assertSame(2, $ringkasan['streak']);
        $this->assertSame(700, $ringkasan['co2e_gram']);
        $riwayat->assertSee('700 g')->assertSee('2 hari');

        $dashboard = $this->actingAs($this->a)->get('/dashboard')->assertOk();
        $this->assertSame($ringkasan['points'], $dashboard->viewData('points'));
        $dashboard->assertSee('2 hari');
    }

    public function test_tc32_04_tamu_diarahkan_ke_login(): void
    {
        $this->get('/claims')
            ->assertStatus(302)
            ->assertRedirect(route('login'))
            ->assertDontSee('Berjalan Kaki ke Kampus');
    }

    public function test_tc32_05_tanpa_klaim_menampilkan_pesan_dan_total_nol(): void
    {
        $c = $this->mahasiswa('mhs.c', 0);

        $respons = $this->riwayat($c)->assertSee('Belum ada aktivitas');

        $this->assertSame(['points' => 0, 'streak' => 0, 'co2e_gram' => 0], $respons->viewData('summary'));
    }

    public function test_tc32_06_klaim_diterima_tidak_menampilkan_alasan(): void
    {
        // Sekalipun ada sisa teks alasan di basis data, klaim Diterima tidak menampilkannya.
        $this->klaimA[2]->update(['cancel_reason' => 'Sisa alasan lama']);

        $html = $this->riwayat($this->a)->getContent();

        foreach ([1, 2] as $nomor) {
            $baris = $this->baris($html, $this->klaimA[$nomor]);
            $this->assertStringNotContainsString('Alasan', $baris);
            $this->assertStringNotContainsString('Sisa alasan lama', $baris);
        }
    }

    public function test_tc32_07_parameter_url_tidak_membuka_riwayat_akun_lain(): void
    {
        $this->riwayat($this->a, '/claims?user_id='.$this->b->id)
            ->assertSee('Berjalan Kaki ke Kampus')
            ->assertDontSee('Pilah Sampah Milik B');

        // TC-32-07: ditolak dengan 403 atau 404. Aplikasi memakai 404 agar klaim orang lain tidak terungkap.
        $this->actingAs($this->a)->get('/claims/'.$this->klaimB->id)->assertNotFound();
    }

    public function test_tc32_08_total_tidak_menghitung_klaim_dibatalkan(): void
    {
        $ringkasan = $this->riwayat($this->a)->viewData('summary');

        $this->assertSame(30, $ringkasan['points']);
        $this->assertSame(700, $ringkasan['co2e_gram']);
    }
}
