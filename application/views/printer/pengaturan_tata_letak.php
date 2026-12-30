<?php $activeMenu='tata_letak'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Printer',
    'title'=>'Tata Letak Sertifikat',
    'description'=>'Atur posisi, ukuran font, dan tampilan elemen sertifikat. Perubahan langsung tersimpan ke database dan berlaku di dps.',
    'actions'=>[
        ['tag'=>'a','href'=>site_url('preview-sertifikat'),'label'=>'Preview','class'=>'btn-outline-secondary','attrs'=>['target'=>'_blank']],
        ['tag'=>'a','href'=>site_url('dashboard'),'label'=>'Kembali','class'=>'btn-outline-secondary']
    ]
], TRUE) ?>

<?php
$layoutCfg = $this->config->item('print/sertifikat');
$elements=['nomor','nama','kategori','kontingen','sekolah','qrcode'];
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card p-0 overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0 section-title">Canvas Editor</h5>
                <select id="layoutZoom" class="form-select form-select-sm w-auto" aria-label="Zoom kanvas">
                    <option value="fit">Fit</option>
                    <?php foreach ([50, 75, 100, 125, 150] as $zoom): ?>
                        <option value="<?= $zoom ?>"><?= $zoom ?>%</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="layoutWorkspace" style="background:#e9ecef; padding:16px; overflow:auto; height:min(68vh, 650px);">
                <div id="layoutFrameBox" style="position:relative; margin-inline:auto; overflow:hidden;">
                    <iframe id="previewFrame" title="Pratinjau tata letak sertifikat" src="<?= site_url('preview-sertifikat-editor') ?>" style="position:absolute; inset:0 auto auto 0; width:297mm; height:210mm; border:0; background:#fff; transform-origin:top left;"></iframe>
                </div>
            </div>
            <p id="layoutStatus" class="small text-muted p-3 mb-0" role="status">Memuat pratinjau...</p>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="admin-card">
            <h5 class="section-title mb-3">Properti Layout</h5>
            <?= form_open('simpan-tata-letak', ['id'=>'formLayout','class'=>'needs-validation']) ?>
                <input type="hidden" name="target_file" value="print/sertifikat.php">
                <input type="hidden" name="certificate_layout_token" value="<?= html_escape($certificate_layout_token) ?>">
                <input type="hidden" name="layout_revision" value="<?= html_escape($layout_revision) ?>" id="inputRevision">

                <div class="mb-3"><label class="form-label fw-semibold">Font Family</label><input type="text" class="form-control" name="font_family" value="<?= html_escape($layoutCfg['font_family']??"'Verdana'") ?>"></div>
                <div class="mb-3"><label class="form-label fw-semibold">Font Weight</label><select class="form-select" name="font_weight"><option value="normal" <?= ($layoutCfg['font_weight']??'')==='normal'?'selected':'' ?>>Normal</option><option value="bold" <?= ($layoutCfg['font_weight']??'')==='bold'?'selected':'' ?>>Bold</option><option value="bolder" <?= ($layoutCfg['font_weight']??'')==='bolder'?'selected':'' ?>>Bolder</option></select></div>
                <div class="mb-3"><label class="form-label fw-semibold">Padding</label><input type="text" class="form-control" name="sertifikat_content_padding" value="<?= html_escape($layoutCfg['sertifikat_content_padding']??'0 0 0 0') ?>"></div>
                <div class="mb-3"><label class="form-label fw-semibold">Text Align Global</label><select class="form-select" name="sertifikat_content_text_align"><option value="left" <?= ($layoutCfg['sertifikat_content_text_align']??'')==='left'?'selected':'' ?>>Left</option><option value="center" <?= ($layoutCfg['sertifikat_content_text_align']??'')==='center'?'selected':'' ?>>Center</option><option value="right" <?= ($layoutCfg['sertifikat_content_text_align']??'')==='right'?'selected':'' ?>>Right</option></select></div>

                <hr>
                <p class="eyebrow small">Elemen Sertifikat</p>

                <div class="accordion" id="layoutAccordion">
                <?php foreach($elements as $idx=>$el):
                    $pos=$layoutCfg[$el.'_position']??'0 0 0 0';
                    $fs=$layoutCfg[$el.'_font_size']??'16px';
                    $ta=$layoutCfg[$el.'_text_align']??'center';
                    $dp=$layoutCfg[$el.'_display']??'block';
                ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button <?= $idx>0?'collapsed':'' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?= ucfirst($el) ?>"><?= ucfirst($el) ?></button></h2>
                        <div id="collapse<?= ucfirst($el) ?>" class="accordion-collapse collapse <?= $idx===0?'show':'' ?>" data-bs-parent="#layoutAccordion">
                            <div class="accordion-body">
                                <div class="mb-2"><label class="form-label small">Position (inset)</label><input type="text" class="form-control form-control-sm" name="<?= $el ?>_position" value="<?= html_escape($pos) ?>"></div>
                                <div class="mb-2"><label class="form-label small">Font Size / QR Size</label><input type="text" class="form-control form-control-sm" name="<?= $el ?>_font_size" value="<?= html_escape($fs) ?>"></div>
                                <div class="mb-2"><label class="form-label small">Text Align</label><select class="form-select form-select-sm" name="<?= $el ?>_text_align"><option value="left" <?= $ta==='left'?'selected':'' ?>>Left</option><option value="center" <?= $ta==='center'?'selected':'' ?>>Center</option><option value="right" <?= $ta==='right'?'selected':'' ?>>Right</option></select></div>
                                <div class="mb-2"><label class="form-label small">Display</label><select class="form-select form-select-sm" name="<?= $el ?>_display"><option value="block" <?= $dp==='block'?'selected':'' ?>>Block</option><option value="none" <?= $dp==='none'?'selected':'' ?>>None</option></select></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>

                <div class="mt-4 d-grid"><button type="submit" id="layoutSave" class="btn btn-admin-brand rounded-pill" disabled><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Tata Letak</button></div>
            <?= form_close() ?>

            <div class="alert alert-warning small mt-3 mb-0"><i class="fa-solid fa-triangle-exclamation me-1"></i> Setting ini disimpan di DB yang sama dengan dps, sehingga perubahan di sini langsung terlihat di dps.</div>
        </div>
    </div>
</div>

<script defer src="<?= base_url('assets/js/admin/printer-layout-drag.js') ?>"></script>
