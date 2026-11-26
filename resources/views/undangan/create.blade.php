@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Tambah Agenda/Undangan')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <!-- CONTAINER UTAMA -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6 relative" x-data="{ jenisAgenda: '{{ old('jenis_pelaksanaan', 'offline') }}' }">

        <!-- HEADER ATAS: Tombol Kembali & Judul -->
        <div class="flex justify-between items-center border-b pb-4">
            <!-- Tombol Kembali -->
            <a href="{{ route('surat-masuk.show', $suratMasuk) }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali ke Surat</span>
            </a>

            <!-- Judul Halaman -->
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Tambah Agenda/Undangan</h2>

            <div class="w-16"></div>
        </div>

        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700 border border-red-200">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- FORM UTAMA -->
        <form action="{{ route('undangan.lengkapi.store', $suratMasuk) }}" method="POST" class="space-y-6">
            @csrf

            <!-- GRID 2 KOLOM (Nama Agenda & Jenis Agenda) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Nama Agenda / Acara -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Agenda / Acara <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_acara" value="{{ old('nama_acara', $suratMasuk->perihal) }}" placeholder="Masukkan nama agenda" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    @error('nama_acara') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Jenis Agenda -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Agenda <span class="text-red-500">*</span></label>
                    <select x-model="jenisAgenda" name="jenis_pelaksanaan" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        @foreach ($jenisOptions as $jenis)
                            <option value="{{ $jenis->value }}" @selected(old('jenis_pelaksanaan', 'offline') === $jenis->value)>
                                {{ $jenis->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('jenis_pelaksanaan') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Tanggal Pelaksanaan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Pelaksanaan <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_pelaksanaan" value="{{ old('tanggal_pelaksanaan') }}" min="{{ \App\Support\BatasTanggalUndangan::hariIni() }}" max="{{ \App\Support\BatasTanggalUndangan::maksimal() }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer" required>
                    <p class="text-gray-500 text-xs mt-1">Mulai hari ini sampai {{ config('saras.tanggal_undangan.toleransi_bulan', 6) }} bulan ke depan (WITA).</p>
                    @error('tanggal_pelaksanaan') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Waktu Mulai -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Waktu Mulai (WITA) <span class="text-red-500">*</span></label>
                    <input type="time" name="waktu_mulai" value="{{ old('waktu_mulai') }}" min="00:00" max="23:59" step="60" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer" required>
                    <p class="text-gray-500 text-xs mt-1">Format 24 jam (00:00–23:59). Jam yang sudah lewat hari ini tetap boleh.</p>
                    @error('waktu_mulai') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Tempat Pelaksanaan -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tempat Pelaksanaan <span class="text-red-500">*</span></label>
                    <input type="text" name="tempat_acara" value="{{ old('tempat_acara') }}" placeholder="Masukkan tempat pelaksanaan" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    @error('tempat_acara') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

            </div>

            <!-- DETAIL DARING -->
            <div class="space-y-1" x-show="jenisAgenda === 'online' || jenisAgenda === 'hybrid'" x-transition>
                <div class="flex items-center space-x-2 mb-1">
                    <label class="text-xs font-semibold text-gray-700">Detail Daring <span class="font-normal text-gray-400">(Wajib bila online/hybrid)</span></label>
                </div>

                <div class="border border-gray-300 rounded-2xl p-5 bg-white space-y-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Nama Platform -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Platform</label>
                            <input type="text" name="nama_platform" value="{{ old('nama_platform') }}" placeholder="Contoh: Zoom / Google Meet" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @error('nama_platform') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <!-- Link Pertemuan -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Link Pertemuan</label>
                            <input type="url" name="link_acara" value="{{ old('link_acara') }}" placeholder="https://" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @error('link_acara') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <!-- Meeting ID -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Meeting ID</label>
                            <input type="text" name="meeting_id" value="{{ old('meeting_id') }}" placeholder="" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <!-- Passcode -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Passcode</label>
                            <input type="text" name="passcode" value="{{ old('passcode') }}" placeholder="" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
            </div>

            @include('undangan._teruskan-ke')

            <!-- TOMBOL AKSI BAWAH (Simpan) -->
            <div class="flex justify-end items-center pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm px-8 py-2.5 rounded-xl shadow transition">
                    Simpan
                </button>
            </div>

        </form>

    </div>
</div>
@endsection
