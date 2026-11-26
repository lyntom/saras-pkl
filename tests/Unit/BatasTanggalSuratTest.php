<?php

namespace Tests\Unit;

use App\Support\BatasTanggalSurat;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class BatasTanggalSuratTest extends TestCase
{
    public function test_batas_akhir_bulan_dan_tahun_kabisat_tidak_melompat_ke_bulan_berikutnya(): void
    {
        $this->travelTo(CarbonImmutable::parse('2028-02-29 00:30:00', 'Asia/Makassar'));
        try {
            $this->assertSame('2028-02-29', BatasTanggalSurat::hariIni());
            $this->assertSame('2026-02-28', BatasTanggalSurat::minimalMasuk());
            $this->assertSame('2027-11-29', BatasTanggalSurat::minimalKeluar());

            $this->travelTo(CarbonImmutable::parse('2026-05-31 00:30:00', 'Asia/Makassar'));
            $this->assertSame('2026-02-28', BatasTanggalSurat::minimalKeluar());
        } finally {
            $this->travelBack();
        }
    }
}
