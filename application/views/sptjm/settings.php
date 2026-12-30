<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$activeMenu = 'sptjm_settings';
$profile = (array) $profile;
$image_urls = $image_urls ?? ['kop' => $kop_url ?? ''];
$layout_fields = $layout_fields ?? [];
$preview_url = site_url('sptjm/preview');
$profile_fields = [
    'nama' => 'Nama penandatangan', 'jabatan' => 'Jabatan', 'instansi' => 'Instansi',
    'alamat' => 'Alamat', 'kota' => 'Kota', 'tanggal' => 'Tanggal surat', 'suffix' => 'Suffix nomor surat',
];
// Contoh yang tampil di pratinjau saat kolom masih kosong (sama dengan Sptjm::preview).
$examples = [
    'nama' => 'Nama Penandatangan', 'jabatan' => 'Ketua Panitia', 'instansi' => 'Panitia Kejuaraan',
    'alamat' => 'Alamat Panitia', 'kota' => 'Kota Contoh', 'tanggal' => '1 Januari 2026', 'suffix' => 'CONTOH',
];
$upload_fields = [
    'background' => ['Latar belakang (letterhead A4)', 'PNG rasio A4, tampil penuh di belakang teks'],
    'ttd' => ['Tanda tangan', 'PNG transparan, tampil di depan teks'],
    'cap' => ['Cap panitia', 'PNG transparan, tampil di belakang teks'],
];
$groups = [
    'Konten surat' => ['content_top_mm', 'content_bottom_mm', 'content_side_mm'],
    'Tanda tangan' => ['ttd_offset_x_mm', 'ttd_offset_y_mm', 'ttd_width_mm'],
    'Cap panitia' => ['cap_offset_x_mm', 'cap_offset_y_mm', 'cap_width_mm', 'cap_opacity'],
];
$total = array_sum(array_column($stats ?? [], 'total'));
$numbered = array_sum(array_column($stats ?? [], 'sudah'));
$percent = $total ? (int) round(100 * $numbered / $total) : 0;
?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow' => 'SPTJM',
    'title' => 'Pengaturan SPTJM',
    'description' => 'Atur kata-kata surat, poin pernyataan, latar belakang, tanda tangan, dan cap. Perubahan tampil langsung di pratinjau A4.',
    'actions' => [
        ['tag' => 'a', 'href' => $preview_url, 'label' => 'Preview Penuh', 'class' => 'btn-outline-secondary', 'attrs' => ['target' => '_blank', 'rel' => 'noopener']],
        ['tag' => 'a', 'href' => site_url('dashboard'), 'label' => 'Kembali', 'class' => 'btn-outline-secondary'],
    ],
], TRUE) ?>

<?php if (!$ready): ?>
    <div class="alert alert-warning" role="alert">
        SPTJM belum siap. Cadangkan dan pilih basis data kejuaraan, lalu jalankan
        <code>database/add_participant_sptjm.sql</code> secara manual. Muat ulang halaman setelah migrasi selesai.
    </div>
<?php endif; ?>

<?= form_open_multipart('sptjm/profil', ['id' => 'sptjm-profile-form']) ?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card p-0 overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0 section-title">Canvas Surat SPTJM</h5>
                <span class="small text-muted">A4 Portrait · 210 × 297 mm</span>
            </div>
            <div id="sptjm-preview-scroll" style="background:#e9ecef; padding:16px; overflow:auto; height:min(68vh, 650px);">
                <div id="sptjm-preview-size" style="position:relative; margin-inline:auto; overflow:hidden; width:210mm; height:297mm;">
                    <iframe id="sptjm-preview" title="Pratinjau tata letak SPTJM" src="<?= html_escape($preview_url) ?>" sandbox="allow-same-origin" data-event-name="<?= html_escape($event_name) ?>" style="position:absolute; inset:0 auto auto 0; display:block; width:210mm; height:297mm; border:0; background:#fff; transform-origin:top left;"></iframe>
                </div>
            </div>
            <p class="small text-muted p-3 mb-0" role="status">Pratinjau memakai data contoh. Geser kontrol untuk melihat perubahan sebelum disimpan.</p>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card">
            <h5 class="section-title mb-3">Properti Surat</h5>

            <div class="accordion" id="sptjmAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#sptjmPaneProfil">Identitas Surat</button></h2>
                    <div id="sptjmPaneProfil" class="accordion-collapse collapse show" data-bs-parent="#sptjmAccordion">
                        <div class="accordion-body">
                            <?php foreach ($profile_fields as $key => $label): ?>
                                <div class="mb-2">
                                    <label class="form-label small" for="sptjm-<?= $key ?>"><?= html_escape($label) ?></label>
                                    <?php if ($key === 'alamat'): ?>
                                        <textarea class="form-control form-control-sm" id="sptjm-alamat" name="alamat" rows="2" data-profile-field placeholder="<?= html_escape($examples['alamat']) ?>"><?= html_escape($profile[$key] ?? '') ?></textarea>
                                    <?php else: ?>
                                        <input class="form-control form-control-sm" id="sptjm-<?= $key ?>" name="<?= html_escape($key) ?>" value="<?= html_escape($profile[$key] ?? '') ?>" data-profile-field placeholder="<?= html_escape($examples[$key]) ?>">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sptjmPaneGambar">Gambar Surat</button></h2>
                    <div id="sptjmPaneGambar" class="accordion-collapse collapse" data-bs-parent="#sptjmAccordion">
                        <div class="accordion-body">
                            <?php foreach ($upload_fields as $key => [$label, $hint]): ?>
                                <div class="mb-3">
                                    <label class="form-label small" for="sptjm-<?= $key ?>"><?= html_escape($label) ?></label>
                                    <?php if (!empty($image_urls[$key])): ?>
                                        <img class="img-fluid d-block mb-2 border rounded" style="max-height: 6rem; background:#fff;" src="<?= html_escape($image_urls[$key]) ?>" alt="<?= html_escape($label) ?> saat ini">
                                        <button type="submit" form="sptjm-hapus-form-<?= $key ?>" class="btn btn-sm btn-outline-danger rounded-pill"><i class="fas fa-trash me-1"></i> Hapus</button>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="sptjm-hapus-<?= $key ?>" name="hapus_<?= $key ?>" value="1">
                                            <label class="form-check-label small" for="sptjm-hapus-<?= $key ?>">Hapus saat simpan</label>
                                        </div>
                                    <?php endif; ?>
                                    <input class="form-control form-control-sm" type="file" id="sptjm-<?= $key ?>" name="<?= html_escape($key) ?>" accept="image/png,.png">
                                    <div class="form-text"><?= html_escape($hint) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sptjmPaneTeks">Kata-kata Surat</button></h2>
                    <div id="sptjmPaneTeks" class="accordion-collapse collapse" data-bs-parent="#sptjmAccordion">
                        <div class="accordion-body">
                            <p class="form-text mt-0">Tulis <code>{nama_kejuaraan}</code> atau <code>{NAMA_KEJUARAAN}</code> (huruf besar) untuk menyisipkan nama kejuaraan. Kolom yang dikosongkan tidak dicetak.</p>
                            <?php foreach (Sptjm_model::TEXTS as $key => [$label, $max, $default]): ?>
                                <div class="mb-2">
                                    <label class="form-label small" for="sptjm-<?= $key ?>"><?= html_escape($label) ?></label>
                                    <textarea class="form-control form-control-sm" id="sptjm-<?= $key ?>" name="<?= $key ?>" rows="<?= $max > 200 ? 3 : 2 ?>" maxlength="<?= $max ?>" data-text-field data-default="<?= html_escape($default) ?>"><?= html_escape($profile[$key]) ?></textarea>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="accordion-item">
                    <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sptjmPanePoin">Poin Pernyataan</button></h2>
                    <div id="sptjmPanePoin" class="accordion-collapse collapse" data-bs-parent="#sptjmAccordion">
                        <div class="accordion-body">
                            <input type="hidden" name="poin_dikirim" value="1">
                            <div id="sptjm-point-list" data-max="<?= Sptjm_model::MAX_POINTS ?>" data-defaults="<?= html_escape(json_encode(Sptjm_model::POINTS)) ?>">
                                <?php foreach ($profile['poin'] as $point): ?>
                                    <div class="border rounded p-2 mb-2" data-point>
                                        <textarea class="form-control form-control-sm mb-2" name="poin[]" rows="3" maxlength="<?= Sptjm_model::MAX_POINT_LENGTH ?>" aria-label="Isi poin"><?= html_escape($point) ?></textarea>
                                        <div class="d-flex gap-1 justify-content-end">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-point-up aria-label="Naikkan poin"><i class="fas fa-arrow-up"></i></button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-point-down aria-label="Turunkan poin"><i class="fas fa-arrow-down"></i></button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-point-remove aria-label="Hapus poin"><i class="fas fa-trash"></i></button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="sptjm-point-add"><i class="fas fa-plus me-1"></i> Tambah Poin</button>
                        </div>
                    </div>
                </div>

                <?php foreach ($groups as $groupLabel => $keys): ?>
                    <?php $open = $groupLabel === 'Konten surat'; ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button <?= $open ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#sptjmPane<?= md5($groupLabel) ?>"><?= html_escape($groupLabel) ?></button></h2>
                        <div id="sptjmPane<?= md5($groupLabel) ?>" class="accordion-collapse collapse <?= $open ? 'show' : '' ?>" data-bs-parent="#sptjmAccordion">
                            <div class="accordion-body">
                                <?php foreach ($keys as $key): ?>
                                    <?php
                                    [$min, $max, $default, $step] = $layout_fields[$key];
                                    $id = 'sptjm-layout-' . html_escape($key);
                                    $label = html_escape(ucfirst(str_replace('_', ' ', $key)));
                                    $value = html_escape($profile[$key] ?? $default);
                                    $unit = $key === 'cap_opacity' ? '' : ' (mm)';
                                    ?>
                                    <div class="mb-3" data-layout-field data-default="<?= html_escape($default) ?>">
                                        <label class="form-label small" for="<?= $id ?>"><?= $label . $unit ?></label>
                                        <div class="d-flex align-items-center gap-2">
                                            <input class="form-range" type="range" aria-label="Geser <?= $label . $unit ?>" min="<?= html_escape($min) ?>" max="<?= html_escape($max) ?>" step="<?= html_escape($step) ?>" value="<?= $value ?>">
                                            <input class="form-control form-control-sm w-auto" style="max-width: 6rem" type="number" id="<?= $id ?>" name="<?= html_escape($key) ?>" min="<?= html_escape($min) ?>" max="<?= html_escape($max) ?>" step="<?= html_escape($step) ?>" value="<?= $value ?>" required>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-3 d-grid gap-2">
                <button type="submit" class="btn btn-admin-brand rounded-pill"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan Pengaturan</button>
                <button type="button" class="btn btn-outline-secondary rounded-pill" id="sptjm-layout-defaults" hidden>Kembalikan Tata Letak Bawaan</button>
                <button type="button" class="btn btn-outline-secondary rounded-pill" id="sptjm-text-defaults">Kembalikan Kata-kata Bawaan</button>
            </div>

            <div class="alert alert-warning small mt-3 mb-0"><i class="fa-solid fa-triangle-exclamation me-1"></i> Perubahan berlaku untuk cetakan SPTJM berikutnya. Nomor surat dan status cetak tidak berubah.</div>
        </div>
    </div>
</div>
<?= form_close() ?>

<?php foreach ($upload_fields as $key => [$label]): ?>
    <?php if (!empty($image_urls[$key])): ?>
        <?= form_open('sptjm/hapus/' . $key, ['id' => 'sptjm-hapus-form-' . $key, 'onsubmit' => "return window.confirm('Hapus " . html_escape($label) . " ?');"]) ?>
        <?= form_close() ?>
    <?php endif; ?>
<?php endforeach; ?>

<?php if ($ready): ?>
<div class="row g-4 mt-1">
    <div class="col-lg-7">
        <section class="admin-card h-100">
            <p class="eyebrow mb-1">Penomoran</p>
            <h3 class="section-title h5 mb-3">Rekap Nomor SPTJM</h3>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="small text-muted"><?= $numbered ?> / <?= $total ?> hasil sudah bernomor</span>
                <span class="status-badge neutral"><?= (int) ($stats['tanding']['sudah'] ?? 0) ?> Tanding · <?= (int) ($stats['seni']['sudah'] ?? 0) ?> Seni</span>
            </div>
            <div class="progress mb-3" style="height:1.25rem" role="progressbar" aria-label="Progres penomoran SPTJM" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-success" style="width: <?= $percent ?>%"><?= $percent ?>%</div>
            </div>
            <div class="table-responsive mb-3">
                <table class="table admin-table mb-0">
                    <thead><tr><th scope="col">Jenis</th><th scope="col">Total</th><th scope="col">Bernomor</th><th scope="col">Belum</th><th scope="col">Dicetak</th></tr></thead>
                    <tbody>
                    <?php foreach (['tanding' => 'Tanding', 'seni' => 'Seni'] as $jenis => $label): ?>
                        <tr>
                            <th scope="row"><?= $label ?></th>
                            <?php foreach (['total', 'sudah', 'belum', 'dicetak'] as $key): ?>
                                <td><?= (int) ($stats[$jenis][$key] ?? 0) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= form_open('sptjm/bulk') ?>
            <button type="submit" class="btn btn-admin-brand rounded-pill" <?= $total > 0 && $numbered < $total ? '' : 'disabled' ?>><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Buat Nomor yang Belum Ada</button>
            <?= form_close() ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="admin-card h-100">
            <p class="eyebrow mb-1">Reset</p>
            <h3 class="section-title h5 mb-3">Reset Nomor SPTJM</h3>
            <?php if ($reset_enabled): ?>
                <p class="small text-muted">Reset menghapus semua nomor SPTJM tanpa mengubah status cetak maupun nomor sertifikat.</p>
                <?php if ($numbered > 0): ?>
                    <?= form_open('sptjm/reset', ['onsubmit' => "return window.confirm('Reset nomor SPTJM untuk semua peserta?');"]) ?>
                    <label class="form-label" for="sptjm-pass-code">Kode konfirmasi</label>
                    <input class="form-control mb-3" id="sptjm-pass-code" type="password" name="pass_code" autocomplete="current-password" required>
                    <button type="submit" class="btn btn-outline-danger rounded-pill"><i class="fa-solid fa-rotate-left me-1"></i> Reset Semua Nomor</button>
                    <?= form_close() ?>
                <?php else: ?>
                    <p class="small text-muted mb-0">Belum ada nomor untuk direset.</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="small text-muted mb-0">Reset belum tersedia. Atur passcode sesuai README.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php endif; ?>

<script defer src="<?= html_escape(base_url('assets/js/admin/sptjm-layout.js')) ?>?v=<?= (int) @filemtime(FCPATH . 'assets/js/admin/sptjm-layout.js') ?>"></script>
