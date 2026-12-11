-- ============================================================
-- SIPUMA KALSEL - Database Schema
-- MySQL 5.7+ / MariaDB 10+
-- ============================================================

CREATE DATABASE IF NOT EXISTS `sipuma_kalsel` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sipuma_kalsel`;

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(150) NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin','user') NOT NULL DEFAULT 'user',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: admin / admin123
INSERT INTO `users` (`nama`, `username`, `password`, `role`) VALUES
('Administrator', 'admin', '$2y$12$6ie5OZTA/PFlg1HiNqm6MO03MPPFzljZOkTVv6jbIzyumf1QsN05m', 'admin'),
('Petugas', 'petugas', '$2y$12$6ie5OZTA/PFlg1HiNqm6MO03MPPFzljZOkTVv6jbIzyumf1QsN05m', 'user');

-- ============================================================
-- ROLE TABLES (admin, user, pimpinan) synced from users
-- ============================================================
CREATE TABLE IF NOT EXISTS `admin` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `nama` VARCHAR(150) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `nama` VARCHAR(150) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pimpinan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `nama` VARCHAR(150) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `admin` (`user_id`, `nama`, `username`, `is_active`, `created_at`, `updated_at`)
SELECT `id`, `nama`, `username`, `is_active`, `created_at`, `updated_at` FROM `users` WHERE `role` = 'admin';

INSERT IGNORE INTO `user` (`user_id`, `nama`, `username`, `is_active`, `created_at`, `updated_at`)
SELECT `id`, `nama`, `username`, `is_active`, `created_at`, `updated_at` FROM `users` WHERE `role` = 'user';

INSERT IGNORE INTO `pimpinan` (`user_id`, `nama`, `username`, `is_active`, `created_at`, `updated_at`)
SELECT `id`, `nama`, `username`, `is_active`, `created_at`, `updated_at` FROM `users` WHERE `role` = 'pimpinan';

-- ============================================================
-- CATEGORIES (Kategori Berita)
-- ============================================================
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`nama`) VALUES ('Lapor'),('Patuh'),('Fasilitasi Perdagangan'),('Sinergisitas');

-- ============================================================
-- WILKER (Wilayah Kerja)
-- ============================================================
CREATE TABLE IF NOT EXISTS `wilker` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `wilker` (`nama`) VALUES ('Balai'),('Kotabaru'),('Batulicin'),('Syamsuddin Noor');

-- ============================================================
-- MEDIA SOSIAL ACCOUNTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `media_sosial_accounts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `platform` VARCHAR(50) NOT NULL,
    `username_akun` VARCHAR(150) NOT NULL,
    `url` VARCHAR(500) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- KONTAK MEDIA
-- ============================================================
CREATE TABLE IF NOT EXISTS `kontak_media` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(150) NOT NULL,
    `asal_media` VARCHAR(150) NOT NULL,
    `no_telp` VARCHAR(30) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- JENIS KEGIATAN
-- ============================================================
CREATE TABLE IF NOT EXISTS `jenis_kegiatan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL UNIQUE,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `jenis_kegiatan` (`nama`) VALUES ('Kegiatan Eksternal'),('Kegiatan Internal');

-- ============================================================
-- REKAP PEMBERITAAN (Berita)
-- ============================================================
CREATE TABLE IF NOT EXISTS `rekap_pemberitaan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `judul_berita` VARCHAR(500) NOT NULL,
    `waktu_unggah` DATE NOT NULL,
    `link_ig` VARCHAR(500) DEFAULT NULL,
    `link_fb` VARCHAR(500) DEFAULT NULL,
    `link_website` VARCHAR(500) DEFAULT NULL,
    `bukti_gambar` VARCHAR(500) DEFAULT NULL,
    `wilker_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`wilker_id`) REFERENCES `wilker`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- UCAPAN SELAMAT DAN HARI BESAR
-- ============================================================
CREATE TABLE IF NOT EXISTS `ucapan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `judul_konten` VARCHAR(500) NOT NULL,
    `waktu_unggah` DATE NOT NULL,
    `link_ig` VARCHAR(500) DEFAULT NULL,
    `link_fb` VARCHAR(500) DEFAULT NULL,
    `link_tiktok` VARCHAR(500) DEFAULT NULL,
    `bukti_gambar` VARCHAR(500) DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PRODUK KEHUMASAN
-- ============================================================
CREATE TABLE IF NOT EXISTS `produk_kehumasan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `judul_kegiatan` VARCHAR(500) NOT NULL,
    `waktu` DATE NOT NULL,
    `hasil_kegiatan_foto` VARCHAR(500) DEFAULT NULL,
    `link_ig` VARCHAR(500) DEFAULT NULL,
    `link_fb` VARCHAR(500) DEFAULT NULL,
    `link_tiktok` VARCHAR(500) DEFAULT NULL,
    `link_youtube` VARCHAR(500) DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PRODUK KOMUNIKASI INTERNAL
-- ============================================================
CREATE TABLE IF NOT EXISTS `komunikasi_internal` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tanggal_kegiatan` DATE NOT NULL,
    `judul_kegiatan` VARCHAR(500) NOT NULL,
    `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
    `link_hasil_kegiatan` VARCHAR(500) DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INSIGHT AKUN MEDIA SOSIAL
-- ============================================================
CREATE TABLE IF NOT EXISTS `insight_akun_media_sosial` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tanggal_kegiatan` DATE NOT NULL,
    `platform` VARCHAR(100) NOT NULL,
    `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
    `link_hasil_kegiatan` VARCHAR(500) DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- MEDIA MONITORING
-- jenis_media: internasional, nasional, lokal, radio
-- jenis_publikasi: online, cetak, radio, televisi, youtube
-- bukti_type: link, gambar
-- ============================================================
CREATE TABLE IF NOT EXISTS `media_monitoring` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `judul_berita` VARCHAR(500) NOT NULL,
    `waktu_unggah` DATE NOT NULL,
    `jenis_media` ENUM('internasional','nasional','lokal','radio') NOT NULL,
    `jenis_publikasi` ENUM('online','cetak','radio','televisi','youtube') NOT NULL DEFAULT 'online',
    `bukti_type` ENUM('link','gambar') NOT NULL DEFAULT 'link',
    `bukti_link` VARCHAR(500) DEFAULT NULL,
    `bukti_gambar` VARCHAR(500) DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ANALISIS ISU EKSTERNAL
-- ============================================================
CREATE TABLE IF NOT EXISTS `analisis_isu` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `topik` VARCHAR(500) NOT NULL,
    `waktu_unggah` DATE NOT NULL,
    `bukti_type` ENUM('link','gambar') NOT NULL DEFAULT 'link',
    `bukti_link` VARCHAR(500) DEFAULT NULL,
    `bukti_gambar` VARCHAR(500) DEFAULT NULL,
    `keterangan` TEXT DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- JUMLAH RILIS
-- ============================================================
CREATE TABLE IF NOT EXISTS `jumlah_rilis` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nomor_rilis` VARCHAR(100) NOT NULL,
    `judul` VARCHAR(500) NOT NULL,
    `tanggal_rilis` DATE NOT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- LUAR RUANGAN (Publikasi/Promosi Luar Ruangan)
-- jenis: billboard, spanduk, banner, poster, iklan_transportasi
-- ============================================================
CREATE TABLE IF NOT EXISTS `luar_ruangan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `jenis` ENUM('billboard','spanduk','banner','poster','iklan_transportasi') NOT NULL,
    `tema` VARCHAR(500) NOT NULL,
    `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
    `bulan` TINYINT UNSIGNED NOT NULL,
    `tahun` YEAR NOT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ACTIVITY LOG
-- ============================================================
CREATE TABLE IF NOT EXISTS `activity_log` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `username` VARCHAR(50) NOT NULL,
    `action` ENUM('tambah','edit','hapus','login','logout') NOT NULL,
    `tabel` VARCHAR(100) DEFAULT NULL,
    `record_id` INT UNSIGNED DEFAULT NULL,
    `keterangan` TEXT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
