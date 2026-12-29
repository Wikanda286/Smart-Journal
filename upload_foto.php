<?php
function upload_foto($File)
{
    $gagal = fn($pesan) => ['status' => false, 'message' => $pesan];

    $error = $File['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return $gagal("Sorry, your file is too large, max 500KB.");
    }
    if ($error !== UPLOAD_ERR_OK) {
        return $gagal("Sorry, there was an error uploading your file.");
    }
    if ($File['size'] > 500000) {
        return $gagal("Sorry, your file is too large, max 500KB.");
    }

    $FileExt = strtolower(pathinfo($File['name'], PATHINFO_EXTENSION));
    if (!in_array($FileExt, ['jpg', 'jpeg', 'png', 'gif'], true)) {
        return $gagal("Sorry, only JPG, JPEG, PNG & GIF files are allowed.");
    }

    // Periksa isi file, bukan hanya namanya (menolak script yang diganti ekstensinya)
    $info = @getimagesize($File['tmp_name']);
    $jenis = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if ($info === false || !isset($jenis[$info[2]])) {
        return $gagal("Sorry, the file is not a valid image.");
    }

    // Ekstensi mengikuti isi file; nama acak supaya tidak bentrok
    $NewName = date("YmdHis") . '_' . bin2hex(random_bytes(4)) . '.' . $jenis[$info[2]];

    if (!move_uploaded_file($File['tmp_name'], __DIR__ . '/assets/images/' . $NewName)) {
        return $gagal("Sorry, there was an error uploading your file.");
    }

    return ['status' => true, 'message' => $NewName];
}
