<?php
// Debugging: tampilkan error PHP
ini_set('display_errors', 1);
error_reporting(E_ALL);
/**
 * User Management
 * PT Globalnine Indonesia - Warehouse Management System
 * Created: 2025-06-29
 */

require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
requireAdmin();

// Check if user is logged in and is admin
requireLogin();
if (!isAdmin()) {
    $_SESSION['error_message'] = 'Anda tid_userak memiliki izin untuk mengakses halaman ini';
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Manajemen Pengguna';
$error = '';
$success = '';

// Ambil data user dari database
$users = [];
$result = $conn->query("SELECT * FROM user ORDER BY id_user DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}


// Handle user deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    
    // Prevent deleting own account
    if ($userId == $_SESSION['user_id']) {
        $_SESSION['error_message'] = 'Anda tid_userak dapat menghapus akun sendiri';
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id_user FROM user WHERE id_user = ?");
if (!$stmt) { die("Prepare failed (SELECT user): " . $conn->error); }
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Delete user
            $deleteStmt = $conn->prepare("DELETE FROM user WHERE id_user = ?");
if (!$deleteStmt) { die("Prepare failed (DELETE user): " . $conn->error); }
            $deleteStmt->bind_param("i", $userId);
            
            if ($deleteStmt->execute()) {
                $_SESSION['success_message'] = 'Pengguna berhasil dihapus';
            } else {
                $_SESSION['error_message'] = 'Gagal menghapus pengguna: ' . $conn->error;
            }
            
            $deleteStmt->close();
        } else {
            $_SESSION['error_message'] = 'Pengguna tidak ditemukan';
        }
        
        $stmt->close();
    }
    
    header('Location: users.php');
    exit();
}

// Handle form submission (add/edit user)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = isset($_POST['id_user']) ? (int)$_POST['id_user'] : 0;
    $username = trim($_POST['username']);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $role = $_POST['role'];
    $aktif = isset($_POST['aktif']) ? 1 : 0;
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validate input
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username tidak boleh kosong';
    }
    
    if (empty($nama_lengkap)) {
        $errors[] = 'Nama lengkap tidak boleh kosong';
    }
    
    if (!in_array($role, ['admin', 'operator', 'produksi'])) {
        $errors[] = 'Peran tidak valid';
    }
    
    
    
    // Cek username sudah digunakan user lain
    $checkStmt = $conn->prepare("SELECT id_user FROM user WHERE username = ? AND id_user != ?");
    $checkStmt->bind_param("si", $username, $userId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $errors[] = 'Username sudah digunakan';
    }
    
    // If it's a new user or password is being changed
    if ($userId === 0 || !empty($password)) {
        if (empty($password)) {
            $errors[] = 'Password tidak boleh kosong';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Konfirmasi password tidak cocok';
        }
    }
    
    if (empty($errors)) {
        if ($userId > 0) {
            // Update existing user
            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE user SET username = ?, nama_lengkap = ?, role = ?, password = ?, aktif = ? WHERE id_user = ?");
                $stmt->bind_param("ssssii", $username, $nama_lengkap, $role, $hashedPassword, $aktif, $userId);
            } else {
                $stmt = $conn->prepare("UPDATE user SET username = ?, nama_lengkap = ?, role = ?, aktif = ? WHERE id_user = ?");
                $stmt->bind_param("ssssi", $username, $nama_lengkap, $role, $aktif, $userId);
            }
            
            $successMessage = 'Data pengguna berhasil diperbarui';
        } else {
            // Add new user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO user (username, nama_lengkap, role, password, aktif) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssi", $username, $nama_lengkap, $role, $hashedPassword, $aktif);
            $successMessage = 'Pengguna berhasil ditambahkan';
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_message'] = $successMessage;
            header('Location: users.php');
            exit();
        } else {
            $errors[] = 'Terjadi kesalahan: ' . $conn->error;
        }
    }
}

// Get user data for editing
$editUser = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $userId = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM user WHERE id_user = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editUser = $result->fetch_assoc();
    
    if (!$editUser) {
        $_SESSION['error_message'] = 'Pengguna tidak ditemukan';
        header('Location: users.php');
        exit();
    }
}

// Get all users
$user = [];
$result = $conn->query("SELECT id_user, username, nama_lengkap, email, role, created_at FROM user ORDER BY role, username");
if ($result) {
    $user = $result->fetch_all(MYSQLI_ASSOC);
}
?>

<?php include 'includes/header.php'; ?>
<div class="container-fluid px-4 py-3">
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">

                    </ol>
                </div>
            </div>
        </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-<?= $editUser ? '8' : '12' ?>">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Daftar Pengguna</h3>
                            <div class="card-tools">
                                <a href="?add=1" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah Pengguna
                                </a>
                            </div>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body">
                            <table class="table table-bordered table-striped datatable">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Username</th>
                                        <th>Nama Lengkap</th>
                                        <th>Peran</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $index => $user): ?>
                                        <tr>
                                            <td><?= $index + 1 ?></td>
                                            <td><?= htmlspecialchars($user['username']) ?></td>
                                            <td><?= htmlspecialchars($user['nama_lengkap']) ?></td>
                                            <td>
                                                <?php if ($user['role'] === 'admin'): ?>
                                                    <span class="badge bg-success">Admin</span>
                                                <?php elseif ($user['role'] === 'operator'): ?>
                                                    <span class="badge bg-primary">Operator</span>
                                                <?php elseif ($user['role'] === 'produksi'): ?>
                                                    <span class="badge bg-warning text-dark">Produksi</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary"><?= htmlspecialchars(ucfirst($user['role'])) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (isset($user['aktif']) && $user['aktif'] == 1): ?>
                                                    <span class="badge bg-success">Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Tidak Aktif</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="?edit=<?= $user['id_user'] ?>" class="btn btn-xs btn-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($user['id_user'] != $_SESSION['user_id']): ?>
                                                    <button class="btn btn-xs btn-danger" onclick="showDeleteUserModal(<?= $user['id_user'] ?>, '<?= htmlspecialchars($user['username'], ENT_QUOTES) ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                </div>
                
                <?php if ($editUser || isset($_GET['add'])): ?>
                <div class="col-md-4">
                    <div class="card card-<?= $editUser ? 'warning' : 'success' ?>">
                        <div class="card-header">
                            <h3 class="card-title">
                                <?= $editUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?>
                            </h3>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li><?= htmlspecialchars($error) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <?php if ($editUser): ?>
                                    <input type="hidden" name="id_user" value="<?= $editUser['id_user'] ?>">
                                <?php endif; ?>
                                
                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?= $editUser ? htmlspecialchars($editUser['username']) : '' ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="nama_lengkap">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                           value="<?= $editUser ? htmlspecialchars($editUser['nama_lengkap']) : '' ?>" required>
                                </div>
                                
                                <div class="form-group form-check">
                                    <input type="checkbox" class="form-check-input" id="aktif" name="aktif" value="1"
<?php
    if (isset($editUser)) {
        echo $editUser['aktif'] == 1 ? 'checked' : '';
    } else if (isset($_POST['aktif']) || !isset($_POST['username'])) {
        // checked jika submit baru (default) atau submit ulang dengan aktif dicentang
        echo 'checked';
    }
?>
>
                                    <label class="form-check-label" for="aktif">Aktif</label>
                                </div>
                                
                                <div class="form-group">
                                    <label for="role">Peran</label>
                                    <select class="form-control" id="role" name="role" required>
                                        <option value="admin" <?= ($editUser && $editUser['role'] === 'admin') ? 'selected' : '' ?>>Admin</option>
                                        <option value="operator" <?= ($editUser && $editUser['role'] === 'operator') ? 'selected' : '' ?>>Operator</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="password">
                                        <?= $editUser ? 'Password Baru (kosongkan jika tidak ingin mengubah)' : 'Password' ?>
                                    </label>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           <?= !$editUser ? 'required' : '' ?>>
                                    <small class="form-text text-muted">Minimal 6 karakter</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Konfirmasi Password</label>
                                    <input type="password" class="form-control" id="confirm_password" 
                                           name="confirm_password" <?= !$editUser ? 'required' : '' ?>>
                                </div>
                                
                                <div class="form-group mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg" id="btnSimpanUser">
                                        <i class="fas fa-save"></i> Simpan
                                    </button>
                                    <a href="/gudang/users.php" class="btn btn-default">Batal</a>
                                </div>
                            </form>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                </div>
                <?php endif; ?>
            </div>
            <!-- /.row -->
        </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

</div>
<!-- Modal Konfirmasi Hapus User -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="deleteUserModalLabel">Konfirmasi Hapus Pengguna</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p>Apakah Anda yakin ingin menghapus pengguna <strong id="deleteUsername"></strong>?</p>
        <p class="text-danger mb-0">Aksi ini tidak dapat dibatalkan.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteUserBtn">Hapus</button>
      </div>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let deleteUserId = null;
    window.showDeleteUserModal = function(id_user, username) {
        deleteUserId = id_user;
        document.getElementById('deleteUsername').textContent = username;
        const modal = new bootstrap.Modal(document.getElementById('deleteUserModal'));
        modal.show();
    };
    var btnDelete = document.getElementById('confirmDeleteUserBtn');
    if (btnDelete) {
        btnDelete.onclick = function() {
            if (deleteUserId) {
                window.location.href = '/gudang/users.php?delete=' + deleteUserId;
            }
        };
    }
});
</script>
<?php include 'includes/footer.php'; ?>
