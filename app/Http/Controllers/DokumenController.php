<?php

namespace App\Http\Controllers;

use App\Models\LaporanDisposisiFile;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DokumenController extends Controller
{
    /**
     * Buka atau unduh berkas scan surat masuk.
     */
    public function suratMasuk(Request $request, SuratMasuk $suratMasuk): Response
    {
        Gate::authorize('view', $suratMasuk);

        $path = $this->normalisasiPath((string) ($suratMasuk->file_scan ?: $suratMasuk->file_surat));

        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas fisik surat masuk tidak ditemukan di server.');
        }

        $filename = basename($path);

        if ($request->boolean('download')) {
            return Storage::disk('public')->download($path, $filename);
        }

        return Storage::disk('public')->response($path, $filename);
    }

    /**
     * Buka atau unduh berkas final surat keluar.
     */
    public function suratKeluar(Request $request, SuratKeluar $suratKeluar): Response
    {
        $path = $this->normalisasiPath((string) $suratKeluar->file_dokumen);

        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas fisik surat keluar tidak ditemukan di server.');
        }

        $filename = basename($path);

        if ($request->boolean('download')) {
            return Storage::disk('public')->download($path, $filename);
        }

        return Storage::disk('public')->response($path, $filename);
    }

    /**
     * Buka atau unduh berkas lampiran laporan hasil disposisi.
     */
    public function laporanFile(Request $request, LaporanDisposisiFile $file): Response
    {
        $suratMasuk = $file->laporanDisposisi?->disposisi?->suratMasuk;
        abort_unless($suratMasuk, 403, 'Lampiran tidak terhubung ke arsip surat.');
        Gate::authorize('view', $suratMasuk);

        $rawPath = (string) $file->file_path;
        $path = $this->normalisasiPath($rawPath);

        if (! Storage::disk('public')->exists($path)) {
            if (file_exists(storage_path('app/public/'.$path))) {
                $path = storage_path('app/public/'.$path);

                return response()->file($path, [
                    'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.($file->keterangan ?: basename($path)).'"',
                ]);
            }
            if (file_exists(public_path('storage/'.$path))) {
                $path = public_path('storage/'.$path);

                return response()->file($path, [
                    'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.($file->keterangan ?: basename($path)).'"',
                ]);
            }
            abort(404, 'Berkas bukti laporan tidak ditemukan di server.');
        }

        $filename = $file->keterangan ?: basename($path);

        if ($request->boolean('download')) {
            return Storage::disk('public')->download($path, $filename);
        }

        return Storage::disk('public')->response($path, $filename);
    }

    /**
     * Melayani berkas di storage publik sebagai fallback saat symlink / webserver terkendala.
     */
    public function filePublik(Request $request, string $folder, string $filename): Response
    {
        abort_unless(in_array($folder, ['surat-masuk', 'surat-keluar', 'laporan-disposisi', 'foto-profil'], true), 404);
        $path = $this->normalisasiPath("{$folder}/{$filename}");
        $variants = [$path, 'public/'.$path, 'storage/'.$path, '/storage/'.$path];

        // URL lama harus tunduk pada policy yang sama dengan endpoint dokumen.
        if ($folder === 'surat-masuk') {
            $surat = SuratMasuk::whereIn('file_scan', $variants)->first();
            if ($surat) {
                return $this->suratMasuk($request, $surat);
            }
        } elseif ($folder === 'laporan-disposisi') {
            $file = LaporanDisposisiFile::whereIn('file_path', $variants)->first();
            if ($file) {
                return $this->laporanFile($request, $file);
            }
        } elseif ($folder === 'surat-keluar') {
            $surat = SuratKeluar::whereIn('file_dokumen', $variants)->first();
            if ($surat) {
                return $this->suratKeluar($request, $surat);
            }
        } elseif ($folder === 'foto-profil') {
            abort_unless(User::whereIn('foto_profil', $variants)->exists(), 404);
        }

        if ($folder !== 'foto-profil') {
            Gate::authorize('kelola-surat');
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $originalName = basename($path);

        if ($request->boolean('download')) {
            return Storage::disk('public')->download($path, $originalName);
        }

        return Storage::disk('public')->response($path, $originalName);
    }

    /** Tolak traversal; prefix URL lama hanya dihapus dari awal path. */
    private function normalisasiPath(string $path): string
    {
        abort_if(str_contains($path, '..') || preg_match('/[\\\\\x00-\x1F]/', $path), 404);

        return (string) preg_replace('#^/?(?:public/|storage/)#', '', $path);
    }
}
