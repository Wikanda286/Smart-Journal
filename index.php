<?php
include "koneksi.php";

function sjEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function sjTableExists(mysqli $conn, string $table): bool
{
    $escaped = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '{$escaped}'");
    return $res instanceof mysqli_result && $res->num_rows > 0;
}

function sjColumnExists(mysqli $conn, string $table, string $column): bool
{
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'");
    return $res instanceof mysqli_result && $res->num_rows > 0;
}

$dbError = '';
$articles = [];
$allTags = [];
$articleTagsMap = [];

try {
    if (!sjTableExists($conn, 'article')) {
        $dbError = 'Tabel article belum tersedia di database. Import database.sql atau buat tabel article terlebih dahulu.';
    } else {
        $hasDeletedAt = sjColumnExists($conn, 'article', 'deleted_at');
        $whereClause = $hasDeletedAt ? 'WHERE deleted_at IS NULL' : '';
        $sql = "SELECT * FROM article {$whereClause} ORDER BY tanggal DESC";
        $hasil = $conn->query($sql);

        if ($hasil instanceof mysqli_result) {
            while ($row = $hasil->fetch_assoc()) {
                $articles[] = $row;
            }
        }

        if (sjTableExists($conn, 'tags') && sjTableExists($conn, 'article_tags')) {
            $tagSql = "SELECT at.article_id, t.name
                       FROM article_tags at
                       INNER JOIN tags t ON t.id = at.tag_id
                       ORDER BY t.name ASC";
            $tagRes = $conn->query($tagSql);
            if ($tagRes instanceof mysqli_result) {
                while ($tRow = $tagRes->fetch_assoc()) {
                    $aid = (int) $tRow['article_id'];
                    $tName = trim((string) $tRow['name']);
                    if ($tName !== '') {
                        $articleTagsMap[$aid][] = $tName;
                        $allTags[$tName] = true;
                    }
                }
            }
        }
    }
} catch (Throwable $e) {
    $dbError = 'Data artikel sedang tidak dapat dimuat dari database. Periksa koneksi server lalu muat ulang halaman.';
}

// Data galeri: hanya baris aktif dari tabel gallery (tanpa fallback arsip pribadi).
$galleryItems = [];
try {
    if (sjTableExists($conn, 'gallery')) {
        $galWhere = sjColumnExists($conn, 'gallery', 'deleted_at') ? 'WHERE deleted_at IS NULL' : '';
        $galRes = $conn->query("SELECT * FROM gallery {$galWhere} ORDER BY id DESC");
        if ($galRes instanceof mysqli_result) {
            while ($gRow = $galRes->fetch_assoc()) {
                $file = trim((string) ($gRow['gambar'] ?? ''));
                if ($file !== '') {
                    $path = file_exists('assets/images/' . $file) ? 'assets/images/' . $file : 'img/' . $file;
                    $galleryItems[] = [
                        'src'     => $path,
                        'caption' => trim((string) ($gRow['alt_text'] ?? $gRow['deskripsi'] ?? $gRow['judul'] ?? 'Dokumentasi Galeri')),
                        'alt'     => trim((string) ($gRow['alt_text'] ?? $gRow['judul'] ?? 'Foto galeri Smart Journal')),
                    ];
                }
            }
        }
    }
} catch (Throwable $e) {
    // Galeri kosong ditampilkan sebagai empty state bersih.
}

// Kalender mood bulan berjalan berdasarkan data artikel nyata.
$bulanNama = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$nowMonth = (int) date('n');
$nowYear  = (int) date('Y');
$todayDay = (int) date('j');
$daysInMonth = (int) date('t', mktime(0, 0, 0, $nowMonth, 1, $nowYear));
$firstWeekday = (int) date('w', mktime(0, 0, 0, $nowMonth, 1, $nowYear)); // 0=Min..6=Sab

$moodByDay = [];
$monthCount = 0;
$moodCounts = ['positif' => 0, 'netral' => 0, 'negatif' => 0];

foreach ($articles as $art) {
    $ts = strtotime((string) ($art['tanggal'] ?? ''));
    if ($ts !== false && (int) date('n', $ts) === $nowMonth && (int) date('Y', $ts) === $nowYear) {
        $monthCount++;
        $dayNum = (int) date('j', $ts);
        $moodVal = strtolower(trim((string) ($art['mood'] ?? '')));
        if (!in_array($moodVal, ['positif', 'netral', 'negatif'], true)) {
            $moodVal = 'netral';
        }
        $moodCounts[$moodVal]++;
        if (!isset($moodByDay[$dayNum])) {
            $moodByDay[$dayNum] = [
                'mood'  => $moodVal,
                'judul' => (string) ($art['judul'] ?? ''),
            ];
        }
    }
}

// Roadmap pengerjaan tim per milestone (M1-M3).
$roadmapMilestones = [
    [
        'kode'  => 'M1',
        'judul' => 'Fondasi Aplikasi & UI Publik',
        'items' => [
            ['topik' => 'Database & Autentikasi', 'detail' => 'Koneksi mysqli terpusat, skema InnoDB, login password_verify()'],
            ['topik' => 'CRUD & Soft Delete', 'detail' => 'Artikel dan galeri, upload gambar, prepared statement, audit trail'],
            ['topik' => 'Tampilan Forest/Sage', 'detail' => 'Bootstrap lokal, mode terang/gelap, halaman publik & admin'],
        ],
    ],
    [
        'kode'  => 'M2',
        'judul' => 'Integrasi AI End-to-End & Frontend Publik',
        'items' => [
            ['topik' => 'Endpoint AI & Gemini', 'detail' => 'services/ai_service.php, api/analyze_article.php, validasi JSON & ai_logs'],
            ['topik' => 'Fallback Manual', 'detail' => 'Input tag dan mood manual saat API gagal atau dinonaktifkan'],
            ['topik' => 'Pengalaman Publik', 'detail' => 'Filter tag, kalender mood, galeri dinamis, identitas tim & privasi'],
        ],
    ],
    [
        'kode'  => 'M3',
        'judul' => 'Pengujian, Dokumentasi & Deploy',
        'items' => [
            ['topik' => 'Pengujian End-to-End', 'detail' => 'Skenario normal & tanpa AI, uji CRUD, responsif, bebas error console'],
            ['topik' => 'Dokumentasi Proyek', 'detail' => 'database.sql, INSTALL.md, README.md, user guide & slide presentasi'],
            ['topik' => 'Publikasi', 'detail' => 'Deploy hosting dengan konfigurasi lokal aman & uji URL publik'],
        ],
    ],
];

$workflowSteps = [
    ['judul' => 'Tulis & Kelola', 'detail' => 'Admin mencatat jurnal harian dan mengunggah foto galeri dengan soft delete.'],
    ['judul' => 'Analisis AI', 'detail' => 'Tag topik, mood, dan mood_word disimpan sekali per artikel; fallback manual tersedia.'],
    ['judul' => 'Jelajahi Publik', 'detail' => 'Pengunjung membaca artikel, memfilter tag, melihat kalender mood dan galeri.'],
];

// Data anggota tim mengikuti README.md (tanpa email atau nomor kontak pribadi).
// 'foto': isi nama file gambar di assets/images/ untuk memakai foto; kosongkan untuk avatar inisial.
$teamMembers = [
    [
        'nama'            => 'Muhamad Wikanda Mulyono',
        'nim'             => 'A11.2025.16262',
        'peran'           => 'PM, QA, dan Dokumentasi',
        'inisial'         => 'MW',
        'foto'            => 'assets/images/banner.jpg',
        'tanggung_jawab'  => 'Pengelolaan jadwal dan repo, review integrasi, pengujian (termasuk uji tanpa AI), database.sql, INSTALL.md, dokumentasi teknis, user guide, dan slide',
    ],
    [
        'nama'            => 'Andhika Hisyam Muhammad Rafi',
        'nim'             => 'A11.2025.16251',
        'peran'           => 'Backend AI',
        'inisial'         => 'AR',
        'foto'            => 'assets/images/dika.jpg',
        'tanggung_jawab'  => 'services/ai_service.php, api/analyze_article.php, integrasi Gemini API (gemini-3.5-flash-lite), prompt & JSON mode, validasi respons, penanganan error (503/429/timeout), fallback, simpan tag & mood, pencatatan ai_logs',
    ],
    [
        'nama'            => 'Nadine Berliana Haty Imany',
        'nim'             => 'A11.2025.16285',
        'peran'           => 'Backend Aplikasi',
        'inisial'         => 'NB',
        'foto'            => 'assets/images/nadine.jpeg',
        'tanggung_jawab'  => 'koneksi.php, login.php (password_verify()), dashboard.php, CRUD article & gallery, article_search.php, upload_foto.php, audit columns & soft delete (WHERE deleted_at IS NULL), prepared statement',
    ],
    [
        'nama'            => 'Naylla Aura Prastica',
        'nim'             => 'A11.2025.16286',
        'peran'           => 'Frontend',
        'inisial'         => 'NA',
        'foto'            => 'assets/images/naylla.JPEG',
        'tanggung_jawab'  => 'index.php (tampilan tag, filter tag publik, kalender mood bulanan, galeri dinamis), tombol Analisis AI & form input manual fallback di article.php, interaksi AJAX (jquery-3.7.1.min.js lokal), escape output HTML (htmlspecialchars())',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Journal | Proyek Akhir PBW 2026</title>
    <link rel="icon" href="assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script>
        (function () {
            var saved = localStorage.getItem('sj-theme');
            if (saved === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>

<body class="sj-body" data-bs-spy="scroll" data-bs-target="#mainNavbar" data-bs-offset="110">
    <a href="#main-content" class="sj-skip-link">Lewati ke konten utama</a>

    <header class="sj-header-wrap">
        <div class="container">
            <nav id="mainNavbar" class="navbar navbar-expand-lg sj-navbar" aria-label="Navigasi utama">
                <a class="sj-brand" href="#home">
                    <img src="assets/images/logo.png" alt="" width="32" height="32" class="sj-brand-logo" aria-hidden="true">
                    <span>Smart Journal</span>
                </a>

                <div class="d-flex align-items-center gap-2 d-lg-none">
                    <button type="button" class="sj-theme-btn sj-theme-toggle" aria-label="Ubah tema warna" aria-pressed="false">
                        <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                    </button>
                    <button class="sj-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#navContent" aria-controls="navContent" aria-expanded="false" aria-label="Buka menu navigasi">
                        <i class="bi bi-list" aria-hidden="true"></i>
                        <span>Menu</span>
                    </button>
                </div>

                <div class="collapse navbar-collapse mt-3 mt-lg-0" id="navContent">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link active" href="#home">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link" href="#article">Article</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link" href="#mood">Mood</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link" href="#gallery">Gallery</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link" href="#schedule">Roadmap</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link" href="#profile">Tim</a>
                        </li>
                        <li class="nav-item d-none d-lg-block ms-lg-1">
                            <button type="button" class="sj-theme-btn sj-theme-toggle" aria-label="Ubah tema warna" aria-pressed="false" title="Ubah mode gelap atau terang">
                                <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                                <span class="sj-theme-label">Gelap</span>
                            </button>
                        </li>
                        <li class="nav-item mt-2 mt-lg-0 ms-lg-1">
                            <a href="login.php" class="sj-btn sj-btn-ochre w-100">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                <span>Masuk</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>
    </header>

    <main id="main-content">
        <!-- Hero Band (Sage) -->
        <section id="home" class="sj-band-sage sj-hero">
            <div class="container">
                <div class="row align-items-center g-4 g-lg-5">
                    <div class="col-12 col-lg-7">
                        <h1 class="sj-hero-title">Tulis harimu, lihat pola moodmu.</h1>
                        <p class="sj-hero-lead">
                            Simpan cerita, catatan kuliah, dan foto harian di satu tempat. Smart Journal membantu merangkum topik serta membaca suasana setiap tulisan.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="login.php" class="sj-btn sj-btn-accent">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                <span>Tulis jurnal</span>
                            </a>
                            <a href="#article" class="sj-btn sj-btn-surface">
                                <span>Baca artikel</span>
                            </a>
                        </div>
                        <div class="sj-hero-meta" aria-live="off">
                            <i class="bi bi-calendar3" aria-hidden="true"></i>
                            <span id="tanggal"></span>
                            <span aria-hidden="true">&middot;</span>
                            <span id="jam"></span>
                        </div>
                    </div>

                    <div class="col-12 col-lg-5">
                        <div class="sj-arch-frame">
                            <img src="assets/images/banner.jpg" width="1000" height="1500" fetchpriority="high" alt="Foto sampul harian Smart Journal">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Article Band (White) -->
        <section id="article" class="sj-band-page sj-section">
            <div class="container">
                <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-4">
                    <div>
                        <h2 class="sj-section-title">Article</h2>
                        <p class="sj-section-lead mb-0">Kumpulan catatan harian yang tersimpan di jurnal.</p>
                    </div>

                    <?php if ($articles !== []): ?>
                        <div style="width: 100%; max-width: 320px;">
                            <label for="articleFilterInput" class="sj-label">Cari judul atau isi artikel</label>
                            <input type="search" id="articleFilterInput" class="sj-input" placeholder="Ketik kata kunci...">
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($allTags !== []): ?>
                    <div class="d-flex flex-wrap gap-2 mb-4" role="group" aria-label="Filter artikel berdasarkan tag">
                        <button type="button" class="sj-chip active" data-tag-filter="all" aria-pressed="true">Semua</button>
                        <?php foreach (array_keys($allTags) as $tagName): ?>
                            <button type="button" class="sj-chip" data-tag-filter="<?= sjEscape(strtolower($tagName)) ?>" aria-pressed="false">
                                <?= sjEscape($tagName) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($dbError !== ''): ?>
                    <div class="sj-state-box is-error" role="alert">
                        <h3 class="h5 fw-bold mb-2">Gagal memuat artikel</h3>
                        <p class="mb-0"><?= sjEscape($dbError) ?></p>
                    </div>
                <?php elseif ($articles === []): ?>
                    <div class="sj-state-box">
                        <h3 class="h5 fw-bold mb-2">Belum ada artikel jurnal</h3>
                        <p class="sj-section-lead mx-auto mb-4">
                            Daftar artikel masih kosong karena belum ada tulisan yang diterbitkan. Masuk sebagai admin untuk menulis jurnal pertama.
                        </p>
                        <a href="login.php" class="sj-btn sj-btn-accent">Tulis jurnal pertama</a>
                    </div>
                <?php else: ?>
                    <div id="articleGrid" class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                        <?php
                        $fallbackBgs = ['#f6c85f', '#f6a98c', '#a9cdb5'];
                        foreach ($articles as $idx => $row):
                            $aid = (int) ($row['id'] ?? 0);
                            $judul = (string) ($row['judul'] ?? '');
                            $isi = (string) ($row['isi'] ?? '');
                            $summary = trim((string) ($row['summary'] ?? ''));
                            $excerpt = $summary !== '' ? 'TL;DR: ' . $summary : $isi;
                            $tanggalRaw = (string) ($row['tanggal'] ?? '');
                            $ts = strtotime($tanggalRaw);
                            $tanggalLabel = $ts !== false
                                ? date('j', $ts) . ' ' . $bulanNama[(int) date('n', $ts)] . ' ' . date('Y', $ts)
                                : $tanggalRaw;
                            $mood = strtolower(trim((string) ($row['mood'] ?? '')));
                            $moodWord = trim((string) ($row['mood_word'] ?? ''));
                            $moodLabel = '';
                            if ($mood === 'positif') {
                                $moodLabel = 'Positif' . ($moodWord !== '' ? ', ' . $moodWord : '');
                            } elseif ($mood === 'netral') {
                                $moodLabel = 'Netral' . ($moodWord !== '' ? ', ' . $moodWord : '');
                            } elseif ($mood === 'negatif') {
                                $moodLabel = 'Negatif' . ($moodWord !== '' ? ', ' . $moodWord : '');
                            }
                            $gambar = trim((string) ($row['gambar'] ?? ''));
                            $imgPath = '';
                            if ($gambar !== '') {
                                if (file_exists('assets/images/' . $gambar)) {
                                    $imgPath = 'assets/images/' . $gambar;
                                } elseif (file_exists('img/' . $gambar)) {
                                    $imgPath = 'img/' . $gambar;
                                }
                            }
                            $rowTags = $articleTagsMap[$aid] ?? [];
                            $rowTagsAttr = strtolower(implode(',', $rowTags));
                            $searchHaystack = strtolower($judul . ' ' . $isi . ' ' . implode(' ', $rowTags));
                            $mediaBg = $fallbackBgs[$idx % count($fallbackBgs)];
                        ?>
                            <div class="col sj-article-col" data-tags="<?= sjEscape($rowTagsAttr) ?>" data-search="<?= sjEscape($searchHaystack) ?>">
                                <article class="sj-article-card">
                                    <div class="sj-article-media" style="background-color: <?= $mediaBg ?>;">
                                        <?php if ($imgPath !== ''): ?>
                                            <img src="<?= sjEscape($imgPath) ?>" width="640" height="400" loading="lazy" alt="Foto artikel <?= sjEscape($judul) ?>">
                                        <?php else: ?>
                                            <div class="w-100 h-100 d-flex align-items-center justify-content-center fw-semibold" style="color: #17261f;">
                                                Catatan Harian
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="sj-article-body">
                                        <div class="sj-article-meta">
                                            <span><?= sjEscape($tanggalLabel) ?></span>
                                            <?php if ($moodLabel !== ''): ?>
                                                <span aria-hidden="true"> &middot; </span>
                                                <span><?= sjEscape($moodLabel) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <h3 class="sj-article-title"><?= sjEscape($judul) ?></h3>
                                        <p class="sj-article-excerpt"><?= sjEscape($excerpt) ?></p>
                                        <?php if ($rowTags !== []): ?>
                                            <div class="sj-article-tags"><?= sjEscape(implode(' · ', $rowTags)) ?></div>
                                        <?php endif; ?>
                                        <button
                                            type="button"
                                            class="sj-read-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#articleDetailModal"
                                            data-title="<?= sjEscape($judul) ?>"
                                            data-date="<?= sjEscape($tanggalLabel) ?>"
                                            data-author="<?= sjEscape((string) ($row['username'] ?? 'Admin')) ?>"
                                            data-mood="<?= sjEscape($moodLabel) ?>"
                                            data-tags="<?= sjEscape(implode(', ', $rowTags)) ?>"
                                            data-img="<?= sjEscape($imgPath) ?>"
                                            data-body="<?= sjEscape($isi) ?>"
                                        >
                                            Baca lengkap
                                        </button>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="articleFilterEmpty" class="sj-state-box mt-4 d-none" role="status">
                        <h3 class="h5 fw-bold mb-2">Tidak ada artikel yang cocok</h3>
                        <p class="mb-3">Coba ubah kata kunci pencarian atau pilih filter "Semua".</p>
                        <button type="button" id="resetArticleFilterBtn" class="sj-btn sj-btn-forest">Tampilkan semua artikel</button>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Mood Calendar Band (Deep Forest) -->
        <section id="mood" class="sj-band-forest sj-section">
            <div class="container">
                <div class="row align-items-center g-5">
                    <div class="col-12 col-lg-6">
                        <h2 class="sj-section-title mb-4">Mood <?= sjEscape($bulanNama[$nowMonth] . ' ' . $nowYear) ?></h2>

                        <div class="sj-mood-grid" role="grid" aria-label="Kalender mood bulan <?= sjEscape($bulanNama[$nowMonth] . ' ' . $nowYear) ?>">
                            <?php foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $wd): ?>
                                <div class="sj-mood-weekday" role="columnheader"><?= $wd ?></div>
                            <?php endforeach; ?>

                            <?php for ($blank = 0; $blank < $firstWeekday; $blank++): ?>
                                <div class="sj-mood-day is-empty" aria-hidden="true"></div>
                            <?php endfor; ?>

                            <?php for ($d = 1; $d <= $daysInMonth; $d++):
                                $dayInfo = $moodByDay[$d] ?? null;
                                $dayClass = 'sj-mood-day';
                                $dayTitle = "Tanggal {$d} {$bulanNama[$nowMonth]}: belum ada catatan";
                                if ($dayInfo !== null) {
                                    $dayClass .= ' is-' . $dayInfo['mood'];
                                    $dayTitle = "Tanggal {$d} {$bulanNama[$nowMonth]} ({$dayInfo['mood']}): " . $dayInfo['judul'];
                                }
                                if ($d === $todayDay) {
                                    $dayClass .= ' is-today';
                                }
                            ?>
                                <div class="<?= $dayClass ?>" role="gridcell" title="<?= sjEscape($dayTitle) ?>">
                                    <?= $d ?>
                                </div>
                            <?php endfor; ?>
                        </div>

                        <div class="sj-mood-legend">
                            <span><span class="sj-legend-swatch" style="background-color: var(--sj-ochre);" aria-hidden="true"></span>Positif</span>
                            <span><span class="sj-legend-swatch" style="background-color: var(--sj-mint);" aria-hidden="true"></span>Netral</span>
                            <span><span class="sj-legend-swatch" style="background-color: var(--sj-coral);" aria-hidden="true"></span>Negatif</span>
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="sj-reflection-card">
                            <h3>Refleksi Bulanan</h3>
                            <?php if ($monthCount > 0): ?>
                                <p class="sj-reflection-text">
                                    <?= sjEscape($bulanNama[$nowMonth]) ?> memiliki <?= $monthCount ?> jurnal tercatat:
                                    <?= $moodCounts['positif'] ?> positif,
                                    <?= $moodCounts['netral'] ?> netral, dan
                                    <?= $moodCounts['negatif'] ?> negatif.
                                </p>
                                <p class="sj-reflection-foot">Dihitung langsung dari catatan jurnal bulan <?= sjEscape($bulanNama[$nowMonth] . ' ' . $nowYear) ?>.</p>
                            <?php else: ?>
                                <p class="sj-reflection-text">
                                    Belum ada jurnal yang tersimpan pada <?= sjEscape($bulanNama[$nowMonth] . ' ' . $nowYear) ?>. Setelah tulisan ditambahkan di halaman admin, pola mood bulanan akan terisi otomatis di kalender ini.
                                </p>
                                <p class="sj-reflection-foot">Status data: menunggu artikel bulan berjalan.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Gallery 3-Frame Carousel Band (White) -->
        <section id="gallery" class="sj-band-page sj-section">
            <div class="container">
                <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-2 mb-4">
                    <div>
                        <h2 class="sj-section-title">Gallery</h2>
                        <p class="sj-section-lead mb-0">Dokumentasi foto kegiatan Smart Journal dalam tampilan carousel interaktif.</p>
                    </div>
                    <?php if ($galleryItems !== []): ?>
                        <p class="fw-semibold mb-0" style="color: var(--sj-ink-muted);" id="galleryCounter">
                            1 / <?= count($galleryItems) ?>
                        </p>
                    <?php endif; ?>
                </div>

                <?php if ($galleryItems === []): ?>
                    <div class="sj-state-box">
                        <h3 class="h5 fw-bold mb-2">Belum ada foto galeri</h3>
                        <p class="sj-section-lead mx-auto mb-0">
                            Dokumentasi galeri akan tampil otomatis setelah foto ditambahkan melalui halaman admin.
                        </p>
                    </div>
                <?php else:
                    $totalGal = count($galleryItems);
                    $prevInitial = $galleryItems[($totalGal - 1) % $totalGal];
                    $nextInitial = $galleryItems[1 % $totalGal];
                ?>

                <div class="sj-carousel-stage">
                    <button type="button" class="sj-carousel-flank" id="galleryFlankPrev" aria-label="Lihat foto sebelumnya">
                        <img src="<?= sjEscape($prevInitial['src']) ?>" width="360" height="540" loading="lazy" alt="">
                        <span class="sj-flank-cue" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>
                    </button>

                    <div id="galleryCarousel" class="carousel slide sj-carousel-main" data-bs-ride="false" data-bs-interval="5000" aria-roledescription="carousel" aria-label="Galeri foto Smart Journal">
                        <div class="carousel-inner">
                            <?php foreach ($galleryItems as $idx => $item): ?>
                                <div class="carousel-item<?= $idx === 0 ? ' active' : '' ?>" data-caption="<?= sjEscape($item['caption']) ?>" data-src="<?= sjEscape($item['src']) ?>" data-alt="<?= sjEscape($item['alt']) ?>">
                                    <button
                                        type="button"
                                        class="sj-carousel-slide-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#galleryLightboxModal"
                                        data-img="<?= sjEscape($item['src']) ?>"
                                        data-caption="<?= sjEscape($item['caption']) ?>"
                                        data-alt="<?= sjEscape($item['alt']) ?>"
                                        aria-label="Perbesar <?= sjEscape($item['caption']) ?>"
                                    >
                                        <img src="<?= sjEscape($item['src']) ?>" width="1200" height="800" loading="lazy" alt="<?= sjEscape($item['alt']) ?>">
                                        <span class="sj-carousel-zoom-hint" aria-hidden="true">
                                            <i class="bi bi-arrows-fullscreen"></i>
                                            <span>Perbesar</span>
                                        </span>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <button type="button" class="sj-carousel-flank" id="galleryFlankNext" aria-label="Lihat foto berikutnya">
                        <img src="<?= sjEscape($nextInitial['src']) ?>" width="360" height="540" loading="lazy" alt="">
                        <span class="sj-flank-cue" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
                    </button>
                </div>

                <p id="galleryCaption" class="sj-carousel-caption" aria-live="polite">
                    <?= sjEscape($galleryItems[0]['caption']) ?>
                </p>

                <div class="sj-carousel-controls">
                    <button type="button" class="sj-btn sj-btn-sage" id="galleryPrevBtn">
                        Sebelumnya
                    </button>

                    <div class="sj-carousel-dots" role="tablist" aria-label="Pilih slide galeri">
                        <?php foreach ($galleryItems as $idx => $item): ?>
                            <button
                                type="button"
                                class="sj-carousel-dot<?= $idx === 0 ? ' active' : '' ?>"
                                data-slide-index="<?= $idx ?>"
                                role="tab"
                                aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
                                aria-label="Foto <?= $idx + 1 ?>: <?= sjEscape($item['caption']) ?>"
                            ></button>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="sj-btn sj-btn-forest" id="galleryNextBtn">
                        Berikutnya
                    </button>

                    <button type="button" class="sj-btn sj-btn-surface" id="galleryPlayBtn" aria-pressed="false">
                        <i class="bi bi-play-fill" aria-hidden="true"></i>
                        <span>Putar</span>
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Roadmap Band (Sage - Jadwal Pengerjaan Tim) -->
        <section id="schedule" class="sj-band-sage sj-section">
            <div class="container">
                <div class="mb-4">
                    <h2 class="sj-section-title">Roadmap Tim</h2>
                    <p class="sj-section-lead mb-0">Tahapan pengerjaan Smart Journal per milestone, dari fondasi aplikasi hingga publikasi.</p>
                </div>

                <div class="row g-4 align-items-start">
                    <div class="col-12 col-lg-8">
                        <div class="sj-timetable-list">
                            <?php foreach ($roadmapMilestones as $milestone): ?>
                                <article class="sj-day-row">
                                    <div class="sj-day-badge">
                                        <span class="sj-day-name"><?= sjEscape($milestone['kode']) ?></span>
                                        <span class="sj-day-count"><?= count($milestone['items']) ?> fokus utama</span>
                                    </div>
                                    <div>
                                        <h3 class="h5 fw-bold mb-3"><?= sjEscape($milestone['judul']) ?></h3>
                                        <div class="sj-class-grid">
                                            <?php foreach ($milestone['items'] as $entry): ?>
                                                <div class="sj-class-chip">
                                                    <div class="sj-schedule-course"><?= sjEscape($entry['topik']) ?></div>
                                                    <div class="sj-schedule-time"><?= sjEscape($entry['detail']) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4 d-flex flex-column gap-4">
                        <div class="sj-today-card">
                            <p class="small fw-semibold text-uppercase mb-1" style="color: var(--sj-ochre); letter-spacing: 0.05em;">Ringkasan Cara Kerja</p>
                            <h3>Smart Journal</h3>
                            <p class="small mb-3" style="color: #d5e6db;">Alur singkat dari penulisan jurnal hingga tampilan publik.</p>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($workflowSteps as $step): ?>
                                    <div class="sj-today-slot">
                                        <div class="fw-bold text-white"><?= sjEscape($step['judul']) ?></div>
                                        <div class="small" style="color: #cde0d4;"><?= sjEscape($step['detail']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="sj-weekend-card">
                            <h3>Komitmen Tim</h3>
                            <div class="d-flex flex-column gap-2">
                                <div class="small" style="color: #2c3e35;">
                                    Repositori publik ini tidak memuat data kontak pribadi, email kampus, maupun foto pribadi anggota.
                                </div>
                                <div class="small" style="color: #2c3e35;">
                                    Kredensial database dan API key hanya disimpan pada <strong>config/config.local.php</strong> yang diabaikan Git.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Profile Tim Band (White - Bootstrap Carousel) -->
        <section id="profile" class="sj-band-page sj-section">
            <div class="container">
                <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-2 mb-4">
                    <div>
                        <h2 class="sj-section-title">Tim Smart Journal</h2>
                        <p class="sj-section-lead mb-0">Empat anggota tim Proyek Akhir PBW 2026 &mdash; Universitas Dian Nuswantoro.</p>
                    </div>
                    <p class="fw-semibold mb-0" style="color: var(--sj-ink-muted);" id="profileCounter">
                        1 / <?= count($teamMembers) ?>
                    </p>
                </div>

                <div id="profileCarousel" class="carousel slide sj-profile-carousel" data-bs-ride="false" aria-roledescription="carousel" aria-label="Profil anggota tim Smart Journal">
                    <div class="carousel-inner">
                        <?php foreach ($teamMembers as $idx => $member): ?>
                            <div
                                class="carousel-item<?= $idx === 0 ? ' active' : '' ?>"
                                role="group"
                                aria-roledescription="slide"
                                aria-label="<?= $idx + 1 ?> dari <?= count($teamMembers) ?>: <?= sjEscape($member['nama']) ?>"
                            >
                                <?php
                                $fotoFile = basename(trim((string) ($member['foto'] ?? '')));
                                $fotoPath = $fotoFile !== '' && is_file('assets/images/' . $fotoFile)
                                    ? 'assets/images/' . $fotoFile
                                    : '';
                                ?>
                                <div class="row align-items-center g-4 g-lg-5">
                                    <div class="col-12 col-lg-4 text-center">
                                        <div class="sj-team-avatar" aria-hidden="true">
                                            <?php if ($fotoPath !== ''): ?>
                                                <img src="<?= sjEscape($fotoPath) ?>" alt="" loading="lazy">
                                            <?php else: ?>
                                                <?= sjEscape($member['inisial']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <p class="sj-team-role-badge mt-3 mb-0"><?= sjEscape($member['peran']) ?></p>
                                    </div>
                                    <div class="col-12 col-lg-8">
                                        <div class="sj-bio-panel">
                                            <dl class="sj-bio-grid">
                                                <dt>Nama Lengkap</dt>
                                                <dd><?= sjEscape($member['nama']) ?></dd>

                                                <dt>NIM</dt>
                                                <dd><?= sjEscape($member['nim']) ?></dd>

                                                <dt>Peran</dt>
                                                <dd><?= sjEscape($member['peran']) ?></dd>

                                                <dt>Tanggung Jawab</dt>
                                                <dd class="fw-normal"><?= sjEscape($member['tanggung_jawab']) ?></dd>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button class="carousel-control-prev" type="button" data-bs-target="#profileCarousel" data-bs-slide="prev" aria-label="Anggota sebelumnya">
                        <span class="sj-profile-control-icon" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>
                        <span class="visually-hidden">Sebelumnya</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#profileCarousel" data-bs-slide="next" aria-label="Anggota berikutnya">
                        <span class="sj-profile-control-icon" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
                        <span class="visually-hidden">Berikutnya</span>
                    </button>

                    <div class="carousel-indicators">
                        <?php foreach ($teamMembers as $idx => $member): ?>
                            <button
                                type="button"
                                data-bs-target="#profileCarousel"
                                data-bs-slide-to="<?= $idx ?>"
                                class="<?= $idx === 0 ? 'active' : '' ?>"
                                <?= $idx === 0 ? 'aria-current="true"' : '' ?>
                                aria-label="Slide <?= $idx + 1 ?>: <?= sjEscape($member['nama']) ?>"
                            ></button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer id="footer" class="sj-footer">
        <div class="container">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap gap-2">
                    <a href="https://github.com/Wikanda286/Smart-Journal" target="_blank" rel="noopener noreferrer" class="sj-footer-pill">
                        <i class="bi bi-github" aria-hidden="true"></i>
                        <span>Repositori Kelompok</span>
                    </a>
                </div>
                <p class="mb-0 small">Tim Smart Journal - UDINUS &copy; 2026</p>
            </div>
        </div>
    </footer>

    <!-- Modal Detail Artikel -->
    <div class="modal fade sj-modal" id="articleDetailModal" tabindex="-1" aria-labelledby="articleDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h4 fw-bold mb-0" id="articleDetailTitle">Detail Artikel</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <div class="modal-body">
                    <p class="sj-article-meta mb-3" id="articleDetailMeta"></p>
                    <img id="articleDetailImg" src="" alt="" class="img-fluid rounded-4 mb-3 d-none" style="max-height: 360px; width: 100%; object-fit: cover;">
                    <div id="articleDetailBody" style="white-space: pre-line;"></div>
                    <p id="articleDetailTags" class="sj-article-tags mt-3 mb-0 d-none"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="sj-btn sj-btn-forest" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Lightbox Galeri -->
    <div class="modal fade sj-modal" id="galleryLightboxModal" tabindex="-1" aria-labelledby="galleryLightboxTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" id="galleryLightboxTitle">Pratinjau Galeri</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup pratinjau"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="galleryLightboxImg" src="" alt="" class="img-fluid rounded-4" style="max-height: 74vh; width: auto; object-fit: contain;">
                </div>
                <div class="modal-footer">
                    <button type="button" class="sj-btn sj-btn-forest" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <button id="backToTop" type="button" class="sj-back-top d-none" aria-label="Kembali ke atas halaman">
        <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <script src="assets/bootstrap/js/bootstrap.bundle.min.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Jam dan tanggal real-time
            function tampilWaktu() {
                var waktu = new Date();
                var pad = function (n) { return String(n).padStart(2, '0'); };
                var tglEl = document.getElementById('tanggal');
                var jamEl = document.getElementById('jam');
                if (tglEl) {
                    tglEl.textContent = pad(waktu.getDate()) + '/' + pad(waktu.getMonth() + 1) + '/' + waktu.getFullYear();
                }
                if (jamEl) {
                    jamEl.textContent = pad(waktu.getHours()) + ':' + pad(waktu.getMinutes()) + ':' + pad(waktu.getSeconds());
                }
            }
            tampilWaktu();
            setInterval(tampilWaktu, 1000);

            // Toggle tema terang / gelap (persist ke localStorage)
            var themeButtons = document.querySelectorAll('.sj-theme-toggle');
            function syncThemeUI() {
                var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                themeButtons.forEach(function (btn) {
                    btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                    var icon = btn.querySelector('i');
                    var label = btn.querySelector('.sj-theme-label');
                    if (icon) {
                        icon.className = isDark ? 'bi bi-brightness-high-fill' : 'bi bi-moon-stars-fill';
                    }
                    if (label) {
                        label.textContent = isDark ? 'Terang' : 'Gelap';
                    }
                });
            }
            syncThemeUI();
            themeButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                    if (isDark) {
                        document.documentElement.removeAttribute('data-theme');
                        localStorage.setItem('sj-theme', 'light');
                    } else {
                        document.documentElement.setAttribute('data-theme', 'dark');
                        localStorage.setItem('sj-theme', 'dark');
                    }
                    syncThemeUI();
                });
            });

            // Tutup menu mobile otomatis saat link navigasi diklik
            var navCollapseEl = document.getElementById('navContent');
            document.querySelectorAll('#mainNavbar .sj-nav-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    document.querySelectorAll('#mainNavbar .sj-nav-link').forEach(function (l) {
                        l.classList.remove('active');
                    });
                    link.classList.add('active');
                    if (navCollapseEl && navCollapseEl.classList.contains('show') && window.bootstrap) {
                        bootstrap.Collapse.getOrCreateInstance(navCollapseEl).hide();
                    }
                });
            });

            // Filter artikel (tag + kata kunci)
            var articleCols = Array.prototype.slice.call(document.querySelectorAll('.sj-article-col'));
            var filterInput = document.getElementById('articleFilterInput');
            var tagButtons = Array.prototype.slice.call(document.querySelectorAll('[data-tag-filter]'));
            var emptyBox = document.getElementById('articleFilterEmpty');
            var resetBtn = document.getElementById('resetArticleFilterBtn');
            var activeTag = 'all';

            function applyArticleFilter() {
                if (articleCols.length === 0) return;
                var q = filterInput ? filterInput.value.trim().toLowerCase() : '';
                var visible = 0;
                articleCols.forEach(function (col) {
                    var tags = (col.getAttribute('data-tags') || '').split(',');
                    var text = col.getAttribute('data-search') || '';
                    var matchTag = activeTag === 'all' || tags.indexOf(activeTag) !== -1;
                    var matchText = q === '' || text.indexOf(q) !== -1;
                    var show = matchTag && matchText;
                    col.classList.toggle('d-none', !show);
                    if (show) visible++;
                });
                if (emptyBox) {
                    emptyBox.classList.toggle('d-none', visible > 0);
                }
            }

            if (filterInput) {
                filterInput.addEventListener('input', applyArticleFilter);
            }
            tagButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activeTag = btn.getAttribute('data-tag-filter') || 'all';
                    tagButtons.forEach(function (b) {
                        var isActive = b === btn;
                        b.classList.toggle('active', isActive);
                        b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    });
                    applyArticleFilter();
                });
            });
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    if (filterInput) filterInput.value = '';
                    activeTag = 'all';
                    tagButtons.forEach(function (b) {
                        var isAll = b.getAttribute('data-tag-filter') === 'all';
                        b.classList.toggle('active', isAll);
                        b.setAttribute('aria-pressed', isAll ? 'true' : 'false');
                    });
                    applyArticleFilter();
                });
            }

            // Modal Detail Artikel
            var detailModal = document.getElementById('articleDetailModal');
            if (detailModal) {
                detailModal.addEventListener('show.bs.modal', function (event) {
                    var btn = event.relatedTarget;
                    if (!btn) return;
                    document.getElementById('articleDetailTitle').textContent = btn.getAttribute('data-title') || '';
                    var metaParts = [];
                    if (btn.getAttribute('data-date')) metaParts.push(btn.getAttribute('data-date'));
                    if (btn.getAttribute('data-author')) metaParts.push('oleh ' + btn.getAttribute('data-author'));
                    if (btn.getAttribute('data-mood')) metaParts.push(btn.getAttribute('data-mood'));
                    document.getElementById('articleDetailMeta').textContent = metaParts.join(' · ');
                    document.getElementById('articleDetailBody').textContent = btn.getAttribute('data-body') || '';

                    var imgEl = document.getElementById('articleDetailImg');
                    var imgSrc = btn.getAttribute('data-img') || '';
                    if (imgSrc !== '') {
                        imgEl.src = imgSrc;
                        imgEl.alt = 'Foto artikel ' + (btn.getAttribute('data-title') || '');
                        imgEl.classList.remove('d-none');
                    } else {
                        imgEl.classList.add('d-none');
                    }

                    var tagsEl = document.getElementById('articleDetailTags');
                    var tagsVal = btn.getAttribute('data-tags') || '';
                    if (tagsVal !== '') {
                        tagsEl.textContent = 'Tag: ' + tagsVal;
                        tagsEl.classList.remove('d-none');
                    } else {
                        tagsEl.classList.add('d-none');
                    }
                });
            }

            // 3-Frame Gallery Showcase Carousel (sinkron dengan Bootstrap 5 Carousel)
            var carouselEl = document.getElementById('galleryCarousel');
            if (carouselEl && window.bootstrap) {
                var slides = Array.prototype.slice.call(carouselEl.querySelectorAll('.carousel-item'));
                var total = slides.length;
                var captionEl = document.getElementById('galleryCaption');
                var counterEl = document.getElementById('galleryCounter');
                var flankPrevImg = document.querySelector('#galleryFlankPrev img');
                var flankNextImg = document.querySelector('#galleryFlankNext img');
                var dots = Array.prototype.slice.call(document.querySelectorAll('.sj-carousel-dot'));
                var playBtn = document.getElementById('galleryPlayBtn');
                var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                var carouselInstance = bootstrap.Carousel.getOrCreateInstance(carouselEl, {
                    interval: 5000,
                    ride: false,
                    pause: 'hover',
                    wrap: true
                });

                function syncGalleryUI(activeIndex) {
                    var prevIdx = (activeIndex - 1 + total) % total;
                    var nextIdx = (activeIndex + 1) % total;
                    var activeSlide = slides[activeIndex];

                    if (captionEl && activeSlide) {
                        captionEl.textContent = activeSlide.getAttribute('data-caption') || '';
                    }
                    if (counterEl) {
                        counterEl.textContent = (activeIndex + 1) + ' / ' + total;
                    }
                    if (flankPrevImg && slides[prevIdx]) {
                        flankPrevImg.src = slides[prevIdx].getAttribute('data-src') || '';
                    }
                    if (flankNextImg && slides[nextIdx]) {
                        flankNextImg.src = slides[nextIdx].getAttribute('data-src') || '';
                    }
                    dots.forEach(function (dot, i) {
                        var active = i === activeIndex;
                        dot.classList.toggle('active', active);
                        dot.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                }

                carouselEl.addEventListener('slid.bs.carousel', function (ev) {
                    syncGalleryUI(ev.to);
                });

                document.getElementById('galleryPrevBtn').addEventListener('click', function () {
                    carouselInstance.prev();
                });
                document.getElementById('galleryNextBtn').addEventListener('click', function () {
                    carouselInstance.next();
                });
                document.getElementById('galleryFlankPrev').addEventListener('click', function () {
                    carouselInstance.prev();
                });
                document.getElementById('galleryFlankNext').addEventListener('click', function () {
                    carouselInstance.next();
                });
                dots.forEach(function (dot) {
                    dot.addEventListener('click', function () {
                        var idx = parseInt(dot.getAttribute('data-slide-index') || '0', 10);
                        carouselInstance.to(idx);
                    });
                });

                var isPlaying = false;
                if (playBtn) {
                    if (prefersReduced) {
                        playBtn.disabled = true;
                        playBtn.title = 'Putar otomatis nonaktif mengikuti preferensi kurangi gerakan';
                    }
                    playBtn.addEventListener('click', function () {
                        isPlaying = !isPlaying;
                        if (isPlaying) {
                            carouselInstance.cycle();
                            playBtn.setAttribute('aria-pressed', 'true');
                            playBtn.innerHTML = '<i class="bi bi-pause-fill" aria-hidden="true"></i><span>Jeda</span>';
                        } else {
                            carouselInstance.pause();
                            playBtn.setAttribute('aria-pressed', 'false');
                            playBtn.innerHTML = '<i class="bi bi-play-fill" aria-hidden="true"></i><span>Putar</span>';
                        }
                    });
                }
            }

            // Lightbox Galeri & fokus bersih saat modal ditutup
            var lightboxModal = document.getElementById('galleryLightboxModal');
            if (lightboxModal) {
                lightboxModal.addEventListener('show.bs.modal', function (event) {
                    var btn = event.relatedTarget;
                    if (!btn) return;
                    document.getElementById('galleryLightboxTitle').textContent = btn.getAttribute('data-caption') || 'Pratinjau Galeri';
                    var lbImg = document.getElementById('galleryLightboxImg');
                    lbImg.src = btn.getAttribute('data-img') || '';
                    lbImg.alt = btn.getAttribute('data-alt') || '';
                });
            }
            document.querySelectorAll('.sj-modal').forEach(function (modalEl) {
                modalEl.addEventListener('hide.bs.modal', function () {
                    if (document.activeElement && modalEl.contains(document.activeElement)) {
                        document.activeElement.blur();
                    }
                });
            });

            // Carousel Profil Tim: sinkronisasi indikator teks "1 / 4"
            var profileCarouselEl = document.getElementById('profileCarousel');
            if (profileCarouselEl && window.bootstrap) {
                var profileCounterEl = document.getElementById('profileCounter');
                var profileTotal = profileCarouselEl.querySelectorAll('.carousel-item').length;
                profileCarouselEl.addEventListener('slid.bs.carousel', function (ev) {
                    if (profileCounterEl) {
                        profileCounterEl.textContent = (ev.to + 1) + ' / ' + profileTotal;
                    }
                });
            }

            // Back to top button
            var backToTop = document.getElementById('backToTop');
            window.addEventListener('scroll', function () {
                if (window.scrollY > 360) {
                    backToTop.classList.remove('d-none');
                } else {
                    backToTop.classList.add('d-none');
                }
            }, { passive: true });

            backToTop.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    </script>
</body>

</html>
