<?php
/**
 * Reports
 * PT Globalnine Indonesia - Warehouse Management System
 * Created: 2025-06-29
 */

require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';

// Check if user is logged in
requireLogin();

$pageTitle = 'Laporan';
$reportType = isset($_GET['type']) ? $_GET['type'] : 'transactions';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$materialId = isset($_GET['material_id']) ? (int)$_GET['material_id'] : 0;

// Get materials for filter dropdown
$materials = [];
$materialsResult = $conn->query("SELECT id_material, kode_material, nama_material FROM material ORDER BY nama_material");
if ($materialsResult) {
    while ($row = $materialsResult->fetch_assoc()) {
        $materials[$row['id_material']] = $row['kode_material'] . ' - ' . $row['nama_material'];
    }
}

// Get report data based on type
$reportData = [];
$reportTitle = '';

if ($reportType === 'transactions') {
    $reportTitle = 'Laporan Transaksi';
    $query = "
        SELECT 
            p.*,
            m.kode_material,
            m.nama_material,
            u.nama_lengkap as user_name
        FROM pemasukan p
        JOIN material m ON p.id_material = m.id_material
        JOIN user u ON p.id_user = u.id_user
        WHERE DATE(p.tanggal) BETWEEN ? AND ?
    ";
    $params = [$startDate, $endDate];
    $types = 'ss';
    
    if ($materialId > 0) {
        $query .= " AND t.material_id = ?";
        $params[] = $materialId;
        $types .= 'i';
    }
    
    $query .= " ORDER BY t.created_at DESC";
    
    $stmt = $conn->prepare($query);
    if ($materialId > 0) {
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $reportData = $result->fetch_all(MYSQLI_ASSOC);
    
} elseif ($reportType === 'inventory') {
    $reportTitle = 'Laporan Stok Barang';
    $query = "
        SELECT 
            m.*,
            (SELECT COUNT(*) FROM pemasukan p WHERE p.id_material = m.id_material AND p.tipe_transaksi = 'in' AND DATE(p.tanggal) BETWEEN ? AND ?) as total_in,
            (SELECT COALESCE(SUM(p.jumlah), 0) FROM pemasukan p WHERE p.id_material = m.id_material AND p.tipe_transaksi = 'in' AND DATE(p.tanggal) BETWEEN ? AND ?) as qty_in,
            (SELECT COUNT(*) FROM pemasukan p WHERE p.id_material = m.id_material AND p.tipe_transaksi = 'out' AND DATE(p.tanggal) BETWEEN ? AND ?) as total_out,
            (SELECT COALESCE(SUM(p.jumlah), 0) FROM pemasukan p WHERE p.id_material = m.id_material AND p.tipe_transaksi = 'out' AND DATE(p.tanggal) BETWEEN ? AND ?) as qty_out
        FROM material m
    ";
    
    $params = array_merge(
        [$startDate, $endDate],  // For total_in
        [$startDate, $endDate],  // For qty_in
        [$startDate, $endDate],  // For total_out
        [$startDate, $endDate]   // For qty_out
    );
    
    if ($materialId > 0) {
        $query .= " WHERE m.id = ?";
        $params[] = $materialId;
    }
    
    $query .= " ORDER BY m.name";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        if ($materialId > 0) {
            $stmt->bind_param(str_repeat('s', count($params) - 1) . 'i', ...$params);
        } else {
            $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        }
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $reportData = $result->fetch_all(MYSQLI_ASSOC);
    
} elseif ($reportType === 'low_stock') {
    $reportTitle = 'Laporan Stok Sedikit';
    $threshold = isset($_GET['threshold']) ? (int)$_GET['threshold'] : 10;
    
    $query = "
        SELECT * FROM material 
        WHERE stok_akhir <= ?
        ORDER BY stok_akhir ASC, nama_material
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $threshold);
    $stmt->execute();
    $result = $stmt->get_result();
    $reportData = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<!-- Include header -->
<?php include 'includes/header.php'; ?>

<!-- Content Wrapper. Contains page content -->
<style>
.card, .card-body, .card-header { margin-bottom: 0 !important; margin-top: 0 !important; padding-top: 8px !important; padding-bottom: 8px !important; }
.table-responsive { margin-bottom: 0 !important; }

/* Sticky table header */
.sticky-header thead th {
    position: sticky;
    top: 0;
    background: #f8f9fa;
    z-index: 9;
}

/* Responsive export buttons */
.dt-buttons .btn, .dt-buttons button {
    min-width: 110px;
    margin-bottom: 6px;
    font-size: 1rem;
}
@media (max-width: 600px) {
    .dt-buttons .btn, .dt-buttons button {
        width: 100%;
        min-width: unset;
        font-size: 0.95rem;
    }
}

/* Loading spinner overlay */
#exportLoadingOverlay {
    display: none;
    position: fixed;
    z-index: 9999;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(255,255,255,0.7);
    justify-content: center;
    align-items: center;
</style>
<div class="card bg-white rounded-4 shadow-sm mb-0 p-3">
  <form method="GET" action="" class="row g-2 align-items-center">
    <div class="col-md-2 border-end">
      <label class="form-label fw-bold small mb-1">Jenis Laporan</label>
      <select name="type" class="form-control form-control-sm" onchange="this.form.submit()">
        <option value="transactions" <?= $reportType === 'transactions' ? 'selected' : '' ?>>Transaksi</option>
        <option value="inventory" <?= $reportType === 'inventory' ? 'selected' : '' ?>>Stok</option>
        <option value="low_stock" <?= $reportType === 'low_stock' ? 'selected' : '' ?>>Stok Sedikit</option>
      </select>
    </div>
    <div class="col-md-2 border-end">
      <label class="form-label fw-bold small mb-1">Tanggal Mulai</label>
      <input type="date" name="start_date" class="form-control form-control-sm" value="<?= $startDate ?>" onchange="this.form.submit()">
    </div>
    <div class="col-md-2 border-end">
      <label class="form-label fw-bold small mb-1">Tanggal Selesai</label>
      <input type="date" name="end_date" class="form-control form-control-sm" value="<?= $endDate ?>" onchange="this.form.submit()">
    </div>
    <div class="col-md-2">
      <label class="form-label fw-bold small mb-1">Filter Barang</label>
      <select name="material_id" class="form-control form-control-sm" onchange="this.form.submit()">
        <option value="0">Semua Barang</option>
        <?php foreach ($materials as $id => $label): ?>
          <option value="<?= $id ?>" <?= $materialId == $id ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4 d-flex justify-content-end gap-2 align-items-center mt-md-0 mt-2">
      <button type="submit" class="btn btn-primary btn-sm">
        <i class="fas fa-filter"></i> Terapkan Filter
      </button>
      <a href="/gudang/reports.php" class="btn btn-default btn-sm">Reset</a>
      <div class="d-flex gap-2">
        <button id="btnExportPDF" class="btn btn-danger btn-sm" type="button">
  <i class="fas fa-file-pdf"></i> Export PDF
</button>
<button id="btnExportExcel" class="btn btn-success btn-sm" type="button">
  <i class="fas fa-file-excel"></i> Export Excel
</button>
      </div>
    </div>
  </form>
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h3 class="card-title mb-0"><?= $reportTitle ?></h3>
    <?php if ($reportType !== 'low_stock'): ?>
      <span class="badge badge-primary">
        <?= date('d M Y', strtotime($startDate)) ?> - <?= date('d M Y', strtotime($endDate)) ?>
      </span>
    <?php endif; ?>
  </div>
  <div class="table-responsive w-100 mb-0">
    <div class="alert alert-info py-2 mb-2 small">
      <i class="fas fa-info-circle"></i> Untuk ekspor laporan, gunakan tombol <b>Excel</b> atau <b>PDF</b> di atas tabel.
    </div>
    <style>
    #reportTable th, #reportTable td {
        vertical-align: middle !important;
        font-size: 14px;
        padding-top: 10px;
        padding-bottom: 10px;
    }
    #reportTable th {
        background: #f8f9fa;
        font-weight: 700;
        letter-spacing: .5px;
    }
    #reportTable td {
        background: #fff;
    }
    .badge-sm {
        font-size: 12px;
        padding: 4px 10px;
        border-radius: 8px;
    }
</style>
<div class="table-responsive" style="max-height: 65vh; overflow-y: auto;">
<table id="reportTable" class="table table-bordered table-striped align-middle sticky-header">
    <thead class="table-light">
    <tr>
        <?php if ($reportType === 'transactions'): ?>
            <th class="text-center fw-bold">Tanggal</th>
            <th class="text-center fw-bold">Kode</th>
            <th class="text-center fw-bold">Nama Barang</th>
            <th class="text-center fw-bold">Jenis</th>
            <th class="text-end fw-bold">Jumlah</th>
            <th class="text-end fw-bold">Stok Sebelum</th>
            <th class="text-end fw-bold">Stok Sesudah</th>
            <th class="text-center fw-bold">Keterangan</th>
            <th class="text-center fw-bold">Oleh</th>
        <?php elseif ($reportType === 'inventory'): ?>
            <th class="text-center fw-bold">Kode</th>
            <th class="text-center fw-bold">Nama Barang</th>
            <th class="text-end fw-bold">Stok Awal</th>
            <th class="text-end fw-bold">Masuk (Qty)</th>
            <th class="text-end fw-bold">Keluar (Qty)</th>
            <th class="text-end fw-bold">Stok Akhir</th>
            <th class="text-center fw-bold">Status</th>
        <?php elseif ($reportType === 'low_stock'): ?>
            <th class="text-center fw-bold">Kode</th>
            <th class="text-center fw-bold">Nama Barang</th>
            <th class="text-center fw-bold">Spesifikasi</th>
            <th class="text-end fw-bold">Stok Saat Ini</th>
            <th class="text-center fw-bold">Status</th>
            <th class="text-center fw-bold">Lokasi</th>
            <th class="text-center fw-bold">Aksi</th>
        <?php endif; ?>
    </tr>
</thead>
            <tbody>
                <?php if (!empty($reportData)): ?>
                    <?php foreach ($reportData as $row): ?>
                        <?php if ($reportType === 'transactions'): ?>
                            <?php 
                                $stockBefore = isset($row['stock_before']) ? $row['stock_before'] : 0;
                                $stockAfter = $row['transaction_type'] === 'in' 
                                    ? $stockBefore + $row['quantity'] 
                                    : $stockBefore - $row['quantity'];
                            ?>
                            <tr>
                                <td class="text-center align-middle"><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                <td class="text-center align-middle"><?= htmlspecialchars($row['material_code']) ?></td>
                                <td class="align-middle"><?= htmlspecialchars($row['material_name']) ?></td>
                                <td class="text-center align-middle">
                                    <?php if ($row['transaction_type'] === 'in'): ?>
                                        <span class="badge bg-success badge-sm">Masuk</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger badge-sm">Keluar</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end align-middle"><?= number_format($row['quantity'] ?? 0) ?></td>
                                <td class="text-end align-middle"><?= isset($row['stock_before']) ? number_format($row['stock_before']) : '0' ?></td>
                                <td class="text-end align-middle"><?= number_format($stockAfter ?? 0) ?></td>
                                <td class="align-middle"><?= !empty($row['notes']) ? htmlspecialchars($row['notes']) : '' ?></td>
                                <td class="text-center align-middle"><?= htmlspecialchars($row['user_name']) ?></td>
                            </tr>
                        <?php elseif ($reportType === 'inventory'): ?>
                            <?php 
                                $finalStock = $row['stock_initial'] + $row['qty_in'] - $row['qty_out'];
                                if ($finalStock <= 0) {
                                    $statusClass = 'danger';
                                    $statusText = 'Habis';
                                } elseif ($finalStock <= 10) {
                                    $statusClass = 'warning';
                                    $statusText = 'Sedikit';
                                } else {
                                    $statusClass = 'success';
                                    $statusText = 'Aman';
                                }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['material_code']) ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td class="text-right"><?= number_format($row['stock_initial']) ?></td>
                                <td class="text-right"><?= $row['qty_in'] > 0 ? number_format($row['qty_in']) : '0' ?></td>
                                <td class="text-right"><?= $row['qty_out'] > 0 ? number_format($row['qty_out']) : '0' ?></td>
                                <td class="text-right"><?= number_format($finalStock) ?></td>
                                <td>
                                    <span class="badge bg-<?= $statusClass ?>">
                                        <?= $statusText ?>
                                    </span>
                                </td>
                            </tr>
                        <?php elseif ($reportType === 'low_stock'): ?>
                            <?php 
                                $percentage = ($row['stock_current'] / 10) * 100;
                                if ($row['stock_current'] <= 0) {
                                    $statusClass = 'danger';
                                    $statusText = 'Stok Habis';
                                } else {
                                    $statusClass = 'warning';
                                    $statusText = 'Stok Sedikit';
                                }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($row['material_code']) ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['spec']) ?></td>
                                <td class="text-right"><?= number_format($row['stock_current']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $statusClass ?>">
                                        <?= $statusText ?>
                                    </span>
                                </td>
                                <td><?= !empty($row['location']) ? htmlspecialchars($row['location']) : '-' ?></td>
                                <td>
                                    <?php if (!empty($row['qr_code_path'])): ?>
                                        <a href="<?= $row['qr_code_path'] ?>" target="_blank" class="btn btn-xs btn-info">
                                            <i class="fas fa-qrcode"></i> QR
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= $reportType === 'transactions' ? 9 : ($reportType === 'inventory' ? 7 : 7) ?>" class="text-center">Tidak ada data untuk laporan ini</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
</div>
</div>
<!-- /.card-body -->
<div class="card-footer d-flex justify-content-between align-items-center p-0">
<div class="row w-100">
<div class="col-md-12">
<p class="text-muted mb-0">
Dicetak pada: <?= date('d/m/Y H:i:s') ?>
</p>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
</div><!-- /.container-fluid -->
</section>
<!-- /.content -->
                </div>
            </div>
        </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<!-- Include footer -->
        </div>
    </div>
<?php include 'includes/footer.php'; ?>

<!-- Include DataTables JS -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

<script>
$(function () {
    
    // Initialize DataTable
    var dt = $('#reportTable').DataTable({
        "responsive": true,
        "lengthChange": true,
        "autoWidth": false,
        "buttons": [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ],
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
        },
        "dom": 'Bfrtip',
        "pageLength": 25
    });
    dt.buttons().container().appendTo('#reportTable_wrapper .col-md-6:eq(0)');
});
</script>
