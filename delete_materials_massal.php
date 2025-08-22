<?php
// delete_materials_massal.php
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $_SESSION['user_role'] !== 'admin') {
    header('Location: materials.php');
    exit();
}

$ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('intval', $_POST['ids']) : [];
if (empty($ids)) {
    $_SESSION['delete_error'] = 'Tidak ada data yang dipilih.';
    header('Location: materials.php');
    exit();
}

$success = 0;
$failed = 0;
foreach ($ids as $id) {
    // Hapus pemasukan_item
    $stmt = $conn->prepare("DELETE FROM pemasukan_item WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
    // Hapus pengeluaran_item
    $stmt = $conn->prepare("DELETE FROM pengeluaran_item WHERE id_material = ?");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
    // Ambil path file QR sebelum hapus material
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
    // Hapus material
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
            $success++;
        } else {
            $failed++;
        }
        $stmt->close();
    } else {
        $failed++;
    }
}

if ($success > 0) {
    $_SESSION['success_message'] = "Berhasil menghapus $success material.";
}
if ($failed > 0) {
    $_SESSION['delete_error'] = "Gagal menghapus $failed material.";
}
header('Location: materials.php');
exit();
