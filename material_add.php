<?php
/**
 * Form Tambah Data Barang (Material) - Halaman Khusus
 * PT Globalnine Indonesia - Warehouse Management System
 * Created: 2025-07-07
 */
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = 'Akses ditolak: hanya admin yang dapat menambah barang.';
    header('Location: /gudang/materials.php');
    exit();
}
$pageTitle = 'Tambah Data Barang';
$errors = [];
$success = '';

// Proses submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode_material = trim($_POST['kode_material'] ?? '');
    $nama_material = trim($_POST['nama_material'] ?? '');
    $spesifikasi = trim($_POST['spesifikasi'] ?? '');
    $id_kategori = isset($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : 0;
    $stok_awal = (int)($_POST['stok_awal'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $id_vendor = (int)($_POST['id_vendor'] ?? 1); // Default procurement
$satuan = trim($_POST['satuan'] ?? '');

    // Validasi
    if ($kode_material === '' || $nama_material === '' || $id_kategori === '' || $stok_awal < 0 || $satuan === '') {
        $errors[] = 'Semua field wajib diisi dengan benar.';
    }

    // Lokasi rak otomatis jika kosong
    require_once 'includes/functions.php';
        if ($location === '') {
            $nextIndex = getNextRackIndex($conn);
            $location = generateRackLocation($nextIndex);
        }

    if (empty($errors)) {
        // Cek kode unik
        $stmt = $conn->prepare("SELECT COUNT(*) FROM material WHERE kode_material = ?");
        $stmt->bind_param('s', $kode_material);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        if ($count > 0) {
            $errors[] = 'Kode material sudah terdaftar.';
        } else {
            // Simpan data
            $stmt = $conn->prepare("INSERT INTO material (kode_material, nama_material, spesifikasi, id_kategori, location, satuan, stok_awal, stok_akhir, id_vendor) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stok_akhir = $stok_awal;
            $stmt->bind_param('sssssssii', $kode_material, $nama_material, $spesifikasi, $id_kategori, $location, $satuan, $stok_awal, $stok_akhir, $id_vendor);
            if ($stmt->execute()) {
                // Setelah insert, update qr_hash dengan hash unik
                $id_material = $conn->insert_id;
                $hash = hash('sha256', $id_material . $kode_material . time() . random_bytes(8));
                $conn->query("UPDATE material SET qr_hash = '$hash' WHERE id_material = $id_material");
                $_SESSION['success_message'] = 'Data barang berhasil ditambahkan.';
                header('Location: materials.php');
                exit();
            } else {
                $errors[] = 'Gagal menyimpan data: ' . $stmt->error;
            }
        }
    }
}

// Ambil data kategori untuk dropdown
$kategori = $conn->query("SELECT id_kategori, nama_kategori FROM kategori_material ORDER BY nama_kategori");
// Ambil data vendor untuk dropdown
$vendors = $conn->query("SELECT id_vendor, nama_vendor FROM vendor ORDER BY nama_vendor")->fetch_all(MYSQLI_ASSOC);
include 'includes/header.php';
?>
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="fas fa-plus me-2"></i>Tambah Data Barang</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?= implode('<br>', $errors) ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" autocomplete="off">
                        <div class="mb-3">
                            <label for="kode_material" class="form-label">Kode Material <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="kode_material" name="kode_material" required value="<?= htmlspecialchars($_POST['kode_material'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="nama_material" class="form-label">Nama Material <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_material" name="nama_material" required value="<?= htmlspecialchars($_POST['nama_material'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="spesifikasi" class="form-label">Spesifikasi</label>
                            <textarea class="form-control" id="spesifikasi" name="spesifikasi" rows="2"><?= htmlspecialchars($_POST['spesifikasi'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="id_kategori" class="form-label">Kategori <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <select class="form-select" id="id_kategori" name="id_kategori" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($kategori as $row): ?>
                                        <option value="<?= $row['id_kategori'] ?>" <?= (isset($_POST['id_kategori']) && $_POST['id_kategori'] == $row['id_kategori']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($row['nama_kategori']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-outline-primary" id="btnAddKategori" title="Tambah Kategori Baru"><i class="fas fa-plus"></i></button>
                            </div>
                            <div id="kategoriBaruForm" class="mt-2" style="display:none;">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="nama_kategori_baru" placeholder="Nama kategori baru">
                                    <button type="button" class="btn btn-success" id="simpanKategoriBaru">Simpan</button>
                                    <button type="button" class="btn btn-secondary" id="batalKategoriBaru">Batal</button>
                                </div>
                                <div id="kategoriBaruMsg" class="small text-danger mt-1"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="location" class="form-label">Lokasi Rak</label>
                            <input type="text" class="form-control" id="location" name="location" placeholder="Otomatis jika dikosongkan" value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
                            <small class="text-muted">Jika dikosongkan, lokasi rak akan diisi otomatis, contoh: RAK 12-A</small>
                            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['location'])): ?>
                                <div class="alert alert-info mt-2 p-2">Lokasi rak otomatis: <strong><?= htmlspecialchars($location) ?></strong></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="id_vendor" class="form-label">Vendor/Supplier <span class="text-danger">*</span></label>
                            <div class="input-group">
    <select class="form-select" id="id_vendor" name="id_vendor" required>
        <?php foreach ($vendors as $v): ?>
            <option value="<?= $v['id_vendor'] ?>" <?= (isset($_POST['id_vendor']) && $_POST['id_vendor'] == $v['id_vendor']) || (!isset($_POST['id_vendor']) && $v['nama_vendor'] === 'procurement') ? 'selected' : '' ?>>
                <?= htmlspecialchars($v['nama_vendor']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="button" class="btn btn-outline-primary" id="btnAddVendor" title="Tambah Vendor Baru"><i class="fas fa-plus"></i></button>
</div>
<small class="text-muted">Pilih vendor/supplier. Default: procurement.</small>
<div id="vendorBaruForm" class="mt-2" style="display:none;">
    <div class="input-group">
        <input type="text" class="form-control" id="nama_vendor_baru" placeholder="Nama vendor baru">
        <button type="button" class="btn btn-success" id="simpanVendorBaru">Simpan</button>
        <button type="button" class="btn btn-secondary" id="batalVendorBaru">Batal</button>
    </div>
    <div id="vendorBaruMsg" class="small text-danger mt-1"></div>
</div>
                        </div>
                        <div class="mb-3">
                            <label for="satuan" class="form-label">Satuan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="satuan" name="satuan" required value="<?= htmlspecialchars($_POST['satuan'] ?? '') ?>">
                            <small class="text-muted">Contoh: pcs, roll, box.</small>
                        </div>
                        <div class="mb-3">
                            <label for="stok_awal" class="form-label">Stok Awal <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="stok_awal" name="stok_awal" min="0" required value="<?= htmlspecialchars($_POST['stok_awal'] ?? '0') ?>">
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <a href="materials.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- Kategori ---
    const btnAddKategori = document.getElementById('btnAddKategori');
    const kategoriBaruForm = document.getElementById('kategoriBaruForm');
    const simpanBtn = document.getElementById('simpanKategoriBaru');
    const batalBtn = document.getElementById('batalKategoriBaru');
    const inputBaru = document.getElementById('nama_kategori_baru');
    const msg = document.getElementById('kategoriBaruMsg');
    const selectKategori = document.getElementById('id_kategori');
    // --- Vendor ---
    const btnAddVendor = document.getElementById('btnAddVendor');
    const vendorBaruForm = document.getElementById('vendorBaruForm');
    const simpanVendorBtn = document.getElementById('simpanVendorBaru');
    const batalVendorBtn = document.getElementById('batalVendorBaru');
    const inputVendorBaru = document.getElementById('nama_vendor_baru');
    const msgVendor = document.getElementById('vendorBaruMsg');
    const selectVendor = document.getElementById('id_vendor');

    if(btnAddKategori && kategoriBaruForm && simpanBtn && batalBtn && inputBaru && msg && selectKategori) {
        btnAddKategori.onclick = function() {
            kategoriBaruForm.style.display = '';
            inputBaru.value = '';
            msg.textContent = '';
            inputBaru.focus();
        };
        batalBtn.onclick = function() {
            kategoriBaruForm.style.display = 'none';
            inputBaru.value = '';
            msg.textContent = '';
        };
        simpanBtn.onclick = function() {
            const nama = inputBaru.value.trim();
            if (!nama) {
                msg.textContent = 'Nama kategori wajib diisi!';
                return;
            }
            msg.textContent = 'Menyimpan...';
            fetch('kategori_add_ajax.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'nama_kategori=' + encodeURIComponent(nama)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const opt = document.createElement('option');
                    opt.value = data.id;
                    opt.textContent = data.nama;
                    opt.selected = true;
                    selectKategori.appendChild(opt);
                    kategoriBaruForm.style.display = 'none';
                    msg.textContent = '';
                } else {
                    msg.textContent = data.message || 'Gagal menambah kategori.';
                }
            })
            .catch(() => msg.textContent = 'Gagal koneksi ke server.');
        };
    }

    if(btnAddVendor && vendorBaruForm && simpanVendorBtn && batalVendorBtn && inputVendorBaru && msgVendor && selectVendor) {
        btnAddVendor.onclick = function() {
            vendorBaruForm.style.display = '';
            inputVendorBaru.value = '';
            msgVendor.textContent = '';
            inputVendorBaru.focus();
        };
        batalVendorBtn.onclick = function() {
            vendorBaruForm.style.display = 'none';
            inputVendorBaru.value = '';
            msgVendor.textContent = '';
        };
        simpanVendorBtn.onclick = function() {
            const nama = inputVendorBaru.value.trim();
            if (!nama) {
                msgVendor.textContent = 'Nama vendor wajib diisi!';
                return;
            }
            msgVendor.textContent = 'Menyimpan...';
            fetch('vendor_add_ajax.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'nama_vendor=' + encodeURIComponent(nama)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const opt = document.createElement('option');
                    opt.value = data.id;
                    opt.textContent = data.nama;
                    opt.selected = true;
                    selectVendor.appendChild(opt);
                    vendorBaruForm.style.display = 'none';
                    msgVendor.textContent = '';
                } else {
                    msgVendor.textContent = data.message || 'Gagal menambah vendor.';
                }
            })
            .catch(() => msgVendor.textContent = 'Gagal koneksi ke server.');
        };
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && $('#id_vendor').hasClass('select2-hidden-accessible')) {
        $('#id_vendor').select2('destroy');
    }
});
</script>
<?php include 'includes/footer.php'; ?>
