<?php
/**
 * KDPMS Attendance System — AdminController
 * Menangani semua aksi admin dan HR.
 */
class AdminController
{
    private Attendance   $attModel;
    private User         $userModel;
    private LeaveRequest $lrModel;

    public function __construct(private PDO $pdo)
    {
        $this->attModel  = new Attendance($pdo);
        $this->userModel = new User($pdo);
        $this->lrModel   = new LeaveRequest($pdo);
    }

    // ── Dashboard ──────────────────────────────────────────

    public function dashboard(): void
    {
        requireRole(['admin', 'hr', 'ketua', 'manager']);
        $user       = currentUser();
        $userRole   = $user['role'];
        $today      = date('Y-m-d');

        // Tentukan branch berdasarkan role
        $selectedBranch = null;
        if (in_array($userRole, ['manager', 'hr'], true)) {
            $selectedBranch = $user['branch'] ?? 'pusat';
        } elseif (in_array($userRole, ['ketua', 'admin'], true)) {
            $b = trim($_GET['branch'] ?? '');
            if (in_array($b, ['pusat', 'cabang'], true)) {
                $selectedBranch = $b;
            }
        }

        $todayStats = $this->attModel->getTodayStats($today, $selectedBranch);
        $totalEmp   = $this->userModel->countActive($selectedBranch);
        $todayReq   = $this->lrModel->countToday($today, $selectedBranch);

        // Absensi hari ini (10 terbaru)
        $attFilters = ['date' => $today];
        if ($selectedBranch) {
            $attFilters['branch'] = $selectedBranch;
        }
        $todayRecords = $this->attModel->getAll($attFilters, 10, 0);

        // Pengajuan terbaru
        $reqFilters = [];
        if ($selectedBranch) {
            $reqFilters['branch'] = $selectedBranch;
        }
        $recentRequests = $this->lrModel->getAll($reqFilters, 5, 0);

        $flash = getFlash();
        include __DIR__ . '/../views/admin/dashboard.php';
    }

    // ── Absensi ────────────────────────────────────────────

    public function attendanceList(): void
    {
        requireRole(['admin', 'hr', 'ketua', 'manager']);
        $user     = currentUser();
        $userRole = $user['role'];

        $filterType = $_GET['filter_type'] ?? '';
        if (empty($filterType)) {
            $filterType = (!empty($_GET['start_date']) || !empty($_GET['end_date'])) ? 'range' : 'single';
        }

        $filters = [
            'filter_type' => $filterType,
            'user_id'     => (int) ($_GET['user_id']    ?? 0) ?: null,
            'department'  => trim($_GET['department'] ?? ''),
            'status'      => trim($_GET['status']     ?? ''),
        ];

        // Tentukan filter branch
        if (in_array($userRole, ['manager', 'hr'], true)) {
            $filters['branch'] = $user['branch'] ?? 'pusat';
        } elseif (in_array($userRole, ['ketua', 'admin'], true)) {
            $b = trim($_GET['branch'] ?? '');
            if (in_array($b, ['pusat', 'cabang'], true)) {
                $filters['branch'] = $b;
            }
        }

        if ($filterType === 'range') {
            $filters['start_date'] = trim($_GET['start_date'] ?? '');
            $filters['end_date']   = trim($_GET['end_date']   ?? '');
            // Default range jika kedua tanggal kosong saat membuka mode range:
            if (empty($filters['start_date']) && empty($filters['end_date'])) {
                $filters['start_date'] = date('Y-m-01');
                $filters['end_date']   = date('Y-m-d');
            }
        } else {
            // Mode 1 hari (single)
            if (isset($_GET['date'])) {
                $filters['date'] = trim($_GET['date']);
            } else {
                $filters['date'] = date('Y-m-d');
            }
        }

        if (!empty($_GET['month']) && !empty($_GET['year'])) {
            $filters['month'] = (int) $_GET['month'];
            $filters['year']  = (int) $_GET['year'];
            unset($filters['date'], $filters['start_date'], $filters['end_date']);
        }

        // Hapus filter kosong
        $activeFilters = array_filter($filters, function($v) {
            return $v !== null && $v !== '';
        });

        $page    = max(1, (int) ($_GET['pg'] ?? 1));
        $perPage = 25;
        $offset  = ($page - 1) * $perPage;
        $total   = $this->attModel->countAll($activeFilters);
        $records = $this->attModel->getAll($activeFilters, $perPage, $offset);
        $pages   = (int) ceil($total / $perPage);
        $depts   = $this->userModel->getDepartments();
        $users   = $this->userModel->getAll(true, $activeFilters['branch'] ?? null);

        $flash = getFlash();
        include __DIR__ . '/../views/admin/attendance_list.php';
    }

    public function attendanceEdit(): void
    {
        requireRole('admin');
        $id     = (int) ($_GET['id'] ?? 0);
        $record = $this->attModel->getById($id);

        if (!$record) {
            redirectWith(APP_URL . '/?p=admin.absensi', 'danger', 'Data absensi tidak ditemukan.');
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            $data = [
                'check_in_time'  => trim($_POST['check_in_time']  ?? ''),
                'check_out_time' => trim($_POST['check_out_time'] ?? ''),
                'status'         => trim($_POST['status']         ?? ''),
            ];
            $note = trim($_POST['correction_note'] ?? '');

            if (empty($note)) {
                $error = 'Catatan koreksi wajib diisi.';
            } else {
                $adminUser = currentUser();
                $this->attModel->correct($id, $data, $adminUser['id'], $note);
                redirectWith(APP_URL . '/?p=admin.absensi', 'success', 'Data absensi berhasil dikoreksi.');
            }
        }

        $record = $this->attModel->getById($id); // refresh
        include __DIR__ . '/../views/admin/attendance_edit.php';
    }

    // ── Pengajuan Keterangan ───────────────────────────────

    public function requestsList(): void
    {
        requireRole(['admin', 'hr', 'ketua', 'manager']);
        $user     = currentUser();
        $userRole = $user['role'];

        $filters = [
            'type'    => $_GET['type'] ?? '',
            'user_id' => (int) ($_GET['user_id'] ?? 0) ?: null,
        ];

        // Tentukan filter branch
        if (in_array($userRole, ['manager', 'hr'], true)) {
            $filters['branch'] = $user['branch'] ?? 'pusat';
        } elseif (in_array($userRole, ['ketua', 'admin'], true)) {
            $b = trim($_GET['branch'] ?? '');
            if (in_array($b, ['pusat', 'cabang'], true)) {
                $filters['branch'] = $b;
            }
        }

        if (!empty($_GET['month']) && !empty($_GET['year'])) {
            $filters['month'] = (int) $_GET['month'];
            $filters['year']  = (int) $_GET['year'];
        }
        $filters = array_filter($filters);

        $page    = max(1, (int) ($_GET['pg'] ?? 1));
        $perPage = 25;
        $offset  = ($page - 1) * $perPage;
        $total   = $this->lrModel->countAll($filters);
        $records = $this->lrModel->getAll($filters, $perPage, $offset);
        $pages   = (int) ceil($total / $perPage);
        $users   = $this->userModel->getAll(true, $filters['branch'] ?? null);

        include __DIR__ . '/../views/admin/requests_list.php';
    }

    // ── Manajemen Karyawan ─────────────────────────────────

    public function employees(): void
    {
        requireRole('admin');
        $error   = '';
        $editUser = null;

        // Tambah karyawan
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
            verifyCsrf();
            [$error] = $this->saveEmployee(null, $_POST);
            if (!$error) {
                redirectWith(APP_URL . '/?p=admin.karyawan', 'success', 'Karyawan berhasil ditambahkan.');
            }
        }

        // Update karyawan
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
            verifyCsrf();
            $editId = (int) ($_POST['user_id'] ?? $_POST['id'] ?? 0);
            [$error] = $this->saveEmployee($editId, $_POST);
            if (!$error) {
                redirectWith(APP_URL . '/?p=admin.karyawan', 'success', 'Data karyawan berhasil diperbarui.');
            }
            $editUser = $this->userModel->findById($editId);
        }

        // Toggle aktif/nonaktif (POST dari form modal/tabel)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
            verifyCsrf();
            $uid = (int) ($_POST['user_id'] ?? 0);
            $u   = $this->userModel->findById($uid);
            if ($u) {
                $this->userModel->setActive($uid, !$u['is_active']);
            }
            redirectWith(APP_URL . '/?p=admin.karyawan', 'success', 'Status karyawan berhasil diperbarui.');
        }

        // Toggle aktif/nonaktif (GET fallback)
        if (isset($_GET['toggle']) && isset($_GET['id'])) {
            requireRole('admin');
            $uid  = (int) $_GET['id'];
            $u    = $this->userModel->findById($uid);
            if ($u) {
                $this->userModel->setActive($uid, !$u['is_active']);
            }
            redirectWith(APP_URL . '/?p=admin.karyawan', 'success', 'Status karyawan diperbarui.');
        }

        // Edit: tampilkan form dengan data
        if (isset($_GET['edit'])) {
            $editUser = $this->userModel->findById((int) $_GET['edit']);
        }

        // Filter dan Pagination
        $filters = [
            'q'          => trim($_GET['q'] ?? ''),
            'department' => trim($_GET['department'] ?? ''),
            'status'     => trim($_GET['status'] ?? ''),
            'branch'     => trim($_GET['branch'] ?? ''),
        ];

        $page     = max(1, (int) ($_GET['pg'] ?? 1));
        $perPage  = 15;
        $offset   = ($page - 1) * $perPage;
        $total    = $this->userModel->countFiltered($filters);
        $employees = $this->userModel->getFiltered($filters, $perPage, $offset);
        $pages    = (int) ceil($total / $perPage);
        $depts    = $this->userModel->getDepartments();

        $flash = getFlash();
        include __DIR__ . '/../views/admin/employees.php';
    }

    // ── Hari Libur ─────────────────────────────────────────

    public function holidays(): void
    {
        requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $action = $_POST['action'] ?? '';

            if ($action === 'create' || $action === 'add') {
                $date = trim($_POST['date'] ?? '');
                $name = trim($_POST['name'] ?? '');
                if ($date && $name) {
                    $stmt = $this->pdo->prepare(
                        'INSERT IGNORE INTO holidays (date, name) VALUES (:date, :name)'
                    );
                    $stmt->execute([':date' => $date, ':name' => $name]);
                    redirectWith(APP_URL . '/?p=admin.hari-libur', 'success', 'Hari libur berhasil ditambahkan.');
                }
            }

            if ($action === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                $this->pdo->prepare('DELETE FROM holidays WHERE id=:id')->execute([':id' => $id]);
                redirectWith(APP_URL . '/?p=admin.hari-libur', 'success', 'Hari libur berhasil dihapus.');
            }
        }

        $year     = (int) ($_GET['year'] ?? date('Y'));
        $holidays = $this->pdo->prepare(
            'SELECT * FROM holidays WHERE YEAR(date)=:year ORDER BY date ASC'
        );
        $holidays->execute([':year' => $year]);
        $holidays = $holidays->fetchAll();
        $flash    = getFlash();
        include __DIR__ . '/../views/admin/holidays.php';
    }

    // ── Atur Jam Kerja (Datang & Pulang) ───────────────────

    public function workHours(): void
    {
        requireRole('admin');
        $settingModel = new Setting($this->pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            $start = trim($_POST['work_hour_start'] ?? '');
            $end   = trim($_POST['work_hour_end'] ?? '');

            // Validasi format jam HH:MM
            $timePattern = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';
            if (!preg_match($timePattern, $start) || !preg_match($timePattern, $end)) {
                redirectWith(APP_URL . '/?p=admin.jam-kerja', 'danger', 'Format jam tidak valid. Gunakan format JJ:MM (contoh: 08:00).');
            }

            if (strtotime($start) >= strtotime($end)) {
                redirectWith(APP_URL . '/?p=admin.jam-kerja', 'danger', 'Jam datang/masuk harus lebih awal dari jam pulang.');
            }

            $settingModel->set('work_hour_start', $start);
            $settingModel->set('work_hour_end', $end);

            redirectWith(APP_URL . '/?p=admin.jam-kerja', 'success', "Jam kerja berhasil diperbarui: Masuk pukul $start WIB, Pulang pukul $end WIB.");
        }

        $workHours = $settingModel->getWorkHours();
        $flash = getFlash();
        include __DIR__ . '/../views/admin/work_hours.php';
    }

    // ── Laporan ────────────────────────────────────────────

    public function reports(): void
    {
        requireRole(['admin', 'hr', 'ketua']);
        require_once __DIR__ . '/../helpers/export_helper.php';

        $month = (int) ($_GET['month'] ?? date('n'));
        $year  = (int) ($_GET['year']  ?? date('Y'));
        $dept  = $_GET['department'] ?? '';

        $data       = $this->attModel->getForExport($year, $month, $dept ?: null);
        $depts      = $this->userModel->getDepartments();
        $stats      = $this->attModel->getMonthStats($year, $month);
        $summary    = $this->attModel->getMonthlySummary($year, $month, $dept ?: null);
        $filterDept = $dept;

        $monthNames = ['','Januari','Februari','Maret','April','Mei','Juni',
                       'Juli','Agustus','September','Oktober','November','Desember'];
        $monthName  = ($monthNames[$month] ?? '') . ' ' . $year;

        // Ekspor CSV
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $filename = 'laporan_absensi_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv';
            exportToCSV($data, $filename);
        }

        // Ekspor PDF (print page)
        if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
            $title    = 'Laporan Absensi ' . ($dept ? "— $dept " : '') . $monthName;
            $period   = $monthName . ($dept ? " (Dept: $dept)" : '');
            echo generatePrintablePage($data, $title, $period);
            exit;
        }

        include __DIR__ . '/../views/admin/report.php';
    }

    // ── Private Helper ─────────────────────────────────────

    private function saveEmployee(?int $id, array $post): array
    {
        $role = trim($post['role'] ?? 'karyawan_tetap');
        $empStatus = trim($post['employment_status'] ?? '');
        if (empty($empStatus)) {
            $empStatus = ($role === 'karyawan_tetap') ? 'tetap' : 'kontrak';
        }

        $branch = trim($post['branch'] ?? 'pusat');
        if (!in_array($branch, ['pusat', 'cabang'], true)) {
            $branch = 'pusat';
        }

        $data = [
            'employee_id'        => trim($post['employee_id'] ?? ''),
            'name'               => trim($post['name']        ?? ''),
            'email'              => trim($post['email']       ?? ''),
            'password'           => trim($post['password']    ?? ''),
            'role'               => $role,
            'branch'             => $branch,
            'department'         => trim($post['department']  ?? ''),
            'position'           => trim($post['position']    ?? ''),
            'employment_status'  => $empStatus,
            'phone'              => trim($post['phone']       ?? ''),
        ];

        $errors = [];
        if (empty($data['employee_id'])) $errors[] = 'Kode karyawan wajib diisi.';
        if (empty($data['name']))        $errors[] = 'Nama wajib diisi.';
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL))
            $errors[] = 'Email tidak valid.';
        if (!$id && empty($data['password'])) $errors[] = 'Password wajib diisi untuk karyawan baru.';
        if (!in_array($data['role'], ['karyawan_tetap', 'karyawan', 'manager', 'ketua', 'hr', 'admin'])) $errors[] = 'Role tidak valid.';

        if (!empty($errors)) return [implode('<br>', $errors)];

        if ($this->userModel->emailExists($data['email'], $id)) {
            return ['Email sudah digunakan oleh karyawan lain.'];
        }

        if ($id) {
            $this->userModel->update($id, $data);
        } else {
            $this->userModel->create($data);
        }

        return [null]; // sukses
    }
}
