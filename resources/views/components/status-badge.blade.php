@props(['status'])

@php
    // Terima enum StatusSurat maupun string; ambil value & label yang aman.
    $value = $status instanceof \BackedEnum ? $status->value : $status;
    $label = is_object($status) && method_exists($status, 'label') ? $status->label() : ucfirst((string) $value);

    $warna = match ($value) {
        'baru', 'diteruskan' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'proses', 'ditindaklanjuti', 'menunggu_konfirmasi' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'selesai', 'menghadiri', 'berhasil', 'aktif' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'tidak_menghadiri', 'alpa', 'gagal', 'nonaktif' => 'bg-red-50 text-red-700 ring-red-200',
        // Sifat surat (Fase 2): dibedakan agar Penting/Rahasia/Sangat Segera menonjol di arsip.
        'biasa' => 'bg-slate-50 text-slate-600 ring-slate-200',
        'penting' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'rahasia' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'sangat_segera' => 'bg-red-100 text-red-800 ring-red-300',
        default => 'bg-gray-50 text-gray-700 ring-gray-200',
    };
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $warna }}">
    {{ $label }}
</span>
