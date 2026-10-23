@extends('layouts.plh-kadis')

@section('title', 'SARAS - Disposisi Saya Plh. Kadis')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">

    <!-- BAGIAN 1: DISPOSISI BARU, BUTUH TINDAKAN AWAL -->
    <div class="space-y-4">
        <h2 class="font-bold text-gray-900 text-lg px-1">Disposisi Baru, Butuh Tindakan Awal</h2>

        <div class="space-y-3">
            @for ($i = 0; $i < 8; $i++)
            <!-- Menggunakan background putih bersih (bg-white) sesuai Figma -->
            <div class="bg-white border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                <div class="space-y-1">
                    <h4 class="font-bold text-gray-900 text-base">XXXXXXXXXXXXX</h4>
                    <p class="text-xs text-gray-600">[Nama Instansi] - [No. Surat] - dd/mm/yyyy xx:xx</p>
                </div>
                <!-- Tombol Buat dihubungkan ke rute form buat disposisi plh-kadis -->
                <a href="{{ url('/plh-kadis/disposisi/buat/' . ($i + 1)) }}" class="bg-amber-100 border border-amber-400 hover:bg-amber-200 text-amber-900 text-xs font-bold px-6 py-2 rounded-lg shadow-sm transition self-end sm:self-center inline-block">
                    Buat
                </a>
            </div>
            @endfor
        </div>
    </div>

    <!-- BAGIAN 2: RIWAYAT DISPOSISI (TERKIRIM) -->
    <div class="space-y-4 pt-4">
        <h2 class="font-bold text-gray-900 text-lg px-1">Riwayat Disposisi (Terkirim)</h2>

        <div class="space-y-3">
            @for ($i = 0; $i < 5; $i++)
            <!-- Menggunakan background abu-abu terang selaras dengan Figma -->
            <div class="bg-gray-100 border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                <div class="space-y-1">
                    <h4 class="font-bold text-gray-900 text-base">XXXXXXXXXXXXX</h4>
                    <p class="text-xs text-gray-600">[Asal Instansi][Nomor Surat][Terkirim Pada dd/mm/yy xx:xx]</p>
                </div>
                
                <div class="flex items-center gap-2 self-end sm:self-center">
                    <!-- Badge Status Ditindaklanjuti -->
                    <span class="bg-amber-100 border border-amber-300 text-amber-800 text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                        Ditindaklanjuti
                    </span>
                    <!-- Tombol Lihat Disposisi (Dihubungkan ke halaman detail plh-kadis) -->
                    <a href="{{ url('/plh-kadis/disposisi/detail/' . ($i + 1)) }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 text-xs font-semibold px-4 py-1.5 rounded-lg shadow-sm transition inline-block">
                        Lihat Disposisi
                    </a>
                </div>
            </div>
            @endfor
        </div>
    </div>

</div>
@endsection