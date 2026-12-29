<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit('<div class="sj-state-box is-error" role="alert"><p class="mb-0 fw-semibold">Sesi habis, silakan login kembali.</p></div>');
}

include "koneksi.php";

$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$keyword = is_string($_POST['keyword'] ?? null) ? trim($_POST['keyword']) : '';

// Cek dukungan kolom soft-delete agar tetap aman di skema DB lama maupun baru.
$colCheck = $conn->query("SHOW COLUMNS FROM `article` LIKE 'deleted_at'");
$hasDeletedAt = ($colCheck instanceof mysqli_result && $colCheck->num_rows > 0);
$deletedFilter = $hasDeletedAt ? 'deleted_at IS NULL AND ' : '';

$sql = "SELECT id, judul, isi, gambar, tanggal, username, mood, mood_word, ai_status, ai_error
        FROM article
        WHERE {$deletedFilter}(judul LIKE ? OR isi LIKE ? OR tanggal LIKE ? OR username LIKE ?)
        ORDER BY tanggal DESC";

$stmt = $conn->prepare($sql);
$search = "%" . $keyword . "%";
$stmt->bind_param("ssss", $search, $search, $search, $search);
$stmt->execute();

$hasil = $stmt->get_result();
$articles = [];
while ($row = $hasil->fetch_assoc()) {
    $articles[] = $row;
}
$stmt->close();

if ($articles === []) {
    if ($keyword !== '') {
        echo '<div class="sj-state-box">';
        echo '<h3 class="h5 fw-bold mb-2">Artikel tidak ditemukan</h3>';
        echo '<p class="mb-0" style="color: var(--sj-ink-muted);">Tidak ada artikel yang cocok dengan kata kunci "' . $e($keyword) . '".</p>';
        echo '</div>';
    } else {
        echo '<div class="sj-state-box">';
        echo '<h3 class="h5 fw-bold mb-2">Belum ada artikel jurnal</h3>';
        echo '<p class="mb-3" style="color: var(--sj-ink-muted);">Klik tombol "Tulis jurnal" di atas untuk menambahkan artikel pertama Anda.</p>';
        echo '</div>';
    }
    exit;
}

// Ambil tag tiap artikel dari relasi many-to-many (tags / article_tags) jika tabel tersedia.
$tagsByArticle = [];
$hasTagsTable = ($conn->query("SHOW TABLES LIKE 'tags'")->num_rows > 0);
$hasPivotTable = ($conn->query("SHOW TABLES LIKE 'article_tags'")->num_rows > 0);

if ($hasTagsTable && $hasPivotTable) {
    $tagStmt = $conn->prepare(
        "SELECT t.name
         FROM article_tags at
         JOIN tags t ON t.id = at.tag_id
         WHERE at.article_id = ?
         ORDER BY t.name"
    );
    foreach ($articles as $article) {
        $articleId = (int) $article['id'];
        $tagStmt->bind_param("i", $articleId);
        $tagStmt->execute();
        $tagRows = $tagStmt->get_result();
        $tags = [];
        while ($tagRow = $tagRows->fetch_assoc()) {
            $tags[] = (string) $tagRow['name'];
        }
        $tagsByArticle[$articleId] = $tags;
    }
    $tagStmt->close();
}

$statusBadges = [
    'belum'  => ['label' => 'Belum', 'class' => 'text-bg-secondary'],
    'sukses' => ['label' => 'Sukses', 'class' => 'text-bg-success'],
    'manual' => ['label' => 'Manual', 'class' => 'text-bg-info'],
    'gagal'  => ['label' => 'Gagal', 'class' => 'text-bg-danger'],
];

$moodBadges = [
    'positif' => ['label' => 'Positif', 'class' => 'text-bg-success'],
    'netral'  => ['label' => 'Netral', 'class' => 'text-bg-secondary'],
    'negatif' => ['label' => 'Negatif', 'class' => 'text-bg-warning'],
];

$no = 1;
foreach ($articles as $row):
    $id = (int) $row['id'];
    $judulSafe = $e($row['judul'] ?? '');
    $isiSafe = $e($row['isi'] ?? '');
    $tanggalSafe = $e($row['tanggal'] ?? '');
    $userSafe = $e($row['username'] ?? 'Admin');
    $gambarRaw = (string) ($row['gambar'] ?? '');
    $gambarSafe = $e($gambarRaw);

    $imgPath = '';
    if ($gambarRaw !== '') {
        if (file_exists('assets/images/' . $gambarRaw)) {
            $imgPath = 'assets/images/' . $gambarRaw;
        } elseif (file_exists('img/' . $gambarRaw)) {
            $imgPath = 'img/' . $gambarRaw;
        }
    }

    $tags = $tagsByArticle[$id] ?? [];
    $aiStatus = strtolower(trim((string) ($row['ai_status'] ?? 'belum')));
    $statusBadge = $statusBadges[$aiStatus] ?? $statusBadges['belum'];
    $mood = strtolower(trim((string) ($row['mood'] ?? '')));
    $moodBadge = $moodBadges[$mood] ?? null;
    $moodWord = (string) ($row['mood_word'] ?? '');
    $aiError = (string) ($row['ai_error'] ?? '');
?>
    <article class="sj-admin-row flex-wrap flex-lg-nowrap"
        data-article-id="<?= $id ?>"
        data-judul="<?= $judulSafe ?>"
        data-tags="<?= $e(implode(', ', $tags)) ?>"
        data-mood="<?= $e($mood) ?>"
        data-mood-word="<?= $e($moodWord) ?>">
        <?php if ($imgPath !== ''): ?>
            <img src="<?= $e($imgPath) ?>" width="72" height="54" class="sj-admin-thumb" loading="lazy" alt="Thumbnail <?= $judulSafe ?>">
        <?php else: ?>
            <div class="sj-admin-thumb d-flex align-items-center justify-content-center fw-bold small" style="color: #17261f;" aria-hidden="true">
                #<?= $no ?>
            </div>
        <?php endif; ?>

        <div class="sj-admin-info">
            <h3 class="sj-admin-title"><?= $judulSafe ?></h3>
            <p class="sj-admin-meta">
                <?= $tanggalSafe ?> &middot; oleh <?= $userSafe ?>
            </p>
            <p class="mb-2 mt-1 small" style="color: var(--sj-ink-primary); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                <?= $isiSafe ?>
            </p>

            <div class="d-flex flex-wrap align-items-center gap-1">
                <span class="badge rounded-pill <?= $statusBadge['class'] ?>">AI: <?= $statusBadge['label'] ?></span>

                <?php if ($moodBadge !== null): ?>
                    <span class="badge rounded-pill <?= $moodBadge['class'] ?>">
                        <?= $moodBadge['label'] ?><?= $moodWord !== '' ? ': ' . $e($moodWord) : '' ?>
                    </span>
                <?php else: ?>
                    <span class="badge rounded-pill text-bg-light border text-muted">Mood: -</span>
                <?php endif; ?>

                <?php if (!empty($tags)): ?>
                    <?php foreach ($tags as $tag): ?>
                        <span class="badge rounded-pill text-bg-light border text-dark">#<?= $e($tag) ?></span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="small ms-1" style="color: var(--sj-ink-muted);">Belum ada tag</span>
                <?php endif; ?>
            </div>

            <?php if ($aiError !== ''): ?>
                <div class="small text-danger mt-1"><?= $e($aiError) ?></div>
            <?php endif; ?>
        </div>

        <div class="sj-admin-actions flex-wrap justify-content-lg-end">
            <button type="button" class="sj-btn sj-btn-forest btn-analyze-ai" data-action="analyze" data-article-id="<?= $id ?>" aria-label="Analisis AI untuk artikel <?= $judulSafe ?>">
                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                <span class="btn-label">Analisis AI</span>
            </button>
            <button type="button" class="sj-btn sj-btn-sage btn-manual-ai" data-action="manual" data-article-id="<?= $id ?>" title="Isi tag dan mood secara manual" aria-label="Input manual tag dan mood untuk <?= $judulSafe ?>">
                Manual
            </button>
            <button type="button" class="sj-btn sj-btn-surface" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $id ?>" aria-label="Edit artikel <?= $judulSafe ?>">
                Edit
            </button>
            <button type="button" class="sj-btn sj-btn-danger-soft" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $id ?>" aria-label="Hapus artikel <?= $judulSafe ?>">
                Hapus
            </button>
        </div>
    </article>

    <!-- Modal Edit -->
    <div class="modal fade sj-modal" id="modalEdit<?= $id ?>" tabindex="-1" aria-labelledby="modalEditLabel<?= $id ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" id="modalEditLabel<?= $id ?>">Edit Artikel</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <form method="post" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="gambar_lama" value="<?= $gambarSafe ?>">

                        <div class="mb-3">
                            <label for="editJudul<?= $id ?>" class="sj-label">Judul</label>
                            <input type="text" id="editJudul<?= $id ?>" class="sj-input" name="judul" placeholder="Tuliskan judul artikel" value="<?= $judulSafe ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="editIsi<?= $id ?>" class="sj-label">Isi Jurnal</label>
                            <textarea id="editIsi<?= $id ?>" class="sj-textarea" placeholder="Tuliskan isi artikel" name="isi" required><?= $isiSafe ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editGambar<?= $id ?>" class="sj-label">Ganti Gambar (opsional)</label>
                            <input type="file" id="editGambar<?= $id ?>" class="sj-input" name="gambar" accept="image/*">
                        </div>
                        <?php if ($imgPath !== ''): ?>
                            <div class="mb-2">
                                <span class="sj-label">Gambar Saat Ini</span>
                                <img src="<?= $e($imgPath) ?>" width="240" height="150" class="rounded-4 mt-1" style="max-height: 150px; width: auto; object-fit: cover;" alt="Gambar saat ini untuk <?= $judulSafe ?>">
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="sj-btn sj-btn-sage" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan" value="simpan" class="sj-btn sj-btn-accent">Simpan perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Hapus -->
    <div class="modal fade sj-modal" id="modalHapus<?= $id ?>" tabindex="-1" aria-labelledby="modalHapusLabel<?= $id ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" id="modalHapusLabel<?= $id ?>">Konfirmasi Hapus Artikel</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <p class="mb-0">Yakin akan menghapus artikel <strong><?= $judulSafe ?></strong>? Tindakan ini tidak dapat dibatalkan.</p>
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="gambar" value="<?= $gambarSafe ?>">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="sj-btn sj-btn-sage" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="hapus" value="hapus" class="sj-btn sj-btn-accent">Ya, hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php
    $no++;
endforeach;
?>
