<?php
/**
 * KDPMS Attendance System — CSRF Helper
 */

/**
 * Generate atau ambil CSRF token dari session.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden input CSRF untuk form.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validasi CSRF token dari POST.
 * Hentikan eksekusi jika tidak valid.
 */
function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
}
