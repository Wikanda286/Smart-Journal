<?php
/**
 * Template konfigurasi Smart Journal.
 *
 * Cara pakai:
 * 1. Salin file ini menjadi `config/config.local.php`
 * 2. Isi credential database & API key Gemini kamu di `config/config.local.php`
 * 3. JANGAN pernah commit `config/config.local.php` ke Git!
 */

return [
    'db' => [
        'host'    => 'localhost',        // InfinityFree: sqlXXX.infinityfree.com
        'port'    => 3306,
        'user'    => 'root',             // InfinityFree: if0_xxxxxxxx
        'pass'    => '',                 // InfinityFree: password akun hosting
        'name'    => 'webdailyjurnal',   // InfinityFree: if0_xxxxxxxx_smartjournal
        'charset' => 'utf8mb4',
    ],

    'ai' => [
        // Set false untuk menguji mode "API AI dimatikan" (aplikasi utama wajib tetap jalan!)
        'enabled'         => true,
        'provider'        => 'gemini',
        'api_key'         => 'ISI_API_KEY_GEMINI_DI_SINI',
        'model'           => 'gemini-3.5-flash-lite', // alternatif: gemini-3.8-flash
        'timeout'         => 20,         // batas waktu request cURL (detik)
        'connect_timeout' => 10,         // batas waktu koneksi (detik)
    ],
];
