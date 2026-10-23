@extends('layouts.app')

@section('title', 'SARAS - Daftar Surat Masuk')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">
        
        <!-- HEADER ATAS: Tombol Export, Judul, Tambah -->
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 border-b pb-4">
            <div class="flex items-center space-x-2">
                <a href="{{ url('/arsiparis/surat-masuk/export-excel') }}" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">Export Excel</a>
                <a href="{{ url('/arsiparis/surat-masuk/export-pdf') }}" class="bg-red-500 hover:bg-red-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">Export PDF</a>
            </div>

            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Daftar Surat Masuk</h2>

            <div>
                <a href="{{ url('/arsiparis/surat-masuk/tambah') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition flex items-center space-x-1 inline-block">
                    <span>+ Tambah Surat</span>
                </a>
            </div>
        </div>

        <!-- FILTER & PENCARIAN -->
        <form action="{{ url('/arsiparis/surat-masuk') }}" method="GET" class="flex flex-col lg:flex-row items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3 w-full">
                <select name="bulan" class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <option value="">Pilih Bulan</option>
                    <option value="1">Januari</option>
                    <option value="2">Februari</option>
                    <option value="3">Maret</option>
                    <option value="4">April</option>
                    <option value="5">Mei</option>
                    <option value="6">Juni</option>
                    <option value="7">Juli</option>
                    <option value="8">Agustus</option>
                    <option value="9">September</option>
                    <option value="10">Oktober</option>
                    <option value="11">November</option>
                    <option value="12">Desember</option>
                </select>

                <input type="text" name="tahun" placeholder="Masukkan Tahun" class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 w-36 bg-white">

                <div class="relative flex-grow sm:w-52">
                    <input type="text" name="cari" placeholder="Cari Surat" class="w-full border border-gray-300 rounded-lg pl-3 pr-10 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <span class="absolute right-3 top-2.5 text-gray-400 text-sm">🔍</span>
                </div>

                <button type="submit" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition">Cari</button>
                <a href="{{ url('/arsiparis/surat-masuk') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition text-center">Reset Filter</a>
            </div>
        </form>

        <!-- TABEL DATA -->
        <div class="overflow-x-auto border border-gray-300 rounded-lg">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-200 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center border-r border-gray-300">No. Surat</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Asal Instansi</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Perihal</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300 w-32">Tgl. Diterima</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Status</th>
                        <th class="py-3 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 text-sm text-gray-800">
                    <!-- Baris 1 -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[no. berkas]/[nama instansi]/[bulan]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXXXX XXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[tgl]/[bln]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                            <span class="border border-sky-400 text-sky-600 bg-sky-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Baru</span>
                        </td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/surat-masuk/detail') }}" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 2 -->
                    <tr class="bg-gray-50 hover:bg-gray-100">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[no. berkas]/[nama instansi]/[bulan]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXXXX XXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[tgl]/[bln]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                            <span class="border border-sky-400 text-sky-600 bg-sky-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Baru</span>
                        </td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/surat-masuk/detail') }}" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 3 -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[no. berkas]/[nama instansi]/[bulan]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXXXX XXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[tgl]/[bln]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                            <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Proses</span>
                        </td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/surat-masuk/detail') }}" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 4 -->
                    <tr class="bg-gray-50 hover:bg-gray-100">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[no. berkas]/[nama instansi]/[bulan]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXXXX XXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[tgl]/[bln]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                            <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Proses</span>
                        </td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/surat-masuk/detail') }}" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                    <!-- Baris 5 -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[no. berkas]/[nama instansi]/[bulan]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">XXXXXXXXXXXXXXXXXXXXXXXXXX XXXXXXXXXX</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">[tgl]/[bln]/[tahun]</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                            <span class="border border-sky-400 text-sky-600 bg-sky-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Baru</span>
                        </td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/arsiparis/surat-masuk/detail') }}" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- FOOTER PAGINATION -->
        <div class="pt-2 flex justify-between items-center text-xs text-gray-600">
            <span>Showing 1 to 5 of 5 entries</span>
            <div class="inline-flex items-center rounded-lg border border-gray-300 bg-white shadow-sm overflow-hidden text-sm">
                <span class="px-3.5 py-1.5 text-gray-400 bg-white border-r border-gray-300 cursor-not-allowed">Previous</span>
                <span class="px-3.5 py-1.5 font-bold text-white bg-blue-600 border-r border-gray-300">1</span>
                <a href="#" class="px-3.5 py-1.5 font-medium text-blue-600 bg-white border-r border-gray-300 hover:bg-gray-50 transition">2</a>
                <a href="#" class="px-3.5 py-1.5 font-medium text-blue-600 bg-white hover:bg-gray-50 transition">Next</a>
            </div>
        </div>

    </div>
</div>
@endsection