@extends('layouts.plh-kasubbag')

@section('title', 'SARAS - Disposisi Saya (PLH. Kasubbag)')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div>
        <h2 class="font-bold text-gray-900 text-xl px-1">Disposisi Baru, Butuh Aksi</h2>
    </div>

    <div class="space-y-4">

        <!-- Kartu 1: Standar Teruskan -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-start">
                <div class="space-y-1">
                    <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXX</h3>
                    <p class="text-xs text-gray-600">[Nama Instansi] [No. Surat] - dd/mm/yyyy XX:XX</p>
                </div>
                <span class="bg-yellow-100 border border-yellow-400 text-yellow-800 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                    Ditindaklanjuti
                </span>
            </div>

            <div class="bg-gray-100 border border-gray-200 rounded-xl p-3 text-xs text-gray-700 min-h-[50px]">
                Segera koordinasikan dengan staf sub bagian.
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
                <a href="{{ url('/plh-kasubbag/disposisi/teruskan/1') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Teruskan ke Staf
                </a>
                <a href="{{ url('/plh-kasubbag/pohon-disposisi/1') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Lihat Disposisi
                </a>
            </div>
        </div>

        <!-- Kartu 2: Varian Wajib Dihadiri (Isi Laporan) -->
        <div class="bg-sky-50 border border-sky-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-start">
                <div class="space-y-1">
                    <div class="flex items-center space-x-2">
                        <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXX</h3>
                        <span class="bg-blue-600 text-white text-[10px] font-bold px-2 py-0.5 rounded">Wajib dihadiri</span>
                    </div>
                    <p class="text-xs text-gray-600">[Nama Instansi][Dari Sekretaris Dinas][No. Surat] - dd/mm/yyyy XX:XX</p>
                </div>
                <span class="bg-yellow-100 border border-yellow-400 text-yellow-800 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                    Ditindaklanjuti
                </span>
            </div>

            <div class="bg-white border border-sky-200 rounded-xl p-3 text-xs text-gray-700 min-h-[50px]">
                Wajib dihadiri oleh PLH. Kasubbag
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-sky-100">
                <a href="{{ url('/plh-kasubbag/laporan/buat/1') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Isi Laporan
                </a>
                <a href="{{ url('/plh-kasubbag/pohon-disposisi/1') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Lihat Disposisi
                </a>
            </div>
        </div>

        <!-- Kartu 3: Standar Teruskan -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-start">
                <div class="space-y-1">
                    <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXX</h3>
                    <p class="text-xs text-gray-600">[Nama Instansi] [No. Surat] - dd/mm/yyyy XX:XX</p>
                </div>
                <span class="bg-yellow-100 border border-yellow-400 text-yellow-800 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                    Ditindaklanjuti
                </span>
            </div>

            <div class="bg-gray-100 border border-gray-200 rounded-xl p-3 text-xs text-gray-700 min-h-[50px]">
                Pelajari dan siapkan bahan kajian teknis.
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
                <a href="{{ url('/plh-kasubbag/disposisi/teruskan/1') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Teruskan ke Staf
                </a>
                <a href="{{ url('/plh-kasubbag/pohon-disposisi/1') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Lihat Disposisi
                </a>
            </div>
        </div>

        <!-- Kartu 4: Varian Wajib Dihadiri (Isi Laporan) -->
        <div class="bg-sky-50 border border-sky-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-start">
                <div class="space-y-1">
                    <div class="flex items-center space-x-2">
                        <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXX</h3>
                        <span class="bg-blue-600 text-white text-[10px] font-bold px-2 py-0.5 rounded">Wajib dihadiri</span>
                    </div>
                    <p class="text-xs text-gray-600">[Nama Instansi][Dari Sekretaris Dinas][No. Surat] - dd/mm/yyyy XX:XX</p>
                </div>
                <span class="bg-yellow-100 border border-yellow-400 text-yellow-800 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                    Ditindaklanjuti
                </span>
            </div>

            <div class="bg-white border border-sky-200 rounded-xl p-3 text-xs text-gray-700 min-h-[50px]">
                Koordinasikan dengan tim internal sub bagian.
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-sky-100">
                <a href="{{ url('/plh-kasubbag/laporan/buat/1') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Isi Laporan
                </a>
                <a href="{{ url('/plh-kasubbag/pohon-disposisi/1') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                    Lihat Disposisi
                </a>
            </div>
        </div>

    </div>

</div>
@endsection