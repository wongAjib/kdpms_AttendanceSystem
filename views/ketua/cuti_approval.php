<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Persetujuan Cuti (Ketua)';
include __DIR__ . '/../layouts/header.php';
?>

<!-- Flash message -->
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-auto-dismiss mb-3">
    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-x-circle' ?>"></i>
    <?= htmlspecialchars($flash['message']) ?>
  </div>
<?php endif; ?>

<?php
$branchFilter = trim($_GET['branch'] ?? '');
?>
<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
  <div>
    <div class="section-title">Persetujuan Akhir Cuti Karyawan</div>
    <p class="section-sub">
      Sebagai <strong>Ketua</strong>, Anda memonitor seluruh kantor (Pusat & Cabang) dan memberikan keputusan persetujuan akhir pengajuan cuti.
    </p>
  </div>
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <div class="btn-group btn-group-sm" role="group">
      <a href="<?= APP_URL ?>/?p=ketua.cuti" class="btn <?= empty($branchFilter) ? 'btn-primary' : 'btn-outline-primary' ?>">
        <i class="bi bi-buildings"></i> Semua Kantor
      </a>
      <a href="<?= APP_URL ?>/?p=ketua.cuti&branch=pusat" class="btn <?= $branchFilter === 'pusat' ? 'btn-primary' : 'btn-outline-primary' ?>">
        <i class="bi bi-building"></i> Kantor Pusat
      </a>
      <a href="<?= APP_URL ?>/?p=ketua.cuti&branch=cabang" class="btn <?= $branchFilter === 'cabang' ? 'btn-primary' : 'btn-outline-primary' ?>">
        <i class="bi bi-shop"></i> Kantor Cabang
      </a>
    </div>
    <span class="badge-status pulang_awal py-2 px-3">
      <i class="bi bi-shield-check"></i> <?= count($pending) ?> Pengajuan Menunggu Persetujuan
    </span>
  </div>
</div>

<!-- Tabel Pengajuan Menunggu Persetujuan Ketua -->
<div class="table-card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>
      <i class="bi bi-file-earmark-check me-2" style="color:var(--secondary);"></i>
      Daftar Pengajuan Telah Diketahui Manager (Menunggu Keputusan Ketua)
    </span>
    <span class="badge bg-primary" style="font-size:12px;"><?= count($pending) ?> data</span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Periode Cuti</th>
          <th>Durasi</th>
          <th>Alasan Karyawan</th>
          <th>Diverifikasi Manager</th>
          <th class="text-center" style="width:190px;">Keputusan Ketua</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pending)): ?>
          <tr>
            <td colspan="6">
              <div class="empty-state">
                <i class="bi bi-check-all text-success d-block" style="opacity:0.6;font-size:48px;"></i>
                <p>Tidak ada pengajuan cuti yang menunggu persetujuan Anda saat ini.</p>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($pending as $item): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar-sm"><?= mb_strtoupper(mb_substr($item['employee_name'], 0, 1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($item['employee_name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);">
                    <?= htmlspecialchars($item['employee_id']) ?> &bull; <?= htmlspecialchars($item['department'] ?? 'Umum') ?>
                    <span class="badge <?= ($item['branch'] ?? 'pusat') === 'cabang' ? 'bg-info-subtle text-info border' : 'bg-primary-subtle text-primary border' ?> ms-1" style="font-size:10px;">
                      <?= ucfirst($item['branch'] ?? 'pusat') ?>
                    </span>
                  </div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:600;white-space:nowrap;">
                <?= date('d M Y', strtotime($item['start_date'])) ?>
              </div>
              <div style="font-size:11.5px;color:var(--text-muted);white-space:nowrap;">
                s/d <?= date('d M Y', strtotime($item['end_date'])) ?>
              </div>
            </td>
            <td>
              <span class="badge bg-primary" style="font-size:12px;">
                <?= $item['days_count'] ?> Hari Kerja
              </span>
            </td>
            <td style="max-width:200px;">
              <span title="<?= htmlspecialchars($item['reason']) ?>"
                    style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;">
                <?= htmlspecialchars($item['reason']) ?>
              </span>
            </td>
            <td style="font-size:12px;">
              <?php if (($item['employee_role'] ?? '') === 'manager' || empty($item['manager_id'])): ?>
                <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size:11px;padding:4px 8px;">
                  <i class="bi bi-person-badge me-1"></i>Pengajuan Manager
                </span>
                <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">
                  Langsung ke Ketua
                </div>
              <?php else: ?>
                <div style="font-weight:600;color:var(--success);">
                  <i class="bi bi-person-check me-1"></i><?= htmlspecialchars($item['manager_name'] ?? 'Manager') ?>
                </div>
                <?php if (!empty($item['manager_note'])): ?>
                  <div style="font-size:11px;color:var(--text-secondary);font-style:italic;">
                    &ldquo;<?= htmlspecialchars($item['manager_note']) ?>&rdquo;
                  </div>
                <?php endif; ?>
                <div style="font-size:10.5px;color:var(--text-muted);">
                  <?= $item['manager_action_at'] ? date('d/m/Y H:i', strtotime($item['manager_action_at'])) : '-' ?>
                </div>
              <?php endif; ?>
            </td>
            <td class="text-center">
              <div class="d-flex gap-1 justify-content-center">
                <!-- Tombol Setujui -->
                <button type="button" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1"
                        onclick="openApproveKetuaModal(<?= htmlspecialchars(json_encode($item)) ?>)"
                        title="Setujui pengajuan cuti secara resmi">
                  <i class="bi bi-check-circle"></i> Setujui
                </button>
                <!-- Tombol Tolak -->
                <button type="button" class="btn btn-danger btn-sm d-inline-flex align-items-center gap-1"
                        onclick="openRejectKetuaModal(<?= htmlspecialchars(json_encode($item)) ?>)"
                        title="Tolak pengajuan cuti">
                  <i class="bi bi-x-circle"></i> Tolak
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Setujui (Approve Ketua) -->
<div class="modal fade" id="modalApproveKetua" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-success">
          <i class="bi bi-check2-circle text-success me-2"></i>Persetujuan Akhir Cuti
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/?p=ketua.cuti">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="approve">
        <input type="hidden" name="cuti_id" id="approve_cuti_id">
        <div class="modal-body">
          <p class="mb-2">
            Anda akan memberikan <strong>persetujuan akhir</strong> cuti untuk karyawan:
          </p>
          <div class="p-2 mb-3 rounded" style="background:#f0fdf4;border:1px solid #bbf7d0;">
            <div class="fw-bold text-success" id="approve_emp_name">-</div>
            <div class="small text-muted" id="approve_period">-</div>
            <div class="small mt-1" id="approve_mgr_info" style="color:#15803d;">-</div>
          </div>
          <div class="mb-3">
            <label for="approve_note" class="form-label">Catatan / Arahan Ketua (Opsional):</label>
            <input type="text" name="note" id="approve_note" class="form-control"
                   placeholder="Misal: Disetujui. Selamat beristirahat.">
          </div>
          <div class="small text-muted" style="font-size:11.5px;">
            <i class="bi bi-info-circle me-1"></i>
            Setelah disetujui, kuota cuti tahunan karyawan akan resmi terpotong sejumlah hari kerja yang diajukan.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success">
            <i class="bi bi-check2-all"></i> Ya, Setujui Cuti Resmi
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tolak (Reject Ketua) -->
<div class="modal fade" id="modalRejectKetua" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-danger">
          <i class="bi bi-x-octagon text-danger me-2"></i>Tolak Pengajuan Cuti (Ketua)
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/?p=ketua.cuti">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="cuti_id" id="reject_cuti_id">
        <div class="modal-body">
          <p class="mb-2">
            Menolak pengajuan cuti untuk karyawan:
          </p>
          <div class="p-2 mb-3 rounded" style="background:#fee2e2;border:1px solid #fecaca;">
            <div class="fw-bold" id="reject_emp_name">-</div>
            <div class="small text-muted" id="reject_period">-</div>
          </div>
          <div class="mb-3">
            <label for="reject_note" class="form-label">Alasan Penolakan <span class="text-danger">*</span>:</label>
            <textarea name="note" id="reject_note" class="form-control" rows="3" required
                      placeholder="Jelaskan alasan penolakan..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">
            <i class="bi bi-x-octagon"></i> Tolak Pengajuan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openApproveKetuaModal(item) {
  document.getElementById('approve_cuti_id').value = item.id;
  document.getElementById('approve_emp_name').textContent = item.employee_name + ' (' + item.employee_id + ')';
  document.getElementById('approve_period').textContent = 'Periode: ' + item.start_date + ' s/d ' + item.end_date + ' (' + item.days_count + ' Hari Kerja)';
  if (item.employee_role === 'manager' || !item.manager_name) {
    document.getElementById('approve_mgr_info').textContent = 'Pengajuan langsung dari Manager (tanpa verifikasi perantara).';
  } else {
    document.getElementById('approve_mgr_info').textContent = 'Telah diverifikasi oleh: ' + item.manager_name;
  }
  document.getElementById('approve_note').value = '';
  new bootstrap.Modal(document.getElementById('modalApproveKetua')).show();
}

function openRejectKetuaModal(item) {
  document.getElementById('reject_cuti_id').value = item.id;
  document.getElementById('reject_emp_name').textContent = item.employee_name + ' (' + item.employee_id + ')';
  document.getElementById('reject_period').textContent = 'Periode: ' + item.start_date + ' s/d ' + item.end_date + ' (' + item.days_count + ' Hari Kerja)';
  document.getElementById('reject_note').value = '';
  new bootstrap.Modal(document.getElementById('modalRejectKetua')).show();
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
