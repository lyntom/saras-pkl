@props(['jenis' => 'masuk', 'surat' => null])

@php
    $masuk = $jenis === 'masuk';
    $hariIni = \App\Support\BatasTanggalSurat::hariIni();
    $tanggalMinimal = $masuk ? \App\Support\BatasTanggalSurat::minimalMasuk() : \App\Support\BatasTanggalSurat::minimalKeluar();
    $tanggalAsli = $surat?->tanggal_surat?->toDateString();
    $dokumenLama = $masuk && (bool) old('dokumen_lama', $tanggalAsli && $tanggalAsli < $tanggalMinimal);
    $tanggalSurat = old('tanggal_surat', $tanggalAsli ?? $hariIni);
    $batasMinimal = $dokumenLama ? '' : $tanggalMinimal;
    if (! $masuk && $tanggalAsli && $tanggalAsli < $tanggalMinimal) {
        $batasMinimal = $tanggalAsli;
    }
@endphp

<div class="space-y-2">
    <label for="tanggal_surat" class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Surat</label>
    <input id="tanggal_surat" type="date" name="tanggal_surat" value="{{ $tanggalSurat }}"
           min="{{ $batasMinimal }}" max="{{ $hariIni }}" data-tanggal-minimal="{{ $tanggalMinimal }}"
           data-tanggal-asli="{{ $masuk ? '' : $tanggalAsli }}" required
           class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
    <p class="text-xs text-gray-500">
        Maksimal hari ini (WITA), paling lama {{ config($masuk ? 'saras.tanggal_surat.masuk_toleransi_tahun' : 'saras.tanggal_surat.keluar_toleransi_bulan', $masuk ? 2 : 3) }} {{ $masuk ? 'tahun' : 'bulan' }} ke belakang.
        @if (! $masuk && $tanggalAsli && $tanggalAsli < $tanggalMinimal)
            Tanggal asli arsip ini dapat dipertahankan.
        @endif
    </p>
    @if ($masuk)
        <input type="hidden" name="dokumen_lama" value="0">
        <label class="flex items-start gap-2 text-xs text-gray-600">
            <input type="checkbox" name="dokumen_lama" value="1" @checked($dokumenLama) class="mt-0.5 rounded border-gray-300">
            <span>Dokumen lama: izinkan tanggal surat lebih dari {{ config('saras.tanggal_surat.masuk_toleransi_tahun', 2) }} tahun lalu.</span>
        </label>
    @endif
    @error('tanggal_surat')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
    @error('dokumen_lama')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>

@if ($masuk)
    <div class="space-y-2">
        <label for="tanggal_diterima" class="block text-xs font-bold text-gray-800 uppercase tracking-wide">Tanggal Diterima</label>
        <input id="tanggal_diterima" type="date" name="tanggal_diterima"
               value="{{ old('tanggal_diterima', $surat?->tanggal_diterima?->toDateString() ?? $hariIni) }}"
               min="{{ $tanggalSurat }}" max="{{ $hariIni }}" required
               class="w-full border border-gray-300 rounded-xl px-4 py-3 text-sm text-gray-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
        <p class="text-xs text-gray-500">Tidak boleh sebelum tanggal surat atau melewati hari ini (WITA).</p>
        @error('tanggal_diterima')
            <p class="text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
@endif

<script>
(() => {
    const form = document.currentScript.closest('form');
    const tanggalSurat = form.querySelector('[name="tanggal_surat"]');
    const tanggalDiterima = form.querySelector('[name="tanggal_diterima"]');
    const dokumenLama = form.querySelector('[name="dokumen_lama"][type="checkbox"]');

    const perbaruiBatas = () => {
        if (dokumenLama) {
            tanggalSurat.min = dokumenLama.checked ? '' : tanggalSurat.dataset.tanggalMinimal;
        }
        tanggalSurat.setCustomValidity('');
        if (! dokumenLama && tanggalSurat.value && tanggalSurat.value < tanggalSurat.dataset.tanggalMinimal && tanggalSurat.value !== tanggalSurat.dataset.tanggalAsli) {
            tanggalSurat.setCustomValidity('Tanggal surat keluar harus dalam batas pencatatan, atau tetap menggunakan tanggal asli arsip.');
        }
        if (tanggalDiterima) {
            tanggalDiterima.min = tanggalSurat.value;
        }
    };

    tanggalSurat.addEventListener('input', perbaruiBatas);
    tanggalSurat.addEventListener('change', perbaruiBatas);
    dokumenLama?.addEventListener('change', perbaruiBatas);
    perbaruiBatas();
})();
</script>
