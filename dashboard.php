<?php
$jumlah_article = 0;
$artikelBulanIni = 0;
$recentArticles = [];
$jumlah_gallery_db = 0;
$staticGalleryCount = count(glob('assets/images/sertif*.jpeg') ?: []);
$galleryNote = 'Arsip foto bawaan aktif di galeri publik';
$dashboardError = '';

$nowMonth = (int) date('n');
$nowYear  = (int) date('Y');
$hariNama = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulanNama = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$tanggalLengkap = $hariNama[(int) date('w')] . ', ' . date('j') . ' ' . $bulanNama[$nowMonth] . ' ' . $nowYear;

try {
    $hasDeletedAt = false;
    $colCheck = $conn->query("SHOW COLUMNS FROM `article` LIKE 'deleted_at'");
    if ($colCheck instanceof mysqli_result && $colCheck->num_rows > 0) {
        $hasDeletedAt = true;
    }
    $whereClause = $hasDeletedAt ? 'WHERE deleted_at IS NULL' : '';

    $hasil1 = $conn->query("SELECT * FROM article {$whereClause} ORDER BY tanggal DESC");
    if ($hasil1 instanceof mysqli_result) {
        $jumlah_article = $hasil1->num_rows;
        while ($r = $hasil1->fetch_assoc()) {
            $ts = strtotime((string) ($r['tanggal'] ?? ''));
            if ($ts !== false && (int) date('n', $ts) === $nowMonth && (int) date('Y', $ts) === $nowYear) {
                $artikelBulanIni++;
            }
            if (count($recentArticles) < 5) {
                $recentArticles[] = $r;
            }
        }
    }

    $galTable = $conn->query("SHOW TABLES LIKE 'gallery'");
    if ($galTable instanceof mysqli_result && $galTable->num_rows > 0) {
        $galCol = $conn->query("SHOW COLUMNS FROM `gallery` LIKE 'deleted_at'");
        $galWhere = ($galCol instanceof mysqli_result && $galCol->num_rows > 0) ? 'WHERE deleted_at IS NULL' : '';
        $galRes = $conn->query("SELECT COUNT(*) AS total FROM gallery {$galWhere}");
        if ($galRes instanceof mysqli_result && ($gRow = $galRes->fetch_assoc())) {
            $jumlah_gallery_db = (int) $gRow['total'];
            $galleryNote = $jumlah_gallery_db > 0
                ? 'Tersimpan di tabel database gallery'
                : '0 di tabel DB · ' . $staticGalleryCount . ' arsip bawaan tampil di publik';
        }
    } else {
        $jumlah_gallery_db = $staticGalleryCount;
    }
} catch (Throwable $e) {
    $dashboardError = 'Sebagian ringkasan tidak dapat dibaca dari database.';
}

// Baca status konfigurasi AI secara aman (tanpa pernah menampilkan API key).
$aiActive = false;
$aiModelLabel = 'Belum dikonfigurasi';
if (file_exists('config/config.local.php')) {
    $cfg = @include 'config/config.local.php';
    if (is_array($cfg) && isset($cfg['ai']) && is_array($cfg['ai'])) {
        $keyVal = trim((string) ($cfg['ai']['api_key'] ?? ''));
        $isPlaceholder = $keyVal === '' || preg_match('/^(ISI_|YOUR_|PLACEHOLDER|API_KEY|GANTI_)/i', $keyVal) === 1;
        $aiActive = !empty($cfg['ai']['enabled']) && !$isPlaceholder;
        $aiModelLabel = trim((string) ($cfg['ai']['model'] ?? 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
    }
}

$adminName = htmlspecialchars((string) ($_SESSION['username'] ?? 'Admin'), ENT_QUOTES, 'UTF-8');
?>

<?php if ($dashboardError !== ''): ?>
    <div class="sj-state-box is-error text-start p-3 mb-4" role="alert">
        <?= htmlspecialchars($dashboardError, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- Welcome Editorial Banner -->
<section class="sj-dash-hero mb-4" aria-label="Ringkasan admin">
    <div>
        <p class="small fw-semibold mb-1" style="color: var(--sj-ochre);"><?= htmlspecialchars($tanggalLengkap, ENT_QUOTES, 'UTF-8') ?></p>
        <h2>Halo, <?= $adminName ?></h2>
        <p class="mb-0" style="color: #dbe9e0; max-width: 54ch;">
            <?= $jumlah_article > 0
                ? "Ada {$jumlah_article} artikel aktif di jurnal Anda ({$artikelBulanIni} ditulis pada {$bulanNama[$nowMonth]} {$nowYear})."
                : "Belum ada artikel di jurnal Anda. Mulai tulis catatan harian pertama dari halaman Kelola Jurnal." ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="admin.php?page=article" class="sj-btn sj-btn-accent">
            <i class="bi bi-pencil-square" aria-hidden="true"></i>
            <span>Tulis & Kelola Jurnal</span>
        </a>
        <a href="index.php" target="_blank" rel="noopener noreferrer" class="sj-btn sj-btn-ochre">
            <span>Buka Situs Publik</span>
        </a>
    </div>
</section>

<div class="row g-4 align-items-start">
    <!-- Left Main Feed: Artikel Terbaru dengan Thumbnail & Ringkasan -->
    <div class="col-12 col-lg-8">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h4 fw-bold mb-0">Catatan Terbaru</h2>
            <a href="admin.php?page=article" class="sj-btn sj-btn-sage">Lihat semua artikel</a>
        </div>

        <?php if ($recentArticles === []): ?>
            <div class="sj-state-box">
                <h3 class="h5 fw-bold mb-2">Belum ada jurnal tersimpan</h3>
                <p class="mb-3" style="color: var(--sj-ink-muted);">Mulai tulis artikel pertama dari halaman Kelola Jurnal.</p>
                <a href="admin.php?page=article" class="sj-btn sj-btn-accent">Tulis jurnal sekarang</a>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($recentArticles as $idx => $art):
                    $judulSafe = htmlspecialchars((string) ($art['judul'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $isiSafe = htmlspecialchars((string) ($art['isi'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $tglSafe = htmlspecialchars((string) ($art['tanggal'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $userSafe = htmlspecialchars((string) ($art['username'] ?? 'Admin'), ENT_QUOTES, 'UTF-8');
                    $gambarRaw = trim((string) ($art['gambar'] ?? ''));
                    $imgPath = '';
                    if ($gambarRaw !== '') {
                        if (file_exists('assets/images/' . $gambarRaw)) {
                            $imgPath = 'assets/images/' . $gambarRaw;
                        } elseif (file_exists('img/' . $gambarRaw)) {
                            $imgPath = 'img/' . $gambarRaw;
                        }
                    }
                    $moodBadge = '';
                    if (!empty($art['mood'])) {
                        $moodBadge = ' · ' . ucfirst(htmlspecialchars((string) $art['mood'], ENT_QUOTES, 'UTF-8'));
                    }
                ?>
                    <article class="sj-admin-row">
                        <?php if ($imgPath !== ''): ?>
                            <img src="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') ?>" width="72" height="54" class="sj-admin-thumb" loading="lazy" alt="Thumbnail <?= $judulSafe ?>">
                        <?php else: ?>
                            <div class="sj-admin-thumb d-flex align-items-center justify-content-center fw-bold small" style="color: #17261f;" aria-hidden="true">
                                #<?= $idx + 1 ?>
                            </div>
                        <?php endif; ?>

                        <div class="sj-admin-info">
                            <h3 class="sj-admin-title"><?= $judulSafe ?></h3>
                            <p class="sj-admin-meta">
                                <?= $tglSafe ?> &middot; oleh <?= $userSafe ?><?= $moodBadge ?>
                            </p>
                            <p class="mb-0 mt-1 small" style="color: var(--sj-ink-primary); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= $isiSafe ?>
                            </p>
                        </div>

                        <div class="sj-admin-actions">
                            <a href="admin.php?page=article" class="sj-btn sj-btn-surface">Kelola</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Insight Rail: Angka Nyata & Status AI -->
    <div class="col-12 col-lg-4 d-flex flex-column gap-4">
        <div class="sj-dash-ochre">
            <h3>Ringkasan Data</h3>

            <div class="sj-stat-line">
                <div>
                    <div class="fw-bold">Total Artikel</div>
                    <div class="small" style="color: #2c3e35;">Aktif di database</div>
                </div>
                <span class="sj-stat-big"><?= $jumlah_article ?></span>
            </div>

            <div class="sj-stat-line">
                <div>
                    <div class="fw-bold">Bulan <?= htmlspecialchars($bulanNama[$nowMonth], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="small" style="color: #2c3e35;">Ditulis bulan ini</div>
                </div>
                <span class="sj-stat-big"><?= $artikelBulanIni ?></span>
            </div>

            <div class="sj-stat-line">
                <div>
                    <div class="fw-bold">Foto Galeri</div>
                    <div class="small" style="color: #2c3e35;"><?= htmlspecialchars($galleryNote, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <span class="sj-stat-big"><?= $jumlah_gallery_db > 0 ? $jumlah_gallery_db : $staticGalleryCount ?></span>
            </div>
        </div>

        <div class="sj-dash-panel">
            <h3 class="h5 fw-bold mb-2">Status Layanan AI</h3>
            <div class="mb-3">
                <span class="sj-status-pill <?= $aiActive ? 'is-on' : 'is-off' ?>">
                    <i class="bi <?= $aiActive ? 'bi-check-circle-fill' : 'bi-pause-circle-fill' ?>" aria-hidden="true"></i>
                    <span><?= $aiActive ? 'Aktif' : 'Nonaktif / Fallback' ?></span>
                </span>
            </div>
            <p class="small mb-3" style="color: var(--sj-ink-muted);">
                Model terkonfigurasi: <strong><?= htmlspecialchars($aiModelLabel, ENT_QUOTES, 'UTF-8') ?></strong>.
                Aplikasi CRUD utama tetap berjalan penuh meski layanan AI dimatikan.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php#mood" target="_blank" rel="noopener noreferrer" class="sj-btn sj-btn-surface w-100">
                    Lihat Kalender Mood
                </a>
                <a href="index.php#gallery" target="_blank" rel="noopener noreferrer" class="sj-btn sj-btn-forest w-100">
                    Lihat Carousel Galeri
                </a>
            </div>
        </div>
    </div>
</div>
