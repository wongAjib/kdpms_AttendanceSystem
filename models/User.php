<?php
/**
 * KDPMS Attendance System — Model: User
 */
class User
{
    public function __construct(private PDO $pdo) {}

    /** Cari user berdasarkan email atau employee_id */
    public function findByLogin(string $login): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM users WHERE (email = :login1 OR employee_id = :login2) AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([':login1' => $login, ':login2' => $login]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Ambil semua karyawan aktif */
    public function getAll(bool $activeOnly = true, ?string $branch = null): array
    {
        $where = [];
        $params = [];
        if ($activeOnly) {
            $where[] = 'is_active = 1';
        }
        if (!empty($branch)) {
            $where[] = 'branch = :branch';
            $params[':branch'] = $branch;
        }
        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare(
            "SELECT id, employee_id, name, email, role, department, branch, position, phone, is_active, created_at
             FROM users $whereSql ORDER BY name ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Ambil user dengan filter dan pagination */
    public function getFiltered(array $filters = [], int $limit = 15, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(name LIKE :q OR employee_id LIKE :q OR email LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['branch'])) {
            $where[] = 'branch = :branch';
            $params[':branch'] = $filters['branch'];
        }
        if (!empty($filters['department'])) {
            $where[] = 'department = :dept';
            $params[':dept'] = $filters['department'];
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $where[] = 'is_active = 1';
            } elseif ($filters['status'] === 'inactive') {
                $where[] = 'is_active = 0';
            }
        }

        $sql = 'SELECT id, employee_id, name, email, role, department, branch, position, employment_status, phone, is_active, created_at
                FROM users WHERE ' . implode(' AND ', $where) . '
                ORDER BY name ASC LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Hitung total user hasil filter */
    public function countFiltered(array $filters = []): int
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(name LIKE :q OR employee_id LIKE :q OR email LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['branch'])) {
            $where[] = 'branch = :branch';
            $params[':branch'] = $filters['branch'];
        }
        if (!empty($filters['department'])) {
            $where[] = 'department = :dept';
            $params[':dept'] = $filters['department'];
        }
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $where[] = 'is_active = 1';
            } elseif ($filters['status'] === 'inactive') {
                $where[] = 'is_active = 0';
            }
        }

        $sql = 'SELECT COUNT(*) FROM users WHERE ' . implode(' AND ', $where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Ambil user berdasarkan ID */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, employee_id, name, email, role, department, branch, position, employment_status, phone, is_active, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Tambah karyawan baru */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (employee_id, name, email, password, role, department, branch, position, employment_status, phone)
             VALUES (:employee_id, :name, :email, :password, :role, :department, :branch, :position, :employment_status, :phone)'
        );
        $stmt->execute([
            ':employee_id'        => $data['employee_id'],
            ':name'               => $data['name'],
            ':email'              => $data['email'],
            ':password'           => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':role'               => $data['role'],
            ':department'         => $data['department'] ?? null,
            ':branch'             => $data['branch'] ?? 'pusat',
            ':position'           => $data['position']   ?? null,
            ':employment_status'  => $data['employment_status'] ?? ($data['role'] === 'karyawan_tetap' ? 'tetap' : 'kontrak'),
            ':phone'              => $data['phone']       ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Update data karyawan */
    public function update(int $id, array $data): bool
    {
        $fields = ['name=:name', 'email=:email', 'role=:role',
                   'department=:department', 'branch=:branch', 'position=:position', 'employment_status=:employment_status', 'phone=:phone'];
        $params = [
            ':id'                => $id,
            ':name'              => $data['name'],
            ':email'             => $data['email'],
            ':role'              => $data['role'],
            ':department'        => $data['department'] ?? null,
            ':branch'            => $data['branch'] ?? 'pusat',
            ':position'          => $data['position']   ?? null,
            ':employment_status' => $data['employment_status'] ?? ($data['role'] === 'karyawan_tetap' ? 'tetap' : 'kontrak'),
            ':phone'             => $data['phone']       ?? null,
        ];
        if (!empty($data['password'])) {
            $fields[] = 'password=:password';
            $params[':password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }
        $stmt = $this->pdo->prepare(
            'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id=:id'
        );
        return $stmt->execute($params);
    }

    /** Nonaktifkan / aktifkan karyawan */
    public function setActive(int $id, bool $active): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET is_active=:active WHERE id=:id');
        return $stmt->execute([':active' => (int) $active, ':id' => $id]);
    }

    /** Cek apakah employee_id sudah dipakai */
    public function employeeIdExists(string $employeeId, ?int $excludeId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM users WHERE employee_id = :eid';
        $params = [':eid' => $employeeId];
        if ($excludeId) { $sql .= ' AND id != :id'; $params[':id'] = $excludeId; }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Cek apakah email sudah dipakai */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql    = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $params = [':email' => $email];
        if ($excludeId) { $sql .= ' AND id != :id'; $params[':id'] = $excludeId; }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Jumlah karyawan aktif (opsional filter per cabang) */
    public function countActive(?string $branch = null): int
    {
        $where = "is_active = 1 AND role IN ('karyawan', 'karyawan_tetap')";
        $params = [];
        if (!empty($branch)) {
            $where .= " AND branch = :branch";
            $params[':branch'] = $branch;
        }
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Daftar departemen unik */
    public function getDepartments(): array
    {
        return $this->pdo->query(
            "SELECT DISTINCT department FROM users WHERE department IS NOT NULL ORDER BY department"
        )->fetchAll(PDO::FETCH_COLUMN);
    }
}
