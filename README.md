# Smart Journal — Web Daily Journal dengan Fitur AI

Proyek Akhir (UAS) Mata Kuliah **Pemrograman Web 2026**  
Dosen Pengampu: **Danny Oka Ratmana, M.Kom**  
Kelompok: **bolo labubu** (S1 Teknik Informatika — Universitas Dian Nuswantoro)

Smart Journal adalah pengembangan dari aplikasi *Web Daily Journal* berbasis PHP Native dan MySQL dengan tambahan fitur AI (*Proof of Concept*) untuk memberi tag topik otomatis dan menganalisis mood dari setiap tulisan jurnal. Fungsi utama aplikasi tetap berjalan penuh meskipun API AI dimatikan atau mengalami gangguan.

---

## Ringkasan Tautan

| Item | Keterangan |
| :--- | :--- |
| URL Publik | `https://smartjournal.great-site.net` |
| Repositori | `https://github.com/Wikanda286/Smart-Journal` |
| Panduan Instalasi | [INSTALL.md](INSTALL.md) |
| Dokumentasi Teknis | [docs/DOKUMENTASI_TEKNIS.md](docs/DOKUMENTASI_TEKNIS.md) |
| User Guide | [docs/USER_GUIDE.md](docs/USER_GUIDE.md) |
| Slide Presentasi | [docs/Presentasi_Smart_Journal.pptx](docs/Presentasi_Smart_Journal.pptx) |
| Skenario Demo & Q&A | [docs/SKENARIO_DEMO_5_MENIT.md](docs/SKENARIO_DEMO_5_MENIT.md) |
| Akun Demo Penguji | Username: `demo` / Password: `demo123` |

---

## Fitur

### 1. Fungsi Utama (Tetap Jalan Tanpa AI)
- Autentikasi login/logout admin menggunakan `password_hash()`, `password_verify()`, dan `session_regenerate_id(true)`.
- CRUD artikel jurnal (`article`) lengkap dengan upload gambar tervalidasi (`getimagesize()`, maks 500 KB), pencarian AJAX, dan notifikasi pop-up Bootstrap Modal (pola *Post-Redirect-Get*).
- CRUD galeri (`gallery`) dengan upload gambar, `alt_text`, dan `kategori`.
- Audit trail (`created_at`, `created_by`, `updated_at`, `updated_by`) dan *soft delete* (`deleted_at`, `deleted_by`) pada `article` dan `gallery`.
- Halaman publik (`index.php`) menampilkan daftar artikel, modal baca lengkap, jadwal perkuliahan kelas (`Schedule`), carousel galeri 3-frame dinamis, carousel profil 4 anggota tim, serta mode terang/gelap.

### 2. Fitur AI — Smart Journal (MVP)
- **Auto-tagging topik:** AI membaca judul dan isi jurnal, lalu menghasilkan 3–5 tag topik berbahasa Indonesia (`tags` dan `article_tags`).
- **Analisis mood:** AI menilai mood artikel (`positif`, `netral`, `negatif`) beserta satu kata suasana (`mood_word`).
- **Filter halaman publik:** pengunjung dapat memfilter artikel berdasarkan tag topik maupun kata kunci secara langsung.
- **Kalender mood bulanan:** menampilkan ringkasan mood tulisan per tanggal dilengkapi navigasi bulan dan tahun di halaman publik.
- **Penyimpanan hasil di database:** analisis cukup dilakukan sekali per artikel agar hemat kuota API dan halaman publik tetap cepat.

### 3. Ketahanan dan Fallback
- Pemanggilan AI dijalankan melalui endpoint AJAX terpisah (`api/analyze_article.php`) sehingga penyimpanan jurnal biasa tidak ikut terblokir.
- Jika API gagal (`503`/`429`/timeout), nonaktif, atau mengembalikan format JSON tidak valid:
  - Aplikasi tidak rusak dan artikel tetap tersimpan.
  - Modal **Input Manual Tag & Mood** terbuka otomatis agar admin tetap bisa mengisi tag dan mood (`ai_source = 'manual'`).
  - Kegagalan dicatat pada tabel `ai_logs` dan kolom `ai_error`.
- Mode tanpa AI dapat diuji langsung dengan mengubah `'enabled' => false` pada `config/config.local.php`.

### 4. Pengayaan Opsional
- Kolom `article.summary` serta `gallery.alt_text` dan `gallery.kategori` telah disiapkan di skema database untuk pengembangan pengayaan (TL;DR atau auto alt-text multimodal).

---

## Teknologi yang Digunakan

- **Frontend:** HTML, CSS (`assets/css/style.css` tema *forest/sage*), JavaScript, AJAX (jQuery 3.7.1 lokal), Bootstrap 5 lokal, Bootstrap Icons lokal
- **Backend:** PHP Native 8.x (`mysqli`, `cURL`)
- **Database:** MySQL / MariaDB (`InnoDB`, `utf8mb4`)
- **AI Provider:** Google Gemini API (free tier, model `gemini-3.5-flash-lite`, JSON mode melalui `responseSchema`)
- **Hosting:** InfinityFree (PHP 8.4, MySQL/MariaDB, phpMyAdmin, cURL outbound HTTPS aktif, SSL/HTTPS)
- **Lingkungan Lokal:** XAMPP / Laragon (PHP 8.x, MySQL/MariaDB, ekstensi `cURL` aktif)

---

## Struktur Direktori

```text
.
├── api/
│   └── analyze_article.php    # Endpoint AJAX POST (action analyze & manual)
├── assets/
│   ├── bootstrap/             # Bootstrap CSS & JS lokal
│   ├── bootstrap-icons/       # Bootstrap Icons lokal
│   ├── css/
│   │   └── style.css          # Tema forest/sage, dark/light mode, responsif mobile
│   ├── images/                # Aset banner, logo, foto tim, artikel, dan galeri
│   └── js/
│       └── jquery-3.7.1.min.js
├── config/
│   ├── .htaccess              # Blokir akses langsung dari browser (403)
│   ├── config.example.php     # Template konfigurasi (aman di-commit)
│   └── config.local.php       # Konfigurasi DB & API key asli (diabaikan Git)
├── docs/
│   ├── images/                         # 11 screenshot URL publik untuk User Guide
│   ├── DOKUMENTASI_TEKNIS.md           # Arsitektur, alur AI, ERD, keamanan, dan fallback
│   ├── USER_GUIDE.md                   # Panduan penggunaan aplikasi dan fitur AI bergambar
│   ├── Presentasi_Smart_Journal.pptx   # Slide presentasi UAS (10 slide)
│   └── SKENARIO_DEMO_5_MENIT.md        # Skenario demo 5 menit, Q&A, dan lampiran KULINO
├── services/
│   ├── .htaccess              # Blokir akses langsung dari browser (403)
│   └── ai_service.php         # Logika pemanggilan Gemini API, prompt, validasi JSON
├── admin.php                  # Kerangka admin, session guard, modal notifikasi PRG
├── article.php                # CRUD artikel, soft delete, AJAX analisis AI & manual
├── article_search.php         # Pencarian AJAX artikel admin (cek sesi 401)
├── dashboard.php              # Ringkasan jumlah artikel dan galeri aktif
├── gallery.php                # CRUD galeri dan soft delete
├── index.php                  # Halaman publik (artikel, filter, mood, galeri, jadwal, tim)
├── koneksi.php                # Koneksi mysqli berdasarkan config/config.local.php
├── login.php                  # Halaman dan proses login bcrypt
├── logout.php                 # Proses logout
├── upload_foto.php            # Validasi ukuran, ekstensi, dan isi gambar (getimagesize)
├── .gitignore
├── .htaccess                  # Proteksi file sensitif & opsi force HTTPS di hosting
├── database.sql               # Skema database final dan data awal
├── INSTALL.md                 # Panduan instalasi lokal dan hosting
└── README.md
```

---

## Alur Integrasi AI

```mermaid
flowchart LR
    A["Admin (article.php)"] -->|"Klik Analisis AI (AJAX POST)"| B["api/analyze_article.php"]
    B --> C["services/ai_service.php"]
    C -->|"cURL HTTPS + JSON Schema"| D["Google Gemini API"]
    D -->|"JSON tags, mood, mood_word"| C
    C -->|"Validasi ketat"| B
    B -->|"Transaksi DB + log"| E["MySQL (article, tags, article_tags, ai_logs)"]
    E -->|"Tampil di publik"| F["Halaman Publik (index.php)"]
```

---

## Ringkasan Skema Database

Seluruh tabel menggunakan `InnoDB` dengan charset `utf8mb4` (`utf8mb4_unicode_ci`).

| Tabel | Fungsi | Catatan Audit / Soft Delete |
| :--- | :--- | :--- |
| `user` | Akun login admin & demo (password bcrypt) | `created_at`, `created_by`, `updated_at`, `updated_by` |
| `article` | Konten jurnal, mood, ringkasan, status AI | Audit lengkap + soft delete (`deleted_at`, `deleted_by`) |
| `tags` | Master tag topik untuk filter | `created_at` |
| `article_tags` | Relasi many-to-many artikel dan tag | `created_at` (replace dalam transaksi) |
| `gallery` | Konten foto galeri, `alt_text`, `kategori` | Audit lengkap + soft delete (`deleted_at`, `deleted_by`) |
| `ai_logs` | Riwayat sukses/gagal panggilan API AI | `created_at`, `created_by` (append-only) |

Setiap query baca untuk data aktif pada `article` dan `gallery` menyertakan kondisi `WHERE deleted_at IS NULL`.

---

## Cara Menjalankan Singkat

1. Pastikan XAMPP / Laragon memakai **PHP 8.x** dengan ekstensi `mysqli` dan `curl` aktif.
2. Clone repositori ke folder web server lokal.
3. Buat database `webdailyjurnal` di phpMyAdmin lalu import **`database.sql`**.
4. Salin `config/config.example.php` menjadi **`config/config.local.php`**, lalu isi credential DB lokal dan API key Gemini dari Google AI Studio.
5. Buka aplikasi di browser, lalu login dengan akun demo (`demo` / `demo123`).

Langkah rinci lokal dan deploy InfinityFree tersedia di [INSTALL.md](INSTALL.md).

---

## Standar Keamanan

- **API key dan credential database** disimpan hanya di `config/config.local.php` (masuk `.gitignore`), dikirim melalui header `x-goog-api-key`, dan disensor (`[REDACTED]`) bila muncul di pesan error atau log mentah.
- Folder `config/` dan `services/` serta file `.sql`, `.md`, `.env`, dan `.log` diblokir dari akses browser langsung melalui `.htaccess` (`403 Forbidden`).
- Seluruh query database menggunakan **prepared statement** (`mysqli::prepare`).
- Seluruh output dinamis ke HTML di-escape menggunakan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` dan pesan AJAX dirender memakai `.text()` / `textContent`.
- Password disimpan menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Upload gambar memeriksa ukuran (`<= 500 KB`), ekstensi, serta isi gambar nyata via `getimagesize()`.
- Logika pemanggilan AI dipisahkan di `services/ai_service.php` dan tidak dicampur dengan file tampilan.

---

## Tim dan Pembagian Peran (Kelompok bolo labubu)

| Nama | NIM | Peran | Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| Muhamad Wikanda Mulyono | A11.2025.16262 | PM, QA, dan Dokumentasi | Pengelolaan jadwal dan repo, review integrasi, deploy InfinityFree, pengujian (termasuk uji tanpa AI), `database.sql`, `INSTALL.md`, dokumentasi teknis, user guide, dan slide |
| Andhika Hisyam Muhammad Rafi | A11.2025.16251 | Backend AI | `services/ai_service.php`, `api/analyze_article.php`, integrasi Gemini API (`gemini-3.5-flash-lite`), prompt & JSON mode, validasi respons, penanganan error (`503`/`429`/timeout), fallback, simpan tag & mood, pencatatan `ai_logs` |
| Nadine Berliana Haty Imany | A11.2025.16285 | Backend Aplikasi | `koneksi.php`, `login.php` (`password_verify()`), `dashboard.php`, CRUD `article` & `gallery`, `article_search.php`, `upload_foto.php`, audit columns & soft delete (`WHERE deleted_at IS NULL`), prepared statement |
| Naylla Aura Prastica | A11.2025.16286 | Frontend | `index.php` (tampilan tag, filter tag publik, kalender mood bulanan, galeri dinamis, carousel tim), tombol Analisis AI & form input manual fallback di `article.php`, pop-up notifikasi Bootstrap Modal (PRG), interaksi AJAX (`jquery-3.7.1.min.js` lokal), escape output HTML (`htmlspecialchars()`) |

---

## Aturan Kerja Git

- Setiap anggota melakukan commit menggunakan akun GitHub masing-masing secara rutin melalui branch fitur dan Pull Request ke `main`.
- `config/config.local.php`, `.env`, dan file tes sementara diabaikan melalui `.gitignore` agar rahasia tidak pernah masuk ke riwayat repositori.
