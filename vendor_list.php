<?php
// vendor_list.php - Ambil daftar vendor untuk select2/ajax
require_once 'configuration/config_connect.php';
header('Content-Type: application/json');
$vendors = [];
$res = $conn->query('SELECT DISTINCT v.id_vendor, v.nama_vendor FROM vendor v JOIN material m ON CAST(v.id_vendor AS CHAR) = CAST(m.id_vendor AS CHAR) ORDER BY v.nama_vendor ASC');
while ($row = $res->fetch_assoc()) {
    $vendors[] = [
        'id' => $row['id_vendor'],
        'text' => $row['nama_vendor']
    ];
}
echo json_encode($vendors);
