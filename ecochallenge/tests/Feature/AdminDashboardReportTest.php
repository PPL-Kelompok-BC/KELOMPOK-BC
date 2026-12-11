<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Challenge;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function makeAdmin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    private function makeChallenge(Category $category, User $admin, array $override = []): Challenge
    {
        return Challenge::create(array_merge([
            'category_id' => $category->id,
            'created_by' => $admin->id,
            'title' => 'Challenge Uji',
            'description' => 'Deskripsi uji',
            'difficulty' => 'Mudah',
            'points' => 20,
            'is_active' => true,
            'proof_criteria' => 'Foto bukti',
            'estimated_co2e_gram' => 500,
            'emission_source' => 'Sumber uji',
        ], $override));
    }

    private function makeClaim(User $student, Challenge $challenge, string $status, string $claimDate, int $co2eGram): Claim
    {
        return Claim::create([
            'user_id' => $student->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'claims/bukti.jpg',
            'claim_date' => $claimDate,
            'status' => $status,
            'needs_review' => $status === Claim::STATUS_PENDING,
            'points_awarded' => $status === Claim::STATUS_APPROVED ? $challenge->points : 0,
            'co2e_awarded_gram' => $co2eGram,
        ]);
    }

    public function test_tamu_diarahkan_ke_login_saat_mengakses_dashboard_admin_dan_pdf(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/dashboard/report-pdf')->assertRedirect('/login');
    }

    public function test_mahasiswa_ditolak_403_saat_mengakses_dashboard_admin_dan_pdf(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $this->actingAs($mahasiswa)->get('/admin')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/admin/dashboard/report-pdf')->assertForbidden();
    }

    public function test_pbi42_normal_menampilkan_ringkasan_pengguna_challenge_dan_klaim(): void
    {
        $admin = $this->makeAdmin();
        $mhs1 = User::factory()->create(['role' => User::ROLE_MAHASISWA, 'is_active' => true]);
        $mhs2 = User::factory()->create(['role' => User::ROLE_MAHASISWA, 'is_active' => true]);
        User::factory()->create(['role' => User::ROLE_MAHASISWA, 'is_active' => false]);

        $cat = Category::create(['name' => 'Energi']);
        $c1 = $this->makeChallenge($cat, $admin, ['title' => 'Matikan Lampu', 'is_active' => true]);
        $this->makeChallenge($cat, $admin, ['title' => 'Challenge Lama', 'is_active' => false]);

        $this->makeClaim($mhs1, $c1, Claim::STATUS_APPROVED, '2026-12-05', 400);
        $this->makeClaim($mhs2, $c1, Claim::STATUS_PENDING, '2026-12-06', 0);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertViewHas('students', 2)
            ->assertViewHas('totalUsers', 3)
            ->assertViewHas('challenges', 1)
            ->assertViewHas('totalChallenges', 2)
            ->assertViewHas('approved', 1)
            ->assertViewHas('pending', 1)
            ->assertSee('Dari 3 pengguna terdaftar')
            ->assertSee('Dari 2 total challenge');
    }

    public function test_pbi43_normal_menampilkan_rekap_klaim_dan_emisi_per_kategori(): void
    {
        $admin = $this->makeAdmin();
        $mhs = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $energi = Category::create(['name' => 'Energi']);
        $transport = Category::create(['name' => 'Transportasi']);

        $cEnergi = $this->makeChallenge($energi, $admin, ['estimated_co2e_gram' => 600]);
        $cTransport = $this->makeChallenge($transport, $admin, ['estimated_co2e_gram' => 1500]);

        $this->makeClaim($mhs, $cEnergi, Claim::STATUS_APPROVED, '2026-12-01', 600);
        $this->makeClaim($mhs, $cEnergi, Claim::STATUS_APPROVED, '2026-12-02', 600);
        $this->makeClaim($mhs, $cTransport, Claim::STATUS_APPROVED, '2026-12-03', 1500);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Energi')
            ->assertSee('Transportasi')
            ->assertSee('1,2 kg')
            ->assertSee('1,5 kg')
            ->assertSee('2,7 kg');
    }

    public function test_pbi43_normal_filter_periode_tanggal_memfilter_rekap_klaim_dan_emisi(): void
    {
        $admin = $this->makeAdmin();
        $mhs = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $cat = Category::create(['name' => 'Sampah']);
        $challenge = $this->makeChallenge($cat, $admin, ['estimated_co2e_gram' => 500]);

        $this->makeClaim($mhs, $challenge, Claim::STATUS_APPROVED, '2026-11-15', 500);
        $this->makeClaim($mhs, $challenge, Claim::STATUS_APPROVED, '2026-12-05', 500);

        $this->actingAs($admin)
            ->get('/admin?start_date=2026-12-01&end_date=2026-12-10')
            ->assertOk()
            ->assertViewHas('periodApprovedCount', 1)
            ->assertViewHas('periodCo2eGram', 500)
            ->assertSee('500 g');
    }

    public function test_pbi43_eksepsi_klaim_pending_dan_rejected_tidak_dihitung_ke_emisi_kategori(): void
    {
        $admin = $this->makeAdmin();
        $mhs = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $cat = Category::create(['name' => 'Air']);
        $challenge = $this->makeChallenge($cat, $admin, ['estimated_co2e_gram' => 300]);

        $this->makeClaim($mhs, $challenge, Claim::STATUS_APPROVED, '2026-12-05', 300);
        $this->makeClaim($mhs, $challenge, Claim::STATUS_PENDING, '2026-12-06', 9999);
        $this->makeClaim($mhs, $challenge, Claim::STATUS_REJECTED, '2026-12-07', 9999);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertViewHas('periodApprovedCount', 1)
            ->assertViewHas('periodCo2eGram', 300)
            ->assertSee('300 g');
    }

    public function test_pbi43_eksepsi_tanggal_akhir_sebelum_tanggal_mulai_ditolak_validasi(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from('/admin')
            ->get('/admin?start_date=2026-12-10&end_date=2026-12-01')
            ->assertRedirect('/admin')
            ->assertSessionHasErrors(['end_date']);
    }

    public function test_pbi44_normal_admin_dapat_mengunduh_laporan_rekap_pdf_per_periode(): void
    {
        $admin = $this->makeAdmin();
        $mhs = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $cat = Category::create(['name' => 'Energi']);
        $challenge = $this->makeChallenge($cat, $admin, ['estimated_co2e_gram' => 800]);
        $this->makeClaim($mhs, $challenge, Claim::STATUS_APPROVED, '2026-12-05', 800);

        $response = $this->actingAs($admin)
            ->get('/admin/dashboard/report-pdf?start_date=2026-12-01&end_date=2026-12-11');

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('laporan-rekap-ecochallenge-2026-12-01-sd-2026-12-11.pdf', $disposition);
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    public function test_pbi44_eksepsi_unduh_pdf_dengan_rentang_tanggal_tidak_valid_ditolak(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from('/admin')
            ->get('/admin/dashboard/report-pdf?start_date=2026-12-15&end_date=2026-12-05')
            ->assertRedirect('/admin')
            ->assertSessionHasErrors(['end_date']);
    }
}