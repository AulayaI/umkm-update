-- Skrip Migrasi Aman: 5 Tabel Lama -> 7 Tabel Baru (Header - Detail)
-- Gunakan skrip ini di tab SQL phpMyAdmin jika database frozen_food_web Anda sudah berisi
-- banyak produk/akun/riwayat dan Anda TIDAK ingin kehilangan data yang sudah dimasukkan.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TRIGGER IF EXISTS trg_stok_masuk;
DROP TRIGGER IF EXISTS trg_cek_stok_membeli;
DROP TABLE IF EXISTS transaksi_baru;
DROP TABLE IF EXISTS membeli_baru;
DROP TABLE IF EXISTS detail_transaksi;
DROP TABLE IF EXISTS detail_membeli;

-- 1. Siapkan tabel header baru untuk transaksi beli dan transaksi jual
CREATE TABLE transaksi_baru (
  id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  id_supplier INT NOT NULL,
  tgl_transaksi DATETIME NOT NULL,
  FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE membeli_baru (
  id_membeli INT AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan VARCHAR(20) NOT NULL UNIQUE,
  id_pembeli INT NOT NULL,
  tgl_pesanan DATETIME NOT NULL,
  metode_bayar ENUM('qris','ewallet') NOT NULL,
  status ENUM('menunggu_bayar','menunggu_konfirmasi','diproses','selesai','batal','kedaluwarsa') NOT NULL DEFAULT 'menunggu_bayar',
  nama_penerima VARCHAR(100) NOT NULL,
  email_penerima VARCHAR(100) NOT NULL,
  no_wa_penerima VARCHAR(20) NOT NULL,
  catatan VARCHAR(500) NULL,
  FOREIGN KEY (id_pembeli) REFERENCES pembeli(id_pembeli)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Siapkan tabel detail untuk menyimpan list barang per transaksi
CREATE TABLE detail_transaksi (
  id_detail_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi INT NOT NULL,
  id_produk INT NOT NULL,
  jumlah INT NOT NULL,
  harga_beli DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE detail_membeli (
  id_detail_membeli INT AUTO_INCREMENT PRIMARY KEY,
  id_membeli INT NOT NULL,
  id_produk INT NOT NULL,
  jumlah INT NOT NULL,
  harga_satuan DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Salin data dari tabel transaksi lama ke transaksi_baru dan detail_transaksi
INSERT INTO transaksi_baru (id_transaksi, id_supplier, tgl_transaksi)
SELECT id_transaksi, id_supplier, tgl_transaksi
FROM transaksi;

INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, harga_beli)
SELECT id_transaksi, id_produk, jumlah, harga_beli
FROM transaksi;

-- 4. Salin 1 baris header per kode_pesanan ke membeli_baru, dan seluruh barangnya ke detail_membeli
INSERT INTO membeli_baru (id_membeli, kode_pesanan, id_pembeli, tgl_pesanan, metode_bayar, status, nama_penerima, email_penerima, no_wa_penerima, catatan)
SELECT m.id_membeli, m.kode_pesanan, m.id_pembeli, m.tgl_pesanan, m.metode_bayar, m.status, m.nama_penerima, m.email_penerima, m.no_wa_penerima, m.catatan
FROM membeli m
JOIN (
  SELECT MIN(id_membeli) AS id_header
  FROM membeli
  GROUP BY kode_pesanan
) h ON h.id_header = m.id_membeli;

INSERT INTO detail_membeli (id_membeli, id_produk, jumlah, harga_satuan)
SELECT h.id_header, m.id_produk, m.jumlah, m.harga_satuan
FROM membeli m
JOIN (
  SELECT kode_pesanan, MIN(id_membeli) AS id_header
  FROM membeli
  GROUP BY kode_pesanan
) h ON h.kode_pesanan = m.kode_pesanan;

-- 5. Ganti tabel lama dengan tabel header baru dan pasang Foreign Key dari tabel detail
DROP TABLE transaksi;
RENAME TABLE transaksi_baru TO transaksi;

DROP TABLE membeli;
RENAME TABLE membeli_baru TO membeli;

ALTER TABLE detail_transaksi
  ADD CONSTRAINT fk_detail_transaksi_header
  FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE;

ALTER TABLE detail_membeli
  ADD CONSTRAINT fk_detail_membeli_header
  FOREIGN KEY (id_membeli) REFERENCES membeli(id_membeli) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

-- 6. Pasang kembali kedua Trigger pada tabel detail
DELIMITER $$

CREATE TRIGGER trg_stok_masuk
AFTER INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
  UPDATE produk
  SET stok = stok + NEW.jumlah
  WHERE id_produk = NEW.id_produk;
END$$

CREATE TRIGGER trg_cek_stok_membeli
BEFORE INSERT ON detail_membeli
FOR EACH ROW
BEGIN
  DECLARE stok_sekarang INT;
  SELECT stok INTO stok_sekarang FROM produk WHERE id_produk = NEW.id_produk;
  IF stok_sekarang IS NULL OR NEW.jumlah > stok_sekarang THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok tidak cukup';
  END IF;
END$$

DELIMITER ;
