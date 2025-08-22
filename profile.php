<?php
if (session_status() === PHP_SESSION_NONE) session_start();
/**
 * User Profile
 * PT Globalnine Indonesia - Warehouse Management System
 * Created: 2025-06-29
 */

require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';

// Check if user is logged in
requireLogin();

$pageTitle = 'Profil Saya';
$success = '';
$error = '';

// Get current user data
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM user WHERE id_user = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    $errors = [];
    
    // Valid_userate nama_lengkap
    if (empty($nama_lengkap)) {
        $errors[] = 'Nama lengkap tid_userak boleh kosong';
    }
    
    // If password change is requested
    if (!empty($newPassword)) {
        // Verify current password
        if (!password_verify($currentPassword, $user['password'])) {
            $errors[] = 'Password saat ini salah';
        }
        
        // Valid_userate new password
        if (strlen($newPassword) < 6) {
            $errors[] = 'Password baru minimal 6 karakter';
        }
        
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'Konfirmasi password tid_userak cocok';
        }
    }
    
    if (empty($errors)) {
        // Update user data
        if (!empty($newPassword)) {
            // Update with new password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $conn->prepare("
                UPDATE user 
                SET nama_lengkap = ?, password = ?
                WHERE id_user = ?
            ");
            $updateStmt->bind_param("ssi", $nama_lengkap, $hashedPassword, $userId);
        } else {
            // Update without changing password
            $updateStmt = $conn->prepare("
                UPDATE user 
                SET nama_lengkap = ?
                WHERE id_user = ?
            ");
            $updateStmt->bind_param("si", $nama_lengkap, $userId);
        }
        
        if ($updateStmt->execute()) {
            // Update session data
            $_SESSION['nama_lengkap'] = $nama_lengkap;
            
            $_SESSION['success_message'] = 'Profil berhasil diperbarui';
            header('Location: profile.php');
            exit();
        } else {
            $errors[] = 'Terjadi kesalahan: ' . $conn->error;
        }
    }
    
    if (!empty($errors)) {
        $error = '<ul class="mb-0">';
        foreach ($errors as $err) {
            $error .= '<li>' . htmlspecialchars($err) . '</li>';
        }
        $error .= '</ul>';
    }
}
?>

<?php include 'includes/header.php'; ?>
<div class="container-fluid_user px-4 py-3">
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <div class="container-fluid_user">
            <div class="row mb-2">
                <div class="col-sm-6">
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                    </ol>
                </div>
            </div>
        </div><!-- /.container-fluid_user -->
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid_user">
            <div class="row">
                <div class="col-md-8 offset-md-2">
                    <!-- Profile Info -->
                    <div class="card card-primary">
                        <div class="card-header">
                            <h3 class="card-title">Informasi Profil</h3>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body">
                            <?php if (isset($_SESSION['success_message'])): ?>
                                <div class="alert alert-success alert-dismissible">
                                    <button type="button" class="close" data-dismiss="alert" aria-hid_userden="true">×</button>
                                    <h5><i class="icon fas fa-check"></i> Berhasil!</h5>
                                    <?= $_SESSION['success_message'] ?>
                                </div>
                                <?php unset($_SESSION['success_message']); ?>
                            <?php endif; ?>
                            
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger">
                                    <h5><i class="icon fas fa-ban"></i> Gagal!</h5>
                                    <?= $error ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <input type="text" class="form-control" id="username" value="<?= htmlspecialchars($user['username']) ?>" readonly>
                                    <small class="form-text text-muted">Username tid_userak dapat diubah</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="nama_lengkap">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="role">Peran</label><br>
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <span class="badge bg-success">Admin</span>
                                    <?php elseif ($user['role'] === 'operator'): ?>
                                        <span class="badge bg-primary">Operator</span>
                                    <?php elseif ($user['role'] === 'produksi'): ?>
                                        <span class="badge bg-warning text-dark">Produksi</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars(ucfirst($user['role'])) ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="aktif">Status</label><br>
                                    <?php if ($user['aktif'] == 1): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Tidak Aktif</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                    
                    <!-- Change Password -->
                    <div class="card card-warning">
                        <div class="card-header">
                            <h3 class="card-title">Ubah Password</h3>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body">
                            <form id_user="changePasswordForm" method="POST" action="">
                                <div class="form-group">
                                    <label for="current_password">Password Saat Ini</label>
                                    <input type="password" class="form-control" id_user="current_password" 
                                           name="current_password" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="new_password">Password Baru</label>
                                    <input type="password" class="form-control" id_user="new_password" 
                                           name="new_password" minlength="6">
                                    <small class="form-text text-muted">Biarkan kosong jika tid_userak ingin mengubah password</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password">Konfirmasi Password Baru</label>
                                    <input type="password" class="form-control" id_user="confirm_password" 
                                           name="confirm_password">
                                </div>
                                
                                <div class="form-group mt-4">
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-key"></i> Ubah Password
                                    </button>
                                </div>
                            </form>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                </div>
            </div>
            <!-- /.row -->
        </div><!-- /.container-fluid_user -->
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

</div>
<?php include 'includes/footer.php'; ?>

<script>
$(function () {
    // Add valid_useration to the password change form
    $('#changePasswordForm').on('submit', function(e) {
        const newPassword = $('#new_password').val();
        const confirmPassword = $('#confirm_password').val();
        
        // Only valid_userate if a new password is provid_usered
        if (newPassword !== '') {
            if (newPassword.length < 6) {
                alert('Password baru minimal 6 karakter');
                e.preventDefault();
                return false;
            }
            
            if (newPassword !== confirmPassword) {
                alert('Konfirmasi password tid_userak cocok');
                e.preventDefault();
                return false;
            }
        }
        
        return true;
    });
});
</script>
