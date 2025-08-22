<?php
// vendor_add.php - Proses tambah vendor via AJAX/modal
require_once 'configuration/config_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nama_vendor'])) {
    $nama_vendor = trim($_POST['nama_vendor']);
    if ($nama_vendor === '') {
        echo json_encode(['success' => false, 'message' => 'Nama vendor tidak boleh kosong.']);
        exit;
    }
    $stmt = $conn->prepare('INSERT INTO vendor (nama_vendor) VALUES (?)');
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'DB Error: ' . $conn->error]);
        exit;
    }
    $stmt->bind_param('s', $nama_vendor);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'id_vendor' => $stmt->insert_id, 'nama_vendor' => $nama_vendor]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambah vendor.']);
    }
    exit;
}
echo json_encode(['success' => false, 'message' => 'Request tidak valid.']);
