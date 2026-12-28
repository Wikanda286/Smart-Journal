<div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
    <div>
        <button type="button" class="sj-btn sj-btn-accent" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Tulis jurnal</span>
        </button>
    </div>

    <div style="width: 100%; max-width: 360px;">
        <label for="search" class="sj-label">Cari artikel</label>
        <input type="search" id="search" class="sj-input" placeholder="Ketik judul, isi, tanggal, atau penulis...">
    </div>
</div>

<div id="result" class="d-flex flex-column gap-3" aria-live="polite">
    <div class="sj-state-box">
        <p class="mb-0 fw-semibold">Memuat daftar artikel...</p>
    </div>
</div>

<!-- Modal Tambah Artikel -->
<div class="modal fade sj-modal" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold mb-0" id="modalTambahLabel">Tulis Jurnal Baru</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
            </div>
            <form method="post" action="" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tambahJudul" class="sj-label">Judul</label>
                        <input type="text" id="tambahJudul" class="sj-input" name="judul" placeholder="Tuliskan judul artikel" required>
                    </div>
                    <div class="mb-3">
                        <label for="tambahIsi" class="sj-label">Isi Jurnal</label>
                        <textarea id="tambahIsi" class="sj-textarea" placeholder="Ceritakan kegiatan atau catatan hari ini" name="isi" required></textarea>
                    </div>
                    <div class="mb-2">
                        <label for="tambahGambar" class="sj-label">Gambar (opsional)</label>
                        <input type="file" id="tambahGambar" class="sj-input" name="gambar" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="sj-btn sj-btn-sage" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan" value="simpan" class="sj-btn sj-btn-accent">Simpan jurnal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function loadData(keyword = '') {
        $("#result").html('<div class="sj-state-box"><p class="mb-0 fw-semibold">Memuat daftar artikel...</p></div>');
        $.ajax({
            url: "article_search.php",
            type: "POST",
            data: {
                keyword: keyword
            },
            success: function (data) {
                $("#result").html(data);
            },
            error: function () {
                $("#result").html(
                    '<div class="sj-state-box is-error" role="alert">' +
                    '<h3 class="h5 fw-bold mb-2">Gagal memuat daftar artikel</h3>' +
                    '<p class="mb-3">Permintaan ke server tidak berhasil. Periksa koneksi lokal Anda lalu coba lagi.</p>' +
                    '<button type="button" class="sj-btn sj-btn-forest" onclick="loadData($(\'#search\').val())">Muat ulang</button>' +
                    '</div>'
                );
            }
        });
    }

    loadData();

    let searchTimer = null;
    $("#search").on("input", function () {
        const keyword = $(this).val();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            loadData(keyword);
        }, 180);
    });
</script>

<?php
include "upload_foto.php";

if (isset($_POST['simpan'])) {
    $judul = $_POST['judul'];
    $isi = $_POST['isi'];
    $tanggal = date("Y-m-d H:i:s");
    $username = $_SESSION['username'];
    $gambar = '';
    $nama_gambar = $_FILES['gambar']['name'];

    if ($nama_gambar != '') {
        $cek_upload = upload_foto($_FILES["gambar"]);

        if ($cek_upload['status']) {
            $gambar = $cek_upload['message'];
        } else {
            echo "<script>
                alert(" . json_encode($cek_upload['message']) . ");
                document.location='admin.php?page=article';
            </script>";
            die;
        }
    }

    if (isset($_POST['id'])) {
        $id = $_POST['id'];

        if ($nama_gambar == '') {
            $gambar = $_POST['gambar_lama'];
        } else {
            if ($_POST['gambar_lama'] != '') {
                if (file_exists("assets/images/" . $_POST['gambar_lama'])) {
                    unlink("assets/images/" . $_POST['gambar_lama']);
                } elseif (file_exists("img/" . $_POST['gambar_lama'])) {
                    unlink("img/" . $_POST['gambar_lama']);
                }
            }
        }

        $stmt = $conn->prepare("UPDATE article SET judul = ?, isi = ?, gambar = ?, tanggal = ?, username = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $judul, $isi, $gambar, $tanggal, $username, $id);
        $simpan = $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO article (judul, isi, gambar, tanggal, username) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $judul, $isi, $gambar, $tanggal, $username);
        $simpan = $stmt->execute();
    }

    if ($simpan) {
        echo "<script>
            alert('Simpan data sukses');
            document.location='admin.php?page=article';
        </script>";
    } else {
        echo "<script>
            alert('Simpan data gagal');
            document.location='admin.php?page=article';
        </script>";
    }

    $stmt->close();
    $conn->close();
}

if (isset($_POST['hapus'])) {
    $id = $_POST['id'];
    $gambar = $_POST['gambar'];

    if ($gambar != '') {
        if (file_exists("assets/images/" . $gambar)) {
            unlink("assets/images/" . $gambar);
        } elseif (file_exists("img/" . $gambar)) {
            unlink("img/" . $gambar);
        }
    }

    $stmt = $conn->prepare("DELETE FROM article WHERE id = ?");
    $stmt->bind_param("i", $id);
    $hapus = $stmt->execute();

    if ($hapus) {
        echo "<script>
            alert('Hapus data sukses');
            document.location='admin.php?page=article';
        </script>";
    } else {
        echo "<script>
            alert('Hapus data gagal');
            document.location='admin.php?page=article';
        </script>";
    }

    $stmt->close();
    $conn->close();
}
?>
