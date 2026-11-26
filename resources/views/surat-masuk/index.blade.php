@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - ADMIN - Surat Masuk')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 space-y-6">

        <div class="flex flex-col sm:flex-row justify-between items-center gap-4 border-b pb-4">
            <div class="flex items-center space-x-2">
                <a href="{{ route('rekap.surat-masuk', array_merge(request()->except('kategori'), ['format' => 'excel'])) }}" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">Export Excel</a>
                <a href="{{ route('rekap.surat-masuk', array_merge(request()->except('kategori'), ['format' => 'pdf'])) }}" class="bg-red-500 hover:bg-red-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition inline-block">Export PDF</a>
            </div>

            <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Daftar Surat Masuk</h2>

            <div>
                <a href="{{ route('surat-masuk.create') }}" class="bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition flex items-center space-x-1 inline-block">
                    <span>+ Tambah Surat</span>
                </a>
            </div>
        </div>

        <form action="{{ route('surat-masuk.index') }}" method="GET" class="flex flex-col lg:flex-row items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3 w-full">
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <option value="">Semua Status</option>
                    @foreach (\App\Enums\StatusSurat::cases() as $st)
                        <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>{{ $st->label() }}</option>
                    @endforeach
                </select>

                <div class="relative flex-grow sm:w-52">
                    <input type="text" name="q" value="{{ request('q', request('cari')) }}" placeholder="Cari No. Surat / Instansi / Perihal" class="w-full border border-gray-300 rounded-lg pl-3 pr-10 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <span class="absolute right-3 top-2.5 text-gray-400 text-sm">&#128269;</span>
                </div>

                <button type="submit" class="bg-emerald-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition">Cari</button>
                <a href="{{ route('surat-masuk.index') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition text-center">Reset Filter</a>
            </div>
        </form>

        <div class="overflow-x-auto border border-gray-300 rounded-lg">
            <table class="w-full text-center border-collapse">
                <thead>
                    <tr class="bg-gray-200 border-b border-gray-300 text-xs font-bold text-gray-800 uppercase tracking-wider">
                        <th class="py-3 px-4 text-center border-r border-gray-300">No. Surat</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Asal Instansi</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Perihal</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300 w-32">Tgl. Diterima</th>
                        <th class="py-3 px-4 text-center border-r border-gray-300">Status</th>
                        <th class="py-3 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 text-sm text-gray-800">
                    @forelse ($suratMasuks as $surat)
                        <tr class="{{ $loop->even ? 'bg-gray-50' : 'bg-white' }} hover:bg-gray-100">
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->nomor_surat_asal }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->asal_instansi }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->perihal }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">{{ $surat->tanggal_diterima?->format('d/m/Y') }}</td>
                            <td class="py-3 px-4 text-center border-r border-gray-300 align-middle">
                                @if ($surat->status === \App\Enums\StatusSurat::Baru || $surat->status?->value === 'baru')
                                    <span class="border border-sky-400 text-sky-600 bg-sky-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Baru</span>
                                @elseif ($surat->status === \App\Enums\StatusSurat::Proses || $surat->status?->value === 'proses')
                                    <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Proses</span>
                                @else
                                    <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold text-xs px-4 py-1.5 rounded-full inline-block">Selesai</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center align-middle">
                                <a href="{{ route('surat-masuk.show', $surat) }}" class="bg-blue-500 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-1.5 rounded-lg shadow transition inline-block">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-500">Tidak ada surat masuk ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $suratMasuks->links() }}
        </div>

    </div>
</div>
@endsection
