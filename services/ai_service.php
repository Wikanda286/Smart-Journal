<?php
/**
 * Service integrasi Google Gemini API untuk Smart Journal.
 * Hanya menangani pemanggilan AI, validasi JSON, dan penanganan error (tanpa HTML/DB).
 */

/**
 * Menganalisis judul dan isi jurnal untuk menghasilkan tag topik dan mood.
 *
 * @param string $judul    Judul artikel jurnal.
 * @param string $isi      Isi artikel jurnal.
 * @param array  $aiConfig Konfigurasi AI (enabled, provider, api_key, model, timeout, connect_timeout).
 * @return array{
 *     ok: bool,
 *     status: string,
 *     message: string,
 *     data: array{tags: list<string>, mood: string, mood_word: string}|null,
 *     http_code: int|null,
 *     raw_response: string|null,
 *     model: string,
 *     provider: string
 * }
 */
function analyzeJournalWithAI(string $judul, string $isi, array $aiConfig): array
{
    $enabled        = (bool) ($aiConfig['enabled'] ?? false);
    $provider       = trim((string) ($aiConfig['provider'] ?? 'gemini')) ?: 'gemini';
    $apiKey         = trim((string) ($aiConfig['api_key'] ?? ''));
    $model          = trim((string) ($aiConfig['model'] ?? 'gemini-3.5-flash-lite')) ?: 'gemini-3.5-flash-lite';
    $timeout        = max(1, (int) ($aiConfig['timeout'] ?? 20));
    $connectTimeout = max(1, (int) ($aiConfig['connect_timeout'] ?? 10));

    $isPlaceholderKey = $apiKey === ''
        || preg_match('/^(ISI_|YOUR_|PLACEHOLDER|API_KEY|GANTI_)/i', $apiKey) === 1;

    if (!$enabled || $isPlaceholderKey) {
        return aiServiceBuildResult(
            false,
            'nonaktif',
            'Fitur AI sedang nonaktif atau API key belum dikonfigurasi.',
            null,
            null,
            null,
            $model,
            $provider
        );
    }

    $cleanJudul = trim($judul);
    $cleanIsi   = trim($isi);
    if ($cleanJudul === '' && $cleanIsi === '') {
        return aiServiceBuildResult(
            false,
            'gagal',
            'Judul dan isi jurnal tidak boleh kosong.',
            null,
            null,
            null,
            $model,
            $provider
        );
    }

    if (!function_exists('curl_init')) {
        return aiServiceBuildResult(
            false,
            'gagal',
            'Ekstensi cURL tidak tersedia di server.',
            null,
            null,
            null,
            $model,
            $provider
        );
    }

    // Batasi panjang teks untuk menghemat kuota token.
    $cleanJudul = aiServiceCut($cleanJudul, 300);
    $cleanIsi   = aiServiceCut($cleanIsi, 4000);

    $prompt = "Analisis tulisan jurnal berikut dalam bahasa Indonesia dan kembalikan JSON sesuai skema.\n"
        . "Aturan:\n"
        . "- tags: 3 sampai 5 tag topik utama berbahasa Indonesia, huruf kecil, singkat, maks 50 karakter per tag.\n"
        . "- mood: wajib tepat salah satu dari: positif, netral, negatif.\n"
        . "- mood_word: tepat satu kata suasana berbahasa Indonesia tanpa spasi (contoh: bahagia, tenang, lelah, cemas, semangat).\n\n"
        . "Judul: {$cleanJudul}\n"
        . "Isi:\n{$cleanIsi}";

    $payload = json_encode([
        'contents' => [
            [
                'role'  => 'user',
                'parts' => [
                    ['text' => $prompt],
                ],
            ],
        ],
        'generationConfig' => [
            'temperature'      => 0.2,
            'responseMimeType' => 'application/json',
            'responseSchema'   => [
                'type'       => 'OBJECT',
                'properties' => [
                    'tags' => [
                        'type'  => 'ARRAY',
                        'items' => ['type' => 'STRING'],
                    ],
                    'mood' => [
                        'type' => 'STRING',
                        'enum' => ['positif', 'netral', 'negatif'],
                    ],
                    'mood_word' => [
                        'type' => 'STRING',
                    ],
                ],
                'required' => ['tags', 'mood', 'mood_word'],
            ],
        ],
    ], JSON_UNESCAPED_UNICODE);

    if ($payload === false) {
        return aiServiceBuildResult(
            false,
            'gagal',
            'Gagal menyiapkan payload permintaan AI.',
            null,
            null,
            null,
            $model,
            $provider
        );
    }

    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';

    $ch = curl_init($endpoint);
    if ($ch === false) {
        return aiServiceBuildResult(
            false,
            'gagal',
            'Gagal menginisialisasi koneksi ke layanan AI.',
            null,
            null,
            null,
            $model,
            $provider
        );
    }

    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
        CURLOPT_TIMEOUT        => $timeout,
    ]);

    $rawBody   = curl_exec($ch);
    $curlErrNo = curl_errno($ch);
    $curlError = curl_error($ch);
    $httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    if ($rawBody === false || $curlErrNo !== 0) {
        $isTimeout = $curlErrNo === CURLE_OPERATION_TIMEDOUT;
        $message   = $isTimeout
            ? 'Permintaan ke layanan AI melewati batas waktu (timeout). Silakan coba lagi atau isi manual.'
            : 'Gagal terhubung ke layanan AI. Periksa koneksi jaringan server.';

        return aiServiceBuildResult(
            false,
            'gagal',
            $message,
            null,
            $httpCode > 0 ? $httpCode : null,
            'cURL error (' . $curlErrNo . '): ' . $curlError,
            $model,
            $provider,
            $apiKey
        );
    }

    if ($httpCode !== 200) {
        $message = match ($httpCode) {
            503     => 'Layanan AI sedang sibuk (HTTP 503). Silakan coba lagi beberapa saat atau isi manual.',
            429     => 'Batas kuota permintaan AI tercapai (HTTP 429). Silakan coba lagi nanti atau isi manual.',
            400     => 'Permintaan ke layanan AI tidak valid (HTTP 400). Periksa API key atau format permintaan.',
            401, 403 => 'Autentikasi layanan AI ditolak (HTTP ' . $httpCode . '). Periksa konfigurasi API key.',
            404     => 'Model AI tidak ditemukan (HTTP 404). Periksa konfigurasi model.',
            default => 'Layanan AI mengembalikan error HTTP ' . $httpCode . '.',
        };

        return aiServiceBuildResult(
            false,
            'gagal',
            $message,
            null,
            $httpCode,
            $rawBody,
            $model,
            $provider,
            $apiKey
        );
    }

    $parsed = parseGeminiJournalResponse($rawBody);
    if ($parsed['data'] === null) {
        return aiServiceBuildResult(
            false,
            'gagal',
            $parsed['error'] ?? 'Respons AI tidak valid.',
            null,
            $httpCode,
            $rawBody,
            $model,
            $provider,
            $apiKey
        );
    }

    return aiServiceBuildResult(
        true,
        'sukses',
        'Analisis AI berhasil.',
        $parsed['data'],
        $httpCode,
        $rawBody,
        $model,
        $provider,
        $apiKey
    );
}

/**
 * Mem-parse dan memvalidasi ketat respons JSON mentah dari Gemini API.
 *
 * @return array{data: array{tags: list<string>, mood: string, mood_word: string}|null, error: string|null}
 */
function parseGeminiJournalResponse(string $rawBody): array
{
    $envelope = json_decode($rawBody, true);
    if (!is_array($envelope) || json_last_error() !== JSON_ERROR_NONE) {
        return ['data' => null, 'error' => 'Respons dari layanan AI bukan JSON yang valid.'];
    }

    $parts  = $envelope['candidates'][0]['content']['parts'] ?? null;
    $aiText = null;
    if (is_array($parts)) {
        foreach ($parts as $part) {
            if (is_array($part) && empty($part['thought']) && isset($part['text']) && is_string($part['text'])) {
                $aiText = $part['text'];
                break;
            }
        }
    }

    if ($aiText === null || trim($aiText) === '') {
        return ['data' => null, 'error' => 'Respons AI tidak berisi hasil analisis.'];
    }

    // Bersihkan code fence markdown bila model membungkus JSON dengan ```json ... ```.
    $jsonText = trim($aiText);
    if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $jsonText, $matches) === 1) {
        $jsonText = trim($matches[1]);
    }

    $decoded = json_decode($jsonText, true);
    if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) {
        return ['data' => null, 'error' => 'Format JSON hasil analisis AI rusak atau tidak terbaca.'];
    }

    if (!isset($decoded['tags']) || !is_array($decoded['tags'])) {
        return ['data' => null, 'error' => 'Respons AI tidak menyertakan daftar tag yang valid.'];
    }

    $tags = [];
    foreach ($decoded['tags'] as $rawTag) {
        if (!is_string($rawTag)) {
            continue;
        }
        $tag = preg_replace('/\s+/u', ' ', trim(ltrim(trim($rawTag), '#')));
        $tag = aiServiceLower(trim((string) $tag));
        $tag = trim(aiServiceCut($tag, 50));
        if ($tag !== '' && !in_array($tag, $tags, true)) {
            $tags[] = $tag;
            if (count($tags) === 5) {
                break;
            }
        }
    }

    if ($tags === []) {
        return ['data' => null, 'error' => 'Respons AI tidak menghasilkan tag yang valid.'];
    }

    $mood = isset($decoded['mood']) && is_string($decoded['mood'])
        ? aiServiceLower(trim($decoded['mood']))
        : '';
    if (!in_array($mood, ['positif', 'netral', 'negatif'], true)) {
        return ['data' => null, 'error' => 'Nilai mood dari AI tidak sesuai ketentuan.'];
    }

    $moodWord = isset($decoded['mood_word']) && is_string($decoded['mood_word'])
        ? trim((string) preg_replace('/\s+/u', ' ', trim($decoded['mood_word'])))
        : '';
    $moodWord = trim(aiServiceCut($moodWord, 50));
    if ($moodWord === '') {
        return ['data' => null, 'error' => 'Nilai mood_word dari AI kosong atau tidak valid.'];
    }

    return [
        'data' => [
            'tags'      => $tags,
            'mood'      => $mood,
            'mood_word' => $moodWord,
        ],
        'error' => null,
    ];
}

/**
 * Menyusun struktur return yang seragam, menyensor API key, dan memotong raw_response.
 */
function aiServiceBuildResult(
    bool $ok,
    string $status,
    string $message,
    ?array $data,
    ?int $httpCode,
    ?string $rawResponse,
    string $model,
    string $provider,
    string $secret = ''
): array {
    if ($secret !== '') {
        $message = str_replace($secret, '[REDACTED]', $message);
        if ($rawResponse !== null) {
            $rawResponse = str_replace($secret, '[REDACTED]', $rawResponse);
        }
    }

    if ($rawResponse !== null) {
        $rawResponse = aiServiceCut($rawResponse, 4000);
    }

    return [
        'ok'           => $ok,
        'status'       => $status,
        'message'      => $message,
        'data'         => $data,
        'http_code'    => $httpCode,
        'raw_response' => $rawResponse,
        'model'        => $model,
        'provider'     => $provider,
    ];
}

function aiServiceCut(string $text, int $maxLength): string
{
    return function_exists('mb_substr')
        ? mb_substr($text, 0, $maxLength, 'UTF-8')
        : substr($text, 0, $maxLength);
}

function aiServiceLower(string $text): string
{
    return function_exists('mb_strtolower')
        ? mb_strtolower($text, 'UTF-8')
        : strtolower($text);
}
