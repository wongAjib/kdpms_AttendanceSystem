<?php
/**
 * KDPMS Attendance System — RequestController
 * Menangani pengajuan keterangan keterlambatan & pulang awal.
 */
class RequestController
{
    public function __construct(private PDO $pdo) {}

    /** Tampilkan & proses form pengajuan */
    public function form(): void
    {
        requireRole('karyawan');
        $user  = currentUser();
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            $date   = trim($_POST['date']   ?? '');
            $type   = trim($_POST['type']   ?? '');
            $reason = trim($_POST['reason'] ?? '');

            // Validasi
            $errors = [];
            if (empty($date))                                 $errors[] = 'Tanggal wajib diisi.';
            if (!in_array($type, ['terlambat', 'pulang_awal'])) $errors[] = 'Jenis keterangan tidak valid.';
            if (empty($reason))                               $errors[] = 'Alasan wajib diisi.';
            if (strlen($reason) < 10)                         $errors[] = 'Alasan terlalu singkat (min. 10 karakter).';
            if (!empty($date) && strtotime($date) > time())  $errors[] = 'Tanggal tidak boleh di masa depan.';

            if (empty($errors)) {
                $lrModel = new LeaveRequest($this->pdo);

                // Cek duplikat
                if ($lrModel->exists($user['id'], $date, $type)) {
                    $errors[] = 'Anda sudah mengajukan keterangan ' . ($type === 'terlambat' ? 'keterlambatan' : 'pulang awal') . ' untuk tanggal tersebut.';
                }
            }

            if (empty($errors)) {
                $lrModel = $lrModel ?? new LeaveRequest($this->pdo);
                $lrModel->create($user['id'], $date, $type, $reason);
                redirectWith(APP_URL . '/?p=keterangan', 'success', 'Pengajuan keterangan berhasil dicatat.');
            }

            $error = implode('<br>', $errors);
        }

        $lrModel  = new LeaveRequest($this->pdo);
        $requests = $lrModel->getByUser($user['id'], 20);
        $flash    = getFlash();
        include __DIR__ . '/../views/employee/request_form.php';
    }
}
