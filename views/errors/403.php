<?php
if (!defined('APP_NAME')) exit;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>403 — Akses Ditolak</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/app.css">
</head>
<body>
<div class="login-page">
  <div class="login-card text-center">
    <div style="font-size:72px;line-height:1;margin-bottom:16px;color:var(--danger);opacity:.85;">
      <i class="bi bi-shield-x"></i>
    </div>
    <h2 style="font-size:48px;font-weight:900;color:var(--danger);margin-bottom:4px;">403</h2>
    <p style="font-size:16px;color:var(--text-secondary);margin-bottom:24px;">
      Akses Ditolak. Anda tidak memiliki hak akses ke halaman ini.
    </p>
    <a href="<?= APP_URL ?>/" class="btn btn-primary px-5">
      <i class="bi bi-house-door"></i> Kembali ke Halaman Utama
    </a>
  </div>
</div>
</body>
</html>
