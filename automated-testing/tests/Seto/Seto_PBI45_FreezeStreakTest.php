<?php

namespace Tests\Browser\Fitur\Seto;

use App\Models\StreakFreeze;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/** Seto - PBI-45: kelola tanggal freeze streak dan status riwayat oleh admin (TC-45-01 s.d. TC-45-07). */
class Seto_PBI45_FreezeStreakTest extends FiturTestCase
{
    private function setDateInput(Browser $browser, string $inputId, string $isoDate): void
    {
        $browser->script(
            "const el = document.getElementById('{$inputId}');"
            . "el.focus();"
            . "el.value = '{$isoDate}';"
            . "el.dispatchEvent(new Event('input', { bubbles: true }));"
            . "el.dispatchEvent(new Event('change', { bubbles: true }));"
        );
    }

    /** TC-45-01 Normal: menampilkan daftar tanggal freeze terurut dari terbaru beserta alasan, admin pencatat, dan status. */
    public function test_tc45_01_admin_melihat_daftar_tanggal_freeze_terurut_terbaru(): void
    {
        $admin = $this->admin();

        StreakFreeze::create([
            'freeze_date' => '2026-12-18',
            'reason' => 'Gangguan jaringan kampus',
            'marked_by' => $admin->id,
        ]);

        StreakFreeze::create([
            'freeze_date' => '2026-12-21',
            'reason' => 'Maintenance server utama',
            'marked_by' => $admin->id,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15);
            $this->jeda($browser, 600);

            $browser->clickLink('Tanggal freeze')
                ->waitForLocation('/admin/streak-freezes', 15)
                ->waitForText('Kelola Freeze Streak', 15)
                ->assertSee('2026-12-21')
                ->assertSee('Maintenance server utama')
                ->assertSee('2026-12-18')
                ->assertSee('Gangguan jaringan kampus')
                ->assertSee('Admin EcoChallenge')
                ->assertSee('Aktif');

            $baris = $browser->script('return [...document.querySelectorAll("tbody tr")].map(r => r.innerText.replace(/\s+/g, " ").trim());');
            $this->assertStringContainsString('2026-12-21', $baris[0][0]);
            $this->assertStringContainsString('2026-12-18', $baris[0][1]);
            $this->jeda($browser, 1200);
        });
    }

    /** TC-45-02 Normal: admin menambahkan tanggal freeze baru dengan alasan valid dan berstatus aktif. */
    public function test_tc45_02_admin_menambahkan_tanggal_freeze_baru(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->visit('/admin/streak-freezes')
                ->waitForText('Kelola Freeze Streak', 15);
            $this->jeda($browser, 500);

            $this->setDateInput($browser, 'freeze_date', '2026-12-22');
            $this->jeda($browser, 500);
            $browser->type('reason', 'Perbaikan database malam hari');
            $this->jeda($browser, 500);
            $browser->press('Simpan')
                ->waitForText('Tanggal freeze streak berhasil ditambahkan.', 15)
                ->assertSee('2026-12-22')
                ->assertSee('Perbaikan database malam hari')
                ->assertSee('Admin EcoChallenge')
                ->assertSee('Aktif');
            $this->jeda($browser, 1200);
        });

        $this->assertSame(
            1,
            StreakFreeze::whereDate('freeze_date', '2026-12-22')
                ->where('reason', 'Perbaikan database malam hari')
                ->where('marked_by', $admin->id)
                ->where('status', StreakFreeze::STATUS_ACTIVE)
                ->count()
        );
    }

    /** TC-45-03 Normal: admin menandai entri tanggal freeze sebagai terselesaikan tanpa menghapus riwayat. */
    public function test_tc45_03_admin_menandai_tanggal_freeze_terselesaikan(): void
    {
        $admin = $this->admin();

        StreakFreeze::create([
            'freeze_date' => '2026-12-19',
            'reason' => 'Pemeliharaan server terjadwal',
            'marked_by' => $admin->id,
            'status' => StreakFreeze::STATUS_ACTIVE,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->visit('/admin/streak-freezes')
                ->waitForText('Pemeliharaan server terjadwal', 15)
                ->assertSee('Aktif')
                ->assertSee('Tandai Selesai')
                ->assertDontSee('Hapus');
            $this->jeda($browser, 600);

            $browser->press('Tandai Selesai')->acceptDialog();
            $browser->waitForText('Status freeze streak berhasil diperbarui menjadi terselesaikan.', 15)
                ->assertSee('Pemeliharaan server terjadwal')
                ->assertSee('Terselesaikan')
                ->assertDontSee('Tandai Selesai');
            $this->jeda($browser, 1200);
        });

        $freeze = StreakFreeze::whereDate('freeze_date', '2026-12-19')->first();
        $this->assertNotNull($freeze);
        $this->assertSame(StreakFreeze::STATUS_RESOLVED, $freeze->status);
        $this->assertNotNull($freeze->resolved_at);
        $this->assertSame($admin->id, $freeze->resolved_by);
    }

    /** TC-45-04 Eksepsi: tamu yang belum login diarahkan ke halaman /login. */
    public function test_tc45_04_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin/streak-freezes')
                ->waitForLocation('/login', 15)
                ->assertPathIs('/login')
                ->assertSee('Masuk.');
            $this->jeda($browser, 1000);
        });
    }

    /** TC-45-05 Eksepsi: mahasiswa ditolak 403 Forbidden saat mengakses halaman Freeze Streak. */
    public function test_tc45_05_mahasiswa_ditolak_403_di_halaman_freeze_streak(): void
    {
        $mahasiswa = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $this->masuk($browser, $mahasiswa)
                ->waitForLocation('/dashboard', 15);
            $this->jeda($browser, 600);

            $browser->visit('/admin/streak-freezes')->assertSee('403');
            $this->jeda($browser, 1000);
        });
    }

    /** TC-45-06 Eksepsi: submit dengan tanggal atau alasan kosong ditolak validasi wajib diisi. */
    public function test_tc45_06_input_tanggal_atau_alasan_kosong_ditolak(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->visit('/admin/streak-freezes')
                ->waitForText('Kelola Freeze Streak', 15);
            $this->jeda($browser, 500);

            $browser->press('Simpan')
                ->waitForText('Tanggal gangguan wajib diisi.', 15)
                ->assertSee('Alasan gangguan wajib diisi.');
            $this->jeda($browser, 800);

            $this->setDateInput($browser, 'freeze_date', '2026-12-23');
            $this->jeda($browser, 500);
            $browser->press('Simpan')
                ->waitForText('Alasan gangguan wajib diisi.', 15)
                ->assertSee('Alasan gangguan wajib diisi.');
            $this->jeda($browser, 1000);
        });

        $this->assertSame(0, StreakFreeze::count());
    }

    /** TC-45-07 Eksepsi: tanggal freeze yang sudah terdaftar ditolak validasi anti-duplikat. */
    public function test_tc45_07_tanggal_freeze_duplikat_ditolak(): void
    {
        $admin = $this->admin();

        StreakFreeze::create([
            'freeze_date' => '2026-12-20',
            'reason' => 'Gangguan awal',
            'marked_by' => $admin->id,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->visit('/admin/streak-freezes')
                ->waitForText('Gangguan awal', 15);
            $this->jeda($browser, 500);

            $this->setDateInput($browser, 'freeze_date', '2026-12-20');
            $this->jeda($browser, 500);
            $browser->type('reason', 'Gangguan duplikat');
            $this->jeda($browser, 500);
            $browser->press('Simpan')
                ->waitForText('Tanggal freeze sudah terdaftar.', 15)
                ->assertSee('Tanggal freeze sudah terdaftar.');
            $this->jeda($browser, 1200);
        });

        $this->assertSame(1, StreakFreeze::whereDate('freeze_date', '2026-12-20')->count());
    }
}