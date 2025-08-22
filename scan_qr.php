<?php
require_once 'configuration/config_connect.php';
require_once 'configuration/hash_helper.php';
session_start();
// RBAC: hanya operator yang boleh akses
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'operator') {
    $_SESSION['error_message'] = 'Akses ditolak. Halaman ini hanya untuk operator.';
    header('Location: dashboard.php');
    exit();
}


$success = '';
$error = '';
$material = null;
$showFormJumlah = false;
$jumlah_out = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['qr_data']) && !isset($_POST['jumlah_out'])) {
        // Tahap 1: scan QR
        $qr_data = trim($_POST['qr_data']);
        $decoded = json_decode($qr_data, true);
        // Validasi struktur QR: id, code, name, hash
        if (!$decoded || !isset($decoded['id'], $decoded['code'], $decoded['name'], $decoded['hash'])) {
            $error = 'QR Code tidak valid atau format salah.';
        } else {
            // Ambil data material
            $stmt = $conn->prepare("SELECT * FROM material WHERE id_material = ? AND kode_material = ? AND qr_hash = ?");
            $stmt->bind_param("iss", $decoded['id'], $decoded['code'], $decoded['hash']);
            $stmt->execute();
            $material = $stmt->get_result()->fetch_assoc();
            if (!$material) {
                $error = 'Data barang tidak ditemukan atau QR tidak cocok.';
            } else {
                // Validasi hash ulang
                $dataForHash = [
                    'nama_material' => $material['nama_material'],
                    'spesifikasi' => $material['spesifikasi'],
                    'stok_awal' => $material['stok_awal'],
                    'stok_masuk' => $material['stok_masuk'],
                    'stok_keluar' => $material['stok_keluar'],
                    'stok_akhir' => $material['stok_akhir'],
                    'location' => $material['location'],
                ];
                $expectedHash = generateDataHash($dataForHash);
                if ($expectedHash !== $material['qr_hash']) {
                    $error = 'Hash SHA-256 tidak valid. Data mungkin telah diubah.';
                } elseif ($material['stok_akhir'] < 1) {
                    $error = 'Stok barang sudah habis.';
                } else {
                    $showFormJumlah = true;
                }
            }
        }
    } elseif (isset($_POST['jumlah_out'], $_POST['id_material'])) {
        // Tahap 2: input jumlah keluar
        $id_material = (int)$_POST['id_material'];
        $jumlah_out = (int)$_POST['jumlah_out'];
        if ($jumlah_out < 1) {
            $error = 'Jumlah keluar minimal 1.';
        } else {
            // Ambil data material
            $stmt = $conn->prepare("SELECT * FROM material WHERE id_material = ?");
            $stmt->bind_param("i", $id_material);
            $stmt->execute();
            $material = $stmt->get_result()->fetch_assoc();
            if (!$material) {
                $error = 'Data barang tidak ditemukan.';
            } elseif ($material['stok_akhir'] < $jumlah_out) {
                $error = 'Stok tidak cukup.';
            } else {
                // Ambil id_pelanggan "produksi"
                $pelRes = $conn->query("SELECT id_pelanggan FROM pelanggan WHERE nama_pelanggan = 'produksi' LIMIT 1");
                $pelRow = $pelRes ? $pelRes->fetch_assoc() : null;
                $id_pelanggan = $pelRow ? (int)$pelRow['id_pelanggan'] : 1;
                $conn->begin_transaction();
                try {
                    // Insert pengeluaran
                    $stmt1 = $conn->prepare("INSERT INTO pengeluaran (tanggal, id_user, id_pelanggan, catatan) VALUES (NOW(), ?, ?, ?)");
                    $user_id = $_SESSION['user_id'];
                    $catatan = 'Pengeluaran via scan QR';
                    $stmt1->bind_param('iis', $user_id, $id_pelanggan, $catatan);
                    $stmt1->execute();
                    $id_pengeluaran = $stmt1->insert_id;
                    // Insert pengeluaran_item
                    $stmt2 = $conn->prepare("INSERT INTO pengeluaran_item (id_pengeluaran, id_material, jumlah) VALUES (?, ?, ?)");
                    $stmt2->bind_param('iii', $id_pengeluaran, $id_material, $jumlah_out);
                    $stmt2->execute();
                    // Update stok
                    $stmt3 = $conn->prepare("UPDATE material SET stok_akhir = stok_akhir - ? WHERE id_material = ?");
                    $stmt3->bind_param('ii', $jumlah_out, $id_material);
                    $stmt3->execute();
                    $conn->commit();
                    $success = 'Barang berhasil dikeluarkan. Stok sekarang: ' . ($material['stok_akhir'] - $jumlah_out);
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = 'Gagal simpan transaksi: ' . $e->getMessage();
                }
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Scan QR Pengeluaran Barang</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
</head>
<body class="container mt-5">
    
    <?php if (isset($_POST['qr_data'])): ?>
        
    <?php endif; ?>
    <h2>Scan QR Pengeluaran Barang</h2>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($showFormJumlah && $material): ?>
    <form method="POST">
        <input type="hidden" name="id_material" value="<?= $material['id_material'] ?>">
        <div class="mb-3">
            <label class="form-label">Nama Barang</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($material['nama_material']) ?>" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">Spesifikasi</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($material['spesifikasi']) ?>" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">Stok Akhir</label>
            <input type="text" class="form-control" value="<?= (int)$material['stok_akhir'] ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="jumlah_out" class="form-label">Jumlah Keluar</label>
            <input type="number" name="jumlah_out" id="jumlah_out" class="form-control" min="1" max="<?= (int)$material['stok_akhir'] ?>" value="1" required>
        </div>
        <button type="submit" class="btn btn-primary">Proses Pengeluaran</button>
    </form>
<?php elseif (!$success): ?>
    <form method="POST">
        <div class="form-group">
            <label for="qr_data">Tempel hasil scan QR Code</label>
            <textarea name="qr_data" id="qr_data" class="form-control" rows="3" required></textarea>
            <small class="text-muted">Gunakan scanner QR atau copy-paste isi QR code JSON.</small>
        </div>
        <button type="submit" class="btn btn-primary">Lanjutkan</button>
    </form>
<?php endif; ?>
</body>
</html>
