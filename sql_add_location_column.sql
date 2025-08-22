-- Tambahkan kolom lokasi rak ke tabel material jika belum ada
ALTER TABLE material ADD COLUMN location VARCHAR(100) DEFAULT NULL AFTER id_kategori;
