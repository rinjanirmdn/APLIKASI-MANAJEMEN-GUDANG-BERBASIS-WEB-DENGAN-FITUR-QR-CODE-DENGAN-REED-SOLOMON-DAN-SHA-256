<?php
require_once 'configuration/config_connect.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_vendor'] ?? '');
    if ($nama === '') {
        echo json_encode(['success' => false, 'message' => 'Nama vendor wajib diisi!']);
        exit;
    }
    // Cek duplikasi
    $stmt = $conn->prepare('SELECT id_vendor FROM vendor WHERE nama_vendor = ?');
    $stmt->bind_param('s', $nama);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id);
        $stmt->fetch();
        echo json_encode(['success' => true, 'id' => $id, 'nama' => $nama]);
        exit;
    }
    $stmt->close();
    // Insert baru
    $stmt = $conn->prepare('INSERT INTO vendor (nama_vendor) VALUES (?)');
    $stmt->bind_param('s', $nama);
    if ($stmt->execute()) {
        $id = $stmt->insert_id;
        echo json_encode(['success' => true, 'id' => $id, 'nama' => $nama]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menambah vendor.']);
    }
    $stmt->close();
    exit;
}
echo json_encode(['success' => false, 'message' => 'Invalid request']);
