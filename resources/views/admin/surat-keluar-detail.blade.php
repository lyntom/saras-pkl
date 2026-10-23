@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Detail Surat Keluar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- KARTU UTAMA DETAIL SURAT KELUAR -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">
        
        <!-- Header Atas: Tombol Kembali, Judul, & Tombol Hapus -->
        <div class="grid grid-cols-1 md:grid-cols-3 items-center pb-4 border-b border-gray-200 gap-4">
            
            <!-- Tombol Kembali -->
            <div class="flex justify-start">
                <a href="{{ url('/admin/surat-keluar') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                    <span>&larr; Kembali</span>
                </a>
            </div>

            <!-- Judul (Tengah) -->
            <div class="text-center">
                <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">Detail Surat</h2>
            </div>

            <!-- Tombol Hapus (Kanan - Menggunakan Form DELETE) -->
            <div class="flex justify-end">
                <form action="{{ route('admin.surat-keluar.delete', $id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus surat ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-600 hover:text-red-700 font-bold text-sm transition bg-transparent border-none cursor-pointer">
                        Hapus
                    </button>
                </form>
            </div>
        </div>

        <!-- FORM / KONTEN DETAIL SURAT -->
        <div class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
                
                <!-- Nomor Surat -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor Surat</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-gray-50">
                        xx/xxxxxx/xx/xxxx
                    </div>
                </div>

                <!-- Instansi Tujuan -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Instansi Tujuan</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-gray-50">
                        XXXXXXXX
                    </div>
                </div>

                <!-- Tanggal Surat (Baris 1) -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Surat</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-gray-50">
                        dd/mm/yyyy
                    </div>
                </div>

                <!-- Tanggal Surat (Baris 2 - Sesuai Figma) -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Surat</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-gray-50">
                        xx/xx/xxxx
                    </div>
                </div>

                <!-- Perihal (Kotak Agak Tinggi) -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Perihal</label>
                    <div class="w-full border border-gray-300 rounded-xl p-4 h-32 bg-gray-50 flex flex-col justify-between space-y-2">
                        <div class="h-3.5 bg-gray-200 rounded w-3/4"></div>
                        <div class="h-3.5 bg-gray-200 rounded w-1/2"></div>
                        <div class="h-3.5 bg-gray-200 rounded w-2/3"></div>
                        <div class="h-3.5 bg-gray-200 rounded w-3/5"></div>
                    </div>
                </div>

                <!-- Kolom Kanan Bawah: Bidang Pembuat & File Surat Asli -->
                <div class="space-y-6">
                    <!-- Bidang Pembuat -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Bidang Pembuat</label>
                        <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-gray-50">
                            XXXXXXXX
                        </div>
                    </div>

                    <!-- File Surat Asli -->
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                            File Surat Asli <span class="text-[10px] font-normal text-gray-500 lowercase">(maks. 5MB)</span>
                        </label>
                        <div class="w-full border border-gray-300 rounded-xl p-3 bg-gray-50 flex items-center">
                            <div class="h-3.5 bg-gray-200 rounded w-full"></div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- TOMBOL EDIT DI POJOK KANAN BAWAH -->
            <div class="flex justify-end pt-6">
                <a href="{{ url('/admin/surat-keluar/edit/' . $id) }}" class="bg-[#ffd400] hover:bg-yellow-400 text-gray-900 font-bold text-sm px-10 py-3 rounded-xl shadow transition inline-block text-center">
                    Edit
                </a>
            </div>

        </div>

    </div>

</div>
@endsection