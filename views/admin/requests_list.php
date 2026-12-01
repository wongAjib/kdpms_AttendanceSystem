<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Pengajuan Keterangan';
include __DIR__ . '/../layouts/header.php';
$monthNames = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$curUserRole = $userRole ?? currentUser()['role'];
?>

<div class="d-flex justify-content-between align-items-start mb-1 flex-wrap gap-2">
  <div>
    <div class="section-title">Pengajuan Keterangan</div>
    <p class="section-sub">Daftar semua pengajuan keterangan dari karyawan. Data ini hanya untuk referensi — tidak memerlukan persetujuan.</p>
  </div>
  <?php if (in_array($curUserRole, ['manager', 'hr'], true)): ?>
    <div>
      <span class="badge bg-secondary-subtle text-dark px-3 py-2 border">
        <i class="bi bi-geo-alt-fill text-danger me-1"></i> Kantor <?= ucfirst($filters['branch'] ?? 'pusat') ?>
      </span>
    </div>
  <?php endif; ?>
</div>

<!-- Filter -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/" class="row g-2 align-items-end">
      <input type="hidden" name="p" value="admin.keterangan">
      <?php if (in_array($curUserRole, ['admin', 'ketua'], true)): ?>
        <div class="col-sm-4 col-md-2">
          <label class="form-label">Kantor / Cabang</label>
          <select name="branch" class="form-select" onchange="this.form.submit()">
            <option value="">Semua Kantor</option>
            <option value="pusat" <?= ($_GET['branch'] ?? '') === 'pusat' ? 'selected' : '' ?>>Kantor Pusat</option>
            <option value="cabang" <?= ($_GET['branch'] ?? '') === 'cabang' ? 'selected' : '' ?>>Kantor Cabang</option>
          </select>
        </div>
      <?php endif; ?>
      <div class="col-sm-4 col-md-2">
        <label class="form-label">Jenis</label>
        <select name="type" class="form-select" onchange="this.form.submit()">
          <option value="">Semua</option>
          <option value="terlambat"   <?= ($_GET['type'] ?? '') === 'terlambat'   ? 'selected' : '' ?>>Keterlambatan</option>
          <option value="pulang_awal" <?= ($_GET['type'] ?? '') === 'pulang_awal' ? 'selected' : '' ?>>Pulang Awal</option>
        </select>
      </div>
      <div class="col-sm-4 col-md-2">
        <label class="form-label">Bulan</label>
        <select name="month" class="form-select" onchange="this.form.submit()">
          <option value="">Semua</option>
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= (isset($_GET['month']) && (int)$_GET['month'] === $m) ? 'selected' : '' ?>>
              <?= $monthNames[$m] ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-sm-4 col-md-2">
        <label class="form-label">Tahun</label>
        <select name="year" class="form-select" onchange="this.form.submit()">
          <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
            <option value="<?= $y ?>" <?= (isset($_GET['year']) && (int)$_GET['year'] === $y) ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-sm-4 col-md-2">
        <label class="form-label">Karyawan</label>
        <select name="user_id" class="form-select" onchange="this.form.submit()">
          <option value="">Semua</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= (isset($_GET['user_id']) && (int)$_GET['user_id'] == $u['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($u['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4 col-md-2">
        <a href="<?= APP_URL ?>/?p=admin.keterangan" class="btn btn-outline-primary w-100">
          <i class="bi bi-x-circle"></i> Reset
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel -->
<div class="table-card">
  <div class="card-header">
    <i class="bi bi-file-earmark-text me-2" style="color:var(--secondary);"></i>
    Daftar Keterangan
    <span class="badge bg-secondary ms-2" style="font-size:12px;"><?= $total ?> data</span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr><th>Karyawan</th><th>Departemen</th><th>Jenis</th><th>Tanggal</th><th>Alasan</th><th>Dikirim</th></tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="6">
            <div class="empty-state">
              <i class="bi bi-file-earmark-x d-block"></i>
              <p>Tidak ada data pengajuan keterangan.</p>
            </div>
          </td></tr>
        <?php else: ?>
          <?php foreach ($records as $r): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar-sm"><?= mb_strtoupper(mb_substr($r['name'],0,1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($r['name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);">
                    <?= htmlspecialchars($r['employee_id']) ?>
                    <span class="badge <?= ($r['branch'] ?? 'pusat') === 'cabang' ? 'bg-info-subtle text-info border' : 'bg-primary-subtle text-primary border' ?> ms-1" style="font-size:10px;">
                      <?= ucfirst($r['branch'] ?? 'pusat') ?>
                    </span>
                  </div>
                </div>
              </div>
            </td>
            <td style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($r['department'] ?? '-') ?></td>
            <td>
              <span class="badge-status <?= $r['type'] === 'terlambat' ? 'terlambat' : 'pulang_awal' ?>">
                <?= $r['type'] === 'terlambat' ? '<i class="bi bi-clock"></i> Terlambat' : '<i class="bi bi-door-open"></i> Pulang Awal' ?>
              </span>
            </td>
            <td style="font-weight:600;white-space:nowrap;"><?= date('d M Y', strtotime($r['date'])) ?></td>
            <td style="max-width:250px;">
              <button type="button" class="btn btn-link p-0 text-start"
                      style="font-size:13px;color:var(--text-primary);"
                      data-bs-toggle="tooltip" data-bs-placement="top"
                      title="<?= htmlspecialchars($r['reason']) ?>">
                <?= htmlspecialchars(mb_strimwidth($r['reason'], 0, 60, '...')) ?>
              </button>
            </td>
            <td style="font-size:12px;color:var(--text-muted);white-space:nowrap;">
              <?= date('d/m/Y H:i', strtotime($r['submitted_at'])) ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
    <div class="card-body pt-0">
      <nav>
        <ul class="pagination pagination-sm justify-content-center mb-0">
          <?php for ($i = 1; $i <= $pages; $i++):
            $qp = array_merge($_GET, ['pg' => $i]);
          ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= APP_URL ?>/?<?= http_build_query($qp) ?>"><?= $i ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>

<script>
// Init Bootstrap tooltips untuk alasan panjang
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
  new bootstrap.Tooltip(el, { html: false });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
