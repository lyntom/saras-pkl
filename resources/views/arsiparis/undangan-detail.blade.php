@extends('layouts.app')

@section('title', 'SARAS - Detail Agenda Undangan')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <!-- CONTAINER UTAMA (Dibungkus x-data dengan nilai awal 'Online') -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6 relative" x-data="{ jenisAgenda: 'Online' }">
        
        <!-- HEADER ATAS: Tombol Kembali, Judul, & Tombol Hapus -->
        <div class="flex justify-between items-center border-b pb-4">
            <!-- Tombol Kembali (Diubah ke arsiparis) -->
            <a href="{{ url('/arsiparis/undangan') }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>

            <!-- Judul Halaman -->
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Detail Agenda Undangan</h2>

            <!-- Tombol Hapus -->
            <a href="#" onclick="return confirm('Yakin ingin menghapus agenda ini?')" class="text-red-600 hover:text-red-800 font-semibold text-sm transition">
                Hapus
            </a>
        </div>

        <!-- DETAIL INFORMASI (Grid 2 Kolom) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Nama Agenda / Acara -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Agenda / Acara</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                    XXXXXXXXXXXXXXXXXXXXXX
                </div>
            </div>

            <!-- Jenis Agenda -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Agenda</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 font-medium text-blue-600" x-text="jenisAgenda">
                    Online
                </div>
            </div>

            <!-- Tanggal dan Waktu -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal dan Waktu</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                    dd/mm/yyyy, XX:XX WITA
                </div>
            </div>

            <!-- Tempat Pelaksanaan -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Tempat Pelaksanaan</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                    XXXXXXXXXXXXXXXX
                </div>
            </div>

        </div>

        <!-- AKSES DARING (Hanya muncul jika Hybrid/Online) -->
        <div class="space-y-1" x-show="jenisAgenda.toLowerCase() === 'online' || jenisAgenda.toLowerCase() === 'hybrid'" x-transition>
            <div class="flex items-center space-x-2 mb-1">
                <label class="text-xs font-semibold text-gray-700">Akses Daring</label>
            </div>
            <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                Zoom - https://XXXXXXXXX.com
            </div>
        </div>

        <!-- DAFTAR PESERTA -->
        <div class="space-y-2">
            <!-- Kotak Besar Pembungkus Daftar Peserta -->
            <div class="bg-white border border-gray-300 rounded-2xl p-5 shadow-sm space-y-4 relative">
                
                <!-- Baris Atas Kotak: Teks Peserta & Tombol Kirim Pengingat sejajar -->
                <div class="flex justify-between items-center pb-2">
                    <span class="text-xs font-semibold text-gray-700">Peserta (x)</span>
                    <button class="bg-[#ffcc00] hover:bg-[#e6b800] text-gray-900 text-xs font-bold px-3.5 py-1.5 rounded-lg shadow-sm transition">
                        Kirim Pengingat
                    </button>
                </div>

                <!-- Peserta 1: Menghadiri -->
                <div class="flex justify-between items-center border-t border-gray-200 pt-3 pb-3 border-b">
                    <span class="font-semibold text-sm text-gray-800">Kepala Dinas</span>
                    <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold text-xs px-3 py-1 rounded-full">
                        Menghadiri
                    </span>
                </div>

                <!-- Peserta 2: Tidak Menghadiri (dengan Alasan) -->
                <div class="border-b border-gray-200 pb-3 space-y-2">
                    <div class="flex justify-between items-center">
                        <span class="font-semibold text-sm text-gray-800">Sekretaris Dinas</span>
                        <span class="border border-rose-400 text-rose-600 bg-rose-50 font-semibold text-xs px-3 py-1 rounded-full">
                            Tidak Menghadiri
                        </span>
                    </div>
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs text-gray-600 space-y-1">
                        <span class="font-semibold text-gray-700">Alasan:</span>
                        <div class="bg-white border border-gray-200 p-2 rounded text-gray-500">
                            -
                        </div>
                    </div>
                </div>

                <!-- Peserta 3: Menunggu -->
                <div class="flex justify-between items-center pt-1">
                    <span class="font-semibold text-sm text-gray-800">Kepala Bidang</span>
                    <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold text-xs px-3 py-1 rounded-full">
                        Menunggu
                    </span>
                </div>

            </div>
        </div>

        <!-- TOMBOL AKSI BAWAH (Edit - Diubah ke arsiparis) -->
        <div class="flex justify-end items-center pt-4 border-t">
            <a href="{{ url('/arsiparis/undangan/edit/' . ($id ?? 1)) }}" class="bg-[#ffcc00] hover:bg-[#e6b800] text-gray-900 font-semibold text-sm px-8 py-2.5 rounded-xl shadow transition inline-block">
                Edit
            </a>
        </div>

    </div>
</div>
@endsection