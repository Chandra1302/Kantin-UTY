# KANTIN UTY

Website statis sederhana untuk daftar kantin dan menu kampus UTY.

## Isi
- `index.html` - halaman beranda
- `kantin.html` - daftar kantin
- `menu.html` - daftar menu per kantin (edit manual di sini)
- `CSS/style.css` - gaya tampilan (basic CSS)

## Cara pakai
1. Buka folder `C:\xampp\htdocs\KANTIN` lewat XAMPP/Apache.
2. Akses `http://localhost/KANTIN/`.

## Edit menu manual
Buka `menu.html` lalu salin blok berikut untuk menambah menu:

```html
<div class="card">
  <span class="badge">Makanan</span>
  <h3>Nama Menu</h3>
  <p>Deskripsi menu.</p>
  <p class="price">Rp 0</p>
</div>
```

Untuk menambah kantin baru, salin satu blok `<section class="section" id="kantin-baru"> ... </section>`.
