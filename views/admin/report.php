<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Laporan Absensi';
include __DIR__ . '/../layouts/header.php';

$monthNames = ['','Januari','Februari','Maret','April','Mei','Juni',
               'Juli','Agustus','September','Oktober','November','Desember'];

$statusLabel = [
  'hadir'                 => ['Hadir',                   'hadir'],
  'terlambat'             => ['Terlambat',                'terlambat'],
  'pulang_awal'           => ['Pulang Awal',              'pulang_awal'],
  'terlambat_pulang_awal' => ['Terlambat & Pulang Awal',  'terlambat_pulang_awal'],
  'alpha'                 => ['Alpha',                    'alpha'],
];
?>

<div class="section-title">Laporan Absensi</div>
<p class="section-sub">Generate laporan absensi karyawan per bulan dan ekspor ke CSV.</p>

<!-- Filter Form -->
<div class="card mb-4">
  <div class="card-header d-flex align-items-center gap-2">
    <i class="bi bi-funnel" style="color:var(--secondary);"></i>
    Parameter Laporan
  </div>
  <div class="card-body">
    <form method="GET" action="<?= APP_URL ?>/" id="reportForm" class="row g-3 align-items-end">
      <input type="hidden" name="p" value="admin.laporan">

      <div class="col-sm-6 col-md-3">
        <label class="form-label">Bulan</label>
        <select name="month" class="form-select">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>>
              <?= $monthNames[$m] ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="col-sm-6 col-md-2">
        <label class="form-label">Tahun</label>
        <select name="year" class="form-select">
          <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
            <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="col-sm-6 col-md-3">
        <label class="form-label">Departemen</label>
        <select name="department" class="form-select">
          <option value="">Semua Departemen</option>
          <?php foreach ($depts as $d): ?>
            <option value="<?= htmlspecialchars($d) ?>"
              <?= ($filterDept ?? '') === $d ? 'selected' : '' ?>>
              <?= htmlspecialchars($d) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-sm-6 col-md-2">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-search"></i> Tampilkan
        </button>
      </div>

      <div class="col-sm-6 col-md-2">
        <a href="<?= APP_URL ?>/?p=admin.laporan&export=csv&month=<?= $month ?>&year=<?= $year ?>&department=<?= urlencode($filterDept ?? '') ?>"
           class="btn btn-success w-100">
          <i class="bi bi-file-earmark-spreadsheet"></i> Ekspor CSV
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Ringkasan Statistik -->
<div class="row g-3 mb-4">
  <?php
  $total_hadir   = 0; $total_terlambat = 0; $total_alpha = 0;
  $total_pulang  = 0; $total_tp       = 0;
  foreach ($summary as $row) {
    $total_hadir     += (int)($row['hadir'] ?? 0);
    $total_terlambat += (int)($row['terlambat'] ?? 0);
    $total_pulang    += (int)($row['pulang_awal'] ?? 0);
    $total_tp        += (int)($row['terlambat_pulang_awal'] ?? 0);
    $total_alpha     += (int)($row['alpha'] ?? 0);
  }
  $cards = [
    ['label' => 'Total Karyawan',  'value' => count($summary),               'class' => 'total',      'icon' => 'bi-people-fill'],
    ['label' => 'Hadir',           'value' => $total_hadir,                   'class' => 'hadir',      'icon' => 'bi-check-circle-fill'],
    ['label' => 'Terlambat',       'value' => $total_terlambat + $total_tp,   'class' => 'terlambat',  'icon' => 'bi-clock-fill'],
    ['label' => 'Pulang Awal',     'value' => $total_pulang + $total_tp,      'class' => 'pulang-awal','icon' => 'bi-door-open-fill'],
    ['label' => 'Alpha',           'value' => $total_alpha,                   'class' => 'alpha',      'icon' => 'bi-x-circle-fill'],
  ];
  foreach ($cards as $c): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <div class="stat-card <?= $c['class'] ?>">
        <div class="stat-icon <?= $c['class'] ?>">
          <i class="bi <?= $c['icon'] ?>"></i>
        </div>
        <div class="stat-info">
          <div class="stat-value"><?= $c['value'] ?></div>
          <div class="stat-label"><?= $c['label'] ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Tabel Rekap per Karyawan -->
<div class="table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>
      <i class="bi bi-table me-2" style="color:var(--secondary);"></i>
      Rekap — <?= $monthNames[$month] ?> <?= $year ?>
    </span>
    <span style="font-size:12px;color:var(--text-muted);">
      <?= count($summary) ?> karyawan
    </span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Karyawan</th>
          <th>Departemen</th>
          <th class="text-center"><span class="badge-status hadir">Hadir</span></th>
          <th class="text-center"><span class="badge-status terlambat">Terlambat</span></th>
          <th class="text-center"><span class="badge-status pulang_awal">Pulang Awal</span></th>
          <th class="text-center"><span class="badge-status alpha">Alpha</span></th>
          <th class="text-center">Total Hari</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($summary)): ?>
          <tr><td colspan="9">
            <div class="empty-state">
              <i class="bi bi-bar-chart-line d-block"></i>
              <p>Tidak ada data untuk periode yang dipilih.</p>
            </div>
          </td></tr>
        <?php else: ?>
          <?php foreach ($summary as $i => $row): ?>
          <tr>
            <td style="color:var(--text-muted);"><?= $i + 1 ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar-sm"><?= mb_strtoupper(mb_substr($row['name'], 0, 1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($row['name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($row['employee_id']) ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($row['department'] ?? '-') ?></td>
            <td class="text-center" style="font-weight:700;color:var(--success);"><?= $row['hadir'] ?? 0 ?></td>
            <td class="text-center" style="font-weight:700;color:var(--warning);">
              <?= ($row['terlambat'] ?? 0) + ($row['terlambat_pulang_awal'] ?? 0) ?>
            </td>
            <td class="text-center" style="font-weight:700;color:var(--info);">
              <?= ($row['pulang_awal'] ?? 0) + ($row['terlambat_pulang_awal'] ?? 0) ?>
            </td>
            <td class="text-center" style="font-weight:700;color:var(--danger);"><?= $row['alpha'] ?? 0 ?></td>
            <td class="text-center" style="font-weight:700;">
              <?= array_sum(array_filter((array)$row, fn($k) => in_array($k, ['hadir','terlambat','pulang_awal','terlambat_pulang_awal','alpha']), ARRAY_FILTER_USE_KEY)) ?>
            </td>
            <td>
              <a href="<?= APP_URL ?>/?p=admin.absensi&user_id=<?= $row['user_id'] ?>&month=<?= $month ?>&year=<?= $year ?>"
                 class="btn btn-outline-primary btn-icon" title="Detail Absensi">
                <i class="bi bi-eye"></i>
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
