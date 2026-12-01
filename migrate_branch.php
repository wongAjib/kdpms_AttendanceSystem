<?php
/**
 * Migration: Tambah kolom `branch` pada tabel `users`
 */
require_once __DIR__ . '/config/database.php';

try {
    $pdo = createPDO();

    // Cek apakah kolom branch sudah ada
    $check = $pdo->query("SHOW COLUMNS FROM users LIKE 'branch'")->fetch();
    if (!$check) {
        $pdo->exec("ALTER TABLE users ADD COLUMN branch ENUM('pusat', 'cabang') NOT NULL DEFAULT 'pusat' AFTER department");
        $pdo->exec("ALTER TABLE users ADD INDEX idx_branch (branch)");
        echo "Kolom 'branch' berhasil ditambahkan ke tabel 'users'.\n";
    } else {
        echo "Kolom 'branch' sudah ada di tabel 'users'.\n";
    }

    // Set sample branch distribution
    // Pusat: ADM001, KTU001, HR001, MGR001 (Manager Pusat), EMP001 (Budi), EMP004 (Razib)
    // Cabang: EMP002 (Manager Cabang - Adi), EMP003 (Karyawan Cabang - Odri)
    $pdo->exec("UPDATE users SET branch = 'pusat' WHERE employee_id IN ('ADM001', 'KTU001', 'HR001', 'MGR001', 'EMP001', 'EMP004')");
    $pdo->exec("UPDATE users SET branch = 'cabang' WHERE employee_id IN ('EMP002', 'EMP003')");

    // Tampilkan daftar user beserta branch
    $users = $pdo->query("SELECT id, employee_id, name, role, department, branch FROM users ORDER BY branch ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    echo "\n=== Daftar User dan Cabang ===\n";
    foreach ($users as $u) {
        echo sprintf("%-3d | %-8s | %-24s | %-14s | %-12s | %s\n", $u['id'], $u['employee_id'], $u['name'], $u['role'], $u['department'] ?? '-', strtoupper($u['branch']));
    }

} catch (Exception $e) {
    echo "Error migrasi branch: " . $e->getMessage() . "\n";
}
