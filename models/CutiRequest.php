<?php
/**
 * KDPMS Attendance System — Model: CutiRequest
 * Khusus pengelolaan cuti tahunan karyawan tetap (12 hari/tahun).
 */
class CutiRequest
{
    public const JATAH_TAHUNAN = 12;

    public function __construct(private PDO $pdo) {}

    /**
     * Hitung sisa kuota cuti tahunan karyawan.
     * Sisa cuti tahun lalu otomatis hangus karena filter menggunakan YEAR(start_date) = $year.
     *
     * @param int $userId
     * @param int|null $year Default tahun berjalan
     * @return array [
     *   'quota'     => 12,
     *   'used'      => jumlah hari disetujui,
     *   'pending'   => jumlah hari sedang diajukan (menunggu manager/ketua),
     *   'remaining' => sisa kuota yang bisa diajukan
     * ]
     */
    public function getQuotaInfo(int $userId, ?int $year = null): array
    {
        $year = $year ?? (int) date('Y');

        // 1. Cuti yang sudah disetujui
        $stmtUsed = $this->pdo->prepare(
            "SELECT COALESCE(SUM(days_count), 0)
             FROM cuti_requests
             WHERE user_id = :uid
               AND status = 'disetujui'
               AND YEAR(start_date) = :year"
        );
        $stmtUsed->execute([':uid' => $userId, ':year' => $year]);
        $used = (int) $stmtUsed->fetchColumn();

        // 2. Cuti yang sedang dalam proses approval
        $stmtPending = $this->pdo->prepare(
            "SELECT COALESCE(SUM(days_count), 0)
             FROM cuti_requests
             WHERE user_id = :uid
               AND status IN ('menunggu_manager', 'menunggu_ketua')
               AND YEAR(start_date) = :year"
        );
        $stmtPending->execute([':uid' => $userId, ':year' => $year]);
        $pending = (int) $stmtPending->fetchColumn();

        $quota = self::JATAH_TAHUNAN;
        $remaining = max(0, $quota - $used - $pending);

        return [
            'year'      => $year,
            'quota'     => $quota,
            'used'      => $used,
            'pending'   => $pending,
            'remaining' => $remaining,
        ];
    }

    /**
     * Hitung jumlah hari kerja (Senin - Jumat) antara dua tanggal.
     */
    public function calculateWorkingDays(string $startDate, string $endDate): int
    {
        $start = new DateTime($startDate);
        $end   = new DateTime($endDate);

        if ($start > $end) {
            return 0;
        }

        // Include hari terakhir
        $end->modify('+1 day');
        $interval = new DateInterval('P1D');
        $period   = new DatePeriod($start, $interval, $end);

        $days = 0;
        foreach ($period as $dt) {
            // 6 = Sabtu, 7 = Minggu
            $dayOfWeek = (int) $dt->format('N');
            if ($dayOfWeek < 6) {
                $days++;
            }
        }

        return max(1, $days);
    }

    /**
     * Simpan pengajuan cuti baru oleh karyawan atau manager.
     */
    public function create(int $userId, string $startDate, string $endDate, int $daysCount, string $reason, string $initialStatus = 'menunggu_manager'): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO cuti_requests (user_id, start_date, end_date, days_count, reason, status)
             VALUES (:uid, :start_date, :end_date, :days_count, :reason, :status)"
        );
        $stmt->execute([
            ':uid'        => $userId,
            ':start_date' => $startDate,
            ':end_date'   => $endDate,
            ':days_count' => $daysCount,
            ':reason'     => $reason,
            ':status'     => $initialStatus,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Ambil detail pengajuan cuti berdasarkan ID.
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*,
                    u.name AS employee_name, u.employee_id, u.department, u.position, u.employment_status,
                    mgr.name AS manager_name,
                    ktu.name AS ketua_name
             FROM cuti_requests c
             JOIN users u ON c.user_id = u.id
             LEFT JOIN users mgr ON c.manager_id = mgr.id
             LEFT JOIN users ktu ON c.ketua_id = ktu.id
             WHERE c.id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Riwayat pengajuan cuti milik satu karyawan.
     */
    public function getByUser(int $userId, ?int $year = null): array
    {
        $where = ['c.user_id = :uid'];
        $params = [':uid' => $userId];

        if ($year) {
            $where[] = 'YEAR(c.start_date) = :year';
            $params[':year'] = $year;
        }

        $sql = "SELECT c.*,
                       mgr.name AS manager_name,
                       ktu.name AS ketua_name
                FROM cuti_requests c
                LEFT JOIN users mgr ON c.manager_id = mgr.id
                LEFT JOIN users ktu ON c.ketua_id = ktu.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Daftar pengajuan yang menunggu diketahui oleh Manager (opsional filter per cabang).
     */
    public function getPendingForManager(?string $branch = null): array
    {
        $where = ["c.status = 'menunggu_manager'"];
        $params = [];
        if (!empty($branch)) {
            $where[] = "u.branch = :branch";
            $params[':branch'] = $branch;
        }

        $sql = "SELECT c.*,
                       u.name AS employee_name, u.employee_id, u.department, u.branch, u.position
                FROM cuti_requests c
                JOIN users u ON c.user_id = u.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.created_at ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Hitung antrean pending Manager (opsional filter per cabang).
     */
    public function countPendingForManager(?string $branch = null): int
    {
        $where = ["c.status = 'menunggu_manager'"];
        $params = [];
        if (!empty($branch)) {
            $where[] = "u.branch = :branch";
            $params[':branch'] = $branch;
        }
        $sql = "SELECT COUNT(*) FROM cuti_requests c JOIN users u ON c.user_id = u.id WHERE " . implode(' AND ', $where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Daftar pengajuan yang menunggu persetujuan akhir Ketua (opsional filter per cabang).
     */
    public function getPendingForKetua(?string $branch = null): array
    {
        $where = ["c.status = 'menunggu_ketua'"];
        $params = [];
        if (!empty($branch)) {
            $where[] = "u.branch = :branch";
            $params[':branch'] = $branch;
        }

        $sql = "SELECT c.*,
                       u.name AS employee_name, u.employee_id, u.department, u.branch, u.position, u.role AS employee_role,
                       mgr.name AS manager_name, mgr.branch AS manager_branch
                FROM cuti_requests c
                JOIN users u ON c.user_id = u.id
                LEFT JOIN users mgr ON c.manager_id = mgr.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.manager_action_at ASC, c.created_at ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Hitung antrean pending Ketua (opsional filter per cabang).
     */
    public function countPendingForKetua(?string $branch = null): int
    {
        $where = ["c.status = 'menunggu_ketua'"];
        $params = [];
        if (!empty($branch)) {
            $where[] = "u.branch = :branch";
            $params[':branch'] = $branch;
        }
        $sql = "SELECT COUNT(*) FROM cuti_requests c JOIN users u ON c.user_id = u.id WHERE " . implode(' AND ', $where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Tindakan Manager: Mengetahui / Meneruskan ke Ketua.
     */
    public function approveByManager(int $id, int $managerId, ?string $note = null): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE cuti_requests
             SET status = 'menunggu_ketua',
                 manager_id = :mid,
                 manager_note = :note,
                 manager_action_at = NOW()
             WHERE id = :id AND status = 'menunggu_manager'"
        );
        return $stmt->execute([
            ':id'   => $id,
            ':mid'  => $managerId,
            ':note' => $note,
        ]);
    }

    /**
     * Tindakan Manager: Menolak pengajuan.
     */
    public function rejectByManager(int $id, int $managerId, string $note): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE cuti_requests
             SET status = 'ditolak_manager',
                 manager_id = :mid,
                 manager_note = :note,
                 manager_action_at = NOW()
             WHERE id = :id AND status = 'menunggu_manager'"
        );
        return $stmt->execute([
            ':id'   => $id,
            ':mid'  => $managerId,
            ':note' => $note,
        ]);
    }

    /**
     * Tindakan Ketua: Memberi Persetujuan Akhir (Approve).
     */
    public function approveByKetua(int $id, int $ketuaId, ?string $note = null): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE cuti_requests
             SET status = 'disetujui',
                 ketua_id = :kid,
                 ketua_note = :note,
                 ketua_action_at = NOW()
             WHERE id = :id AND status = 'menunggu_ketua'"
        );
        return $stmt->execute([
            ':id'   => $id,
            ':kid'  => $ketuaId,
            ':note' => $note,
        ]);
    }

    /**
     * Tindakan Ketua: Menolak pengajuan akhir (Reject).
     */
    public function rejectByKetua(int $id, int $ketuaId, string $note): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE cuti_requests
             SET status = 'ditolak_ketua',
                 ketua_id = :kid,
                 ketua_note = :note,
                 ketua_action_at = NOW()
             WHERE id = :id AND status = 'menunggu_ketua'"
        );
        return $stmt->execute([
            ':id'   => $id,
            ':kid'  => $ketuaId,
            ':note' => $note,
        ]);
    }

    /**
     * Daftar semua pengajuan cuti dengan filter (untuk Admin/HR).
     */
    public function getAll(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['branch'])) {
            $where[] = 'u.branch = :branch';
            $params[':branch'] = $filters['branch'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'c.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'c.user_id = :uid';
            $params[':uid'] = $filters['user_id'];
        }
        if (!empty($filters['year'])) {
            $where[] = 'YEAR(c.start_date) = :year';
            $params[':year'] = $filters['year'];
        }

        $sql = "SELECT c.*,
                       u.name AS employee_name, u.employee_id, u.department, u.branch,
                       mgr.name AS manager_name,
                       ktu.name AS ketua_name
                FROM cuti_requests c
                JOIN users u ON c.user_id = u.id
                LEFT JOIN users mgr ON c.manager_id = mgr.id
                LEFT JOIN users ktu ON c.ketua_id = ktu.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY c.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Hitung total rows cuti untuk pagination.
     */
    public function countAll(array $filters = []): int
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['branch'])) {
            $where[] = 'u.branch = :branch';
            $params[':branch'] = $filters['branch'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'c.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'c.user_id = :uid';
            $params[':uid'] = $filters['user_id'];
        }
        if (!empty($filters['year'])) {
            $where[] = 'YEAR(c.start_date) = :year';
            $params[':year'] = $filters['year'];
        }

        $sql = "SELECT COUNT(*) FROM cuti_requests c JOIN users u ON c.user_id = u.id WHERE " . implode(' AND ', $where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
