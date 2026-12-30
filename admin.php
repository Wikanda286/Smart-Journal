<?php
ob_start();
session_start();
include "koneksi.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, ['dashboard', 'article', 'gallery'], true)) {
    $page = 'dashboard';
}

$pageTitle = ['dashboard' => 'Dashboard', 'article' => 'Kelola Jurnal', 'gallery' => 'Kelola Galeri'][$page];
$pageLead = [
    'dashboard' => 'Ringkasan catatan jurnal dan pintasan pengelolaan konten.',
    'article'   => 'Tambah, perbarui, cari, atau hapus artikel jurnal harian Anda.',
    'gallery'   => 'Tambah, perbarui, atau hapus foto galeri.',
][$page];
$usernameSafe = htmlspecialchars((string) $_SESSION['username'], ENT_QUOTES, 'UTF-8');

// Pola Post-Redirect-Get: simpan notifikasi di sesi, lalu tampilkan sekali di modal Bootstrap.
function selesai_admin(string $halaman, string $pesan, string $tipe = 'success'): void
{
    $_SESSION['flash'] = [
        'type'    => $tipe === 'danger' ? 'danger' : 'success',
        'message' => $pesan,
    ];
    if (ob_get_level() > 0) {
        ob_clean();
    }
    header('Location: admin.php?page=' . $halaman, true, 303);
    exit;
}

$flash = isset($_SESSION['flash']) && is_array($_SESSION['flash']) ? $_SESSION['flash'] : null;
unset($_SESSION['flash']);
$flashType = ($flash !== null && ($flash['type'] ?? '') === 'danger') ? 'danger' : 'success';
$flashMessage = $flash !== null ? trim((string) ($flash['message'] ?? '')) : '';
$flashAttr = $flashMessage !== ''
    ? ' data-flash-type="' . $flashType . '" data-flash-message="' . htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8') . '"'
    : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Smart Journal | <?= $pageTitle ?> (Proyek Akhir PBW 2026)</title>
    <link rel="icon" href="assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script src="assets/js/jquery-3.7.1.min.js"></script>
    <script>
        (function () {
            if (localStorage.getItem('sj-theme') === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>

<body class="sj-body min-vh-100 d-flex flex-column">
    <a href="#main-content" class="sj-skip-link">Lewati ke konten admin</a>

    <header class="sj-header-wrap">
        <div class="container">
            <nav class="navbar navbar-expand-lg sj-navbar" aria-label="Navigasi admin">
                <a class="sj-brand" href="admin.php?page=dashboard">
                    <img src="assets/images/logo.png" alt="" width="32" height="32" class="sj-brand-logo" aria-hidden="true">
                    <span>Smart Journal</span>
                </a>

                <div class="d-flex align-items-center gap-2 d-lg-none">
                    <button type="button" class="sj-theme-btn sj-theme-toggle" aria-label="Ubah tema warna" aria-pressed="false">
                        <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                    </button>
                    <button class="sj-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Buka menu navigasi admin">
                        <i class="bi bi-list" aria-hidden="true"></i>
                        <span>Menu</span>
                    </button>
                </div>

                <div class="collapse navbar-collapse mt-3 mt-lg-0" id="adminNav">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link<?= $page === 'dashboard' ? ' active' : '' ?>" href="admin.php?page=dashboard"<?= $page === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link<?= $page === 'article' ? ' active' : '' ?>" href="admin.php?page=article"<?= $page === 'article' ? ' aria-current="page"' : '' ?>>Kelola Jurnal</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link<?= $page === 'gallery' ? ' active' : '' ?>" href="admin.php?page=gallery"<?= $page === 'gallery' ? ' aria-current="page"' : '' ?>>Gallery</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link sj-nav-link" href="index.php" target="_blank" rel="noopener noreferrer">Lihat Situs</a>
                        </li>
                        <li class="nav-item d-none d-lg-block ms-lg-1">
                            <button type="button" class="sj-theme-btn sj-theme-toggle" aria-label="Ubah tema warna" aria-pressed="false">
                                <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                                <span class="sj-theme-label">Gelap</span>
                            </button>
                        </li>
                        <li class="nav-item mt-2 mt-lg-0 ms-lg-1">
                            <a class="sj-btn sj-btn-danger-soft w-100" href="logout.php" title="Keluar dari akun <?= $usernameSafe ?>">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                <span>Keluar (<?= $usernameSafe ?>)</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>
    </header>

    <section class="sj-page-banner">
        <div class="container">
            <h1><?= $pageTitle ?></h1>
            <p class="sj-section-lead mt-2 mb-0">
                <?= $pageLead ?>
            </p>
        </div>
    </section>

    <main id="main-content" class="flex-grow-1 sj-band-page sj-section-compact">
        <div class="container">
            <?php include($page . ".php"); ?>
        </div>
    </main>

    <footer class="sj-footer">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="https://github.com/Wikanda286/Smart-Journal" target="_blank" rel="noopener noreferrer" class="sj-footer-pill">
                    <i class="bi bi-github" aria-hidden="true"></i>
                    <span>Repositori Kelompok</span>
                </a>
            </div>
            <p class="mb-0 small">Tim Smart Journal - UDINUS &copy; 2026</p>
        </div>
    </footer>

    <!-- Modal Notifikasi Terpadu (dipakai article.php & gallery.php lewat flash session) -->
    <div
        class="modal fade sj-modal"
        id="sjFlashModal"
        tabindex="-1"
        aria-labelledby="sjFlashModalTitle"
        aria-hidden="true"<?= $flashAttr ?>
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold mb-0" id="sjFlashModalTitle">Notifikasi</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup notifikasi"></button>
                </div>
                <div class="modal-body d-flex align-items-start gap-3">
                    <i id="sjFlashIcon" class="bi bi-check-circle-fill fs-3 sj-flash-icon is-success" aria-hidden="true"></i>
                    <p id="sjFlashMessage" class="mb-0"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="sj-btn sj-btn-forest" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/bootstrap/js/bootstrap.bundle.min.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var themeButtons = document.querySelectorAll('.sj-theme-toggle');
            function syncThemeUI() {
                var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
                themeButtons.forEach(function (btn) {
                    btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                    var icon = btn.querySelector('i');
                    var label = btn.querySelector('.sj-theme-label');
                    if (icon) icon.className = isDark ? 'bi bi-brightness-high-fill' : 'bi bi-moon-stars-fill';
                    if (label) label.textContent = isDark ? 'Terang' : 'Gelap';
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

            // Tampilkan notifikasi flash sekali setelah halaman selesai dimuat (PRG)
            var flashModal = document.getElementById('sjFlashModal');
            if (flashModal && window.bootstrap) {
                var flashMessage = flashModal.getAttribute('data-flash-message') || '';
                if (flashMessage !== '') {
                    var isDanger = flashModal.getAttribute('data-flash-type') === 'danger';
                    var flashIcon = document.getElementById('sjFlashIcon');
                    var flashTitle = document.getElementById('sjFlashModalTitle');
                    var flashText = document.getElementById('sjFlashMessage');
                    flashIcon.className = 'bi ' + (isDanger ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill') +
                        ' fs-3 sj-flash-icon ' + (isDanger ? 'is-danger' : 'is-success');
                    flashTitle.textContent = isDanger ? 'Tindakan Gagal' : 'Tindakan Berhasil';
                    flashText.textContent = flashMessage;
                    bootstrap.Modal.getOrCreateInstance(flashModal).show();
                }
            }
        });
    </script>
</body>

</html>
