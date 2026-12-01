<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Dashboard';
include __DIR__ . '/../layouts/header.php';

$today = date('Y-m-d');
$hasCheckedIn  = $record && $record['check_in_time'];
$hasCheckedOut = $record && $record['check_out_time'];

$statusLabel = [
  'hadir'                 => ['label' => 'Hadir',                    'class' => 'hadir',       'icon' => 'bi-check-circle-fill'],
  'terlambat'             => ['label' => 'Terlambat',                'class' => 'terlambat',   'icon' => 'bi-clock-fill'],
  'pulang_awal'           => ['label' => 'Pulang Awal',              'class' => 'pulang_awal', 'icon' => 'bi-door-open-fill'],
  'terlambat_pulang_awal' => ['label' => 'Terlambat & Pulang Awal',  'class' => 'terlambat_pulang_awal', 'icon' => 'bi-exclamation-triangle-fill'],
  'alpha'                 => ['label' => 'Alpha / Tidak Hadir',      'class' => 'alpha',       'icon' => 'bi-x-circle-fill'],
];

$currentStatus = $record['status'] ?? null;
$monthNames    = ['','Januari','Februari','Maret','April','Mei','Juni',
                  'Juli','Agustus','September','Oktober','November','Desember'];
?>

<!-- Flash Message -->
<?php $flash = getFlash(); ?>
<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="section-title">Halo, <?= htmlspecialchars(explode(' ', $user['name'])[0]) ?>! 👋</div>
<p class="section-sub">
  <?= date('l', strtotime($today)) ?>, <?= date('d') ?> <?= $monthNames[(int)date('n')] ?> <?= date('Y') ?>
</p>

<!-- Status Absensi Hari Ini -->
<div class="row g-3 mb-4">

  <!-- Status Card -->
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-calendar-check" style="color:var(--secondary);"></i>
        Status Absensi Hari Ini
      </div>
      <div class="card-body text-center py-4">
        <?php if ($currentStatus && isset($statusLabel[$currentStatus])): ?>
          <?php $s = $statusLabel[$currentStatus]; ?>
          <i class="bi <?= $s['icon'] ?> mb-2" style="font-size:40px;color:var(--<?= $currentStatus === 'hadir' ? 'success' : ($currentStatus === 'alpha' ? 'danger' : 'warning') ?>);"></i>
          <div class="badge-status <?= $s['class'] ?> d-inline-flex mt-1 mb-3" style="font-size:13px;padding:6px 14px;">
            <?= $s['label'] ?>
          </div>
        <?php else: ?>
          <i class="bi bi-dash-circle mb-2" style="font-size:40px;color:var(--text-muted);"></i>
          <div class="mb-3" style="color:var(--text-muted);font-size:13px;">Belum absensi hari ini</div>
        <?php endif; ?>

        <div class="d-flex justify-content-center gap-4">
          <div class="text-center">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em;">Masuk</div>
            <div style="font-size:20px;font-weight:800;color:var(--text-primary);font-family:'Plus Jakarta Sans',sans-serif;">
              <?= $record && $record['check_in_time'] ? date('H:i', strtotime($record['check_in_time'])) : '—' ?>
            </div>
          </div>
          <div style="width:1px;background:var(--border);"></div>
          <div class="text-center">
            <div style="font-size:11px;color:var(--text-muted);font-weight:600;text-transform:uppercase;letter-spacing:.04em;">Pulang</div>
            <div style="font-size:20px;font-weight:800;color:var(--text-primary);font-family:'Plus Jakarta Sans',sans-serif;">
              <?= $record && $record['check_out_time'] ? date('H:i', strtotime($record['check_out_time'])) : '—' ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Tombol Absensi -->
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-camera" style="color:var(--secondary);"></i>
        Absensi Sekarang
      </div>
      <div class="card-body d-flex flex-column justify-content-center align-items-center gap-3 py-4">
        <a href="<?= APP_URL ?>/?p=absensi<?= !$hasCheckedIn ? '&mode=checkin' : '&mode=checkout' ?>"
           class="btn btn-<?= !$hasCheckedIn ? 'success' : ($hasCheckedOut ? 'secondary' : 'warning') ?> w-100 py-3"
           style="font-size:15px;"
           <?= $hasCheckedOut ? 'disabled' : '' ?>>
          <?php if (!$hasCheckedIn): ?>
            <i class="bi bi-box-arrow-in-right"></i> Absensi Masuk
          <?php elseif (!$hasCheckedOut): ?>
            <i class="bi bi-box-arrow-right"></i> Absensi Pulang
          <?php else: ?>
            <i class="bi bi-check2-all"></i> Absensi Selesai
          <?php endif; ?>
        </a>
        <div class="d-flex gap-2 w-100">
          <a href="<?= APP_URL ?>/?p=keterangan" class="btn btn-outline-primary flex-fill btn-sm py-2">
            <i class="bi bi-file-earmark-plus"></i> Keterangan
          </a>
          <a href="<?= APP_URL ?>/?p=cuti" class="btn btn-outline-primary flex-fill btn-sm py-2">
            <i class="bi bi-calendar2-range"></i> Ajukan Cuti
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Statistik Bulan Ini -->
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-bar-chart" style="color:var(--secondary);"></i>
        Bulan <?= $monthNames[$month] ?> <?= $year ?>
      </div>
      <div class="card-body">
        <div class="d-flex flex-column gap-2">
          <?php foreach ([
            ['hadir',        'Hadir',               'success'],
            ['terlambat',    'Terlambat',            'warning'],
            ['pulang_awal',  'Pulang Awal',          'info'],
            ['alpha',        'Alpha',                'danger'],
          ] as [$key, $label, $color]): ?>
            <div class="d-flex justify-content-between align-items-center">
              <span style="font-size:13px;color:var(--text-secondary);">
                <span class="badge-status <?= $key ?>" style="padding:2px 8px;"><?= $label ?></span>
              </span>
              <span style="font-weight:700;color:var(--text-primary);">
                <?= $stats[$key] + ($key === 'terlambat' ? ($stats['terlambat_pulang_awal'] ?? 0) : 0) ?>
                <?= $key === 'hadir' ? '<span style="font-size:11px;color:var(--text-muted);font-weight:400;"> hari</span>' : '' ?>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Riwayat Singkat -->
<div class="table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="bi bi-clock-history me-2" style="color:var(--secondary);"></i>Riwayat Absensi Bulan Ini</span>
    <a href="<?= APP_URL ?>/?p=riwayat" class="btn btn-outline-primary btn-sm">
      Lihat Semua <i class="bi bi-arrow-right"></i>
    </a>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Jam Masuk</th>
          <th>Jam Pulang</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($history)): ?>
          <tr><td colspan="4" class="text-center py-4" style="color:var(--text-muted);">
            <i class="bi bi-calendar-x me-1"></i> Belum ada data absensi bulan ini.
          </td></tr>
        <?php else: ?>
          <?php foreach (array_slice($history, 0, 7) as $h):
            $s = $statusLabel[$h['status']] ?? ['label'=>$h['status'],'class'=>'alpha','icon'=>''];
          ?>
          <tr>
            <td style="font-weight:600;">
              <?= date('d M', strtotime($h['date'])) ?>
              <span style="color:var(--text-muted);font-size:11px;font-weight:400;"> (<?= date('D', strtotime($h['date'])) ?>)</span>
            </td>
            <td><?= $h['check_in_time']  ? date('H:i', strtotime($h['check_in_time']))  : '<span style="color:var(--text-muted);">—</span>' ?></td>
            <td><?= $h['check_out_time'] ? date('H:i', strtotime($h['check_out_time'])) : '<span style="color:var(--text-muted);">—</span>' ?></td>
            <td><span class="badge-status <?= $s['class'] ?>"><?= $s['label'] ?></span></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
