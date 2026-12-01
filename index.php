<?php
/**
 * KDPMS Attendance System — Front Controller
 * Semua request masuk melalui file ini.
 */

// ── Bootstrap ─────────────────────────────────────────────
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/auth_helper.php';
require_once __DIR__ . '/helpers/csrf_helper.php';

startSecureSession();

$pdo = createPDO();

// ── Load Models ────────────────────────────────────────────
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Attendance.php';
require_once __DIR__ . '/models/LeaveRequest.php';
require_once __DIR__ . '/models/CutiRequest.php';
require_once __DIR__ . '/models/Setting.php';

// ── Routing ────────────────────────────────────────────────
$page = $_GET['p'] ?? 'login';

// Sanitasi page parameter (hanya huruf, angka, titik, strip)
if (!preg_match('/^[a-z0-9.\-]+$/', $page)) {
    $page = 'login';
}

switch ($page) {

    // ── Auth ─────────────────────────────────────────────
    case 'login':
        require_once __DIR__ . '/controllers/AuthController.php';
        (new AuthController($pdo))->login();
        break;

    case 'logout':
        require_once __DIR__ . '/controllers/AuthController.php';
        (new AuthController($pdo))->logout();
        break;

    // ── Karyawan ─────────────────────────────────────────
    case 'dashboard':
        require_once __DIR__ . '/controllers/AttendanceController.php';
        (new AttendanceController($pdo))->dashboard();
        break;

    case 'absensi':
        require_once __DIR__ . '/controllers/AttendanceController.php';
        (new AttendanceController($pdo))->attendance();
        break;

    case 'absensi.checkin':
        require_once __DIR__ . '/controllers/AttendanceController.php';
        (new AttendanceController($pdo))->processCheckIn();
        break;

    case 'absensi.checkout':
        require_once __DIR__ . '/controllers/AttendanceController.php';
        (new AttendanceController($pdo))->processCheckOut();
        break;

    case 'riwayat':
        require_once __DIR__ . '/controllers/AttendanceController.php';
        (new AttendanceController($pdo))->history();
        break;

    case 'keterangan':
        require_once __DIR__ . '/controllers/RequestController.php';
        (new RequestController($pdo))->form();
        break;

    case 'cuti':
        require_once __DIR__ . '/controllers/CutiController.php';
        (new CutiController($pdo))->employeeForm();
        break;

    // ── Manager ──────────────────────────────────────────
    case 'manager.dashboard':
    case 'manager.cuti':
        require_once __DIR__ . '/controllers/CutiController.php';
        (new CutiController($pdo))->managerList();
        break;

    // ── Ketua ────────────────────────────────────────────
    case 'ketua.dashboard':
    case 'ketua.cuti':
        require_once __DIR__ . '/controllers/CutiController.php';
        (new CutiController($pdo))->ketuaApproval();
        break;

    // ── Admin & HR ───────────────────────────────────────
    case 'admin.dashboard':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->dashboard();
        break;

    case 'admin.absensi':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->attendanceList();
        break;

    case 'admin.absensi.edit':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->attendanceEdit();
        break;

    case 'admin.keterangan':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->requestsList();
        break;

    case 'admin.cuti':
        require_once __DIR__ . '/controllers/CutiController.php';
        (new CutiController($pdo))->adminList();
        break;

    case 'admin.karyawan':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->employees();
        break;

    case 'admin.hari-libur':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->holidays();
        break;

    case 'admin.jam-kerja':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->workHours();
        break;

    case 'admin.laporan':
        require_once __DIR__ . '/controllers/AdminController.php';
        (new AdminController($pdo))->reports();
        break;

    // ── Serve foto (aman, perlu login) ───────────────────
    case 'foto':
        require_once __DIR__ . '/serve_photo.php';
        break;

    // ── 404 ──────────────────────────────────────────────
    default:
        http_response_code(404);
        include __DIR__ . '/views/errors/404.php';
        break;
}
