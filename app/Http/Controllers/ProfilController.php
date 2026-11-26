<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profil\UpdatePasswordProfilRequest;
use App\Http\Requests\Profil\UpdateProfilRequest;
use App\Services\PenyimpananBerkas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Profil mandiri (PRD Modul 4.1).
 *
 * Berbeda dari PenggunaController (Arsiparis mengelola SEMUA akun), di sini
 * tiap user yang login mengelola akunnya SENDIRI. Karena itu tidak ada route
 * model binding {pengguna}: sasaran selalu $request->user(). Route ada di grup
 * 'auth' tanpa Gate khusus — semua peran berhak menyunting profilnya.
 *
 * Yang boleh diubah: nama, NIP, nomor WhatsApp, foto profil, dan kata sandi
 * sendiri (dengan verifikasi sandi lama). Role/bidang/status di luar kuasa
 * user dan hanya ditampilkan sebagai info baca-saja di view.
 */
class ProfilController extends Controller
{
    public function editPassword(Request $request): View
    {
        return view('profil.password', ['pengguna' => $request->user()]);
    }

    /**
     * Halaman profil: form data diri + panel ganti kata sandi.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $vp = $user->viewPrefix();
        $view = "{$vp}.profile";
        if (! view()->exists($view)) {
            $view = "{$vp}.profil";
        }
        if (! view()->exists($view)) {
            $view = 'admin.profile';
        }

        return view($view, [
            'pengguna' => $user->loadMissing(['bidang', 'subBagian']),
            'user' => $user,
        ]);
    }

    /**
     * Perbarui data profil sendiri. Foto lama dihapus bila diganti yang baru.
     */
    public function update(UpdateProfilRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->except('foto_profil');

        app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($request, $user, $data) {
            if ($file = $request->file('foto_profil')) {
                $data['foto_profil'] = $berkas->ganti($user->foto_profil, $file, 'foto-profil', 'foto_profil');
            }

            return $user->update($data);
        });

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    /**
     * Unggah / ganti foto profil sendiri secara terpisah.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $maxKb = (int) config('saras.upload.max_size_kb', 5120);

        $request->validate([
            'foto_profil' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ], [
            'foto_profil.required' => 'Pilih file foto terlebih dahulu.',
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto_profil.max' => 'Ukuran foto maksimal '.($maxKb / 1024).' MB.',
        ]);

        $user = $request->user();

        app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($request, $user) {
            $path = $berkas->ganti($user->foto_profil, $request->file('foto_profil'), 'foto-profil', 'foto_profil');

            return $user->update(['foto_profil' => $path]);
        });

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil sendiri (kembali ke avatar bawaan).
     */
    public function destroyFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->foto_profil) {
            app(PenyimpananBerkas::class)->transaksi(function (PenyimpananBerkas $berkas) use ($user) {
                $berkas->hapusSetelahSimpan($user->foto_profil);

                return $user->update(['foto_profil' => null]);
            });
        }

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Foto profil berhasil dihapus.');
    }

    /**
     * Ganti kata sandi sendiri. Sandi lama sudah diverifikasi di Form Request
     * (aturan 'current_password'); di sini tinggal simpan sandi baru.
     */
    public function updatePassword(UpdatePasswordProfilRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => Hash::make($request->validated()['password']),
            'wajib_ganti_sandi' => false,
        ])->save();

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Kata sandi berhasil diubah.');
    }
}
