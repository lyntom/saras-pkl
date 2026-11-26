@props([
    'type' => null,     // null = mode flash session (dipakai di layout, perilaku lama)
    'title' => null,    // opsional: judul tebal di atas pesan (mode eksplisit)
])

@php
    // Peta gaya + ikon per varian (mode eksplisit).
    $variants = [
        'success' => ['box' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'icon' => 'text-emerald-500'],
        'error' => ['box' => 'border-red-200 bg-red-50 text-red-800', 'icon' => 'text-red-500'],
        'warning' => ['box' => 'border-amber-200 bg-amber-50 text-amber-800', 'icon' => 'text-amber-500'],
        'info' => ['box' => 'border-blue-200 bg-blue-50 text-blue-800', 'icon' => 'text-blue-500'],
    ];
    $paths = [
        'success' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'error' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
        'warning' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
        'info' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
    ];
@endphp

@if ($type)
    {{-- Mode eksplisit: notifikasi di dalam halaman (mis. peraga / pesan kontekstual). --}}
    @php $v = $variants[$type] ?? $variants['info']; @endphp
    <div {{ $attributes->merge(['class' => 'mb-6 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm ' . $v['box']]) }} role="alert">
        <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $v['icon'] }}" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $paths[$type] ?? $paths['info'] }}" />
        </svg>
        <div>
            @if ($title)
                <p class="font-semibold">{{ $title }}</p>
            @endif
            <div>{{ $slot }}</div>
        </div>
    </div>
@else
    {{-- Mode default (dipakai <x-alert /> di layout): flash message sukses/gagal. --}}
    @if (session('status'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif
@endif
