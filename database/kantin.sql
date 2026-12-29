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
('Kantin 1', 'Nasi Goreng Spesial', 'Nasi goreng telur dengan ayam dan lalapan.', 16000, 'Makanan', 'nasi-goreng-spesial.jpg'),
('Kantin 1', 'Ayam Geprek Sambal', 'Ayam goreng geprek sambal + nasi hangat.', 18000, 'Makanan', 'ayam-geprek-sambal.jpg'),
('Kantin 1', 'Mie Goreng Telur', 'Mie goreng dengan telur dan sayuran.', 14000, 'Makanan', 'mie-goreng-telur.jpg'),
('Kantin 1', 'Es Teh Manis', 'Teh manis dingin yang menyegarkan.', 5000, 'Minuman', 'es-teh-manis.jpg'),
('Kantin 1', 'Es Jeruk Peras', 'Jeruk peras asli dengan es batu.', 6000, 'Minuman', 'es-jeruk-peras.jpg'),
('Kantin 1', 'Kopi Hitam Panas', 'Kopi hitam klasik diseduh hangat.', 8000, 'Minuman', 'kopi-hitam-panas.jpg'),
-- Kantin 2
('Kantin 2', 'Mie Ayam Pangsit', 'Mie ayam dengan pangsit goreng dan bakso.', 14000, 'Makanan', 'mie-ayam-pangsit.jpg'),
('Kantin 2', 'Bakso Sapi Kuah', 'Bakso sapi kuah hangat dengan mie.', 15000, 'Makanan', 'bakso-sapi-kuah.jpg'),
('Kantin 2', 'Penyetan Ayam', 'Ayam goreng dengan sambal penyet + nasi.', 17000, 'Makanan', 'penyetan-ayam.jpg'),
('Kantin 2', 'Es Kopi Susu', 'Kopi susu gula aren dingin.', 12000, 'Minuman', 'es-kopi-susu.jpg'),
('Kantin 2', 'Es Lemon Tea', 'Teh lemon dingin asam segar.', 7000, 'Minuman', 'es-lemon-tea.jpg'),
('Kantin 2', 'Jus Alpukat', 'Alpukat blender dengan susu kental manis.', 13000, 'Minuman', 'jus-alpukat.jpg'),
-- Kantin 3
('Kantin 3', 'Roti Bakar Coklat', 'Roti bakar dengan coklat lumer.', 10000, 'Makanan', 'roti-bakar-coklat.jpg'),
('Kantin 3', 'Nasi Lemak Ayam', 'Nasi lemak dengan ayam goreng dan sambal.', 16000, 'Makanan', 'nasi-lemak-ayam.jpg'),
('Kantin 3', 'Bubur Ayam Kampung', 'Bubur ayam dengan cakranegara dan kerupuk.', 13000, 'Makanan', 'bubur-ayam-kampung.jpg'),
('Kantin 3', 'Kopi Susu Panas', 'Kopi tubruk dengan susu hangat.', 10000, 'Minuman', 'kopi-susu-panas.jpg'),
('Kantin 3', 'Teh Tarik', 'Teh tarik hangat khas kantin.', 9000, 'Minuman', 'teh-tarik.jpg'),
('Kantin 3', 'Es Cendol Durian', 'Cendol santan dengan durian.', 12000, 'Minuman', 'es-cendol-durian.jpg'),
-- Kantin 4
('Kantin 4', 'Nasi Campur Ayam', 'Nasi dengan ayam bakar dan lauk pilihan.', 16000, 'Makanan', 'nasi-campur-ayam.jpg'),
('Kantin 4', 'Nasi Padang Rendang', 'Nasi hangat dengan rendang sapi dan sambal.', 22000, 'Makanan', 'nasi-padang-rendang.jpg'),
('Kantin 4', 'Nasi Gudeg Jogja', 'Gudeg, ayam opor, dan sambal goreng krecek.', 17000, 'Makanan', 'nasi-gudeg-jogja.jpg'),
('Kantin 4', 'Es Teh Tawar', 'Teh tawar dingin tanpa gula.', 4000, 'Minuman', 'es-teh-tawar.jpg'),
('Kantin 4', 'Es Welogak', 'Teh dingin dengan jahe dan jeruk nipis.', 7000, 'Minuman', 'es-welogak.jpg'),
('Kantin 4', 'Soda Gembira', 'Soda dingin dengan susu dan sirup.', 9000, 'Minuman', 'soda-gembira.jpg'),
-- Kantin 5
('Kantin 5', 'Mie Rebus Bakso', 'Mie rebus dengan bakso dan pangsit.', 14000, 'Makanan', 'mie-rebus-bakso.jpg'),
('Kantin 5', 'Mie Ayam Jamur', 'Mie ayam dengan tumis jamur tiram.', 15000, 'Makanan', 'mie-ayam-jamur.jpg'),
('Kantin 5', 'Soto Mie Bogor', 'Soto mie dengan risol dan bakso.', 16000, 'Makanan', 'soto-mie-bogor.jpg'),
('Kantin 5', 'Es Mambo', 'Es mambo sirup dengan rasa coconut.', 5000, 'Minuman', 'es-mambo.jpg'),
('Kantin 5', 'Es Kacang Hijau', 'Kacang hijau dimasak santan dan es.', 8000, 'Minuman', 'es-kacang-hijau.jpg'),
('Kantin 5', 'Jus Mangga', 'Mangga segar diblender tanpa gula tambahan.', 12000, 'Minuman', 'jus-mangga.jpg'),
-- Kantin 6
('Kantin 6', 'Ayam Bakar Madu', 'Ayam bakar madu dengan nasi dan lalapan.', 20000, 'Makanan', 'ayam-bakar-madu.jpg'),
('Kantin 6', 'Soto Ayam Lamongan', 'Soto ayam dengan soun, telur, dan kerupuk.', 15000, 'Makanan', 'soto-ayam-lamongan.jpg'),
('Kantin 6', 'Nasi Uduk Komplit', 'Nasi uduk, ayam goreng, tempe, dan sambal.', 17000, 'Makanan', 'nasi-uduk-komplit.jpg'),
('Kantin 6', 'Es Coklat Susu', 'Minuman coklat susu dingin.', 10000, 'Minuman', 'es-coklat-susu.jpg'),
('Kantin 6', 'Yakult Es', 'Yakult dingin dengan perasan lemon.', 6000, 'Minuman', 'yakult-es.jpg'),
('Kantin 6', 'Air Mineral', 'Air putih kemasan dingin.', 4000, 'Minuman', 'air-mineral.jpg');
