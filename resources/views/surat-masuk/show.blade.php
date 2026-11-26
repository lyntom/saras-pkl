@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - ADMIN - Detail Surat Masuk')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6 relative">

        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <a href="{{ route('surat-masuk.index') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow">Detail Surat</h2>
            <form action="{{ route('surat-masuk.destroy', $suratMasuk) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus surat ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-red-600 hover:text-red-800 font-bold text-sm transition">
                    Hapus
                </button>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Nomor Surat Asal</label>
                <input type="text" readonly value="{{ $suratMasuk->nomor_surat_asal }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Asal Instansi</label>
                <input type="text" readonly value="{{ $suratMasuk->asal_instansi }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Tanggal Surat</label>
                <input type="text" readonly value="{{ $suratMasuk->tanggal_surat?->format('d/m/Y') }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Tanggal Diterima</label>
                <input type="text" readonly value="{{ $suratMasuk->tanggal_diterima?->format('d/m/Y') }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Perihal</label>
                <div class="w-full border border-gray-300 rounded-xl p-3.5 text-sm text-gray-700 bg-gray-50 h-32 overflow-y-auto">
                    {{ $suratMasuk->perihal }}
                </div>
            </div>

            <div class="space-y-6">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Dicatat Oleh</label>
                    <input type="text" readonly value="{{ $suratMasuk->dicatatOleh?->name ?? 'Admin / Arsiparis' }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Diteruskan Ke</label>
                    <input type="text" readonly value="{{ $suratMasuk->diteruskanKe?->name ?? 'Kepala Dinas' }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
                </div>
            </div>

        </div>

        <div class="space-y-1.5 pt-2">
            <label class="block text-xs font-bold text-gray-800 uppercase">File Surat Asli</label>
            @if ($suratMasuk->file_scan || $suratMasuk->file_surat)
                <div class="w-full sm:w-1/2 border border-gray-300 rounded-xl p-3 bg-gray-50 flex items-center justify-between gap-2">
                    <span class="text-sm text-gray-700 font-medium truncate">{{ basename($suratMasuk->file_scan ?? $suratMasuk->file_surat) }}</span>
                    <div class="flex items-center gap-2 shrink-0">
                        <x-preview-surat :surat-masuk="$suratMasuk" label="Pratinjau Surat" />
                    </div>
                </div>
            @else
                <div class="w-full sm:w-1/2 border border-gray-300 rounded-xl p-3 bg-gray-50 text-xs text-gray-500">
                    Tidak ada lampiran file surat asli.
                </div>
            @endif
        </div>

        @if ($suratMasuk->undangan)
        <div class="space-y-2 pt-2">
            <div class="bg-white border border-gray-300 rounded-2xl p-5 shadow-sm space-y-4 relative">

                <div class="flex justify-between items-center pb-2">
                    <span class="text-xs font-bold text-gray-800 uppercase">Peserta Undangan ({{ $suratMasuk->undangan->pesertas->count() }}) - {{ $suratMasuk->undangan->nama_acara }}</span>
                </div>

                @forelse ($suratMasuk->undangan->pesertas as $p)
                <div class="border-b border-gray-200 pb-3 space-y-2">
                    <div class="flex justify-between items-center">
                        <span class="font-semibold text-sm text-gray-800">{{ $p->user?->name ?? 'Pegawai' }} ({{ $p->user?->role?->label() ?? '' }})</span>
                        <x-status-badge :status="$p->statusTampilan()" />
                    </div>
                    @if ($p->alasan_tidak_hadir)
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs text-gray-600 space-y-1">
                        <span class="font-semibold text-gray-700">Alasan:</span>
                        <div class="bg-white border border-gray-200 p-2 rounded text-gray-500">
                            {{ $p->alasan_tidak_hadir }}
                        </div>
                    </div>
                    @endif
                </div>
                @empty
                <p class="text-xs text-gray-500">Belum ada peserta undangan.</p>
                @endforelse

            </div>
        </div>
        @endif

        <div class="flex justify-end items-center space-x-3 pt-4 border-t">
            <a href="{{ route('surat-masuk.disposisi', $suratMasuk) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-8 py-2.5 rounded-xl shadow transition">
                Disposisi
            </a>
            <a href="{{ route('surat-masuk.edit', $suratMasuk) }}" class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-bold text-sm px-10 py-2.5 rounded-xl shadow transition">
                Edit
            </a>
        </div>

    </div>

</div>
@endsection
