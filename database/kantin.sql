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
  kantin VARCHAR(50) NOT NULL,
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
  kantin VARCHAR(50) NOT NULL DEFAULT 'Kantin 1',
  total INT NOT NULL DEFAULT 0,
  status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diupdate_pada DATETIME NULL DEFAULT NULL
);

CREATE TABLE pesanan_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  nama_menu VARCHAR(100) NOT NULL,
  harga INT NOT NULL DEFAULT 0,
  qty INT NOT NULL DEFAULT 1,
  subtotal INT NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
);

-- Akun admin per kantin (demo: username kantin1..kantin6, password kantin123)
-- Tiap akun hanya bisa login dan mengelola kantinnya sendiri.
INSERT INTO admin (nama, username, password, kantin) VALUES
('Ibu Kantin 1', 'kantin1', '$2y$10$40qZjvVU4Ohl.AcouGan4e5dLMV/ElQtmrtlFDcodxRnqcM56y7H6', 'Kantin 1'),
('Ibu Kantin 2', 'kantin2', '$2y$10$nWxTtF4SkSsENY4Fs3Ms6.t8/0tyyxnGOsYrkiWbzDxVzqSE4sTTW', 'Kantin 2'),
('Ibu Kantin 3', 'kantin3', '$2y$10$ZCNHmuez/TcBT5BotlOyFOxt4MGgyW2izn.5gHWoOpsIn5jMMIfPu', 'Kantin 3'),
('Ibu Kantin 4', 'kantin4', '$2y$10$ejGRTtQPTBoGSmtqLU1KPeV/OVQGRPG0G6xeIPInO1S8Nn0p1LeTO', 'Kantin 4'),
('Ibu Kantin 5', 'kantin5', '$2y$10$MTaolsFBXeL7LwV6LZnGA.Wxoa.wAG7/Z92s804f2DMZfyDUzloVe', 'Kantin 5'),
('Ibu Kantin 6', 'kantin6', '$2y$10$6IBrp74H1wfUTtY4BjnOsOV6K5duzQvunxCxPLDr58jsxTr2MLNEC', 'Kantin 6');

-- Menu lengkap: Kantin 1 - 6, masing-masing 6 menu (3 Makanan + 3 Minuman), semua berbeda
INSERT INTO menu (kantin, nama_menu, deskripsi, harga, kategori, gambar) VALUES
-- Kantin 1
('Kantin 1', 'Nasi Goreng Spesial', 'Nasi goreng telur dengan ayam dan lalapan.', 16000, 'Makanan', 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=600&h=400&fit=crop'),
('Kantin 1', 'Ayam Geprek Sambal', 'Ayam goreng geprek sambal + nasi hangat.', 18000, 'Makanan', 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?w=600&h=400&fit=crop'),
('Kantin 1', 'Mie Goreng Telur', 'Mie goreng dengan telur dan sayuran.', 14000, 'Makanan', 'https://images.unsplash.com/photo-1526318896980-cf78c088247c?w=600&h=400&fit=crop'),
('Kantin 1', 'Es Teh Manis', 'Teh manis dingin yang menyegarkan.', 5000, 'Minuman', 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=600&h=400&fit=crop'),
('Kantin 1', 'Es Jeruk Peras', 'Jeruk peras asli dengan es batu.', 6000, 'Minuman', 'https://images.unsplash.com/photo-1613478223719-2ab802602423?w=600&h=400&fit=crop'),
('Kantin 1', 'Kopi Hitam Panas', 'Kopi hitam klasik diseduh hangat.', 8000, 'Minuman', 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=600&h=400&fit=crop'),
-- Kantin 2
('Kantin 2', 'Mie Ayam Pangsit', 'Mie ayam dengan pangsit goreng dan bakso.', 14000, 'Makanan', 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=400&fit=crop'),
('Kantin 2', 'Bakso Sapi Kuah', 'Bakso sapi kuah hangat dengan mie.', 15000, 'Makanan', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=600&h=400&fit=crop'),
('Kantin 2', 'Penyetan Ayam', 'Ayam goreng dengan sambal penyet + nasi.', 17000, 'Makanan', 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=600&h=400&fit=crop'),
('Kantin 2', 'Es Kopi Susu', 'Kopi susu gula aren dingin.', 12000, 'Minuman', 'https://images.unsplash.com/photo-1541167760496-1628856ab772?w=600&h=400&fit=crop'),
('Kantin 2', 'Es Lemon Tea', 'Teh lemon dingin asam segar.', 7000, 'Minuman', 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=600&h=400&fit=crop'),
('Kantin 2', 'Jus Alpukat', 'Alpukat blender dengan susu kental manis.', 13000, 'Minuman', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=600&h=400&fit=crop'),
-- Kantin 3
('Kantin 3', 'Roti Bakar Coklat', 'Roti bakar dengan coklat lumer.', 10000, 'Makanan', 'https://images.unsplash.com/photo-1484723091739-30a097e8f929?w=600&h=400&fit=crop'),
('Kantin 3', 'Nasi Lemak Ayam', 'Nasi lemak dengan ayam goreng dan sambal.', 16000, 'Makanan', 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=600&h=400&fit=crop'),
('Kantin 3', 'Bubur Ayam Kampung', 'Bubur ayam dengan cakranegara dan kerupuk.', 13000, 'Makanan', 'https://images.unsplash.com/photo-1547592180-85f173990554?w=600&h=400&fit=crop'),
('Kantin 3', 'Kopi Susu Panas', 'Kopi tubruk dengan susu hangat.', 10000, 'Minuman', 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=600&h=400&fit=crop'),
('Kantin 3', 'Teh Tarik', 'Teh tarik hangat khas kantin.', 9000, 'Minuman', 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?w=600&h=400&fit=crop'),
('Kantin 3', 'Es Cendol Durian', 'Cendol santan dengan durian.', 12000, 'Minuman', 'https://images.unsplash.com/photo-1551024709-8f23befc6f87?w=600&h=400&fit=crop'),
-- Kantin 4
('Kantin 4', 'Nasi Campur Ayam', 'Nasi dengan ayam bakar dan lauk pilihan.', 16000, 'Makanan', 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=600&h=400&fit=crop'),
('Kantin 4', 'Nasi Padang Rendang', 'Nasi hangat dengan rendang sapi dan sambal.', 22000, 'Makanan', 'https://images.unsplash.com/photo-1544025162-d76694265947?w=600&h=400&fit=crop'),
('Kantin 4', 'Nasi Gudeg Jogja', 'Gudeg, ayam opor, dan sambal goreng krecek.', 17000, 'Makanan', 'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=600&h=400&fit=crop'),
('Kantin 4', 'Es Teh Tawar', 'Teh tawar dingin tanpa gula.', 4000, 'Minuman', 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=600&h=400&fit=crop'),
('Kantin 4', 'Es Welogak', 'Teh dingin dengan jahe dan jeruk nipis.', 7000, 'Minuman', 'https://images.unsplash.com/photo-1536935338788-846bb9981813?w=600&h=400&fit=crop'),
('Kantin 4', 'Soda Gembira', 'Soda dingin dengan susu dan sirup.', 9000, 'Minuman', 'https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?w=600&h=400&fit=crop'),
-- Kantin 5
('Kantin 5', 'Mie Rebus Bakso', 'Mie rebus dengan bakso dan pangsit.', 14000, 'Makanan', 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=600&h=400&fit=crop'),
('Kantin 5', 'Mie Ayam Jamur', 'Mie ayam dengan tumis jamur tiram.', 15000, 'Makanan', 'https://images.unsplash.com/photo-1559847844-5315695dadae?w=600&h=400&fit=crop'),
('Kantin 5', 'Soto Mie Bogor', 'Soto mie dengan risol dan bakso.', 16000, 'Makanan', 'https://images.unsplash.com/photo-1572656631137-7935297eff55?w=600&h=400&fit=crop'),
('Kantin 5', 'Es Mambo', 'Es mambo sirup dengan rasa coconut.', 5000, 'Minuman', 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=600&h=400&fit=crop'),
('Kantin 5', 'Es Kacang Hijau', 'Kacang hijau dimasak santan dan es.', 8000, 'Minuman', 'https://images.unsplash.com/photo-1563636619-e9143da7973b?w=600&h=400&fit=crop'),
('Kantin 5', 'Jus Mangga', 'Mangga segar diblender tanpa gula tambahan.', 12000, 'Minuman', 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?w=600&h=400&fit=crop'),
-- Kantin 6
('Kantin 6', 'Ayam Bakar Madu', 'Ayam bakar madu dengan nasi dan lalapan.', 20000, 'Makanan', 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?w=600&h=400&fit=crop'),
('Kantin 6', 'Soto Ayam Lamongan', 'Soto ayam dengan soun, telur, dan kerupuk.', 15000, 'Makanan', 'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?w=600&h=400&fit=crop'),
('Kantin 6', 'Nasi Uduk Komplit', 'Nasi uduk, ayam goreng, tempe, dan sambal.', 17000, 'Makanan', 'https://images.unsplash.com/photo-1562967914-608f82629710?w=600&h=400&fit=crop'),
('Kantin 6', 'Es Coklat Susu', 'Minuman coklat susu dingin.', 10000, 'Minuman', 'https://images.unsplash.com/photo-1560963689-b5682b6440f8?w=600&h=400&fit=crop'),
('Kantin 6', 'Yakult Es', 'Yakult dingin dengan perasan lemon.', 6000, 'Minuman', 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?w=600&h=400&fit=crop'),
('Kantin 6', 'Air Mineral', 'Air putih kemasan dingin.', 4000, 'Minuman', 'https://images.unsplash.com/photo-1558857563-b371033873b8?w=600&h=400&fit=crop');
