<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusUser;
use App\Http\Requests\Pengguna\ResetPasswordRequest;
use App\Http\Requests\Pengguna\StorePenggunaRequest;
use App\Http\Requests\Pengguna\UpdatePenggunaRequest;
use App\Models\Bidang;
use App\Models\SubBagian;
use App\Models\User;
use App\Services\ResetKataSandi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * CRUD Akun Pegawai (PRD Modul 4.1) — dikelola Admin.
 *
 * Otorisasi: seluruh route grup di bawah middleware 'can:kelola-akun'
 * (lihat routes/web.php), dan tiap Form Request mengecek ulang Gate yang sama
 * sebagai lapis kedua. Tidak ada registrasi publik — akun lahir dari sini.
 *
 * Selain data profil, Admin juga bisa mereset kata sandi pegawai
 * (keputusan auth awal) lewat aksi resetPassword terpisah.
 */
class PenggunaController extends Controller
{
    public function showLegacy(Request $request, ?User $pengguna = null): View
    {
        return $this->show($pengguna ?? $request->user());
    }

    public function editLegacy(Request $request, ?User $pengguna = null): View
    {
        return $this->edit($pengguna ?? $request->user());
    }

    /**
     * Daftar akun pegawai + pencarian (nama, email, NIP) & filter role.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = $request->query('role');

        $penggunas = User::query()
            ->with('bidang')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%$q%")
                        ->orWhere('username', 'like', "%$q%")
                        ->orWhere('email', 'like', "%$q%")
                        ->orWhere('nip', 'like', "%$q%");
                });
            })
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view(view()->exists('admin.kelola-user') ? 'admin.kelola-user' : 'pengguna.index', [
            'penggunas' => $penggunas,
            'q' => $q,
            'role' => $role,
            'roleOptions' => Role::cases(),
        ]);
    }

    /**
     * Form tambah akun pegawai baru.
     */
    public function create(): View
    {
        return view(view()->exists('admin.tambah-user') ? 'admin.tambah-user' : 'pengguna.create', $this->formData());
    }

    /**
     * Simpan akun pegawai baru. Password awal ditetapkan Admin (di-hash
     * otomatis lewat cast 'password' => 'hashed' pada model User).
     */
    public function store(StorePenggunaRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $pengguna = new User($request->validated());
            if (! $pengguna->forceFill(['wajib_ganti_sandi' => true])->save()) {
                throw new RuntimeException('Akun tidak dapat dibuat.');
            }
        });

        return redirect()
            ->route('pengguna.index')
            ->with('status', 'Akun pegawai berhasil dibuat.');
    }

    /**
     * Form edit data akun. Penggantian password TIDAK di sini (alur terpisah).
     */
    /**
     * Detail akun pegawai.
     */
    public function show(User $pengguna): View
    {
        $pengguna->loadMissing(['bidang', 'subBagian']);
        $view = view()->exists('admin.detail-user') ? 'admin.detail-user' : 'pengguna.show';

        return view($view, compact('pengguna'));
    }

    public function edit(User $pengguna): View
    {
        return view(view()->exists('admin.edit-user') ? 'admin.edit-user' : 'pengguna.edit', array_merge($this->formData($pengguna), [
            'pengguna' => $pengguna,
        ]));
    }

    /**
     * Perbarui data akun pegawai (tanpa menyentuh password).
     */
    public function update(UpdatePenggunaRequest $request, User $pengguna): RedirectResponse
    {
        DB::transaction(function () use ($request, $pengguna) {
            $pengguna = User::whereKey($pengguna->id)->lockForUpdate()->firstOrFail();
            if (! $pengguna->update($request->validated())) {
                throw new RuntimeException('Data akun tidak dapat diperbarui.');
            }
        });

        return redirect()
            ->route('pengguna.index')
            ->with('status', 'Data akun pegawai berhasil diperbarui.');
    }

    /**
     * Atur ulang kata sandi pegawai oleh Admin dan cabut seluruh akses lama.
     */
    public function resetPassword(ResetPasswordRequest $request, User $pengguna): RedirectResponse
    {
        app(ResetKataSandi::class)->reset($pengguna, $request->validated()['password'], $request);

        return redirect()
            ->route('pengguna.edit', $pengguna)
            ->with('status', 'Kata sandi berhasil diatur ulang. Pengguna harus login kembali.');
    }

    /**
     * Hapus akun pegawai.
     *
     * Dua penjaga sebelum menghapus:
     *   1. Tidak boleh menghapus akun sendiri (mencegah Arsiparis mengunci diri).
     *   2. Tidak boleh menghapus akun yang punya jejak arsip (surat/disposisi):
     *      FK memakai restrictOnDelete demi keutuhan arsip resmi, jadi DB akan
     *      menolak. Kita cegah lebih awal & sarankan nonaktifkan sebagai gantinya.
     */
    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->id === $request->user()->id) {
            return redirect()
                ->route('pengguna.index')
                ->with('error', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        if ($pengguna->punyaJejakArsip()) {
            return redirect()
                ->route('pengguna.index')
                ->with('error', 'Akun ini sudah terpakai di arsip surat/disposisi/undangan dan tidak bisa dihapus. Nonaktifkan akun sebagai gantinya.');
        }

        $hasil = DB::transaction(function () use ($pengguna) {
            $pengguna = User::whereKey($pengguna->id)->lockForUpdate()->firstOrFail();
            if ($pengguna->punyaJejakArsip()) {
                return redirect()->route('pengguna.index')->with('error', 'Akun ini sudah terpakai di arsip dan tidak bisa dihapus. Nonaktifkan akun sebagai gantinya.');
            }
            if (! $pengguna->delete()) {
                throw new RuntimeException('Akun tidak dapat dihapus.');
            }
        });
        if ($hasil instanceof RedirectResponse) {
            return $hasil;
        }

        return redirect()
            ->route('pengguna.index')
            ->with('status', 'Akun pegawai berhasil dihapus.');
    }

    /**
     * Data pendukung form (create & edit): pilihan role, status, & organisasi.
     *
     * @return array<string, mixed>
     */
    private function formData(?User $pengguna = null): array
    {
        $roles = Role::cases();
        $bidangs = Bidang::orderBy('nama_bidang')->get();
        $subBagians = SubBagian::orderBy('nama_sub_bagian')->get();

        return [
            'roles' => $roles,
            'roleOptions' => $roles,
            'statusOptions' => StatusUser::cases(),
            'bidangs' => $bidangs,
            'subBagians' => $subBagians,
            'formPenggunaData' => [
                'role' => old('role', $pengguna?->role?->value ?? ''),
                'statusJabatan' => old('status_jabatan', $pengguna?->status_jabatan ?? 'definitif'),
                'bidangId' => (string) old('bidang_id', $pengguna?->bidang_id ?? ''),
                'subBagianId' => (string) old('sub_bagian_id', $pengguna?->sub_bagian_id ?? ''),
                'sekretariatId' => $bidangs->firstWhere('nama_bidang', 'Sekretariat')?->id,
                'roleLabels' => collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all(),
                'roleVariants' => collect($roles)->filter(fn ($r) => $r->mendukungStatusJabatan())->pluck('value')->values()->all(),
                'bidangs' => $bidangs->map->only(['id', 'nama_bidang'])->values()->all(),
                'subBagians' => $subBagians->map->only(['id', 'bidang_id', 'nama_sub_bagian'])->values()->all(),
            ],
        ];
    }
}
