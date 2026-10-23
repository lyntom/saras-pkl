@extends('layouts.plt-kadis')

@section('title', 'SARAS - Daftar Undangan Plt. Kadis')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="flex justify-between items-center pb-2">
        <a href="{{ url()->previous() }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
            <span>&larr; Kembali</span>
        </a>
        <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Daftar Undangan</h2>
        <div class="w-16"></div>
    </div>

    <form action="{{ url('/plt-kadis/undangan') }}" method="GET" class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-3">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Cari Acara</label>
                <input type="text" name="cari" value="{{ request('cari') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Kehadiran</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <option value="">Semua Status</option>
                    <option value="Menunggu_Konfirmasi" {{ request('status') == 'Menunggu_Konfirmasi' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                    <option value="hadir" {{ request('status') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                    <option value="tidak_hadir" {{ request('status') == 'tidak_hadir' ? 'selected' : '' }}>Tidak Hadir</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
            </div>

            <div class="lg:col-span-2 flex items-end gap-2 pt-5">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition w-full text-center">Terapkan</button>
                <a href="{{ url('/plt-kadis/undangan') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition w-full text-center">Reset</a>
            </div>
        </div>
    </form>

    <div class="space-y-6">
        
        <!-- KARTU UNDANGAN PERTAMA -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-6" x-data="{ jenisAgenda: 'Hybrid', statusHasil: 'tidak_hadir' }">
            <div class="space-y-3">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXXXXXXXXXX</h3>
                    <p class="text-xs text-gray-500">Dari: [Asal Instansi]</p>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 pt-1 max-w-2xl">
                    <div class="space-y-1 text-sm">
                        <div><span class="text-gray-500 font-medium">Tanggal:</span> <span class="text-gray-800">dd/mm/yyyy</span></div>
                        <div><span class="text-gray-500 font-medium">Tempat:</span> <span class="text-gray-800">XXXXXXXXXXXXXXXXX</span></div>
                    </div>

                    <div class="space-y-1 text-sm">
                        <div><span class="text-gray-500 font-medium">Waktu Mulai:</span> <span class="text-gray-800">xx:xx WITA / GMT+8</span></div>
                        <div><span class="text-gray-500 font-medium">Jenis Undangan:</span> <span class="text-blue-600 font-medium" x-text="jenisAgenda">Hybrid</span></div>
                    </div>
                </div>

                <div class="pt-2 text-xs text-gray-600 bg-gray-50 p-3 rounded-xl border border-gray-200 space-y-0.5 max-w-2xl" x-show="jenisAgenda.toLowerCase() === 'online' || jenisAgenda.toLowerCase() === 'hybrid'" x-transition>
                    <div class="font-bold text-gray-800">Info Meeting</div>
                    <div>Platform: Zoom Meeting</div>
                    <div>Link: https://zoom.com</div>
                    <div>ID: xxxxxxxxxx | Passcode: xxxxxxxxxx</div>
                </div>
            </div>

            <hr class="border-gray-200">

            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-sm font-bold text-gray-800">Konfirmasi Kehadiran Anda:</span>
                    <span class="border font-semibold px-3.5 py-1 rounded-full text-xs"
                          :class="statusHasil === 'hadir' ? 'border-emerald-400 text-emerald-600 bg-emerald-50' : 'border-rose-400 text-rose-600 bg-rose-50'"
                          x-text="statusHasil === 'hadir' ? 'Hadir' : 'Tidak Hadir'">
                    </span>
                </div>

                <div class="flex items-center space-x-2">
                    <button type="button" @click="statusHasil = 'hadir'" :class="statusHasil === 'hadir' ? 'border-gray-400 bg-gray-100 text-gray-900 font-bold' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="border text-xs px-5 py-2 rounded-xl shadow-sm transition">Hadir</button>
                    <button type="button" @click="statusHasil = 'tidak_hadir'" :class="statusHasil === 'tidak_hadir' ? 'border-gray-400 bg-gray-100 text-gray-900 font-bold' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="border text-xs px-5 py-2 rounded-xl shadow-sm transition">Tidak Hadir</button>
                </div>

                <!-- Input Alasan (Muncul kalau Tidak Hadir) -->
                <div class="space-y-1.5" x-show="statusHasil === 'tidak_hadir'" x-transition>
                    <label class="block text-xs font-bold text-gray-700">Alasan <span class="text-gray-400 font-normal italic">Wajib diisi bila tidak menghadiri</span></label>
                    <textarea rows="3" name="alasan" placeholder="Masukkan alasan ketidakhadiran..." class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm"></textarea>
                </div>

                <!-- TOMBOL AKSI RATA KANAN & BERDAMPINGAN -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <!-- Tombol Isi Laporan (Aktif jika Hadir) -->
                    <a href="{{ url('/plt-kadis/laporan/buat') }}" 
                       :class="statusHasil === 'hadir' ? 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer shadow' : 'bg-gray-200 text-gray-400 cursor-not-allowed pointer-events-none'"
                       class="font-bold text-sm px-6 py-2.5 rounded-xl transition inline-block text-center">
                        Isi Laporan
                    </a>

                    <!-- Tombol Teruskan (Aktif jika Tidak Hadir) -->
                    <a href="{{ url('/plt-kadis/undangan/teruskan') }}" 
                       :class="statusHasil === 'tidak_hadir' ? 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer shadow' : 'bg-gray-200 text-gray-400 cursor-not-allowed pointer-events-none'"
                       class="font-bold text-sm px-6 py-2.5 rounded-xl transition inline-block text-center">
                        Teruskan ke Sekretaris
                    </a>
                </div>
            </div>
        </div>

        <!-- KARTU UNDANGAN KEDUA -->
        <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-6" x-data="{ jenisAgenda: 'Offline', statusHasil: 'hadir' }">
            <div class="space-y-3">
                <div>
                    <h3 class="font-bold text-gray-900 text-lg">XXXXXXXXXXXXXXXXXXXXX</h3>
                    <p class="text-xs text-gray-500">Dari: [Asal Instansi]</p>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 pt-1 max-w-2xl">
                    <div class="space-y-1 text-sm">
                        <div><span class="text-gray-500 font-medium">Tanggal:</span> <span class="text-gray-800">dd/mm/yyyy</span></div>
                        <div><span class="text-gray-500 font-medium">Tempat:</span> <span class="text-gray-800">XXXXXXXXXXXXXXXXX</span></div>
                    </div>

                    <div class="space-y-1 text-sm">
                        <div><span class="text-gray-500 font-medium">Waktu Mulai:</span> <span class="text-gray-800">xx:xx WITA / GMT+8</span></div>
                        <div><span class="text-gray-500 font-medium">Jenis Undangan:</span> <span class="text-blue-600 font-medium" x-text="jenisAgenda">Offline</span></div>
                    </div>
                </div>
            </div>

            <hr class="border-gray-200">

            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-sm font-bold text-gray-800">Konfirmasi Kehadiran Anda:</span>
                    <span class="border font-semibold px-3.5 py-1 rounded-full text-xs"
                          :class="statusHasil === 'hadir' ? 'border-emerald-400 text-emerald-600 bg-emerald-50' : 'border-rose-400 text-rose-600 bg-rose-50'"
                          x-text="statusHasil === 'hadir' ? 'Hadir' : 'Tidak Hadir'">
                    </span>
                </div>

                <div class="flex items-center space-x-2">
                    <button type="button" @click="statusHasil = 'hadir'" :class="statusHasil === 'hadir' ? 'border-gray-400 bg-gray-100 text-gray-900 font-bold' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="border text-xs px-5 py-2 rounded-xl shadow-sm transition">Hadir</button>
                    <button type="button" @click="statusHasil = 'tidak_hadir'" :class="statusHasil === 'tidak_hadir' ? 'border-gray-400 bg-gray-100 text-gray-900 font-bold' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'" class="border text-xs px-5 py-2 rounded-xl shadow-sm transition">Tidak Hadir</button>
                </div>

                <!-- Input Alasan (Muncul kalau Tidak Hadir) -->
                <div class="space-y-1.5" x-show="statusHasil === 'tidak_hadir'" x-transition>
                    <label class="block text-xs font-bold text-gray-700">Alasan <span class="text-gray-400 font-normal italic">Wajib diisi bila tidak menghadiri</span></label>
                    <textarea rows="3" name="alasan" placeholder="Masukkan alasan ketidakhadiran..." class="w-full border border-gray-300 rounded-xl p-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white shadow-sm"></textarea>
                </div>

                <!-- TOMBOL AKSI RATA KANAN & BERDAMPINGAN -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <!-- Tombol Isi Laporan (Aktif jika Hadir) -->
                    <a href="{{ url('/plt-kadis/laporan/buat') }}" 
                       :class="statusHasil === 'hadir' ? 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer shadow' : 'bg-gray-200 text-gray-400 cursor-not-allowed pointer-events-none'"
                       class="font-bold text-sm px-6 py-2.5 rounded-xl transition inline-block text-center">
                        Isi Laporan
                    </a>

                    <!-- Tombol Teruskan (Aktif jika Tidak Hadir) -->
                    <a href="{{ url('/plt-kadis/undangan/teruskan') }}" 
                       :class="statusHasil === 'tidak_hadir' ? 'bg-blue-600 hover:bg-blue-700 text-white cursor-pointer shadow' : 'bg-gray-200 text-gray-400 cursor-not-allowed pointer-events-none'"
                       class="font-bold text-sm px-6 py-2.5 rounded-xl transition inline-block text-center">
                        Teruskan ke Sekretaris
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection