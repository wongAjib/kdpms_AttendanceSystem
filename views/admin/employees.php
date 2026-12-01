<?php
if (!defined('APP_NAME')) exit;
$pageTitle = 'Manajemen Karyawan';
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
    <div class="section-title">Manajemen Karyawan</div>
    <p class="section-sub">Tambah, ubah, dan nonaktifkan akun karyawan.</p>
  </div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
    <i class="bi bi-person-plus"></i> Tambah Karyawan
  </button>
</div>

<!-- Filter -->
<div class="card mb-4">
  <div class="card-body py-3">
    <form method="GET" action="<?= APP_URL ?>/" class="row g-2 align-items-end">
      <input type="hidden" name="p" value="admin.karyawan">
      <div class="col-sm-5 col-md-3">
        <input type="text" name="q" class="form-control" placeholder="Cari nama / NIP / email..."
               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
      </div>
      <div class="col-sm-4 col-md-3">
        <select name="department" class="form-select">
          <option value="">Semua Departemen</option>
          <?php foreach ($depts as $d): ?>
            <option value="<?= htmlspecialchars($d) ?>"
              <?= ($_GET['department'] ?? '') === $d ? 'selected' : '' ?>>
              <?= htmlspecialchars($d) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-3 col-md-2">
        <select name="branch" class="form-select">
          <option value="">Semua Cabang</option>
          <option value="pusat"  <?= ($_GET['branch'] ?? '') === 'pusat'  ? 'selected' : '' ?>>Kantor Pusat</option>
          <option value="cabang" <?= ($_GET['branch'] ?? '') === 'cabang' ? 'selected' : '' ?>>Kantor Cabang</option>
        </select>
      </div>
      <div class="col-sm-3 col-md-2">
        <select name="status" class="form-select">
          <option value="">Semua Status</option>
          <option value="active"   <?= ($_GET['status'] ?? '') === 'active'   ? 'selected' : '' ?>>Aktif</option>
          <option value="inactive" <?= ($_GET['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
      </div>
      <div class="col-auto">
        <a href="<?= APP_URL ?>/?p=admin.karyawan" class="btn btn-outline-primary"><i class="bi bi-x-circle"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel -->
<div class="table-card">
  <div class="card-header">
    <i class="bi bi-people me-2" style="color:var(--secondary);"></i>
    Daftar Karyawan
    <span class="badge bg-secondary ms-2"><?= $total ?> karyawan</span>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Karyawan</th>
          <th>NIP</th>
          <th>Cabang</th>
          <th>Departemen</th>
          <th>Role</th>
          <th>Status</th>
          <th>Bergabung</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($employees)): ?>
          <tr><td colspan="8">
            <div class="empty-state">
              <i class="bi bi-people d-block"></i>
              <p>Tidak ada karyawan ditemukan.</p>
            </div>
          </td></tr>
        <?php else: ?>
          <?php foreach ($employees as $emp): ?>
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar-sm"><?= mb_strtoupper(mb_substr($emp['name'], 0, 1)) ?></div>
                <div>
                  <div style="font-weight:600;font-size:13px;"><?= htmlspecialchars($emp['name']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($emp['email']) ?></div>
                </div>
              </div>
            </td>
            <td style="font-weight:600;font-size:13px;"><?= htmlspecialchars($emp['employee_id']) ?></td>
            <td>
              <span class="badge <?= ($emp['branch'] ?? 'pusat') === 'cabang' ? 'bg-info-subtle text-info border' : 'bg-primary-subtle text-primary border' ?>" style="font-size:11px;">
                <i class="bi <?= ($emp['branch'] ?? 'pusat') === 'cabang' ? 'bi-shop' : 'bi-building' ?> me-1"></i>
                <?= ucfirst($emp['branch'] ?? 'pusat') ?>
              </span>
            </td>
            <td style="font-size:13px;color:var(--text-secondary);"><?= htmlspecialchars($emp['department'] ?? '-') ?></td>
            <td>
              <?php
                $roleLabels = [
                    'admin'          => 'Admin',
                    'hr'             => 'HR',
                    'ketua'          => 'Ketua',
                    'manager'        => 'Manager',
                    'karyawan_tetap' => 'Karyawan Tetap',
                    'karyawan'       => 'Karyawan Kontrak',
                ];
                $roleColor = [
                    'admin'          => 'alpha',
                    'hr'             => 'terlambat',
                    'ketua'          => 'alpha',
                    'manager'        => 'terlambat',
                    'karyawan_tetap' => 'hadir',
                    'karyawan'       => 'izin',
                ];
              ?>
              <span class="badge-status <?= $roleColor[$emp['role']] ?? 'hadir' ?>" style="font-size:11px;">
                <?= $roleLabels[$emp['role']] ?? ucfirst(str_replace('_', ' ', $emp['role'])) ?>
              </span>
            </td>
            <td>
              <?php if ($emp['is_active']): ?>
                <span class="badge-status hadir" style="font-size:11px;">Aktif</span>
              <?php else: ?>
                <span class="badge-status alpha" style="font-size:11px;">Nonaktif</span>
              <?php endif; ?>
            </td>
            <td style="font-size:12px;color:var(--text-muted);">
              <?= date('d M Y', strtotime($emp['created_at'])) ?>
            </td>
            <td>
              <div class="d-flex gap-1">
                <button type="button"
                        class="btn btn-warning btn-icon"
                        title="Edit"
                        onclick="openEditModal(<?= htmlspecialchars(json_encode($emp)) ?>)">
                  <i class="bi bi-pencil"></i>
                </button>
                <?php if ($emp['id'] !== currentUserId()): ?>
                  <form method="POST" action="<?= APP_URL ?>/?p=admin.karyawan"
                        onsubmit="return confirm('<?= $emp['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> karyawan ini?')">
                    <?= csrfField() ?>
                    <input type="hidden" name="action"  value="toggle_status">
                    <input type="hidden" name="user_id" value="<?= $emp['id'] ?>">
                    <button type="submit"
                            class="btn btn-icon <?= $emp['is_active'] ? 'btn-danger' : 'btn-success' ?>"
                            title="<?= $emp['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                      <i class="bi <?= $emp['is_active'] ? 'bi-person-x' : 'bi-person-check' ?>"></i>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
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
            $qp = array_merge($_GET, ['pg' => $i]); ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= APP_URL ?>/?<?= http_build_query($qp) ?>"><?= $i ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    </div>
  <?php endif; ?>
</div>


<!-- ── Modal Tambah Karyawan ───────────────────────────────── -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius);border:none;box-shadow:var(--shadow-lg);">
      <div class="modal-header" style="border-bottom:1px solid var(--border);">
        <h5 class="modal-title" id="modalTambahLabel">
          <i class="bi bi-person-plus me-2" style="color:var(--secondary);"></i>Tambah Karyawan
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/?p=admin.karyawan">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" required placeholder="Nama Lengkap">
            </div>
            <div class="col-sm-6">
              <label class="form-label">NIP <span class="text-danger">*</span></label>
              <input type="text" name="employee_id" class="form-control" required placeholder="Contoh: EMP001">
            </div>
            <div class="col-sm-6">
              <label class="form-label">Email <span class="text-danger">*</span></label>
              <input type="email" name="email" class="form-control" required placeholder="email@kdpms.com">
            </div>
            <div class="col-sm-6">
              <label class="form-label">Password <span class="text-danger">*</span></label>
              <input type="password" name="password" class="form-control" required minlength="6"
                     placeholder="Min. 6 karakter">
            </div>
            <div class="col-sm-6">
              <label class="form-label">Role <span class="text-danger">*</span></label>
              <select name="role" class="form-select" required>
                <option value="karyawan_tetap">Karyawan Tetap</option>
                <option value="karyawan">Karyawan Kontrak</option>
                <option value="manager">Manager</option>
                <option value="ketua">Ketua</option>
                <option value="hr">HR</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Kantor / Cabang <span class="text-danger">*</span></label>
              <select name="branch" class="form-select" required>
                <option value="pusat">Kantor Pusat</option>
                <option value="cabang">Kantor Cabang</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Status Kepegawaian</label>
              <select name="employment_status" class="form-select">
                <option value="tetap">Tetap (Hak Cuti 12 Hari/Thn)</option>
                <option value="kontrak">Kontrak</option>
                <option value="magang">Magang</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Departemen</label>
              <input type="text" name="department" class="form-control" placeholder="Contoh: IT, Marketing...">
            </div>
            <div class="col-sm-6">
              <label class="form-label">No. Telepon</label>
              <input type="text" name="phone" class="form-control" placeholder="08xx-xxxx-xxxx">
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--border);">
          <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-person-plus"></i> Simpan Karyawan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>


<!-- ── Modal Edit Karyawan ─────────────────────────────────── -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius);border:none;box-shadow:var(--shadow-lg);">
      <div class="modal-header" style="border-bottom:1px solid var(--border);">
        <h5 class="modal-title" id="modalEditLabel">
          <i class="bi bi-pencil me-2" style="color:var(--warning);"></i>Edit Karyawan
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="<?= APP_URL ?>/?p=admin.karyawan" id="formEdit">
        <?= csrfField() ?>
        <input type="hidden" name="action"  value="update">
        <input type="hidden" name="user_id" id="edit_user_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>
            <div class="col-sm-6">
              <label class="form-label">NIP</label>
              <input type="text" name="employee_id" id="edit_employee_id" class="form-control" required>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" id="edit_email" class="form-control" required>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Password Baru <small style="color:var(--text-muted);">(kosongkan jika tidak diubah)</small></label>
              <input type="password" name="password" class="form-control" minlength="6" placeholder="Min. 6 karakter">
            </div>
            <div class="col-sm-6">
              <label class="form-label">Role</label>
              <select name="role" id="edit_role" class="form-select">
                <option value="karyawan_tetap">Karyawan Tetap</option>
                <option value="karyawan">Karyawan Kontrak</option>
                <option value="manager">Manager</option>
                <option value="ketua">Ketua</option>
                <option value="hr">HR</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Kantor / Cabang <span class="text-danger">*</span></label>
              <select name="branch" id="edit_branch" class="form-select" required>
                <option value="pusat">Kantor Pusat</option>
                <option value="cabang">Kantor Cabang</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Status Kepegawaian</label>
              <select name="employment_status" id="edit_employment_status" class="form-select">
                <option value="tetap">Tetap (Hak Cuti 12 Hari/Thn)</option>
                <option value="kontrak">Kontrak</option>
                <option value="magang">Magang</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="form-label">Departemen</label>
              <input type="text" name="department" id="edit_department" class="form-control">
            </div>
            <div class="col-sm-6">
              <label class="form-label">No. Telepon</label>
              <input type="text" name="phone" id="edit_phone" class="form-control">
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid var(--border);">
          <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-warning">
            <i class="bi bi-save2"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>


<script>
function openEditModal(emp) {
  document.getElementById('edit_user_id').value           = emp.id;
  document.getElementById('edit_name').value              = emp.name;
  document.getElementById('edit_employee_id').value       = emp.employee_id;
  document.getElementById('edit_email').value             = emp.email;
  document.getElementById('edit_role').value              = emp.role;
  document.getElementById('edit_branch').value            = emp.branch || 'pusat';
  document.getElementById('edit_employment_status').value = emp.employment_status || (emp.role === 'karyawan_tetap' ? 'tetap' : 'kontrak');
  document.getElementById('edit_department').value        = emp.department ?? '';
  document.getElementById('edit_phone').value             = emp.phone ?? '';
  new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
