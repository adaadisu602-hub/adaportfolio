'use strict';

/* ---- THEME TOGGLE ---- */
(function initTheme() {
  // Default to dark mode. Only apply light-mode if the user explicitly saved 'light'.
  // This matches the inline preload script in index.php which also defaults to dark.
  const saved = localStorage.getItem('theme');
  if (saved === 'light') document.body.classList.add('light-mode');
})();

document.getElementById('themeToggle')?.addEventListener('click', () => {
  document.body.classList.toggle('light-mode');
  localStorage.setItem('theme', document.body.classList.contains('light-mode') ? 'light' : 'dark');
});

/* ---- LOADER — removed ---- */
document.addEventListener('DOMContentLoaded', () => {
  initReveal();
  animateSkills();
  animateStats();
  initNavCursor();
});

/* ---- CURSOR (disabled — uses CSS custom cursor instead) ---- */

/* ---- NAVBAR ---- */
window.addEventListener('scroll', () => {
  document.getElementById('navbar').classList.toggle('scrolled', window.scrollY > 50);
  document.getElementById('backTop').classList.toggle('visible', window.scrollY > 400);
});

/* ---- MOBILE MENU ---- */
const hamburger    = document.getElementById('hamburger');
const mobileMenu   = document.getElementById('mobileMenu');
const mobileOverlay = document.getElementById('mobileOverlay');

function openMobile() {
  mobileMenu.classList.add('open');
  mobileOverlay.classList.add('open');
  document.body.classList.add('menu-open');
  hamburger.classList.add('is-open');
  hamburger.setAttribute('aria-expanded','true');
}
function closeMobileMenu() {
  mobileMenu.classList.remove('open');
  mobileOverlay.classList.remove('open');
  document.body.classList.remove('menu-open');
  hamburger.classList.remove('is-open');
  hamburger.setAttribute('aria-expanded','false');
}

/* ---- HAMBURGER ICON ANIMATION ---- */
hamburger.addEventListener('click', () => {
  if (mobileMenu.classList.contains('open')) closeMobileMenu();
  else openMobile();
});
mobileOverlay.addEventListener('click', closeMobileMenu);
document.getElementById('mobileClose').addEventListener('click', closeMobileMenu);
document.querySelectorAll('.mobile-link').forEach(l => l.addEventListener('click', () => {
  closeMobileMenu();
}));
/* Close on Escape */
document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && mobileMenu.classList.contains('open')) closeMobileMenu();
});

/* ---- TYPED TEXT — roles from DB via hidden element ---- */
const rolesRaw = document.getElementById('heroRoles')?.dataset.roles || '';
const roles = rolesRaw.split('|').map(r => r.trim()).filter(r => r.length > 0);
const typedEl = document.getElementById('typedText');
let roleIdx = 0;
let hasInitialText = typedEl && typedEl.textContent.trim().length > 0;
let isDeleting = hasInitialText;
let charIdx = hasInitialText ? typedEl.textContent.trim().length : 0;

function typeEffect() {
  if (!typedEl || roles.length === 0) return;
  const current = roles[roleIdx];
  if (isDeleting) {
    typedEl.textContent = current.substring(0, charIdx--);
    if (charIdx < 0) {
      isDeleting = false;
      roleIdx = (roleIdx + 1) % roles.length;
      setTimeout(typeEffect, 400);
      return;
    }
    setTimeout(typeEffect, 45);
  } else {
    typedEl.textContent = current.substring(0, charIdx++);
    if (charIdx > current.length) {
      isDeleting = true;
      setTimeout(typeEffect, 2000);
      return;
    }
    setTimeout(typeEffect, 75);
  }
}
setTimeout(typeEffect, hasInitialText ? 2200 : 600);

/* ---- BACK TO TOP ---- */
document.getElementById('backTop').addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

/* ---- SMOOTH SCROLL ---- */
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const target = document.querySelector(a.getAttribute('href'));
    if (target) { e.preventDefault(); target.scrollIntoView({ behavior: 'smooth' }); }
  });
});

/* ---- REVEAL ON SCROLL ---- */
function initReveal() {
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
  }, { threshold: 0.12 });
  document.querySelectorAll('.reveal,.reveal-left,.reveal-right').forEach(el => obs.observe(el));
}

/* ---- SKILL BARS + RINGS + COUNTERS ---- */
function animateSkills() {
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        // Linear bars
        e.target.querySelectorAll('.sk-bar-fill,.skl-bar-fill,.skill-fill').forEach(bar => {
          bar.style.width = (bar.dataset.width || 0) + '%';
        });

        // SVG radial rings
        e.target.querySelectorAll('.skl-ring-fill').forEach(circle => {
          const targetOffset = parseFloat(circle.dataset.targetOffset);
          circle.style.strokeDashoffset = targetOffset;
        });

        // Percentage counters inside rings
        e.target.querySelectorAll('.skl-pct[data-target]').forEach(el => {
          const target = parseInt(el.dataset.target);
          if (isNaN(target)) return;
          let cur = 0;
          const step = Math.ceil(target / 50);
          const t = setInterval(() => {
            cur = Math.min(cur + step, target);
            el.textContent = cur + '%';
            if (cur >= target) clearInterval(t);
          }, 28);
        });

        obs.unobserve(e.target);
      }
    });
  }, { threshold: 0.15 });

  const grid = document.getElementById('skillsGrid');
  if (grid) obs.observe(grid);
}

/* ---- SKILL TABS ---- */
document.querySelectorAll('.skill-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.skill-tab').forEach(t => t.classList.remove('active'));
    tab.classList.add('active');
    const cat = tab.dataset.cat;
    document.querySelectorAll('.sk-parent,.skill-card').forEach(card => {
      card.classList.toggle('hidden', cat !== 'all' && card.dataset.cat !== cat);
    });
  });
});

/* ---- COUNTER ANIMATION ---- */
function animateStats() {
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        e.target.querySelectorAll('.stat-num').forEach(el => {
          // If it has no data-target (text value like "Student"), leave it as-is
          if (!el.dataset.target) return;
          const target = parseInt(el.dataset.target);
          // If the value is not a valid number, just show it as plain text
          if (isNaN(target)) {
            el.textContent = el.dataset.target;
            return;
          }
          let current = 0;
          const step = Math.ceil(target / 40);
          const timer = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = current + '+';
            if (current >= target) clearInterval(timer);
          }, 40);
        });
        obs.unobserve(e.target);
      }
    });
  }, { threshold: 0.15 });
  const stats = document.querySelector('.hero-stats, .hv2-stats');
  if (stats) obs.observe(stats);
}

/* ---- PROJECT FILTER — handled by Projects v2 ---- */

/* ---- PROJECT HOVER VIDEO — handled by Projects v2 ---- */
/* ---- VIDEO AUTO-COVER — handled by Projects v2 ---- */

/* ---- REVIEWS — grid layout, no slider needed ---- */

/* ---- STAR RATING ---- */
const stars = document.querySelectorAll('#starRating i');
const ratingInput = document.getElementById('ratingInput');
let selectedRating = 5;

function updateStars(val) {
  stars.forEach((s, i) => s.classList.toggle('dim', i >= val));
}
updateStars(5);

stars.forEach((star, i) => {
  star.addEventListener('mouseenter', () => updateStars(i + 1));
  star.addEventListener('mouseleave', () => updateStars(selectedRating));
  star.addEventListener('click', () => {
    selectedRating = i + 1;
    ratingInput.value = selectedRating;
    updateStars(selectedRating);
  });
});

/* ---- CSRF TOKEN REFRESH ---- */
async function refreshCsrfToken() {
  try {
    const res = await fetch('php/get_csrf.php');
    const data = await res.json();
    if (data.token) {
      // Update all csrf_token hidden fields on the page
      document.querySelectorAll('input[name="csrf_token"]').forEach(el => {
        el.value = data.token;
      });
      return data.token;
    }
  } catch { /* silent */ }
  return null;
}

/* ---- CONTACT FORM ---- */
document.getElementById('contactForm')?.addEventListener('submit', async e => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  const msg = document.getElementById('contactMsg');
  btn.disabled = true;
  btn.innerHTML = '<span>Sending...</span><i class="fa-solid fa-spinner fa-spin"></i>';

  try {
    const fd = new FormData(e.target);
    let res = await fetch('php/send_message.php', { method: 'POST', body: fd });
    let data = await res.json();

    // If token expired, refresh and retry once
    if (!data.success && data.message && data.message.toLowerCase().includes('session')) {
      await refreshCsrfToken();
      const fd2 = new FormData(e.target);
      res = await fetch('php/send_message.php', { method: 'POST', body: fd2 });
      data = await res.json();
    }

    msg.className = 'form-msg ' + (data.success ? 'success' : 'error');
    msg.textContent = data.message;
    if (data.success) e.target.reset();
  } catch {
    msg.className = 'form-msg error';
    msg.textContent = 'Network error. Please try again.';
  }

  btn.disabled = false;
  btn.innerHTML = '<span>Send Message</span><i class="fa-solid fa-paper-plane"></i>';
  setTimeout(() => { msg.className = 'form-msg'; msg.textContent = ''; }, 6000);
});

/* ---- REVIEW FORM ---- */
document.getElementById('reviewForm')?.addEventListener('submit', async e => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  const msg = document.getElementById('reviewMsg');
  btn.disabled = true;

  try {
    const fd = new FormData(e.target);
    let res = await fetch('php/submit_review.php', { method: 'POST', body: fd });
    let data = await res.json();

    // If token expired, refresh and retry once
    if (!data.success && data.message && data.message.toLowerCase().includes('session')) {
      await refreshCsrfToken();
      const fd2 = new FormData(e.target);
      res = await fetch('php/submit_review.php', { method: 'POST', body: fd2 });
      data = await res.json();
    }

    msg.className = 'form-msg ' + (data.success ? 'success' : 'error');
    msg.textContent = data.message;
    if (data.success) { e.target.reset(); updateStars(5); selectedRating = 5; ratingInput.value = 5; }
  } catch {
    msg.className = 'form-msg error';
    msg.textContent = 'Network error. Please try again.';
  }

  btn.disabled = false;
  setTimeout(() => { msg.className = 'form-msg'; msg.textContent = ''; }, 6000);
});

/* ---- DESIGN LIGHTBOX — handled by Projects v2 ---- */

/* ---- NAV CURSOR GLOW ---- */
function initNavCursor() {
  const navbar = document.getElementById('navbar');
  const glow   = document.getElementById('navCursorGlow');
  if (!navbar || !glow) return;

  navbar.addEventListener('mousemove', e => {
    const rect = navbar.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const y = e.clientY - rect.top;
    glow.style.left = x + 'px';
    glow.style.top  = y + 'px';
  });

  navbar.addEventListener('mouseleave', () => {
    glow.style.opacity = '0';
  });

  navbar.addEventListener('mouseenter', () => {
    glow.style.opacity = '1';
  });
}

/* ---- HERO PARTICLE CANVAS ---- */
(function initParticles() {
  const canvas = document.getElementById('heroParticles');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  let W, H, particles = [], rafId = null;

  function resize() {
    W = canvas.width  = canvas.offsetWidth;
    H = canvas.height = canvas.offsetHeight;
  }
  resize();
  window.addEventListener('resize', resize);

  const COLORS = ['rgba(56,189,248,', 'rgba(129,140,248,', 'rgba(192,132,252,', 'rgba(236,72,153,', 'rgba(16,185,129,'];

  function rand(min, max) { return Math.random() * (max - min) + min; }

  function createParticle() {
    const color = COLORS[Math.floor(Math.random() * COLORS.length)];
    return {
      x: rand(0, W), y: rand(0, H),
      r: rand(1, 2.5),
      dx: rand(-0.3, 0.3), dy: rand(-0.5, -0.1),
      alpha: rand(0.25, 0.8),
      fade: rand(0.002, 0.006),
      color
    };
  }

  // 40 particles — lightweight and subtle
  for (let i = 0; i < 40; i++) particles.push(createParticle());

  function draw() {
    ctx.clearRect(0, 0, W, H);
    particles.forEach((p, i) => {
      p.x += p.dx; p.y += p.dy;
      p.alpha -= p.fade;
      if (p.alpha <= 0 || p.y < -10) particles[i] = createParticle();
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = p.color + p.alpha + ')';
      ctx.fill();
    });
    rafId = requestAnimationFrame(draw);
  }

  function start() { if (!rafId) rafId = requestAnimationFrame(draw); }
  function stop()  { if (rafId)  { cancelAnimationFrame(rafId); rafId = null; } }

  // Pause the loop when the tab is hidden — resumes on return
  document.addEventListener('visibilitychange', () => {
    document.hidden ? stop() : start();
  });

  start();
})();

/* ---- PORTRAIT CARD MOUSE TILT ---- */
(function initPortraitTilt() {
  const card = document.querySelector('.hv2-portrait-card') || document.getElementById('hero3dCard');
  if (!card) return;
  const MAX_ROT = 8;
  card.addEventListener('mousemove', e => {
    const rect = card.getBoundingClientRect();
    const dx = (e.clientX - rect.left - rect.width  / 2) / (rect.width  / 2);
    const dy = (e.clientY - rect.top  - rect.height / 2) / (rect.height / 2);
    card.style.transform = `perspective(800px) rotateX(${-dy * MAX_ROT}deg) rotateY(${dx * MAX_ROT}deg) scale3d(1.02,1.02,1.02)`;
  });
  card.addEventListener('mouseleave', () => {
    card.style.transition = 'transform 0.6s cubic-bezier(0.16,1,0.3,1)';
    card.style.transform  = 'perspective(800px) rotateX(0deg) rotateY(0deg) scale3d(1,1,1)';
    setTimeout(() => { card.style.transition = ''; }, 600);
  });
  card.addEventListener('mouseenter', () => { card.style.transition = 'none'; });
})();

/* ---- HERO REVEAL: entrance on load ---- */
(function heroEntrance() {
  const inner = document.querySelector('.hv2-inner, .hero-inner');
  if (!inner) return;
  inner.style.opacity = '0';
  inner.style.transform = 'translateY(24px)';
  inner.style.transition = 'opacity 0.9s cubic-bezier(0.16,1,0.3,1), transform 0.9s cubic-bezier(0.16,1,0.3,1)';
  requestAnimationFrame(() => requestAnimationFrame(() => {
    inner.style.opacity = '1';
    inner.style.transform = 'translateY(0)';
  }));
})();

/* ── SCROLL PROGRESS BAR ── */
(function initScrollProgress() {
  const bar = document.getElementById('scrollProgress');
  if (!bar) return;
  window.addEventListener('scroll', () => {
    const total  = document.documentElement.scrollHeight - window.innerHeight;
    const pct    = total > 0 ? (window.scrollY / total) * 100 : 0;
    bar.style.width = pct + '%';
  }, { passive: true });
})();

/* ── STICKY HIRE ME CTA ── */
(function initStickyHire() {
  const hire = document.getElementById('stickyHire');
  if (!hire) return;
  window.addEventListener('scroll', () => {
    hire.classList.toggle('visible', window.scrollY > window.innerHeight * 0.7);
  }, { passive: true });
})();

/* ── WHATSAPP FLOAT ── */
(function initWaFloat() {
  const wa = document.getElementById('waFloat');
  if (!wa) return;
  // show after 2 seconds
  setTimeout(() => wa.style.opacity = '1', 2000);
  wa.style.opacity = '0';
  wa.style.transition = 'opacity 0.5s ease';
})();

/* ── COPY EMAIL ── */
(function initCopyEmail() {
  const btn  = document.getElementById('copyEmailBtn');
  const icon = document.getElementById('copyIcon');
  const text = document.getElementById('emailText');
  if (!btn || !text) return;

  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(text.textContent.trim());
    } catch {
      // fallback
      const ta = document.createElement('textarea');
      ta.value = text.textContent.trim();
      document.body.appendChild(ta);
      ta.select(); document.execCommand('copy');
      document.body.removeChild(ta);
    }
    btn.classList.add('copied');
    if (icon) { icon.className = 'fa-solid fa-check'; }

    // show small toast
    const toast = document.createElement('div');
    toast.textContent = 'Email copied!';
    toast.style.cssText = 'position:fixed;bottom:7rem;right:1.5rem;background:#0ecb81;color:#fff;padding:8px 16px;border-radius:10px;font-size:0.8rem;font-weight:600;z-index:9000;opacity:0;transition:opacity 0.3s ease;pointer-events:none;';
    document.body.appendChild(toast);
    requestAnimationFrame(() => { toast.style.opacity = '1'; });

    setTimeout(() => {
      btn.classList.remove('copied');
      if (icon) { icon.className = 'fa-regular fa-copy'; }
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 300);
    }, 2000);
  });
})();

/* ── ACTIVE NAV HIGHLIGHT ON SCROLL ── */
(function initActiveNav() {
  const sections   = document.querySelectorAll('section[id]');
  const navLinks   = document.querySelectorAll('.nav-links a[href^="#"]');
  const mobileLinks = document.querySelectorAll('.mobile-menu a[href^="#"]');
  if (!navLinks.length) return;

  function setActive(id) {
    navLinks.forEach(l => {
      const active = l.getAttribute('href') === '#' + id;
      l.classList.toggle('nav-active', active);
    });
    mobileLinks.forEach(l => {
      const active = l.getAttribute('href') === '#' + id;
      l.classList.toggle('nav-active', active);
    });
  }

  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => {
      if (e.isIntersecting) setActive(e.target.id);
    });
  }, { rootMargin: '-40% 0px -55% 0px', threshold: 0 });

  sections.forEach(s => obs.observe(s));
})();

/* ── GET QUOTE — pre-fill contact form service dropdown ── */
(function initGetQuote() {
  const serviceSelect = document.getElementById('cservice');
  if (!serviceSelect) return;

  document.querySelectorAll('.service-cta[data-service]').forEach(link => {
    link.addEventListener('click', e => {
      e.preventDefault();
      const val = link.dataset.service; // 'web' | 'video' | 'design' | 'phone'

      // Find the matching <option> — match value or text (case-insensitive)
      let matched = false;
      Array.from(serviceSelect.options).forEach(opt => {
        if (opt.value === val || opt.value.toLowerCase().includes(val) || opt.text.toLowerCase().includes(val)) {
          serviceSelect.value = opt.value;
          matched = true;
        }
      });

      // Scroll to contact section smoothly
      const contact = document.getElementById('contact');
      if (contact) contact.scrollIntoView({ behavior: 'smooth' });

      // Flash the dropdown so the user notices it changed
      if (matched) {
        serviceSelect.style.transition = 'box-shadow 0.3s ease, border-color 0.3s ease';
        serviceSelect.style.boxShadow  = '0 0 0 3px rgba(106,191,75,0.4)';
        serviceSelect.style.borderColor = 'var(--gold)';
        setTimeout(() => {
          serviceSelect.style.boxShadow  = '';
          serviceSelect.style.borderColor = '';
        }, 1800);
      }
    });
  });
})();

/* ── SKELETON LOADER ── */
(function initSkeleton() {
  const sk = document.getElementById('skeletonLoader');
  if (!sk) return;

  function reveal() {
    // 1. Fade out skeleton overlay
    sk.classList.add('sk-done');

    // 2. Show real project grid and skill grid with fade-in
    const grids = [
      document.getElementById('projectsGrid'),
      document.getElementById('skillsGrid'),
      document.getElementById('reviewsGrid'),
    ];
    grids.forEach(el => {
      if (!el) return;
      el.style.opacity = '0';
      el.style.display = '';
      requestAnimationFrame(() => {
        el.style.transition = 'opacity 0.5s ease';
        el.style.opacity    = '1';
      });
    });

    // 3. Hide skeleton placeholders
    ['skProjectsGrid','skSkillsGrid','skReviewsGrid'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.style.display = 'none';
    });
  }

  // Reveal as soon as DOM + critical resources are ready
  if (document.readyState === 'complete') {
    setTimeout(reveal, 80);
  } else {
    window.addEventListener('load', () => setTimeout(reveal, 80));
    // Hard cap — never show skeleton longer than 2s
    setTimeout(reveal, 2000);
  }
})();

/* ── INLINE FORM VALIDATION ── */
(function initFormValidation() {
  // Rules: field name → { test, message }
  const rules = {
    name:    { test: v => v.trim().length >= 2,                   msg: 'Name must be at least 2 characters.' },
    email:   { test: v => !v || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v), msg: 'Enter a valid email address.' },
    message: { test: v => v.trim().length >= 10,                  msg: 'Message must be at least 10 characters.' },
    review:  { test: v => v.trim().length >= 5,                   msg: 'Review must be at least 5 characters.' },
  };

  function getOrCreateError(input) {
    let err = input.parentElement.querySelector('.field-error');
    if (!err) {
      err = document.createElement('span');
      err.className = 'field-error';
      input.parentElement.appendChild(err);
    }
    return err;
  }

  function validateField(input) {
    const rule = rules[input.name];
    if (!rule) return true;
    const valid = rule.test(input.value);
    const err   = getOrCreateError(input);
    if (!valid) {
      input.classList.add('field-invalid');
      input.classList.remove('field-valid');
      err.textContent = rule.msg;
      err.style.display = 'block';
    } else {
      input.classList.remove('field-invalid');
      input.classList.add('field-valid');
      err.style.display = 'none';
    }
    return valid;
  }

  // Attach to both forms
  ['contactForm','reviewForm'].forEach(id => {
    const form = document.getElementById(id);
    if (!form) return;
    form.querySelectorAll('input,textarea').forEach(input => {
      input.addEventListener('blur',  () => validateField(input));
      input.addEventListener('input', () => {
        if (input.classList.contains('field-invalid')) validateField(input);
      });
    });
  });
})();

/* ══════════════════════════════════════════════════
   PROJECTS v2 — Search · Sort · Filter · Modal
   ══════════════════════════════════════════════════ */
(function initProjectsV2() {

  /* ── Data ── */
  const dataEl = document.getElementById('projectsData');
  const PROJECTS = dataEl ? JSON.parse(dataEl.textContent) : [];

  /* ── Elements ── */
  const grid     = document.getElementById('projectsGrid');
  const searchEl = document.getElementById('projSearch');
  const clearBtn = document.getElementById('projSearchClear');
  const sortEl   = document.getElementById('projSort');
  const noRes    = document.getElementById('projNoResults');
  const chips    = document.querySelectorAll('.pf-chip');
  if (!grid) return;

  let activeFilter = 'all';
  let searchQuery  = '';
  let sortMode     = 'default';

  /* ── Filter ── */
  chips.forEach(chip => {
    chip.addEventListener('click', () => {
      chips.forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      activeFilter = chip.dataset.pcat;
      applyFilters();
    });
  });

  /* ── Search ── */
  searchEl?.addEventListener('input', e => {
    searchQuery = e.target.value.trim().toLowerCase();
    clearBtn?.classList.toggle('visible', searchQuery.length > 0);
    applyFilters();
  });
  clearBtn?.addEventListener('click', () => {
    if (searchEl) { searchEl.value = ''; searchQuery = ''; }
    clearBtn.classList.remove('visible');
    applyFilters();
  });

  /* ── Sort ── */
  sortEl?.addEventListener('change', e => {
    sortMode = e.target.value;
    applyFilters();
  });

  /* ── Core filter + sort function ── */
  function applyFilters() {
    const cards = Array.from(grid.querySelectorAll('.project-card'));
    let visible = 0;

    // Score and filter
    const scored = cards.map(card => {
      const catOk    = activeFilter === 'all' || card.dataset.pcat?.toLowerCase() === activeFilter.toLowerCase();
      const title    = card.dataset.title    || '';
      const tech     = card.dataset.tech     || '';
      const cat      = card.dataset.pcat?.toLowerCase() || '';
      const searchOk = !searchQuery || title.includes(searchQuery) || tech.includes(searchQuery) || cat.includes(searchQuery);
      return { card, show: catOk && searchOk };
    });

    // Sort
    scored.sort((a, b) => {
      if (sortMode === 'newest')  return (b.card.dataset.created || 0) - (a.card.dataset.created || 0);
      if (sortMode === 'oldest')  return (a.card.dataset.created || 0) - (b.card.dataset.created || 0);
      if (sortMode === 'az')      return (a.card.dataset.title || '').localeCompare(b.card.dataset.title || '');
      // default: featured first
      return (b.card.dataset.featured || '0') - (a.card.dataset.featured || '0');
    });

    // Apply — reorder in DOM and show/hide
    scored.forEach(({ card, show }, i) => {
      grid.appendChild(card); // reorders
      if (show) {
        card.classList.remove('hidden');
        card.style.animationDelay = (i * 0.04) + 's';
        card.classList.remove('proj-animating');
        // trigger reflow for animation
        void card.offsetWidth;
        card.classList.add('proj-animating');
        visible++;
      } else {
        card.classList.add('hidden');
      }
    });

    if (noRes) noRes.style.display = visible === 0 ? 'block' : 'none';
  }

  /* ── Hover video autoplay ── */
  grid.querySelectorAll('.project-card').forEach(card => {
    const vid = card.querySelector('.project-hover-video');
    if (!vid) return;

    card.addEventListener('mouseenter', () => {
      vid.muted  = true;
      vid.volume = 0;
      vid.currentTime = 0;
      const p = vid.play();
      if (p && p.catch) p.catch(() => {});
    });
    card.addEventListener('mouseleave', () => {
      vid.pause();
      vid.currentTime = 0;
      // smooth fade out handled by CSS opacity transition
    });
  });

  /* ── Video cover first frame ── */
  grid.querySelectorAll('.project-auto-cover').forEach(v => {
    v.muted = true;
    v.volume = 0;
    v.addEventListener('loadedmetadata', () => { v.currentTime = 0.1; });
  });

  /* ══════════════════════════════
     DETAIL MODAL
  ══════════════════════════════ */
  const modal        = document.getElementById('projModal');
  const modalContent = document.getElementById('projModalContent');
  const modalClose   = document.getElementById('projModalClose');

  function openModal(pid) {
    const p = PROJECTS.find(x => x.id === pid);
    if (!p || !modal) return;

    const cat  = p.category.toLowerCase();
    const tech = p.tech_stack ? p.tech_stack.split(',').map(t => t.trim()).filter(Boolean) : [];

    // Badge config
    const badgeCfg = {
      'web':      ['#3b82f6','#60a5fa','fa-globe',        'WEB APP'],
      'video':    ['#8b5cf6','#a78bfa','fa-film',          'VIDEO'],
      'design':   ['#ec4899','#f472b6','fa-pen-nib',       'DESIGN'],
      'graphics': ['#f59e0b','#fbbf24','fa-vector-square', 'GRAPHICS'],
      'poster':   ['#ef4444','#f87171','fa-image',         'POSTER'],
      'ui':       ['#06b6d4','#22d3ee','fa-mobile-screen', 'UI/UX'],
      'mobile':   ['#10b981','#34d399','fa-mobile-screen', 'MOBILE'],
      'desktop':  ['#6366f1','#818cf8','fa-desktop',       'DESKTOP'],
      'branding': ['#d4a853','#f0c878','fa-certificate',   'BRANDING'],
      'logo':     ['#14b8a6','#2dd4bf','fa-signature',     'LOGO'],
      'other':    ['#64748b','#94a3b8','fa-folder-open',   'OTHER'],
    };
    const [bc1, bc2, bicon, blabel] = badgeCfg[cat] || ['#64748b','#94a3b8','fa-folder-open', cat.toUpperCase()];

    // Cover / media
    let mediaHtml = '';
    if (cat === 'video' && p.video_url) {
      // YouTube embed or html5
      if (p.video_url.includes('youtube.com') || p.video_url.includes('youtu.be')) {
        const ytId = p.video_url.match(/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/)?.[1] || '';
        mediaHtml = ytId
          ? `<div class="pmc-video-wrap"><iframe src="https://www.youtube.com/embed/${ytId}?rel=0&autoplay=0" allowfullscreen loading="lazy" title="${esc(p.title)}"></iframe></div>`
          : `<div class="pmc-cover-placeholder" style="background:linear-gradient(135deg,#6366f1,#8b5cf6)"><i class="fa-solid fa-film" style="font-size:4rem;color:rgba(255,255,255,0.8)"></i></div>`;
      } else {
        mediaHtml = `<div class="pmc-video-wrap"><video src="${esc(p.video_url)}" controls playsinline style="width:100%;height:100%;border-radius:14px;"></video></div>`;
      }
    } else if (p.cover_image) {
      mediaHtml = `<img src="${esc(p.cover_image)}" alt="${esc(p.title)}" class="pmc-cover" loading="lazy"/>`;
    } else {
      const phColors = {
        'web':'linear-gradient(135deg,#0ea5e9,#6366f1)',
        'video':'linear-gradient(135deg,#6366f1,#8b5cf6)',
        'design':'linear-gradient(135deg,#7c3aed,#ec4899)',
        'graphics':'linear-gradient(135deg,#f59e0b,#ef4444)',
        'poster':'linear-gradient(135deg,#ef4444,#ec4899)',
        'other':'linear-gradient(135deg,#64748b,#94a3b8)',
      };
      mediaHtml = `<div class="pmc-cover-placeholder" style="background:${phColors[cat]||phColors.other}"><i class="fa-solid ${bicon}" style="font-size:5rem;color:rgba(255,255,255,0.8)"></i></div>`;
    }

    // Tech badges
    const techHtml = tech.length
      ? `<div class="pmc-tech">${tech.map(t => `<span>${esc(t)}</span>`).join('')}</div>`
      : '';

    // Action buttons
    let actionsHtml = '';
    if (p.demo_url)   actionsHtml += `<a href="${esc(p.demo_url)}" target="_blank" class="pmc-btn primary"><i class="fa-solid fa-arrow-up-right-from-square"></i> Live Demo</a>`;
    if (p.video_url && cat === 'video') actionsHtml += `<a href="${esc(p.video_url)}" target="_blank" class="pmc-btn primary"><i class="fa-solid fa-play"></i> Watch</a>`;
    if (p.github_url) actionsHtml += `<a href="${esc(p.github_url)}" target="_blank" class="pmc-btn outline"><i class="fa-brands fa-github"></i> GitHub</a>`;
    if (p.file_path)  actionsHtml += `<a href="${esc(p.file_path)}" download class="pmc-btn outline"><i class="fa-solid fa-download"></i> Download</a>`;

    modalContent.innerHTML = `
      ${mediaHtml}
      <div class="pmc-header">
        <h2 class="pmc-title">${esc(p.title)}</h2>
        <span class="pmc-type-badge" style="--bc1:${bc1};--bc2:${bc2}"><i class="fa-solid ${bicon}"></i> ${blabel}</span>
      </div>
      <p class="pmc-desc">${stripTags(p.description || 'No description provided.')}</p>
      ${techHtml}
      ${actionsHtml ? `<div class="pmc-actions">${actionsHtml}</div>` : ''}
    `;

    modal.classList.add('open');
    document.body.classList.add('menu-open');
    modalContent.scrollTop = 0;
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.remove('open');
    document.body.classList.remove('menu-open');
    // stop any videos
    modalContent?.querySelectorAll('video').forEach(v => v.pause());
  }

  // Helper: HTML escape
  function esc(str) {
    return String(str || '')
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
      .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  // Helper: strip HTML tags, decode entities, trim whitespace
  function stripTags(str) {
    return String(str || '')
      .replace(/<[^>]*>/g,' ')           // remove tags
      .replace(/&nbsp;/g,' ')
      .replace(/&amp;/g,'&')
      .replace(/&lt;/g,'<')
      .replace(/&gt;/g,'>')
      .replace(/&quot;/g,'"')
      .replace(/\s{2,}/g,' ')            // collapse whitespace
      .trim()
      || 'No description provided.';
  }

  // Open from detail buttons
  document.addEventListener('click', e => {
    const btn = e.target.closest('.pql-detail');
    if (btn) {
      e.preventDefault();
      openModal(parseInt(btn.dataset.pid));
    }
  });

  // Close
  modalClose?.addEventListener('click', closeModal);
  modal?.addEventListener('click', e => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && modal?.classList.contains('open')) closeModal();
  });

  /* ── View Design lightbox (existing) ── */
  const lb      = document.getElementById('designLightbox');
  const lbImg   = document.getElementById('lightboxImg');
  const lbTitle = document.getElementById('lightboxTitle');
  const lbClose = document.getElementById('lightboxClose');

  document.addEventListener('click', e => {
    const btn = e.target.closest('.view-design-btn');
    if (!btn || !lb) return;
    lbImg.src             = btn.dataset.img;
    lbImg.alt             = btn.dataset.title;
    lbTitle.textContent   = btn.dataset.title;
    lb.classList.add('open');
    document.body.classList.add('menu-open');
  });
  lbClose?.addEventListener('click', () => {
    lb?.classList.remove('open');
    document.body.classList.remove('menu-open');
    setTimeout(() => { if (lbImg) lbImg.src = ''; }, 350);
  });
  lb?.addEventListener('click', e => {
    if (e.target === lb) lbClose?.click();
  });

  /* ── Initial sort ── */
  applyFilters();

})();
