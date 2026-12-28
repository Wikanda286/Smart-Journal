<?php
include "koneksi.php";

$keyword = trim((string) ($_POST['keyword'] ?? ''));

$sql = "SELECT * FROM article
        WHERE judul LIKE ? OR isi LIKE ? OR tanggal LIKE ? OR username LIKE ?
        ORDER BY tanggal DESC";

$stmt = $conn->prepare($sql);
$search = "%" . $keyword . "%";
$stmt->bind_param("ssss", $search, $search, $search, $search);
$stmt->execute();

$hasil = $stmt->get_result();

if ($hasil->num_rows === 0) {
    if ($keyword !== '') {
        echo '<div class="sj-state-box">';
        echo '<h3 class="h5 fw-bold mb-2">Artikel tidak ditemukan</h3>';
        echo '<p class="mb-0" style="color: var(--sj-ink-muted);">Tidak ada artikel yang cocok dengan kata kunci "' . htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') . '".</p>';
        echo '</div>';
    } else {
        echo '<div class="sj-state-box">';
        echo '<h3 class="h5 fw-bold mb-2">Belum ada artikel jurnal</h3>';
        echo '<p class="mb-3" style="color: var(--sj-ink-muted);">Klik tombol "Tulis jurnal" di atas untuk menambahkan artikel pertama Anda.</p>';
        echo '</div>';
    }
    exit;
}

$no = 1;
while ($row = $hasil->fetch_assoc()) {
    $id = (int) $row["id"];
    $judulSafe = htmlspecialchars((string) $row["judul"], ENT_QUOTES, 'UTF-8');
    $isiSafe = htmlspecialchars((string) $row["isi"], ENT_QUOTES, 'UTF-8');
    $tanggalSafe = htmlspecialchars((string) $row["tanggal"], ENT_QUOTES, 'UTF-8');
    $userSafe = htmlspecialchars((string) ($row["username"] ?? 'Admin'), ENT_QUOTES, 'UTF-8');
    $gambarRaw = (string) ($row["gambar"] ?? '');
    $gambarSafe = htmlspecialchars($gambarRaw, ENT_QUOTES, 'UTF-8');

    $imgPath = '';
    if ($gambarRaw !== '') {
        if (file_exists('assets/images/' . $gambarRaw)) {
            $imgPath = 'assets/images/' . $gambarRaw;
        } elseif (file_exists('img/' . $gambarRaw)) {
            $imgPath = 'img/' . $gambarRaw;
        }
    }

    $moodInfo = '';
    if (!empty($row['mood'])) {
        $moodInfo = ' · ' . ucfirst(htmlspecialchars((string) $row['mood'], ENT_QUOTES, 'UTF-8'));
        if (!empty($row['mood_word'])) {
            $moodInfo .= ', ' . htmlspecialchars((string) $row['mood_word'], ENT_QUOTES, 'UTF-8');
        }
    }
?>
    <article class="sj-admin-row">
        <?php if ($imgPath !== ''): ?>
            <img src="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') ?>" width="72" height="54" class="sj-admin-thumb" loading="lazy" alt="Thumbnail <?= $judulSafe ?>">
        <?php else: ?>
            <div class="sj-admin-thumb d-flex align-items-center justify-content-center fw-bold small" style="color: #17261f;" aria-hidden="true">
                #<?= $no ?>
            </div>
        <?php endif; ?>

        <div class="sj-admin-info">
            <h3 class="sj-admin-title"><?= $judulSafe ?></h3>
            <p class="sj-admin-meta">
                <?= $tanggalSafe ?> &middot; oleh <?= $userSafe ?><?= $moodInfo ?>
            </p>
            <p class="mb-0 mt-1 small" style="color: var(--sj-ink-primary); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                <?= $isiSafe ?>
            </p>
        </div>

        <div class="sj-admin-actions">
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
                                <img src="<?= htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') ?>" width="240" height="150" class="rounded-4 mt-1" style="max-height: 150px; width: auto; object-fit: cover;" alt="Gambar saat ini untuk <?= $judulSafe ?>">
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
}
?>
