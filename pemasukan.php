<?php
// pemasukan.php - Form & Riwayat Transaksi Pemasukan Barang
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';

// RBAC: hanya admin/operator yang boleh akses form manual
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'){
    $_SESSION['error_message'] = 'Akses ditolak. Hanya admin yang dapat mengakses form pemasukan.';
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Transaksi Pemasukan Barang';
$success = $error = '';

// Proses submit form pemasukan
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['id_material'], $_POST['jumlah'], $_POST['id_vendor']) &&
    is_array($_POST['id_material']) && is_array($_POST['jumlah'])
) {
    // Debug log error SQL
    $debug_sql_error = '';

    // Debug log POST
    error_log('==== DEBUG POST PEMASUKAN ====' . print_r($_POST, true));
    // Filter hanya id_material dan jumlah yang valid (>0), index sinkron
    $id_materials = [];
    $jumlahs = [];
    foreach ($_POST['id_material'] as $i => $id_mat) {
        $id_mat = intval($id_mat);
        $jml = isset($_POST['jumlah'][$i]) ? intval($_POST['jumlah'][$i]) : 0;
        if ($id_mat > 0 && $jml > 0) {
            $id_materials[] = $id_mat;
            $jumlahs[] = $jml;
        }
    }
    error_log('id_materials (filtered): ' . print_r($id_materials, true));
    error_log('jumlahs (filtered): ' . print_r($jumlahs, true));
    // Validasi jika tidak ada barang valid
    if (count($id_materials) === 0) {
        $error = 'Tidak ada barang valid yang dipilih!';
        // Tampilkan error dan hentikan proses submit tanpa goto
        // Jika menggunakan template, biarkan eksekusi lanjut ke tampilan form
        // Jika tidak, gunakan return;
        return;
    }
    $id_vendor = (int)$_POST['id_vendor'];
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d H:i:s');
    $catatan = trim($_POST['catatan'] ?? '');

    // Validasi ulang id_material terhadap database
    if (count($id_materials) > 0) {
        $placeholders = implode(',', array_fill(0, count($id_materials), '?'));
        $types = str_repeat('i', count($id_materials));
        $stmt = $conn->prepare("SELECT id_material FROM material WHERE id_material IN ($placeholders)");
        $stmt->bind_param($types, ...$id_materials);
        $stmt->execute();
        $result = $stmt->get_result();
        $valid_ids = [];
        while ($row = $result->fetch_assoc()) {
            $valid_ids[] = $row['id_material'];
        }
        $stmt->close();
        // Filter ulang array agar hanya id_material yang benar-benar ada yang diproses
        $filtered_id_materials = [];
        $filtered_jumlahs = [];
        foreach ($id_materials as $i => $id_mat) {
            if (in_array($id_mat, $valid_ids)) {
                $filtered_id_materials[] = $id_mat;
                $filtered_jumlahs[] = $jumlahs[$i];
            }
        }
        $id_materials = $filtered_id_materials;
        $jumlahs = $filtered_jumlahs;
        if (count($id_materials) === 0) {
            $error = 'Barang yang dipilih tidak valid!';
            return;
        }
    }
    // Validasi vendor
    $stmt = $conn->prepare("SELECT COUNT(*) FROM vendor WHERE id_vendor = ?");
    $stmt->bind_param('i', $id_vendor);
    $stmt->execute();
    $stmt->bind_result($vendor_exists);
    $stmt->fetch();
    $stmt->close();
    if (!$vendor_exists) {
        $error = 'Vendor yang dipilih tidak valid!';
        return;
    }
    $user_id = $_SESSION['user_id'];

    // Validasi: minimal 1 barang, tidak ada duplikat, semua jumlah > 0
    if (count($id_materials) === 0) {
        $error = 'Minimal satu barang harus dipilih.';
    } elseif (count($id_materials) !== count(array_unique($id_materials))) {
        $error = 'Terdapat barang yang dipilih lebih dari satu kali.';
    } elseif (in_array(0, $id_materials, true) || in_array(0, $jumlahs, true)) {
        $error = 'Pilih barang dan jumlah yang valid.';
    } else {
        // Cek id_material valid
        $stok_map = [];
        $ids_str = implode(',', $id_materials);
        $res_stok = $conn->query("SELECT id_material FROM material WHERE id_material IN ($ids_str)");
        while ($row = $res_stok->fetch_assoc()) {
            $stok_map[$row['id_material']] = true;
        }
        $id_invalid = [];
        foreach ($id_materials as $id_mat) {
            if (!isset($stok_map[$id_mat])) {
                $id_invalid[] = $id_mat;
            }
        }
        if ($id_invalid) {
            $error = 'Barang dengan ID berikut tidak ditemukan di database: ' . implode(', ', $id_invalid);
        } else {
            $conn->begin_transaction();
            try {
                // Insert header pemasukan
                $stmt = $conn->prepare("INSERT INTO pemasukan (tanggal, id_user, id_vendor, catatan) VALUES (?, ?, ?, ?)");
                if (!$stmt) throw new Exception('Gagal prepare pemasukan: ' . $conn->error);
                $stmt->bind_param('siis', $tanggal, $user_id, $id_vendor, $catatan);
                if (!$stmt->execute()) {
                    throw new Exception('Gagal insert header pemasukan: ' . $conn->error);
                }
                $id_pemasukan = $stmt->insert_id;

                // Insert detail pemasukan_item
                $stmt2 = $conn->prepare("INSERT INTO pemasukan_item (id_pemasukan, id_material, jumlah) VALUES (?, ?, ?)");
                if (!$stmt2) throw new Exception('Gagal prepare pemasukan_item: ' . $conn->error);
                $detail_count = 0;
                foreach ($id_materials as $i => $id_mat) {
                    $jml = $jumlahs[$i];
                    $stmt2->bind_param('iii', $id_pemasukan, $id_mat, $jml);
                    if (!$stmt2->execute()) {
                        throw new Exception('Gagal insert detail pemasukan_item: ' . $conn->error);
                    }
                    // Update stok
                    if (!$conn->query("UPDATE material SET stok_akhir = stok_akhir + $jml WHERE id_material = $id_mat")) {
                        throw new Exception('Gagal update stok material ID ' . $id_mat . ': ' . $conn->error);
                    }
                    $detail_count++;
                }
                if ($detail_count === 0) {
                    throw new Exception('Tidak ada detail barang yang berhasil diinput.');
                }
                $conn->commit();
                $success = 'Transaksi pemasukan berhasil disimpan.';
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Gagal menyimpan transaksi: ' . $e->getMessage();
                $debug_sql_error = $conn->error;
            }
        }
    }
}

// Ambil data master material untuk dropdown
$id_vendor_terpilih = isset($_GET['id_vendor']) ? (int)$_GET['id_vendor'] : 0;
$materials = [];
if ($id_vendor_terpilih) {
    $res = $conn->query("SELECT id_material, nama_material, spesifikasi FROM material WHERE id_vendor = $id_vendor_terpilih ORDER BY nama_material ASC");
    while ($row = $res->fetch_assoc()) {
        $materials[] = $row;
    }
}

// Ambil data vendor untuk dropdown
$vendors = [];
$res_v = $conn->query("SELECT id_vendor, nama_vendor FROM vendor ORDER BY id_vendor ASC");
while ($row = $res_v->fetch_assoc()) {
    $vendors[] = $row;
}

// Ambil histori pemasukan terakhir (limit 10)
$histori = [];
$sql = "SELECT p.id_pemasukan, p.tanggal, v.nama_vendor, u.username, p.catatan
        FROM pemasukan p
        JOIN vendor v ON p.id_vendor = v.id_vendor
        LEFT JOIN user u ON p.id_user = u.id_user
        WHERE EXISTS (SELECT 1 FROM pemasukan_item pi WHERE pi.id_pemasukan = p.id_pemasukan)
        ORDER BY p.tanggal DESC, p.id_pemasukan DESC LIMIT 10";
$res = $conn->query($sql);
if (!$res) {
    echo '<div class="alert alert-danger">SQL Error: ' . htmlspecialchars($conn->error) . '<br>Query: ' . htmlspecialchars($sql) . '</div>';
} else {
    while ($row = $res->fetch_assoc()) {
        // Ambil detail barang untuk transaksi ini
        $items = [];
        $q2 = $conn->query("SELECT m.nama_material, pi.jumlah FROM pemasukan_item pi JOIN material m ON pi.id_material = m.id_material WHERE pi.id_pemasukan = " . (int)$row['id_pemasukan']);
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
    <h2 class="mb-3">Transaksi Pemasukan Barang</h2>
    <?php if ($success): ?>
        <div class="alert alert-success"> <?= htmlspecialchars($success) ?> </div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger"> <?= htmlspecialchars($error) ?>
            <?php if (!empty($debug_sql_error)): ?>
                <div class="small text-danger mt-2">SQL Error: <?= htmlspecialchars($debug_sql_error) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="card mb-4 shadow-sm border-0" style="border-radius: 18px;">
      <div class="card-header bg-success text-white" style="border-radius: 18px 18px 0 0; font-weight: 500; font-size: 1.15rem; letter-spacing: 0.5px;">Form Pemasukan Barang</div>
      <div class="card-body p-4">
<?php if (count($materials) === 0): ?>
    <div class="alert alert-warning">Data barang/material belum tersedia. Silakan tambahkan data barang terlebih dahulu sebelum melakukan pemasukan.</div>
<?php endif; ?>
        <style>
        /* Select2 CSS dihapus: tidak diperlukan untuk pemasukan barang */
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
        .select2-selection__rendered { padding-right: 24px !important; }
        .select2-container .select2-dropdown,
        .select2-container .select2-results__options {
          z-index: 99999 !important;
        }
        .select2-container--open { z-index: 99999 !important; }
        .select2-container .select2-dropdown {
          background: #fff !important;
          border: 1px solid #ced4da !important;
          box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }
        .select2-container--open .select2-dropdown { background: #fff !important; }
        .select2-results__option,
        .select2-container .select2-results__options { background: #fff !important; }
        .select2-results__option {
          padding: 8px 12px !important;
          font-size: 1rem !important;
          white-space: normal !important;
          line-height: 1.4 !important;
          border-bottom: 1px solid #f0f0f0;
          list-style: none !important;
        }
        .select2-results__option:last-child { border-bottom: none; }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
          background: #007bff !important;
          color: #fff !important;
        }
        </style>
        
        <form method="POST" autocomplete="off" id="formPemasukan">
          <div class="row align-items-start g-2 mb-3">
            <div class="col-md-4">
              <label for="id_vendor" class="form-label mb-1">Vendor</label>
              <div class="row g-2 align-items-end mb-2">
                <div class="col-md-9">
                  <select class="form-control" name="id_vendor" id="id_vendor" required>
  <option value="">-- Pilih Vendor --</option>
  <?php foreach ($vendors as $v): ?>
    <option value="<?= htmlspecialchars($v['id_vendor']) ?>" <?php if (isset($_GET['id_vendor']) && $_GET['id_vendor'] == $v['id_vendor']) echo 'selected'; ?>>
      <?= htmlspecialchars($v['nama_vendor']) ?>
    </option>
  <?php endforeach; ?>
</select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                  <button type="button" class="btn btn-outline-primary w-100" id="btnAddVendor" title="Tambah Vendor" style="height:38px;"><i class="fa fa-plus"></i></button>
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
                  <select class="form-control" name="id_material[]" required <?php if (count($materials) === 0) echo 'disabled'; ?>>
  <option value="">-- Pilih Barang --</option>
  <?php foreach ($materials as $m): ?>
    <option value="<?= htmlspecialchars($m['id_material']) ?>">
      <?= htmlspecialchars($m['nama_material']) ?><?= $m['spesifikasi'] ? ' ('.htmlspecialchars($m['spesifikasi']).')' : '' ?>
    </option>
  <?php endforeach; ?>
</select>
<?php if ($id_vendor_terpilih): ?>
  
<?php endif; ?>
<?php if ($id_vendor_terpilih && count($materials) === 0): ?>
  <div class="text-danger small mt-2">
    Tidak ada barang terdata untuk vendor terpilih (ID: <?= $id_vendor_terpilih ?>). Silakan cek filter data di pemasukan.php.
  </div>
<?php endif; ?>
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
              <button type="button" class="btn btn-outline-secondary btn-sm" id="addRow" style="padding:6px 18px; border-radius:6px;" <?php if (count($materials) === 0) echo 'disabled'; ?>><i class="fa fa-plus"></i> Tambah Barang</button>
               <button type="submit" class="btn btn-success" id="btnSimpan" name="simpan" style="min-width:130px;" <?php if (count($materials) === 0) echo 'disabled'; ?>><i class="fas fa-save me-1"></i> Simpan Transaksi</button>
               <?php if (count($materials) === 0): ?>
                 <div class="text-danger small mt-2">Pilih vendor terlebih dahulu untuk menampilkan daftar barang!</div>
               <?php endif; ?>
            </div>
          </div>
        </form>
      </div>
    </div>
    <!-- Modal Tambah Vendor -->
    <div class="modal fade" id="modalVendor" tabindex="-1" role="dialog" aria-labelledby="modalVendorLabel" aria-hidden="true">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalVendorLabel">Tambah Vendor</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          </div>
          <div class="modal-body">
            <form id="formVendor">
              <div class="mb-3">
                <label for="nama_vendor" class="form-label">Nama Vendor</label>
                <input type="text" class="form-control" id="nama_vendor" name="nama_vendor" required>
              </div>
              <div id="vendorMsg" class="text-danger small mb-2"></div>
              <div class="modal-footer px-0">
                <button type="button" class="btn btn-secondary" id="btnCancelVendor" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div class="card mt-4">
      <div class="card-header bg-secondary text-white">Histori Pemasukan Terakhir</div>
      <div class="card-body p-0">
        <table class="table table-striped mb-0">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>User</th>
              <th>Vendor</th>
              <th>Detail Barang</th>
              <th>Catatan</th>
<th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($histori)): ?>
              <tr><td colspan="5" class="text-center text-muted">Belum ada transaksi pemasukan.</td></tr>
            <?php else: foreach ($histori as $row): ?>
              <tr>
                <td><?= htmlspecialchars($row['tanggal']) ?></td>
                <td><?= htmlspecialchars($row['username']) ?></td>
                <td><?= htmlspecialchars($row['nama_vendor']) ?></td>
                <td><ul class="mb-0 ps-3">
<?php foreach ($row['detail_barang_list'] as $barang): ?>
  <li><?= htmlspecialchars($barang) ?></li>
<?php endforeach; ?>
</ul></td>
                <td><?= htmlspecialchars($row['catatan']) ?></td>
                <td>
                  <a href="print_pemasukan.php?id_pemasukan=<?= $row['id_pemasukan'] ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Print Transaksi">
                    <i class="fa fa-print"></i> Print
                  </a>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>

          </tbody>
        </table>
      </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>