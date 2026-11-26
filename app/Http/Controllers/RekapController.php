<?php

namespace App\Http\Controllers;

use App\Exports\SuratKeluarExport;
use App\Exports\SuratMasukExport;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Export rekap surat masuk & surat keluar per periode (PRD Modul 4.8).
 *
 * Difilter per bulan/tahun (opsional; kosong = semua data). Tiap rekap tersedia
 * dua format: Excel (.xlsx) lewat maatwebsite/excel, atau PDF lewat dompdf.
 * Aturan filter periode dipusatkan di sini agar Excel & PDF selalu konsisten.
 *
 * Seluruh route controller ini berada di grup 'can:kelola-surat' (Arsiparis).
 */
class RekapController extends Controller
{
    /**
     * Rekap surat masuk. Query param:
     *   - bulan (1-12, opsional), tahun (opsional), format (excel|pdf, default excel).
     */
    public function suratMasuk(Request $request): Response
    {
        [$bulan, $tahun] = $this->periode($request);

        $query = SuratMasuk::query()
            ->with('diteruskanKe')
            ->when($bulan, fn (Builder $q) => $q->whereMonth('tanggal_diterima', $bulan))
            ->when($tahun, fn (Builder $q) => $q->whereYear('tanggal_diterima', $tahun))
            ->orderBy('tanggal_diterima');

        $namaFile = $this->namaFile('rekap-surat-masuk', $bulan, $tahun);

        if ($this->format($request) === 'pdf') {
            $pdf = Pdf::loadView('cetak.rekap-surat-masuk', [
                'suratMasuks' => $query->get(),
                'periode' => $this->labelPeriode($bulan, $tahun),
            ])->setPaper('a4', 'landscape');

            return $pdf->download("$namaFile.pdf");
        }

        return Excel::download(new SuratMasukExport($query), "$namaFile.xlsx");
    }

    /**
     * Rekap surat keluar. Query param sama dengan suratMasuk(), plus:
     *   - bidang_id (opsional) untuk menyaring bidang pembuat.
     */
    public function suratKeluar(Request $request): Response
    {
        [$bulan, $tahun] = $this->periode($request);
        $bidangId = $request->query('bidang_id');

        $query = SuratKeluar::query()
            ->with('bidangPembuat', 'dibuatOleh')
            ->when($bulan, fn (Builder $q) => $q->whereMonth('tanggal_surat', $bulan))
            ->when($tahun, fn (Builder $q) => $q->whereYear('tanggal_surat', $tahun))
            ->when($bidangId, fn (Builder $q) => $q->where('bidang_pembuat_id', $bidangId))
            ->orderBy('tanggal_surat');

        $namaFile = $this->namaFile('rekap-surat-keluar', $bulan, $tahun);

        if ($this->format($request) === 'pdf') {
            $pdf = Pdf::loadView('cetak.rekap-surat-keluar', [
                'suratKeluars' => $query->get(),
                'periode' => $this->labelPeriode($bulan, $tahun),
            ])->setPaper('a4', 'landscape');

            return $pdf->download("$namaFile.pdf");
        }

        return Excel::download(new SuratKeluarExport($query), "$namaFile.xlsx");
    }

    /**
     * Ambil & normalkan periode dari request.
     *
     * @return array{0: ?int, 1: ?int} [bulan, tahun] — null bila tak diisi/di luar rentang.
     */
    private function periode(Request $request): array
    {
        $bulan = (int) $request->query('bulan');
        $tahun = (int) $request->query('tahun');

        return [
            ($bulan >= 1 && $bulan <= 12) ? $bulan : null,
            $tahun > 0 ? $tahun : null,
        ];
    }

    /** Format keluaran: 'pdf' atau 'excel' (default). */
    private function format(Request $request): string
    {
        return $request->query('format') === 'pdf' ? 'pdf' : 'excel';
    }

    /** Nama file rekap, disisipi periode bila ada (mis. rekap-surat-masuk-09-2026). */
    private function namaFile(string $prefix, ?int $bulan, ?int $tahun): string
    {
        $bagian = array_filter([
            $bulan ? str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) : null,
            $tahun ?: null,
        ]);

        return $bagian === [] ? $prefix : $prefix.'-'.implode('-', $bagian);
    }

    /** Label periode manusiawi untuk header PDF (mis. "September 2026" / "Semua Periode"). */
    private function labelPeriode(?int $bulan, ?int $tahun): string
    {
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return match (true) {
            $bulan && $tahun => "{$namaBulan[$bulan]} {$tahun}",
            (bool) $bulan => $namaBulan[$bulan],
            (bool) $tahun => (string) $tahun,
            default => 'Semua Periode',
        };
    }
}
