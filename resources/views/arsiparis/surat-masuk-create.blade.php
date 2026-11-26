@extends('layouts.arsiparis')

@section('title', 'SARAS - Tambah Surat Baru')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">

        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <a href="{{ url('/arsiparis/surat-masuk') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-16">Tambah Surat Baru</h2>
        </div>

        <form action="{{ route('surat-masuk.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            @if ($errors->any())
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 text-sm rounded-xl">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor Surat Asal</label>
                    <input type="text" name="nomor_surat_asal" value="{{ old('nomor_surat_asal', old('nomor_surat')) }}" required placeholder="Masukkan Nomor Surat" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Asal Instansi</label>
                    <input type="text" name="asal_instansi" value="{{ old('asal_instansi') }}" required placeholder="Masukkan Asal Instansi" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <x-tanggal-surat />

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Perihal</label>
                    <textarea name="perihal" rows="4" required placeholder="Masukkan Perihal Surat" class="w-full border border-gray-300 rounded-xl p-4 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('perihal') }}</textarea>
                </div>

                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Kategori Surat</label>
                        <p class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white">Umum</p>
                        <input type="hidden" name="kategori" value="umum">
                    </div>
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Dicatat Oleh</label>
                        <input type="text" name="dicatat_oleh" value="Arsiparis" readonly class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-gray-50 focus:outline-none cursor-not-allowed">
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Diteruskan Ke</label>
                        <select name="diteruskan_ke" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" disabled {{ old('diteruskan_ke') ? '' : 'selected' }} hidden>Pilih Tujuan Disposisi</option>
                            @if (isset($kepalaDinas) && $kepalaDinas->isNotEmpty())
                                @foreach ($kepalaDinas as $kd)
                                    <option value="{{ $kd->id }}" {{ old('diteruskan_ke') == $kd->id ? 'selected' : '' }}>
                                        {{ $kd->name }} ({{ $kd->jabatan_lengkap ?? $kd->role->label() }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

            </div>

            <div class="space-y-2 pt-2">
                <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                    File Surat Asli <span class="text-[10px] font-normal text-gray-500 lowercase">(PDF maks. 5MB)</span>
                </label>
                <div class="flex items-center space-x-2">
                    <input type="file" name="file_scan" accept="application/pdf" class="w-full border border-gray-300 rounded-xl p-2 text-xs text-gray-700 bg-white file:mr-4 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 cursor-pointer">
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
