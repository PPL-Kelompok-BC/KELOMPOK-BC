<?php

namespace Tests\Browser\Fitur\Seto;

use App\Models\Claim;
use Laravel\Dusk\Browser;
use Tests\Browser\Fitur\FiturTestCase;

/** Seto - PBI-43: rekap jumlah klaim dan estimasi emisi per kategori dengan filterisasi per tanggal. */
class Seto_PBI43_RekapEmisiPeriodeTest extends FiturTestCase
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

    private function siapkanDataRekap(): array
    {
        $admin = $this->admin();
        $mhs1 = $this->mahasiswa(['total_points' => 40]);
        $mhs2 = $this->mahasiswa(['total_points' => 20]);

        $energi = $this->kategori('Energi');
        $transportasi = $this->kategori('Transportasi');

        $cEnergi = $this->challenge($energi, [
            'created_by' => $admin->id,
            'title' => 'Matikan Lampu Siang Hari',
            'points' => 20,
            'estimated_co2e_gram' => 600,
        ]);

        $cTransport = $this->challenge($transportasi, [
            'created_by' => $admin->id,
            'title' => 'Jalan Kaki ke Kampus',
            'points' => 30,
            'estimated_co2e_gram' => 1500,
        ]);

        Claim::create([
            'user_id' => $mhs1->id,
            'challenge_id' => $cEnergi->id,
            'proof_path' => 'claims/nov.jpg',
            'claim_date' => '2026-11-15',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 20,
            'co2e_awarded_gram' => 600,
        ]);

        Claim::create([
            'user_id' => $mhs1->id,
            'challenge_id' => $cEnergi->id,
            'proof_path' => 'claims/des1.jpg',
            'claim_date' => '2026-12-05',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 20,
            'co2e_awarded_gram' => 600,
        ]);

        Claim::create([
            'user_id' => $mhs2->id,
            'challenge_id' => $cTransport->id,
            'proof_path' => 'claims/des2.jpg',
            'claim_date' => '2026-12-08',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 30,
            'co2e_awarded_gram' => 1500,
        ]);

        return compact('admin', 'mhs1', 'mhs2', 'cEnergi', 'cTransport');
    }

    /** TC-42-02 Normal: filterisasi per tanggal memfilter klaim approved dan emisi per kategori. */
    public function test_tc42_02_filterisasi_per_tanggal_memfilter_rekap_dan_emisi(): void
    {
        $data = $this->siapkanDataRekap();

        $this->browse(function (Browser $browser) use ($data) {
            $this->masuk($browser, $data['admin'])
                ->waitForLocation('/admin', 15)
                ->assertSee('2,7 kg')
                ->scrollIntoView('#judul-rekap-kategori');
            $this->jeda($browser, 800);

            $this->setDateInput($browser, 'start_date', '2026-12-01');
            $this->jeda($browser, 500);
            $this->setDateInput($browser, 'end_date', '2026-12-10');
            $this->jeda($browser, 500);

            $browser->press('Terapkan Filter')
                ->waitForText('Reset Periode', 15)
                ->assertSee('600 g')
                ->assertSee('1,5 kg')
                ->assertSee('2,1 kg');
            $this->jeda($browser, 1200);

            $browser->clickLink('Reset Periode')
                ->waitForText('Semua Periode', 15)
                ->assertSee('2,7 kg');
            $this->jeda($browser, 1000);
        });
    }

    /** TC-42-06 Eksepsi: rentang tanggal tanpa klaim approved tetap tampil dengan nilai 0 tanpa error. */
    public function test_tc42_06_rentang_tanggal_kosong_tetap_tampil_nol_tanpa_error(): void
    {
        $data = $this->siapkanDataRekap();

        $this->browse(function (Browser $browser) use ($data) {
            $this->masuk($browser, $data['admin'])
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
                ->assertSee('Energi')
                ->assertSee('Transportasi')
                ->assertSee('0 klaim')
                ->assertSee('0 g');
            $this->jeda($browser, 1200);
        });
    }

    /** TC-42-07 Eksepsi: tanggal akhir sebelum tanggal mulai ditolak validasi. */
    public function test_tc42_07_tanggal_akhir_sebelum_tanggal_mulai_ditolak(): void
    {
        $admin = $this->admin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masuk($browser, $admin)
                ->waitForLocation('/admin', 15)
                ->scrollIntoView('#judul-rekap-kategori');
            $this->jeda($browser, 800);

            $this->setDateInput($browser, 'start_date', '2026-12-15');
            $this->jeda($browser, 500);
            $this->setDateInput($browser, 'end_date', '2026-12-01');
            $this->jeda($browser, 500);

            $browser->press('Terapkan Filter')
                ->waitForText('Tanggal akhir harus sama dengan atau setelah tanggal mulai.', 15)
                ->assertSee('Tanggal akhir harus sama dengan atau setelah tanggal mulai.');
            $this->jeda($browser, 1200);
        });
    }

    /** TC-42-08 Eksepsi: klaim pending dan rejected tidak dihitung ke klaim disetujui maupun emisi. */
    public function test_tc42_08_klaim_pending_dan_rejected_tidak_ikut_dihitung(): void
    {
        $admin = $this->admin();
        $mhs1 = $this->mahasiswa();
        $mhs2 = $this->mahasiswa();
        $energi = $this->kategori('Energi');

        $challenge = $this->challenge($energi, [
            'created_by' => $admin->id,
            'title' => 'Matikan Lampu Siang Hari',
            'points' => 20,
            'estimated_co2e_gram' => 600,
        ]);

        Claim::create([
            'user_id' => $mhs1->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'claims/approved.jpg',
            'claim_date' => '2026-12-05',
            'status' => Claim::STATUS_APPROVED,
            'needs_review' => false,
            'points_awarded' => 20,
            'co2e_awarded_gram' => 600,
        ]);

        Claim::create([
            'user_id' => $mhs2->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'claims/pending.jpg',
            'claim_date' => '2026-12-06',
            'status' => Claim::STATUS_PENDING,
            'needs_review' => true,
            'points_awarded' => 0,
            'co2e_awarded_gram' => 900,
        ]);

        Claim::create([
            'user_id' => $mhs2->id,
            'challenge_id' => $challenge->id,
            'proof_path' => 'claims/rejected.jpg',
            'claim_date' => '2026-12-07',
            'status' => Claim::STATUS_REJECTED,
            'needs_review' => false,
            'points_awarded' => 0,
            'co2e_awarded_gram' => 1200,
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
                ->waitForText('Reset Periode', 15)
                ->assertSee('1 klaim')
                ->assertSee('600 g')
                ->assertDontSee('2,7 kg')
                ->assertDontSee('1,5 kg')
                ->assertDontSee('1,8 kg');
            $this->jeda($browser, 1200);
        });
    }
}