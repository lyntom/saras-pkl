@extends('layouts.plt-kadis')

@section('title', 'SARAS - Dashboard Plt. Kadis')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-8">

    <!-- KOTAK UTAMA STATISTIK (Total Disposisi) -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 space-y-6 text-center">
        <div>
            <h3 class="text-gray-800 font-semibold text-lg">Total Disposisi</h3>
            <div class="text-4xl font-bold text-gray-900 mt-1">{{ $statistik['total'] ?? 0 }}</div>
        </div>

        <!-- 3 Kotak Kartu (Hari Ini, Bulan Ini, Tahun Ini) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-4xl mx-auto">

            <!-- Hari Ini -->
            <div class="bg-white border border-gray-300 rounded-xl overflow-hidden shadow-sm">
                <div class="bg-blue-600 h-2 w-full"></div>
                <div class="p-4">
                    <span class="text-xs font-semibold text-gray-600">Hari Ini</span>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ $statistik['hari_ini'] ?? 0 }}</div>
                </div>
            </div>

            <!-- Bulan Ini -->
            <div class="bg-white border border-gray-300 rounded-xl overflow-hidden shadow-sm">
                <div class="bg-blue-600 h-2 w-full"></div>
                <div class="p-4">
                    <span class="text-xs font-semibold text-gray-600">Bulan Ini</span>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ $statistik['bulan_ini'] ?? 0 }}</div>
                </div>
            </div>

            <!-- Tahun Ini -->
            <div class="bg-white border border-gray-300 rounded-xl overflow-hidden shadow-sm">
                <div class="bg-blue-600 h-2 w-full"></div>
                <div class="p-4">
                    <span class="text-xs font-semibold text-gray-600">Tahun Ini</span>
                    <div class="text-2xl font-bold text-gray-900 mt-1">{{ $statistik['tahun_ini'] ?? 0 }}</div>
                </div>
            </div>

        </div>
    </div>

    <!-- BAGIAN: Disposisi Baru, Butuh Tindakan Segera -->
    <div class="space-y-4">
        <div class="flex justify-between items-center px-1">
            <h2 class="font-bold text-gray-900 text-lg">Disposisi Baru, Butuh Tindakan Segera</h2>
            <a href="{{ url('/plt-kadis/disposisi') }}" class="text-xs text-amber-600 hover:text-amber-700 font-bold transition">Lihat Semua</a>
        </div>

        <div class="space-y-3">
            @forelse ($perluDisposisiAwal ?? [] as $sm)
            <div class="bg-red-100 border border-red-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                <div class="space-y-1">
                    <h4 class="font-bold text-gray-900 text-base">{{ $sm->perihal }}</h4>
                    <p class="text-xs text-gray-600">[{{ $sm->asal_instansi }}] - [{{ $sm->nomor_surat_asal }}] - {{ $sm->created_at?->timezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
                </div>
                <a href="{{ url('/plt-kadis/disposisi/buat/' . $sm->id) }}" class="bg-amber-100 border border-amber-400 hover:bg-amber-200 text-amber-900 text-xs font-bold px-6 py-2 rounded-lg shadow-sm transition self-end sm:self-center inline-block">
                    Buat
                </a>
            </div>
            @empty
            <div class="bg-white border border-gray-200 rounded-xl p-4 text-center text-xs text-gray-500">
                Tidak ada surat yang membutuhkan disposisi baru saat ini.
            </div>
            @endforelse
        </div>
    </div>

    @include('disposisi._tugas-saya', ['tugas' => $tugasTerbaru ?? collect(), 'judul' => 'Tugas Saya'])

    <!-- BAGIAN: Laporan Hasil Disposisi (SELESAI) -->
    <div class="space-y-4 pt-2">
        <h2 class="font-bold text-gray-900 text-lg px-1">Laporan Hasil Disposisi (SELESAI)</h2>

        <div class="space-y-3">
            @forelse ($laporanSelesai ?? [] as $disp)
            <div class="bg-gray-50 border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
                <div class="space-y-1">
                    <h4 class="font-bold text-gray-900 text-base">{{ $disp->suratMasuk?->perihal ?? 'Laporan Selesai' }}</h4>
                    <p class="text-xs text-gray-600">Laporan dikirim oleh: {{ $disp->laporan?->dilaporkanOleh?->name ?? 'Pegawai' }} - Pada {{ $disp->laporan?->created_at?->format('d/m/Y H:i') }}</p>
                </div>
                <a href="{{ url('/plt-kadis/disposisi/detail/' . $disp->surat_masuk_id) }}" class="bg-white border border-gray-300 hover:bg-gray-100 text-gray-800 text-xs font-semibold px-4 py-1.5 rounded-lg shadow-sm transition self-end sm:self-center inline-block">
                    Baca Laporan (Pohon)
                </a>
            </div>
            @empty
            <div class="bg-white border border-gray-200 rounded-xl p-4 text-center text-xs text-gray-500">
                Belum ada laporan disposisi yang selesai.
            </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
