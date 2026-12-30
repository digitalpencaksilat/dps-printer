<div align="center">

<img src="assets/img/logo-digital-pencak-silat.png" alt="Logo Digital Pencak Silat" width="160">

# 🥋 DPS Printer

**Stasiun cetak sertifikat dan SPTJM untuk kejuaraan pencak silat**

<!-- x-release-please-start-version -->
![Versi](https://img.shields.io/static/v1?label=versi&message=1.3.1&color=C60000)
<!-- x-release-please-end -->
![PHP](https://img.shields.io/badge/PHP-7.3-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-3.1.13-EF4223?logo=codeigniter&logoColor=white)
![Offline](https://img.shields.io/badge/offline-ready-C5A017)
![Lisensi](https://img.shields.io/badge/lisensi-proprietary-555555)

[Fitur](#-fitur) •
[Arsitektur](#-arsitektur) •
[Instalasi](#-instalasi) •
[Konfigurasi](#-konfigurasi) •
[Batch PDF](#-worker-batch-pdf) •
[Rilis](#-versioning--rilis)

</div>

---

Aplikasi mandiri untuk operator cetak, terpisah dari `dps` tetapi memakai database yang sama. Antarmukanya mengikuti tema `dps-ci4` (merah `#C60000`, emas `#C5A017`).

## ✨ Fitur

| | Fitur | Keterangan |
|---|---|---|
| 🔐 | **Login printer** | Khusus role `printer` dari tabel `admin` |
| 📊 | **Dashboard** | Statistik cetak, preview background, domain QR, suffix dan penomoran |
| 🏅 | **Sertifikat** | Tanding dan Seni, A4 landscape, modal edit sebelum cetak, QR code |
| 🎨 | **Editor tata letak** | Atur posisi, ukuran font, perataan, dan tampilan; anti-konflik lewat revision check |
| 🥇 | **Perolehan medali** | Daftar, tambah, hapus, dan ubah status sertifikat |
| 📝 | **SPTJM** | A4 portrait dengan kop surat, tanda tangan, cap, dan poin pernyataan |
| 📦 | **Batch PDF / ZIP** | Diproses worker Node.js + Playwright |
| 📴 | **Mode offline** | Aset panel disimpan lokal, lihat [Aset Offline](OFFLINE-ASSETS.md) |

## 🏗 Arsitektur

```mermaid
flowchart LR
    Op([Operator]) --> Web[DPS Printer<br/>CodeIgniter 3]
    Web <--> DB[(Database event<br/>bersama dps)]
    DPS[Aplikasi dps] <--> DB
    Web -->|antrean job| Queue[/application/cache/print_batch_jobs/]
    Queue --> Worker[Worker Node.js<br/>Playwright]
    Worker --> Out[/PDF / ZIP/]
    Web -->|unduh| Out
```

> [!WARNING]
> Database dipakai bersama. Perubahan status, nomor, medali, dan pengaturan **langsung memengaruhi data live `dps`**.

## 🚀 Instalasi

**Kebutuhan:** XAMPP (Apache, PHP 7.3, MariaDB) dan database event dari proyek `dps`. Node.js 18+ hanya untuk batch PDF.

1. Clone ke folder `htdocs`:
   ```bash
   git clone https://github.com/digitalpencaksilat/dps-printer.git
   cd dps-printer
   ```
2. Siapkan database event (skema dasar ada di `dps/db/`).
3. Untuk database lama, **buat cadangan**, lalu jalankan [`database/add_participant_sptjm.sql`](database/add_participant_sptjm.sql) untuk menambah kolom SPTJM. Jangan impor ulang skema penuh.
4. Siapkan encryption key:
   ```bash
   cp application/config/encryption_key.local.example.php application/config/encryption_key.local.php
   php -r "echo bin2hex(random_bytes(32));"   # tempel hasilnya ke file tadi
   ```
5. Beri akun Apache akses tulis ke `application/cache/sessions/`, `application/cache/print_batch_jobs/`, `application/logs/`, dan `uploads/`.
6. Buka `http://localhost/dps-printer/login` dan masuk dengan akun role `printer`. Ganti password bawaan sebelum dipakai di event.
7. Upload background sertifikat lewat dashboard. File ini sengaja tidak disimpan di repository.

## ⚙ Konfigurasi

| Apa | Di mana |
|---|---|
| Nama database dan kredensial | `application/config/database.php` (default `db_bekasipremier`) |
| Profil kejuaraan | `application/config/pendaftaran/profil_kejuaraan.php` |
| Brand | `application/config/brand.php` |
| Encryption key | `application/config/encryption_key.local.php` atau env `DPS_ENCRYPTION_KEY` |
| Mode produksi | env Apache `CI_ENV=production` |

### Passcode reset nomor

Buat `application/config/scoring/security.php` (tidak ikut git):

```php
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$config['pass_code'] = 'ganti-dengan-passcode-anda';
```

Reset nomor **sertifikat** memerlukan file ini. Reset nomor **SPTJM** juga bisa memakai env Apache `DPS_SPTJM_RESET_PASSCODE`.

### Upload background

PNG maksimal 3000 KB. Set `upload_max_filesize` minimal `3M` dan `post_max_size` lebih besar (misalnya `4M`), lalu restart Apache. Jangan gunakan `chmod 777`.

| Sistem | Cara memberi izin tulis |
|---|---|
| macOS | `chmod +a "daemon allow list,search,add_file,delete_child" uploads/sertifikat` |
| Windows | Properties → Security → beri Modify ke akun Apache |
| Linux | `setfacl -m u:www-data:rwx uploads/sertifikat` |

Sesuaikan nama akun jika worker Apache Anda berbeda.

## 📝 SPTJM

1. Di **Pengaturan SPTJM**, isi identitas penanggung jawab, tanggal, dan suffix.
2. Pilih PNG kop A4 (rasio 210:297), tanda tangan, dan cap. Tanda tangan dan cap sebaiknya transparan.
3. Atur margin, posisi, lebar gambar, dan opasitas cap. Pratinjau memakai data contoh dan tidak mengambil nomor surat.
4. Ubah judul, kalimat, dan poin di **Kata-kata Surat** serta **Poin Pernyataan**. `{nama_kejuaraan}` diganti otomatis.
5. Klik **Simpan Pengaturan**, lalu buka **SPTJM** dari aksi peserta atau pemenang.

Membuka tinjauan tidak mengambil nomor. Klik cetak mengambil nomor bila belum ada; status ditandai manual. Cetak ulang memakai nomor lama dan profil terbaru. Reset menghapus semua nomor SPTJM sehingga nomor lama bisa terpakai lagi, tanpa mengubah status cetak atau nomor sertifikat. Cetak sampai tepi memerlukan printer dengan mode borderless.

## 🧑‍💼 Sertifikat official

Untuk database event yang sudah ada, cadangkan lalu jalankan `database/add_official_certificate.sql` (menambah `nomor_sertifikat` dan `status_sertifikat` pada tabel `official`).

1. Di Dashboard, isi **Suffix Nomor Official**. Suffix ini harus berbeda dari suffix atlet; urutan official dihitung sendiri mulai `0001`.
2. Cetak satuan lewat **Sertifikat Peserta → Official**, atau sekaligus lewat **Generate Batch → Sertifikat Official**.

Background dan tata letak sama dengan sertifikat atlet, baris kategori berisi **OFFICIAL**, tanpa QR Code. Official yang namanya belum diisi (misalnya `-`) tidak bisa dicetak atau diberi nomor. Setelah memperbarui aplikasi, restart worker batch PDF.

## 📦 Worker batch PDF

Satu worker melayani sertifikat dan SPTJM (macOS dan Linux). Lakukan instalasi selagi ada internet bila event berjalan offline.

```bash
cd tools
npm install                  # sekaligus memasang Chromium Playwright
sh setup-permissions.sh      # sekali saja: izin bersama untuk Apache dan worker
npm run print-batch:worker   # biarkan berjalan berdampingan dengan Apache
```

Lalu buka menu **Generate Batch → Sertifikat**, **Sertifikat Official**, atau **SPTJM**. Panduan dan status worker tampil di kedua halaman.

- Antrean ada di `application/cache/print_batch_jobs/`, hasil di `uploads/print-batch/` (tertutup dari web). Lokasi hasil bisa dipindah dengan env `DPS_PRINT_BATCH_STORAGE` pada Apache **dan** worker.
- Generate batch mengambil nomor sertifikat atau SPTJM bagi peserta yang belum punya. Status cetak SPTJM tetap ditandai manual.

## 🗺 Route utama

| Route | Fungsi |
|---|---|
| `/login`, `/logout`, `/dashboard` | Autentikasi dan ringkasan |
| `/sertifikat/peserta-tanding`, `/sertifikat/peserta-seni` | Cetak sertifikat |
| `/perolehan-medali-tanding`, `/perolehan-medali-seni` | Medali |
| `/sertifikat/official`, `/generate-sertifikat-official` | Cetak dan batch sertifikat official |
| `/pengaturan-tata-letak` | Editor sertifikat |
| `/generate-sertifikat`, `/sptjm/generate` | Batch PDF/ZIP |
| `/sptjm/pengaturan`, `/sptjm/peserta-tanding`, `/sptjm/peserta-seni` | SPTJM |

Daftar lengkap: [`application/config/routes.php`](application/config/routes.php).

## 📁 Struktur

```
application/   controller, model, view, library CI3
assets/        CSS, JS, gambar, vendor lokal
database/      migrasi SQL manual
system/        core CodeIgniter 3
tools/         worker batch PDF (Node.js)
uploads/       file unggahan (tidak ikut git)
```

## 🏷 Versioning & rilis

Memakai [Semantic Versioning](https://semver.org/lang/id/) dan [release-please](https://github.com/googleapis/release-please). Tulis commit dengan format [Conventional Commits](https://www.conventionalcommits.org/id/):

| Commit | Contoh | Versi |
|---|---|---|
| `fix:` | `fix: perbaiki posisi QR` | 1.0.0 → 1.0.**1** |
| `feat:` | `feat: cetak ID card` | 1.0.0 → 1.**1**.0 |
| `feat!:` | `feat!: ubah skema database` | 1.0.0 → **2**.0.0 |

Setelah push ke `main` yang berisi `feat:` atau `fix:`, workflow membuat **Release PR** dan langsung me-merge-nya, lalu membuat tag, GitHub Release, serta memperbarui `CHANGELOG.md` dan `VERSION`. Jalankan `git pull` sebelum commit berikutnya.

## 📄 Lisensi

Proprietary © 2026 Digital Pencak Silat. Lihat [LICENSE](LICENSE).
