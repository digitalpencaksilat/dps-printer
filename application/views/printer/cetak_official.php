<?php $activeMenu='cetak_official'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Printer',
    'title'=>'Cetak Sertifikat Official',
    'description'=>'Cetak sertifikat official. Teks dapat disesuaikan sebelum mencetak.',
    'actions'=>[['tag'=>'a','href'=>site_url('dashboard'),'label'=>'Kembali','class'=>'btn-outline-secondary']]
], TRUE) ?>

<?php if(!$ready): ?>
<div class="alert alert-warning">Database event ini belum siap. Jalankan <code>database/add_official_certificate.sql</code> terlebih dahulu.</div>
<?php else: ?>
<section class="admin-card">
    <div class="admin-table-wrap">
        <div class="table-shell admin-table-scroller">
            <table class="table admin-table align-middle mb-0 w-100 admin-datatable-export" id="tableCetakOfficial">
                <thead><tr><th>Nama</th><th>Kontingen</th><th>Nomor</th><th>Status</th><th class="text-end no-export">Aksi</th></tr></thead>
                <tbody>
                <?php foreach($data_official as $o):
                    $bernama = $this->Printer_model->official_name_valid($o->nama_official);
                    $dicetak = $o->status_sertifikat==='sudah_dicetak';
                ?>
                <tr>
                    <td class="fw-semibold text-capitalize"><?php if($bernama): ?><?= html_escape($o->nama_official) ?><?php else: ?><span class="badge bg-warning text-dark">Nama belum diisi</span><?php endif; ?></td>
                    <td class="text-capitalize"><?= html_escape($o->nama_kontingen) ?></td>
                    <td><span class="nomor-cell"><?= $o->nomor_sertifikat?'<code class="text-success">'.html_escape($o->nomor_sertifikat).'</code>':'<span class="text-muted">—</span>' ?></span> <?php if($bernama && !$o->nomor_sertifikat): ?><button type="button" class="btn btn-sm btn-link p-0 ms-1 btn-generate-nomor" data-jenis="official" data-id="<?= (int)$o->id_official ?>" title="Generate nomor"><i class="fa-solid fa-wand-magic-sparkles"></i></button><?php endif; ?></td>
                    <td><?php if($dicetak): ?><span class="status-badge success">Dicetak</span><?php else: ?><span class="status-badge neutral">Belum</span><?php endif; ?></td>
                    <td class="text-end">
                        <?php if($bernama): ?>
                        <div class="d-inline-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" onclick="printSertifikat(this)" data-link="<?= html_escape(site_url('official/sertifikat/'.(int)$o->id_official)) ?>" data-nama="<?= html_escape(strtoupper($o->nama_official)) ?>" data-kontingen="<?= html_escape(strtoupper($o->nama_kontingen)) ?>" data-sekolah="" data-nomor="<?= html_escape((string)$o->nomor_sertifikat) ?>" data-kategori="OFFICIAL"><i class="fa-solid fa-print me-1"></i> Cetak</button>
                            <?= form_open('sertifikat/ubah-status', ['class'=>'d-inline']) ?>
                                <input type="hidden" name="jenis_peserta" value="official">
                                <input type="hidden" name="id_peserta" value="<?= (int)$o->id_official ?>">
                                <input type="hidden" name="status" value="<?= $dicetak?'belum_dicetak':'sudah_dicetak' ?>">
                                <input type="hidden" name="halaman_kembali" value="official">
                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill"><?= $dicetak?'Tandai belum':'Tandai dicetak' ?></button>
                            <?= form_close() ?>
                        </div>
                        <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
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
<script>document.addEventListener('DOMContentLoaded',function(){ if(window.jQuery) initPrinterCetakTable('#tableCetakOfficial'); });</script>
<?php endif; ?>
