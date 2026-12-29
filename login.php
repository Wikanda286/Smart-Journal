<?php
session_start();
include "koneksi.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (isset($_SESSION["username"])) {
    header("Location: admin.php");
    exit;
}

$pesan = "";
$userInput = "";
$passInput = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $userInput = is_string($_POST["user"] ?? null) ? trim($_POST["user"]) : "";
    $passInput = is_string($_POST["pass"] ?? null) ? $_POST["pass"] : "";

    if ($userInput == "" || $passInput == "") {
        $pesan = "Username dan Password tidak boleh kosong.";
    } else {
        try {
            $stmt = $conn->prepare("SELECT id, username, password FROM user WHERE username = ? LIMIT 1");
            $stmt->bind_param("s", $userInput);
            $stmt->execute();

            $hasil = $stmt->get_result();
            $row = $hasil->fetch_array(MYSQLI_ASSOC);

            $stmt->close();
            $conn->close();

            if ($row && password_verify($passInput, $row["password"])) {
                session_regenerate_id(true);
                $_SESSION["username"] = $row["username"];
                header("Location: admin.php");
                exit;
            } else {
                $pesan = "Username atau Password salah!";
            }
        } catch (Throwable $e) {
            $pesan = "Tabel akun belum tersedia atau koneksi database bermasalah.";
        }
    }
}

$bulanNama = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$hariIniLabel = date('j') . ' ' . $bulanNama[(int) date('n')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Daily Journal</title>
    <link rel="icon" href="assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <script>
        (function () {
            if (localStorage.getItem('sj-theme') === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>

<body class="sj-body">
    <a href="#main-content" class="sj-skip-link">Lewati ke form masuk</a>

    <div class="sj-login-shell">
        <!-- Left Botanical Editorial Panel -->
        <aside class="sj-login-visual">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <a class="sj-brand text-white" href="index.php">
                    <img src="assets/images/logo.png" alt="" width="32" height="32" class="sj-brand-logo" aria-hidden="true">
                    <span>Daily Journal</span>
                </a>
                <span class="small fw-semibold" style="color: #cde0d4;"><?= htmlspecialchars($hariIniLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="my-auto py-3">
                <div class="row align-items-center g-4">
                    <div class="col-12 col-sm-7 col-lg-12 col-xl-7">
                        <h1 class="mb-3">Ruang tenang untuk mencatat setiap hari.</h1>
                        <p class="mb-0" style="color: #dbe9e0; font-size: 1.06rem; max-width: 38ch;">
                            Masuk ke ruang admin untuk menulis artikel jurnal baru, memperbarui dokumentasi foto, dan memantau ringkasan catatan bulanan.
                        </p>
                    </div>
                    <div class="col-12 col-sm-5 col-lg-12 col-xl-5 d-none d-sm-block">
                        <div class="sj-login-arch mx-auto">
                            <img src="assets/images/banner.jpg" width="1000" height="1500" fetchpriority="high" alt="Ilustrasi suasana menulis jurnal harian">
                        </div>
                    </div>
                </div>
            </div>

            <div class="sj-login-note">
                Catatan harian Anda tersimpan langsung di database dan tetap dapat dikelola penuh meskipun layanan AI sedang nonaktif.
            </div>
        </aside>

        <!-- Right Focused Login Studio -->
        <main id="main-content" class="sj-login-pane">
            <div class="d-flex align-items-center justify-content-end gap-2">
                <button type="button" class="sj-theme-btn sj-theme-toggle" aria-label="Ubah tema warna" aria-pressed="false">
                    <i class="bi bi-moon-stars-fill" aria-hidden="true"></i>
                    <span class="sj-theme-label">Gelap</span>
                </button>
                <a href="index.php" class="sj-btn sj-btn-sage">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>Beranda</span>
                </a>
            </div>

            <div class="sj-login-box">
                <h2 class="sj-section-title mb-2" style="font-size: clamp(1.9rem, 3.2vw, 2.5rem);">Masuk Admin</h2>
                <p class="sj-section-lead mb-4">Gunakan akun admin Anda untuk membuka dashboard pengelolaan jurnal.</p>

                <form id="loginForm" method="post" action="login.php" autocomplete="off" novalidate>
                    <div id="alertBox" class="<?= $pesan !== '' ? 'sj-state-box is-error text-start p-3 mb-4 d-flex align-items-start gap-2' : 'd-none' ?>" role="alert">
                        <i class="bi bi-exclamation-circle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                        <span id="alertText"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="mb-3">
                        <label for="user" class="sj-label">Username</label>
                        <input
                            type="text"
                            name="user"
                            id="user"
                            value="<?= htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8') ?>"
                            autocomplete="username"
                            class="sj-input"
                            placeholder="Masukkan username"
                            maxlength="50"
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-4">
                        <label for="pass" class="sj-label">Password</label>
                        <div class="sj-password-wrap">
                            <input
                                type="password"
                                name="pass"
                                id="pass"
                                autocomplete="current-password"
                                class="sj-input"
                                placeholder="Masukkan password"
                                maxlength="50"
                                required
                            >
                            <button type="button" id="togglePassBtn" class="sj-password-toggle" aria-label="Tampilkan password" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="sj-btn sj-btn-accent w-100">
                        <span>Masuk ke Dashboard</span>
                    </button>
                </form>
            </div>

            <div class="text-center text-lg-start">
                <p class="mb-0 small" style="color: var(--sj-ink-muted);">&copy; 2026 Daily Journal. ituan ❤️</p>
            </div>
        </main>
    </div>

    <script src="assets/bootstrap/js/bootstrap.bundle.min.js" defer></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            var themeButtons = document.querySelectorAll(".sj-theme-toggle");
            function syncThemeUI() {
                var isDark = document.documentElement.getAttribute("data-theme") === "dark";
                themeButtons.forEach(function (btn) {
                    btn.setAttribute("aria-pressed", isDark ? "true" : "false");
                    var icon = btn.querySelector("i");
                    var label = btn.querySelector(".sj-theme-label");
                    if (icon) icon.className = isDark ? "bi bi-brightness-high-fill" : "bi bi-moon-stars-fill";
                    if (label) label.textContent = isDark ? "Terang" : "Gelap";
                });
            }
            syncThemeUI();
            themeButtons.forEach(function (btn) {
                btn.addEventListener("click", function () {
                    var isDark = document.documentElement.getAttribute("data-theme") === "dark";
                    if (isDark) {
                        document.documentElement.removeAttribute("data-theme");
                        localStorage.setItem("sj-theme", "light");
                    } else {
                        document.documentElement.setAttribute("data-theme", "dark");
                        localStorage.setItem("sj-theme", "dark");
                    }
                    syncThemeUI();
                });
            });

            var form = document.getElementById("loginForm");
            var userEl = document.getElementById("user");
            var passEl = document.getElementById("pass");
            var alertBox = document.getElementById("alertBox");
            var alertText = document.getElementById("alertText");
            var togglePassBtn = document.getElementById("togglePassBtn");

            if (togglePassBtn) {
                togglePassBtn.addEventListener("click", function () {
                    var showing = passEl.type === "text";
                    passEl.type = showing ? "password" : "text";
                    togglePassBtn.setAttribute("aria-pressed", showing ? "false" : "true");
                    togglePassBtn.setAttribute("aria-label", showing ? "Tampilkan password" : "Sembunyikan password");
                    var icon = togglePassBtn.querySelector("i");
                    if (icon) icon.className = showing ? "bi bi-eye" : "bi bi-eye-slash";
                });
            }

            function notif(msg, fokus) {
                alertBox.className = "sj-state-box is-error text-start p-3 mb-4 d-flex align-items-start gap-2";
                alertText.textContent = msg;
                if (fokus) fokus.focus();
            }

            window.addEventListener("pageshow", function (e) {
                var nav = performance.getEntriesByType("navigation")[0];
                if (e.persisted || (nav && nav.type === "back_forward")) {
                    userEl.value = "";
                    passEl.value = "";
                    alertBox.className = "d-none";
                }
            });

            form.addEventListener("submit", function (e) {
                var u = userEl.value.trim();
                var p = passEl.value;

                if (!u && !p.trim()) {
                    e.preventDefault();
                    notif("Username dan Password tidak boleh kosong.", userEl);
                    return;
                }
                if (!u) {
                    e.preventDefault();
                    notif("Username wajib diisi.", userEl);
                    return;
                }
                if (!p.trim()) {
                    e.preventDefault();
                    notif("Password wajib diisi.", passEl);
                }
            });
        });
    </script>
</body>

</html>
