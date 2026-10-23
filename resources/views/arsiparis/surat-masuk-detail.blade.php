@extends('layouts.app')

@section('title', 'SARAS - Detail Surat Masuk')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6">
        
        <div class="flex justify-between items-center border-b pb-4">
            <a href="{{ url('/arsiparis/surat-masuk') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>

            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Detail Surat</h2>

            <a href="#" onclick="return confirm('Yakin ingin menghapus surat ini?')" class="text-red-600 hover:text-red-800 font-bold text-sm transition">
                Hapus
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
            
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Nomor Surat Asal</label>
                <input type="text" readonly value="xx/xxxxxx/xx/xxxx" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Asal Instansi</label>
                <input type="text" readonly value="XXXXXXXX" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Tanggal Surat</label>
                <input type="text" readonly value="dd/mm/yyyy" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Tanggal Diterima</label>
                <input type="text" readonly value="xx/xx/xxxx" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-gray-800 uppercase">Perihal</label>
                <div class="w-full border border-gray-300 rounded-xl p-3.5 text-sm text-gray-500 bg-gray-50 space-y-2 h-32">
                    <div class="h-3 bg-gray-200 rounded w-3/4"></div>
                    <div class="h-3 bg-gray-200 rounded w-1/2"></div>
                    <div class="h-3 bg-gray-200 rounded w-2/3"></div>
                    <div class="h-3 bg-gray-200 rounded w-3/5"></div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Dicatat Oleh</label>
                    <input type="text" readonly value="XXXXXXXX" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-800 uppercase">Diteruskan Ke</label>
                    <input type="text" readonly value="XXXXXXXX" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 bg-gray-50 focus:outline-none">
                </div>
            </div>

        </div>

        <div class="space-y-1.5 pt-2">
            <label class="block text-xs font-bold text-gray-800 uppercase">File Surat Asli</label>
            <div class="w-full sm:w-1/2 border border-gray-300 rounded-xl p-3 bg-gray-50 flex items-center">
                <div class="h-4 bg-gray-200 rounded w-3/4"></div>
            </div>
        </div>

        <div class="flex justify-end items-center space-x-3 pt-4 border-t">
            <a href="{{ url('/arsiparis/surat-masuk/disposisi') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-8 py-2.5 rounded-xl shadow transition inline-block">
                Disposisi
            </a>
            <a href="{{ url('/arsiparis/surat-masuk/edit') }}" class="bg-yellow-400 hover:bg-yellow-500 text-gray-900 font-bold text-sm px-10 py-2.5 rounded-xl shadow transition inline-block">
                Edit
            </a>
        </div>

    </div>
</div>
@endsection