<?php
header('Content-Type: application/json');
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$nama = trim($_POST['nama_pelanggan'] ?? '');
if ($nama === '') {
    echo json_encode(['success' => false, 'message' => 'Nama pelanggan wajib diisi!']);
    exit;
}

// Cek duplikat
$stmt = $conn->prepare('SELECT id_pelanggan FROM pelanggan WHERE nama_pelanggan = ?');
$stmt->bind_param('s', $nama);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Nama pelanggan sudah ada!']);
    exit;
}
$stmt->close();

// Insert pelanggan baru
$stmt = $conn->prepare('INSERT INTO pelanggan (nama_pelanggan) VALUES (?)');
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'DB Error: ' . $conn->error]);
    exit;
}
$stmt->bind_param('s', $nama);
if ($stmt->execute()) {
    $id = $stmt->insert_id;
    echo json_encode(['success' => true, 'id_pelanggan' => $id, 'nama_pelanggan' => $nama, 'message' => 'Berhasil menambah pelanggan!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal tambah pelanggan: ' . $conn->error]);
}
$stmt->close();
$conn->close();
