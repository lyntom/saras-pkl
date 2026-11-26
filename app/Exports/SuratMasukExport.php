<?php

namespace App\Exports;

use App\Models\SuratMasuk;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export rekap surat masuk ke Excel (PRD Modul 4.8).
 *
 * Query difilter per periode (bulan/tahun) di luar kelas ini lalu diserahkan
 * lewat constructor, agar aturan filter sama persis dengan yang dipakai untuk
 * varian PDF (satu sumber kebenaran di RekapController).
 *
 * @implements FromQuery
 * @implements WithMapping<SuratMasuk>
 */
class SuratMasukExport implements FromQuery, WithHeadings, WithMapping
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
        return ['No', 'Nomor Surat Asal', 'Asal Instansi', 'Perihal', 'Kategori', 'Tanggal Surat', 'Tanggal Diterima', 'Status', 'Diteruskan Ke'];
    }

    /**
     * @param  SuratMasuk  $surat
     * @return array<int, string>
     */
    public function map($surat): array
    {
        return [
            ++$this->urut,
            $surat->nomor_surat_asal,
            $surat->asal_instansi,
            $surat->perihal,
            $surat->kategori->label(),
            $surat->tanggal_surat->format('d/m/Y'),
            $surat->tanggal_diterima->format('d/m/Y'),
            $surat->status->label(),
            $surat->diteruskanKe?->name ?? '-',
        ];
    }
}
