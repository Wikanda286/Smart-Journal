# Smart Journal — Web Daily Journal dengan Fitur AI

Proyek Akhir (UAS) Mata Kuliah **Pemrograman Web 2026**  
Dosen Pengampu: **Danny Oka Ratmana, M.Kom**

Smart Journal adalah pengembangan dari aplikasi *Web Daily Journal* berbasis PHP Native dan MySQL dengan tambahan fitur AI (*Proof of Concept*) untuk memberi tag topik otomatis dan menganalisis mood dari setiap tulisan jurnal. Fungsi utama aplikasi tetap berjalan penuh meskipun API AI dimatikan atau mengalami gangguan.

---

## Ringkasan Tautan

| Item | Keterangan |
| :--- | :--- |
| URL Publik | `https://smartjournal.great-site.net` |
| Repositori | *(isi URL repo GitHub/GitLab kelompok)* |
| Panduan Instalasi | Lihat `INSTALL.md` |
| Akun Demo Penguji | *(isi akun uji setelah deploy final; jangan gunakan password akun hosting)* |

---

## Fitur

### 1. Fungsi Utama (Tetap Jalan Tanpa AI)
- Autentikasi login/logout admin menggunakan `password_hash()` dan `password_verify()`.
- CRUD artikel jurnal (`article`) lengkap dengan upload gambar dan pencarian AJAX.
- CRUD galeri (`gallery`) dengan upload gambar.
- Audit trail (`created_at`, `created_by`, `updated_at`, `updated_by`) dan *soft delete* (`deleted_at`, `deleted_by`) pada `article` dan `gallery`.
- Halaman publik (`index.php`) menampilkan daftar artikel dan galeri.

### 2. Fitur AI — Smart Journal (MVP)
- **Auto-tagging topik:** AI membaca judul dan isi jurnal, lalu menghasilkan 3–5 tag topik berbahasa Indonesia (`tags` dan `article_tags`).
- **Analisis mood:** AI menilai mood artikel (`positif`, `netral`, `negatif`) beserta satu kata suasana (`mood_word`).
- **Filter halaman publik:** pengunjung dapat memfilter artikel berdasarkan tag topik.
- **Kalender mood bulanan:** menampilkan ringkasan mood tulisan per bulan di halaman publik.
- **Penyimpanan hasil di database:** analisis cukup dilakukan sekali per artikel agar hemat kuota API dan halaman publik tetap cepat.

### 3. Ketahanan dan Fallback
- Pemanggilan AI dijalankan melalui endpoint AJAX terpisah sehingga penyimpanan jurnal biasa tidak ikut terblokir.
- Jika API gagal, timeout, kuota habis, atau mengembalikan format JSON tidak valid:
  - Aplikasi tidak rusak dan artikel tetap tersimpan.
  - Admin dapat mengisi tag dan mood secara manual (`ai_source = 'manual'`).
  - Kegagalan dicatat pada tabel `ai_logs` dan kolom `ai_error`.
- Mode tanpa AI dapat diuji langsung dengan mengubah `'enabled' => false` pada `config/config.local.php`.

### 4. Pengayaan Opsional (Dikerjakan Jika MVP Selesai Sebelum 2 Januari 2027)
- Ringkasan otomatis 1–2 kalimat per artikel (kolom `summary` sudah tersedia di tabel `article`).
- Alt-text dan kategori foto galeri otomatis (kolom `alt_text` dan `kategori` sudah tersedia di tabel `gallery`).

---

## Teknologi yang Digunakan

- **Frontend:** HTML, CSS, JavaScript, AJAX (jQuery 3.7.1 lokal), Bootstrap lokal, Bootstrap Icons lokal
- **Backend:** PHP Native 8.x (`mysqli`, `cURL`)
- **Database:** MySQL / MariaDB (`utf8mb4`)
- **AI Provider:** Google Gemini API (free tier, JSON mode melalui `responseSchema`)
- **Hosting:** InfinityFree (PHP 8.4, MySQL/MariaDB, phpMyAdmin, cURL aktif, HTTPS)
- **Lingkungan Lokal:** XAMPP / Laragon (PHP 8.x, MySQL/MariaDB, ekstensi `cURL` aktif)

---

## Struktur Direktori

```text
.
├── api/
│   └── analyze_article.php    # Endpoint AJAX untuk memicu analisis AI dari admin
├── assets/
│   ├── bootstrap/             # Bootstrap CSS & JS lokal
│   ├── bootstrap-icons/       # Bootstrap Icons lokal
│   ├── images/                # Gambar artikel & galeri
│   └── js/
│       └── jquery-3.7.1.min.js
├── config/
│   ├── .htaccess              # Blokir akses langsung dari browser
│   ├── config.example.php     # Template konfigurasi (aman di-commit)
│   └── config.local.php       # Konfigurasi DB & API key asli (diabaikan Git)
├── services/
│   ├── .htaccess              # Blokir akses langsung dari browser
│   └── ai_service.php         # Logika pemanggilan Gemini API, prompt, validasi JSON, logging
├── admin.php                  # Kerangka halaman admin dan validasi sesi
├── article.php                # CRUD artikel, soft delete, tombol analisis AI, fallback manual
├── article_search.php         # Pencarian AJAX artikel di halaman admin
├── dashboard.php              # Ringkasan jumlah artikel dan galeri
├── gallery.php                # CRUD galeri dan soft delete
├── index.php                  # Halaman publik (artikel, filter tag, kalender mood, galeri)
├── koneksi.php                # Koneksi mysqli berdasarkan config/config.local.php
├── login.php                  # Halaman dan proses login
├── logout.php                 # Proses logout
├── upload_foto.php            # Validasi dan penyimpanan file gambar
├── .gitignore
├── .htaccess                  # Proteksi file sensitif & opsi force HTTPS di hosting
├── database.sql               # Skema database dan data awal
├── INSTALL.md                 # Panduan instalasi lengkap
└── README.md
```

---

## Alur Integrasi AI

```mermaid
flowchart LR
    A["Admin (article.php)"] -->|"Klik Analisis AI (AJAX)"| B["api/analyze_article.php"]
    B --> C["services/ai_service.php"]
    C -->|"cURL HTTPS + JSON"| D["Google Gemini API"]
    D -->|"JSON tags & mood"| C
    C -->|"Validasi respons"| E["MySQL (article, tags, article_tags, ai_logs)"]
    E -->|"Tampil di halaman"| F["Halaman Publik (index.php)"]
```

---

## Ringkasan Skema Database

Seluruh tabel menggunakan `InnoDB` dengan charset `utf8mb4` (`utf8mb4_unicode_ci`).

| Tabel | Fungsi | Catatan Audit / Soft Delete |
| :--- | :--- | :--- |
| `user` | Akun login admin (password bcrypt) | `created_at`, `created_by`, `updated_at`, `updated_by` |
| `article` | Konten jurnal, mood, ringkasan, status AI | Audit lengkap + soft delete (`deleted_at`, `deleted_by`) |
| `tags` | Master tag topik untuk filter | `created_at` |
| `article_tags` | Relasi many-to-many artikel dan tag | `created_at` (hard delete saat update relasi) |
| `gallery` | Konten foto galeri, `alt_text`, `kategori` | Audit lengkap + soft delete (`deleted_at`, `deleted_by`) |
| `ai_logs` | Riwayat sukses/gagal panggilan API AI | `created_at`, `created_by` (append-only) |

Setiap query baca untuk data aktif pada `article` dan `gallery` wajib menyertakan kondisi `WHERE deleted_at IS NULL`.

---

## Cara Menjalankan Secara Lokal

1. **Siapkan environment:** Pastikan **XAMPP** atau **Laragon** menggunakan **PHP 8.x** dan ekstensi `curl` serta `mysqli` aktif di `php.ini`.
2. **Clone repositori** ke folder web server lokal (misalnya `htdocs/smartjournal` pada XAMPP atau `www/smartjournal` pada Laragon).
3. **Buat database dan import skema:**
   - Buka phpMyAdmin lokal.
   - Buat database bernama `webdailyjurnal`.
   - Import file `database.sql` ke database tersebut.
4. **Siapkan konfigurasi lokal:**
   - Salin `config/config.example.php` menjadi `config/config.local.php`.
   - Sesuaikan konfigurasi database lokal (`host`, `user`, `pass`, `name`).
   - Dapatkan API key gratis di Google AI Studio (`https://aistudio.google.com/`), lalu isi pada bagian `'api_key'`.
5. **Jalankan aplikasi:**
   - Buka `http://localhost/smartjournal/` di browser.
   - Untuk menguji kondisi API AI dimatikan, ubah `'enabled' => false` di `config/config.local.php`.

Langkah instalasi rinci beserta konfigurasi hosting tersedia di `INSTALL.md`.

---

## Cara Deploy ke Hosting (InfinityFree)

1. Pastikan versi PHP hosting adalah **PHP 8.x** dan SSL/HTTPS aktif (otomatis untuk subdomain `*.great-site.net`).
2. Buat database MySQL di panel hosting, lalu import `database.sql` melalui phpMyAdmin hosting.
3. Upload seluruh file proyek (kecuali file lokal yang diabaikan Git seperti `test_curl.php`) ke dalam folder `htdocs/`.
4. Buat `config/config.local.php` di server dengan detail database hosting (`sqlXXX.infinityfree.com`, username, password, nama database) dan API key Gemini.
5. Aktifkan baris *force HTTPS* di `.htaccess` root jika dibutuhkan.
6. Uji seluruh alur dari URL publik, termasuk skenario normal dan skenario AI dinonaktifkan.

---

## Standar Keamanan

- **API key dan credential database** disimpan hanya di `config/config.local.php`, masuk `.gitignore`, dan tidak pernah ada di repositori.
- Folder `config/` dan `services/` serta file `.sql`, `.md`, `.env`, dan `.log` diblokir dari akses browser langsung melalui `.htaccess`.
- Seluruh query database menggunakan **prepared statement** (`mysqli::prepare`).
- Seluruh output dinamis ke HTML di-escape menggunakan `htmlspecialchars()`.
- Password disimpan menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Logika pemanggilan AI dipisahkan di `services/ai_service.php` dan tidak dicampur dengan file tampilan.

---

## Tim dan Pembagian Peran

| Nama | NIM | Peran | Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| Muhamad Wikanda Mulyono | A11.2025.16262 | PM, QA, dan Dokumentasi | Pengelolaan jadwal dan repo, review integrasi, pengujian (termasuk uji tanpa AI), `database.sql`, `INSTALL.md`, dokumentasi teknis, user guide, dan slide |
| Andhika Hisyam Muhammad Rafi | A11.2025.16251 | Backend AI | `services/ai_service.php`, `api/analyze_article.php`, integrasi Gemini API (`gemini-3.5-flash-lite`), prompt & JSON mode, validasi respons, penanganan error (`503`/`429`/timeout), fallback, simpan tag & mood, pencatatan `ai_logs` |
| Nadine Berliana Haty Imany | A11.2025.16285 | Backend Aplikasi | `koneksi.php`, `login.php` (`password_verify()`), `dashboard.php`, CRUD `article` & `gallery`, `article_search.php`, `upload_foto.php`, audit columns & soft delete (`WHERE deleted_at IS NULL`), prepared statement |
| Naylla Aura Prastica | A11.2025.16286 | Frontend | `index.php` (tampilan tag, filter tag publik, kalender mood bulanan, galeri dinamis), tombol Analisis AI & form input manual fallback di `article.php`, interaksi AJAX (`jquery-3.7.1.min.js` lokal), escape output HTML (`htmlspecialchars()`) |

---

## Aturan Kerja Git

- Setiap anggota wajib melakukan commit menggunakan akun Git masing-masing secara rutin.
- Selalu lakukan `git pull` sebelum mulai bekerja atau sebelum `git push`.
- Jangan pernah meng-commit `config/config.local.php`, `.env`, `test_curl.php`, atau file lain yang berisi password/API key.
- Gunakan pesan commit yang singkat dan jelas menjelaskan perubahan.
