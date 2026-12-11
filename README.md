# KANTIN UTY

Aplikasi pemesanan kantin kampus UTY. Pengunjung bisa memesan tanpa login, lalu membayar langsung di kantin. Setiap kantin punya akun admin sendiri dan hanya bisa mengelola kantinnya.

Dibuat dengan **HTML + PHP native + MySQL (XAMPP)** dan tampilan **glassmorphism** memakai foto `FOTO/UTY.jpeg` sebagai background.

---

## Fitur

**Pengunjung (tanpa login)**
- Beranda dengan daftar 6 kantin (`Kantin 1` – `Kantin 6`).
- Halaman menu per kantin: pilih varian (Panas/Dingin untuk minuman, Reguler untuk makanan), atur jumlah, lihat keranjang.
- Satu keranjang hanya untuk satu kantin; pindah kantin otomatis mengosongkan keranjang.
- Konfirmasi pesanan: nama, makan di tempat / bawa pulang, nomor meja, catatan.
- Nomor antrean harian per kantin + kode pesanan (`K1-20260101-001`).
- Lacak status pesanan dengan kode pesanan + nama pemesan.
- Pembayaran dilakukan langsung di kantin.

**Admin (1 akun per kantin)**
- Dashboard ringkasan menu, stok habis, pesanan hari ini, pendapatan lunas.
- CRUD menu + upload foto, harga & stok per varian, aktif/nonaktif menu dan varian.
- Kelola pesanan: ubah status (Menunggu → Diproses → Siap Diambil → Selesai), tandai lunas, batalkan (stok otomatis dikembalikan).
- Ubah password akun sendiri.
- Semua data dibatasi `kantin_id` milik admin yang login.

---

## Cara Install (XAMPP)

1. **Salin folder** `KANTIN` ke `C:\xampp\htdocs\KANTIN`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. **Impor database**:
   - Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih file `database/kantin_uty.sql`, lalu **Go**.
   - Atau lewat terminal:
     ```
     C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\KANTIN\database\kantin_uty.sql
     ```
   File SQL sudah membuat database `kantin_uty`, tabel, 6 kantin, dan 6 akun admin. Daftar menu sengaja dikosongkan agar bisa diisi lewat panel admin.
4. Buka `http://localhost/KANTIN/`.

Jika user/password MySQL berbeda, sesuaikan `config/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'kantin_uty');
define('DB_USER', 'root');
define('DB_PASS', '');
```

---

## Akun Admin Demo

| Username | Password     | Kantin    |
|----------|--------------|-----------|
| admin1   | `Kantin123!` | Kantin 1  |
| admin2   | `Kantin123!` | Kantin 2  |
| admin3   | `Kantin123!` | Kantin 3  |
| admin4   | `Kantin123!` | Kantin 4  |
| admin5   | `Kantin123!` | Kantin 5  |
| admin6   | `Kantin123!` | Kantin 6  |

Login di `login.php`. Setelah login, ganti password melalui menu **Akun** di panel admin.

> Untuk produksi, set `APP_DEBUG` menjadi `false` di `config/config.php`.

---

## Struktur Folder

```
KANTIN/
├── index.php              Beranda + daftar kantin
├── menu.php               Menu & keranjang per kantin
├── keranjang.php          Proses tambah/ubah/hapus keranjang
├── konfirmasi.php         Form data pemesan
├── proses_pesanan.php     Simpan pesanan + kurangi stok (transaksi)
├── sukses.php             Halaman pesanan berhasil
├── pesanan.php            Lacak pesanan pengunjung
├── login.php / logout.php Autentikasi admin
├── 404.php                Halaman tidak ditemukan
├── admin/                 Panel admin per kantin
│   ├── index.php          Dashboard
│   ├── menu.php           Daftar menu
│   ├── menu_form.php      Tambah/ubah menu + varian + foto
│   ├── pesanan.php        Daftar & detail pesanan
│   ├── profil.php         Ubah password
│   ├── _header.php        Layout atas admin
│   └── _footer.php        Layout bawah admin
├── config/                Konfigurasi & koneksi PDO
├── includes/              Helper, auth, keranjang, header/footer
├── CSS/Style.css          Tema glassmorphism
├── JS/app.js              Navigasi, stepper, varian, konfirmasi
├── FOTO/UTY.jpeg          Background
├── FOTO/menu/             Upload foto menu
├── FOTO/kantin/           Foto kantin (opsional)
└── database/kantin_uty.sql
```

---

## Catatan Teknis

- **Varian**: disimpan di tabel `menu_varian` (`Panas`, `Dingin`, `Reguler`). Harga dan stok bisa berbeda per varian.
- **Antrean**: nomor per kantin per hari, dibuat di dalam transaksi dengan `SELECT ... FOR UPDATE` agar tidak bentrok.
- **Stok**: dikurangi saat pesanan dibuat dan dikembalikan saat pesanan dibatalkan admin.
- **Keamanan**: password admin di-hash `password_hash`, form memakai CSRF token, query memakai prepared statement, dan setiap aksi admin diperiksa terhadap `kantin_id`.
- **Upload foto**: maksimal 2 MB (JPG/PNG/WEBP/GIF), disimpan ke `FOTO/menu/`.
