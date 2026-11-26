<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Upload Berkas
    |--------------------------------------------------------------------------
    | Batas ukuran file (KB) & tipe MIME yang diizinkan untuk scan/dokumen surat
    | dan lampiran laporan. PRD Modul 4.2/4.4/4.6 & Bagian 7: PDF, maks 5 MB.
    | Catatan: batas ini juga harus <= upload_max_filesize/post_max_size di php.ini.
    */
    'upload' => [
        'max_size_kb' => 5120, // 5 MB
        'mime' => ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'],
    ],

    // Toleransi pencatatan terlambat. Semua tanggal maksimal hari ini (WITA).
    'tanggal_surat' => [
        'masuk_toleransi_tahun' => 2,
        'keluar_toleransi_bulan' => 3,
    ],

    // Agenda mulai hari ini (WITA), dengan toleransi beberapa bulan ke depan.
    'tanggal_undangan' => [
        'toleransi_bulan' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Format Nomor Surat Keluar
    |--------------------------------------------------------------------------
    | Format: {klasifikasi}/{urut}/{kode_bidang}-{instansi}/{bulan_romawi}/{tahun}
    | Contoh:  005/123/KP-DISPERKIM/IX/2026
    |
    | - klasifikasi_default : kode klasifikasi arsip (mis. 005 untuk undangan/umum).
    | - instansi            : penanda instansi yang ikut di komponen kode bidang.
    | - urut_pad            : jumlah digit minimal nomor urut (0 = tanpa padding).
    | - urut_reset_tahunan  : true = nomor urut mulai dari 1 lagi tiap ganti tahun.
    |
    | Referensi format penomoran; nomor surat saat ini diisi manual lewat form.
    */
    'nomor_surat' => [
        'klasifikasi_default' => '005',
        'instansi' => 'DISPERKIM',
        'urut_pad' => 0,
        'urut_reset_tahunan' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifikasi WhatsApp (PRD Modul 4.7)
    |--------------------------------------------------------------------------
    | - driver  : implementasi WaGateway yang dipakai. Untuk sekarang hanya
    |             'dummy' (mencatat ke log, tidak benar-benar mengirim). Provider
    |             asli (mis. Fonnte/Wablas) tinggal ditambah driver baru + entri
    |             di sini, tanpa mengubah pemanggil (WaNotifier).
    | - pengirim: label pengirim yang disisipkan di awal isi pesan.
    |
    | Setiap pengiriman — berhasil atau gagal — selalu dicatat ke tabel wa_logs.
    */
    'wa' => [
        'driver' => env('SARAS_WA_DRIVER', 'dummy'),
        'pengirim' => env('SARAS_WA_PENGIRIM', 'SARAS Disperkim'),

        // Kredensial & endpoint provider asli (dipakai driver 'fonnte').
        // Dikosongkan di scaffold — isi lewat .env saat provider diaktifkan.
        'token' => env('SARAS_WA_TOKEN', ''),
        'endpoint' => env('SARAS_WA_ENDPOINT', 'https://api.fonnte.com/send'),

        // Timeout HTTP pendek (detik): provider yang macet tak boleh menggantung
        // worker. WAJIB tetap kecil (3-5 dtk) saat integrasi provider asli.
        'timeout' => (int) env('SARAS_WA_TIMEOUT', 5),

        // Kirim notifikasi lewat queued job (async) — default true agar request
        // user tak menunggu HTTP provider. Di testing QUEUE_CONNECTION=sync,
        // jadi job tetap jalan inline & wa_logs langsung tercatat.
        'queue' => (bool) env('SARAS_WA_QUEUE', true),

        // --- Anti-banned: rate limiting & proteksi ---

        // Maks pesan per menit via RateLimited job middleware pada queue 'wa'.
        'rate_limit_per_minute' => (int) env('SARAS_WA_RATE_LIMIT', 10),

        // Batas harian: 0 = tidak dibatasi. Dihitung dari wa_logs berhasil hari ini.
        'max_per_day' => (int) env('SARAS_WA_MAX_PER_DAY', 100),

        // Circuit breaker: hentikan pengiriman setelah N kegagalan beruntun selama M menit.
        'circuit_breaker_threshold' => (int) env('SARAS_WA_CB_THRESHOLD', 5),
        'circuit_breaker_cooldown_minutes' => (int) env('SARAS_WA_CB_COOLDOWN', 30),

        // Jeda antar job saat dispatch massal reminder (detik per peserta).
        'stagger_delay_seconds' => (int) env('SARAS_WA_STAGGER_DELAY', 6),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kop Surat & Cetak Dokumen (PRD Modul 4.8)
    |--------------------------------------------------------------------------
    | Identitas instansi yang tampil di kop surat lembar disposisi PDF dan di
    | header rekap. Dibuat configurable agar mudah disesuaikan tanpa mengubah
    | Blade — cukup lewat .env atau nilai default di bawah.
    */
    'kop' => [
        'instansi_induk' => env('SARAS_KOP_INDUK', 'PEMERINTAH KOTA SAMARINDA'),
        'nama_dinas' => env('SARAS_KOP_DINAS', 'DINAS PERUMAHAN DAN KAWASAN PERMUKIMAN'),
        'alamat' => env('SARAS_KOP_ALAMAT', 'Jl. H. Achmad Amins, Kel. Gn. Lingai, Kec. Sungai Pinang, Kota Samarinda, Kalimantan Timur 75117'),
        'kontak' => env('SARAS_KOP_KONTAK', 'Website: perkim.samarindakota.go.id • Email: dinaspkp2019@gmail.com • SMS Pengaduan: 085111302536'),
    ],
];
