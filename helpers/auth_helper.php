<?php
/**
 * KDPMS Attendance System — Auth & Session Helper
 */

/**
 * Mulai session dengan pengaturan keamanan.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_name('KDPMS_SESSION');
        session_start();
    }
}

/**
 * Cek apakah pengguna sudah login.
 * Juga tangani idle timeout dan absolute timeout.
 */
function isLoggedIn(): bool
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $now = time();

    // Idle timeout
    if (isset($_SESSION['last_activity']) &&
        ($now - $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
        logoutUser();
        return false;
    }

    // Absolute timeout
    if (isset($_SESSION['created_at']) &&
        ($now - $_SESSION['created_at']) > SESSION_ABSOLUTE_TIMEOUT) {
        logoutUser();
        return false;
    }

    $_SESSION['last_activity'] = $now;
    return true;
}

/**
 * Wajibkan login. Redirect ke login jika belum.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/?p=login&msg=session_expired');
        exit;
    }
}

/**
 * Wajibkan role tertentu.
 * Redirect ke 403 jika role tidak sesuai.
 *
 * @param string|array $roles Role yang diizinkan
 */
function requireRole($roles): void
{
    requireLogin();

    if (is_string($roles)) {
        $roles = [$roles];
    }

    $currentRole = $_SESSION['user_role'] ?? '';

    // 'karyawan_tetap' dan 'manager' juga memiliki akses ke semua fitur 'karyawan' (absensi, riwayat, dll.)
    if (in_array('karyawan', $roles, true) && in_array($currentRole, ['karyawan_tetap', 'manager'], true)) {
        return;
    }

    if (!in_array($currentRole, $roles, true)) {
        http_response_code(403);
        if (file_exists(__DIR__ . '/../views/errors/403.php')) {
            include __DIR__ . '/../views/errors/403.php';
        } else {
            $homeUrl = defined('APP_URL') ? APP_URL . '/' : '/';
            echo '<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>403 - Akses Ditolak</h2><p>Anda tidak memiliki hak akses ke halaman ini.</p><a href="' . htmlspecialchars($homeUrl) . '">Kembali ke Halaman Utama</a></div>';
        }
        exit;
    }
}

/**
 * Login pengguna: set session.
 *
 * @param array $user Data user dari database
 */
function loginUser(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true); // Cegah session fixation
    }
    $_SESSION['user_id']           = $user['id'];
    $_SESSION['user_name']         = $user['name'];
    $_SESSION['user_email']        = $user['email'];
    $_SESSION['user_role']         = $user['role'];
    $_SESSION['employee_id']       = $user['employee_id'];
    $_SESSION['employment_status'] = $user['employment_status'] ?? 'tetap';
    $_SESSION['branch']            = $user['branch'] ?? 'pusat';
    $_SESSION['last_activity']     = time();
    $_SESSION['created_at']        = time();
}

/**
 * Logout: hapus session.
 */
function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Ambil data user yang sedang login.
 */
function currentUser(): array
{
    return [
        'id'                => $_SESSION['user_id']           ?? null,
        'name'              => $_SESSION['user_name']         ?? '',
        'email'             => $_SESSION['user_email']        ?? '',
        'role'              => $_SESSION['user_role']         ?? '',
        'employee_id'       => $_SESSION['employee_id']       ?? '',
        'employment_status' => $_SESSION['employment_status'] ?? 'tetap',
        'branch'            => $_SESSION['branch']            ?? 'pusat',
    ];
}

/**
 * Shortcut: kembalikan user_id sesi aktif.
 */
function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Cek apakah role saat ini adalah admin.
 */
function isAdmin(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

/**
 * Cek apakah role saat ini adalah admin atau HR.
 */
function isAdminOrHR(): bool
{
    return in_array($_SESSION['user_role'] ?? '', ['admin', 'hr'], true);
}

/**
 * Cek apakah role saat ini adalah manager.
 */
function isManager(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'manager';
}

/**
 * Cek apakah role saat ini adalah ketua.
 */
function isKetua(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'ketua';
}

/**
 * Redirect dengan pesan flash.
 */
function redirectWith(string $url, string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header('Location: ' . $url);
    exit;
}

/**
 * Ambil dan hapus flash message.
 */
function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
