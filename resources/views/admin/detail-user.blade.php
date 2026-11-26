@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Detail User')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- KARTU UTAMA DETAIL DATA PENGGUNA -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">

        <!-- Header Atas: Tombol Kembali & Judul -->
        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <a href="{{ route('pengguna.index') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow">Detail Data Pengguna</h2>
            <form action="{{ route('pengguna.destroy', $pengguna) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun pengguna ini?')" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-red-600 hover:text-red-800 font-bold text-sm transition">
                    Hapus
                </button>
            </form>
        </div>


        <!-- GRID FORM INFORMASI PENGGUNA (Read-only / Detail) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">

            <!-- Nama Lengkap -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Nama Lengkap</label>
                <input type="text" readonly value="{{ $pengguna->name }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Email -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Email</label>
                <input type="email" readonly value="{{ $pengguna->email }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Password -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Password</label>
                <input type="text" readonly value="••••••••••••" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Role -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Role</label>
                <input type="text" readonly value="{{ $pengguna->role->label() }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Jabatan Lengkap -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">
                    Jabatan Lengkap
                </label>
                <input type="text" readonly value="{{ $pengguna->jabatan_lengkap ?? '-' }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- NIP -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">NIP</label>
                <input type="text" readonly value="{{ $pengguna->nip ?? '-' }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Nomor WhatsApp Aktif -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Nomor WhatsApp Aktif</label>
                <input type="text" readonly value="{{ $pengguna->no_whatsapp ?? '-' }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Bidang -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Bidang</label>
                <input type="text" readonly value="{{ $pengguna->bidang?->nama_bidang ?? '-' }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Sub Bagian -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Sub Bagian</label>
                <input type="text" readonly value="{{ $pengguna->subBagian?->nama_sub_bagian ?? '-' }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <!-- Status Akun -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Status Akun</label>
                <input type="text" readonly value="{{ $pengguna->status->label() }}" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

        </div>

        <!-- TOMBOL AKSI DI POJOK KANAN BAWAH -->
        <div class="flex justify-end items-center space-x-3 pt-4 border-t">
            <a href="{{ route('pengguna.edit', $pengguna) }}" class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-bold text-sm px-10 py-2.5 rounded-xl shadow transition">
                Edit
            </a>
        </div>

    </div>

</div>
@endsection
