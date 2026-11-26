@extends('layouts.staf')

@section('title', 'SARAS - Tugas / Disposisi Staf')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

    <!-- JUDUL HALAMAN -->
    <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">Tugas Disposisi Masuk</h2>


    <!-- DAFTAR KARTU TUGAS -->
    <div class="space-y-4">
        @forelse ($tugasSaya as $disposisi)
            <div class="bg-white border border-gray-300 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4 relative">

                <!-- Header Kartu: Judul, Info & Badge Status -->
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                    <div>
                        <h3 class="font-bold text-gray-900 text-lg">{{ $disposisi->suratMasuk?->perihal ?? 'Tugas Disposisi' }}</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            {{ $disposisi->suratMasuk?->asal_instansi }} &middot; No. {{ $disposisi->suratMasuk?->nomor_surat_asal }} &middot; Dari: {{ $disposisi->dariUser?->name }} &middot; {{ $disposisi->tanggal_disposisi?->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <!-- Badge Ditindaklanjuti / Selesai -->
                    <span class="{{ $disposisi->status === \App\Enums\StatusDisposisi::Selesai ? 'bg-emerald-100 border border-emerald-300 text-emerald-800' : 'bg-amber-100 border border-amber-300 text-amber-800' }} text-xs font-semibold px-3.5 py-1 rounded-full">
                        {{ $disposisi->status?->label() ?? 'Ditindaklanjuti' }}
                    </span>
                </div>

                <!-- Arahan & Instruksi -->
                @if ($disposisi->catatan_arahan || $disposisi->labelInstruksi())
                    <div class="bg-gray-100 border border-gray-200 rounded-xl p-4 space-y-2">
                        @if ($disposisi->catatan_arahan)
                            <div class="text-xs text-gray-700 font-medium">
                                <span class="font-bold text-gray-900">Arahan:</span> {{ $disposisi->catatan_arahan }}
                            </div>
                        @endif
                        @if ($disposisi->labelInstruksi())
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach ($disposisi->labelInstruksi() as $instruksi)
                                    <span class="bg-white border border-gray-300 text-gray-700 text-xs font-medium px-3.5 py-1 rounded-full shadow-sm inline-block whitespace-normal break-words max-w-full min-w-0">
                                        {{ $instruksi }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Detail Laporan Hasil yang Pernah Dikirim Staf -->
                @if ($disposisi->status === \App\Enums\StatusDisposisi::Selesai && $disposisi->laporan)
                    <div class="bg-emerald-50/70 border border-emerald-200 rounded-2xl p-4 sm:p-5 space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-emerald-200">
                            <div class="flex items-center space-x-2">
                                <span class="text-xs font-bold text-emerald-900 uppercase tracking-wide">Laporan Hasil yang Anda Kirim</span>
                                <span class="bg-emerald-200 text-emerald-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full">Selesai</span>
                            </div>
                            <span class="text-[11px] text-gray-500 font-medium">{{ $disposisi->laporan->created_at?->format('d/m/Y H:i') }}</span>
                        </div>

                        <div class="text-sm text-gray-800 whitespace-pre-line bg-white border border-emerald-100 rounded-xl p-3.5 shadow-xs">
                            {{ $disposisi->laporan->uraian_hasil }}
                        </div>

                        @if ($disposisi->laporan->files->isNotEmpty())
                            <div class="space-y-2 pt-1">
                                <span class="text-xs font-bold text-emerald-900 block">Lampiran Berkas / Foto Bukti ({{ $disposisi->laporan->files->count() }}):</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                    @foreach ($disposisi->laporan->files as $file)
                                        <div class="bg-white border border-emerald-200 rounded-xl p-3 shadow-sm space-y-2 flex flex-col justify-between">
                                            @if ($file->isImage())
                                                <a href="{{ route('dokumen.laporan-file', $file) }}" target="_blank" rel="noopener" class="block group relative w-full h-32 bg-gray-100 rounded-lg overflow-hidden border border-gray-200">
                                                    <img src="{{ route('dokumen.laporan-file', $file) }}" alt="{{ $file->keterangan ?? 'Foto Bukti' }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                                    <span class="absolute inset-0 bg-black/25 group-hover:bg-black/10 transition flex items-center justify-center text-white text-xs font-medium">
                                                        <span class="bg-black/60 px-2.5 py-1 rounded-md">Buka Foto</span>
                                                    </span>
                                                </a>
                                            @else
                                                <a href="{{ route('dokumen.laporan-file', $file) }}" target="_blank" rel="noopener" class="w-full h-24 bg-gray-50 rounded-lg flex flex-col items-center justify-center border border-gray-200 hover:bg-gray-100 transition p-2 text-center group">
                                                    <span class="text-3xl group-hover:scale-110 transition">📄</span>
                                                    <span class="text-[10px] text-gray-500 font-semibold uppercase mt-1">{{ $file->extension() }}</span>
                                                </a>
                                            @endif
                                            <div class="space-y-1.5 pt-1">
                                                <p class="text-xs font-medium text-gray-800 truncate" title="{{ $file->keterangan ?? basename($file->file_path) }}">
                                                    {{ $file->keterangan ?? basename($file->file_path) }}
                                                </p>
                                                <div class="flex items-center gap-2">
                                                    <a href="{{ route('dokumen.laporan-file', $file) }}" target="_blank" rel="noopener" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-center text-xs font-semibold py-1.5 rounded-lg shadow-sm transition">
                                                        Buka File
                                                    </a>
                                                    <a href="{{ route('dokumen.laporan-file', $file) }}?download=1" class="border border-gray-300 hover:bg-gray-100 text-gray-700 text-center text-xs font-semibold px-2.5 py-1.5 rounded-lg shadow-sm transition" title="Unduh File">
                                                        ⬇️
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <p class="text-xs text-gray-500 italic">Tidak ada berkas/foto bukti yang dilampirkan pada laporan ini.</p>
                        @endif
                    </div>
                @endif

                <!-- Tombol Aksi Utama -->
                <div class="flex items-center gap-3 pt-1">
                    @can('lapor', $disposisi)
                        <a href="{{ route('laporan.create', $disposisi) }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-6 py-2 rounded-xl shadow transition text-center inline-block">
                            Isi Laporan
                        </a>
                    @endcan
                    @if ($disposisi->suratMasuk)
                        @if ($disposisi->suratMasuk->file_scan || $disposisi->suratMasuk->file_surat)
                            <x-preview-surat :surat-masuk="$disposisi->suratMasuk" label="Buka Surat" class="bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-700 text-xs font-semibold px-4 py-2 rounded-xl shadow-sm transition text-center inline-flex items-center space-x-1 cursor-pointer" />
                        @endif
                        <a href="{{ route('surat-masuk.disposisi', $disposisi->suratMasuk) }}" class="bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 text-xs font-semibold px-5 py-2 rounded-xl shadow-sm transition text-center inline-block">
                            Lihat Disposisi (Pohon)
                        </a>
                    @endif
                </div>

            </div>
        @empty
            <div class="bg-white border border-dashed border-gray-300 rounded-2xl p-12 text-center text-sm text-gray-500">
                Belum ada tugas disposisi baru untuk Anda saat ini.
            </div>
        @endforelse
    </div>

</div>
@endsection
