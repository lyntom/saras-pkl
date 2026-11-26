<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\StatusKehadiran;
use App\Http\Requests\Undangan\KelolaPesertaRequest;
use App\Jobs\KirimNotifikasiWa;
use App\Models\Undangan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UndanganPesertaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Undangan::class);
        $q = trim((string) $request->query('q', $request->query('cari', '')));
        $undangans = Undangan::query()->where('diteruskan_ke', $request->user()->id)
            ->with('suratMasuk')->withCount('pesertas')
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where('nama_acara', 'like', "%$q%")->orWhere('tempat_acara', 'like', "%$q%")))
            ->latest('tanggal_pelaksanaan')->paginate(10)->withQueryString();

        return view($request->user()->viewPrefix().'.undangan-masuk', compact('undangans', 'q'));
    }

    public function edit(Request $request, Undangan $undangan): View
    {
        Gate::authorize('kelolaPeserta', $undangan);
        $undangan->load('suratMasuk', 'pesertas.user');
        $pegawaiOptions = $this->pegawaiAktif()->orderBy('name')->get();

        return view($request->user()->viewPrefix().'.undangan-kelola-peserta', compact('undangan', 'pegawaiOptions'));
    }

    public function update(KelolaPesertaRequest $request, Undangan $undangan): RedirectResponse
    {
        $terpilih = array_map('intval', $request->validated('peserta'));
        $pesertaBaru = DB::transaction(function () use ($undangan, $terpilih) {
            // Kunci yang sama dengan konfirmasi agar peserta yang baru konfirmasi tidak ikut dicabut.
            $undangan = Undangan::whereKey($undangan->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('kelolaPeserta', $undangan);
            $pesertas = $undangan->pesertas()->lockForUpdate()->get();
            $dicabut = $pesertas->whereNotIn('user_id', $terpilih);
            if ($dicabut->contains(fn ($peserta) => $peserta->sudahKonfirmasi())) {
                throw ValidationException::withMessages(['peserta' => 'Peserta yang sudah konfirmasi tidak boleh dicabut.']);
            }

            $ditambah = array_values(array_diff($terpilih, $pesertas->pluck('user_id')->all()));
            $pegawaiBaru = $this->pegawaiAktif()->whereKey($ditambah)->lockForUpdate()->get();
            if ($pegawaiBaru->count() !== count($ditambah)) {
                throw ValidationException::withMessages(['peserta' => 'Peserta baru harus pegawai aktif selain Admin dan Arsiparis.']);
            }

            $undangan->pesertas()->whereKey($dicabut->pluck('id'))->delete();

            return $pegawaiBaru->map(fn ($user) => $undangan->pesertas()->create([
                'user_id' => $user->id, 'status_kehadiran' => StatusKehadiran::MenungguKonfirmasi,
            ]));
        });

        $jeda = (int) config('saras.wa.stagger_delay_seconds', 6);
        foreach ($pesertaBaru as $index => $peserta) {
            KirimNotifikasiWa::undanganBaru($peserta)->kirim($index * $jeda);
        }

        return redirect()->route('undangan.peserta.edit', $undangan)->with('status', 'Peserta undangan berhasil diperbarui.');
    }

    private function pegawaiAktif()
    {
        return User::query()->where('status', 'aktif')
            ->whereNotIn('role', [Role::Admin->value, Role::Arsiparis->value]);
    }
}
