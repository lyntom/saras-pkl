@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
    $terpilih = collect(old('peserta', $undangan->pesertas->pluck('user_id')->all()))->map(fn ($id) => (int) $id)->all();
    $terkonfirmasi = $undangan->pesertas->filter(fn ($peserta) => $peserta->sudahKonfirmasi())->pluck('user_id')->all();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Kelola Peserta Undangan')

@section('content')
<div class="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:px-6">
    <x-back-link :href="route('undangan.masuk')">Kembali ke Undangan Masuk</x-back-link>
    <div>
        <h1 class="text-2xl font-semibold text-gray-900">Kelola Peserta</h1>
        <p class="mt-1 text-gray-600">{{ $undangan->nama_acara }}</p>
        <p class="mt-1 text-sm text-gray-500">{{ $undangan->tanggal_pelaksanaan->format('d/m/Y') }} · {{ substr((string) $undangan->waktu_mulai, 0, 5) }} WITA · {{ $undangan->tempat_acara }}</p>
        @if ($undangan->suratMasuk)
            <x-preview-surat :surat-masuk="$undangan->suratMasuk" />
        @endif
    </div>
    @include('undangan._peserta-readonly')
    <form method="POST" action="{{ route('undangan.peserta.update', $undangan) }}" class="space-y-5 rounded-xl border border-gray-200 bg-white p-5">
        @csrf
        @method('PATCH')
        <x-form-errors />
        <p class="text-sm text-gray-600">Pilih pegawai aktif yang diundang. Peserta yang sudah konfirmasi tetap terdaftar dan tidak dapat dicabut.</p>
        {{-- Field hadir meskipun semua checkbox dicabut; daftar kosong diperbolehkan. --}}
        <input type="hidden" name="_daftar_peserta" value="1">
        @foreach ($undangan->pesertas as $peserta)
            @if ($peserta->sudahKonfirmasi())
                <input type="hidden" name="peserta[]" value="{{ $peserta->user_id }}">
            @elseif (! $pegawaiOptions->contains('id', $peserta->user_id))
                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="peserta[]" value="{{ $peserta->user_id }}" @checked(in_array($peserta->user_id, $terpilih, true)) class="rounded border-gray-300 text-blue-600">
                    {{ $peserta->user?->name ?? '-' }} <span class="text-gray-500">(peserta terdaftar)</span>
                </label>
            @endif
        @endforeach
        <div class="max-h-80 space-y-2 overflow-y-auto">
            @forelse ($pegawaiOptions as $pegawai)
                <label class="flex items-center gap-3 rounded-lg p-2 hover:bg-gray-50">
                    <input type="checkbox" name="peserta[]" value="{{ $pegawai->id }}"
                        @checked(in_array($pegawai->id, $terpilih, true) || in_array($pegawai->id, $terkonfirmasi, true))
                        @disabled(in_array($pegawai->id, $terkonfirmasi, true))
                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span class="text-sm">{{ $pegawai->name }} <span class="text-gray-500">— {{ $pegawai->jabatan_lengkap ?? $pegawai->role->label() }}</span></span>
                </label>
            @empty
                <p class="text-sm text-gray-500">Belum ada pegawai aktif.</p>
            @endforelse
        </div>
        <x-button>Simpan Peserta</x-button>
    </form>
</div>
@endsection
