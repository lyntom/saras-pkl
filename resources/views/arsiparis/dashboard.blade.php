@extends('layouts.app')

@section('title', 'SARAS - Dashboard Arsiparis')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- CARDS STATISTIK -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- Total Surat -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-center font-bold text-gray-900 mb-4 text-lg">Total Surat</h3>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ url('/arsiparis/surat-masuk') }}" class="bg-blue-500 hover:bg-blue-600 text-white rounded-xl p-3 text-center shadow-sm flex flex-col justify-between transition">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Masuk &gt;</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">XX</span>
                </a>
                <a href="{{ url('/arsiparis/surat-keluar') }}" class="bg-[#ce0000] hover:bg-[#a50000] text-white rounded-xl p-3 text-center shadow-sm flex flex-col justify-between transition">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Keluar &gt;</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">XX</span>
                </a>
            </div>
        </div>

        <!-- Total Undangan -->
        <a href="{{ url('/arsiparis/undangan') }}" class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col justify-between text-center hover:border-blue-400 hover:shadow-md transition group">
            <h3 class="font-bold text-gray-900 text-lg group-hover:text-blue-600 transition">Total Undangan &gt;</h3>
            <div class="text-5xl font-extrabold text-gray-900 my-auto py-2">XX</div>
            <div></div>
        </a>

        <!-- Disposisi -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-center font-bold text-gray-900 mb-4 text-lg">Disposisi</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="bg-blue-500 text-white rounded-xl p-3 text-center shadow-sm">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Aktif</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">XX</span>
                </div>
                <div class="bg-[#ce0000] text-white rounded-xl p-3 text-center shadow-sm">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Selesai</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">XX</span>
                </div>
            </div>
        </div>

    </div>

    <!-- DAFTAR SURAT SECTION -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 space-y-6">
        
        <h2 class="font-bold text-gray-900 text-xl text-center">Daftar Surat</h2>
        
        <!-- Filter & Tombol Reset -->
        <div class="flex items-center space-x-3">
            <select class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                <option value="">Semua Kategori</option>
                <option value="surat_masuk">Tanggal Terbaru - Terlama</option>
                <option value="surat_keluar">Tanggal Terlama - Terbaru</option>
                <option value="undangan">Judul A - Z</option>
                <option value="undangan">Judul Z - A</option>
                <option value="undangan">Judul Status Baru</option>
                <option value="undangan">Judul Status Proses</option>
                <option value="undangan">Surat Masuk</option>
                <option value="undangan">Surat Keluar</option>
            </select>
            <button class="bg-[#ce0000] hover:bg-[#a50000] text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                Reset Filter
            </button>
        </div>

        <!-- Tabel Data -->
        <div class="overflow-x-auto border border-gray-300 rounded-xl">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-100 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center w-16 border-r border-gray-300">No</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Judul Surat</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">
                            <div class="flex items-center justify-center space-x-1 cursor-pointer">
                                <span>Tanggal</span>
                                <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 15l5 5 5-5M7 9l5-5 5 5"></path>
                                </svg>
                            </div>
                        </th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Tipe Surat</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="text-xs text-gray-700 divide-y divide-gray-300">
                    @php
                        $arsiparisSurat = [
                            ['judul' => 'XXXXX XXXXX XXXXX XXX', 'tanggal' => 'XX - XX - XXXX', 'tipe' => 'Surat Masuk', 'status' => 'Baru'],
                            ['judul' => 'XXXXX XXXXX XXXXX XXX', 'tanggal' => 'XX - XX - XXXX', 'tipe' => 'Surat Keluar', 'status' => 'Baru'],
                            ['judul' => 'XXXXX XXXXX XXXXX XXX', 'tanggal' => 'XX - XX - XXXX', 'tipe' => 'Surat Masuk', 'status' => 'Proses'],
                            ['judul' => 'XXXXX XXXXX XXXXX XXX', 'tanggal' => 'XX - XX - XXXX', 'tipe' => 'Surat Keluar', 'status' => 'Proses'],
                            ['judul' => 'XXXXX XXXXX XXXXX XXX', 'tanggal' => 'XX - XX - XXXX', 'tipe' => 'Surat Masuk', 'status' => 'Proses'],
                        ];
                    @endphp

                    @foreach($arsiparisSurat as $index => $s)
                    <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-200' }} hover:bg-gray-300 transition border-b border-gray-300">
                        <td class="py-3 px-4 text-center border-r border-gray-300 font-medium align-middle">{{ $index + 1 }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 font-medium text-gray-900 align-middle">{{ $s['judul'] }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 text-gray-700 align-middle">{{ $s['tanggal'] }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 text-gray-700 align-middle">{{ $s['tipe'] }}</td>
                        <td class="py-3 px-4 text-center align-middle">
                            @if($s['status'] === 'Baru')
                                <span class="border border-sky-400 text-sky-600 bg-sky-50 font-semibold px-4 py-1.5 rounded-full inline-block text-[11px]">Baru</span>
                            @else
                                <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold px-4 py-1.5 rounded-full inline-block text-[11px]">Proses</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Footer Pagination -->
        <div class="pt-2 flex justify-between items-center text-xs text-gray-600">
            <span>Showing 1 to 5 of 5 entries</span>
            <div class="inline-flex items-center rounded-lg border border-gray-300 bg-white shadow-sm overflow-hidden text-sm">
                <button class="px-3.5 py-1.5 text-gray-400 bg-white border-r border-gray-300 cursor-not-allowed">Previous</button>
                <button class="px-3.5 py-1.5 font-bold text-white bg-blue-600 border-r border-gray-300">1</button>
                <button class="px-3.5 py-1.5 font-medium text-blue-600 bg-white border-r border-gray-300 hover:bg-gray-50">2</button>
                <button class="px-3.5 py-1.5 font-medium text-blue-600 bg-white hover:bg-gray-50">Next</button>
            </div>
        </div>

    </div>

</div>
@endsection