<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$participant = $jenis . '/' . (int) $id;
$nomor = trim((string) ($entry->nomor_sptjm ?? ''));
$status = $entry->status_sptjm ?? 'belum_dicetak';
$profile = (array) $profile;
$statuses = ['belum_dicetak' => 'Belum dicetak', 'sudah_dicetak' => 'Sudah dicetak'];
?>
<h1 class="h3 mb-3">Tinjau SPTJM</h1>
<section class="admin-card p-3 mb-3">
    <h2 class="h5">Data peserta</h2>
    <dl class="row mb-0">
        <?php foreach ([
            'Nama peserta' => $entry->nama_pendaftar ?? '-',
            'Kontingen' => $entry->nama_kontingen ?? $entry->kontingen ?? '-',
            'Juara' => $juara ?? $hasil,
            'Nomor SPTJM' => $nomor === '' ? 'Otomatis saat cetak' : $nomor,
            'Status cetak' => $statuses[$status] ?? $statuses['belum_dicetak'],
            'Penandatangan' => $profile['nama'] ?? '-',
        ] as $label => $value): ?>
            <dt class="col-sm-4"><?= $label ?></dt>
            <dd class="col-sm-8"><?= html_escape($value) ?></dd>
        <?php endforeach; ?>
    </dl>
</section>

<section class="admin-card p-3">
    <h2 class="h5">Tindakan</h2>
    <p class="small text-muted">Setelah mencetak di tab baru, muat ulang halaman ini sebelum mengubah status cetak.</p>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?= form_open('sptjm/cetak/' . $participant, ['target' => '_blank', 'rel' => 'noopener']) ?>
        <button class="btn btn-admin-brand" type="submit">Cetak SPTJM (tab baru)</button>
        <?= form_close() ?>

        <?php if ($nomor === ''): ?>
            <?= form_open('sptjm/nomor/' . $participant) ?>
            <button class="btn btn-outline-secondary" type="submit">Buat nomor otomatis</button>
            <?= form_close() ?>
        <?php endif; ?>
    </div>

    <?= form_open('sptjm/status/' . $participant) ?>
    <label class="form-label" for="sptjm-status">Status cetak</label>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <select class="form-select w-auto" id="sptjm-status" name="status">
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= $value ?>"<?= $value === $status ? ' selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-secondary" type="submit">Simpan status</button>
    </div>
    <?= form_close() ?>
</section>
