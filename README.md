# KANTIN UTY

Aplikasi web sederhana untuk daftar menu kantin dan pemesanan (PHP native + MySQL + HTML/CSS/JS basic).

## Fitur
- Halaman beranda, daftar kantin, menu, dan daftar pesanan.
- Panel **Pesanan** di samping daftar menu.
- Popup konfirmasi saat klik **Pesan** (isi jumlah pesanan).
- Simpan pesanan ke database MySQL (atas nama + item + total).
- Halaman **Pesanan** menampilkan list pesanan dari database.

## Struktur
- `index.html` - beranda
- `kantin.html` - daftar kantin
- `menu.html` - daftar menu + keranjang/pesanan
- `pesanan.html` - daftar pesanan masuk
- `CSS/style.css` - styling basic
- `JS/app.js` - logika keranjang, popup, kirim pesanan (fetch API)
- `api/db.php` - koneksi database
- `api/simpan_pesanan.php` - simpan pesanan
- `api/list_pesanan.php` - ambil daftar pesanan
- `database/kantin.sql` - struktur database

## Cara Menjalankan (XAMPP)
1. Letakkan folder di `C:\xampp\htdocs\KANTIN`.
2. Jalankan **Apache** dan **MySQL** di XAMPP.
3. Buat/import database:
   - buka phpMyAdmin -> import file `database/kantin.sql`
   - atau jalankan isi `database/kantin.sql` di SQL tab.
4. Buka `http://localhost/KANTIN/menu.html`.

> Koneksi database ada di `api/db.php` (default XAMPP: user `root`, password kosong, db `kantin_uty`).

## Cara Edit Menu Manual
Edit `menu.html`, salin blok ini di dalam `.menu-grid`:

```html
<div class="card menu-card" data-nama="Nama Menu" data-harga="10000">
  <span class="badge">Makanan</span>
  <h3>Nama Menu</h3>
  <p>Deskripsi menu.</p>
  <p class="price">Rp 10.000</p>
  <button type="button" class="btn btn-pesan">Pesan</button>
</div>
```

Wajib isi `data-nama` dan `data-harga` (angka saja, tanpa titik).
