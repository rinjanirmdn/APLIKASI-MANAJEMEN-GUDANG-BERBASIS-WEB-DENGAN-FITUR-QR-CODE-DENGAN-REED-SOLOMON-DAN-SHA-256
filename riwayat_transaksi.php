<?php
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['admin', 'operator'])) {
    header('Location: /gudang/login.php');
    exit();
}

// Hapus transaksi (hanya admin)
if ($_SESSION['user_role'] === 'admin' && isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id_pemasukan = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM pemasukan WHERE id_pemasukan = ?");
    $stmt->bind_param("i", $id_pemasukan);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = 'Transaksi berhasil dihapus.';
    } else {
        $_SESSION['error_message'] = 'Gagal menghapus transaksi.';
    }
    header('Location: riwayat_transaksi.php');
    exit();
}

// --- INISIALISASI FILTER GLOBAL ---
$tgl_dari = $_GET['tgl_dari'] ?? '';
$tgl_sampai = $_GET['tgl_sampai'] ?? '';
$id_material = $_GET['id_material'] ?? '';
$id_user = $_GET['id_user'] ?? '';
$jenis = $_GET['jenis'] ?? '';

// Ambil data material & user untuk filter
$materials = $conn->query("SELECT id_material, nama_material FROM material ORDER BY nama_material")->fetch_all(MYSQLI_ASSOC);
$users = $conn->query("SELECT id_user, username FROM user ORDER BY username")->fetch_all(MYSQLI_ASSOC);

// Build filter WHERE untuk query gabungan
$where = [];
$params = [];
$types = '';
if ($tgl_dari) {
    $where[] = 'tanggal >= ?';
    $params[] = $tgl_dari;
    $types .= 's';
}
if ($tgl_sampai) {
    $where[] = 'tanggal <= ?';
    $params[] = $tgl_sampai;
    $types .= 's';
}
if ($id_material) {
    $where[] = 'id_material = ?';
    $params[] = $id_material;
    $types .= 'i';
}
if ($id_user) {
    $where[] = 'id_user = ?';
    $params[] = $id_user;
    $types .= 'i';
}
if ($jenis === 'masuk') {
    $where[] = "jenis = 'masuk'";
} elseif ($jenis === 'keluar') {
    $where[] = "jenis = 'keluar'";
}

// Query gabungan pemasukan & pengeluaran
$sql = "SELECT p.tanggal, m.kode_material, m.nama_material, pi.jumlah, u.username, p.catatan, 'masuk' as jenis
        , pi.id_material, p.id_user
        FROM pemasukan p
        JOIN pemasukan_item pi ON p.id_pemasukan = pi.id_pemasukan
        JOIN material m ON pi.id_material = m.id_material
        LEFT JOIN user u ON p.id_user = u.id_user
      UNION ALL
      SELECT pg.tanggal, m.kode_material, m.nama_material, pi.jumlah, u.username, pg.catatan, 'keluar' as jenis
        , pi.id_material, pg.id_user
        FROM pengeluaran pg
        JOIN pengeluaran_item pi ON pg.id_pengeluaran = pi.id_pengeluaran
        JOIN material m ON pi.id_material = m.id_material
        LEFT JOIN user u ON pg.id_user = u.id_user";

// Terapkan filter WHERE
if ($where) {
    $sql = "SELECT * FROM (".$sql.") as laporan WHERE ".implode(' AND ', $where)." ORDER BY tanggal DESC LIMIT 200";
} else {
    $sql = "SELECT * FROM (".$sql.") as laporan ORDER BY tanggal DESC LIMIT 200";
}
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL error: " . $conn->error . "<br>Query: " . htmlspecialchars($sql));
}
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$laporan = $result->fetch_all(MYSQLI_ASSOC);

?>
<?php include 'includes/header.php'; ?>
<div class="card shadow mb-4 mt-4">
    <div class="card-header py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <h4 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-bar me-2"></i>Laporan Transaksi Barang</h4>
        <form method="get" class="d-flex flex-wrap gap-2 align-items-center mb-2 mb-md-0">
            <input type="date" name="tgl_dari" class="form-control form-control-sm" value="<?= htmlspecialchars($tgl_dari) ?>" placeholder="Dari">
            <input type="date" name="tgl_sampai" class="form-control form-control-sm" value="<?= htmlspecialchars($tgl_sampai) ?>" placeholder="Sampai">
            <select name="id_material" class="form-select form-select-sm">
                <option value="">Semua Barang</option>
                <?php foreach ($materials as $m): ?>
                    <option value="<?= $m['id_material'] ?>" <?= $id_material == $m['id_material'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nama_material']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="id_user" class="form-select form-select-sm">
                <option value="">Semua User</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id_user'] ?>" <?= $id_user == $u['id_user'] ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="jenis" class="form-select form-select-sm">
                <option value="">Semua Jenis</option>
                <option value="masuk" <?= $jenis=='masuk'?'selected':'' ?>>Pemasukan</option>
                <option value="keluar" <?= $jenis=='keluar'?'selected':'' ?>>Pengeluaran</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Terapkan Filter</button>
            <a href="export_laporan_excel.php?type=gabungan&<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm"><i class="fas fa-file-excel"></i> Export Excel</a>
            <a href="export_laporan_pdf.php?type=gabungan&<?= http_build_query($_GET) ?>" class="btn btn-danger btn-sm"><i class="fas fa-file-pdf"></i> Export PDF</a>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
                <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
                <?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <table class="table table-striped table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:40px">No</th>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>User</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($laporan) > 0): $no = 1; foreach($laporan as $row): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= $row['tanggal'] ?></td>
                        <td><?= htmlspecialchars($row['kode_material']) ?></td>
                        <td><?= htmlspecialchars($row['nama_material']) ?></td>
                        <td><?= $row['jenis'] ?></td>
                        <td><?= htmlspecialchars($row['jumlah']) ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td><?= htmlspecialchars($row['catatan']) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5" class="text-center">Belum ada transaksi</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
