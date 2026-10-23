@extends('layouts.plt-sekre')

@section('title', 'SARAS - Isi Laporan Undangan Plt. Sekretaris')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- HEADER ATAS: Tombol Kembali & Judul -->
    <div class="flex justify-between items-center pb-2">
        <a href="{{ url('/plt-sekre/undangan') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
            <span>&larr; Kembali</span>
        </a>
        <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Isi Laporan Undangan</h2>
        <div class="w-16"></div>
    </div>

    <!-- FORM UTAMA -->
    <form action="{{ url('/plt-sekre/laporan/simpan') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- KOTAK INFO JUDUL UNDANGAN -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-1">
            <h3 class="font-bold text-gray-900 text-lg">[Judul Acara / Undangan]</h3>
            <p class="text-xs text-gray-600">[Asal Instansi] | [Dari Plt. Sekretaris Dinas] | Diterima dd/mm/yyyy</p>
        </div>

        <!-- KOTAK FORM ISI LAPORAN -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
            
            <!-- Isi Laporan Kegiatan Undangan -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-800 uppercase">Isi Laporan Kegiatan Undangan</label>
                <textarea rows="6" name="uraian_laporan" placeholder="Tuliskan hasil laporan kegiatan undangan di sini..." class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm" required></textarea>
            </div>

            <!-- Upload File Laporan (Diberi max-w-md agar ukurannya pendek proporsional) -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-gray-800 uppercase">Upload File Laporan</label>
                <p class="text-[11px] text-gray-500">(Foto Dokumentasi, Nota Dinas / Surat Tugas)</p>
                
                <div class="flex items-center gap-3 max-w-md pt-1">
                    <input type="file" name="file_laporan" id="file_laporan_plt_sekre_undangan" class="hidden" onchange="document.getElementById('file-name-plt-sekre-undangan').value = this.files[0] ? this.files[0].name : ''">
                    <input type="text" id="file-name-plt-sekre-undangan" readonly placeholder="Pilih file..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 bg-white focus:outline-none">
                    <button type="button" onclick="document.getElementById('file_laporan_plt_sekre_undangan').click()" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold text-xs px-5 py-2.5 rounded-lg shadow-sm transition whitespace-nowrap cursor-pointer">
                        Upload
                    </button>
                </div>
            </div>

            <!-- TOMBOL SIMPAN -->
            <div class="flex justify-end pt-4">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-2.5 rounded-xl shadow transition">
                    Simpan Laporan Undangan
                </button>
            </div>

        </div>

    </form>

</div>
@endsection