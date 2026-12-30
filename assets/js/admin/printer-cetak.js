window.printSertifikat = function(btn){
    var d=btn.dataset;
    var form=document.getElementById('formPrintSertifikat');
    if(!form) return;
    form.setAttribute('action', d.link);
    document.getElementById('pmNomor').value = d.nomor||'';
    document.getElementById('pmNama').value = d.nama||'';
    document.getElementById('pmKategori').value = d.kategori||'';
    document.getElementById('pmKontingen').value = d.kontingen||'';
    document.getElementById('pmSekolah').value = d.sekolah||'';
    var modalEl=document.getElementById('modalPrintSertifikat');
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
};

window.initPrinterCetakTable = function(selector, options){
    options=options||{};
    var $table=jQuery(selector);
    if(!$table.length) return null;

    function attachGenerateHandler($tbl){
        if($tbl.data('printer-cetak-bound')) return;
        $tbl.data('printer-cetak-bound', true);
        $tbl.on('click','.btn-generate-nomor',function(){
            var btn=jQuery(this);
            var jenis=btn.data('jenis');
            var id=btn.data('id');
            var cell=btn.closest('td').find('.nomor-cell');
            var icon=btn.find('i');
            btn.prop('disabled',true);
            icon.removeClass('fa-wand-magic-sparkles').addClass('fa-spinner fa-spin');
            var payload={jenis:jenis,id:id};
            payload[window.CSRF_NAME]=window.CSRF_HASH;
            jQuery.ajax({url:window.PRINTER_GENERATE_URL,type:'POST',dataType:'json',data:payload}).done(function(res){
                if(res && res.status && res.nomor){
                    cell.html('<code class="text-success">'+jQuery('<div>').text(res.nomor).html()+'</code>');
                    btn.remove();
                    if(window.CSRF_NAME && res.csrf_hash) window.CSRF_HASH=res.csrf_hash;
                    btn.closest('tr').find('button[data-nomor]').attr('data-nomor', res.nomor);
                    if(window.toastr) toastr.success('Nomor: '+res.nomor);
                }else{
                    resetBtn();
                    if(window.toastr) toastr.error((res&&res.message)||'Gagal generate');
                }
            }).fail(function(){ resetBtn(); if(window.toastr) toastr.error('Koneksi gagal'); });
            function resetBtn(){ btn.prop('disabled',false); icon.removeClass('fa-spinner fa-spin').addClass('fa-wand-magic-sparkles'); }
        });
    }

    // If already initialised by global layout auto-init, don't re-init (fixes Cannot reinitialise warning)
    if(jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable(selector)){
        var existing = $table.DataTable();
        attachGenerateHandler($table);
        return existing;
    }

    var defaults={
        pageLength:25,
        order:[[1,'asc']],
        columnDefs:[{orderable:false,targets:-1}],
        language:{search:'Cari:',lengthMenu:'Tampil _MENU_',info:'Menampilkan _START_–_END_ dari _TOTAL_',infoEmpty:'Tidak ada data',zeroRecords:'Data tidak ditemukan',paginate:{next:'›',previous:'‹'}}
    };

    var dt;
    if(typeof window.initAdminExportTable === 'function' && $table.hasClass('admin-datatable-export')){
        dt = window.initAdminExportTable(selector, jQuery.extend(true, {}, {
            dataTable: defaults
        }, options || {}));
    } else {
        dt=$table.DataTable(jQuery.extend(true,{},defaults,options));
    }

    attachGenerateHandler($table);
    return dt;
};
