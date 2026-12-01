<?php
/**
 * Migration: Create settings table and seed initial work hours
 */
require_once __DIR__ . '/config/database.php';

try {
    $pdo = createPDO();
    
    $sql = "CREATE TABLE IF NOT EXISTS `settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(50) NOT NULL UNIQUE,
        `setting_value` TEXT NOT NULL,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $pdo->exec($sql);
    echo "Tabel 'settings' berhasil dibuat atau sudah ada.\n";

    // Seed default work hours if not existing
    $seedSql = "INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
        ('work_hour_start', '08:00'),
        ('work_hour_end', '17:00')
        ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`";
    $pdo->exec($seedSql);
    echo "Default work hours (08:00 - 17:00) berhasil disiapkan.\n";

    // Check rows
    $rows = $pdo->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);

} catch (Exception $e) {
    echo "Error migrasi: " . $e->getMessage() . "\n";
}
