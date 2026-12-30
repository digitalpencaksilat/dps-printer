<?php $activeMenu='generate_sertifikat'; ?>
<?= $this->load->view('components/action_toolbar', [
    'eyebrow'=>'Printer',
    'title'=>'Generate Batch Sertifikat PDF',
    'description'=>'Pilih peserta lalu generate PDF batch. Membutuhkan worker Node.js (bracket-pdf-worker.js) berjalan.',
    'actions'=>[['tag'=>'a','href'=>site_url('dashboard'),'label'=>'Kembali','class'=>'btn-outline-secondary']]
], TRUE) ?>

<section class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="section-title mb-1">Pilih Peserta</h5>
            <p class="text-muted small mb-0" id="countInfo">0 peserta terpilih dari <?= count($peserta) ?> total</p>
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
                <td><span class="badge bg-<?= $p['jenis']==='tanding'?'danger':'primary' ?>"><?= html_escape($p['jenis']) ?></span></td>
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
    <div id="jobFiles" class="d-flex flex-wrap gap-2"></div>
</div>

<script>
(function(){
    var csrfName='<?= $this->security->get_csrf_token_name() ?>';
    var csrfHash='<?= $this->security->get_csrf_hash() ?>';
    var generateUrl='<?= site_url('generate-sertifikat/proses') ?>';
    var statusUrl='<?= site_url('generate-sertifikat/riwayat') ?>';
    var downloadBase='<?= site_url('generate-sertifikat/download') ?>/';
    var statusSingleBase='<?= site_url('generate-sertifikat/status') ?>/';

    var $checkAll=document.getElementById('checkAll');
    var $filter=document.getElementById('filterPeserta');
    var $countInfo=document.getElementById('countInfo');
    var $worker=document.getElementById('workerStatus');
    var $batchList=document.getElementById('batchList');
    var $jobStatus=document.getElementById('jobStatus');
    var $jobProgress=document.getElementById('jobProgress');
    var $jobMessage=document.getElementById('jobMessage');
    var $jobFiles=document.getElementById('jobFiles');

    function getChecks(){ return document.querySelectorAll('.check-peserta'); }
    function updateCount(){ var c=0; getChecks().forEach(function(cb){ if(cb.checked) c++; }); $countInfo.textContent=c+' peserta terpilih dari <?= count($peserta) ?> total'; return c; }
    document.addEventListener('change',function(e){ if(e.target.classList.contains('check-peserta')||e.target.id==='checkAll') updateCount(); });
    if($checkAll){
        $checkAll.addEventListener('change',function(){ getChecks().forEach(function(cb){ cb.checked=$checkAll.checked; }); updateCount(); });
    }
    document.getElementById('btnSelectAll')?.addEventListener('click',function(){ getChecks().forEach(function(cb){ cb.checked=true; }); if($checkAll) $checkAll.checked=true; updateCount(); });
    document.getElementById('btnDeselectAll')?.addEventListener('click',function(){ getChecks().forEach(function(cb){ cb.checked=false; }); if($checkAll) $checkAll.checked=false; updateCount(); });
    $filter?.addEventListener('input',function(){ var q=this.value.toLowerCase(); document.querySelectorAll('#tableGenerate tbody tr').forEach(function(tr){ var s=tr.getAttribute('data-search')||''; tr.style.display=s.indexOf(q)>-1?'':'none'; }); });

    function loadBatches(){
        fetch(statusUrl,{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){ return r.json(); }).then(function(res){
            if(!res.ok) throw new Error(res.message||'Gagal load');
            var active=res.worker_active;
            if($worker){
                $worker.className='alert small py-2 '+(active?'alert-success':'alert-danger');
                $worker.textContent=active?'Worker PDF aktif':'Worker PDF tidak aktif - batch tidak akan diproses. Jalankan: node tools/bracket-pdf-worker.js';
            }
            renderBatches(res.batches||[]);
        }).catch(function(e){ if($worker){ $worker.className='alert alert-warning small py-2'; $worker.textContent='Gagal memuat status worker: '+e.message; } });
    }

    function renderBatches(batches){
        if(!batches.length){ $batchList.innerHTML='<div class="text-muted small text-center py-3">Belum ada batch.</div>'; return; }
        var html='';
        batches.forEach(function(b){
            var pct=b.total?Math.round((b.processed/b.total)*100):0;
            html+='<div class="border rounded-3 p-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">';
            html+='<div><code class="small">'+b.job_id.slice(0,8)+'</code> <span class="badge bg-'+(b.status==='completed'?'success':(b.status==='failed'?'danger':'warning'))+' ms-2">'+b.status+'</span><div class="small text-muted">'+b.message+' — '+b.created_at+'</div><div class="progress mt-1" style="height:6px; width:160px;"><div class="progress-bar" style="width:'+pct+'%"></div></div></div>';
            html+='<div class="d-flex gap-2 flex-wrap">';
            if(b.status==='completed'){ html+='<a href="'+downloadBase+b.job_id+'/zip" class="btn btn-sm btn-admin-brand rounded-pill">Download ZIP</a>'; }
            html+='<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill btn-check-status" data-id="'+b.job_id+'">Cek Status</button>';
            html+='</div></div>';
        });
        $batchList.innerHTML=html;
    }

    document.addEventListener('click',function(e){
        var btn=e.target.closest('.btn-check-status');
        if(!btn) return;
        var id=btn.getAttribute('data-id');
        fetch(statusSingleBase+id).then(function(r){return r.json();}).then(function(res){
            if(res.ok){ Swal.fire({title:'Status '+res.status, html: '<p>'+res.message+'</p><p>'+res.processed+'/'+res.total+'</p>', icon: res.status==='completed'?'success':'info'}); }
            else Swal.fire('Gagal', res.message||'Tidak ditemukan','error');
        });
    });

    var polling=null;
    document.getElementById('btnGenerate')?.addEventListener('click',function(){
        var selected=[];
        getChecks().forEach(function(cb){ if(cb.checked) selected.push(cb.value); });
        if(!selected.length){ toastr.warning('Pilih minimal satu peserta'); return; }
        Swal.fire({title:'Generate '+selected.length+' sertifikat?', text:'Proses akan berjalan di background via worker PDF.', icon:'question', showCancelButton:true, confirmButtonColor:'#c60000', confirmButtonText:'Ya, Generate'}).then(function(r){
            if(!r.isConfirmed) return;
            var fd=new FormData();
            fd.append(csrfName,csrfHash);
            selected.forEach(function(v){ fd.append('peserta[]',v); });
            fetch(generateUrl,{method:'POST',body:fd,headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json();}).then(function(res){
                if(res.csrf_hash) csrfHash=res.csrf_hash;
                if(!res.ok) throw new Error(res.message||'Gagal create job');
                toastr.success('Job dibuat: '+res.job_id.slice(0,8));
                $jobStatus.classList.remove('d-none');
                startPolling(res.job_id);
                loadBatches();
            }).catch(function(e){ toastr.error(e.message); });
        });
    });

    function startPolling(jobId){
        if(polling) clearInterval(polling);
        function poll(){
            fetch(statusSingleBase+jobId).then(function(r){return r.json();}).then(function(res){
                if(!res.ok){ $jobMessage.textContent=res.message||'Job tidak ditemukan'; return; }
                var pct=res.total?Math.round((res.processed/res.total)*100):0;
                $jobProgress.style.width=pct+'%'; $jobProgress.textContent=pct+'% ('+res.processed+'/'+res.total+')';
                $jobMessage.textContent=res.message;
                if(res.status==='completed'){
                    clearInterval(polling);
                    $jobProgress.classList.remove('progress-bar-animated'); $jobProgress.classList.add('bg-success');
                    toastr.success('Batch selesai!');
                    $jobFiles.innerHTML='<a href="'+downloadBase+jobId+'/zip" class="btn btn-sm btn-admin-brand rounded-pill">Download ZIP</a>';
                    if(res.files && res.files.length){
                        var html='';
                        res.files.forEach(function(f){ html+='<a href="'+downloadBase+jobId+'/'+f.id+'" class="btn btn-sm btn-outline-secondary rounded-pill">'+f.name+'</a>'; });
                        $jobFiles.innerHTML+=html;
                    }
                    loadBatches();
                }else if(res.status==='failed'){
                    clearInterval(polling);
                    $jobProgress.classList.add('bg-danger');
                }
            });
        }
        poll();
        polling=setInterval(poll,2000);
    }

    loadBatches();
    updateCount();
})();
</script>
