<section class="space-y-4 pt-2">
    <h2 class="font-bold text-gray-900 text-lg px-1">{{ $judul ?? 'Tugas Saya' }}</h2>

    <div class="space-y-3">
        @forelse ($tugas as $disposisi)
            <div class="bg-white border border-gray-300 rounded-xl p-4 shadow-sm space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="space-y-1">
                        <h3 class="font-bold text-gray-900 text-base">{{ $disposisi->suratMasuk?->perihal ?? 'Surat masuk' }}</h3>
                        <p class="text-xs text-gray-600">
                            @if ($disposisi->ditanganiLangsung())
                                Ditangani langsung oleh Kadis
                            @else
                                Dari {{ $disposisi->dariUser?->name ?? 'Pimpinan' }}
                            @endif
                            &middot; {{ $disposisi->tanggal_disposisi?->format('d/m/Y H:i') }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($disposisi->wajib_dihadiri)
                            <span class="bg-red-50 border border-red-300 text-red-700 text-xs font-semibold px-3 py-1 rounded-full">Wajib dihadiri</span>
                        @endif
                        <span class="bg-amber-50 border border-amber-300 text-amber-700 text-xs font-semibold px-3 py-1 rounded-full">
                            {{ $disposisi->status?->label() }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-100">
                    @can('lapor', $disposisi)
                        <a href="{{ route('laporan.create', $disposisi) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                            Isi Laporan
                        </a>
                    @endcan
                    <a href="{{ route('surat-masuk.disposisi', $disposisi->suratMasuk) }}" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow transition">
                        Lihat Disposisi
                    </a>
                </div>
            </div>
        @empty
            <div class="bg-white border border-dashed border-gray-300 rounded-xl p-6 text-center text-sm text-gray-500">
                Belum ada tugas yang ditujukan kepada Anda.
            </div>
        @endforelse
    </div>
</section>
