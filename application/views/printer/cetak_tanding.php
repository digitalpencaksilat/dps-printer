<?php $activeMenu='cetak_tanding'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Printer',
    'title'=>'Cetak Sertifikat Peserta Tanding',
    'description'=>'Cetak sertifikat sebagai peserta atau juara. Teks dapat disesuaikan sebelum mencetak.',
    'actions'=>[['tag'=>'a','href'=>site_url('dashboard'),'label'=>'Kembali','class'=>'btn-outline-secondary']]
], TRUE) ?>

<section class="admin-card">
    <div class="admin-table-wrap">
        <div class="table-shell admin-table-scroller">
            <table class="table admin-table align-middle mb-0 w-100 admin-datatable-export" id="tableCetakTanding">
                <thead><tr><th>Nama</th><th>Kontingen</th><th class="d-none d-md-table-cell">Kategori</th><th class="d-none d-lg-table-cell">Kelas</th><th>Medali</th><th>Nomor</th><th>Status</th><th class="text-end no-export">Aksi</th></tr></thead>
                <tbody>
                <?php foreach($data_peserta_tanding as $p):
                    $kelas = $p->label ? 'Kelas '.$p->label : '-';
                    $showPool = ($p->jenis_perlombaan??'')==='pemasalan' && ($p->nomor_pool??null)!=='' && $p->nomor_pool!==null;
                    $kategoriPeserta = strtoupper(trim('PESERTA '.($p->nama_kategori_usia??'').' '.ucwords((string)($p->jenis_kelamin??'')).($p->label? ' Kelas '.$p->label:'')));
                    $isJuara=false; $medaliLabel=''; $link=site_url('peserta-tanding/sertifikat/'.$p->id_peserta_tanding);
                ?>
                <tr>
                    <td class="fw-semibold text-capitalize"><?= html_escape($p->nama_pendaftar) ?></td>
                    <td class="text-capitalize"><?= html_escape($p->nama_kontingen) ?></td>
                    <td class="d-none d-md-table-cell text-capitalize small"><?= html_escape(($p->nama_kategori_usia??'').' '.($p->jenis_kelamin??'')) ?></td>
                    <td class="d-none d-lg-table-cell"><?= html_escape($kelas) ?> <?php if($showPool): ?><span class="badge bg-info ms-1">Pool <?= html_escape((string)$p->nomor_pool) ?></span><?php endif; ?></td>
                    <td><?= $p->jenis_medali??'–' ? '<span class="medal-badge '.html_escape($p->jenis_medali??'').'">'.html_escape(ucfirst($p->jenis_medali??'')).'</span>' : '<span class="text-muted">—</span>' ?></td>
                    <td><span class="nomor-cell"><?= $p->nomor_sertifikat?'<code class="text-success">'.html_escape($p->nomor_sertifikat).'</code>':'<span class="text-muted">—</span>' ?></span> <?php if(!$p->nomor_sertifikat): ?><button type="button" class="btn btn-sm btn-link p-0 ms-1 btn-generate-nomor" data-jenis="tanding" data-id="<?= (int)$p->id_peserta_tanding ?>" title="Generate nomor"><i class="fa-solid fa-wand-magic-sparkles"></i></button><?php endif; ?></td>
                    <td><?php if(($p->status_sertifikat??'')==='sudah_dicetak'): ?><span class="status-badge success">Dicetak</span><?php else: ?><span class="status-badge neutral">Belum</span><?php endif; ?></td>
                    <td class="text-end no-export">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm admin-action-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Aksi">
                                <i class="fas fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <button type="button" class="dropdown-item" onclick="printSertifikat(this)" data-link="<?= html_escape($link) ?>" data-nama="<?= html_escape(strtoupper($p->nama_pendaftar)) ?>" data-kontingen="<?= html_escape(strtoupper($p->nama_kontingen)) ?>" data-sekolah="<?= html_escape(strtoupper((string)($p->nama_sekolah??''))) ?>" data-nomor="<?= html_escape((string)($p->nomor_sertifikat??'')) ?>" data-kategori="<?= html_escape($kategoriPeserta) ?>">
                                        <i class="fas fa-print me-2 text-muted"></i> Cetak Sertifikat Peserta
                                    </button>
                                </li>
                                <li>
                                    <?= form_open('sertifikat/ubah-status', ['class'=>'d-inline m-0 p-0', 'id'=>'form-status-tanding-'.(int)$p->id_peserta_tanding]) ?>
                                        <input type="hidden" name="jenis_peserta" value="tanding">
                                        <input type="hidden" name="id_peserta" value="<?= (int)$p->id_peserta_tanding ?>">
                                        <input type="hidden" name="status" value="<?= ($p->status_sertifikat??'')==='sudah_dicetak'?'belum_dicetak':'sudah_dicetak' ?>">
                                        <input type="hidden" name="halaman_kembali" value="peserta-tanding">
                                    <?= form_close() ?>
                                    <button type="submit" form="form-status-tanding-<?= (int)$p->id_peserta_tanding ?>" class="dropdown-item">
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
<script>document.addEventListener('DOMContentLoaded',function(){ if(window.jQuery) initPrinterCetakTable('#tableCetakTanding'); });</script>
