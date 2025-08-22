<?php
// export_laporan_excel.php
// Tidak ada output sebelum header!
require __DIR__.'/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Ambil parameter filter global
$reportType = $_GET['type'] ?? 'transactions';
$tgl_dari = $_GET['tgl_dari'] ?? date('Y-m-01');
$tgl_sampai = $_GET['tgl_sampai'] ?? date('Y-m-d');
$id_material = isset($_GET['id_material']) ? (int)$_GET['id_material'] : 0;
$id_user = isset($_GET['id_user']) ? (int)$_GET['id_user'] : 0;
$jenis = $_GET['jenis'] ?? '';

require_once __DIR__.'/configuration/config_connect.php';
if (session_status() == PHP_SESSION_NONE) session_start();
$userName = $_SESSION['fullname'] ?? '-';

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Logo perusahaan
$logoPath = __DIR__.'/assets/img/logo-globalnine.png';
if (file_exists($logoPath)) {
    $drawing = new Drawing();
    $drawing->setName('Logo');
    $drawing->setDescription('Logo');
    $drawing->setPath($logoPath);
    $drawing->setHeight(60);
    $drawing->setCoordinates('A1');
    $drawing->setWorksheet($sheet);
}

$row = 1;
$sheet->setCellValue('C'.$row, 'PT Globalnine Indonesia');
$sheet->getStyle('C'.$row)->getFont()->setBold(true)->setSize(18);
$row++;
$sheet->setCellValue('C'.$row, 'Laporan '.($reportType==='transactions'?'Transaksi':'Stok').' Barang');
$sheet->getStyle('C'.$row)->getFont()->setBold(true)->setSize(14);
$row++;
$sheet->setCellValue('C'.$row, 'Periode: '.date('d/m/Y',strtotime($tgl_dari)).' - '.date('d/m/Y',strtotime($tgl_sampai)));
$row++;
$sheet->setCellValue('C'.$row, 'Dicetak oleh: '.$userName);
$row += 2;

if ($reportType === 'transactions' || $reportType === 'gabungan') {
    $header = ['Tanggal','Kode','Nama Barang','Jenis','Jumlah','User','Catatan'];
    $sheet->fromArray($header, NULL, 'A'.$row);
    $sheet->getStyle('A'.$row.':G'.$row)->getFont()->setBold(true);
    $sheet->getStyle('A'.$row.':G'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $row++;
    // Query gabungan pemasukan & pengeluaran
    $where = [];
    $params = [];
    $types = '';
    if ($tgl_dari) {
        $where[] = 'tanggal >= ?';
        $params[] = $tgl_dari;
        $types .= 's';
    }
    if ($tgl_sampai) {
        $where[] = 'tanggal <= ?';
        $params[] = $tgl_sampai;
        $types .= 's';
    }
    if ($id_material) {
        $where[] = 'id_material = ?';
        $params[] = $id_material;
        $types .= 'i';
    }
    if ($id_user) {
        $where[] = 'id_user = ?';
        $params[] = $id_user;
        $types .= 'i';
    }
    if ($jenis === 'masuk') {
        $where[] = "jenis = 'masuk'";
    } elseif ($jenis === 'keluar') {
        $where[] = "jenis = 'keluar'";
    }
    $sql = "SELECT p.tanggal, m.kode_material, m.nama_material, pi.jumlah, u.username, p.catatan, 'masuk' as jenis, pi.id_material, p.id_user
            FROM pemasukan p
            JOIN pemasukan_item pi ON p.id_pemasukan = pi.id_pemasukan
            JOIN material m ON pi.id_material = m.id_material
            LEFT JOIN user u ON p.id_user = u.id_user
            UNION ALL
            SELECT pg.tanggal, m.kode_material, m.nama_material, pi.jumlah, u.username, pg.catatan, 'keluar' as jenis, pi.id_material, pg.id_user
            FROM pengeluaran pg
            JOIN pengeluaran_item pi ON pg.id_pengeluaran = pi.id_pengeluaran
            JOIN material m ON pi.id_material = m.id_material
            LEFT JOIN user u ON pg.id_user = u.id_user";
    if ($where) {
        $sql = "SELECT * FROM (".$sql.") as laporan WHERE ".implode(' AND ', $where)." ORDER BY tanggal DESC";
    } else {
        $sql = "SELECT * FROM (".$sql.") as laporan ORDER BY tanggal DESC";
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die('SQL prepare error: ' . $conn->error . '<br>Query: ' . htmlspecialchars($sql));
    }
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $currentRow = $row;
    while ($rowData = $result->fetch_assoc()) {
        $jenisLabel = $rowData['jenis'] === 'masuk' ? 'Masuk' : 'Keluar';
        $sheet->setCellValue('A'.$currentRow, date('d/m/Y',strtotime($rowData['tanggal'])));
        $sheet->setCellValue('B'.$currentRow, $rowData['kode_material']);
        $sheet->setCellValue('C'.$currentRow, $rowData['nama_material']);
        $sheet->setCellValue('D'.$currentRow, $jenisLabel);
        $sheet->setCellValue('E'.$currentRow, $rowData['jumlah']);
        $sheet->setCellValue('F'.$currentRow, $rowData['username'] ?? '-');
        $sheet->setCellValue('G'.$currentRow, $rowData['catatan'] ?? '-');
        $currentRow++;
    }
    foreach(['A','B','C','D','E','F','G'] as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    // Border
    $sheet->getStyle('A'.($row-1).':G'.($currentRow-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
} else {
    $header = ['Kode','Nama Barang','Spesifikasi','Stok','Lokasi'];
    $sheet->fromArray($header, NULL, 'A'.$row);
    $sheet->getStyle('A'.$row.':E'.$row)->getFont()->setBold(true);
    $sheet->getStyle('A'.$row.':E'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $row++;
    $query = "SELECT * FROM material ORDER BY nama_material";
    $result = $conn->query($query);
    $currentRow = $row;
    while ($rowData = $result->fetch_assoc()) {
        $sheet->setCellValue('A'.$currentRow, $rowData['kode_material']);
        $sheet->setCellValue('B'.$currentRow, $rowData['nama_material']);
        $sheet->setCellValue('C'.$currentRow, $rowData['spesifikasi']??'-');
        $sheet->setCellValue('D'.$currentRow, $rowData['stok_akhir']);
        $sheet->setCellValue('E'.$currentRow, $rowData['location']??'-');
        $currentRow++;
    }
    foreach(['A','B','C','D','E'] as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    $sheet->getStyle('A'.($row-1).':E'.($currentRow-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
}

// Output
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Laporan_'.($reportType==='transactions'?'Transaksi':'Stok').'_'.date('Ymd_His').'.xlsx"');
header('Cache-Control: max-age=0');
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
