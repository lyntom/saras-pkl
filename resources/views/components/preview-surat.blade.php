@props([
    'suratMasuk' => null,
    'surat' => null,
    'title' => null,
    'label' => 'Lihat Surat',
    'class' => '',
])

@php
    $surat = $suratMasuk ?? $surat;
    $hasFile = $surat && ($surat->file_scan || $surat->file_surat);
    $url = $hasFile ? route('dokumen.surat-masuk', $surat) : '#';
    $downloadUrl = $hasFile ? route('dokumen.surat-masuk', $surat).'?download=1' : '#';
    $title = $title ?? ($surat ? 'Pratinjau Dokumen: '.($surat->nomor_surat_asal ?? $surat->perihal ?? 'Surat Masuk') : 'Pratinjau Dokumen');
@endphp

@if ($hasFile)
<div x-data="{ open: false }" class="inline-block">
    <!-- Tombol Pemicu Modal Pratinjau -->
    <button type="button"
            @click="open = true"
            class="{{ $class ?: 'bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-sm transition inline-flex items-center space-x-1.5 cursor-pointer' }}">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        </svg>
        <span>{{ $label }}</span>
    </button>

    <!-- Modal Pratinjau Surat -->
    <div x-show="open"
         x-cloak
         @keydown.escape.window="open = false"
         class="fixed inset-0 z-50 overflow-y-auto"
         style="display: none;"
         aria-labelledby="preview-modal-title"
         role="dialog"
         aria-modal="true">
        <!-- Backdrop -->
        <div x-show="open"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"
             @click="open = false"></div>

        <div class="flex min-h-full items-center justify-center p-3 sm:p-4 text-center">
            <!-- Konten Modal -->
            <div x-show="open"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all w-full max-w-5xl flex flex-col max-h-[92vh] border border-gray-200">

                <!-- Modal Header -->
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-200 bg-gray-50/90">
                    <div class="flex items-center gap-2 truncate pr-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-blue-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <h3 class="text-sm font-bold text-gray-900 truncate" id="preview-modal-title">
                            {{ $title }}
                        </h3>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <!-- Tombol Buka Tab Baru -->
                        <a href="{{ $url }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-white hover:bg-gray-100 border border-gray-300 rounded-lg shadow-xs transition"
                           title="Buka dokumen di tab baru">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                            <span>Tab Baru</span>
                        </a>

                        <!-- Tombol Unduh -->
                        <a href="{{ $downloadUrl }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg shadow-xs transition"
                           title="Unduh berkas dokumen">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            <span>Unduh</span>
                        </a>

                        <!-- Tombol Tutup -->
                        <button type="button"
                                @click="open = false"
                                class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition focus:outline-none cursor-pointer"
                                title="Tutup pratinjau">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body (Iframe) -->
                <div class="relative bg-gray-100 p-2 sm:p-3 flex-1 flex flex-col min-h-[500px]">
                    <template x-if="open">
                        <iframe src="{{ $url }}"
                                class="w-full h-full min-h-[70vh] rounded-xl border border-gray-300 bg-white shadow-inner"
                                title="Pratinjau Berkas"></iframe>
                    </template>
                </div>

            </div>
        </div>
    </div>
</div>
@endif
