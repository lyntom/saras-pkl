@php
    $waktuLewat = $peserta->undangan?->sudahLewat() ?? false;
@endphp
@if ($waktuLewat)
    <div data-kehadiran-terkunci class="space-y-3 rounded-xl border border-red-200 bg-red-50 p-4">
        <p class="text-sm font-semibold text-red-700">Konfirmasi kehadiran ditutup karena waktu mulai acara sudah lewat (WITA).</p>
        <div class="flex flex-wrap gap-2">
            <button type="button" disabled class="rounded-xl border border-gray-300 bg-gray-100 px-5 py-2 text-xs text-gray-400 cursor-not-allowed">Hadir</button>
            <button type="button" disabled class="rounded-xl border border-gray-300 bg-gray-100 px-5 py-2 text-xs text-gray-400 cursor-not-allowed">Tidak Hadir</button>
        </div>
        @if ($peserta->status_kehadiran === \App\Enums\StatusKehadiran::TidakMenghadiri && $peserta->alasan_tidak_hadir)
            <p class="text-xs text-red-700">Alasan: {{ $peserta->alasan_tidak_hadir }}</p>
        @endif
    </div>
@elseif (! $peserta->sudahKonfirmasi())
    <form method="POST" action="{{ route('kehadiran.konfirmasi', $peserta) }}" class="space-y-4"
          x-data="{ tidakHadir: {{ old('status_kehadiran') === 'tidak_menghadiri' ? 'true' : 'false' }} }">
        @csrf
        @method('PATCH')
        <p class="text-sm font-bold text-gray-800">Konfirmasi Kehadiran Anda:</p>
        <div class="flex flex-wrap gap-2">
            <button type="submit" name="status_kehadiran" value="menghadiri" class="border border-emerald-400 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 text-xs px-5 py-2 rounded-xl font-bold cursor-pointer">Hadir</button>
            <button type="button" @click="tidakHadir = !tidakHadir" class="border border-red-300 bg-red-50 text-red-700 hover:bg-red-100 text-xs px-5 py-2 rounded-xl font-semibold cursor-pointer">Tidak Hadir</button>
        </div>
        <div class="space-y-2" x-show="tidakHadir" x-cloak>
            <label class="block text-xs font-bold text-gray-700">Alasan <span class="font-normal">(wajib bila tidak hadir)</span>
                <textarea name="alasan_tidak_hadir" rows="3" maxlength="500" :disabled="!tidakHadir" :required="tidakHadir"
                          class="mt-1 w-full border border-gray-300 rounded-xl p-3 text-sm font-normal text-gray-800">{{ old('alasan_tidak_hadir') }}</textarea>
            </label>
            <button type="submit" name="status_kehadiran" value="tidak_menghadiri" class="bg-red-600 hover:bg-red-700 text-white font-semibold text-xs px-5 py-2 rounded-xl cursor-pointer">Kirim Konfirmasi Tidak Hadir</button>
        </div>
    </form>
@else
    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 space-y-1">
        <p class="text-xs font-semibold text-gray-600">Status: Telah Dikonfirmasi (Terkunci)</p>
        @if ($peserta->status_kehadiran === \App\Enums\StatusKehadiran::TidakMenghadiri && $peserta->alasan_tidak_hadir)
            <p class="text-xs text-red-700">Alasan: {{ $peserta->alasan_tidak_hadir }}</p>
        @endif
    </div>
@endif

@if ($peserta->sudahKonfirmasi() || ($teruskanSebelumKonfirmasi ?? false))
    @php
        $nodeDisposisi = $peserta->undangan?->suratMasuk?->disposisis()
            ->where('kepada_user_id', auth()->id())
            ->where('status', '!=', \App\Enums\StatusDisposisi::Selesai)
            ->latest('tanggal_disposisi')->first();
    @endphp
    @if ($nodeDisposisi && auth()->user()->can('teruskan', $nodeDisposisi))
        <a href="{{ route('disposisi.teruskan.create', ['disposisi' => $nodeDisposisi, 'undangan' => 1]) }}" class="inline-block mt-3 bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs px-5 py-2 rounded-xl">Teruskan Undangan</a>
    @elseif (! $nodeDisposisi && auth()->user()->bisaMeneruskan())
        <p class="mt-2 text-xs text-gray-500 italic">Belum ada disposisi untuk diteruskan</p>
    @endif
@endif
