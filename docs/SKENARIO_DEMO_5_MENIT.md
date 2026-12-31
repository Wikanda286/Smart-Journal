# Skenario Presentasi, Demo 5 Menit, dan Panduan Tanya Jawab

Dokumen ini menjadi pegangan gladi bersih bagi seluruh anggota kelompok **bolo labubu** agar presentasi tatap muka dan demo langsung dari URL publik berjalan tuntas dalam **<= 5 menit** serta seluruh anggota memahami alur sistem secara menyeluruh.

- **URL Publik (Demo):** `https://smartjournal.great-site.net`
- **Repositori GitHub:** `https://github.com/Wikanda286/Smart-Journal`
- **Akun Uji Penguji:** `demo` / `demo123`

---

## 1. Pembagian Durasi Presentasi & Demo (Total 5 Menit)

| Waktu | Pembicara | Topik | Aksi / Layar yang Ditampilkan |
| :--- | :--- | :--- | :--- |
| **00:00 – 00:50** (50 dtk) | **Muhamad Wikanda Mulyono** (`A11.2025.16262` — PM, QA & Docs) | Pengenalan Smart Journal, ruang lingkup PoC, arsitektur sistem, dan pembagian kerja tim | Slide 1–4; buka `https://smartjournal.great-site.net` (tunjukkan URL publik + gembok HTTPS) |
| **00:50 – 01:55** (65 dtk) | **Nadine Berliana Haty Imany** (`A11.2025.16285` — Backend Aplikasi) | Prasyarat aplikasi utama (tanpa AI), database 6 tabel + audit/soft delete, dan keamanan dasar | Login pakai `demo` / `demo123`; tunjukkan Dashboard, tambah/edit/soft delete artikel atau galeri, tunjukkan pop-up modal Bootstrap & `403 Forbidden` pada `/config/config.local.php` |
| **01:55 – 03:20** (85 dtk) | **Andhika Hisyam Muhammad Rafi** (`A11.2025.16251` — Backend AI) | Alur integrasi AI end-to-end (`article.php` -> `api/analyze_article.php` -> `services/ai_service.php` -> Gemini `3.5-flash-lite` -> MySQL), JSON schema, ketahanan & fallback | Klik **Analisis AI** pada 1 artikel -> tunggu badge `AI: Sukses` + mood + `#tags`; jelaskan temuan HTTP `503` pada `3.8-flash` vs `3.5-flash-lite`, klik tombol **Manual** untuk tunjukkan jalur fallback, dan sebutkan pencatatan `ai_logs` |
| **03:20 – 04:30** (70 dtk) | **Naylla Aura Prastica** (`A11.2025.16286` — Frontend) | Tampilan hasil AI di halaman publik, filter tag, kalender mood, galeri dinamis, dan mode gelap/terang | Buka `index.php` -> klik chip tag untuk memfilter artikel, buka modal **Baca lengkap**, tunjukkan **Kalender Mood** + navigasi bulan/tahun, carousel **Gallery**, **Schedule**, dan **Tim Smart Journal** |
| **04:30 – 05:00** (30 dtk) | **Muhamad Wikanda Mulyono** | Kesimpulan, kesiapan dokumentasi (`database.sql`, `INSTALL.md`, `USER_GUIDE.md`), dan penutup | Slide penutup; siap sesi tanya jawab |

---

## 2. Persiapan Sebelum Maju Presentasi

1. **Buka 3 tab siap pakai** di browser laptop presentasi:
   - Tab 1: `https://smartjournal.great-site.net` (halaman publik)
   - Tab 2: `https://smartjournal.great-site.net/login.php` (siap login `demo` / `demo123`)
   - Tab 3: `https://github.com/Wikanda286/Smart-Journal` (tunjukkan struktur repo, commit 4 akun, `database.sql`, `INSTALL.md`, `docs/`)
2. **Siapkan 1 artikel berstatus `AI: Belum`** sebelum demo agar klik tombol **Analisis AI** langsung memperlihatkan transisi nyata dari `Belum` -> `Menganalisis...` -> `AI: Sukses`.
3. **Siapkan video rekaman layar demo cadangan (`<= 5 menit`)** tersimpan offline di laptop (untuk jaga-jaga jika Wi-Fi kampus lambat atau hosting sedang padat).
4. **Pastikan `config/config.local.php` di hosting dalam posisi `'enabled' => true`** sebelum presentasi dimulai.

---

## 3. Panduan Pertanyaan Penguji (Wajib Dipahami Semua Anggota)

1. **Kenapa pemanggilan API AI harus lewat PHP, bukan langsung dari JavaScript browser?**
   - Agar API key tidak pernah terekspos ke browser (DevTools/View Source). Di Smart Journal, API key disimpan hanya di `config/config.local.php` (diabaikan Git dan diblokir `.htaccess` `403`), lalu dikirim oleh `services/ai_service.php` melalui header `x-goog-api-key`.
2. **Bagaimana memastikan aplikasi utama tetap berjalan jika API AI dimatikan atau gagal?**
   - Penyimpanan artikel/galeri dipisahkan dari analisis AI. Analisis AI dipicu lewat endpoint AJAX terpisah (`api/analyze_article.php`). Jika `enabled = false`, timeout, HTTP `503`/`429`, atau JSON rusak, aplikasi tidak crash, kegagalan dicatat ke `ai_logs` dan `article.ai_error`, lalu modal **Input Manual Tag & Mood** terbuka otomatis.
3. **Kenapa hasil analisis AI disimpan ke database MySQL?**
   - Untuk menghemat kuota *free tier* Gemini (cukup dianalisis sekali per artikel) dan menjaga kecepatan halaman publik `index.php` karena tidak perlu memanggil API AI setiap kali pengunjung membuka halaman.
4. **Bagaimana cara memastikan output AI konsisten dan tidak merusak aplikasi?**
   - Di sisi request, kami memakai `responseMimeType: "application/json"` dan `responseSchema` (menentukan tipe `tags`, enum `mood`, dan `mood_word`). Di sisi PHP (`parseGeminiJournalResponse()`), respons tetap divalidasi ulang secara ketat sebelum masuk transaksi database.
5. **Mengapa memilih model `gemini-3.5-flash-lite`?**
   - Saat pengujian langsung di InfinityFree (`PHP 8.4`), model `gemini-3.8-flash` sempat mengembalikan `HTTP 503 UNAVAILABLE` (*high demand*), sedangkan `gemini-3.5-flash-lite` konsisten `HTTP 200` dan lebih cepat untuk klasifikasi singkat.
6. **Apa saja langkah keamanan dasar yang diterapkan?**
   - Prepared statement (`mysqli::prepare`) di semua query berparameter, `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` untuk output HTML dan `.text()`/`textContent` di JS, `password_hash()` + `password_verify()` + `session_regenerate_id(true)` untuk autentikasi, `getimagesize()` + batas 500 KB pada upload gambar, `.htaccess` `403` untuk `config/` & `services/`, serta sensor `[REDACTED]` pada error/log AI.
7. **Mengapa memakai *soft delete* pada `article` dan `gallery`?**
   - Agar data dan hasil analisis AI tidak hilang permanen jika terhapus tidak sengaja, serta menjaga histori audit (`deleted_at`, `deleted_by`). Seluruh query baca data aktif memfilter `WHERE deleted_at IS NULL`.

---

## 4. Lampiran Pengumpulan KULINO (Siap Salin)

```text
Proyek Akhir Pemrograman Web 2026 — Smart Journal (Kelompok bolo labubu)

Anggota Kelompok:
1. Muhamad Wikanda Mulyono (A11.2025.16262) — PM, QA, dan Dokumentasi
2. Andhika Hisyam Muhammad Rafi (A11.2025.16251) — Backend AI
3. Nadine Berliana Haty Imany (A11.2025.16285) — Backend Aplikasi
4. Naylla Aura Prastica (A11.2025.16286) — Frontend

URL Aplikasi Publik : https://smartjournal.great-site.net
URL Repositori Git  : https://github.com/Wikanda286/Smart-Journal
Akun Uji Penguji    : username = demo | password = demo123
Panduan Instalasi   : INSTALL.md (di root repositori)
Skema Database      : database.sql (di root repositori)
Dokumentasi Teknis  : docs/DOKUMENTASI_TEKNIS.md
User Guide          : docs/USER_GUIDE.md
Slide Presentasi    : docs/Presentasi_Smart_Journal.pptx
```
