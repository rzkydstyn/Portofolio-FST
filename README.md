# PortoFST — Student Achievement & Portfolio System

Sistem prestasi dan portofolio mahasiswa **Fakultas Sains dan Teknologi** berbasis **PHP 8 native + MySQL/MariaDB**. Aplikasi siap dijalankan langsung di **XAMPP** tanpa Composer, tanpa framework, dan tanpa proses build.

Mahasiswa dapat mencatat prestasi, organisasi, dan pelatihan; admin memverifikasi dokumen bukti; lalu portofolio publik dapat dibagikan lewat tautan, QR Code, cetak, atau PDF.

---

## 1. Fitur Utama

### Publik
- Beranda statistik dan portofolio unggulan.
- Direktori portofolio dengan pencarian nama/NIM/program studi, filter prodi, dan pagination.
- Halaman portofolio publik `portfolio.php?nim=...` berisi profil, prestasi terverifikasi, organisasi, pelatihan, galeri, dan tautan kontak.
- Ranking mahasiswa berdasarkan jumlah prestasi terverifikasi.
- QR Code portofolio, tombol salin tautan, cetak, dan unduh PDF (`html2pdf.js`).
- Bookmark portofolio untuk mahasiswa yang sudah masuk.
- Pergantian bahasa **Indonesia / English**.

### Mahasiswa
- Dashboard statistik, grafik status prestasi dan tren per tahun (Chart.js).
- Kelengkapan profil, peringkat pribadi, dan tautan portofolio publik.
- CRUD profil, prestasi, organisasi, dan pelatihan.
- Unggah dokumen bukti, foto dokumentasi, foto profil, dan sertifikat.
- Filter prestasi berdasarkan status, kategori, tingkat, tahun, dan kata kunci.
- Notifikasi dalam aplikasi: badge belum dibaca, tandai dibaca, buka tautan terkait.
- Halaman bookmark portofolio.

### Admin
- Dashboard statistik, grafik kategori/tahun, antrean verifikasi, aktivitas terbaru, dan ranking.
- Manajemen mahasiswa: cari/filter, detail, ubah profil, aktif/nonaktifkan, hapus akun beserta datanya.
- Daftar seluruh prestasi dengan filter lengkap.
- Verifikasi prestasi: pratinjau PDF/gambar, catatan admin, setujui/tolak/kembalikan ke menunggu.
- Notifikasi otomatis ke mahasiswa saat status verifikasi berubah.
- Laporan prestasi terfilter: ringkasan kategori/tingkat/tahun, cetak A4 landscape, simpan PDF lewat dialog cetak, dan ekspor CSV (UTF-8 BOM).
- Riwayat aktivitas (audit log) dengan filter pelaku, aksi, dan rentang tanggal.

### Keamanan
- PDO prepared statements untuk seluruh query.
- `password_hash()` / `password_verify()`.
- CSRF token pada semua form POST.
- Escaping output dengan `htmlspecialchars()`.
- Session regeneration saat login, pembatasan percobaan login, dan middleware role.
- Validasi tipe/ukuran berkas unggahan, nama berkas acak, serta `.htaccess` untuk menolak eksekusi skrip di folder `uploads/`.
- Header keamanan dasar dan proteksi direktori internal.

---

## 2. Kebutuhan

| Komponen | Keterangan |
|---|---|
| Web server | Apache dari XAMPP (disarankan) |
| PHP | **8.0 atau lebih baru** (diuji pada PHP 8.0.30) |
| Ekstensi PHP | `pdo_mysql`, `fileinfo`, `mbstring`, `openssl` |
| Database | MySQL 8 atau MariaDB 10.4+ (XAMPP) |
| Browser | Chrome, Edge, atau Firefox terbaru |
| Internet | Diperlukan untuk CDN Bootstrap, Bootstrap Icons, Chart.js, QRCode.js, dan html2pdf.js |

Ekstensi `gd` dan `intl` **tidak wajib**. Aplikasi tidak memakai Composer.

---

## 3. Instalasi di XAMPP

### Langkah 1 — Salin proyek
Letakkan folder proyek di:

```text
C:\xampp\htdocs\student-portfolio
```

### Langkah 2 — Jalankan layanan
Buka **XAMPP Control Panel**, lalu klik **Start** pada:

- **Apache**
- **MySQL**

### Langkah 3 — Impor database
1. Buka `http://localhost/phpmyadmin`.
2. Masuk dengan user `root` tanpa password (default XAMPP).
3. Pilih tab **Import**.
4. Pilih berkas `database/student_portfolio.sql`.
5. Klik **Import**.

Berkas SQL sudah membuat database `student_portfolio`, seluruh tabel, relasi, indeks, dan data contoh. Perintah alternatif melalui Command Prompt:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -e "source C:/xampp/htdocs/student-portfolio/database/student_portfolio.sql"
```

### Langkah 4 — Periksa konfigurasi
Kredensial default ada di `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'student_portfolio');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Jika MySQL Anda memakai password, sesuaikan `DB_PASS`.

### Langkah 5 — Buka aplikasi
```text
http://localhost/student-portfolio/
```

`BASE_URL` dideteksi otomatis, termasuk saat proyek berada di subfolder `htdocs`.

### Langkah 6 — Pastikan folder unggahan dapat ditulis
Di Windows umumnya sudah dapat ditulis. Di Linux/macOS:

```bash
chmod -R 775 uploads
```

Folder yang digunakan: `uploads/profil`, `uploads/bukti`, `uploads/foto`, dan `uploads/sertifikat`.

---

## 4. Akun Demo

| Peran | Email | NIM | Password |
|---|---|---|---|
| Admin | `admin@fst.ac.id` | — | `Admin@12345` |
| Mahasiswa | `aulia@student.fst.ac.id` | `223040101` | `Mahasiswa@123` |
| Mahasiswa | `bagas@student.fst.ac.id` | `223040102` | `Mahasiswa@123` |
| Mahasiswa | `citra@student.fst.ac.id` | `223040103` | `Mahasiswa@123` |
| Mahasiswa | `dimas@student.fst.ac.id` | `223040104` | `Mahasiswa@123` |
| Mahasiswa | `eka@student.fst.ac.id` | `223040105` | `Mahasiswa@123` |

Login menerima **email atau NIM**. Contoh portofolio publik:

```text
http://localhost/student-portfolio/portfolio.php?nim=223040101
```

> Ganti seluruh password demo sebelum dipakai di lingkungan produksi.

---

## 5. Alur Penggunaan Singkat

### Mahasiswa
1. Masuk, lalu lengkapi **Profil Saya** (foto, bio, kontak, media sosial).
2. Tambah **Prestasi** dan unggah dokumen bukti (PDF/JPG/PNG, maks. 5 MB).
3. Tambah **Organisasi** dan **Pelatihan & Seminar** beserta sertifikat opsional.
4. Pantau status melalui dashboard dan notifikasi.
5. Buka **Portofolio Publik** untuk menyalin tautan, memindai QR, mencetak, atau mengunduh PDF.

Catatan: mengubah prestasi yang sudah **Terverifikasi** akan mengembalikan statusnya menjadi **Menunggu Verifikasi**.

### Admin
1. Buka **Verifikasi** untuk meninjau antrean.
2. Pratinjau dokumen, isi catatan bila perlu, lalu pilih **Verifikasi**, **Tolak**, atau **Kembalikan ke Menunggu**.
3. Penolakan wajib menyertakan catatan; mahasiswa menerima notifikasi otomatis.
4. Gunakan **Laporan** untuk filter prodi/periode/status, lalu cetak, simpan PDF, atau ekspor CSV.
5. Pantau jejak audit di **Riwayat Aktivitas**.

---

## 6. Struktur Direktori

```text
student-portfolio/
├── index.php                  # Beranda publik
├── portfolio.php              # Wrapper portofolio publik ?nim=...
├── health.php                 # Health check deployment
├── Dockerfile.vercel          # Image PHP + FrankenPHP untuk Vercel
├── Caddyfile                  # Web server container
├── vercel.json                # Preset Container Vercel
├── .htaccess                  # Proteksi direktori & header keamanan
├── README.md
├── deploy/                    # Contoh environment Vercel
├── docker/                    # php.ini container
├── docs/                      # Panduan deploy Vercel
├── actions/                   # Handler POST: login, CRUD, verifikasi, ekspor
├── admin/                     # Dashboard & modul admin
│   ├── index.php
│   ├── mahasiswa.php
│   ├── mahasiswa_detail.php
│   ├── mahasiswa_edit.php
│   ├── prestasi.php
│   ├── verifikasi.php
│   ├── ranking.php
│   ├── aktivitas.php
│   ├── laporan.php
│   └── laporan_print.php
├── assets/
│   ├── css/style.css
│   ├── js/app.js
│   └── img/
├── auth/
│   ├── login.php
│   └── register.php
├── config/
│   ├── app.php
│   └── database.php
├── database/
│   ├── student_portfolio.sql
│   ├── vercel_import.sql      # Schema + seed untuk MySQL eksternal
│   └── migrations/            # Migrasi tabel sessions
├── includes/                  # Bootstrap, helper, layout, komponen
│   ├── bootstrap.php
│   ├── functions.php
│   ├── auth.php
│   ├── upload.php
│   ├── activity.php
│   ├── notifications.php
│   ├── pagination.php
│   ├── prestasi_filters.php
│   ├── students.php
│   ├── header.php
│   ├── sidebar.php
│   ├── footer.php
│   ├── flash.php
│   ├── student_card.php
│   └── ...
├── lang/
│   ├── id.php
│   └── en.php
├── mahasiswa/                 # Dashboard & modul mahasiswa
│   ├── index.php
│   ├── profil.php
│   ├── prestasi.php
│   ├── prestasi_form.php
│   ├── organisasi.php
│   ├── organisasi_form.php
│   ├── pelatihan.php
│   ├── pelatihan_form.php
│   ├── notifikasi.php
│   └── bookmark.php
├── public/
│   ├── portfolios.php
│   ├── portfolio.php
│   └── ranking.php
└── uploads/
    ├── .htaccess
    ├── profil/
    ├── bukti/
    ├── foto/
    ├── sertifikat/
    └── contoh/                # Berkas contoh untuk data seed
```

---

## 7. Catatan Teknis

- **Tanpa Composer/build tool.** Bootstrap 5, Bootstrap Icons, Chart.js, QRCode.js, dan html2pdf.js dimuat dari CDN.
- **Enum database tetap Bahasa Indonesia** (`Terverifikasi`, `Menunggu Verifikasi`, `Ditolak`, dan kategori/tingkat). Terjemahan dilakukan di lapisan tampilan melalui helper `status_label()`, `category_label()`, dan `level_label()`.
- **CSV** memakai pemisah koma, tanda kutip ganda, dan **UTF-8 BOM** agar rapi saat dibuka di Excel.
- **PDF portofolio** dibuat di sisi browser dengan html2pdf.js. Untuk laporan, gunakan tombol **Unduh PDF** yang membuka halaman cetak dan memanggil dialog cetak browser; pilih *Save as PDF*.
- **Halaman publik** hanya menampilkan prestasi berstatus `Terverifikasi`.
- **Notifikasi** dibuka melalui `mahasiswa/notifikasi.php?id=...`, ditandai dibaca, lalu diarahkan ke tautan terkait.
- **Berkas contoh** di `uploads/contoh/` sudah tersedia agar data seed langsung tampil.

---

## 8. Troubleshooting

| Masalah | Solusi |
|---|---|
| `Database connection failed` | Pastikan MySQL berjalan, database sudah diimpor, dan kredensial di `config/database.php` benar. |
| Halaman kosong / error 500 | Aktifkan `APP_DEBUG` di `config/app.php`, periksa `C:\xampp\apache\logs\error.log`, lalu pastikan PHP >= 8.0. |
| Gaya tampilan tidak muncul | Pastikan akses ke `assets/css/style.css` tidak diblokir dan koneksi internet tersedia untuk CDN. |
| Grafik/QR/PDF tidak tampil | CDN diblokir atau offline. Gunakan koneksi internet atau host aset tersebut secara lokal. |
| Upload gagal | Periksa `upload_max_filesize`/`post_max_size` di `php.ini`, izin folder `uploads/`, serta tipe berkas (PDF/JPG/PNG). |
| Portofolio 404 | Pastikan NIM benar dan akun mahasiswa berstatus aktif. |
| Login gagal | Gunakan email atau NIM yang terdaftar dan password demo yang benar. Akun nonaktif tidak dapat masuk. |
| Data seed tidak muncul | Impor ulang `database/student_portfolio.sql`; pastikan tidak ada error saat impor. |

---

## 9. Checklist Bonus

- [x] Dashboard Chart.js (admin & mahasiswa)
- [x] Cetak / PDF portofolio
- [x] QR Code portofolio
- [x] Ranking mahasiswa
- [x] Notifikasi bell + badge belum dibaca
- [x] Bookmark portofolio
- [x] Pagination seluruh daftar
- [x] Ekspor CSV UTF-8 BOM dengan filter aktif
- [x] Activity log / audit trail
- [x] Laporan terfilter siap cetak (A4 landscape)
- [x] Antarmuka bilingual Indonesia / English

---

## 10. Lisensi & Kredit

Proyek ini dibuat untuk kebutuhan akademik Fakultas Sains dan Teknologi. Silakan sesuaikan identitas, kebijakan verifikasi, dan desain sesuai kebutuhan institusi.

Dibangun dengan PHP native, Bootstrap 5, Bootstrap Icons, Chart.js, QRCode.js, dan html2pdf.js.

---

## 11. Deploy ke Vercel (opsional)

Vercel tidak menjalankan PHP secara native. Proyek ini menyertakan jalur **Vercel Container (FrankenPHP + Caddy)** dengan:

- **MySQL eksternal** untuk data dan tabel `sessions`,
- **Vercel Blob** untuk foto/dokumen unggahan,
- **session database** agar login tidak hilang saat container restart.

File yang disiapkan: `Dockerfile.vercel`, `Caddyfile`, `vercel.json`, `docker/php.ini`, `database/vercel_import.sql`, `database/migrations/2026_12_02_add_sessions.sql`, `deploy/vercel.env.example`, dan `health.php`.

Panduan langkah demi langkah, daftar environment variable, import database, setup Blob, verifikasi, dan troubleshooting ada di:

```text
docs/VERCEL_DEPLOY.md
```

Ringkasan cepat:

1. Buat MySQL eksternal dan impor `database/vercel_import.sql`.
2. Buat Vercel Blob store dengan akses **public**, hubungkan ke project.
3. Import repository di Vercel dengan Framework Preset **Container**.
4. Set `DB_*`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=1`, `APP_DEBUG=0`, dan `UPLOAD_MAX_DOCUMENT_MB=4`.
5. Deploy, lalu cek `https://<domain>/health.php`.

> Batas body request Vercel adalah 4,5 MB, sehingga upload dokumen dibatasi 4 MB. Blob bersifat public; jangan unggah dokumen rahasia. Untuk produksi dengan dokumen sensitif, VPS/Railway/Render dengan penyimpanan privat lebih tepat.
