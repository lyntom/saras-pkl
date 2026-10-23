@extends('layouts.plt-sekre')

@section('title', 'SARAS - Profil PLT. Sekretaris')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="{ changed: false }">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6 relative">
        
        <!-- TOMBOL KEMBALI & JUDUL HALAMAN -->
        <div class="flex items-center space-x-2 border-b pb-4">
            <a href="{{ url()->previous() }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <div class="flex-grow text-center">
                <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">PROFIL PENGGUNA</h2>
            </div>
            <!-- Spacer kosong biar judul benar-benar di tengah secara visual -->
            <div class="w-16"></div>
        </div>

        <!-- FORM UTAMA -->
        <form action="{{ url('/plt-sekre/profil/update') }}" method="POST">
            @csrf
            @method('PATCH')

            <!-- KONTEN UTAMA: 2 KOLOM (KIRI & KANAN) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                
                <!-- KOLOM KIRI: Foto Profil & Kotak Ubah Password -->
                <div class="lg:col-span-5 space-y-6">
                    <!-- Bagian Foto Profil -->
                    <div class="flex flex-col items-center justify-center p-6 bg-white border border-gray-200 rounded-2xl shadow-sm">
                        <div class="w-36 h-36 rounded-full border-2 border-gray-800 flex items-center justify-center text-gray-800 mb-3 bg-gray-50">
                            <!-- Icon Avatar Garis / SVG -->
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-20 h-20 text-gray-800" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <a href="#" class="text-blue-600 hover:text-blue-800 text-sm font-semibold underline transition">Ganti Foto Profil</a>
                    </div>

                    <!-- Bagian Ubah Password (Dalam Kotak Terpisah) -->
                    <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4" @input="changed = true">
                        <div>
                            <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Password Baru</label>
                            <input type="password" name="password" placeholder="Masukkan Password Baru" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" placeholder="Masukkan Password Baru Untuk Konfirmasi" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                        </div>

                        <div class="pt-2">
                            <button type="submit" x-show="changed" x-transition class="w-full bg-[#0085ff] hover:bg-blue-600 text-white font-semibold text-sm py-2.5 rounded-xl shadow transition">
                                Simpan Password
                            </button>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: Data Informasi Pengguna -->
                <div class="lg:col-span-7 space-y-5 bg-white p-2" @input="changed = true">
                    <div>
                        <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Nama Pengguna</label>
                        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" placeholder="XXXXXXXXXXXX" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Email Pengguna</label>
                        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" placeholder="XXXXXX@gmail.com" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    </div>

                    <div>
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-gray-800 uppercase mb-1">
                                Nomor Induk Pegawai (NIP) <span class="font-normal text-gray-400 normal-case">(Kosongkan Bila Non-NIP)</span>
                            </label>
                            <input type="text" name="nip" value="{{ old('nip', $user->nip ?? '') }}" placeholder="XXXXXXXXXXXXXXXXXX" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-800 uppercase mb-1">No. WhatsApp Aktif</label>
                        <div class="flex border border-gray-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 bg-white">
                            <span class="bg-gray-100 px-3 py-2.5 text-sm text-gray-600 border-r border-gray-300 font-medium">+62</span>
                            <input type="text" name="whatsapp" value="{{ old('whatsapp', $user->whatsapp ?? '') }}" placeholder="XXXXXXXXXXXXXX" class="w-full px-3 py-2.5 text-sm text-gray-800 focus:outline-none bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Bidang Penempatan</label>
                        <!-- Disesuaikan menjadi PLT. Sekretaris -->
                        <input type="text" value="Pelaksana Tugas Sekretaris (PLT. Sekretaris)" readonly class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-700 bg-gray-50 cursor-not-allowed">
                    </div>
                </div>

            </div>

            <!-- TOMBOL SIMPAN UTAMA DI KANAN BAWAH -->
            <div class="flex flex-col items-end pt-6 border-t mt-4 space-y-1">
                <button type="submit" x-show="changed" x-transition class="bg-[#0085ff] hover:bg-blue-600 text-white font-bold text-base px-8 py-2.5 rounded-xl shadow-md transition">
                    Simpan
                </button>
            </div>

        </form>

    </div>
</div>
@endsection