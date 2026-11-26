@props([
    'name' => 'password',
    'id' => null,
    'label' => null,
    'placeholder' => 'Masukkan kata sandi',
    'required' => false,
    'autocomplete' => 'current-password',
    'value' => '',
    'showError' => true,
])

@php
    $id = $id ?? $name;
@endphp

<div x-data="{ show: false }" class="space-y-1">
    @if ($label)
        <label for="{{ $id }}" class="block text-xs font-bold text-gray-800 uppercase mb-1">
            {{ $label }}
            @if ($required)
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif

    <div class="relative flex items-center">
        {{ $slot }}

        <input type="password" :type="show ? 'text' : 'password'"
               id="{{ $id }}"
               name="{{ $name }}"
               value="{{ $value }}"
               placeholder="{{ $placeholder }}"
               {{ $required ? 'required' : '' }}
               autocomplete="{{ $autocomplete }}"
               {{ $attributes->merge(['class' => 'w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 pr-10']) }}>

        <button type="button"
                @click="show = !show"
                tabindex="-1"
                class="absolute right-3 text-gray-400 hover:text-gray-600 focus:outline-none cursor-pointer"
                :title="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
            <!-- Ikon Mata Terbuka (Show) -->
            <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <!-- Ikon Mata Dicoret (Hide) -->
            <svg x-show="show" style="display: none;" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
            </svg>
        </button>
    </div>

    @if ($showError)
        @error($name)
            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
        @enderror
    @endif
</div>
