<?php
/**
 * KDPMS Attendance System — Model: Attendance
 */
class Attendance
{
    public function __construct(private PDO $pdo) {}

    // ── Status Calculation ─────────────────────────────────

    /**
     * Hitung status absensi berdasarkan jam masuk & pulang.
     * Menggunakan jam kerja dinamis dari tabel settings (default: 08:00 – 17:00).
     */
    public function calculateStatus(?string $checkIn, ?string $checkOut, ?string $workStart = null, ?string $workEnd = null): string
    {
        if ($workStart === null || $workEnd === null) {
            $settingModel = new Setting($this->pdo);
            $hours = $settingModel->getWorkHours();
            $workStart = $workStart ?? $hours['start'];
            $workEnd   = $workEnd ?? $hours['end'];
        }

        $late     = false;
        $earlyOut = false;

        if ($checkIn) {
            $late = strtotime($checkIn) > strtotime($workStart);
        }
        if ($checkOut) {
            $earlyOut = strtotime($checkOut) < strtotime($workEnd);
        }

        if (!$checkIn && !$checkOut) return 'alpha';
        if ($late && $earlyOut)      return 'terlambat_pulang_awal';
        if ($late)                   return 'terlambat';
        if ($earlyOut)               return 'pulang_awal';
        return 'hadir';
    }

    // ── Check-in / Check-out ───────────────────────────────

    /** Cek apakah user sudah check-in hari ini */
    public function hasCheckedIn(int $userId, string $date): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM attendances WHERE user_id=:uid AND date=:date AND check_in_time IS NOT NULL'
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        return (bool) $stmt->fetchColumn();
    }

    /** Cek apakah user sudah check-out hari ini */
    public function hasCheckedOut(int $userId, string $date): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM attendances WHERE user_id=:uid AND date=:date AND check_out_time IS NOT NULL'
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        return (bool) $stmt->fetchColumn();
    }

    /** Ambil record absensi hari ini milik user */
    public function getTodayRecord(int $userId, string $date): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM attendances WHERE user_id=:uid AND date=:date LIMIT 1'
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Simpan check-in */
    public function saveCheckIn(int $userId, string $date, string $time,
                                 ?float $lat, ?float $lng, ?string $photo): int
    {
        $status = $this->calculateStatus($time, null);
        $stmt   = $this->pdo->prepare(
            'INSERT INTO attendances (user_id, date, check_in_time, check_in_lat, check_in_lng,
             check_in_photo, status)
             VALUES (:uid, :date, :time1, :lat1, :lng1, :photo1, :status1)
             ON DUPLICATE KEY UPDATE
             check_in_time=:time2, check_in_lat=:lat2, check_in_lng=:lng2,
             check_in_photo=:photo2, status=:status2'
        );
        $stmt->execute([
            ':uid'     => $userId,
            ':date'    => $date,
            ':time1'   => $time,    ':time2'   => $time,
            ':lat1'    => $lat,     ':lat2'    => $lat,
            ':lng1'    => $lng,     ':lng2'    => $lng,
            ':photo1'  => $photo,   ':photo2'  => $photo,
            ':status1' => $status,  ':status2' => $status,
        ]);
        return (int) $this->pdo->lastInsertId() ?: $this->getIdByUserDate($userId, $date);
    }

    /** Simpan check-out */
    public function saveCheckOut(int $userId, string $date, string $time,
                                  ?float $lat, ?float $lng, ?string $photo): bool
    {
        $record = $this->getTodayRecord($userId, $date);
        $checkIn = $record['check_in_time'] ?? null;
        $status  = $this->calculateStatus($checkIn, $time);

        $stmt = $this->pdo->prepare(
            'UPDATE attendances SET check_out_time=:time, check_out_lat=:lat, check_out_lng=:lng,
             check_out_photo=:photo, status=:status
             WHERE user_id=:uid AND date=:date'
        );
        return $stmt->execute([
            ':time'   => $time,
            ':lat'    => $lat,
            ':lng'    => $lng,
            ':photo'  => $photo,
            ':status' => $status,
            ':uid'    => $userId,
            ':date'   => $date,
        ]);
    }

    /** Ambil ID record berdasarkan user+date */
    private function getIdByUserDate(int $userId, string $date): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM attendances WHERE user_id=:uid AND date=:date LIMIT 1'
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        return (int) $stmt->fetchColumn();
    }

    // ── Riwayat & Listing ──────────────────────────────────

    /** Riwayat absensi karyawan sendiri (per bulan) */
    public function getByUserMonth(int $userId, int $year, int $month): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, u.name, u.employee_id
             FROM attendances a JOIN users u ON a.user_id=u.id
             WHERE a.user_id=:uid AND YEAR(a.date)=:year AND MONTH(a.date)=:month
             ORDER BY a.date DESC'
        );
        $stmt->execute([':uid' => $userId, ':year' => $year, ':month' => $month]);
        return $stmt->fetchAll();
    }

    /** Daftar semua absensi (admin/HR) dengan filter */
    public function getAll(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $where[] = 'a.date BETWEEN :start_date AND :end_date';
            $params[':start_date'] = $filters['start_date'];
            $params[':end_date']   = $filters['end_date'];
        } elseif (!empty($filters['start_date'])) {
            $where[] = 'a.date >= :start_date';
            $params[':start_date'] = $filters['start_date'];
        } elseif (!empty($filters['end_date'])) {
            $where[] = 'a.date <= :end_date';
            $params[':end_date'] = $filters['end_date'];
        } elseif (!empty($filters['date'])) {
            $where[] = 'a.date = :date';
            $params[':date'] = $filters['date'];
        }
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $where[] = 'MONTH(a.date)=:month AND YEAR(a.date)=:year';
            $params[':month'] = $filters['month'];
            $params[':year']  = $filters['year'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'a.user_id = :user_id';
            $params[':user_id'] = $filters['user_id'];
        }
        if (!empty($filters['branch'])) {
            $where[] = 'u.branch = :branch';
            $params[':branch'] = $filters['branch'];
        }
        if (!empty($filters['department'])) {
            $where[] = 'u.department = :dept';
            $params[':dept'] = $filters['department'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'a.status = :status';
            $params[':status'] = $filters['status'];
        }

        $sql = 'SELECT a.*, u.name, u.employee_id, u.department, u.branch, u.position
                FROM attendances a JOIN users u ON a.user_id=u.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY a.date DESC, u.name ASC
                LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Hitung total rows untuk pagination */
    public function countAll(array $filters = []): int
    {
        $where  = ['1=1'];
        $params = [];
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $where[] = 'a.date BETWEEN :start_date AND :end_date';
            $params[':start_date'] = $filters['start_date'];
            $params[':end_date']   = $filters['end_date'];
        } elseif (!empty($filters['start_date'])) {
            $where[] = 'a.date >= :start_date';
            $params[':start_date'] = $filters['start_date'];
        } elseif (!empty($filters['end_date'])) {
            $where[] = 'a.date <= :end_date';
            $params[':end_date'] = $filters['end_date'];
        } elseif (!empty($filters['date'])) {
            $where[] = 'a.date=:date';
            $params[':date'] = $filters['date'];
        }
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $where[] = 'MONTH(a.date)=:month AND YEAR(a.date)=:year';
            $params[':month']=$filters['month']; $params[':year']=$filters['year'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'a.user_id=:user_id'; $params[':user_id']=$filters['user_id'];
        }
        if (!empty($filters['branch'])) {
            $where[] = 'u.branch=:branch'; $params[':branch']=$filters['branch'];
        }
        if (!empty($filters['department'])) {
            $where[] = 'u.department=:dept'; $params[':dept']=$filters['department'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'a.status=:status'; $params[':status']=$filters['status'];
        }
        $sql  = 'SELECT COUNT(*) FROM attendances a JOIN users u ON a.user_id=u.id WHERE '.implode(' AND ',$where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Detail satu record absensi */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, u.name, u.employee_id, u.department, u.branch, u.position
             FROM attendances a JOIN users u ON a.user_id=u.id WHERE a.id=:id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // ── Statistik ──────────────────────────────────────────

    /** Statistik ringkasan hari ini */
    public function getTodayStats(string $date, ?string $branch = null): array
    {
        $where = ["a.date = :date"];
        $params = [':date' => $date];
        if (!empty($branch)) {
            $where[] = "u.branch = :branch";
            $params[':branch'] = $branch;
        }

        $stmt = $this->pdo->prepare(
            "SELECT
               SUM(a.status='hadir')                   AS hadir,
               SUM(a.status='terlambat')               AS terlambat,
               SUM(a.status='pulang_awal')             AS pulang_awal,
               SUM(a.status='terlambat_pulang_awal')   AS terlambat_pulang_awal,
               SUM(a.status='alpha')                   AS alpha,
               COUNT(*)                                AS total
             FROM attendances a
             JOIN users u ON a.user_id = u.id
             WHERE " . implode(' AND ', $where)
        );
        $stmt->execute($params);
        return $stmt->fetch() ?: [];
    }

    /** Statistik ringkasan sebulan */
    public function getMonthStats(int $year, int $month): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
               SUM(status='hadir')                 AS hadir,
               SUM(status='terlambat')             AS terlambat,
               SUM(status='pulang_awal')           AS pulang_awal,
               SUM(status='terlambat_pulang_awal') AS terlambat_pulang_awal,
               SUM(status='alpha')                 AS alpha,
               COUNT(*)                            AS total
             FROM attendances
             WHERE YEAR(date)=:year AND MONTH(date)=:month"
        );
        $stmt->execute([':year' => $year, ':month' => $month]);
        return $stmt->fetch() ?: [];
    }

    // ── Koreksi Admin ──────────────────────────────────────

    /** Koreksi data absensi oleh admin */
    public function correct(int $id, array $data, int $adminId, string $note): bool
    {
        $old = $this->getById($id);
        $status = $this->calculateStatus($data['check_in_time'] ?: null, $data['check_out_time'] ?: null);

        $stmt = $this->pdo->prepare(
            'UPDATE attendances SET check_in_time=:ci, check_out_time=:co, status=:status,
             is_corrected=1, corrected_by=:admin, corrected_at=NOW(), correction_note=:note
             WHERE id=:id'
        );
        $result = $stmt->execute([
            ':ci'     => $data['check_in_time']  ?: null,
            ':co'     => $data['check_out_time'] ?: null,
            ':status' => $data['status'] ?? $status,
            ':admin'  => $adminId,
            ':note'   => $note,
            ':id'     => $id,
        ]);

        // Simpan ke audit log
        if ($result) {
            $this->logAudit($adminId, 'koreksi_absensi', $id, $old, $data, $note);
        }
        return $result;
    }

    /** Simpan ke audit_logs */
    private function logAudit(int $adminId, string $action, int $targetId,
                               ?array $old, ?array $new, ?string $reason): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO audit_logs (admin_id, action, target_id, old_value, new_value, reason)
             VALUES (:admin, :action, :target, :old, :new, :reason)'
        );
        $stmt->execute([
            ':admin'  => $adminId,
            ':action' => $action,
            ':target' => $targetId,
            ':old'    => $old  ? json_encode($old)  : null,
            ':new'    => $new  ? json_encode($new)  : null,
            ':reason' => $reason,
        ]);
    }

    // ── Cek Hari Libur ─────────────────────────────────────

    /** Apakah tanggal tertentu adalah hari libur? */
    public function isHoliday(string $date): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM holidays WHERE date=:date');
        $stmt->execute([':date' => $date]);
        return (bool) $stmt->fetchColumn();
    }

    /** Ambil data untuk ekspor laporan bulanan */
    public function getForExport(int $year, int $month, ?string $department = null): array
    {
        $where  = ['YEAR(a.date)=:year AND MONTH(a.date)=:month'];
        $params = [':year' => $year, ':month' => $month];
        if ($department) {
            $where[] = 'u.department=:dept';
            $params[':dept'] = $department;
        }
        $stmt = $this->pdo->prepare(
            'SELECT u.employee_id, u.name, u.department, u.position,
                    a.date, a.check_in_time, a.check_out_time, a.status,
                    a.check_in_lat, a.check_in_lng, a.is_corrected, a.correction_note
             FROM attendances a JOIN users u ON a.user_id=u.id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY u.name ASC, a.date ASC'
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Ambil ringkasan absensi per karyawan untuk 1 bulan */
    public function getMonthlySummary(int $year, int $month, ?string $department = null): array
    {
        $where = ["u.is_active = 1"];
        $params = [':year' => $year, ':month' => $month];

        if ($department) {
            $where[] = 'u.department = :dept';
            $params[':dept'] = $department;
        }

        $sql = "SELECT 
                    u.id AS user_id, u.name, u.employee_id, u.department,
                    COALESCE(SUM(a.status = 'hadir'), 0) AS hadir,
                    COALESCE(SUM(a.status = 'terlambat'), 0) AS terlambat,
                    COALESCE(SUM(a.status = 'pulang_awal'), 0) AS pulang_awal,
                    COALESCE(SUM(a.status = 'terlambat_pulang_awal'), 0) AS terlambat_pulang_awal,
                    COALESCE(SUM(a.status = 'alpha'), 0) AS alpha
                FROM users u
                LEFT JOIN attendances a 
                    ON u.id = a.user_id 
                    AND YEAR(a.date) = :year 
                    AND MONTH(a.date) = :month
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.id, u.name, u.employee_id, u.department
                ORDER BY u.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
