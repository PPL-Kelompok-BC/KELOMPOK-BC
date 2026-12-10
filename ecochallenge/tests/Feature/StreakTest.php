<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Challenge;
use App\Models\Claim;
use App\Models\Streak;
use App\Models\StreakFreeze;
use App\Models\User;
use App\Services\ClaimPhotoService;
use App\Services\StreakService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * PBI-26 (SCRUM-35, gabungan PBI-27): streak harian sesuai rumus subbab 2.2.4 proposal.
 * Nama tes mengikuti ID test case di kartu Jira (TC-26-01 s.d. TC-26-11).
 */
class StreakTest extends TestCase
{
    use RefreshDatabase;

    private int $foto = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
        Storage::fake(ClaimPhotoService::DISK);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /** Bekukan "sekarang" pada jam tertentu WIB. */
    private function sekarang(string $waktuWib): void
    {
        $t = CarbonImmutable::parse($waktuWib, 'Asia/Jakarta');
        Carbon::setTestNow($t);
        CarbonImmutable::setTestNow($t);
    }

    private function mahasiswa(array $streak = [], string $username = 'rani.hijau'): User
    {
        $user = User::factory()->create([
            'username' => $username,
            'email' => $username.'@example.com',
            'role' => User::ROLE_MAHASISWA,
        ]);

        // Sama seperti registrasi (PBI-03): satu baris streak per mahasiswa.
        Streak::create(array_merge(['user_id' => $user->id, 'current_streak' => 0, 'longest_streak' => 0], $streak));

        return $user;
    }

    private function challenge(string $judul = 'Pisahkan Sampah', int $poin = 10): Challenge
    {
        $category = Category::create(['name' => 'Uji '.uniqid(), 'description' => 'Kategori uji']);

        return Challenge::create([
            'category_id' => $category->id,
            'title' => $judul,
            'description' => 'Deskripsi',
            'difficulty' => 'mudah',
            'points' => $poin,
            'is_active' => true,
            'proof_criteria' => 'Foto bukti',
            'estimated_co2e_gram' => 250,
        ]);
    }

    /** Kirim bukti lewat alur sungguhan UC-06. Ukuran foto dibedakan agar hash-nya tidak sama. */
    private function kirimBukti(User $user, Challenge $challenge)
    {
        $this->foto++;

        return $this->actingAs($user)->post(route('claims.store', $challenge), [
            'photo' => UploadedFile::fake()->image('bukti.jpg', 300 + $this->foto, 200 + $this->foto),
        ]);
    }

    private function streakOf(User $user): Streak
    {
        return Streak::where('user_id', $user->id)->sole();
    }

    private function freeze(string $tanggal): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        StreakFreeze::create(['freeze_date' => $tanggal, 'reason' => 'Server tidak bisa diakses', 'marked_by' => $admin->id]);
    }

    private function resetMissed(string $hariIni): void
    {
        $this->artisan('streak:reset-missed', ['--tanggal' => $hariIni])->assertSuccessful();
    }

    // ---------------------------------------------------------------- Alur A: saat klaim diterima

    /** TC-26-01: klaim hari ini setelah klaim kemarin menaikkan streak 3 → 4, dan dashboard menampilkannya. */
    public function test_tc26_01_streak_bertambah_pada_hari_baru_dan_tampil_di_dashboard(): void
    {
        $this->sekarang('2026-12-02 10:00');
        $saya = $this->mahasiswa(['current_streak' => 3, 'longest_streak' => 3, 'last_active_date' => '2026-12-01']);

        $this->kirimBukti($saya, $this->challenge())->assertRedirect();

        $streak = $this->streakOf($saya);
        $this->assertSame(4, $streak->current_streak);
        $this->assertSame(4, $streak->longest_streak);
        $this->assertSame('2026-12-02', $streak->last_active_date->toDateString());

        // Hasil Klaim (M-07) dan dashboard (M-04) menampilkan streak berjalan dan terpanjang.
        $this->actingAs($saya)->get(route('claims.show', Claim::query()->sole()))
            ->assertSeeText('Streak')->assertSeeText('4 hari')->assertSeeText('Terpanjang 4 hari');
        $this->actingAs($saya)->get(route('dashboard'))
            ->assertSeeText('4 hari')->assertSeeText('Terpanjang 4 hari');
    }

    /** TC-26-02: klaim kedua di hari yang sama tidak menaikkan streak. */
    public function test_tc26_02_klaim_kedua_di_hari_yang_sama_tidak_menaikkan_streak(): void
    {
        $this->sekarang('2026-12-02 09:00');
        $saya = $this->mahasiswa(['current_streak' => 3, 'longest_streak' => 3, 'last_active_date' => '2026-12-01']);

        $this->kirimBukti($saya, $this->challenge('Pisahkan Sampah'));
        $this->assertSame(4, $this->streakOf($saya)->current_streak);

        $this->sekarang('2026-12-02 15:00');
        $this->kirimBukti($saya, $this->challenge('Bawa Tumbler'));

        $this->assertSame(2, Claim::where('status', Claim::STATUS_APPROVED)->count());
        $this->assertSame(4, $this->streakOf($saya)->current_streak);
        $this->assertSame(4, $this->streakOf($saya)->longest_streak);
    }

    /** TC-26-03: L = Selasa, Rabu tanggal freeze, klaim Kamis → streak bertambah (Tabel 2.4 hari 4). */
    public function test_tc26_03_hari_di_antaranya_tanggal_freeze_streak_tetap_bertambah(): void
    {
        $this->freeze('2026-12-02'); // Rabu
        $this->sekarang('2026-12-03 08:00'); // Kamis
        $saya = $this->mahasiswa(['current_streak' => 2, 'longest_streak' => 2, 'last_active_date' => '2026-12-01']); // Selasa

        $this->kirimBukti($saya, $this->challenge());

        $this->assertSame(3, $this->streakOf($saya)->current_streak);
        $this->assertSame(3, $this->streakOf($saya)->longest_streak);
    }

    /** TC-26-04: ada hari terlewat tanpa freeze → streak mulai lagi dari 1, longest tetap. */
    public function test_tc26_04_hari_terlewat_tanpa_freeze_streak_mulai_dari_satu(): void
    {
        $this->sekarang('2026-12-03 08:00');
        $saya = $this->mahasiswa(['current_streak' => 4, 'longest_streak' => 4, 'last_active_date' => '2026-12-01']);

        $this->kirimBukti($saya, $this->challenge());

        $this->assertSame(1, $this->streakOf($saya)->current_streak);
        $this->assertSame(4, $this->streakOf($saya)->longest_streak);
    }

    /** TC-26-05: klaim pertama mahasiswa baru → current 1, longest 1. */
    public function test_tc26_05_klaim_pertama_memulai_streak(): void
    {
        $this->sekarang('2026-12-02 08:00');
        $saya = $this->mahasiswa();

        $this->kirimBukti($saya, $this->challenge());

        $streak = $this->streakOf($saya);
        $this->assertSame([1, 1, '2026-12-02'], [$streak->current_streak, $streak->longest_streak, $streak->last_active_date->toDateString()]);
    }

    /** Baris streak yang belum ada (mis. akun lama) dibuat otomatis saat klaim pertama. */
    public function test_baris_streak_dibuat_bila_belum_ada(): void
    {
        $this->sekarang('2026-12-02 08:00');
        $saya = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $this->kirimBukti($saya, $this->challenge());

        $this->assertSame(1, $this->streakOf($saya)->current_streak);
    }

    /** TC-26-06: klaim pukul 00.30 WIB (masih tanggal sebelumnya di UTC) dihitung tanggal WIB. */
    public function test_tc26_06_batas_tanggal_memakai_wib(): void
    {
        $this->sekarang('2026-12-02 00:30'); // = 2026-12-01 17:30 UTC
        $saya = $this->mahasiswa(['current_streak' => 1, 'longest_streak' => 1, 'last_active_date' => '2026-12-01']);

        $this->kirimBukti($saya, $this->challenge());

        $streak = $this->streakOf($saya);
        $this->assertSame('2026-12-02', $streak->last_active_date->toDateString());
        $this->assertSame(2, $streak->current_streak);
    }

    /** Alur alternatif: bila penyimpanan streak gagal, klaim dan poin ikut dibatalkan. */
    public function test_streak_gagal_disimpan_klaim_dan_poin_ikut_dibatalkan(): void
    {
        $this->sekarang('2026-12-02 08:00');
        $saya = $this->mahasiswa(['current_streak' => 3, 'longest_streak' => 3, 'last_active_date' => '2026-12-01']);
        $saya->update(['total_points' => 20]);

        Streak::saving(function () {
            throw new RuntimeException('penyimpanan streak gagal');
        });

        $this->kirimBukti($saya, $this->challenge())
            ->assertSessionHasErrors(['photo' => 'Klaim gagal disimpan. Silakan coba lagi.']);

        $this->assertSame(0, Claim::count());
        $this->assertSame(20, $saya->fresh()->total_points);
        $this->assertSame(3, $this->streakOf($saya)->current_streak);
    }

    // ---------------------------------------------------------------- Alur B: Scheduler 00.05 WIB

    /** TC-26-07: kemarin tidak ada klaim dan bukan freeze → current 0, longest tetap. */
    public function test_tc26_07_scheduler_kemarin_tidak_ada_klaim_streak_menjadi_nol(): void
    {
        $saya = $this->mahasiswa(['current_streak' => 4, 'longest_streak' => 4, 'last_active_date' => '2026-12-01']);

        $this->resetMissed('2026-12-03'); // kemarin = 2 Des, tidak ada klaim

        $this->assertSame(0, $this->streakOf($saya)->current_streak);
        $this->assertSame(4, $this->streakOf($saya)->longest_streak);

        // Dashboard menampilkan 0 setelah perintah reset dijalankan.
        $this->sekarang('2026-12-03 08:00');
        $this->actingAs($saya)->get(route('dashboard'))->assertSeeText('0 hari')->assertSeeText('Terpanjang 4 hari');
    }

    /** TC-26-08: kemarin tanggal freeze → streak tidak berubah (Tabel 2.4 hari 3). */
    public function test_tc26_08_scheduler_kemarin_tanggal_freeze_streak_tetap(): void
    {
        $this->freeze('2026-12-02');
        $saya = $this->mahasiswa(['current_streak' => 2, 'longest_streak' => 2, 'last_active_date' => '2026-12-01']);

        $this->resetMissed('2026-12-03');

        $this->assertSame(2, $this->streakOf($saya)->current_streak);
    }

    /** TC-26-09: kemarin tanggal aktif → streak tidak berubah. */
    public function test_tc26_09_scheduler_kemarin_tanggal_aktif_streak_tetap(): void
    {
        $saya = $this->mahasiswa(['current_streak' => 3, 'longest_streak' => 3, 'last_active_date' => '2026-12-02']);

        $this->resetMissed('2026-12-03');

        $this->assertSame(3, $this->streakOf($saya)->current_streak);
    }

    /** TC-26-10: perintah dijalankan dua kali untuk tanggal yang sama → hasil sama. */
    public function test_tc26_10_scheduler_dijalankan_dua_kali_hasilnya_sama(): void
    {
        $putus = $this->mahasiswa(['current_streak' => 4, 'longest_streak' => 5, 'last_active_date' => '2026-12-01'], 'putus');
        $aman = $this->mahasiswa(['current_streak' => 3, 'longest_streak' => 3, 'last_active_date' => '2026-12-02'], 'aman');

        $this->resetMissed('2026-12-03');
        $pertama = [$this->streakOf($putus)->toArray(), $this->streakOf($aman)->toArray()];

        $this->resetMissed('2026-12-03');
        $kedua = [$this->streakOf($putus)->toArray(), $this->streakOf($aman)->toArray()];

        $this->assertSame([0, 5, 3, 3], [$pertama[0]['current_streak'], $pertama[0]['longest_streak'], $pertama[1]['current_streak'], $pertama[1]['longest_streak']]);
        $this->assertEquals($pertama, $kedua);
    }

    /** TC-26-11: perintah reset terjadwal pukul 00:05 zona Asia/Jakarta. */
    public function test_tc26_11_perintah_reset_terjadwal_pukul_0005_wib(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command ?? '', 'streak:reset-missed'));

        $this->assertCount(1, $events);
        $event = $events->first();
        $this->assertSame('5 0 * * *', $event->expression);
        $tz = $event->timezone instanceof \DateTimeZone ? $event->timezone->getName() : $event->timezone;
        $this->assertSame('Asia/Jakarta', $tz);
    }

    /** Klaim setelah tengah malam tidak ikut diatur ulang oleh Scheduler pukul 00.05. */
    public function test_scheduler_tidak_mengatur_ulang_streak_yang_baru_dimulai_hari_ini(): void
    {
        $saya = $this->mahasiswa(['current_streak' => 1, 'longest_streak' => 4, 'last_active_date' => '2026-12-03']);

        $this->resetMissed('2026-12-03');

        $this->assertSame(1, $this->streakOf($saya)->current_streak);
    }

    /** Bila Scheduler belum berjalan, streak yang sudah terputus tetap ditampilkan 0. */
    public function test_tampilan_streak_nol_bila_sudah_terputus_walau_scheduler_belum_berjalan(): void
    {
        $saya = $this->mahasiswa(['current_streak' => 4, 'longest_streak' => 4, 'last_active_date' => '2026-12-01']);

        $ringkasan = app(StreakService::class)->summaryFor($saya, CarbonImmutable::parse('2026-12-03', 'Asia/Jakarta'));

        $this->assertSame(['current' => 0, 'longest' => 4], $ringkasan);
    }
}
