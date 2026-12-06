<?php

namespace Tests\Feature\Hafidz;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Tests\TestCase;

/**
 * Hafidz - PBI-41: Login Akun Nonaktif.
 * TC-41-04: Password salah pada akun nonaktif.
 * SCRUM-48, FR-11, UC-02.
 */
class Hafidz_PBI41_LoginAkunNonaktifAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * TC-41-04 (Exception - Backend)
     * Password salah tidak boleh membocorkan status akun nonaktif.
     */
    public function test_tc_41_04_password_salah_tidak_membocorkan_status_akun(): void
    {
        User::factory()->create([
            'name' => 'Budi Pengguna',
            'username' => 'budi.s',
            'email' => 'budi.s@test.com',
            'password' => bcrypt('Rahasia123!'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => false,
        ]);

        // Melewati CSRF agar pengujian dapat mencapai proses login.
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $response = $this->from('/login')->post('/login', [
            'email' => 'budi.s@test.com',
            'password' => 'PasswordSalah123!',
        ]);

        // Pengguna dikembalikan ke halaman login.
        $response->assertRedirect('/login');

        // Sistem memberikan pesan kesalahan login umum.
        $response->assertSessionHasErrors('email');

        $pesan = session('errors')->first('email');

        $this->assertStringContainsString(
            'Email atau kata sandi salah',
            $pesan
        );

        // Status akun tidak boleh dibocorkan.
        $this->assertStringNotContainsString(
            'dinonaktifkan',
            $pesan
        );

        // Pengguna tetap belum login.
        $this->assertGuest();
    }
}
