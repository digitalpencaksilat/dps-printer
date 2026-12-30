# Changelog

Format versi mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [1.3.1](https://github.com/digitalpencaksilat/dps-printer/compare/v1.3.0...v1.3.1) (2026-12-30)


### Bug Fixes

* seragamkan menu aksi halaman cetak dan perbaiki tombol Pilih Kolom ([63996a4](https://github.com/digitalpencaksilat/dps-printer/commit/63996a40533f59a208c2e568c7d44bd5bfc3514d))

## [1.3.0](https://github.com/digitalpencaksilat/dps-printer/compare/v1.2.0...v1.3.0) (2026-12-30)


### Features

* sertifikat official (cetak satuan, batch PDF, dan penomoran) ([0e25f51](https://github.com/digitalpencaksilat/dps-printer/commit/0e25f5121e0a7b1e607d3bbda21295ccf3375c3d))

## [1.2.0](https://github.com/digitalpencaksilat/dps-printer/compare/v1.1.0...v1.2.0) (2026-12-30)


### Features

* hapus riwayat batch beserta file hasilnya ([d266000](https://github.com/digitalpencaksilat/dps-printer/commit/d2660005f94dce3f4566e08fa6847058fb70c1c2))
* nama ZIP batch berisi tanggal dan jumlah peserta ([d266000](https://github.com/digitalpencaksilat/dps-printer/commit/d2660005f94dce3f4566e08fa6847058fb70c1c2))


### Bug Fixes

* kartu status job hanya menampilkan progress ([d266000](https://github.com/digitalpencaksilat/dps-printer/commit/d2660005f94dce3f4566e08fa6847058fb70c1c2))
* Pilih Semua hanya memilih hasil pencarian ([d266000](https://github.com/digitalpencaksilat/dps-printer/commit/d2660005f94dce3f4566e08fa6847058fb70c1c2))

## [1.1.0](https://github.com/digitalpencaksilat/dps-printer/compare/v1.0.0...v1.1.0) (2026-12-30)


### Features

* generate batch PDF untuk sertifikat dan SPTJM ([ccb2195](https://github.com/digitalpencaksilat/dps-printer/commit/ccb2195ff2d75b4f935b608d35fc5724da08946c))

## 1.0.0 (2026-12-30)

### Features

* Login khusus role `printer` dan dashboard statistik cetak
* Cetak sertifikat Tanding dan Seni dengan QR code
* Editor tata letak dan upload background sertifikat
* Penomoran sertifikat otomatis
* Perolehan medali Tanding dan Seni
* Cetak SPTJM dengan kop surat, tanda tangan, dan cap
* Batch PDF/ZIP melalui worker Playwright
* Aset front-end lokal untuk pemakaian offline
