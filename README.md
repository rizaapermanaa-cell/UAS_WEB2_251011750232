# UAS Pemrograman Web 2 — Data Buku Perpustakaan (NIM Digit Terakhir 2)

Aplikasi web **PHP Native (OOP)** & **MySQL** untuk mengelola **Data Buku Perpustakaan** sesuai ketentuan UAS Pemrograman Web 2 Universitas Pamulang.

## Fitur Utama
- **Autentikasi Login & Register** menggunakan tabel `login` (`username` dan `password` ter-hash `bcrypt`) serta mekanisme **Session** & **Cookie Remember Me**.
- **Dashboard Statistik** (Total Judul Buku, Total Stok, Total Kategori, Stok Menipis, dan Daftar Buku Terbaru).
- **CRUD Lengkap Data Buku Perpustakaan** (`tb_buku` dengan 9 kolom data + upload gambar cover):
  - `kode_buku`, `judul_buku`, `pengarang`, `penerbit`, `tahun_terbit`, `kategori`, `jumlah_stok`, `rak_buku`, dan `cover_buku` (upload gambar + preview + hapus file otomatis saat update/delete).
  - Fitur **Search**, **Show Entries** (5/10/25/50), **Sorting**, dan **Pagination**.
- **Report Data PDF** (`report_pdf.php`) menggunakan **FPDF** untuk menampilkan seluruh data buku dalam format PDF Landscape siap cetak.
- **Auto-Bootstrap Database**: Saat pertama kali dibuka, `config/Database.php` otomatis membuat database `db_uas_perpustakaan`, tabel `login`, tabel `tb_buku`, akun demo (`admin` / `admin123`), dan 5 contoh data buku jika database belum ada.

## Cara Menjalankan di Laragon
1. Ubah nama folder `UAS_NIM` menjadi `UAS_<NIM_ANDA>` jika diminta sesuai NIM lengkap Anda (misal `UAS_221011400122`).
2. Buka **Laragon** dan klik **Start All** (pastikan **Apache** dan **MySQL** aktif).
3. Akses melalui browser: `http://localhost/UAS_NIM` (atau sesuaikan nama folder NIM Anda).
4. Login dengan akun default:
   - **Username**: `admin`
   - **Password**: `admin123`
   *(Atau buat akun baru lewat tombol **Register**).*
5. File SQL manual juga tersedia di `database/db_perpustakaan.sql`.
