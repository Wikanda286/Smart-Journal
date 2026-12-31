# User Guide — Smart Journal

Panduan penggunaan aplikasi **Smart Journal** untuk pengunjung halaman publik dan administrator (pengelola jurnal dan fitur AI).

- **URL Aplikasi Publik:** `https://smartjournal.great-site.net`
- **Akun Demo Penguji:** Username `demo` | Password `demo123`

---

## 1. Halaman Publik (`index.php`)

Halaman publik dapat diakses tanpa login dan tetap berjalan normal walaupun layanan AI dinonaktifkan.

### 1.1 Beranda, Navigasi & Mode Gelap/Terang
1. Buka `https://smartjournal.great-site.net`.
2. Gunakan menu navigasi atas untuk berpindah ke bagian **Home**, **Article**, **Mood**, **Gallery**, **Schedule**, dan **Tim**.
3. Klik tombol **Gelap / Terang** di bilah navigasi untuk mengganti tema tampilan sesuai kenyamanan mata.

![Tampilan Beranda Halaman Publik Smart Journal](images/01-beranda.png)

### 1.2 Membaca Artikel, Filter Tag & Pencarian
1. Gulir ke bagian **Article**.
2. Setiap kartu artikel menampilkan gambar, tanggal, **badge mood + kata suasana** (jika sudah dianalisis AI atau diisi manual), ringkasan isi, dan daftar **tag topik**.
3. Klik salah satu chip tag di atas daftar artikel untuk menyaring artikel sesuai topik tertentu, atau klik **Semua** untuk menampilkan kembali seluruh artikel.
4. Ketik kata kunci pada kolom pencarian di kanan atas untuk mencari berdasarkan judul, isi, mood, maupun tag.
5. Klik **Baca lengkap** pada kartu artikel untuk membuka seluruh isi jurnal di dalam modal.

![Daftar Artikel, Filter Tag, dan Pencarian di Halaman Publik](images/02-artikel-filter.png)

### 1.3 Kalender Mood Bulanan
1. Gulir ke bagian **Mood**.
2. Kalender menampilkan warna suasana tulisan per tanggal pada bulan yang dipilih:
   - **Positif** (kuning/ochre)
   - **Netral** (hijau muda/mint)
   - **Negatif** (merah koral)
   - **Tanpa jurnal** (hijau gelap)
3. Gunakan tombol panah kiri/kanan atau dropdown bulan dan tahun lalu klik **Lihat** untuk melihat pola mood pada bulan lain (misalnya Desember 2026).
4. Arahkan kursor pada tanggal bertanda warna untuk melihat judul dan suasana jurnal pada hari tersebut. Kartu **Refleksi Bulanan** di sebelah kanan merangkum jumlah jurnal per kategori mood.

![Kalender Mood Bulanan dan Refleksi Bulanan](images/03-kalender-mood.png)

### 1.4 Galeri Foto & Profil Tim
1. Pada bagian **Gallery**, foto aktif dari database tampil dalam carousel 3-frame. Gunakan tombol **Sebelumnya**, **Berikutnya**, **Putar/Jeda**, atau klik foto tengah untuk memperbesar di lightbox.
2. Bagian **Schedule** menampilkan jadwal perkuliahan mingguan tim lengkap dengan filter per hari.
3. Bagian **Tim Smart Journal** menampilkan keempat anggota tim (Wikanda, Andhika, Nadine, Naylla) satu per satu dalam carousel.

![Carousel Galeri Halaman Publik](images/04-galeri-publik.png)

![Carousel Profil Tim Smart Journal](images/04b-profil-tim.png)

---

## 2. Login dan Dashboard Admin

### 2.1 Login Admin
1. Klik tombol **Masuk** di pojok kanan atas halaman publik (atau buka `https://smartjournal.great-site.net/login.php`).
2. Masukkan username dan password (untuk penguji: `demo` / `demo123`), lalu klik **Masuk ke Dashboard**.
3. Jika username/password kosong atau salah, sistem menampilkan pesan kesalahan dan kolom password tetap dikosongkan.

![Halaman Login Smart Journal](images/05-login.png)

### 2.2 Dashboard Admin
Setelah login berhasil, admin diarahkan ke **Dashboard** yang menampilkan:
- Ringkasan jumlah **Total Artikel** aktif dan **Artikel Bulan Ini**.
- Ringkasan jumlah **Foto Galeri** aktif.
- Daftar **Catatan Terbaru** dan tombol pintasan ke pengelolaan jurnal maupun situs publik.

![Dashboard Admin Smart Journal](images/06-dashboard-admin.png)

---

## 3. Mengelola Artikel & Fitur AI (`Kelola Jurnal`)

Buka menu **Kelola Jurnal** pada navigasi admin.

### 3.1 Tambah, Cari, Edit & Hapus Artikel (Soft Delete)
1. **Tambah artikel:** klik **Tulis jurnal**, isi Judul, Isi Jurnal, dan Gambar opsional (`JPG/PNG/GIF`, maks `500 KB`), lalu klik **Simpan jurnal**. Notifikasi berhasil akan muncul dalam pop-up Bootstrap Modal.
2. **Cari artikel:** ketik kata kunci di kolom **Cari artikel** — daftar artikel diperbarui otomatis melalui AJAX tanpa memuat ulang halaman.
3. **Edit artikel:** klik tombol **Edit** pada baris artikel, ubah data, lalu klik **Simpan perubahan**.
4. **Hapus artikel:** klik **Hapus** lalu konfirmasi **Ya, hapus**. Artikel dihapus dengan metode *soft delete* sehingga tidak lagi tampil di publik maupun admin, namun data historisnya tetap terjaga di database.

![Halaman Kelola Jurnal Admin](images/07-kelola-jurnal.png)

### 3.2 Menjalankan Analisis AI (Auto-Tagging & Deteksi Mood)
1. Pada baris artikel yang ingin dianalisis, klik tombol **Analisis AI**.
2. Tombol akan berubah menjadi indikator loading (**Menganalisis...**) selama server mengirim teks jurnal ke Google Gemini API.
3. Setelah berhasil:
   - Muncul notifikasi sukses di bagian atas daftar.
   - Baris artikel otomatis diperbarui menampilkan badge **`AI: Sukses`**, badge **Mood + kata suasana**, dan daftar **tag topik (`#...`)**.
   - Hasil analisis langsung tersimpan di database dan otomatis muncul di halaman publik (kartu artikel, chip filter tag, dan kalender mood).

![Hasil Analisis AI Sukses pada Kelola Jurnal](images/08-hasil-analisis-ai.png)

### 3.3 Jalur Fallback Manual (Saat AI Gagal atau Dimatikan)
1. Apabila layanan AI sedang dimatikan (`enabled = false`), kuota habis, timeout, atau mengalami gangguan (misalnya HTTP `503`):
   - Artikel tetap aman dan aplikasi tidak error.
   - Muncul pesan pemberitahuan di layar, kegagalan dicatat pada tabel `ai_logs`, dan **Modal Input Manual Tag & Mood** terbuka otomatis.
2. Admin juga dapat membuka modal tersebut kapan saja dengan mengklik tombol **Manual** pada baris artikel.
3. Isi:
   - **Tag:** 1–5 tag dipisahkan dengan koma (contoh: `kuliah, pemrograman, database`).
   - **Mood:** pilih `positif`, `netral`, atau `negatif`.
   - **Kata Suasana (`mood_word`):** tepat 1 kata tanpa spasi (contoh: `semangat`, `tenang`, `lelah`).
4. Klik **Simpan Manual**. Badge artikel berubah menjadi **`AI: Manual`** dan hasilnya langsung tampil di halaman publik.

![Modal Input Manual Tag dan Mood sebagai Fallback AI](images/09-fallback-manual.png)

---

## 4. Mengelola Galeri (`Gallery`)

1. Buka menu **Gallery** pada navigasi admin.
2. Klik **Tambah foto**, masukkan Judul, pilih file foto (`JPG/PNG/GIF`, maks `500 KB`), serta opsional Alt Text dan Kategori, lalu klik **Simpan foto**.
3. File non-gambar yang diganti ekstensinya atau file lebih dari `500 KB` akan ditolak otomatis oleh sistem.
4. Klik **Edit** untuk memperbarui informasi foto atau **Hapus** untuk melakukan *soft delete*.
5. Klik **Keluar (`demo`)** di pojok kanan atas untuk mengakhiri sesi admin.

![Halaman Kelola Galeri Admin](images/10-kelola-galeri.png)
