<?php
/**
 * KDPMS Attendance System — AttendanceController
 */
class AttendanceController
{
    private Attendance $attModel;
    private User       $userModel;

    public function __construct(private PDO $pdo)
    {
        $this->attModel  = new Attendance($pdo);
        $this->userModel = new User($pdo);
    }

    /** Dashboard karyawan */
    public function dashboard(): void
    {
        requireRole('karyawan');
        $user  = currentUser();
        $today = date('Y-m-d');

        $record   = $this->attModel->getTodayRecord($user['id'], $today);
        $requests = (new LeaveRequest($this->pdo))->getByUser($user['id'], 5);
        $month    = (int) date('n');
        $year     = (int) date('Y');
        $history  = $this->attModel->getByUserMonth($user['id'], $year, $month);

        // Statistik bulan ini
        $stats = [
            'hadir'    => 0,
            'terlambat' => 0,
            'pulang_awal' => 0,
            'terlambat_pulang_awal' => 0,
            'alpha'    => 0,
        ];
        foreach ($history as $h) {
            if (isset($stats[$h['status']])) $stats[$h['status']]++;
        }

        $flash = getFlash();
        include __DIR__ . '/../views/employee/dashboard.php';
    }

    /** Halaman absensi (kamera + GPS) */
    public function attendance(): void
    {
        requireRole('karyawan');
        $user  = currentUser();
        $today = date('Y-m-d');

        // Cek hari libur
        $isHoliday = $this->attModel->isHoliday($today);
        $record    = $this->attModel->getTodayRecord($user['id'], $today);
        $workHours = (new Setting($this->pdo))->getWorkHours();

        include __DIR__ . '/../views/employee/attendance.php';
    }

    /** Proses submit check-in (AJAX POST) */
    public function processCheckIn(): void
    {
        requireRole('karyawan');
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
            exit;
        }

        verifyCsrf();

        $user  = currentUser();
        $today = date('Y-m-d');
        $now   = date('H:i:s');

        // Cek sudah check-in
        if ($this->attModel->hasCheckedIn($user['id'], $today)) {
            echo json_encode(['success' => false, 'message' => 'Anda sudah melakukan absensi masuk hari ini.']);
            exit;
        }

        // Cek hari libur
        if ($this->attModel->isHoliday($today)) {
            echo json_encode(['success' => false, 'message' => 'Hari ini adalah hari libur nasional.']);
            exit;
        }

        // Proses foto
        $photoName = $this->processPhoto('check_in');
        if ($photoName === false) {
            echo json_encode(['success' => false, 'message' => 'Gagal memproses foto. Pastikan kamera berfungsi.']);
            exit;
        }

        // GPS (opsional, hanya dicatat)
        $lat = isset($_POST['lat']) && is_numeric($_POST['lat']) ? (float) $_POST['lat'] : null;
        $lng = isset($_POST['lng']) && is_numeric($_POST['lng']) ? (float) $_POST['lng'] : null;

        $this->attModel->saveCheckIn($user['id'], $today, $now, $lat, $lng, $photoName);

        $hours       = (new Setting($this->pdo))->getWorkHours();
        $status      = strtotime($now) > strtotime($hours['start']) ? 'terlambat' : 'hadir';
        $statusLabel = $status === 'terlambat' ? 'Terlambat' : 'Tepat Waktu';

        echo json_encode([
            'success' => true,
            'message' => 'Absensi masuk berhasil dicatat.',
            'time'    => date('H:i', strtotime($now)),
            'status'  => $statusLabel,
        ]);
        exit;
    }

    /** Proses submit check-out (AJAX POST) */
    public function processCheckOut(): void
    {
        requireRole('karyawan');
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
            exit;
        }

        verifyCsrf();

        $user  = currentUser();
        $today = date('Y-m-d');
        $now   = date('H:i:s');

        if (!$this->attModel->hasCheckedIn($user['id'], $today)) {
            echo json_encode(['success' => false, 'message' => 'Anda belum melakukan absensi masuk hari ini.']);
            exit;
        }

        if ($this->attModel->hasCheckedOut($user['id'], $today)) {
            echo json_encode(['success' => false, 'message' => 'Anda sudah melakukan absensi pulang hari ini.']);
            exit;
        }

        $photoName = $this->processPhoto('check_out');
        if ($photoName === false) {
            echo json_encode(['success' => false, 'message' => 'Gagal memproses foto.']);
            exit;
        }

        $lat = isset($_POST['lat']) && is_numeric($_POST['lat']) ? (float) $_POST['lat'] : null;
        $lng = isset($_POST['lng']) && is_numeric($_POST['lng']) ? (float) $_POST['lng'] : null;

        $this->attModel->saveCheckOut($user['id'], $today, $now, $lat, $lng, $photoName);

        echo json_encode([
            'success' => true,
            'message' => 'Absensi pulang berhasil dicatat.',
            'time'    => date('H:i', strtotime($now)),
        ]);
        exit;
    }

    /** Halaman riwayat absensi karyawan */
    public function history(): void
    {
        requireRole('karyawan');
        $user  = currentUser();
        $month = (int) ($_GET['month'] ?? date('n'));
        $year  = (int) ($_GET['year']  ?? date('Y'));

        // Batasi range
        if ($month < 1 || $month > 12) $month = (int) date('n');
        if ($year < 2020 || $year > 2030) $year = (int) date('Y');

        $records = $this->attModel->getByUserMonth($user['id'], $year, $month);
        include __DIR__ . '/../views/employee/history.php';
    }

    // ── Private helpers ────────────────────────────────────

    /**
     * Proses foto dari POST (base64 atau file upload).
     * Return nama file atau false jika gagal.
     */
    private function processPhoto(string $prefix): string|false
    {
        $uploadDir = UPLOAD_DIR;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $user = currentUser();
        $uid  = $user['id'] ?? 0;

        // Terima base64 dari kamera browser
        if (!empty($_POST['photo_data'])) {
            $base64 = $_POST['photo_data'];
            // Hapus prefix data URL jika ada
            if (str_contains($base64, ',')) {
                $base64 = explode(',', $base64, 2)[1];
            }
            $imgData = base64_decode($base64);
            if (!$imgData) return false;

            $filename = $uid . '_' . $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.jpg';
            $path     = $uploadDir . $filename;

            // Re-encode via GD jika aktif
            if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
                $img = @imagecreatefromstring($imgData);
                if ($img) {
                    imagejpeg($img, $path, 85);
                    imagedestroy($img);
                    return $filename;
                }
            }

            // Fallback simpan langsung jika GD belum aktif
            if (file_put_contents($path, $imgData) !== false) {
                return $filename;
            }
            return false;
        }

        // Fallback: file upload biasa (<input type="file">)
        if (!empty($_FILES['photo']['tmp_name'])) {
            $file = $_FILES['photo'];

            if ($file['error'] !== UPLOAD_ERR_OK) return false;
            if ($file['size'] > UPLOAD_MAX_SIZE)   return false;

            // Validasi MIME via finfo jika tersedia
            if (class_exists('finfo')) {
                $finfo    = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);
                if (!in_array($mimeType, UPLOAD_ALLOWED, true)) return false;
            }

            $filename = $uid . '_' . $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.jpg';
            $path     = $uploadDir . $filename;

            // Re-encode via GD jika aktif
            if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
                $img = @imagecreatefromstring(file_get_contents($file['tmp_name']));
                if ($img) {
                    imagejpeg($img, $path, 85);
                    imagedestroy($img);
                    return $filename;
                }
            }

            // Fallback move upload jika GD belum aktif
            if (move_uploaded_file($file['tmp_name'], $path)) {
                return $filename;
            }
            return false;
        }

        return false;
    }
}
