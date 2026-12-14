<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Challenge;
use App\Models\Claim;
use App\Models\User;
use App\Services\StreakService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Dashboard mahasiswa: PBI-29 (ringkasan), PBI-30 (challenge belum dikerjakan), PBI-31 (peringatan streak). */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function challenge(array $override = []): Challenge
    {
        $category = Category::firstOrCreate(['name' => 'Energi']);

        return Challenge::create(array_merge([
            'category_id' => $category->id, 'created_by' => User::factory()->create(['role' => 'admin'])->id,
            'title' => 'Matikan lampu', 'description' => 'Deskripsi', 'difficulty' => 'Mudah',
            'points' => 10, 'is_active' => true, 'proof_criteria' => 'Foto lampu',
            'estimated_co2e_gram' => 100, 'emission_source' => 'Contoh',
        ], $override));
    }

    private function claim(User $user, Challenge $challenge, string $status, array $override = []): Claim
    {
        return Claim::create(array_merge([
            'user_id' => $user->id, 'challenge_id' => $challenge->id, 'proof_path' => 'x.jpg',
            'claim_date' => today()->toDateString(), 'status' => $status, 'needs_review' => $status === 'pending',
            'points_awarded' => $status === 'approved' ? $challenge->points : 0,
            'co2e_awarded_gram' => $status === 'approved' ? $challenge->estimated_co2e_gram : 0,
        ], $override));
    }

    private function streak(User $user, int $current): void
    {
        DB::table('streaks')->updateOrInsert(['user_id' => $user->id], [
            'current_streak' => $current, 'longest_streak' => $current,
            'last_active_date' => today()->subDay()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function pukul(string $jam): void
    {
        Carbon::setTestNow(Carbon::parse(today('Asia/Jakarta')->toDateString().' '.$jam, 'Asia/Jakarta'));
    }

    // ---------- PBI-29 ----------

    public function test_pbi29_normal_empat_ringkasan_sesuai_data_klaim_diterima(): void
    {
        $user = User::factory()->create(['total_points' => 120, 'username' => 'aku']);
        User::factory()->create(['total_points' => 300, 'username' => 'juara']);
        $this->streak($user, 4);
        $a = $this->challenge(['title' => 'A', 'estimated_co2e_gram' => 400]);
        $b = $this->challenge(['title' => 'B', 'estimated_co2e_gram' => 850]);
        $this->claim($user, $a, 'approved', ['claim_date' => today()->subDay()->toDateString()]);
        $this->claim($user, $b, 'approved', ['claim_date' => today()->subDays(2)->toDateString()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('120')           // poin
            ->assertSee('4 hari')        // streak
            ->assertSee('#2')            // peringkat
            ->assertSee('1,3 kg');       // 400 + 850 = 1.250 g = 1,25 kg -> dibulatkan 1,3
    }

    public function test_pbi29_eksepsi_klaim_dibatalkan_tidak_dijumlahkan_ke_estimasi_emisi(): void
    {
        $user = User::factory()->create();
        $c = $this->challenge(['estimated_co2e_gram' => 300]);
        $this->claim($user, $c, 'approved', ['claim_date' => today()->subDay()->toDateString()]);
        $this->claim($user, $c, 'rejected', ['claim_date' => today()->subDays(2)->toDateString(), 'co2e_awarded_gram' => 9999, 'cancel_reason' => 'Foto tidak sesuai']);
        $this->claim($user, $c, 'pending', ['claim_date' => today()->subDays(3)->toDateString(), 'co2e_awarded_gram' => 9999]);

        $this->assertSame(300, $user->totalCo2eGram());
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('300 g');
    }

    public function test_pbi29_pengguna_baru_tanpa_streak_dan_klaim_menampilkan_nol(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('0 hari')->assertSee('0 g');
    }

    // ---------- PBI-30 ----------

    public function test_pbi30_normal_challenge_yang_sudah_diklaim_hari_ini_tidak_muncul(): void
    {
        $user = User::factory()->create();
        $sudah = $this->challenge(['title' => 'Sudah Dikirim']);
        $this->challenge(['title' => 'Belum Dikerjakan']);
        $this->claim($user, $sudah, 'pending');

        // Judul "Sudah Dikirim" tetap muncul di Aktivitas terbaru, jadi yang dicek adalah daftar challenge-nya.
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum Dikerjakan')
            ->assertViewHas('todo', fn ($todo) => $todo->pluck('title')->all() === ['Belum Dikerjakan']);
    }

    public function test_pbi30_klaim_kemarin_tidak_menyembunyikan_challenge_hari_ini(): void
    {
        $user = User::factory()->create();
        $c = $this->challenge(['title' => 'Boleh Lagi']);
        $this->claim($user, $c, 'approved', ['claim_date' => today()->subDay()->toDateString()]);

        $this->actingAs($user)->get('/dashboard')->assertSee('Boleh Lagi');
    }

    public function test_pbi30_klaim_mahasiswa_lain_tidak_menyembunyikan_challenge(): void
    {
        $user = User::factory()->create();
        $c = $this->challenge(['title' => 'Milik Bersama']);
        $this->claim(User::factory()->create(), $c, 'approved');

        $this->actingAs($user)->get('/dashboard')->assertSee('Milik Bersama');
    }

    public function test_pbi30_eksepsi_semua_challenge_sudah_diklaim_menampilkan_pesan_selesai(): void
    {
        $user = User::factory()->create();
        $this->claim($user, $this->challenge(['title' => 'Satu']), 'approved');
        $this->claim($user, $this->challenge(['title' => 'Dua']), 'pending');

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()->assertSee('Challenge hari ini selesai')->assertDontSee('Belum ada challenge aktif');
    }

    public function test_pbi30_challenge_nonaktif_tidak_ditampilkan(): void
    {
        $user = User::factory()->create();
        $this->challenge(['title' => 'Mati', 'is_active' => false]);

        $this->actingAs($user)->get('/dashboard')->assertDontSee('Mati')->assertSee('Belum ada challenge aktif');
    }

    // ---------- PBI-31 ----------

    public function test_pbi31_normal_pukul_1800_streak_3_belum_ada_klaim_peringatan_tampil(): void
    {
        $this->pukul('18:00:00');
        $user = User::factory()->create();
        $this->streak($user, 3);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()->assertSee('Streak 3 harimu hampir terputus');
    }

    public function test_pbi31_sebelum_pukul_1800_peringatan_tidak_tampil(): void
    {
        $this->pukul('17:59:59');
        $user = User::factory()->create();
        $this->streak($user, 3);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('hampir terputus');
    }

    public function test_pbi31_eksepsi_sudah_ada_klaim_diterima_hari_ini_peringatan_tidak_tampil(): void
    {
        $this->pukul('20:30:00');
        $user = User::factory()->create();
        $this->streak($user, 3);
        $this->claim($user, $this->challenge(), 'approved');

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('hampir terputus');
    }

    public function test_pbi31_klaim_masih_menunggu_belum_menghentikan_peringatan(): void
    {
        $this->pukul('20:30:00');
        $user = User::factory()->create();
        $this->streak($user, 3);
        $this->claim($user, $this->challenge(), 'pending');

        $this->actingAs($user)->get('/dashboard')->assertSee('hampir terputus');
    }

    public function test_pbi31_streak_nol_tidak_diperingatkan(): void
    {
        $this->pukul('21:00:00');
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertDontSee('hampir terputus');
    }

    public function test_pbi31_batas_jam_memakai_wib_bukan_utc(): void
    {
        $user = User::factory()->create();
        $this->streak($user, 2);
        $service = app(StreakService::class);

        // 11.00 UTC = 18.00 WIB -> tampil; 10.59 UTC = 17.59 WIB -> belum.
        $this->assertTrue($service->isAtRisk($user, Carbon::parse('2026-11-30 11:00:00', 'UTC')));
        $this->assertFalse($service->isAtRisk($user, Carbon::parse('2026-11-30 10:59:00', 'UTC')));
    }

    // ---------- Akses ----------

    public function test_admin_diarahkan_ke_dashboard_admin_dan_tamu_ke_login(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        auth()->logout();
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
