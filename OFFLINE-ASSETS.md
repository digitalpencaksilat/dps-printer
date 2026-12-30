# Aset Offline DPS Printer

Login, panel admin, editor, pratinjau sertifikat, dan cetak laporan memuat aset dari `assets/vendor/`, bukan CDN. Aset sudah disertakan dalam proyek; npm tidak diperlukan untuk menjalankan panel PHP. Jalankan Apache dan MySQL/MariaDB, lalu buka `http://localhost/dps-printer/`. Jika operator memakai perangkat lain, perangkat tersebut tetap harus terhubung ke jaringan lokal dan bisa mengakses alamat XAMPP.

## Inventaris CDN

| CDN sebelumnya | Dependensi lokal | Berkas utama (relatif ke `assets/vendor/`) |
| --- | --- | --- |
| jsDelivr | Bootstrap 5.3.3 | `css/bootstrap.min.css`, `js/bootstrap.bundle.min.js` (termasuk Popper) |
| code.jquery.com | jQuery 3.7.1 | `js/jquery-3.7.1.min.js` |
| cdn.datatables.net | DataTables + Bootstrap 5, 1.13.8 | `js/jquery.dataTables.min.js`, `js/dataTables.bootstrap5.min.js`, `css/dataTables.bootstrap5.min.css` |
| cdn.datatables.net | Responsive + Bootstrap 5, 2.5.0 | `js/dataTables.responsive.min.js`, `js/responsive.bootstrap5.min.js`, `css/responsive.bootstrap5.min.css` |
| cdn.datatables.net | Buttons + Bootstrap 5, 2.4.2 | `js/dataTables.buttons.min.js`, `js/buttons.bootstrap5.min.js`, `js/buttons.html5.min.js`, `js/buttons.print.min.js`, `js/buttons.colVis.min.js`, `css/buttons.bootstrap5.min.css` |
| cdnjs | JSZip 3.10.1 | `js/jszip.min.js` (ekspor Excel) |
| jsDelivr | SweetAlert2 11.26.3 | `js/sweetalert2.all.min.js` |
| cdnjs | Toastr 2.1.4 | `css/toastr.min.css`, `js/toastr.min.js` |
| cdnjs | Font Awesome Free 6.5.2 | `css/all.min.css`, `webfonts/fa-*` |
| Google Fonts | Poppins Latin 300–700, Fontsource 5.2.7 | `css/fonts.css`, `webfonts/poppins-latin-*.woff2` |
| Google Fonts | Oswald Latin 500–700, Fontsource 5.2.8 | `css/fonts.css`, `webfonts/oswald-latin-*.woff2` |

Distribusi lokal berasal dari paket rilis npm dengan versi tetap. Lisensi tersedia di `assets/vendor/licenses/`. Saat memperbarui aset, pertahankan struktur `css/`, `js/`, dan `webfonts/`; terutama jalur relatif font dan urutan pemuatan DataTables serta pluginnya di `application/views/layouts/admin.php`.

## Batas Mode Offline

- QRCode sudah memakai `assets/qrcode/js/qrcode.min.js`. QR dapat dibuat tanpa internet, tetapi membuka tautannya tetap memerlukan akses ke host hasil kejuaraan.
- Font isi sertifikat tetap mengikuti pengaturan layout dan font yang tersedia di perangkat atau worker; berbeda dari font panel.
- Batch PDF tetap membutuhkan Node.js, dependensi `tools/`, serta Chromium Playwright di mesin worker. Instal terlebih dahulu saat internet tersedia; aset panel tidak menggantikan kebutuhan tersebut.
- Untuk uji tanpa internet, gunakan profil browser baru dan putuskan internet atau blokir request eksternal tanpa memblokir `localhost`. Cek login, tabel, ekspor Excel, editor, dan pratinjau cetak.
