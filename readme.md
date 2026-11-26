# SARAS — Sistem Arsip Surat dan E-Disposisi

Aplikasi arsip surat kedinasan dan e-disposisi Dinas Perumahan dan Kawasan Permukiman Kota Samarinda. Web yang di buat untuk mendigitalisasikan tata kelola administrasi surat masuk, surat keluar dinas, surat undangan, pohon disposisi, pelaporan tindak lanjut tugas, hingga notifikasi pengingat otomatis via WhatasApp.

Proyek dibangun dengan Laravel 13, PHP 8.4, Blade, Tailwind CSS 4, Vite, serta mendukung SQLite dan MySQL.

## Fitur utama

- Pencatatan dan pengarsipan surat masuk dalam bentuk berkas digital.
- Pembuatan dan pengarsipan surat keluar.
- Agenda undangan, pengelolaan peserta, dan konfirmasi kehadiran.
- Disposisi berjenjang dari Kepala Dinas sampai pelaksana.
- Pohon riwayat disposisi agar alur instruksi mudah dilacak.
- Laporan hasil disposisi beserta lampiran.
- Rekap surat masuk dan surat keluar.
- Pengelolaan pengguna, jabatan, status akun, dan reset kata sandi.
- Cetak lembar disposisi dan dokumen laporan.
- Notifikasi WhatsApp otomatis dan pengingat manual.
- Riwayat pengiriman WhatsApp dengan status berhasil atau gagal.
- Dukungan jabatan definitif, Plt., dan Plh.

## Alur aplikasi

Alur disposisi utama:

```text
Arsiparis/Admin mencatat surat masuk
                ↓
Kepala Dinas membuat disposisi awal
                ↓
Sekretaris meneruskan disposisi
                ↓
Kepala Bidang / Kepala Sub Bagian meneruskan disposisi
                ↓
Jafung / Staf mengerjakan dan mengisi laporan hasil
```

Notifikasi WhatsApp dapat dikirim pada saat surat masuk diteruskan, disposisi dibuat atau diteruskan, peserta undangan ditunjuk, peserta diingatkan untuk mengonfirmasi kehadiran, dan penerima disposisi diingatkan untuk mengisi laporan.

## Hak akses pengguna

| Peran | Akses utama |
| --- | --- |
| Admin | Mengelola akun, surat, undangan, rekap, dan log WhatsApp |
| Arsiparis | Mengelola surat masuk/keluar, undangan, rekap, dan log WhatsApp |
| Kepala Dinas | Menerima surat dan membuat disposisi awal |
| Sekretaris | Menerima dan meneruskan disposisi ke Kepala Bidang/Kepala Sub Bagian |
| Kepala Bidang | Meneruskan disposisi ke Jafung/Staf dan memantau laporan |
| Kepala Sub Bagian | Meneruskan disposisi ke Jafung/Staf dan memantau laporan |
| Jafung | Menerima disposisi dan membuat laporan hasil |
| Staf | Menerima disposisi dan membuat laporan hasil |

Plt. dan Plh. menggunakan peran inti yang sama dengan jabatan yang diwakilinya.

## Persyaratan sistem

Pastikan perangkat sudah memiliki:

- PHP 8.4 atau lebih baru beserta ekstensi Laravel yang diperlukan.
- Composer 2.
- Node.js dan npm.
- Git.
- SQLite untuk instalasi lokal bawaan, atau MySQL/MariaDB jika diinginkan.

Untuk pengguna Windows, Laragon dapat dipakai untuk menyediakan PHP, Composer, dan database. Pastikan versi PHP aktif memenuhi persyaratan proyek.

## Clone dan instalasi

### 1. Clone repository

```bash
git clone https://github.com/lyntom/saras-pkl.git
cd saras-pkl
```

### 2. Instalasi otomatis dengan SQLite

File SQLite perlu dibuat sebelum menjalankan skrip setup.

PowerShell:

```powershell
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
composer setup
php artisan db:seed
php artisan storage:link
```

Command Prompt:

```bat
if not exist database\database.sqlite type nul > database\database.sqlite
composer setup
php artisan db:seed
php artisan storage:link
```

Perintah `composer setup` akan memasang dependency PHP, menyalin `.env.example` menjadi `.env`, membuat application key, menjalankan migrasi, memasang dependency frontend, dan membangun aset produksi.

Seeder membuat struktur bidang, daftar instruksi disposisi, dan akun demo. `storage:link` membuat tautan agar dokumen pada public disk dapat diakses aplikasi.

### 3. Instalasi manual

Gunakan cara ini jika ingin menjalankan setiap tahap secara terpisah atau menggunakan MySQL.

```bash
composer install
```

Salin konfigurasi environment:

```powershell
Copy-Item .env.example .env
```

Kemudian jalankan:

```bash
php artisan key:generate
npm install --ignore-scripts
npm run build
php artisan migrate --seed
php artisan storage:link
```

Jika menggunakan SQLite, buat `database/database.sqlite` sebelum menjalankan migrasi.

## Konfigurasi dasar aplikasi

Sesuaikan identitas dan alamat aplikasi pada `.env`:

```env
APP_NAME="SARAS"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Makassar
APP_LOCALE=id
```

Gunakan `APP_DEBUG=false` pada server produksi. Setelah mengubah `.env` pada aplikasi yang sudah berjalan, bersihkan cache konfigurasi dengan `php artisan config:clear`.

## Konfigurasi database

### SQLite

Konfigurasi bawaan `.env.example` memakai SQLite:

```env
DB_CONNECTION=sqlite
```

Laravel akan menggunakan file `database/database.sqlite`.

### MySQL atau MariaDB

Buat database kosong, lalu ubah bagian database pada `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=saras
DB_USERNAME=root
DB_PASSWORD=
```

Setelah itu jalankan:

```bash
php artisan config:clear
php artisan migrate --seed
```

Jangan menjalankan `migrate:fresh` pada database yang sudah berisi data karena seluruh tabel akan dibuat ulang.

## Menjalankan aplikasi

Jalankan seluruh layanan pengembangan dengan:

```bash
composer dev
```

Perintah tersebut menjalankan tiga proses sekaligus:

- server Laravel pada `http://127.0.0.1:8000`;
- Vite untuk aset frontend;
- queue listener untuk antrean `wa` dan `default`.

Queue listener harus tetap berjalan agar notifikasi WhatsApp yang menggunakan antrean dapat diproses. Menjalankan `npm run dev` saja tidak menjalankan server Laravel maupun queue.

Jika ingin menjalankannya pada terminal terpisah:

```bash
php artisan serve
npm run dev
php artisan queue:work --queue=wa,default --tries=0 --timeout=30
```

Setelah layanan aktif, buka `http://127.0.0.1:8000`. Halaman utama akan mengarahkan pengguna ke halaman login.

## Akun demo

Akun demo hanya dibuat oleh seeder saat `APP_ENV` bernilai `local` atau `testing`. Semua akun berikut memakai kata sandi `password`.

| Jabatan | Username |
| --- | --- |
| Administrator | `admin` |
| Arsiparis | `arsiparis` |
| Kepala Dinas | `kadis` |
| Plt. Kepala Dinas | `plt-kadis` |
| Plh. Kepala Dinas | `plh-kadis` |
| Sekretaris | `sekre` |
| Plt. Sekretaris | `plt-sekre` |
| Plh. Sekretaris | `plh-sekre` |
| Kepala Bidang | `kabid` |
| Plt. Kepala Bidang | `plt-kabid` |
| Plh. Kepala Bidang | `plh-kabid` |
| Kepala Sub Bagian | `kasubbag` |
| Plt. Kepala Sub Bagian | `plt-kasubbag` |
| Plh. Kepala Sub Bagian | `plh-kasubbag` |
| Jabatan Fungsional | `jafung` |
| Staf | `staf` |

Form login menerima username atau alamat email. Akun produksi sebaiknya dibuat tanpa menjalankan seeder demo.

Untuk membuat Admin produksi secara interaktif:

```bash
php artisan make:admin
```

Alias berikut juga tersedia:

```bash
php artisan app:create-admin
```

Untuk memulihkan kata sandi Admin melalui console:

```bash
php artisan reset:admin-password admin
```

## Cara menggunakan aplikasi

### 1. Menyiapkan pengguna

1. Login sebagai Admin.
2. Buka menu pengguna.
3. Tambahkan pegawai dan tentukan peran, status jabatan, bidang atau subbagian, serta nomor WhatsApp.
4. Berikan kata sandi awal kepada pengguna melalui saluran yang aman.
5. Pengguna yang kata sandinya dibuat atau direset oleh Admin akan diminta menggantinya setelah login.

### 2. Mencatat surat masuk

1. Login sebagai Arsiparis atau Admin.
2. Buka menu Surat Masuk dan pilih tambah surat.
3. Isi identitas surat, sifat surat, perihal, tanggal, asal instansi, dan unggah dokumen.
4. Pilih pejabat tujuan jika surat akan langsung diteruskan.
5. Simpan surat. Sistem mengarsipkan dokumen dan menjadwalkan notifikasi WhatsApp kepada tujuan.

### 3. Membuat dan meneruskan disposisi

1. Kepala Dinas membuka surat yang diterima lalu membuat disposisi awal.
2. Pilih penerima, instruksi, batas waktu, dan catatan arahan.
3. Penerima membuka kotak disposisi dan dapat meneruskannya sesuai rantai jabatan.
4. Setiap disposisi baru atau penerusan akan menjadwalkan notifikasi untuk penerima berikutnya.
5. Pohon disposisi menampilkan seluruh jalur dan status tindak lanjut.

### 4. Mengisi laporan hasil

1. Jafung atau Staf membuka disposisi yang diterima.
2. Pilih buat laporan hasil.
3. Isi uraian hasil pekerjaan dan tambahkan lampiran bila diperlukan.
4. Simpan laporan untuk menyelesaikan tindak lanjut disposisi.
5. Pengirim disposisi dapat mengirim pengingat selama laporan belum tersedia.

### 5. Mengelola undangan

1. Arsiparis atau Admin membuat agenda dari surat masuk atau membuat undangan mandiri.
2. Tentukan waktu, tempat, pejabat tujuan, dan data acara.
3. Pejabat yang ditunjuk dapat mengelola peserta undangan.
4. Peserta baru memperoleh notifikasi dan dapat mengonfirmasi kehadiran melalui menu Undangan Saya.
5. Arsiparis atau Admin dapat mengirim pengingat kepada seluruh peserta yang belum melakukan konfirmasi selama waktu acara belum lewat.

### 6. Surat keluar dan rekap

Arsiparis atau Admin dapat mencatat surat keluar beserta dokumen digitalnya. Menu rekap digunakan untuk menyaring data surat masuk dan surat keluar serta mencetak atau mengekspor hasil sesuai fitur yang tersedia pada halaman.

## Notifikasi WhatsApp

### Mode dummy untuk pengembangan

Konfigurasi bawaan menggunakan driver `dummy`:

```env
SARAS_WA_DRIVER=dummy
SARAS_WA_QUEUE=true
```

Mode ini tidak mengirim pesan ke WhatsApp. Pesan dianggap berhasil, dicatat pada tabel `wa_logs`, dan ditulis ke `storage/logs/laravel.log`. Gunakan mode ini untuk pengembangan dan pengujian alur tanpa memakai token atau kuota provider.

Untuk melihat log aplikasi:

```powershell
Get-Content storage/logs/laravel.log -Wait
```

### Mengaktifkan Fonnte

1. Siapkan akun dan perangkat pada Fonnte.
2. Ambil token perangkat dari dashboard Fonnte.
3. Ubah konfigurasi `.env`:

```env
SARAS_WA_DRIVER=fonnte
SARAS_WA_TOKEN=isi_token_perangkat_fonnte
SARAS_WA_ENDPOINT=https://api.fonnte.com/send
SARAS_WA_TIMEOUT=5
SARAS_WA_PENGIRIM="SARAS Disperkim"
SARAS_WA_QUEUE=true
```

4. Bersihkan cache konfigurasi:

```bash
php artisan config:clear
```

5. Pastikan queue berjalan melalui `composer dev` atau worker terpisah:

```bash
php artisan queue:work --queue=wa,default --tries=0 --timeout=30
```

Jangan memasukkan token Fonnte ke source code atau membagikan file `.env`.

### Format nomor WhatsApp

Nomor Indonesia akan dinormalisasi ke format `62xxxxxxxxxx`. Form menerima format umum seperti:

```text
081234567890
+62 812-3456-7890
6281234567890
```

Nomor yang kosong atau tidak valid tidak dikirim dan akan tercatat sebagai gagal pada log WhatsApp.

### Pemicu notifikasi

| Peristiwa | Penerima | Jenis |
| --- | --- | --- |
| Surat masuk diteruskan | Pejabat tujuan | Otomatis |
| Disposisi dibuat atau diteruskan | Penerima disposisi | Otomatis |
| Undangan dibuat atau peserta baru ditambahkan | Pejabat/peserta undangan | Otomatis |
| Peserta belum mengonfirmasi kehadiran | Peserta yang masih menunggu | Manual melalui tombol pengingat |
| Laporan disposisi belum diisi | Penerima disposisi | Manual oleh pengirim disposisi |

Untuk surat bersifat `RAHASIA`, isi WhatsApp tidak menyertakan perihal maupun catatan arahan.

### Proteksi pengiriman

Konfigurasi berikut mengendalikan antrean dan proteksi pengiriman:

```env
SARAS_WA_RATE_LIMIT=10
SARAS_WA_MAX_PER_DAY=100
SARAS_WA_CB_THRESHOLD=5
SARAS_WA_CB_COOLDOWN=30
SARAS_WA_STAGGER_DELAY=6
```

- `SARAS_WA_RATE_LIMIT`: jumlah maksimum job WhatsApp per menit.
- `SARAS_WA_MAX_PER_DAY`: batas pesan berhasil per hari; isi `0` untuk menonaktifkan batas.
- `SARAS_WA_CB_THRESHOLD`: jumlah kegagalan beruntun sebelum circuit breaker aktif.
- `SARAS_WA_CB_COOLDOWN`: lama penghentian sementara dalam menit.
- `SARAS_WA_STAGGER_DELAY`: jeda antarpesan saat mengirim pengingat massal.

Setiap percobaan pengiriman disimpan pada riwayat log WhatsApp. Kegagalan provider tidak membatalkan penyimpanan surat, disposisi, undangan, atau laporan.

Untuk debugging tanpa antrean, ubah sementara:

```env
SARAS_WA_QUEUE=false
```

Lalu jalankan `php artisan config:clear`. Pesan akan diproses pada request yang sama, sehingga mode ini sebaiknya hanya dipakai saat pengembangan.

## Berkas unggahan

Berkas disimpan pada disk `public`. Batas bawaan unggahan adalah 5 MB dengan tipe:

```text
pdf, jpg, jpeg, png, webp, doc, docx, xls, xlsx
```

Jika unggahan gagal karena ukuran, pastikan nilai `upload_max_filesize` dan `post_max_size` pada `php.ini` juga minimal 5 MB, lalu mulai ulang layanan PHP.

## Perintah pengembangan

```bash
# Menjalankan aplikasi, queue, dan Vite
composer dev

# Menjalankan seluruh pengujian
composer test

# Menjalankan pengujian tertentu
php artisan test --filter=WaAntiBannedTest

# Merapikan format kode PHP
vendor/bin/pint

# Membersihkan cache setelah mengubah .env
php artisan optimize:clear
```

Pengujian menggunakan SQLite in-memory, queue sinkron, dan driver WhatsApp dummy sehingga tidak memerlukan database atau provider eksternal.

## Masalah umum

### Database SQLite tidak ditemukan

Buat file database lalu jalankan migrasi:

```powershell
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
php artisan migrate --seed
```

### Aset tampilan tidak muncul

```bash
npm install --ignore-scripts
npm run build
```

Saat pengembangan, pastikan `npm run dev` atau `composer dev` masih berjalan.

### Dokumen unggahan tidak dapat dibuka

```bash
php artisan storage:link
```

Periksa juga izin tulis pada direktori `storage` dan `bootstrap/cache`.

### Notifikasi WhatsApp tidak terkirim

Periksa hal berikut:

1. `SARAS_WA_DRIVER` sudah bernilai `fonnte` untuk pengiriman sungguhan.
2. `SARAS_WA_TOKEN` terisi dan perangkat Fonnte aktif.
3. Nomor pengguna valid dan akun pengguna berstatus aktif.
4. Queue worker untuk antrean `wa` sedang berjalan.
5. Cache konfigurasi sudah dibersihkan setelah `.env` diubah.
6. Batas harian atau circuit breaker belum aktif.
7. Riwayat WhatsApp dan `storage/logs/laravel.log` tidak menunjukkan kesalahan provider.

Jika banyak job gagal dan masuk tabel `failed_jobs`, lihat detailnya dengan:

```bash
php artisan queue:failed
```

Setelah penyebabnya diperbaiki, job dapat dicoba kembali dengan:

```bash
php artisan queue:retry all
```

## Catatan produksi

- Gunakan `APP_ENV=production` dan `APP_DEBUG=false`.
- Buat Admin dengan `php artisan make:admin`; seeder demo tidak membuat akun saat environment production.
- Gunakan proses manager seperti Supervisor atau systemd agar queue worker selalu aktif.
- Jalankan backup database dan direktori `storage/app/public` secara berkala.
- Gunakan HTTPS dan simpan `.env` hanya pada server.
- Sesuaikan identitas kop surat dan pengaturan lain melalui `.env` serta `config/saras.php`.
