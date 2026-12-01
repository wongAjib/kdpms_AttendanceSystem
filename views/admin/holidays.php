<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Hari Libur';
include __DIR__ . '/../layouts/header.php';
$flash = getFlash();
?>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-start mb-1">
  <div>
    <div class="section-title">Hari Libur Nasional</div>
    <p class="section-sub">Kelola daftar hari libur. Karyawan tidak bisa absensi pada hari libur yang terdaftar.</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
    <i class="bi bi-calendar-plus"></i> Tambah Hari Libur
  </button>
</div>

<!-- Filter Tahun -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/" class="d-flex gap-2 align-items-center">
      <input type="hidden" name="p" value="admin.hari-libur">
      <label class="form-label mb-0">Tahun:</label>
      <select name="year" class="form-select" style="width:auto;" onchange="this.form.submit()">
        <?php for ($y = date('Y') + 1; $y >= 2024; $y--): ?>
          <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </form>
  </div>
</div>

<!-- Tabel Hari Libur -->
<div class="table-card">
  <div class="card-header">
    <i class="bi bi-calendar-x me-2" style="color:var(--secondary);"></i>
    Daftar Hari Libur <?= $year ?>
    <span class="badge bg-secondary ms-2"><?= count($holidays) ?> hari</span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Tanggal</th>
          <th>Hari</th>
          <th>Keterangan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($holidays)): ?>
          <tr><td colspan="5">
            <div class="empty-state">
              <i class="bi bi-calendar-x d-block"></i>
              <p>Belum ada hari libur untuk tahun <?= $year ?>.</p>
              <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                <i class="bi bi-plus-circle"></i> Tambah Sekarang
              </button>
            </div>
          </td></tr>
        <?php else: ?>
          <?php foreach ($holidays as $i => $h): ?>
          <tr class="<?= strtotime($h['date']) < strtotime(date('Y-m-d')) ? 'opacity-60' : '' ?>">
            <td style="color:var(--text-muted);"><?= $i + 1 ?></td>
            <td style="font-weight:700;"><?= date('d F Y', strtotime($h['date'])) ?></td>
            <td style="color:var(--text-secondary);"><?= date('l', strtotime($h['date'])) ?></td>
            <td><?= htmlspecialchars($h['name']) ?></td>
            <td>
              <form method="POST" action="<?= APP_URL ?>/?p=admin.hari-libur"
                    onsubmit="return confirm('Hapus hari libur ini?')">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id"     value="<?= $h['id'] ?>">
                <button type="submit" class="btn btn-danger btn-icon" title="Hapus">
                  <i class="bi bi-trash3"></i>
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>


<!-- ── Modal Tambah Hari Libur ───────────────────────────── -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content" style="border-radius:var(--radius);border:none;box-shadow:var(--shadow-lg);">
      <div class="modal-header" style="border-bottom:1px solid var(--border);">
        <h5 class="modal-title">
          <i class="bi bi-calendar-plus me-2" style="color:var(--secondary);"></i>Tambah Hari Libur
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/?p=admin.hari-libur">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Tanggal <span class="text-danger">*</span></label>
            <input type="date" name="date" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Keterangan <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" required
                   placeholder="Contoh: Hari Raya Idul Fitri">
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--border);">
          <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
