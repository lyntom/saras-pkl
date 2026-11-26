@php
    $checked = (array) old('instruksi', $defaultInstruksiIds ?? []);
    $lainnyaDicentang = filter_var(old('lainnya', false), FILTER_VALIDATE_BOOLEAN);
@endphp
<div class="space-y-2" x-data="{ lainnya: {{ $lainnyaDicentang ? 'true' : 'false' }} }">
    <span class="block text-xs font-bold text-gray-800 uppercase">Instruksi <span class="text-red-500">*</span></span>
    <div class="border border-gray-300 rounded-2xl p-5 bg-white shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($instruksis as $instruksi)
                <label class="flex items-start gap-3 text-sm text-gray-800 cursor-pointer">
                    <input type="checkbox" name="instruksi[]" value="{{ $instruksi->id }}"
                           @checked(in_array($instruksi->id, $checked))
                           class="mt-0.5 w-4 h-4 shrink-0 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                    <span class="whitespace-normal break-words">{{ $instruksi->nama_instruksi }}</span>
                </label>
            @endforeach
            @if (auth()->user()->role === \App\Enums\Role::KepalaDinas)
                <label class="flex items-center gap-3 text-sm text-gray-800 cursor-pointer">
                    <input type="checkbox" name="wajib_dihadiri" value="1" @checked(old('wajib_dihadiri', false))
                           class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                    <span>Wajib dihadiri</span>
                </label>
            @endif
            <label class="flex items-center gap-3 text-sm text-gray-800 cursor-pointer">
                <input type="checkbox" name="lainnya" value="1" x-model="lainnya" @checked($lainnyaDicentang)
                       @change="lainnya = $event.target.checked; if (!lainnya) $refs.instruksiLainnya.value = ''"
                       class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                <span>Lainnya</span>
            </label>
        </div>
        <input type="text" name="instruksi_lainnya" x-ref="instruksiLainnya"
               value="{{ $lainnyaDicentang ? old('instruksi_lainnya') : '' }}" maxlength="255"
               :disabled="!lainnya" :required="lainnya" @disabled(! $lainnyaDicentang) @required($lainnyaDicentang)
               aria-label="Instruksi Lainnya" placeholder="Tulis instruksi lainnya..."
               class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-gray-100 disabled:text-gray-400">
        <p class="text-xs text-gray-500">Pilih minimal satu instruksi atau centang Lainnya dan isi teksnya (maksimal 255 karakter).</p>
    </div>
</div>
