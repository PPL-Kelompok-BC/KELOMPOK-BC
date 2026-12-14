<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Challenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji StoreChallengeRequest dan UpdateChallengeRequest (PBI-09 dan PBI-10):
 * otorisasi admin serta perbedaan aturan kategori antara tambah dan ubah.
 */
class AdminChallengeRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function createCategory(bool $active = true): Category
    {
        $category = Category::create([
            'name' => 'Kategori '.uniqid(),
            'description' => 'Kategori pengujian',
        ]);

        // is_active tidak ada di $fillable, jadi harus diisi lewat forceFill.
        $category->forceFill(['is_active' => $active])->save();

        return $category;
    }

    private function challengeData(Category $category, array $override = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'title' => 'Gunakan Transportasi Umum',
            'description' => 'Menggunakan transportasi umum setiap hari.',
            'difficulty' => 'mudah',
            'points' => 20,
            'proof_criteria' => 'Foto saat menggunakan transportasi umum.',
            'estimated_co2e_gram' => 500,
            'emission_source' => 'Referensi perhitungan emisi transportasi',
        ], $override);
    }

    private function createChallenge(Category $category): Challenge
    {
        return Challenge::create($this->challengeData($category, [
            'created_by' => $this->createUser(User::ROLE_ADMIN)->id,
            'is_active' => true,
        ]));
    }

    public function test_mahasiswa_tidak_dapat_menambah_challenge(): void
    {
        $category = $this->createCategory();

        $this->actingAs($this->createUser(User::ROLE_MAHASISWA))
            ->post(route('admin.challenges.store'), $this->challengeData($category))
            ->assertForbidden();

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_mahasiswa_tidak_dapat_mengubah_challenge(): void
    {
        $category = $this->createCategory();
        $challenge = $this->createChallenge($category);

        $this->actingAs($this->createUser(User::ROLE_MAHASISWA))
            ->put(route('admin.challenges.update', $challenge), $this->challengeData($category, ['title' => 'Diretas']))
            ->assertForbidden();

        $this->assertDatabaseMissing('challenges', ['title' => 'Diretas']);
    }

    public function test_pengguna_belum_login_diarahkan_ke_login_saat_menambah_challenge(): void
    {
        $category = $this->createCategory();

        $this->post(route('admin.challenges.store'), $this->challengeData($category))
            ->assertRedirect('/login');
    }

    public function test_tambah_challenge_ditolak_jika_kategori_nonaktif(): void
    {
        $inactive = $this->createCategory(false);
        $this->assertFalse((bool) $inactive->fresh()->is_active);

        $this->actingAs($this->createUser(User::ROLE_ADMIN))
            ->from(route('admin.challenges.create'))
            ->post(route('admin.challenges.store'), $this->challengeData($inactive))
            ->assertRedirect(route('admin.challenges.create'))
            ->assertSessionHasErrors(['category_id' => 'Kategori tidak ditemukan atau tidak aktif.']);

        $this->assertDatabaseCount('challenges', 0);
    }

    public function test_ubah_challenge_boleh_mempertahankan_kategori_yang_sudah_nonaktif(): void
    {
        $category = $this->createCategory();
        $challenge = $this->createChallenge($category);
        $category->forceFill(['is_active' => false])->save();
        $this->assertFalse((bool) $category->fresh()->is_active);

        $this->actingAs($this->createUser(User::ROLE_ADMIN))
            ->put(route('admin.challenges.update', $challenge), $this->challengeData($category, ['title' => 'Judul Baru']))
            ->assertRedirect(route('admin.challenges.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('challenges', ['id' => $challenge->id, 'title' => 'Judul Baru']);
    }

    public function test_ubah_challenge_ditolak_jika_kategori_tidak_ada(): void
    {
        $challenge = $this->createChallenge($this->createCategory());

        $this->actingAs($this->createUser(User::ROLE_ADMIN))
            ->from(route('admin.challenges.edit', $challenge))
            ->put(route('admin.challenges.update', $challenge), $this->challengeData($this->createCategory(), ['category_id' => 99999]))
            ->assertRedirect(route('admin.challenges.edit', $challenge))
            ->assertSessionHasErrors(['category_id' => 'Kategori tidak ditemukan.']);
    }

    public function test_tambah_challenge_tanpa_is_active_otomatis_aktif(): void
    {
        $category = $this->createCategory();

        $this->actingAs($this->createUser(User::ROLE_ADMIN))
            ->post(route('admin.challenges.store'), $this->challengeData($category))
            ->assertRedirect(route('admin.challenges.index'));

        $this->assertDatabaseHas('challenges', ['title' => 'Gunakan Transportasi Umum', 'is_active' => true]);
    }

    public function test_ubah_challenge_tidak_mengubah_status_aktif_dari_input(): void
    {
        $category = $this->createCategory();
        $challenge = $this->createChallenge($category);

        $this->actingAs($this->createUser(User::ROLE_ADMIN))
            ->put(route('admin.challenges.update', $challenge), $this->challengeData($category, ['is_active' => 0]))
            ->assertRedirect(route('admin.challenges.index'));

        $this->assertTrue($challenge->fresh()->is_active);
    }
}
