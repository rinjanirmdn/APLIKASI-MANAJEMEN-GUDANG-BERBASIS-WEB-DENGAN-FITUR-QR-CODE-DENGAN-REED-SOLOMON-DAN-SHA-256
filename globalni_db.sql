-- phpMyAdmin SQL Dump
-- version 4.6.5.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 14 Jul 2025 pada 10.54
-- Versi Server: 10.1.21-MariaDB
-- PHP Version: 7.1.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_gudang`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_material`
--

CREATE TABLE `kategori_material` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `kategori_material`
--

INSERT INTO `kategori_material` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Distribusi Daya'),
(2, 'Panel Box'),
(3, 'Proteksi'),
(4, 'Pengukuran'),
(5, ''),
(6, 'Backup Power'),
(7, 'Grounding System'),
(8, 'Surge Protection'),
(9, 'Kontrol Otomatis'),
(10, 'Monitoring & Alarm'),
(11, 'Aksesoris Panel'),
(12, 'Instalasi Kabel'),
(13, 'fasterner');

-- --------------------------------------------------------

--
-- Struktur dari tabel `material`
--

CREATE TABLE `material` (
  `id_material` int(11) NOT NULL,
  `kode_material` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_material` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stok_awal` int(11) NOT NULL DEFAULT '0',
  `stok_akhir` int(11) NOT NULL DEFAULT '0',
  `lokasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `spesifikasi` text COLLATE utf8mb4_unicode_ci,
  `qr_hash` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qr_code_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_vendor` int(11) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `material`
--

INSERT INTO `material` (`id_material`, `kode_material`, `nama_material`, `id_kategori`, `location`, `satuan`, `stok_awal`, `stok_akhir`, `lokasi`, `spesifikasi`, `qr_hash`, `qr_code_path`, `id_vendor`) VALUES
(1, 'MTL-001', 'LBS 400A', 1, 'RAK 001-A', 'pcs', 150, 150, NULL, 'LBS 3P 400 A S6-04003PDO + Handel DS-S11', '0433f0ec185fa7315b870b273735e5c1fa1da9f64fbd34d5130609a35859c5d4', '/gudang/dist/qr/material_MTL-002_1751990480.png', 1),
(2, 'MTL-002', 'Box Panel', 2, 'RAK 002-A', 'pcs', 50, 254, NULL, 'Box Panel 1200x700x400', '3ef0865441731421b61bb6b7a7f6e0c9a3d7ea0965ba8096a40e86e67206af10', '/gudang/dist/qr/material_MTL-003_1751990480.png', 1),
(3, 'MTL-003', 'Fuse Rail', 3, 'RAK 003-A', 'pcs', 300, 300, NULL, 'BTVA-P NH 1 250 AMP + M12 Bolt + Connection Cover [415.21.10.02.02]', '315e0a18f67e3d7237bdb68c5a6fff974d3958d726f6f62144a29ce76a952b69', '/gudang/dist/qr/material_MTL-004_1751990480.png', 1),
(4, 'MTL-004', 'Current Transformer', 4, 'RAK 004-A', 'pcs', 450, 450, NULL, 'CT 300/5A 5VA Class 0.5 PM 40', 'df9e0e6e5d3c65b98f284c5eaf2dac18493850565589af927c8013633aa6e13a', '/gudang/dist/qr/material_MTL-005_1751990481.png', 1),
(5, 'MTL-005', 'Ampere Meter', 4, 'RAK 005-A', 'pcs', 450, 471, NULL, 'Maximum Demand Meter_Via CT 300/5A', '4db9b1c88c18c671547afa94f38c322b07e88d18b4d89107cd833ed11f2bb3f2', '/gudang/dist/qr/material_MTL-006_1751990481.png', 1),
(6, 'MTL-006', 'Fuse Link', 3, 'RAK 006-A', 'pcs', 900, 900, NULL, 'NH Fuse_NH1_125A Cover Aluminum Silver Blade', 'b9ab3f211769ad553b347c0bde0a6f877c81502820e981eb13b312577fbbd07e', '/gudang/dist/qr/material_MTL-007_1751990481.png', 1),
(7, 'MTL-007', 'Fuse Puller', 3, 'RAK 007-A', 'pcs', 150, 150, NULL, 'NH Fuse Puller', '74404ae27e579688609c631273ded410f5daaa03da3859e01b449f392c27ed4c', '/gudang/dist/qr/material_MTL-008_1751990481.png', 1),
(8, 'MTL-008', 'Fuse Link', 3, 'RAK 008-A', 'pcs', 450, 450, NULL, 'Miniature Fuse Link_2A', 'a68be025530b68615783c450ced6c05525d552d624399995667da57d5bdecf6a', '/gudang/dist/qr/material_MTL-009_1751990481.png', 1),
(9, 'MTL-009', 'Fuse Link', 3, 'RAK 009-A', 'pcs', 150, 150, NULL, 'Miniature Fuse Link_10A', '4ea97b1eda5b28592d36b6d7c5745318b5171c6960e6196e63e6758d433895e0', '/gudang/dist/qr/material_MTL-010_1751990481.png', 1),
(10, 'MTL-010', 'Fuse Holder', 3, 'RAK 010-A', 'pcs', 600, 600, NULL, 'Holder For : Miniature Fuse Link_2 & 10A', '02ed438ae591806c410b8cf2ff6d40e019136c6459d05f21faaf3e8add883302', '/gudang/dist/qr/material_MTL-011_1751990482.png', 1),
(11, 'MTL-011', 'Pilot Lamp', 5, 'RAK 011-A', 'pcs', 450, 450, NULL, 'Pilot Lamp Outdoor AD 22-BVM Merah', '450a0631dfa2398dc2d8ee8f59bda1a51045101f7cd0abc3ee9b0056b0719ab6', '/gudang/dist/qr/material_MTL-012_1751990482.png', 1),
(12, 'MTL-012', 'Isolator Bar', 5, 'RAK 012-A', 'pcs', 2100, 2100, NULL, 'Isolator Busbar 40x40mm_Warna Coklat', '68159dd6e9247e82db20279a0644190ce647a62d6f7f4ff3ed3edd3982794aef', '/gudang/dist/qr/material_MTL-013_1751990482.png', 1),
(13, 'MTL-013', 'Terminal Block', 5, 'RAK 013-A', 'pcs', 1650, 1650, NULL, 'Terminal Blok SLR_20A', '5a95905dbc5b2658daeecb93d3b56425f10dc1517bccc29814424661fd1968ca', '/gudang/dist/qr/material_MTL-014_1751990482.png', 1),
(14, 'MTL-014', 'End Plate Terminal Block', 5, 'RAK 014-A', 'pcs', 150, 150, NULL, 'End Plate For : SLR-20', '9436655e5f18a6260b4a30fbdf17d8443005d91aea8fed5ce822b4489cfad500', '/gudang/dist/qr/material_MTL-015_1751990482.png', 1),
(15, 'MTL-015', 'Stopper Terminal Block', 5, 'RAK 015-A', 'pcs', 300, 300, NULL, 'Stopper SLT-1 For : Terminal Blok', '88d929dfefaad54eefca59b4b72c8b491fc7588df1a8101afae38016fdb383dd', '/gudang/dist/qr/material_MTL-016_1751990482.png', 1),
(16, 'MTL-016', 'Busbar', 5, 'RAK 016-A', 'pcs', 18, 18, NULL, '5x20x4000', 'addc98632a75f8ff11ed65ba8d4c4c7a51bffbb7c91a76b9ed77aaf324bb0b02', '/gudang/dist/qr/material_MTL-017_1751990483.png', 1),
(17, 'MTL-017', 'Busbar', 5, 'RAK 017-A', 'pcs', 50, 17, NULL, '4x30x4000', '32f94a5a01cff878fcfb9b98035f1e3a229b3061595771ab906c1eaf96a9b1f0', '/gudang/dist/qr/material_MTL-018_1751990483.png', 1),
(18, 'MTL-018', 'Labeling', 5, 'RAK 018-A', 'pcs', 50, 50, NULL, '2022-G9-EPC000', '4b379c3ad32ee89077ea13775617cc50a96e56d307205d3f5880826196c4113e', '/gudang/dist/qr/material_MTL-019_1751990483.png', 1),
(19, 'MTL-019', 'Heatshrink Tube', 5, 'RAK 019-A', 'pcs', 10, 10, NULL, 'CSS 25mm Biru, Merah, Kuning, Hitam', '3f5902153585d778481bbc9b95a05176d52c48344cf8408ab0f80cb1e790b685', '/gudang/dist/qr/material_MTL-020_1751990483.png', 1),
(20, 'MTL-020', 'Packing', 5, 'RAK 020-A', 'pcs', 50, 50, NULL, 'Pallet', '70add44fb3654be2e0a382b1f38aa29c137757694063ba7eb1737a9c7279be43', '/gudang/dist/qr/material_MTL-021_1751990483.png', 1),
(21, 'MTL-021', 'MCCB 3P 250A', 3, 'RAK 021-A', 'pcs', 20, 20, NULL, 'Molded Case Circuit Breaker, 3-Phase, 250A, 36kA', '0d11bf2b5f10252dfdb74c3c23da0b2c4a3a304eb34d877bbc8649da29997190', '/gudang/dist/qr/material_MTL-022_1751990483.png', 1),
(22, 'MTL-022', 'Box Panel 1000Ã—600Ã—400', 2, 'RAK 022-A', 'pcs', 15, 16, NULL, 'Enclosure Steel Box IP54, dimensi 1000Ã—600Ã—400 mm', '0390040114e102b05f5f83afb2a2bc7494626c617dc0c0651fc35620a4422ee6', '/gudang/dist/qr/material_MTL-023_1751990483.png', 1),
(23, 'MTL-023', 'CT 200/5A', 4, 'RAK 023-A', 'pcs', 30, 30, NULL, 'Current Transformer ratio 200/5A, 5VA, Class 1.0', 'f74791ec9256b8c6da09e08721a889a7b04b9d3b3dd991467524c38dcbd779e6', '/gudang/dist/qr/material_MTL-024_1751990484.png', 1),
(24, 'MTL-024', 'VRLA Battery 12V 100Ah', 6, 'RAK 024-A', 'unit', 12, 12, NULL, 'Valve Regulated Lead Acid (VRLA), Sacred Sun SP12-100', 'a413a87a50d5d35858b0a50061776ac296dcb7f5ead07789f013fd995511ed18', '/gudang/dist/qr/material_MTL-025_1751990484.png', 1),
(25, 'MTL-025', 'Ground Rod 5/8â€³Ã—1500mm', 7, 'RAK 025-A', 'batang', 40, 40, NULL, 'Copper-bonded Ground Rod, diameter 5/8â€³, panjang 1.5 meter', 'efa88e4e6ba03e4e5f4ee5a3d0fd57d83129d5c2b759dce8423ff3eeb97a1ca2', '/gudang/dist/qr/material_MTL-026_1751990484.png', 1),
(26, 'MTL-026', 'Surge Arrester 3P 40kA', 8, 'RAK 026-A', 'pcs', 25, 25, NULL, 'Surge Protective Device 3-Phase, 40kA, Class II', '81f7b76f779504b22c4e8883b3b988d9381626248fdce1aa0606cc779441a154', '/gudang/dist/qr/material_MTL-027_1751990484.png', 1),
(27, 'MTL-027', 'Contactor 4P 100A', 9, 'RAK 027-A', 'pcs', 18, 18, NULL, '4-Pole Power Contactor, 100A, Coil 220VAC', '33b3afcacc3260b7cc0b6297b3213dae32afaca0574a7ba717a62f470387d1c7', '/gudang/dist/qr/material_MTL-028_1751990484.png', 1),
(28, 'MTL-028', 'MCB 1P 20A', 3, 'RAK 028-A', 'pcs', 100, 100, NULL, 'Miniature Circuit Breaker, 1-Phase, 20A, 6kA', '79263118cb7f3a83a4a72d809078db8b78daba1368f27a882bb2555d35ba5c68', '/gudang/dist/qr/material_MTL-029_1751990485.png', 1),
(29, 'MTL-029', 'Voltmeter Analog', 10, 'RAK 029-A', 'pcs', 35, 35, NULL, 'Panel Voltmeter 0â€“500V AC, analog dial type', '19dd01221b7d3fbeb84e91c54cfa5e56c6e9b85d033d7e47f0a3caa93a09a11d', '/gudang/dist/qr/material_MTL-030_1751990485.png', 1),
(30, 'MTL-030', 'Indicator Light R/G/B', 11, 'RAK 030-A', 'pcs', 150, 150, NULL, 'Pilot lamp indicator, Red/Green/Blue, 220VAC', '9ea184daef66c735148672244a6791bd379e056b5ec43affab20dcef0e20c2d0', '/gudang/dist/qr/material_MTL-031_1751990485.png', 1),
(31, 'MTL-031', 'Push Button NO/NC', 11, 'RAK 031-A', 'pcs', 100, 100, NULL, 'Push button switch, NO/NC contact, 22mm, 220V', '727cd48be6d937d335b46c988534d42710502311981e3c1b6fa7948fcef04ce0', '/gudang/dist/qr/material_MTL-032_1751990485.png', 1),
(32, 'MTL-032', 'Terminal Block 2.5mm', 11, 'RAK 032-A', 'pcs', 200, 200, NULL, 'DIN rail terminal block, 2.5 mmÂ², gray', '86f1e8b4966f633660c7321eb7b6094a14081ad9ea5564263e836b67181e5209', '/gudang/dist/qr/material_MTL-033_1751990485.png', 1),
(33, 'MTL-033', 'Cable Lug 70mm', 11, 'RAK 033-A', 'pcs', 300, 302, NULL, 'Cable Lug Copper, 70mmÂ², for M10 bolt', '4a2e2e67f261a9845dcf401bb64766aa37b89f7ccef89390b344c84b9307fc14', '/gudang/dist/qr/material_MTL-034_1751990485.png', 1),
(34, 'MTL-034', 'ACB 3P 1000A', 3, 'RAK 034-A', 'pcs', 5, 18, NULL, 'Air Circuit Breaker, 3-Phase, 1000A, draw-out, 65kA', '442ea23ef761154f81434eb8b366e9df4292e75a1f322ffbcc6a07e00f549d7d', '/gudang/dist/qr/material_MTL-035_1751990486.png', 1),
(35, 'MTL-035', 'UPS Eaton 10kVA', 6, 'RAK 035-A', 'unit', 3, 3, NULL, 'Online UPS Eaton 10kVA, double-conversion', '97807a1a0032743187a72bcc00f9a7f035309dcb42b8af4bea258cec30c29a2f', '/gudang/dist/qr/material_MTL-036_1751990486.png', 1),
(36, 'MTL-036', 'Battery Lithium 48V 50Ah', 6, 'RAK 036-A', 'unit', 5, 51, NULL, 'LiFePO4 Battery 48V 50Ah, rackmount type', '59dffa682f176161e13680cae1a466094c39517f9354119a39492a41c67271aa', '/gudang/dist/qr/material_MTL-037_1751990486.png', 1),
(37, 'MTL-037', 'Battery NiCd 1.2V 150Ah', 6, 'RAK 037-A', 'cell', 100, 100, NULL, 'Nickel-Cadmium Cell, 1.2V, 150Ah, pocket plate', 'b26e6acef2bd9f041911cc30186418a39285cb4484196fa950173a7e87ecae4c', '/gudang/dist/qr/material_MTL-038_1751990486.png', 1),
(38, 'MTL-038', 'LBS 630A', 1, 'RAK 038-A', 'pcs', 8, 8, NULL, 'Load Break Switch 3-Phase 630A with handle', '0b5a9f1b1355bef6d5304776b2eb5fc1d3a11ae9a0d149c5b033cca9d221f8fd', '/gudang/dist/qr/material_MTL-039_1751990486.png', 1),
(39, 'MTL-039', 'Selector Switch 3-Posisi', 9, 'RAK 039-A', 'pcs', 60, 60, NULL, '3-position selector switch, 22mm', 'e50f617bc41926625fc518d5b0b949bb1e2431af267e22a08033adc23c1b1d2f', '/gudang/dist/qr/material_MTL-040_1751990486.png', 1),
(40, 'MTL-040', 'Fan Panel 220V', 11, 'RAK 040-A', 'pcs', 50, 33, NULL, 'Axial fan panel mount, 220VAC, 120x120mm', 'f7441ee0bdcfe1b301e1ccbcec02f1578d1b20aded41024faeaf12dd76dfe3d3', '/gudang/dist/qr/material_40_1752177340.png', 1),
(41, 'MTL-041', 'Busbar Cu 50x5mm', 1, 'RAK 041-A', 'batang', 25, 106, NULL, 'Copper Busbar 50mm x 5mm, 2 meter', '0f6e2a4c6b1e8f95ed1e38837105e1e241d6d2f2ef4aa8df357a20e224e8cd35', '/gudang/dist/qr/material_MTL-042_1751990487.png', 1),
(42, 'MTL-042', 'Relay Timer 220V', 9, 'RAK 042-A', 'pcs', 40, 40, NULL, 'Time delay relay, ON-delay, 220VAC', 'eb074865cfbe3ff75355a09fd27a18563c8ecae48afb4998d9f06af84b7cb635', '/gudang/dist/qr/material_MTL-043_1751990487.png', 1),
(43, 'MTL-043', 'Volt Amp Meter Digital', 10, 'RAK 043-A', 'pcs', 20, 12, NULL, 'Digital volt-ampere meter, 96x96mm, 3P', '0e4b3de0e57397e7663ed62918c04fd4c3a04e88e16005d2b8b5bbcf6857e8e5', '/gudang/dist/qr/material_MTL-044_1751990487.png', 1),
(44, 'MTL-044', 'MCB 3P 32A', 3, 'RAK 044-A', 'pcs', 80, 78, NULL, 'Miniature Circuit Breaker, 3-Phase, 32A, 10kA', '51c066e341cedc136c73ca6cbdbebcb6d672debee5be1f5731bd450b5eb35381', '/gudang/dist/qr/material_44_1752286226.png', 1),
(45, 'MTL-045', 'Cable NYY 4x10mm', 12, 'RAK 045-A', 'meter', 500, 476, NULL, 'Power cable NYY 4x10mmÂ², Cu, 600/1000V', 'd9d87aafabbe2e6f0145338eb112b37e4d1f43dadd4d4064caf46c1eb88c9cf1', '/gudang/dist/qr/material_45_1752230457.png', 1),
(46, 'MTL-999', 'IRONMAN KARATAN', 9, 'RAK 046-A', 'orang', 200, 200, NULL, 'IRONMAN UMUR 98 TAHUN', 'f78c3e83a2b839d133000a3fd40de772f8ce6cc980a3c86cfa611ae17fbca6c0', '/gudang/dist/qr/material_46_1752230542.png', 1),
(47, '11', '11', 4, 'RAK 047-A', 'meter', 11, 22, NULL, '11', 'de001548dd4929a9257b8c466f1c9a841df9cf9ad3d01da555974af5b3d2979c', '/gudang/dist/qr/material_47_1752231096.png', 1);

--
-- Trigger `material`
--
DELIMITER $$
CREATE TRIGGER `set_stok_akhir_before_insert` BEFORE INSERT ON `material` FOR EACH ROW BEGIN
  IF NEW.stok_akhir IS NULL OR NEW.stok_akhir = 0 THEN
    SET NEW.stok_akhir = NEW.stok_awal;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` int(11) NOT NULL,
  `nama_pelanggan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama_pelanggan`) VALUES
(1, 'produksi'),
(2, 'maintenance');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemasukan`
--

CREATE TABLE `pemasukan` (
  `id_pemasukan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_vendor` int(11) NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pemasukan`
--

INSERT INTO `pemasukan` (`id_pemasukan`, `tanggal`, `id_user`, `id_vendor`, `keterangan`, `catatan`) VALUES
(5, '2025-07-10', 1, 1, NULL, ''),
(6, '2025-07-10', 1, 1, NULL, ''),
(7, '2025-07-11', 1, 1, NULL, ''),
(8, '2025-07-11', 1, 1, NULL, ''),
(9, '2025-07-11', 1, 3, NULL, '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemasukan_item`
--

CREATE TABLE `pemasukan_item` (
  `id_pemasukan_item` int(11) NOT NULL,
  `id_pemasukan` int(11) NOT NULL,
  `id_material` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pemasukan_item`
--

INSERT INTO `pemasukan_item` (`id_pemasukan_item`, `id_pemasukan`, `id_material`, `jumlah`) VALUES
(7, 5, 34, 23),
(8, 5, 2, 4),
(9, 5, 5, 32),
(10, 5, 5, 11),
(11, 6, 34, 11),
(12, 6, 36, 46),
(13, 6, 2, 42),
(14, 6, 2, 56),
(15, 7, 5, 1),
(16, 7, 34, 2),
(17, 7, 22, 3),
(18, 8, 33, 2),
(19, 9, 47, 12);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengeluaran`
--

CREATE TABLE `pengeluaran` (
  `id_pengeluaran` int(11) NOT NULL,
  `tanggal` datetime NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_pelanggan` int(11) NOT NULL DEFAULT '1',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengeluaran`
--

INSERT INTO `pengeluaran` (`id_pengeluaran`, `tanggal`, `id_user`, `id_pelanggan`, `keterangan`, `catatan`) VALUES
(1, '2025-07-10 00:00:00', 1, 1, NULL, ''),
(2, '2025-07-11 02:37:17', 2, 1, NULL, ''),
(3, '2025-07-11 03:10:55', 2, 1, NULL, ''),
(4, '2025-07-11 00:00:00', 1, 2, NULL, ''),
(5, '2025-07-11 15:21:01', 2, 1, NULL, ''),
(6, '2025-07-11 00:00:00', 1, 2, NULL, ''),
(7, '2025-07-11 00:00:00', 1, 2, NULL, '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengeluaran_item`
--

CREATE TABLE `pengeluaran_item` (
  `id_pengeluaran_item` int(11) NOT NULL,
  `id_pengeluaran` int(11) NOT NULL,
  `id_material` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengeluaran_item`
--

INSERT INTO `pengeluaran_item` (`id_pengeluaran_item`, `id_pengeluaran`, `id_material`, `jumlah`) VALUES
(1, 1, 5, 23),
(2, 1, 34, 31),
(3, 1, 2, 43),
(4, 1, 22, 22),
(5, 1, 17, 33),
(6, 2, 45, 24),
(7, 3, 40, 14),
(8, 3, 43, 8),
(9, 3, 41, 18),
(10, 4, 2, 2),
(11, 5, 41, 1),
(12, 5, 44, 2),
(13, 5, 40, 3),
(14, 6, 34, 2),
(15, 7, 34, 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `user`
--

CREATE TABLE `user` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('admin','operator') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'operator',
  `aktif` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `user`
--

INSERT INTO `user` (`id_user`, `username`, `password`, `nama_lengkap`, `role`, `aktif`) VALUES
(1, 'admin', '$2y$10$KFziEDCcqh6BIrH06kCWUOv.Qfo/CYz9CA9HFEGUT2rtiWwxfugRq', 'Administrator', 'admin', 1),
(2, 'operator', '$2y$10$8CwiJON8SgSf5p8MoE1uc.zOTWxuMnTqurjDzpiaHE0nfhJn12M2C', 'Operator Gudang', 'operator', 1),
(3, 'jani', '$2y$10$am6SnwkosXVRpiXp53F09OrZAf0BHVhOjMMZx.dfVhshlU7JXKc6y', 'janirmdn', 'admin', 0);

-- --------------------------------------------------------

--
-- Struktur dari tabel `vendor`
--

CREATE TABLE `vendor` (
  `id_vendor` int(11) NOT NULL,
  `nama_vendor` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `vendor`
--

INSERT INTO `vendor` (`id_vendor`, `nama_vendor`) VALUES
(3, 'pt citra karya'),
(1, 'pt jaya abadi');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kategori_material`
--
ALTER TABLE `kategori_material`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `material`
--
ALTER TABLE `material`
  ADD PRIMARY KEY (`id_material`),
  ADD UNIQUE KEY `kode_material` (`kode_material`),
  ADD KEY `idx_material_kategori` (`id_kategori`),
  ADD KEY `fk_vendor` (`id_vendor`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`);

--
-- Indexes for table `pemasukan`
--
ALTER TABLE `pemasukan`
  ADD PRIMARY KEY (`id_pemasukan`),
  ADD KEY `idx_pemasukan_user` (`id_user`),
  ADD KEY `id_vendor` (`id_vendor`);

--
-- Indexes for table `pemasukan_item`
--
ALTER TABLE `pemasukan_item`
  ADD PRIMARY KEY (`id_pemasukan_item`),
  ADD KEY `id_pemasukan` (`id_pemasukan`),
  ADD KEY `id_material` (`id_material`);

--
-- Indexes for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  ADD PRIMARY KEY (`id_pengeluaran`),
  ADD KEY `idx_pengeluaran_user` (`id_user`),
  ADD KEY `fk_pengeluaran_pelanggan` (`id_pelanggan`);

--
-- Indexes for table `pengeluaran_item`
--
ALTER TABLE `pengeluaran_item`
  ADD PRIMARY KEY (`id_pengeluaran_item`),
  ADD KEY `id_pengeluaran` (`id_pengeluaran`),
  ADD KEY `id_material` (`id_material`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `vendor`
--
ALTER TABLE `vendor`
  ADD PRIMARY KEY (`id_vendor`),
  ADD UNIQUE KEY `nama_vendor` (`nama_vendor`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `kategori_material`
--
ALTER TABLE `kategori_material`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;
--
-- AUTO_INCREMENT for table `material`
--
ALTER TABLE `material`
  MODIFY `id_material` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;
--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
--
-- AUTO_INCREMENT for table `pemasukan`
--
ALTER TABLE `pemasukan`
  MODIFY `id_pemasukan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
--
-- AUTO_INCREMENT for table `pemasukan_item`
--
ALTER TABLE `pemasukan_item`
  MODIFY `id_pemasukan_item` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;
--
-- AUTO_INCREMENT for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  MODIFY `id_pengeluaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;
--
-- AUTO_INCREMENT for table `pengeluaran_item`
--
ALTER TABLE `pengeluaran_item`
  MODIFY `id_pengeluaran_item` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;
--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
--
-- AUTO_INCREMENT for table `vendor`
--
ALTER TABLE `vendor`
  MODIFY `id_vendor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `material`
--
ALTER TABLE `material`
  ADD CONSTRAINT `fk_vendor` FOREIGN KEY (`id_vendor`) REFERENCES `vendor` (`id_vendor`),
  ADD CONSTRAINT `material_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_material` (`id_kategori`);

--
-- Ketidakleluasaan untuk tabel `pemasukan`
--
ALTER TABLE `pemasukan`
  ADD CONSTRAINT `fk_pemasukan_material` FOREIGN KEY (`id_vendor`) REFERENCES `material` (`id_material`) ON DELETE CASCADE,
  ADD CONSTRAINT `pemasukan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`);

--
-- Ketidakleluasaan untuk tabel `pemasukan_item`
--
ALTER TABLE `pemasukan_item`
  ADD CONSTRAINT `pemasukan_item_ibfk_1` FOREIGN KEY (`id_pemasukan`) REFERENCES `pemasukan` (`id_pemasukan`) ON DELETE CASCADE,
  ADD CONSTRAINT `pemasukan_item_ibfk_2` FOREIGN KEY (`id_material`) REFERENCES `material` (`id_material`);

--
-- Ketidakleluasaan untuk tabel `pengeluaran`
--
ALTER TABLE `pengeluaran`
  ADD CONSTRAINT `fk_pengeluaran_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `pengeluaran_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`);

--
-- Ketidakleluasaan untuk tabel `pengeluaran_item`
--
ALTER TABLE `pengeluaran_item`
  ADD CONSTRAINT `pengeluaran_item_ibfk_1` FOREIGN KEY (`id_pengeluaran`) REFERENCES `pengeluaran` (`id_pengeluaran`) ON DELETE CASCADE,
  ADD CONSTRAINT `pengeluaran_item_ibfk_2` FOREIGN KEY (`id_material`) REFERENCES `material` (`id_material`);

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
