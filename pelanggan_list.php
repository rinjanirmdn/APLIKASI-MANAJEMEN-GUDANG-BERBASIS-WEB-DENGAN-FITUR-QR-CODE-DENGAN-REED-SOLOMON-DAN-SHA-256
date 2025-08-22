<?php
header('Content-Type: application/json');
require_once 'configuration/config_connect.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = "SELECT id_pelanggan, nama_pelanggan FROM pelanggan";
if ($q !== '') {
    $sql .= " WHERE nama_pelanggan LIKE ?";
    $stmt = $conn->prepare($sql);
    $like = "%$q%";
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $conn->query($sql);
}
$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = [
        'id' => $row['id_pelanggan'],
        'text' => $row['nama_pelanggan']
    ];
}
echo json_encode($data);
