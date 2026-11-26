<?php

namespace App\Exports;

use App\Models\SuratKeluar;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export rekap surat keluar ke Excel (PRD Modul 4.8).
 *
 * Sama pola dengan SuratMasukExport: query yang sudah difilter diserahkan dari
 * RekapController agar aturan periode konsisten antara varian Excel & PDF.
 *
 * @implements FromQuery
 * @implements WithMapping<SuratKeluar>
 */
class SuratKeluarExport implements FromQuery, WithHeadings, WithMapping
{
    private int $urut = 0;

    public function __construct(private Builder $query) {}

    public function query(): Builder
    {
        return $this->query;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['No', 'Nomor Surat', 'Instansi Tujuan', 'Perihal', 'Bidang Pembuat', 'Tanggal Surat', 'Dibuat Oleh'];
    }

    /**
     * @param  SuratKeluar  $surat
     * @return array<int, string>
     */
    public function map($surat): array
    {
        return [
            ++$this->urut,
            $surat->nomor_surat,
            $surat->instansi_tujuan,
            $surat->perihal,
            $surat->bidangPembuat?->nama_bidang ?? '-',
            $surat->tanggal_surat->format('d/m/Y'),
            $surat->dibuatOleh?->name ?? '-',
        ];
    }
}
