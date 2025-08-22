<?php
// Fungsi pembersihan orphan otomatis setelah hapus material (bisa dipanggil dari proses hapus satuan/massal)
function cleanup_after_delete($conn) {
    // Hapus header transaksi orphan
    $conn->query("DELETE FROM pengeluaran WHERE id_pengeluaran NOT IN (SELECT DISTINCT id_pengeluaran FROM pengeluaran_item)");
    $conn->query("DELETE FROM pemasukan WHERE id_pemasukan NOT IN (SELECT DISTINCT id_pemasukan FROM pemasukan_item)");

    // Hapus vendor/kategori orphan
    $conn->query("DELETE FROM vendor WHERE id_vendor NOT IN (SELECT DISTINCT id_vendor FROM material)");
    $conn->query("DELETE FROM kategori_material WHERE id_kategori NOT IN (SELECT DISTINCT id_kategori FROM material)");

    // Hapus file QR orphan
    $qrDir = $_SERVER['DOCUMENT_ROOT'] . '/gudang/dist/qr/';
    foreach (glob($qrDir . '*.png') as $qrFile) {
        $qrName = basename($qrFile);
        $res = $conn->query("SELECT 1 FROM material WHERE qr_code_path LIKE '%$qrName%' LIMIT 1");
        if ($res && $res->num_rows == 0) {
            @unlink($qrFile);
        }
    }
}
// Jika file ini dipanggil langsung (misal via include di proses hapus material)
if (isset($conn)) {
    cleanup_after_delete($conn);
}
