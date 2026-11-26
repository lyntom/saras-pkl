<?php

namespace App\Http\Controllers;

use App\Models\Disposisi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cetak lembar disposisi resmi ke PDF (PRD Modul 4.8).
 *
 * Satu node disposisi = satu lembar disposisi. Lembar memuat kop surat
 * Disperkim, data surat masuk terkait, chip instruksi yang dipilih, catatan arahan, dan
 * laporan hasil bila node sudah dilaporkan.
 *
 * Otorisasi lewat policy 'cetak' (middleware route): pihak yang boleh melihat
 * pohon disposisi surat ini boleh pula mencetak lembarnya.
 */
class CetakDisposisiController extends Controller
{
    public function __invoke(Disposisi $disposisi): Response
    {
        Gate::authorize('cetak', $disposisi);

        // Data tampilan node: surat induk, pengirim/penerima, instruksi terpilih,
        // dan laporan hasil (bila ada) beserta pelapornya.
        $disposisi->load([
            'suratMasuk.dicatatOleh',
            'dariUser.bidang',
            'kepadaUser.bidang',
            'instruksis',
            'laporan.dilaporkanOleh',
        ]);

        $pdf = Pdf::loadView('cetak.disposisi', [
            'disposisi' => $disposisi,
        ])->setPaper('a4', 'portrait');

        // Nama file: lembar-disposisi-{id}.pdf; tampilkan inline di browser.
        return $pdf->stream("lembar-disposisi-{$disposisi->id}.pdf");
    }
}
