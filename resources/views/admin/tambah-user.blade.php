@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Tambah User')

@section('content')
@include('pengguna._form-script')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6" x-data="formPengguna({{ Illuminate\Support\Js::from($formPenggunaData) }})">

    <!-- KARTU UTAMA TAMBAH DATA PENGGUNA -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">

        <!-- Header Atas: Tombol Kembali & Judul di Tengah -->
        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
            <a href="{{ route('pengguna.index') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-12">Tambah Data Pengguna</h2>
        </div>

        <x-form-errors />

        <!-- FORM TAMBAH PENGGUNA -->
        <form action="{{ route('pengguna.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">

                <!-- Nama Lengkap -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', old('nama')) }}" required placeholder="Masukkan nama lengkap" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Username -->
                <div class="space-y-2">
                    <label for="username" class="block text-xs font-bold text-gray-800 uppercase">Username <span class="text-red-500">*</span></label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required minlength="3" maxlength="30" pattern="[a-z0-9._\-]{3,30}" autocapitalize="none" autocomplete="username" oninput="this.value = this.value.toLowerCase()" placeholder="Username untuk login" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="text-xs text-gray-500">3–30 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung.</p>
                </div>

                <!-- Email -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required placeholder="Masukkan email aktif" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Password -->
                <div class="space-y-2">
                    <x-password-input name="password" label="Password" required placeholder="Minimal 8 karakter" class="px-4 py-3" />
                </div>

                <!-- Konfirmasi Password -->
                <div class="space-y-2">
                    <x-password-input name="password_confirmation" label="Konfirmasi Password" required placeholder="Ulangi password" autocomplete="new-password" class="px-4 py-3" />
                </div>

                <!-- Role -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Role</label>
                    <select id="role" name="role" x-model="role" @change="ubahRole()" required class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" disabled {{ old('role') ? '' : 'selected' }} hidden>Pilih Role</option>
                        @foreach (($roles ?? $roleOptions ?? \App\Enums\Role::cases()) as $r)
                            <option value="{{ $r->value }}" {{ old('role') === $r->value ? 'selected' : '' }}>{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Jabatan -->
                <div class="space-y-2" x-show="mendukungStatus" x-cloak>
                    <label for="status_jabatan" class="block text-xs font-bold text-gray-800 uppercase">Status Jabatan</label>
                    <select id="status_jabatan" name="status_jabatan" x-model="statusJabatan" :disabled="!mendukungStatus" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="definitif">Definitif</option>
                        <option value="plt">Plt.</option>
                        <option value="plh">Plh.</option>
                    </select>
                </div>

                <!-- Jabatan Lengkap -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                        Jabatan Lengkap <span class="font-normal text-gray-400 normal-case">(Preview otomatis)</span>
                    </label>
                    <input id="jabatan_lengkap" type="text" readonly :value="jabatanPreview" placeholder="Pilih role dan penempatan" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- NIP -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">
                        NIP <span class="font-normal text-gray-400 normal-case">(Kosongkan Bila Non-NIP)</span>
                    </label>
                    <input type="text" name="nip" value="{{ old('nip') }}" placeholder="Nomor Induk Pegawai" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Nomor WhatsApp Aktif -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Nomor WhatsApp Aktif</label>
                    <input type="text" name="no_whatsapp" value="{{ old('no_whatsapp', old('whatsapp')) }}" placeholder="08xxxxxxxxxx" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                @php
                    $sekretariatId = $bidangs->firstWhere('nama_bidang', 'Sekretariat')?->id;
                @endphp

                <!-- Bidang -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Bidang</label>
                    <select id="bidang_id" name="bidang_id" x-model="bidangId" @change="ubahBidang()" :required="wajibBidang" :disabled="role === 'sekretaris'" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Bidang</option>
                        @foreach ($bidangs as $b)
                            <option :disabled="role === 'kepala_bidang' && {{ $b->id }} === sekretariatId" value="{{ $b->id }}" {{ old('bidang_id') == $b->id ? 'selected' : '' }}>{{ $b->nama_bidang }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sub Bagian -->
                <div class="space-y-2" x-show="tampilSubBagian" x-cloak x-transition>
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Sub Bagian</label>
                    <select id="sub_bagian_id" name="sub_bagian_id" x-model="subBagianId" @change="ubahSubBagian()" :required="role === 'kepala_sub_bagian'" :disabled="!tampilSubBagian" class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Pilih Sub Bagian</option>
                        @foreach ($subBagians as $sb)
                            <option x-show="!bidangId || bidangId == '{{ $sb->bidang_id }}'" :disabled="bidangId && bidangId != '{{ $sb->bidang_id }}'" value="{{ $sb->id }}" {{ old('sub_bagian_id') == $sb->id ? 'selected' : '' }}>{{ $sb->nama_sub_bagian }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Akun -->
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Status Akun</label>
                    <select name="status" required class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach ($statusOptions as $s)
                            <option value="{{ $s->value }}" {{ old('status', 'aktif') === $s->value ? 'selected' : '' }}>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>

            </div>

            <!-- TOMBOL SIMPAN DI POJOK KANAN BAWAH -->
            <div class="flex justify-end pt-6">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm px-10 py-3 rounded-xl shadow transition">
                    Simpan Pengguna
                </button>
            </div>

        </form>

    </div>

</div>
@endsection
