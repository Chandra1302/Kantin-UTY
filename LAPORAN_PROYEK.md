# Laporan Proyek KANTIN UTY

## 1. Ringkasan
KANTIN UTY adalah aplikasi web sederhana untuk melihat daftar kantin/menu dan melakukan pemesanan makanan/minuman di lingkungan kampus. Aplikasi ini dibuat dengan **HTML, CSS, JavaScript, PHP native, dan MySQL** (tanpa framework) agar struktur kode mudah dipahami dan mudah dikembangkan.

### Fitur utama
- Halaman beranda (dengan background foto UTY), daftar kantin, menu, dan daftar pesanan.
- Pemesanan dari halaman menu: pilih menu, popup jumlah, keranjang samping, input nama pemesan, simpan ke database.
- Halaman daftar pesanan menampilkan pesanan yang tersimpan di database.
- Login & registrasi admin kantin.
- Dashboard admin dengan CRUD menu (tambah, lihat, edit, hapus).
- Gambar menu memakai link URL/path (contoh sample dari Unsplash).

### Catatan transparansi
Estimasi penggunaan bantuan AI dalam pengerjaan proyek ini: **< 35%**. Struktur coding, alur koneksi PHP-MySQL, dan logika JavaScript dibuat sederhana agar mudah dipelajari dan dikembangkan kembali secara manual.

---

## 2. Struktur Folder

```text
KANTIN/
├── admin/
│   ├── auth.php            # Session + cek login admin + helper escape HTML
│   ├── index.php           # Dashboard admin + CRUD menu
│   ├── login.php           # Form login admin
│   ├── logout.php          # Logout admin (hapus session)
│   └── register.php        # Registrasi admin kantin
├── api/
│   ├── db.php              # Koneksi database MySQL (mysqli)
│   ├── list_pesanan.php    # API ambil daftar pesanan (JSON)
│   └── simpan_pesanan.php  # API simpan pesanan (JSON)
├── CSS/
│   └── style.css           # Styling seluruh halaman (CSS dasar)
├── database/
│   └── kantin.sql          # Struktur database + sample data menu
├── img/
│   └── UTY.jpeg            # Foto background khusus halaman beranda
├── JS/
│   └── app.js              # Logika keranjang, popup, qty, kirim/load pesanan
├── index.html              # Beranda (hero foto UTY)
├── kantin.html             # Daftar kantin
├── menu.php                # Menu publik (ambil dari DB) + keranjang/popup
├── menu.html               # Redirect ke menu.php (kompatibilitas link lama)
├── pesanan.html            # Daftar pesanan dari database
├── .gitignore
├── README.md
└── LAPORAN_PROYEK.md
```

---

## 3. Teknologi yang Digunakan
- **Frontend**: HTML, CSS dasar, JavaScript (vanilla), Fetch API.
- **Backend**: PHP native (`mysqli`, `session`, `password_hash`, `password_verify`).
- **Database**: MySQL / MariaDB.
- **Server lokal**: XAMPP (Apache + MySQL).

Alasan pemilihan: native PHP/JS/CSS membuat alur mudah ditelusuri (form -> PHP -> SQL -> tampil kembali) tanpa dependensi framework.

---

## 4. Cara Menjalankan (XAMPP)
1. Letakkan folder proyek di `C:\xampp\htdocs\KANTIN`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP.
3. Import database:
   - buka `phpMyAdmin`
   - import file `database/kantin.sql`
4. Pastikan konfigurasi DB di `api/db.php` sesuai (default XAMPP):
   - host: `127.0.0.1`
   - user: `root`
   - password: *(kosong)*
   - database: `kantin_uty`
5. Buka di browser:
   - Beranda: `http://localhost/KANTIN/index.html`
   - Menu: `http://localhost/KANTIN/menu.php`
   - Pesanan: `http://localhost/KANTIN/pesanan.html`
   - Login admin: `http://localhost/KANTIN/admin/login.php`
   - Registrasi admin: `http://localhost/KANTIN/admin/register.php`

---

## 5. Perancangan Database

### 5.1 Tabel
1. **admin**
   - Menyimpan akun admin kantin.
   - Kolom: `id`, `nama`, `username` (unik), `password` (hash), `dibuat_pada`.

2. **menu**
   - Menyimpan data menu yang dikelola admin dan ditampilkan ke user.
   - Kolom: `id`, `kantin`, `nama_menu`, `deskripsi`, `harga`, `kategori`, `gambar`.

3. **pesanan**
   - Menyimpan header pesanan.
   - Kolom: `id`, `nama_pemesan`, `total`, `tanggal`.

4. **pesanan_item**
   - Menyimpan detail item pesanan.
   - Kolom: `id`, `pesanan_id` (FK ke pesanan), `nama_menu`, `harga`, `qty`, `subtotal`.

### 5.2 ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    ADMIN {
        int id PK
        varchar nama
        varchar username
        varchar password
        datetime dibuat_pada
    }

    MENU {
        int id PK
        varchar kantin
        varchar nama_menu
        varchar deskripsi
        int harga
        varchar kategori
        varchar gambar
    }

    PESANAN {
        int id PK
        varchar nama_pemesan
        int total
        datetime tanggal
    }

    PESANAN_ITEM {
        int id PK
        int pesanan_id FK
        varchar nama_menu
        int harga
        int qty
        int subtotal
    }

    PESANAN ||--o{ PESANAN_ITEM : memiliki
```

Catatan desain: item pesanan disalin ke `pesanan_item` (nama/harga/qty/subtotal) saat checkout agar riwayat pesanan tetap konsisten walau data menu berubah.

---

## 6. Use Case Diagram

```mermaid
flowchart LR
    U[User / Mahasiswa]
    A[Admin Kantin]

    subgraph SISTEM[Sistem Web KANTIN UTY]
        UC1((Lihat beranda))
        UC2((Lihat daftar kantin))
        UC3((Lihat menu))
        UC4((Pilih menu dan jumlah))
        UC5((Kirim pesanan))
        UC6((Lihat daftar pesanan))
        UC7((Registrasi admin))
        UC8((Login admin))
        UC9((Kelola menu / CRUD))
        UC10((Logout admin))
    end

    U --> UC1
    U --> UC2
    U --> UC3
    U --> UC4
    U --> UC5
    U --> UC6

    A --> UC7
    A --> UC8
    A --> UC9
    A --> UC10

    UC4 -. include .-> UC5
    UC8 -. prerequisite .-> UC9
```

### 6.1 Deskripsi Use Case

| No | Aktor | Use Case | Deskripsi singkat |
|---|---|---|---|
| 1 | User | Lihat beranda | User membuka halaman utama KANTIN UTY. |
| 2 | User | Lihat daftar kantin | User melihat daftar kantin yang tersedia. |
| 3 | User | Lihat menu | User melihat menu per kantin (gambar, nama, deskripsi, harga). |
| 4 | User | Pilih menu dan jumlah | User klik **Pesan**, lalu memilih jumlah pada popup. |
| 5 | User | Kirim pesanan | User isi nama pemesan dan kirim pesanan ke database. |
| 6 | User | Lihat daftar pesanan | User melihat riwayat/pesanan yang sudah masuk. |
| 7 | Admin | Registrasi admin | Admin membuat akun baru. |
| 8 | Admin | Login admin | Admin masuk ke dashboard. |
| 9 | Admin | Kelola menu (CRUD) | Admin tambah/lihat/edit/hapus data menu. |
| 10 | Admin | Logout admin | Admin keluar dari sesi. |

---

## 7. Alur Sistem (Flow)

### 7.1 Alur User Memesan

```mermaid
flowchart TD
    A[User buka menu.php] --> B[Lihat daftar menu per kantin]
    B --> C[Klik tombol Pesan]
    C --> D[Popup muncul: pilih jumlah]
    D --> E[Klik Tambah ke Pesanan]
    E --> F[Item masuk ke keranjang samping]
    F --> G{Tambah menu lain?}
    G -- Ya --> B
    G -- Tidak --> H[Isi nama pemesan]
    H --> I[Klik Kirim Pesanan]
    I --> J[JS app.js kirim JSON ke api/simpan_pesanan.php]
    J --> K{Validasi server OK?}
    K -- Tidak --> L[Tampilkan pesan error]
    K -- Ya --> M[Simpan ke tabel pesanan & pesanan_item]
    M --> N[API balas sukses + id pesanan]
    N --> O[Keranjang dikosongkan & tampil status sukses]
    O --> P[User/Admin bisa lihat di pesanan.html]
```

### 7.2 Alur Admin (Login + CRUD)

```mermaid
flowchart TD
    A[Admin buka admin/login.php] --> B{Sudah punya akun?}
    B -- Belum --> C[Buka admin/register.php]
    C --> D[Isi nama, username, password]
    D --> E[password_hash lalu simpan ke tabel admin]
    E --> A
    B -- Sudah --> F[Input username & password]
    F --> G{password_verify valid?}
    G -- Tidak --> H[Tampilkan pesan error]
    G -- Ya --> I[Set session admin]
    I --> J[Masuk admin/index.php]
    J --> K{Aksi}
    K -- Tambah --> L[INSERT menu]
    K -- Edit --> M[UPDATE menu]
    K -- Hapus --> N[DELETE menu]
    K -- Lihat --> O[SELECT menu]
    L --> P[Data tampil di dashboard & menu.php]
    M --> P
    N --> P
    O --> P
    J --> Q[Logout]
    Q --> R[Session dihancurkan]
    R --> A
```

### 7.3 Alur Data (Ringkas)

```mermaid
flowchart LR
    Browser[Browser User/Admin] -->|HTTP Request| PHP[PHP Native]
    PHP -->|SQL Query mysqli| DB[(MySQL kantin_uty)]
    DB -->|Hasil query| PHP
    PHP -->|HTML / JSON| Browser
    Browser -->|Fetch JSON| API[api/simpan_pesanan.php / api/list_pesanan.php]
    API --> DB
```

---

## 8. Penjelasan Detail Per File

### 8.1 Halaman publik
- **`index.html`**: Beranda. Hero menggunakan background foto `img/UTY.jpeg` (hanya halaman ini). Ada CTA ke menu/pesanan, cara pesan, dan catatan transparansi AI < 35%.
- **`kantin.html`**: Daftar kantin statis (card) + link ke section kantin di menu.
- **`menu.php`**: Mengambil data menu dari tabel `menu`, mengelompokkan per kantin, menampilkan gambar menu (URL/path), tombol Pesan, popup jumlah, panel keranjang, input nama pemesan.
- **`menu.html`**: Redirect ke `menu.php` agar URL lama tetap bisa dipakai.
- **`pesanan.html`**: Memanggil `api/list_pesanan.php` lewat JS untuk menampilkan daftar pesanan.

### 8.2 Admin
- **`admin/auth.php`**: mulai session, include koneksi DB, cek login (`require_admin()`), fungsi escape `e()`.
- **`admin/register.php`**: validasi form, cek username unik, simpan admin dengan `password_hash()`.
- **`admin/login.php`**: validasi login, cek password dengan `password_verify()`, set session.
- **`admin/index.php`**: dashboard CRUD menu (INSERT/SELECT/UPDATE/DELETE) dengan prepared statement.
- **`admin/logout.php`**: `session_destroy()` lalu redirect ke login.

### 8.3 API / backend
- **`api/db.php`**: koneksi `mysqli`, set charset utf8mb4, helper `json_out()`.
- **`api/simpan_pesanan.php`**: terima JSON pesanan, validasi, hitung total, simpan transaksi ke `pesanan` + `pesanan_item`.
- **`api/list_pesanan.php`**: ambil pesanan terbaru + itemnya, kembalikan JSON.

### 8.4 Frontend asset
- **`JS/app.js`**: state keranjang (`cart`), render cart, popup qty, kirim pesanan (`fetch` POST JSON), load riwayat (`fetch` GET).
- **`CSS/style.css`**: styling dasar hijau/emas; layout menu+cart; modal popup; tampilan admin; hero beranda dengan foto.

### 8.5 Data/gambar
- **`database/kantin.sql`**: skema DB + sample menu/gambar.
- **`img/UTY.jpeg`**: background beranda.

---

## 9. Keamanan dan Validasi (Dasar)
- Password admin tidak disimpan plain text (pakai hash).
- Session digunakan untuk membatasi akses dashboard admin.
- Prepared statement dipakai untuk query data input (login/register/CRUD/simpan pesanan).
- Escaping output HTML (`htmlspecialchars`) untuk mengurangi risiko XSS.
- Validasi server-side: field wajib, batas panjang, harga/qty numerik, item pesanan tidak kosong.

Catatan: ini proyek pembelajaran/sederhana. Untuk produksi perlu hardening tambahan (CSRF token, pembatasan registrasi admin, HTTPS, dsb.).

---

## 10. Pengujian yang Dilakukan
- **Syntax PHP**: `php -l` untuk semua file PHP -> lolos (no syntax errors).
- **HTTP check**: halaman utama/menu/pesanan/login/register -> status 200.
- **API**: simpan pesanan JSON -> sukses; list pesanan -> sukses.
- **Admin flow**: registrasi -> login -> dashboard CRUD tampil.
- **Menu**: `menu.php` menampilkan gambar sample menu.

---

## 11. Keterbatasan & Pengembangan Lanjutan
- Registrasi admin masih terbuka (bisa dibatasi dengan kode undangan/admin pertama saja).
- Upload gambar menu belum ada (masih URL/path manual).
- Belum ada status pesanan (baru masuk/selesai) dan manajemen pesanan di admin.
- Belum ada CSRF token pada form admin.
- Bisa ditambah filter/pencarian menu dan pagination pesanan.

---

## 12. Kesimpulan
Aplikasi KANTIN UTY memenuhi kebutuhan utama: tampilan menu, pemesanan dengan keranjang+popup+nama pemesan, penyimpanan pesanan ke MySQL lewat PHP native, serta dashboard admin untuk CRUD menu. Struktur proyek dibuat sederhana agar mudah dipahami dan dikembangkan.
