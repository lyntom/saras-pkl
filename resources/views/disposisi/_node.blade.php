<div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm space-y-4">
    <div class="flex justify-between items-start">
        <div>
            <div class="font-bold text-gray-900 text-base">
                {{ $node->dariUser?->name ?? 'Pimpinan' }}
                <span class="text-gray-500 font-normal text-sm">({{ $node->dariUser?->jabatan_lengkap ?? $node->dariUser?->role?->label() }})</span>
            </div>
            @if ($node->ditanganiLangsung())
                <div class="text-xs font-semibold text-blue-700 mt-0.5">Ditangani langsung oleh Kadis</div>
            @else
                <div class="text-xs text-gray-500 mt-0.5">
                    &rarr; diteruskan ke
                    <span class="font-semibold text-gray-700">{{ $node->kepadaUser?->name ?? '-' }}</span>
                    <span class="text-gray-400">({{ $node->kepadaUser?->jabatan_lengkap ?? $node->kepadaUser?->role?->label() }})</span>
                </div>
            @endif
        </div>
        <div class="flex flex-col items-end space-y-1">
            <span class="text-xs text-gray-400">{{ $node->tanggal_disposisi?->format('d M Y H:i') }}</span>
            <div class="flex items-center space-x-1.5 text-xs">
                <span class="text-gray-500">Status:</span>
                @if ($node->status->value === 'selesai')
                    <span class="border border-emerald-400 text-emerald-600 bg-emerald-50 font-semibold px-3 py-1 rounded-full text-xs">
                        {{ $node->status->label() }}
                    </span>
                @else
                    <span class="border border-amber-400 text-amber-600 bg-amber-50 font-semibold px-3 py-1 rounded-full text-xs">
                        {{ $node->status->label() }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    @if ($node->catatan_arahan)
        <div class="w-full bg-gray-50 border border-gray-200 rounded-xl p-4 text-sm text-gray-700 whitespace-pre-line">
            {{ $node->catatan_arahan }}
        </div>
    @endif

    @if ($node->labelInstruksi())
        <div class="flex flex-wrap min-w-0 max-w-full gap-2 pt-1">
            @foreach ($node->labelInstruksi() as $instruksi)
                <span class="bg-gray-100 border border-gray-300 text-gray-700 text-xs px-3 py-1 rounded-xl font-medium whitespace-normal break-words max-w-full min-w-0">
                    {{ $instruksi }}
                </span>
            @endforeach
        </div>
    @endif

    @if ($node->laporan)
        <div class="bg-emerald-50/60 border border-emerald-200 rounded-2xl p-5 space-y-3 mt-4">
            <div class="font-bold text-emerald-900 text-sm">Laporan Hasil</div>
            <div class="text-sm text-gray-700 whitespace-pre-line">{{ $node->laporan->uraian_hasil }}</div>
            @if ($node->laporan->files->isNotEmpty())
                <div class="space-y-2 pt-2">
                    <span class="text-xs font-semibold text-emerald-900 block">Lampiran Bukti / Berkas ({{ $node->laporan->files->count() }}):</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        @foreach ($node->laporan->files as $file)
                            <div class="bg-white border border-emerald-300 rounded-xl p-3 shadow-xs space-y-2 flex flex-col justify-between">
                                @if ($file->isImage())
                                    <a href="{{ route('dokumen.laporan-file', $file) }}" target="_blank" rel="noopener" class="block group relative w-full h-28 bg-gray-100 rounded-lg overflow-hidden border border-gray-200">
                                        <img src="{{ route('dokumen.laporan-file', $file) }}" alt="{{ $file->keterangan ?? 'Foto Bukti' }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                        <span class="absolute inset-0 bg-black/25 group-hover:bg-black/10 transition flex items-center justify-center text-white text-xs font-medium">
                                            <span class="bg-black/60 px-2 py-0.5 rounded">Buka Foto</span>
                                        </span>
                                    </a>
                                @else
                                    <a href="{{ route('dokumen.laporan-file', $file) }}" target="_blank" rel="noopener" class="w-full h-20 bg-gray-50 rounded-lg flex flex-col items-center justify-center border border-gray-200 hover:bg-gray-100 transition p-2 text-center group">
                                        <span class="text-2xl group-hover:scale-110 transition">📄</span>
                                        <span class="text-[10px] text-gray-500 font-semibold uppercase mt-1">{{ $file->extension() }}</span>
                                    </a>
                                @endif
                                <div class="space-y-1">
                                    <p class="text-xs font-medium text-gray-800 truncate" title="{{ $file->keterangan ?? basename($file->file_path) }}">
                                        {{ $file->keterangan ?? basename($file->file_path) }}
                                    </p>
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <a href="{{ route('dokumen.laporan-file', $file) }}" target="_blank" rel="noopener" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-center text-[11px] font-semibold py-1.5 rounded-lg shadow-xs transition">
                                            Buka
                                        </a>
                                        <a href="{{ route('dokumen.laporan-file', $file) }}?download=1" class="border border-gray-300 hover:bg-gray-100 text-gray-700 text-center text-[11px] font-semibold px-2 py-1.5 rounded-lg shadow-xs transition" title="Unduh File">
                                            ⬇️
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="text-[11px] text-gray-500 italic pt-1">Dilaporkan Oleh {{ $node->laporan->dilaporkanOleh?->name ?? 'Staf' }}</div>
        </div>
    @endif

    <div class="pt-2 border-t border-gray-100 flex flex-wrap items-center gap-3">
        @can('cetak', $node)
            <a href="{{ route('disposisi.cetak', $node) }}" target="_blank" rel="noopener" class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5 bg-white">
                <span>🖨️ Cetak Lembar Disposisi (PDF)</span>
            </a>
        @endcan

        @can('ingatkanLaporan', $node)
            <form method="POST" action="{{ route('disposisi.reminder-laporan', $node) }}" class="inline">
                @csrf
                <button type="submit" class="bg-amber-100 border border-amber-300 hover:bg-amber-200 text-amber-900 text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5 cursor-pointer">
                    <span>🔔 Ingatkan Lapor (WA)</span>
                </button>
            </form>
        @endcan

        @can('teruskan', $node)
            <a href="{{ route('disposisi.teruskan.create', $node) }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5">
                <span>➡️ Teruskan</span>
            </a>
        @endcan

        @can('lapor', $node)
            <a href="{{ route('laporan.create', $node) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5">
                <span>📝 Isi Laporan</span>
            </a>
        @endcan
    </div>
</div>

@if ($node->childrenRecursive->isNotEmpty())
    <div class="space-y-6">
        @foreach ($node->childrenRecursive as $anak)
            <div class="relative ml-6 sm:ml-12 mt-6">
                <div class="absolute -left-6 sm:-left-12 -top-8 bottom-1/2 w-0.5 bg-gray-300"></div>
                <div class="absolute -left-6 sm:-left-12 top-[calc(50%-32px)] w-6 sm:w-12 h-0.5 bg-gray-300"></div>
                @include('disposisi._node', ['node' => $anak, 'isRoot' => false])
            </div>
        @endforeach
    </div>
@endif
