// pemasukan.js - Dynamic row, Select2, vendor info, validasi multi-barang pemasukan (identik pengeluaran.js)
console.log('DEBUG: pemasukan.js loaded');
console.log('DEBUG: pemasukan.js loaded');
$(document).ready(function() {
    // Validasi sebelum submit form
    $('#formPemasukan').on('submit', function(e) {
        let valid = true;
        let msg = '';
        $(this).find('select[name="id_material[]"]:visible').each(function(){
            if(!$(this).val()) {
                valid = false;
                msg = 'Pilih barang pada semua baris!';
            }
        });
        $(this).find('input[name="jumlah[]"]:visible').each(function(){
            if(!$(this).val() || parseInt($(this).val()) <= 0) {
                valid = false;
                msg = 'Isi jumlah yang valid pada semua baris!';
            }
        });
        if(!valid) {
            alert(msg);
            e.preventDefault();
            return false;
        }
    });
    // Reload halaman saat vendor berubah
    $('#id_vendor').on('change', function() {
        var vendor = $(this).val();
        if (vendor) {
            window.location = 'pemasukan.php?id_vendor=' + vendor;
        } else {
            window.location = 'pemasukan.php';
        }
    });

    // Tambah baris barang (clone dari template baris pertama)
    $('#addRow').off('click').on('click', function() {
        var $firstRow = $('#barangRows .barang-row').first();
        var $newRow = $firstRow.clone();
        $newRow.find('select, input').val('');
        $('#barangRows').append($newRow);
    });
    // Hapus baris barang
    $('#barangRows').on('click', '.delRow', function() {
        if ($('.barang-row').length > 1) {
            $(this).closest('.barang-row').remove();
        } else {
            // Jika hanya 1 baris, kosongkan saja
            $(this).closest('.barang-row').find('select, input').val('');
        }
    });
    // Modal tambah vendor (opsional, tetap boleh aktif)
    $('#btnAddVendor').off('click').on('click', function() {
        $('#modalVendor').modal('show');
        $('#formVendor')[0].reset();
        $('#vendorMsg').text('');
    });
    $('#btnCancelVendor').off('click').on('click', function(e) {
        e.preventDefault();
        $('#modalVendor').modal('hide');
    });
    $('#formVendor').off('submit').on('submit', function(e) {
        e.preventDefault();
        var nama = $('#nama_vendor').val();
        if(!nama) return $('#vendorMsg').text('Nama vendor wajib diisi!');
        $.post('vendor_add.php', {nama_vendor:nama}, function(res) {
            if(res.success) {
                $('#vendorMsg').text('Berhasil menambah vendor!');
                setTimeout(function(){
                    $('#modalVendor').modal('hide');
                    // Tambah option baru dan pilih
                    var newOption = new Option(res.nama_vendor, res.id_vendor, true, true);
                    $('#id_vendor').append(newOption).val(res.id_vendor);
                }, 400);
            } else {
                $('#vendorMsg').text(res.message||'Gagal tambah vendor!');
            }
        },'json');
    });
    $('#barangRows').on('click', '.delRow', function() {
        $(this).closest('.barang-row').remove();
    });
});
