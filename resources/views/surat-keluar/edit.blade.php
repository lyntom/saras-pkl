@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - ADMIN - Edit Surat Keluar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">

        <div class="grid grid-cols-1 md:grid-cols-3 items-center pb-4 border-b border-gray-200 gap-4">
            <div class="flex justify-start">
                <a href="{{ route('surat-keluar.show', $suratKeluar) }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                    <span>&larr; Kembali</span>
                </a>
            </div>
            <div class="text-center">
                <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">Edit Surat Keluar</h2>
            </div>
            <div class="hidden md:block"></div>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-xs space-y-1">
                <p class="font-bold">Terjadi kesalahan input:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('surat-keluar.update', $suratKeluar) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor Surat</label>
                    <input type="text" name="nomor_surat" value="{{ old('nomor_surat', $suratKeluar->nomor_surat) }}" required placeholder="Contoh: 005/012/Disperkim/2026" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Instansi Tujuan</label>
                    <input type="text" name="instansi_tujuan" value="{{ old('instansi_tujuan', $suratKeluar->instansi_tujuan) }}" required class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <x-tanggal-surat jenis="keluar" :surat="$suratKeluar" />

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Bidang Pembuat</label>
                    <select name="bidang_pembuat_id" required class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach ($bidangs as $b)
                            <option value="{{ $b->id }}" {{ old('bidang_pembuat_id', $suratKeluar->bidang_pembuat_id) == $b->id ? 'selected' : '' }}>{{ $b->nama_bidang }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Perihal</label>
                    <textarea name="perihal" rows="4" required class="w-full border border-gray-300 rounded-xl p-4 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('perihal', $suratKeluar->perihal) }}</textarea>
                </div>

                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Diminta Oleh (Opsional)</label>
                        <select name="diminta_oleh" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Pilih Peminta (Opsional) --</option>
                            @foreach ($pemintas as $p)
                                <option value="{{ $p->id }}" {{ old('diminta_oleh', $suratKeluar->diminta_oleh) == $p->id ? 'selected' : '' }}>{{ $p->name }} ({{ $p->role->label() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                            File Dokumen Final <span class="text-[10px] font-normal text-gray-500 lowercase">(PDF maks. 5MB)</span>
                        </label>
                        @if ($suratKeluar->file_dokumen)
                            <p class="text-xs text-gray-600 mb-1">File saat ini: <a href="{{ Storage::url($suratKeluar->file_dokumen) }}" target="_blank" class="text-blue-600 underline">{{ basename($suratKeluar->file_dokumen) }}</a></p>
                        @endif
                        <input type="file" name="file_dokumen" accept="application/pdf" class="w-full border border-gray-300 rounded-xl p-2 text-xs text-gray-700 bg-white file:mr-4 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200 cursor-pointer">
                    </div>
                </div>

            </div>

            <div class="flex justify-end pt-6">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-3 rounded-xl shadow transition">
                    Simpan Perubahan
                </button>
            </div>

        </form>

    </div>

</div>
@endsection
