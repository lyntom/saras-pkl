<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Lembar Disposisi #{{ $disposisi->id }}</title>
    <style>
        /* Dokumen dirender dompdf: pakai CSS sederhana & unit absolut (tanpa flex/grid). */
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 12px; color: #000; margin: 0; }
        h1.judul { text-align: center; font-size: 15px; margin: 16px 0 2px; text-transform: uppercase; letter-spacing: 1px; }
        .sub-judul { text-align: center; font-size: 11px; margin: 0 0 14px; color: #333; }
        .sifat { display: inline-block; border: 1px solid #000; padding: 1px 8px; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data td { padding: 3px 6px; vertical-align: top; }
        table.data td.label { width: 150px; color: #333; }
        table.data td.sep { width: 10px; color: #333; }
        .kotak { border: 1px solid #000; padding: 8px 10px; margin-bottom: 10px; }
        .kotak-judul { font-weight: bold; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }
        .instruksi-chip { display: inline-block; border: 1px solid #999; background: #f3f4f6; padding: 4px 8px; margin: 0 4px 6px 0; border-radius: 12px; white-space: normal; word-wrap: break-word; overflow-wrap: break-word; max-width: 95%; }
        .arahan { min-height: 56px; white-space: pre-line; }
        table.ttd { width: 100%; margin-top: 22px; border-collapse: collapse; }
        table.ttd td { width: 50%; vertical-align: top; text-align: center; font-size: 11px; padding: 0 6px; }
        table.ttd .ruang { height: 64px; }
        table.ttd .nama { font-weight: bold; text-decoration: underline; }
        table.ttd .jabatan { color: #333; }
        table.ttd .nip { color: #333; }
        .muted { color: #555; }
        .footer-cetak { margin-top: 18px; font-size: 9px; text-align: right; color: #555; }
    </style>
</head>
<body>
    @include('cetak._kop')

    <h1 class="judul">Lembar Disposisi</h1>
    <p class="sub-judul">
        Sifat: <span class="sifat">{{ $disposisi->suratMasuk->sifat_surat?->label() ?? 'Biasa' }}</span>
    </p>

    {{-- Data surat masuk terkait --}}
    <table class="data">
        <tr>
            <td class="label">Nomor Surat Asal</td><td class="sep">:</td>
            <td>{{ $disposisi->suratMasuk->nomor_surat_asal }}</td>
        </tr>
        <tr>
            <td class="label">Asal Instansi</td><td class="sep">:</td>
            <td>{{ $disposisi->suratMasuk->asal_instansi }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Surat</td><td class="sep">:</td>
            <td>{{ $disposisi->suratMasuk->tanggal_surat->format('d F Y') }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Diterima</td><td class="sep">:</td>
            <td>{{ $disposisi->suratMasuk->tanggal_diterima->format('d F Y') }}</td>
        </tr>
        <tr>
            <td class="label">Perihal</td><td class="sep">:</td>
            <td>{{ $disposisi->suratMasuk->perihal }}</td>
        </tr>
    </table>

    @if ($disposisi->ditanganiLangsung())
        <div class="kotak">
            <div class="kotak-judul">Penanganan Disposisi</div>
            <strong>Ditangani langsung oleh Kadis</strong>
        </div>
    @endif

    {{-- Label instruksi sama dengan pohon disposisi. --}}
    <div class="kotak">
        <div class="kotak-judul">Instruksi / Arahan Pimpinan</div>
        @foreach ($disposisi->labelInstruksi() as $instruksi)
            <span class="instruksi-chip">{{ $instruksi }}</span>
        @endforeach
    </div>

    {{-- Catatan arahan bebas dari pimpinan --}}
    <div class="kotak">
        <div class="kotak-judul">Catatan</div>
        <div class="arahan">{{ $disposisi->catatan_arahan ?? '' }}</div>
    </div>

    {{-- Hasil pelaksanaan: hanya bila node sudah dilaporkan --}}
    @if ($disposisi->laporan)
        <div class="kotak">
            <div class="kotak-judul">Hasil Disposisi</div>
            <div style="white-space: pre-line;">{{ $disposisi->laporan->uraian_hasil }}</div>
            <div class="muted" style="margin-top:6px; font-size:10px;">
                Dilaporkan oleh {{ $disposisi->laporan->dilaporkanOleh?->name ?? '—' }}
            </div>
        </div>
    @endif

    {{-- Blok tanda tangan pemberi & penerima disposisi. Nama digarisbawahi dan
         dilengkapi NIP (bila ada) mengikuti konvensi tanda tangan surat dinas. --}}
    <table class="ttd">
        <tr>
            <td>
                Pemberi Disposisi,
                <div class="ruang"></div>
                <div class="nama">{{ $disposisi->dariUser?->name ?? '—' }}</div>
                <div class="jabatan">{{ $disposisi->dariUser?->jabatan_lengkap ?? $disposisi->dariUser?->role?->label() }}</div>
                @if ($disposisi->dariUser?->nip)
                    <div class="nip">NIP. {{ $disposisi->dariUser->nip }}</div>
                @endif
            </td>
            <td>
                Penerima Disposisi,
                <div class="ruang"></div>
                <div class="nama">{{ $disposisi->kepadaUser?->name ?? '—' }}</div>
                <div class="jabatan">{{ $disposisi->kepadaUser?->jabatan_lengkap ?? $disposisi->kepadaUser?->role?->label() }}</div>
                @if ($disposisi->kepadaUser?->nip)
                    <div class="nip">NIP. {{ $disposisi->kepadaUser->nip }}</div>
                @endif
            </td>
        </tr>
    </table>

    <p class="footer-cetak">Dicetak dari SARAS pada {{ now()->format('d F Y H:i') }} WITA</p>
</body>
</html>
