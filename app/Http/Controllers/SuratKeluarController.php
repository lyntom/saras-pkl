<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\SuratKeluar\StoreSuratKeluarRequest;
use App\Http\Requests\SuratKeluar\UpdateSuratKeluarRequest;
use App\Models\Bidang;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\PenyimpananBerkas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pencatatan surat keluar, penomoran otomatis/manual, dan upload arsip.
 *
 * Mengikuti PRD Modul 4.4 & Lampiran B (Format Penomoran):
 *   {kode_klasifikasi}/{nomor_urut:03d}/{kode_bidang}/DISPERKIM/{tahun}
 */
class SuratKeluarController extends Controller
{
    public function showLegacy(Request $request, ?SuratKeluar $suratKeluar = null): View|RedirectResponse
    {
        $suratKeluar ??= SuratKeluar::latest()->first();

        return $suratKeluar ? $this->show($suratKeluar) : redirect('/'.$request->segment(1).'/surat-keluar');
    }

    public function editLegacy(Request $request, ?SuratKeluar $suratKeluar = null): View|RedirectResponse
    {
        $suratKeluar ??= SuratKeluar::latest()->first();

        return $suratKeluar ? $this->edit($suratKeluar) : redirect('/'.$request->segment(1).'/surat-keluar');
    }

    /**
     * Daftar surat keluar + filter bidang & rentang tanggal + pencarian
     * (nomor surat, perihal, tujuan).
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $bidangId = $request->query('bidang_id');
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $suratKeluars = SuratKeluar::query()
            ->with(['bidangPembuat', 'dibuatOleh', 'dimintaOleh'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nomor_surat', 'like', "%$q%")
                        ->orWhere('perihal', 'like', "%$q%")
                        ->orWhere('instansi_tujuan', 'like', "%$q%");
                });
            })
            ->when($bidangId, fn ($query) => $query->where('bidang_pembuat_id', $bidangId))
            ->when($dari, fn ($query) => $query->whereDate('tanggal_surat', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal_surat', '<=', $sampai))
            ->latest('tanggal_surat')
            ->paginate(10)
            ->withQueryString();

        $bidangs = Bidang::query()->orderBy('nama_bidang')->get();

        $prefix = $request->user()?->viewPrefix() ?? 'admin';
        $viewName = $request->is('arsiparis/*') ? 'arsiparis.surat-keluar' : (view()->exists("{$prefix}.surat-keluar") ? "{$prefix}.surat-keluar" : 'admin.surat-keluar');

        return view($viewName, compact('suratKeluars', 'bidangs', 'q', 'bidangId', 'dari', 'sampai'));
    }

    /**
     * Form pencatatan surat keluar baru.
     */
    public function create(): View
    {
        $bidangs = Bidang::query()->orderBy('nama_bidang')->get();
        $pemintas = User::query()
            ->whereNotIn('role', [Role::Arsiparis->value, Role::Admin->value])
            ->orderBy('name')
            ->get();

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $viewName = request()->is('arsiparis/*') ? 'arsiparis.surat-keluar-tambah' : (view()->exists("{$prefix}.surat-keluar-tambah") ? "{$prefix}.surat-keluar-tambah" : 'admin.surat-keluar-tambah');

        return view($viewName, compact('bidangs', 'pemintas'));
    }

    /**
     * Simpan surat keluar baru dengan nomor yang sudah divalidasi.
     */
    public function store(StoreSuratKeluarRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('file_dokumen');
        $data['dibuat_oleh'] = $request->user()->id;

        $suratKeluar = app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($request, $data) {
            if ($file = $request->file('file_dokumen')) {
                $data['file_dokumen'] = $berkas->simpan($file, 'surat-keluar', 'file_dokumen');
            }

            return SuratKeluar::create($data);
        });

        if ($request->is('arsiparis/*')) {
            return redirect('/arsiparis/surat-keluar')->with('status', 'Surat keluar berhasil dicatat: '.$suratKeluar->nomor_surat);
        }
        if ($request->is('admin/*')) {
            return redirect('/admin/surat-keluar')->with('status', 'Surat keluar berhasil dicatat: '.$suratKeluar->nomor_surat);
        }

        return redirect()->route('surat-keluar.index')->with('status', 'Surat keluar berhasil dicatat: '.$suratKeluar->nomor_surat);
    }

    /**
     * Detail surat keluar.
     */
    public function show(SuratKeluar $suratKeluar): View
    {
        $suratKeluar->load('bidangPembuat', 'dibuatOleh', 'dimintaOleh');

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $viewName = request()->is('arsiparis/*') ? 'arsiparis.surat-keluar-detail' : (view()->exists("{$prefix}.surat-keluar-detail") ? "{$prefix}.surat-keluar-detail" : 'admin.surat-keluar-detail');

        return view($viewName, compact('suratKeluar'));
    }

    /**
     * Form edit surat keluar.
     */
    public function edit(SuratKeluar $suratKeluar): View
    {
        $bidangs = Bidang::query()->orderBy('nama_bidang')->get();
        $pemintas = User::query()
            ->whereNotIn('role', [Role::Arsiparis->value, Role::Admin->value])
            ->orderBy('name')
            ->get();

        $prefix = request()->user()?->viewPrefix() ?? 'admin';
        $viewName = request()->is('arsiparis/*') ? 'arsiparis.surat-keluar-edit' : (view()->exists("{$prefix}.surat-keluar-edit") ? "{$prefix}.surat-keluar-edit" : 'admin.surat-keluar-edit');

        return view($viewName, compact('suratKeluar', 'bidangs', 'pemintas'));
    }

    /**
     * Perbarui metadata / file surat keluar.
     */
    public function update(UpdateSuratKeluarRequest $request, SuratKeluar $suratKeluar): RedirectResponse
    {
        $data = $request->safe()->except('file_dokumen');
        app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($request, $suratKeluar, $data) {
            if ($file = $request->file('file_dokumen')) {
                $data['file_dokumen'] = $berkas->ganti($suratKeluar->file_dokumen, $file, 'surat-keluar', 'file_dokumen');
            }

            return $suratKeluar->update($data);
        });

        if ($request->is('arsiparis/*')) {
            return redirect('/arsiparis/surat-keluar')->with('status', 'Surat keluar berhasil diperbarui.');
        }
        if ($request->is('admin/*')) {
            return redirect('/admin/surat-keluar')->with('status', 'Surat keluar berhasil diperbarui.');
        }

        return redirect()->route('surat-keluar.index')->with('status', 'Surat keluar berhasil diperbarui.');
    }

    /**
     * Hapus surat keluar beserta file fisiknya.
     */
    public function destroy(SuratKeluar $suratKeluar): RedirectResponse
    {
        app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($suratKeluar) {
            $berkas->hapusSetelahSimpan($suratKeluar->file_dokumen);

            return $suratKeluar->delete();
        });

        if (request()->is('arsiparis/*')) {
            return redirect('/arsiparis/surat-keluar')->with('status', 'Surat keluar berhasil dihapus.');
        }
        if (request()->is('admin/*')) {
            return redirect('/admin/surat-keluar')->with('status', 'Surat keluar berhasil dihapus.');
        }

        return redirect()->route('surat-keluar.index')->with('status', 'Surat keluar berhasil dihapus.');
    }
}
