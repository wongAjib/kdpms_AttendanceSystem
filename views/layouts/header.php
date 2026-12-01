<?php
/**
 * Layout Header — KDPMS Attendance System
 * Variabel yang harus tersedia sebelum include:
 *   $pageTitle (string) — judul halaman
 */
if (!defined('APP_NAME')) exit;

$user    = currentUser();
$isAdmin = isAdminOrHR();

$userRole = $user['role'] ?? 'karyawan';

if (in_array($userRole, ['karyawan', 'karyawan_tetap'], true)) {
    $navMenu = [
        ['p' => 'dashboard',  'icon' => 'bi-house-door',        'label' => 'Dashboard'],
        ['p' => 'absensi',    'icon' => 'bi-camera',             'label' => 'Absensi'],
        ['p' => 'riwayat',   'icon' => 'bi-clock-history',      'label' => 'Riwayat Absensi'],
        ['p' => 'keterangan', 'icon' => 'bi-file-earmark-text',   'label' => 'Pengajuan Keterangan'],
        ['p' => 'cuti',       'icon' => 'bi-calendar2-range',    'label' => 'Pengajuan Cuti'],
    ];
} elseif ($userRole === 'manager') {
    $navMenu = [
        ['p' => 'admin.dashboard',   'icon' => 'bi-speedometer2',       'label' => 'Dashboard'],
        ['p' => 'absensi',           'icon' => 'bi-camera',             'label' => 'Absensi'],
        ['p' => 'riwayat',           'icon' => 'bi-clock-history',      'label' => 'Riwayat Absensi'],
        ['p' => 'cuti',              'icon' => 'bi-calendar2-range',     'label' => 'Pengajuan Cuti'],
        ['type' => 'divider',        'title' => 'MANAJEMEN & VERIFIKASI'],
        ['p' => 'admin.absensi',     'icon' => 'bi-calendar-check',     'label' => 'Data Absensi'],
        ['p' => 'admin.keterangan',  'icon' => 'bi-file-earmark-text',   'label' => 'Pengajuan Keterangan'],
        ['p' => 'manager.cuti',      'icon' => 'bi-calendar2-check',     'label' => 'Verifikasi Cuti'],
    ];
} elseif ($userRole === 'ketua') {
    // Tampilan persis seperti HR + fitur persetujuan akhir pengajuan cuti
    $navMenu = [
        ['p' => 'admin.dashboard',   'icon' => 'bi-speedometer2',     'label' => 'Dashboard'],
        ['p' => 'admin.absensi',     'icon' => 'bi-calendar-check',   'label' => 'Data Absensi'],
        ['p' => 'admin.keterangan',  'icon' => 'bi-file-earmark-text', 'label' => 'Pengajuan Keterangan'],
        ['p' => 'ketua.cuti',        'icon' => 'bi-shield-check',     'label' => 'Persetujuan Cuti'],
        ['p' => 'admin.laporan',     'icon' => 'bi-bar-chart-line',    'label' => 'Laporan'],
    ];
} else {
    // HR & Admin
    $navMenu = [
        ['p' => 'admin.dashboard',   'icon' => 'bi-speedometer2',     'label' => 'Dashboard'],
        ['p' => 'admin.absensi',     'icon' => 'bi-calendar-check',   'label' => 'Data Absensi'],
        ['p' => 'admin.keterangan',  'icon' => 'bi-file-earmark-text', 'label' => 'Pengajuan Keterangan'],
        ['p' => 'admin.cuti',        'icon' => 'bi-calendar2-range',   'label' => 'Data Cuti'],
        ['p' => 'admin.laporan',     'icon' => 'bi-bar-chart-line',    'label' => 'Laporan'],
        'divider',
        ['p' => 'admin.karyawan',    'icon' => 'bi-people',            'label' => 'Manajemen Karyawan', 'admin_only' => true],
        ['p' => 'admin.hari-libur',  'icon' => 'bi-calendar-x',        'label' => 'Hari Libur', 'admin_only' => true],
        ['p' => 'admin.jam-kerja',   'icon' => 'bi-clock',             'label' => 'Atur Jam Kerja', 'admin_only' => true],
    ];
}

$roleLabel = [
    'karyawan_tetap' => 'Karyawan Tetap',
    'karyawan'       => 'Karyawan',
    'manager'        => 'Manager',
    'ketua'          => 'Ketua',
    'hr'             => 'HR',
    'admin'          => 'Administrator'
];
$initials  = mb_strtoupper(mb_substr($user['name'], 0, 1)) . (mb_substr($user['name'], mb_strpos($user['name'], ' ') + 1, 1) ?: '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="KDPMS Attendance System — Sistem Absensi Alternatif Karyawan">
  <meta name="robots" content="noindex, nofollow">
  <title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> — <?= APP_NAME ?></title>

  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- App CSS -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📋</text></svg>">
</head>
<body>

<div class="app-wrapper">

  <!-- Sidebar Backdrop (mobile) -->
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="brand-icon"><i class="bi bi-calendar2-check"></i></div>
      <div class="brand-text">
        <h6>KDPMS</h6>
        <span>Attendance System</span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <?php if (!in_array($userRole, ['karyawan', 'karyawan_tetap'], true)): ?>
        <p class="nav-section-title">MENU UTAMA</p>
      <?php endif; ?>

      <?php
      $currentP = $_GET['p'] ?? (in_array($userRole, ['karyawan', 'karyawan_tetap'], true) ? 'dashboard' : 'admin.dashboard');
      ?>
      <?php foreach ($navMenu as $item): ?>
        <?php if ($item === 'divider'): ?>
          <p class="nav-section-title mt-2">PENGATURAN</p>
        <?php elseif (is_array($item) && ($item['type'] ?? '') === 'divider'): ?>
          <p class="nav-section-title mt-2"><?= htmlspecialchars($item['title'] ?? 'MENU') ?></p>
        <?php elseif (!isset($item['admin_only']) || isAdmin()): ?>
          <a href="<?= APP_URL ?>/?p=<?= $item['p'] ?>" class="nav-link <?= ($currentP === $item['p']) ? 'active' : '' ?>">
            <i class="bi <?= $item['icon'] ?>"></i>
            <span><?= $item['label'] ?></span>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user">
        <div class="avatar"><?= htmlspecialchars($initials) ?></div>
        <div class="user-info" style="min-width:0;">
          <h6 class="text-truncate"><?= htmlspecialchars($user['name']) ?></h6>
          <span>
            <?= $roleLabel[$user['role']] ?? $user['role'] ?>
            <?php if ($user['role'] !== 'ketua' && !empty($user['branch'])): ?>
              &bull; <?= ucfirst($user['branch']) ?>
            <?php elseif ($user['role'] === 'ketua'): ?>
              &bull; Semua Kantor
            <?php endif; ?>
          </span>
        </div>
        <a href="<?= APP_URL ?>/?p=logout" class="ms-auto" title="Logout"
           style="color:rgba(148,163,184,.7);font-size:16px;"
           data-confirm="Yakin ingin keluar?">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </aside>

  <!-- Main Content -->
  <div class="main-content">
    <!-- Topbar -->
    <div class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
          <i class="bi bi-list"></i>
        </button>
        <h1 class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
      </div>
      <div class="topbar-right">
        <span class="d-none d-md-block" style="font-size:13px;color:var(--text-secondary);">
          <i class="bi bi-clock me-1"></i><?= date('d M Y') ?>
        </span>
        <a href="<?= APP_URL ?>/?p=logout" class="btn btn-outline-primary btn-sm d-none d-md-flex"
           data-confirm="Yakin ingin keluar?">
          <i class="bi bi-box-arrow-right"></i> Logout
        </a>
      </div>
    </div>

    <!-- Page Content -->
    <div class="page-content">
