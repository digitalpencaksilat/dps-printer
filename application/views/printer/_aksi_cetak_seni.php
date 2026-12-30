<button type="button" class="dropdown-item" onclick="printSertifikat(this)"
    data-link="<?= html_escape(site_url('peserta-seni/sertifikat/' . (int) $atlet->id_peserta_seni)) ?>"
    data-nama="<?= html_escape(strtoupper($atlet->nama_pendaftar)) ?>"
    data-kontingen="<?= html_escape(strtoupper($atlet->nama_kontingen)) ?>"
    data-sekolah="<?= html_escape(strtoupper((string) ($atlet->nama_sekolah ?? ''))) ?>"
    data-nomor="<?= html_escape((string) ($atlet->nomor_sertifikat ?? '')) ?>"
    data-kategori="<?= html_escape($kategori_cetak) ?>"><i class="fas fa-print me-2 text-muted"></i> <?= html_escape($label_cetak) ?></button>
