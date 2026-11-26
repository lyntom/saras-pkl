@props([
    'name',
    'label' => null,
    'required' => false,
])

{{-- Select seragam. Opsi <option> diisi dari slot oleh pemanggil, termasuk
     logika terpilih (@selected(old(...))), agar tetap fleksibel seperti pola lama. --}}
<div>
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif

    <select id="{{ $name }}" name="{{ $name }}"
            @if ($required) required @endif
            {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 shadow-sm focus:border-brand-500 focus:ring-brand-500']) }}>
        {{ $slot }}
    </select>

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
