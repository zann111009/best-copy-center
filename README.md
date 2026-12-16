# Best Copy Center — TEFA MPLB SMKN 1 Ciamis

Aplikasi **Point of Sale (POS) + administrasi penjualan** untuk Teaching Factory (TEFA) MPLB SMKN 1 Ciamis. Aplikasi dibuat dengan **PHP Native (MVC)**, **MySQL/MariaDB**, dan **JavaScript Vanilla + AJAX Fetch**, tanpa framework dan tanpa proses build.

Aplikasi mencakup kasir, pengelolaan produk/jasa, kategori, pengguna, riwayat transaksi, laporan, export PDF/Excel, serta profil pengguna.

---

## 1. Fitur Utama

### Autentikasi
- Halaman splash dengan logo dan latar TEFA MPLB.
- Login username/password dengan validasi di sisi klien dan server.
- Tombol tampilkan/sembunyikan password.
- **Remember Me** selama 30 hari (token remember disimpan di database, bukan password).
- Sesi aman, proteksi CSRF, dan pembatasan akses berdasarkan role (admin/kasir).

### Dashboard
- **Admin**: total transaksi, total pendapatan, total piutang, jumlah produk/pengguna, dan daftar transaksi terbaru.
- **Kasir**: ringkasan transaksi pribadi hari ini, pendapatan, item terjual, dan pintasan ke halaman kasir.

### Kasir / POS
- Katalog produk dengan gambar, kategori, harga, dan stok.
- Pencarian produk dan filter kategori tanpa reload halaman.
- Keranjang: tambah, kurangi, hapus item, kosongkan keranjang.
- Harga layanan bervariasi (range): pengguna memilih nominal di antara harga minimum dan maksimum (contoh: Laminating, Jilid Makalah).
- Metode pembayaran: **Tunai**, **Transfer**, dan **Piutang**.
- Nama pelanggan untuk transaksi piutang.
- Tombol uang cepat: uang pas, 10rb, 20rb, 50rb, 100rb.
- Perhitungan total, kembalian, dan sisa piutang otomatis.
- Penyimpanan transaksi memakai **database transaction** (BEGIN/COMMIT/ROLLBACK).
- Stok divalidasi dan dikurangi dengan `SELECT ... FOR UPDATE` untuk mencegah race condition.
- **Idempotency key** mencegah transaksi ganda akibat klik berulang.
- Riwayat pergerakan stok (`stock_movements`) otomatis tercatat.
- Modal sukses dengan ringkasan dan cetak struk.

### Manajemen Produk (Admin)
- CRUD produk: nama, kategori, harga, stok, deskripsi, status aktif/nonaktif.
- Upload gambar produk (JPG/PNG/WEBP, maksimal 2 MB, validasi MIME + `getimagesize`).
- Harga tetap atau rentang harga untuk jasa.
- Aktif/nonaktifkan produk tanpa menghapus data.
- Riwayat pergerakan stok per produk.
- Filter kategori/status dan pencarian.

### Manajemen Kategori (Admin)
- CRUD kategori.
- Penghapusan kategori dicegah jika masih dipakai produk.

### Manajemen Pengguna (Admin)
- CRUD akun admin/kasir.
- Password di-hash dengan `password_hash()` (bcrypt).
- Status aktif/nonaktif.
- Proteksi agar admin tidak menghapus akun sendiri.

### Transaksi
- Riwayat transaksi dengan filter pencarian, tanggal, dan status.
- Detail transaksi lengkap (item, harga, jumlah, subtotal, kasir, pelanggan).
- Admin dapat mengubah status (`selesai`, `piutang`, `dibatalkan`) dan menghapus transaksi.
- Perubahan status/hapus transaksi mengembalikan atau mengurangi stok secara otomatis.
- Daftar transaksi diperbarui berkala (polling) tanpa reload.
- Kasir hanya dapat melihat transaksi miliknya serta tidak mendapat aksi edit/hapus.

### Laporan / Rekap
- Filter tanggal mulai, tanggal akhir, dan status.
- Ringkasan: total transaksi, item terjual, pendapatan (status selesai), dan piutang.
- Tabel detail transaksi sesuai filter.
- Export **PDF** (FPDF) dan **Excel (.xlsx)** langsung dari database.
- Link export otomatis mengikuti filter yang aktif.

### Profil
- Ubah nama lengkap dan username.
- Ubah password dengan verifikasi password lama.
- Ringkasan aktivitas pengguna.
- Modal logout.

---

## 2. Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP Native (OOP, MVC) |
| Database | MySQL / MariaDB |
| Akses data | PDO + prepared statements |
| Frontend | HTML5, CSS3, JavaScript Vanilla |
| Komunikasi | AJAX Fetch API |
| Export PDF | FPDF 1.9 (dibundel di `vendor/fpdf`) |
| Export Excel | Writer XLSX sederhana berbasis PHP (`app/helpers/SimpleXlsx.php`) |
| Ikon/Font | SVG sprite + font Poppins lokal |
| Server | XAMPP (Apache + MySQL/MariaDB) |

Tidak memerlukan Composer, Node.js, atau `npm install`.

---

## 3. Kebutuhan Sistem

- Windows 10/11 (atau OS lain dengan XAMPP).
- **XAMPP** dengan Apache dan MySQL/MariaDB.
- **PHP 8.1 atau lebih baru** (diuji pada PHP 8.5).
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`/`getimagesize` (umumnya sudah aktif di XAMPP).
- Browser modern (Chrome, Edge, Firefox, Safari).
- Tidak wajib mengaktifkan `extension=zip`; export Excel memakai ZIP writer PHP murni.

---

## 4. Instalasi di XAMPP

### Langkah 1 — Salin project
Salin folder `best-copy-center` ke dalam:

```text
C:\xampp\htdocs\best-copy-center
```

Struktur akhirnya menjadi:

```text
C:\xampp\htdocs\best-copy-center\public\index.php
```

### Langkah 2 — Jalankan XAMPP
Buka **XAMPP Control Panel**, lalu klik **Start** pada:
- **Apache**
- **MySQL**

### Langkah 3 — Import database
1. Buka `http://localhost/phpmyadmin`.
2. Klik tab **Import**.
3. Pilih file `database/best_copy_center.sql`.
4. Klik **Import** / **Go**.

File SQL akan otomatis:
- membuat database `best_copy_center`,
- membuat seluruh tabel dan relasi,
- mengisi data awal (2 pengguna, 3 kategori, 12 produk, 9 transaksi demo).

Alternatif lewat terminal:

```bash
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\best-copy-center\database\best_copy_center.sql
```

### Langkah 4 — Konfigurasi database (jika perlu)
Buka `config/database.php`. Default XAMPP:

```php
'host'     => '127.0.0.1',
'port'     => '3306',
'database' => 'best_copy_center',
'username' => 'root',
'password' => '',
```

Jika MySQL Anda memakai password, isi `'password'`. Nilai juga dapat diatur lewat environment variable `BCC_DB_HOST`, `BCC_DB_PORT`, `BCC_DB_NAME`, `BCC_DB_USER`, `BCC_DB_PASS`.

### Langkah 5 — Buka aplikasi
Buka salah satu URL berikut:

```text
http://localhost/best-copy-center/
```

atau langsung:

```text
http://localhost/best-copy-center/public/
```

Halaman splash akan tampil, lalu diarahkan ke halaman login.

---

## 5. Akun Demo

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Kasir | `kasir` | `kasir123` |

> Password disimpan dalam bentuk hash bcrypt (`password_hash`). Ganti password melalui menu **Profil** setelah aplikasi digunakan.

---

## 6. Data Demo

- 3 kategori: Barang, Dessert, Jasa.
- 12 produk/jasa dengan gambar dan stok awal 20.
- 9 transaksi tanggal 1–3 Desember 2026 dengan total **Rp16.000**.
- Seluruh transaksi demo dimiliki akun kasir.

Untuk mengembalikan data ke kondisi awal, import ulang `database/best_copy_center.sql`. Script akan menghapus tabel lama dan membuat ulang data demo.

---

## 7. Struktur Folder

```text
best-copy-center/
├── app/
│   ├── controllers/       # Controller halaman dan API
│   ├── core/              # Auth, Session, Csrf, Database, Model, Controller
│   ├── helpers/           # functions.php, SimpleXlsx.php
│   ├── models/            # User, Product, Category, Transaction, StockMovement
│   └── views/             # Template halaman (auth, admin, kasir, laporan, dll.)
├── config/
│   ├── app.php            # Nama aplikasi, timezone, upload, sesi
│   └── database.php       # Konfigurasi koneksi MySQL
├── database/
│   └── best_copy_center.sql
├── public/
│   ├── assets/
│   │   ├── css/app.css
│   │   ├── fonts/
│   │   ├── images/
│   │   │   ├── products/  # 12 gambar produk/jasa
│   │   │   ├── logo.png
│   │   │   ├── login-bg.png
│   │   │   └── splash-bg.png
│   │   └── js/            # app.js, kasir.js, products.js, dll.
│   ├── index.php          # Front controller + route map
│   ├── router.php         # Router untuk PHP built-in server
│   └── .htaccess
├── storage/logs/          # Log aplikasi
├── vendor/fpdf/           # FPDF 1.9 + font
├── index.php              # Redirect ke public/
├── .htaccess
└── README.md
```

---

## 8. Alur Singkat Penggunaan

### Admin
1. Login dengan `admin / admin123`.
2. **Beranda** — lihat ringkasan penjualan.
3. **Produk / Kategori / Pengguna** — kelola master data.
4. **Kasir** — buat transaksi baru.
5. **Transaksi** — cari transaksi, lihat detail, ubah status, atau hapus.
6. **Laporan** — filter periode/status lalu export PDF atau Excel.
7. **Profil** — ubah nama, username, atau password.

### Kasir
1. Login dengan `kasir / kasir123`.
2. **Beranda** — ringkasan transaksi pribadi hari ini.
3. **Kasir** — pilih produk, atur jumlah, pilih metode bayar, lalu simpan.
4. **Transaksi** — lihat riwayat transaksi milik sendiri beserta detailnya.
5. **Profil** — kelola akun sendiri.

### Contoh transaksi
1. Buka menu **Kasir**.
2. Klik produk untuk menambah ke keranjang (tombol `+` / kartu produk).
3. Untuk Laminating/Jilid, pilih nominal dalam rentang harga pada modal yang muncul.
4. Pilih metode pembayaran.
5. Untuk Tunai, isi uang bayar atau klik tombol nominal cepat.
6. Klik **Simpan Transaksi**.
7. Modal sukses menampilkan invoice, total, dan kembalian; gunakan **Cetak Struk** bila diperlukan.

---

## 9. Keamanan

- **SQL Injection**: seluruh query memakai PDO prepared statements.
- **XSS**: output di-escape dengan helper `e()`; data dinamis di JavaScript di-escape sebelum masuk HTML.
- **CSRF**: token per sesi pada form dan header `X-CSRF-Token` untuk request AJAX.
- **Password**: `password_hash()` + `password_verify()`.
- **Session**: cookie `HttpOnly`, `SameSite=Lax`, regenerasi ID saat login.
- **RBAC**: halaman admin diproteksi; API admin mengembalikan JSON 403 untuk kasir.
- **Upload**: validasi ukuran, MIME asli (`finfo`), dan validitas gambar (`getimagesize`), nama file diacak.
- **Transaksi**: `BEGIN`/`COMMIT`/`ROLLBACK`, lock produk `FOR UPDATE`, validasi stok, idempotency key unik.
- **Header keamanan**: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
- **Folder sensitif** (`app`, `config`, `database`, `storage`, `vendor`) ditolak lewat `.htaccess`.

> Untuk produksi, ubah kredensial demo, gunakan password database yang kuat, dan set `APP_DEBUG` menjadi `false` di `config/app.php` (meskipun tampilan error sudah dimatikan).

---

## 10. Catatan Export

- **PDF** dibuat dengan FPDF 1.9 yang sudah dibundel. Tidak perlu Composer.
- **Excel** dibuat sebagai file `.xlsx` valid memakai `SimpleXlsx` (ZIP ditulis manual), sehingga **tidak membutuhkan ekstensi `zip` PHP**.
- Export mengikuti filter tanggal dan status yang sedang aktif.
- Nama file contoh: `Laporan-BestCopyCenter-20261201-20261208.pdf`.

---

## 11. Troubleshooting

### Halaman 404 / “Not Found”
- Pastikan URL memakai folder `public/`: `http://localhost/best-copy-center/public/`.
- Pastikan modul **rewrite_module** Apache aktif dan `AllowOverride All` diizinkan untuk `htdocs`.
- Pastikan file `.htaccess` ikut tersalin (file tersembunyi).

### “Koneksi database gagal”
- Pastikan **MySQL** di XAMPP berjalan.
- Pastikan database `best_copy_center` sudah diimpor.
- Periksa host, port, username, dan password di `config/database.php`.
- Jika MySQL memakai port lain (mis. 3307), sesuaikan `port`.

### Halaman putih / Error 500
- Buka `storage/logs/app.log` untuk melihat detail error.
- Pastikan PHP minimal versi 8.1.
- Pastikan folder `storage/logs` dapat ditulis.
- Pastikan ekstensi `pdo_mysql` dan `fileinfo` aktif di `php.ini`.

### Gambar produk tidak muncul
- Pastikan seluruh isi `public/assets/images/products/` tersalin.
- Untuk gambar hasil upload, pastikan folder `public/assets/uploads/products/` dapat ditulis oleh Apache/PHP.
- Jangan mengubah nama file seed di database tanpa mengganti nama file gambar.

### Export PDF gagal
- Pastikan folder `vendor/fpdf/` dan `vendor/fpdf/font/` ada.
- Pastikan PHP dapat menulis file sementara/output (izin folder).
- Cek `storage/logs/app.log` untuk pesan FPDF.

### Export Excel gagal
- Tidak perlu ekstensi `zip`; writer XLSX memakai implementasi ZIP PHP murni.
- Pastikan tidak ada output PHP lain (spasi/BOM) sebelum header file.

### Login terus diminta / sesi habis
- Hapus cookie `BCC_SESSION` dan `BCC_REMEMBER` di browser, lalu login ulang.
- Pastikan timezone server konsisten (`Asia/Jakarta`).

### Ingin mereset seluruh data
Import ulang:

```text
database/best_copy_center.sql
```

Script akan menghapus dan membuat ulang seluruh tabel beserta data demo.

---

## 12. Catatan Pengembangan

- Routing terpusat di `public/index.php` melalui parameter `url` (contoh: `?url=transactions`).
- Front controller menentukan controller, method, dan HTTP method yang diizinkan.
- Controller mengembalikan JSON lewat `Controller::success()` / `error()` untuk request API.
- Model menangani query database; controller menangani validasi, otorisasi, dan respons.
- View memakai layout `app.php` (setelah login) atau `auth.php` (login/splash).
- Aset menggunakan URL dasar yang dihitung otomatis, sehingga tetap bekerja di subfolder `htdocs`.
- Untuk server pengembangan PHP:

```bash
cd best-copy-center
php -S 127.0.0.1:8080 -t public public/router.php
```

Lalu buka `http://127.0.0.1:8080`.

---

## 13. Lisensi dan Kredit

Dibuat untuk kebutuhan **TEFA MPLB SMKN 1 Ciamis**. Logo dan identitas sekolah digunakan untuk keperluan pembelajaran. FPDF digunakan sesuai lisensi FPDF (fpdf.org).
