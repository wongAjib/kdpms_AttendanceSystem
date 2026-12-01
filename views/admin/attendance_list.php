<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Data Absensi';
include __DIR__ . '/../layouts/header.php';

$statusLabel = ['hadir'=>['Hadir','hadir'],'terlambat'=>['Terlambat','terlambat'],'pulang_awal'=>['Pulang Awal','pulang_awal'],'terlambat_pulang_awal'=>['Terlambat & Pulang Awal','terlambat_pulang_awal'],'alpha'=>['Alpha','alpha']];
$monthNames  = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

$flash = getFlash();

$curFilterType = $filters['filter_type'] ?? 'single';
$dateSingle    = $filters['date'] ?? date('Y-m-d');
$startDate     = $filters['start_date'] ?? date('Y-m-01');
$endDate       = $filters['end_date'] ?? date('Y-m-d');

// Deskripsi Periode untuk header tabel
if ($curFilterType === 'range') {
    if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
        $periodeText = 'Periode ' . date('d M Y', strtotime($filters['start_date'])) . ' s/d ' . date('d M Y', strtotime($filters['end_date']));
    } elseif (!empty($filters['start_date'])) {
        $periodeText = 'Mulai ' . date('d M Y', strtotime($filters['start_date']));
    } elseif (!empty($filters['end_date'])) {
        $periodeText = 'Sampai ' . date('d M Y', strtotime($filters['end_date']));
    } else {
        $periodeText = 'Semua Periode';
    }
} else {
    $periodeText = !empty($filters['date']) ? 'Tanggal ' . date('d M Y', strtotime($filters['date'])) : 'Semua Tanggal';
}
?>

<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-start mb-1 flex-wrap gap-2">
  <div>
    <div class="section-title">Data Absensi</div>
    <p class="section-sub">Seluruh data absensi alternatif karyawan KDPMS.</p>
  </div>
  <?php $curUserRole = $userRole ?? currentUser()['role']; ?>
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
    <!-- Pilihan Mode Filter Tanggal -->
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2 pb-2" style="border-bottom:1px solid var(--border);">
      <div class="d-flex align-items-center gap-2">
        <span style="font-size:12.5px;font-weight:600;color:var(--text-secondary);">
          <i class="bi bi-funnel me-1"></i> Mode Tanggal:
        </span>
        <div class="btn-group btn-group-sm" role="group">
          <button type="button" class="btn <?= $curFilterType === 'single' ? 'btn-primary' : 'btn-outline-primary' ?>" id="btnModeSingle" onclick="switchDateMode('single')">
            <i class="bi bi-calendar-event me-1"></i> 1 Hari
          </button>
          <button type="button" class="btn <?= $curFilterType === 'range' ? 'btn-primary' : 'btn-outline-primary' ?>" id="btnModeRange" onclick="switchDateMode('range')">
            <i class="bi bi-calendar-range me-1"></i> Rentang Periode
          </button>
        </div>
      </div>

      <!-- Template Cepat untuk Rentang Periode -->
      <div id="rangePresets" class="<?= $curFilterType === 'range' ? 'd-flex' : 'd-none' ?> align-items-center gap-1 flex-wrap">
        <span class="text-muted" style="font-size:11.5px;">Pilihan Cepat:</span>
        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:11.5px;" onclick="setRangePreset('today')">Hari Ini</button>
        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:11.5px;" onclick="setRangePreset('week')">7 Hari Terakhir</button>
        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:11.5px;" onclick="setRangePreset('month')">Bulan Ini</button>
        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:11.5px;" onclick="setRangePreset('last_month')">Bulan Lalu</button>
      </div>
    </div>

    <form method="GET" action="<?= APP_URL ?>/" class="row g-2 align-items-end" id="formFilterAbsensi">
      <input type="hidden" name="p" value="admin.absensi">
      <input type="hidden" name="filter_type" id="filter_type_input" value="<?= htmlspecialchars($curFilterType) ?>">

      <!-- Input Mode 1 Hari -->
      <div class="col-sm-6 col-md-3" id="containerSingle" style="<?= $curFilterType === 'single' ? '' : 'display:none;' ?>">
        <label class="form-label">Tanggal (1 Hari)</label>
        <input type="date" name="date" id="input_date" class="form-control" value="<?= htmlspecialchars($dateSingle) ?>" <?= $curFilterType === 'single' ? '' : 'disabled' ?>>
      </div>

      <!-- Input Mode Rentang Periode: Tanggal Awal & Tanggal Akhir -->
      <div class="col-sm-6 col-md-2" id="containerStart" style="<?= $curFilterType === 'range' ? '' : 'display:none;' ?>">
        <label class="form-label">Periode Awal</label>
        <input type="date" name="start_date" id="input_start_date" class="form-control" value="<?= htmlspecialchars($startDate) ?>" <?= $curFilterType === 'range' ? '' : 'disabled' ?>>
      </div>
      <div class="col-sm-6 col-md-2" id="containerEnd" style="<?= $curFilterType === 'range' ? '' : 'display:none;' ?>">
        <label class="form-label">Periode Akhir</label>
        <input type="date" name="end_date" id="input_end_date" class="form-control" value="<?= htmlspecialchars($endDate) ?>" <?= $curFilterType === 'range' ? '' : 'disabled' ?>>
      </div>

      <?php if (in_array($curUserRole, ['admin', 'ketua'], true)): ?>
        <div class="col-sm-4 col-md-2">
          <label class="form-label">Kantor / Cabang</label>
          <select name="branch" class="form-select">
            <option value="">Semua Kantor</option>
            <option value="pusat" <?= ($filters['branch'] ?? '') === 'pusat' ? 'selected' : '' ?>>Kantor Pusat</option>
            <option value="cabang" <?= ($filters['branch'] ?? '') === 'cabang' ? 'selected' : '' ?>>Kantor Cabang</option>
          </select>
        </div>
      <?php endif; ?>

      <div class="col-sm-4 col-md-2">
        <label class="form-label">Departemen</label>
        <select name="department" class="form-select">
          <option value="">Semua Dept</option>
          <?php foreach ($depts as $d): ?>
            <option value="<?= htmlspecialchars($d) ?>" <?= ($filters['department'] ?? '') === $d ? 'selected' : '' ?>>
              <?= htmlspecialchars($d) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-sm-4 col-md-2">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <?php foreach ($statusLabel as $k => $v): ?>
            <option value="<?= $k ?>" <?= ($filters['status'] ?? '') === $k ? 'selected' : '' ?>><?= $v[0] ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-sm-4 col-md-2">
        <label class="form-label">Karyawan</label>
        <select name="user_id" class="form-select">
          <option value="">Semua Karyawan</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= ($filters['user_id'] ?? '') == $u['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($u['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-sm-6 col-md-1">
        <button type="submit" class="btn btn-primary w-100" title="Terapkan Filter">
          <i class="bi bi-search"></i>
        </button>
      </div>
      <div class="col-sm-6 col-md-1">
        <a href="<?= APP_URL ?>/?p=admin.absensi" class="btn btn-outline-primary w-100" title="Reset Filter">
          <i class="bi bi-arrow-counterclockwise"></i>
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel -->
<div class="table-card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>
      <i class="bi bi-table me-2" style="color:var(--secondary);"></i>
      Daftar Absensi &mdash; <strong style="color:var(--primary);"><?= htmlspecialchars($periodeText) ?></strong>
      <span class="badge bg-secondary ms-2" style="font-size:12px;"><?= $total ?> data</span>
    </span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Tanggal</th>
          <th>Jam Masuk</th>
          <th>Jam Pulang</th>
          <th>Lokasi</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($records)): ?>
          <tr><td colspan="7">
            <div class="empty-state">
              <i class="bi bi-calendar-x d-block"></i>
              <p>Tidak ada data untuk filter yang dipilih.</p>
            </div>
          </td></tr>
        <?php else: ?>
          <?php foreach ($records as $r):
            $sl = $statusLabel[$r['status']] ?? [$r['status'],'alpha'];
          ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar-sm"><?= mb_strtoupper(mb_substr($r['name'],0,1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($r['name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);">
                    <?= htmlspecialchars($r['employee_id']) ?> · <?= htmlspecialchars($r['department'] ?? '-') ?>
                    <span class="badge <?= ($r['branch'] ?? 'pusat') === 'cabang' ? 'bg-info-subtle text-info border' : 'bg-primary-subtle text-primary border' ?> ms-1" style="font-size:10px;">
                      <?= ucfirst($r['branch'] ?? 'pusat') ?>
                    </span>
                  </div>
                </div>
              </div>
            </td>
            <td style="font-weight:600;white-space:nowrap;"><?= date('d M Y', strtotime($r['date'])) ?></td>
            <td>
              <?php if ($r['check_in_time']): ?>
                <strong><?= date('H:i', strtotime($r['check_in_time'])) ?></strong>
                <?php if ($r['check_in_lat']): ?>
                  <a href="https://www.google.com/maps?q=<?= $r['check_in_lat'] ?>,<?= $r['check_in_lng'] ?>"
                     target="_blank" class="ms-1" title="Lihat di Maps" style="font-size:11px;">
                    <i class="bi bi-geo-alt-fill" style="color:var(--secondary);"></i>
                  </a>
                <?php endif; ?>
                <?php if ($r['check_in_photo']): ?>
                  <a href="<?= APP_URL ?>/?p=foto&f=<?= urlencode($r['check_in_photo']) ?>"
                     target="_blank" class="ms-1" title="Lihat Foto" style="font-size:11px;">
                    <i class="bi bi-image" style="color:var(--success);"></i>
                  </a>
                <?php endif; ?>
              <?php else: ?>
                <span style="color:var(--text-muted);">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($r['check_out_time']): ?>
                <strong><?= date('H:i', strtotime($r['check_out_time'])) ?></strong>
                <?php if ($r['check_out_photo']): ?>
                  <a href="<?= APP_URL ?>/?p=foto&f=<?= urlencode($r['check_out_photo']) ?>"
                     target="_blank" class="ms-1" title="Lihat Foto" style="font-size:11px;">
                    <i class="bi bi-image" style="color:var(--success);"></i>
                  </a>
                <?php endif; ?>
              <?php else: ?>
                <span style="color:var(--text-muted);">—</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($r['check_in_lat']): ?>
                <a href="https://www.google.com/maps?q=<?= $r['check_in_lat'] ?>,<?= $r['check_in_lng'] ?>"
                   target="_blank" style="font-size:12px;color:var(--secondary);">
                  <i class="bi bi-geo-alt"></i> Lihat Peta
                </a>
              <?php else: ?>
                <span style="color:var(--text-muted);font-size:12px;">Tidak ada</span>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge-status <?= $sl[1] ?>"><?= $sl[0] ?></span>
              <?php if ($r['is_corrected']): ?>
                <br><span style="font-size:10px;color:var(--warning);">
                  <i class="bi bi-pencil-square"></i> Dikoreksi
                </span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (isAdmin()): ?>
                <a href="<?= APP_URL ?>/?p=admin.absensi.edit&id=<?= $r['id'] ?>"
                   class="btn btn-warning btn-icon" title="Koreksi Data">
                  <i class="bi bi-pencil-square"></i>
                </a>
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

<script>
function switchDateMode(mode) {
  const btnSingle = document.getElementById('btnModeSingle');
  const btnRange  = document.getElementById('btnModeRange');
  const typeInput = document.getElementById('filter_type_input');
  const cSingle   = document.getElementById('containerSingle');
  const cStart    = document.getElementById('containerStart');
  const cEnd      = document.getElementById('containerEnd');
  const presets   = document.getElementById('rangePresets');
  const inDate    = document.getElementById('input_date');
  const inStart   = document.getElementById('input_start_date');
  const inEnd     = document.getElementById('input_end_date');

  typeInput.value = mode;

  if (mode === 'single') {
    btnSingle.className = 'btn btn-primary';
    btnRange.className  = 'btn btn-outline-primary';
    cSingle.style.display = '';
    cStart.style.display  = 'none';
    cEnd.style.display    = 'none';
    presets.classList.add('d-none');
    presets.classList.remove('d-flex');

    inDate.disabled  = false;
    inStart.disabled = true;
    inEnd.disabled   = true;
  } else {
    btnSingle.className = 'btn btn-outline-primary';
    btnRange.className  = 'btn btn-primary';
    cSingle.style.display = 'none';
    cStart.style.display  = '';
    cEnd.style.display    = '';
    presets.classList.remove('d-none');
    presets.classList.add('d-flex');

    inDate.disabled  = true;
    inStart.disabled = false;
    inEnd.disabled   = false;
  }
}

function setRangePreset(type) {
  const inStart = document.getElementById('input_start_date');
  const inEnd   = document.getElementById('input_end_date');
  const now = new Date();

  function formatDate(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  }

  if (type === 'today') {
    const todayStr = formatDate(now);
    inStart.value = todayStr;
    inEnd.value   = todayStr;
  } else if (type === 'week') {
    const past = new Date();
    past.setDate(now.getDate() - 6);
    inStart.value = formatDate(past);
    inEnd.value   = formatDate(now);
  } else if (type === 'month') {
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
    inStart.value = formatDate(firstDay);
    inEnd.value   = formatDate(now);
  } else if (type === 'last_month') {
    const firstDayLastMonth = new Date(now.getFullYear(), now.getMonth() - 1, 1);
    const lastDayLastMonth  = new Date(now.getFullYear(), now.getMonth(), 0);
    inStart.value = formatDate(firstDayLastMonth);
    inEnd.value   = formatDate(lastDayLastMonth);
  }
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
