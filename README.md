# KANTIN UTY

Aplikasi web sederhana untuk daftar menu, pemesanan, dan pengelolaan kantin (PHP native + MySQL + HTML/CSS/JS basic).

## Fitur Utama
- Halaman beranda, daftar kantin, menu lengkap (Kantin 1–6), dan daftar pesanan.
- **Menu lengkap**: 6 kantin × 6 menu (3 makanan + 3 minuman), seluruh nama menu berbeda.
- **Keranjang & popup jumlah** di samping daftar menu; pesanan otomatis dipisah per kantin.
- **Login admin per kantin**: pilih Kantin + username + password. Akun Ibu Kantin 1 hanya bisa login di Kantin 1 dan hanya dapat mengedit menu serta memproses pesanan Kantin 1.
- **Status pemesanan**: `Menunggu → Diterima → Diproses → Selesai`.
  - Admin kantin: tombol Terima / Proses / Selesaikan untuk pesanan kantinnya.
  - User: halaman Pesanan menampilkan keterangan kantin di bawah tanggal, status di samping nama pemesan, dan diperbarui otomatis.

## Akun Demo Admin
Pilih kantin yang sesuai di form login (`admin/login.php`):

| Kantin | Username | Password |
|---|---|---|
| Kantin 1 | `kantin1` | `kantin123` |
| Kantin 2 | `kantin2` | `kantin123` |
| Kantin 3 | `kantin3` | `kantin123` |
| Kantin 4 | `kantin4` | `kantin123` |
| Kantin 5 | `kantin5` | `kantin123` |
| Kantin 6 | `kantin6` | `kantin123` |

Registrasi admin (`admin/register.php`) juga mewajibkan pemilihan kantin.

## Struktur Singkat
- `index.html`, `kantin.html`, `menu.php`, `pesanan.html` — halaman publik
- `admin/` — login, registrasi, logout, dashboard CRUD menu + status pesanan per kantin
- `api/db.php`, `api/simpan_pesanan.php`, `api/list_pesanan.php` — koneksi DB & API JSON
- `JS/app.js`, `CSS/style.css`, `database/kantin.sql`, `img/UTY.jpeg`

## Cara Menjalankan (XAMPP)
1. Letakkan folder di `C:\xampp\htdocs\KANTIN`.
2. Jalankan **Apache** dan **MySQL**.
3. Import `database/kantin.sql` (phpMyAdmin atau command line MySQL).
4. Buka `http://localhost/KANTIN/menu.php`.

> Koneksi DB ada di `api/db.php` (default XAMPP: `root`, password kosong, database `kantin_uty`).
