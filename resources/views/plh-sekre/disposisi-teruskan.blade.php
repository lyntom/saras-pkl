@extends('layouts.plh-sekre')

@section('title', 'SARAS - Buat Lanjutan Disposisi PLH. Sekretaris')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="flex items-center space-x-3 pb-2">
        <a href="{{ url('/plh-sekre/disposisi') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
            <span>&larr; Kembali</span>
        </a>
        <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-16">Buat Lanjutan Disposisi</h2>
    </div>

    <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-2">
        <h3 class="font-bold text-gray-900 text-lg">[Judul Disposisi]</h3>
        <p class="text-xs text-gray-600">[Asal Instansi][Nomor Surat] diterima dd/mm/yyyy</p>
    </div>

    <form action="{{ url('/plh-sekre/disposisi/store') }}" method="POST" class="bg-white border border-gray-300 rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        @csrf

        <div class="space-y-1.5 max-w-lg">
            <label class="block text-xs font-bold text-gray-800 uppercase">Teruskan ke (Kepala Bidang)</label>
            <select name="tujuan" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="">Pilih Tujuan Disposisi...</option>
                <option value="kabid_1">Kepala Bidang</option>
                <option value="kabid_2">PLH. Kepala Bidang</option>
                <option value="kabid_3">PLT. Kepala Bidang</option>
            </select>
        </div>

        <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-800 uppercase">Catatan/Arahan</label>
            <textarea rows="4" name="catatan" class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm"></textarea>
        </div>

        <div class="space-y-2">
            <label class="block text-xs font-bold text-gray-800 uppercase">Instruksi</label>
            <div class="border border-gray-300 rounded-2xl p-5 bg-white shadow-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">
                    <div class="space-y-3">
                        <label class="flex items-center space-x-3 text-sm text-gray-800 cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="Tindak Lanjuti" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span>Tindak Lanjuti</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-800 cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="Hadiri/Wakili" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span>Hadiri/Wakili</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-800 cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="Pelajari & Siapkan Bahan" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span>Pelajari & Siapkan Bahan</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-800 cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="Koordinasikan" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span>Koordinasikan</span>
                        </label>
                    </div>
                    <div class="space-y-3">
                        <label class="flex items-center space-x-3 text-sm text-gray-800 cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="Bicarakan Dengan Saya" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span>Bicarakan Dengan Saya</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-800 cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="Arsipkan" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span>Arsipkan</span>
                        </label>
                        <label class="flex items-center space-x-3 text-sm text-gray-800 cursor-pointer">
                            <input type="checkbox" name="instruksi[]" value="dll" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            <span>dll</span>
                        </label>
                        <input type="text" name="instruksi_dll" placeholder="Tulis instruksi lainnya..." class="w-full bg-white border border-gray-300 rounded-lg px-3 py-1.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-2.5 rounded-xl shadow transition cursor-pointer">
                Simpan & Teruskan
            </button>
        </div>
    </form>

</div>
@endsection