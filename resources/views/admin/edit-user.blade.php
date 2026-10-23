@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Edit User')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6" x-data="{ bidang: 'Sekretariat' }">

    <!-- KARTU UTAMA EDIT DATA PENGGUNA -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        
        <!-- Header Atas: Tombol Kembali & Judul -->
        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <a href="{{ url('/admin/kelola-user/detail/1') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-16">Edit Data Pengguna</h2>
        </div>

        <!-- FORM EDIT PENGGUNA -->
        <form action="{{ url('/admin/kelola-user/update/1') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <!-- Nama Lengkap -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Nama Lengkap</label>
                    <input type="text" value="XXXXXXXXXXXXXXX" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Email -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Email</label>
                    <input type="email" value="XXXXXXX@gmail.com" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Role -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Role</label>
                    <select class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="Arsiparis">Arsiparis</option>
                        <option value="Kepala Dinas">Kepala Dinas</option>
                        <option value="Sekretaris">Sekretaris</option>
                        <option value="Kepala Bidang">Kepala Bidang</option>
                        <option value="Kepala Bidang (Kasubbag)" selected>Kepala Bidang (Kasubbag)</option>
                        <option value="Jabatan Fungsional/Staf">Jabatan Fungsional/Staf</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>

                <!-- Jabatan Lengkap -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">
                        Jabatan Lengkap <span class="font-normal text-gray-400 normal-case">(Contoh: PLT Kepala Dinas)</span>
                    </label>
                    <input type="text" value="Kepala Bidang (Kasubbag)" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- NIP -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">
                        NIP <span class="font-normal text-gray-400 normal-case">(Kosongkan Bila Non-NIP)</span>
                    </label>
                    <input type="text" value="XXXXXXXXXXXXXXXXXX" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Nomor WhatsApp Aktif -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Nomor WhatsApp Aktif</label>
                    <input type="text" value="08XXXXXXXXXXX" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Bidang -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Bidang</label>
                    <select x-model="bidang" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="Kawasan Permukiman">Kawasan Permukiman</option>
                        <option value="Perumahan">Perumahan</option>
                        <option value="Prasarana, Sarana, dan Utilitas Umum">Prasarana, Sarana, dan Utilitas Umum</option>
                        <option value="Sekretariat" selected>Sekretariat</option>
                    </select>
                </div>

                <!-- Sub Bagian -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Sub Bagian</label>
                    <select :disabled="bidang !== 'Sekretariat'" :class="bidang !== 'Sekretariat' ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-800'" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                        <option value="Umum dan Kepegawaian" selected>Umum dan Kepegawaian</option>
                        <option value="Perencanaan Program dan Keuangan">Perencanaan Program dan Keuangan</option>
                    </select>
                </div>

                <!-- KOTAK KHUSUS UBAH PASSWORD (DI KOLOM KIRI, SEJAJAR DI BAWAH BIDANG) -->
                <div class="border border-gray-300 rounded-2xl p-6 bg-white shadow-sm space-y-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-800">Password Baru</label>
                        <input type="password" placeholder="Masukkan Password Baru" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-800">Konfirmasi Password Baru</label>
                        <input type="password" placeholder="Masukkan Password Baru Untuk Konfirmasi" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="flex justify-center pt-2">
                        <button type="button" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-8 py-2.5 rounded-xl shadow transition">
                            Simpan
                        </button>
                    </div>
                </div>

            </div>

            <!-- TOMBOL SIMPAN UTAMA DI POJOK KANAN BAWAH -->
            <div class="flex justify-end pt-4">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-2.5 rounded-xl shadow transition">
                    Simpan
                </button>
            </div>

        </form>

    </div>

</div>
@endsection