<?php
require_once 'configuration/config_connect.php';
if (!isset($_GET['id_pengeluaran'])) {
    die('ID pengeluaran tidak ditemukan.');
}
$id = (int)$_GET['id_pengeluaran'];
// Ambil header transaksi
$sql = "SELECT p.tanggal, pel.nama_pelanggan, u.username, p.catatan FROM pengeluaran p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan LEFT JOIN user u ON p.id_user = u.id_user WHERE p.id_pengeluaran = $id LIMIT 1";
$res = $conn->query($sql);
if (!$res || $res->num_rows == 0) die('Transaksi tidak ditemukan.');
$row = $res->fetch_assoc();
// Ambil detail barang
$items = [];
$q2 = $conn->query("SELECT m.nama_material, pi.jumlah FROM pengeluaran_item pi JOIN material m ON pi.id_material = m.id_material WHERE pi.id_pengeluaran = $id");
while ($r2 = $q2->fetch_assoc()) {
    $items[] = $r2;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Transaksi Pengeluaran #<?= $id ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body {
            padding: 18px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 14px;
            background: #fff;
        }
        .struk-header {
            text-align: center;
            margin-bottom: 12px;
        }
        .struk-logo {
            width: 100px;
            margin-bottom: 8px;
        }
        .struk-title {
            font-size: 1.3rem;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }
        .struk-divider {
            border-top: 2px dashed #333;
            margin: 12px 0;
        }
        .struk-table th, .struk-table td {
            padding: 2px 6px;
            border: none;
        }
        .struk-table th {
            width: 110px;
            font-weight: bold;
        }
        .struk-barang {
            width: 100%;
            margin-bottom: 10px;
        }
        .struk-barang th, .struk-barang td {
            border: none;
            padding: 2px 6px;
        }
        .struk-barang th {
            text-align: left;
            font-weight: bold;
            border-bottom: 1px solid #ccc;
        }
        .footer-note {
            font-size: 11px;
            color: #888;
            text-align: center;
            margin-top: 18px;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .footer-note { margin-top: 8px; }
        }
    </style>
</head>
<body>
<div class="struk-header">
    <img src="assets/img/logo-globalnine.png" class="struk-logo" alt="Logo Globalnine">
    <div class="struk-title">PT GLOBALNINE INDONESIA</div>
    <div style="font-size:13px; margin-bottom:2px;">Warehouse Management System</div>
    <div style="font-size:12px; color:#555;">Transaksi Pengeluaran Barang</div>
</div>
<div class="struk-divider"></div>
<table class="struk-table mb-2">
    <tr><th>ID Transaksi</th><td>: <?= $id ?></td></tr>
    <tr><th>Tanggal</th><td>: <?= htmlspecialchars($row['tanggal']) ?></td></tr>
    <tr><th>Pelanggan</th><td>: <?= htmlspecialchars($row['nama_pelanggan']) ?></td></tr>
    <tr><th>User</th><td>: <?= htmlspecialchars($row['username']) ?></td></tr>
    <tr><th>Catatan</th><td>: <?= htmlspecialchars($row['catatan']) ?></td></tr>
</table>
<div class="struk-divider"></div>
<table class="struk-barang">
    <thead>
        <tr><th>Nama Barang</th><th style="width:60px;">Jumlah</th></tr>
    </thead>
    <tbody>
    <?php foreach ($items as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['nama_material']) ?></td>
            <td><?= htmlspecialchars($item['jumlah']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<div class="struk-divider"></div>
<div class="footer-note">Dicetak otomatis oleh sistem WMS - PT Globalnine Indonesia</div>
<div class="no-print mt-3 text-center">
    <button class="btn btn-success" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
    <a href="pengeluaran.php" class="btn btn-secondary">Kembali</a>
</div>
<script>window.onload = function() { window.print(); };</script>
</body>
</html>
