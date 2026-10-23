@extends('layouts.admin')

@section('title', 'SARAS - ADMIN - Disposisi Surat')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- CONTAINER UTAMA -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">
        
        <!-- HEADER ATAS: Tombol Kembali & Judul -->
        <div class="flex justify-between items-center border-b border-gray-200 pb-4">
            <a href="{{ url('/admin/surat-masuk/detail/1') }}" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
                <span>&larr; Kembali</span>
            </a>
            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow pr-12">Disposisi Surat</h2>
        </div>

        <!-- INFO UTAMA SURAT (KOTAK ATAS) -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
            <h3 class="font-bold text-gray-900 text-lg">[Judul Disposisi]</h3>
            <div class="flex flex-wrap justify-between items-center text-xs sm:text-sm text-gray-600 gap-2 border-t border-gray-100 pt-3">
                <div>Nomor: <span class="font-medium text-gray-800">XX/XXXXXX/XX/XXXX</span> &nbsp;&nbsp;|&nbsp;&nbsp; Asal: <span class="font-medium text-gray-800">XXXXXXXXXX</span></div>
                <div class="flex items-center space-x-2">
                    <span>Status:</span>
                    <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold px-3 py-1 rounded-full text-xs">Proses</span>
                    <span class="border border-rose-400 text-rose-600 bg-rose-50 font-semibold px-3 py-1 rounded-full text-xs">Sangat Segera</span>
                </div>
            </div>
        </div>

        <!-- POHON DISPOSISI / ALUR -->
        <div class="space-y-8 relative">

            <!-- LEVEL 1: KEPALA DINAS -->
            <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex justify-between items-start">
                    <div>
                        <div class="font-bold text-gray-900 text-base">Kepala Dinas <span class="text-gray-500 font-normal text-sm">(Kepala Dinas)</span></div>
                        <div class="text-xs text-gray-500 mt-0.5">&rarr; diteruskan ke <span class="font-semibold text-gray-700">Sekretaris Dinas</span> <span class="text-gray-400">(Sekretaris)</span></div>
                    </div>
                    <div class="text-xs text-gray-400">XX September XXXX 08:00</div>
                </div>

                <div class="w-full bg-gray-100 border border-gray-200 rounded-xl h-24"></div>

                <div class="flex flex-wrap gap-2 pt-1">
                    <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Tindak Lanjuti</span>
                    <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Pelajari & Siapkan Bahan</span>
                    <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Hadiri/Wakili</span>
                </div>

                <div class="pt-2 border-t border-gray-100 flex flex-wrap items-center gap-3">
                    <button class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5 bg-white">
                        <span>🖨️ Cetak Lembar Disposisi (PDF)</span>
                    </button>
                    <button class="bg-amber-100 border border-amber-300 hover:bg-amber-200 text-amber-900 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5">
                        <span>🔔 Ingatkan Lapor (WA)</span>
                    </button>
                </div>
            </div>

            <!-- LEVEL 2: SEKRETARIS DINAS -->
            <div class="relative ml-6 sm:ml-12">
                <div class="absolute -left-6 sm:-left-12 -top-8 bottom-1/2 w-0.5 bg-gray-300"></div>
                <div class="absolute -left-6 sm:-left-12 top-[calc(50%-32px)] w-6 sm:w-12 h-0.5 bg-gray-300"></div>

                <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="font-bold text-gray-900 text-base">Sekretaris Dinas <span class="text-gray-500 font-normal text-sm">(Sekretaris)</span></div>
                            <div class="text-xs text-gray-500 mt-0.5">&rarr; diteruskan ke <span class="font-semibold text-gray-700">PLH Kepala Sub Bagian</span> <span class="text-gray-400">(Kasubbag)</span></div>
                        </div>
                        <div class="text-xs text-gray-400">XX September XXXX 08:00</div>
                    </div>

                    <div class="w-full bg-gray-100 border border-gray-200 rounded-xl h-24"></div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Tindak Lanjuti</span>
                        <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Pelajari & Siapkan Bahan</span>
                        <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Koordinasikan</span>
                    </div>

                    <div class="pt-2 border-t border-gray-100 flex justify-start">
                        <button class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5 bg-white">
                            <span>🖨️ Cetak Lembar Disposisi (PDF)</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- LEVEL 3: PLH KEPALA SUB BAGIAN -->
            <div class="relative ml-12 sm:ml-24">
                <div class="absolute -left-6 sm:-left-12 -top-8 bottom-1/2 w-0.5 bg-gray-300"></div>
                <div class="absolute -left-6 sm:-left-12 top-[calc(50%-32px)] w-6 sm:w-12 h-0.5 bg-gray-300"></div>

                <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <div class="font-bold text-gray-900 text-base">PLH Kepala Sub Bagian <span class="text-gray-500 font-normal text-sm">(Kasubbag)</span></div>
                            <div class="text-xs text-gray-500 mt-0.5">&rarr; diteruskan ke <span class="font-semibold text-gray-700">Staf</span> <span class="text-gray-400">(Staf)</span></div>
                        </div>
                        <div class="flex flex-col items-end space-y-1">
                            <span class="text-xs text-gray-400">XX September XXXX 08:00</span>
                            <div class="flex items-center space-x-1.5 text-xs">
                                <span class="text-gray-500">Status:</span>
                                <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold px-3 py-1 rounded-full">Selesai</span>
                            </div>
                        </div>
                    </div>

                    <div class="w-full bg-gray-100 border border-gray-200 rounded-xl h-24"></div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Tindak Lanjuti</span>
                        <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Pelajari & Siapkan Bahan</span>
                        <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-full font-medium">Koordinasikan</span>
                    </div>

                    <!-- KOTAK LAPORAN HASIL -->
                    <div class="bg-emerald-50/60 border border-emerald-200 rounded-2xl p-5 space-y-3 mt-4">
                        <div class="font-bold text-emerald-900 text-sm">Laporan Hasil</div>
                        <div class="space-y-2">
                            <div class="h-2.5 bg-emerald-200/60 rounded-full w-full"></div>
                            <div class="h-2.5 bg-emerald-200/60 rounded-full w-5/6"></div>
                        </div>
                        <div class="flex items-center space-x-2 text-xs pt-1">
                            <span class="text-emerald-700 font-medium flex items-center space-x-1">
                                <span>📎</span>
                                <a href="#" class="hover:underline font-semibold">surat-laporan-hasil.pdf</a>
                            </span>
                        </div>
                        <div class="text-[11px] text-gray-500 italic pt-1">Dilaporkan Oleh Staf</div>
                    </div>

                    <!-- TOMBOL CETAK PDF -->
                    <div class="pt-2 border-t border-gray-100 flex justify-start">
                        <button class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5 bg-white">
                            <span>🖨️ Cetak Lembar Disposisi (PDF)</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection