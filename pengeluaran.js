// pengeluaran.js - Dynamic row, validasi, dan tambah/hapus baris native
$(document).ready(function() {
    // --- TAMBAH PELANGGAN ---
    $('#btnAddPelanggan').off('click').on('click', function() {
        $('#modalPelanggan').modal('show');
        $('#formPelanggan')[0].reset();
        $('#pelangganMsg').text('');
    });
    $('#btnCancelPelanggan').off('click').on('click', function(e) {
        e.preventDefault();
        $('#modalPelanggan').modal('hide');
    });
    $('#formPelanggan').off('submit').on('submit', function(e) {
        e.preventDefault();
        var nama = $('#nama_pelanggan').val();
        if(!nama) return $('#pelangganMsg').text('Nama pelanggan wajib diisi!');
        $.post('pelanggan_add.php', {nama_pelanggan:nama}, function(res) {
            if(res.success) {
                $('#pelangganMsg').text('Berhasil menambah pelanggan!');
                setTimeout(function(){
                    $('#modalPelanggan').modal('hide');
                    // Tambah option baru dan pilih
                    var newOption = new Option(res.nama_pelanggan, res.id_pelanggan, true, true);
                    $('#id_pelanggan').append(newOption).trigger('change');
                }, 400);
            } else {
                $('#pelangganMsg').text(res.message||'Gagal tambah pelanggan!');
            }
        },'json');
    });

    // Tambah baris barang
    $('#addRow').on('click', function() {
        // Clone baris pertama beserta seluruh isi select option
        var $firstRow = $('#barangRows .barang-row:first').clone();
        // Reset value input
        $firstRow.find('select[name="id_material[]"]').val('');
        $firstRow.find('input[name="jumlah[]"]').val('');
        $('#barangRows').append($firstRow);
    });

    
    // Hapus baris
    $(document).on('click', '.delRow', function() {
        if ($('.barang-row').length > 1) {
            $(this).closest('.barang-row').remove();
        } else {
            var $row = $(this).closest('.barang-row');
            $row.find('select').val('').trigger('change');
            $row.find('input[type=number]').val('');
            $row.find('.stok-info').text('');
        }
    });

});
