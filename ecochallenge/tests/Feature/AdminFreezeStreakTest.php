<?php

namespace Tests\Feature;

use App\Models\StreakFreeze;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFreezeStreakTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Admin EcoChallenge',
            'role' => 'admin',
        ]);
    }

    private function createStudent(): User
    {
        return User::factory()->create([
            'name' => 'Mahasiswa EcoChallenge',
            'role' => 'mahasiswa',
        ]);
    }

    public function test_tc45_01_admin_dapat_melihat_daftar_tanggal_freeze(): void
    {
        $admin = $this->createAdmin();

        StreakFreeze::create([
            'freeze_date' => '2026-12-01',
            'reason' => 'Gangguan server database utama',
            'marked_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get('/admin/streak-freezes');

        $response->assertStatus(200);
        $response->assertSee('Kelola Freeze Streak');
        $response->assertSee('2026-12-01');
        $response->assertSee('Gangguan server database utama');
        $response->assertSee('Admin EcoChallenge');
        $response->assertSee('Aktif');
        $response->assertDontSee('Hapus');
    }

    public function test_tc45_02_admin_dapat_menambah_tanggal_freeze_baru(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post('/admin/streak-freezes', [
            'freeze_date' => '2026-12-02',
            'reason' => 'Maintenance jaringan kampus',
        ]);

        $response->assertRedirect('/admin/streak-freezes');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('streak_freezes', [
            'freeze_date' => '2026-12-02',
            'reason' => 'Maintenance jaringan kampus',
            'marked_by' => $admin->id,
            'status' => StreakFreeze::STATUS_ACTIVE,
            'resolved_at' => null,
            'resolved_by' => null,
        ]);
        $this->assertTrue(StreakFreeze::isFrozen('2026-12-02'));
    }

    public function test_tc45_03_admin_dapat_menandai_tanggal_freeze_terselesaikan(): void
    {
        $admin = $this->createAdmin();

        $freeze = StreakFreeze::create([
            'freeze_date' => '2026-12-03',
            'reason' => 'Pemeliharaan server',
            'marked_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->patch("/admin/streak-freezes/{$freeze->id}/resolve");

        $response->assertRedirect('/admin/streak-freezes');
        $response->assertSessionHas('success');

        $fresh = $freeze->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(StreakFreeze::STATUS_RESOLVED, $fresh->status);
        $this->assertNotNull($fresh->resolved_at);
        $this->assertSame($admin->id, $fresh->resolved_by);

        // Pastikan endpoint DELETE tidak lagi menghapus riwayat
        $deleteResponse = $this->actingAs($admin)->delete("/admin/streak-freezes/{$freeze->id}");
        $this->assertTrue(in_array($deleteResponse->status(), [404, 405], true));
        $this->assertDatabaseHas('streak_freezes', ['id' => $freeze->id]);

        $page = $this->actingAs($admin)->get('/admin/streak-freezes');
        $page->assertSee('Terselesaikan');
        $page->assertDontSee('Tandai Selesai');
        $page->assertDontSee('Hapus');
    }

    public function test_tc45_04_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/streak-freezes')->assertRedirect('/login');
        $this->post('/admin/streak-freezes', [])->assertRedirect('/login');
        $this->patch('/admin/streak-freezes/1/resolve')->assertRedirect('/login');
    }

    public function test_tc45_05_mahasiswa_ditolak_dengan_403(): void
    {
        $student = $this->createStudent();
        $admin = $this->createAdmin();

        $freeze = StreakFreeze::create([
            'freeze_date' => '2026-12-04',
            'reason' => 'Gangguan API',
            'marked_by' => $admin->id,
        ]);

        $this->actingAs($student)->get('/admin/streak-freezes')->assertStatus(403);
        $this->actingAs($student)->post('/admin/streak-freezes', [
            'freeze_date' => '2026-12-05',
            'reason' => 'Coba akses mahasiswa',
        ])->assertStatus(403);
        $this->actingAs($student)->patch("/admin/streak-freezes/{$freeze->id}/resolve")->assertStatus(403);
        $this->assertSame(StreakFreeze::STATUS_ACTIVE, $freeze->fresh()->status);
    }

    public function test_tc45_06_input_tanggal_atau_alasan_kosong_ditolak_validasi(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post('/admin/streak-freezes', [
            'freeze_date' => '',
            'reason' => '',
        ]);

        $response->assertSessionHasErrors(['freeze_date', 'reason']);
        $this->assertDatabaseCount('streak_freezes', 0);
    }

    public function test_tc45_07_tanggal_freeze_duplikat_ditolak_validasi(): void
    {
        $admin = $this->createAdmin();

        StreakFreeze::create([
            'freeze_date' => '2026-12-05',
            'reason' => 'Gangguan awal',
            'marked_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post('/admin/streak-freezes', [
            'freeze_date' => '2026-12-05',
            'reason' => 'Input ulang tanggal sama',
        ]);

        $response->assertSessionHasErrors(['freeze_date']);
        $this->assertDatabaseCount('streak_freezes', 1);
    }
}