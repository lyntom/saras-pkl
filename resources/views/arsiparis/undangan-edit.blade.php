@extends('layouts.app')

@section('title', 'SARAS - Edit Informasi Agenda')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    <!-- CONTAINER UTAMA (Dibungkus x-data dengan nilai dinamis dari database atau old input) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6 relative" x-data="{ jenisAgenda: '{{ old('jenis_agenda', $agenda->jenis_agenda ?? 'online') }}' }">
        
        <!-- HEADER ATAS: Tombol Kembali & Judul -->
        <div class="flex justify-between items-center border-b pb-4">
            <!-- Tombol Kembali Dinamis -->
            <a href="{{ url()->previous() }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>

            <!-- Judul Halaman -->
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Edit Informasi Agenda</h2>

            <!-- Placeholder kosong agar judul tetap di tengah -->
            <div class="w-16"></div>
        </div>

        <!-- FORM UTAMA -->
        <form action="{{ url('/arsiparis/undangan/update/' . ($agenda->id ?? ($id ?? 1))) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- GRID 2 KOLOM (Nama Agenda & Jenis Agenda) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <!-- Nama Agenda / Acara -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Agenda / Acara</label>
                    <input type="text" name="nama_agenda" value="{{ old('nama_agenda', $agenda->nama_agenda ?? 'XXXXXXXXXXXXXXXXXXXXXX') }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Jenis Agenda (Terikat dengan x-model jenisAgenda) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Agenda</label>
                    <select x-model="jenisAgenda" name="jenis_agenda" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="online" {{ (old('jenis_agenda', $agenda->jenis_agenda ?? '') == 'online') ? 'selected' : '' }}>Online</option>
                        <option value="offline" {{ (old('jenis_agenda', $agenda->jenis_agenda ?? '') == 'offline') ? 'selected' : '' }}>Offline</option>
                        <option value="hybrid" {{ (old('jenis_agenda', $agenda->jenis_agenda ?? '') == 'hybrid') ? 'selected' : '' }}>Hybrid</option>
                    </select>
                </div>

                <!-- Tanggal dan Waktu (Diubah ke datetime-local agar kalender & jam interaktif) -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal dan Waktu</label>
                    <input type="datetime-local" name="tanggal_waktu" value="{{ old('tanggal_waktu', $agenda->tanggal_waktu ?? '') }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                </div>

                <!-- Tempat Pelaksanaan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Tempat Pelaksanaan</label>
                    <input type="text" name="tempat_pelaksanaan" value="{{ old('tempat_pelaksanaan', $agenda->tempat_pelaksanaan ?? 'XXXXXXXXXXXXXXXXX') }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

            </div>

            <!-- DETAIL DARING (Hanya muncul jika jenis agenda adalah 'online' atau 'hybrid') -->
            <div class="space-y-1" x-show="jenisAgenda === 'online' || jenisAgenda === 'hybrid'" x-transition>
                <div class="flex items-center space-x-2 mb-1">
                    <label class="text-xs font-semibold text-gray-700">Detail Daring</label>
                </div>
                
                <!-- Kotak Pembungkus Form Daring -->
                <div class="border border-gray-300 rounded-2xl p-5 bg-white space-y-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Nama Platform -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Platform</label>
                            <input type="text" name="nama_platform" value="{{ old('nama_platform', $agenda->nama_platform ?? 'Zoom') }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <!-- Link Pertemuan -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Link Pertemuan</label>
                            <input type="text" name="link_pertemuan" value="{{ old('link_pertemuan', $agenda->link_pertemuan ?? 'https://XXXXXXXXX.com') }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <!-- Meeting ID -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Meeting ID</label>
                            <input type="text" name="meeting_id" value="{{ old('meeting_id', $agenda->meeting_id ?? '123456') }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <!-- Passcode -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Passcode</label>
                            <input type="text" name="passcode" value="{{ old('passcode', $agenda->passcode ?? 'XXXXXX') }}" class="w-full bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>
            </div>

            <!-- PESERTA (Checkbox 2 Kolom dengan atribut name array) -->
            <div class="space-y-1">
                <label class="block text-xs font-semibold text-gray-700 mb-1">Peserta</label>
                
                <!-- Kotak Pembungkus Checkbox Peserta -->
                <div class="border border-gray-300 rounded-2xl p-5 bg-white shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">
                        
                        <!-- Kolom Kiri -->
                        <div class="space-y-2.5">
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Kepala Dinas</span>
                                <input type="checkbox" name="peserta[]" value="Kepala Dinas" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLH Kepala Dinas</span>
                                <input type="checkbox" name="peserta[]" value="PLH Kepala Dinas" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLT Kepala Dinas</span>
                                <input type="checkbox" name="peserta[]" value="PLT Kepala Dinas" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Sekretaris</span>
                                <input type="checkbox" name="peserta[]" value="Sekretaris" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLH Sekretaris</span>
                                <input type="checkbox" name="peserta[]" value="PLH Sekretaris" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLT Sekretaris</span>
                                <input type="checkbox" name="peserta[]" value="PLT Sekretaris" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Kepala Bidang (Kabid)</span>
                                <input type="checkbox" name="peserta[]" value="Kepala Bidang (Kabid)" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                        </div>

                        <!-- Kolom Kanan -->
                        <div class="space-y-2.5">
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLH Kepala Bidang (Kabid)</span>
                                <input type="checkbox" name="peserta[]" value="PLH Kepala Bidang (Kabid)" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLT Kepala Bidang (Kabid)</span>
                                <input type="checkbox" name="peserta[]" value="PLT Kepala Bidang (Kabid)" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Kepala Sub Bagian (Kasubbag)</span>
                                <input type="checkbox" name="peserta[]" value="Kepala Sub Bagian (Kasubbag)" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLH Kepala Sub Bagian (Kasubbag)</span>
                                <input type="checkbox" name="peserta[]" value="PLH Kepala Sub Bagian (Kasubbag)" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>PLT Kepala Sub Bagian (Kasubbag)</span>
                                <input type="checkbox" name="peserta[]" value="PLT Kepala Sub Bagian (Kasubbag)" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Jabatan Fungsional</span>
                                <input type="checkbox" name="peserta[]" value="Jabatan Fungsional" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                            <label class="flex items-center justify-between text-sm text-gray-800 cursor-pointer">
                                <span>Staff</span>
                                <input type="checkbox" name="peserta[]" value="Staff" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                            </label>
                        </div>

                    </div>
                </div>
            </div>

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