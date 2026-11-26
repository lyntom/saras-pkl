@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Disposisi Saya')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">


    <!-- BAGIAN 1: DISPOSISI BARU, BUTUH TINDAKAN AWAL -->
    <div class="space-y-4">
        <h2 class="font-bold text-gray-900 text-lg px-1">Disposisi Baru, Butuh Tindakan Awal</h2>

        <div class="space-y-3">
            @forelse ($perluDisposisiAwal as $surat)
                <div class="bg-white border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                    <div class="space-y-1">
                        <h4 class="font-bold text-gray-900 text-base">{{ $surat->perihal }}</h4>
                        <p class="text-xs text-gray-600">{{ $surat->asal_instansi }} &middot; No. {{ $surat->nomor_surat_asal }} &middot; diterima {{ $surat->tanggal_diterima?->format('d/m/Y') }}</p>
                    </div>
                    <a href="{{ route('disposisi.create', $surat) }}" class="bg-amber-100 border border-amber-400 hover:bg-amber-200 text-amber-900 text-xs font-bold px-6 py-2 rounded-lg shadow-sm transition self-end sm:self-center inline-block">
                        Buat
                    </a>
                </div>
            @empty
                <div class="bg-white border border-dashed border-gray-300 rounded-xl p-6 text-center text-sm text-gray-500">
                    Tidak ada surat masuk yang memerlukan disposisi awal.
                </div>
            @endforelse
        </div>
    </div>

    @include('disposisi._tugas-saya', ['tugas' => $tugasSaya, 'judul' => 'Tugas Saya'])

    <!-- BAGIAN 2: RIWAYAT DISPOSISI (TERKIRIM) -->
    <div class="space-y-4 pt-4">
        <h2 class="font-bold text-gray-900 text-lg px-1">Riwayat Disposisi (Terkirim)</h2>

        <div class="space-y-3">
            @forelse ($riwayatDisposisi as $riwayat)
                <div class="bg-gray-100 border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                    <div class="space-y-1">
                        <h4 class="font-bold text-gray-900 text-base">{{ $riwayat->suratMasuk->perihal }}</h4>
                        <p class="text-xs text-gray-600">{{ $riwayat->suratMasuk->asal_instansi }} &middot; Kepada: {{ $riwayat->kepadaUser?->name ?? '-' }} &middot; {{ $riwayat->tanggal_disposisi?->format('d/m/Y H:i') }}</p>
                    </div>

                    <div class="flex items-center gap-2 self-end sm:self-center">
                        <span class="bg-amber-100 border border-amber-300 text-amber-800 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                            {{ $riwayat->status?->label() ?? 'Ditindaklanjuti' }}
                        </span>
                        <a href="{{ route('surat-masuk.disposisi', $riwayat->suratMasuk) }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 text-xs font-semibold px-4 py-1.5 rounded-lg shadow-sm transition inline-block">
                            Lihat Disposisi
                        </a>
                    </div>
                </div>
            @empty
                <div class="bg-white border border-dashed border-gray-300 rounded-xl p-6 text-center text-sm text-gray-500">
                    Belum ada riwayat disposisi terkirim.
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
