<?php

namespace Tests\Feature;

use App\Exceptions\ClaimAlreadyReviewedException;
use App\Models\Category;
use App\Models\Challenge;
use App\Models\Claim;
use App\Models\Streak;
use App\Models\StreakFreeze;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\StreakService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

/**
 * PBI-28 (SCRUM-37): streak dihitung ulang saat admin membatalkan klaim (subbab 2.2.4 proposal).
 * Nama tes mengikuti ID test case di kartu Jira (TC-28-01 s.d. TC-28-05).
 */
class StreakRecalculateTest extends TestCase
{
    use RefreshDatabase;

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function sekarang(string $waktuWib): void
    {
        $t = CarbonImmutable::parse($waktuWib, 'Asia/Jakarta');
        Carbon::setTestNow($t);
        CarbonImmutable::setTestNow($t);
    }

    private function mahasiswa(int $poin = 0): User
    {
        return User::factory()->create(['role' => User::ROLE_MAHASISWA, 'total_points' => $poin]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    /** Klaim diterima pada tanggal tertentu (challenge baru tiap klaim, sesuai aturan satu klaim per challenge per hari). */
    private function klaim(User $user, string $tanggal, int $poin = 10): Claim
    {
        $this->urut++;
        $category = Category::create(['name' => 'Uji '.$this->urut, 'description' => 'Kategori uji']);
        $challenge = Challenge::create([
            'category_id' => $category->id,
            'title' => 'Challenge '.$this->urut,
            'description' => 'Deskripsi',
            'difficulty' => 'mudah',
            'points' => $poin,
            'is_active' => true,
            'proof_criteria' => 'Foto bukti',
            'estimated_co2e_gram' => 100,
        ]);

        return Claim::create([
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'bukti/'.$this->urut.'.jpg',
            'photo_hash' => hash('sha256', 'foto-'.$this->urut),
            'needs_review' => false,
            'claim_date' => $tanggal,
            'status' => Claim::STATUS_APPROVED,
            'points_awarded' => $poin,
            'co2e_awarded_gram' => 100,
        ]);
    }

    private function streak(User $user, int $current, int $longest, ?string $last): void
    {
        Streak::updateOrCreate(['user_id' => $user->id], [
            'current_streak' => $current, 'longest_streak' => $longest, 'last_active_date' => $last,
        ]);
    }

    private function streakOf(User $user): Streak
    {
        return Streak::where('user_id', $user->id)->sole();
    }

    private function freeze(string $tanggal): void
    {
        StreakFreeze::create(['freeze_date' => $tanggal, 'reason' => 'Server tidak bisa diakses', 'marked_by' => $this->admin()->id]);
    }

    private function batalkan(Claim $claim): Claim
    {
        return app(ClaimService::class)->cancel($claim, 'Foto tidak sesuai kriteria', $this->admin());
    }

    /** TC-28-01: klaim Senin dan Selasa (current 2); hari Rabu klaim Selasa dibatalkan → current 0, longest 1, L = Senin. */
    public function test_tc28_01_batalkan_satu_satunya_klaim_kemarin_memutus_streak(): void
    {
        $saya = $this->mahasiswa(20);
        $this->klaim($saya, '2026-11-30'); // Senin
        $selasa = $this->klaim($saya, '2026-12-01'); // Selasa
        $this->streak($saya, 2, 2, '2026-12-01');

        $this->sekarang('2026-12-02 10:00'); // Rabu
        $this->batalkan($selasa);

        $streak = $this->streakOf($saya);
        $this->assertSame([0, 1, '2026-11-30'], [$streak->current_streak, $streak->longest_streak, $streak->last_active_date->toDateString()]);

        // Klaim tidak dihapus, statusnya dibatalkan beserta alasan, dan poin terkoreksi.
        $selasa->refresh();
        $this->assertSame(Claim::STATUS_REJECTED, $selasa->status);
        $this->assertSame('Foto tidak sesuai kriteria', $selasa->cancel_reason);
        $this->assertSame(10, $saya->fresh()->total_points);
    }

    /** TC-28-02: dua klaim pada hari yang sama, satu dibatalkan → streak tidak berubah. */
    public function test_tc28_02_batalkan_satu_dari_dua_klaim_di_hari_yang_sama_streak_tetap(): void
    {
        $saya = $this->mahasiswa(30);
        $this->klaim($saya, '2026-11-30');
        $this->klaim($saya, '2026-12-01');
        $pertama = $this->klaim($saya, '2026-12-02');
        $this->klaim($saya, '2026-12-02');
        $this->streak($saya, 3, 3, '2026-12-02');

        $this->sekarang('2026-12-02 16:00');
        $this->batalkan($pertama);

        $streak = $this->streakOf($saya);
        $this->assertSame([3, 3], [$streak->current_streak, $streak->longest_streak]);
    }

    /** TC-28-03: klaim Selasa, Kamis, Jumat; Rabu freeze; klaim Jumat dibatalkan → current 2 (Rabu dilewati). */
    public function test_tc28_03_hitung_ulang_melewati_tanggal_freeze(): void
    {
        $saya = $this->mahasiswa(30);
        $this->freeze('2026-12-02'); // Rabu
        $this->klaim($saya, '2026-12-01'); // Selasa
        $this->klaim($saya, '2026-12-03'); // Kamis
        $jumat = $this->klaim($saya, '2026-12-04'); // Jumat
        $this->streak($saya, 3, 3, '2026-12-04');

        $this->sekarang('2026-12-04 15:00');
        $this->batalkan($jumat);

        $streak = $this->streakOf($saya);
        $this->assertSame([2, 2, '2026-12-03'], [$streak->current_streak, $streak->longest_streak, $streak->last_active_date->toDateString()]);
    }

    /** TC-28-04: longest 5 berasal dari klaim yang dibatalkan di tengah rangkaian → longest dihitung ulang. */
    public function test_tc28_04_longest_streak_ikut_terkoreksi(): void
    {
        $saya = $this->mahasiswa(50);
        foreach (['2026-11-20', '2026-11-21'] as $t) {
            $this->klaim($saya, $t);
        }
        $tengah = $this->klaim($saya, '2026-11-22');
        foreach (['2026-11-23', '2026-11-24'] as $t) {
            $this->klaim($saya, $t);
        }
        $this->streak($saya, 0, 5, '2026-11-24');

        $this->sekarang('2026-12-02 09:00');
        $this->batalkan($tengah);

        $streak = $this->streakOf($saya);
        $this->assertSame([0, 2], [$streak->current_streak, $streak->longest_streak]);
    }

    /** TC-28-05: penyimpanan streak gagal saat pembatalan → status klaim, poin, dan streak tidak berubah. */
    public function test_tc28_05_koreksi_gagal_seluruh_transaksi_dibatalkan(): void
    {
        $saya = $this->mahasiswa(20);
        $this->klaim($saya, '2026-12-01');
        $kemarin = $this->klaim($saya, '2026-12-02');
        $this->streak($saya, 2, 2, '2026-12-02');
        $this->sekarang('2026-12-02 18:00');

        Streak::saving(function () {
            throw new RuntimeException('penyimpanan streak gagal');
        });

        try {
            $this->batalkan($kemarin);
            $this->fail('Pembatalan seharusnya gagal.');
        } catch (RuntimeException $e) {
            $this->assertSame('penyimpanan streak gagal', $e->getMessage());
        }

        $this->assertSame(Claim::STATUS_APPROVED, $kemarin->fresh()->status);
        $this->assertNull($kemarin->fresh()->cancel_reason);
        $this->assertSame(20, $saya->fresh()->total_points);
        $this->assertSame(2, $this->streakOf($saya)->current_streak);
    }

    /** Eksepsi PBI-38: pembatalan tanpa alasan ditolak dengan pesan "Alasan wajib diisi". */
    public function test_pembatalan_tanpa_alasan_ditolak(): void
    {
        $saya = $this->mahasiswa(10);
        $klaim = $this->klaim($saya, '2026-12-02');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Alasan wajib diisi');

        app(ClaimService::class)->cancel($klaim, '   ');
    }

    /** Klaim yang sudah dibatalkan tidak bisa dibatalkan lagi, jadi poin tidak terpotong dua kali. */
    public function test_klaim_yang_sudah_dibatalkan_tidak_bisa_dibatalkan_lagi(): void
    {
        $saya = $this->mahasiswa(10);
        $klaim = $this->klaim($saya, '2026-12-02');
        $this->sekarang('2026-12-02 10:00');
        $this->batalkan($klaim);

        try {
            $this->batalkan($klaim);
            $this->fail('Pembatalan kedua seharusnya ditolak.');
        } catch (ClaimAlreadyReviewedException) {
            $this->assertSame(0, $saya->fresh()->total_points);
        }
    }

    /** Alur alternatif: tidak ada lagi klaim diterima → current dan longest 0, last_active_date kosong. */
    public function test_tidak_ada_klaim_diterima_tersisa_streak_kembali_nol(): void
    {
        $saya = $this->mahasiswa(10);
        $satu = $this->klaim($saya, '2026-12-02');
        $this->streak($saya, 1, 1, '2026-12-02');
        $this->sekarang('2026-12-02 10:00');

        $this->batalkan($satu);

        $streak = $this->streakOf($saya);
        $this->assertSame([0, 0, null], [$streak->current_streak, $streak->longest_streak, $streak->last_active_date]);
    }

    /** Hitung ulang langsung: rangkaian yang masih tersambung sampai hari ini tetap dihitung berjalan. */
    public function test_recalculate_menjaga_streak_yang_masih_berjalan(): void
    {
        $saya = $this->mahasiswa();
        foreach (['2026-11-30', '2026-12-01', '2026-12-02'] as $t) {
            $this->klaim($saya, $t);
        }

        app(StreakService::class)->recalculate($saya->id, CarbonImmutable::parse('2026-12-03', 'Asia/Jakarta'));

        $streak = $this->streakOf($saya);
        $this->assertSame([3, 3, '2026-12-02'], [$streak->current_streak, $streak->longest_streak, $streak->last_active_date->toDateString()]);
    }
}
