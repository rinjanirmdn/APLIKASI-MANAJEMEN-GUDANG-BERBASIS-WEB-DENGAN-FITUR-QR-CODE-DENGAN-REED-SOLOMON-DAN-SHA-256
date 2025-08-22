<?php
// material_search.php - Untuk AJAX select2 barang
echo 'TEST'; exit;
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
set_error_handler(function($errno, $errstr, $errfile, $errline){
    file_put_contents(__DIR__.'/material_search_error.log', date('c')." | $errstr in $errfile:$errline\n", FILE_APPEND);
});
require_once 'configuration/config_connect.php';
header('Content-Type: application/json');
$q = isset($_GET['q']) ? $conn->real_escape_string($_GET['q']) : '';
file_put_contents(__DIR__.'/debug_material_search.log', date('c')." | id_vendor=".($_GET['id_vendor']??'NULL')." | q=".$_GET['q']."\n", FILE_APPEND);
$id_vendor = isset($_GET['id_vendor']) ? intval($_GET['id_vendor']) : 0;
if ($id_vendor <= 0) {
    echo json_encode(["results" => []]);
    exit;
}
$sql = "SELECT id_material, nama_material, spesifikasi FROM material";
if ($q !== '') {
    $sql .= " AND (nama_material LIKE '%$q%' OR spesifikasi LIKE '%$q%')";
}
$sql .= " ORDER BY nama_material ASC LIMIT 20";
$result = $conn->query($sql);
$materials = [];
while ($row = $result->fetch_assoc()) {
    $materials[] = [
        'id' => $row['id_material'],
        'nama' => $row['nama_material'],
        'spesifikasi' => $row['spesifikasi'],
        'text' => $row['nama_material'] . ($row['spesifikasi'] ? ' (' . $row['spesifikasi'] . ')' : '')
    ];
}
file_put_contents(__DIR__.'/material_search_result.log', date('c')." | id_vendor=$id_vendor | q=$q | sql=$sql | hasil=".count($materials)." | json=".json_encode($materials)."\n", FILE_APPEND);
echo json_encode(['results' => $materials]);
