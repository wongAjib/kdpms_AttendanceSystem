<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Atur Jam Kerja';
include __DIR__ . '/../layouts/header.php';
$flash = getFlash();

$startHi = $workHours['start_hi'] ?? '08:00';
$endHi   = $workHours['end_hi']   ?? '17:00';

// Hitung durasi jam kerja
$t1 = strtotime($startHi);
$t2 = strtotime($endHi);
$diffHours = ($t2 > $t1) ? round(($t2 - $t1) / 3600, 1) : 0;
?>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <div class="section-title">Atur Jam Kerja</div>
    <p class="section-sub">Atur jam batas datang (masuk) dan jam pulang kerja sebagai acuan status absensi seluruh karyawan.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge bg-primary px-3 py-2" style="font-size:13px;font-weight:600;">
      <i class="bi bi-clock-history me-1"></i> Jam Operasional Aktif
    </span>
  </div>
</div>

<div class="row g-4">
  <!-- Kolom Kiri: Form Pengaturan Jam Kerja -->
  <div class="col-lg-7">
    <div class="card shadow-sm border-0">
      <div class="card-header bg-white py-3" style="border-bottom:1px solid var(--border);">
        <h6 class="mb-0 fw-bold" style="color:var(--primary);">
          <i class="bi bi-sliders me-2" style="color:var(--secondary);"></i>Form Konfigurasi Jam Kerja
        </h6>
      </div>
      <div class="card-body p-4">
        <form method="POST" action="<?= APP_URL ?>/?p=admin.jam-kerja" id="formJamKerja">
          <?= csrfField() ?>

          <div class="row g-3 mb-4">
            <!-- Jam Masuk / Datang -->
            <div class="col-sm-6">
              <label for="work_hour_start" class="form-label fw-bold">
                <i class="bi bi-box-arrow-in-right text-success me-1"></i> Jam Datang / Masuk <span class="text-danger">*</span>
              </label>
              <div class="input-group">
                <input type="time" name="work_hour_start" id="work_hour_start"
                       class="form-control form-control-lg text-center"
                       value="<?= htmlspecialchars($startHi) ?>" required>
                <span class="input-group-text bg-light fw-bold" style="font-size:13px;">WIB</span>
              </div>
              <small class="text-muted d-block mt-1">
                Karyawan check-in setelah jam ini dihitung <strong>Terlambat</strong>.
              </small>
            </div>

            <!-- Jam Pulang -->
            <div class="col-sm-6">
              <label for="work_hour_end" class="form-label fw-bold">
                <i class="bi bi-box-arrow-right text-danger me-1"></i> Jam Pulang <span class="text-danger">*</span>
              </label>
              <div class="input-group">
                <input type="time" name="work_hour_end" id="work_hour_end"
                       class="form-control form-control-lg text-center"
                       value="<?= htmlspecialchars($endHi) ?>" required>
                <span class="input-group-text bg-light fw-bold" style="font-size:13px;">WIB</span>
              </div>
              <small class="text-muted d-block mt-1">
                Karyawan check-out sebelum jam ini dihitung <strong>Pulang Awal</strong>.
              </small>
            </div>
          </div>

          <!-- Pilihan Preset Cepat -->
          <div class="mb-4 p-3 rounded" style="background:var(--bg);border:1px dashed var(--border);">
            <div class="small fw-bold text-muted mb-2">
              <i></i> Template Jam Kerja Cepat:
            </div>
            <div class="d-flex flex-wrap gap-2">
              <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setPreset('08:00', '17:00')">
                08:00 – 17:00 (Standar 9 Jam)
              </button>
              <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setPreset('07:30', '16:30')">
                07:30 – 16:30 (Pagi)
              </button>
              <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setPreset('08:30', '17:30')">
                08:30 – 17:30
              </button>
              <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setPreset('09:00', '18:00')">
                09:00 – 18:00
              </button>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary px-4">
              <i class="bi bi-check2-circle me-1"></i>Simpan Pengaturan Jam Kerja
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Kolom Kanan: Status Saat Ini & Panduan -->
  <div class="col-lg-5">
    <!-- Card Status Aktif -->
    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3" style="border-bottom:1px solid var(--border);">
        <h6 class="mb-0 fw-bold" style="color:var(--primary);">
          <i class="bi bi-info-circle me-2" style="color:var(--secondary);"></i>Ringkasan Jam Kerja Aktif
        </h6>
      </div>
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center p-3 mb-3 rounded" style="background:#f0fdf4;border:1px solid #bbf7d0;">
          <div>
            <div class="small text-muted text-uppercase fw-bold" style="font-size:11px;">Batas Datang / Masuk</div>
            <div class="fs-4 fw-extrabold text-success"><?= htmlspecialchars($startHi) ?> <span style="font-size:14px;font-weight:600;">WIB</span></div>
          </div>
          <div class="text-end">
            <div class="small text-muted text-uppercase fw-bold" style="font-size:11px;">Batas Pulang</div>
            <div class="fs-4 fw-extrabold text-danger"><?= htmlspecialchars($endHi) ?> <span style="font-size:14px;font-weight:600;">WIB</span></div>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center px-1">
          <span class="text-secondary" style="font-size:13px;">Total Durasi Jam Kerja:</span>
          <span class="badge bg-secondary" style="font-size:13px;"><?= $diffHours ?> Jam / hari</span>
        </div>
      </div>
    </div>

    <!-- Card Panduan Logika Status -->
    <div class="card shadow-sm border-0">
      <div class="card-header bg-white py-3" style="border-bottom:1px solid var(--border);">
        <h6 class="mb-0 fw-bold" style="color:var(--primary);">
          <i class="bi bi-journal-text me-2" style="color:var(--secondary);"></i>Aturan Penentuan Status
        </h6>
      </div>
      <div class="card-body p-4" style="font-size:12.5px;">
        <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
          <li class="d-flex align-items-start gap-2">
            <span class="badge-status hadir mt-1" style="font-size:10.5px;padding:2px 8px;">Hadir</span>
            <div>Check-in &le; <strong><?= htmlspecialchars($startHi) ?></strong> dan Check-out &ge; <strong><?= htmlspecialchars($endHi) ?></strong>.</div>
          </li>
          <li class="d-flex align-items-start gap-2">
            <span class="badge-status terlambat mt-1" style="font-size:10.5px;padding:2px 8px;">Terlambat</span>
            <div>Check-in &gt; <strong><?= htmlspecialchars($startHi) ?></strong>, tetapi Check-out &ge; <strong><?= htmlspecialchars($endHi) ?></strong>.</div>
          </li>
          <li class="d-flex align-items-start gap-2">
            <span class="badge-status pulang_awal mt-1" style="font-size:10.5px;padding:2px 8px;">Pulang Awal</span>
            <div>Check-in &le; <strong><?= htmlspecialchars($startHi) ?></strong>, namun Check-out &lt; <strong><?= htmlspecialchars($endHi) ?></strong>.</div>
          </li>
          <li class="d-flex align-items-start gap-2">
            <span class="badge-status terlambat_pulang_awal mt-1" style="font-size:10.5px;padding:2px 8px;">Terlambat & Pulang Awal</span>
            <div>Check-in &gt; <strong><?= htmlspecialchars($startHi) ?></strong> dan Check-out &lt; <strong><?= htmlspecialchars($endHi) ?></strong>.</div>
          </li>
        </ul>
        <hr class="my-3">
        <div class="text-muted" style="font-size:11.5px;">
          <i class="bi bi-exclamation-circle text-warning me-1"></i>
          Perubahan jam kerja akan langsung menjadi acuan perhitungan saat karyawan melakukan check-in dan check-out berikutnya.
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function setPreset(start, end) {
  document.getElementById('work_hour_start').value = start;
  document.getElementById('work_hour_end').value   = end;
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
