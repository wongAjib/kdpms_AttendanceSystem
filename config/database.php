<?php
/**
 * KDPMS Attendance System — Koneksi Database (PDO)
 *
 * Sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS
 * sebelum deployment.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'absen_kdpms');
define('DB_USER', 'root');        // Ganti dengan user MySQL khusus!
define('DB_PASS', '');            // Ganti dengan password yang kuat!
define('DB_PORT', '3306');
define('DB_CHAR', 'utf8mb4');

/**
 * Membuat dan mengembalikan instance PDO.
 * Dipanggil sekali dari index.php lalu dioper ke controller.
 */
function createPDO(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_CHAR
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,  // Native prepared statements
        PDO::MYSQL_ATTR_FOUND_ROWS   => true,
    ];

    try {
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if (defined('APP_DEBUG') && APP_DEBUG) {
            die('<pre>Database Error: ' . htmlspecialchars($e->getMessage()) . '</pre>');
        }
        die('Koneksi database gagal. Hubungi administrator.');
    }
}
