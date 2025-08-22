<?php
// material_search_debug.php - Untuk AJAX select2 barang
require_once 'configuration/config_connect.php';
header('Content-Type: application/json');
$materials = [];
$res = $conn->query('SELECT id_material, nama_material, spesifikasi FROM material ORDER BY nama_material ASC');
while ($row = $res->fetch_assoc()) {
    $materials[] = [
        'id' => $row['id_material'],
        'nama' => $row['nama_material'],
        'spesifikasi' => $row['spesifikasi'],
        'text' => $row['nama_material'] . ($row['spesifikasi'] ? ' (' . $row['spesifikasi'] . ')' : '')
    ];
}
echo json_encode(['results' => $materials]);
