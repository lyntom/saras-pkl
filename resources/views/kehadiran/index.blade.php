@php
    $pagePrefix = $pagePrefix ?? auth()->user()->viewPrefix();
@endphp
@extends($layout ?? 'layouts.'.$pagePrefix)

@section('title', 'SARAS - Daftar Undangan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">

    <div class="flex justify-between items-center pb-2">
        <x-back-link :href="url('/'.auth()->user()->viewPrefix().'/dashboard')" class="text-gray-700 hover:text-gray-900 font-medium text-sm flex items-center space-x-1 transition">
            <span>&larr; Kembali</span>
        </x-back-link>
        <h2 class="font-bold text-gray-900 text-xl sm:text-2xl text-center">Daftar Undangan</h2>
        <div class="w-16"></div>
    </div>


    <form action="{{ $indexUrl ?? url('/'.$pagePrefix.'/undangan') }}" method="GET" class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="lg:col-span-3">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Cari Acara</label>
                <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Ketik nama acara..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Kehadiran</label>
                <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-500 bg-white">
                    <option value="">Semua Status</option>
                    <option value="menunggu_konfirmasi" {{ request('status') == 'menunggu_konfirmasi' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                    <option value="alpa" @selected(request('status') === 'alpa')>Alpa</option>
                    <option value="menghadiri" {{ request('status') == 'menghadiri' ? 'selected' : '' }}>Menghadiri</option>
                    <option value="tidak_menghadiri" {{ request('status') == 'tidak_menghadiri' ? 'selected' : '' }}>Tidak Menghadiri</option>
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
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition w-full text-center cursor-pointer">Terapkan</button>
                <a href="{{ $indexUrl ?? url('/'.$pagePrefix.'/undangan') }}" class="bg-[#ce0000] hover:bg-red-800 text-white text-xs font-semibold px-4 py-2.5 rounded-lg shadow transition w-full text-center">Reset</a>
            </div>
        </div>
    </form>

    <div class="space-y-6">
        @forelse ($undanganSaya as $peserta)
            @php $undangan = $peserta->undangan; @endphp
            @if ($undangan)
            <div class="bg-white border border-gray-300 rounded-2xl p-6 shadow-sm space-y-6">
                <div class="space-y-3">
                    <div class="flex flex-wrap justify-between items-start gap-2">
                        <div>
                            <h3 class="font-bold text-gray-900 text-lg">{{ $undangan->nama_acara }}</h3>
                            <p class="text-xs text-gray-500">Dari: {{ $undangan->suratMasuk?->asal_instansi ?? 'Pemerintah Kota Samarinda' }} &middot; No: {{ $undangan->suratMasuk?->nomor_surat_asal ?? '-' }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($undangan->suratMasuk && ($undangan->suratMasuk->file_scan || $undangan->suratMasuk->file_surat))
                                <x-preview-surat :surat-masuk="$undangan->suratMasuk" label="Lihat Surat" class="bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-semibold px-3 py-1.5 rounded-xl shadow-xs transition inline-flex items-center space-x-1 cursor-pointer" />
                            @endif
                            <x-status-badge :status="$peserta->statusTampilan()" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 pt-1 max-w-2xl">
                        <div class="space-y-1 text-sm">
                            <div><span class="text-gray-500 font-medium">Tanggal:</span> <span class="text-gray-800 font-semibold">{{ $undangan->tanggal_pelaksanaan?->format('d/m/Y') }}</span></div>
                            <div><span class="text-gray-500 font-medium">Tempat:</span> <span class="text-gray-800 font-semibold">{{ $undangan->tempat_acara ?? '-' }}</span></div>
                        </div>

                        <div class="space-y-1 text-sm">
                            <div><span class="text-gray-500 font-medium">Waktu Mulai:</span> <span class="text-gray-800 font-semibold">{{ substr((string) $undangan->waktu_mulai, 0, 5) }} WITA</span></div>
                            <div><span class="text-gray-500 font-medium">Jenis Undangan:</span> <span class="text-blue-600 font-semibold">{{ $undangan->jenis_pelaksanaan?->label() }}</span></div>
                        </div>
                    </div>

                    @if ($undangan->daring())
                    <div class="pt-2 text-xs text-gray-600 bg-gray-50 p-3 rounded-xl border border-gray-200 space-y-0.5 max-w-2xl">
                        <div class="font-bold text-gray-800">Info Meeting Online</div>
                        <div>Platform: <span class="font-semibold">{{ $undangan->nama_platform ?? 'Online Meeting' }}</span></div>
                        @if ($undangan->link_acara)
                            <div>Link: <a href="{{ $undangan->link_acara }}" target="_blank" class="text-blue-600 hover:underline font-semibold">{{ $undangan->link_acara }}</a></div>
                        @endif
                        <div>ID: <span class="font-semibold">{{ $undangan->meeting_id ?? '-' }}</span> | Passcode: <span class="font-semibold">{{ $undangan->passcode ?? '-' }}</span></div>
                    </div>
                    @endif
                </div>

                <hr class="border-gray-200">

                <div class="space-y-4">
                    @include('kehadiran._konfirmasi')
                </div>
            </div>
            @endif
        @empty
            <div class="bg-white border border-dashed border-gray-300 rounded-2xl p-12 text-center text-sm text-gray-500">
                Belum ada undangan rapat untuk Anda saat ini.
            </div>
        @endforelse
    </div>

</div>
@endsection
