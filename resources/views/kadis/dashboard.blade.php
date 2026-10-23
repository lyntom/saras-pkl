@extends('layouts.kadis')

@section('title', 'SARAS - Dashboard Kadis')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">

    <!-- KOTAK UTAMA STATISTIK (Total Disposisi) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-6 text-center">
        <div>
            <h3 class="text-gray-800 font-semibold text-lg">Total Disposisi</h3>
            <div class="text-4xl font-bold text-gray-900 mt-1">XX</div>
        </div>

        <!-- 3 Kotak Kartu (Hari Ini, Bulan Ini, Tahun Ini) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-4xl mx-auto">
            
            <!-- Hari Ini -->
            <div class="bg-white border border-gray-300 rounded-xl overflow-hidden shadow-sm">
                <div class="bg-blue-600 h-2 w-full"></div>
                <div class="p-4">
                    <span class="text-xs font-semibold text-gray-600">Hari Ini</span>
                    <div class="text-2xl font-bold text-gray-900 mt-1">XX</div>
                </div>
            </div>

            <!-- Bulan Ini -->
            <div class="bg-white border border-gray-300 rounded-xl overflow-hidden shadow-sm">
                <div class="bg-blue-600 h-2 w-full"></div>
                <div class="p-4">
                    <span class="text-xs font-semibold text-gray-600">Bulan Ini</span>
                    <div class="text-2xl font-bold text-gray-900 mt-1">XX</div>
                </div>
            </div>

            <!-- Tahun Ini -->
            <div class="bg-white border border-gray-300 rounded-xl overflow-hidden shadow-sm">
                <div class="bg-blue-600 h-2 w-full"></div>
                <div class="p-4">
                    <span class="text-xs font-semibold text-gray-600">Tahun Ini</span>
                    <div class="text-2xl font-bold text-gray-900 mt-1">XX</div>
                </div>
            </div>

        </div>
    </div>

    <!-- BAGIAN: Disposisi Baru, Butuh Tindakan Segera -->
    <div class="space-y-4">
        <div class="flex justify-between items-center px-1">
            <h2 class="font-bold text-gray-900 text-lg">Disposisi Baru, Butuh Tindakan Segera</h2>
            <a href="{{ url('/kadis/disposisi') }}" class="text-xs text-amber-600 hover:text-amber-700 font-bold transition">Lihat Semua</a>
        </div>

        <div class="space-y-3">
            @for ($i = 0; $i < 4; $i++)
            <!-- Latar belakang merah lebih tegas (bg-red-100 / border-red-300) -->
            <div class="bg-red-100 border border-red-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                <div class="space-y-1">
                    <h4 class="font-bold text-gray-900 text-base">XXXXXXXXXXXXX</h4>
                    <p class="text-xs text-gray-600">[Nama Instansi] - [No. Surat] - dd/mm/yyyy xx:xx</p>
                </div>
                <!-- Tombol Buat dihubungkan ke form Buat Disposisi -->
                <a href="{{ url('/kadis/disposisi/buat/' . ($i + 1)) }}" class="bg-amber-100 border border-amber-400 hover:bg-amber-200 text-amber-900 text-xs font-bold px-6 py-2 rounded-lg shadow-sm transition self-end sm:self-center inline-block">
                    Buat
                </a>
            </div>
            @endfor
        </div>
    </div>

    <!-- BAGIAN: Laporan Hasil Disposisi (SELESAI) -->
    <div class="space-y-4 pt-2">
        <h2 class="font-bold text-gray-900 text-lg px-1">Laporan Hasil Disposisi (SELESAI)</h2>

        <div class="space-y-3">
            @for ($i = 0; $i < 3; $i++)
            <div class="bg-gray-50 border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                <div class="space-y-1">
                    <h4 class="font-bold text-gray-900 text-base">XXXXXXXXXXXXX</h4>
                    <p class="text-xs text-gray-600">Laporan dikirim oleh: Kepala Bidang (Kabid) - Pada dd/mm/yyyy xx:xx</p>
                </div>
                <!-- Tombol Baca Laporan dihubungkan ke halaman Detail Pohon Disposisi -->
                <a href="{{ url('/kadis/disposisi/detail/' . ($i + 1)) }}" class="bg-white border border-gray-300 hover:bg-gray-100 text-gray-800 text-xs font-semibold px-4 py-1.5 rounded-lg shadow-sm transition self-end sm:self-center inline-block">
                    Baca Laporan (Pohon)
                </a>
            </div>
            @endfor
        </div>
    </div>

</div>
@endsection