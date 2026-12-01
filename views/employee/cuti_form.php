<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Pengajuan Cuti Tahunan';
include __DIR__ . '/../layouts/header.php';

$statusBadges = [
    'menunggu_manager' => ['label' => 'Menunggu Manager',   'class' => 'terlambat',     'icon' => 'bi-hourglass-split'],
    'menunggu_ketua'   => ['label' => 'Menunggu Ketua',     'class' => 'pulang_awal',   'icon' => 'bi-clock-history'],
    'disetujui'        => ['label' => 'Disetujui Ketua',    'class' => 'hadir',         'icon' => 'bi-check2-circle'],
    'ditolak_manager'  => ['label' => 'Ditolak Manager',    'class' => 'alpha',         'icon' => 'bi-x-circle'],
    'ditolak_ketua'    => ['label' => 'Ditolak Ketua',      'class' => 'alpha',         'icon' => 'bi-x-circle'],
];
?>

<!-- Flash message -->
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <div class="section-title">Pengajuan Cuti Tahunan</div>
    <p class="section-sub">
      Jatah 12 hari kerja per tahun kalender (Januari &ndash; Desember). Sisa cuti tahun lalu otomatis hangus dan kembali 12 hari di tahun baru.
    </p>
  </div>
  <div>
    <?php if ($isPermanent): ?>
      <span class="badge-status hadir py-2 px-3">
        <i class="bi bi-person-check-fill"></i> Status: <?= ($user['role'] ?? '') === 'manager' ? 'Manager' : 'Karyawan Tetap' ?> (Hak Cuti 12 Hari)
      </span>
    <?php else: ?>
      <span class="badge-status terlambat py-2 px-3">
        <i class="bi bi-exclamation-triangle-fill"></i> Status: Non-Tetap (<?= htmlspecialchars(ucfirst($employmentStatus)) ?>)
      </span>
    <?php endif; ?>
  </div>
</div>

<!-- Kartu Kuota Cuti Tahun Berjalan -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card total">
      <div class="stat-icon total"><i class="bi bi-calendar-heart"></i></div>
      <div class="stat-info">
        <div class="stat-value"><?= $quotaInfo['quota'] ?></div>
        <div class="stat-label">Jatah Cuti <?= $quotaInfo['year'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card hadir">
      <div class="stat-icon hadir"><i class="bi bi-check2-all"></i></div>
      <div class="stat-info">
        <div class="stat-value"><?= $quotaInfo['used'] ?></div>
        <div class="stat-label">Cuti Terpakai (Hari)</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card terlambat">
      <div class="stat-icon terlambat"><i class="bi bi-hourglass-top"></i></div>
      <div class="stat-info">
        <div class="stat-value"><?= $quotaInfo['pending'] ?></div>
        <div class="stat-label">Sedang Diproses (Hari)</div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card pulang-awal">
      <div class="stat-icon pulang-awal"><i class="bi bi-award"></i></div>
      <div class="stat-info">
        <div class="stat-value" style="color:var(--secondary);"><?= $quotaInfo['remaining'] ?></div>
        <div class="stat-label">Sisa Kuota Tersedia</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">

  <!-- Kolom Kiri: Form Pengajuan -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-calendar-plus" style="color:var(--secondary);"></i>
        Form Pengajuan Cuti Baru
      </div>
      <div class="card-body">

        <?php if (!$isPermanent): ?>
          <div class="alert alert-warning mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Mohon maaf, fitur pengajuan cuti tahunan hanya berlaku bagi <strong>Karyawan Tetap</strong>. Silakan hubungi bagian HR untuk informasi status kepegawaian Anda.
          </div>
        <?php else: ?>

          <?php if (!empty($error)): ?>
            <div class="alert alert-danger mb-3">
              <i class="bi bi-x-circle"></i> <?= $error ?>
            </div>
          <?php endif; ?>

          <?php if ($quotaInfo['remaining'] <= 0): ?>
            <div class="alert alert-warning mb-3">
              <i class="bi bi-exclamation-triangle"></i> Sisa kuota cuti Anda untuk tahun <?= $quotaInfo['year'] ?> telah habis.
            </div>
          <?php endif; ?>

          <form method="POST" action="<?= APP_URL ?>/?p=cuti" id="formCuti" novalidate>
            <?= csrfField() ?>

            <div class="row g-2 mb-3">
              <div class="col-sm-6">
                <label for="start_date" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                <input type="date" name="start_date" id="start_date" class="form-control"
                       min="<?= date('Y-m-d') ?>"
                       value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                       required>
              </div>
              <div class="col-sm-6">
                <label for="end_date" class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                <input type="date" name="end_date" id="end_date" class="form-control"
                       min="<?= date('Y-m-d') ?>"
                       value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>"
                       required>
              </div>
            </div>

            <!-- Estimasi Durasi Hari Kerja -->
            <div id="estContainer" class="p-2 mb-3 rounded" style="background:#f1f5f9;border:1px dashed #cbd5e1;display:none;">
              <div class="d-flex justify-content-between align-items-center">
                <span style="font-size:12.5px;color:var(--text-secondary);">
                  <i class="bi bi-calculator me-1"></i> Estimasi Hari Kerja:
                </span>
                <span id="estDays" style="font-weight:700;color:var(--primary);font-size:14px;">0 Hari</span>
              </div>
            </div>

            <div class="mb-3">
              <label for="reason" class="form-label">Alasan Cuti <span class="text-danger">*</span></label>
              <textarea name="reason" id="reason" class="form-control" rows="4"
                        placeholder="Tuliskan alasan pengajuan cuti secara jelas (min. 10 karakter)..."
                        required minlength="10"><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
              <div class="form-text d-flex justify-content-between">
                <span>Contoh: Keperluan keluarga / Istirahat tahunan</span>
                <span id="reasonCount" style="color:var(--text-muted);">0 karakter</span>
              </div>
            </div>

            <!-- Info Alur Approval -->
            <div class="p-3 mb-4 rounded" style="background:#eff6ff;border:1px solid #bfdbfe;font-size:12px;color:#1e40af;">
              <div class="fw-bold mb-1"><i class="bi bi-diagram-3 me-1"></i> Alur Persetujuan:</div>
              <?php if (($user['role'] ?? '') === 'manager'): ?>
                <div>1. Anda mengajukan cuti (sebagai <strong>Manager</strong>)</div>
                <div>2. Otomatis langsung diteruskan ke <strong>Ketua</strong> untuk persetujuan akhir (tanpa perlu verifikasi perantara)</div>
              <?php else: ?>
                <div>1. Anda mengajukan cuti</div>
                <div>2. <strong>Manager</strong> mengetahui &amp; meneruskan</div>
                <div>3. <strong>Ketua</strong> memberikan persetujuan akhir</div>
              <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2" id="submitBtn"
                    <?= $quotaInfo['remaining'] <= 0 ? 'disabled' : '' ?>>
              <i class="bi bi-send-check"></i> Kirim Pengajuan Cuti
            </button>
          </form>

        <?php endif; ?>

      </div>
    </div>
  </div>

  <!-- Kolom Kanan: Riwayat Pengajuan Cuti -->
  <div class="col-lg-7">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2" style="color:var(--secondary);"></i>Riwayat Pengajuan Cuti Saya</span>
        <span class="badge bg-secondary" style="font-size:12px;"><?= count($history) ?> pengajuan</span>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Periode Cuti</th>
              <th>Durasi</th>
              <th>Alasan</th>
              <th>Status Alur</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($history)): ?>
              <tr>
                <td colspan="4">
                  <div class="empty-state">
                    <i class="bi bi-calendar2-x d-block"></i>
                    <p>Belum ada riwayat pengajuan cuti.</p>
                  </div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($history as $h):
                $st = $statusBadges[$h['status']] ?? ['label' => $h['status'], 'class' => 'alpha', 'icon' => 'bi-circle'];
              ?>
              <tr>
                <td>
                  <div style="font-weight:600;white-space:nowrap;">
                    <?= date('d M Y', strtotime($h['start_date'])) ?>
                  </div>
                  <div style="font-size:11.5px;color:var(--text-muted);white-space:nowrap;">
                    s/d <?= date('d M Y', strtotime($h['end_date'])) ?>
                  </div>
                </td>
                <td>
                  <span class="badge bg-primary" style="font-size:12px;">
                    <?= $h['days_count'] ?> Hari
                  </span>
                </td>
                <td style="max-width:180px;">
                  <span title="<?= htmlspecialchars($h['reason']) ?>"
                        style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;">
                    <?= htmlspecialchars($h['reason']) ?>
                  </span>
                  <span style="font-size:11px;color:var(--text-muted);">
                    Diajukan: <?= date('d/m/y H:i', strtotime($h['created_at'])) ?>
                  </span>
                </td>
                <td>
                  <span class="badge-status <?= $st['class'] ?>" style="font-size:11px;">
                    <i class="bi <?= $st['icon'] ?>"></i> <?= $st['label'] ?>
                  </span>

                  <!-- Catatan jika ada -->
                  <?php if (!empty($h['manager_note'])): ?>
                    <div style="font-size:11px;color:var(--text-secondary);margin-top:3px;" title="Catatan Manager">
                      <strong>Mgr:</strong> <?= htmlspecialchars($h['manager_note']) ?>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($h['ketua_note'])): ?>
                    <div style="font-size:11px;color:var(--text-secondary);margin-top:2px;" title="Catatan Ketua">
                      <strong>Ketua:</strong> <?= htmlspecialchars($h['ketua_note']) ?>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<script>
// Karakter counter alasan cuti
const reasonInput = document.getElementById('reason');
const reasonCount = document.getElementById('reasonCount');
reasonInput?.addEventListener('input', function () {
  const len = this.value.length;
  reasonCount.textContent = len + ' karakter';
  reasonCount.style.color = len >= 10 ? 'var(--success)' : 'var(--danger)';
});

// Kalkulasi hari kerja estimasi
const startInput = document.getElementById('start_date');
const endInput   = document.getElementById('end_date');
const estBox     = document.getElementById('estContainer');
const estText    = document.getElementById('estDays');

function updateDayCalc() {
  const sVal = startInput?.value;
  const eVal = endInput?.value;
  if (!sVal || !eVal) {
    if (estBox) estBox.style.display = 'none';
    return;
  }
  const s = new Date(sVal);
  const e = new Date(eVal);
  if (s > e) {
    if (estBox) estBox.style.display = 'block';
    if (estText) {
      estText.textContent = 'Tanggal tidak valid';
      estText.style.color = 'var(--danger)';
    }
    return;
  }
  let workDays = 0;
  let cur = new Date(s);
  while (cur <= e) {
    const day = cur.getDay();
    if (day !== 0 && day !== 6) { // 0 = Minggu, 6 = Sabtu
      workDays++;
    }
    cur.setDate(cur.getDate() + 1);
  }
  if (estBox) estBox.style.display = 'block';
  if (estText) {
    estText.textContent = workDays + ' Hari Kerja';
    estText.style.color = 'var(--primary)';
  }
}

startInput?.addEventListener('change', function() {
  if (endInput && (!endInput.value || endInput.value < this.value)) {
    endInput.value = this.value;
  }
  updateDayCalc();
});
endInput?.addEventListener('change', updateDayCalc);
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
