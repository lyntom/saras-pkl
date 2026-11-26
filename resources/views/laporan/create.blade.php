@extends('layouts.staf')

@section('title', 'SARAS - Isi Laporan Tugas')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- HEADER ATAS: Tombol Kembali & Judul -->
    <div class="flex justify-between items-center pb-2">
        <x-back-link :href="route('disposisi.index')" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition"><span>&larr; Kembali</span></x-back-link>
        <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Isi Laporan Tugas</h2>
        <div class="w-16"></div>
    </div>


    @if ($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700 border border-red-200">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($disposisi && $suratMasuk)
    <!-- FORM UTAMA -->
    <form action="{{ route('laporan.store', $disposisi) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- KOTAK INFO JUDUL DISPOSISI -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <h3 class="font-bold text-gray-900 text-lg">{{ $suratMasuk->perihal }}</h3>
                <p class="text-xs text-gray-600">{{ $suratMasuk->asal_instansi }} | No. {{ $suratMasuk->nomor_surat_asal }} | diterima {{ $suratMasuk->tanggal_diterima?->format('d/m/Y') }}</p>
            </div>
            @if ($suratMasuk->file_scan || $suratMasuk->file_surat)
                <div class="shrink-0">
                    <x-preview-surat :surat-masuk="$suratMasuk" label="Buka File Surat" />
                </div>
            @endif
        </div>

        <!-- KOTAK FORM ISI LAPORAN -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">

            <!-- Isi Laporan Kegiatan -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-800 uppercase">Isi Laporan Kegiatan <span class="text-red-500">*</span></label>
                <textarea rows="6" name="isi_laporan" required placeholder="Tuliskan uraian hasil pelaksanaan tugas/disposisi..." class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm">{{ old('isi_laporan') }}</textarea>
            </div>

            <!-- Upload File Laporan -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-800 uppercase">Upload File Bukti / Dokumen Pendukung</label>
                <p class="text-[11px] text-gray-500">[Dokumentasi foto, surat tugas, atau dokumen pendukung (.pdf/.jpg/.png/.webp)]</p>

                <div class="flex items-center gap-3 max-w-md pt-1">
                    <input type="file" name="files[]" id="file_laporan" multiple class="hidden" onchange="document.getElementById('file-name').value = this.files.length > 1 ? this.files.length + ' file dipilih' : (this.files[0] ? this.files[0].name : '')">
                    <input type="text" id="file-name" readonly placeholder="No file chosen" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 bg-white focus:outline-none">
                    <button type="button" onclick="document.getElementById('file_laporan').click()" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold text-xs px-5 py-2.5 rounded-lg shadow-sm transition whitespace-nowrap cursor-pointer">
                        Choose File
                    </button>
                </div>
            </div>

            <!-- TOMBOL SIMPAN -->
            <div class="flex justify-end pt-4 gap-3 border-t">
                <a href="{{ route('disposisi.index') }}" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-sm px-6 py-2.5 rounded-xl shadow-sm transition">
                    Batal
                </a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-2.5 rounded-xl shadow transition cursor-pointer">
                    Simpan Laporan
                </button>
            </div>

        </div>

    </form>
    @else
    <div class="p-8 text-center text-gray-500 bg-white rounded-2xl border border-gray-200">
        Tidak ada disposisi yang perlu dilaporkan.
        <div class="mt-4">
            <a href="{{ route('disposisi.index') }}" class="text-blue-600 underline">Kembali ke Daftar Disposisi</a>
        </div>
    </div>
    @endif

</div>
@endsection
