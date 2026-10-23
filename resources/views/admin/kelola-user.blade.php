@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Kelola User')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- KOTAK UTAMA DAFTAR DATA PENGGUNA -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-6">
        
        <!-- Header Atas: Grid 3 Kolom untuk Kesimetrisan Judul -->
        <div class="grid grid-cols-1 md:grid-cols-3 items-center pb-4 border-b border-gray-200 gap-4">
            
            <!-- Penyeimbang Kiri (Lebar disamakan dengan tombol kanan) -->
            <div class="w-44 hidden md:block"></div>

            <!-- Judul di Tengah Sempurna -->
            <div class="text-center">
                <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">Daftar Data Pengguna</h2>
            </div>

            <!-- Tombol Tambah Pengguna di Kanan -->
            <div class="flex justify-end w-full md:w-auto">
                <a href="{{ url('/admin/kelola-user/tambah') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-4 py-2 rounded-lg shadow transition flex items-center space-x-1">
                    <span>+ Tambah Pengguna</span>
                </a>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
            <div class="flex flex-wrap items-center gap-3 w-full">
                <!-- Filter Dropdown -->
                <select class="border border-gray-300 rounded-lg px-3 py-2 text-xs text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="" disabled selected hidden>Filter Pengguna</option>
                    <option value="Arsiparis">Arsiparis</option>
                    <option value="Kepala Dinas">Kepala Dinas</option>
                    <option value="Sekretaris">Sekretaris</option>
                    <option value="Kepala Bidang">Kepala Bidang</option>
                    <option value="Kepala Sub Bagian">Kepala Sub Bagian</option>
                    <option value="Jabatan Fungsional/Staf">Jabatan Fungsional/Staf</option>
                    <option value="Admin">Admin</option>
                </select>

                <!-- Input Cari Nama atau NIP -->
                <div class="relative flex-grow">
                    <input type="text" placeholder="Cari Nama atau NIP" class="w-full border border-gray-300 rounded-lg pl-3 pr-10 py-2 text-xs text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        &#128269;
                    </button>
                </div>

                <!-- Tombol Cari & Reset -->
                <div class="flex items-center space-x-2">
                    <button type="button" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                        Cari
                    </button>
                    <button type="button" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                        Reset Filter
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Data Pengguna (Dengan abu-abu yang lebih pas/gelap) -->
        <div class="overflow-x-auto border border-gray-300 rounded-xl">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-100 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center w-16 border-r border-gray-300">No</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Nama Pengguna</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Role</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Jabatan</th>
                        <th class="py-3 px-4 text-center w-28">Status</th>
                    </tr>
                </thead>
                <tbody class="text-xs text-gray-700 divide-y divide-gray-300">
                    @php
                        $users = [
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Arsiparis', 'jabatan' => 'Arsiparis'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Arsiparis', 'jabatan' => 'Arsiparis'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Admin', 'jabatan' => 'Admin'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Admin', 'jabatan' => 'Admin'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Kepala Dinas', 'jabatan' => 'PLT Kepala Dinas'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Sekretaris', 'jabatan' => 'PLH Sekretaris Dinas'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Kepala Bidang', 'jabatan' => 'PLT Kepala Bidang'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Kepala Sub Bagian (Kasubbag)', 'jabatan' => 'PLH Kepala Sub Bagian'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Staf', 'jabatan' => 'Staf'],
                            ['nama' => 'XXXXXXXXXXXXXXX', 'role' => 'Staf', 'jabatan' => 'Staf'],
                        ];
                    @endphp

                    @foreach($users as $index => $u)
                    <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-200' }} hover:bg-gray-300 transition border-b border-gray-300">
                        <td class="py-3 px-4 text-center border-r border-gray-300 font-medium align-middle">{{ $index + 1 }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 font-medium text-gray-900 align-middle">{{ $u['nama'] }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 text-gray-700 align-middle">{{ $u['role'] }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 text-gray-700 align-middle">{{ $u['jabatan'] }}</td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ url('/admin/kelola-user/detail/' . ($index + 1)) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-1.5 rounded-lg shadow-sm transition inline-block text-[11px]">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- FOOTER TABEL -->
        <div class="flex flex-col sm:flex-row justify-between items-center text-xs text-gray-600 pt-2 gap-4">
            <div>Showing 1 to 10 of X entries</div>
            <div class="inline-flex rounded-lg border border-gray-300 overflow-hidden bg-white shadow-sm">
                <button class="px-3 py-1.5 hover:bg-gray-100 text-gray-600 border-r border-gray-300 transition">Previous</button>
                <button class="px-3 py-1.5 bg-blue-600 text-white font-semibold border-r border-gray-300">1</button>
                <button class="px-3 py-1.5 hover:bg-gray-100 text-gray-700 border-r border-gray-300 transition">2</button>
                <button class="px-3 py-1.5 hover:bg-gray-100 text-gray-600 transition">Next</button>
            </div>
        </div>

    </div>

</div>
@endsection