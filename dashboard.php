<?php


require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
requireLogin();

if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'produksi') {
    
    define('INCLUDE_PERMINTAAN_BARANG', true);
    include 'request_barang.php';
    
    exit();
}

require_once 'configuration/session.php';
requireLogin();


// Check if user is logged in
requireLogin();


// Get statistics
$stats = [
    'total_materials' => 0,
    'low_stock' => 0,
    'pending_requests' => 0,
    'recent_transactions' => [],
    'pending_request_list' => [],
    'low_stock_list' => []
];


// Get total materials
$result = $conn->query("SELECT COUNT(*) as total FROM material");

if ($result) $stats['total_materials'] = $result->fetch_assoc()['total'];


// Get low stock items (less than 10 items)
$result = $conn->query("SELECT COUNT(*) as total FROM material WHERE stok_akhir < 10");

if ($result) $stats['low_stock'] = $result->fetch_assoc()['total'];


// Get list of low stock items (max 5)
$result = $conn->query("SELECT nama_material, stok_akhir, location FROM material WHERE stok_akhir < 10 ORDER BY stok_akhir ASC, nama_material LIMIT 5");
if ($result) $stats['low_stock_list'] = $result->fetch_all(MYSQLI_ASSOC);

// Ambil 10 transaksi terakhir (gabungan pemasukan dan pengeluaran, satu baris per transaksi, detail barang sebagai list)
$recent_transactions = [];
$sql = "
    SELECT t.id, t.tanggal, t.jenis, t.pihak, t.catatan, t.username
    FROM (
        SELECT p.id_pemasukan AS id, p.tanggal, 'Pemasukan' AS jenis, v.nama_vendor AS pihak, p.catatan, u.username
        FROM pemasukan p
        JOIN vendor v ON p.id_vendor = v.id_vendor
        LEFT JOIN user u ON p.id_user = u.id_user
        UNION ALL
        SELECT pg.id_pengeluaran AS id, pg.tanggal, 'Pengeluaran' AS jenis, pel.nama_pelanggan AS pihak, pg.catatan, u.username
        FROM pengeluaran pg
        JOIN pelanggan pel ON pg.id_pelanggan = pel.id_pelanggan
        LEFT JOIN user u ON pg.id_user = u.id_user
    ) t
    ORDER BY t.tanggal DESC, t.id DESC
    LIMIT 10
";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        // Ambil detail barang untuk transaksi ini
        $items = [];
        if ($row['jenis'] === 'Pemasukan') {
            $q2 = $conn->query("SELECT m.nama_material, pi.jumlah FROM pemasukan_item pi JOIN material m ON pi.id_material = m.id_material WHERE pi.id_pemasukan = " . (int)$row['id']);
        } else {
            $q2 = $conn->query("SELECT m.nama_material, pi.jumlah FROM pengeluaran_item pi JOIN material m ON pi.id_material = m.id_material WHERE pi.id_pengeluaran = " . (int)$row['id']);
        }
        while ($r2 = $q2->fetch_assoc()) {
            $items[] = $r2['nama_material'] . ' (' . $r2['jumlah'] . ')';
        }
        $row['detail_barang_list'] = $items;
        $recent_transactions[] = $row;
    }
}
?>
<?php include 'includes/header.php'; ?>

<style>
@media (max-width: 768px) {
    .dashboard-info-box {
        row-gap: 0.75rem !important;
    }
    .dashboard-info-box .info-box {
        flex-direction: row !important;
        min-height: 60px;
        height: 100%;
        padding: 0.4rem 0.6rem;
        align-items: center;
        gap: 0.5rem;
    }
    .dashboard-info-box .info-box-icon {
        height: 34px !important;
        width: 34px !important;
        font-size: 1.25rem !important;
        margin-right: 0.5rem !important;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .dashboard-info-box .info-box-content {
        font-size: 0.93rem;
        padding: 0 !important;
    }
    .dashboard-info-box .info-box-text {
        font-size: 0.93rem;
        margin-bottom: 0.15rem;
    }
    .dashboard-info-box .info-box-number {
        font-size: 1.07rem;
    }
    .dashboard-header-row, .dashboard-header-row h2 {
        flex-wrap: wrap !important;
        font-size: 1.07rem;
        margin-bottom: 0.5rem !important;
    }
    .dashboard-header-row h2 {
        font-size: 1.03rem;
    }
    .dashboard-alert, .dashboard-list-group {
        font-size: 0.95rem;
        padding: 0.4rem 0.4rem 0.1rem 0.4rem;
        margin-bottom: 0.7rem !important;
    }
    .dashboard-list-group .list-group-item {
        font-size: 0.94rem;
        padding: 0.38rem 0.5rem;
        margin-bottom: 0.15rem;
        border-radius: 0.35rem;
    }
    .dashboard-list-group .badge {
        font-size: 0.82em;
        padding: 0.3em 0.7em;
    }
    .dashboard-table th, .dashboard-table td {
        font-size: 0.93rem;
        padding: 0.35rem 0.4rem;
        white-space: nowrap;
    }
    .dashboard-table {
        min-width: 420px;
    }
}
</style>

<div class="container-fluid px-2 py-2">

    <div class="d-flex justify-content-between align-items-center mb-4 dashboard-header-row flex-wrap">
    
    <!-- Breadcrumb otomatis dari header -->
</div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-2 mb-4 dashboard-info-box">
    <div class="col d-flex">
        <div class="info-box shadow-sm flex-fill h-100">
            <span class="info-box-icon bg-info d-flex align-items-center justify-content-center">
                <i class="bi bi-box-seam fs-2 text-white"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Total Barang</span>
                <span class="info-box-number fw-bold"><?= $stats['total_materials'] ?></span>
            </div>
        </div>
    </div>
    <div class="col d-flex">
        <div class="info-box shadow-sm flex-fill h-100">
            <span class="info-box-icon bg-warning d-flex align-items-center justify-content-center">
                <i class="bi bi-exclamation-triangle fs-2 text-white"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Stok Menipis</span>
                <span class="info-box-number fw-bold"><?= $stats['low_stock'] ?></span>
            </div>
        </div>
    </div>

    <div class="col d-flex">
        <div class="info-box shadow-sm flex-fill h-100">
            <span class="info-box-icon bg-success d-flex align-items-center justify-content-center">
                <i class="bi bi-check-circle fs-2 text-white"></i>
            </span>
            <div class="info-box-content">
                <span class="info-box-text">Status</span>
                <span class="info-box-number fw-bold text-success">Online</span>
            </div>
        </div>
    </div>
</div>


        <div class="col-12 col-md-6 mb-3 dashboard-alert">
            <div class="alert alert-danger mb-2">Barang Stok Menipis (&lt; 10)</div>
            <?php if (count($stats['low_stock_list']) > 0): ?>
                <ul class="list-group">
                <?php foreach ($stats['low_stock_list'] as $item): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?= htmlspecialchars($item['nama_material']) ?>
                        <span class="badge bg-danger rounded-pill"><?= $item['stok_akhir'] ?></span>
                        <span class="text-muted small ms-2"><?= !empty($item['location']) ? htmlspecialchars($item['location']) : '-' ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="card card-body p-2 text-muted">Tidak ada barang yang stoknya menipis.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Transaksi Terakhir</h5>
            <a href="/gudang/riwayat_transaksi.php" class="btn btn-link btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped table-valign-middle mb-0 dashboard-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Dari/Ke</th>
                        <th>Oleh</th>
                    </tr>
                </thead>
                <tbody>
<?php if (!empty($recent_transactions)): ?>
  <?php foreach ($recent_transactions as $row): ?>
    <tr>
      <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
      <td>
        <ul class="mb-0 ps-3">
          <?php foreach ($row['detail_barang_list'] as $barang): ?>
            <li><?= htmlspecialchars($barang) ?></li>
          <?php endforeach; ?>
        </ul>
      </td>
      <td>
        <?php if ($row['jenis'] === 'Pemasukan'): ?>
          <span class="badge bg-success">Masuk</span>
        <?php else: ?>
          <span class="badge bg-danger">Keluar</span>
        <?php endif; ?>
      </td>
      <td><?= htmlspecialchars($row['pihak']) ?></td>
      <td><?= htmlspecialchars($row['username']) ?></td>
    </tr>
  <?php endforeach; ?>
<?php else: ?>
  <tr>
    <td colspan="5" class="text-center">Belum ada transaksi</td>
  </tr>
<?php endif; ?>
</tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
