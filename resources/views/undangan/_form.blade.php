@php
    // View ini dipakai bersama oleh create & edit. $undangan mungkin null (create).
    $u = $undangan ?? null;

    // Nilai awal jenis pelaksanaan → dipakai JS untuk menampilkan detail daring.
    $jenisValue = old('jenis_pelaksanaan', $u?->jenis_pelaksanaan?->value ?? \App\Enums\JenisPelaksanaan::Offline->value);
@endphp

<x-input-field name="nama_acara" label="Nama Acara" :value="$u?->nama_acara" required />

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <x-input-field name="tanggal_pelaksanaan" label="Tanggal Pelaksanaan" type="date"
                       :value="$u?->tanggal_pelaksanaan?->format('Y-m-d')"
                       :min="\App\Support\BatasTanggalUndangan::hariIni()"
                       :max="\App\Support\BatasTanggalUndangan::maksimal()" required />
        <p class="mt-1 text-xs text-gray-500">Mulai hari ini sampai {{ config('saras.tanggal_undangan.toleransi_bulan', 6) }} bulan ke depan (WITA).</p>
    </div>
    <div>
        {{-- Kolom TIME menyimpan "HH:MM:SS"; input type=time butuh "HH:MM". --}}
        <x-input-field name="waktu_mulai" label="Waktu Mulai (WITA)" type="time"
                       :value="$u ? substr((string) $u->waktu_mulai, 0, 5) : null"
                       min="00:00" max="23:59" step="60" required />
        <p class="mt-1 text-xs text-gray-500">Format 24 jam (00:00–23:59). Jam yang sudah lewat hari ini tetap boleh.</p>
    </div>
</div>

<x-input-field name="tempat_acara" label="Tempat Acara" :value="$u?->tempat_acara" required />

<x-select name="jenis_pelaksanaan" label="Jenis Pelaksanaan" required>
    @foreach ($jenisOptions as $jenis)
        <option value="{{ $jenis->value }}" @selected($jenisValue === $jenis->value)>
            {{ $jenis->label() }}
        </option>
    @endforeach
</x-select>

{{-- Detail daring: wajib untuk online/hybrid. Tampil default; disembunyikan JS bila offline. --}}
<div id="detail-daring" class="space-y-5 rounded-lg border border-gray-200 bg-gray-50 p-4">
    <p class="text-sm font-medium text-gray-700">
        Detail Daring <span class="font-normal text-gray-400">(wajib untuk online/hybrid)</span>
    </p>
    <div class="grid gap-5 sm:grid-cols-2">
        <x-input-field name="nama_platform" label="Nama Platform" :value="$u?->nama_platform" />
        <x-input-field name="link_acara" label="Link Acara" type="url" :value="$u?->link_acara" />
        <x-input-field name="meeting_id" label="Meeting ID" :value="$u?->meeting_id" />
        <x-input-field name="passcode" label="Passcode" :value="$u?->passcode" />
    </div>
</div>

@if ($u)
    @include('undangan._peserta-readonly', ['undangan' => $u])
@else
    @include('undangan._teruskan-ke')
@endif

{{-- Progressive enhancement: sembunyikan detail daring saat offline (tetap jalan tanpa JS). --}}
<script>
    (function () {
        const jenis = document.getElementById('jenis_pelaksanaan');
        const daring = document.getElementById('detail-daring');
        if (!jenis || !daring) return;
        const toggle = () => { daring.style.display = jenis.value === 'offline' ? 'none' : ''; };
        jenis.addEventListener('change', toggle);
        toggle();
    })();
</script>
