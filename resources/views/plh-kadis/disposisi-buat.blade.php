@extends('layouts.plh-kadis')

@section('title', 'SARAS - Buat Disposisi Awal Plh. Kadis')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6 relative">
        
        <div class="flex justify-between items-center border-b pb-4">
            <a href="{{ url()->previous() }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>

            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Buat Disposisi Awal</h2>

            <div class="w-16"></div>
        </div>

        <form action="{{ url('/plh-kadis/disposisi/store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="border border-gray-300 rounded-xl p-5 bg-white shadow-sm space-y-1">
                <h3 class="font-bold text-gray-900 text-lg">[Judul Disposisi]</h3>
                <p class="text-xs text-gray-600">[Asal Instansi][Nomor Surat] diterima dd/mm/yyyy</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-end">
                
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Sifat Surat</label>
                    <select name="sifat_surat" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" disabled selected>Pilih Sifat Surat</option>
                        <option value="biasa">Biasa</option>
                        <option value="penting">Penting</option>
                        <option value="rahasia">Rahasia</option>
                        <option value="segera">Sangat Segera</option>
                    </select>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex-grow">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Teruskan ke (Sekretaris)</label>
                        <select name="tujuan_sekretaris" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="sekretaris">Sekretaris</option>
                            <option value="sekretaris_1">PLH Sekretaris</option>
                            <option value="sekretaris_1">PLT Sekretaris</option>
                        </select>
                    </div>

                    <div class="flex items-center space-x-2 pt-5">
                        <input type="checkbox" id="wajib_dihadiri_plh" name="wajib_dihadiri" value="1" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 cursor-pointer">
                        <label for="wajib_dihadiri_plh" class="text-xs font-semibold text-gray-800 cursor-pointer whitespace-nowrap">Wajib dihadiri</label>
                    </div>
                </div>

            </div>

            <div class="space-y-1">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Catatan/Arahan</label>
                <textarea name="catatan" rows="4" placeholder="" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Instruksi</label>
                
                <div class="border border-gray-300 rounded-2xl p-5 bg-white shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">
                        
                        <div class="space-y-3">
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Tindak Lanjuti</span>
                                <input type="checkbox" name="instruksi[]" value="Tindak Lanjuti" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Hadiri/Wakili</span>
                                <input type="checkbox" name="instruksi[]" value="Hadiri/Wakili" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Pelajari & Siapkan Bahan</span>
                                <input type="checkbox" name="instruksi[]" value="Pelajari & Siapkan Bahan" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Koordinasikan</span>
                                <input type="checkbox" name="instruksi[]" value="Koordinasikan" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                        </div>

                        <div class="space-y-3">
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Bicarakan Dengan Saya</span>
                                <input type="checkbox" name="instruksi[]" value="Bicarakan Dengan Saya" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Arsipkan</span>
                                <input type="checkbox" name="instruksi[]" value="Arsipkan" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>dll</span>
                                <input type="checkbox" name="instruksi[]" value="dll" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <input type="text" name="instruksi_dll" placeholder="Tulis instruksi lainnya..." class="w-full bg-white border border-gray-300 rounded-lg px-3 py-1.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                    </div>
                </div>
            </div>

            <div class="flex justify-end items-center pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-8 py-2.5 rounded-xl shadow transition">
                    Simpan
                </button>
            </div>

        </form>

    </div>
</div>
@endsection