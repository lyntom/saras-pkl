@extends('layouts.admin')

@section('title', 'SARAS - Log Notifikasi WhatsApp')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- KOTAK UTAMA LOG WHATSAPP -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden p-6 sm:p-8 space-y-6">
        
        <!-- HEADER ATAS: Tombol Kembali di Kiri, Judul di Tengah, Penyeimbang di Kanan -->
        <div class="flex justify-between items-center border-b pb-4">
            <!-- Tombol Kembali -->
            <a href="{{ url('/admin/dashboard') }}" class="text-gray-600 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>

            <!-- Judul Halaman -->
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Log Notifikasi WhatsApp</h2>

            <!-- Spacer kosong untuk menyeimbangkan posisi judul di tengah -->
            <div class="w-16"></div>
        </div>

        <!-- TABEL LOG WHATSAPP -->
        <div class="overflow-x-auto border border-gray-300 rounded-lg">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-200 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 border-r border-gray-300">Waktu Kirim</th>
                        <th class="py-3 px-4 border-r border-gray-300">Jenis</th>
                        <th class="py-3 px-4 border-r border-gray-300">Penerima</th>
                        <th class="py-3 px-4 border-r border-gray-300">Nomor Tujuan</th>
                        <th class="py-3 px-4 border-r border-gray-300">Status</th>
                        <th class="py-3 px-4">Isi Pesan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 text-sm text-gray-800">
                    
                    <!-- Baris 1: Berhasil (Putih) -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">dd/mm/yyyy xx:xx</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-gray-300 bg-gray-50 text-gray-700 text-xs font-medium px-3 py-1 rounded-lg inline-block shadow-sm">Disposisi Baru</span>
                        </td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">XXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">08XXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Berhasil</span>
                        </td>
                        <td class="py-3 px-4 align-middle">
                            <div class="space-y-1.5 py-1">
                                <div class="h-2 bg-gray-300 rounded w-full"></div>
                                <div class="h-2 bg-gray-300 rounded w-4/5"></div>
                                <div class="h-2 bg-gray-300 rounded w-5/6"></div>
                            </div>
                        </td>
                    </tr>

                    <!-- Baris 2: Berhasil (Abu-abu) -->
                    <tr class="bg-gray-100 hover:bg-gray-50">
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">dd/mm/yyyy xx:xx</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-gray-300 bg-gray-50 text-gray-700 text-xs font-medium px-3 py-1 rounded-lg inline-block shadow-sm">Reminder Kehadiran</span>
                        </td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">XXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">08XXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Berhasil</span>
                        </td>
                        <td class="py-3 px-4 align-middle">
                            <div class="space-y-1.5 py-1">
                                <div class="h-2 bg-gray-300 rounded w-full"></div>
                                <div class="h-2 bg-gray-300 rounded w-4/5"></div>
                                <div class="h-2 bg-gray-300 rounded w-5/6"></div>
                            </div>
                        </td>
                    </tr>

                    <!-- Baris 3: Gagal (Putih) -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">dd/mm/yyyy xx:xx</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-gray-300 bg-gray-50 text-gray-700 text-xs font-medium px-3 py-1 rounded-lg inline-block shadow-sm">Reminder Kehadiran</span>
                        </td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">XXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">08XXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-rose-400 text-rose-600 bg-rose-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Gagal</span>
                        </td>
                        <td class="py-3 px-4 align-middle text-xs text-rose-500 font-medium">
                            Pesan Gagal Terkirim
                        </td>
                    </tr>

                    <!-- Baris 4: Berhasil (Abu-abu) -->
                    <tr class="bg-gray-100 hover:bg-gray-50">
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">dd/mm/yyyy xx:xx</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-gray-300 bg-gray-50 text-gray-700 text-xs font-medium px-3 py-1 rounded-lg inline-block shadow-sm">Disposisi Baru</span>
                        </td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">XXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">08XXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Berhasil</span>
                        </td>
                        <td class="py-3 px-4 align-middle">
                            <div class="space-y-1.5 py-1">
                                <div class="h-2 bg-gray-300 rounded w-full"></div>
                                <div class="h-2 bg-gray-300 rounded w-4/5"></div>
                                <div class="h-2 bg-gray-300 rounded w-5/6"></div>
                            </div>
                        </td>
                    </tr>

                    <!-- Baris 5: Berhasil (Putih) -->
                    <tr class="bg-white hover:bg-gray-50">
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">dd/mm/yyyy xx:xx</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-gray-300 bg-gray-50 text-gray-700 text-xs font-medium px-3 py-1 rounded-lg inline-block shadow-sm">Disposisi Baru</span>
                        </td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">XXXXXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle text-xs">08XXXXXXXXXX</td>
                        <td class="py-3 px-4 border-r border-gray-300 align-middle">
                            <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Berhasil</span>
                        </td>
                        <td class="py-3 px-4 align-middle">
                            <div class="space-y-1.5 py-1">
                                <div class="h-2 bg-gray-300 rounded w-full"></div>
                                <div class="h-2 bg-gray-300 rounded w-4/5"></div>
                                <div class="h-2 bg-gray-300 rounded w-5/6"></div>
                            </div>
                        </td>
                    </tr>

                </tbody>
            </table>
        </div>

        <!-- FOOTER PAGINATION -->
        <div class="flex flex-col sm:flex-row justify-between items-center mt-4 pt-2">
            <div class="text-sm text-gray-600 mb-3 sm:mb-0">
                Showing 1 to 5 of X entries
            </div>

            <!-- Wrapper Kotak Pagination Menyatu -->
            <div class="inline-flex items-center rounded-xl border border-gray-300 bg-white shadow-sm overflow-hidden text-sm">
                <span class="px-4 py-2 text-gray-400 bg-white border-r border-gray-300 cursor-not-allowed">Previous</span>
                <span class="px-4 py-2 font-bold text-white bg-blue-600 border-r border-gray-300">1</span>
                <a href="#" class="px-4 py-2 font-medium text-blue-600 bg-white border-r border-gray-300 hover:bg-gray-50 transition">2</a>
                <a href="#" class="px-4 py-2 font-medium text-blue-600 bg-white hover:bg-gray-50 transition">Next</a>
            </div>
        </div>

    </div>

</div>
@endsection