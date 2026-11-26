@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Detail Agenda Undangan')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <!-- CONTAINER UTAMA -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6 relative" x-data="{ jenisAgenda: '{{ strtolower($undangan->jenis_pelaksanaan?->value ?? 'online') }}' }">

        <!-- HEADER ATAS: Tombol Kembali, Judul, & Tombol Hapus -->
        <div class="flex justify-between items-center border-b pb-4">
            <!-- Tombol Kembali -->
            <a href="{{ route('undangan.index') }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>

            <!-- Judul Halaman -->
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Detail Agenda Undangan</h2>

            <div class="w-16"></div>
        </div>


        <!-- DETAIL INFORMASI (Grid 2 Kolom) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <!-- Nama Agenda / Acara -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Agenda / Acara</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                    {{ $undangan->nama_acara }}
                </div>
            </div>

            <!-- Jenis Agenda -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Agenda</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 font-medium text-blue-600">
                    {{ $undangan->jenis_pelaksanaan?->label() ?? 'Online' }}
                </div>
            </div>

            <!-- Tanggal dan Waktu -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal dan Waktu</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                    {{ $undangan->tanggal_pelaksanaan?->format('d/m/Y') }}, {{ $undangan->waktu_mulai ? substr($undangan->waktu_mulai, 0, 5) . ' WITA' : '-' }}
                </div>
            </div>

            <!-- Tempat Pelaksanaan -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Tempat Pelaksanaan</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                    {{ $undangan->tempat_acara }}
                </div>
            </div>

            @if ($undangan->suratMasuk && ($undangan->suratMasuk->file_scan || $undangan->suratMasuk->file_surat))
            <!-- File Surat Undangan -->
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-700 mb-1">File Berkas Surat Undangan</label>
                <div class="w-full bg-gray-50 border border-gray-300 rounded-lg p-3 flex items-center justify-between gap-2">
                    <span class="text-sm text-gray-700 font-medium truncate">{{ basename($undangan->suratMasuk->file_scan ?? $undangan->suratMasuk->file_surat) }}</span>
                    <div class="flex items-center gap-2 shrink-0">
                        <x-preview-surat :surat-masuk="$undangan->suratMasuk" label="Pratinjau Surat" />
                    </div>
                </div>
            </div>
            @endif

        </div>

        <!-- AKSES DARING (Hanya muncul jika Hybrid/Online) -->
        <div class="space-y-1" x-show="jenisAgenda === 'online' || jenisAgenda === 'hybrid'" x-transition>
            <div class="flex items-center space-x-2 mb-1">
                <label class="text-xs font-semibold text-gray-700">Akses Daring</label>
            </div>
            <div class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800">
                <span class="font-medium text-gray-700">{{ $undangan->nama_platform ?? 'Platform Online' }}</span> -
                @if ($undangan->link_acara)
                    <a href="{{ $undangan->link_acara }}" target="_blank" class="text-blue-600 hover:underline">{{ $undangan->link_acara }}</a>
                @else
                    <span class="text-gray-400">-</span>
                @endif
                @if ($undangan->meeting_id || $undangan->passcode)
                    <div class="text-xs text-gray-500 mt-1">
                        Meeting ID: {{ $undangan->meeting_id ?? '-' }} | Passcode: {{ $undangan->passcode ?? '-' }}
                    </div>
                @endif
            </div>
        </div>

        <!-- DAFTAR PESERTA -->
        <div class="space-y-2">
            <!-- Kotak Besar Pembungkus Daftar Peserta -->
            <div class="bg-white border border-gray-300 rounded-2xl p-5 shadow-sm space-y-4 relative">

                <!-- Baris Atas Kotak: Teks Peserta & Tombol Kirim Pengingat sejajar -->
                <div class="flex justify-between items-center pb-2">
                    <span class="text-xs font-semibold text-gray-700">Peserta ({{ $undangan->pesertas->count() }})</span>
                    <form action="{{ route('undangan.reminder-kehadiran', $undangan) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" @disabled($undangan->sudahLewat()) class="disabled:opacity-50 disabled:cursor-not-allowed bg-[#ffcc00] hover:bg-[#e6b800] text-gray-900 text-xs font-bold px-3.5 py-1.5 rounded-lg shadow-sm transition">
                            Kirim Pengingat
                        </button>
                    </form>
                </div>

                @forelse ($undangan->pesertas as $peserta)
                    <div class="border-t border-gray-200 py-3 space-y-2">
                        <div class="flex justify-between items-center gap-3">
                            <span class="font-semibold text-sm text-gray-800">{{ $peserta->user?->name ?? 'Pegawai' }} <span class="text-xs font-normal text-gray-500">({{ $peserta->user?->jabatan_lengkap ?? $peserta->user?->role?->label() }})</span></span>
                            <x-status-badge :status="$peserta->statusTampilan()" />
                        </div>
                        @if ($peserta->alasan_tidak_hadir)
                            <p class="text-xs text-red-700">Alasan: {{ $peserta->alasan_tidak_hadir }}</p>
                        @endif
                    </div>
                @empty
                    <div class="text-center py-4 text-xs text-gray-500">Belum ada peserta yang ditugaskan.</div>
                @endforelse

            </div>
        </div>

        <!-- TOMBOL AKSI BAWAH (Edit) -->
        <div class="flex justify-end items-center pt-4 border-t">
            <a href="{{ route('undangan.edit', $undangan) }}" class="bg-[#ffcc00] hover:bg-[#e6b800] text-gray-900 font-semibold text-sm px-8 py-2.5 rounded-xl shadow transition inline-block">
                Edit
            </a>
        </div>

    </div>
</div>
@endsection
