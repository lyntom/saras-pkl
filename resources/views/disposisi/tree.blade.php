@php
    $layout = 'layouts.app';
    if (auth()->check()) {
        $prefix = auth()->user()->viewPrefix();
        if (view()->exists("layouts.{$prefix}")) {
            $layout = "layouts.{$prefix}";
        }
    }
@endphp
@extends($layout)

@section('title', 'SARAS - Pohon Disposisi Surat')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">
        <div class="flex justify-between items-center border-b border-gray-200 pb-4">
            <x-back-link :href="auth()->user()->can('kelola-surat') ? route('surat-masuk.index') : route('disposisi.index')" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </x-back-link>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-12">Disposisi Surat</h2>
        </div>

        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg">{{ $suratMasuk->perihal }}</h3>
                    <div class="text-xs sm:text-sm text-gray-600 mt-1">
                        Nomor: <span class="font-medium text-gray-800">{{ $suratMasuk->nomor_surat_asal }}</span> &nbsp;&middot;&nbsp; Asal: <span class="font-medium text-gray-800">{{ $suratMasuk->asal_instansi }}</span> &nbsp;&middot;&nbsp; Diterima: <span class="font-medium text-gray-800">{{ $suratMasuk->tanggal_diterima?->format('d/m/Y') }}</span>
                    </div>
                </div>
                @if ($suratMasuk->file_scan || $suratMasuk->file_surat)
                    <div class="flex items-center gap-2 shrink-0">
                        <x-preview-surat :surat-masuk="$suratMasuk" label="Buka File Surat" />
                        <a href="{{ route('dokumen.surat-masuk', $suratMasuk) }}?download=1" class="border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-semibold px-3 py-2 rounded-xl shadow-sm transition inline-flex items-center space-x-1">
                            <span>Unduh</span>
                        </a>
                    </div>
                @endif
            </div>
            <div class="flex flex-wrap justify-between items-center text-xs sm:text-sm text-gray-600 gap-2 border-t border-gray-100 pt-3">
                <div class="flex items-center space-x-2">
                    <span>Status:</span>
                    <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold px-3 py-1 rounded-full text-xs">{{ $suratMasuk->status->label() }}</span>
                    @if ($suratMasuk->sifat_surat)
                        <span class="border border-rose-400 text-rose-600 bg-rose-50 font-semibold px-3 py-1 rounded-full text-xs">{{ $suratMasuk->sifat_surat->label() }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-8 relative">
            @forelse ($suratMasuk->disposisiAkar as $node)
                @include('disposisi._node', ['node' => $node, 'isRoot' => true])
            @empty
                <div class="text-center py-12 text-gray-500 text-sm">
                    Surat ini belum didisposisikan oleh pimpinan.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
