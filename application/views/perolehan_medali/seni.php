<?php $activeMenu='perolehan_seni'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Sertifikat Pemenang',
    'title'=>'Sertifikat Pemenang Seni',
    'description'=>'Kelola juara seni. Cetak sertifikat juara per anggota via modal.',
    'actions'=>[['tag'=>'button','label'=>'Tambah Juara','class'=>'btn-admin-brand','attrs'=>['data-bs-toggle'=>'modal','data-bs-target'=>'#modalTambahSeni']]]
], TRUE) ?>

<section class="admin-card">
    <div class="admin-table-wrap">
        <div class="table-shell admin-table-scroller">
            <table class="table admin-table align-middle mb-0 w-100 admin-datatable-export" id="tableMedaliSeni">
                <thead><tr><th>Nama Peserta</th><th>Kontingen</th><th>Kategori</th><th>Medali</th><th>Jumlah Peserta</th><th>Sudah Cetak</th><th class="text-end no-export">Aksi</th></tr></thead>
                <tbody>
                <?php foreach($data_perolehan_medali_seni as $r):
                    $idk = $r->id_kelompok_peserta_seni ?? null;
                    $anggota = $anggota_kelompok[$idk] ?? [];
                    $st = $idk!==null ? ($status_sertifikat_kelompok[$idk]??['total'=>0,'sudah_dicetak'=>0]) : ['total'=>0,'sudah_dicetak'=>0];
                ?>
                <tr>
                    <td class="fw-semibold"><?= $anggota ? implode('<br>', array_map(static function ($p) { return html_escape($p->nama_pendaftar); }, $anggota)) : '-' ?></td>
                    <td><?= html_escape($r->nama_kontingen ?? ($r->kontingen ?? '-')) ?></td>
                    <td class="small"><?= html_escape(($r->nama_kategori_usia??'').' '.($r->jenis_kelamin??'').' '.($r->jenis_seni??'').' '.($r->nama_seni??'')) ?></td>
                    <td><span class="medal-badge <?= html_escape($r->jenis_medali) ?>"><?= html_escape(ucfirst($r->jenis_medali)) ?></span></td>
                    <td><span class="badge bg-secondary"><?= (int)$st['total'] ?> peserta</span></td>
                    <td><span class="status-badge <?= $st['sudah_dicetak']>0?'success':'neutral' ?>"><?= (int)$st['sudah_dicetak'] ?>/<?= (int)$st['total'] ?></span></td>
                    <td class="text-end no-export">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm admin-action-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Aksi">
                                <i class="fas fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <?php foreach ($anggota as $p): ?>
                                    <?php
                                    $peringkat = ['emas'=>'I','perak'=>'II','perunggu'=>'III'];
                                    $medLabel = $peringkat[$r->jenis_medali] ?? '';
                                    $kategori = strtoupper(trim('JUARA '.$medLabel.' SENI '.($p->jenis_kelamin??'').' '.($p->nama_kategori_usia??'').' '.ucwords(($p->jenis_seni??'').' '.($p->nama_seni??''))));
                                    $pool = ($p->jenis_perlombaan??'')==='pemasalan' && ($p->nomor_pool??null)!=='' ? ' Pool '.$p->nomor_pool : '';
                                    $kategori .= $pool;
                                    $link = site_url('peserta-seni/sertifikat/'.$p->id_peserta_seni);
                                    ?>
                                    <li>
                                        <button type="button" class="dropdown-item" onclick="printSertifikat(this)"
                                            data-link="<?= html_escape($link) ?>"
                                            data-nama="<?= html_escape(strtoupper($p->nama_pendaftar)) ?>"
                                            data-kontingen="<?= html_escape(strtoupper($p->nama_kontingen ?? '')) ?>"
                                            data-sekolah="<?= html_escape(strtoupper((string)($p->nama_sekolah ?? ''))) ?>"
                                            data-nomor="<?= html_escape((string)($p->nomor_sertifikat ?? '')) ?>"
                                            data-kategori="<?= html_escape($kategori) ?>">
                                            <i class="fas fa-print me-1"></i> Cetak Juara: <?= html_escape($p->nama_pendaftar) ?>
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <?= form_open('perolehan-medali-seni/delete/'.$r->id_perolehan_medali_seni, ['class'=>'m-0 p-0', 'id'=>'form-del-seni-'.$r->id_perolehan_medali_seni, 'onsubmit'=>"return confirm('Hapus juara seni ini?')"]) ?>
                                    <?= form_close() ?>
                                    <button type="submit" form="form-del-seni-<?= $r->id_perolehan_medali_seni ?>" class="dropdown-item text-danger">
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

<div class="modal fade" id="modalTambahSeni" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <?= form_open('perolehan-medali-seni/create', ['class'=>'modal-content']) ?>
            <div class="modal-header"><h5 class="modal-title">Tambah Juara Seni</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Kelompok Seni</label><select name="id_kelompok_peserta_seni" class="form-select" required><option value="">Pilih kelompok</option><?php foreach($data_kelompok_peserta_seni as $k): ?>
                    <?php $nama = array_column($anggota_kelompok[$k->id_kelompok_peserta_seni] ?? [], 'nama_pendaftar'); ?>
                    <option value="<?= (int)$k->id_kelompok_peserta_seni ?>"><?= html_escape(($nama ? implode(', ', $nama) : 'Tanpa peserta') . ' - ' . ($k->nama_kontingen ?? $k->kontingen ?? '')) ?></option>
                <?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label">Jenis Medali</label><select name="jenis_medali" class="form-select" required><option value="emas">Emas</option><option value="perak">Perak</option><option value="perunggu">Perunggu</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-admin-brand rounded-pill">Simpan</button></div>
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
<script>document.addEventListener('DOMContentLoaded',function(){ initPrinterCetakTable&&initPrinterCetakTable('#tableMedaliSeni'); });</script>
