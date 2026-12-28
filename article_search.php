<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    exit('<tr><td colspan="6">Sesi habis, silakan login kembali.</td></tr>');
}

include "koneksi.php";

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$keyword = is_string($_POST['keyword'] ?? null) ? $_POST['keyword'] : '';

$sql = "SELECT id, judul, isi, gambar, tanggal, username, mood, mood_word, ai_status, ai_error
        FROM article
        WHERE deleted_at IS NULL
          AND (judul LIKE ? OR isi LIKE ? OR tanggal LIKE ? OR username LIKE ?)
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

// Ambil tag tiap artikel dari relasi many-to-many (tags / article_tags).
$tagsByArticle = [];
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
    $articleId = (int) $row['id'];
    $tags = $tagsByArticle[$articleId] ?? [];
    $aiStatus = (string) ($row['ai_status'] ?? 'belum');
    $statusBadge = $statusBadges[$aiStatus] ?? $statusBadges['belum'];
    $mood = (string) ($row['mood'] ?? '');
    $moodBadge = $moodBadges[$mood] ?? null;
    $moodWord = (string) ($row['mood_word'] ?? '');
    $aiError = (string) ($row['ai_error'] ?? '');
?>
    <tr data-article-id="<?= $articleId ?>"
        data-judul="<?= $e($row['judul']) ?>"
        data-tags="<?= $e(implode(', ', $tags)) ?>"
        data-mood="<?= $e($mood) ?>"
        data-mood-word="<?= $e($moodWord) ?>">
        <td><?= $no++ ?></td>
        <td>
            <strong><?= $e($row["judul"]) ?></strong>
            <br>pada : <?= $e($row["tanggal"]) ?>
            <br>oleh : <?= $e($row["username"]) ?>
        </td>
        <td><?= $e($row["isi"]) ?></td>
        <td>
            <?php
            if (($row["gambar"] ?? '') != '') {
                if (file_exists('assets/images/' . $row["gambar"])) {
                    echo '<img src="assets/images/' . $e($row["gambar"]) . '" class="img-fluid" alt="Gambar Artikel">';
                } elseif (file_exists('img/' . $row["gambar"])) {
                    echo '<img src="img/' . $e($row["gambar"]) . '" class="img-fluid" alt="Gambar Artikel">';
                }
            }
            ?>
        </td>
        <td>
            <?php if (!empty($tags)): ?>
                <div class="mb-1">
                    <?php foreach ($tags as $tag): ?>
                        <span class="badge rounded-pill text-bg-light border text-dark me-1 mb-1">#<?= $e($tag) ?></span>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-muted small mb-1">Belum ada tag</div>
            <?php endif; ?>

            <?php if ($moodBadge !== null): ?>
                <span class="badge rounded-pill <?= $moodBadge['class'] ?> me-1"><?= $moodBadge['label'] ?></span>
                <?php if ($moodWord != ''): ?>
                    <span class="small text-muted"><?= $e($moodWord) ?></span>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge rounded-pill text-bg-light border text-muted">Mood: -</span>
            <?php endif; ?>

            <div class="mt-1">
                <span class="badge rounded-pill <?= $statusBadge['class'] ?>">AI: <?= $statusBadge['label'] ?></span>
            </div>
            <?php if ($aiError != ''): ?>
                <div class="small text-danger mt-1"><?= $e($aiError) ?></div>
            <?php endif; ?>
        </td>
        <td>
            <a href="#" title="edit" class="badge rounded-pill text-bg-success" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $articleId ?>"><i class="bi bi-pencil"></i></a>
            <a href="#" title="delete" class="badge rounded-pill text-bg-danger" data-bs-toggle="modal" data-bs-target="#modalHapus<?= $articleId ?>"><i class="bi bi-x-circle"></i></a>

            <div class="mt-1 d-flex flex-wrap gap-1">
                <button type="button" class="btn btn-sm btn-outline-primary btn-analyze-ai" data-action="analyze" data-article-id="<?= $articleId ?>">
                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    <span class="btn-label">Analisis AI</span>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-manual-ai" data-action="manual" data-article-id="<?= $articleId ?>" title="Isi tag dan mood secara manual">
                    <i class="bi bi-pencil-square"></i> Manual
                </button>
            </div>

            <div class="modal fade" id="modalEdit<?= $articleId ?>" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalEditLabel<?= $articleId ?>" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h1 class="modal-title fs-5" id="modalEditLabel<?= $articleId ?>">Edit Article</h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="judul" class="form-label">Judul</label>
                                    <input type="hidden" name="id" value="<?= $articleId ?>">
                                    <input type="text" class="form-control" name="judul" placeholder="Tuliskan Judul Artikel" value="<?= $e($row["judul"]) ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="isi" class="form-label">Isi</label>
                                    <textarea class="form-control" placeholder="Tuliskan Isi Artikel" name="isi" required><?= $e($row["isi"]) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="gambar" class="form-label">Ganti Gambar</label>
                                    <input type="file" class="form-control" name="gambar">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Gambar Lama</label>
                                    <?php
                                    if (($row["gambar"] ?? '') != '') {
                                        if (file_exists('assets/images/' . $row["gambar"])) {
                                            echo '<br><img src="assets/images/' . $e($row["gambar"]) . '" class="img-fluid" alt="Gambar Artikel">';
                                        } elseif (file_exists('img/' . $row["gambar"])) {
                                            echo '<br><img src="img/' . $e($row["gambar"]) . '" class="img-fluid" alt="Gambar Artikel">';
                                        }
                                    }
                                    ?>
                                    <input type="hidden" name="gambar_lama" value="<?= $e($row["gambar"]) ?>">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <input type="submit" value="simpan" name="simpan" class="btn btn-primary">
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="modalHapus<?= $articleId ?>" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalHapusLabel<?= $articleId ?>" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h1 class="modal-title fs-5" id="modalHapusLabel<?= $articleId ?>">Konfirmasi Hapus Article</h1>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Yakin akan menghapus artikel "<strong><?= $e($row["judul"]) ?></strong>"?</label>
                                    <input type="hidden" name="id" value="<?= $articleId ?>">
                                    <input type="hidden" name="gambar" value="<?= $e($row["gambar"]) ?>">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">batal</button>
                                <input type="submit" value="hapus" name="hapus" class="btn btn-primary">
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </td>
    </tr>
<?php
endforeach;
