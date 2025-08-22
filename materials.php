<?php
// Aktifkan error reporting untuk debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], ['admin', 'operator'])) {
    header('Location: /gudang/login.php');
    exit();
}
// --- Blok hapus barang/material harus di paling atas file sebelum output apapun ---
if (isset($_GET['delete']) && $_SESSION['user_role'] === 'admin') {
    $id = (int)$_GET['delete'];
    // Ambil path file QR sebelum hapus
    $qrPath = '';
    $stmt = $conn->prepare("SELECT qr_code_path FROM material WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->bind_result($qrPath);
            $stmt->fetch();
        }
        $stmt->close();
    }
    // Hapus semua pemasukan_item terkait material
    $stmt = $conn->prepare("DELETE FROM pemasukan_item WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $_SESSION['delete_error'] = 'Error pemasukan_item: ' . $stmt->error;
        }
        $stmt->close();
    }
    // Hapus semua pengeluaran_item terkait material
    $stmt = $conn->prepare("DELETE FROM pengeluaran_item WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $_SESSION['delete_error'] = 'Error pengeluaran_item: ' . $stmt->error;
        }
        $stmt->close();
    }
    // Hapus data material
    $stmt = $conn->prepare("DELETE FROM material WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            // Hapus file QR code jika ada
            if (!empty($qrPath)) {
                $fullQrPath = $_SERVER['DOCUMENT_ROOT'] . $qrPath;
                if (file_exists($fullQrPath)) {
                    @unlink($fullQrPath);
                }
            }
            $_SESSION['success_message'] = 'Data barang & file QR berhasil dihapus.';
            include_once __DIR__ . '/cleanup_after_delete.php';
        } else {
            if (strpos($conn->error, 'foreign key') !== false || strpos($conn->error, 'a foreign key constraint fails') !== false) {
                $_SESSION['delete_error'] = "<b>Gagal menghapus!</b> Data barang masih dipakai di transaksi lain (misal: pemasukan/pengeluaran). Hapus dulu semua transaksi detail terkait sebelum menghapus barang ini.<br><br><small>Detail error: ".htmlspecialchars($conn->error)."</small>";
            } else {
                $_SESSION['delete_error'] = '<b>ERROR:</b> Gagal menghapus data: ' . htmlspecialchars($conn->error);
            }
        }
        $stmt->close();
    } else {
        $_SESSION['delete_error'] = '<b>ERROR:</b> Gagal prepare DELETE: ' . htmlspecialchars($conn->error);
    }
    header('Location: materials.php');
    exit();
}

include 'includes/header.php';
// Pesan error hapus material
if (!empty($_SESSION['delete_error'])) {
    echo "<div class='alert alert-danger'>" . $_SESSION['delete_error'] . "</div>";
    unset($_SESSION['delete_error']);
}
if (!empty($_SESSION['success_message'])) {
    echo "<div class='alert alert-success'>" . $_SESSION['success_message'] . "</div>";
    unset($_SESSION['success_message']);
}
// Pagination dan pencarian
$perPage = isset($_GET['perPage']) ? (($_GET['perPage'] === 'all') ? 0 : max(1, (int)$_GET['perPage'])) : 10;
$totalRows = 0;
$resTotal = $conn->query("SELECT COUNT(*) as total FROM material");
if ($resTotal && ($rowTotal = $resTotal->fetch_assoc())) {
    $totalRows = (int)$rowTotal['total'];
}
$totalPages = ($perPage > 0) ? max(1, ceil($totalRows / $perPage)) : 1;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * ($perPage > 0 ? $perPage : $totalRows);
$material = [];
$where = '';
$params = [];
$types = '';
// Sorting
$allowedSort = [
    'terbaru' => 'id_material DESC',
    'terlama' => 'id_material ASC',
    'kode' => 'kode_material ASC',
    'lokasi' => 'location ASC',
];
$sort = isset($_GET['sort']) && isset($allowedSort[$_GET['sort']]) ? $_GET['sort'] : 'terbaru';
$orderBy = $allowedSort[$sort];
if (!empty($_GET['q'])) {
    $q = '%' . $_GET['q'] . '%';
    $where = "WHERE nama_material LIKE ? OR kode_material LIKE ? OR spesifikasi LIKE ?";
    $params = [$q, $q, $q];
    $types = 'sss';
    $stmtTotal = $conn->prepare("SELECT COUNT(*) as total FROM material $where");
    $stmtTotal->bind_param($types, ...$params);
    $stmtTotal->execute();
    $resTotal = $stmtTotal->get_result();
    if ($resTotal && ($rowTotal = $resTotal->fetch_assoc())) {
        $totalRows = (int)$rowTotal['total'];
    }
    $totalPages = ($perPage > 0) ? max(1, ceil($totalRows / $perPage)) : 1;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $offset = ($page - 1) * ($perPage > 0 ? $perPage : $totalRows);
    if ($perPage > 0) {
        $stmt = $conn->prepare("SELECT * FROM material $where ORDER BY $orderBy LIMIT ? OFFSET ?");
        $params[] = $perPage;
        $params[] = $offset;
        $types .= 'ii';
        $stmt->bind_param($types, ...$params);
    } else {
        $stmt = $conn->prepare("SELECT * FROM material $where ORDER BY $orderBy");
        $stmt->bind_param($types, ...$params);
    }
} else {
    if ($perPage > 0) {
        $stmt = $conn->prepare("SELECT m.*, v.nama_vendor FROM material m LEFT JOIN vendor v ON m.id_vendor = v.id_vendor ORDER BY $orderBy LIMIT ? OFFSET ?");
        $stmt->bind_param("ii", $perPage, $offset);
    } else {
        $stmt = $conn->prepare("SELECT m.*, v.nama_vendor FROM material m LEFT JOIN vendor v ON m.id_vendor = v.id_vendor ORDER BY $orderBy");
    }
}
// --- Blok hapus barang/material harus di paling atas file sebelum output apapun ---
if (isset($_GET['delete']) && $_SESSION['user_role'] === 'admin') {
    $id = (int)$_GET['delete'];
    // Ambil path file QR sebelum hapus
    $qrPath = '';
    $stmt = $conn->prepare("SELECT qr_code_path FROM material WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->bind_result($qrPath);
            $stmt->fetch();
        }
        $stmt->close();
    }
    // Hapus semua pengeluaran detail terkait barang
    $delPengeluaranDetail = $conn->prepare("DELETE FROM pengeluaran_detail WHERE id_material = ?");
    if ($delPengeluaranDetail) {
        $delPengeluaranDetail->bind_param('i', $id);
        if (!$delPengeluaranDetail->execute()) {
            $delete_error = 'Error pengeluaran_detail: ' . $delPengeluaranDetail->error;
        }
        $delPengeluaranDetail->close();
    }
    // Hapus semua pemasukan detail terkait barang
    $delPemasukanDetail = $conn->prepare("DELETE FROM pemasukan_detail WHERE id_material = ?");
    if ($delPemasukanDetail) {
        $delPemasukanDetail->bind_param('i', $id);
        if (!$delPemasukanDetail->execute()) {
            $delete_error = 'Error pemasukan_detail: ' . $delPemasukanDetail->error;
        }
        $delPemasukanDetail->close();
    }
    // Hapus semua pengeluaran terkait barang
    $delPengeluaran = $conn->prepare("DELETE FROM pengeluaran WHERE id_material = ?");
    if ($delPengeluaran) {
        $delPengeluaran->bind_param('i', $id);
        if (!$delPengeluaran->execute()) {
            $delete_error = 'Error pengeluaran: ' . $delPengeluaran->error;
        }
        $delPengeluaran->close();
    }
    // Hapus semua pemasukan terkait barang
    $delPemasukan = $conn->prepare("DELETE FROM pemasukan WHERE id_material = ?");
    if ($delPemasukan) {
        $delPemasukan->bind_param('i', $id);
        if (!$delPemasukan->execute()) {
            $delete_error = 'Error pemasukan: ' . $delPemasukan->error;
        }
        $delPemasukan->close();
    }
    // Hapus data material
    $stmt = $conn->prepare("DELETE FROM material WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            // Hapus file QR code jika ada
            if (!empty($qrPath)) {
                $fullQrPath = $_SERVER['DOCUMENT_ROOT'] . $qrPath;
                if (file_exists($fullQrPath)) {
                    @unlink($fullQrPath);
                }
            }
            $_SESSION['success_message'] = 'Data barang & file QR berhasil dihapus.';
            include_once __DIR__ . '/cleanup_after_delete.php';
            header('Location: materials.php');
            exit();
        } else {
            if (strpos($conn->error, 'foreign key') !== false || strpos($conn->error, 'a foreign key constraint fails') !== false) {
                $delete_error = "<b>Gagal menghapus!</b> Data barang masih dipakai di transaksi lain (misal: pemasukan/pengeluaran). Hapus dulu semua transaksi terkait sebelum menghapus barang ini.<br><br><small>Detail error: ".htmlspecialchars($conn->error)."</small>";
            } else {
                $delete_error = '<b>ERROR:</b> Gagal menghapus data: ' . htmlspecialchars($conn->error);
            }
            header('Location: materials.php');
            exit();
        }
    } else {
        $delete_error = '<b>ERROR:</b> Gagal prepare DELETE: ' . htmlspecialchars($conn->error);
        header('Location: materials.php');
        exit();
    }
}
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    $material = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}
?>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
    <div>
        <h3 class="card-title d-inline">Daftar Barang</h3>
    </div>
    <form method="get" class="form-inline d-inline-block" style="margin-bottom:0;">
        <label for="perPage" class="mr-2">Tampilkan</label>
        <select name="perPage" id="perPage" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
            <option value="10"<?= (isset($_GET['perPage']) && $_GET['perPage'] == 10) ? ' selected' : '' ?>>10</option>
            <option value="25"<?= (isset($_GET['perPage']) && $_GET['perPage'] == 25) ? ' selected' : '' ?>>25</option>
            <option value="50"<?= (isset($_GET['perPage']) && $_GET['perPage'] == 50) ? ' selected' : '' ?>>50</option>
            <option value="all"<?= (isset($_GET['perPage']) && $_GET['perPage'] === 'all') ? ' selected' : '' ?>>Semua</option>
        </select>
        <span class="mr-2">data/baris</span>
        <label for="sort" class="mr-2">Urutkan</label>
        <select name="sort" id="sort" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
            <option value="terbaru"<?= (!isset($_GET['sort']) || $_GET['sort'] === 'terbaru') ? ' selected' : '' ?>>Terakhir Ditambahkan</option>
            <option value="terlama"<?= (isset($_GET['sort']) && $_GET['sort'] === 'terlama') ? ' selected' : '' ?>>Pertama Ditambahkan</option>
            <option value="kode"<?= (isset($_GET['sort']) && $_GET['sort'] === 'kode') ? ' selected' : '' ?>>Kode Material</option>
            <option value="lokasi"<?= (isset($_GET['sort']) && $_GET['sort'] === 'lokasi') ? ' selected' : '' ?>>Posisi Rak</option>
        </select>
        <input type="hidden" name="q" value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
    </form>
</div>
                <div class="card-tools d-flex gap-2">
    <?php if ($_SESSION['user_role'] === 'admin'): ?>
        <a href="material_add.php" class="btn btn-primary btn-sm me-2"><i class="fas fa-plus"></i> Tambah Barang</a>
    <?php endif; ?>
    <form method="get" class="d-inline-block" style="width: 250px;">
        <div class="input-group input-group-sm">
            <input type="text" name="q" class="form-control" placeholder="Cari..." value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
            <button type="submit" class="btn btn-default">
                <i class="fas fa-search"></i>
            </button>
        </div>
    </form>
</div>
                <!-- /.card-header -->
                <div class="card-body table-responsive p-0">
                    <div class="d-flex mb-2 gap-2">
    <?php if (in_array($_SESSION['user_role'], ['admin','operator'])): ?>
        <form id="mass-print-form" method="post" action="print_qr_massal.php" target="_blank" class="d-inline">
            <button type="submit" id="mass-print-btn" class="btn btn-success btn-sm me-2" disabled>
                <i class="fas fa-qrcode"></i> Print QR Massal
            </button>
        </form>
    <?php endif; ?>
    <?php if ($_SESSION['user_role'] === 'admin'): ?>
        <form id="mass-delete-form" method="post" action="delete_materials_massal.php" onsubmit="return confirm('Yakin ingin menghapus semua material yang dipilih? Data terkait juga akan dihapus!');" class="d-inline">
            <button type="submit" id="mass-delete-btn" class="btn btn-danger btn-sm me-2" disabled>
                <i class="fas fa-trash"></i> Hapus Massal
            </button>
            <input type="hidden" name="from_mass" value="1">
        </form>
    <?php endif; ?>
</div>
<table class="table table-hover text-nowrap">
        <thead>
            <tr>
                <th><input type="checkbox" id="select-all"></th>
                <th>Kode</th>
                <th>Nama Material</th>
                <th>Spesifikasi</th>
                <th>Stok Awal</th>
                <th>Stok</th>
                <th>Lokasi</th>
                <th>Vendor</th>
                <th>QR Code</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($material) && count($material) > 0): ?>
                <?php foreach ($material as $m): ?>
                <tr>
                    <td><input type="checkbox" class="material-checkbox" name="ids[]" value="<?= $m['id_material'] ?>"></td>
                    <td><?= htmlspecialchars($m['kode_material']) ?></td>
                    <td><?= htmlspecialchars($m['nama_material']) ?></td>
                    <td><?= !empty($m['spesifikasi']) ? htmlspecialchars(mb_substr($m['spesifikasi'], 0, 50) . (mb_strlen($m['spesifikasi']) > 50 ? '...' : '')) : '-' ?></td>
                    <td><span class="badge bg-info"><?= $m['stok_awal'] ?></span></td>
                    <td><span class="badge bg-<?= $m['stok_akhir'] < 10 ? 'danger' : 'success' ?>"><?= $m['stok_akhir'] ?></span></td>
                    <td><?= !empty($m['location']) ? htmlspecialchars($m['location']) : '-' ?></td>
                    <td><?= htmlspecialchars($m['nama_vendor'] ?? '-') ?></td>
                    <td>
                        <?php $qrPath = $m['qr_code_path']; if (empty($qrPath)) { $qrPath = null; } ?>
                        <?php if ($qrPath): ?>
                            <img src="<?= $qrPath ?>" alt="QR Code" width="60">
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                            <a href="material_edit.php?id=<?= $m['id_material'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                            <button type="button" class="btn btn-sm btn-danger" onclick="showDeleteModal(<?= $m['id_material'] ?>, '<?= htmlspecialchars(addslashes($m['nama_material'])) ?>')"><i class="fas fa-trash"></i></button>
                        <?php endif; ?>
                        <?php if (in_array($_SESSION['user_role'], ['admin','operator'])): ?>
                            <a href="print_qr.php?id=<?= $m['id_material'] ?>" class="btn btn-sm btn-success" target="_blank" title="Print QR Code"><i class="fas fa-qrcode"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="10" class="text-center text-muted">Tidak ada data barang</td></tr>
            <?php endif; ?>
        </tbody>
</table>
<script>
// Massal: Aktifkan tombol hapus/print jika ada yang dicentang
const selectAll = document.getElementById('select-all');
const checkboxes = document.querySelectorAll('.material-checkbox');
const massDeleteBtn = document.getElementById('mass-delete-btn');
const massPrintBtn = document.getElementById('mass-print-btn');
function updateMassBtns() {
    const checked = document.querySelectorAll('.material-checkbox:checked');
    if (massDeleteBtn) massDeleteBtn.disabled = checked.length === 0;
    if (massPrintBtn) massPrintBtn.disabled = checked.length === 0;
}
if (selectAll) {
    selectAll.addEventListener('change', function() {
        checkboxes.forEach(cb => { if (!cb.disabled) cb.checked = selectAll.checked; });
        updateMassBtns();
    });
}
checkboxes.forEach(cb => {
    cb.addEventListener('change', function() {
        updateMassBtns();
        if (!cb.checked) selectAll.checked = false;
        else if (document.querySelectorAll('.material-checkbox:checked').length === checkboxes.length) selectAll.checked = true;
    });
});
// Kirim id tercentang ke form print saat submit
if (massPrintBtn) {
    document.getElementById('mass-print-form').addEventListener('submit', function(e) {
        // Hapus input sebelumnya
        this.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
        // Tambahkan input baru sesuai yang dicentang
        document.querySelectorAll('.material-checkbox:checked').forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            this.appendChild(input);
        });
        if (this.querySelectorAll('input[name="ids[]"]').length === 0) {
            e.preventDefault();
        }
    });
}
// Kirim id tercentang ke form hapus saat submit
if (massDeleteBtn) {
    document.getElementById('mass-delete-form').addEventListener('submit', function(e) {
        // Hapus input sebelumnya
        this.querySelectorAll('input[name="ids[]"]').forEach(el => el.remove());
        // Tambahkan input baru sesuai yang dicentang
        document.querySelectorAll('.material-checkbox:checked').forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = cb.value;
            this.appendChild(input);
        });
        if (this.querySelectorAll('input[name="ids[]"]').length === 0) {
            e.preventDefault();
        }
    });
}
updateMassBtns();
</script>
                            </table>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
// Mass Print QR Checkbox Logic
const selectAll = document.getElementById('select-all');
const checkboxes = document.querySelectorAll('.material-checkbox');
const printBtn = document.getElementById('mass-print-btn');
const form = document.getElementById('mass-print-form');
function updatePrintBtn() {
    const checked = document.querySelectorAll('.material-checkbox:checked');
    printBtn.disabled = checked.length === 0;
}
if (selectAll) {
    selectAll.addEventListener('change', function() {
        checkboxes.forEach(cb => { 
            if (!cb.disabled) cb.checked = selectAll.checked; 
        });
        updatePrintBtn();
    });
}
checkboxes.forEach(cb => {
    cb.addEventListener('change', function() {
        updatePrintBtn();
        if (!cb.checked) selectAll.checked = false;
        else if (document.querySelectorAll('.material-checkbox:checked').length === checkboxes.length) selectAll.checked = true;
    });
});
form.addEventListener('submit', function(e) {
    if (document.querySelectorAll('.material-checkbox:checked').length === 0) {
        e.preventDefault();
        return;
    }
});
</script>
<!-- Modal Konfirmasi Hapus Data -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="deleteModalLabel">Konfirmasi Hapus Data</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p>Apakah Anda yakin ingin menghapus barang <strong id="deleteMaterialName"></strong>?</p>
        <p class="text-danger mb-0">Aksi ini tidak dapat dibatalkan.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Hapus</button>
      </div>
    </div>
  </div>
</div>
<script>
let deleteId = null;
function showDeleteModal(id_material, nama_material) {
    if ('<?=$_SESSION['user_role']?>' !== 'admin') return;
    deleteId = id_material;
    document.getElementById('deleteMaterialName').textContent = nama_material;
    const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
    modal.show();
}
document.getElementById('confirmDeleteBtn').onclick = function() {
    if (deleteId && '<?=$_SESSION['user_role']?>' === 'admin') {
        window.location.href = '/gudang/materials.php?delete=' + deleteId;
    }
};
</script>
<?php include 'includes/footer.php'; ?>
