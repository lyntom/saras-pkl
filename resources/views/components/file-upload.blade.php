@props([
    'name',
    'label' => null,
    'accept' => null,
    'required' => false,
    'hint' => null,        // mis. "PDF, maksimal 5 MB"
    'current' => null,     // URL file lama (mode edit) untuk ditautkan
    'currentLabel' => 'Lihat file saat ini',
])

<div data-file-upload>
    @if ($label)
        <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">
            {{ $label }}
            @if ($required)
                <span class="text-red-500">*</span>
            @endif
        </label>
    @endif

    <input id="{{ $name }}" name="{{ $name }}" type="file"
           @if ($accept) accept="{{ $accept }}" @endif
           @if ($required) required @endif
           onchange="window.__filePreview(this)"
           {{ $attributes->merge(['class' => 'mt-1 block w-full cursor-pointer rounded-lg border border-gray-300 text-sm text-gray-600 shadow-sm file:mr-4 file:cursor-pointer file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100']) }}>

    {{-- Baris info: nama + ukuran file terpilih, diisi oleh JS. --}}
    <p data-file-name class="mt-1 hidden text-sm font-medium text-gray-700"></p>

    @if ($hint)
        <p class="mt-1 text-xs text-gray-400">{{ $hint }}</p>
    @endif

    @if ($current)
        <a href="{{ $current }}" target="_blank" rel="noopener"
           class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-brand-700 hover:underline">
            {{ $currentLabel }}
        </a>
    @endif

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

@once
    <script>
        // Progressive enhancement: tampilkan nama + ukuran file yang dipilih.
        // Fungsi ini didefinisikan sekali saja (lihat pembungkus once di atas),
        // lalu dipanggil lewat atribut onchange pada tiap input file.
        window.__filePreview = function (input) {
            const box = input.closest('[data-file-upload]');
            const out = box ? box.querySelector('[data-file-name]') : null;
            if (!out) return;

            const file = input.files && input.files[0];
            if (!file) {
                out.classList.add('hidden');
                out.textContent = '';
                return;
            }

            const kb = file.size / 1024;
            const ukuran = kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
            out.textContent = file.name + ' · ' + ukuran;
            out.classList.remove('hidden');
        };
    </script>
@endonce
