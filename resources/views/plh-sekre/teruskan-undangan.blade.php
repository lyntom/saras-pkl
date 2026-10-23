@extends('layouts.plh-sekre')

@section('title', 'SARAS - Teruskan Undangan Plh. Sekretaris')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="flex justify-between items-center pb-2">
        <a href="{{ url('/plh-sekre/undangan') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
            <span>&larr; Kembali</span>
        </a>
        <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Teruskan Undangan</h2>
        <div class="w-16"></div>
    </div>

    <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-6">
        
        <!-- Kotak Info Ringkas -->
        <div class="border border-gray-200 rounded-xl p-4 bg-gray-50/50 space-y-1">
            <h3 class="font-bold text-gray-900 text-base">[Judul Disposisi]</h3>
            <p class="text-xs text-gray-500">[Asal Instansi] | [No. Surat] diterima dd/mm/yyyy</p>
        </div>

        <form action="{{ url('/plh-sekre/undangan/kirim-teruskan') }}" method="POST">
            @csrf
            
            <div class="space-y-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-700 uppercase">TERUSKAN KEPADA (KEPALA BIDAN & KEPALA SUB BAGIAN)</label>
                    <select name="kabid_id" class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm" required>
                        <option value="">Pilih Tujuan Teruskan...</option>
                        <option value="1">Kepala Bidang</option>
                        <option value="2">PLT. Kepala Bidang</option>
                        <option value="3">PLH. Kepala Bidang</option>
                        <option value="4">Kepala Sub Bagian (Kasubbag)</option>
                        <option value="5">PLT. Kepala Sub Bagian</option>
                        <option value="6">PLH. Kepala Sub Bagian</option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-700 uppercase">CATATAN / ARAHAN</label>
                    <textarea rows="4" name="catatan" placeholder="Masukkan catatan atau instruksi tambahan..." class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm"></textarea>
                </div>

                <!-- TOMBOL SIMPAN DI KANAN BAWAH -->
                <div class="flex justify-end pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-8 py-2.5 rounded-xl shadow transition">
                        Simpan & Teruskan
                    </button>
                </div>
            </div>
        </form>
    </div>

</div>
@endsection