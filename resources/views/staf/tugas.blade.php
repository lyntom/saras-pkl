@extends('layouts.staf')

@section('title', 'SARAS - Tugas / Disposisi Staf')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    
    <!-- JUDUL HALAMAN -->
    <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">Tugas Baru</h2>

    <!-- DAFTAR KARTU TUGAS -->
    <div class="space-y-4">

        <!-- Kartu Tugas 1 -->
        <div class="bg-white border border-gray-300 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4 relative">
            
            <!-- Header Kartu: Judul, Info & Badge Status -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXX</h3>
                    <p class="text-xs text-gray-500 mt-0.5">[Nama Instansi] [No. Surat] - dd/mm/yyyy XX:XX</p>
                </div>
                <!-- Badge Ditindaklanjuti -->
                <span class="bg-amber-100 border border-amber-300 text-amber-800 text-xs font-semibold px-3.5 py-1 rounded-full">
                    Ditindaklanjuti
                </span>
            </div>

            <!-- Kotak Abu-abu Besar (Hanya ada Hadiri/Wakilkan di dalamnya) -->
            <div class="bg-gray-200/70 border border-gray-300 rounded-xl p-4 h-28">
                <div class="text-xs text-gray-700 font-medium">
                    Hadiri/Wakilkan
                </div>
            </div>

            <!-- Badge Koordinasikan (Di luar kotak abu-abu, di atas tombol aksi) -->
            <div>
                <span class="bg-white border border-gray-300 text-gray-700 text-xs font-medium px-3.5 py-1 rounded-full shadow-sm inline-block">
                    Koordinasikan
                </span>
            </div>

            <!-- Tombol Aksi Utama di Kiri Bawah -->
            <div class="flex items-center gap-3 pt-1">
                <a href="{{ url('/staf/laporan/buat/1') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-6 py-2 rounded-xl shadow transition text-center inline-block">
                    Isi Laporan
                </a>
                <a href="{{ url('/staf/pohon-disposisi/1') }}" class="bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 text-xs font-semibold px-5 py-2 rounded-xl shadow-sm transition text-center inline-block">
                    Lihat Disposisi
                </a>
            </div>

        </div>

        <!-- Kartu Tugas 2 -->
        <div class="bg-white border border-gray-300 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4 relative">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXX</h3>
                    <p class="text-xs text-gray-500 mt-0.5">[Nama Instansi] [No. Surat] - dd/mm/yyyy XX:XX</p>
                </div>
                <span class="bg-amber-100 border border-amber-300 text-amber-800 text-xs font-semibold px-3.5 py-1 rounded-full">
                    Ditindaklanjuti
                </span>
            </div>

            <div class="bg-gray-200/70 border border-gray-300 rounded-xl p-4 h-28">
                <div class="text-xs text-gray-700 font-medium">Hadiri/Wakilkan</div>
            </div>

            <div>
                <span class="bg-white border border-gray-300 text-gray-700 text-xs font-medium px-3.5 py-1 rounded-full shadow-sm inline-block">Koordinasikan</span>
            </div>

            <div class="flex items-center gap-3 pt-1">
                <a href="{{ url('/staf/laporan/buat/2') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-6 py-2 rounded-xl shadow transition text-center inline-block">Isi Laporan</a>
                <a href="{{ url('/staf/pohon-disposisi/2') }}" class="bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 text-xs font-semibold px-5 py-2 rounded-xl shadow-sm transition text-center inline-block">Lihat Disposisi</a>
            </div>
        </div>

    </div>

</div>
@endsection