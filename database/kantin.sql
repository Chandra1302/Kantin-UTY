-- Database sederhana KANTIN UTY
CREATE DATABASE IF NOT EXISTS kantin_uty CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE kantin_uty;

DROP TABLE IF EXISTS pesanan_item;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS admin;

CREATE TABLE admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kantin VARCHAR(50) NOT NULL,
  nama_menu VARCHAR(100) NOT NULL,
  deskripsi VARCHAR(255) NOT NULL DEFAULT '',
  harga INT NOT NULL DEFAULT 0,
  kategori VARCHAR(20) NOT NULL DEFAULT 'Makanan',
  gambar VARCHAR(255) NOT NULL DEFAULT ''
);

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_pemesan VARCHAR(100) NOT NULL,
  total INT NOT NULL DEFAULT 0,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE pesanan_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  nama_menu VARCHAR(100) NOT NULL,
  harga INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  subtotal INT NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
);

-- Contoh data menu (bisa diedit/hapus dari dashboard admin)
INSERT INTO menu (kantin, nama_menu, deskripsi, harga, kategori, gambar) VALUES
('Kantin 1', 'Nasi Goreng', 'Nasi goreng dengan telur.', 15000, 'Makanan', 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=600&h=400&fit=crop'),
('Kantin 1', 'Ayam Geprek', 'Ayam geprek sambal + nasi.', 18000, 'Makanan', 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?w=600&h=400&fit=crop'),
('Kantin 1', 'Es Teh', 'Es teh manis segar.', 5000, 'Minuman', 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=600&h=400&fit=crop'),
('Kantin 2', 'Mie Ayam', 'Mie ayam pangsit.', 12000, 'Makanan', 'https://images.unsplash.com/photo-1526318896980-cf78c088247c?w=600&h=400&fit=crop'),
('Kantin 2', 'Es Jeruk', 'Jeruk peras segar.', 6000, 'Minuman', 'https://images.unsplash.com/photo-1613478223719-2ab802602423?w=600&h=400&fit=crop'),
('Kantin 3', 'Roti Bakar', 'Roti bakar coklat/keju.', 10000, 'Makanan', 'https://images.unsplash.com/photo-1484723091739-30a097e8f929?w=600&h=400&fit=crop'),
('Kantin 3', 'Kopi Hitam', 'Kopi hitam panas.', 8000, 'Minuman', 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=600&h=400&fit=crop'),
('Kantin 4', 'Nasi Campur', 'Nasi dengan lauk pilihan.', 15000, 'Makanan', 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=600&h=400&fit=crop'),
('Kantin 5', 'Bakso', 'Bakso kuah sapi.', 13000, 'Makanan', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=600&h=400&fit=crop'),
('Kantin 6', 'Soto Ayam', 'Soto ayam + nasi.', 12000, 'Makanan', 'https://images.unsplash.com/photo-1572656631137-7935297eff55?w=600&h=400&fit=crop');
