@props([
    'variant' => 'primary', // primary | secondary | danger | ghost
    'size' => 'md',         // sm | md
    'href' => null,         // bila diisi → render <a>, selain itu <button>
    'type' => 'submit',     // hanya dipakai saat render <button>
])

@php
    // Kelas dasar: layout, fokus aksesibel, dan state disabled seragam.
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg font-medium transition '
        . 'focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 '
        . 'disabled:cursor-not-allowed disabled:opacity-60';

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
    ];

    // Layout aplikasi memakai Tailwind CDN, jadi gunakan palet bawaan yang
    // selalu tersedia tanpa konfigurasi tema tambahan.
    $variants = [
        'primary' => 'bg-blue-700 text-white hover:bg-blue-800 focus-visible:ring-blue-500',
        'secondary' => 'bg-white text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50 focus-visible:ring-blue-500',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500',
        'ghost' => 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus-visible:ring-blue-500',
    ];

    $classes = trim($base . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . ($variants[$variant] ?? $variants['primary']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
