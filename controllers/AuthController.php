<?php
/**
 * KDPMS Attendance System — AuthController
 */
class AuthController
{
    public function __construct(private PDO $pdo) {}

    /** Tampilkan & proses form login */
    public function login(): void
    {
        // Kalau sudah login, redirect ke dashboard
        if (isLoggedIn()) {
            $this->redirectDashboard();
        }

        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrf();

            $loginInput = trim($_POST['login']    ?? '');
            $password   = trim($_POST['password'] ?? '');

            if (empty($loginInput) || empty($password)) {
                $error = 'NIP/Email dan password wajib diisi.';
            } else {
                $userModel = new User($this->pdo);
                $user = $userModel->findByLogin($loginInput);

                if ($user && password_verify($password, $user['password'])) {
                    loginUser($user);
                    $this->redirectDashboard();
                } else {
                    // Pesan generik (tidak bocorkan info akun)
                    $error = 'NIP/Email atau password salah. Periksa kembali dan coba lagi.';
                }
            }
        }

        // Tampilkan pesan session expired jika ada
        $msg = $_GET['msg'] ?? '';
        include __DIR__ . '/../views/auth/login.php';
    }

    /** Logout */
    public function logout(): void
    {
        logoutUser();
        header('Location: ' . APP_URL . '/?p=login&msg=logged_out');
        exit;
    }

    /** Redirect ke dashboard sesuai role */
    private function redirectDashboard(): void
    {
        $role = $_SESSION['user_role'] ?? 'karyawan';
        if (in_array($role, ['karyawan', 'karyawan_tetap'], true)) {
            header('Location: ' . APP_URL . '/?p=dashboard');
        } else {
            // manager, ketua, hr, admin
            header('Location: ' . APP_URL . '/?p=admin.dashboard');
        }
        exit;
    }
}
