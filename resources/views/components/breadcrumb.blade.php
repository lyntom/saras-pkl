@props(['items' => []])

{{-- Remah-roti (breadcrumb).
     $items = array of ['label' => string, 'url' => ?string].
     Item terakhir dianggap halaman aktif (tanpa tautan).
     Bila $items kosong → hanya tampil tautan "Beranda". --}}

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex items-center gap-1.5 text-sm']) }}>
    <a href="{{ route('dashboard') }}" class="flex items-center gap-1 text-gray-500 transition hover:text-brand-700">
        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" /></svg>
        <span class="hidden sm:inline">Beranda</span>
    </a>

    @foreach ($items as $item)
        <svg class="h-4 w-4 shrink-0 text-gray-300" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
        @if (! $loop->last && ! empty($item['url']))
            <a href="{{ $item['url'] }}" class="truncate text-gray-500 transition hover:text-brand-700">{{ $item['label'] }}</a>
        @else
            <span class="truncate font-medium text-gray-700" @if ($loop->last) aria-current="page" @endif>{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
