<?php
// Hanya boleh dijalankan lewat admin.php (sesi login + koneksi sudah tersedia)
if (!isset($_SESSION['username'], $conn)) {
    header("Location: admin.php");
    exit;
}

include_once "upload_foto.php";

// Simpan notifikasi ke sesi lalu kembali ke halaman galeri (Post-Redirect-Get)
function selesai_gallery(string $pesan, string $tipe = 'success'): void
{
    selesai_admin('gallery', $pesan, $tipe);
}

$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$teks = static fn(string $nama): string => is_string($_POST[$nama] ?? null) ? trim($_POST[$nama]) : '';

if (isset($_POST['simpan'])) {
    $judul = $teks('judul');
    // Kolom opsional disimpan NULL bila kosong agar halaman publik memakai judul sebagai keterangan
    $alt_text = $teks('alt_text') ?: null;
    $kategori = $teks('kategori') ?: null;
    $username = $_SESSION['username'];
    $id = isset($_POST['id']) ? (int) $_POST['id'] : null;
    $gambar = '';

    if ($judul == '') {
        selesai_gallery('Judul tidak boleh kosong', 'danger');
    }

    if ($id !== null) {
        $stmt = $conn->prepare("SELECT gambar FROM gallery WHERE id = ? AND deleted_at IS NULL");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $lama = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$lama) {
            selesai_gallery('Foto tidak ditemukan', 'danger');
        }
        $gambar = $lama['gambar'];
    }

    $ada_upload = ($_FILES['gambar']['name'] ?? '') != '';
    if ($ada_upload) {
        $cek_upload = upload_foto($_FILES['gambar']);
        if (!$cek_upload['status']) {
            selesai_gallery($cek_upload['message'], 'danger');
        }
        $gambar = $cek_upload['message'];
    } elseif ($id === null) {
        selesai_gallery('Pilih file foto terlebih dahulu', 'danger');
    }

    try {
        if ($id !== null) {
            // File foto lama sengaja tidak dihapus agar histori tetap aman
            $stmt = $conn->prepare("UPDATE gallery SET judul = ?, gambar = ?, alt_text = ?, kategori = ?, updated_at = NOW(), updated_by = ? WHERE id = ? AND deleted_at IS NULL");
            $stmt->bind_param("sssssi", $judul, $gambar, $alt_text, $kategori, $username, $id);
        } else {
            $stmt = $conn->prepare("INSERT INTO gallery (judul, gambar, alt_text, kategori, tanggal, username, created_at, created_by) VALUES (?, ?, ?, ?, NOW(), ?, NOW(), ?)");
            $stmt->bind_param("ssssss", $judul, $gambar, $alt_text, $kategori, $username, $username);
        }
        $stmt->execute();
        $stmt->close();
    } catch (mysqli_sql_exception $ex) {
        error_log('Simpan galeri gagal: ' . $ex->getMessage());
        if ($ada_upload) {
            // Baris gagal tersimpan, jadi file yang baru diunggah dibuang
            @unlink(__DIR__ . '/assets/images/' . basename($gambar));
        }
        selesai_gallery('Simpan data gagal', 'danger');
    }

    selesai_gallery('Simpan data sukses');
}

if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $username = $_SESSION['username'];

    // Soft delete: baris dan file foto tetap disimpan
    $stmt = $conn->prepare("UPDATE gallery SET deleted_at = NOW(), deleted_by = ? WHERE id = ? AND deleted_at IS NULL");
    $stmt->bind_param("si", $username, $id);
    $stmt->execute();
    $terhapus = $stmt->affected_rows > 0;
    $stmt->close();

    selesai_gallery($terhapus ? 'Hapus data sukses' : 'Hapus data gagal', $terhapus ? 'success' : 'danger');
}

$stmt = $conn->prepare("SELECT id, judul, gambar, alt_text, kategori, created_at, created_by FROM gallery WHERE deleted_at IS NULL ORDER BY created_at DESC, id DESC");
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<div class="mb-4">
    <button type="button" class="sj-btn sj-btn-accent" data-bs-toggle="modal" data-bs-target="#modalTambahFoto">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Tambah foto</span>
    </button>
</div>

<div class="d-flex flex-column gap-3">
    <?php if ($daftar === []): ?>
        <div class="sj-state-box">
            <h3 class="h5 fw-bold mb-2">Belum ada foto galeri</h3>
            <p class="mb-0" style="color: var(--sj-ink-muted);">Klik tombol "Tambah foto" di atas untuk mengunggah foto pertama.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($daftar as $row): ?>
        <?php $id = (int) $row['id']; ?>
        <article class="sj-admin-row flex-wrap flex-lg-nowrap">
            <img src="assets/images/<?= $e($row['gambar']) ?>" width="72" height="54" class="sj-admin-thumb" loading="lazy" alt="<?= $e($row['alt_text'] ?: $row['judul']) ?>">

            <div class="sj-admin-info">
                <h3 class="sj-admin-title"><?= $e($row['judul']) ?></h3>
                <p class="sj-admin-meta">
                    <?= $e($row['created_at']) ?> &middot; oleh <?= $e($row['created_by']) ?>
                </p>
                <?php if ($row['kategori']): ?>
                    <span class="badge rounded-pill text-bg-light border text-dark"><?= $e($row['kategori']) ?></span>
                <?php endif; ?>
            </div>

            <div class="sj-admin-actions flex-wrap justify-content-lg-end">
                <button type="button" class="sj-btn sj-btn-surface" data-bs-toggle="modal" data-bs-target="#modalEditFoto<?= $id ?>" aria-label="Edit foto <?= $e($row['judul']) ?>">
                    Edit
                </button>
                <button type="button" class="sj-btn sj-btn-danger-soft" data-bs-toggle="modal" data-bs-target="#modalHapusFoto<?= $id ?>" aria-label="Hapus foto <?= $e($row['judul']) ?>">
                    Hapus
                </button>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php
// Modal tambah (tanpa data) dan modal edit (satu per foto) memakai form yang sama
foreach (array_merge([null], $daftar) as $row):
    $modal = $row ? 'modalEditFoto' . (int) $row['id'] : 'modalTambahFoto';
?>
    <div class="modal fade sj-modal" id="<?= $modal ?>" tabindex="-1" aria-labelledby="<?= $modal ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" id="<?= $modal ?>Label"><?= $row ? 'Edit Foto' : 'Tambah Foto' ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <form method="post" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <?php if ($row): ?>
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label for="<?= $modal ?>Judul" class="sj-label">Judul</label>
                            <input type="text" id="<?= $modal ?>Judul" class="sj-input" name="judul" maxlength="150" value="<?= $e($row['judul'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="<?= $modal ?>Gambar" class="sj-label"><?= $row ? 'Ganti Foto (opsional)' : 'Foto' ?></label>
                            <input type="file" id="<?= $modal ?>Gambar" class="sj-input" name="gambar" accept=".jpg,.jpeg,.png,.gif" <?= $row ? '' : 'required' ?>>
                            <div class="form-text">JPG, PNG, atau GIF. Maksimal 500 KB.</div>
                        </div>
                        <div class="mb-3">
                            <label for="<?= $modal ?>Alt" class="sj-label">Alt Text (opsional)</label>
                            <input type="text" id="<?= $modal ?>Alt" class="sj-input" name="alt_text" maxlength="255" value="<?= $e($row['alt_text'] ?? '') ?>">
                        </div>
                        <div class="mb-2">
                            <label for="<?= $modal ?>Kategori" class="sj-label">Kategori (opsional)</label>
                            <input type="text" id="<?= $modal ?>Kategori" class="sj-input" name="kategori" maxlength="60" value="<?= $e($row['kategori'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="sj-btn sj-btn-sage" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan" value="simpan" class="sj-btn sj-btn-accent"><?= $row ? 'Simpan perubahan' : 'Simpan foto' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php foreach ($daftar as $row): ?>
    <?php $id = (int) $row['id']; ?>
    <div class="modal fade sj-modal" id="modalHapusFoto<?= $id ?>" tabindex="-1" aria-labelledby="modalHapusFotoLabel<?= $id ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" id="modalHapusFotoLabel<?= $id ?>">Konfirmasi Hapus Foto</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <p class="mb-0">Yakin akan menghapus foto <strong><?= $e($row['judul']) ?></strong>?</p>
                        <input type="hidden" name="id" value="<?= $id ?>">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="sj-btn sj-btn-sage" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="hapus" value="hapus" class="sj-btn sj-btn-accent">Ya, hapus</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>
