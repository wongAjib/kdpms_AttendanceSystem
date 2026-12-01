/**
 * KDPMS Attendance System — Main App JS
 * Utility functions & sidebar behavior
 */

document.addEventListener('DOMContentLoaded', function () {

  // ── Sidebar toggle (mobile) ──────────────────────────────
  const sidebar   = document.getElementById('sidebar');
  const backdrop  = document.getElementById('sidebarBackdrop');
  const toggleBtn = document.getElementById('sidebarToggle');

  function openSidebar() {
    sidebar?.classList.add('open');
    backdrop?.classList.add('show');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    sidebar?.classList.remove('open');
    backdrop?.classList.remove('show');
    document.body.style.overflow = '';
  }

  toggleBtn?.addEventListener('click', openSidebar);
  backdrop?.addEventListener('click', closeSidebar);

  // ── Auto-dismiss alerts ──────────────────────────────────
  document.querySelectorAll('.alert-auto-dismiss').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, 4000);
  });

  // ── Active nav link ──────────────────────────────────────
  const currentPage = new URLSearchParams(window.location.search).get('p') || 'login';
  document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
    const href  = link.getAttribute('href') || '';
    const match = href.includes('p=' + currentPage);
    if (match) link.classList.add('active');
  });

  // ── Confirm dialogs ──────────────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function (e) {
      if (!confirm(this.dataset.confirm || 'Apakah Anda yakin?')) {
        e.preventDefault();
      }
    });
  });

  // ── Toast helper (global) ─────────────────────────────────
  window.showToast = function (message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer')
      || createToastContainer();

    const id   = 'toast_' + Date.now();
    const icons = { success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill',
                    warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
    const colors = { success: '#1dbc7b', danger: '#e53e3e',
                     warning: '#f59e0b', info: '#3b82f6' };

    const html = `
      <div id="${id}" class="toast align-items-center border-0 shadow" role="alert" style="min-width:280px;">
        <div class="d-flex align-items-center p-3 gap-2">
          <i class="bi ${icons[type] || icons.info}" style="color:${colors[type] || colors.info};font-size:18px;"></i>
          <div class="flex-grow-1" style="font-size:13.5px;">${message}</div>
          <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="toast"></button>
        </div>
      </div>`;

    toastContainer.insertAdjacentHTML('beforeend', html);
    const toastEl = document.getElementById(id);
    new bootstrap.Toast(toastEl, { delay: 4000 }).show();
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
  };

  function createToastContainer() {
    const div = document.createElement('div');
    div.id = 'toastContainer';
    div.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    document.body.appendChild(div);
    return div;
  }

  // ── Loading overlay helper ─────────────────────────────────
  window.showLoading = function (message = 'Memproses...') {
    const existing = document.getElementById('loadingOverlay');
    if (existing) return;
    const div = document.createElement('div');
    div.id = 'loadingOverlay';
    div.className = 'loading-overlay';
    div.innerHTML = `
      <div class="loading-box">
        <div class="spinner-border text-primary" role="status" style="width:40px;height:40px;"></div>
        <p>${message}</p>
      </div>`;
    document.body.appendChild(div);
  };

  window.hideLoading = function () {
    document.getElementById('loadingOverlay')?.remove();
  };

  // ── Filter form: submit on change ─────────────────────────
  document.querySelectorAll('.auto-submit select, .auto-submit input[type="date"]')
    .forEach(el => el.addEventListener('change', () => el.closest('form').submit()));

});
