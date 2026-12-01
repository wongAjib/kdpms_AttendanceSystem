<?php
/**
 * KDPMS Attendance System — Setting Model
 * Mengelola pengaturan aplikasi berbasis key-value dari tabel `settings`.
 */
class Setting
{
    private static array $cache = [];

    public function __construct(private PDO $pdo) {}

    /**
     * Ambil nilai pengaturan berdasarkan key.
     */
    public function get(string $key, ?string $default = null): ?string
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        $stmt = $this->pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :k LIMIT 1');
        $stmt->execute([':k' => $key]);
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null) {
            return $default;
        }

        self::$cache[$key] = (string) $val;
        return (string) $val;
    }

    /**
     * Ambil semua pengaturan dalam bentuk array asosiatif [key => value].
     */
    public function getAll(): array
    {
        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $r) {
            $result[$r['setting_key']] = $r['setting_value'];
            self::$cache[$r['setting_key']] = $r['setting_value'];
        }
        return $result;
    }

    /**
     * Simpan atau perbarui nilai pengaturan.
     */
    public function set(string $key, string $value): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value)
             VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = :v2'
        );
        $ok = $stmt->execute([
            ':k'  => $key,
            ':v'  => $value,
            ':v2' => $value,
        ]);

        if ($ok) {
            self::$cache[$key] = $value;
        }
        return $ok;
    }

    /**
     * Ambil jam kerja (datang dan pulang) terkonfigurasi.
     * Mengembalikan format ['start' => 'HH:MM:SS', 'end' => 'HH:MM:SS', 'start_hi' => 'HH:MM', 'end_hi' => 'HH:MM'].
     */
    public function getWorkHours(): array
    {
        $start = $this->get('work_hour_start', defined('WORK_HOUR_START') ? WORK_HOUR_START : '08:00');
        $end   = $this->get('work_hour_end', defined('WORK_HOUR_END') ? WORK_HOUR_END : '17:00');

        // Pastikan format H:i
        $startHi = substr($start, 0, 5);
        $endHi   = substr($end, 0, 5);

        // Format H:i:s untuk perbandingan database / string waktu
        $startHis = (strlen($start) === 5) ? $start . ':00' : $start;
        $endHis   = (strlen($end) === 5) ? $end . ':00' : $end;

        return [
            'start'    => $startHis,
            'end'      => $endHis,
            'start_hi' => $startHi,
            'end_hi'   => $endHi,
        ];
    }
}
