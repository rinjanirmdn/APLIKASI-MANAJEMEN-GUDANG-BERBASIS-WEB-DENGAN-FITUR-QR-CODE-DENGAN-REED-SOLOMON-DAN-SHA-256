// PATCH: Fungsi chooseAction dan validasi submit form agar transaction_type terisi dan error JS hilang
function chooseAction(action) {
    document.getElementById('transaction_type').value = action;
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('transactionForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            var ttype = document.getElementById('transaction_type').value;
            if (!ttype) {
                alert('Pilih aksi dulu (Cek Stok atau Barang Keluar) sebelum simpan transaksi!');
                e.preventDefault();
            }
        });
    }
});
