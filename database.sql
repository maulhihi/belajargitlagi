-- ============================================
-- Database: rentalcamping
-- Sistem Peminjaman Alat Camping
-- ============================================

CREATE DATABASE IF NOT EXISTS rentalcamping
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rentalcamping;

-- Tabel: pengguna (Autentikasi & Hak Akses)
CREATE TABLE IF NOT EXISTS pengguna (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)    NOT NULL UNIQUE,
    password    VARCHAR(255)   NOT NULL,
    nama        VARCHAR(100)   NOT NULL,
    peran       ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel: alat_camping
CREATE TABLE IF NOT EXISTS alat_camping (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100)   NOT NULL,
    kategori    ENUM('tenda','matras','sleeping_bag','sepatu_gunung','lainnya') NOT NULL,
    stok_total  INT            NOT NULL DEFAULT 1,
    stok_tersedia INT          NOT NULL DEFAULT 1,
    harga_sewa  DECIMAL(10,2)  NOT NULL COMMENT 'Harga sewa per hari (Rp)',
    kondisi     ENUM('baik','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik',
    deskripsi   TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel: pelanggan
CREATE TABLE IF NOT EXISTS pelanggan (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nama        VARCHAR(100)   NOT NULL,
    telepon     VARCHAR(20)    NOT NULL,
    email       VARCHAR(100),
    alamat      TEXT,
    nik         VARCHAR(20)    COMMENT 'Nomor KTP',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel: peminjaman
CREATE TABLE IF NOT EXISTS peminjaman (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_pinjam     VARCHAR(20)   NOT NULL UNIQUE,
    pelanggan_id    INT           NOT NULL,
    tanggal_pinjam  DATE          NOT NULL,
    tanggal_kembali DATE          NOT NULL,
    tanggal_kembali_aktual DATE   DEFAULT NULL,
    total_harga     DECIMAL(12,2) NOT NULL DEFAULT 0,
    denda           DECIMAL(12,2) NOT NULL DEFAULT 0,
    foto_jaminan    VARCHAR(255)  DEFAULT NULL,
    status          ENUM('aktif','selesai','terlambat','dibatalkan') NOT NULL DEFAULT 'aktif',
    catatan         TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Tabel: detail_peminjaman
CREATE TABLE IF NOT EXISTS detail_peminjaman (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    peminjaman_id   INT           NOT NULL,
    alat_id         INT           NOT NULL,
    jumlah          INT           NOT NULL DEFAULT 1,
    harga_per_hari  DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id) ON DELETE CASCADE,
    FOREIGN KEY (alat_id)       REFERENCES alat_camping(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================
-- Data Awal (Seed)
-- ============================================

-- Data Pengguna Default
INSERT INTO pengguna (username, password, nama, peran) VALUES
('admin',   '$2y$10$HAZRNaXsfOOcBxvVaaPoFuBI/g/XFmz9o5K75wzuMPWVZ5hdmjGOu', 'Administrator', 'admin'),
('petugas', '$2y$10$6J0b9X/nTvC3see0qoD3u.n5Z5DVijlAcYuo5bYZ7/5ljURFYEfAm', 'Petugas Rental', 'petugas');

-- Data Alat Camping
INSERT INTO alat_camping (nama, kategori, stok_total, stok_tersedia, harga_sewa, kondisi, deskripsi) VALUES
('Tenda Dome 2 Orang',       'tenda',        5, 5, 50000,  'baik', 'Tenda dome kapasitas 2 orang, tahan angin dan hujan'),
('Tenda Dome 4 Orang',       'tenda',        3, 3, 80000,  'baik', 'Tenda dome kapasitas 4 orang, double layer'),
('Tenda Tunnel 6 Orang',     'tenda',        2, 2, 120000, 'baik', 'Tenda tunnel kapasitas 6 orang, cocok keluarga'),
('Matras Foam Standar',      'matras',       10,10, 15000, 'baik', 'Matras foam tebal 3cm, ringan dan mudah gulung'),
('Matras Inflatable',        'matras',       5,  5, 30000, 'baik', 'Matras inflatable self-inflating, nyaman'),
('Sleeping Bag 0°C',         'sleeping_bag', 8,  8, 35000, 'baik', 'Sleeping bag tahan suhu 0°C, isian dakron'),
('Sleeping Bag -5°C',        'sleeping_bag', 4,  4, 55000, 'baik', 'Sleeping bag premium tahan -5°C, cocok gunung tinggi'),
('Sepatu Gunung Pria 40-43', 'sepatu_gunung',6,  6, 45000, 'baik', 'Sepatu gunung waterproof, ukuran 40-43'),
('Sepatu Gunung Pria 44-46', 'sepatu_gunung',4,  4, 45000, 'baik', 'Sepatu gunung waterproof, ukuran 44-46'),
('Sepatu Gunung Wanita',     'sepatu_gunung',4,  4, 40000, 'baik', 'Sepatu gunung wanita waterproof, ukuran 36-40');

-- Data Pelanggan
INSERT INTO pelanggan (nama, telepon, email, alamat, nik) VALUES
('Budi Santoso',  '081234567890', 'budi@email.com',  'Jl. Merdeka No.1, Jakarta',  '3171234567890001'),
('Sari Dewi',     '082345678901', 'sari@email.com',  'Jl. Sudirman No.5, Bandung', '3273456789012345'),
('Andi Pratama',  '083456789012', 'andi@email.com',  'Jl. Malioboro No.10, Yogya', '3401234567890123');
