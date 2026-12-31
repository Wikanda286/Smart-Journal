# Panduan Instalasi — Smart Journal

Dokumen ini menjelaskan langkah lengkap instalasi **Smart Journal** di lingkungan lokal (XAMPP / Laragon) maupun di shared hosting (**InfinityFree**), termasuk konfigurasi database, API key Google Gemini, dan pengujian mode tanpa AI.

---

## 1. Prasyarat Lingkungan

| Komponen | Kebutuhan Minimal |
| :--- | :--- |
| PHP | **PHP 8.x** (teruji pada PHP 8.2 lokal & PHP 8.4 InfinityFree) |
| Ekstensi PHP | `mysqli`, `curl`, `json`, `gd` (opsional), `mbstring` (disarankan) |
| Database | MySQL 8.x atau MariaDB 10.4+ (`InnoDB`, `utf8mb4`) |
| Web Server | Apache (dengan dukungan `.htaccess` / `mod_rewrite` untuk hosting) |
| Browser | Browser modern dengan JavaScript aktif |

Pastikan ekstensi `curl` dan `mysqli` aktif di `php.ini` (hapus tanda `;` pada `extension=curl` dan `extension=mysqli`, lalu restart Apache).

---

## 2. Instalasi di Lingkungan Lokal (XAMPP / Laragon)

### Langkah 1: Clone Repositori
Clone proyek ke direktori web server lokal:
- **XAMPP:** `C:\xampp\htdocs\smart-journal`
- **Laragon:** `C:\laragon\www\smart-journal`

```bash
git clone https://github.com/Wikanda286/Smart-Journal.git smart-journal
cd smart-journal
```

### Langkah 2: Import Database (`database.sql`)
1. Jalankan layanan **Apache** dan **MySQL** di XAMPP/Laragon.
2. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Buat database baru bernama **`webdailyjurnal`** dengan collation **`utf8mb4_unicode_ci`**.
4. Klik database `webdailyjurnal` di sidebar kiri, lalu buka tab **Import**.
5. Pilih file **`database.sql`** dari root repositori dan klik **Import / Go**.
6. Pastikan 6 tabel berhasil terbuat: `user`, `article`, `tags`, `article_tags`, `gallery`, dan `ai_logs`.

### Langkah 3: Buat Konfigurasi Lokal (`config/config.local.php`)
1. Salin file template `config/config.example.php` menjadi **`config/config.local.php`**.
2. Buka `config/config.local.php` dan sesuaikan pengaturan database lokal:
   ```php
   'db' => [
       'host'    => 'localhost',
       'port'    => 3306,
       'user'    => 'root',
       'pass'    => '',
       'name'    => 'webdailyjurnal',
       'charset' => 'utf8mb4',
   ],
   ```
3. **Jangan pernah mengubah `config/config.example.php` dengan API key atau password asli**, dan jangan pernah meng-commit `config/config.local.php` (file ini sudah diabaikan di `.gitignore`).

### Langkah 4: Dapatkan dan Pasang API Key Google Gemini (Gratis)
1. Buka **https://aistudio.google.com/** dan masuk menggunakan akun Google.
2. Buka menu **Get API key** lalu klik **Create API key** (tidak memerlukan kartu kredit untuk *free tier*).
3. Salin API key tersebut dan tempel ke `config/config.local.php` pada bagian `'ai'`:
   ```php
   'ai' => [
       'enabled'         => true,
       'provider'        => 'gemini',
       'api_key'         => 'TEMPEL_API_KEY_GEMINI_DI_SINI',
       'model'           => 'gemini-3.5-flash-lite',
       'timeout'         => 20,
       'connect_timeout' => 10,
   ],
   ```
   *(Model `gemini-3.5-flash-lite` dipilih sebagai default karena lebih cepat dan stabil dibandingkan `gemini-3.8-flash` yang sempat mengembalikan `HTTP 503 UNAVAILABLE` saat beban tinggi.)*

### Langkah 5: Jalankan Aplikasi
1. Buka browser dan akses: `http://localhost/smart-journal/`
2. Masuk ke halaman admin melalui tombol **Masuk** (`http://localhost/smart-journal/login.php`).
3. Gunakan akun uji berikut:
   - **Username:** `demo`
   - **Password:** `demo123`
   *(Akun cadangan lokal dari seed: `admin` / `admin123`. Kedua password disimpan menggunakan `password_hash()` bcrypt.)*

---

## 3. Pengujian Mode Tanpa AI & Fallback Manual

Untuk memverifikasi syarat bahwa fungsi utama tetap berjalan tanpa AI:
1. Buka `config/config.local.php` lalu ubah `'enabled' => false`.
2. Uji seluruh fungsi utama:
   - Halaman publik (`index.php`), filter tag, kalender mood, dan galeri tetap tampil normal.
   - Login, CRUD artikel, pencarian AJAX, CRUD galeri, upload gambar, dan soft delete tetap berjalan normal.
3. Klik tombol **Analisis AI** pada salah satu artikel di menu **Kelola Jurnal**:
   - Aplikasi tidak rusak/crash.
   - Muncul pesan error yang jelas dan **modal Input Manual Tag & Mood** terbuka otomatis.
   - Simpan input manual -> status berubah menjadi `AI: Manual`, dan kegagalan tercatat di tabel `ai_logs`.
4. Kembalikan `'enabled' => true` setelah selesai pengujian.

---

## 4. Panduan Deploy ke Hosting (InfinityFree)

### Langkah 1: Siapkan Hosting & Database
1. Buat akun hosting di InfinityFree dengan subdomain gratis (misalnya `*.great-site.net`, otomatis mendapat SSL/HTTPS) dan pastikan versi PHP adalah **PHP 8.x** (`PHP Options`).
2. Buat database MySQL baru di menu **MySQL Databases**, lalu catat **MySQL Hostname** (`sqlXXX.infinityfree.com`), **Username**, **Password**, dan **Database Name**.
3. Buka **phpMyAdmin** di panel hosting, pilih database yang baru dibuat, lalu **Import** file `database.sql`.

### Langkah 2: Upload File Proyek ke `htdocs/`
1. Upload file berikut ke dalam folder `htdocs/`:
   - Root: `.htaccess`, `admin.php`, `article.php`, `article_search.php`, `dashboard.php`, `gallery.php`, `index.php`, `koneksi.php`, `login.php`, `logout.php`, `upload_foto.php`
   - `api/analyze_article.php`
   - `services/.htaccess`, `services/ai_service.php`
   - `config/.htaccess`
   - `assets/` (seluruh subfolder `bootstrap`, `bootstrap-icons`, `css`, `images`, `js`)
2. **Jangan upload** ke `htdocs/`: folder `.git/`, `.gitignore`, `README.md`, `INSTALL.md`, `database.sql`, `config/config.example.php`, `config/config.local.php` versi lokal, maupun file tes sementara (`test_*.php`).

### Langkah 3: Konfigurasi Server Produksi
1. Buat file `htdocs/config/config.local.php` langsung di File Manager hosting dan isi credential database InfinityFree beserta API key Gemini.
2. Buka `htdocs/.htaccess` di server, lalu aktifkan blok **Force HTTPS** dengan menghapus tanda `# ` pada baris `<IfModule mod_rewrite.c>` sampai `</IfModule>`.

### Langkah 4: Verifikasi Pasca-Deploy
1. Buka `http://domain-anda` -> pastikan otomatis dialihkan ke `https://domain-anda`.
2. Buka `https://domain-anda/config/config.local.php` dan `https://domain-anda/services/ai_service.php` -> pastikan keduanya diblokir dengan **`403 Forbidden`**.
3. Uji login memakai akun demo (`demo` / `demo123`), CRUD artikel & galeri, tombol **Analisis AI**, filter tag, dan kalender mood langsung dari URL publik.

---

## 5. Pemecahan Masalah Umum

| Gejala | Penyebab Umum | Solusi |
| :--- | :--- | :--- |
| Pesan `Koneksi database gagal` | `config/config.local.php` belum dibuat atau nama DB/host salah | Salin `config/config.example.php` menjadi `config/config.local.php`, cek host (`sqlXXX.infinityfree.com` di hosting, `localhost` di lokal) |
| Login selalu gagal meski password benar | Database masih memakai hash MD5 lama | Import ulang `database.sql` terbaru atau buat hash baru lewat `password_hash()` |
| Analisis AI mengembalikan HTTP 503 / 429 | Model sedang padat atau batas rate limit free tier tercapai | Gunakan `gemini-3.5-flash-lite`, tunggu 1 menit, atau gunakan modal **Input Manual** |
| Upload foto ditolak | Ukuran > 500 KB atau file bukan JPG/PNG/GIF asli | Kompres gambar hingga `<= 500 KB` dan pastikan format gambar valid |
| Tampilan lama masih muncul setelah update CSS | Cache browser | Lakukan hard refresh (`Ctrl+F5` di desktop atau tutup-buka tab di HP) |
