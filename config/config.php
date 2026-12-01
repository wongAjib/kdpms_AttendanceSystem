<?php
/**
 * KDPMS Attendance System — Konfigurasi Aplikasi
 */

// ── Timezone ──────────────────────────────────────────────
date_default_timezone_set('Asia/Jakarta');

// ── Informasi Aplikasi ────────────────────────────────────
define('APP_NAME',    'KDPMS Attendance System');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/kdpms_attendancesystemweb'); // URL lengkap tanpa trailing slash

// ── Jam Kerja ─────────────────────────────────────────────
define('WORK_HOUR_START',    '08:00:00');  // Batas jam masuk
define('WORK_HOUR_END',      '17:00:00');  // Batas jam pulang

// ── Upload Foto ───────────────────────────────────────────
define('UPLOAD_DIR',      __DIR__ . '/../uploads/attendance_photos/');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5 MB
define('UPLOAD_ALLOWED',  ['image/jpeg', 'image/png', 'image/webp']);

// ── Session ───────────────────────────────────────────────
define('SESSION_IDLE_TIMEOUT',     1800);  // 30 menit tidak aktif → logout
define('SESSION_ABSOLUTE_TIMEOUT', 28800); // 8 jam → logout paksa

// ── Error Reporting ───────────────────────────────────────
// Set ke false di production!
define('APP_DEBUG', true);

if (APP_DEBUG) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
