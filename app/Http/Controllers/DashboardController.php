<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusDisposisi;
use App\Enums\StatusSurat;
use App\Models\Disposisi;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\Undangan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard per role (PRD Modul 4.9).
     *
     * Arsiparis melihat ringkasan arsip lembaga (jumlah surat, undangan,
     * disposisi berjalan/selesai). Peran lain (Kadis, Sekretaris, Kabid, Kasubbag, Staf)
     * melihat ringkasan disposisi yang ditujukan ke dirinya sendiri.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isArsiparisOrAdmin = $user->hasRole(Role::Arsiparis) || $user->hasRole(Role::Admin);

        return $isArsiparisOrAdmin
            ? $this->dashboardArsiparis($request, $user)
            : $this->dashboardPegawai($user);
    }

    /**
     * Dashboard Arsiparis / Admin: statistik arsip + daftar data terbaru sesuai filter.
     */
    private function dashboardArsiparis(Request $request, User $user): View
    {
        $statistik = [
            'surat_masuk' => SuratMasuk::count(),
            'surat_keluar' => SuratKeluar::count(),
            'undangan' => Undangan::count(),
            'disposisi_aktif' => SuratMasuk::where('status', StatusSurat::Proses)->count(),
            'disposisi_selesai' => SuratMasuk::where('status', StatusSurat::Selesai)->count(),
        ];

        // Whitelist parameter kategori
        $kategoriInput = (string) $request->query('kategori', 'surat_masuk');
        $kategori = match ($kategoriInput) {
            'surat_keluar' => 'surat_keluar',
            'undangan' => 'undangan',
            default => 'surat_masuk',
        };

        // Whitelist parameter urut tanggal
        $urutInput = strtolower((string) $request->query('urut', 'desc'));
        $urut = in_array($urutInput, ['asc', 'terlama', 'terlama_terbaru'], true) ? 'asc' : 'desc';

        if ($kategori === 'surat_keluar') {
            $items = SuratKeluar::query()
                ->orderBy('tanggal_surat', $urut)
                ->take(5)
                ->get();
        } elseif ($kategori === 'undangan') {
            $items = Undangan::query()
                ->orderBy('tanggal_pelaksanaan', $urut)
                ->take(5)
                ->get();
        } else {
            $items = SuratMasuk::query()
                ->with('diteruskanKe')
                ->orderBy('tanggal_diterima', $urut)
                ->take(5)
                ->get();
        }

        $viewName = $user->viewPrefix().'.dashboard';
        if (! view()->exists($viewName)) {
            $viewName = 'admin.dashboard';
        }

        return view($viewName, [
            'user' => $user,
            'isArsiparis' => true,
            'statistik' => $statistik,
            'kategori' => $kategori,
            'urut' => $urut,
            'items' => $items,
            'suratTerbaru' => $items,
        ]);
    }

    /**
     * Dashboard Pegawai/Pejabat: total disposisi yang ditujukan ke user login,
     * dengan breakdown periode (hari ini / bulan ini / tahun ini) berdasarkan
     * tanggal_disposisi, plus daftar tugas terbaru.
     */
    private function dashboardPegawai($user): View
    {
        $now = now();
        $milikSaya = Disposisi::where('kepada_user_id', $user->id);

        $perluDisposisiAwal = collect();
        $countPerluDisposisiAwal = 0;
        $countPerluHariIni = 0;
        $countPerluBulanIni = 0;
        $countPerluTahunIni = 0;

        // Jika Kadis, tambahkan tugas "Surat Masuk yang menunggu Disposisi Awal"
        if ($user->hasRole(Role::KepalaDinas)) {
            $queryPerluDisposisiAwal = SuratMasuk::query()
                ->where('diteruskan_ke', $user->id)
                ->whereDoesntHave('disposisiAwal');

            $countPerluDisposisiAwal = (clone $queryPerluDisposisiAwal)->count();
            $countPerluHariIni = (clone $queryPerluDisposisiAwal)->whereDate('tanggal_diterima', $now->toDateString())->count();
            $countPerluBulanIni = (clone $queryPerluDisposisiAwal)
                ->whereMonth('tanggal_diterima', $now->month)
                ->whereYear('tanggal_diterima', $now->year)
                ->count();
            $countPerluTahunIni = (clone $queryPerluDisposisiAwal)->whereYear('tanggal_diterima', $now->year)->count();

            $perluDisposisiAwal = (clone $queryPerluDisposisiAwal)
                ->latest('tanggal_diterima')
                ->take(5)
                ->get();
        }

        $statistik = [
            'total' => (clone $milikSaya)->count() + $countPerluDisposisiAwal,
            'hari_ini' => (clone $milikSaya)->whereDate('tanggal_disposisi', $now->toDateString())->count() + $countPerluHariIni,
            'bulan_ini' => (clone $milikSaya)
                ->whereMonth('tanggal_disposisi', $now->month)
                ->whereYear('tanggal_disposisi', $now->year)
                ->count() + $countPerluBulanIni,
            'tahun_ini' => (clone $milikSaya)->whereYear('tanggal_disposisi', $now->year)->count() + $countPerluTahunIni,
        ];

        // 5 tugas disposisi terbaru yang ditujukan ke saya.
        $tugasTerbaru = Disposisi::query()
            ->where('kepada_user_id', $user->id)
            ->with(['suratMasuk', 'dariUser'])
            ->latest('tanggal_disposisi')
            ->take(5)
            ->get();

        // 5 Laporan Hasil Selesai (Untuk semua pimpinan/pegawai yang terlibat dalam surat tersebut)
        $laporanSelesai = Disposisi::query()
            ->where('status', StatusDisposisi::Selesai)
            ->whereHas('laporan')
            ->whereHas('suratMasuk', function ($q) use ($user) {
                $q->where('diteruskan_ke', $user->id)
                    ->orWhereHas('disposisis', function ($q2) use ($user) {
                        $q2->where('dari_user_id', $user->id)
                            ->orWhere('kepada_user_id', $user->id);
                    });
            })
            ->with(['suratMasuk', 'kepadaUser', 'laporan.dilaporkanOleh'])
            ->latest('updated_at')
            ->take(5)
            ->get();

        $viewName = $user->viewPrefix().'.dashboard';
        if (! view()->exists($viewName)) {
            $viewName = 'staf.dashboard';
        }

        return view($viewName, [
            'user' => $user,
            'isArsiparis' => false,
            'statistik' => $statistik,
            'tugasTerbaru' => $tugasTerbaru,
            'perluDisposisiAwal' => $perluDisposisiAwal,
            'laporanSelesai' => $laporanSelesai,
        ]);
    }
}
