<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Dashboard Admin';
include __DIR__ . '/../layouts/header.php';

$monthNames = ['','Januari','Februari','Maret','April','Mei','Juni',
               'Juli','Agustus','September','Oktober','November','Desember'];
$flash = getFlash();
?>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div>
    <div class="section-title mb-0">Dashboard</div>
    <p class="section-sub mb-0">
      Ringkasan absensi hari ini, <?= date('d') ?> <?= $monthNames[(int)date('n')] ?> <?= date('Y') ?>
    </p>
  </div>
  <?php if (in_array($userRole, ['ketua', 'admin'], true)): ?>
    <div class="btn-group mt-2 mt-sm-0" role="group">
      <a href="<?= APP_URL ?>/?p=admin.dashboard" class="btn btn-sm <?= empty($selectedBranch) ? 'btn-primary' : 'btn-outline-primary' ?>">
        <i class="bi bi-buildings"></i> Semua Kantor
      </a>
      <a href="<?= APP_URL ?>/?p=admin.dashboard&branch=pusat" class="btn btn-sm <?= $selectedBranch === 'pusat' ? 'btn-primary' : 'btn-outline-primary' ?>">
        <i class="bi bi-building"></i> Kantor Pusat
      </a>
      <a href="<?= APP_URL ?>/?p=admin.dashboard&branch=cabang" class="btn btn-sm <?= $selectedBranch === 'cabang' ? 'btn-primary' : 'btn-outline-primary' ?>">
        <i class="bi bi-shop"></i> Kantor Cabang
      </a>
    </div>
  <?php else: ?>
    <div class="mt-2 mt-sm-0">
      <span class="badge bg-secondary-subtle text-dark px-3 py-2 border">
        <i class="bi bi-geo-alt-fill text-danger me-1"></i> Kantor <?= ucfirst($selectedBranch ?? 'pusat') ?>
      </span>
    </div>
  <?php endif; ?>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
  <?php
  $stats_total = (int)($totalEmp ?: 0);
  $s = $todayStats;
  $statCards = [
    ['label' => 'Total Karyawan',  'value' => $totalEmp,                   'class' => 'total',      'icon' => 'bi-people-fill'],
    ['label' => 'Hadir',           'value' => $s['hadir'] ?? 0,            'class' => 'hadir',      'icon' => 'bi-check-circle-fill'],
    ['label' => 'Terlambat',       'value' => ($s['terlambat'] ?? 0) + ($s['terlambat_pulang_awal'] ?? 0), 'class' => 'terlambat', 'icon' => 'bi-clock-fill'],
    ['label' => 'Pulang Awal',     'value' => ($s['pulang_awal'] ?? 0) + ($s['terlambat_pulang_awal'] ?? 0), 'class' => 'pulang-awal', 'icon' => 'bi-door-open-fill'],
    ['label' => 'Alpha',           'value' => $s['alpha'] ?? 0,            'class' => 'alpha',      'icon' => 'bi-x-circle-fill'],
    ['label' => 'Keterangan Hari Ini', 'value' => $todayReq,              'class' => 'keterangan', 'icon' => 'bi-file-earmark-text-fill'],
  ];
  ?>
  <?php foreach ($statCards as $card): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <div class="stat-card <?= $card['class'] ?>">
        <div class="stat-icon <?= $card['class'] ?>">
          <i class="bi <?= $card['icon'] ?>"></i>
        </div>
        <div class="stat-info">
          <div class="stat-value"><?= $card['value'] ?></div>
          <div class="stat-label"><?= $card['label'] ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">

  <!-- Absensi Terbaru Hari Ini -->
  <div class="col-lg-7">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-check me-2" style="color:var(--secondary);"></i>Absensi Hari Ini</span>
        <a href="<?= APP_URL ?>/?p=admin.absensi" class="btn btn-outline-primary btn-sm">
          Lihat Semua <i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>Karyawan</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php if (empty($todayRecords)): ?>
              <tr><td colspan="4" class="text-center py-3" style="color:var(--text-muted);">
                Belum ada data absensi hari ini.
              </td></tr>
            <?php else:
              $statusLabel = ['hadir'=>['Hadir','hadir'],'terlambat'=>['Terlambat','terlambat'],'pulang_awal'=>['Pulang Awal','pulang_awal'],'terlambat_pulang_awal'=>['Terlambat & Pulang Awal','terlambat_pulang_awal'],'alpha'=>['Alpha','alpha']];
              foreach ($todayRecords as $r):
                $sl = $statusLabel[$r['status']] ?? [$r['status'],'alpha'];
            ?>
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
                <td><?= $r['check_in_time']  ? date('H:i', strtotime($r['check_in_time']))  : '—' ?></td>
                <td><?= $r['check_out_time'] ? date('H:i', strtotime($r['check_out_time'])) : '—' ?></td>
                <td><span class="badge-status <?= $sl[1] ?>"><?= $sl[0] ?></span></td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Keterangan Terbaru -->
  <div class="col-lg-5">
    <div class="table-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-file-earmark-text me-2" style="color:var(--secondary);"></i>Keterangan Terbaru</span>
        <a href="<?= APP_URL ?>/?p=admin.keterangan" class="btn btn-outline-primary btn-sm">
          Lihat Semua <i class="bi bi-arrow-right"></i>
        </a>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>Karyawan</th><th>Jenis</th><th>Tanggal</th></tr>
          </thead>
          <tbody>
            <?php if (empty($recentRequests)): ?>
              <tr><td colspan="3" class="text-center py-3" style="color:var(--text-muted);">
                Belum ada pengajuan.
              </td></tr>
            <?php else:
              foreach ($recentRequests as $req):
            ?>
              <tr>
                <td>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($req['name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);">
                    <?= htmlspecialchars($req['employee_id']) ?>
                    <span class="badge <?= ($req['branch'] ?? 'pusat') === 'cabang' ? 'bg-info-subtle text-info border' : 'bg-primary-subtle text-primary border' ?> ms-1" style="font-size:10px;">
                      <?= ucfirst($req['branch'] ?? 'pusat') ?>
                    </span>
                  </div>
                </td>
                <td>
                  <span class="badge-status <?= $req['type'] === 'terlambat' ? 'terlambat' : 'pulang_awal' ?>" style="font-size:11px;">
                    <?= $req['type'] === 'terlambat' ? 'Terlambat' : 'Pulang Awal' ?>
                  </span>
                </td>
                <td style="font-size:12px;color:var(--text-secondary);">
                  <?= date('d/m/Y', strtotime($req['date'])) ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Quick Links --> 
    <div class="card mt-3">
      <div class="card-header"><i class="bi bi-lightning me-2" style="color:var(--accent);"></i>Akses Cepat</div>
      <div class="card-body d-grid gap-2">
        <a href="<?= APP_URL ?>/?p=admin.laporan" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-bar-chart-line"></i> Buat Laporan Bulanan
        </a>
        <?php if (isAdmin()): ?>
          <a href="<?= APP_URL ?>/?p=admin.karyawan" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-person-plus"></i> Tambah Karyawan
          </a>
          <a href="<?= APP_URL ?>/?p=admin.hari-libur" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-calendar-x"></i> Kelola Hari Libur
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
