<?php $activeMenu='perolehan_tanding'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Sertifikat Pemenang',
    'title'=>'Sertifikat Pemenang Tanding',
    'description'=>'Kelola juara tanding. Cetak sertifikat juara via modal agar bisa edit teks sebelum cetak.',
    'actions'=>[['tag'=>'button','label'=>'Tambah Juara','class'=>'btn-admin-brand','attrs'=>['data-bs-toggle'=>'modal','data-bs-target'=>'#modalTambahTanding']]]
], TRUE) ?>

<section class="admin-card">
    <div class="admin-table-wrap">
        <div class="table-shell admin-table-scroller">
            <table class="table admin-table align-middle mb-0 w-100 admin-datatable-export" id="tableMedaliTanding">
                <thead><tr><th>Nama</th><th>Kontingen</th><th>Kategori</th><th>Kelas</th><th>Medali</th><th>Nomor Sertifikat</th><th>Status</th><th class="text-end no-export">Aksi</th></tr></thead>
                <tbody>
                <?php foreach($data_perolehan_medali_tanding as $r):
                    $kelas = $r->label ?? '-';
                    $showPool = ($r->jenis_perlombaan??'')==='pemasalan' && ($r->nomor_pool??null)!=='' && $r->nomor_pool!==null;
                    $peringkat = ['emas'=>'I','perak'=>'II','perunggu'=>'III'];
                    $medLabel = $peringkat[$r->jenis_medali] ?? '';
                    $kategoriJuara = strtoupper(trim('JUARA '.$medLabel.' TANDING '.($r->jenis_kelamin??'').' '.($r->nama_kategori_usia??'').($r->label?' Kelas '.$r->label:'')));
                    $kategoriJuara .= $showPool ? ' Pool '.$r->nomor_pool : '';
                    $link = site_url('peserta-tanding/sertifikat/'.$r->id_peserta_tanding);
                ?>
                <tr>
                    <td class="fw-semibold"><?= html_escape($r->nama_pendaftar ?? '-') ?></td>
                    <td><?= html_escape($r->nama_kontingen ?? '-') ?></td>
                    <td class="small"><?= html_escape(($r->nama_kategori_usia??'').' '.($r->jenis_kelamin??'')) ?></td>
                    <td><?= html_escape($kelas) ?> <?= isset($r->nomor_pool) && $r->nomor_pool!=='' ? '<span class="badge bg-info">Pool '.html_escape($r->nomor_pool).'</span>' : '' ?></td>
                    <td><span class="medal-badge <?= html_escape($r->jenis_medali) ?>"><?= html_escape(ucfirst($r->jenis_medali)) ?></span></td>
                    <td><?= $r->nomor_sertifikat?'<code>'.html_escape($r->nomor_sertifikat).'</code>':'—' ?></td>
                    <td><?= ($r->status_sertifikat??'')==='sudah_dicetak'?'<span class="status-badge success">Dicetak</span>':'<span class="status-badge neutral">Belum</span>' ?></td>
                    <td class="text-end no-export">
                        <div class="dropdown">
                            <button class="btn btn-sm admin-action-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Aksi">
                                <i class="fas fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <button type="button" class="dropdown-item" onclick="printSertifikat(this)"
                                        data-link="<?= html_escape($link) ?>"
                                        data-nama="<?= html_escape(strtoupper($r->nama_pendaftar ?? '')) ?>"
                                        data-kontingen="<?= html_escape(strtoupper($r->nama_kontingen ?? '')) ?>"
                                        data-sekolah="<?= html_escape(strtoupper((string)($r->nama_sekolah ?? ''))) ?>"
                                        data-nomor="<?= html_escape((string)($r->nomor_sertifikat ?? '')) ?>"
                                        data-kategori="<?= html_escape($kategoriJuara) ?>">
                                        <i class="fas fa-print me-2 text-muted"></i> Cetak Sertifikat Juara <?= html_escape($medLabel) ?>
                                    </button>
                                </li>
                                <li>
                                    <?= form_open('sertifikat/ubah-status', ['class'=>'d-inline m-0 p-0', 'id'=>'form-status-'.$r->id_perolehan_medali_tanding]) ?>
                                        <input type="hidden" name="jenis_peserta" value="tanding">
                                        <input type="hidden" name="id_peserta" value="<?= (int)$r->id_peserta_tanding ?>">
                                        <input type="hidden" name="status" value="<?= ($r->status_sertifikat==='sudah_dicetak')?'belum_dicetak':'sudah_dicetak' ?>">
                                        <input type="hidden" name="halaman_kembali" value="juara-tanding">
                                    <?= form_close() ?>
                                    <button type="submit" form="form-status-<?= $r->id_perolehan_medali_tanding ?>" class="dropdown-item">
                                        <i class="fas fa-check-double me-2 text-muted"></i> <?= ($r->status_sertifikat==='sudah_dicetak')?'Tandai Belum Dicetak':'Tandai Sudah Dicetak' ?>
                                    </button>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <?= form_open('perolehan-medali-tanding/delete/'.$r->id_perolehan_medali_tanding, ['class'=>'m-0 p-0', 'id'=>'form-delete-'.$r->id_perolehan_medali_tanding, 'onsubmit'=>"return confirm('Hapus data juara ini?')"]) ?>
                                    <?= form_close() ?>
                                    <button type="submit" form="form-delete-<?= $r->id_perolehan_medali_tanding ?>" class="dropdown-item text-danger">
                                        <i class="fas fa-trash me-2"></i> Hapus Juara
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

<div class="modal fade" id="modalTambahTanding" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <?= form_open('perolehan-medali-tanding/create', ['class'=>'modal-content']) ?>
            <div class="modal-header"><h5 class="modal-title">Tambah Juara Tanding</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Peserta</label><select name="id_peserta_tanding" class="form-select" required><option value="">Pilih peserta</option><?php foreach($data_peserta_tanding as $p): ?><option value="<?= (int)$p->id_peserta_tanding ?>"><?= html_escape($p->nama_pendaftar.' - '.$p->nama_kontingen) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label">Jenis Medali</label><select name="jenis_medali" class="form-select" required><option value="emas">Emas</option><option value="perak">Perak</option><option value="perunggu">Perunggu</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-admin-brand rounded-pill px-4">Simpan</button></div>
        <?= form_close() ?>
    </div>
</div>

<?= $this->load->view('printer/_modal_cetak', [], TRUE) ?>
<script>
window.PRINTER_GENERATE_URL='<?= site_url('generate-nomor-sertifikat') ?>';
window.CSRF_NAME='<?= $this->security->get_csrf_token_name() ?>';
window.CSRF_HASH='<?= $this->security->get_csrf_hash() ?>';
</script>
<script src="<?= base_url('assets/js/admin/printer-cetak.js') ?>"></script>
<script>document.addEventListener('DOMContentLoaded',function(){ if(window.jQuery) initPrinterCetakTable('#tableMedaliTanding'); });</script>
