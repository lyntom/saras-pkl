@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Disposisi Saya')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">


    <div>
        <h2 class="font-bold text-gray-900 text-xl px-1">Disposisi Masuk (Tugas Saya)</h2>
    </div>

    <div class="space-y-4">
        @forelse ($tugasSaya as $disposisi)
            <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex justify-between items-start">
                    <div class="space-y-1">
                        <h3 class="font-bold text-gray-900 text-lg">{{ $disposisi->suratMasuk->perihal }}</h3>
                        <p class="text-xs text-gray-600">{{ $disposisi->suratMasuk->asal_instansi }} &middot; Dari {{ $disposisi->dariUser?->name }} &middot; No. {{ $disposisi->suratMasuk->nomor_surat_asal }} - {{ $disposisi->tanggal_disposisi?->format('d/m/Y H:i') }}</p>
                    </div>
                    <span class="bg-yellow-100 border border-yellow-400 text-yellow-800 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                        {{ $disposisi->status?->label() ?? 'Ditindaklanjuti' }}
                    </span>
                </div>

                @if ($disposisi->catatan_arahan || $disposisi->labelInstruksi())
                    <div class="bg-gray-100 border border-gray-200 rounded-xl p-3 text-xs text-gray-700 min-h-[50px] space-y-2">
                        @if ($disposisi->catatan_arahan)
                            <div class="font-medium">{{ $disposisi->catatan_arahan }}</div>
                        @endif
                        @if ($disposisi->labelInstruksi())
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach ($disposisi->labelInstruksi() as $instruksi)
                                    <span class="bg-white border border-gray-300 px-2.5 py-0.5 rounded text-[11px] font-semibold text-gray-700 whitespace-normal break-words max-w-full min-w-0">
                                        {{ $instruksi }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
                    @can('teruskan', $disposisi)
                        <a href="{{ route('disposisi.teruskan.create', $disposisi) }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                            Teruskan Disposisi
                        </a>
                    @endcan
                    @can('lapor', $disposisi)
                        <a href="{{ route('laporan.create', $disposisi) }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                            Isi Laporan
                        </a>
                    @endcan
                    <a href="{{ route('surat-masuk.disposisi', $disposisi->suratMasuk) }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                        Lihat Disposisi
                    </a>
                </div>
            </div>
        @empty
            <div class="bg-white border border-dashed border-gray-300 rounded-2xl p-8 text-center text-sm text-gray-500">
                Belum ada tugas disposisi masuk untuk Anda.
            </div>
        @endforelse
    </div>

    @if ($riwayatDisposisi->isNotEmpty())
        <div class="pt-6">
            <h2 class="font-bold text-gray-900 text-xl px-1 mb-4">Riwayat Disposisi Terkirim</h2>
            <div class="space-y-3">
                @foreach ($riwayatDisposisi as $riwayat)
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div class="space-y-1">
                            <h4 class="font-bold text-gray-900 text-sm">{{ $riwayat->suratMasuk->perihal }}</h4>
                            <p class="text-xs text-gray-500">Kepada: {{ $riwayat->kepadaUser?->name ?? '-' }} &middot; {{ $riwayat->tanggal_disposisi?->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-2.5 py-1 rounded">
                                {{ $riwayat->status?->label() }}
                            </span>
                            <a href="{{ route('surat-masuk.disposisi', $riwayat->suratMasuk) }}" class="bg-white border border-gray-300 hover:bg-gray-100 text-gray-800 text-xs px-3 py-1.5 rounded transition">
                                Detail
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
