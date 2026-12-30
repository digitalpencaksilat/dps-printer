<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section class="admin-card mb-4" id="penomoran-sptjm">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div><p class="eyebrow mb-1">Penomoran SPTJM</p><h3 class="section-title h5 mb-0">Pengaturan &amp; Generate Nomor SPTJM</h3></div>
        <a class="btn btn-outline-secondary rounded-pill" href="<?= site_url('sptjm/pengaturan') ?>">Pengaturan SPTJM</a>
    </div>
    <?php if (!$numbering): ?>
        <p class="alert alert-warning mb-0">Penomoran SPTJM belum tersedia. Periksa status migrasi di Pengaturan SPTJM.</p>
    <?php else:
        $suffix = $numbering['suffix'];
        $stats = $numbering['stats'];
        $total = array_sum(array_column($stats, 'total'));
        $numbered = array_sum(array_column($stats, 'sudah'));
        $pending = array_sum(array_column($stats, 'belum'));
        $percent = $total ? (int) round(100 * $numbered / $total) : 0;
    ?>
        <div class="row g-4">
            <div class="col-lg-6">
                <?= form_open('sptjm/suffix') ?>
                <label for="inputSuffixSptjm" class="form-label fw-semibold">Suffix Nomor SPTJM</label>
                <div class="input-group">
                    <input class="form-control" id="inputSuffixSptjm" name="suffix" maxlength="45" required value="<?= html_escape($suffix) ?>" placeholder="SPTJM/XII/2026">
                    <button class="btn btn-admin-brand" type="submit">Simpan</button>
                </div>
                <div class="form-text">Format akhir: <code id="previewNomorSptjm"><?= html_escape('0001' . ($suffix !== '' ? '/' . $suffix : '')) ?></code></div>
                <?= form_close() ?>
            </div>
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-semibold">Progres Penomoran</span><span class="status-badge neutral"><?= $numbered ?> / <?= $total ?></span>
                </div>
                <div class="progress" style="height:1.5rem" role="progressbar" aria-label="Progres penomoran SPTJM" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width:<?= $percent ?>%"><?= $percent ?>%</div></div>
                <p class="small text-muted mt-1 mb-0"><?= $pending ?> hasil belum memiliki nomor SPTJM.</p>
            </div>
        </div>
        <hr class="my-4">
        <div class="d-flex flex-wrap gap-2">
            <?= form_open('sptjm/bulk', ['id' => 'formGenerateSptjm'], ['return_to' => 'dashboard']) ?>
            <button type="submit" class="btn btn-admin-brand rounded-pill" <?= !$pending || $suffix === '' ? 'disabled' : '' ?>>Generate Semua (Belum Ada)</button>
            <?= form_close() ?>
            <?php if ($numbering['reset_enabled']): ?>
                <?= form_open('sptjm/reset', ['id' => 'formResetSptjm'], ['return_to' => 'dashboard']) ?>
                <input type="hidden" name="pass_code">
                <button type="submit" class="btn btn-outline-danger rounded-pill" <?= !$numbered ? 'disabled' : '' ?>>Reset Semua Nomor SPTJM</button>
                <?= form_close() ?>
            <?php else: ?>
                <span class="small text-muted align-self-center">Reset belum tersedia. Atur passcode sesuai README.</span>
            <?php endif; ?>
        </div>
        <script>
            (function () {
                var input = document.getElementById('inputSuffixSptjm');
                input.addEventListener('input', function () {
                    var suffix = input.value.trim();
                    document.getElementById('previewNomorSptjm').textContent = '0001' + (suffix ? '/' + suffix : '');
                });
                document.getElementById('formGenerateSptjm').addEventListener('submit', function (event) {
                    event.preventDefault();
                    var form = this;
                    if (!window.Swal) return;
                    Swal.fire({title: 'Generate Nomor SPTJM?', text: 'Hanya hasil yang belum bernomor akan diproses.', icon: 'question', showCancelButton: true, confirmButtonText: 'Generate', cancelButtonText: 'Batal'}).then(function (result) {
                        if (result.isConfirmed) form.submit();
                    });
                });
                var reset = document.getElementById('formResetSptjm');
                if (reset) reset.addEventListener('submit', function (event) {
                    event.preventDefault();
                    if (!window.Swal) return;
                    Swal.fire({title: 'Reset Semua Nomor SPTJM?', text: 'Semua nomor SPTJM akan dihapus. Status cetak dan nomor sertifikat tetap.', icon: 'warning', input: 'password', inputPlaceholder: 'Passcode', showCancelButton: true, confirmButtonText: 'Reset', cancelButtonText: 'Batal', inputValidator: function (value) { return value ? undefined : 'Passcode wajib diisi.'; }}).then(function (result) {
                        if (result.isConfirmed) {
                            reset.elements.namedItem('pass_code').value = result.value;
                            reset.submit();
                        }
                    });
                });
            })();
        </script>
    <?php endif; ?>
</section>
