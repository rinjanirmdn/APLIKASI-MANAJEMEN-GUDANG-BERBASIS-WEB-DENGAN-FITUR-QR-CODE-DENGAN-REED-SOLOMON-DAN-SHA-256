<?php
require_once 'configuration/config_connect.php';
require_once 'configuration/session.php';
require_once 'libs/phpqrcode/qrlib.php';
require_once 'libs/fpdf/fpdf.php';
requireAdmin();

// Handle POSTed IDs
$ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('intval', $_POST['ids']) : [];
if (empty($ids)) {
    echo '<div style="text-align:center; margin-top:40px;">Tidak ada barang yang dipilih untuk dicetak QR Code.<br><a href="materials.php">Kembali</a></div>';
    exit();
}

// Fetch selected materials
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));
$stmt = $conn->prepare("SELECT id_material, kode_material, nama_material, location, qr_hash FROM material WHERE id_material IN ($placeholders)");
if (!$stmt) {
    die('Query error: ' . $conn->error);
}
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$result = $stmt->get_result();
$materials = $result->fetch_all(MYSQLI_ASSOC);

$pdf = new FPDF('P', 'mm', array(90,100)); // Ukuran label custom
$pdf->SetAutoPageBreak(false, 0);
foreach ($materials as $mat) {
    // QR code data
    $qrData = json_encode([
        'id'   => $mat['id_material'],
        'code' => $mat['kode_material'],
        'name' => $mat['nama_material'],
        'hash' => $mat['qr_hash']
    ]);
    $tmpFile = sys_get_temp_dir() . '/qr_' . uniqid() . '.png';
    QRcode::png($qrData, $tmpFile, 'H', 10, 2);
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
    $pdf->Cell(82, 7, $mat['kode_material'], 0, 2, 'C');
    $pdf->SetFont('Arial','B',11);
    $pdf->Cell(82, 7, $mat['nama_material'], 0, 2, 'C');
    $pdf->SetFont('Arial','',10);
    $pdf->Cell(82, 6, 'Lokasi: '. (!empty($mat['location']) ? $mat['location'] : '-'), 0, 2, 'C');
    $pdf->SetXY(4, 92);
    @unlink($tmpFile);
}


header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="qr_massal.pdf"');
$pdf->Output('I', 'qr_massal.pdf');
exit;
