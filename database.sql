-- ============================================================
-- DATABASE: rkpl_db
-- Sistem Pencatatan Proyek dan Keuangan UMKM
-- 124240118 - Pinto Mande Mantofani
-- 124240009 - Lintang Wijimurti Widigdo
-- ============================================================

CREATE DATABASE IF NOT EXISTS rkpl_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rkpl_db;

-- ── users ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nama       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    username   VARCHAR(60)   NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    no_hp      VARCHAR(20)   DEFAULT NULL,
    alamat     TEXT          DEFAULT NULL,
    role       ENUM('Admin','Desainer','Akuntan') NOT NULL DEFAULT 'Desainer',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── pelanggan ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pelanggan (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nama       VARCHAR(150)  NOT NULL,
    no_telp    VARCHAR(20)   DEFAULT NULL,
    alamat     TEXT          DEFAULT NULL,
    jenis      ENUM('Individu','Perusahaan') DEFAULT 'Individu',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── pesanan ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pesanan (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    nama_produk  VARCHAR(200) NOT NULL,
    pelanggan_id INT          NOT NULL,
    tgl_pesanan  DATE         NOT NULL,
    deadline     DATE         DEFAULT NULL,
    status       ENUM('Dicatat','Sedang Didesain','Revisi Desain','Menunggu Review','Selesai')
                 NOT NULL DEFAULT 'Dicatat',
    deskripsi    TEXT         DEFAULT NULL,
    created_at   DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ── drafts ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS drafts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT  NOT NULL,
    tanggal    DATE NOT NULL,
    status     ENUM('Draft Awal','Menunggu Feedback','Perlu Perubahan','Draft Final')
               NOT NULL DEFAULT 'Draft Awal',
    catatan    TEXT         DEFAULT NULL,
    referensi  VARCHAR(255) DEFAULT NULL,
    hasil      VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── pembayaran (header per pesanan) ──────────────────────────
CREATE TABLE IF NOT EXISTS pembayaran (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id      INT    NOT NULL,
    total_harga     BIGINT NOT NULL DEFAULT 0,
    bukti_sepakat   VARCHAR(255) DEFAULT NULL,
    status_pembayaran ENUM('Belum Dibayar','DP','Lunas') NOT NULL DEFAULT 'Belum Dibayar',
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pesanan (pesanan_id),
    FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── riwayat_pembayaran ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS riwayat_pembayaran (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT  NOT NULL,
    tanggal    DATE NOT NULL,
    jenis      ENUM('Dp','Pelunasan') NOT NULL,
    nominal    BIGINT NOT NULL DEFAULT 0,
    status     ENUM('Lunas','Belum Lunas','Ditolak') NOT NULL DEFAULT 'Belum Lunas',
    bukti      VARCHAR(255) DEFAULT NULL,
    catatan    TEXT         DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── laporan_keuangan ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS laporan_keuangan (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    periode_awal DATE NOT NULL,
    periode_akhir DATE NOT NULL,
    total_pesanan INT  NOT NULL DEFAULT 0,
    total_dp      BIGINT NOT NULL DEFAULT 0,
    total_lunas   BIGINT NOT NULL DEFAULT 0,
    total_nilai   BIGINT NOT NULL DEFAULT 0,
    dibuat_oleh   INT  DEFAULT NULL,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- password = "password" (bcrypt $2y$10$...)
-- ============================================================
-- Hash standar Laravel/PHP untuk string "password":
SET @hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

INSERT INTO users (nama, email, username, password, no_hp, alamat, role) VALUES
('Admin Utama',  'admin@rkpl.com',    'admin',    @hash, '08111000001', 'Jl. Admin No.1',    'Admin'),
('Desainer 1',   'des1@rkpl.com',     'desainer', @hash, '08222000002', 'Jl. Desainer No.2', 'Desainer'),
('Akuntan RKPL', 'akun@rkpl.com',     'akuntan',  @hash, '08333000003', 'Jl. Akuntan No.3',  'Akuntan');

INSERT INTO pelanggan (nama, no_telp, alamat, jenis) VALUES
('Andi',   '08222222222', 'Jl. Dimana',  'Individu'),
('PT ABC', '1268548',     'Jl. Disini',  'Perusahaan'),
('Budi',   '8646192',     'Jl. Disana',  'Individu');

INSERT INTO pesanan (nama_produk, pelanggan_id, tgl_pesanan, deadline, status, deskripsi) VALUES
('Lemari TV',  1, '2025-03-12', '2025-03-20', 'Revisi Desain',   'Lemari TV minimalis ukuran 180x50x60 cm, warna walnut.'),
('Meja Kerja', 2, '2025-03-10', '2025-03-25', 'Sedang Didesain', 'Meja kerja standing desk adjustable, material kayu oak.'),
('Rak Buku',   3, '2025-03-08', '2025-03-18', 'Menunggu Review', 'Rak buku 5 tingkat, natural finish.');

INSERT INTO drafts (pesanan_id, tanggal, status, catatan) VALUES
(1, '2025-03-15', 'Perlu Perubahan',  'Warna terlalu terang, minta digelapkan'),
(1, '2025-03-17', 'Menunggu Feedback', ''),
(2, '2025-03-12', 'Draft Awal', '');

INSERT INTO pembayaran (pesanan_id, total_harga, status_pembayaran) VALUES
(1, 5000000, 'DP'),
(2, 8000000, 'Belum Dibayar'),
(3, 3500000, 'Belum Dibayar');

INSERT INTO riwayat_pembayaran (pesanan_id, tanggal, jenis, nominal, status) VALUES
(1, '2025-03-13', 'Dp', 2500000, 'Lunas');
