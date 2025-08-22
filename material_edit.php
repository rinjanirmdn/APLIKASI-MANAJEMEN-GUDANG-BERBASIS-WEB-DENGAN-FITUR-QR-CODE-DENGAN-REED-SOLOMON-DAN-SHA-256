<?php
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = 'Akses ditolak: hanya admin yang dapat mengedit barang.';
    header('Location: /gudang/materials.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die('ID barang tidak valid.');
}

// Ambil data barang
$stmt = $conn->prepare("SELECT * FROM material WHERE id_material = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$material = $stmt->get_result()->fetch_assoc();
if (!$material) {
    die('Data barang tidak ditemukan.');
}

// Ambil daftar kategori
$kategori = $conn->query("SELECT id_kategori, nama_kategori FROM kategori_material ORDER BY nama_kategori")->fetch_all(MYSQLI_ASSOC);
$vendors = $conn->query("SELECT id_vendor, nama_vendor FROM vendor ORDER BY nama_vendor")->fetch_all(MYSQLI_ASSOC);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_material = trim($_POST['kode_material'] ?? '');
    $nama_material = trim($_POST['nama_material'] ?? '');
    $id_kategori = trim($_POST['id_kategori'] ?? '');
    $satuan = trim($_POST['satuan'] ?? '');
    $stok_awal = (int)($_POST['stok_awal'] ?? 0);
    $spesifikasi = trim($_POST['spesifikasi'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $id_vendor = (int)($_POST['id_vendor'] ?? 1); // Default procurement
    if ($kode_material === '' || $nama_material === '' || $id_kategori === '' || $satuan === '' || $stok_awal < 0) {
        $errors[] = 'Semua field wajib diisi dengan benar.';
    }
    if (empty($location)) {
        // Generate lokasi rak otomatis: RAK + 3 digit + '-' + huruf A-Z
        $location = 'RAK ' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT) . '-' . chr(rand(65,90));
    }
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE material SET kode_material=?, nama_material=?, id_kategori=?, satuan=?, stok_awal=?, spesifikasi=?, location=?, id_vendor=? WHERE id_material=?");
        $stmt->bind_param('ssissssii', $kode_material, $nama_material, $id_kategori, $satuan, $stok_awal, $spesifikasi, $location, $id_vendor, $id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Data barang berhasil diupdate.';
            header('Location: materials.php');
            exit();
        } else {
            $errors[] = 'Gagal update data: ' . $conn->error;
        }
    }
}

include 'includes/header.php';
?>
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-warning text-white">
                    <h4 class="mb-0"><i class="fas fa-edit me-2"></i>Edit Data Barang</h4>
                </div>
                <div class="card-body">
                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <?= implode('<br>', $errors) ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" autocomplete="off">
                        <!-- Tambah dropdown vendor di bawah -->
                        <div class="mb-3">
                            <label class="form-label">Kode Material</label>
                            <input type="text" name="kode_material" class="form-control" value="<?= htmlspecialchars($material['kode_material']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Material</label>
                            <input type="text" name="nama_material" class="form-control" value="<?= htmlspecialchars($material['nama_material']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="id_kategori" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategori as $k): ?>
                                    <option value="<?= $k['id_kategori'] ?>" <?= $material['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kategori']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Satuan</label>
                            <input type="text" name="satuan" class="form-control" value="<?= htmlspecialchars($material['satuan']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Stok Awal</label>
                            <input type="number" name="stok_awal" class="form-control" value="<?= htmlspecialchars($material['stok_awal']) ?>" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Spesifikasi</label>
                            <textarea name="spesifikasi" class="form-control" rows="2"><?= htmlspecialchars($material['spesifikasi']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Lokasi Rak</label>
                            <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($material['location']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Vendor/Supplier</label>
                            <select name="id_vendor" class="form-select" required>
                                <?php foreach ($vendors as $v): ?>
                                    <option value="<?= $v['id_vendor'] ?>" <?= $material['id_vendor'] == $v['id_vendor'] ? 'selected' : '' ?>><?= htmlspecialchars($v['nama_vendor']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="materials.php" class="btn btn-secondary">Kembali</a>
                            <button type="submit" class="btn btn-warning"><i class="fas fa-save me-2"></i>Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
