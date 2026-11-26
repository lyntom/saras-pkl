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
                <a href="{{ route('pengguna.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-4 py-2 rounded-lg shadow transition flex items-center space-x-1">
                    <span>+ Tambah Pengguna</span>
                </a>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <form action="{{ route('pengguna.index') }}" method="GET" class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
            <div class="flex flex-wrap items-center gap-3 w-full">
                <!-- Filter Dropdown -->
                <select name="role" class="border border-gray-300 rounded-lg px-3 py-2 text-xs text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Role</option>
                    @foreach (\App\Enums\Role::cases() as $r)
                        <option value="{{ $r->value }}" {{ request('role') === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                    @endforeach
                </select>

                <!-- Input Cari Nama atau NIP -->
                <div class="relative flex-grow">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Nama, Email, atau NIP" class="w-full border border-gray-300 rounded-lg pl-3 pr-10 py-2 text-xs text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        &#128269;
                    </button>
                </div>

                <!-- Tombol Cari & Reset -->
                <div class="flex items-center space-x-2">
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                        Cari
                    </button>
                    <a href="{{ route('pengguna.index') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition text-center inline-block">
                        Reset Filter
                    </a>
                </div>
            </div>
        </form>

        <!-- Tabel Daftar Data Pengguna -->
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
                    @forelse ($penggunas as $index => $u)
                    <tr class="{{ $loop->even ? 'bg-gray-200' : 'bg-white' }} hover:bg-gray-300 transition border-b border-gray-300">
                        <td class="py-3 px-4 text-center border-r border-gray-300 font-medium align-middle">{{ $penggunas->firstItem() + $index }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 font-medium text-gray-900 align-middle">{{ $u->name }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 text-gray-700 align-middle">{{ $u->role->label() }}</td>
                        <td class="py-3 px-4 text-center border-r border-gray-300 text-gray-700 align-middle">{{ $u->jabatan_lengkap ?? $u->role->label() }}</td>
                        <td class="py-3 px-4 text-center align-middle">
                            <a href="{{ route('pengguna.show', $u) }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-1.5 rounded-lg shadow-sm transition inline-block text-[11px]">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-gray-500">Tidak ada data pengguna.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- FOOTER TABEL -->
        <div class="pt-2">
            {{ $penggunas->links() }}
        </div>

    </div>

</div>
@endsection
