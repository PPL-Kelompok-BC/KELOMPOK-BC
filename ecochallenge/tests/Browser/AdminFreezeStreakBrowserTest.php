<?php

namespace Tests\Browser;

use App\Models\StreakFreeze;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminFreezeStreakBrowserTest extends DuskTestCase
{
    use DatabaseMigrations;

    private function loginViaForm(Browser $browser, string $email, string $password): Browser
    {
        $browser->logout();
        $browser->driver->manage()->deleteAllCookies();

        return $browser->visit('/login')
            ->waitForText('Masuk.', 15)
            ->pause(1200)
            ->type('email', $email)
            ->pause(1000)
            ->type('password', $password)
            ->pause(1000)
            ->press('Masuk');
    }

    /** PBI-45 Normal: Admin membuka menu Tanggal Freeze dan melihat daftar tanggal gangguan sistem. */
    public function test_pbi45_normal_admin_melihat_daftar_tanggal_freeze(): void
    {
        $admin = User::create([
            'name' => 'Admin EcoChallenge',
            'username' => 'admin',
            'email' => 'admin@ecochallenge.test',
            'password' => bcrypt('Admin123!'),
            'role' => 'admin',
            'is_active' => true,
            'total_points' => 0,
        ]);

        StreakFreeze::create([
            'freeze_date' => '2026-12-20',
            'reason' => 'Maintenance server dan jaringan kampus',
            'marked_by' => $admin->id,
        ]);

        StreakFreeze::create([
            'freeze_date' => '2026-12-21',
            'reason' => 'Gangguan database utama',
            'marked_by' => $admin->id,
        ]);

        $this->browse(function (Browser $browser) {
            $this->loginViaForm($browser, 'admin@ecochallenge.test', 'Admin123!')
                ->waitForLocation('/admin', 15)
                ->pause(1500)
                ->clickLink('Tanggal freeze')
                ->waitForLocation('/admin/streak-freezes', 15)
                ->waitForText('Kelola Freeze Streak', 15)
                ->assertSee('2026-12-20 - Maintenance server dan jaringan kampus - Admin EcoChallenge')
                ->assertSee('2026-12-21 - Gangguan database utama - Admin EcoChallenge')
                ->pause(3000);
        });
    }

    /** PBI-45 Eksepsi: Mahasiswa ditolak 403 saat membuka halaman Kelola Freeze Streak. */
    public function test_pbi45_eksepsi_mahasiswa_ditolak_403_di_halaman_freeze_streak(): void
    {
        User::create([
            'name' => 'Mahasiswa Uji',
            'username' => 'mahasiswa.uji',
            'email' => 'mahasiswa@ecochallenge.test',
            'password' => bcrypt('Mahasiswa123!'),
            'role' => 'mahasiswa',
            'is_active' => true,
            'total_points' => 0,
        ]);

        $this->browse(function (Browser $browser) {
            $this->loginViaForm($browser, 'mahasiswa@ecochallenge.test', 'Mahasiswa123!')
                ->waitForLocation('/dashboard', 15)
                ->pause(1500)
                ->visit('/admin/streak-freezes')
                ->assertSee('403')
                ->pause(2500);
        });
    }

    /** PBI-45 Eksepsi: Tamu yang belum login diarahkan ke halaman login. */
    public function test_pbi45_eksepsi_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout();
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/admin/streak-freezes')
                ->waitForLocation('/login', 15)
                ->waitForText('Masuk.', 15)
                ->assertSee('Masuk.')
                ->pause(2500);
        });
    }
}