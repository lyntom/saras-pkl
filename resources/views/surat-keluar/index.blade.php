@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - ADMIN - Daftar Surat Keluar')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">

        <!-- HEADER ATAS: Tombol Export, Judul, Tambah -->
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 border-b pb-4">
            <div class="flex items-center space-x-2">
                <a href="{{ route('rekap.surat-keluar', array_merge(request()->query(), ['format' => 'excel'])) }}" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">Export Excel</a>
                <a href="{{ route('rekap.surat-keluar', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="bg-red-500 hover:bg-red-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">Export PDF</a>
            </div>

            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Daftar Surat Keluar</h2>

            <div>
                <a href="{{ route('surat-keluar.create') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition flex items-center space-x-1 inline-block">
                    <span>+ Tambah Surat</span>
                </a>
            </div>
        </div>

        <!-- FILTER & PENCARIAN -->
        <form action="{{ route('surat-keluar.index') }}" method="GET" class="flex flex-col lg:flex-row items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3 w-full">
                <select name="bidang_id" class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <option value="">Semua Bidang Pembuat</option>
                    @foreach ($bidangs as $b)
                        <option value="{{ $b->id }}" {{ request('bidang_id') == $b->id ? 'selected' : '' }}>{{ $b->nama_bidang }}</option>
                    @endforeach
                </select>

                <div class="relative flex-grow sm:w-52">
                    <input type="text" name="q" value="{{ request('q', request('cari')) }}" placeholder="Cari No. Surat / Instansi / Perihal" class="w-full border border-gray-300 rounded-lg pl-3 pr-10 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <span class="absolute right-3 top-2.5 text-gray-400 text-sm">&#128269;</span>
                </div>

                <button type="submit" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition">Cari</button>
                <a href="{{ route('surat-keluar.index') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition text-center">Reset Filter</a>
            </div>
        </form>

        <!-- TABEL DATA -->
        <div class="overflow-x-auto border border-gray-300 rounded-lg">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-200 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center border-r border-gray-300">No. Surat</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Instansi Tujuan</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Perihal</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300 w-32">Tgl. Surat</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Bidang Pembuat</th>
                        <th class="py-3 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 text-sm text-gray-800">
                    @forelse ($suratKeluars as $surat)
                        <tr class="{{ $loop->even ? 'bg-gray-50' : 'bg-white' }} hover:bg-gray-100">
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle font-mono text-xs">{{ $surat->nomor_surat }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->instansi_tujuan }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->perihal }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->tanggal_surat?->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->bidangPembuat?->nama_bidang ?? '-' }}</td>
                            <td class="py-3 px-4 text-center align-middle">
                                <a href="{{ route('surat-keluar.show', $surat) }}" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-500">Tidak ada surat keluar ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- FOOTER PAGINATION -->
        <div class="pt-2">
            {{ $suratKeluars->links() }}
        </div>

    </div>
</div>
@endsection
