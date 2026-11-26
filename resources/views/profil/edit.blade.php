@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@php
    $user = $user ?? $pengguna ?? auth()->user();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Profil Pengguna')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6" x-data="{ changed: false }">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6 relative">

        <!-- TOMBOL KEMBALI & JUDUL HALAMAN -->
        <div class="flex items-center space-x-2 border-b pb-4">
            <x-back-link :href="url('/'.auth()->user()->viewPrefix().'/dashboard')" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </x-back-link>
            <div class="flex-grow text-center">
                <h2 class="font-bold text-gray-900 text-xl sm:text-2xl">PROFIL PENGGUNA</h2>
            </div>
            <div class="w-16"></div>
        </div>


        <x-form-errors />

        <!-- KONTEN UTAMA: 2 KOLOM (KIRI & KANAN) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- KOLOM KIRI: Foto Profil & Kotak Ubah Password -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Bagian Foto Profil -->
                @include('profil._foto_card', ['user' => $user])

                <!-- Bagian Ubah Password (Dalam Kotak Terpisah) -->
                @include('profil._password_form')
            </div>

            <!-- KOLOM KANAN: Data Informasi Pengguna -->
            <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="lg:col-span-7 space-y-5 bg-white p-2" @input="changed = true">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required placeholder="Masukkan nama lengkap" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Username (untuk login)</label>
                    <input type="text" value="{{ $user->username }}" readonly disabled class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-500 bg-gray-50 cursor-not-allowed">
                    <p class="text-[11px] text-gray-400 mt-1">Dapat digunakan sebagai alternatif email saat login.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Email Pengguna</label>
                    <input type="email" value="{{ $user->email ?? '' }}" readonly disabled class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-500 bg-gray-50 cursor-not-allowed">
                    <p class="text-[11px] text-gray-400 mt-1">Perubahan email dilakukan oleh Arsiparis.</p>
                </div>

                <div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-800 uppercase mb-1">
                            Nomor Induk Pegawai (NIP) <span class="font-normal text-gray-400 normal-case">(Kosongkan Bila Non-NIP)</span>
                        </label>
                        <input type="text" name="nip" value="{{ old('nip', $user->nip ?? '') }}" placeholder="Contoh: 198001012010011001" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-800 uppercase mb-1">No. WhatsApp Aktif</label>
                    <div class="flex border border-gray-300 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-blue-500 bg-white">
                        <span class="bg-gray-100 px-3 py-2.5 text-sm text-gray-600 border-r border-gray-300 font-medium">🇮🇩</span>
                        <input type="text" name="no_whatsapp" value="{{ old('no_whatsapp', $user->no_whatsapp ?? '') }}" placeholder="Contoh: 081234567890" class="w-full px-3 py-2.5 text-sm text-gray-800 focus:outline-none bg-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-800 uppercase mb-1">Bidang / Jabatan Penempatan</label>
                    <input type="text" value="{{ $user->jabatan_lengkap ?? ($user->bidang?->nama_bidang ?? ($user->role ? $user->role->label() : '-')) }}" readonly disabled class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-700 bg-gray-50 cursor-not-allowed">
                </div>

                <!-- TOMBOL SIMPAN UTAMA DI KANAN BAWAH -->
                <div class="flex flex-col items-end pt-6 border-t mt-4 space-y-1">
                    <button type="submit" x-show="changed" style="display: none;" class="bg-[#0085ff] hover:bg-blue-600 text-white font-bold text-base px-8 py-2.5 rounded-xl shadow-md transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>

        </div>

    </div>
</div>
@endsection
