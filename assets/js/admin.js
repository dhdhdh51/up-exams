/**
 * UP Exams – Admin Panel JS  v1.0
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {

  /* ─── Sidebar Toggle ────────────────────────────────────────── */
  const toggle  = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('adminSidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
      if (window.innerWidth < 992 &&
          !sidebar.contains(e.target) &&
          !toggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  /* ─── Confirm delete prompts ────────────────────────────────── */
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  /* ─── Auto-submit selects (filters) ────────────────────────── */
  document.querySelectorAll('.auto-submit').forEach(el => {
    el.addEventListener('change', () => el.closest('form').submit());
  });

  /* ─── Data Tables: client-side sort ────────────────────────── */
  document.querySelectorAll('.sortable-table th[data-col]').forEach(th => {
    th.style.cursor = 'pointer';
    th.addEventListener('click', () => sortTable(th));
  });

  /* ─── Inline status toggle ──────────────────────────────────── */
  document.querySelectorAll('.toggle-status-btn').forEach(btn => {
    btn.addEventListener('click', function() {
      const testId = this.dataset.testId;
      fetch(APP_URL + '/api/admin.php?action=toggle_test', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
        body: JSON.stringify({ test_id: testId })
      })
      .then(r => r.json())
      .then(d => { if (d.success) location.reload(); })
      .catch(() => alert('Failed to toggle status.'));
    });
  });

  /* ─── CSV drag-and-drop ─────────────────────────────────────── */
  initDropzones();

  /* ─── Rich text (simple) ────────────────────────────────────── */
  document.querySelectorAll('[data-autoresize]').forEach(ta => {
    ta.addEventListener('input', () => {
      ta.style.height = 'auto';
      ta.style.height = ta.scrollHeight + 'px';
    });
    ta.dispatchEvent(new Event('input'));
  });

});

/* ─── Table Sorting ─────────────────────────────────────────── */
function sortTable(th) {
  const table = th.closest('table');
  const tbody = table.querySelector('tbody');
  const rows  = Array.from(tbody.querySelectorAll('tr'));
  const col   = parseInt(th.dataset.col);
  const asc   = th.dataset.order !== 'asc';
  th.dataset.order = asc ? 'asc' : 'desc';

  table.querySelectorAll('th[data-col]').forEach(h => {
    h.innerHTML = h.innerHTML.replace(/ [▲▼]$/, '');
  });
  th.innerHTML += asc ? ' ▲' : ' ▼';

  rows.sort((a, b) => {
    const va = a.cells[col]?.textContent.trim() || '';
    const vb = b.cells[col]?.textContent.trim() || '';
    const na = parseFloat(va), nb = parseFloat(vb);
    if (!isNaN(na) && !isNaN(nb)) return asc ? na - nb : nb - na;
    return asc ? va.localeCompare(vb) : vb.localeCompare(va);
  });
  rows.forEach(r => tbody.appendChild(r));
}

/* ─── Dropzones ─────────────────────────────────────────────── */
function initDropzones() {
  document.querySelectorAll('.upload-dropzone').forEach(zone => {
    const input       = zone.querySelector('.upload-input');
    const placeholder = zone.querySelector('.upload-placeholder');
    const selected    = zone.querySelector('.upload-selected');
    const nameEl      = zone.querySelector('#selectedFileName, [data-filename]');

    if (!input) return;

    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
    zone.addEventListener('drop', e => {
      e.preventDefault();
      zone.classList.remove('dragover');
      if (e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        showSelectedFile(input, placeholder, selected, nameEl);
      }
    });

    input.addEventListener('change', () => showSelectedFile(input, placeholder, selected, nameEl));
  });
}

function showSelectedFile(input, placeholder, selected, nameEl) {
  if (!input.files[0]) return;
  if (placeholder) placeholder.classList.add('d-none');
  if (selected) selected.classList.remove('d-none');
  if (nameEl) nameEl.textContent = input.files[0].name;
}

/* ─── Bulk action helper ────────────────────────────────────── */
function selectAll(source, cls) {
  document.querySelectorAll('.' + cls).forEach(cb => cb.checked = source.checked);
}

/* ─── Toast notification ────────────────────────────────────── */
function showToast(msg, type = 'success') {
  const id   = 'toast-' + Date.now();
  const icon = type === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill';
  const html = `
    <div id="${id}" class="toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0 position-fixed bottom-0 end-0 m-3" role="alert" style="z-index:9999">
      <div class="d-flex">
        <div class="toast-body fw-500"><i class="bi bi-${icon} me-2"></i>${msg}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>`;
  document.body.insertAdjacentHTML('beforeend', html);
  const el = document.getElementById(id);
  new bootstrap.Toast(el, { delay: 3000 }).show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

/* ─── Expose ────────────────────────────────────────────────── */
window.selectAll = selectAll;
window.showToast = showToast;
window.sortTable = sortTable;
