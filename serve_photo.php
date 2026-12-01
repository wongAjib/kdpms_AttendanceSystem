<?php
/**
 * serve_photo.php — Sajikan foto absensi dengan aman.
 * Hanya user yang sudah login yang bisa mengakses foto.
 * Admin/HR bisa lihat foto semua karyawan.
 * Karyawan hanya bisa lihat foto milik sendiri.
 */

require_once __DIR__ . '/helpers/auth_helper.php';

requireLogin();

$user    = currentUser();
$f       = $_GET['f'] ?? '';

// Validasi: hanya nama file (tidak ada path traversal)
$basename = basename($f);
if (empty($basename) || $basename !== $f) {
    http_response_code(400);
    exit('Request tidak valid.');
}

// Hanya izinkan ekstensi gambar
$ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) {
    http_response_code(403);
    exit('Tipe file tidak diizinkan.');
}

$uploadDir = __DIR__ . '/uploads/attendance_photos/';
$filePath  = $uploadDir . $basename;

// Pastikan file ada
if (!is_file($filePath)) {
    http_response_code(404);
    exit('Foto tidak ditemukan.');
}

// Karyawan biasa: hanya boleh lihat foto milik sendiri
// Konvensi nama file: {user_id}_{tanggal}_{checkin|checkout}_{uniqid}.jpg
if ($user['role'] === 'karyawan') {
    $parts = explode('_', $basename);
    $fileUserId = $parts[0] ?? 0;
    if ((int)$fileUserId !== (int)$user['id']) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

// Sajikan file
$mimeMap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$mime    = $mimeMap[$ext] ?? 'image/jpeg';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
