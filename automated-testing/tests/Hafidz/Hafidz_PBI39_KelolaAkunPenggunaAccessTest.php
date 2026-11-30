<?php

namespace Tests\Feature\Hafidz;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Hafidz - PBI-39: Kelola Akun Pengguna.
 * TC-39-04: Pengujian hak akses mahasiswa.
 * SCRUM-48, FR-11, UC-14.
 */
class Hafidz_PBI39_KelolaAkunPenggunaAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-39-04 (Exception - Access)
     *
     * Input:
     * Mahasiswa sudah login dan membuka /admin/users.
     *
     * Expected Output:
     * Sistem menolak akses dengan HTTP 403 Forbidden.
     */
    public function test_tc_39_04_mahasiswa_tidak_dapat_membuka_halaman_kelola_akun(): void
    {
        $mahasiswa = User::factory()->create([
            'name' => 'Raka Pengguna',
            'username' => 'raka.k',
            'email' => 'raka.k@test.com',
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $response = $this->actingAs($mahasiswa)
            ->get('/admin/users');

        $response->assertForbidden();
    }
}
