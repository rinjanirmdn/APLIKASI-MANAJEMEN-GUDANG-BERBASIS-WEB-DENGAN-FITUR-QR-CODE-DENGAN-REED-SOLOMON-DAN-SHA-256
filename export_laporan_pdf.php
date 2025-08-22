<?php
// export_laporan_pdf.php
ob_start();
require_once __DIR__.'/libs/fpdf/fpdf.php';

// Ambil parameter filter global
$reportType = $_GET['type'] ?? 'transactions';
require_once __DIR__.'/configuration/config_connect.php';
// Ambil tanggal paling awal dan akhir dari database jika filter kosong
if (empty($_GET['tgl_dari']) || empty($_GET['tgl_sampai'])) {
    $q = $conn->query("SELECT MIN(tanggal) as min_tgl, MAX(tanggal) as max_tgl FROM (SELECT tanggal FROM pemasukan UNION ALL SELECT tanggal FROM pengeluaran) as alltrx");
    $row = $q->fetch_assoc();
    $tgl_dari = $row['min_tgl'] ?? date('Y-m-01');
    $tgl_sampai = $row['max_tgl'] ?? date('Y-m-d');
} else {
    $tgl_dari = $_GET['tgl_dari'];
    $tgl_sampai = $_GET['tgl_sampai'];
}
$id_material = isset($_GET['id_material']) ? (int)$_GET['id_material'] : 0;
$id_user = isset($_GET['id_user']) ? (int)$_GET['id_user'] : 0;
$jenis = $_GET['jenis'] ?? '';


// Ambil data user (optional, untuk footer)
if (session_status() == PHP_SESSION_NONE) session_start();
$userName = $_SESSION['fullname'] ?? '-';

// Query data sesuai tipe laporan
$data = [];
$title = '';
if ($reportType === 'transactions' || $reportType === 'gabungan') {
    $title = 'Laporan Transaksi Barang';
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
    $data = $result->fetch_all(MYSQLI_ASSOC);
} else {
    $title = 'Laporan Stok Barang';
    $query = "SELECT * FROM material ORDER BY nama_material";
    $result = $conn->query($query);
    $data = $result->fetch_all(MYSQLI_ASSOC);
}

class PDF extends FPDF {
    function Header() {
        // Logo
        $this->Image(__DIR__.'/assets/img/logo-globalnine.png',10,8,35);
        $this->SetFont('Arial','B',16);
        $this->Cell(0,10,'PT Globalnine Indonesia',0,1,'C');
        $this->SetFont('Arial','',10);
        $this->MultiCell(0,6,"SENTRA NIAGA KALIMAS Blok A-05\nJl. Inspeksi Kalimalang, Setiadarma, Tambun, Bekasi 17510\nIndonesia",0,'C');
        $this->Ln(4);
        $this->SetLineWidth(0.8);
        $pageWidth = $this->GetPageWidth();
        $tableWidth = 238; // total width tabel laporan (sum kolom)
        $x = ($pageWidth - $tableWidth) / 2;
        $this->Line($x, $this->GetY(), $x + $tableWidth, $this->GetY());
        $this->Ln(6);
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Dicetak pada: '.date('d/m/Y H:i').' | Halaman '.$this->PageNo(),0,0,'R');
    }
}

$pdf = new PDF('L','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,$title,0,1,'C');
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,8,'Periode: '.date('d/m/Y',strtotime($tgl_dari)).' - '.date('d/m/Y',strtotime($tgl_sampai)),0,1,'C');
$pdf->Cell(0,8,'Dicetak oleh: '.$userName,0,1,'C');
$pdf->Ln(2);

if ($reportType === 'transactions' || $reportType === 'gabungan') {
    // Header tabel laporan gabungan
    $pdf->SetFont('Arial','B',10);
    $pdf->SetFillColor(230,230,230);
    $tableWidth = 30+30+60+20+18+35+45; // 238mm
    $pageWidth = $pdf->GetPageWidth();
    $tableX = ($pageWidth - $tableWidth) / 2;
    $pdf->SetX($tableX);
    $pdf->Cell(30,8,'Tanggal',1,0,'C',true);
    $pdf->Cell(30,8,'Kode',1,0,'C',true);
    $pdf->Cell(60,8,'Nama Barang',1,0,'C',true);
    $pdf->Cell(20,8,'Jenis',1,0,'C',true);
    $pdf->Cell(18,8,'Jumlah',1,0,'C',true);
    $pdf->Cell(35,8,'User',1,0,'C',true);
    $pdf->Cell(45,8,'Catatan',1,1,'C',true);
    $pdf->SetFont('Arial','',10);
    foreach ($data as $row) {
        $pdf->SetX($tableX);
        $jenisLabel = $row['jenis'] === 'masuk' ? 'Masuk' : 'Keluar';
        $pdf->Cell(30,8,date('d/m/Y',strtotime($row['tanggal'])),1,0,'C');
        $pdf->Cell(30,8,$row['kode_material'],1,0,'C');
        $pdf->Cell(60,8,mb_strimwidth($row['nama_material'],0,32,'...'),1,0,'L');
        $pdf->Cell(20,8,$jenisLabel,1,0,'C');
        $pdf->Cell(18,8,number_format($row['jumlah']),1,0,'R');
        $pdf->Cell(35,8,$row['username'] ?? '-',1,0,'L');
        $pdf->Cell(45,8,mb_strimwidth($row['catatan'] ?? '-',0,30,'...'),1,1,'L');
    }
} else {
    // Header tabel stok
    $pdf->SetFont('Arial','B',10);
    $pdf->SetFillColor(230,230,230);
    $pdf->Cell(35,8,'Kode',1,0,'C',true);
    $pdf->Cell(80,8,'Nama Barang',1,0,'C',true);
    $pdf->Cell(35,8,'Spesifikasi',1,0,'C',true);
    $pdf->Cell(25,8,'Stok',1,0,'C',true);
    $pdf->Cell(35,8,'Lokasi',1,1,'C',true);
    $pdf->SetFont('Arial','',10);
    foreach ($data as $row) {
        $pdf->Cell(35,8,$row['kode_material'],1,0,'C');
        $pdf->Cell(80,8,mb_strimwidth($row['nama_material'],0,40,'...'),1,0,'L');
        $pdf->Cell(35,8,mb_strimwidth($row['spesifikasi']??'-',0,18,'...'),1,0,'L');
        $pdf->Cell(25,8,number_format($row['stok_akhir']),1,0,'R');
        $pdf->Cell(35,8,$row['location']??'-',1,1,'L');
    }
}

ob_end_clean();
$pdf->Output('I', $title.' '.date('Ymd_His').'.pdf');
