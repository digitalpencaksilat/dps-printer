<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape($title ?? 'Printer Panel') ?> - <?= html_escape($eventName ?? 'Digital Pencak Silat') ?></title>
    <?php foreach (['fonts', 'bootstrap.min', 'dataTables.bootstrap5.min', 'responsive.bootstrap5.min', 'buttons.bootstrap5.min', 'toastr.min', 'all.min'] as $asset): ?>
        <link rel="stylesheet" href="<?= base_url('assets/vendor/css/' . $asset . '.css') ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/admin/admin.css') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-digital-pencak-silat.png') ?>">
</head>
<?php
$activeMenu = $activeMenu ?? '';
$eventNameV = $eventName ?? 'Digital Pencak Silat';
$logoPath = base_url('assets/img/logo-digital-pencak-silat.png');
$eventLogoV = $eventLogo ?? $logoPath;
if(empty($eventLogoV)) $eventLogoV = $logoPath;
?>
<body class="admin-body">
    <div class="admin-sidebar-overlay" data-admin-sidebar-close></div>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div class="admin-sidebar-head">
                <a href="<?= site_url('dashboard') ?>" class="admin-brand text-decoration-none text-reset flex-grow-1">
                    <img src="<?= html_escape($eventLogoV) ?>" alt="DPS Logo" style="width:48px;height:48px;object-fit:contain;border-radius:10px;background:#fff;padding:4px;">
                    <div>
                        <div class="admin-brand-title h4 mb-1">Printer Panel</div>
                        <div class="admin-brand-subtitle small"><?= html_escape($eventNameV) ?></div>
                    </div>
                </a>
                <button type="button" class="admin-sidebar-close" data-admin-sidebar-close aria-label="Tutup menu"><i class="fas fa-xmark"></i></button>
            </div>

            <div>
                <div class="admin-section-label mb-2">Navigasi</div>
                <nav class="d-flex flex-column gap-2">
                    <a class="admin-nav-link <?= $activeMenu==='dashboard'?'active':'' ?>" href="<?= site_url('dashboard') ?>">
                        <span class="label-block"><i class="fas fa-chart-line"></i><span>Dashboard</span></span>
                    </a>

                    <a class="admin-nav-link <?= $activeMenu==='tata_letak'?'active':'' ?>" href="<?= site_url('pengaturan-tata-letak') ?>">
                        <span class="label-block"><i class="fas fa-pen-ruler"></i><span>Tata Letak Sertifikat</span></span>
                    </a>

                    <a class="admin-nav-link <?= $activeMenu==='sptjm_settings'?'active':'' ?>" href="<?= site_url('sptjm/pengaturan') ?>">
                        <span class="label-block"><i class="fas fa-file-pen"></i><span>Pengaturan SPTJM</span></span>
                    </a>

                    <?php $isPemenang = in_array($activeMenu, ['perolehan_tanding', 'perolehan_seni'], true); ?>
                    <div>
                        <a class="admin-nav-link <?= $isPemenang?'active':'' ?>" data-bs-toggle="collapse" href="#printerPemenangSubmenu" role="button" aria-expanded="<?= $isPemenang?'true':'false' ?>" aria-controls="printerPemenangSubmenu">
                            <span class="label-block"><i class="fas fa-trophy"></i><span>Sertifikat Pemenang</span></span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <div class="admin-submenu collapse <?= $isPemenang?'show':'' ?>" id="printerPemenangSubmenu">
                            <div class="admin-submenu-inner">
                                <a class="admin-submenu-link <?= $activeMenu==='perolehan_tanding'?'active':'' ?>" href="<?= site_url('perolehan-medali-tanding') ?>">Peserta Tanding</a>
                                <a class="admin-submenu-link <?= $activeMenu==='perolehan_seni'?'active':'' ?>" href="<?= site_url('perolehan-medali-seni') ?>">Peserta Seni</a>
                            </div>
                        </div>
                    </div>

                    <?php $isCetak = in_array($activeMenu, ['cetak_tanding','cetak_seni','cetak_official'], true); ?>
                    <div>
                        <a class="admin-nav-link <?= $isCetak?'active':'' ?>" data-bs-toggle="collapse" href="#printerCetakSubmenu" role="button" aria-expanded="<?= $isCetak?'true':'false' ?>" aria-controls="printerCetakSubmenu">
                            <span class="label-block"><i class="fas fa-certificate"></i><span>Sertifikat Peserta</span></span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <div class="admin-submenu collapse <?= $isCetak?'show':'' ?>" id="printerCetakSubmenu">
                            <div class="admin-submenu-inner">
                                <a class="admin-submenu-link <?= $activeMenu==='cetak_tanding'?'active':'' ?>" href="<?= site_url('sertifikat/peserta-tanding') ?>">Peserta Tanding</a>
                                <a class="admin-submenu-link <?= $activeMenu==='cetak_seni'?'active':'' ?>" href="<?= site_url('sertifikat/peserta-seni') ?>">Peserta Seni</a>
                                <a class="admin-submenu-link <?= $activeMenu==='cetak_official'?'active':'' ?>" href="<?= site_url('sertifikat/official') ?>">Official</a>
                            </div>
                        </div>
                    </div>

                    <?php $isSptjm = in_array($activeMenu, ['sptjm_tanding','sptjm_seni'], true); ?>
                    <div>
                        <a class="admin-nav-link <?= $isSptjm?'active':'' ?>" data-bs-toggle="collapse" href="#printerSptjmSubmenu" role="button" aria-expanded="<?= $isSptjm?'true':'false' ?>" aria-controls="printerSptjmSubmenu">
                            <span class="label-block"><i class="fas fa-file-signature"></i><span>SPTJM</span></span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <div class="admin-submenu collapse <?= $isSptjm?'show':'' ?>" id="printerSptjmSubmenu">
                            <div class="admin-submenu-inner">
                                <a class="admin-submenu-link <?= $activeMenu==='sptjm_tanding'?'active':'' ?>" href="<?= site_url('sptjm/peserta-tanding') ?>">Peserta Tanding</a>
                                <a class="admin-submenu-link <?= $activeMenu==='sptjm_seni'?'active':'' ?>" href="<?= site_url('sptjm/peserta-seni') ?>">Peserta Seni</a>
                            </div>
                        </div>
                    </div>

                    <?php $isGenerate = in_array($activeMenu, ['generate_sertifikat','generate_sertifikat_official','generate_sptjm'], true); ?>
                    <div>
                        <a class="admin-nav-link <?= $isGenerate?'active':'' ?>" data-bs-toggle="collapse" href="#printerGenerateSubmenu" role="button" aria-expanded="<?= $isGenerate?'true':'false' ?>" aria-controls="printerGenerateSubmenu">
                            <span class="label-block"><i class="fas fa-file-zipper"></i><span>Generate Batch</span></span>
                            <i class="fas fa-chevron-right chevron"></i>
                        </a>
                        <div class="admin-submenu collapse <?= $isGenerate?'show':'' ?>" id="printerGenerateSubmenu">
                            <div class="admin-submenu-inner">
                                <a class="admin-submenu-link <?= $activeMenu==='generate_sertifikat'?'active':'' ?>" href="<?= site_url('generate-sertifikat') ?>">Sertifikat</a>
                                <a class="admin-submenu-link <?= $activeMenu==='generate_sertifikat_official'?'active':'' ?>" href="<?= site_url('generate-sertifikat-official') ?>">Sertifikat Official</a>
                                <a class="admin-submenu-link <?= $activeMenu==='generate_sptjm'?'active':'' ?>" href="<?= site_url('sptjm/generate') ?>">SPTJM</a>
                            </div>
                        </div>
                    </div>

                </nav>
            </div>

            <div class="mt-auto">
                <a href="<?= site_url('logout') ?>" class="btn btn-admin-logout w-100 rounded-pill" title="Logout"><i class="fas fa-sign-out-alt me-2"></i><span class="logout-label">Logout</span></a>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-actions">
                    <div>
                        <div class="eyebrow">Area Admin Printer</div>
                        <h1 class="admin-page-title h2 mb-0"><?= html_escape($title ?? 'Printer Panel') ?></h1>
                    </div>
                    <button type="button" class="admin-collapse-toggle" data-admin-sidebar-collapse aria-label="Minimize sidebar" title="Minimize sidebar"><i class="fas fa-angles-left"></i></button>
                    <button type="button" class="admin-mobile-toggle" data-admin-sidebar-open aria-label="Buka menu"><i class="fas fa-bars"></i></button>
                </div>
            </header>

            <div class="admin-content">
                <?= $content ?? '' ?>
            </div>

            <footer class="admin-footer">
                <span>&copy; <?= date('Y') ?> Digital Pencak Silat. All Rights Reserved.</span>
                <span class="footer-version">Version <?= html_escape(app_version()) ?></span>
            </footer>
        </main>
    </div>

    <?php foreach ([
        'bootstrap.bundle.min', 'jquery-3.7.1.min', 'jquery.dataTables.min', 'dataTables.bootstrap5.min',
        'dataTables.responsive.min', 'responsive.bootstrap5.min', 'jszip.min', 'dataTables.buttons.min',
        'buttons.bootstrap5.min', 'buttons.html5.min', 'buttons.print.min', 'buttons.colVis.min',
        'sweetalert2.all.min', 'toastr.min',
    ] as $asset): ?>
        <script src="<?= base_url('assets/vendor/js/' . $asset . '.js') ?>"></script>
    <?php endforeach; ?>
    <script src="<?= base_url('assets/js/admin/admin-export-datatable.js') ?>"></script>

    <script>
        toastr.options={closeButton:true,progressBar:true,newestOnTop:true,positionClass:'toast-top-right',timeOut:4000};
        <?php if($this->session->flashdata('status')===true): ?>
            toastr.success(<?= json_encode((string)$this->session->flashdata('message')) ?>);
        <?php elseif($this->session->flashdata('status')===false): ?>
            toastr.error(<?= json_encode((string)$this->session->flashdata('message')) ?>);
        <?php endif; ?>

        window.initAdminDataTable=function(selector,opts){
            if(!window.jQuery || !$(selector).length) return null;
            return $(selector).DataTable(Object.assign({responsive:false,scrollX:false,autoWidth:false,pageLength:25,language:{search:'',searchPlaceholder:'Cari data...',lengthMenu:'Tampilkan _MENU_ data',info:'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',infoEmpty:'Belum ada data',zeroRecords:'Data tidak ditemukan',paginate:{previous:'Sebelumnya',next:'Berikutnya'}},dom:"<'admin-table-toolbar d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3'<'d-flex align-items-center gap-2'l><'admin-search'f>><'table-responsive'tr><'d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mt-3'<'small text-muted'i><'p-0'p>>"},opts));
        };

        window.confirmAdminAction=function(target,title,text,confirmText){
            confirmText=confirmText||'Lanjutkan';
            Swal.fire({title:title,text:text,icon:'warning',showCancelButton:true,confirmButtonText:confirmText,cancelButtonText:'Batal',confirmButtonColor:'#b91c1c',cancelButtonColor:'#6b7280'}).then(function(result){
                if(!result.isConfirmed||!target) return;
                if(typeof target.submit==='function'){ target.submit(); return; }
                var href=target.getAttribute?target.getAttribute('href'):null; if(href) window.location.href=href;
            });
            return false;
        };

        document.addEventListener('DOMContentLoaded',function(){
            var body=document.body;
            var openBtn=document.querySelector('[data-admin-sidebar-open]');
            var closeBtns=document.querySelectorAll('[data-admin-sidebar-close]');
            var collBtn=document.querySelector('[data-admin-sidebar-collapse]');
            var KEY='dps_printer_sidebar_collapsed_v1';
            var applyCollapsed=function(c){ body.classList.toggle('admin-sidebar-collapsed',c); if(!collBtn) return; collBtn.setAttribute('aria-pressed',c?'true':'false'); collBtn.title=c?'Expand sidebar':'Minimize sidebar'; var ic=collBtn.querySelector('i'); if(ic) ic.className=c?'fas fa-angles-right':'fas fa-angles-left'; };
            var getStored=function(){ try{ return localStorage.getItem(KEY)==='1'; }catch(e){ return false; } };
            var setStored=function(c){ try{ localStorage.setItem(KEY,c?'1':'0'); }catch(e){} };
            var openSidebar=function(){ body.classList.add('admin-sidebar-open'); };
            var closeSidebar=function(){ body.classList.remove('admin-sidebar-open'); };
            openBtn&&openBtn.addEventListener('click',openSidebar);
            closeBtns.forEach(function(b){ b.addEventListener('click',closeSidebar); });
            applyCollapsed(getStored());
            collBtn&&collBtn.addEventListener('click',function(){ var next=!body.classList.contains('admin-sidebar-collapsed'); applyCollapsed(next); setStored(next); });
            document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeSidebar(); });
            document.querySelectorAll('.admin-datatable').forEach(function(t){
                if(!t.id) t.id='admin-table-'+Math.random().toString(36).slice(2,10);
                if(window.jQuery && window.jQuery.fn.DataTable && window.jQuery.fn.DataTable.isDataTable && window.jQuery.fn.DataTable.isDataTable('#'+t.id)) return;
                window.initAdminDataTable('#'+t.id);
            });
            document.querySelectorAll('.admin-datatable-export').forEach(function(t){
                if(!t.id) t.id='admin-table-'+Math.random().toString(36).slice(2,10);
                if(window.jQuery && window.jQuery.fn.DataTable && window.jQuery.fn.DataTable.isDataTable && window.jQuery.fn.DataTable.isDataTable('#'+t.id)) return;
                var cfg={}; var attr=t.getAttribute('data-export-config'); if(attr){ try{ cfg=JSON.parse(attr); }catch(e){} } window.initAdminExportTable&&window.initAdminExportTable('#'+t.id,cfg);
            });
        });
    </script>
    <?= $extra_js ?? '' ?>
</body>
</html>
