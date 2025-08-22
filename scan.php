<?php
/**
 * Scan QR Code
 * PT Globalnine Indonesia - Warehouse Management System
 * Created: 2025-06-29
 */

require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';

// Check if user is logged in
requireLogin();
if ($_SESSION['user_role'] !== 'operator') {
    include 'includes/header.php';
    '<div class="container mt-5"><div class="alert alert-danger">Fitur scan QR hanya untuk operator.</div></div>';
    include 'includes/footer.php';
    exit();
}

$pageTitle = 'Scan QR Code';
$material = null;
$transactionType = isset($_GET['type']) ? $_GET['type'] : '';
$message = '';
$messageType = '';

// Multi-scan keranjang pengeluaran
if (!isset($_SESSION['scan_out_cart'])) $_SESSION['scan_out_cart'] = [];
$cart = &$_SESSION['scan_out_cart'];

// Multi-scan QR: Tambah ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart' && isset($_POST['qr_data'])) {
    $qrData = json_decode($_POST['qr_data'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $message = 'Kode QR tidak valid (JSON decode gagal)';
        $messageType = 'danger';
    } else {
        if (is_string($qrData)) $qrData = json_decode($qrData, true);
        $materialId = $qrData['id'] ?? 0;
        $materialCode = $qrData['code'] ?? '';
        $materialName = $qrData['name'] ?? '';
        $qrHash = $qrData['hash'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 1);
        $notes = trim($_POST['notes'] ?? '');
        if (!$materialId || !$materialCode || !$materialName || !$qrHash || $quantity <= 0) {
            $message = 'Format QR code tidak valid atau jumlah kosong.';
            $messageType = 'danger';
        } else {
            // Cek apakah barang sudah ada di keranjang
            $exists = false;
            foreach ($cart as &$item) {
                if ($item['id'] == $materialId) {
                    $item['quantity'] += $quantity;
                    $exists = true;
                    break;
                }
            }
            unset($item);
            if (!$exists) {
                $cart[] = [
                    'id' => $materialId,
                    'code' => $materialCode,
                    'name' => $materialName,
                    'hash' => $qrHash,
                    'quantity' => $quantity,
                    'notes' => $notes
                ];
            }
            $message = 'Barang berhasil ditambahkan ke daftar pengeluaran. Scan barang lain jika diperlukan.';
            $messageType = 'success';
            $material = null;
        }
    }
}
// Edit item di keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_cart_item') {
    $edit_idx = (int)($_POST['edit_idx'] ?? -1);
    $edit_qty = (int)($_POST['edit_quantity'] ?? 1);
    $edit_notes = trim($_POST['edit_notes'] ?? '');
    if ($edit_idx >= 0 && isset($cart[$edit_idx]) && $edit_qty > 0) {
        $cart[$edit_idx]['quantity'] = $edit_qty;
        $cart[$edit_idx]['notes'] = $edit_notes;
        $message = 'Item berhasil diubah.';
        $messageType = 'success';
    } else {
        $message = 'Data edit tidak valid.';
        $messageType = 'danger';
    }
}
// Multi-scan QR: Simpan transaksi pengeluaran
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_transaction') {
    if (count($cart) == 0) {
        $message = 'Daftar barang kosong. Scan dan tambah minimal satu barang.';
        $messageType = 'danger';
    } else {
        $conn->begin_transaction();
        try {
            // Validasi stok semua barang
            foreach ($cart as $item) {
                $stmt = $conn->prepare('SELECT stok_akhir FROM material WHERE id_material = ?');
                $stmt->bind_param('i', $item['id']);
                $stmt->execute();
                $res = $stmt->get_result()->fetch_assoc();
                if (!$res || $res['stok_akhir'] < $item['quantity']) {
                    throw new Exception('Stok tidak cukup untuk ' . htmlspecialchars($item['name']) . '. Tersisa: ' . ($res['stok_akhir'] ?? 0));
                }
            }
            // Insert header pengeluaran
            $id_pelanggan = 1; // default "Produksi"
            $catatan = trim($_POST['catatan'] ?? '');
            $stmt = $conn->prepare('INSERT INTO pengeluaran (tanggal, id_user, id_pelanggan, catatan) VALUES (NOW(), ?, ?, ?)');
            $stmt->bind_param('iis', $_SESSION['user_id'], $id_pelanggan, $catatan);
            $stmt->execute();
            $id_pengeluaran = $stmt->insert_id;
            // Insert detail pengeluaran_item & update stok
            foreach ($cart as $item) {
                $stmt2 = $conn->prepare('INSERT INTO pengeluaran_item (id_pengeluaran, id_material, jumlah) VALUES (?, ?, ?)');
                $stmt2->bind_param('iii', $id_pengeluaran, $item['id'], $item['quantity']);
                $stmt2->execute();
                $stmt3 = $conn->prepare('UPDATE material SET stok_akhir = stok_akhir - ? WHERE id_material = ?');
                $stmt3->bind_param('ii', $item['quantity'], $item['id']);
                $stmt3->execute();
            }
            $conn->commit();
            $cart = [];
            $message = 'Transaksi pengeluaran QR berhasil disimpan.';
            $messageType = 'success';
        } catch (Exception $e) {
            $conn->rollback();
            $message = $e->getMessage();
            $messageType = 'danger';
        }
    }
}
// Process QR code scan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qr_data'])) {
    $qrData = json_decode($_POST['qr_data'], true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        $message = 'Kode QR tidak valid (JSON decode gagal)';
        $messageType = 'danger';
        $material = null;
    } else {
        // Jika ternyata hasil decode masih string (nested JSON), coba decode ulang
        if (is_string($qrData)) {
            $qrData = json_decode($qrData, true);
        }
        $materialId = $qrData['id'] ?? 0;
        $materialCode = $qrData['code'] ?? '';
        $materialName = $qrData['name'] ?? '';
        $qrHash = $qrData['hash'] ?? '';
        // Validasi field wajib
        if (!$materialId || !$materialCode || !$materialName || !$qrHash) {
            $message = 'Format QR code tidak valid atau id kosong. Silakan gunakan QR code terbaru.';
            $messageType = 'danger';
            $material = null;
        } else {
            // Get material details
            $stmt = $conn->prepare("SELECT * FROM material WHERE id_material = ? AND kode_material = ? AND qr_hash = ?");
            if (!$stmt) {
                $message = 'Query error: ' . $conn->error;
                $messageType = 'danger';
                $material = null;
            } else {
                $stmt->bind_param("iss", $materialId, $materialCode, $qrHash);
                if (!$stmt->execute()) {
                    $message = 'Query execute error: ' . $stmt->error;
                    $messageType = 'danger';
                    $material = null;
                } else {
                    $result = $stmt->get_result();
                    $material = $result ? $result->fetch_assoc() : null;
                    if (!$material) {
                        $message = 'Data barang tidak ditemukan atau QR tidak cocok.';
                        $messageType = 'danger';
                    }
                }
            }
        }
    }    
        if (!$material) {
            $message = 'Data barang tidak ditemukan atau kode QR tidak valid';
            $messageType = 'danger';
        } else {
            // Handle transaction type
            $transactionType = $_POST['transaction_type'] ?? '';
            $quantity = (int)($_POST['quantity'] ?? 1);
            $notes = trim($_POST['notes'] ?? '');
            
            if ($quantity <= 0) {
                $message = 'Jumlah tidak valid';
                $messageType = 'danger';
            } else {
                // Start transaction
                $conn->begin_transaction();
                
                try {
                    if ($transactionType === 'out') {
    // Check stock availability
    if ($material['stok_akhir'] < $quantity) {
        throw new Exception('Stok tidak mencukupi. Stok tersedia: ' . $material['stok_akhir']);
    }
    // Update stock atomically
    $updateStmt = $conn->prepare("UPDATE material SET stok_akhir = stok_akhir - ? WHERE id_material = ?");
    if (!$updateStmt) throw new Exception('Gagal prepare update stok: ' . $conn->error);
    $updateStmt->bind_param("ii", $quantity, $materialId);
    if (!$updateStmt->execute()) throw new Exception('Gagal update stok: ' . $updateStmt->error);
    // Catat transaksi pengeluaran otomatis
    $id_pelanggan = 1; // default "Produksi"
    $stmt = $conn->prepare("INSERT INTO pengeluaran (tanggal, id_user, id_pelanggan, catatan) VALUES (NOW(), ?, ?, ?)");
    if (!$stmt) throw new Exception('Gagal prepare pengeluaran: ' . $conn->error);
    $stmt->bind_param('iis', $_SESSION['user_id'], $id_pelanggan, $notes);
    $stmt->execute();
    $id_pengeluaran = $stmt->insert_id;
    $stmt2 = $conn->prepare("INSERT INTO pengeluaran_item (id_pengeluaran, id_material, jumlah) VALUES (?, ?, ?)");
    if (!$stmt2) throw new Exception('Gagal prepare pengeluaran_item: ' . $conn->error);
    $stmt2->bind_param('iii', $id_pengeluaran, $materialId, $quantity);
    $stmt2->execute();
    $message = 'Stok berhasil dikurangi dan transaksi tercatat.';
    $messageType = 'success';
}
 elseif ($transactionType === 'in') {
                        // Update stock
                        $newStock = $material['stok_akhir'] + $quantity;
                        $updateStmt = $conn->prepare("UPDATE material SET stok_akhir = ? WHERE id_material = ?");
                        $updateStmt->bind_param("ii", $newStock, $materialId);
                        $updateStmt->execute();
                        
                        $message = 'Stok berhasil ditambahkan';
                        $messageType = 'success';
                        
                    } else {
                        // Just show material details
                        $message = 'Silakan pilih aksi untuk material ini';
                        $messageType = 'info';
                    }
                    
                    $conn->commit();
                    
                    // Refresh material data
                    $stmt = $conn->prepare("SELECT * FROM material WHERE id_material = ?");
                    if (!$stmt) {
                        $message = 'Query error (refresh): ' . $conn->error;
                        $messageType = 'danger';
                    } else {
                        $stmt->bind_param("i", $materialId);
                        if (!$stmt->execute()) {
                            $message = 'Query execute error (refresh): ' . $stmt->error;
                            $messageType = 'danger';
                        } else {
                            $result = $stmt->get_result();
                            $material = $result ? $result->fetch_assoc() : null;
                        }
                    }
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $message = $e->getMessage();
                    $messageType = 'danger';
                }
            }
        }
    }
// End of main QR logic
?>

<!-- Include header -->
<?php include 'includes/header.php'; ?>
<div class="container-fluid px-4 py-3">
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><?= $pageTitle ?></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="/gudang/dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active"><?= $pageTitle ?></li>
                    </ol>
                </div>
            </div>
        </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <?= $message ?>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="card card-primary">
                        <div class="card-header">
                            <h3 class="card-title">Pemindai QR Code</h3>
                        </div>
                        <div class="card-body text-center">
                            <div id="reader" style="width: 100%;"></div>
                            <p class="mt-3">Arahkan kamera ke QR Code untuk memindai</p>
                            <div class="form-group text-left mt-4">
                                <label>Atau masukkan kode QR secara manual:</label>
                                <textarea class="form-control" id="manual_qr" rows="3" placeholder='{"id":123,"code":"MAT-12345","name":"Nama Barang","hash":"abc123..."}'></textarea>
                                <button type="button" class="btn btn-secondary mt-2" onclick="processManualQR()">Proses Kode</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card card-info">
                        <div class="card-header">
                            <h3 class="card-title">Informasi Barang</h3>
                        </div>
                        <div class="card-body">
                            <?php if ($material): ?>
                                <form method="POST" id="transactionForm" autocomplete="off">
                                    <input type="hidden" name="qr_data" value='<?= json_encode([
                                        'id' => $material['id_material'],
                                        'code' => $material['kode_material'],
                                        'name' => $material['nama_material'],
                                        'hash' => $material['qr_hash']
                                    ]) ?>'>
                                    <div class="form-group">
                                        <label>Kode Material</label>
                                        <p class="form-control-static font-weight-bold"><?= htmlspecialchars($material['kode_material']) ?></p>
                                    </div>
                                    <div class="form-group">
                                        <label>Nama Material</label>
                                        <p class="form-control-static"><?= htmlspecialchars($material['nama_material']) ?></p>
                                    </div>
                                    <div class="form-group">
                                        <label>Spesifikasi</label>
                                        <p class="form-control-static"><?= !empty($material['specification']) ? nl2br(htmlspecialchars($material['specification'])) : '-' ?></p>
                                    </div>
                                    <div class="form-group">
                                        <label>Stok Saat Ini</label>
                                        <p class="form-control-static font-weight-bold">
                                            <?= number_format($material['stok_akhir']) ?>
                                            <span class="badge bg-<?= $material['stok_akhir'] < 10 ? 'danger' : 'success' ?>">
                                                <?= $material['stok_akhir'] < 10 ? 'Stok Sedikit' : 'Tersedia' ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="form-group">
                                        <label>Lokasi</label>
                                        <p class="form-control-static"><?= !empty($material['location']) ? htmlspecialchars($material['location']) : '-' ?></p>
                                    </div>
                                    <hr>
                                    <div class="form-group">
                                        <label for="quantity">Jumlah</label>
                                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="notes">Keterangan</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Contoh: Keluar ke produksi, Tambahan dari pembelian, dll."></textarea>
                                    </div>
                                    <div class="form-group mt-4">
                                        <button type="submit" class="btn btn-success" name="action" value="add_to_cart">
                                            <i class="fas fa-plus"></i> Tambah/Scan Lagi
                                        </button>
                                        <button type="submit" class="btn btn-primary ml-2" name="action" value="save_transaction" <?= count($cart) == 0 ? 'disabled' : '' ?>>
                                            <i class="fas fa-save"></i> Simpan Transaksi
                                        </button>
                                        <button type="button" class="btn btn-default ml-2" onclick="resetScanner()">
                                            <i class="fas fa-sync"></i> Reset
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="text-center text-muted py-5">
                                    <i class="fas fa-qrcode fa-4x mb-3"></i>
                                    <p>Pindai QR Code untuk melihat informasi barang</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /.row -->
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card card-secondary">
                        <div class="card-header">
                            <h3 class="card-title">Daftar Barang Pengeluaran (Keranjang)</h3>
                        </div>
                        <div class="card-body p-2">
                            <?php if (count($cart) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm mb-2">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Kode</th>
                                                <th>Nama</th>
                                                <th>Jumlah</th>
                                                <th>Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $edit_idx = isset($_GET['edit_idx']) ? (int)$_GET['edit_idx'] : -1; ?>
<?php foreach ($cart as $i => $item): ?>
    <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($item['code']) ?></td>
        <td><?= htmlspecialchars($item['name']) ?></td>
        <?php if ($edit_idx === $i): ?>
            <form method="POST" style="display:contents">
                <td><input type="number" name="edit_quantity" value="<?= $item['quantity'] ?>" min="1" class="form-control form-control-sm" required></td>
                <td><input type="text" name="edit_notes" value="<?= htmlspecialchars($item['notes']) ?>" class="form-control form-control-sm"></td>
                <td>
                    <input type="hidden" name="edit_idx" value="<?= $i ?>">
                    <button type="submit" class="btn btn-success btn-sm" name="action" value="edit_cart_item">Simpan</button>
                    <a href="scan.php" class="btn btn-secondary btn-sm">Batal</a>
                </td>
            </form>
        <?php else: ?>
            <td><?= $item['quantity'] ?></td>
            <td><?= htmlspecialchars($item['notes']) ?></td>
            <td>
                <a href="scan.php?edit_idx=<?= $i ?>" class="btn btn-warning btn-sm">Edit</a>
            </td>
        <?php endif; ?>
    </tr>
<?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <form method="POST" class="mb-0">
                                    <div class="form-group mb-2">
                                        <label for="catatan">Catatan Transaksi (opsional, untuk semua barang):</label>
                                        <textarea class="form-control" name="catatan" id="catatan" rows="2" placeholder="Catatan umum transaksi..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary" name="action" value="save_transaction">
                                        <i class="fas fa-save"></i> Simpan Transaksi Semua Barang
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="text-muted">Belum ada barang di keranjang. Scan dan tambah barang terlebih dahulu.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row mt-4">
                <div class="col-md-12">
                    <div class="card card-outline card-info">
                        <div class="card-header">
                            <h3 class="card-title">Histori Pengeluaran QR (10 Transaksi Terakhir)</h3>
                        </div>
                        <div class="card-body p-2">
                            <?php
                            $q = $conn->query('SELECT p.id_pengeluaran, p.tanggal, u.username, p.catatan FROM pengeluaran p JOIN user u ON p.id_user = u.id_user WHERE p.id_pelanggan = 1 ORDER BY p.tanggal DESC, p.id_pengeluaran DESC LIMIT 10');
                            ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>User</th>
                                            <th>Detail Barang</th>
                                            <th>Catatan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($row = $q->fetch_assoc()): ?>
<?php
    // Ambil detail barang untuk transaksi ini
    $items = [];
    $q2 = $conn->query("SELECT m.nama_material, pi.jumlah FROM pengeluaran_item pi JOIN material m ON pi.id_material = m.id_material WHERE pi.id_pengeluaran = " . (int)$row['id_pengeluaran']);
    while ($r2 = $q2->fetch_assoc()) {
        $items[] = $r2['nama_material'] . ' (' . $r2['jumlah'] . ')';
    }
?>
<tr>
    <td><?= htmlspecialchars($row['tanggal']) ?></td>
    <td><?= htmlspecialchars($row['username']) ?></td>
    <td><ul class="mb-0 ps-3">
<?php foreach ($items as $barang): ?>
        <li><?= htmlspecialchars($barang) ?></li>
<?php endforeach; ?>
    </ul></td>
    <td><?= htmlspecialchars($row['catatan']) ?></td>
    <td>
        <a href="print_pengeluaran.php?id_pengeluaran=<?= $row['id_pengeluaran'] ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Print Transaksi">
            <i class="fa fa-print"></i> Print
        </a>
    </td>
</tr>
<?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<!-- Include footer -->
</div>
<?php include 'includes/footer.php'; ?>

<!-- Include HTML5 QR Code Scanner -->
<script src="https://unpkg.com/html5-qrcode@2.0.11/dist/html5-qrcode.min.js"></script>

<script>
// Initialize QR Code Scanner
let html5QrcodeScanner;

function onScanSuccess(decodedText, decodedResult) {
    // Stop the scanner
    html5QrcodeScanner.clear();
    
    try {
        // Try to parse the QR code data
        const qrData = JSON.parse(decodedText);
        
        // Submit the form with the QR code data
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'qr_data';
        input.value = decodedText;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
        
    } catch (e) {
        alert('Kode QR tidak valid: ' + e.message);
        // Restart the scanner
        startScanner();
    }
}

function onScanFailure(error) {
    // Handle scan failure
    console.error('QR Code scan error:', error);
}

function startScanner() {
    // Check if scanner is already initialized
    if (html5QrcodeScanner) {
        html5QrcodeScanner.clear();
    }
    
    // Initialize the scanner
    html5QrcodeScanner = new Html5QrcodeScanner(
        "reader", 
        { 
            fps: 10, 
            qrbox: 250,
            aspectRatio: 1.0,
            showTorchButtonIfSupported: true
        },
        /* verbose= */ false);
    
    // Start the scanner
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
}

function resetScanner() {
    // Reload the page to reset everything
    window.location.href = 'scan.php';
}

function processManualQR() {
    const manualQR = document.getElementById('manual_qr').value.trim();
    
    if (!manualQR) {
        alert('Silakan masukkan kode QR');
        return;
    }
    
    try {
        // Try to parse the JSON
        const qrData = JSON.parse(manualQR);
        
        // Submit the form with the QR code data
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'qr_data';
        input.value = manualQR;
        
        form.appendChild(input);
        document.body.appendChild(form);
        form.submit();
        
    } catch (e) {
        alert('Format kode QR tidak valid: ' + e.message);
    }
}

// Start the scanner when the page loads
document.addEventListener('DOMContentLoaded', function() {
    startScanner();
    
    // Focus the quantity field when transaction type is selected
    const transactionType = document.getElementById('transaction_type');
    if (transactionType) {
        transactionType.addEventListener('change', function() {
            if (this.value) {
                document.getElementById('quantity').focus();
            }
        });
    }
});
</script>
<script src="scan_patch.js"></script>