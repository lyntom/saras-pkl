@extends('layouts.app')

@section('title', 'SARAS - Daftar Undangan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">
        
        <!-- BAGIAN ATAS: Tombol Export di Kiri, Judul di Tengah, Tambah di Kanan -->
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 border-b pb-4">
            <!-- Kiri: Tombol Export Excel & PDF -->
            <div class="flex items-center space-x-2">
                <a href="{{ url('/arsiparis/undangan/export-excel') }}" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">
                    Export Excel
                </a>
                <a href="{{ url('/arsiparis/undangan/export-pdf') }}" class="bg-red-500 hover:bg-red-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">
                    Export PDF
                </a>
            </div>

            <!-- Tengah: Judul Halaman -->
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">
                Daftar Undangan
            </h2>

            <!-- Kanan: Tombol Tambah Undangan -->
            <div>
                <a href="{{ url('/arsiparis/undangan/tambah') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition inline-block">
                    + Tambah Undangan
                </a>
            </div>
        </div>

        <!-- BARIS FILTER & PENCARIAN (Dropdown Kategori Dikembalikan) -->
        <form action="{{ url('/arsiparis/undangan') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <select name="kategori" class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                <option value="">Semua Kategori</option>
                <option value="online">Tanggal Terbaru - Terlama</option>
                <option value="offline">Tanggal Terlama - Terbaru</option>
                <option value="hybrid">Judul A - Z</option>
                <option value="undangan">Judul Z - A</option>
                <option value="undangan">Status Baru</option>
                <option value="undangan">Status Proses</option>
            </select>

            <!-- Input Pencarian -->
            <div class="relative flex-1 min-w-[200px]">
                <input type="text" name="cari" placeholder="Cari Surat" class="w-full border border-gray-300 rounded-lg pl-3 pr-10 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400">
                    🔍
                </span>
            </div>

            <!-- Tombol Cari & Reset -->
            <div class="flex items-center space-x-2">
                <button type="submit" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition">
                    Cari
                </button>
                <a href="{{ url('/arsiparis/undangan') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition text-center">
                    Reset Filter
                </a>
            </div>
        </form>

        <!-- TABEL DAFTAR UNDANGAN -->
        <div class="overflow-x-auto border border-gray-300 rounded-lg">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-200 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center border-r border-gray-300">Nama Agenda</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Tgl. Pelaksanaan</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Waktu Mulai</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Tempat Pelaksanaan</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Jenis</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 text-sm text-gray-800">
                    <!-- Baris 1: Putih -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXX XXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX - XX - XXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX:XX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">Online</td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/undangan/detail/1') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 2: Abu-abu -->
                    <tr class="bg-gray-50 hover:bg-gray-100">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXX XXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX - XX - XXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX:XX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">Offline</td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/undangan/detail/2') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 3: Putih -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXX XXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX - XX - XXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX:XX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">Hybrid</td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/undangan/detail/3') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 4: Abu-abu -->
                    <tr class="bg-gray-50 hover:bg-gray-100">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXX XXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX - XX - XXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX:XX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">Online</td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/undangan/detail/4') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 5: Putih -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXX XXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX - XX - XXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XX:XX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">Offline</td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/undangan/detail/5') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- FOOTER PAGINATION -->
        <div class="flex flex-col sm:flex-row justify-between items-center mt-4 pt-2">
            <div class="text-sm text-gray-600 mb-3 sm:mb-0">
                Showing 1 to 5 of X entries
            </div>

            <!-- Wrapper Kotak Pagination Menyatu -->
            <div class="inline-flex items-center rounded-xl border border-gray-300 bg-white shadow-sm overflow-hidden text-sm">
                <span class="px-4 py-2 text-gray-400 bg-white border-r border-gray-300 cursor-not-allowed">Previous</span>
                <span class="px-4 py-2 font-bold text-white bg-blue-600 border-r border-gray-300">1</span>
                <a href="#" class="px-4 py-2 font-medium text-blue-600 bg-white border-r border-gray-300 hover:bg-gray-50 transition">2</a>
                <a href="#" class="px-4 py-2 font-medium text-blue-600 bg-white hover:bg-gray-50 transition">Next</a>
            </div>
        </div>

    </div>
</div>
@endsection