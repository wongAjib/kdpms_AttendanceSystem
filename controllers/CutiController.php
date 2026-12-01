<?php
/**
 * KDPMS Attendance System — CutiController
 * Menangani pengajuan cuti tahunan karyawan tetap dan alur persetujuan bertingkat (Manager -> Ketua).
 */
class CutiController
{
    private CutiRequest $cutiModel;
    private User        $userModel;

    public function __construct(private PDO $pdo)
    {
        $this->cutiModel = new CutiRequest($pdo);
        $this->userModel = new User($pdo);
    }

    /**
     * Halaman form pengajuan cuti dan riwayat cuti karyawan.
     */
    public function employeeForm(): void
    {
        requireLogin();
        $user = currentUser();

        // Ambil info lengkap user dari database untuk memastikan status kepegawaian terkini
        $userDetail = $this->userModel->findById($user['id']);
        $employmentStatus = $userDetail['employment_status'] ?? 'tetap';
        $isManager = ($user['role'] === 'manager');
        $isPermanent = ($employmentStatus === 'tetap' || $isManager);

        $quotaInfo = $this->cutiModel->getQuotaInfo($user['id']);
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            if (!$isPermanent) {
                redirectWith(APP_URL . '/?p=cuti', 'danger', 'Pengajuan cuti tahunan hanya berlaku untuk Karyawan Tetap dan Manager.');
            }

            $startDate = trim($_POST['start_date'] ?? '');
            $endDate   = trim($_POST['end_date'] ?? '');
            $reason    = trim($_POST['reason'] ?? '');

            $errors = [];
            if (empty($startDate)) $errors[] = 'Tanggal mulai cuti wajib diisi.';
            if (empty($endDate))   $errors[] = 'Tanggal selesai cuti wajib diisi.';
            if (empty($reason))    $errors[] = 'Alasan cuti wajib diisi.';
            if (strlen($reason) < 10) $errors[] = 'Alasan cuti terlalu singkat (minimal 10 karakter).';

            if (!empty($startDate) && !empty($endDate)) {
                if ($startDate > $endDate) {
                    $errors[] = 'Tanggal selesai cuti tidak boleh mendahului tanggal mulai.';
                }
                if ($startDate < date('Y-m-d')) {
                    $errors[] = 'Tanggal cuti tidak boleh di masa lampau.';
                }

                $daysCount = $this->cutiModel->calculateWorkingDays($startDate, $endDate);
                if ($daysCount <= 0) {
                    $errors[] = 'Durasi cuti tidak valid (hanya memilih hari libur/akhir pekan).';
                } elseif ($daysCount > $quotaInfo['remaining']) {
                    $errors[] = "Jumlah cuti yang diajukan ({$daysCount} hari) melebihi sisa kuota Anda ({$quotaInfo['remaining']} hari).";
                }
            }

            if (empty($errors)) {
                $initialStatus = $isManager ? 'menunggu_ketua' : 'menunggu_manager';
                $this->cutiModel->create($user['id'], $startDate, $endDate, $daysCount, $reason, $initialStatus);

                $msg = $isManager
                    ? 'Pengajuan cuti berhasil dikirim! Sebagai Manager, pengajuan Anda langsung diteruskan ke Ketua untuk persetujuan akhir.'
                    : 'Pengajuan cuti berhasil dikirim! Menunggu diketahui oleh Manager.';

                redirectWith(APP_URL . '/?p=cuti', 'success', $msg);
            } else {
                $error = implode('<br>', $errors);
            }
        }

        $history = $this->cutiModel->getByUser($user['id']);
        $flash = getFlash();

        include __DIR__ . '/../views/employee/cuti_form.php';
    }

    /**
     * Dashboard ringkas untuk Manager.
     */
    public function managerDashboard(): void
    {
        $this->managerList();
    }

    /**
     * Halaman verifikasi cuti oleh Manager.
     */
    public function managerList(): void
    {
        requireRole(['manager', 'admin']);
        $user = currentUser();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $action = $_POST['action'] ?? '';
            $cutiId = (int) ($_POST['cuti_id'] ?? 0);
            $note   = trim($_POST['note'] ?? '');

            if ($action === 'approve') {
                $this->cutiModel->approveByManager($cutiId, $user['id'], $note ?: null);
                redirectWith(APP_URL . '/?p=manager.cuti', 'success', 'Pengajuan cuti telah diketahui dan berhasil diteruskan ke Ketua.');
            } elseif ($action === 'reject') {
                if (empty($note)) {
                    redirectWith(APP_URL . '/?p=manager.cuti', 'danger', 'Alasan penolakan wajib diisi.');
                }
                $this->cutiModel->rejectByManager($cutiId, $user['id'], $note);
                redirectWith(APP_URL . '/?p=manager.cuti', 'success', 'Pengajuan cuti telah ditolak.');
            }
        }

        $branch = ($user['role'] === 'manager') ? ($user['branch'] ?? 'pusat') : null;
        $pending = $this->cutiModel->getPendingForManager($branch);
        $flash = getFlash();

        include __DIR__ . '/../views/manager/cuti_list.php';
    }

    /**
     * Halaman persetujuan akhir cuti oleh Ketua.
     */
    public function ketuaApproval(): void
    {
        requireRole(['ketua', 'admin']);
        $user = currentUser();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();
            $action = $_POST['action'] ?? '';
            $cutiId = (int) ($_POST['cuti_id'] ?? 0);
            $note   = trim($_POST['note'] ?? '');

            if ($action === 'approve') {
                $this->cutiModel->approveByKetua($cutiId, $user['id'], $note ?: null);
                redirectWith(APP_URL . '/?p=ketua.cuti', 'success', 'Pengajuan cuti telah resmi disetujui.');
            } elseif ($action === 'reject') {
                if (empty($note)) {
                    redirectWith(APP_URL . '/?p=ketua.cuti', 'danger', 'Alasan penolakan wajib diisi.');
                }
                $this->cutiModel->rejectByKetua($cutiId, $user['id'], $note);
                redirectWith(APP_URL . '/?p=ketua.cuti', 'success', 'Pengajuan cuti telah ditolak.');
            }
        }

        $branchFilter = trim($_GET['branch'] ?? '');
        $branchParam = in_array($branchFilter, ['pusat', 'cabang'], true) ? $branchFilter : null;
        $pending = $this->cutiModel->getPendingForKetua($branchParam);
        $flash = getFlash();

        include __DIR__ . '/../views/ketua/cuti_approval.php';
    }

    /**
     * Monitoring seluruh data cuti karyawan (Admin & HR).
     */
    public function adminList(): void
    {
        requireRole(['admin', 'hr']);
        $user = currentUser();

        $filters = [
            'status'  => $_GET['status'] ?? '',
            'user_id' => (int) ($_GET['user_id'] ?? 0) ?: null,
            'year'    => (int) ($_GET['year'] ?? date('Y')),
        ];

        if ($user['role'] === 'hr') {
            $filters['branch'] = $user['branch'] ?? 'pusat';
        } elseif (!empty($_GET['branch']) && in_array($_GET['branch'], ['pusat', 'cabang'], true)) {
            $filters['branch'] = $_GET['branch'];
        }

        $filters = array_filter($filters);

        $page    = max(1, (int) ($_GET['pg'] ?? 1));
        $perPage = 25;
        $offset  = ($page - 1) * $perPage;
        $total   = $this->cutiModel->countAll($filters);
        $records = $this->cutiModel->getAll($filters, $perPage, $offset);
        $pages   = (int) ceil($total / $perPage);
        $users   = $this->userModel->getAll(true, $filters['branch'] ?? null);
        $flash   = getFlash();

        include __DIR__ . '/../views/admin/cuti_list.php';
    }
}
