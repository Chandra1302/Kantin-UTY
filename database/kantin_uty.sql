-- =========================================================
--  KANTIN UTY - Struktur Database + Data Awal
--  Import lewat phpMyAdmin, atau:
--  C:\xampp\mysql\bin\mysql.exe -u root < database\kantin_uty.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS kantin_uty
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE kantin_uty;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS pesanan_item;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS menu_varian;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS kantin;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
--  Tabel kantin
-- ---------------------------------------------------------
CREATE TABLE kantin (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  slug        VARCHAR(100) NOT NULL,
  deskripsi   TEXT NULL,
  foto        VARCHAR(255) NULL,
  jam_buka    TIME NOT NULL DEFAULT '07:00:00',
  jam_tutup   TIME NOT NULL DEFAULT '17:00:00',
  is_aktif    TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_kantin_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
--  Tabel user admin (1 akun = 1 kantin)
-- ---------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  role          ENUM('admin') NOT NULL DEFAULT 'admin',
  kantin_id     INT UNSIGNED NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_username (username),
  KEY idx_users_kantin (kantin_id),
  CONSTRAINT fk_users_kantin FOREIGN KEY (kantin_id)
    REFERENCES kantin (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
--  Tabel menu
-- ---------------------------------------------------------
CREATE TABLE menu (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kantin_id   INT UNSIGNED NOT NULL,
  nama        VARCHAR(100) NOT NULL,
  deskripsi   TEXT NULL,
  kategori    ENUM('makanan','minuman') NOT NULL,
  foto        VARCHAR(255) NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_menu_kantin (kantin_id),
  CONSTRAINT fk_menu_kantin FOREIGN KEY (kantin_id)
    REFERENCES kantin (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
--  Tabel varian & stok
--  Minuman : Panas / Dingin
--  Makanan : Reguler
-- ---------------------------------------------------------
CREATE TABLE menu_varian (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  menu_id    INT UNSIGNED NOT NULL,
  nama       VARCHAR(30) NOT NULL,
  harga      INT UNSIGNED NOT NULL DEFAULT 0,
  stok       INT UNSIGNED NOT NULL DEFAULT 0,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_varian_menu_nama (menu_id, nama),
  CONSTRAINT fk_varian_menu FOREIGN KEY (menu_id)
    REFERENCES menu (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
--  Tabel pesanan
-- ---------------------------------------------------------
CREATE TABLE pesanan (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode           VARCHAR(40) NOT NULL,
  nomor_antrean  INT UNSIGNED NOT NULL,
  kantin_id      INT UNSIGNED NOT NULL,
  nama_pemesan   VARCHAR(100) NOT NULL,
  tipe           ENUM('dinein','takeaway') NOT NULL DEFAULT 'dinein',
  no_meja        VARCHAR(20) NULL,
  catatan        TEXT NULL,
  total          INT UNSIGNED NOT NULL,
  status         ENUM('menunggu','diproses','siap','selesai','batal')
                 NOT NULL DEFAULT 'menunggu',
  status_bayar   ENUM('belum','lunas') NOT NULL DEFAULT 'belum',
  tanggal        DATE NOT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                 ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_pesanan_kode (kode),
  UNIQUE KEY uniq_antrean_harian (kantin_id, tanggal, nomor_antrean),
  KEY idx_pesanan_kantin (kantin_id),
  KEY idx_pesanan_status (status),
  CONSTRAINT fk_pesanan_kantin FOREIGN KEY (kantin_id)
    REFERENCES kantin (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
--  Tabel detail pesanan (harga & nama di-snapshot)
-- ---------------------------------------------------------
CREATE TABLE pesanan_item (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pesanan_id   INT UNSIGNED NOT NULL,
  menu_id      INT UNSIGNED NULL,
  varian_id    INT UNSIGNED NULL,
  nama_menu    VARCHAR(100) NOT NULL,
  nama_varian  VARCHAR(30) NOT NULL,
  harga        INT UNSIGNED NOT NULL,
  qty          INT UNSIGNED NOT NULL,
  subtotal     INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_item_pesanan (pesanan_id),
  CONSTRAINT fk_item_pesanan FOREIGN KEY (pesanan_id)
    REFERENCES pesanan (id) ON DELETE CASCADE,
  CONSTRAINT fk_item_menu FOREIGN KEY (menu_id)
    REFERENCES menu (id) ON DELETE SET NULL,
  CONSTRAINT fk_item_varian FOREIGN KEY (varian_id)
    REFERENCES menu_varian (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
--  DATA AWAL
-- =========================================================

-- 6 kantin default, foto dikosongkan dulu
INSERT INTO kantin (nama, slug, deskripsi, foto, jam_buka, jam_tutup, is_aktif) VALUES
('Kantin 1', 'kantin-1', 'Kantin mahasiswa dengan menu rumahan sehari-hari.', NULL, '07:00:00', '17:00:00', 1),
('Kantin 2', 'kantin-2', 'Pilihan makanan cepat saji dan minuman segar.', NULL, '07:00:00', '17:00:00', 1),
('Kantin 3', 'kantin-3', 'Kantin dengan nuansa santai untuk makan bersama.', NULL, '07:00:00', '17:00:00', 1),
('Kantin 4', 'kantin-4', 'Aneka masakan lokal dan camilan mahasiswa.', NULL, '07:00:00', '17:00:00', 1),
('Kantin 5', 'kantin-5', 'Kantin favorit dengan porsi mengenyangkan.', NULL, '07:00:00', '17:00:00', 1),
('Kantin 6', 'kantin-6', 'Kantin pilihan untuk sarapan dan makan siang.', NULL, '07:00:00', '17:00:00', 1);

-- Akun admin per kantin
-- Username : admin1 s.d. admin6
-- Password : Kantin123!   (WAJIB diganti setelah login pertama)
INSERT INTO users (username, password_hash, nama, role, kantin_id) VALUES
('admin1', '$2y$10$lEOWNHJcHCEVWVj4DZjo5ebHnHxO4ti/7nupGh.3Zjh4HJX9KrRBC', 'Admin Kantin 1', 'admin', 1),
('admin2', '$2y$10$lEOWNHJcHCEVWVj4DZjo5ebHnHxO4ti/7nupGh.3Zjh4HJX9KrRBC', 'Admin Kantin 2', 'admin', 2),
('admin3', '$2y$10$lEOWNHJcHCEVWVj4DZjo5ebHnHxO4ti/7nupGh.3Zjh4HJX9KrRBC', 'Admin Kantin 3', 'admin', 3),
('admin4', '$2y$10$lEOWNHJcHCEVWVj4DZjo5ebHnHxO4ti/7nupGh.3Zjh4HJX9KrRBC', 'Admin Kantin 4', 'admin', 4),
('admin5', '$2y$10$lEOWNHJcHCEVWVj4DZjo5ebHnHxO4ti/7nupGh.3Zjh4HJX9KrRBC', 'Admin Kantin 5', 'admin', 5),
('admin6', '$2y$10$lEOWNHJcHCEVWVj4DZjo5ebHnHxO4ti/7nupGh.3Zjh4HJX9KrRBC', 'Admin Kantin 6', 'admin', 6);

-- Menu & varian sengaja dikosongkan.
-- Silakan login sebagai admin lalu tambahkan menu.

-- =========================================================
--  Selesai
-- =========================================================
