<?php
/**
 * KDPMS Attendance System — Model: LeaveRequest
 */
class LeaveRequest
{
    public function __construct(private PDO $pdo) {}

    /** Simpan pengajuan keterangan baru */
    public function create(int $userId, string $date, string $type, string $reason): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO leave_requests (user_id, date, type, reason)
             VALUES (:uid, :date, :type, :reason)'
        );
        $stmt->execute([
            ':uid'    => $userId,
            ':date'   => $date,
            ':type'   => $type,
            ':reason' => $reason,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Daftar pengajuan milik satu karyawan */
    public function getByUser(int $userId, int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM leave_requests WHERE user_id=:uid
             ORDER BY submitted_at DESC LIMIT :limit'
        );
        $stmt->bindValue(':uid',   $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Daftar semua pengajuan (admin/HR) dengan filter */
    public function getAll(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['type'])) {
            $where[] = 'lr.type=:type';
            $params[':type'] = $filters['type'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'lr.user_id=:user_id';
            $params[':user_id'] = $filters['user_id'];
        }
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $where[] = 'MONTH(lr.date)=:month AND YEAR(lr.date)=:year';
            $params[':month'] = $filters['month'];
            $params[':year']  = $filters['year'];
        }
        if (!empty($filters['date'])) {
            $where[] = 'lr.date=:date';
            $params[':date'] = $filters['date'];
        }
        if (!empty($filters['branch'])) {
            $where[] = 'u.branch=:branch';
            $params[':branch'] = $filters['branch'];
        }

        $sql = 'SELECT lr.*, u.name, u.employee_id, u.department, u.branch
                FROM leave_requests lr JOIN users u ON lr.user_id=u.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY lr.submitted_at DESC
                LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Hitung total rows */
    public function countAll(array $filters = []): int
    {
        $where  = ['1=1'];
        $params = [];
        if (!empty($filters['type'])) {
            $where[] = 'lr.type=:type'; $params[':type']=$filters['type'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'lr.user_id=:user_id'; $params[':user_id']=$filters['user_id'];
        }
        if (!empty($filters['branch'])) {
            $where[] = 'u.branch=:branch'; $params[':branch']=$filters['branch'];
        }
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $where[] = 'MONTH(lr.date)=:month AND YEAR(lr.date)=:year';
            $params[':month']=$filters['month']; $params[':year']=$filters['year'];
        }
        $sql  = 'SELECT COUNT(*) FROM leave_requests lr JOIN users u ON lr.user_id=u.id WHERE '.implode(' AND ',$where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Hitung jumlah pengajuan hari ini (opsional filter per cabang) */
    public function countToday(string $date, ?string $branch = null): int
    {
        $where = ['lr.date = :date'];
        $params = [':date' => $date];
        if (!empty($branch)) {
            $where[] = 'u.branch = :branch';
            $params[':branch'] = $branch;
        }
        $sql = 'SELECT COUNT(*) FROM leave_requests lr JOIN users u ON lr.user_id = u.id WHERE ' . implode(' AND ', $where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Cek apakah karyawan sudah punya pengajuan untuk tipe+tanggal ini */
    public function exists(int $userId, string $date, string $type): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM leave_requests WHERE user_id=:uid AND date=:date AND type=:type'
        );
        $stmt->execute([':uid' => $userId, ':date' => $date, ':type' => $type]);
        return (bool) $stmt->fetchColumn();
    }
}
