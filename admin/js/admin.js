'use strict';

/* ---- CSRF TOKEN HELPER ---- */
function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

/**
 * Append csrf_token to a URLSearchParams or FormData object.
 * Usage: adminFetch(url, appendCsrf(new URLSearchParams({action:'foo'})))
 */
function appendCsrf(params) {
  if (params instanceof URLSearchParams) {
    params.append('csrf_token', getCsrfToken());
  } else if (params instanceof FormData) {
    params.append('csrf_token', getCsrfToken());
  }
  return params;
}

/* ---- THEME TOGGLE (admin) ---- */
(function initAdminTheme() {
  const saved = localStorage.getItem('adminTheme') || 'light';
  if (saved === 'light') document.body.classList.add('light-mode');
})();

document.getElementById('adminThemeToggle')?.addEventListener('click', () => {
  document.body.classList.toggle('light-mode');
  localStorage.setItem('adminTheme', document.body.classList.contains('light-mode') ? 'light' : 'dark');
});

/* ---- SIDEBAR TOGGLE (mobile) ---- */
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('sidebar');

if (sidebarToggle && sidebar) {
  // Create backdrop
  const backdrop = document.createElement('div');
  backdrop.className = 'sidebar-backdrop';
  document.body.appendChild(backdrop);

  sidebarToggle.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    backdrop.classList.toggle('show');
  });

  backdrop.addEventListener('click', () => {
    sidebar.classList.remove('open');
    backdrop.classList.remove('show');
  });
}

/* ---- AUTO-REFRESH NOTIFICATION COUNT ---- */
function refreshNotifCount() {
  fetch('../php/get_data.php?type=unread_count')
    .then(r => r.json())
    .then(data => {
      if (!data.success) return;
      const notifCount = document.querySelector('.notif-count');
      if (notifCount) {
        if (data.notifications > 0) {
          notifCount.textContent = data.notifications;
          notifCount.style.display = 'flex';
        } else {
          notifCount.style.display = 'none';
        }
      }
      // Update sidebar badges
      const msgBadge = document.querySelector('.nav-item[href="messages.php"] .nav-badge');
      if (msgBadge) {
        msgBadge.textContent = data.messages;
        msgBadge.style.display = data.messages > 0 ? 'inline-flex' : 'none';
      }
    })
    .catch(() => {});
}

// Refresh every 30 seconds
setInterval(refreshNotifCount, 30000);

/* ---- MODAL CLOSE ON OVERLAY CLICK ---- */
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) {
      overlay.classList.remove('open');
    }
  });
});

/* ---- CLOSE MODAL ON ESC ---- */
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
  }
});

/* ---- CONFIRM BEFORE DANGEROUS ACTIONS ---- */
document.querySelectorAll('[data-confirm]').forEach(btn => {
  btn.addEventListener('click', e => {
    if (!confirm(btn.dataset.confirm)) e.preventDefault();
  });
});

/* ---- FLASH MESSAGES (auto-hide) ---- */
document.querySelectorAll('.alert').forEach(alert => {
  setTimeout(() => {
    alert.style.opacity = '0';
    alert.style.transition = 'opacity 0.4s ease';
    setTimeout(() => alert.remove(), 400);
  }, 4000);
});

/* ---- TABLE SEARCH ---- */
const tableSearch = document.getElementById('tableSearch');
if (tableSearch) {
  tableSearch.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.admin-table tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

/* ---- ACTIVE NAV ITEM ---- */
const currentPath = window.location.pathname.split('/').pop();
document.querySelectorAll('.nav-item').forEach(item => {
  const href = item.getAttribute('href');
  if (href && href === currentPath) {
    item.classList.add('active');
  }
});
