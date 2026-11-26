<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisposisiController;
use App\Http\Controllers\KehadiranController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotifikasiWaController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SuratKeluarController;
use App\Http\Controllers\SuratMasukController;
use App\Http\Controllers\UndanganController;
use App\Http\Controllers\UndanganPesertaController;
use Illuminate\Support\Facades\Route;

// Alias URL lama. Resolusi data dan otorisasi berada di controller masing-masing.
Route::middleware('auth')->group(function () {
    foreach (['arsiparis', 'admin'] as $prefix) {
        Route::get("/{$prefix}/dashboard", [DashboardController::class, 'index']);

        Route::middleware('can:kelola-surat')->group(function () use ($prefix) {
            Route::get("/{$prefix}/surat-masuk", [SuratMasukController::class, 'index']);
            Route::get("/{$prefix}/surat-masuk/tambah", [SuratMasukController::class, 'create']);
            Route::post("/{$prefix}/surat-masuk/store", [SuratMasukController::class, 'store'])->name("{$prefix}.surat-masuk.store");
            Route::get("/{$prefix}/surat-masuk/detail/{suratMasuk?}", [SuratMasukController::class, 'showLegacy']);
            Route::get("/{$prefix}/surat-masuk/edit/{suratMasuk?}", [SuratMasukController::class, 'editLegacy']);
            Route::get("/{$prefix}/surat-masuk/disposisi/{suratMasuk?}", [SuratMasukController::class, 'disposisiLegacy']);

            if ($prefix === 'admin') {
                Route::put('/admin/surat-masuk/update/{suratMasuk}', [SuratMasukController::class, 'update'])->name('admin.surat-masuk.update');
                Route::delete('/admin/surat-masuk/delete/{suratMasuk}', [SuratMasukController::class, 'destroy'])->name('admin.surat-masuk.delete');
                Route::get('/admin/disposisi', fn () => redirect('/disposisi'));
            }

            Route::get("/{$prefix}/surat-keluar", [SuratKeluarController::class, 'index']);
            Route::get("/{$prefix}/surat-keluar/tambah", [SuratKeluarController::class, 'create']);
            $storeSuratKeluar = $prefix === 'admin' ? '/admin/surat-keluar/store' : '/arsiparis/surat-keluar';
            Route::post($storeSuratKeluar, [SuratKeluarController::class, 'store'])->name("{$prefix}.surat-keluar.store");
            Route::get("/{$prefix}/surat-keluar/detail/{suratKeluar?}", [SuratKeluarController::class, 'showLegacy']);
            Route::get("/{$prefix}/surat-keluar/edit/{suratKeluar?}", [SuratKeluarController::class, 'editLegacy']);
            Route::put("/{$prefix}/surat-keluar/update/{suratKeluar}", [SuratKeluarController::class, 'update'])->name("{$prefix}.surat-keluar.update");
            Route::delete("/{$prefix}/surat-keluar/delete/{suratKeluar}", [SuratKeluarController::class, 'destroy'])->name("{$prefix}.surat-keluar.delete");

            Route::get("/{$prefix}/undangan", [UndanganController::class, 'index']);
            Route::get("/{$prefix}/undangan/tambah/{suratMasuk?}", [UndanganController::class, 'createLegacy']);
            $storeUndangan = $prefix === 'admin' ? '/admin/undangan/store' : '/arsiparis/undangan';
            Route::post($storeUndangan, [UndanganController::class, 'storeLegacy'])->name("{$prefix}.undangan.store");
            Route::get("/{$prefix}/undangan/detail/{undangan?}", [UndanganController::class, 'showLegacy']);
            Route::get("/{$prefix}/undangan/edit/{undangan?}", [UndanganController::class, 'editLegacy']);
            Route::put("/{$prefix}/undangan/update/{undangan}", [UndanganController::class, 'update'])->name("{$prefix}.undangan.update");
            Route::delete("/{$prefix}/undangan/delete/{undangan}", [UndanganController::class, 'destroy'])->name("{$prefix}.undangan.delete");
            Route::get("/{$prefix}/log-whatsapp", [NotifikasiWaController::class, 'index']);
        });

        Route::get("/{$prefix}/profil", [ProfilController::class, 'edit'])->name("{$prefix}.profil");
        Route::get("/{$prefix}/profile", [ProfilController::class, 'edit'])->name("{$prefix}.profile");
        Route::patch("/{$prefix}/profil/update", [ProfilController::class, 'update'])->name("{$prefix}.profil.update");
        Route::patch("/{$prefix}/profile/update", [ProfilController::class, 'update'])->name("{$prefix}.profile.update");
    }

    Route::middleware('can:kelola-akun')->group(function () {
        Route::get('/admin/kelola-user', [PenggunaController::class, 'index']);
        Route::get('/admin/kelola-user/tambah', [PenggunaController::class, 'create']);
        Route::post('/admin/kelola-user/store', [PenggunaController::class, 'store'])->name('admin.user.store');
        Route::get('/admin/kelola-user/detail/{pengguna?}', [PenggunaController::class, 'showLegacy']);
        Route::get('/admin/kelola-user/edit/{pengguna?}', [PenggunaController::class, 'editLegacy']);
        Route::put('/admin/kelola-user/update/{pengguna}', [PenggunaController::class, 'update'])->name('admin.user.update');
        Route::delete('/admin/kelola-user/delete/{pengguna}', [PenggunaController::class, 'destroy'])->name('admin.user.delete');
    });

    $rolePrefixes = [
        'kadis', 'plt-kadis', 'plh-kadis',
        'sekre', 'plt-sekre', 'plh-sekre',
        'kabid', 'plt-kabid', 'plh-kabid',
        'kasubbag', 'plt-kasubbag', 'plh-kasubbag',
        'staf',
    ];

    foreach ($rolePrefixes as $prefix) {
        Route::get("/{$prefix}/dashboard", [DashboardController::class, 'index']);
        Route::get("/{$prefix}/disposisi", [DisposisiController::class, 'index']);
        if ($prefix === 'staf') {
            Route::get('/staf/tugas', [DisposisiController::class, 'index']);
        }

        Route::get("/{$prefix}/disposisi/buat/{suratMasuk?}", [DisposisiController::class, 'createLegacy']);
        Route::post("/{$prefix}/disposisi/store", [DisposisiController::class, 'storeLegacy'])->name("{$prefix}.disposisi.store");
        Route::get("/{$prefix}/disposisi/teruskan/{disposisi?}", [DisposisiController::class, 'teruskanLegacy']);
        Route::get("/{$prefix}/disposisi/detail/{suratMasuk?}", [DisposisiController::class, 'treeLegacy']);
        Route::get("/{$prefix}/pohon-disposisi/{suratMasuk?}", [DisposisiController::class, 'treeLegacy']);
        Route::get("/{$prefix}/disposisi/pohon/{suratMasuk?}", [DisposisiController::class, 'treeLegacy']);

        Route::get("/{$prefix}/laporan/buat/{disposisi?}", [LaporanController::class, 'createLegacy']);
        Route::post("/{$prefix}/laporan/store", [LaporanController::class, 'storeLegacy'])->name("{$prefix}.laporan.store");
        Route::get("/{$prefix}/undangan", [KehadiranController::class, 'index']);
        if (in_array($prefix, ['kadis', 'plt-kadis', 'plh-kadis'], true)) {
            Route::get("/{$prefix}/undangan-masuk", [UndanganPesertaController::class, 'index'])
                ->middleware('can:viewAny,App\Models\Undangan');
            Route::get("/{$prefix}/undangan/{undangan}/peserta", [UndanganPesertaController::class, 'edit'])
                ->middleware('can:kelolaPeserta,undangan');
            Route::patch("/{$prefix}/undangan/{undangan}/peserta", [UndanganPesertaController::class, 'update']);
        }
        Route::get("/{$prefix}/undangan/teruskan/{undangan?}", [DisposisiController::class, 'teruskanUndanganLegacy'])->name("{$prefix}.undangan.teruskan");

        Route::get("/{$prefix}/profil", [ProfilController::class, 'edit'])->name("{$prefix}.profil");
        Route::get("/{$prefix}/profile", [ProfilController::class, 'edit'])->name("{$prefix}.profile");
        Route::patch("/{$prefix}/profil/update", [ProfilController::class, 'update'])->name("{$prefix}.profil.update");
        Route::patch("/{$prefix}/profile/update", [ProfilController::class, 'update'])->name("{$prefix}.profile.update");
    }
});
