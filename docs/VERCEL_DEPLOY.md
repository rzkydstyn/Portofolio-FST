# Deploy PortoFST ke Vercel

Panduan ini membuat PortoFST berjalan di **Vercel Container** memakai **FrankenPHP + Caddy**, dengan:

- **MySQL eksternal** untuk data utama,
- **Vercel Blob** untuk foto/dokumen unggahan,
- **session di tabel `sessions`** agar login tetap aktif antar instance container.

> **Penting:** Vercel tidak memiliki runtime PHP native. Runtime komunitas `vercel-php` sudah diarsipkan, sehingga proyek ini memakai container resmi yang direkomendasikan Vercel. Vercel Container masih berstatus **beta** dan tidak cocok untuk beban produksi kritis tanpa pengujian.

Jika Anda tidak ingin mengelola MySQL eksternal dan Blob, deploy ke VPS, Railway, atau Render akan jauh lebih sederhana. Panduan ini tetap lengkap untuk yang memang harus memakai Vercel.

---

## 1. Arsitektur

```text
Browser
   │
   ▼
Vercel Container (FrankenPHP + Caddy)
   ├── kode PHP PortoFST
   ├── session  ──────────────►  MySQL eksternal (tabel sessions)
   ├── data users/prestasi ───►  MySQL eksternal
   └── file upload ───────────►  Vercel Blob (URL publik)
```

File yang disiapkan:

| File | Fungsi |
|---|---|
| `Dockerfile.vercel` | Image PHP 8.4 + FrankenPHP + ekstensi `pdo_mysql`/`curl` |
| `Caddyfile` | Web server, routing PHP, blokir direktori internal dan skrip di `uploads/` |
| `vercel.json` | Memaksa Vercel memakai preset Container |
| `docker/php.ini` | Batas upload 4 MB, log ke stderr, zona waktu |
| `database/vercel_import.sql` | Schema + seed tanpa `CREATE DATABASE`/`USE` |
| `database/migrations/2026_12_02_add_sessions.sql` | Menambah tabel `sessions` pada database lama |
| `deploy/vercel.env.example` | Contoh environment variable |
| `health.php` | Health check database, session, dan storage |
| `.dockerignore`, `.vercelignore` | Mengecilkan konteks build dan tidak mengirim data pengguna |

---

## 2. Prasyarat

- Akun GitHub dan Vercel.
- Database MySQL/MariaDB yang bisa diakses dari internet. Pilihan mudah:
  - **Railway MySQL** (aktifkan Public Networking/TCP Proxy),
  - **Aiven for MySQL** (TLS + CA),
  - **TiDB Cloud Starter** (MySQL-compatible),
  - **PlanetScale** (MySQL).
- Storage **Vercel Blob** dengan akses **public**.
- Vercel CLI (opsional): `npm i -g vercel`.
- Docker Desktop (opsional, untuk tes image secara lokal).

---

## 3. Siapkan database MySQL

### 3.1 Buat database

Buat database kosong, misalnya `student_portfolio`, di provider pilihan Anda. Catat:

```text
host, port, database, username, password
```

Untuk **Railway**:

1. Buat project baru, klik **+ New → Database → MySQL**.
2. Buka service MySQL → **Settings → Networking → Public Access/TCP Proxy**.
3. Salin `MYSQL_PUBLIC_URL`, atau catat `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, dan `MYSQLDATABASE`.
4. Gunakan host/port dari public proxy, bukan alamat internal `*.railway.internal`.

### 3.2 Impor schema dan seed

Gunakan `database/vercel_import.sql`, **bukan** `student_portfolio.sql`, karena file Vercel tidak membuat atau memilih database.

Contoh dengan MySQL client:

```bash
mysql \
  --host=<HOST> \
  --port=<PORT> \
  --user=<USER> \
  --password \
  --database=<DATABASE> \
  < database/vercel_import.sql
```

Di Windows PowerShell:

```powershell
cmd /c "C:\xampp\mysql\bin\mysql.exe --host=<HOST> --port=<PORT> --user=<USER> --password --database=<DATABASE> < database\vercel_import.sql"
```

Anda juga bisa membuka query console provider, lalu menempelkan isi file SQL.

Setelah import, pastikan tabel `sessions` ada:

```sql
SHOW TABLES LIKE 'sessions';
```

Jika database sudah pernah dipakai dan belum punya tabel `sessions`, jalankan:

```bash
mysql ... --database=<DATABASE> < database/migrations/2026_12_02_add_sessions.sql
```

---

## 4. Siapkan Vercel Blob

1. Buka project di dashboard Vercel.
2. Masuk **Storage → Create Database → Blob**.
3. Pilih akses **Public** (aplikasi ini menampilkan foto dan dokumen lewat URL langsung).
4. Hubungkan store ke project.
5. Pastikan environment variable `BLOB_READ_WRITE_TOKEN` muncul di **Settings → Environment Variables**.

Upload baru akan otomatis masuk ke Blob jika token tersedia. Data seed di `uploads/contoh/` tetap disajikan dari image container. Jika `BLOB_READ_WRITE_TOKEN` tidak ada di lingkungan Vercel, aplikasi menolak upload baru dan health check menampilkan `missing-vercel-blob` — ini disengaja agar file tidak tersimpan ke filesystem sementara.

> URL Blob bersifat publik. Jangan mengunggah dokumen rahasia yang tidak boleh diakses publik. Untuk kebutuhan produksi yang lebih ketat, gunakan private Blob + endpoint proxy ber-autentikasi (perlu pengembangan tambahan).

---

## 5. Hubungkan repository ke Vercel

1. Push proyek ke GitHub.
2. Di Vercel: **Add New → Project**, pilih repository.
3. Framework Preset: **Container**. Jika Vercel tidak mendeteksinya otomatis, jalankan:

```bash
vercel link
vercel project update --framework container --yes
```

4. Root Directory: `.` (root repository).
5. Build Command / Output Directory: biarkan kosong.
6. Deploy pertama boleh dilakukan sebelum environment lengkap; perbaiki env lalu redeploy.

File `Dockerfile.vercel` otomatis diprioritaskan Vercel sebagai container. `vercel.json` juga menegaskan `"framework": "container"`.

---

## 6. Environment variable Vercel

Buka **Project → Settings → Environment Variables**. Tambahkan untuk **Production** (dan Preview jika perlu).

| Variable | Contoh | Wajib | Catatan |
|---|---|---|---|
| `APP_ENV` | `production` | Ya | Menandai mode produksi |
| `APP_DEBUG` | `0` | Ya | Jangan `1` di produksi |
| `APP_TIMEZONE` | `Asia/Jakarta` | Ya | Zona waktu aplikasi |
| `APP_URL` | `https://portofst.vercel.app` | Disarankan | Untuk tautan absolut, QR, dan redirect |
| `DB_HOST` | `containers-us-west-1.railway.app` | Ya | Host public MySQL |
| `DB_PORT` | `6543` | Ya | Port public MySQL |
| `DB_DATABASE` | `student_portfolio` | Ya | Nama database |
| `DB_USERNAME` | `root` | Ya | User database |
| `DB_PASSWORD` | `••••••` | Ya | Password database |
| `DB_SSL` | `1` | Disarankan | Aktifkan TLS |
| `DB_SSL_VERIFY` | `0` | Situasional | `1` jika memakai CA yang cocok |
| `DB_SSL_CA` | isi PEM | Opsional | Untuk Aiven/TiDB yang menyediakan CA |
| `SESSION_DRIVER` | `database` | Ya | Wajib untuk Vercel |
| `SESSION_SECURE_COOKIE` | `1` | Ya | `0` hanya untuk tes HTTP lokal |
| `SESSION_LIFETIME` | `86400` | Opsional | Detik |
| `BLOB_READ_WRITE_TOKEN` | `vercel_blob_rw_...` | Ya | Biasanya otomatis dari integrasi Blob |
| `UPLOAD_MAX_DOCUMENT_MB` | `4` | Ya | Vercel membatasi body 4,5 MB |
| `UPLOAD_MAX_PHOTO_MB` | `2` | Opsional | Foto profil/dokumentasi |

Catatan SSL:

- **Railway**: biasanya `DB_SSL=1` dan `DB_SSL_VERIFY=0` cukup karena proxy publik memakai sertifikat yang tidak selalu cocok dengan host proxy.
- **Aiven/TiDB**: tempelkan CA certificate ke `DB_SSL_CA` dan set `DB_SSL_VERIFY=1`.
- Jika provider mendukung koneksi non-TLS khusus demo, `DB_SSL=0`; tidak disarankan untuk data nyata.

`APP_URL` opsional karena kode juga membaca `VERCEL_PROJECT_PRODUCTION_URL` dan `VERCEL_URL`. Tetap disarankan agar tautan portofolio dan QR selalu memakai domain produksi.

---

## 7. Deploy

### Lewat GitHub

Push perubahan ke branch yang terhubung. Vercel akan build image dan deploy otomatis.

### Lewat CLI

```bash
npm i -g vercel
vercel login
vercel link
vercel --prod
```

Saat build, Vercel menjalankan `Dockerfile.vercel`, memasang ekstensi PHP, lalu menjalankan FrankenPHP pada port `80`.

---

## 8. Verifikasi setelah deploy

### 8.1 Health check

```bash
curl -i https://<domain-anda>/health.php
```

Respons sehat:

```json
{
  "status": "ok",
  "checks": {
    "app": "ok",
    "database": "ok",
    "sessions": "ok",
    "storage": "vercel-blob"
  },
  "time": "2026-12-02T10:00:00+00:00"
}
```

Jika `storage` bernilai `local-filesystem`, token Blob belum terpasang. Jika `degraded`, periksa environment dan tabel `sessions`.

### 8.2 Login dan session

1. Buka halaman login.
2. Masuk sebagai admin: `admin@fst.ac.id` / `Admin@12345`.
3. Refresh halaman dan pindah menu; login harus tetap aktif.
4. Di database:

```sql
SELECT COUNT(*) FROM sessions;
```

Harus ada baris session. Jika kosong, `SESSION_DRIVER` belum `database` atau tabel `sessions` belum dibuat.

### 8.3 Upload Blob

1. Login sebagai mahasiswa.
2. Ganti foto profil dengan gambar kecil (< 2 MB).
3. Periksa database:

```sql
SELECT foto FROM mahasiswa_profiles WHERE user_id = 2;
```

Nilainya harus berupa URL `https://....public.blob.vercel-storage.com/...`, bukan `uploads/profil/...`.

4. Buka URL tersebut di browser. Jika 403, store Blob bukan **public** atau token salah.
5. Ganti foto lagi; URL lama akan dihapus dari Blob (bisa tertunda di cache CDN hingga sekitar satu menit).

### 8.4 Portofolio publik

Buka:

```text
https://<domain-anda>/portfolio.php?nim=223040101
```

Pastikan tautan, QR Code, dan tombol PDF memakai domain Vercel.

---

## 9. Tes image secara lokal (opsional)

Jika Docker Desktop tersedia:

```bash
copy deploy\vercel.env.example deploy\vercel.env
# edit deploy\vercel.env dengan kredensial asli
docker build -f Dockerfile.vercel -t portofst-vercel .
docker run --rm -p 8080:80 --env-file deploy/vercel.env portofst-vercel
```

Buka `http://localhost:8080/health.php`.

Untuk tes upload ke filesystem lokal (bukan Blob), hapus/ kosongkan `BLOB_READ_WRITE_TOKEN` dan set `SESSION_SECURE_COOKIE=0`. Database tetap eksternal.

---

## 10. Troubleshooting

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| Halaman 502 | Container gagal start / port salah | Buka **Deployments → Logs**. Pastikan Caddy mendengar `PORT` dan `CMD` benar |
| `Database belum siap` | Env DB salah, DB tidak public, atau SSL | Periksa `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD`; aktifkan public networking; coba `DB_SSL=1 DB_SSL_VERIFY=0` |
| `Table 'sessions' doesn't exist` | Migrasi belum dijalankan | Import `database/migrations/2026_12_02_add_sessions.sql` |
| Login berhasil lalu logout sendiri | Session file tidak persisten | Set `SESSION_DRIVER=database`, pastikan tabel `sessions` ada |
| Upload 413 / gagal | File > 4 MB atau body Vercel > 4,5 MB | Kecilkan file; jangan naikkan `UPLOAD_MAX_DOCUMENT_MB` melebihi 4 tanpa mengubah batas Vercel |
| Upload 403 / `Vercel Blob menolak permintaan` | Store private, token salah, atau store tidak terhubung | Buat store **public**, hubungkan ulang, redeploy |
| Gambar profil tidak muncul | URL Blob salah atau store private | Buka URL langsung; periksa `BLOB_READ_WRITE_TOKEN` |
| Tautan/QR mengarah ke localhost | `APP_URL` salah | Set `APP_URL=https://domain-anda` lalu redeploy |
| CSS/JS tidak muncul | Caddy root salah | Pastikan `root * /app` dan file `assets/` ikut ter-copy |
| PDF portofolio tanpa gambar | CORS/URL eksternal Blob | Pastikan Blob public; html2pdf membatasi gambar lintas origin |
| Cold start lambat | Container scale-to-zero | Normal pada Vercel; pertimbangkan host alternatif untuk trafik stabil |

---

## 11. Batasan penting

- **Vercel bukan host PHP/MySQL native.** Container adalah jalur resmi, tetapi masih beta.
- **Database harus eksternal.** Tidak ada MySQL di dalam container.
- **Filesystem container tidak persisten.** Upload wajib ke Blob; session wajib di database.
- **Batas body 4,5 MB.** Aplikasi dibatasi 4 MB untuk dokumen.
- **Blob public.** Siapa pun yang memiliki URL dapat mengakses file.
- **Biaya.** Vercel Container memakai Fluid compute; Blob dan MySQL eksternal punya biaya sendiri.
- **Latensi.** Setiap request membuka koneksi ke MySQL eksternal. Pilih region database sedekat mungkin dengan region function Vercel.

Untuk kebutuhan kampus dengan dokumen sensitif, opsi VPS/Railway/Render dengan MySQL lokal dan penyimpanan privat biasanya lebih tepat daripada Vercel.
