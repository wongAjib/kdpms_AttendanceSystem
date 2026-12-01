<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Masuk';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Login KDPMS Attendance System">
  <title>Masuk — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
</head>
<body>

<div class="login-page">

  <div class="login-card">

    <!-- Logo -->
    <div class="login-logo">
      <i class="bi bi-calendar2-check"></i>
    </div>

    <h1>KDPMS</h1>
    <p class="login-sub">Attendance System — Sistem Absensi Karyawan</p>

    <!-- Flash messages -->
    <?php if (!empty($msg)): ?>
      <?php if ($msg === 'session_expired'): ?>
        <div class="alert alert-warning mb-3 alert-auto-dismiss">
          <i class="bi bi-clock"></i> Sesi Anda telah berakhir. Silakan login kembali.
        </div>
      <?php elseif ($msg === 'logged_out'): ?>
        <div class="alert alert-info mb-3 alert-auto-dismiss">
          <i class="bi bi-check-circle"></i> Anda berhasil keluar.
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <!-- Error -->
    <?php if (!empty($error)): ?>
      <div class="alert alert-danger mb-3">
        <i class="bi bi-x-circle"></i>
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <!-- Form Login -->
    <form method="POST" action="<?= APP_URL ?>/?p=login" id="loginForm" novalidate>
      <?= csrfField() ?>

      <div class="mb-3">
        <label for="login" class="form-label">NIP / Email</label>
        <div class="input-group">
          <span class="input-group-text" style="background:var(--bg);border-color:var(--border);">
            <i class="bi bi-person" style="color:var(--text-secondary);"></i>
          </span>
          <input type="text" class="form-control" id="login" name="login"
                 placeholder="Masukkan NIP atau Email"
                 value="<?= htmlspecialchars($_POST['login'] ?? '') ?>"
                 required autocomplete="username" autofocus>
        </div>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label">Password</label>
        <div class="input-group">
          <span class="input-group-text" style="background:var(--bg);border-color:var(--border);">
            <i class="bi bi-lock" style="color:var(--text-secondary);"></i>
          </span>
          <input type="password" class="form-control" id="password" name="password"
                 placeholder="Masukkan password"
                 required autocomplete="current-password">
          <button type="button" class="input-group-text" id="togglePwd"
                  style="background:var(--bg);border-color:var(--border);cursor:pointer;"
                  title="Tampilkan/sembunyikan password">
            <i class="bi bi-eye" id="togglePwdIcon" style="color:var(--text-secondary);"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2" id="loginBtn">
        <i class="bi bi-box-arrow-in-right"></i> Masuk
      </button>
    </form>

    <p class="text-center mt-4 mb-0" style="font-size:12px;color:var(--text-muted);">
     &copy; <?= date('Y') ?> &mdash; Developed by Razib. All Rights Reserved
    </p>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Toggle password visibility
  document.getElementById('togglePwd').addEventListener('click', function () {
    const pwd  = document.getElementById('password');
    const icon = document.getElementById('togglePwdIcon');
    if (pwd.type === 'password') {
      pwd.type = 'text';
      icon.className = 'bi bi-eye-slash';
    } else {
      pwd.type = 'password';
      icon.className = 'bi bi-eye';
    }
  });

  // Auto dismiss alerts
  document.querySelectorAll('.alert-auto-dismiss').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, 4000);
  });

  // Login button loading state
  document.getElementById('loginForm').addEventListener('submit', function () {
    const btn = document.getElementById('loginBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Memverifikasi...';
  });
</script>
</body>
</html>
