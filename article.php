<?php
// Hanya boleh dijalankan lewat admin.php (sesi login + koneksi sudah tersedia)
if (!isset($_SESSION['username'], $conn)) {
    header("Location: admin.php");
    exit;
}
?>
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

<div id="aiAlertContainer" class="mb-3" aria-live="polite"></div>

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

<!-- Modal Input Manual Tag & Mood (Fallback AI) -->
<div class="modal fade sj-modal" id="modalManualAI" tabindex="-1" aria-labelledby="modalManualAILabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold mb-0" id="modalManualAILabel">Input Manual Tag &amp; Mood</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
            </div>
            <form id="formManualAI" novalidate>
                <div class="modal-body">
                    <div id="manualAlertContainer" class="mb-3" aria-live="polite"></div>
                    <input type="hidden" name="article_id" id="manualArticleId">
                    <p class="small mb-3" style="color: var(--sj-ink-muted);">Artikel: <strong id="manualArticleJudul" style="color: var(--sj-ink-primary);"></strong></p>
                    <div class="mb-3">
                        <label for="manualTags" class="sj-label">Tag (1&ndash;5 tag, dipisah koma)</label>
                        <input type="text" class="sj-input" id="manualTags" name="tags" placeholder="kuliah, pemrograman, database" required>
                        <div class="form-text">Contoh: kuliah, pemrograman, database</div>
                    </div>
                    <div class="mb-3">
                        <label for="manualMood" class="sj-label">Mood</label>
                        <select class="sj-input form-select" id="manualMood" name="mood" required>
                            <option value="">-- Pilih Mood --</option>
                            <option value="positif">positif</option>
                            <option value="netral">netral</option>
                            <option value="negatif">negatif</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="manualMoodWord" class="sj-label">Kata Suasana (mood_word, 1 kata)</label>
                        <input type="text" class="sj-input" id="manualMoodWord" name="mood_word" placeholder="semangat" pattern="\S+" maxlength="50" required>
                        <div class="form-text">Satu kata tanpa spasi, misalnya: semangat, tenang, lelah.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="sj-btn sj-btn-sage" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="sj-btn sj-btn-accent" id="manualSubmitBtn">
                        <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                        <span class="btn-label">Simpan Manual</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function showAiAlert(type, message) {
        var $alert = $('<div class="alert alert-dismissible fade show mb-0" role="alert"></div>')
            .addClass(type === 'success' ? 'alert-success' : 'alert-danger');
        $('<span></span>').text(message).appendTo($alert);
        $('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>').appendTo($alert);
        $('#aiAlertContainer').empty().append($alert);
    }

    function showManualAlert(message) {
        var $alert = $('<div class="alert alert-danger alert-dismissible fade show mb-0" role="alert"></div>');
        $('<span></span>').text(message).appendTo($alert);
        $('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>').appendTo($alert);
        $('#manualAlertContainer').empty().append($alert);
    }

    function setButtonLoading($btn, isLoading, loadingText, normalText) {
        $btn.prop('disabled', isLoading);
        $btn.find('.spinner-border').toggleClass('d-none', !isLoading);
        $btn.find('.btn-label').text(isLoading ? loadingText : normalText);
    }

    function getRowContext(articleId) {
        var $row = $('#result .sj-admin-row[data-article-id="' + articleId + '"]').first();
        return {
            judul: $row.attr('data-judul') || '',
            tags: $row.attr('data-tags') || '',
            mood: $row.attr('data-mood') || '',
            moodWord: $row.attr('data-mood-word') || ''
        };
    }

    function openManualModal(articleId, context) {
        var ctx = context || getRowContext(articleId);
        $('#manualArticleId').val(articleId);
        $('#manualArticleJudul').text(ctx.judul || ('Artikel #' + articleId));
        $('#manualTags').val(ctx.tags || '');
        $('#manualMood').val(ctx.mood || '');
        $('#manualMoodWord').val(ctx.moodWord || '');
        $('#manualAlertContainer').empty();

        var modalEl = document.getElementById('modalManualAI');
        if (modalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function loadData(keyword = '', onDone) {
        $("#result").html('<div class="sj-state-box"><p class="mb-0 fw-semibold">Memuat daftar artikel...</p></div>');
        $.ajax({
            url: "article_search.php",
            type: "POST",
            data: {
                keyword: keyword
            },
            success: function (data) {
                $("#result").html(data);
                if (typeof onDone === 'function') {
                    onDone();
                }
            },
            error: function (xhr) {
                var message = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                    || (xhr && xhr.status === 401
                        ? 'Sesi admin berakhir. Silakan login kembali.'
                        : 'Permintaan ke server tidak berhasil. Periksa koneksi Anda lalu coba lagi.');
                showAiAlert('danger', message);

                var $box = $('<div class="sj-state-box is-error" role="alert"></div>');
                $('<h3 class="h5 fw-bold mb-2">Gagal memuat daftar artikel</h3>').appendTo($box);
                $('<p class="mb-3"></p>').text(message).appendTo($box);
                $('<button type="button" class="sj-btn sj-btn-forest">Muat ulang</button>')
                    .on('click', function () { loadData($('#search').val()); })
                    .appendTo($box);
                $('#result').empty().append($box);
            }
        });
    }

    function handleAnalyzeError(xhr, status, articleId) {
        var payload = xhr && xhr.responseJSON;
        var message = (payload && payload.message) || '';
        if (!message) {
            if (status === 'timeout') {
                message = 'Analisis AI melewati batas waktu. Silakan coba lagi atau isi manual.';
            } else if (xhr && xhr.status === 401) {
                message = 'Sesi admin berakhir. Silakan login kembali.';
            } else {
                message = 'Analisis AI gagal. Silakan coba lagi atau isi tag dan mood secara manual.';
            }
        }
        showAiAlert('danger', message);

        var shouldOfferManual = !!(payload && payload.data && payload.data.fallback_manual)
            || (xhr && (xhr.status === 502 || xhr.status === 503));
        var previousContext = getRowContext(articleId);

        loadData($('#search').val(), function () {
            if (shouldOfferManual) {
                var freshContext = getRowContext(articleId);
                openManualModal(articleId, freshContext.judul ? freshContext : previousContext);
            }
        });
    }

    $(function () {
        loadData();

        var searchTimer = null;
        $('#search').on('input', function () {
            var keyword = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                loadData(keyword);
            }, 180);
        });

        $(document).on('click', '.btn-analyze-ai', function () {
            var $btn = $(this);
            if ($btn.prop('disabled')) {
                return;
            }
            var articleId = $btn.data('article-id');
            setButtonLoading($btn, true, 'Menganalisis...', 'Analisis AI');

            $.ajax({
                url: 'api/analyze_article.php',
                type: 'POST',
                dataType: 'json',
                timeout: 35000,
                data: {
                    action: 'analyze',
                    article_id: articleId
                },
                success: function (res) {
                    setButtonLoading($btn, false, 'Menganalisis...', 'Analisis AI');
                    if (res && res.ok === false) {
                        handleAnalyzeError({ status: 200, responseJSON: res }, 'error', articleId);
                        return;
                    }
                    showAiAlert('success', (res && res.message) || 'Analisis AI berhasil disimpan.');
                    loadData($('#search').val());
                },
                error: function (xhr, status) {
                    setButtonLoading($btn, false, 'Menganalisis...', 'Analisis AI');
                    handleAnalyzeError(xhr, status, articleId);
                }
            });
        });

        $(document).on('click', '.btn-manual-ai', function () {
            openManualModal($(this).data('article-id'));
        });

        $('#formManualAI').on('submit', function (e) {
            e.preventDefault();
            $('#manualAlertContainer').empty();

            var articleId = $('#manualArticleId').val();
            var tagsRaw = $('#manualTags').val() || '';
            var tags = tagsRaw.split(',')
                .map(function (tag) { return $.trim(tag); })
                .filter(function (tag) { return tag !== ''; });
            var mood = $('#manualMood').val();
            var moodWord = $.trim($('#manualMoodWord').val() || '');

            if (tags.length < 1 || tags.length > 5) {
                showManualAlert('Tag wajib diisi 1 sampai 5 tag, dipisahkan dengan koma.');
                return;
            }
            if (['positif', 'netral', 'negatif'].indexOf(mood) === -1) {
                showManualAlert('Pilih mood terlebih dahulu (positif, netral, atau negatif).');
                return;
            }
            if (moodWord === '' || /\s/.test(moodWord)) {
                showManualAlert('Kata suasana (mood_word) wajib tepat 1 kata tanpa spasi.');
                return;
            }

            var $submitBtn = $('#manualSubmitBtn');
            setButtonLoading($submitBtn, true, 'Menyimpan...', 'Simpan Manual');

            $.ajax({
                url: 'api/analyze_article.php',
                type: 'POST',
                dataType: 'json',
                timeout: 15000,
                data: {
                    action: 'manual',
                    article_id: articleId,
                    tags: tags.join(', '),
                    mood: mood,
                    mood_word: moodWord
                },
                success: function (res) {
                    setButtonLoading($submitBtn, false, 'Menyimpan...', 'Simpan Manual');
                    var modalEl = document.getElementById('modalManualAI');
                    if (modalEl && window.bootstrap) {
                        var modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) {
                            modal.hide();
                        }
                    }
                    showAiAlert('success', (res && res.message) || 'Tag dan mood manual berhasil disimpan.');
                    loadData($('#search').val());
                },
                error: function (xhr) {
                    setButtonLoading($submitBtn, false, 'Menyimpan...', 'Simpan Manual');
                    var payload = xhr && xhr.responseJSON;
                    var message = (payload && payload.message) || '';
                    if (!message) {
                        message = (xhr && xhr.status === 401)
                            ? 'Sesi admin berakhir. Silakan login kembali.'
                            : 'Gagal menyimpan tag dan mood manual. Silakan coba lagi.';
                    }
                    showManualAlert(message);
                }
            });
        });
    });
</script>

<?php
include_once "upload_foto.php";

// Tampilkan alert lalu kembali ke halaman artikel
function selesai_artikel($pesan)
{
    $pesan = json_encode($pesan, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    echo "<script>alert($pesan); document.location='admin.php?page=article';</script>";
    exit;
}

// Hapus file gambar lama ketika diganti (tidak dipakai saat soft delete)
function hapus_file_gambar($nama)
{
    $nama = basename((string) $nama);
    if ($nama == '') {
        return;
    }
    foreach (["assets/images/", "img/"] as $folder) {
        if (is_file($folder . $nama)) {
            unlink($folder . $nama);
            return;
        }
    }
}

if (isset($_POST['simpan'])) {
    $judul = is_string($_POST['judul'] ?? null) ? trim($_POST['judul']) : '';
    $isi = is_string($_POST['isi'] ?? null) ? trim($_POST['isi']) : '';
    $username = $_SESSION['username'];
    $id = isset($_POST['id']) ? (int) $_POST['id'] : null;
    $gambar = '';
    $gambar_lama = '';

    if ($judul == '' || $isi == '') {
        selesai_artikel('Judul dan isi tidak boleh kosong');
    }

    // Nama gambar lama dibaca dari database, bukan dari isian form
    if ($id !== null) {
        $stmt = $conn->prepare("SELECT gambar FROM article WHERE id = ? AND deleted_at IS NULL");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $lama = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$lama) {
            selesai_artikel('Artikel tidak ditemukan');
        }
        $gambar_lama = (string) $lama['gambar'];
        $gambar = $gambar_lama;
    }

    $ada_upload = ($_FILES['gambar']['name'] ?? '') != '';
    if ($ada_upload) {
        $cek_upload = upload_foto($_FILES['gambar']);
        if (!$cek_upload['status']) {
            selesai_artikel($cek_upload['message']);
        }
        $gambar = $cek_upload['message'];
    }

    try {
        if ($id !== null) {
            // tanggal & username (penulis asli) dipertahankan; jejak edit masuk updated_*
            $stmt = $conn->prepare("UPDATE article SET judul = ?, isi = ?, gambar = ?, updated_at = NOW(), updated_by = ? WHERE id = ? AND deleted_at IS NULL");
            $stmt->bind_param("ssssi", $judul, $isi, $gambar, $username, $id);
        } else {
            $tanggal = date("Y-m-d H:i:s");
            $stmt = $conn->prepare("INSERT INTO article (judul, isi, gambar, tanggal, username, ai_status, created_at, created_by) VALUES (?, ?, ?, ?, ?, 'belum', NOW(), ?)");
            $stmt->bind_param("ssssss", $judul, $isi, $gambar, $tanggal, $username, $username);
        }
        $stmt->execute();
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log('Simpan artikel gagal: ' . $e->getMessage());
        if ($ada_upload) {
            hapus_file_gambar($gambar);
        }
        selesai_artikel('Simpan data gagal');
    }

    if ($ada_upload && $gambar_lama != '') {
        hapus_file_gambar($gambar_lama);
    }
    selesai_artikel('Simpan data sukses');
}

if (isset($_POST['hapus'])) {
    $id = (int) ($_POST['id'] ?? 0);
    $username = $_SESSION['username'];

    // Soft delete: baris dan file gambar tetap disimpan
    $stmt = $conn->prepare("UPDATE article SET deleted_at = NOW(), deleted_by = ? WHERE id = ? AND deleted_at IS NULL");
    $stmt->bind_param("si", $username, $id);
    $stmt->execute();
    $terhapus = $stmt->affected_rows > 0;
    $stmt->close();

    selesai_artikel($terhapus ? 'Hapus data sukses' : 'Hapus data gagal');
}
?>
