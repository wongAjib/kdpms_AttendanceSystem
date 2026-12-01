<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Riwayat Absensi';
include __DIR__ . '/../layouts/header.php';

$statusLabel = [
  'hadir'                 => ['label' => 'Hadir',                   'class' => 'hadir'],
  'terlambat'             => ['label' => 'Terlambat',               'class' => 'terlambat'],
  'pulang_awal'           => ['label' => 'Pulang Awal',             'class' => 'pulang_awal'],
  'terlambat_pulang_awal' => ['label' => 'Terlambat & Pulang Awal', 'class' => 'terlambat_pulang_awal'],
  'alpha'                 => ['label' => 'Alpha',                   'class' => 'alpha'],
];
$monthNames = ['','Januari','Februari','Maret','April','Mei','Juni',
               'Juli','Agustus','September','Oktober','November','Desember'];
?>

<div class="section-title">Riwayat Absensi Saya</div>
<p class="section-sub">
  Riwayat absensi alternatif bulan <?= $monthNames[$month] ?> <?= $year ?>
</p>

<!-- Filter -->
<form method="GET" action="<?= APP_URL ?>/" class="mb-4">
  <input type="hidden" name="p" value="riwayat">
  <div class="row g-2 align-items-end">
    <div class="col-sm-4 col-md-3">
      <label class="form-label">Bulan</label>
      <select name="month" class="form-select" onchange="this.form.submit()">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?= $m ?>" <?= $m === $month ? 'selected' : '' ?>>
            <?= $monthNames[$m] ?>
          </option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="col-sm-3 col-md-2">
      <label class="form-label">Tahun</label>
      <select name="year" class="form-select" onchange="this.form.submit()">
        <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
          <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>
  </div>
</form>

<!-- Ringkasan Bulan -->
<?php
$countByStatus = ['hadir' => 0, 'terlambat' => 0, 'pulang_awal' => 0, 'terlambat_pulang_awal' => 0, 'alpha' => 0];
foreach ($records as $r) {
  if (isset($countByStatus[$r['status']])) $countByStatus[$r['status']]++;
}
?>
<div class="row g-2 mb-4">
  <?php foreach ([
    ['hadir',        'Hadir',               'success', 'bi-check-circle',         'hadir'],
    ['terlambat',    'Terlambat',            'warning', 'bi-clock',                'terlambat'],
    ['pulang_awal',  'Pulang Awal',          'info',    'bi-door-open',            'pulang-awal'],
    ['alpha',        'Alpha',                'danger',  'bi-x-circle',             'alpha'],
  ] as [$key, $label, $color, $icon, $cardClass]): ?>
    <div class="col-6 col-md-3">
      <div class="stat-card <?= $cardClass ?>">
        <div class="stat-icon <?= $cardClass ?>">
          <i class="bi <?= $icon ?>"></i>
        </div>
        <div class="stat-info">
          <div class="stat-value"><?= $countByStatus[$key] + ($key === 'terlambat' ? ($countByStatus['terlambat_pulang_awal'] ?? 0) : 0) ?></div>
          <div class="stat-label"><?= $label ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Tabel Riwayat -->
<div class="table-card">
  <div class="card-header">
    <i class="bi bi-table me-2" style="color:var(--secondary);"></i>
    Detail Absensi — <?= $monthNames[$month] ?> <?= $year ?>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Hari</th>
          <th>Jam Masuk</th>
          <th>Jam Pulang</th>
          <th>Status</th>
          <th>Dikoreksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr>
            <td colspan="6">
              <div class="empty-state">
                <i class="bi bi-calendar-x d-block"></i>
                <p>Tidak ada data absensi untuk bulan ini.</p>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($records as $r):
            $s = $statusLabel[$r['status']] ?? ['label' => $r['status'], 'class' => 'alpha'];
          ?>
          <tr>
            <td style="font-weight:600;"><?= date('d M Y', strtotime($r['date'])) ?></td>
            <td style="color:var(--text-secondary);"><?= date('l', strtotime($r['date'])) ?></td>
            <td>
              <?= $r['check_in_time']
                ? '<strong>' . date('H:i', strtotime($r['check_in_time'])) . '</strong>'
                : '<span style="color:var(--text-muted);">—</span>' ?>
            </td>
            <td>
              <?= $r['check_out_time']
                ? '<strong>' . date('H:i', strtotime($r['check_out_time'])) . '</strong>'
                : '<span style="color:var(--text-muted);">—</span>' ?>
            </td>
            <td><span class="badge-status <?= $s['class'] ?>"><?= $s['label'] ?></span></td>
            <td>
              <?php if ($r['is_corrected']): ?>
                <span class="badge-status alpha" title="<?= htmlspecialchars($r['correction_note'] ?? '') ?>">
                  <i class="bi bi-pencil-square"></i> Ya
                </span>
              <?php else: ?>
                <span style="color:var(--text-muted);font-size:12px;">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
