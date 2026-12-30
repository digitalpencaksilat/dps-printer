<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$state = $worker_active ? 'active' : ($worker_installed ? 'stopped' : 'missing');
$toolsDir = rtrim(FCPATH, '/\\') . '/tools';
$cmdInstall = 'cd "' . $toolsDir . '" && npm install';
$cmdPermission = 'sh "' . $toolsDir . '/setup-permissions.sh"';
$cmdRun = 'cd "' . $toolsDir . '" && npm run print-batch:worker';
$cmdChromium = 'cd "' . $toolsDir . '" && npx playwright install chromium';
$command = function ($cmd) {
    return '<div class="d-flex align-items-center gap-2 bg-light border rounded-3 p-2 my-1">'
        . '<code class="flex-grow-1 text-break">' . html_escape($cmd) . '</code>'
        . '<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill btn-salin" data-cmd="' . html_escape($cmd) . '">Salin</button></div>';
};
?>
<details class="admin-card mb-4" id="panduanWorker"<?= $state === 'active' ? '' : ' open' ?>>
    <summary class="section-title h5 mb-0"><i class="fa-solid fa-circle-info me-2"></i>Panduan Worker PDF</summary>

    <div class="small mt-3">
        <p class="text-muted">Worker adalah program di komputer server yang membuat file PDF. Sertifikat dan SPTJM memakai worker yang sama, jadi cukup dijalankan satu kali.</p>

        <div data-worker-state="missing"<?= $state === 'missing' ? '' : ' hidden' ?>>
            <div class="fw-semibold text-danger mb-2">Worker belum terpasang di komputer ini.</div>
            <ol class="mb-2">
                <li>Pasang <strong>Node.js 18 atau lebih baru</strong> dari nodejs.org, lalu cek dengan <code>node -v</code>.</li>
                <li>Buka Terminal dan pasang paket worker beserta Chromium (perlu internet):<?= $command($cmdInstall) ?></li>
                <li>Beri Apache dan worker izin ke folder antrean dan hasil (cukup sekali):<?= $command($cmdPermission) ?></li>
                <li>Jalankan worker:<?= $command($cmdRun) ?></li>
                <li>Muat ulang halaman ini.</li>
            </ol>
        </div>

        <div data-worker-state="stopped"<?= $state === 'stopped' ? '' : ' hidden' ?>>
            <div class="fw-semibold text-danger mb-2">Worker sudah terpasang, tetapi belum berjalan.</div>
            <ol class="mb-2">
                <li>Buka Terminal dan jalankan:<?= $command($cmdRun) ?></li>
                <li>Biarkan jendela Terminal tetap terbuka selama generate. Hentikan dengan <kbd>Ctrl</kbd> + <kbd>C</kbd>.</li>
                <li>Status di halaman ini berubah menjadi aktif dalam beberapa detik.</li>
            </ol>
        </div>

        <div data-worker-state="active"<?= $state === 'active' ? '' : ' hidden' ?>>
            <div class="fw-semibold text-success mb-2">Worker aktif. Cara memakai:</div>
            <ol class="mb-2">
                <li>Cari dan centang peserta, atau tekan <strong>Pilih Semua</strong>.</li>
                <li>Tekan <strong>Generate</strong> lalu konfirmasi.</li>
                <li>Tunggu sampai progres 100%, lalu tekan <strong>Download ZIP</strong>. Batch lama bisa diunduh lagi dari Riwayat Batch.</li>
            </ol>
        </div>

        <div class="fw-semibold mt-3">Jika ada masalah</div>
        <ul class="mb-0">
            <li>Job gagal karena Chromium tidak ditemukan:<?= $command($cmdChromium) ?></li>
            <li>Worker sudah jalan tetapi terbaca tidak aktif, atau hasil tidak bisa diunduh: jalankan lagi perintah izin.<?= $command($cmdPermission) ?></li>
            <li>Job berhenti di tengah: jalankan worker, lalu generate ulang. Nomor yang sudah diambil dipakai kembali.</li>
            <li>Perintah di atas untuk macOS dan Linux.</li>
        </ul>
    </div>
</details>
<script>
document.querySelectorAll('.btn-salin').forEach(function(btn){
    btn.addEventListener('click',function(){
        var text=btn.getAttribute('data-cmd');
        function done(){ btn.textContent='Tersalin'; setTimeout(function(){ btn.textContent='Salin'; },1500); }
        // Clipboard API hanya ada di localhost/HTTPS; panel bisa dibuka lewat IP jaringan lokal.
        function fallback(){
            var area=document.createElement('textarea'); area.value=text; document.body.appendChild(area); area.select();
            if(document.execCommand('copy')) done();
            area.remove();
        }
        if(navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(done,fallback); else fallback();
    });
});
</script>
