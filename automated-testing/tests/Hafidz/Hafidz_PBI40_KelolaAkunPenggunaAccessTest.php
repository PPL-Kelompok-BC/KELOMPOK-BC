<?php

namespace Tests\Feature\Hafidz;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Tests\TestCase;

/**
 * Hafidz - PBI-40: Kelola Akun Pengguna.
 * TC-40-04: Admin tidak dapat menonaktifkan akun sendiri melalui PATCH langsung.
 * SCRUM-48, FR-11, UC-14.
 */
class Hafidz_PBI40_KelolaAkunPenggunaAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-40-04 (Exception - Backend)
     *
     * Input:
     * Admin login dan mengirim PATCH ke endpoint deaktivasi
     * untuk akun miliknya sendiri.
     *
     * Expected Output:
     * Sistem menolak permintaan dan akun admin tetap aktif.
     */
    public function test_tc_40_04_admin_tidak_dapat_menonaktifkan_akun_sendiri_melalui_patch(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Pengujian',
            'username' => 'admin.uji',
            'email' => 'admin.uji@test.com',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        // Melewati CSRF agar pengujian dapat mencapai controller.
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $response = $this->actingAs($admin)
            ->from('/admin/users')
            ->patch('/admin/users/'.$admin->id.'/deactivate');

        // Memastikan sistem mengembalikan pengguna ke halaman Kelola Akun.
        $response->assertRedirect('/admin/users');

        // Memastikan sistem menampilkan pesan penolakan.
        $response->assertSessionHas(
            'error',
            'Anda tidak dapat menonaktifkan akun sendiri.'
        );

        // Memastikan akun admin tetap aktif.
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'is_active' => true,
        ]);
    }
}
