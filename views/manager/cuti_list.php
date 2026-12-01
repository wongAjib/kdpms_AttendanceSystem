<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Verifikasi Cuti (Manager)';
include __DIR__ . '/../layouts/header.php';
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
    <div class="section-title">Verifikasi Pengajuan Cuti</div>
    <p class="section-sub">
      Sebagai <strong>Manager (Kantor <?= ucfirst($user['branch'] ?? 'pusat') ?>)</strong>, Anda bertugas mengetahui dan meneruskan pengajuan cuti karyawan tetap di cabang Anda ke Ketua, atau menolaknya jika tidak memenuhi syarat.
    </p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge bg-secondary-subtle text-dark border px-3 py-2">
      <i class="bi bi-geo-alt-fill text-danger me-1"></i> Kantor <?= ucfirst($user['branch'] ?? 'pusat') ?>
    </span>
    <a href="<?= APP_URL ?>/?p=cuti" class="btn btn-primary btn-sm">
      <i class="bi bi-calendar-plus me-1"></i> Ajukan Cuti Saya
    </a>
    <span class="badge-status terlambat py-2 px-3">
      <i class="bi bi-hourglass-split"></i> <?= count($pending) ?> Menunggu Diverifikasi
    </span>
  </div>
</div>

<!-- Tabel Pengajuan Menunggu Manager -->
<div class="table-card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>
      <i class="bi bi-inbox me-2" style="color:var(--secondary);"></i>
      Daftar Pengajuan Cuti Baru (Menunggu Diketahui)
    </span>
    <span class="badge bg-warning text-dark" style="font-size:12px;"><?= count($pending) ?> data</span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>Periode Cuti</th>
          <th>Durasi</th>
          <th>Alasan Cuti</th>
          <th>Tgl Diajukan</th>
          <th class="text-center" style="width:180px;">Aksi Manager</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pending)): ?>
          <tr>
            <td colspan="6">
              <div class="empty-state">
                <i class="bi bi-check-circle-fill text-success d-block" style="opacity:0.6;"></i>
                <p>Tidak ada pengajuan cuti yang menunggu verifikasi Anda saat ini.</p>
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
            <td style="max-width:220px;">
              <span title="<?= htmlspecialchars($item['reason']) ?>"
                    style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;">
                <?= htmlspecialchars($item['reason']) ?>
              </span>
            </td>
            <td style="font-size:12px;color:var(--text-muted);white-space:nowrap;">
              <?= date('d/m/Y H:i', strtotime($item['created_at'])) ?>
            </td>
            <td class="text-center">
              <div class="d-flex gap-1 justify-content-center">
                <!-- Tombol Ketahui & Teruskan -->
                <button type="button" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1"
                        onclick="openApproveModal(<?= htmlspecialchars(json_encode($item)) ?>)"
                        title="Ketahui dan teruskan ke Ketua">
                  <i class="bi bi-check-lg"></i> Ketahui
                </button>
                <!-- Tombol Tolak -->
                <button type="button" class="btn btn-danger btn-sm d-inline-flex align-items-center gap-1"
                        onclick="openRejectModal(<?= htmlspecialchars(json_encode($item)) ?>)"
                        title="Tolak pengajuan cuti ini">
                  <i class="bi bi-x-lg"></i> Tolak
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

<!-- Modal Ketahui & Teruskan (Approve) -->
<div class="modal fade" id="modalApproveManager" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="bi bi-check2-circle text-success me-2"></i>Ketahui &amp; Teruskan ke Ketua
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/?p=manager.cuti">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="approve">
        <input type="hidden" name="cuti_id" id="approve_cuti_id">
        <div class="modal-body">
          <p class="mb-2">
            Anda akan memverifikasi dan meneruskan pengajuan cuti dari:
          </p>
          <div class="p-2 mb-3 rounded" style="background:#f8fafc;border:1px solid #e2e8f0;">
            <div class="fw-bold" id="approve_emp_name">-</div>
            <div class="small text-muted" id="approve_period">-</div>
          </div>
          <div class="mb-3">
            <label for="approve_note" class="form-label">Catatan Tambahan (Opsional):</label>
            <input type="text" name="note" id="approve_note" class="form-control"
                   placeholder="Misal: Pekerjaan sementara dialihkan ke rekan tim.">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success">
            <i class="bi bi-send-check"></i> Ya, Teruskan ke Ketua
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tolak (Reject) -->
<div class="modal fade" id="modalRejectManager" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title text-danger">
          <i class="bi bi-x-circle text-danger me-2"></i>Tolak Pengajuan Cuti
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/?p=manager.cuti">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="cuti_id" id="reject_cuti_id">
        <div class="modal-body">
          <p class="mb-2">
            Tolak pengajuan cuti untuk:
          </p>
          <div class="p-2 mb-3 rounded" style="background:#fee2e2;border:1px solid #fecaca;">
            <div class="fw-bold" id="reject_emp_name">-</div>
            <div class="small text-muted" id="reject_period">-</div>
          </div>
          <div class="mb-3">
            <label for="reject_note" class="form-label">Alasan Penolakan <span class="text-danger">*</span>:</label>
            <textarea name="note" id="reject_note" class="form-control" rows="3" required
                      placeholder="Jelaskan alasan penolakan agar karyawan memahami..."></textarea>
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
function openApproveModal(item) {
  document.getElementById('approve_cuti_id').value = item.id;
  document.getElementById('approve_emp_name').textContent = item.employee_name + ' (' + item.employee_id + ')';
  document.getElementById('approve_period').textContent = 'Periode: ' + item.start_date + ' s/d ' + item.end_date + ' (' + item.days_count + ' Hari Kerja)';
  document.getElementById('approve_note').value = '';
  new bootstrap.Modal(document.getElementById('modalApproveManager')).show();
}

function openRejectModal(item) {
  document.getElementById('reject_cuti_id').value = item.id;
  document.getElementById('reject_emp_name').textContent = item.employee_name + ' (' + item.employee_id + ')';
  document.getElementById('reject_period').textContent = 'Periode: ' + item.start_date + ' s/d ' + item.end_date + ' (' + item.days_count + ' Hari Kerja)';
  document.getElementById('reject_note').value = '';
  new bootstrap.Modal(document.getElementById('modalRejectManager')).show();
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
