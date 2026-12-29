<?php
/**
 * Endpoint AJAX JSON untuk analisis AI artikel jurnal & jalur fallback manual.
 * Mendukung POST action=analyze dan action=manual (khusus sesi admin login).
 */

declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function aiApiRespond(int $httpCode, array $payload): never
{
    http_response_code($httpCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function aiApiCut(string $text, int $maxLength): string
{
    return function_exists('mb_substr')
        ? mb_substr($text, 0, $maxLength, 'UTF-8')
        : substr($text, 0, $maxLength);
}

function aiApiLower(string $text): string
{
    return function_exists('mb_strtolower')
        ? mb_strtolower($text, 'UTF-8')
        : strtolower($text);
}

/**
 * Membuat slug bersih (huruf kecil, alfanumerik, dan tanda '-').
 */
function aiApiSlug(string $tag): string
{
    $slug = aiApiLower(trim($tag));
    $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'tag-' . dechex(crc32($tag));
    }
    return substr($slug, 0, 60);
}

/**
 * Validasi & normalisasi daftar tag (1-5 tag, lowercase, trim, unik, maks 50 karakter).
 *
 * @param mixed $rawTags String dipisah koma atau array string.
 * @return list<string>
 */
function aiApiNormalizeTags(mixed $rawTags): array
{
    if (is_string($rawTags)) {
        $items = explode(',', $rawTags);
    } elseif (is_array($rawTags)) {
        $items = $rawTags;
    } else {
        return [];
    }

    $tags = [];
    foreach ($items as $item) {
        if (!is_string($item)) {
            continue;
        }
        $clean = (string) preg_replace('/\s+/u', ' ', trim(ltrim(trim($item), '#')));
        $clean = trim(aiApiCut(aiApiLower($clean), 50));
        if ($clean !== '' && !in_array($clean, $tags, true)) {
            $tags[] = $clean;
        }
    }

    return $tags;
}

/**
 * Menyimpan tag & hasil mood ke article, tags, dan article_tags dalam satu transaksi.
 *
 * @param list<string> $tags
 */
function aiApiSaveAnalysis(
    mysqli $conn,
    int $articleId,
    array $tags,
    string $mood,
    string $moodWord,
    string $aiStatus,
    string $aiSource,
    string $analyzedAt,
    string $username
): void {
    $conn->begin_transaction();
    try {
        $delStmt = $conn->prepare('DELETE FROM article_tags WHERE article_id = ?');
        $delStmt->bind_param('i', $articleId);
        $delStmt->execute();
        $delStmt->close();

        $findTagStmt = $conn->prepare('SELECT id FROM tags WHERE slug = ? OR name = ? LIMIT 1');
        $insTagStmt  = $conn->prepare('INSERT INTO tags (name, slug, created_at) VALUES (?, ?, NOW())');
        $insRelStmt  = $conn->prepare('INSERT INTO article_tags (article_id, tag_id, source, created_at) VALUES (?, ?, ?, NOW())');

        foreach ($tags as $tagName) {
            $slug = aiApiSlug($tagName);
            $tagId = null;

            $findTagStmt->bind_param('ss', $slug, $tagName);
            $findTagStmt->execute();
            $found = $findTagStmt->get_result()->fetch_assoc();
            if (is_array($found) && isset($found['id'])) {
                $tagId = (int) $found['id'];
            } else {
                $insTagStmt->bind_param('ss', $tagName, $slug);
                $insTagStmt->execute();
                $tagId = (int) $insTagStmt->insert_id;
            }

            $insRelStmt->bind_param('iis', $articleId, $tagId, $aiSource);
            $insRelStmt->execute();
        }

        $findTagStmt->close();
        $insTagStmt->close();
        $insRelStmt->close();

        $updStmt = $conn->prepare(
            'UPDATE article
             SET mood = ?, mood_word = ?, ai_status = ?, ai_source = ?, ai_analyzed_at = ?, ai_error = NULL,
                 updated_at = NOW(), updated_by = ?
             WHERE id = ? AND deleted_at IS NULL'
        );
        $updStmt->bind_param('ssssssi', $mood, $moodWord, $aiStatus, $aiSource, $analyzedAt, $username, $articleId);
        $updStmt->execute();
        $updStmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Mencatat riwayat pemanggilan AI ke tabel ai_logs (append-only, aman jika kolom bervariasi).
 */
function aiApiInsertLog(mysqli $conn, array $logData): void
{
    try {
        $colRes = $conn->query('SHOW COLUMNS FROM `ai_logs`');
        if (!($colRes instanceof mysqli_result)) {
            return;
        }

        $existingCols = [];
        while ($colRow = $colRes->fetch_assoc()) {
            $existingCols[$colRow['Field']] = true;
        }

        $candidates = [
            'article_id'    => ['type' => 'i', 'val' => $logData['article_id']],
            'provider'      => ['type' => 's', 'val' => $logData['provider']],
            'model'         => ['type' => 's', 'val' => $logData['model']],
            'status'        => ['type' => 's', 'val' => $logData['status']],
            'http_code'     => ['type' => 'i', 'val' => $logData['http_code']],
            'error_message' => ['type' => 's', 'val' => $logData['error_message']],
            'message'       => ['type' => 's', 'val' => $logData['error_message']],
            'raw_response'  => ['type' => 's', 'val' => $logData['raw_response']],
            'created_by'    => ['type' => 's', 'val' => $logData['created_by']],
        ];

        $cols = [];
        $placeholders = [];
        $types = '';
        $values = [];

        foreach ($candidates as $col => $meta) {
            if (!isset($existingCols[$col])) {
                continue;
            }
            if ($col === 'message' && isset($existingCols['error_message'])) {
                continue;
            }
            $cols[] = "`{$col}`";
            $placeholders[] = '?';
            $types .= $meta['type'];
            $values[] = $meta['val'];
        }

        if (isset($existingCols['created_at'])) {
            $cols[] = '`created_at`';
            $placeholders[] = 'NOW()';
        }

        if ($cols === []) {
            return;
        }

        $sql = 'INSERT INTO `ai_logs` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$values);
        }
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        error_log('Gagal mencatat ai_logs: ' . $e->getMessage());
    }
}

// 1. Validasi sesi login admin -> HTTP 401 JSON (bukan redirect HTML).
if (empty($_SESSION['username'])) {
    aiApiRespond(401, [
        'ok'      => false,
        'status'  => 'gagal',
        'message' => 'Akses ditolak. Silakan login sebagai admin terlebih dahulu.',
        'data'    => null,
    ]);
}

// 2. Validasi HTTP method POST -> HTTP 405 JSON.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    aiApiRespond(405, [
        'ok'      => false,
        'status'  => 'gagal',
        'message' => 'Metode tidak diizinkan. Gunakan POST.',
        'data'    => null,
    ]);
}

// 3. Parse payload (form-urlencoded dari jQuery AJAX maupun JSON body).
$input = $_POST;
if ($input === []) {
    $rawBody = file_get_contents('php://input');
    $decoded = is_string($rawBody) ? json_decode($rawBody, true) : null;
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

$action = aiApiLower(trim((string) ($input['action'] ?? 'analyze')));
if (!in_array($action, ['analyze', 'manual'], true)) {
    aiApiRespond(422, [
        'ok'      => false,
        'status'  => 'gagal',
        'message' => 'Parameter action tidak valid. Gunakan analyze atau manual.',
        'data'    => null,
    ]);
}

$articleId = filter_var($input['article_id'] ?? null, FILTER_VALIDATE_INT);
if ($articleId === false || $articleId <= 0) {
    aiApiRespond(422, [
        'ok'      => false,
        'status'  => 'gagal',
        'message' => 'ID artikel tidak valid.',
        'data'    => null,
    ]);
}

$username = (string) $_SESSION['username'];

try {
    require_once __DIR__ . '/../koneksi.php';
    require_once __DIR__ . '/../services/ai_service.php';

    // Ambil artikel aktif (soft delete aware).
    $artStmt = $conn->prepare('SELECT id, judul, isi FROM article WHERE id = ? AND deleted_at IS NULL LIMIT 1');
    $artStmt->bind_param('i', $articleId);
    $artStmt->execute();
    $article = $artStmt->get_result()->fetch_assoc();
    $artStmt->close();

    if (!is_array($article)) {
        aiApiRespond(404, [
            'ok'      => false,
            'status'  => 'gagal',
            'message' => 'Artikel tidak ditemukan atau sudah dihapus.',
            'data'    => null,
        ]);
    }

    // 4A. Jalur fallback manual.
    if ($action === 'manual') {
        $tags = aiApiNormalizeTags($input['tags'] ?? '');
        if (count($tags) < 1 || count($tags) > 5) {
            aiApiRespond(422, [
                'ok'      => false,
                'status'  => 'gagal',
                'message' => 'Tag wajib diisi 1 sampai 5 tag (dipisah koma).',
                'data'    => null,
            ]);
        }

        $mood = aiApiLower(trim((string) ($input['mood'] ?? '')));
        if (!in_array($mood, ['positif', 'netral', 'negatif'], true)) {
            aiApiRespond(422, [
                'ok'      => false,
                'status'  => 'gagal',
                'message' => 'Mood wajib dipilih: positif, netral, atau negatif.',
                'data'    => null,
            ]);
        }

        $moodWord = trim((string) ($input['mood_word'] ?? ''));
        if ($moodWord === '' || preg_match('/\s/u', $moodWord) === 1 || strlen($moodWord) > 50) {
            aiApiRespond(422, [
                'ok'      => false,
                'status'  => 'gagal',
                'message' => 'Kata suasana (mood_word) wajib tepat 1 kata tanpa spasi (maks 50 karakter).',
                'data'    => null,
            ]);
        }

        $analyzedAt = date('Y-m-d H:i:s');
        aiApiSaveAnalysis($conn, $articleId, $tags, $mood, $moodWord, 'manual', 'manual', $analyzedAt, $username);

        aiApiRespond(200, [
            'ok'      => true,
            'status'  => 'manual',
            'message' => 'Tag dan mood manual berhasil disimpan.',
            'data'    => [
                'article_id'     => $articleId,
                'tags'           => $tags,
                'mood'           => $mood,
                'mood_word'      => $moodWord,
                'ai_status'      => 'manual',
                'ai_source'      => 'manual',
                'ai_analyzed_at' => $analyzedAt,
            ],
        ]);
    }

    // 4B. Jalur analisis AI via services/ai_service.php.
    $aiConfig = (isset($config) && is_array($config['ai'] ?? null)) ? $config['ai'] : [];
    $aiResult = analyzeJournalWithAI((string) $article['judul'], (string) $article['isi'], $aiConfig);

    if ($aiResult['ok'] === true && is_array($aiResult['data'])) {
        $tags       = $aiResult['data']['tags'];
        $mood       = $aiResult['data']['mood'];
        $moodWord   = $aiResult['data']['mood_word'];
        $analyzedAt = date('Y-m-d H:i:s');

        aiApiSaveAnalysis($conn, $articleId, $tags, $mood, $moodWord, 'sukses', 'ai', $analyzedAt, $username);

        aiApiInsertLog($conn, [
            'article_id'    => $articleId,
            'provider'      => $aiResult['provider'],
            'model'         => $aiResult['model'],
            'status'        => 'sukses',
            'http_code'     => $aiResult['http_code'],
            'error_message' => null,
            'raw_response'  => $aiResult['raw_response'],
            'created_by'    => $username,
        ]);

        aiApiRespond(200, [
            'ok'      => true,
            'status'  => 'sukses',
            'message' => 'Analisis AI berhasil disimpan.',
            'data'    => [
                'article_id'     => $articleId,
                'tags'           => $tags,
                'mood'           => $mood,
                'mood_word'      => $moodWord,
                'ai_status'      => 'sukses',
                'ai_source'      => 'ai',
                'ai_analyzed_at' => $analyzedAt,
            ],
        ]);
    }

    // Gagal atau nonaktif: catat error ringkas tanpa merusak isi artikel + kirim fallback_manual.
    $aiStatusRes = (string) ($aiResult['status'] ?? 'gagal');
    $aiHttpCode  = $aiResult['http_code'] ?? null;
    $userMessage = (string) ($aiResult['message'] ?? 'Layanan AI gagal memproses permintaan. Silakan isi manual.');
    $aiError     = aiApiCut($userMessage, 255);

    if ($aiStatusRes === 'nonaktif') {
        $errStmt = $conn->prepare(
            'UPDATE article SET ai_error = ?, updated_at = NOW(), updated_by = ? WHERE id = ? AND deleted_at IS NULL'
        );
        $errStmt->bind_param('ssi', $aiError, $username, $articleId);
    } else {
        $errStmt = $conn->prepare(
            "UPDATE article SET ai_status = 'gagal', ai_error = ?, updated_at = NOW(), updated_by = ? WHERE id = ? AND deleted_at IS NULL"
        );
        $errStmt->bind_param('ssi', $aiError, $username, $articleId);
    }
    $errStmt->execute();
    $errStmt->close();

    aiApiInsertLog($conn, [
        'article_id'    => $articleId,
        'provider'      => (string) ($aiResult['provider'] ?? 'gemini'),
        'model'         => (string) ($aiResult['model'] ?? 'gemini-3.5-flash-lite'),
        'status'        => 'gagal',
        'http_code'     => $aiHttpCode,
        'error_message' => $aiError,
        'raw_response'  => $aiResult['raw_response'] ?? null,
        'created_by'    => $username,
    ]);

    $responseCode = ($aiStatusRes === 'nonaktif' || $aiHttpCode === null || in_array($aiHttpCode, [429, 503], true))
        ? 503
        : 502;

    aiApiRespond($responseCode, [
        'ok'      => false,
        'status'  => 'gagal',
        'message' => $userMessage,
        'data'    => [
            'article_id'      => $articleId,
            'fallback_manual' => true,
        ],
    ]);
} catch (Throwable $e) {
    error_log('Error api/analyze_article.php: ' . $e->getMessage());
    aiApiRespond(500, [
        'ok'      => false,
        'status'  => 'gagal',
        'message' => 'Terjadi gangguan pada server saat memproses permintaan. Silakan coba lagi atau isi manual.',
        'data'    => [
            'article_id'      => $articleId,
            'fallback_manual' => true,
        ],
    ]);
}
