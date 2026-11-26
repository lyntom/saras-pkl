@extends('layouts.arsiparis')

@section('title', 'SARAS - Dashboard Arsiparis')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <!-- BAGIAN 1: KOTAK STATISTIK UTAMA -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- Total Surat -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-center font-bold text-gray-900 mb-4 text-lg">Total Surat</h3>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ url('/arsiparis/surat-masuk') }}" class="bg-blue-500 hover:bg-blue-600 text-white rounded-xl p-3 text-center shadow-sm flex flex-col justify-between transition">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Masuk &gt;</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">{{ $statistik['surat_masuk'] ?? 0 }}</span>
                </a>
                <a href="{{ url('/arsiparis/surat-keluar') }}" class="bg-[#ce0000] hover:bg-[#a50000] text-white rounded-xl p-3 text-center shadow-sm flex flex-col justify-between transition">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Keluar &gt;</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">{{ $statistik['surat_keluar'] ?? 0 }}</span>
                </a>
            </div>
        </div>

        <!-- Total Undangan -->
        <a href="{{ url('/arsiparis/undangan') }}" class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col justify-between text-center hover:border-blue-400 hover:shadow-md transition group">
            <h3 class="font-bold text-gray-900 text-lg group-hover:text-blue-600 transition">Total Undangan &gt;</h3>
            <div class="text-5xl font-extrabold text-gray-900 my-auto py-2">{{ $statistik['undangan'] ?? 0 }}</div>
            <div></div>
        </a>

        <!-- Disposisi -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <h3 class="text-center font-bold text-gray-900 mb-4 text-lg">Disposisi</h3>
            <div class="grid grid-cols-2 gap-3">
                <a href="{{ url('/arsiparis/surat-masuk?status=proses') }}" class="bg-blue-500 hover:bg-blue-600 text-white rounded-xl p-3 text-center shadow-sm transition">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Aktif</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">{{ $statistik['disposisi_aktif'] ?? 0 }}</span>
                </a>
                <a href="{{ url('/arsiparis/surat-masuk?status=selesai') }}" class="bg-[#ce0000] hover:bg-[#a50000] text-white rounded-xl p-3 text-center shadow-sm transition">
                    <div class="flex justify-center items-center mb-1">
                        <span class="text-xs font-semibold">Selesai</span>
                    </div>
                    <span class="text-3xl font-extrabold block text-gray-900 bg-white rounded-lg py-2 mt-2 text-center">{{ $statistik['disposisi_selesai'] ?? 0 }}</span>
                </a>
            </div>
        </div>

    </div>

    <!-- BAGIAN 2: DAFTAR DOKUMEN / AGENDA TERBARU (TABEL) -->
    <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-6">

        <!-- Judul Daftar -->
        <h2 class="font-bold text-gray-900 text-xl text-center">
            @if (($kategori ?? 'surat_masuk') === 'surat_keluar')
                Daftar Surat Keluar
            @elseif (($kategori ?? 'surat_masuk') === 'undangan')
                Daftar Undangan
            @else
                Surat Masuk Terbaru
            @endif
        </h2>

        <!-- Filter & Tombol Reset -->
        <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-3">
            <select name="kategori" class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="surat_masuk" {{ ($kategori ?? 'surat_masuk') === 'surat_masuk' ? 'selected' : '' }}>Surat Masuk</option>
                <option value="surat_keluar" {{ ($kategori ?? '') === 'surat_keluar' ? 'selected' : '' }}>Surat Keluar</option>
                <option value="undangan" {{ ($kategori ?? '') === 'undangan' ? 'selected' : '' }}>Undangan</option>
            </select>
            <select name="urut" class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="desc" {{ ($urut ?? 'desc') === 'desc' ? 'selected' : '' }}>Terbaru – Terlama</option>
                <option value="asc" {{ ($urut ?? '') === 'asc' ? 'selected' : '' }}>Terlama – Terbaru</option>
            </select>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition cursor-pointer">
                Terapkan Filter
            </button>
            <a href="{{ url()->current() }}" class="bg-[#ce0000] hover:bg-[#a50000] text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition cursor-pointer">
                Reset
            </a>
        </form>

        <!-- Tabel Data -->
        <div class="overflow-x-auto border border-gray-300 rounded-xl">
            <table class="w-full text-center border-collapse">
                <thead>
                    @if (($kategori ?? 'surat_masuk') === 'surat_keluar')
                        <tr class="bg-gray-100 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                            <th class="py-3 px-4 text-center w-16 border-r border-gray-300">No</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Nomor Surat</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Tujuan</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Perihal</th>
                            <th class="py-3 px-4 text-center">Tanggal Surat</th>
                        </tr>
                    @elseif (($kategori ?? 'surat_masuk') === 'undangan')
                        <tr class="bg-gray-100 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                            <th class="py-3 px-4 text-center w-16 border-r border-gray-300">No</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Nama Acara</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Tanggal Pelaksanaan</th>
                            <th class="py-3 px-4 text-center">Jenis</th>
                        </tr>
                    @else
                        <tr class="bg-gray-100 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                            <th class="py-3 px-4 text-center w-16 border-r border-gray-300">No</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Judul / Perihal Surat</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Tanggal Diterima</th>
                            <th class="py-3 px-4 text-center border-r border-gray-300">Kategori</th>
                            <th class="py-3 px-4 text-center">Status</th>
                        </tr>
                    @endif
                </thead>
                <tbody class="text-xs text-gray-700 divide-y divide-gray-300">
                    @forelse($items ?? $suratTerbaru ?? [] as $index => $item)
                        @if (($kategori ?? 'surat_masuk') === 'surat_keluar')
                            <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' }} hover:bg-gray-100 transition border-b border-gray-300">
                                <td class="py-3 px-4 text-center border-r border-gray-300 font-medium align-middle">{{ $index + 1 }}</td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 font-mono align-middle">{{ $item->nomor_surat ?? '-' }}</td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $item->instansi_tujuan ?? '-' }}</td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 font-medium text-gray-900 align-middle">{{ $item->perihal ?? '-' }}</td>
                                <td class="py-3 px-4 text-center align-middle">{{ $item->tanggal_surat ? $item->tanggal_surat->format('d/m/Y') : '-' }}</td>
                            </tr>
                        @elseif (($kategori ?? 'surat_masuk') === 'undangan')
                            <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' }} hover:bg-gray-100 transition border-b border-gray-300">
                                <td class="py-3 px-4 text-center border-r border-gray-300 font-medium align-middle">{{ $index + 1 }}</td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 font-medium text-gray-900 align-middle">{{ $item->nama_acara ?? '-' }}</td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $item->tanggal_pelaksanaan ? $item->tanggal_pelaksanaan->format('d/m/Y') : '-' }}</td>
                                <td class="py-3 px-4 text-center align-middle">
                                    <span class="border border-purple-400 text-purple-600 bg-purple-50 font-semibold px-3 py-1 rounded-full inline-block text-[11px]">
                                        {{ ucfirst($item->jenis_pelaksanaan?->value ?? $item->jenis_pelaksanaan ?? 'Offline') }}
                                    </span>
                                </td>
                            </tr>
                        @else
                            <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' }} hover:bg-gray-100 transition border-b border-gray-300">
                                <td class="py-3 px-4 text-center border-r border-gray-300 font-medium align-middle">{{ $index + 1 }}</td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 font-medium text-gray-900 align-middle">
                                    <a href="{{ url('/arsiparis/surat-masuk/detail/' . $item->id) }}" class="hover:text-blue-600 hover:underline">
                                        {{ $item->perihal ?? '-' }}
                                    </a>
                                </td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $item->tanggal_diterima ? $item->tanggal_diterima->format('d/m/Y') : '-' }}</td>
                                <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ ucfirst($item->kategori?->value ?? $item->kategori ?? 'Umum') }}</td>
                                <td class="py-3 px-4 text-center align-middle">
                                    <span class="border border-sky-400 text-sky-600 bg-sky-50 font-semibold px-4 py-1.5 rounded-full inline-block text-[11px]">
                                        {{ ucfirst($item->status?->value ?? $item->status ?? 'Baru') }}
                                    </span>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ ($kategori ?? 'surat_masuk') === 'undangan' ? 4 : 5 }}" class="py-8 text-center text-gray-400">
                                Belum ada data untuk kategori ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

</div>
@endsection
