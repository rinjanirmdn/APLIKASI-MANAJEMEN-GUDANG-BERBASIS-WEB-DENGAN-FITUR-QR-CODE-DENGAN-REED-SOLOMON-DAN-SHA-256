<?php
// print_qr.php
require_once 'configuration/config_connect.php';
require_once 'libs/phpqrcode/qrlib.php';
require_once 'libs/fpdf/fpdf.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die('ID barang tidak valid.');
}

$stmt = $conn->prepare("SELECT * FROM material WHERE id_material = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$material = $stmt->get_result()->fetch_assoc();
if (!$material) {
    die('Data barang tidak ditemukan.');
}

// QR code data
$qrData = json_encode([
    'id'   => $material['id_material'],
    'code' => $material['kode_material'],
    'name' => $material['nama_material'],
    'hash' => $material['qr_hash'],
]);

// Temp QR code image
$slugName = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $material['nama_material']));
$tmpFile = sys_get_temp_dir() . '/qr_' . $material['id_material'] . '_' . $slugName . '_' . time() . '.png';
QRcode::png($qrData, $tmpFile, 'H', 8, 2);
// Simpan file QR permanen dan update path ke database
$qrDir = __DIR__.'/dist/qr/';
if (!file_exists($qrDir)) mkdir($qrDir, 0777, true);
$qrFilename = 'material_' . $material['id_material'] . '_' . time() . '.png';
$qrPath = '/gudang/dist/qr/' . $qrFilename;
copy($tmpFile, $qrDir . $qrFilename);
$updateQr = $conn->prepare("UPDATE material SET qr_code_path = ? WHERE id_material = ?");
$updateQr->bind_param("si", $qrPath, $material['id_material']);
$updateQr->execute();
$updateQr->close();

// Layout label sama persis dengan massal
require_once 'libs/fpdf/fpdf.php';
$pdf = new FPDF('P', 'mm', array(90,100));
$pdf->SetAutoPageBreak(false, 0);
$pdf->AddPage();
// Border kotak
$pdf->SetLineWidth(1);
$pdf->Rect(4, 4, 82, 92, 'D');
// Logo (tengah atas)
$logoPath = 'assets/img/logo-globalnine.png';
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, 31, 8, 28, 10, 'PNG'); // lebih kecil, lebih atas
}
// Judul
$pdf->SetFont('Arial','B',15);
$pdf->SetTextColor(220, 38, 38); // Merah
$pdf->SetXY(4, 20);
$pdf->Cell(82, 9, 'LABEL MATERIAL', 0, 2, 'C');
$pdf->SetTextColor(0,0,0);
// QR Code (tengah)
$pdf->Image($tmpFile, 27, 32, 36, 36, 'PNG'); // lebih naik
// Data Barang rata tengah
$pdf->SetXY(4, 70);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(82, 7, $material['kode_material'], 0, 2, 'C');
$pdf->SetFont('Arial','B',11);
$pdf->Cell(82, 7, $material['nama_material'], 0, 2, 'C');
$pdf->SetFont('Arial','',10);
$pdf->Cell(82, 6, 'Lokasi: '. (!empty($material['location']) ? $material['location'] : '-'), 0, 2, 'C');
$pdf->SetXY(4, 92);

@unlink($tmpFile);
$filename = 'qr_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $material['nama_material']) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
$pdf->Output('I', $filename);
exit;