@extends(request()->is('admin*') ? 'layouts.admin' : 'layouts.app')

@section('title', 'SARAS - Tambah Surat Keluar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- KOTAK UTAMA TAMBAH SURAT KELUAR -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">
        
        <!-- Header Atas -->
        <div class="grid grid-cols-1 md:grid-cols-3 items-center pb-4 border-b border-gray-200 gap-4">
            <div class="flex justify-start">
                <a href="{{ url()->previous() }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                    <span>&larr; Kembali</span>
                </a>
            </div>
            <div class="text-center">
                <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">Tambah Data Surat</h2>
            </div>
            <div class="hidden md:block"></div>
        </div>

        <!-- FORM TAMBAH SURAT KELUAR -->
        <form action="{{ request()->is('admin*') ? url('/admin/surat-keluar') : url('/arsiparis/surat-keluar') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
                
                <!-- Nomor Surat -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor Surat</label>
                    <input type="text" name="nomor_surat" value="{{ old('nomor_surat') }}" placeholder="Masukkan nomor surat" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Instansi Tujuan -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Instansi Tujuan</label>
                    <input type="text" name="instansi_tujuan" value="{{ old('instansi_tujuan') }}" placeholder="Masukkan instansi tujuan" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Tanggal Surat (1) - Diubah ke tipe date -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Surat</label>
                    <input type="date" name="tanggal_surat_1" value="{{ old('tanggal_surat_1') }}" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                </div>

                <!-- Tanggal Surat (2) - Diubah ke tipe date -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Surat Keluar</label>
                    <input type="date" name="tanggal_surat_2" value="{{ old('tanggal_surat_2') }}" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                </div>

                <!-- Perihal -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Perihal</label>
                    <textarea name="perihal" rows="4" class="w-full border border-gray-300 rounded-xl p-4 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none" placeholder="Masukkan perihal surat..."></textarea>
                </div>

                <!-- Kolom Kanan Bawah -->
                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Bidang Pembuat</label>
                        <select name="bidang_pembuat" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" disabled selected>Pilih Bidang Pembuat</option>
                            <option value="Sekretariat" {{ old('bidang_pembuat') == 'Sekretariat' ? 'selected' : '' }}>Sekretariat</option>
                            <option value="Perumahan" {{ old('bidang_pembuat') == 'Perumahan' ? 'selected' : '' }}>Perumahan</option>
                            <option value="Kawasan Permukiman" {{ old('bidang_pembuat') == 'Kawasan Permukiman' ? 'selected' : '' }}>Kawasan Permukiman</option>
                            <option value="Prasarana, Sarana, dan Utilitas Umum" {{ old('bidang_pembuat') == 'Prasarana, Sarana, dan Utilitas Umum' ? 'selected' : '' }}>Prasarana, Sarana, dan Utilitas Umum</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                            File Surat Asli <span class="text-[10px] font-normal text-gray-500 lowercase">(maks. 5MB)</span>
                        </label>
                        <div class="flex items-center space-x-2">
                            <input type="file" name="file_surat" class="w-full border border-gray-300 rounded-xl p-2 text-xs text-gray-700 bg-white file:mr-4 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 cursor-pointer">
                        </div>
                    </div>
                </div>

            </div>

            <!-- TOMBOL SIMPAN -->
            <div class="flex justify-end pt-6">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-3 rounded-xl shadow transition inline-block text-center">
                    Simpan
                </button>
            </div>

        </form>

    </div>

</div>
@endsection