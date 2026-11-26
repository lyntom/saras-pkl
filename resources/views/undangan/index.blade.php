@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - ADMIN - Daftar Undangan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">

        <!-- BAGIAN ATAS: Judul di Tengah -->
        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 border-b pb-4">
            <div class="w-auto">
                <a href="{{ route('undangan.create-mandiri') }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition flex items-center space-x-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Undangan</span>
                </a>
            </div>

            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center flex-grow">
                Daftar Undangan
            </h2>

            <div class="w-auto hidden sm:block invisible">
                <span class="px-4 py-2.5 text-xs">Tambah Undangan</span>
            </div>
        </div>

        <!-- BARIS FILTER & PENCARIAN -->
        <form action="{{ route('undangan.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <input type="text" name="q" value="{{ request('q', request('cari')) }}" placeholder="Cari Agenda atau Tempat Acara" class="w-full border border-gray-300 rounded-lg pl-3 pr-10 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                <span class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-gray-400">
                    &#128269;
                </span>
            </div>

            <!-- Tombol Cari & Reset -->
            <div class="flex items-center space-x-2">
                <button type="submit" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition">
                    Cari
                </button>
                <a href="{{ route('undangan.index') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition text-center">
                    Reset Filter
                </a>
            </div>
        </form>

        <!-- TABEL DAFTAR UNDANGAN -->
        <div class="overflow-x-auto border border-gray-300 rounded-lg">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-200 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center border-r border-gray-300">Nama Agenda</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Tgl. Pelaksanaan</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Waktu Mulai</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Tempat Pelaksanaan</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Jenis</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 text-sm text-gray-800">
                    @forelse ($undangans as $u)
                        <tr class="{{ $loop->even ? 'bg-gray-50' : 'bg-white' }} hover:bg-gray-100">
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle font-medium">{{ $u->nama_acara }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $u->tanggal_pelaksanaan?->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $u->waktu_mulai ? substr($u->waktu_mulai, 0, 5) . ' WITA' : '-' }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $u->tempat_acara }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                                <span class="border border-gray-300 bg-gray-50 text-gray-700 text-xs font-medium px-3 py-1 rounded-lg inline-block shadow-sm">
                                    {{ $u->jenis_pelaksanaan?->label() ?? 'Offline' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center align-middle">
                                <a href="{{ route('undangan.show', $u) }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-500">Tidak ada undangan ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- FOOTER PAGINATION -->
        <div class="pt-2">
            {{ $undangans->links() }}
        </div>

    </div>
</div>
@endsection
