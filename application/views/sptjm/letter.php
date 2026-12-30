<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$profile = (array) $profile;
$image_urls = (array) ($image_urls ?? []);
$kop = $image_urls['kop'] ?? $kop_url ?? '';
$is_preview = ($is_preview ?? false) === true;
// Snapshot untuk worker batch: tanpa tombol, tanpa dialog cetak, tanpa <img> kosong.
$is_batch = ($is_batch ?? false) === true;
$layout = [
    'content_top_mm' => 58,
    'content_bottom_mm' => 20,
    'content_side_mm' => 20,
    'ttd_offset_x_mm' => 0,
    'ttd_offset_y_mm' => 0,
    'ttd_width_mm' => 38,
    'cap_offset_x_mm' => -12,
    'cap_offset_y_mm' => 0,
    'cap_width_mm' => 35,
    'cap_opacity' => .85,
];
foreach ($layout as $key => $default) {
    $value = $profile[$key] ?? null;
    if (is_numeric($value) && is_finite((float) $value)) {
        $layout[$key] = (float) $value;
    }
}
// Placeholder diisi nama kejuaraan; hasilnya selalu di-escape.
$fill = function ($text) use ($event_name) {
    return strtr((string) $text, ['{nama_kejuaraan}' => $event_name, '{NAMA_KEJUARAAN}' => strtoupper($event_name)]);
};
$text = function ($key) use ($profile, $fill) {
    return nl2br(html_escape($fill($profile[$key])));
};
$hidden = function ($empty) {
    return $empty ? ' hidden' : '';
};
$placeDate = implode(', ', array_filter([$profile['kota'] ?? '', $profile['tanggal'] ?? ''], 'strlen'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SPTJM - <?= html_escape($nomor) ?></title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        :root {
            <?php foreach ($layout as $key => $value): ?>
            --<?= $key ?>: <?= json_encode($value) . ($key === 'cap_opacity' ? '' : 'mm') ?>;
            <?php endforeach; ?>
        }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; font: 11.5pt/1.45 "Times New Roman", serif; text-align: justify; text-justify: inter-word; }
        .sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: auto;
            padding: var(--content_top_mm) var(--content_side_mm) var(--content_bottom_mm);
            overflow-wrap: anywhere;
            box-decoration-break: clone;
            -webkit-box-decoration-break: clone;
        }
        .letter-background { position: absolute; top: 0; left: 0; width: 210mm; height: 297mm; }
        .letter-content { position: relative; z-index: 1; }
        .letter-image:not([src]), .letter-image[src=""], .letter-image[hidden],
        .sheet:has(.letter-background[src]:not([src=""]):not([hidden])) .kop { display: none; }
        .kop { display: block; max-width: 100%; max-height: 35mm; margin: 0 auto 5mm; }
        header { text-align: center; margin-bottom: 6mm; }
        h1 { margin: 0; font-size: 14pt; }
        p { margin: 0 0 3mm; text-align: justify; text-justify: inter-word; }
        table { border-collapse: collapse; margin: 0 0 4mm; width: 100%; }
        th, td { text-align: left; vertical-align: top; padding: 0.4mm 0; }
        th { width: 34mm; font-weight: normal; }
        td.separator { width: 5mm; }
        .identity-line { border-bottom: 1px dotted #555; height: 6mm; }
        [data-sptjm-text][hidden], ol[hidden] { display: none; }
        ol { margin: 0 0 4mm; padding-left: 6mm; text-align: justify; }
        li { margin-bottom: 2mm; break-inside: avoid; text-align: justify; }
        .signature { width: 70mm; max-width: 100%; margin: 6mm 0 0 auto; text-align: center; break-inside: avoid; }
        .signature-title { margin-bottom: 2mm; }
        .signature-space {
            position: relative;
            width: 100%;
            height: 22mm;
            margin: 0 0 3mm;
        }
        .signature-images {
            position: absolute;
            inset: 0;
            pointer-events: none;
        }
        .signature-image { position: absolute; height: auto; max-height: 100%; }
        .ttd {
            z-index: 2;
            width: var(--ttd_width_mm);
            left: calc(50% + var(--ttd_offset_x_mm) - var(--ttd_width_mm) / 2);
            top: var(--ttd_offset_y_mm);
        }
        .cap {
            z-index: 1;
            width: var(--cap_width_mm);
            left: calc(50% + var(--cap_offset_x_mm) - var(--cap_width_mm) / 2);
            top: var(--cap_offset_y_mm);
            opacity: var(--cap_opacity);
        }
        .signature-name { margin-top: 0; }
        @media screen {
            body { background: #eee; padding: <?= $is_preview ? '0' : '1rem' ?>; }
            .sheet { background: #fff; }
            .print-tools { text-align: center; margin-bottom: 1rem; }
        }
        @media print { .print-tools { display: none; } }
    </style>
</head>
<body>
    <?php if (!$is_preview && !$is_batch): ?>
        <div class="print-tools"><button type="button" onclick="window.print()">Cetak surat</button></div>
    <?php endif; ?>
    <main class="sheet">
        <?php if (!$is_batch || !empty($image_urls['background'])): ?>
        <img id="sptjm-image-background" class="letter-image letter-background" alt=""<?php if (!empty($image_urls['background'])): ?> src="<?= html_escape($image_urls['background']) ?>"<?php endif; ?>>
        <?php endif; ?>
        <div class="letter-content">
        <header>
            <?php if (!empty($kop)): ?>
                <img class="kop" src="<?= html_escape($kop) ?>" alt="Kop surat">
            <?php endif; ?>
            <h1 data-sptjm-text="teks_judul"<?= $hidden($profile['teks_judul'] === '') ?>><?= $text('teks_judul') ?></h1>
            <div data-sptjm-text="teks_subjudul"<?= $hidden($profile['teks_subjudul'] === '') ?>><?= $text('teks_subjudul') ?></div>
            <div>Nomor: <span data-sptjm-profile="nomor"><?= html_escape($nomor) ?></span></div>
        </header>

        <p data-sptjm-text="teks_pembuka"<?= $hidden($profile['teks_pembuka'] === '') ?>><?= $text('teks_pembuka') ?></p>
        <table aria-label="Identitas penandatangan">
            <?php foreach (['nama' => 'Nama', 'jabatan' => 'Jabatan', 'instansi' => 'Instansi/Organisasi', 'alamat' => 'Alamat'] as $key => $label): ?>
                <tr><th scope="row"><?= $label ?></th><td class="separator">:</td><td data-sptjm-profile="<?= $key ?>"><?= nl2br(html_escape($profile[$key])) ?></td></tr>
            <?php endforeach; ?>
        </table>

        <p data-sptjm-text="teks_pengantar"<?= $hidden($profile['teks_pengantar'] === '') ?>><?= $text('teks_pengantar') ?></p>
        <table aria-label="Data peserta">
            <?php foreach ([
                'Nama peserta' => $entry->nama_pendaftar ?? '',
                'Kontingen' => $entry->nama_kontingen ?? $entry->kontingen ?? '',
                'Juara' => $juara ?? $hasil,
            ] as $label => $value): ?>
                <tr><th scope="row"><?= $label ?></th><td class="separator">:</td><td><?= html_escape($value) ?></td></tr>
            <?php endforeach; ?>
        </table>

        <p data-sptjm-text="teks_pernyataan"<?= $hidden($profile['teks_pernyataan'] === '') ?>><?= $text('teks_pernyataan') ?></p>
        <ol id="sptjm-points"<?= $hidden(!$profile['poin']) ?>>
            <?php foreach ($profile['poin'] as $point): ?>
                <li><?= nl2br(html_escape($fill($point))) ?></li>
            <?php endforeach; ?>
        </ol>
        <p data-sptjm-text="teks_penutup"<?= $hidden($profile['teks_penutup'] === '') ?>><?= $text('teks_penutup') ?></p>

        <div class="signature">
            <div data-sptjm-profile="tempat_tanggal"><?= html_escape($placeDate) ?></div>
            <div class="signature-title" data-sptjm-text="teks_jabatan_ttd"<?= $hidden($profile['teks_jabatan_ttd'] === '') ?>><?= $text('teks_jabatan_ttd') ?></div>
            <div class="signature-space" aria-hidden="true">
                <div class="signature-images">
                    <?php if (!$is_batch || !empty($image_urls['cap'])): ?>
                    <img id="sptjm-image-cap" class="letter-image signature-image cap" alt=""<?php if (!empty($image_urls['cap'])): ?> src="<?= html_escape($image_urls['cap']) ?>"<?php endif; ?>>
                    <?php endif; ?>
                    <?php if (!$is_batch || !empty($image_urls['ttd'])): ?>
                    <img id="sptjm-image-ttd" class="letter-image signature-image ttd" alt=""<?php if (!empty($image_urls['ttd'])): ?> src="<?= html_escape($image_urls['ttd']) ?>"<?php endif; ?>>
                    <?php endif; ?>
                </div>
            </div>
            <div class="signature-name" data-sptjm-profile="nama"><?= html_escape($profile['nama']) ?></div>
        </div>
        </div>
    </main>
    <?php if ($is_batch): ?>
        <script>window.addEventListener('load', function () { window.__printBatchReady = true; });</script>
    <?php elseif (!$is_preview): ?>
        <script>window.addEventListener('load', function () { window.print(); });</script>
    <?php endif; ?>
</body>
</html>
