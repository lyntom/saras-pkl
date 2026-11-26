<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CetakDisposisiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisposisiController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\KehadiranController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotifikasiWaController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SuratKeluarController;
use App\Http\Controllers\SuratMasukController;
use App\Http\Controllers\UndanganController;
use App\Http\Controllers\UndanganPesertaController;
use Illuminate\Support\Facades\Route;

// ===================================================
// === RUTE AUTENTIKASI (LOGIN & LOGOUT) =============
// ===================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil mandiri (semua peran)
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::get('/profil/ganti-kata-sandi', [ProfilController::class, 'editPassword'])->name('profil.password.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/foto', [ProfilController::class, 'updateFoto'])->name('profil.foto.update');
    Route::delete('/profil/foto', [ProfilController::class, 'destroyFoto'])->name('profil.foto.destroy');
    Route::put('/profil/kata-sandi', [ProfilController::class, 'updatePassword'])->name('profil.password');
    Route::get('/profile', fn () => redirect()->route('profil.edit'))->name('profile.edit');
    Route::patch('/profil/update', [ProfilController::class, 'update'])->name('profil.update.legacy');
    Route::patch('/profile/update', [ProfilController::class, 'update'])->name('profile.update.legacy');

    // Persuratan — Arsiparis
    Route::middleware('can:kelola-surat')->group(function () {
        Route::resource('surat-masuk', SuratMasukController::class)
            ->parameters(['surat-masuk' => 'suratMasuk']);
        Route::resource('surat-keluar', SuratKeluarController::class)
            ->parameters(['surat-keluar' => 'suratKeluar']);
        Route::get('/undangan/create', [UndanganController::class, 'createMandiri'])
            ->name('undangan.create-mandiri');
        Route::post('/undangan', [UndanganController::class, 'storeMandiri'])
            ->name('undangan.store-mandiri');
        Route::get('/undangan/lengkapi-agenda', [UndanganController::class, 'pilihSurat'])
            ->name('undangan.pilih-surat');
        Route::resource('undangan', UndanganController::class)
            ->except(['create', 'store'])
            ->parameters(['undangan' => 'undangan']);
        Route::get('/surat-masuk/{suratMasuk}/undangan/create', [UndanganController::class, 'create'])
            ->name('undangan.lengkapi');
        Route::post('/surat-masuk/{suratMasuk}/undangan', [UndanganController::class, 'store'])
            ->name('undangan.lengkapi.store');

        Route::get('/wa-log', [NotifikasiWaController::class, 'index'])
            ->name('wa-log.index');
        Route::post('/undangan/{undangan}/reminder-kehadiran', [NotifikasiWaController::class, 'reminderKehadiran'])
            ->name('undangan.reminder-kehadiran');

        Route::get('/rekap/surat-masuk', [RekapController::class, 'suratMasuk'])
            ->name('rekap.surat-masuk');
        Route::get('/rekap/surat-keluar', [RekapController::class, 'suratKeluar'])
            ->name('rekap.surat-keluar');
    });

    // CRUD Akun Pegawai — Admin
    Route::middleware('can:kelola-akun')->group(function () {
        Route::resource('pengguna', PenggunaController::class)
            ->parameters(['pengguna' => 'pengguna']);
        Route::patch('/pengguna/{pengguna}/reset-password', [PenggunaController::class, 'resetPassword'])
            ->name('pengguna.reset-password');
    });

    // Disposisi & Rantai Koordinasi
    Route::get('/disposisi', [DisposisiController::class, 'index'])
        ->middleware('can:akses-disposisi')
        ->name('disposisi.index');
    Route::get('/surat-masuk/{suratMasuk}/disposisi', [DisposisiController::class, 'tree'])
        ->middleware('can:lihatDisposisi,suratMasuk')
        ->name('surat-masuk.disposisi');
    Route::get('/surat-masuk/{suratMasuk}/disposisi/create', [DisposisiController::class, 'create'])
        ->middleware('can:buatDisposisiAwal,suratMasuk')
        ->name('disposisi.create');
    Route::post('/surat-masuk/{suratMasuk}/disposisi', [DisposisiController::class, 'store'])
        ->name('disposisi.store');
    Route::get('/disposisi/{disposisi}/teruskan', [DisposisiController::class, 'teruskanForm'])
        ->middleware('can:teruskan,disposisi')
        ->name('disposisi.teruskan.create');
    Route::post('/disposisi/{disposisi}/teruskan', [DisposisiController::class, 'teruskan'])
        ->name('disposisi.teruskan.store');
    Route::get('/disposisi/{disposisi}/laporan/create', [LaporanController::class, 'create'])
        ->middleware('can:lapor,disposisi')
        ->name('laporan.create');
    Route::post('/disposisi/{disposisi}/laporan', [LaporanController::class, 'store'])
        ->name('laporan.store');
    Route::post('/disposisi/{disposisi}/reminder-laporan', [NotifikasiWaController::class, 'reminderLaporan'])
        ->middleware('can:ingatkanLaporan,disposisi')
        ->name('disposisi.reminder-laporan');
    Route::get('/disposisi/{disposisi}/cetak', CetakDisposisiController::class)
        ->middleware('can:cetak,disposisi')
        ->name('disposisi.cetak');

    // Undangan masuk dan penunjukan peserta oleh Kadis tujuan.
    Route::get('/undangan-masuk', [UndanganPesertaController::class, 'index'])
        ->middleware('can:viewAny,App\Models\Undangan')->name('undangan.masuk');
    Route::get('/undangan/{undangan}/peserta', [UndanganPesertaController::class, 'edit'])
        ->middleware('can:kelolaPeserta,undangan')->name('undangan.peserta.edit');
    Route::patch('/undangan/{undangan}/peserta', [UndanganPesertaController::class, 'update'])
        ->name('undangan.peserta.update');

    // Kehadiran Undangan
    Route::get('/undangan-saya', [KehadiranController::class, 'index'])
        ->name('kehadiran.index');
    Route::patch('/kehadiran/{undanganPeserta}', [KehadiranController::class, 'konfirmasi'])
        ->name('kehadiran.konfirmasi');

    // Berkas Dokumen (Surat Masuk, Surat Keluar, Lampiran Laporan, Fallback Storage)
    Route::get('/dokumen/surat-masuk/{suratMasuk}', [DokumenController::class, 'suratMasuk'])->name('dokumen.surat-masuk');
    Route::get('/dokumen/surat-keluar/{suratKeluar}', [DokumenController::class, 'suratKeluar'])->name('dokumen.surat-keluar');
    Route::get('/dokumen/laporan-file/{file}', [DokumenController::class, 'laporanFile'])->name('dokumen.laporan-file');
    Route::get('/storage/{folder}/{filename}', [DokumenController::class, 'filePublik'])->where('filename', '.*')->name('dokumen.storage-fallback');
});

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

require __DIR__.'/legacy.php';
