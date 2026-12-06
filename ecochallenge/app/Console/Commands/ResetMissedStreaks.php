<?php

namespace App\Console\Commands;

use App\Services\StreakService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * PBI-26 alur B (asal PBI-27): mengatur ulang streak mahasiswa yang melewatkan satu hari penuh
 * tanpa klaim diterima dan tanpa tanggal freeze. Dijadwalkan setiap hari pukul 00.05 WIB
 * (routes/console.php, TK-07). Bisa juga dijalankan manual untuk uji dan demo.
 */
class ResetMissedStreaks extends Command
{
    protected $signature = 'streak:reset-missed
                            {--tanggal= : Anggap hari ini tanggal ini (Y-m-d), untuk uji dan demo}';

    protected $description = 'Atur ulang streak mahasiswa yang kemarin tidak punya klaim diterima (kecuali tanggal freeze)';

    public function handle(StreakService $streaks): int
    {
        $tanggal = $this->option('tanggal');
        $today = $tanggal
            ? CarbonImmutable::createFromFormat('!Y-m-d', $tanggal, config('app.timezone'))
            : CarbonImmutable::now(config('app.timezone'));

        if ($today === false) {
            $this->error('Format --tanggal harus Y-m-d, misalnya 2026-12-01.');

            return self::FAILURE;
        }

        $jumlah = $streaks->resetMissed($today);

        $this->info(sprintf(
            'Streak diperiksa untuk tanggal %s: %d streak diatur ulang menjadi 0.',
            $today->subDay()->toDateString(),
            $jumlah,
        ));

        return self::SUCCESS;
    }
}
