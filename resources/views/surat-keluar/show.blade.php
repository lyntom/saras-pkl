@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - ADMIN - Detail Surat Keluar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">

        <div class="grid grid-cols-1 md:grid-cols-3 items-center pb-4 border-b border-gray-200 gap-4">

            <div class="flex justify-start">
                <a href="{{ route('surat-keluar.index') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                    <span>&larr; Kembali</span>
                </a>
            </div>

            <div class="text-center">
                <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">Detail Surat Keluar</h2>
            </div>

            <div class="flex justify-end">
                <form action="{{ route('surat-keluar.destroy', $suratKeluar) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus surat ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-600 hover:text-red-700 font-bold text-sm transition bg-transparent border-none cursor-pointer">
                        Hapus
                    </button>
                </form>
            </div>
        </div>

        <div class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor Surat</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-gray-50 font-mono">
                        {{ $suratKeluar->nomor_surat }}
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Instansi Tujuan</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-gray-50">
                        {{ $suratKeluar->instansi_tujuan }}
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Surat</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-gray-50">
                        {{ $suratKeluar->tanggal_surat?->format('d/m/Y') }}
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Bidang Pembuat</label>
                    <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-gray-50">
                        {{ $suratKeluar->bidangPembuat?->nama_bidang ?? '-' }}
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Perihal</label>
                    <div class="w-full border border-gray-300 rounded-xl p-4 h-32 bg-gray-50 text-sm text-gray-800 overflow-y-auto">
                        {{ $suratKeluar->perihal }}
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Dibuat Oleh</label>
                        <div class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-gray-50">
                            {{ $suratKeluar->dibuatOleh?->name ?? 'Admin / Arsiparis' }}
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                            File Dokumen Final <span class="text-[10px] font-normal text-gray-500 lowercase">(PDF maks. 5MB)</span>
                        </label>
                        @if ($suratKeluar->file_dokumen)
                            <div class="w-full border border-gray-300 rounded-xl p-3 bg-gray-50 flex items-center justify-between gap-2">
                                <span class="text-sm text-gray-700 font-medium truncate">{{ basename($suratKeluar->file_dokumen) }}</span>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('dokumen.surat-keluar', $suratKeluar) }}" target="_blank" rel="noopener" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition inline-block">
                                        Buka PDF
                                    </a>
                                    <a href="{{ route('dokumen.surat-keluar', $suratKeluar) }}?download=1" class="border border-gray-300 hover:bg-gray-200 text-gray-700 text-xs font-semibold px-2.5 py-1.5 rounded-lg transition inline-block">
                                        Unduh
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="w-full border border-gray-300 rounded-xl p-3 bg-gray-50 text-xs text-gray-500">
                                Tidak ada dokumen lampiran.
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            <div class="flex justify-end pt-6">
                <a href="{{ route('surat-keluar.edit', $suratKeluar) }}" class="bg-[#ffd400] hover:bg-yellow-400 text-gray-900 font-bold text-sm px-10 py-3 rounded-xl shadow transition inline-block text-center">
                    Edit
                </a>
            </div>

        </div>

    </div>

</div>
@endsection
