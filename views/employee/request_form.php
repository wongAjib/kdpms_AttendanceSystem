<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Pengajuan Keterangan';
include __DIR__ . '/../layouts/header.php';
?>

<div class="section-title">Pengajuan Keterangan</div>
<p class="section-sub">
  Ajukan keterangan untuk keterlambatan atau izin pulang lebih awal.
  Keterangan akan langsung tercatat dan dapat dilihat oleh Admin/HR.
</p>

<!-- Flash -->
<?php $flash = getFlash(); if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="row g-4">

  <!-- Form Pengajuan -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-file-earmark-plus" style="color:var(--secondary);"></i>
        Form Pengajuan Baru
      </div>
      <div class="card-body">
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger mb-3">
            <i class="bi bi-x-circle"></i> <?= $error ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?= APP_URL ?>/?p=keterangan" novalidate>
          <?= csrfField() ?>

          <div class="mb-3">
            <label for="type" class="form-label">Jenis Keterangan <span class="text-danger">*</span></label>
            <select name="type" id="type" class="form-select" required>
              <option value="">-- Pilih Jenis --</option>
              <option value="terlambat"   <?= ($_POST['type'] ?? '') === 'terlambat'   ? 'selected' : '' ?>>Keterlambatan</option>
              <option value="pulang_awal" <?= ($_POST['type'] ?? '') === 'pulang_awal' ? 'selected' : '' ?>>Izin Pulang Lebih Awal</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="date" class="form-label">Tanggal <span class="text-danger">*</span></label>
            <input type="date" name="date" id="date" class="form-control"
                   value="<?= htmlspecialchars($_POST['date'] ?? date('Y-m-d')) ?>"
                   max="<?= date('Y-m-d') ?>"
                   required>
            <div class="form-text">Pilih tanggal pengajuan</div>
          </div>

          <div class="mb-4">
            <label for="reason" class="form-label">Alasan / Keterangan <span class="text-danger">*</span></label>
            <textarea name="reason" id="reason" class="form-control" rows="5"
                      placeholder="Jelaskan alasan secara singkat dan jelas (min. 10 karakter)..."
                      required minlength="10"><?= htmlspecialchars($_POST['reason'] ?? '') ?></textarea>
            <div class="form-text" id="reasonCount" style="text-align:right;">
              0 karakter
            </div>
          </div>

          <div class="alert alert-info mb-3" style="font-size:12.5px;">
            <i class="bi bi-info-circle"></i>
            Pengajuan akan <strong>langsung tercatat</strong> setelah dikirim.
            Admin/HR dapat melihat keterangan ini di dashboard mereka.
          </div>

          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-send-check"></i> Kirim Pengajuan
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Riwayat Pengajuan -->
  <div class="col-lg-7">
    <div class="table-card">
      <div class="card-header">
        <i class="bi bi-clock-history me-2" style="color:var(--secondary);"></i>
        Riwayat Pengajuan Saya
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Jenis</th>
              <th>Alasan</th>
              <th>Dikirim</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($requests)): ?>
              <tr>
                <td colspan="4">
                  <div class="empty-state">
                    <i class="bi bi-file-earmark-x d-block"></i>
                    <p>Belum ada pengajuan.</p>
                  </div>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($requests as $req): ?>
              <tr>
                <td style="font-weight:600;white-space:nowrap;">
                  <?= date('d M Y', strtotime($req['date'])) ?>
                </td>
                <td>
                  <?php if ($req['type'] === 'terlambat'): ?>
                    <span class="badge-status terlambat">
                      <i class="bi bi-clock"></i> Terlambat
                    </span>
                  <?php else: ?>
                    <span class="badge-status pulang_awal">
                      <i class="bi bi-door-open"></i> Pulang Awal
                    </span>
                  <?php endif; ?>
                </td>
                <td style="max-width:220px;">
                  <span title="<?= htmlspecialchars($req['reason']) ?>"
                        style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    <?= htmlspecialchars($req['reason']) ?>
                  </span>
                </td>
                <td style="font-size:12px;color:var(--text-muted);white-space:nowrap;">
                  <?= date('d/m H:i', strtotime($req['submitted_at'])) ?>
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
// Hitung karakter realtime
const reasonInput = document.getElementById('reason');
const reasonCount = document.getElementById('reasonCount');
reasonInput?.addEventListener('input', function () {
  const len = this.value.length;
  reasonCount.textContent = len + ' karakter';
  reasonCount.style.color = len >= 10 ? 'var(--success)' : 'var(--danger)';
});
if (reasonInput) reasonInput.dispatchEvent(new Event('input'));
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
