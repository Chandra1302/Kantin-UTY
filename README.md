# KANTIN UTY

Aplikasi web sederhana untuk daftar menu, pemesanan, dan pengelolaan kantin (**PHP native + MySQL + HTML/CSS**, tanpa file JavaScript).

## Fitur Utama
- Halaman beranda (`index.html`), daftar kantin (`kantin.html`), menu lengkap (`menu.php`), dan daftar pesanan (`pesanan.php`).
- **Menu lengkap**: 6 kantin × 6 menu (3 makanan + 3 minuman), seluruh 36 nama menu berbeda.
- **Foto lokal**: `menu.gambar` di database hanya menyimpan **nama file foto** (mis. `ayam-geprek-sambal.jpg`). Foto disimpan di folder `img/` (seperti `img/UTY.jpeg`) dan di HTML dipanggil lewat `src="img/namafile.jpg"`.
- **Keranjang PHP session (tanpa JS)**:
  - Tombol **Pesan** membuka popup murni HTML/CSS (`:target`), isi jumlah lalu submit form ke PHP.
  - Panel pesanan di samping menu membaca `$_SESSION['cart']` (tambah/kurang/hapus lewat link PHP).
  - Klik **Kirim Pesanan** (form POST) langsung menyimpan ke MySQL; pesanan otomatis dipisah per kantin.
- **Login admin per kantin**: pilih Kantin + username + password. Akun Ibu Kantin 1 hanya bisa login di Kantin 1 dan hanya dapat mengedit menu serta memproses pesanan Kantin 1.
- **Status pemesanan**: `Menunggu → Diterima → Diproses → Selesai`.
  - Admin kantin: tombol Terima / Proses / Selesaikan untuk pesanan kantinnya.
  - User: `pesanan.php` menampilkan keterangan kantin di bawah tanggal dan status di samping nama pemesan. Halaman diperbarui otomatis memakai `<meta http-equiv="refresh" content="10">` (HTML murni).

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
- `index.html`, `kantin.html` — halaman statis
- `menu.php` — daftar menu + popup `:target` + keranjang session + simpan pesanan (PHP native)
- `pesanan.php` — daftar pesanan + status + meta refresh (PHP native); `pesanan.html` hanya redirect ke `pesanan.php`
- `admin/` — login, registrasi, logout, dashboard CRUD menu + status pesanan per kantin
- `api/db.php` — koneksi DB MySQLi pusat (`api/simpan_pesanan.php` & `api/list_pesanan.php` tetap tersedia sebagai endpoint PHP native)
- `CSS/style.css` — styling termasuk modal `:target` dan badge status
- `database/kantin.sql` — skema database + 6 akun demo + 36 menu
- `img/` — semua foto menu lokal + `UTY.jpeg`

## Cara Menjalankan (XAMPP)
1. Letakkan folder di `C:\xampp\htdocs\KANTIN`.
2. Jalankan **Apache** dan **MySQL**.
3. Import `database/kantin.sql` (phpMyAdmin atau command line MySQL).
4. Buka `http://localhost/KANTIN/menu.php`.

> Koneksi DB ada di `api/db.php` (default XAMPP: `root`, password kosong, database `kantin_uty`).

## Cara Menambah Menu dengan Foto
1. Taruh file foto ke folder `img/`, contoh `img/soto-special.jpg`.
2. Di dashboard admin, isi kolom **Nama File Foto** dengan `soto-special.jpg` (bukan link).
3. Di HTML akan otomatis tampil sebagai `img/soto-special.jpg`.
