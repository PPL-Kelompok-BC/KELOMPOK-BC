<?php

namespace Tests\Browser\Fitur\Seto;

use App\Models\Claim;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/** Seto - PBI-44: unduh laporan rekapitulasi PDF berdasarkan filterisasi per tanggal. */
class Seto_PBI44_UnduhLaporanPdfTest extends FiturTestCase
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

    /** TC-42-03 Normal: tombol Unduh Laporan PDF membawa filter tanggal aktif dan mengunduh berkas PDF. */
    public function test_tc42_03_admin_mengunduh_laporan_rekap_pdf_sesuai_filter_tanggal(): void
    {
        $admin = $this->admin();
        $mhs = $this->mahasiswa(['total_points' => 30]);
        $energi = $this->kategori('Energi');

        $challenge = $this->challenge($energi, [
            'created_by' => $admin->id,
            'title' => 'Matikan Lampu Siang Hari',
            'points' => 30,
            'estimated_co2e_gram' => 600,
        ]);

        Claim::create([
            'user_id' => $mhs->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'claims/des.jpg',
            'claim_date' => '2026-12-05',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 30,
            'co2e_awarded_gram' => 600,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->scrollIntoView('#judul-rekap-kategori');
            $this->jeda($browser, 800);

            $this->setDateInput($browser, 'start_date', '2026-12-01');
            $this->jeda($browser, 500);
            $this->setDateInput($browser, 'end_date', '2026-12-10');
            $this->jeda($browser, 500);

            $browser->press('Terapkan Filter')
                ->waitForText('Reset Periode', 15);

            $pdfHref = (string) $browser->attribute('a[href*="/admin/dashboard/report-pdf"]', 'href');
            $this->assertStringContainsString('start_date=2026-12-01', $pdfHref);
            $this->assertStringContainsString('end_date=2026-12-10', $pdfHref);

            $browser->clickLink('Unduh Laporan PDF')->pause(3000);
        });
    }

    /** TC-42-05 Eksepsi: mahasiswa ditolak 403 Forbidden saat mengakses endpoint unduh PDF. */
    public function test_tc42_05_mahasiswa_ditolak_403_saat_mengakses_url_pdf(): void
    {
        $mahasiswa = $this->mahasiswa();

        $this->browse(function (Browser $browser) use ($mahasiswa) {
            $this->masuk($browser, $mahasiswa)
                ->waitForLocation('/dashboard', 15);
            $this->jeda($browser, 600);

            $browser->visit('/admin/dashboard/report-pdf')->assertSee('403');
            $this->jeda($browser, 1000);
        });
    }

    /** TC-42-06 Eksepsi: unduh PDF saat rentang tanggal tanpa klaim approved tetap berjalan dengan nilai 0. */
    public function test_tc42_06_unduh_pdf_pada_rentang_tanggal_kosong_tetap_berjalan(): void
    {
        $admin = $this->admin();
        $this->kategori('Energi');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->scrollIntoView('#judul-rekap-kategori');
            $this->jeda($browser, 800);

            $this->setDateInput($browser, 'start_date', '2026-10-01');
            $this->jeda($browser, 500);
            $this->setDateInput($browser, 'end_date', '2026-10-10');
            $this->jeda($browser, 500);

            $browser->press('Terapkan Filter')
                ->waitForText('Reset Periode', 15)
                ->assertSee('Belum ada klaim yang disetujui pada periode')
                ->assertSee('0 g');

            $pdfHref = (string) $browser->attribute('a[href*="/admin/dashboard/report-pdf"]', 'href');
            $this->assertStringContainsString('start_date=2026-10-01', $pdfHref);
            $this->assertStringContainsString('end_date=2026-10-10', $pdfHref);

            $browser->clickLink('Unduh Laporan PDF')->pause(3000);
        });
    }

    /** TC-42-07 Eksepsi: akses langsung unduh PDF dengan tanggal akhir sebelum tanggal mulai ditolak validasi. */
    public function test_tc42_07_unduh_pdf_dengan_rentang_tanggal_tidak_valid_ditolak(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15);
            $this->jeda($browser, 600);

            $browser->visit('/admin/dashboard/report-pdf?start_date=2026-12-15&end_date=2026-12-01')
                ->waitForLocation('/admin', 15)
                ->waitForText('Tanggal akhir harus sama dengan atau setelah tanggal mulai.', 15)
                ->assertSee('Tanggal akhir harus sama dengan atau setelah tanggal mulai.');
            $this->jeda($browser, 1200);
        });
    }
}