<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php if($official !== null): $stats=$official['stats']; $belum=$stats['total']-$stats['bernomor']; $persen=$stats['total']>0 ? (int)round(100*$stats['bernomor']/$stats['total']) : 0; ?>
<section class="admin-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><p class="eyebrow mb-1">Official</p><h3 class="section-title h5 mb-0"><i class="fa-solid fa-user-tie text-danger me-2"></i>Pengaturan & Generate Nomor Sertifikat Official</h3></div>
        <span class="status-badge neutral fs-6"><?= (int)$stats['bernomor'] ?> / <?= (int)$stats['total'] ?> tergenerate</span>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <?= form_open('update-nomor-sertifikat-official-suffix') ?>
                <label class="form-label fw-semibold">Suffix Nomor Official</label>
                <div class="input-group"><input type="text" class="form-control" name="nomor_sertifikat_official_suffix" value="<?= html_escape($official['suffix']) ?>" placeholder="OFFICIAL/HAKA/XI/2026" maxlength="45"><button type="submit" class="btn btn-admin-brand px-3">Simpan</button></div>
                <div class="form-text">Format akhir: <code>0001<?= $official['suffix']!=='' ? '/'.html_escape($official['suffix']) : '' ?></code><?= $official['suffix']==='' ? ' (suffix wajib diisi sebelum generate)' : '' ?></div>
            <?= form_close() ?>
        </div>
        <div class="col-lg-6">
            <label class="form-label fw-semibold">Progress Generate</label>
            <div class="progress" style="height:1.5rem;"><div class="progress-bar bg-success" role="progressbar" style="width: <?= $persen ?>%;" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100"><?= $persen ?>%</div></div>
            <p class="text-muted small mb-0 mt-1"><?= (int)$belum ?> official belum memiliki nomor.</p>
        </div>
    </div>
    <hr class="my-4">
    <?php if($stats['tanpa_nama']>0): ?><div class="alert alert-warning small py-2"><?= (int)$stats['tanpa_nama'] ?> official belum diisi namanya, sehingga tidak diberi nomor.</div><?php endif; ?>
    <div class="d-flex flex-wrap gap-2">
        <?= form_open('generate-semua-nomor-sertifikat-official') ?>
            <button type="submit" class="btn btn-admin-brand rounded-pill px-4" <?= ($belum<1 || $official['suffix']==='')?'disabled':'' ?>><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Generate Semua (Belum Ada)</button>
        <?= form_close() ?>
        <?= form_open('reset-nomor-sertifikat-official', ['id'=>'formResetOfficial']) ?>
            <input type="hidden" name="pass_code">
            <button type="button" class="btn btn-outline-danger rounded-pill px-4" id="btnResetOfficial"><i class="fa-solid fa-rotate-left me-1"></i> Reset Nomor Official</button>
        <?= form_close() ?>
    </div>
</section>
<script>
document.getElementById('btnResetOfficial').addEventListener('click',function(){
    Swal.fire({title:'Reset Nomor Official?',text:'Semua nomor sertifikat official dihapus. Masukkan passcode untuk melanjutkan.',icon:'warning',input:'password',inputPlaceholder:'Passcode keamanan',showCancelButton:true,confirmButtonText:'Reset',cancelButtonText:'Batal',confirmButtonColor:'#c60000',inputValidator:function(v){ if(!v) return 'Passcode wajib!'; }}).then(function(r){
        if(!r.isConfirmed) return;
        var form=document.getElementById('formResetOfficial');
        form.elements.pass_code.value=r.value;
        form.submit();
    });
});
</script>
<?php endif; ?>
