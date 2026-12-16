-- =============================================================================
-- Database: atk
-- Project : MPP_C45 — Sistem Informasi Inventory Gudang & Klasifikasi C4.5
-- Engine  : InnoDB | Charset: utf8mb4
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `atk`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `atk`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- Drop existing tables (idempotent import)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `permintaan_barang`;
DROP TABLE IF EXISTS `hasil_perhitungan`;
DROP TABLE IF EXISTS `transformasi_data`;
DROP TABLE IF EXISTS `filter_pilih_barang`;
DROP TABLE IF EXISTS `status_aktual_barang`;
DROP TABLE IF EXISTS `nilai_bobot_barang`;
DROP TABLE IF EXISTS `subkriteria`;
DROP TABLE IF EXISTS `kriteria`;
DROP TABLE IF EXISTS `barang`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 4.1 users
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.2 barang
-- -----------------------------------------------------------------------------
CREATE TABLE `barang` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_brg` VARCHAR(20) NOT NULL,
  `nm_brg` VARCHAR(150) NOT NULL,
  `satuan` VARCHAR(30) NOT NULL DEFAULT 'Pcs',
  `stok` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_barang_kode` (`kode_brg`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.3 kriteria
-- -----------------------------------------------------------------------------
CREATE TABLE `kriteria` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_kriteria` VARCHAR(10) NOT NULL,
  `nama_kriteria` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kriteria_kode` (`kode_kriteria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.4 subkriteria
-- -----------------------------------------------------------------------------
CREATE TABLE `subkriteria` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_kriteria` VARCHAR(10) NOT NULL,
  `nama_subkriteria` VARCHAR(100) NOT NULL,
  `nilai_bobot` DECIMAL(3,1) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subkriteria_kriteria` (`kode_kriteria`),
  CONSTRAINT `fk_subkriteria_kriteria`
    FOREIGN KEY (`kode_kriteria`) REFERENCES `kriteria` (`kode_kriteria`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.5 nilai_bobot_barang
-- -----------------------------------------------------------------------------
CREATE TABLE `nilai_bobot_barang` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_brg` VARCHAR(20) NOT NULL,
  `kode_kriteria` VARCHAR(10) NOT NULL,
  `bobot_nilai` DECIMAL(3,1) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_bobot_barang_kriteria` (`kode_brg`, `kode_kriteria`),
  KEY `idx_bobot_kriteria` (`kode_kriteria`),
  CONSTRAINT `fk_bobot_barang`
    FOREIGN KEY (`kode_brg`) REFERENCES `barang` (`kode_brg`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bobot_kriteria`
    FOREIGN KEY (`kode_kriteria`) REFERENCES `kriteria` (`kode_kriteria`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.6 status_aktual_barang
-- -----------------------------------------------------------------------------
CREATE TABLE `status_aktual_barang` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_brg` VARCHAR(20) NOT NULL,
  `status_aktual` ENUM('Layak', 'Tidak Layak') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_status_aktual_kode` (`kode_brg`),
  CONSTRAINT `fk_status_aktual_barang`
    FOREIGN KEY (`kode_brg`) REFERENCES `barang` (`kode_brg`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.7 filter_pilih_barang
-- -----------------------------------------------------------------------------
CREATE TABLE `filter_pilih_barang` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_brg` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_filter_kode` (`kode_brg`),
  CONSTRAINT `fk_filter_barang`
    FOREIGN KEY (`kode_brg`) REFERENCES `barang` (`kode_brg`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.8 transformasi_data
-- -----------------------------------------------------------------------------
CREATE TABLE `transformasi_data` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_brg` VARCHAR(20) NOT NULL,
  `k1_biner` TINYINT(1) NOT NULL,
  `k2_biner` TINYINT(1) NOT NULL,
  `k3_biner` TINYINT(1) NOT NULL,
  `k4_biner` TINYINT(1) NOT NULL,
  `k5_biner` TINYINT(1) NOT NULL,
  `status_aktual` ENUM('Layak', 'Tidak Layak') NOT NULL,
  `status_prediksi` ENUM('Layak', 'Tidak Layak') NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_transformasi_kode` (`kode_brg`),
  CONSTRAINT `fk_transformasi_barang`
    FOREIGN KEY (`kode_brg`) REFERENCES `barang` (`kode_brg`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.9 hasil_perhitungan
-- -----------------------------------------------------------------------------
CREATE TABLE `hasil_perhitungan` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `node` INT NOT NULL,
  `parent_condition` VARCHAR(150) NOT NULL DEFAULT 'ROOT',
  `atribut` VARCHAR(100) NOT NULL,
  `value` VARCHAR(50) NOT NULL,
  `jumlah_kasus` INT NOT NULL,
  `tidak_layak` INT NOT NULL,
  `layak` INT NOT NULL,
  `entropy` DOUBLE NOT NULL,
  `gain` DOUBLE NULL DEFAULT NULL,
  `split_info` DOUBLE NULL DEFAULT NULL,
  `gain_ratio` DOUBLE NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4.10 permintaan_barang
-- -----------------------------------------------------------------------------
CREATE TABLE `permintaan_barang` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `kode_permintaan` VARCHAR(30) NOT NULL,
  `user_id` INT NOT NULL,
  `kode_brg` VARCHAR(20) NOT NULL,
  `jumlah` INT NOT NULL,
  `keterangan` TEXT NULL,
  `status` ENUM('Pending', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permintaan_kode` (`kode_permintaan`),
  KEY `idx_permintaan_user` (`user_id`),
  KEY `idx_permintaan_barang` (`kode_brg`),
  CONSTRAINT `fk_permintaan_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_permintaan_barang`
    FOREIGN KEY (`kode_brg`) REFERENCES `barang` (`kode_brg`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SEED DATA
-- =============================================================================

-- Akun default (password_hash PASSWORD_BCRYPT)
-- admin / admin123
-- user  / user123
INSERT INTO `users` (`username`, `password`, `nama_lengkap`, `role`) VALUES
(
  'admin',
  '$2y$10$ontNnpGo2.vp48TZ7auIPu/Fxhd6Ygem.a1MCIEd7Nf0nTUv5meGK',
  'Administrator Gudang',
  'admin'
),
(
  'user',
  '$2y$10$c7IRQE.uow/gCZcoiynBuO.H446xW9K0xbnNp3/ufCeayZH4hcPI6',
  'Pemohon Tenan',
  'user'
);

-- 5 Kriteria
INSERT INTO `kriteria` (`kode_kriteria`, `nama_kriteria`) VALUES
('K001', 'Kualitas Barang'),
('K002', 'Jumlah Permintaan'),
('K003', 'Durabilitas'),
('K004', 'Lead Time'),
('K005', 'Kedaluwarsa');

-- 50 Subkriteria (10 per kriteria, bobot 0.1 – 1.0)
INSERT INTO `subkriteria` (`kode_kriteria`, `nama_subkriteria`, `nilai_bobot`) VALUES
-- K001 Kualitas Barang
('K001', 'Sangat Buruk', 0.1),
('K001', 'Buruk', 0.2),
('K001', 'Di Bawah Standar', 0.3),
('K001', 'Cukup Buruk', 0.4),
('K001', 'Standar', 0.5),
('K001', 'Cukup Baik', 0.6),
('K001', 'Baik', 0.7),
('K001', 'Sangat Baik', 0.8),
('K001', 'Unggul', 0.9),
('K001', 'Luar Biasa', 1.0),
-- K002 Jumlah Permintaan
('K002', 'Sangat Rendah', 0.1),
('K002', 'Rendah', 0.2),
('K002', 'Jarang Diminta', 0.3),
('K002', 'Cukup Rendah', 0.4),
('K002', 'Sedang', 0.5),
('K002', 'Cukup Tinggi', 0.6),
('K002', 'Tinggi', 0.7),
('K002', 'Sangat Tinggi', 0.8),
('K002', 'Permintaan Maksimal', 0.9),
('K002', 'Dominan di Pasar', 1.0),
-- K003 Durabilitas
('K003', '< 1 Bulan', 0.1),
('K003', '1–3 Bulan', 0.2),
('K003', '3–6 Bulan', 0.3),
('K003', '6–12 Bulan', 0.4),
('K003', '1–2 Tahun', 0.5),
('K003', '2–3 Tahun', 0.6),
('K003', '3–5 Tahun', 0.7),
('K003', '5–7 Tahun', 0.8),
('K003', '> 7 Tahun', 0.9),
('K003', 'Hampir Abadi', 1.0),
-- K004 Lead Time
('K004', '> 30 Hari', 0.1),
('K004', '21–30 Hari', 0.2),
('K004', '15–20 Hari', 0.3),
('K004', '11–14 Hari', 0.4),
('K004', '8–10 Hari', 0.5),
('K004', '6–7 Hari', 0.6),
('K004', '4–5 Hari', 0.7),
('K004', '2–3 Hari', 0.8),
('K004', '1 Hari', 0.9),
('K004', 'Instan / Ready Stock', 1.0),
-- K005 Kedaluwarsa
('K005', '< 1 Minggu', 0.1),
('K005', '1–2 Minggu', 0.2),
('K005', '2–4 Minggu', 0.3),
('K005', '1–2 Bulan', 0.4),
('K005', '2–3 Bulan', 0.5),
('K005', '3–6 Bulan', 0.6),
('K005', '6–9 Bulan', 0.7),
('K005', '9–12 Bulan', 0.8),
('K005', '1–2 Tahun', 0.9),
('K005', '> 2 Tahun / Non-Expired', 1.0);

-- =============================================================================
-- SEED DATASET 65 BARANG + BOBOT + TRANSFORMASI
-- Sumber: Docs/tabel_nilai_dan_hasil_barang_c4_5.md
-- File SQL lengkap: database/seed_barang_c45.sql
-- Regenerasi + import: php database/build_seed_barang_c45.php
-- =============================================================================
-- Setelah import skema ini, jalankan juga:
--   mysql -u root atk < database/seed_barang_c45.sql
-- atau:
--   php database/build_seed_barang_c45.php

