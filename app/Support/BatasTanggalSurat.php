<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class BatasTanggalSurat
{
    public static function hariIni(): string
    {
        return self::hariIniWita()->toDateString();
    }

    public static function minimalMasuk(): string
    {
        return self::hariIniWita()
            ->subYearsNoOverflow((int) config('saras.tanggal_surat.masuk_toleransi_tahun', 2))
            ->toDateString();
    }

    public static function minimalKeluar(): string
    {
        return self::hariIniWita()
            ->subMonthsNoOverflow((int) config('saras.tanggal_surat.keluar_toleransi_bulan', 3))
            ->toDateString();
    }

    private static function hariIniWita(): CarbonImmutable
    {
        return CarbonImmutable::today('Asia/Makassar');
    }
}
