<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Data Cuti Karyawan';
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
    <div class="section-title">Data Cuti Karyawan</div>
    <p class="section-sub">
      Monitoring seluruh pengajuan cuti tahunan karyawan tetap beserta riwayat alur persetujuan (Manager &amp; Ketua).
    </p>
  </div>
  <?php if (($user['role'] ?? '') === 'hr'): ?>
    <div>
      <span class="badge bg-secondary-subtle text-dark border px-3 py-2">
        <i class="bi bi-geo-alt-fill text-danger me-1"></i> Kantor <?= ucfirst($user['branch'] ?? 'pusat') ?>
      </span>
    </div>
  <?php endif; ?>
</div>

<!-- Filter Bar -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/" class="row g-2 align-items-end">
      <input type="hidden" name="p" value="admin.cuti">
      <?php if (($user['role'] ?? '') === 'admin'): ?>
        <div class="col-sm-4 col-md-2">
          <label class="form-label">Kantor / Cabang</label>
          <select name="branch" class="form-select" onchange="this.form.submit()">
            <option value="">Semua Kantor</option>
            <option value="pusat" <?= ($_GET['branch'] ?? '') === 'pusat' ? 'selected' : '' ?>>Kantor Pusat</option>
            <option value="cabang" <?= ($_GET['branch'] ?? '') === 'cabang' ? 'selected' : '' ?>>Kantor Cabang</option>
          </select>
        </div>
      <?php endif; ?>
      <div class="col-sm-4 col-md-3">
        <label class="form-label">Status Alur</label>
        <select name="status" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Status</option>
          <option value="menunggu_manager" <?= ($_GET['status'] ?? '') === 'menunggu_manager' ? 'selected' : '' ?>>Menunggu Manager</option>
          <option value="menunggu_ketua"   <?= ($_GET['status'] ?? '') === 'menunggu_ketua' ? 'selected' : '' ?>>Menunggu Ketua</option>
          <option value="disetujui"        <?= ($_GET['status'] ?? '') === 'disetujui' ? 'selected' : '' ?>>Disetujui Ketua</option>
          <option value="ditolak_manager"  <?= ($_GET['status'] ?? '') === 'ditolak_manager' ? 'selected' : '' ?>>Ditolak Manager</option>
          <option value="ditolak_ketua"    <?= ($_GET['status'] ?? '') === 'ditolak_ketua' ? 'selected' : '' ?>>Ditolak Ketua</option>
        </select>
      </div>
      <div class="col-sm-4 col-md-3">
        <label class="form-label">Karyawan</label>
        <select name="user_id" class="form-select" onchange="this.form.submit()">
          <option value="">Semua Karyawan</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= (isset($_GET['user_id']) && (int)$_GET['user_id'] === (int)$u['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['employee_id']) ?>)
            </option>
          <?php endforeach; ?>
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
      <div class="col-auto">
        <a href="<?= APP_URL ?>/?p=admin.cuti" class="btn btn-outline-primary"><i class="bi bi-x-circle"></i> Reset</a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel Monitoring Cuti -->
<div class="table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-table me-2" style="color:var(--secondary);"></i>Daftar Pengajuan Cuti</span>
    <span class="badge bg-secondary" style="font-size:12px;"><?= $total ?> data</span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Periode Cuti</th>
          <th>Durasi</th>
          <th>Alasan</th>
          <th>Status Alur</th>
          <th>Approval Manager</th>
          <th>Approval Ketua</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="bi bi-calendar2-x d-block"></i>
                <p>Tidak ada data pengajuan cuti yang sesuai filter.</p>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($records as $r):
            $st = $statusBadges[$r['status']] ?? ['label' => $r['status'], 'class' => 'alpha', 'icon' => 'bi-circle'];
          ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar-sm"><?= mb_strtoupper(mb_substr($r['employee_name'], 0, 1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($r['employee_name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);">
                    <?= htmlspecialchars($r['employee_id']) ?> &bull; <?= htmlspecialchars($r['department'] ?? '-') ?>
                    <span class="badge <?= ($r['branch'] ?? 'pusat') === 'cabang' ? 'bg-info-subtle text-info border' : 'bg-primary-subtle text-primary border' ?> ms-1" style="font-size:10px;">
                      <?= ucfirst($r['branch'] ?? 'pusat') ?>
                    </span>
                  </div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600;white-space:nowrap;"><?= date('d M Y', strtotime($r['start_date'])) ?></div>
              <div style="font-size:11.5px;color:var(--text-muted);white-space:nowrap;">s/d <?= date('d M Y', strtotime($r['end_date'])) ?></div>
            </td>
            <td>
              <span class="badge bg-primary"><?= $r['days_count'] ?> Hari</span>
            </td>
            <td style="max-width:200px;">
              <span title="<?= htmlspecialchars($r['reason']) ?>"
                    style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;">
                <?= htmlspecialchars($r['reason']) ?>
              </span>
              <span style="font-size:11px;color:var(--text-muted);">
                Tgl: <?= date('d/m/Y', strtotime($r['created_at'])) ?>
              </span>
            </td>
            <td>
              <span class="badge-status <?= $st['class'] ?>" style="font-size:11px;">
                <i class="bi <?= $st['icon'] ?>"></i> <?= $st['label'] ?>
              </span>
            </td>
            <td style="font-size:12px;">
              <?php if (!empty($r['manager_name'])): ?>
                <div style="font-weight:600;color:var(--primary);"><?= htmlspecialchars($r['manager_name']) ?></div>
                <?php if (!empty($r['manager_note'])): ?>
                  <div style="font-size:11px;color:var(--text-muted);font-style:italic;">&ldquo;<?= htmlspecialchars($r['manager_note']) ?>&rdquo;</div>
                <?php endif; ?>
                <div style="font-size:10.5px;color:var(--text-muted);"><?= date('d/m/y H:i', strtotime($r['manager_action_at'])) ?></div>
              <?php else: ?>
                <span class="text-muted">&mdash;</span>
              <?php endif; ?>
            </td>
            <td style="font-size:12px;">
              <?php if (!empty($r['ketua_name'])): ?>
                <div style="font-weight:600;color:var(--success);"><?= htmlspecialchars($r['ketua_name']) ?></div>
                <?php if (!empty($r['ketua_note'])): ?>
                  <div style="font-size:11px;color:var(--text-muted);font-style:italic;">&ldquo;<?= htmlspecialchars($r['ketua_note']) ?>&rdquo;</div>
                <?php endif; ?>
                <div style="font-size:10.5px;color:var(--text-muted);"><?= date('d/m/y H:i', strtotime($r['ketua_action_at'])) ?></div>
              <?php else: ?>
                <span class="text-muted">&mdash;</span>
              <?php endif; ?>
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

<?php include __DIR__ . '/../layouts/footer.php'; ?>
