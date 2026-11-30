<?php

namespace Tests\Browser\Fitur\Fakhrezi;

use Laravel\Dusk\Browser;

/**
 * Memperlambat tes milik Fakhrezi saja: setiap jeda antarlangkah dikali DUSK_PELAN (bawaan 3).
 * Berlaku juga untuk jeda di dalam masuk() milik FiturTestCase, jadi login pun terlihat pelan.
 *
 * Atur dari terminal:  $env:DUSK_PELAN = "5"   (lebih pelan)   atau   "1"   (kecepatan normal)
 * Tes anggota lain tidak memakai trait ini sehingga kecepatannya tidak berubah.
 */
trait JedaPelan
{
    protected function jeda(Browser $browser, ?int $ms = null): Browser
    {
        $dasar = $ms ?? (int) env('DUSK_JEDA', 700);
        $pengali = max(1.0, (float) env('DUSK_PELAN', 3));

        return $browser->pause((int) round($dasar * $pengali));
    }
}
