<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

// ===================================================
// === RUTE AUTENTIKASI (LOGIN & LOGOUT) =============
// ===================================================
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $username = strtolower(trim($request->input('username')));

    // Simpan session role secara dummy
    session(['role' => $username]);

    // Arahkan ke dashboard masing-masing role berdasarkan input
    if ($username === 'admin') {
        return redirect('/admin/dashboard');
    } elseif ($username === 'sekre') {
        return redirect('/sekre/dashboard');
    } elseif ($username === 'plt-sekre') {
        return redirect('/plt-sekre/dashboard');
    } elseif ($username === 'plh-sekre') {
        return redirect('/plh-sekre/dashboard');
    } elseif ($username === 'kadis') {
        return redirect('/kadis/dashboard');
    } elseif ($username === 'plt-kadis') {
        return redirect('/plt-kadis/dashboard');
    } elseif ($username === 'plh-kadis') {
        return redirect('/plh-kadis/dashboard');
    } elseif ($username === 'kabid') {
        return redirect('/kabid/dashboard');
    } elseif ($username === 'plt-kabid') {
        return redirect('/plt-kabid/dashboard');
    } elseif ($username === 'plh-kabid') {
        return redirect('/plh-kabid/dashboard');
    } elseif ($username === 'kasubbag') {
        return redirect('/kasubbag/dashboard');
    } elseif ($username === 'plt-kasubbag') {
        return redirect('/plt-kasubbag/dashboard');
    } elseif ($username === 'plh-kasubbag') {
        return redirect('/plh-kasubbag/dashboard');
    } elseif ($username === 'staf') {
        return redirect('/staf/dashboard');
    } elseif ($username === 'arsiparis') {
        return redirect('/arsiparis/dashboard');
    }

    return redirect('/login')->with('error', 'Role atau Username tidak ditemukan!');
})->name('login.process');

Route::post('/logout', function () {
    session()->forget('role');
    return redirect('/login');
})->name('logout');


// ===================================================
// === RUTE HALAMAN UTAMA & ROLE ARSIPARIS ===========
// ===================================================
Route::get('/', function () {
    return view('auth.login');
});

Route::get('/arsiparis/dashboard', function () {
    return view('arsiparis.dashboard');
});

Route::get('/arsiparis/surat-masuk', function () {
    return view('arsiparis.surat-masuk');
});

Route::get('/arsiparis/surat-masuk/detail', function () {
    return view('arsiparis.surat-masuk-detail');
});

Route::get('/arsiparis/surat-masuk/tambah', function () {
    return view('arsiparis.surat-masuk-create');
});

Route::get('/arsiparis/surat-masuk/edit', function () {
    return view('arsiparis.surat-masuk-edit');
});

Route::get('/arsiparis/surat-masuk/disposisi', function () {
    return view('arsiparis.surat-masuk-disposisi');
});

Route::get('/arsiparis/surat-keluar', function () {
    return view('arsiparis.surat-keluar');
});

Route::get('/arsiparis/surat-keluar/tambah', function () {
    return view('arsiparis.surat-keluar-tambah');
});

Route::post('/arsiparis/surat-keluar', function () {
    return redirect('/arsiparis/surat-keluar');
})->name('arsiparis.surat-keluar.store');

Route::get('/arsiparis/surat-keluar/detail/{id?}', function ($id = 1) {
    return view('arsiparis.surat-keluar-detail', ['id' => $id]);
});

Route::get('/arsiparis/surat-keluar/edit/{id?}', function ($id = 1) {
    return view('arsiparis.surat-keluar-edit', ['id' => $id]);
});

Route::put('/arsiparis/surat-keluar/update/{id?}', function ($id = 1) {
    return redirect('/arsiparis/surat-keluar/detail/' . $id);
})->name('arsiparis.surat-keluar.update');

Route::delete('/arsiparis/surat-keluar/delete/{id?}', function ($id = 1) {
    return redirect('/arsiparis/surat-keluar');
})->name('arsiparis.surat-keluar.delete');

Route::get('/arsiparis/undangan', function () {
    return view('arsiparis.undangan');
});

Route::get('/arsiparis/undangan/tambah', function () {
    return view('arsiparis.undangan-tambah');
});

Route::post('/arsiparis/undangan', function () {
    return redirect('/arsiparis/undangan');
})->name('arsiparis.undangan.store');

Route::get('/arsiparis/undangan/detail/{id?}', function ($id = 1) {
    return view('arsiparis.undangan-detail', ['id' => $id]);
});

Route::get('/arsiparis/undangan/edit/{id?}', function ($id = 1) {
    return view('arsiparis.undangan-edit', ['id' => $id]);
});

Route::put('/arsiparis/undangan/update/{id?}', function ($id = 1) {
    return redirect('/arsiparis/undangan/detail/' . $id);
})->name('arsiparis.undangan.update');

Route::delete('/arsiparis/undangan/delete/{id?}', function ($id = 1) {
    return redirect('/arsiparis/undangan');
})->name('arsiparis.undangan.delete');

Route::get('/arsiparis/log-whatsapp', function () {
    return view('arsiparis.log-whatsapp');
});

Route::get('/profile', function () {
    return view('arsiparis.profil');
})->name('profile.edit');

Route::get('/profil', function () {
    return view('arsiparis.profil');
})->name('profil.edit');

Route::patch('/profile/update', function () {
    return redirect('/profile');
})->name('profile.update');

Route::patch('/profil/update', function () {
    return redirect('/profil');
})->name('profil.update');


// ===================================================
// === RUTE KHUSUS ROLE ADMIN ========================
// ===================================================
Route::get('/admin/dashboard', function () {
    return view('admin.dashboard');
});

Route::get('/admin/kelola-user', function () {
    return view('admin.kelola-user');
});

Route::get('/admin/kelola-user/detail/{id?}', function ($id = 1) {
    return view('admin.detail-user', ['id' => $id]);
});

Route::get('/admin/kelola-user/edit/{id?}', function ($id = 1) {
    return view('admin.edit-user', ['id' => $id]);
});

Route::put('/admin/kelola-user/update/{id?}', function ($id = 1) {
    return redirect('/admin/kelola-user');
})->name('admin.user.update');

Route::get('/admin/kelola-user/tambah', function () {
    return view('admin.tambah-user');
});

Route::post('/admin/kelola-user/store', function () {
    return redirect('/admin/kelola-user');
})->name('admin.user.store');

Route::get('/admin/surat-masuk', function () {
    return view('admin.surat-masuk');
});

Route::get('/admin/surat-masuk/tambah', function () {
    return view('admin.surat-masuk-tambah');
});

Route::post('/admin/surat-masuk/store', function () {
    return redirect('/admin/surat-masuk');
})->name('admin.surat-masuk.store');

Route::get('/admin/surat-masuk/detail/{id?}', function ($id = 1) {
    return view('admin.surat-masuk-detail', ['id' => $id]);
});

Route::get('/admin/surat-masuk/edit/{id?}', function ($id = 1) {
    return view('admin.surat-masuk-edit', ['id' => $id]);
});

Route::put('/admin/surat-masuk/update/{id?}', function ($id = 1) {
    return redirect('/admin/surat-masuk/detail/' . $id);
})->name('admin.surat-masuk.update');

Route::get('/admin/surat-masuk/disposisi/{id?}', function ($id = 1) {
    return view('admin.surat-masuk-disposisi', ['id' => $id]);
});

Route::get('/admin/surat-keluar', function () {
    return view('admin.surat-keluar');
});

Route::get('/admin/surat-keluar/tambah', function () {
    return view('admin.surat-keluar-tambah');
});

Route::post('/admin/surat-keluar/store', function () {
    return redirect('/admin/surat-keluar');
})->name('admin.surat-keluar.store');

Route::get('/admin/surat-keluar/detail/{id?}', function ($id = 1) {
    return view('admin.surat-keluar-detail', ['id' => $id]);
});

Route::get('/admin/surat-keluar/edit/{id?}', function ($id = 1) {
    return view('admin.surat-keluar-edit', ['id' => $id]);
});

Route::put('/admin/surat-keluar/update/{id?}', function ($id = 1) {
    return redirect('/admin/surat-keluar/detail/' . $id);
})->name('admin.surat-keluar.update');

Route::delete('/admin/surat-keluar/delete/{id?}', function ($id = 1) {
    return redirect('/admin/surat-keluar');
})->name('admin.surat-keluar.delete');

Route::get('/admin/undangan', function () {
    return view('admin.undangan');
});

Route::get('/admin/undangan/tambah', function () {
    return view('admin.undangan-tambah');
});

Route::post('/admin/undangan/store', function () {
    return redirect('/admin/undangan');
})->name('admin.undangan.store');

Route::get('/admin/undangan/detail/{id?}', function ($id = 1) {
    return view('admin.undangan-detail', ['id' => $id]);
});

Route::get('/admin/undangan/edit/{id?}', function ($id = 1) {
    return view('admin.undangan-edit', ['id' => $id]);
});

Route::put('/admin/undangan/update/{id?}', function ($id = 1) {
    return redirect('/admin/undangan/detail/' . $id);
})->name('admin.undangan.update');

Route::get('/admin/log-whatsapp', function () {
    return view('admin.log-whatsapp');
});

Route::get('/admin/profil', function () {
    return view('admin.profile');
})->name('admin.profil');

Route::get('/admin/profile', function () {
    return view('admin.profile');
})->name('admin.profile');

Route::patch('/admin/profil/update', function () {
    return redirect('/admin/profil');
})->name('admin.profil.update');

Route::patch('/admin/profile/update', function () {
    return redirect('/admin/profil');
})->name('admin.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE KADIS (KEPALA DINAS) =========
// ===================================================
Route::get('/kadis/dashboard', function () {
    return view('kadis.dashboard');
});

Route::get('/kadis/disposisi', function () {
    return view('kadis.disposisi');
});

Route::get('/kadis/disposisi/buat/{id?}', function ($id = 1) {
    return view('kadis.disposisi-buat', ['id' => $id]);
});

Route::get('/kadis/disposisi/detail/{id?}', function ($id = 1) {
    return view('kadis.disposisi-detail', ['id' => $id]);
});

Route::post('/kadis/disposisi/store', function () {
    return redirect('/kadis/disposisi');
})->name('kadis.disposisi.store');

Route::get('/kadis/undangan', function () {
    return view('kadis.undangan'); 
});

Route::get('/kadis/laporan/buat', function () {
    return view('kadis.laporan-undangan');
});

Route::post('/kadis/laporan/simpan', function () {
    return redirect('/kadis/undangan');
})->name('kadis.laporan.simpan');

Route::get('/kadis/undangan/teruskan', function () {
    return view('kadis.teruskan-undangan');
});

Route::post('/kadis/undangan/kirim-teruskan', function () {
    return redirect('/kadis/undangan');
})->name('kadis.undangan.kirim-teruskan');

Route::get('/kadis/profil', function () {
    return view('kadis.profile');
})->name('kadis.profil');

Route::get('/kadis/profile', function () {
    return view('kadis.profile');
})->name('kadis.profile');

Route::patch('/kadis/profil/update', function () {
    return redirect('/kadis/profil');
})->name('kadis.profil.update');

Route::patch('/kadis/profile/update', function () {
    return redirect('/kadis/profil');
})->name('kadis.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLT KEPALA DINAS =============
// ===================================================
Route::get('/plt-kadis/dashboard', function () {
    return view('plt-kadis.dashboard');
});

Route::get('/plt-kadis/disposisi', function () {
    return view('plt-kadis.disposisi');
});

Route::get('/plt-kadis/disposisi/buat/{id?}', function ($id = 1) {
    return view('plt-kadis.disposisi-buat', ['id' => $id]);
});

Route::get('/plt-kadis/disposisi/detail/{id?}', function ($id = 1) {
    return view('plt-kadis.disposisi-detail', ['id' => $id]);
});

Route::post('/plt-kadis/disposisi/store', function () {
    return redirect('/plt-kadis/disposisi');
})->name('plt-kadis.disposisi.store');

Route::get('/plt-kadis/undangan', function () {
    return view('plt-kadis.undangan');
});

Route::get('/plt-kadis/laporan/buat', function () {
    return view('plt-kadis.laporan-undangan');
});

Route::post('/plt-kadis/laporan/simpan', function () {
    return redirect('/plt-kadis/undangan');
})->name('plt-kadis.laporan.simpan');

Route::get('/plt-kadis/undangan/teruskan', function () {
    return view('plt-kadis.teruskan-undangan');
});

Route::post('/plt-kadis/undangan/kirim-teruskan', function () {
    return redirect('/plt-kadis/undangan');
})->name('plt-kadis.undangan.kirim-teruskan');

Route::get('/plt-kadis/profil', function () {
    return view('plt-kadis.profile');
})->name('plt-kadis.profil');

Route::get('/plt-kadis/profile', function () {
    return view('plt-kadis.profile');
})->name('plt-kadis.profile');

Route::patch('/plt-kadis/profil/update', function () {
    return redirect('/plt-kadis/profil');
})->name('plt-kadis.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLH KEPALA DINAS =============
// ===================================================
Route::get('/plh-kadis/dashboard', function () {
    return view('plh-kadis.dashboard');
});

Route::get('/plh-kadis/disposisi', function () {
    return view('plh-kadis.disposisi');
});

Route::get('/plh-kadis/disposisi/buat/{id?}', function ($id = 1) {
    return view('plh-kadis.disposisi-buat', ['id' => $id]);
});

Route::get('/plh-kadis/disposisi/detail/{id?}', function ($id = 1) {
    return view('plh-kadis.disposisi-detail', ['id' => $id]);
});

Route::post('/plh-kadis/disposisi/store', function () {
    return redirect('/plh-kadis.disposisi');
})->name('plh-kadis.disposisi.store');

Route::get('/plh-kadis/undangan', function () {
    return view('plh-kadis.undangan');
});

Route::get('/plh-kadis/laporan/buat', function () {
    return view('plh-kadis.laporan-undangan');
});

Route::post('/plh-kadis/laporan/simpan', function () {
    return redirect('/plh-kadis/undangan');
})->name('plh-kadis.laporan.simpan');

Route::get('/plh-kadis/undangan/teruskan', function () {
    return view('plh-kadis.teruskan-undangan');
});

Route::post('/plh-kadis/undangan/kirim-teruskan', function () {
    return redirect('/plh-kadis/undangan');
})->name('plh-kadis.undangan.kirim-teruskan');

Route::get('/plh-kadis/profil', function () {
    return view('plh-kadis.profile');
})->name('plh-kadis.profil');

Route::get('/plh-kadis/profile', function () {
    return view('plh-kadis.profile');
})->name('plh-kadis.profile');

Route::patch('/plh-kadis/profil/update', function () {
    return redirect('/plh-kadis/profil');
})->name('plh-kadis.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE SEKRE ========================
// ===================================================
Route::get('/sekre/dashboard', function () {
    return view('sekre.dashboard');
});

Route::get('/sekre/disposisi', function () {
    return view('sekre.disposisi');
});

Route::get('/sekre/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('sekre.disposisi-teruskan', ['id' => $id]);
});

Route::get('/sekre/pohon-disposisi/{id?}', function ($id = 1) {
    return view('sekre.pohon-disposisi', ['id' => $id]);
});

Route::get('/sekre/laporan/buat/{id?}', function ($id = 1) {
    return view('sekre.laporan-buat', ['id' => $id]);
});

Route::post('/sekre/laporan/store', function () {
    return redirect('/sekre/disposisi');
})->name('sekre.laporan.store');

Route::get('/sekre/undangan', function () {
    return view('sekre.undangan');
});

Route::get('/sekre/laporan-undangan/buat', function () {
    return view('sekre.laporan-undangan');
});

Route::post('/sekre/laporan/simpan', function () {
    return redirect('/sekre/undangan');
})->name('sekre.laporan.simpan');

Route::get('/sekre/undangan/teruskan', function () {
    return view('sekre.teruskan-undangan');
});

Route::post('/sekre/undangan/kirim-teruskan', function () {
    return redirect('/sekre/undangan');
})->name('sekre.undangan.kirim-teruskan');

Route::get('/sekre/profil', function () {
    return view('sekre.profile');
})->name('sekre.profil');

Route::get('/sekre/profile', function () {
    return view('sekre.profile');
})->name('sekre.profile');

Route::patch('/sekre/profil/update', function () {
    return redirect('/sekre/profil');
})->name('sekre.profil.update');

Route::patch('/sekre/profile/update', function () {
    return redirect('/sekre/profil');
})->name('sekre.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLT SEKRETARIS ===============
// ===================================================
Route::get('/plt-sekre/dashboard', function () {
    return view('plt-sekre.dashboard');
});

Route::get('/plt-sekre/disposisi', function () {
    return view('plt-sekre.disposisi');
});

Route::get('/plt-sekre/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('plt-sekre.disposisi-teruskan', ['id' => $id]);
});

Route::get('/plt-sekre/pohon-disposisi/{id?}', function ($id = 1) {
    return view('plt-sekre.pohon-disposisi', ['id' => $id]);
});

Route::get('/plt-sekre/laporan/buat/{id?}', function ($id = 1) {
    return view('plt-sekre.laporan-buat', ['id' => $id]);
});

Route::post('/plt-sekre/laporan/store', function () {
    return redirect('/plt-sekre/disposisi');
})->name('plt-sekre.laporan.store');

Route::get('/plt-sekre/undangan', function () {
    return view('plt-sekre.undangan');
});

Route::get('/plt-sekre/laporan-undangan/buat', function () {
    return view('plt-sekre.laporan-undangan');
});

Route::post('/plt-sekre/laporan/simpan', function () {
    return redirect('/plt-sekre/undangan');
})->name('plt-sekre.laporan.simpan');

Route::get('/plt-sekre/undangan/teruskan', function () {
    return view('plt-sekre.teruskan-undangan');
});

Route::post('/plt-sekre/undangan/kirim-teruskan', function () {
    return redirect('/plt-sekre/undangan');
})->name('plt-sekre.undangan.kirim-teruskan');

Route::get('/plt-sekre/profil', function () {
    return view('plt-sekre.profile');
})->name('plt-sekre.profil');

Route::get('/plt-sekre/profile', function () {
    return view('plt-sekre.profile');
})->name('plt-sekre.profile');

Route::patch('/plt-sekre/profil/update', function () {
    return redirect('/plt-sekre/profil');
})->name('plt-sekre.profil.update');

Route::patch('/plt-sekre/profile/update', function () {
    return redirect('/plt-sekre/profil');
})->name('plt-sekre.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLH SEKRETARIS ===============
// ===================================================
Route::get('/plh-sekre/dashboard', function () {
    return view('plh-sekre.dashboard');
});

Route::get('/plh-sekre/disposisi', function () {
    return view('plh-sekre.disposisi');
});

Route::get('/plh-sekre/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('plh-sekre.disposisi-teruskan', ['id' => $id]);
});

Route::get('/plh-sekre/pohon-disposisi/{id?}', function ($id = 1) {
    return view('plh-sekre.pohon-disposisi', ['id' => $id]);
});

Route::get('/plh-sekre/laporan/buat/{id?}', function ($id = 1) {
    return view('plh-sekre.laporan-buat', ['id' => $id]);
});

Route::post('/plh-sekre/laporan/store', function () {
    return redirect('/plh-sekre/disposisi');
})->name('plh-sekre.laporan.store');

Route::get('/plh-sekre/undangan', function () {
    return view('plh-sekre.undangan');
});

Route::get('/plh-sekre/laporan-undangan/buat', function () {
    return view('plh-sekre.laporan-undangan');
});

Route::post('/plh-sekre/laporan/simpan', function () {
    return redirect('/plh-sekre/undangan');
})->name('plh-sekre.laporan.simpan');

Route::get('/plh-sekre/undangan/teruskan', function () {
    return view('plh-sekre.teruskan-undangan');
});

Route::post('/plh-sekre/undangan/kirim-teruskan', function () {
    return redirect('/plh-sekre/undangan');
})->name('plh-sekre.undangan.kirim-teruskan');

Route::get('/plh-sekre/profil', function () {
    return view('plh-sekre.profile');
})->name('plh-sekre.profil');

Route::get('/plh-sekre/profile', function () {
    return view('plh-sekre.profile');
})->name('plh-sekre.profile');

Route::patch('/plh-sekre/profil/update', function () {
    return redirect('/plh-sekre/profil');
})->name('plh-sekre.profil.update');

Route::patch('/plh-sekre/profile/update', function () {
    return redirect('/plh-sekre/profil');
})->name('plh-sekre.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE KEPALA BIDANG (KABID) ========
// ===================================================
Route::get('/kabid/dashboard', function () {
    return view('kabid.dashboard');
});

Route::get('/kabid/disposisi', function () {
    return view('kabid.disposisi');
});

Route::get('/kabid/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('kabid.disposisi-teruskan', ['id' => $id]);
});

Route::get('/kabid/pohon-disposisi/{id?}', function ($id = 1) {
    return view('kabid.pohon-disposisi', ['id' => $id]);
});

Route::get('/kabid/laporan/buat/{id?}', function ($id = 1) {
    return view('kabid.laporan-buat', ['id' => $id]);
});

Route::post('/kabid/laporan/store', function () {
    return redirect('/kabid/disposisi');
})->name('kabid.laporan.store');

Route::get('/kabid/undangan', function () {
    return view('kabid.undangan');
});

Route::get('/kabid/laporan-undangan/buat', function () {
    return view('kabid.laporan-undangan');
});

Route::post('/kabid/laporan/simpan', function () {
    return redirect('/kabid/undangan');
})->name('kabid.laporan.simpan');

Route::get('/kabid/undangan/teruskan', function () {
    return view('kabid.teruskan-undangan');
});

Route::post('/kabid/undangan/kirim-teruskan', function () {
    return redirect('/kabid/undangan');
})->name('kabid.undangan.kirim-teruskan');

Route::get('/kabid/profil', function () {
    return view('kabid.profile');
})->name('kabid.profil');

Route::get('/kabid/profile', function () {
    return view('kabid.profile');
})->name('kabid.profile');

Route::patch('/kabid/profil/update', function () {
    return redirect('/kabid/profil');
})->name('kabid.profil.update');

Route::patch('/kabid/profile/update', function () {
    return redirect('/kabid/profil');
})->name('kabid.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLT KEPALA BIDANG (PLT-KABID) ==
// ===================================================
Route::get('/plt-kabid/dashboard', function () {
    return view('plt-kabid.dashboard');
});

Route::get('/plt-kabid/disposisi', function () {
    return view('plt-kabid.disposisi');
});

Route::get('/plt-kabid/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('plt-kabid.disposisi-teruskan', ['id' => $id]);
});

Route::get('/plt-kabid/pohon-disposisi/{id?}', function ($id = 1) {
    return view('plt-kabid.pohon-disposisi', ['id' => $id]);
});

Route::get('/plt-kabid/laporan/buat/{id?}', function ($id = 1) {
    return view('plt-kabid.laporan-buat', ['id' => $id]);
});

Route::post('/plt-kabid/laporan/store', function () {
    return redirect('/plt-kabid/disposisi');
})->name('plt-kabid.laporan.store');

Route::get('/plt-kabid/undangan', function () {
    return view('plt-kabid.undangan');
});

Route::get('/plt-kabid/laporan-undangan/buat', function () {
    return view('plt-kabid.laporan-undangan');
});

Route::post('/plt-kabid/laporan/simpan', function () {
    return redirect('/plt-kabid/undangan');
})->name('plt-kabid.laporan.simpan');

Route::get('/plt-kabid/undangan/teruskan', function () {
    return view('plt-kabid.teruskan-undangan');
});

Route::post('/plt-kabid/undangan/kirim-teruskan', function () {
    return redirect('/plt-kabid/undangan');
})->name('plt-kabid.undangan.kirim-teruskan');

Route::get('/plt-kabid/profil', function () {
    return view('plt-kabid.profile');
})->name('plt-kabid.profil');

Route::get('/plt-kabid/profile', function () {
    return view('plt-kabid.profile');
})->name('plt-kabid.profile');

Route::patch('/plt-kabid/profil/update', function () {
    return redirect('/plt-kabid/profil');
})->name('plt-kabid.profil.update');

Route::patch('/plt-kabid/profile/update', function () {
    return redirect('/plt-kabid/profil');
})->name('plt-kabid.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLH KEPALA BIDANG (PLH-KABID) ==
// ===================================================
Route::get('/plh-kabid/dashboard', function () {
    return view('plh-kabid.dashboard');
});

Route::get('/plh-kabid/disposisi', function () {
    return view('plh-kabid.disposisi');
});

Route::get('/plh-kabid/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('plh-kabid.disposisi-teruskan', ['id' => $id]);
});

Route::get('/plh-kabid/pohon-disposisi/{id?}', function ($id = 1) {
    return view('plh-kabid.pohon-disposisi', ['id' => $id]);
});

Route::get('/plh-kabid/laporan/buat/{id?}', function ($id = 1) {
    return view('plh-kabid.laporan-buat', ['id' => $id]);
});

Route::post('/plh-kabid/laporan/store', function () {
    return redirect('/plh-kabid/disposisi');
})->name('plh-kabid.laporan.store');

Route::get('/plh-kabid/undangan', function () {
    return view('plh-kabid.undangan');
});

Route::get('/plh-kabid/laporan-undangan/buat', function () {
    return view('plh-kabid.laporan-undangan');
});

Route::post('/plh-kabid/laporan/simpan', function () {
    return redirect('/plh-kabid/undangan');
})->name('plh-kabid.laporan.simpan');

Route::get('/plh-kabid/undangan/teruskan', function () {
    return view('plh-kabid.teruskan-undangan');
});

Route::post('/plh-kabid/undangan/kirim-teruskan', function () {
    return redirect('/plh-kabid/undangan');
})->name('plh-kabid.undangan.kirim-teruskan');

Route::get('/plh-kabid/profil', function () {
    return view('plh-kabid.profile');
})->name('plh-kabid.profil');

Route::get('/plh-kabid/profile', function () {
    return view('plh-kabid.profile');
})->name('plh-kabid.profile');

Route::patch('/plh-kabid/profil/update', function () {
    return redirect('/plh-kabid/profil');
})->name('plh-kabid.profil.update');

Route::patch('/plh-kabid/profile/update', function () {
    return redirect('/plh-kabid/profil');
})->name('plh-kabid.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE KASUBBAG (DEFINITIF) ==========
// ===================================================
Route::get('/kasubbag/dashboard', function () {
    return view('kasubbag.dashboard');
});

Route::get('/kasubbag/disposisi', function () {
    return view('kasubbag.disposisi');
});

Route::get('/kasubbag/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('kasubbag.disposisi-teruskan', ['id' => $id]);
});

Route::get('/kasubbag/pohon-disposisi/{id?}', function ($id = 1) {
    return view('kasubbag.pohon-disposisi', ['id' => $id]);
});

Route::get('/kasubbag/laporan/buat/{id?}', function ($id = 1) {
    return view('kasubbag.laporan-buat', ['id' => $id]);
});

Route::post('/kasubbag/laporan/store', function () {
    return redirect('/kasubbag/disposisi');
})->name('kasubbag.laporan.store');

Route::get('/kasubbag/undangan', function () {
    return view('kasubbag.undangan');
});

Route::get('/kasubbag/laporan-undangan/buat', function () {
    return view('kasubbag.laporan-undangan');
});

Route::post('/kasubbag/laporan/simpan', function () {
    return redirect('/kasubbag/undangan');
})->name('kasubbag.laporan.simpan');

Route::get('/kasubbag/undangan/teruskan', function () {
    return view('kasubbag.teruskan-undangan');
});

Route::post('/kasubbag/undangan/kirim-teruskan', function () {
    return redirect('/kasubbag/undangan');
})->name('kasubbag.undangan.kirim-teruskan');

Route::get('/kasubbag/profil', function () {
    return view('kasubbag.profile');
})->name('kasubbag.profil');

Route::get('/kasubbag/profile', function () {
    return view('kasubbag.profile');
})->name('kasubbag.profile');

Route::patch('/kasubbag/profil/update', function () {
    return redirect('/kasubbag/profil');
})->name('kasubbag.profil.update');

Route::patch('/kasubbag/profile/update', function () {
    return redirect('/kasubbag/profil');
})->name('kasubbag.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLT KASUBBAG ==================
// ===================================================
Route::get('/plt-kasubbag/dashboard', function () {
    return view('plt-kasubbag.dashboard');
});

Route::get('/plt-kasubbag/disposisi', function () {
    return view('plt-kasubbag.disposisi');
});

Route::get('/plt-kasubbag/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('plt-kasubbag.disposisi-teruskan', ['id' => $id]);
});

Route::get('/plt-kasubbag/pohon-disposisi/{id?}', function ($id = 1) {
    return view('plt-kasubbag.pohon-disposisi', ['id' => $id]);
});

Route::get('/plt-kasubbag/laporan/buat/{id?}', function ($id = 1) {
    return view('plt-kasubbag.laporan-buat', ['id' => $id]);
});

Route::post('/plt-kasubbag/laporan/store', function () {
    return redirect('/plt-kasubbag/disposisi');
})->name('plt-kasubbag.laporan.store');

Route::get('/plt-kasubbag/undangan', function () {
    return view('plt-kasubbag.undangan');
});

Route::get('/plt-kasubbag/laporan-undangan/buat', function () {
    return view('plt-kasubbag.laporan-undangan');
});

Route::post('/plt-kasubbag/laporan/simpan', function () {
    return redirect('/plt-kasubbag/undangan');
})->name('plt-kasubbag.laporan.simpan');

Route::get('/plt-kasubbag/undangan/teruskan', function () {
    return view('plt-kasubbag.teruskan-undangan');
});

Route::post('/plt-kasubbag/undangan/kirim-teruskan', function () {
    return redirect('/plt-kasubbag/undangan');
})->name('plt-kasubbag.undangan.kirim-teruskan');

Route::get('/plt-kasubbag/profil', function () {
    return view('plt-kasubbag.profile');
})->name('plt-kasubbag.profil');

Route::get('/plt-kasubbag/profile', function () {
    return view('plt-kasubbag.profile');
})->name('plt-kasubbag.profile');

Route::patch('/plt-kasubbag/profil/update', function () {
    return redirect('/plt-kasubbag/profil');
})->name('plt-kasubbag.profil.update');

Route::patch('/plt-kasubbag/profile/update', function () {
    return redirect('/plt-kasubbag/profil');
})->name('plt-kasubbag.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE PLH KASUBBAG ==================
// ===================================================
Route::get('/plh-kasubbag/dashboard', function () {
    return view('plh-kasubbag.dashboard');
});

Route::get('/plh-kasubbag/disposisi', function () {
    return view('plh-kasubbag.disposisi');
});

Route::get('/plh-kasubbag/disposisi/teruskan/{id?}', function ($id = 1) {
    return view('plh-kasubbag.disposisi-teruskan', ['id' => $id]);
});

Route::get('/plh-kasubbag/pohon-disposisi/{id?}', function ($id = 1) {
    return view('plh-kasubbag.pohon-disposisi', ['id' => $id]);
});

Route::get('/plh-kasubbag/laporan/buat/{id?}', function ($id = 1) {
    return view('plh-kasubbag.laporan-buat', ['id' => $id]);
});

Route::post('/plh-kasubbag/laporan/store', function () {
    return redirect('/plh-kasubbag/disposisi');
})->name('plh-kasubbag.laporan.store');

Route::get('/plh-kasubbag/undangan', function () {
    return view('plh-kasubbag.undangan');
});

Route::get('/plh-kasubbag/laporan-undangan/buat', function () {
    return view('plh-kasubbag.laporan-undangan');
});

Route::post('/plh-kasubbag/laporan/simpan', function () {
    return redirect('/plh-kasubbag/undangan');
})->name('plh-kasubbag.laporan.simpan');

Route::get('/plh-kasubbag/undangan/teruskan', function () {
    return view('plh-kasubbag.teruskan-undangan');
});

Route::post('/plh-kasubbag/undangan/kirim-teruskan', function () {
    return redirect('/plh-kasubbag/undangan');
})->name('plh-kasubbag.undangan.kirim-teruskan');

Route::get('/plh-kasubbag/profil', function () {
    return view('plh-kasubbag.profile');
})->name('plh-kasubbag.profil');

Route::get('/plh-kasubbag/profile', function () {
    return view('plh-kasubbag.profile');
})->name('plh-kasubbag.profile');

Route::patch('/plh-kasubbag/profil/update', function () {
    return redirect('/plh-kasubbag/profil');
})->name('plh-kasubbag.profil.update');

Route::patch('/plh-kasubbag/profile/update', function () {
    return redirect('/plh-kasubbag/profil');
})->name('plh-kasubbag.profil.update');


// ===================================================
// === RUTE KHUSUS ROLE STAF / JAFUNG ================
// ===================================================
Route::get('/staf/dashboard', function () {
    return view('staf.dashboard');
});

Route::get('/staf/tugas', function () {
    return view('staf.tugas');
});

Route::get('/staf/pohon-disposisi/{id?}', function ($id = 1) {
    return view('staf.pohon-disposisi', ['id' => $id]);
});

Route::get('/staf/disposisi/pohon/{id?}', function ($id = 1) {
    return view('staf.pohon-disposisi', ['id' => $id]);
});

Route::get('/staf/laporan/buat/{id?}', function ($id = 1) {
    return view('staf.laporan-buat', ['id' => $id]);
});

Route::post('/staf/laporan/store', function () {
    return redirect('/staf/tugas');
})->name('staf.laporan.store');

Route::get('/staf/undangan', function () {
    return view('staf.undangan');
});

// Rute khusus laporan undangan untuk Staf
Route::get('/staf/laporan-undangan/buat', function () {
    return view('staf.laporan-undangan');
});

Route::post('/staf/laporan/simpan', function () {
    return redirect('/staf/undangan');
})->name('staf.laporan.simpan');

Route::post('/staf/undangan/konfirmasi/{id?}', function ($id = 1) {
    return redirect('/staf/undangan');
})->name('staf.undangan.konfirmasi');

Route::get('/staf/profil', function () {
    return view('staf.profile');
})->name('staf.profil');

Route::get('/staf/profile', function () {
    return view('staf.profile');
})->name('staf.profile');

Route::patch('/staf/profil/update', function () {
    return redirect('/staf/profil');
})->name('staf.profil.update');

Route::patch('/staf/profile/update', function () {
    return redirect('/staf/profil');
})->name('staf.profil.update');