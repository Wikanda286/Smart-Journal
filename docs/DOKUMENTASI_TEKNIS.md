# Dokumentasi Teknis — Smart Journal

**Proyek Akhir (UAS) Pemrograman Web 2026**  
Dosen Pengampu: Danny Oka Ratmana, M.Kom  
Kelompok: **bolo labubu** (Universitas Dian Nuswantoro)  
URL Publik: `https://smartjournal.great-site.net`  
Repositori: `https://github.com/Wikanda286/Smart-Journal`

---

## 1. Tujuan dan Ruang Lingkup Sistem

Smart Journal adalah pengembangan dari aplikasi *Web Daily Journal* berbasis PHP Native dan MySQL dengan fitur AI berskala *Proof of Concept* (PoC):
1. **Auto-tagging topik:** mengekstrak 3–5 tag topik berbahasa Indonesia dari judul dan isi jurnal.
2. **Analisis mood:** mengklasifikasikan mood tulisan (`positif`, `netral`, `negatif`) beserta satu kata suasana (`mood_word`).
3. **Visualisasi halaman publik:** filter artikel berdasarkan tag/kata kunci dan kalender mood bulanan (dilengkapi navigasi bulan dan tahun).

Prinsip arsitektur utama: **AI bersifat opsional (degradable)**. Seluruh fungsi inti (login, CRUD artikel, CRUD galeri, upload foto, pencarian AJAX, tampilan publik) tetap berjalan normal meskipun layanan AI dimatikan atau mengalami gangguan.

---

## 2. Arsitektur Sistem

Aplikasi dibagi menjadi 4 lapisan tanggung jawab tanpa mencampur logika pemanggilan AI dengan file tampilan:

```mermaid
flowchart TD
    subgraph Client ["Browser (Frontend)"]
        PUB["index.php (Halaman Publik)"]
        ADM["admin.php + article.php + gallery.php (Admin)"]
        JS["jQuery 3.7.1 Lokal (AJAX)"]
    end

    subgraph App ["Backend Aplikasi (PHP Native 8.x)"]
        AUTH["login.php / logout.php"]
        KONEK["koneksi.php"]
        SEARCH["article_search.php"]
        UPLOAD["upload_foto.php"]
        API["api/analyze_article.php"]
    end

    subgraph AIService ["Lapisan Service & Konfigurasi (Diblokir .htaccess 403)"]
        CFG["config/config.local.php"]
        SVC["services/ai_service.php"]
    end

    subgraph External ["Penyimpanan & Layanan Eksternal"]
        DB[("MySQL / MariaDB (utf8mb4)")]
        GEMINI["Google Gemini API (gemini-3.5-flash-lite)"]
    end

    PUB --> KONEK
    ADM --> KONEK
    ADM --> UPLOAD
    ADM --> JS
    JS -->|"POST keyword"| SEARCH
    JS -->|"POST action=analyze / manual"| API
    AUTH --> KONEK
    SEARCH --> KONEK
    KONEK --> CFG
    KONEK --> DB
    API --> KONEK
    API --> SVC
    SVC -->|"cURL HTTPS + JSON Schema"| GEMINI
    API --> DB
```

### Pemisahan File dan Tanggung Jawab
- **Konfigurasi (`config/config.local.php`):** menyimpan credential DB dan konfigurasi AI (`enabled`, `provider`, `api_key`, `model`, `timeout`, `connect_timeout`). File ini diabaikan Git dan diblokir dari akses browser oleh `config/.htaccess`.
- **Service AI (`services/ai_service.php`):** satu-satunya file yang berkomunikasi dengan Google Gemini API melalui `cURL` HTTPS. Tidak berisi HTML, `echo`, `die()`, maupun query database. Diblokir dari akses browser oleh `services/.htaccess`.
- **Endpoint AJAX (`api/analyze_article.php`):** memvalidasi sesi admin (`401`), method `POST` (`405`), input (`422`), memanggil `ai_service.php`, menyimpan hasil dalam transaksi database, mencatat `ai_logs`, dan mengembalikan respons JSON terstruktur.
- **Backend Aplikasi (`koneksi.php`, `login.php`, `admin.php`, `dashboard.php`, `article.php`, `article_search.php`, `gallery.php`, `upload_foto.php`):** mengelola sesi, CRUD, audit trail, soft delete, dan validasi file gambar.
- **Frontend (`index.php`, `assets/css/style.css`, jQuery lokal):** menampilkan artikel, filter tag, kalender mood, galeri dinamis, carousel tim, dan interaksi AJAX + modal fallback manual.

---

## 3. Alur Proses Integrasi AI (End-to-End)

```mermaid
sequenceDiagram
    actor Admin
    participant UI as article.php (jQuery AJAX)
    participant API as api/analyze_article.php
    participant SVC as services/ai_service.php
    participant AI as Google Gemini API
    participant DB as MySQL

    Admin->>UI: Klik tombol "Analisis AI"
    UI->>UI: Disable tombol & tampilkan loading
    UI->>API: POST action=analyze, article_id
    API->>API: Cek sesi login (401) & method POST (405)
    API->>DB: SELECT artikel aktif (deleted_at IS NULL)
    API->>SVC: analyzeJournalWithAI(judul, isi, config.ai)

    alt AI Nonaktif (enabled=false)
        SVC-->>API: {ok: false, status: "nonaktif"}
        API->>DB: Catat ke ai_logs + ai_error
        API-->>UI: HTTP 503 {fallback_manual: true}
        UI->>Admin: Tampilkan pesan & buka Modal Input Manual
    else AI Aktif
        SVC->>AI: POST HTTPS (x-goog-api-key + responseSchema JSON)
        alt HTTP 200 & JSON Valid
            AI-->>SVC: JSON {tags, mood, mood_word}
            SVC->>SVC: Validasi & normalisasi (3-5 tag, enum mood, 1 kata)
            SVC-->>API: {ok: true, status: "sukses", data}
            API->>DB: BEGIN -> replace article_tags -> UPDATE article -> COMMIT
            API->>DB: INSERT ai_logs (status=sukses, http_code=200)
            API-->>UI: HTTP 200 {ok: true, data}
            UI->>UI: Refresh daftar artikel via loadData()
        else Timeout / HTTP 503 / 429 / JSON Rusak
            AI-->>SVC: Error / respons tidak sesuai
            SVC-->>API: {ok: false, status: "gagal", http_code}
            API->>DB: UPDATE article.ai_status='gagal', ai_error + INSERT ai_logs
            API-->>UI: HTTP 503/502 {ok: false, fallback_manual: true}
            UI->>Admin: Tampilkan alert & buka Modal Input Manual
        end
    end
```

### Mengapa Pemanggilan AI Harus Lewat PHP (Bukan Langsung dari JavaScript)?
1. **Keamanan API key:** apabila panggilan dilakukan dari browser, API key dapat dilihat siapa saja melalui *DevTools Network* atau *View Source*. Melalui PHP, API key tetap berada di server (`config/config.local.php`) dan dikirim via header `x-goog-api-key`.
2. **Validasi & persistensi terpusat:** PHP memvalidasi skema JSON sebelum menyimpannya ke MySQL dan mencatat log di `ai_logs`.
3. **Efisiensi kuota *free tier*:** hasil analisis disimpan di database (cukup dianalisis sekali per artikel). Halaman publik `index.php` hanya membaca MySQL sehingga cepat dan tidak menghabiskan kuota API.

---

## 4. Rancangan Database (ERD)

Seluruh tabel menggunakan mesin penyimpanan `InnoDB` dan charset `utf8mb4` (`utf8mb4_unicode_ci`).

```mermaid
erDiagram
    user {
        int id PK
        varchar username UK
        varchar password
        datetime created_at
        varchar created_by
        datetime updated_at
        varchar updated_by
    }

    article {
        int id PK
        text judul
        text isi
        text gambar
        datetime tanggal
        varchar username
        datetime created_at
        varchar created_by
        datetime updated_at
        varchar updated_by
        datetime deleted_at
        varchar deleted_by
        enum mood
        varchar mood_word
        text summary
        enum ai_status
        enum ai_source
        datetime ai_analyzed_at
        varchar ai_error
    }

    tags {
        int id PK
        varchar name UK
        varchar slug UK
        datetime created_at
    }

    article_tags {
        int article_id PK,FK
        int tag_id PK,FK
        enum source
        datetime created_at
    }

    gallery {
        int id PK
        varchar judul
        varchar gambar
        datetime tanggal
        varchar username
        datetime created_at
        varchar created_by
        datetime updated_at
        varchar updated_by
        datetime deleted_at
        varchar deleted_by
        varchar alt_text
        varchar kategori
    }

    ai_logs {
        int id PK
        int article_id FK
        varchar provider
        varchar model
        enum status
        int http_code
        text error_message
        text raw_response
        datetime created_at
        varchar created_by
    }

    article ||--o{ article_tags : "memiliki"
    tags ||--o{ article_tags : "digunakan_pada"
    article ||--o{ ai_logs : "dicatat_di"
```

### Kebijakan Audit Trail & Soft Delete
- **`article` dan `gallery`:** memakai audit lengkap (`created_at`, `created_by`, `updated_at`, `updated_by`) dan *soft delete* (`deleted_at`, `deleted_by`). Aksi hapus tidak menghilangkan baris DB maupun file gambar fisik, dan seluruh query baca data aktif memfilter `WHERE deleted_at IS NULL`.
- **`article_tags`:** tabel relasi *many-to-many*; saat artikel dianalisis ulang atau diubah manual, relasi lama diganti dalam satu transaksi (`begin_transaction` / `commit` / `rollback`) agar konsisten.
- **`ai_logs`:** bersifat *append-only* (hanya tambah, tanpa edit/hapus) sebagai jejak audit keberhasilan maupun kegagalan API AI.

---

## 5. Karakteristik Provider AI, Prompting & Ketahanan

### Pemilihan Model (Temuan Pengujian Nyata di InfinityFree)
Saat pengujian koneksi `cURL` langsung dari hosting InfinityFree (`PHP 8.4.29`):
- Model **`gemini-3.8-flash`** mengembalikan **`HTTP 503 UNAVAILABLE`** (*"This model is currently experiencing high demand"*).
- Model **`gemini-3.5-flash-lite`** mengembalikan **`HTTP 200 OK`** secara cepat dan konsisten dengan struktur JSON tepat sesuai skema.

Berdasarkan hasil tersebut, `gemini-3.5-flash-lite` ditetapkan sebagai model default pada `config/config.example.php` dan `services/ai_service.php`.

### Pengendalian Prompt & Validasi Respons
- Input dibatasi panjang wajar (`judul` maks 300 karakter, `isi` maks 4000 karakter) untuk menghemat token dan menjaga waktu respons.
- Request menggunakan `generationConfig.responseMimeType = "application/json"` serta `responseSchema` eksplisit (`tags` array string, `mood` enum `positif|netral|negatif`, `mood_word` string).
- Meskipun JSON mode aktif, `parseGeminiJournalResponse()` tetap melakukan validasi ketat di sisi PHP: membersihkan wrapper markdown code fence jika muncul, menormalisasi tag (`lowercase`, tanpa `#`, unik, maks 5 tag, maks 50 karakter), memverifikasi `mood` masuk enum yang sah, dan memotong `raw_response` (maks 4000 karakter) sebelum dicatat ke `ai_logs`.

### Penanganan Kegagalan & Jalur Fallback
- `CURLOPT_CONNECTTIMEOUT` (10 detik) dan `CURLOPT_TIMEOUT` (20 detik) mencegah request menggantung.
- Kode HTTP `503`, `429`, `400`, `401`, `403`, `404`, error `cURL`, maupun JSON rusak ditangani tanpa memicu fatal error PHP dan tanpa merusak isi artikel.
- Endpoint mengembalikan `fallback_manual: true` sehingga frontend langsung membuka **Modal Input Manual Tag & Mood** (`action=manual`).

---

## 6. Implementasi Keamanan Dasar

| Aspek | Implementasi di Smart Journal |
| :--- | :--- |
| **SQL Injection** | Seluruh query dengan input pengguna memakai `mysqli::prepare()` dan `bind_param()`. |
| **XSS (Cross-Site Scripting)** | Seluruh output dinamis di PHP di-escape dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`; pesan server di JavaScript dirender melalui `.text()` / `textContent` (bukan `.html()`). |
| **Autentikasi & Sesi** | Password di-hash menggunakan `password_hash()` (bcrypt) dan diverifikasi via `password_verify()`, disertai `session_regenerate_id(true)`. Endpoint AJAX (`article_search.php`, `api/analyze_article.php`) dan halaman admin menolak akses tanpa sesi (`401` / redirect). |
| **Perlindungan Rahasia** | API key & credential DB hanya ada di `config/config.local.php` (masuk `.gitignore`), dikirim melalui header `x-goog-api-key`, dan disensor menjadi `[REDACTED]` bila terbawa di pesan error/log. |
| **Proteksi Web Server** | `.htaccess` di root, `config/`, dan `services/` mematikan `Options -Indexes`, memblokir akses langsung ke file sensitif (`403 Forbidden`), dan mengarahkan HTTP ke HTTPS di hosting. |
| **Keamanan Upload & File** | `upload_foto.php` memvalidasi `$_FILES['error']`, ukuran `<= 500 KB`, ekstensi whitelist, dan **isi file nyata** via `getimagesize()`, dengan penamaan file acak unik. Penghapusan gambar lama membaca nama file dari database (bukan input form) dan memakai `basename()`. |
| **Navigasi & PRG** | Parameter `admin.php?page=` dibatasi whitelist ketat `['dashboard', 'article', 'gallery']`. Aksi POST admin memakai pola *Post-Redirect-Get* (HTTP `303`) + modal Bootstrap. |
