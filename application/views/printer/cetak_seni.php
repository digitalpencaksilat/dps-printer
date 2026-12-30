<?php $activeMenu='cetak_seni'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Printer',
    'title'=>'Cetak Sertifikat Peserta Seni',
    'description'=>'Cetak sertifikat seni.',
    'actions'=>[['tag'=>'a','href'=>site_url('dashboard'),'label'=>'Kembali','class'=>'btn-outline-secondary']]
], TRUE) ?>

<section class="admin-card">
    <div class="admin-table-wrap">
        <div class="table-shell admin-table-scroller">
            <table class="table admin-table align-middle mb-0 w-100 admin-datatable-export" id="tableCetakSeni">
                <thead><tr><th>Nama</th><th>Kontingen</th><th class="d-none d-md-table-cell">Kategori</th><th class="d-none d-lg-table-cell">Seni</th><th>Medali</th><th>Nomor</th><th>Status</th><th class="text-end no-export">Aksi</th></tr></thead>
                <tbody>
                <?php foreach($data_peserta_seni as $p):
                    $kategoriPeserta=strtoupper(trim('PESERTA '.($p->nama_kategori_usia??'').' '.ucwords((string)($p->jenis_kelamin??'')).' SENI '.ucwords((string)($p->jenis_seni??'').' '.(string)($p->nama_seni??''))));
                ?>
                <tr>
                    <td class="fw-semibold text-capitalize"><?= html_escape($p->nama_pendaftar) ?></td>
                    <td class="text-capitalize"><?= html_escape($p->nama_kontingen) ?></td>
                    <td class="d-none d-md-table-cell small"><?= html_escape(($p->nama_kategori_usia??'').' '.($p->jenis_kelamin??'')) ?></td>
                    <td class="d-none d-lg-table-cell"><?= html_escape(ucwords((string)($p->jenis_seni??'').' '.(string)($p->nama_seni??''))) ?></td>
                    <td><?= $p->jenis_medali??'–' ? '<span class="medal-badge '.html_escape($p->jenis_medali??'').'">'.html_escape(ucfirst($p->jenis_medali??'')).'</span>' : '—' ?></td>
                    <td><span class="nomor-cell"><?= $p->nomor_sertifikat?'<code class="text-success">'.html_escape($p->nomor_sertifikat).'</code>':'<span class="text-muted">—</span>' ?></span> <?php if(!$p->nomor_sertifikat): ?><button type="button" class="btn btn-sm btn-link p-0 ms-1 btn-generate-nomor" data-jenis="seni" data-id="<?= (int)$p->id_peserta_seni ?>"><i class="fa-solid fa-wand-magic-sparkles"></i></button><?php endif; ?></td>
                    <td><?= ($p->status_sertifikat??'')==='sudah_dicetak'?'<span class="status-badge success">Dicetak</span>':'<span class="status-badge neutral">Belum</span>' ?></td>
                    <td class="text-end no-export">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm admin-action-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Aksi">
                                <i class="fas fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <?= $this->load->view('printer/_aksi_cetak_seni', ['atlet' => $p, 'label_cetak' => 'Cetak Sertifikat Peserta', 'kategori_cetak' => $kategoriPeserta], TRUE) ?>
                                </li>
                                <li>
                                    <?= form_open('sertifikat/ubah-status', ['class'=>'d-inline m-0 p-0', 'id'=>'form-status-seni-'.(int)$p->id_peserta_seni]) ?>
                                        <input type="hidden" name="jenis_peserta" value="seni">
                                        <input type="hidden" name="id_peserta" value="<?= (int)$p->id_peserta_seni ?>">
                                        <input type="hidden" name="status" value="<?= ($p->status_sertifikat??'')==='sudah_dicetak'?'belum_dicetak':'sudah_dicetak' ?>">
                                        <input type="hidden" name="halaman_kembali" value="peserta-seni">
                                    <?= form_close() ?>
                                    <button type="submit" form="form-status-seni-<?= (int)$p->id_peserta_seni ?>" class="dropdown-item">
                                        <i class="fas fa-check-double me-2 text-muted"></i> <?= ($p->status_sertifikat??'')==='sudah_dicetak'?'Tandai Belum Dicetak':'Tandai Sudah Dicetak' ?>
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?= $this->load->view('printer/_modal_cetak', [], TRUE) ?>
<script>
window.PRINTER_GENERATE_URL='<?= site_url('generate-nomor-sertifikat') ?>';
window.CSRF_NAME='<?= $this->security->get_csrf_token_name() ?>';
window.CSRF_HASH='<?= $this->security->get_csrf_hash() ?>';
</script>
<script src="<?= base_url('assets/js/admin/printer-cetak.js') ?>"></script>
<script>document.addEventListener('DOMContentLoaded',function(){ initPrinterCetakTable&&initPrinterCetakTable('#tableCetakSeni'); });</script>
