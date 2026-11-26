@props(['href'])

<a href="{{ $href }}" data-back-link {{ $attributes }}>
    {{ $slot->isEmpty() ? '← Kembali' : $slot }}
</a>
