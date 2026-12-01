<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Koreksi Absensi';
include __DIR__ . '/../layouts/header.php';
$statusOptions = ['hadir'=>'Hadir','terlambat'=>'Terlambat','pulang_awal'=>'Pulang Awal','terlambat_pulang_awal'=>'Terlambat & Pulang Awal','alpha'=>'Alpha'];
?>

<div class="section-title">Koreksi Data Absensi</div>
<p class="section-sub">
  Ubah data absensi karyawan. Setiap perubahan akan dicatat di audit log.
</p>

<div class="row justify-content-center">
  <div class="col-lg-7">

    <!-- Data Saat Ini -->
    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-info-circle me-2" style="color:var(--secondary);"></i>Data Saat Ini</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-6">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Karyawan</div>
            <div style="font-weight:700;"><?= htmlspecialchars($record['name']) ?></div>
            <div style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($record['employee_id']) ?></div>
          </div>
          <div class="col-6">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Tanggal</div>
            <div style="font-weight:700;"><?= date('d F Y', strtotime($record['date'])) ?></div>
          </div>
          <div class="col-6">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Jam Masuk</div>
            <div style="font-weight:700;"><?= $record['check_in_time'] ? date('H:i', strtotime($record['check_in_time'])) : '—' ?></div>
            <?php if ($record['check_in_photo']): ?>
              <a href="<?= APP_URL ?>/?p=foto&f=<?= urlencode($record['check_in_photo']) ?>" target="_blank" style="font-size:12px;">
                <i class="bi bi-image"></i> Foto Masuk
              </a>
            <?php endif; ?>
          </div>
          <div class="col-6">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Jam Pulang</div>
            <div style="font-weight:700;"><?= $record['check_out_time'] ? date('H:i', strtotime($record['check_out_time'])) : '—' ?></div>
            <?php if ($record['check_out_photo']): ?>
              <a href="<?= APP_URL ?>/?p=foto&f=<?= urlencode($record['check_out_photo']) ?>" target="_blank" style="font-size:12px;">
                <i class="bi bi-image"></i> Foto Pulang
              </a>
            <?php endif; ?>
          </div>
          <?php if ($record['check_in_lat']): ?>
          <div class="col-12">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;">Lokasi GPS</div>
            <a href="https://www.google.com/maps?q=<?= $record['check_in_lat'] ?>,<?= $record['check_in_lng'] ?>"
               target="_blank" style="font-size:13px;">
              <i class="bi bi-geo-alt-fill"></i>
              <?= $record['check_in_lat'] ?>, <?= $record['check_in_lng'] ?>
            </a>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Form Koreksi -->
    <div class="card">
      <div class="card-header"><i class="bi bi-pencil-square me-2" style="color:var(--warning);"></i>Form Koreksi</div>
      <div class="card-body">

        <?php if (!empty($error)): ?>
          <div class="alert alert-danger mb-3">
            <i class="bi bi-x-circle"></i> <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <div class="alert alert-warning mb-3" style="font-size:12.5px;">
          <i class="bi bi-exclamation-triangle"></i>
          Koreksi ini akan dicatat di <strong>audit log</strong>. Pastikan data yang dimasukkan benar.
        </div>

        <form method="POST" action="<?= APP_URL ?>/?p=admin.absensi.edit&id=<?= $record['id'] ?>">
          <?= csrfField() ?>

          <div class="row g-3 mb-3">
            <div class="col-6">
              <label class="form-label">Jam Masuk</label>
              <input type="time" name="check_in_time" class="form-control"
                     value="<?= $record['check_in_time'] ? date('H:i', strtotime($record['check_in_time'])) : '' ?>">
            </div>
            <div class="col-6">
              <label class="form-label">Jam Pulang</label>
              <input type="time" name="check_out_time" class="form-control"
                     value="<?= $record['check_out_time'] ? date('H:i', strtotime($record['check_out_time'])) : '' ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Status (opsional — dihitung otomatis jika kosong)</label>
            <select name="status" class="form-select">
              <option value="">Hitung Otomatis</option>
              <?php foreach ($statusOptions as $k => $v): ?>
                <option value="<?= $k ?>" <?= $record['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-4">
            <label class="form-label">Catatan Koreksi <span class="text-danger">*</span></label>
            <textarea name="correction_note" class="form-control" rows="3"
                      placeholder="Jelaskan alasan koreksi data ini..." required></textarea>
          </div>

          <div class="d-flex gap-2">
            <a href="<?= APP_URL ?>/?p=admin.absensi" class="btn btn-outline-primary flex-fill">
              <i class="bi bi-arrow-left"></i> Batal
            </a>
            <button type="submit" class="btn btn-warning flex-fill">
              <i class="bi bi-save2"></i> Simpan Koreksi
            </button>
          </div>
        </form>

      </div>
    </div>

  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
