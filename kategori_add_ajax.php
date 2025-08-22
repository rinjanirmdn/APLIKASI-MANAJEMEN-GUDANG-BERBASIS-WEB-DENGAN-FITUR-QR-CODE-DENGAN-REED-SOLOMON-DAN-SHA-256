<?php
// kategori_add_ajax.php
require_once 'configuration/config_connect.php';
header('Content-Type: application/json');
$response = ['success' => false, 'message' => '', 'id' => null, 'nama' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    if ($nama_kategori === '') {
        $response['message'] = 'Nama kategori tidak boleh kosong.';
    } else {
        // Cek duplikat
        $stmt = $conn->prepare('SELECT COUNT(*) FROM kategori_material WHERE nama_kategori = ?');
        $stmt->bind_param('s', $nama_kategori);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        if ($count > 0) {
            $response['message'] = 'Kategori sudah ada.';
        } else {
            $stmt = $conn->prepare('INSERT INTO kategori_material (nama_kategori) VALUES (?)');
            $stmt->bind_param('s', $nama_kategori);
            if ($stmt->execute()) {
                $response['success'] = true;
                $response['id'] = $stmt->insert_id;
                $response['nama'] = $nama_kategori;
            } else {
                $response['message'] = 'Gagal menambah kategori.';
            }
            $stmt->close();
        }
    }
} else {
    $response['message'] = 'Metode tidak valid.';
}
echo json_encode($response);
