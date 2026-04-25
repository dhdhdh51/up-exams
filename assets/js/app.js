/**
 * UP Exams – Main Application JS  v1.0
 */

'use strict';

/* ─── Dark Mode Toggle ──────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {

  // Theme toggle button
  const themeBtn = document.getElementById('themeToggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      fetch(APP_URL + '/api/auth.php?action=toggle_dark', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
        body: JSON.stringify({ csrf_token: CSRF_TOKEN })
      })
      .then(r => r.json())
      .then(d => {
        if (d.success) {
          const html = document.documentElement;
          const dark = d.dark_mode === 1;
          html.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
          document.body.classList.toggle('dark-mode', dark);
          themeBtn.querySelector('i').className = dark ? 'bi bi-sun-fill' : 'bi bi-moon-fill';
          localStorage.setItem('darkMode', dark ? '1' : '0');
        }
      })
      .catch(() => {
        // Fallback: toggle locally
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        document.documentElement.setAttribute('data-bs-theme', dark ? 'light' : 'dark');
      });
    });
  }

  /* ─── Admin Sidebar Toggle ──────────────────────────────────── */
  const sidebarToggle = document.getElementById('sidebarToggle');
  const adminSidebar  = document.getElementById('adminSidebar');
  if (sidebarToggle && adminSidebar) {
    sidebarToggle.addEventListener('click', () => {
      adminSidebar.classList.toggle('open');
    });
    // Close on outside click
    document.addEventListener('click', e => {
      if (!adminSidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
        adminSidebar.classList.remove('open');
      }
    });
  }

  /* ─── Notifications ─────────────────────────────────────────── */
  const notifBtn = document.getElementById('notifBtn');
  if (notifBtn && USER_LOGGED_IN) {
    loadNotifications();
    notifBtn.addEventListener('click', () => markNotificationsRead());
  }

  /* ─── Flash auto-dismiss ─────────────────────────────────────── */
  const flash = document.querySelector('.alert.alert-success, .alert.alert-info');
  if (flash) {
    setTimeout(() => {
      flash.classList.remove('show');
      setTimeout(() => flash.remove(), 300);
    }, 4000);
  }

  /* ─── Smooth scroll for anchor links ────────────────────────── */
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
      const target = document.querySelector(a.getAttribute('href'));
      if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    });
  });

  /* ─── Back-to-top ────────────────────────────────────────────── */
  const backToTop = createBackToTop();
  window.addEventListener('scroll', () => {
    backToTop.style.display = window.scrollY > 400 ? 'flex' : 'none';
  });

});

/* ─── Notification Helpers ──────────────────────────────────── */
function loadNotifications() {
  fetch(APP_URL + '/api/exam.php?action=notifications', {
    headers: { 'X-CSRF-Token': CSRF_TOKEN }
  })
  .then(r => r.json())
  .then(d => {
    if (!d.success) return;
    const dot  = document.getElementById('notifDot');
    const list = document.getElementById('notifList');
    if (d.unread > 0 && dot) dot.classList.remove('d-none');
    if (list && d.data.length) {
      list.innerHTML = d.data.map(n => `
        <a href="${n.link || '#'}" class="d-flex align-items-start gap-3 p-3 border-bottom text-decoration-none hover-bg">
          <i class="bi bi-bell-fill text-primary mt-1"></i>
          <div>
            <div class="fw-600 small">${escHtml(n.title)}</div>
            ${n.body ? `<div class="text-muted" style="font-size:12px">${escHtml(n.body)}</div>` : ''}
            <div class="text-muted" style="font-size:11px">${timeAgoJs(n.created_at)}</div>
          </div>
        </a>`).join('');
    }
  }).catch(() => {});
}

function markNotificationsRead() {
  const dot = document.getElementById('notifDot');
  if (dot) dot.classList.add('d-none');
  fetch(APP_URL + '/api/exam.php?action=mark_read', {
    method: 'POST',
    headers: { 'X-CSRF-Token': CSRF_TOKEN }
  }).catch(() => {});
}

/* ─── Utilities ─────────────────────────────────────────────── */
function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str || '';
  return d.innerHTML;
}

function timeAgoJs(dateStr) {
  if (!dateStr) return '';
  const diff = Math.floor((Date.now() - new Date(dateStr).getTime()) / 1000);
  if (diff < 60)    return 'just now';
  if (diff < 3600)  return Math.floor(diff/60)   + 'm ago';
  if (diff < 86400) return Math.floor(diff/3600)  + 'h ago';
  return Math.floor(diff/86400) + 'd ago';
}

function createBackToTop() {
  const btn = document.createElement('button');
  btn.innerHTML = '<i class="bi bi-chevron-up"></i>';
  btn.className = 'back-to-top-btn';
  btn.setAttribute('aria-label', 'Back to top');
  btn.style.cssText = `
    position:fixed;bottom:24px;right:24px;z-index:999;
    width:40px;height:40px;border-radius:50%;border:none;
    background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;
    display:none;align-items:center;justify-content:center;
    cursor:pointer;box-shadow:0 4px 12px rgba(124,58,237,.4);
    font-size:1rem;transition:all .2s;
  `;
  btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
  document.body.appendChild(btn);
  return btn;
}

/* ─── Form helpers ──────────────────────────────────────────── */
function togglePass(fieldId, btn) {
  const field = document.getElementById(fieldId);
  if (!field) return;
  const isPass = field.type === 'password';
  field.type = isPass ? 'text' : 'password';
  const icon = btn.querySelector('i');
  if (icon) icon.className = isPass ? 'bi bi-eye-slash' : 'bi bi-eye';
}

/* ─── Expose globally ───────────────────────────────────────── */
window.togglePass = togglePass;
