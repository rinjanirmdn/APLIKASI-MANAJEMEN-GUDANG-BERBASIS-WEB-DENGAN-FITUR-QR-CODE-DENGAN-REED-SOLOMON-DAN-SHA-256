<?php
// pengeluaran.php - Form & Riwayat Transaksi Pengeluaran Barang
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';

// RBAC: hanya admin yang boleh akses form manual
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    $_SESSION['error_message'] = 'Akses ditolak. Hanya admin yang dapat mengakses form pengeluaran manual.';
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Transaksi Pengeluaran Barang';
$success = $error = '';

// Proses submit form pengeluaran
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['id_material'], $_POST['jumlah'], $_POST['id_pelanggan']) &&
    is_array($_POST['id_material']) && is_array($_POST['jumlah'])
) {
    $id_materials = array_map('intval', $_POST['id_material']);
    $jumlahs = array_map('intval', $_POST['jumlah']);
    $id_pelanggan = (int)$_POST['id_pelanggan'];
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $catatan = trim($_POST['catatan'] ?? '');
    $user_id = $_SESSION['user_id'];

    // Validasi: minimal 1 barang, tidak ada duplikat, semua jumlah > 0
    if (count($id_materials) === 0) {
        $error = 'Minimal satu barang harus dipilih.';
    } elseif (count($id_materials) !== count(array_unique($id_materials))) {
        $error = 'Terdapat barang yang dipilih lebih dari satu kali.';
    } elseif (in_array(0, $id_materials, true) || in_array(0, $jumlahs, true)) {
        $error = 'Pilih barang dan jumlah yang valid.';
    } else {
        // Ambil stok semua barang sekaligus
        $stok_map = [];
        $ids_str = implode(',', $id_materials);
        $res_stok = $conn->query("SELECT id_material, stok_akhir FROM material WHERE id_material IN ($ids_str)");
        while ($row = $res_stok->fetch_assoc()) {
            $stok_map[$row['id_material']] = (int)$row['stok_akhir'];
        }
        $stok_kurang = [];
        foreach ($id_materials as $i => $id_mat) {
            if (!isset($stok_map[$id_mat])) {
                $stok_kurang[] = "Barang ID $id_mat tidak ditemukan.";
            } elseif ($jumlahs[$i] > $stok_map[$id_mat]) {
                $stok_kurang[] = "Stok barang ID $id_mat tidak cukup (sisa: {$stok_map[$id_mat]}, diminta: {$jumlahs[$i]}).";
            }
        }
        if ($stok_kurang) {
            $error = implode(' ', $stok_kurang);
        } else {
            $conn->begin_transaction();
            try {
                // Insert header pengeluaran
                $stmt = $conn->prepare("INSERT INTO pengeluaran (tanggal, id_user, id_pelanggan, catatan) VALUES (?, ?, ?, ?)");
                if (!$stmt) throw new Exception('Gagal prepare pengeluaran: ' . $conn->error);
                $stmt->bind_param('siis', $tanggal, $user_id, $id_pelanggan, $catatan);
                $stmt->execute();
                $id_pengeluaran = $stmt->insert_id;

                // Insert detail pengeluaran_item
                $stmt2 = $conn->prepare("INSERT INTO pengeluaran_item (id_pengeluaran, id_material, jumlah) VALUES (?, ?, ?)");
                if (!$stmt2) throw new Exception('Gagal prepare pengeluaran_item: ' . $conn->error);
                foreach ($id_materials as $i => $id_mat) {
                    $jml = $jumlahs[$i];
                    $stmt2->bind_param('iii', $id_pengeluaran, $id_mat, $jml);
                    $stmt2->execute();
                    // Update stok
                    if (!$conn->query("UPDATE material SET stok_akhir = stok_akhir - $jml WHERE id_material = $id_mat")) {
                        throw new Exception('Gagal update stok material ID ' . $id_mat . ': ' . $conn->error);
                    }
                }
                $conn->commit();
                $success = 'Transaksi pengeluaran berhasil disimpan.';
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Gagal menyimpan transaksi: ' . $e->getMessage();
            }
        }
    }
}

// Ambil data master material untuk dropdown
$materials = [];
$res = $conn->query("SELECT id_material, nama_material, spesifikasi, stok_akhir FROM material ORDER BY nama_material ASC");
while ($row = $res->fetch_assoc()) {
    $materials[] = $row;
}

// Ambil data pelanggan untuk dropdown
$pelanggan = [];
$res_pel = $conn->query("SELECT id_pelanggan, nama_pelanggan FROM pelanggan ORDER BY id_pelanggan ASC");
while ($row = $res_pel->fetch_assoc()) {
    $pelanggan[] = $row;
}

// Ambil histori pengeluaran terakhir (limit 10)
$histori = [];
$sql = "SELECT p.id_pengeluaran, p.tanggal, pel.nama_pelanggan, u.username, p.catatan
        FROM pengeluaran p
        JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
        LEFT JOIN user u ON p.id_user = u.id_user
        WHERE EXISTS (SELECT 1 FROM pengeluaran_item pi WHERE pi.id_pengeluaran = p.id_pengeluaran)
        ORDER BY p.tanggal DESC, p.id_pengeluaran DESC LIMIT 10";
$res = $conn->query($sql);
if (!$res) {
    echo '<div class="alert alert-danger">SQL Error: ' . htmlspecialchars($conn->error) . '<br>Query: ' . htmlspecialchars($sql) . '</div>';
} else {
    while ($row = $res->fetch_assoc()) {
        // Ambil detail barang untuk transaksi ini
        $items = [];
        $q2 = $conn->query("SELECT m.nama_material, pi.jumlah FROM pengeluaran_item pi JOIN material m ON pi.id_material = m.id_material WHERE pi.id_pengeluaran = " . (int)$row['id_pengeluaran']);
        while ($r2 = $q2->fetch_assoc()) {
            $items[] = $r2['nama_material'] . ' (' . $r2['jumlah'] . ')';
        }
        $row['detail_barang_list'] = $items;
        $row['detail_barang'] = implode(', ', $items);
        $histori[] = $row;
    }
}

include 'includes/header.php';
?>
<div class="container py-4">
    
    <h2 class="mb-3">Transaksi Pengeluaran Barang</h2>
    <?php if ($success): ?>
        <div class="alert alert-success"> <?= htmlspecialchars($success) ?> </div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger"> <?= htmlspecialchars($error) ?> </div>
    <?php endif; ?>
    <div class="card mb-4 shadow-sm border-0" style="border-radius: 18px;">
  <div class="card-header bg-danger text-white" style="border-radius: 18px 18px 0 0; font-weight: 500; font-size: 1.15rem; letter-spacing: 0.5px;">Form Pengeluaran Barang</div>
  <div class="card-body p-4">
    <style>
/* Patch agar select2 dan input-group benar-benar rata dan proporsional */
.select2-container--default .select2-selection--single {
  background-color: #fff !important;
  border: 1px solid #ced4da !important;
  border-radius: 4px !important;
  height: 38px !important;
  min-height: 38px !important;
  padding: 6px 12px !important;
  font-size: 1rem !important;
  line-height: 1.5 !important;
  box-sizing: border-box;
  display: flex !important;
  align-items: center !important;
  transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
}
.select2-container--default .select2-selection--single:focus,
.select2-container--default .select2-selection--single.select2-selection--focus {
  border-color: #80bdff !important;
  outline: 0 !important;
  box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25) !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
  height: 38px !important;
  right: 6px !important;
}

.select2-container--default .select2-selection--single:focus,
.select2-container--default .select2-selection--single.select2-selection--focus {
  border-color: #80bdff !important;
  outline: 0 !important;
  box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25) !important;
}
.select2-selection__rendered {
  line-height: 1.5 !important;
  font-size: 1rem !important;
  padding-left: 0 !important;
  color: #495057 !important;
  display: flex;
  align-items: center;
}
.select2-selection__placeholder {
  color: #6c757d !important;
  opacity: 1 !important;
}
.select2-container--default .select2-selection--single .select2-selection__arrow {
  height: 38px !important;
  right: 6px !important;
}
.input-group .select2-container--default .select2-selection--single {
  border-radius: 4px 0 0 4px !important;
  border-right: none;
}
.input-group .btn {
  border-radius: 0 4px 4px 0 !important;
}
.select2-container { width: 100% !important; }

@media (max-width: 767.98px) {
  .form-row, .row { flex-direction: column; }
  .barang-row > div { margin-bottom: 8px; }
}
select.select2-hidden-accessible {
  display: none !important;
}

.select2-selection__clear {
  float: right !important;
  margin-right: 8px !important;
  margin-left: 0 !important;
  position: relative !important;
  z-index: 2;
}
.select2-selection__rendered {
  padding-right: 24px !important;
}

.select2-container .select2-dropdown,
.select2-container .select2-results__options {
  z-index: 99999 !important;
}
.select2-container--open {
  z-index: 99999 !important;
}
.select2-container .select2-dropdown {
  background: #fff !important;
  border: 1px solid #ced4da !important;
  box-shadow: 0 4px 16px rgba(0,0,0,0.08);
}
.select2-container--open .select2-dropdown {
  background: #fff !important;
}
.select2-results__option,
.select2-container .select2-results__options {
  background: #fff !important;
}

  z-index: 9999 !important;
  background: #fff !important;
  border: 1px solid #ced4da !important;
  box-shadow: 0 4px 16px rgba(0,0,0,0.08);
}

.select2-results__option {
  padding: 8px 12px !important;
  font-size: 1rem !important;
  white-space: normal !important;
  line-height: 1.4 !important;
  border-bottom: 1px solid #f0f0f0;
  list-style: none !important;
}
.select2-results__option:last-child {
  border-bottom: none;
}
.select2-container--default .select2-results__option--highlighted[aria-selected] {
  background: #007bff !important;
  color: #fff !important;
}
</style>
<form method="POST" autocomplete="off" id="formPengeluaran">
  <div class="row align-items-start g-2 mb-3">
  <div class="col-md-4">
    <label for="id_pelanggan" class="form-label mb-1">Pelanggan</label>
<div class="row g-2 align-items-end mb-2">
  <div class="col-md-9">
    <select class="form-control" name="id_pelanggan" id="id_pelanggan" required>
  <option value="">-- Pilih Pelanggan --</option>
  <?php foreach ($pelanggan as $p): ?>
    <option value="<?= $p['id_pelanggan'] ?>">
      <?= htmlspecialchars($p['nama_pelanggan']) ?>
    </option>
  <?php endforeach; ?>
</select>
  </div>
  <div class="col-md-3 d-flex align-items-end">
    <button type="button" class="btn btn-outline-primary w-100" id="btnAddPelanggan" title="Tambah Pelanggan" style="height:38px;"><i class="fa fa-plus"></i></button>
  </div>
</div>
  </div>
  <div class="col-md-3">
    <div class="form-group mb-0">
      <label for="tanggal" class="form-label mb-1">Tanggal</label>
      <input type="date" class="form-control" name="tanggal" id="tanggal" value="<?= date('Y-m-d') ?>">
    </div>
  </div>
  <div class="col-md-5">
    <div class="form-group mb-0">
      <label for="catatan" class="form-label mb-1">Catatan (Opsional)</label>
      <input type="text" class="form-control" name="catatan" id="catatan" placeholder="Catatan tambahan (opsional)">
    </div>
  </div>
</div>
  <div class="mb-2">
    <label class="form-label">Daftar Barang</label>
     <div id="barangRows">
      <div class="row barang-row align-items-center g-2 mb-2">
  <div class="col-md-7">
    <select class="form-control" name="id_material[]" required>
  <option value="">-- Pilih Barang --</option>
  <?php foreach ($materials as $m): ?>
    <option value="<?= $m['id_material'] ?>">
  <?= htmlspecialchars($m['nama_material']) ?><?= $m['spesifikasi'] ? ' (' . htmlspecialchars($m['spesifikasi']) . ')' : '' ?>
  (stok: <?= (int)$m['stok_akhir'] ?>)
</option>
  <?php endforeach; ?>
</select>
  </div>
  <div class="col-md-3">
    <input type="number" class="form-control" name="jumlah[]" min="1" placeholder="Jumlah" required>
  </div>
  <div class="col-md-2 d-flex align-items-center justify-content-center">
    <button type="button" class="btn btn-danger btn-sm delRow px-2 py-1" style="font-size:1.1rem; height:38px; width:38px; display:flex; align-items:center; justify-content:center; border-radius:6px;" title="Hapus Baris"><i class="fa fa-trash"></i></button>
  </div>
</div>
    </div>
    <div class="d-flex flex-row flex-wrap gap-2 mt-3 align-items-center">
      <button type="button" class="btn btn-outline-secondary btn-sm" id="addRow" style="padding:6px 18px; border-radius:6px;"><i class="fa fa-plus"></i> Tambah Barang</button>
      <button type="submit" class="btn btn-danger btn-sm ms-1"><i class="fas fa-save"></i> Simpan Transaksi</button>
    </div>
  </div>
</form>

  </div>
</div>

<!-- Modal Tambah Pelanggan -->
<div class="modal fade" id="modalPelanggan" tabindex="-1" role="dialog" aria-labelledby="modalPelangganLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalPelangganLabel">Tambah Pelanggan</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <form id="formPelanggan">
          <div class="mb-3">
            <label for="nama_pelanggan" class="form-label">Nama Pelanggan</label>
            <input type="text" class="form-control" id="nama_pelanggan" name="nama_pelanggan" required>
          </div>
          <div id="pelangganMsg" class="text-danger small mb-2"></div>
          <div class="modal-footer px-0">
            <button type="button" class="btn btn-secondary" id="btnCancelPelanggan" data-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

        </div>
    </div>
    <div class="card">
        <div class="card-header bg-secondary text-white">Histori Pengeluaran Terakhir</div>
        <div class="card-body p-0">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                      <th>Tanggal</th>
                      <th>User</th>
                      <th>Pelanggan</th>
                      <th>Detail Barang</th>
                      <th>Catatan</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                <tbody>
                    <?php if (empty($histori)): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi pengeluaran.</td></tr>
                    <?php else: foreach ($histori as $row): ?>
              <tr>
                <td><?= htmlspecialchars($row['tanggal']) ?></td>
                <td><?= htmlspecialchars($row['username']) ?></td>
                <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                <td><ul class="mb-0 ps-3">
<?php foreach ($row['detail_barang_list'] as $barang): ?>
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
            <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
