@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Tambah User')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6" x-data="{ bidang: '' }">

    <!-- KARTU UTAMA TAMBAH DATA PENGGUNA -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">
        
        <!-- Header Atas: Tombol Kembali & Judul di Tengah -->
        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <a href="{{ url('/admin/kelola-user') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-12">Tambah Data Pengguna</h2>
        </div>

        <!-- FORM TAMBAH PENGGUNA -->
        <form action="{{ url('/admin/kelola-user/store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
                
                <!-- Nama Lengkap -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nama Lengkap</label>
                    <input type="text" name="nama" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Email -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Email</label>
                    <input type="email" name="email" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Password -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Password</label>
                    <input type="password" name="password" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Konfirmasi Password -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Role -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Role</label>
                    <select name="role" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" disabled selected hidden>Pilih Role</option>
                        <option value="Arsiparis">Arsiparis</option>
                        <option value="Kepala Dinas">Kepala Dinas</option>
                        <option value="Sekretaris">Sekretaris</option>
                        <option value="Kepala Bidang">Kepala Bidang</option>
                        <option value="Kepala Bidang (Kasubbag)">Kepala Bidang (Kasubbag)</option>
                        <option value="Jabatan Fungsional/Staf">Jabatan Fungsional/Staf</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>

                <!-- Jabatan Lengkap -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                        Jabatan Lengkap <span class="font-normal text-gray-400 normal-case">(Contoh: PLT Kepala Dinas)</span>
                    </label>
                    <input type="text" name="jabatan" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- NIP -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                        NIP <span class="font-normal text-gray-400 normal-case">(Kosongkan Bila Non-NIP)</span>
                    </label>
                    <input type="text" name="nip" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Nomor WhatsApp Aktif -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor WhatsApp Aktif</label>
                    <input type="text" name="whatsapp" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Bidang -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Bidang</label>
                    <select name="bidang" x-model="bidang" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" disabled selected hidden>Pilih Bidang</option>
                        <option value="Kawasan Permukiman">Kawasan Permukiman</option>
                        <option value="Perumahan">Perumahan</option>
                        <option value="Prasarana, Sarana, dan Utilitas Umum">Prasarana, Sarana, dan Utilitas Umum</option>
                        <option value="Sekretariat">Sekretariat</option>
                    </select>
                </div>

                <!-- Sub Bagian -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Sub Bagian</label>
                    <select name="sub_bagian" :disabled="bidang !== 'Sekretariat'" :class="bidang !== 'Sekretariat' ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-800'" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                        <option value="" disabled selected hidden>Pilih Sub Bagian</option>
                        <option value="Umum dan Kepegawaian">Umum dan Kepegawaian</option>
                        <option value="Perencanaan Program dan Keuangan">Perencanaan Program dan Keuangan</option>
                    </select>
                </div>

            </div>

            <!-- TOMBOL SIMPAN DI POJOK KANAN BAWAH -->
            <div class="flex justify-end pt-6">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-3 rounded-xl shadow transition">
                    Simpan
                </button>
            </div>

        </form>

    </div>

</div>
@endsection