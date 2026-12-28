<div class="container">
    <div class="row mb-2">
        <div class="col-md-6">
            <button type="button" class="btn btn-secondary mb-2" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-lg"></i> Tambah Article
            </button>
        </div>
        <div class="col-md-6">
            <div class="input-group">
                <input type="text" id="search" class="form-control" placeholder="Cari Artikel...">
                <span class="input-group-text">
                    <i class="bi bi-search"></i>
                </span>
            </div>
        </div>
    </div>
    <div id="aiAlertContainer" aria-live="polite"></div>
    <div class="row">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th class="w-25">Judul</th>
                        <th class="w-50">Isi</th>
                        <th class="w-25">Gambar</th>
                        <th class="w-25">Tag &amp; Mood / Status AI</th>
                        <th class="w-25">Aksi</th>
                    </tr>
                </thead>
                <tbody id="result">
                </tbody>
            </table>
        </div>

        <div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="modalTambahLabel">Tambah Article</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="post" action="" enctype="multipart/form-data">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="judul" class="form-label">Judul</label>
                                <input type="text" class="form-control" name="judul" placeholder="Tuliskan Judul Artikel" required>
                            </div>
                            <div class="mb-3">
                                <label for="isi" class="form-label">Isi</label>
                                <textarea class="form-control" placeholder="Tuliskan Isi Artikel" name="isi" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="gambar" class="form-label">Gambar</label>
                                <input type="file" class="form-control" name="gambar">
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

        <div class="modal fade" id="modalManualAI" tabindex="-1" aria-labelledby="modalManualAILabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h1 class="modal-title fs-5" id="modalManualAILabel">Input Manual Tag &amp; Mood</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="formManualAI" novalidate>
                        <div class="modal-body">
                            <div id="manualAlertContainer" aria-live="polite"></div>
                            <input type="hidden" name="article_id" id="manualArticleId">
                            <p class="small text-muted mb-3">Artikel: <strong id="manualArticleJudul"></strong></p>
                            <div class="mb-3">
                                <label for="manualTags" class="form-label">Tag (1&ndash;5 tag, dipisah koma)</label>
                                <input type="text" class="form-control" id="manualTags" name="tags" placeholder="kuliah, pemrograman, database" required>
                                <div class="form-text">Contoh: kuliah, pemrograman, database</div>
                            </div>
                            <div class="mb-3">
                                <label for="manualMood" class="form-label">Mood</label>
                                <select class="form-select" id="manualMood" name="mood" required>
                                    <option value="">-- Pilih Mood --</option>
                                    <option value="positif">positif</option>
                                    <option value="netral">netral</option>
                                    <option value="negatif">negatif</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="manualMoodWord" class="form-label">Kata Suasana (mood_word, 1 kata)</label>
                                <input type="text" class="form-control" id="manualMoodWord" name="mood_word" placeholder="semangat" pattern="\S+" maxlength="50" required>
                                <div class="form-text">Satu kata tanpa spasi, misalnya: semangat, tenang, lelah.</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary" id="manualSubmitBtn">
                                <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                                <span class="btn-label">Simpan Manual</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function showAiAlert(type, message) {
        var $alert = $('<div class="alert alert-dismissible fade show" role="alert"></div>')
            .addClass(type === 'success' ? 'alert-success' : 'alert-danger');
        $('<span></span>').text(message).appendTo($alert);
        $('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>').appendTo($alert);
        $('#aiAlertContainer').empty().append($alert);
    }

    function showManualAlert(message) {
        var $alert = $('<div class="alert alert-danger alert-dismissible fade show" role="alert"></div>');
        $('<span></span>').text(message).appendTo($alert);
        $('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>').appendTo($alert);
        $('#manualAlertContainer').empty().append($alert);
    }

    function setButtonLoading($btn, isLoading, loadingText, normalText) {
        $btn.prop('disabled', isLoading);
        $btn.find('.spinner-border').toggleClass('d-none', !isLoading);
        $btn.find('.btn-label').text(isLoading ? loadingText : normalText);
    }

    function getRowContext(articleId) {
        var $row = $('#result tr[data-article-id="' + articleId + '"]').first();
        return {
            judul: $row.data('judul') || '',
            tags: $row.data('tags') || '',
            mood: $row.data('mood') || '',
            moodWord: $row.data('mood-word') || ''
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
        $.ajax({
            url: "article_search.php",
            type: "POST",
            data: {
                keyword: keyword
            },
            success: function(data) {
                $("#result").html(data);
                if (typeof onDone === 'function') {
                    onDone();
                }
            },
            error: function(xhr) {
                var message = (xhr && xhr.responseJSON && xhr.responseJSON.message)
                    || (xhr && xhr.status === 401 ? 'Sesi admin berakhir. Silakan login kembali.' : 'Gagal memuat daftar artikel.');
                showAiAlert('danger', message);
                var $cell = $('<td colspan="6" class="text-danger"></td>').text('Gagal memuat daftar artikel.');
                $('#result').empty().append($('<tr></tr>').append($cell));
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

        loadData($('#search').val(), function() {
            if (shouldOfferManual) {
                var freshContext = getRowContext(articleId);
                openManualModal(articleId, freshContext.judul ? freshContext : previousContext);
            }
        });
    }

    $(function() {
        loadData();

        $('#search').on('keyup', function() {
            loadData($(this).val());
        });

        $(document).on('click', '.btn-analyze-ai', function() {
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
                success: function(res) {
                    setButtonLoading($btn, false, 'Menganalisis...', 'Analisis AI');
                    if (res && res.ok === false) {
                        handleAnalyzeError({ status: 200, responseJSON: res }, 'error', articleId);
                        return;
                    }
                    showAiAlert('success', (res && res.message) || 'Analisis AI berhasil disimpan.');
                    loadData($('#search').val());
                },
                error: function(xhr, status) {
                    setButtonLoading($btn, false, 'Menganalisis...', 'Analisis AI');
                    handleAnalyzeError(xhr, status, articleId);
                }
            });
        });

        $(document).on('click', '.btn-manual-ai', function() {
            openManualModal($(this).data('article-id'));
        });

        $('#formManualAI').on('submit', function(e) {
            e.preventDefault();
            $('#manualAlertContainer').empty();

            var articleId = $('#manualArticleId').val();
            var tagsRaw = $('#manualTags').val() || '';
            var tags = tagsRaw.split(',')
                .map(function(tag) { return $.trim(tag); })
                .filter(function(tag) { return tag !== ''; });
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
                success: function(res) {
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
                error: function(xhr) {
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
                alert('" . $cek_upload['message'] . "');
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
