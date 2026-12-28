<?php
// Konfigurasi database dibaca dari config/config.local.php (tidak ikut Git).
date_default_timezone_set('Asia/Jakarta');

try {
    $configPath = __DIR__ . '/config/config.local.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('config/config.local.php belum dibuat');
    }

    $config = require $configPath;
    $db = $config['db'];

    $conn = new mysqli($db['host'], $db['user'], $db['pass'], $db['name'], (int) ($db['port'] ?? 3306));
    $conn->set_charset($db['charset'] ?? 'utf8mb4');
    // Samakan zona waktu NOW() di MySQL dengan date() di PHP
    $conn->query("SET time_zone = '+07:00'");
} catch (Throwable $e) {
    error_log('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Silakan periksa config/config.local.php.');
}
