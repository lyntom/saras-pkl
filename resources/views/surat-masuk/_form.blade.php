@php
    // View ini dipakai bersama oleh create & edit. $suratMasuk mungkin null (create).
    $s = $suratMasuk ?? null;
@endphp

<x-input-field name="nomor_surat_asal" label="Nomor Surat Asal" :value="$s?->nomor_surat_asal" required />

<div class="grid gap-5 sm:grid-cols-2">
    <x-tanggal-surat :surat="$s" />
</div>

<x-input-field name="asal_instansi" label="Asal Instansi" :value="$s?->asal_instansi" required />

<x-textarea name="perihal" label="Perihal" :value="$s?->perihal" rows="3" required />

<div class="grid gap-5 sm:grid-cols-2">
    {{-- Kategori surat: umum / undangan (opsi dari PHP enum). --}}
    @if (! $s)
        <div>
            <label class="block text-sm font-medium text-gray-700">Kategori</label>
            <p class="mt-1 rounded-lg border border-gray-300 px-3 py-2">Umum</p>
            <input type="hidden" name="kategori" value="umum">
        </div>
    @elseif ($hideKategori ?? false)
        <input type="hidden" name="kategori" value="undangan">
    @else
        <x-select name="kategori" label="Kategori" required>
            @foreach (\App\Enums\KategoriSurat::cases() as $kategori)
                <option value="{{ $kategori->value }}"
                    @selected(old('kategori', $s?->kategori?->value) === $kategori->value)>
                    {{ $kategori->label() }}
                </option>
            @endforeach
        </x-select>
    @endif

    {{-- Tujuan penerusan: hanya Kepala Dinas; boleh dikosongkan dulu. --}}
    <x-select name="diteruskan_ke" label="Diteruskan ke (Kadis / PLT / PLH Kadis)">
        <option value="">— Belum diteruskan —</option>
        @foreach ($kepalaDinas as $kd)
            <option value="{{ $kd->id }}" @selected(old('diteruskan_ke', $s?->diteruskan_ke) == $kd->id)>
                {{ $kd->name }}
            </option>
        @endforeach
    </x-select>
</div>

<x-file-upload name="file_scan" label="Scan Surat" accept="application/pdf"
               hint="Format PDF, maksimal 5 MB."
               :current="$s?->file_scan ? Storage::url($s->file_scan) : null"
               currentLabel="Lihat PDF saat ini" />
