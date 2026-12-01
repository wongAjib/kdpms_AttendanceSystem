<?php
/**
 * Script Migrasi Database: Fitur Cuti Karyawan Tetap
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    $pdo = createPDO();
    echo "Terhubung ke database " . DB_NAME . "\n";

    // 1. Modifikasi kolom role pada tabel users
    echo "1. Memperbarui kolom role pada tabel users...\n";
    $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('karyawan','manager','ketua','hr','admin') NOT NULL DEFAULT 'karyawan'");

    // 2. Tambahkan kolom employment_status jika belum ada
    echo "2. Memeriksa kolom employment_status pada tabel users...\n";
    $cols = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'employment_status'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `employment_status` ENUM('tetap','kontrak','magang') NOT NULL DEFAULT 'tetap' AFTER `position`");
        echo "   -> Kolom employment_status berhasil ditambahkan.\n";
    } else {
        echo "   -> Kolom employment_status sudah ada.\n";
    }

    // Set user karyawan yang ada menjadi 'tetap'
    $pdo->exec("UPDATE `users` SET `employment_status` = 'tetap' WHERE `employment_status` IS NULL OR `employment_status` = ''");

    // 3. Buat tabel cuti_requests
    echo "3. Membuat tabel cuti_requests...\n";
    $sqlCuti = "CREATE TABLE IF NOT EXISTS `cuti_requests` (
        `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id`            INT UNSIGNED NOT NULL,
        `start_date`         DATE NOT NULL,
        `end_date`           DATE NOT NULL,
        `days_count`         INT UNSIGNED NOT NULL DEFAULT 1,
        `reason`             TEXT NOT NULL,
        `status`             ENUM('menunggu_manager','menunggu_ketua','disetujui','ditolak_manager','ditolak_ketua') NOT NULL DEFAULT 'menunggu_manager',
        `manager_id`         INT UNSIGNED DEFAULT NULL,
        `manager_note`       TEXT DEFAULT NULL,
        `manager_action_at`  TIMESTAMP NULL DEFAULT NULL,
        `ketua_id`           INT UNSIGNED DEFAULT NULL,
        `ketua_note`         TEXT DEFAULT NULL,
        `ketua_action_at`    TIMESTAMP NULL DEFAULT NULL,
        `created_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_cuti_user` (`user_id`),
        KEY `idx_cuti_status` (`status`),
        KEY `idx_cuti_dates` (`start_date`, `end_date`),
        CONSTRAINT `fk_cuti_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_cuti_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
        CONSTRAINT `fk_cuti_ketua` FOREIGN KEY (`ketua_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    $pdo->exec($sqlCuti);
    echo "   -> Tabel cuti_requests siap.\n";

    // 4. Tambahkan akun seed Manager dan Ketua jika belum ada
    echo "4. Menyiapkan akun Manager dan Ketua...\n";
    $mgrPass = password_hash('Mgr@123', PASSWORD_BCRYPT, ['cost' => 10]);
    $ktuPass = password_hash('Ketua@123', PASSWORD_BCRYPT, ['cost' => 10]);

    // Cek Manager
    $mgr = $pdo->query("SELECT id FROM users WHERE employee_id = 'MGR001'")->fetch();
    if (!$mgr) {
        $stmt = $pdo->prepare("INSERT INTO users (employee_id, name, email, password, role, department, position, employment_status, is_active)
                               VALUES ('MGR001', 'Manager Operasional', 'manager@kdpms.com', :pwd, 'manager', 'Operasional', 'Manager', 'tetap', 1)");
        $stmt->execute([':pwd' => $mgrPass]);
        echo "   -> Akun Manager (MGR001 / Mgr@123) berhasil dibuat.\n";
    } else {
        echo "   -> Akun Manager (MGR001) sudah ada.\n";
    }

    // Cek Ketua
    $ktu = $pdo->query("SELECT id FROM users WHERE employee_id = 'KTU001'")->fetch();
    if (!$ktu) {
        $stmt = $pdo->prepare("INSERT INTO users (employee_id, name, email, password, role, department, position, employment_status, is_active)
                               VALUES ('KTU001', 'Ketua KDPMS', 'ketua@kdpms.com', :pwd, 'ketua', 'Direksi', 'Ketua', 'tetap', 1)");
        $stmt->execute([':pwd' => $ktuPass]);
        echo "   -> Akun Ketua (KTU001 / Ketua@123) berhasil dibuat.\n";
    } else {
        echo "   -> Akun Ketua (KTU001) sudah ada.\n";
    }

    echo "\n=== MIGRASI SELESAI DENGAN SUKSES ===\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
