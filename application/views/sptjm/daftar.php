<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$jenis = $jenis ?? 'tanding';
$labelJenis = $jenis === 'tanding' ? 'Tanding' : 'Seni';
$activeMenu = 'sptjm_'.$jenis;
$tableId = $jenis === 'tanding' ? 'tableSptjmTanding' : 'tableSptjmSeni';
$medalMap = $medalMap ?? [];
?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'SPTJM',
    'title'=>'SPTJM Peserta '.$labelJenis,
    'description'=>'Daftar full peserta '.$labelJenis.' untuk cetak Surat Pernyataan Tanggung Jawab Mutlak. Medali ditampilkan sebagai - bila tidak ada.',
    'actions'=>[
        ['tag'=>'a','href'=>site_url('sptjm/pengaturan'),'label'=>'Pengaturan SPTJM','class'=>'btn-outline-secondary'],
        ['tag'=>'a','href'=>site_url('dashboard'),'label'=>'Kembali','class'=>'btn-outline-secondary']
    ]
], TRUE) ?>

<section class="admin-card">
    <div class="admin-table-wrap">
        <div class="table-shell admin-table-scroller">
            <table class="table admin-table align-middle mb-0 w-100 admin-datatable-export" id="<?= $tableId ?>">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kontingen</th>
                        <th class="d-none d-md-table-cell">Kategori</th>
                        <th class="d-none d-lg-table-cell"><?= $jenis==='tanding'?'Kelas':'Seni' ?></th>
                        <th>Medali</th>
                        <th>Nomor SPTJM</th>
                        <th>Status Cetak</th>
                        <th class="text-end no-export">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($data_peserta as $p):
                    if($jenis==='tanding'){
                        $id = $p->id_peserta_tanding;
                        $kelas = $p->label ? 'Kelas '.$p->label : '-';
                        $showPool = ($p->jenis_perlombaan??'')==='pemasalan' && ($p->nomor_pool??null)!=='' && $p->nomor_pool!==null;
                        $medalKey = $p->id_peserta_tanding;
                    }else{
                        $id = $p->id_peserta_seni;
                        $kelas = ucwords(trim(($p->jenis_seni??'').' '.($p->nama_seni??''))) ?: '-';
                        $showPool = ($p->jenis_perlombaan??'')==='pemasalan' && ($p->nomor_pool??null)!=='' && $p->nomor_pool!==null;
                        $medalKey = $p->id_kelompok_peserta_seni;
                    }
                    $medali = $medalMap[$medalKey] ?? null;
                    $medaliLabel = $medali ? ucfirst($medali) : '<span class="text-muted">-</span>';
                    $nomorSptjm = $p->nomor_sptjm ?? '';
                    $statusSptjm = $p->status_sptjm ?? 'belum_dicetak';
                ?>
                <tr>
                    <td class="fw-semibold text-capitalize"><?= html_escape($p->nama_pendaftar) ?></td>
                    <td class="text-capitalize"><?= html_escape($p->nama_kontingen ?? $p->kontingen ?? '-') ?></td>
                    <td class="d-none d-md-table-cell small text-capitalize"><?= html_escape(($p->nama_kategori_usia??'').' '.($p->jenis_kelamin??'')) ?></td>
                    <td class="d-none d-lg-table-cell"><?= html_escape($kelas) ?> <?php if($showPool): ?><span class="badge bg-info ms-1">Pool <?= html_escape((string)$p->nomor_pool) ?></span><?php endif; ?></td>
                    <td><?= $medali ? '<span class="medal-badge '.html_escape($medali).'">'.$medaliLabel.'</span>' : $medaliLabel ?></td>
                    <td><?= $nomorSptjm ? '<code class="text-success">'.html_escape($nomorSptjm).'</code>' : '<span class="text-muted">Belum ada</span>' ?></td>
                    <td><?= ($statusSptjm==='sudah_dicetak')?'<span class="status-badge success"><i class="fas fa-check me-1"></i>Dicetak</span>':'<span class="status-badge neutral">Belum dicetak</span>' ?></td>
                    <td class="text-end no-export">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm admin-action-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Aksi">
                                <i class="fas fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <li>
                                    <a class="dropdown-item" href="<?= html_escape(site_url('sptjm/surat/'.$jenis.'/'.$id)) ?>">
                                        <i class="fas fa-file-signature me-2 text-muted"></i> Buka SPTJM
                                    </a>
                                </li>
                                <li>
                                    <?= form_open('sptjm/nomor/'.$jenis.'/'.$id, ['class'=>'d-inline m-0 p-0', 'id'=>'form-nomor-'.$jenis.'-'.$id]) ?>
                                    <?= form_close() ?>
                                    <button type="submit" form="form-nomor-<?= $jenis ?>-<?= $id ?>" class="dropdown-item">
                                        <i class="fas fa-hashtag me-2 text-muted"></i> <?= $nomorSptjm ? 'Regenerate Nomor' : 'Generate Nomor SPTJM' ?>
                                    </button>
                                </li>
                                <li>
                                    <?= form_open('sptjm/status/'.$jenis.'/'.$id, ['class'=>'d-inline m-0 p-0', 'id'=>'form-status-sptjm-'.$jenis.'-'.$id]) ?>
                                        <input type="hidden" name="status" value="<?= ($statusSptjm==='sudah_dicetak')?'belum_dicetak':'sudah_dicetak' ?>">
                                    <?= form_close() ?>
                                    <button type="submit" form="form-status-sptjm-<?= $jenis ?>-<?= $id ?>" class="dropdown-item">
                                        <i class="fas fa-check-double me-2 text-muted"></i> <?= ($statusSptjm==='sudah_dicetak')?'Tandai Belum Dicetak':'Tandai Sudah Dicetak' ?>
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

<script>document.addEventListener('DOMContentLoaded',function(){ if(window.jQuery && window.jQuery.fn.DataTable){ if(!jQuery.fn.DataTable.isDataTable('#<?= $tableId ?>')) initPrinterCetakTable ? initPrinterCetakTable('#<?= $tableId ?>') : jQuery('#<?= $tableId ?>').DataTable(); } });</script>
