{{--
    Kop surat resmi untuk dokumen cetak PDF (PRD Modul 4.8 & Bagian 7).
    Dipakai bersama oleh lembar disposisi dan rekap surat. Nilai instansi
    diambil dari config('saras.kop') agar mudah disesuaikan tanpa ubah markup.

    Catatan: dirender oleh dompdf (bukan browser), jadi CSS-nya sengaja
    sederhana & inline — hindari fitur layout modern (flex/grid). Tata letak
    memakai <table> + unit absolut. Garis ganda di bawah kop (tebal lalu tipis)
    meniru format kop surat dinas resmi.
--}}
@php $kop = config('saras.kop'); @endphp
<table style="width:100%; border-collapse:collapse; border-bottom:3px solid #000;">
    <tr>
        <td style="width:82px; text-align:center; vertical-align:middle; padding:0 4px 8px;">
            {{-- Placeholder logo instansi; dompdf dapat merender <img> bila path diisi nanti. --}}
            <div style="width:70px; height:70px; border:1.5px solid #000; border-radius:50%;
                        text-align:center; line-height:70px; font-size:9px; color:#666;">LOGO</div>
        </td>
        <td style="text-align:center; vertical-align:middle; padding-bottom:8px;">
            <div style="font-size:12px; font-weight:bold; text-transform:uppercase;">{{ $kop['instansi_induk'] }}</div>
            <div style="font-size:17px; font-weight:bold; text-transform:uppercase; letter-spacing:0.5px;">{{ $kop['nama_dinas'] }}</div>
            <div style="font-size:10px; margin-top:3px;">{{ $kop['alamat'] }}</div>
            <div style="font-size:10px;">{{ $kop['kontak'] }}</div>
        </td>
        <td style="width:82px;"></td>
    </tr>
</table>
{{-- Garis tipis kedua: bersama border tebal di atas membentuk garis ganda resmi. --}}
<div style="height:1px; background:#000; margin-top:1.5px; font-size:0; line-height:0;">&nbsp;</div>
