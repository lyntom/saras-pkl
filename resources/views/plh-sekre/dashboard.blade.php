@extends('layouts.plh-sekre')

@section('title', 'SARAS - Dashboard PLH. Sekretaris')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- CARD STATISTIK TOTAL DISPOSISI -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 text-center space-y-4">
        <h3 class="font-bold text-gray-900 text-lg">Total Disposisi</h3>
        <div class="text-4xl sm:text-5xl font-extrabold text-gray-900">{{ $statistik['total'] ?? 0 }}</div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
            <!-- Hari Ini -->
            <div class="border border-gray-300 rounded-xl p-4 relative overflow-hidden bg-white shadow-sm">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-blue-500"></div>
                <span class="text-xs font-bold text-gray-600 uppercase block mb-1">Hari Ini</span>
                <span class="text-2xl font-bold text-gray-900">{{ $statistik['hari_ini'] ?? 0 }}</span>
            </div>
            <!-- Bulan Ini -->
            <div class="border border-gray-300 rounded-xl p-4 relative overflow-hidden bg-white shadow-sm">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-blue-500"></div>
                <span class="text-xs font-bold text-gray-600 uppercase block mb-1">Bulan Ini</span>
                <span class="text-2xl font-bold text-gray-900">{{ $statistik['bulan_ini'] ?? 0 }}</span>
            </div>
            <!-- Tahun Ini -->
            <div class="border border-gray-300 rounded-xl p-4 relative overflow-hidden bg-white shadow-sm">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-blue-500"></div>
                <span class="text-xs font-bold text-gray-600 uppercase block mb-1">Tahun Ini</span>
                <span class="text-2xl font-bold text-gray-900">{{ $statistik['tahun_ini'] ?? 0 }}</span>
            </div>
        </div>
    </div>

    <!-- LAPORAN HASIL DISPOSISI (SELESAI) -->
    <div class="space-y-3 pt-2">
        <h2 class="font-bold text-gray-900 text-lg px-1">Laporan Hasil Disposisi (SELESAI)</h2>

        @forelse ($laporanSelesai ?? [] as $disp)
        <div class="bg-gray-100 border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
            <div class="space-y-1">
                <h4 class="font-bold text-gray-900 text-base">{{ $disp->suratMasuk?->perihal ?? 'Laporan Selesai' }}</h4>
                <p class="text-xs text-gray-600">Laporan dikirim oleh: {{ $disp->laporan?->dilaporkanOleh?->name ?? 'Pegawai' }} - Pada {{ $disp->laporan?->created_at?->format('d/m/Y H:i') }}</p>
            </div>
            <a href="{{ url('/plh-sekre/pohon-disposisi/' . $disp->surat_masuk_id) }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition">
                Baca Laporan (Pohon)
            </a>
        </div>
        @empty
        <div class="bg-white border border-gray-200 rounded-xl p-4 text-center text-xs text-gray-500">
            Belum ada laporan disposisi yang selesai.
        </div>
        @endforelse
    </div>

    <!-- TUGAS DISPOSISI TERBARU -->
    <div class="space-y-3 pt-2">
        <div class="flex justify-between items-center px-1">
            <h2 class="font-bold text-gray-900 text-lg">Tugas Disposisi Terbaru</h2>
            <a href="{{ url('/plh-sekre/disposisi') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Semua</a>
        </div>

        @forelse ($tugasTerbaru ?? [] as $tugas)
        <div class="bg-white border border-gray-300 rounded-xl p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 shadow-sm">
            <div class="space-y-1">
                <h4 class="font-bold text-gray-900 text-base">{{ $tugas->suratMasuk?->perihal ?? 'Disposisi' }}</h4>
                <p class="text-xs text-gray-600">Dari {{ $tugas->dariUser?->name ?? 'Pimpinan' }} - {{ $tugas->tanggal_disposisi?->format('d/m/Y H:i') }}</p>
            </div>
            <div class="flex items-center gap-2 self-end sm:self-center">
                <span class="{{ $tugas->status === \App\Enums\StatusDisposisi::Diteruskan ? 'bg-sky-100 border border-sky-400 text-sky-800' : 'bg-yellow-100 border border-yellow-400 text-yellow-800' }} text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                    {{ $tugas->status?->value ?? 'Diproses' }}
                </span>
                <a href="{{ url('/plh-sekre/disposisi') }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition">
                    Lihat
                </a>
            </div>
        </div>
        @empty
        <div class="bg-white border border-gray-200 rounded-xl p-4 text-center text-xs text-gray-500">
            Belum ada tugas disposisi terbaru.
        </div>
        @endforelse
    </div>

</div>
@endsection
