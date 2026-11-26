<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Surat Masuk — {{ $periode }}</title>
    <style>
        /* Dirender dompdf: CSS sederhana, layout berbasis <table>, tanpa flex/grid. */
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #000; margin: 0; }
        h1.judul { text-align: center; font-size: 14px; margin: 16px 0 2px; text-transform: uppercase; letter-spacing: 0.5px; }
        .sub-judul { text-align: center; font-size: 11px; margin: 0 0 14px; color: #333; }
        table.rekap { width: 100%; border-collapse: collapse; }
        table.rekap th, table.rekap td { border: 1px solid #666; padding: 4px 5px; vertical-align: top; }
        table.rekap th { background: #e5e5e5; font-size: 9px; text-transform: uppercase; letter-spacing: 0.3px; }
        table.rekap tbody td { font-size: 10px; }
        .muted { color: #555; }
        .kosong { text-align: center; padding: 20px; color: #666; }
        .total { margin-top: 10px; font-size: 10px; }
        table.ttd-rekap { width: 100%; margin-top: 8px; border-collapse: collapse; }
        table.ttd-rekap td { vertical-align: top; font-size: 11px; }
        table.ttd-rekap .kanan { width: 42%; text-align: center; }
        table.ttd-rekap .ruang { height: 60px; }
        table.ttd-rekap .nama { font-weight: bold; text-decoration: underline; }
        .dicetak { margin-top: 10px; font-size: 9px; color: #555; }
    </style>
</head>
<body>
    @include('cetak._kop')

    <h1 class="judul">Rekapitulasi Surat Masuk</h1>
    <p class="sub-judul">Periode: {{ $periode }}</p>

    <table class="rekap">
        <thead>
            <tr>
                <th style="width:26px;">No</th>
                <th>Nomor Surat Asal</th>
                <th>Asal Instansi</th>
                <th>Perihal</th>
                <th>Kategori</th>
                <th>Tgl Surat</th>
                <th>Tgl Diterima</th>
                <th>Status</th>
                <th>Diteruskan Ke</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($suratMasuks as $surat)
                <tr>
                    <td style="text-align:center;">{{ $loop->iteration }}</td>
                    <td>{{ $surat->nomor_surat_asal }}</td>
                    <td>{{ $surat->asal_instansi }}</td>
                    <td>{{ $surat->perihal }}</td>
                    <td>{{ $surat->kategori->label() }}</td>
                    <td style="white-space:nowrap;">{{ $surat->tanggal_surat->format('d/m/Y') }}</td>
                    <td style="white-space:nowrap;">{{ $surat->tanggal_diterima->format('d/m/Y') }}</td>
                    <td>{{ $surat->status->label() }}</td>
                    <td>{{ $surat->diteruskanKe?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="kosong">Tidak ada data pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="total muted">Total: {{ $suratMasuks->count() }} surat</p>

    {{-- Blok tanda tangan petugas yang mencetak rekap (rata kanan). --}}
    <table class="ttd-rekap">
        <tr>
            <td></td>
            <td class="kanan">
                Samarinda, {{ now()->format('d F Y') }}<br>
                {{ auth()->user()?->jabatan_lengkap ?? auth()->user()?->role?->label() }},
                <div class="ruang"></div>
                <span class="nama">{{ auth()->user()?->name ?? '—' }}</span>
                @if (auth()->user()?->nip)<br>NIP. {{ auth()->user()->nip }}@endif
            </td>
        </tr>
    </table>

    <p class="dicetak">Dicetak dari SARAS pada {{ now()->format('d F Y H:i') }} WITA</p>
</body>
</html>
