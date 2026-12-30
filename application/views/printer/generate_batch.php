<?php defined('BASEPATH') OR exit('No direct script access allowed');
$subject = $batch['subject'] ?? 'peserta'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Printer',
    'title'=>$batch['title'],
    'description'=>$batch['description'],
    'actions'=>[['tag'=>'a','href'=>site_url('dashboard'),'label'=>'Kembali','class'=>'btn-outline-secondary']]
], TRUE) ?>

<?= $this->load->view('printer/_panduan_worker', ['worker_installed'=>$worker_installed, 'worker_active'=>$worker_active], TRUE) ?>

<section class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="section-title mb-1">Pilih <?= ucfirst($subject) ?></h5>
            <p class="text-muted small mb-0" id="countInfo">0 <?= $subject ?> terpilih dari <?= count($peserta) ?> total</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="btnSelectAll"><i class="fa-solid fa-check-double me-1"></i>Pilih Semua</button>
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="btnDeselectAll">Batalkan Semua</button>
            <button type="button" class="btn btn-sm btn-admin-brand rounded-pill" id="btnGenerate"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>Generate</button>
        </div>
    </div>

    <div id="workerStatus" class="alert small py-2">Memeriksa status worker...</div>

    <div class="mb-3">
        <input type="text" class="form-control" id="filterPeserta" placeholder="Cari nama atau kontingen...">
    </div>

    <div class="table-shell admin-table-scroller" style="max-height:500px; overflow-y:auto;">
        <table class="table table-sm admin-table mb-0" id="tableGenerate">
            <thead style="position:sticky; top:0; background:#fff; z-index:1;"><tr><th><input type="checkbox" id="checkAll"></th><th>Nama</th><th>Kontingen</th><th>Jenis</th></tr></thead>
            <tbody>
            <?php foreach($peserta as $p): ?>
            <tr data-search="<?= html_escape(strtolower($p['nama'].' '.$p['kontingen'])) ?>">
                <td><input type="checkbox" class="check-peserta" value="<?= html_escape($p['jenis'].':'.$p['id']) ?>"></td>
                <td><?= html_escape($p['nama']) ?></td>
                <td><?= html_escape($p['kontingen']) ?></td>
                <td><span class="badge bg-<?= ['tanding'=>'danger','seni'=>'primary'][$p['jenis']] ?? 'dark' ?>"><?= html_escape($p['jenis']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="admin-card mb-4">
    <h5 class="section-title mb-3">Riwayat Batch</h5>
    <div id="batchList" class="d-flex flex-column gap-2"><div class="text-center text-muted small py-3">Memuat riwayat...</div></div>
</section>

<div id="jobStatus" class="admin-card d-none">
    <h5 class="section-title mb-2">Status Job Aktif</h5>
    <div class="progress mb-2" style="height:1.2rem;"><div class="progress-bar progress-bar-striped progress-bar-animated" id="jobProgress" style="width:0%">0%</div></div>
    <p class="small text-muted mb-2" id="jobMessage"></p>
</div>

<script>
(function(){
    var csrfName='<?= $this->security->get_csrf_token_name() ?>';
    var csrfHash='<?= $this->security->get_csrf_hash() ?>';
    var generateUrl='<?= site_url($batch['base'].'/proses') ?>';
    var statusUrl='<?= site_url($batch['base'].'/riwayat') ?>';
    var downloadBase='<?= site_url($batch['base'].'/download') ?>/';
    var statusSingleBase='<?= site_url($batch['base'].'/status') ?>/';
    var deleteBase='<?= site_url($batch['base'].'/hapus') ?>/';
    var noun=<?= json_encode($batch['noun']) ?>;

    var $checkAll=document.getElementById('checkAll');
    var $filter=document.getElementById('filterPeserta');
    var $countInfo=document.getElementById('countInfo');
    var $worker=document.getElementById('workerStatus');
    var $batchList=document.getElementById('batchList');
    var $jobStatus=document.getElementById('jobStatus');
    var $jobProgress=document.getElementById('jobProgress');
    var $jobMessage=document.getElementById('jobMessage');

    function getChecks(){ return document.querySelectorAll('.check-peserta'); }
    // Baris yang disembunyikan pencarian tidak ikut "Pilih Semua".
    function getVisibleChecks(){ return Array.prototype.filter.call(getChecks(),function(cb){ return cb.closest('tr').style.display!=='none'; }); }
    function updateCount(){
        var c=0; getChecks().forEach(function(cb){ if(cb.checked) c++; });
        $countInfo.textContent=c+' <?= $subject ?> terpilih dari <?= count($peserta) ?> total';
        var visible=getVisibleChecks();
        if($checkAll) $checkAll.checked=visible.length>0&&visible.every(function(cb){ return cb.checked; });
        return c;
    }
    function setVisible(checked){ getVisibleChecks().forEach(function(cb){ cb.checked=checked; }); updateCount(); }
    document.addEventListener('change',function(e){ if(e.target.classList.contains('check-peserta')||e.target.id==='checkAll') updateCount(); });
    if($checkAll){
        $checkAll.addEventListener('change',function(){ setVisible($checkAll.checked); });
    }
    document.getElementById('btnSelectAll')?.addEventListener('click',function(){ setVisible(true); });
    document.getElementById('btnDeselectAll')?.addEventListener('click',function(){ getChecks().forEach(function(cb){ cb.checked=false; }); updateCount(); });
    $filter?.addEventListener('input',function(){ var q=this.value.toLowerCase(); document.querySelectorAll('#tableGenerate tbody tr').forEach(function(tr){ var s=tr.getAttribute('data-search')||''; tr.style.display=s.indexOf(q)>-1?'':'none'; }); updateCount(); });

    function esc(v){ var d=document.createElement('div'); d.textContent=String(v); return d.innerHTML.replace(/"/g,'&quot;'); }
    // Sesi/token kedaluwarsa dibalas halaman HTML, bukan JSON.
    function requestJson(url,options){
        options=options||{};
        options.headers={'X-Requested-With':'XMLHttpRequest'};
        return fetch(url,options).then(function(r){
            return r.json().catch(function(){ throw new Error('Sesi habis atau server bermasalah (HTTP '+r.status+'). Muat ulang halaman.'); });
        });
    }

    function showWorker(active,installed){
        var state=active?'active':(installed?'stopped':'missing');
        document.querySelectorAll('[data-worker-state]').forEach(function(el){ el.hidden=el.getAttribute('data-worker-state')!==state; });
        $worker.className='alert small py-2 '+(active?'alert-success':'alert-danger');
        $worker.textContent=active?'Worker PDF aktif':'Worker PDF tidak aktif. Ikuti Panduan Worker PDF di atas.';
    }

    function loadBatches(){
        return requestJson(statusUrl).then(function(res){
            if(!res.ok) throw new Error(res.message||'Gagal memuat riwayat');
            if(res.csrf_hash) csrfHash=res.csrf_hash;
            showWorker(res.worker_active,res.worker_installed);
            renderBatches(res.batches||[],res.worker_active);
        }).catch(function(e){ $worker.className='alert alert-warning small py-2'; $worker.textContent='Gagal memuat status worker: '+e.message; });
    }
    // Berkala supaya status worker berubah tanpa muat ulang halaman.
    function refresh(){ loadBatches().then(function(){ setTimeout(refresh,5000); }); }

    function renderBatches(batches,workerActive){
        if(!batches.length){ $batchList.innerHTML='<div class="text-muted small text-center py-3">Belum ada batch.</div>'; return; }
        var html='';
        batches.forEach(function(b){
            var pct=b.total?Math.round((b.processed/b.total)*100):0;
            html+='<div class="border rounded-3 p-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">';
            html+='<div><code class="small">'+esc(b.job_id.slice(0,8))+'</code> <span class="badge bg-'+(b.status==='completed'?'success':(b.status==='failed'?'danger':'warning'))+' ms-2">'+esc(b.status)+'</span><div class="small text-muted">'+esc(b.message)+' — '+esc(new Date(b.created_at).toLocaleString('id-ID'))+'</div><div class="progress mt-1" style="height:6px; width:160px;"><div class="progress-bar" style="width:'+pct+'%"></div></div></div>';
            html+='<div class="d-flex gap-2 flex-wrap">';
            if(b.status==='completed'){ html+='<a href="'+downloadBase+b.job_id+'/zip" class="btn btn-sm btn-admin-brand rounded-pill">Download ZIP</a>'; }
            html+='<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill btn-check-status" data-id="'+b.job_id+'">Cek Status</button>';
            if(!(workerActive&&(b.status==='queued'||b.status==='processing'))){ html+='<button type="button" class="btn btn-sm btn-outline-danger rounded-pill btn-delete-batch" data-id="'+b.job_id+'">Hapus</button>'; }
            html+='</div></div>';
        });
        $batchList.innerHTML=html;
    }

    document.addEventListener('click',function(e){
        var btn=e.target.closest('.btn-check-status');
        if(!btn) return;
        var id=btn.getAttribute('data-id');
        requestJson(statusSingleBase+id).then(function(res){
            if(res.ok){ Swal.fire({title:'Status '+res.status, html: '<p>'+esc(res.message)+'</p><p>'+res.processed+'/'+res.total+'</p>', icon: res.status==='completed'?'success':'info'}); }
            else Swal.fire('Gagal', res.message||'Tidak ditemukan','error');
        }).catch(function(e){ toastr.error(e.message); });
    });

    var polling=null, activeJob=null;
    document.addEventListener('click',function(e){
        var btn=e.target.closest('.btn-delete-batch');
        if(!btn) return;
        var id=btn.getAttribute('data-id');
        Swal.fire({title:'Hapus batch '+id.slice(0,8)+'?', text:'Riwayat beserta file PDF dan ZIP dihapus permanen.', icon:'warning', showCancelButton:true, confirmButtonColor:'#c60000', confirmButtonText:'Ya, Hapus', cancelButtonText:'Batal'}).then(function(r){
            if(!r.isConfirmed) return;
            var fd=new FormData();
            fd.append(csrfName,csrfHash);
            requestJson(deleteBase+id,{method:'POST',body:fd}).then(function(res){
                if(res.csrf_hash) csrfHash=res.csrf_hash;
                if(!res.ok) throw new Error(res.message||'Gagal menghapus batch');
                toastr.success('Batch dihapus');
                if(activeJob===id){ clearInterval(polling); activeJob=null; $jobStatus.classList.add('d-none'); }
                loadBatches();
            }).catch(function(e){ toastr.error(e.message); });
        });
    });
    document.getElementById('btnGenerate')?.addEventListener('click',function(){
        var selected=[];
        getChecks().forEach(function(cb){ if(cb.checked) selected.push(cb.value); });
        if(!selected.length){ toastr.warning('Pilih minimal satu <?= $subject ?>'); return; }
        Swal.fire({title:'Generate '+selected.length+' '+noun+'?', text:'Proses akan berjalan di background via worker PDF.', icon:'question', showCancelButton:true, confirmButtonColor:'#c60000', confirmButtonText:'Ya, Generate'}).then(function(r){
            if(!r.isConfirmed) return;
            var fd=new FormData();
            fd.append(csrfName,csrfHash);
            // Satu field JSON agar pilihan banyak tidak terpotong max_input_vars.
            fd.append('peserta',JSON.stringify(selected));
            var $btn=document.getElementById('btnGenerate');
            $btn.disabled=true;
            requestJson(generateUrl,{method:'POST',body:fd}).then(function(res){
                if(res.csrf_hash) csrfHash=res.csrf_hash;
                if(!res.ok) throw new Error(res.message||'Gagal create job');
                toastr.success('Job dibuat: '+res.job_id.slice(0,8));
                $jobStatus.classList.remove('d-none');
                startPolling(res.job_id);
                loadBatches();
            }).catch(function(e){ toastr.error(e.message); }).then(function(){ $btn.disabled=false; });
        });
    });

    function startPolling(jobId){
        if(polling) clearInterval(polling);
        activeJob=jobId;
        $jobProgress.style.width='0%'; $jobProgress.textContent='0%';
        $jobMessage.textContent='';
        $jobProgress.classList.remove('bg-success','bg-danger');
        $jobProgress.classList.add('progress-bar-animated');
        function poll(){
            requestJson(statusSingleBase+jobId).then(function(res){
                if(!res.ok){ $jobMessage.textContent=res.message||'Job tidak ditemukan'; return; }
                var pct=res.total?Math.round((res.processed/res.total)*100):0;
                $jobProgress.style.width=pct+'%'; $jobProgress.textContent=pct+'%';
                // Pesan hanya untuk kegagalan; hasil selesai dilihat di Riwayat Batch.
                $jobMessage.textContent=['queued','processing','completed'].indexOf(res.status)>-1?'':res.message;
                if(res.status==='completed'){
                    clearInterval(polling);
                    $jobProgress.classList.remove('progress-bar-animated'); $jobProgress.classList.add('bg-success');
                    toastr.success('Batch selesai!');
                    loadBatches();
                }else if(res.status==='failed'){
                    clearInterval(polling);
                    $jobProgress.classList.add('bg-danger');
                }
            }).catch(function(e){ clearInterval(polling); $jobMessage.textContent=e.message; });
        }
        poll();
        polling=setInterval(poll,2000);
    }

    refresh();
    updateCount();
})();
</script>
