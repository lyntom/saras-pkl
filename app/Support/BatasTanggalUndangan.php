<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class BatasTanggalUndangan
{
    public static function hariIni(): string
    {
        return CarbonImmutable::today('Asia/Makassar')->toDateString();
    }

    public static function maksimal(): string
    {
        return CarbonImmutable::today('Asia/Makassar')
            ->addMonthsNoOverflow((int) config('saras.tanggal_undangan.toleransi_bulan', 6))
            ->toDateString();
    }
}
