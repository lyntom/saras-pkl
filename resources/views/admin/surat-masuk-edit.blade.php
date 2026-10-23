@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Edit Surat Masuk')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">
        
        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <a href="{{ url('/admin/surat-masuk/detail/1') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-16">Edit Informasi Surat</h2>
        </div>

        <form action="{{ url('/admin/surat-masuk/update/1') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
                
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor Surat Asal</label>
                    <input type="text" name="nomor_surat_asal" value="xx/xxxxxx/xx/xxxx" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Asal Instansi</label>
                    <input type="text" name="asal_instansi" value="XXXXXXXX" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Surat</label>
                    <input type="text" name="tanggal_surat" value="dd/mm/yyyy" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Diterima</label>
                    <input type="text" name="tanggal_diterima" value="dd/mm/yyyy" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Perihal</label>
                    <textarea name="perihal" rows="5" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                </div>

                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Dicatat Oleh</label>
                        <input type="text" name="dicatat_oleh" value="XXXXXXXX" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Diteruskan Ke</label>
                        <select name="diteruskan_ke" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" disabled hidden>Pilih Tujuan Disposisi</option>
                            <option value="sekretaris" selected>Kepala Dinas</option>
                            <option value="kabid_1">PLT. Kepala Dinas</option>
                            <option value="kabid_2">PLH. Kepala Dinas</option>
                        </select>
                    </div>
                </div>

            </div>

            <div class="space-y-2 pt-2">
                <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">File Surat Asli <span class="font-normal text-gray-400 lowercase">(Maks. 5MB)</span></label>
                <div class="flex items-center space-x-3 w-full sm:w-1/2">
                    <input type="file" name="file_surat" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm text-gray-700 bg-white file:mr-4 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-200 file:text-gray-700 hover:file:bg-gray-300">
                </div>
            </div>

            <div class="space-y-2 pt-2">
                <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Peserta</label>
                
                <div class="border border-gray-200 rounded-2xl p-6 bg-white shadow-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-8 text-xs font-medium text-gray-800">
                        
                        <div class="space-y-3">
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="Kepala Dinas" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>Kepala Dinas</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLH Kepala Dinas" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLH Kepala Dinas</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLT Kepala Dinas" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLT Kepala Dinas</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="Sekretaris" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>Sekretaris</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLH Sekretaris" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLH Sekretaris</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLT Sekretaris" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLT Sekretaris</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="Kepala Bidang (Kabid)" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>Kepala Bidang (Kabid)</span>
                            </label>
                        </div>

                        <div class="space-y-3">
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLH Kepala Bidang (Kabid)" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLH Kepala Bidang (Kabid)</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLT Kepala Bidang (Kabid)" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLT Kepala Bidang (Kabid)</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="Kepala Sub Bagian (Kasubbag)" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>Kepala Sub Bagian (Kasubbag)</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLH Kepala Sub Bagian (Kasubbag)" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLH Kepala Sub Bagian (Kasubbag)</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="PLT Kepala Sub Bagian (Kasubbag)" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>PLT Kepala Sub Bagian (Kasubbag)</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="Jabatan Fungsional" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>Jabatan Fungsional</span>
                            </label>
                            <label class="flex items-center space-x-3 cursor-pointer">
                                <input type="checkbox" name="peserta[]" value="Staff" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                                <span>Staff</span>
                            </label>
                        </div>

                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-6">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-3 rounded-xl shadow transition">
                    Simpan
                </button>
            </div>

        </form>

    </div>

</div>
@endsection