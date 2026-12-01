<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Absensi';
$mode = $_GET['mode'] ?? ($record && $record['check_in_time'] && !$record['check_out_time'] ? 'checkout' : 'checkin');
include __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
  <div>
    <div class="section-title">
      <?= $mode === 'checkin' ? '📸 Absensi Masuk' : '🏠 Absensi Pulang' ?>
    </div>
    <p class="section-sub mb-0">
      <?= $mode === 'checkin'
        ? 'Aktifkan kamera, ambil foto selfie, dan kirim absensi masuk Anda.'
        : 'Aktifkan kamera, ambil foto selfie, dan kirim absensi pulang Anda.' ?>
    </p>
  </div>
  <?php if (!empty($workHours)): ?>
    <div>
      <span class="badge bg-light text-dark border px-3 py-2" style="font-size:12.5px;">
        <i class="bi bi-clock me-1" style="color:var(--secondary);"></i> Jam Kerja: <strong><?= htmlspecialchars($workHours['start_hi']) ?></strong> – <strong><?= htmlspecialchars($workHours['end_hi']) ?></strong> WIB
      </span>
    </div>
  <?php endif; ?>
</div>

<?php if ($isHoliday): ?>
  <div class="alert alert-warning">
    <i class="bi bi-calendar-x"></i>
    Hari ini adalah <strong>hari libur nasional</strong>. Absensi tidak dapat dilakukan.
  </div>
  <?php include __DIR__ . '/../layouts/footer.php'; return; ?>
<?php endif; ?>

<?php if ($mode === 'checkin' && $record && $record['check_in_time']): ?>
  <div class="alert alert-warning">
    <i class="bi bi-info-circle"></i>
    Anda sudah melakukan absensi masuk hari ini pukul
    <strong><?= date('H:i', strtotime($record['check_in_time'])) ?></strong>.
    <a href="<?= APP_URL ?>/?p=absensi&mode=checkout" class="alert-link">Absensi Pulang →</a>
  </div>
  <?php include __DIR__ . '/../layouts/footer.php'; return; ?>
<?php endif; ?>

<?php if ($mode === 'checkout' && $record && $record['check_out_time']): ?>
  <div class="alert alert-success">
    <i class="bi bi-check-circle"></i>
    Anda sudah melakukan absensi pulang hari ini pukul
    <strong><?= date('H:i', strtotime($record['check_out_time'])) ?></strong>.
  </div>
  <?php include __DIR__ . '/../layouts/footer.php'; return; ?>
<?php endif; ?>

<?php if ($mode === 'checkout' && (!$record || !$record['check_in_time'])): ?>
  <div class="alert alert-danger">
    <i class="bi bi-x-circle"></i>
    Anda belum melakukan absensi masuk hari ini.
    <a href="<?= APP_URL ?>/?p=absensi&mode=checkin" class="alert-link">Absensi Masuk →</a>
  </div>
  <?php include __DIR__ . '/../layouts/footer.php'; return; ?>
<?php endif; ?>

<div class="row g-3 justify-content-center">
  <div class="col-lg-6 col-md-8">

    <!-- GPS Status -->
    <div id="gpsStatus" class="gps-status waiting mb-3">
      <div class="gps-dot"></div>
      <span id="gpsText">Mendeteksi lokasi GPS...</span>
    </div>

    <!-- Camera Card -->
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="bi bi-camera me-2" style="color:var(--secondary);"></i>Kamera Selfie</span>
        <span id="currentTime" style="font-size:13px;color:var(--text-secondary);"></span>
      </div>
      <div class="card-body p-3">

        <!-- Camera / Preview -->
        <div class="camera-container mb-3" id="cameraContainer">
          <video id="video" autoplay playsinline muted></video>
          <canvas id="canvas" style="display:none;"></canvas>
          <img id="previewImg" style="display:none;width:100%;height:100%;object-fit:cover;" alt="Foto Preview">

          <!-- Camera placeholder sebelum kamera aktif -->
          <div class="camera-overlay" id="cameraOverlay">
            <i class="bi bi-camera" style="font-size:36px;opacity:.7;"></i>
            <span style="font-size:14px;">Klik "Aktifkan Kamera" untuk memulai</span>
          </div>
        </div>

        <!-- Buttons -->
        <div id="btnStart" class="text-center mb-3">
          <button type="button" class="btn btn-primary px-4" id="startCameraBtn">
            <i class="bi bi-camera-video"></i> Aktifkan Kamera
          </button>
        </div>

        <div id="btnCapture" style="display:none;" class="text-center mb-3">
          <button type="button" class="capture-btn" id="captureBtn" title="Ambil Foto">
            <i class="bi bi-circle-fill"></i>
          </button>
          <div style="font-size:12px;color:var(--text-muted);margin-top:8px;">Klik untuk mengambil foto</div>
        </div>

        <div id="btnConfirm" style="display:none;">
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary flex-fill" id="retakeBtn">
              <i class="bi bi-arrow-counterclockwise"></i> Ulangi
            </button>
            <button type="button" class="btn btn-success flex-fill" id="submitBtn">
              <i class="bi bi-send-check"></i> Kirim Absensi
            </button>
          </div>
        </div>

        <!-- Fallback file input -->
        <div class="mt-3 pt-3 border-top">
          <details>
            <summary style="font-size:12px;color:var(--text-muted);cursor:pointer;">
              Kamera tidak berfungsi? Gunakan upload foto
            </summary>
            <div class="mt-2">
              <input type="file" class="form-control" id="fileInput" accept="image/*" capture="user">
              <div id="btnFileSubmit" style="display:none;" class="mt-2">
                <button type="button" class="btn btn-success w-100" id="fileSubmitBtn">
                  <i class="bi bi-send-check"></i> Kirim Absensi
                </button>
              </div>
            </div>
          </details>
        </div>

      </div>
    </div>

    <!-- Info Box -->
    <div class="card mt-3">
      <div class="card-body py-3">
        <div class="row g-2 text-center">
          <div class="col-6">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em;">
              Jam Masuk <?= !empty($workHours) ? '<span style="font-weight:400;text-transform:none;">(Batas: ' . htmlspecialchars($workHours['start_hi']) . ')</span>' : '' ?>
            </div>
            <div style="font-size:18px;font-weight:800;font-family:'Plus Jakarta Sans',sans-serif;">
              <?= $record && $record['check_in_time'] ? date('H:i', strtotime($record['check_in_time'])) : '—' ?>
            </div>
          </div>
          <div class="col-6">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em;">
              Jam Pulang <?= !empty($workHours) ? '<span style="font-weight:400;text-transform:none;">(Batas: ' . htmlspecialchars($workHours['end_hi']) . ')</span>' : '' ?>
            </div>
            <div style="font-size:18px;font-weight:800;font-family:'Plus Jakarta Sans',sans-serif;">
              <?= $record && $record['check_out_time'] ? date('H:i', strtotime($record['check_out_time'])) : '—' ?>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
  // Konfigurasi dari PHP ke JS
  const ATTENDANCE_MODE   = '<?= $mode ?>';
  const CSRF_TOKEN        = '<?= csrfToken() ?>';
  const CHECKIN_URL       = '<?= APP_URL ?>/?p=absensi.checkin';
  const CHECKOUT_URL      = '<?= APP_URL ?>/?p=absensi.checkout';
  const DASHBOARD_URL     = '<?= in_array(($user['role'] ?? ''), ['manager', 'admin', 'hr', 'ketua'], true) ? APP_URL . '/?p=admin.dashboard' : APP_URL . '/?p=dashboard' ?>';
</script>
<script src="<?= APP_URL ?>/assets/js/attendance.js"></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
