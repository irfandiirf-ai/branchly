/**
 * ============================================================================
 * BRANCHLY — ADMIN HUB, CONTENT TAXONOMY & MONTHLY INSIGHTS ENGINE v7.0
 * Custom App Name/Logo • CRUD Brands, Branches & Users • Pillar/Funnel/Hashtags
 * 1-Month Platform Insights (Manual + Gemini AI) & Interactive Charts
 * ============================================================================
 */

const ACCENTS = [
  { id: '#1d7347', label: 'Forest' },
  { id: '#1f4fa8', label: 'Ocean' },
  { id: '#0f766e', label: 'Teal' },
  { id: '#b1491d', label: 'Ember' },
  { id: '#6d28d9', label: 'Iris' }
];

const PASTEL_TINTS = ['#f6c6c2', '#cdeccf', '#cfd6f7', '#f5dfb5', '#e5d3f5', '#c9ebf0', '#fde2c4'];
const TAG_STYLES = ['fy-tag-accent', 'fy-tag-bmw', 'fy-tag-mini', 'fy-tag-dual'];

const DEFAULT_SVG_LOGO = `
  <svg viewBox="0 0 32 32" width="38" height="38" fill="none" stroke="currentColor" stroke-width="3.1" stroke-linecap="round" stroke-linejoin="round" style="color:var(--fy-mark);" aria-hidden="true">
    <rect x="3.5" y="3.5" width="25" height="25" rx="8.5" />
    <path d="M16 23.5v-9" />
    <path d="M16 16c0-4.2 2.9-6.9 7-6.9 0 4.2-2.9 6.9-7 6.9Z" />
    <path d="M16 19c0-3.3-2.3-5.4-5.6-5.4 0 3.3 2.3 5.4 5.6 5.4Z" />
  </svg>`;

const state = {
  view: 'dashboard',
  theme: localStorage.getItem('branchly_theme') === 'dark' ? 'dark' : 'light',
  sidebarCollapsed: localStorage.getItem('branchly_sidebar_collapsed') === '1',
  accent: localStorage.getItem('branchly_accent') || '#1d7347',
  query: '',
  contentFilter: 'all',
  contentMode: localStorage.getItem('branchly_content_mode') || 'kanban',
  selectedBarIdx: 0,
  insightsMonth: new Date().toISOString().slice(0, 7),
  insightsPlatform: 'all',
  insightsMonthInitialized: false,
  campaignMonth: new Date().toISOString().slice(0, 7),
  campaignPlatform: 'all',
  calendarMonth: new Date().toISOString().slice(0, 7),
  campaignShareLinks: [],
  campaignReportBaseUrl: 'campaign_report.php?t=',
  auditLogs: [],
  workspace: {
    workspace_name: 'Branchly',
    workspace_tagline: 'Multi-Location Content & Web Hub',
    workspace_industry: 'Multi-Brand Retail & Showroom Network',
    app_logo_url: '',
    default_domain: 'https://example.com',
    content_language: 'English',
    cta_options: 'Book Experience, Explore Collection, Request Quote, Claim Offer, Book Service',
    pillar_options: 'Product Showcase, Educational, Brand Storytelling, Promotional Offer, Community & Lifestyle, Social Proof',
    funnel_options: 'TOFU (Awareness), MOFU (Consideration), BOFU (Conversion), Retention & Loyalty'
  },
  activeUser: {
    id: 1,
    full_name: 'Alex Morgan',
    email: 'alex@branchly.app',
    job_title: 'Head of Brand & Digital',
    photo_url: '',
    role: 'Super Admin',
    status: 'Active'
  },
  users: [],
  branches: [],
  guidelines: [],
  contents: [],
  insights: [],
  audits: [],
  assets: [],
  shareLinks: [],
  scheduledPosts: [],
  campaigns: [],
  shareBaseUrl: '',
  license: null,
  integrations: {},
  assetTypeFilter: 'all',
  selectedAssetIds: new Set(),
  settings: {
    has_api_key: false,
    masked_api_key: '',
    gemini_model: 'gemini-2.5-flash',
    db_driver: 'SQLITE'
  },
  generatingIds: new Set(),
  selectedIds: new Set(),
  isGeneratingQueue: false,
  engineSeconds: 0,
  engineTimerId: null,
  draggedContentId: null,
  confirmResolver: null
};

function startLiveClock() {
  const el = document.getElementById('lblLiveDateTime');
  if (!el) return;
  const daysFull = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const daysShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const pad = (n) => String(n).padStart(2, '0');
  const tick = () => {
    const now = new Date();
    const isMobile = window.innerWidth < 640;
    const dName = isMobile ? daysShort[now.getDay()] : daysFull[now.getDay()];
    const datePart = isMobile
      ? `${dName}, ${now.getDate()} ${months[now.getMonth()]}`
      : `${dName}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
    const timePart = isMobile
      ? `${pad(now.getHours())}:${pad(now.getMinutes())}`
      : `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    el.textContent = `${datePart} · ${timePart}`;
  };
  tick();
  setInterval(tick, 1000);
}

document.addEventListener('DOMContentLoaded', () => {
  startLiveClock();
  applyTheme(state.theme, true);
  applyAccent(state.accent, true);
  applySidebarState();
  renderAccentSwatches();
  initMagneticButtons();
  triggerRiseTitle(document.getElementById('view-dashboard'));
  requestAnimationFrame(positionSidebarRail);
  setContentDisplayMode(state.contentMode, true);

  const monthInp = document.getElementById('inpInsightsMonth');
  if (monthInp && !monthInp.value) {
    monthInp.value = state.insightsMonth;
  }

  loadBootstrapData();

  // Lightweight background check every 60s for due Scheduled Auto-Posts
  setInterval(async () => {
    const hasDue = state.scheduledPosts.some((p) => p.status === 'Scheduled');
    if (!hasDue) return;
    try {
      const res = await apiCall('run_due_autoposts', {});
      if (res.processed > 0) {
        sayToast(`🚀 Auto-Post dispatched ${res.processed} scheduled post(s)!`);
        await loadBootstrapData();
      }
    } catch (_) {}
  }, 60000);

  window.addEventListener('resize', () => {
    positionSidebarRail();
    positionBarsTooltip();
  });

  document.querySelectorAll('.fy-modal-backdrop').forEach((bd) => {
    bd.addEventListener('click', (e) => {
      if (e.target === bd) {
        if (bd.id === 'modalConfirm') resolveConfirm(false);
        else bd.classList.remove('open');
      }
    });
  });

  document.addEventListener('pointerdown', (e) => {
    const tray = document.getElementById('statusTrayPopover');
    const bell = document.getElementById('btnTrayBell');
    if (tray && tray.classList.contains('open') && !tray.contains(e.target) && !bell?.contains(e.target)) {
      tray.classList.remove('open');
    }

    const uPop = document.getElementById('userSwitcherPopover');
    const uBtn = document.getElementById('btnUserPill');
    if (uPop && uPop.classList.contains('open') && !uPop.contains(e.target) && !uBtn?.contains(e.target)) {
      uPop.classList.remove('open');
    }
  });

  document.addEventListener('keydown', (e) => {
    const tag = (document.activeElement && document.activeElement.tagName) || '';
    const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);
    if (e.key === '/' && !typing && state.view === 'assets') {
      e.preventDefault();
      document.getElementById('globalSearchInput')?.focus();
    } else if (e.key === 'Escape') {
      document.getElementById('statusTrayPopover')?.classList.remove('open');
      document.getElementById('userSwitcherPopover')?.classList.remove('open');
      if (document.getElementById('modalConfirm')?.classList.contains('open')) {
        resolveConfirm(false);
      } else {
        document.querySelectorAll('.fy-modal-backdrop.open').forEach((m) => m.classList.remove('open'));
      }
    }
  });
});

// ============================================================================
// 1. RBAC PERMISSION & TAXONOMY BADGE HELPERS
// ============================================================================

function currentRole() {
  return String(state.activeUser?.role || 'Viewer');
}
function canManageUsers() {
  return currentRole() === 'Super Admin';
}
function canManageBrandsAndBranches() {
  return ['Super Admin', 'Brand Manager'].includes(currentRole());
}
function canCreateOrEditContent() {
  return ['Super Admin', 'Brand Manager', 'Content Creator'].includes(currentRole());
}

function roleBadgeHtml(role) {
  const r = String(role || 'Viewer');
  if (r === 'Super Admin') return `<span class="fy-role-badge fy-role-super">Super Admin</span>`;
  if (r === 'Brand Manager') return `<span class="fy-role-badge fy-role-manager">Brand Manager</span>`;
  if (r === 'Content Creator') return `<span class="fy-role-badge fy-role-creator">Content Creator</span>`;
  return `<span class="fy-role-badge fy-role-viewer">Viewer</span>`;
}

function funnelBadgeHtml(stage) {
  const raw = String(stage || 'TOFU (Awareness)').trim();
  const low = raw.toLowerCase();
  let cls = 'fy-funnel-tofu';
  if (low.includes('mofu') || low.includes('consider')) cls = 'fy-funnel-mofu';
  else if (low.includes('bofu') || low.includes('conver') || low.includes('action')) cls = 'fy-funnel-bofu';
  else if (low.includes('ret') || low.includes('loyal') || low.includes('advoca')) cls = 'fy-funnel-ret';
  return `<span class="fy-meta-chip ${cls}">${escHtml(raw)}</span>`;
}

function pillarBadgeHtml(pillar) {
  const raw = String(pillar || 'Product Showcase').trim();
  return `<span class="fy-meta-chip">🏛️ ${escHtml(raw)}</span>`;
}

function igIconHtml(size = 13) {
  return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;flex:none;" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>`;
}

function ttIconHtml(size = 13) {
  return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="currentColor" style="vertical-align:-2px;flex:none;" aria-hidden="true"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.69a8.18 8.18 0 0 0 4.78 1.52V6.76a4.85 4.85 0 0 1-1.01-.07z"/></svg>`;
}

function platformBadgeHtml(platform) {
  const isTt = String(platform || '').toLowerCase().includes('tik');
  return isTt
    ? `<span class="fy-tag fy-plat-tt" style="display:inline-flex;align-items:center;gap:5px;">${ttIconHtml(12)}<span>TikTok</span></span>`
    : `<span class="fy-tag fy-plat-ig" style="display:inline-flex;align-items:center;gap:5px;">${igIconHtml(12)}<span>Instagram</span></span>`;
}

function formatNum(n) {
  return (Number(n) || 0).toLocaleString('en-US');
}

function formatCompact(n) {
  const v = Number(n) || 0;
  if (v >= 1_000_000) return `${(v / 1_000_000).toFixed(1).replace(/\.0$/, '')}M`;
  if (v >= 1_000) return `${(v / 1_000).toFixed(1).replace(/\.0$/, '')}K`;
  return String(Math.round(v));
}

// ============================================================================
// 2. FERNLY MOTION PRIMITIVES (RISETITLE, MAGNETIC, RAIL, COUNTUP, TIMER)
// ============================================================================

function triggerRiseTitle(containerEl) {
  if (!containerEl) return;
  const h1 = containerEl.querySelector('.fy-rise-h1[data-rise]');
  if (!h1) return;
  const text = h1.getAttribute('data-rise') || h1.textContent || '';
  const words = text.split(' ');
  let charIdx = 0;

  h1.setAttribute('aria-label', text);
  h1.innerHTML = words.map((w, wi) => {
    const chars = Array.from(w).map((ch) => {
      const i = charIdx++;
      return `<span class="fy-char" style="--ci:${i};">${escHtml(ch)}</span>`;
    }).join('');
    return `${wi > 0 ? ' ' : ''}<span class="fy-word-mask" aria-hidden="true">${chars}</span>`;
  }).join('');
}

function initMagneticButtons() {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('.fy-magnetic').forEach((btn) => {
    btn.addEventListener('pointermove', (e) => {
      if (reduced || e.pointerType !== 'mouse') return;
      const r = btn.getBoundingClientRect();
      const dx = (e.clientX - r.left - r.width / 2) * 0.24;
      const dy = (e.clientY - r.top - r.height / 2) * 0.28;
      btn.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
    });
    btn.addEventListener('pointerleave', () => {
      btn.style.transition = 'transform 0.45s cubic-bezier(0.22, 1, 0.36, 1), background 0.2s ease';
      btn.style.transform = 'translate3d(0, 0, 0)';
      setTimeout(() => { btn.style.transition = ''; }, 450);
    });
  });
}

function positionSidebarRail() {
  const activeBtn = document.querySelector(`.fy-nav-btn[data-view="${state.view}"]`);
  const wrap = document.getElementById('sidebarNavWrap');
  const rail = document.getElementById('sidebarRailIndicator');
  if (!activeBtn || !wrap || !rail) return;

  const wrapRect = wrap.getBoundingClientRect();
  const btnRect = activeBtn.getBoundingClientRect();
  const y = btnRect.top - wrapRect.top + (btnRect.height - 38) / 2;
  rail.style.transform = `translateY(${Math.max(0, y)}px)`;
  rail.style.opacity = '1';
}

function animateNumber(elId, target, suffix = '') {
  const el = document.getElementById(elId);
  if (!el) return;
  const from = parseInt(String(el.textContent).replace(/[^\d-]/g, ''), 10) || 0;
  const to = Number(target) || 0;
  if (from === to) {
    el.textContent = `${to.toLocaleString('en-US')}${suffix}`;
    return;
  }
  const start = performance.now();
  const dur = 680;
  function frame(now) {
    const p = Math.min((now - start) / dur, 1);
    const eased = 1 - Math.pow(1 - p, 3);
    el.textContent = `${Math.round(from + (to - from) * eased).toLocaleString('en-US')}${suffix}`;
    if (p < 1) requestAnimationFrame(frame);
  }
  requestAnimationFrame(frame);
}

function formatHms(sec) {
  const s = Math.max(0, Math.floor(sec));
  return [s / 3600, (s % 3600) / 60, s % 60]
    .map((v) => String(Math.floor(v)).padStart(2, '0'))
    .join(':');
}

function startEngineTimer() {
  if (state.engineTimerId) return;
  const startedAt = Date.now() - state.engineSeconds * 1000;
  state.engineTimerId = setInterval(() => {
    state.engineSeconds = (Date.now() - startedAt) / 1000;
    const disp = document.getElementById('swirlTimerDisplay');
    if (disp) disp.textContent = formatHms(state.engineSeconds);
  }, 250);
}

function stopEngineTimer() {
  if (state.engineTimerId) {
    clearInterval(state.engineTimerId);
    state.engineTimerId = null;
  }
}

// ============================================================================
// 3. THEME, ACCENT, VIEW ROUTER & MEDIA UPLOAD HELPER
// ============================================================================

function toggleTheme() {
  applyTheme(state.theme === 'dark' ? 'light' : 'dark');
}

function applyTheme(theme, silent = false) {
  state.theme = theme === 'dark' ? 'dark' : 'light';
  const root = document.getElementById('fyRoot');
  const isDark = state.theme === 'dark';

  root?.classList.toggle('fy-dark', isDark);
  document.documentElement.classList.toggle('fy-dark-html', isDark);

  const sun = document.getElementById('iconSun');
  const moon = document.getElementById('iconMoon');
  if (sun && moon) {
    sun.style.display = isDark ? 'block' : 'none';
    moon.style.display = isDark ? 'none' : 'block';
  }

  document.getElementById('pillThemeLight')?.classList.toggle('active', !isDark);
  document.getElementById('pillThemeDark')?.classList.toggle('active', isDark);

  try { localStorage.setItem('branchly_theme', state.theme); } catch (_) {}
  if (!silent) sayToast(`Switched to ${isDark ? 'Dark' : 'Light'} theme`);
}

function applyAccent(hex, silent = false) {
  state.accent = hex || '#1d7347';
  const root = document.getElementById('fyRoot');
  if (root) root.style.setProperty('--fy-a', state.accent);
  try { localStorage.setItem('branchly_accent', state.accent); } catch (_) {}
  renderAccentSwatches();
  if (!silent) {
    const found = ACCENTS.find((a) => a.id.toLowerCase() === state.accent.toLowerCase());
    sayToast(`Accent set to ${found ? found.label : state.accent}`);
  }
}

function renderAccentSwatches() {
  const wrap = document.getElementById('accentSwatchesWrap');
  if (!wrap) return;
  wrap.innerHTML = ACCENTS.map((a) => {
    const on = a.id.toLowerCase() === state.accent.toLowerCase();
    return `
      <button type="button" class="fy-radio-pill ${on ? 'active' : ''}" onclick="applyAccent('${a.id}')">
        <span style="width:28px;height:28px;border-radius:50%;background:${a.id};color:#fff;display:grid;place-items:center;font-size:13px;font-weight:800;">
          ${on ? '✓' : ''}
        </span>
        <span>${escHtml(a.label)}</span>
      </button>
    `;
  }).join('');
}

function applySidebarState() {
  const shell = document.getElementById('fyShell');
  if (shell) {
    shell.classList.toggle('fy-sidebar-collapsed', Boolean(state.sidebarCollapsed));
  }
  setTimeout(positionSidebarRail, 300);
}

function toggleSidebar(force) {
  const isDesktop = window.innerWidth >= 1024;
  if (isDesktop) {
    state.sidebarCollapsed = typeof force === 'boolean' ? force : !state.sidebarCollapsed;
    localStorage.setItem('branchly_sidebar_collapsed', state.sidebarCollapsed ? '1' : '0');
    applySidebarState();
    return;
  }
  const sb = document.getElementById('fySidebar');
  const bd = document.getElementById('sidebarMobileBackdrop');
  if (!sb) return;
  const open = typeof force === 'boolean' ? force : !sb.classList.contains('mobile-open');
  sb.classList.toggle('mobile-open', open);
  if (bd) bd.classList.toggle('open', open);
}

function switchView(viewId) {
  state.view = viewId;
  const searchWrap = document.getElementById('globalSearchWrap');
  const searchInp = document.getElementById('globalSearchInput');
  if (searchWrap) {
    searchWrap.style.display = viewId === 'assets' ? '' : 'none';
  }
  if (viewId !== 'assets' && state.query) {
    state.query = '';
    if (searchInp) searchInp.value = '';
  }
  document.getElementById('statusTrayPopover')?.classList.remove('open');
  document.getElementById('userSwitcherPopover')?.classList.remove('open');

  document.querySelectorAll('.fy-nav-btn').forEach((b) => {
    b.classList.toggle('active', b.dataset.view === viewId);
  });
  document.querySelectorAll('.fy-dock-btn').forEach((b) => {
    b.classList.toggle('active', b.dataset.mview === viewId);
  });
  document.querySelectorAll('.fy-view-pane').forEach((pane) => {
    const active = pane.id === `view-${viewId}`;
    pane.classList.toggle('active', active);
    if (active) triggerRiseTitle(pane);
  });

  if (window.innerWidth < 1024) {
    toggleSidebar(false);
  }
  document.getElementById('mainBoard')?.scrollTo({ top: 0, behavior: 'smooth' });
  requestAnimationFrame(() => {
    positionSidebarRail();
    if (viewId === 'dashboard') positionBarsTooltip();
    if (viewId === 'insights') renderInsightsView();
    if (viewId === 'campaign') renderCampaignView();
    if (viewId === 'assets') renderAssetsView();
    if (viewId === 'autopost') renderAutopostView();
    if (viewId === 'calendar') renderCalendarView();
    if (viewId === 'activitylog') loadAuditLogs();
  });
}

function switchSettingsTab(tab) {
  const map = {
    workspace: ['setTabBtnWorkspace', 'settingsPaneWorkspace', 'grid'],
    ai: ['setTabBtnAi', 'settingsPaneAi', 'grid'],
    integrations: ['setTabBtnIntegrations', 'settingsPaneIntegrations', 'grid'],
    look: ['setTabBtnLook', 'settingsPaneLook', 'flex'],
    license: ['setTabBtnLicense', 'settingsPaneLicense', 'grid'],
    docs: ['setTabBtnDocs', 'settingsPaneDocs', 'grid'],
    about: ['setTabBtnAbout', 'settingsPaneAbout', 'grid']
  };
  Object.entries(map).forEach(([k, [btnId, paneId, disp]]) => {
    const on = k === tab;
    document.getElementById(btnId)?.classList.toggle('active', on);
    const pane = document.getElementById(paneId);
    if (pane) pane.style.display = on ? disp : 'none';
  });
}

function handleGlobalSearch(val) {
  state.query = String(val || '').trim().toLowerCase();
  renderDashboard();
  renderContentHub();
  renderAutopostView();
  renderAssetsView();
  renderInsightsView();
  renderCampaignView();
  renderGuidelinesGrid();
  renderBranchesGrid();
  renderUsersGrid();
}

async function handleMediaUpload(fileInput, targetInputId, previewElId) {
  const file = fileInput.files && fileInput.files[0];
  if (!file) return;

  const fd = new FormData();
  fd.append('file', file);

  try {
    sayToast('Uploading media...');
    const csrf = getCsrfToken();
    const res = await fetch('api.php?action=upload_media', {
      method: 'POST',
      headers: csrf ? { 'X-CSRF-Token': csrf } : {},
      body: fd
    });
    const data = await res.json();
    if (data.license_blocked) {
      window.location.href = 'login.php?license_error=' + encodeURIComponent(data.error || 'Workspace license inactive.');
      return;
    }
    if (res.status === 401 || data.auth_required) {
      window.location.href = 'login.php';
      return;
    }
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Media upload failed');
    }

    const inp = document.getElementById(targetInputId);
    if (inp) inp.value = data.url;
    if (previewElId) refreshThumbPreview(previewElId, data.url, 'IMG');
    sayToast('Media uploaded!');
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    fileInput.value = '';
  }
}

function refreshThumbPreview(previewElId, url, fallbackLabel = 'BR') {
  const el = document.getElementById(previewElId);
  if (!el) return;
  const clean = String(url || '').trim();
  if (clean) {
    el.innerHTML = `<img src="${escHtml(clean)}" alt="Preview" onerror="this.parentElement.textContent='${escHtml(getInitials(fallbackLabel))}'">`;
  } else {
    el.textContent = getInitials(fallbackLabel);
  }
}

// ============================================================================
// 4. API CLIENT, TOASTS & ENTITY AVATAR HELPERS
// ============================================================================

function getCsrfToken() {
  const el = document.querySelector('meta[name="csrf-token"]');
  return el ? el.content : '';
}

async function apiCall(action, payload = null) {
  const opts = { method: payload ? 'POST' : 'GET', headers: {} };
  if (payload) {
    const csrf = getCsrfToken();
    if (csrf) opts.headers['X-CSRF-Token'] = csrf;
    opts.headers['Content-Type'] = 'application/json';
    opts.body = JSON.stringify(payload);
  }
  const res = await fetch(`api.php?action=${encodeURIComponent(action)}`, opts);
  let data;
  try {
    data = await res.json();
  } catch (_) {
    throw new Error(`Invalid server response (HTTP ${res.status})`);
  }
  if (data.license_blocked) {
    window.location.href = 'login.php?license_error=' + encodeURIComponent(data.error || 'Workspace license inactive.');
    throw new Error(data.error || 'License blocked');
  }
  if (res.status === 401 || data.auth_required) {
    window.location.href = 'login.php';
    throw new Error('Authentication required');
  }
  if (!res.ok || !data.ok) {
    throw new Error(data.error || `Request failed (HTTP ${res.status})`);
  }
  return data;
}

function sayToast(msg, isError = false) {
  const stack = document.getElementById('toastStack');
  if (!stack) return;
  const el = document.createElement('div');
  el.className = `fy-toast-pill ${isError ? 'is-error' : ''}`;
  el.textContent = msg;
  stack.appendChild(el);
  setTimeout(() => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(10px)';
    el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
    setTimeout(() => el.remove(), 260);
  }, 3200);
}

function askConfirm(title, message, okLabel = 'Confirm') {
  document.getElementById('confirmTitle').textContent = title;
  document.getElementById('confirmMsg').textContent = message;
  document.getElementById('btnConfirmOk').textContent = okLabel;
  openModal('modalConfirm');
  return new Promise((resolve) => {
    state.confirmResolver = resolve;
  });
}

function resolveConfirm(ans) {
  closeModal('modalConfirm');
  if (state.confirmResolver) {
    const fn = state.confirmResolver;
    state.confirmResolver = null;
    fn(Boolean(ans));
  }
}

function openModal(id) {
  document.getElementById(id)?.classList.add('open');
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
}

function toggleStatusTray(force) {
  document.getElementById('userSwitcherPopover')?.classList.remove('open');
  const tray = document.getElementById('statusTrayPopover');
  if (!tray) return;
  if (typeof force === 'boolean') tray.classList.toggle('open', force);
  else tray.classList.toggle('open');
}

function toggleUserSwitcher(force) {
  document.getElementById('statusTrayPopover')?.classList.remove('open');
  const pop = document.getElementById('userSwitcherPopover');
  if (!pop) return;
  if (typeof force === 'boolean') pop.classList.toggle('open', force);
  else pop.classList.toggle('open');
}

function escHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function highlightText(text, q) {
  const s = String(text ?? '');
  if (!q) return escHtml(s);
  const idx = s.toLowerCase().indexOf(q);
  if (idx < 0) return escHtml(s);
  return (
    escHtml(s.slice(0, idx)) +
    `<mark>${escHtml(s.slice(idx, idx + q.length))}</mark>` +
    escHtml(s.slice(idx + q.length))
  );
}

function getInitials(name) {
  return String(name || 'BR')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0].toUpperCase())
    .join('') || 'BR';
}

function renderLogoBoxHtml(logoUrl, fallbackName, size = 48) {
  const clean = String(logoUrl || '').trim();
  const ini = escHtml(getInitials(fallbackName));
  if (clean) {
    return `<span class="fy-logo-thumb" style="width:${size}px;height:${size}px;"><img src="${escHtml(clean)}" alt="${escHtml(fallbackName)}" onerror="this.parentElement.textContent='${ini}'"></span>`;
  }
  return `<span class="fy-logo-thumb" style="width:${size}px;height:${size}px;background:var(--fy-soft);">${ini}</span>`;
}

function renderUserAvatarHtml(user, idx = 0, size = 52) {
  const clean = String(user?.photo_url || '').trim();
  const ini = escHtml(getInitials(user?.full_name || 'User'));
  const bg = PASTEL_TINTS[idx % PASTEL_TINTS.length];
  if (clean) {
    return `<span class="fy-user-photo" style="width:${size}px;height:${size}px;background:${bg};"><img src="${escHtml(clean)}" alt="${escHtml(user?.full_name)}" onerror="this.parentElement.textContent='${ini}'"></span>`;
  }
  return `<span class="fy-user-photo" style="width:${size}px;height:${size}px;background:${bg};font-size:${Math.round(size * 0.31)}px;">${ini}</span>`;
}

function resolveBranchLogo(branch) {
  if (branch.logo_url && branch.logo_url.trim()) return branch.logo_url.trim();
  const parentBrand = state.guidelines.find((g) => String(g.brand).toLowerCase() === String(branch.brand).toLowerCase());
  return parentBrand && parentBrand.logo_url ? parentBrand.logo_url : '';
}

function buildUtmClient(landingUrl, branchId) {
  const fallback = state.workspace.default_domain || 'https://example.com';
  const base = String(landingUrl || fallback).trim().replace(/\/+$/, '');
  const sep = base.includes('?') ? '&' : '?';
  return `${base}${sep}utm_source=social&utm_medium=ig_tiktok&utm_campaign=${encodeURIComponent(String(branchId || '').trim().toUpperCase())}`;
}

function brandTagHtml(brand) {
  const raw = String(brand || 'Brand').trim();
  let hash = 0;
  for (let i = 0; i < raw.length; i++) {
    hash = (hash * 31 + raw.charCodeAt(i)) >>> 0;
  }
  const cls = (/&|\/|\+|×/.test(raw)) ? 'fy-tag-dual' : TAG_STYLES[hash % TAG_STYLES.length];
  return `<span class="fy-tag ${cls}">${escHtml(raw)}</span>`;
}

function getDistinctBrands() {
  const set = new Set();
  state.guidelines.forEach((g) => { if (g.brand) set.add(g.brand.trim()); });
  state.branches.forEach((b) => { if (b.brand) set.add(b.brand.trim()); });
  return Array.from(set);
}

function parseCsvList(raw) {
  return String(raw || '')
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean);
}

// ============================================================================
// 5. BOOTSTRAP, GLOBAL CHROME & EXECUTIVE DASHBOARD
// ============================================================================

async function loadBootstrapData() {
  try {
    const data = await apiCall('bootstrap');
    state.workspace = data.workspace || state.workspace;
    state.activeUser = data.active_user || state.activeUser;
    state.users = data.users || [];
    state.branches = data.branches || [];
    state.guidelines = data.guidelines || [];
    state.contents = data.contents || [];
    state.insights = data.insights || [];
    state.audits = data.audits || [];
    state.assets = data.assets || [];
    state.shareLinks = data.share_links || [];
    state.scheduledPosts = data.scheduled_posts || [];
    state.campaigns = data.campaigns || [];
    state.campaignShareLinks = data.campaign_share_links || [];
    state.shareBaseUrl = data.share_base_url || 'share.php?t=';
    state.campaignReportBaseUrl = data.campaign_report_base_url || 'campaign_report.php?t=';
    state.license = data.license || null;
    state.integrations = data.integrations || {};
    state.settings = data.settings || state.settings;

    const monthInp = document.getElementById('inpInsightsMonth');
    if (!state.insightsMonthInitialized && state.insights.length > 0) {
      const currentMonth = monthInp?.value || state.insightsMonth;
      const hasCurrent = state.insights.some((r) => String(r.post_date || '').slice(0, 7) === currentMonth);
      if (!hasCurrent) {
        const latestMonth = state.insights
          .map((r) => String(r.post_date || '').slice(0, 7))
          .filter(Boolean)
          .sort()
          .pop();
        if (latestMonth) {
          state.insightsMonth = latestMonth;
          if (monthInp) monthInp.value = latestMonth;
        }
      }
      state.insightsMonthInitialized = true;
    }

    const knownBrands = getDistinctBrands();
    if (state.contentFilter !== 'all' && state.contentFilter !== 'Generate' && !knownBrands.includes(state.contentFilter)) {
      state.contentFilter = 'all';
    }

    populateDynamicControls();
    renderGlobalChrome();
    renderLicenseSettingsPane();
    renderDashboard();
    renderContentHub();
    renderAutopostView();
    renderAssetsView();
    renderInsightsView();
    renderCampaignView();
    renderGuidelinesGrid();
    renderBranchesGrid();
    renderUsersGrid();
    syncBulkBar();
    syncAssetSelectionUi();
  } catch (err) {
    sayToast(err.message, true);
  }
}

function populateDynamicControls() {
  const selFilter = document.getElementById('selBranchFilter');
  const prevF = selFilter?.value || '';
  if (selFilter) {
    selFilter.innerHTML = `<option value="">All Branches</option>` + state.branches.map((b) =>
      `<option value="${escHtml(b.branch_id)}">${escHtml(b.branch_id)} — ${escHtml(b.nama_cabang)}</option>`
    ).join('');
    selFilter.value = prevF;
  }

  const selInsBranch = document.getElementById('selInsightsBranch');
  const prevInsB = selInsBranch?.value || '';
  if (selInsBranch) {
    selInsBranch.innerHTML = `<option value="">All Branches</option>` + state.branches.map((b) =>
      `<option value="${escHtml(b.branch_id)}">${escHtml(b.branch_id)} — ${escHtml(b.nama_cabang)}</option>`
    ).join('');
    selInsBranch.value = prevInsB;
  }

  const selCampBranchF = document.getElementById('selCampaignBranchFilter');
  const prevCampBF = selCampBranchF?.value || '';
  if (selCampBranchF) {
    selCampBranchF.innerHTML = `<option value="">All Branches</option>` + state.branches.map((b) =>
      `<option value="${escHtml(b.branch_id)}">${escHtml(b.branch_id)} — ${escHtml(b.nama_cabang)}</option>`
    ).join('');
    selCampBranchF.value = prevCampBF;
  }

  const inpCampBranch = document.getElementById('inpCampBranch');
  if (inpCampBranch) {
    const prevCB = inpCampBranch.value || '';
    inpCampBranch.innerHTML = `<option value="">Pilih Cabang...</option>` + state.branches.map((b) =>
      `<option value="${escHtml(b.branch_id)}">${escHtml(b.branch_id)} — ${escHtml(b.nama_cabang)} (${escHtml(b.brand)})</option>`
    ).join('');
    inpCampBranch.value = prevCB;
  }

  const brands = getDistinctBrands();

  const selAssetBrandF = document.getElementById('selAssetBrandFilter');
  const prevABrand = selAssetBrandF?.value || '';
  if (selAssetBrandF) {
    selAssetBrandF.innerHTML = `<option value="">All Brands</option>` + brands.map((b) =>
      `<option value="${escHtml(b)}">${escHtml(b)}</option>`
    ).join('');
    selAssetBrandF.value = prevABrand;
  }

  const selAssetBranchF = document.getElementById('selAssetBranchFilter');
  const prevABranch = selAssetBranchF?.value || '';
  if (selAssetBranchF) {
    selAssetBranchF.innerHTML = `<option value="">All Branches</option>` + state.branches.map((b) =>
      `<option value="${escHtml(b.branch_id)}">${escHtml(b.branch_id)} — ${escHtml(b.nama_cabang)}</option>`
    ).join('');
    selAssetBranchF.value = prevABranch;
  }

  ['inpAssetBranch', 'inpEditAssetBranch'].forEach((elId) => {
    const el = document.getElementById(elId);
    if (el) {
      const prev = el.value || '';
      el.innerHTML = `<option value="">— All Branches (Brand-Wide) —</option>` + state.branches.map((b) =>
        `<option value="${escHtml(b.branch_id)}">${escHtml(b.branch_id)} — ${escHtml(b.nama_cabang)}</option>`
      ).join('');
      el.value = prev;
    }
  });

  ['inpBranchId', 'inpInsightBranch', 'inpAutopostBranch'].forEach((elId) => {
    const sel = document.getElementById(elId);
    if (sel) {
      const prev = sel.value || '';
      sel.innerHTML = state.branches.map((b) =>
        `<option value="${escHtml(b.branch_id)}">${escHtml(b.branch_id)} • ${escHtml(b.nama_cabang)} (${escHtml(b.brand)})</option>`
      ).join('');
      if (prev && state.branches.some((b) => b.branch_id === prev)) {
        sel.value = prev;
      }
    }
  });

  const selFromContent = document.getElementById('selInsightFromContent');
  if (selFromContent) {
    selFromContent.innerHTML = `<option value="0">✨ Auto-Create &amp; Link New Published Brief from Details Below</option>` + state.contents.map((c) => {
      const title = c.judul_konten || String(c.poin_utama_materi || '').slice(0, 48);
      return `<option value="${c.id}">#${c.id} • ${escHtml(c.branch_id)} — ${escHtml(title)} [${escHtml(c.status)}]</option>`;
    }).join('');
  }

  const selApBrief = document.getElementById('selAutopostBrief');
  if (selApBrief) {
    selApBrief.innerHTML = `<option value="0">✨ Create &amp; Link New Brief Automatically</option>` + state.contents.map((c) => {
      const title = c.judul_konten || String(c.poin_utama_materi || '').slice(0, 48);
      return `<option value="${c.id}">#${c.id} • ${escHtml(c.branch_id)} — ${escHtml(title)} [${escHtml(c.status)}]</option>`;
    }).join('');
  }

  const selApAsset = document.getElementById('selAutopostAsset');
  if (selApAsset) {
    selApAsset.innerHTML = `<option value="0">— Custom Upload / Direct Media URL —</option>` + state.assets.map((a) =>
      `<option value="${a.id}">[${escHtml(a.asset_type)}] ${escHtml(a.title)} (${escHtml(a.brand)})</option>`
    ).join('');
  }

  const fillSelectList = (ids, items) => {
    const html = items.map((v) => `<option value="${escHtml(v)}">${escHtml(v)}</option>`).join('');
    ids.forEach((id) => {
      const el = document.getElementById(id);
      if (!el) return;
      const cur = el.value;
      el.innerHTML = html;
      if (cur && items.includes(cur)) el.value = cur;
    });
  };

  fillSelectList(['inpMasterBrand', 'inpAssetBrand', 'inpEditAssetBrand'], brands.length ? brands : ['General']);
  const dlBrands = document.getElementById('datalistDynamicBrands');
  if (dlBrands) {
    dlBrands.innerHTML = brands.map((b) => `<option value="${escHtml(b)}"></option>`).join('');
  }

  const filterBar = document.getElementById('dynamicBrandFilterBar');
  if (filterBar) {
    const pills = [
      { id: 'all', label: 'All' },
      { id: 'Generate', label: 'AI Queue' },
      ...brands.slice(0, 6).map((b) => ({ id: b, label: b }))
    ];
    filterBar.innerHTML = pills.map((p) => `
      <button type="button" class="fy-seg-btn ${state.contentFilter === p.id ? 'active' : ''}" onclick="setContentFilter('${escHtml(p.id).replace(/'/g, "\\'")}')">
        ${escHtml(p.label)}
      </button>
    `).join('');
  }

  const pillars = parseCsvList(state.workspace.pillar_options);
  fillSelectList(['inpPillarKonten', 'inpInsightPillar'], pillars);
  const dlPillars = document.getElementById('datalistDynamicPillars');
  if (dlPillars) {
    dlPillars.innerHTML = pillars.map((p) => `<option value="${escHtml(p)}"></option>`).join('');
  }

  const funnels = parseCsvList(state.workspace.funnel_options);
  fillSelectList(['inpFunnelStage', 'inpInsightFunnel'], funnels);
  const dlFunnels = document.getElementById('datalistDynamicFunnels');
  if (dlFunnels) {
    dlFunnels.innerHTML = funnels.map((f) => `<option value="${escHtml(f)}"></option>`).join('');
  }

  const ctas = parseCsvList(state.workspace.cta_options);
  fillSelectList(['inpTujuanCta'], ctas);
  const dlCtas = document.getElementById('datalistDynamicCtas');
  if (dlCtas) {
    dlCtas.innerHTML = ctas.map((c) => `<option value="${escHtml(c)}"></option>`).join('');
  }
}

function renderGlobalChrome() {
  const ws = state.workspace;
  const u = state.activeUser;

  document.title = `${ws.workspace_name} — ${ws.workspace_tagline}`;
  document.getElementById('lblSidebarWorkspace').textContent = ws.workspace_name;
  document.getElementById('lblSidebarTagline').textContent = ws.workspace_tagline;

  const logoWrap = document.getElementById('sidebarAppLogoWrap');
  if (logoWrap) {
    if (ws.app_logo_url && ws.app_logo_url.trim()) {
      logoWrap.innerHTML = `<img src="${escHtml(ws.app_logo_url)}" alt="${escHtml(ws.workspace_name)}" style="width:100%;height:100%;object-fit:cover;border-radius:11px;">`;
    } else {
      logoWrap.innerHTML = DEFAULT_SVG_LOGO;
    }
  }

  document.getElementById('lblTopbarUserName').textContent = u.full_name || 'Admin';
  document.getElementById('lblTopbarUserRole').textContent = u.role || 'Super Admin';
  const topAvatar = document.getElementById('topbarUserAvatar');
  if (topAvatar) {
    if (u.photo_url && u.photo_url.trim()) {
      topAvatar.innerHTML = `<img src="${escHtml(u.photo_url)}" alt="${escHtml(u.full_name)}">`;
    } else {
      topAvatar.textContent = getInitials(u.full_name);
    }
  }

  const switcherList = document.getElementById('userSwitcherList');
  if (switcherList) {
    switcherList.innerHTML = state.users.map((usr, idx) => {
      const isCurrent = Number(usr.id) === Number(u.id);
      return `
        <button
          type="button"
          onclick="switchActiveUser(${usr.id})"
          style="appearance:none;border:none;width:100%;display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:14px;cursor:pointer;text-align:left;background:${isCurrent ? 'var(--fy-soft)' : 'transparent'};color:var(--foreground);"
        >
          ${renderUserAvatarHtml(usr, idx, 36)}
          <span style="flex:1;min-width:0;">
            <strong style="display:block;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escHtml(usr.full_name)}</strong>
            <span style="font-size:11.5px;color:var(--muted-foreground);">${escHtml(usr.role)}</span>
          </span>
          ${isCurrent ? '<strong style="color:var(--fy-text);font-size:13px;">✓</strong>' : ''}
        </button>
      `;
    }).join('');
  }

  const switcherWrap = document.getElementById('userSwitcherWrap');
  if (switcherWrap) {
    switcherWrap.style.display = canManageUsers() ? 'block' : 'none';
  }

  document.getElementById('lblDashboardSub').textContent = `${ws.workspace_industry} · Output language: ${ws.content_language}`;

  const navAp = document.getElementById('navCountAutopost');
  if (navAp) navAp.textContent = state.scheduledPosts.filter((p) => p.status === 'Scheduled').length || state.scheduledPosts.length;
  const navAs = document.getElementById('navCountAssets');
  if (navAs) navAs.textContent = state.assets.length;
  document.getElementById('navCountInsights').textContent = state.insights.length;
  const navCamp = document.getElementById('navCountCampaigns');
  if (navCamp) navCamp.textContent = state.campaigns.length;
  document.getElementById('navCountBrands').textContent = state.guidelines.length;
  document.getElementById('navCountBranches').textContent = state.branches.length;
  document.getElementById('navCountUsers').textContent = state.users.length;

  const integ = state.integrations || {};
  const gdInfo = integ.gdrive || {};
  const socInfo = integ.social || {};
  const gdBadge = document.getElementById('lblGdriveCfgBadge');
  if (gdBadge) gdBadge.textContent = gdInfo.configured ? `✅ ${gdInfo.mode}` : '💾 Local Vault';
  const socBadge = document.getElementById('lblSocialCfgBadge');
  if (socBadge) socBadge.textContent = socInfo.mode_label || 'Sandbox Ready';

  const gFolderInp = document.getElementById('inpGdriveFolderId');
  if (gFolderInp) gFolderInp.value = integ.gdrive_folder_id || '';
  const gClientInp = document.getElementById('inpGdriveClientId');
  if (gClientInp) gClientInp.value = integ.gdrive_client_id || '';
  const igBizInp = document.getElementById('inpIgBusinessId');
  if (igBizInp) igBizInp.value = integ.ig_business_id || '';
  const whInp = document.getElementById('inpAutopostWebhook');
  if (whInp) whInp.value = integ.autopost_webhook_url || '';

  document.getElementById('inpWsName').value = ws.workspace_name || '';
  document.getElementById('inpWsTagline').value = ws.workspace_tagline || '';
  document.getElementById('inpWsIndustry').value = ws.workspace_industry || '';
  document.getElementById('inpAppLogoUrl').value = ws.app_logo_url || '';
  document.getElementById('inpContentLang').value = ws.content_language || 'English';
  document.getElementById('inpPillarOptions').value = ws.pillar_options || '';
  document.getElementById('inpFunnelOptions').value = ws.funnel_options || '';
  document.getElementById('inpCtaOptions').value = ws.cta_options || '';
  refreshThumbPreview('previewAppLogo', ws.app_logo_url, ws.workspace_name);

  const total = state.contents.length;
  const queueCount = state.contents.filter((c) => String(c.status).toLowerCase() === 'generate').length;
  const doneLikeCount = state.contents.filter((c) => ['draft', 'approved', 'published'].includes(String(c.status).toLowerCase())).length;
  const pct = total > 0 ? Math.round((doneLikeCount / total) * 100) : 0;

  document.getElementById('navQueueBadge').textContent = queueCount;
  document.getElementById('lblContentQueueCount').textContent = queueCount;
  document.getElementById('sidebarSwirlSub').textContent = `${queueCount} queued · ${pct}% generated`;
  document.getElementById('sidebarSprintBar').style.width = `${pct}%`;

  const modelName = state.settings.gemini_model || 'gemini-2.5-flash';
  document.getElementById('swirlModelTag').textContent = modelName;
  document.getElementById('inpGeminiModel').value = modelName;
  document.getElementById('lblSavedKeyHint').textContent = state.settings.has_api_key
    ? `✅ Active key (${state.settings.masked_api_key}) • Engine: ${state.settings.db_driver}`
    : `⚠️ GEMINI_API_KEY not set yet • Engine: ${state.settings.db_driver}`;

  const lic = state.license;
  const licExpiringSoon = Boolean(lic && !lic.is_lifetime && lic.days_remaining !== null && Number(lic.days_remaining) <= 7);

  const bellDot = document.getElementById('bellDot');
  if (bellDot) {
    bellDot.style.background = (state.settings.has_api_key && !licExpiringSoon) ? 'var(--fy-600)' : 'var(--fy-rose)';
  }

  const trayItems = document.getElementById('trayStatusItems');
  if (trayItems) {
    const licWarnHtml = licExpiringSoon
      ? `<div style="padding:10px 12px;border-radius:14px;background:var(--fy-rose-bg);color:var(--fy-rose);font-size:13px;">
           <strong>⚠️ License Expiring Soon:</strong> ${Number(lic.days_remaining)} day(s) left (${escHtml(String(lic.expires_at || '').slice(0, 10))}).
         </div>`
      : '';
    trayItems.innerHTML = `
      ${licWarnHtml}
      <div style="padding:10px 12px;border-radius:14px;background:var(--fy-soft);font-size:13px;">
        <strong>App:</strong> ${escHtml(ws.workspace_name)} · <strong>Role:</strong> ${escHtml(u.role)}
      </div>
      <div style="padding:10px 12px;border-radius:14px;background:var(--muted);font-size:13px;">
        <strong>Gemini API:</strong> ${state.settings.has_api_key ? `Ready (${escHtml(state.settings.masked_api_key)})` : 'Missing — click Configure AI'}
      </div>
      <div style="padding:10px 12px;border-radius:14px;background:var(--muted);font-size:13px;">
        <strong>Hub Data:</strong> ${state.guidelines.length} Brands · ${state.branches.length} Branches · ${state.insights.length} Insights
      </div>
    `;
  }
}

function renderLicenseSettingsPane() {
  const pane = document.getElementById('settingsPaneLicense');
  if (!pane) return;
  const lic = state.license;
  if (!lic) {
    pane.innerHTML = '<p style="margin:0;color:var(--muted-foreground);">License details unavailable.</p>';
    return;
  }

  const eff = String(lic.effective_status || 'active').toUpperCase();
  const statusBg = eff === 'ACTIVE' ? 'var(--fy-soft)' : 'var(--fy-rose-bg)';
  const statusColor = eff === 'ACTIVE' ? 'var(--fy-text)' : 'var(--fy-rose)';
  const expText = lic.is_lifetime
    ? 'Lifetime (Tidak ada batas waktu)'
    : `${String(lic.expires_at || '').slice(0, 10)} (${lic.days_remaining} hari tersisa)`;

  const quotas = lic.quotas || {};
  const usage = lic.usage || {};
  const quotaItems = [
    { label: 'Brands', used: Number(usage.brands ?? state.guidelines.length), max: Number(quotas.max_brands || 0), unit: '' },
    { label: 'Branches', used: Number(usage.branches ?? state.branches.length), max: Number(quotas.max_branches || 0), unit: '' },
    { label: 'Users', used: Number(usage.users ?? state.users.length), max: Number(quotas.max_users || 0), unit: '' },
    { label: 'Storage', used: Number(usage.storage_mb ?? 0), max: Number(quotas.max_storage_mb || 0), unit: ' MB' }
  ];

  const quotaCardsHtml = quotaItems.map((q) => {
    const isUnlim = q.max <= 0;
    const pct = isUnlim ? 15 : Math.min(100, Math.round((q.used / q.max) * 100));
    const barColor = (!isUnlim && pct >= 90) ? 'var(--fy-rose)' : 'var(--fy-600)';
    return `
      <div style="padding:14px 16px;border-radius:16px;background:var(--muted);display:grid;gap:8px;">
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;">
          <strong style="color:var(--muted-foreground);">${escHtml(q.label)}</strong>
          <span style="font-weight:700;">${q.used}${q.unit} / ${isUnlim ? '∞' : (q.max + q.unit)}</span>
        </div>
        <div style="height:6px;border-radius:999px;background:var(--border);overflow:hidden;">
          <div style="height:100%;width:${pct}%;background:${barColor};border-radius:999px;"></div>
        </div>
      </div>
    `;
  }).join('');

  const isSuperAdmin = String(state.activeUser?.role || '') === 'Super Admin';
  const renewHtml = isSuperAdmin
    ? `<form onsubmit="submitRenewalSerialForm(event)" style="padding:16px;border-radius:18px;background:var(--muted);display:grid;gap:10px;">
         <div>
           <strong style="font-size:15px;">🔑 Perpanjang / Upgrade Lisensi dengan Serial Baru</strong>
           <p style="margin:3px 0 0;font-size:12.5px;color:var(--muted-foreground);">Masukkan serial number baru untuk memperpanjang masa aktif atau meningkatkan kuota paket Anda.</p>
         </div>
         <div style="display:flex;gap:10px;flex-wrap:wrap;">
           <input type="text" id="inpRenewSerialInApp" class="fy-input" style="flex:1;min-width:220px;text-transform:uppercase;font-weight:700;" placeholder="BRCH-XXXX-XXXX-XXXX" required>
           <button type="submit" class="fy-btn-pill fy-primary" id="btnRedeemInApp">Aktifkan Serial</button>
         </div>
       </form>`
    : '';

  pane.innerHTML = `
    <div>
      <h2 style="margin:0;font-size:20px;font-weight:600;letter-spacing:-0.02em;">Workspace License &amp; Isolated Database</h2>
      <p style="margin:4px 0 0;font-size:14px;color:var(--muted-foreground);">Informasi aktivasi serial number, kuota paket, dan database terisolasi untuk workspace Anda.</p>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;">
      <div style="padding:15px 16px;border-radius:16px;background:var(--muted);">
        <div style="font-size:12px;font-weight:600;color:var(--muted-foreground);">Status Lisensi</div>
        <div style="margin-top:6px;">
          <span class="fy-tag" style="background:${statusBg};color:${statusColor};">${escHtml(eff)}</span>
        </div>
      </div>
      <div style="padding:15px 16px;border-radius:16px;background:var(--muted);">
        <div style="font-size:12px;font-weight:600;color:var(--muted-foreground);">Paket / Plan</div>
        <div style="margin-top:6px;font-size:16px;font-weight:700;">${escHtml(lic.plan_name || 'Pro Plan')}</div>
      </div>
      <div style="padding:15px 16px;border-radius:16px;background:var(--muted);">
        <div style="font-size:12px;font-weight:600;color:var(--muted-foreground);">Masa Aktif</div>
        <div style="margin-top:6px;font-size:14px;font-weight:600;">${escHtml(expText)}</div>
      </div>
      <div style="padding:15px 16px;border-radius:16px;background:var(--muted);">
        <div style="font-size:12px;font-weight:600;color:var(--muted-foreground);">Serial Number</div>
        <div style="margin-top:6px;font-family:monospace;font-size:14px;font-weight:700;">${escHtml(lic.serial_key || '-')}</div>
      </div>
      <div style="padding:15px 16px;border-radius:16px;background:var(--muted);">
        <div style="font-size:12px;font-weight:600;color:var(--muted-foreground);">Workspace Code</div>
        <div style="margin-top:6px;font-family:monospace;font-size:14px;font-weight:700;">${escHtml(lic.tenant_code || '-')}</div>
      </div>
      <div style="padding:15px 16px;border-radius:16px;background:var(--muted);">
        <div style="font-size:12px;font-weight:600;color:var(--muted-foreground);">Isolated Database Engine</div>
        <div style="margin-top:6px;font-size:13.5px;font-weight:600;">${escHtml(lic.db_driver || 'SQLITE')} · <span style="font-family:monospace;font-size:12px;">${escHtml(lic.db_name || '')}</span></div>
      </div>
    </div>

    <div>
      <h3 style="margin:6px 0 10px;font-size:15px;font-weight:600;">Pemakaian Kuota Paket</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;">
        ${quotaCardsHtml}
      </div>
    </div>

    ${renewHtml}
  `;
}

async function submitRenewalSerialForm(e) {
  e.preventDefault();
  const inp = document.getElementById('inpRenewSerialInApp');
  const serial = String(inp?.value || '').trim().toUpperCase();
  if (!serial) return;
  try {
    const data = await apiCall('redeem_renewal_serial', { serial_key: serial });
    state.license = data.license || state.license;
    if (inp) inp.value = '';
    renderLicenseSettingsPane();
    renderGlobalChrome();
    sayToast(data.message || 'Lisensi diperbarui!');
  } catch (err) {
    sayToast(err.message, true);
  }
}

function renderDashboard() {
  const total = state.contents.length;
  const ended = state.contents.filter((c) => ['approved', 'published'].includes(String(c.status).toLowerCase())).length;
  const running = state.contents.filter((c) => String(c.status).toLowerCase() === 'draft').length;
  const pending = state.contents.filter((c) => String(c.status).toLowerCase() === 'generate').length;

  animateNumber('statTotal', total);
  animateNumber('statEnded', ended);
  animateNumber('statRunning', running);
  animateNumber('statPending', pending);
  document.getElementById('statTotalBranchesTag').textContent = `${state.branches.length} Branches`;
  document.getElementById('statTotalBrandsSub').textContent = `Across ${state.guidelines.length} Brand${state.guidelines.length === 1 ? '' : 's'}`;
  document.getElementById('lblBarsLocationsCount').textContent = `${state.branches.length} Active Branches`;

  const nextQueue = state.contents.find((c) => String(c.status).toLowerCase() === 'generate') || state.contents[0];
  if (nextQueue) {
    const title = nextQueue.judul_konten || (String(nextQueue.poin_utama_materi || '').slice(0, 58) + '…');
    document.getElementById('spotlightQueueTitle').textContent = `${nextQueue.branch_id} · ${title}`;
    document.getElementById('spotlightQueueMeta').textContent = `${nextQueue.pillar_konten || 'Product Showcase'} • ${nextQueue.funnel_stage || 'TOFU'} • ${nextQueue.tanggal_tayang}`;
  } else {
    document.getElementById('spotlightQueueTitle').textContent = 'Queue is clear & calm';
    document.getElementById('spotlightQueueMeta').textContent = 'Create a new brief or add your branches to get started';
  }

  renderDashboardBars();
  renderDashboardBranchList();
  renderDashboardUsersPreview();
  renderDashboardGauge(total, ended, running, pending);
}

function renderDashboardBars() {
  const listEl = document.getElementById('branchBarsList');
  const tip = document.getElementById('barsTooltip');
  if (!listEl) return;

  const branches = state.branches.slice(0, 7);
  if (branches.length === 0) {
    listEl.style.gridTemplateColumns = '1fr';
    listEl.innerHTML = `<li style="display:grid;place-items:center;color:var(--fy-faint);font-size:13.5px;">Add branches to visualize content volume across your network.</li>`;
    if (tip) tip.style.opacity = '0';
    return;
  }

  listEl.style.gridTemplateColumns = `repeat(${branches.length}, minmax(0, 1fr))`;
  if (state.selectedBarIdx >= branches.length) state.selectedBarIdx = 0;

  const counts = branches.map((b) => state.contents.filter((c) => c.branch_id === b.branch_id).length);
  const maxC = Math.max(...counts, 2);

  listEl.innerHTML = branches.map((b, i) => {
    const totalBranch = counts[i];
    const doneBranch = state.contents.filter((c) => c.branch_id === b.branch_id && c.output_ig_caption).length;
    const heightPct = totalBranch === 0 ? 38 : Math.min(96, Math.max(46, Math.round((totalBranch / maxC) * 92)));
    const barClass = totalBranch === 0
      ? 'fy-hatch'
      : doneBranch === totalBranch
      ? 'background:var(--fy-strong);'
      : doneBranch > 0
      ? 'background:var(--fy-700);'
      : 'background:var(--fy-400);';

    const shortLabel = b.branch_id.length > 6 ? b.branch_id.slice(-4) : b.branch_id;
    const isSel = state.selectedBarIdx === i;

    return `
      <li style="display:grid;min-width:0;grid-template-rows:1fr auto;gap:9px;">
        <button
          type="button"
          class="fy-focus"
          data-bar-idx="${i}"
          data-bar-label="${escHtml(b.branch_id)}: ${totalBranch} brief${totalBranch === 1 ? '' : 's'} (${doneBranch} generated)"
          onmouseenter="selectDashboardBar(${i})"
          onfocus="selectDashboardBar(${i})"
          onclick="selectDashboardBar(${i})"
          style="height:${heightPct}%;min-height:40px;width:100%;align-self:end;position:relative;overflow:hidden;border-radius:999px;border:none;background:transparent;padding:0;cursor:pointer;"
        >
          <span style="position:absolute;inset:0;border-radius:inherit;animation:fyBarRise 0.9s var(--e-p4) backwards;animation-delay:${120 + i * 60}ms;${barClass.startsWith('background') ? barClass : ''}" class="${barClass === 'fy-hatch' ? 'fy-hatch' : ''}"></span>
        </button>
        <span style="text-align:center;font-size:11.5px;font-weight:${isSel ? '700' : '500'};color:${isSel ? 'var(--foreground)' : 'var(--fy-faint)'};overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
          ${escHtml(shortLabel)}
        </span>
      </li>
    `;
  }).join('');

  setTimeout(positionBarsTooltip, 90);
}

function selectDashboardBar(idx) {
  state.selectedBarIdx = idx;
  positionBarsTooltip();
}

function positionBarsTooltip() {
  const card = document.getElementById('barsCardEl');
  const tip = document.getElementById('barsTooltip');
  const btn = card?.querySelector(`button[data-bar-idx="${state.selectedBarIdx}"]`);
  if (!card || !tip || !btn) return;

  tip.textContent = btn.getAttribute('data-bar-label') || '';
  const cr = card.getBoundingClientRect();
  const br = btn.getBoundingClientRect();
  const maxX = Math.max(8, cr.width - tip.offsetWidth - 8);
  const x = Math.max(8, Math.min(maxX, br.left + br.width / 2 - cr.left - tip.offsetWidth / 2));
  const y = Math.max(8, br.top - cr.top - tip.offsetHeight - 12);
  tip.style.transform = `translate3d(${x}px, ${y}px, 0)`;
  tip.style.opacity = '1';
}

window.addEventListener('resize', () => {
  if (state.view === 'dashboard') {
    positionBarsTooltip();
  }
}, { passive: true });

function renderDashboardBranchList() {
  const ul = document.getElementById('dashBranchList');
  if (!ul) return;
  const q = state.query;
  const filtered = state.branches.filter((b) => !q || `${b.branch_id} ${b.nama_cabang} ${b.kota} ${b.brand}`.toLowerCase().includes(q));

  if (filtered.length === 0) {
    ul.innerHTML = `<li style="font-size:13.5px;color:var(--fy-faint);">No branches added yet.</li>`;
    return;
  }

  ul.innerHTML = filtered.map((b) => {
    const logo = resolveBranchLogo(b);
    return `
      <li style="display:flex;align-items:center;gap:12px;cursor:pointer;" onclick="switchView('branches')">
        ${renderLogoBoxHtml(logo, b.nama_cabang, 34)}
        <span style="min-width:0;flex:1;">
          <span style="display:block;font-size:14px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
            ${highlightText(b.nama_cabang, q)}
          </span>
          <span style="display:block;font-size:12px;color:var(--fy-faint);">
            ${escHtml(b.branch_id)} · ${escHtml(b.kota)} (${escHtml(b.brand)})
          </span>
        </span>
      </li>
    `;
  }).join('');
}

function renderDashboardUsersPreview() {
  const ul = document.getElementById('dashUsersList');
  if (!ul) return;
  const q = state.query;
  const list = state.users
    .filter((u) => !q || `${u.full_name} ${u.email} ${u.role} ${u.job_title}`.toLowerCase().includes(q))
    .slice(0, 4);

  ul.innerHTML = list.map((usr, i) => `
    <li style="display:flex;align-items:center;gap:13px;">
      ${renderUserAvatarHtml(usr, i, 42)}
      <span style="min-width:0;flex:1;display:grid;">
        <span style="font-size:14.5px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
          ${highlightText(usr.full_name, q)}
          ${Number(usr.id) === Number(state.activeUser.id) ? '<small style="color:var(--fy-text);margin-left:4px;">(You)</small>' : ''}
        </span>
        <span style="font-size:12.5px;color:var(--fy-faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
          ${escHtml(usr.job_title || usr.email)}
        </span>
      </span>
      ${roleBadgeHtml(usr.role)}
    </li>
  `).join('');
}

function renderDashboardGauge(total, ended, running, pendingLike) {
  const safeTotal = Math.max(total, 1);
  const lenDone = total ? (ended / safeTotal) * 100 : 0;
  const lenDraft = total ? (running / safeTotal) * 100 : 0;
  const lenQueue = total ? (pendingLike / safeTotal) * 100 : 0;

  const arcDone = document.getElementById('gaugeArcDone');
  const arcDraft = document.getElementById('gaugeArcDraft');
  const arcPending = document.getElementById('gaugeArcPending');

  if (arcDone) {
    arcDone.setAttribute('stroke-dasharray', `${lenDone} 100`);
    arcDone.setAttribute('stroke-dashoffset', '0');
    arcDone.style.opacity = lenDone < 0.5 ? '0' : '1';
  }
  if (arcDraft) {
    arcDraft.setAttribute('stroke-dasharray', `${lenDraft} 100`);
    arcDraft.setAttribute('stroke-dashoffset', `${-lenDone}`);
    arcDraft.style.opacity = lenDraft < 0.5 ? '0' : '1';
  }
  if (arcPending) {
    arcPending.setAttribute('stroke-dasharray', `${lenQueue} 100`);
    arcPending.setAttribute('stroke-dashoffset', `${-(lenDone + lenDraft)}`);
    arcPending.style.opacity = lenQueue < 0.5 ? '0' : '1';
  }

  const producedPct = total ? Math.round(((ended + running) / safeTotal) * 100) : 0;
  animateNumber('gaugePctText', producedPct, '%');
}

function filterAndOpenContent(filterVal) {
  state.contentFilter = filterVal || 'all';
  populateDynamicControls();
  switchView('content');
  renderContentHub();
}

// ============================================================================
// 6. ADMIN HUB: CUSTOM APP RENAME, BRANDS CRUD, BRANCHES CRUD, USERS CRUD
// ============================================================================

function openQuickRenameModal() {
  if (!canManageBrandsAndBranches()) {
    sayToast(`Your current role (${currentRole()}) cannot rename the application`, true);
    return;
  }
  document.getElementById('inpQuickAppName').value = state.workspace.workspace_name || '';
  document.getElementById('inpQuickAppTagline').value = state.workspace.workspace_tagline || '';
  document.getElementById('inpQuickAppLogo').value = state.workspace.app_logo_url || '';
  refreshThumbPreview('previewQuickAppLogo', state.workspace.app_logo_url, state.workspace.workspace_name);
  openModal('modalQuickRename');
}

async function submitQuickRenameForm(e) {
  e.preventDefault();
  try {
    const res = await apiCall('save_workspace', {
      workspace_name: document.getElementById('inpQuickAppName').value.trim(),
      workspace_tagline: document.getElementById('inpQuickAppTagline').value.trim(),
      app_logo_url: document.getElementById('inpQuickAppLogo').value.trim(),
      workspace_industry: state.workspace.workspace_industry,
      default_domain: state.workspace.default_domain,
      content_language: state.workspace.content_language,
      cta_options: state.workspace.cta_options,
      pillar_options: state.workspace.pillar_options,
      funnel_options: state.workspace.funnel_options
    });
    state.workspace = res.workspace;
    closeModal('modalQuickRename');
    renderGlobalChrome();
    sayToast(`Application renamed to "${res.workspace.workspace_name}"`);
  } catch (err) {
    sayToast(err.message, true);
  }
}

// --- BRANDS CRUD ---
function renderGuidelinesGrid() {
  const grid = document.getElementById('guidelinesGrid');
  if (!grid) return;
  const q = state.query;
  const list = state.guidelines.filter((g) => !q || `${g.brand} ${g.hq_location} ${g.persona_tone} ${g.kata_kunci_wajib}`.toLowerCase().includes(q));

  if (list.length === 0) {
    grid.innerHTML = `<div class="fy-card" style="grid-column:1/-1;text-align:center;padding:42px;color:var(--fy-faint);">No brands found. Click <strong>+ Add Brand</strong> to create a brand with its logo, website, social links, and AI guidelines.</div>`;
    return;
  }

  grid.innerHTML = list.map((g, idx) => {
    const chips = String(g.kata_kunci_wajib || '')
      .split(',')
      .map((k) => k.trim())
      .filter(Boolean)
      .map((k) => `<span class="fy-tag fy-tag-accent">${escHtml(k)}</span>`)
      .join(' ');

    const branchCount = state.branches.filter((b) => String(b.brand).toLowerCase() === String(g.brand).toLowerCase()).length;

    return `
      <article class="fy-card fy-lift" style="--stagger:${idx};display:flex;flex-direction:column;gap:14px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
          <div style="display:flex;align-items:center;gap:12px;min-width:0;">
            ${renderLogoBoxHtml(g.logo_url, g.brand, 50)}
            <div style="min-width:0;">
              <strong style="display:block;font-size:17.5px;line-height:1.2;">${highlightText(g.brand, q)}</strong>
              <span style="font-size:12.5px;color:var(--fy-faint);">📍 ${escHtml(g.hq_location || 'Global HQ')} · ${branchCount} branch${branchCount === 1 ? '' : 'es'}</span>
            </div>
          </div>
          ${canManageBrandsAndBranches() ? `
            <div style="display:flex;gap:6px;flex:none;">
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openGuidelineModal(${g.id})">Edit</button>
              <button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteGuideline(${g.id})">✕</button>
            </div>
          ` : ''}
        </div>

        <div class="fy-social-links">
          ${g.instagram_url ? `<a href="${escHtml(g.instagram_url)}" target="_blank" rel="noopener" class="fy-social-pill" style="display:inline-flex;align-items:center;gap:5px;">${igIconHtml(13)} Instagram ↗</a>` : ''}
          ${g.tiktok_url ? `<a href="${escHtml(g.tiktok_url)}" target="_blank" rel="noopener" class="fy-social-pill" style="display:inline-flex;align-items:center;gap:5px;">${ttIconHtml(13)} TikTok ↗</a>` : ''}
        </div>

        <div style="padding-top:4px;border-top:1px solid var(--border);">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--fy-faint);margin-bottom:4px;">Brand Guideline — Persona &amp; Tone</div>
          <p style="margin:0;font-size:13.5px;">${escHtml(g.persona_tone)}</p>
        </div>

        <div>
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--fy-faint);margin-bottom:6px;">Mandatory Keywords</div>
          <div style="display:flex;flex-wrap:wrap;gap:6px;">${chips}</div>
        </div>

        <div style="margin-top:auto;padding:11px 13px;border-radius:14px;background:var(--fy-rose-bg);color:var(--fy-rose);font-size:12.5px;">
          <strong>Guardrails:</strong> ${escHtml(g.larangan_aturan)}
        </div>
      </article>
    `;
  }).join('');
}

function openGuidelineModal(id = 0) {
  if (!canManageBrandsAndBranches()) {
    sayToast(`Role "${currentRole()}" cannot modify Brands`, true);
    return;
  }
  const g = state.guidelines.find((x) => Number(x.id) === Number(id));
  if (g) {
    document.getElementById('modalGuidelineTitle').textContent = `Edit Brand — ${g.brand}`;
    document.getElementById('inpGuidelineId').value = g.id;
    document.getElementById('inpBrandLogoUrl').value = g.logo_url || '';
    document.getElementById('inpGuidelineBrand').value = g.brand || '';
    document.getElementById('inpBrandLocation').value = g.hq_location || '';
    document.getElementById('inpBrandIgUrl').value = g.instagram_url || '';
    document.getElementById('inpBrandTtUrl').value = g.tiktok_url || '';
    document.getElementById('inpGuidelinePersona').value = g.persona_tone || '';
    document.getElementById('inpGuidelineKeywords').value = g.kata_kunci_wajib || '';
    document.getElementById('inpGuidelineRules').value = g.larangan_aturan || '';
    refreshThumbPreview('previewBrandLogo', g.logo_url, g.brand);
  } else {
    document.getElementById('modalGuidelineTitle').textContent = 'Add New Brand';
    document.getElementById('inpGuidelineId').value = '0';
    document.getElementById('inpBrandLogoUrl').value = '';
    document.getElementById('inpGuidelineBrand').value = '';
    document.getElementById('inpBrandLocation').value = '';
    document.getElementById('inpBrandIgUrl').value = '';
    document.getElementById('inpBrandTtUrl').value = '';
    document.getElementById('inpGuidelinePersona').value = '';
    document.getElementById('inpGuidelineKeywords').value = '';
    document.getElementById('inpGuidelineRules').value = '';
    refreshThumbPreview('previewBrandLogo', '', 'BR');
  }
  openModal('modalGuideline');
}

async function submitGuidelineForm(e) {
  e.preventDefault();
  try {
    const res = await apiCall('save_guideline', {
      id: Number(document.getElementById('inpGuidelineId').value || 0),
      logo_url: document.getElementById('inpBrandLogoUrl').value.trim(),
      brand: document.getElementById('inpGuidelineBrand').value.trim(),
      hq_location: document.getElementById('inpBrandLocation').value.trim(),
      instagram_url: document.getElementById('inpBrandIgUrl').value.trim(),
      tiktok_url: document.getElementById('inpBrandTtUrl').value.trim(),
      persona_tone: document.getElementById('inpGuidelinePersona').value.trim(),
      kata_kunci_wajib: document.getElementById('inpGuidelineKeywords').value.trim(),
      larangan_aturan: document.getElementById('inpGuidelineRules').value.trim()
    });
    closeModal('modalGuideline');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function deleteGuideline(id) {
  const ok = await askConfirm('Delete Brand', 'Permanently delete this Brand profile and its guidelines?', 'Delete');
  if (!ok) return;
  try {
    const res = await apiCall('delete_guideline', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

// --- BRANCHES CRUD ---
function normalizeWaDisplay(raw) {
  const s = String(raw || '').trim();
  if (!s) return '';
  const m = s.match(/(?:wa\.me\/|phone=)(\d{6,20})/i);
  if (m) return m[1];
  return s.replace(/^https?:\/\//i, '');
}

function buildWaHref(raw) {
  const s = String(raw || '').trim();
  if (!s) return '';
  if (/^https?:\/\//i.test(s)) return s;
  let digits = s.replace(/\D+/g, '');
  if (!digits) return '';
  if (digits.startsWith('0')) digits = '62' + digits.slice(1);
  return `https://wa.me/${digits}`;
}

function renderBranchesGrid() {
  const grid = document.getElementById('branchesGrid');
  if (!grid) return;
  const q = state.query;
  const list = state.branches.filter((b) => !q || `${b.branch_id} ${b.nama_cabang} ${b.kota} ${b.alamat_lokasi} ${b.brand}`.toLowerCase().includes(q));

  if (list.length === 0) {
    grid.innerHTML = `<div class="fy-card" style="grid-column:1/-1;text-align:center;padding:42px;color:var(--fy-faint);">No branches found. Click <strong>+ Add Branch</strong> to create a branch with its logo, location, website, social links, and local brand guideline.</div>`;
    return;
  }

  grid.innerHTML = list.map((b, idx) => {
    const logo = resolveBranchLogo(b);
    const igHref = b.instagram_url || (b.ig_handle ? `https://instagram.com/${b.ig_handle.replace(/^@/, '')}` : '');
    const ttHref = b.tiktok_url || (b.tiktok_handle ? `https://tiktok.com/@${b.tiktok_handle.replace(/^@/, '')}` : '');

    return `
      <article class="fy-card fy-lift" style="--stagger:${idx};display:flex;flex-direction:column;gap:13px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
          <div style="display:flex;align-items:center;gap:12px;min-width:0;">
            ${renderLogoBoxHtml(logo, b.nama_cabang, 50)}
            <div style="min-width:0;">
              <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                <strong style="font-size:12px;color:var(--fy-text);">${escHtml(b.branch_id)}</strong>
                ${brandTagHtml(b.brand)}
              </div>
              <strong style="display:block;font-size:16.5px;margin-top:2px;">${highlightText(b.nama_cabang, q)}</strong>
            </div>
          </div>
          ${canManageBrandsAndBranches() ? `
            <div style="display:flex;gap:6px;flex:none;">
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openBranchModal('${escHtml(b.branch_id)}')">Edit</button>
              <button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteBranch('${escHtml(b.branch_id)}')">✕</button>
            </div>
          ` : ''}
        </div>

        <div style="font-size:13px;color:var(--muted-foreground);">
          📍 <strong style="color:var(--foreground);">${escHtml(b.kota)}</strong>${b.alamat_lokasi ? ` — ${escHtml(b.alamat_lokasi)}` : ''}
        </div>

        <div class="fy-social-links">
          ${igHref ? `<a href="${escHtml(igHref)}" target="_blank" rel="noopener" class="fy-social-pill" style="display:inline-flex;align-items:center;gap:5px;">${igIconHtml(13)} ${escHtml(b.ig_handle || 'Instagram')}</a>` : ''}
          ${ttHref ? `<a href="${escHtml(ttHref)}" target="_blank" rel="noopener" class="fy-social-pill" style="display:inline-flex;align-items:center;gap:5px;">${ttIconHtml(13)} ${escHtml(b.tiktok_handle || 'TikTok')}</a>` : ''}
          ${buildWaHref(b.whatsapp_url) ? `<a href="${escHtml(buildWaHref(b.whatsapp_url))}" target="_blank" rel="noopener" class="fy-social-pill">💬 ${escHtml(normalizeWaDisplay(b.whatsapp_url) || 'WhatsApp')}</a>` : ''}
        </div>

        <div style="padding:10px 12px;border-radius:14px;background:var(--muted);font-size:13px;">
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--fy-faint);margin-bottom:3px;">Branch Brand Guideline &amp; Focus</div>
          <div>${escHtml(b.fokus_konten || 'Follows parent brand guidelines with localized city context.')}</div>
          ${b.hashtag_wajib ? `<div style="margin-top:6px;font-size:12px;color:var(--fy-text);font-weight:600;">${escHtml(b.hashtag_wajib)}</div>` : ''}
        </div>
      </article>
    `;
  }).join('');
}

function openBranchModal(branchId = '') {
  if (!canManageBrandsAndBranches()) {
    sayToast(`Role "${currentRole()}" cannot modify Branches`, true);
    return;
  }
  const b = state.branches.find((x) => x.branch_id === branchId);
  const idInp = document.getElementById('inpMasterBranchId');
  const firstBrand = getDistinctBrands()[0] || '';

  if (b) {
    document.getElementById('modalBranchTitle').textContent = `Edit Branch (${b.branch_id})`;
    idInp.value = b.branch_id;
    idInp.readOnly = true;
    document.getElementById('inpBranchLogoUrl').value = b.logo_url || '';
    document.getElementById('inpMasterBrand').value = b.brand || '';
    document.getElementById('inpMasterNama').value = b.nama_cabang || '';
    document.getElementById('inpMasterKota').value = b.kota || '';
    document.getElementById('inpMasterAlamat').value = b.alamat_lokasi || '';
    document.getElementById('inpMasterIg').value = b.ig_handle || '';
    document.getElementById('inpMasterIgUrl').value = b.instagram_url || '';
    document.getElementById('inpMasterTiktok').value = b.tiktok_handle || '';
    document.getElementById('inpMasterTiktokUrl').value = b.tiktok_url || '';
    document.getElementById('inpMasterWaUrl').value = normalizeWaDisplay(b.whatsapp_url || '');
    document.getElementById('inpMasterHashtag').value = b.hashtag_wajib || '';
    document.getElementById('inpMasterFokus').value = b.fokus_konten || '';
    document.getElementById('inpBranchIgBizId').value = b.ig_business_id || '';
    document.getElementById('inpBranchIgToken').value = '';
    document.getElementById('inpBranchTtToken').value = '';
    refreshThumbPreview('previewBranchLogo', resolveBranchLogo(b), b.nama_cabang);
  } else {
    document.getElementById('modalBranchTitle').textContent = 'Add New Branch';
    idInp.value = '';
    idInp.readOnly = false;
    document.getElementById('inpBranchLogoUrl').value = '';
    document.getElementById('inpMasterBrand').value = firstBrand;
    document.getElementById('inpMasterNama').value = '';
    document.getElementById('inpMasterKota').value = '';
    document.getElementById('inpMasterAlamat').value = '';
    document.getElementById('inpMasterIg').value = '';
    document.getElementById('inpMasterIgUrl').value = '';
    document.getElementById('inpMasterTiktok').value = '';
    document.getElementById('inpMasterTiktokUrl').value = '';
    document.getElementById('inpMasterWaUrl').value = '';
    document.getElementById('inpMasterHashtag').value = '';
    document.getElementById('inpMasterFokus').value = '';
    document.getElementById('inpBranchIgBizId').value = '';
    document.getElementById('inpBranchIgToken').value = '';
    document.getElementById('inpBranchTtToken').value = '';
    refreshThumbPreview('previewBranchLogo', '', 'BR');
  }
  openModal('modalBranch');
}

async function submitBranchForm(e) {
  e.preventDefault();
  try {
    const res = await apiCall('save_branch', {
      branch_id: document.getElementById('inpMasterBranchId').value.trim(),
      logo_url: document.getElementById('inpBranchLogoUrl').value.trim(),
      brand: document.getElementById('inpMasterBrand').value.trim(),
      nama_cabang: document.getElementById('inpMasterNama').value.trim(),
      kota: document.getElementById('inpMasterKota').value.trim(),
      alamat_lokasi: document.getElementById('inpMasterAlamat').value.trim(),
      ig_handle: document.getElementById('inpMasterIg').value.trim(),
      instagram_url: document.getElementById('inpMasterIgUrl').value.trim(),
      tiktok_handle: document.getElementById('inpMasterTiktok').value.trim(),
      tiktok_url: document.getElementById('inpMasterTiktokUrl').value.trim(),
      whatsapp_url: document.getElementById('inpMasterWaUrl').value.trim(),
      hashtag_wajib: document.getElementById('inpMasterHashtag').value.trim(),
      fokus_konten: document.getElementById('inpMasterFokus').value.trim(),
      ig_business_id: document.getElementById('inpBranchIgBizId').value.trim(),
      ig_access_token: document.getElementById('inpBranchIgToken').value.trim(),
      tiktok_access_token: document.getElementById('inpBranchTtToken').value.trim()
    });
    closeModal('modalBranch');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function deleteBranch(branchId) {
  const ok = await askConfirm('Delete Branch', `Delete branch ${branchId}?`, 'Delete');
  if (!ok) return;
  try {
    const res = await apiCall('delete_branch', { branch_id: branchId });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

// --- USERS & ACCESS RIGHTS CRUD ---
function renderUsersGrid() {
  const grid = document.getElementById('usersGrid');
  if (!grid) return;
  const q = state.query;
  const list = state.users.filter((u) => !q || `${u.full_name} ${u.email} ${u.job_title} ${u.role}`.toLowerCase().includes(q));

  grid.innerHTML = list.map((usr, idx) => {
    const isActiveSession = Number(usr.id) === Number(state.activeUser.id);
    const isInactive = String(usr.status).toLowerCase() === 'inactive';

    return `
      <article class="fy-card fy-lift" style="--stagger:${idx};display:flex;flex-direction:column;gap:14px;${isInactive ? 'opacity:0.68;' : ''}">
        <div style="display:flex;align-items:center;gap:14px;">
          ${renderUserAvatarHtml(usr, idx, 58)}
          <div style="min-width:0;flex:1;">
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
              <strong style="font-size:16.5px;">${highlightText(usr.full_name, q)}</strong>
              ${isActiveSession ? '<span class="fy-tag fy-tag-accent">Active Session</span>' : ''}
            </div>
            <span style="display:block;font-size:13px;color:var(--muted-foreground);">${escHtml(usr.job_title || 'Team Member')}</span>
            <span style="display:block;font-size:12px;color:var(--fy-faint);">${escHtml(usr.email)}</span>
          </div>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--border);">
          <div>
            <span style="font-size:11px;font-weight:700;text-transform:uppercase;color:var(--fy-faint);display:block;margin-bottom:4px;">Access Role</span>
            ${roleBadgeHtml(usr.role)}
          </div>
          <span style="font-size:12px;font-weight:700;color:${isInactive ? 'var(--fy-rose)' : 'var(--fy-text)'};">${escHtml(usr.status)}</span>
        </div>

        <div style="margin-top:auto;display:flex;gap:8px;flex-wrap:wrap;">
          ${canManageUsers() && !isActiveSession && !isInactive ? `<button type="button" class="fy-btn-sm fy-ghost" style="flex:1;" onclick="switchActiveUser(${usr.id})">Switch Session</button>` : ''}
          ${canManageUsers() ? `
            <button type="button" class="fy-btn-sm fy-ghost" onclick="openUserModal(${usr.id})">Edit</button>
            ${!isActiveSession ? `<button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteUser(${usr.id})">✕</button>` : ''}
          ` : ''}
        </div>
      </article>
    `;
  }).join('');
}

function openUserModal(id = 0) {
  if (!canManageUsers()) {
    sayToast('Only Super Admin can create or edit users & permissions', true);
    return;
  }
  const u = state.users.find((x) => Number(x.id) === Number(id));
  const pwInp = document.getElementById('inpUserPassword');
  if (u) {
    document.getElementById('modalUserTitle').textContent = `Edit User — ${u.full_name}`;
    document.getElementById('inpUserId').value = u.id;
    document.getElementById('inpUserPhotoUrl').value = u.photo_url || '';
    document.getElementById('inpUserFullName').value = u.full_name || '';
    document.getElementById('inpUserEmail').value = u.email || '';
    document.getElementById('inpUserJobTitle').value = u.job_title || '';
    document.getElementById('inpUserRole').value = u.role || 'Content Creator';
    document.getElementById('inpUserStatus').value = u.status || 'Active';
    if (pwInp) { pwInp.value = ''; pwInp.required = false; }
    refreshThumbPreview('previewUserPhoto', u.photo_url, u.full_name);
  } else {
    document.getElementById('modalUserTitle').textContent = 'Add New User';
    document.getElementById('inpUserId').value = '0';
    document.getElementById('inpUserPhotoUrl').value = '';
    document.getElementById('inpUserFullName').value = '';
    document.getElementById('inpUserEmail').value = '';
    document.getElementById('inpUserJobTitle').value = '';
    document.getElementById('inpUserRole').value = 'Content Creator';
    document.getElementById('inpUserStatus').value = 'Active';
    if (pwInp) { pwInp.value = ''; pwInp.required = true; }
    refreshThumbPreview('previewUserPhoto', '', 'US');
  }
  openModal('modalUser');
}

async function submitUserForm(e) {
  e.preventDefault();
  try {
    const res = await apiCall('save_user', {
      id: Number(document.getElementById('inpUserId').value || 0),
      photo_url: document.getElementById('inpUserPhotoUrl').value.trim(),
      full_name: document.getElementById('inpUserFullName').value.trim(),
      email: document.getElementById('inpUserEmail').value.trim(),
      password: document.getElementById('inpUserPassword')?.value || '',
      job_title: document.getElementById('inpUserJobTitle').value.trim(),
      role: document.getElementById('inpUserRole').value,
      status: document.getElementById('inpUserStatus').value
    });
    closeModal('modalUser');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function deleteUser(id) {
  const ok = await askConfirm('Delete User', 'Remove this user account permanently?', 'Delete');
  if (!ok) return;
  try {
    const res = await apiCall('delete_user', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function switchActiveUser(userId) {
  try {
    const res = await apiCall('switch_user', { user_id: userId });
    toggleUserSwitcher(false);
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

// ============================================================================
// 7. CONTENT HUB: TITLE, PILLAR, FUNNEL, HASHTAGS + KANBAN & AI GENERATION
// ============================================================================

function setContentFilter(val) {
  state.contentFilter = val;
  populateDynamicControls();
  renderContentHub();
}

function setContentDisplayMode(mode, silent = false) {
  state.contentMode = mode === 'table' ? 'table' : 'kanban';
  document.getElementById('btnModeKanban')?.classList.toggle('active', state.contentMode === 'kanban');
  document.getElementById('btnModeTable')?.classList.toggle('active', state.contentMode === 'table');
  document.getElementById('contentKanbanWrap').style.display = state.contentMode === 'kanban' ? 'grid' : 'none';
  document.getElementById('contentTableWrap').style.display = state.contentMode === 'table' ? 'block' : 'none';
  if (!silent) {
    try { localStorage.setItem('branchly_content_mode', state.contentMode); } catch (_) {}
    renderContentHub();
  }
}

function getFilteredContentItems() {
  const branchF = document.getElementById('selBranchFilter')?.value || '';
  const cf = state.contentFilter;
  const q = state.query;

  return state.contents.filter((item) => {
    if (branchF && item.branch_id !== branchF) return false;
    if (cf === 'Generate' && String(item.status).toLowerCase() !== 'generate') return false;
    if (cf !== 'all' && cf !== 'Generate' && String(item.branch_brand || '') !== cf) return false;
    if (q) {
      const hay = `${item.branch_id} ${item.nama_cabang} ${item.kota} ${item.branch_brand} ${item.judul_konten} ${item.pillar_konten} ${item.funnel_stage} ${item.custom_hashtags} ${item.poin_utama_materi} ${item.output_ig_caption} ${item.output_tiktok_script}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function renderContentHub() {
  const items = getFilteredContentItems();
  if (state.contentMode === 'table') {
    renderContentTableMode(items);
  } else {
    renderContentKanbanMode(items);
  }
}

function renderContentKanbanMode(items) {
  const wrap = document.getElementById('contentKanbanWrap');
  if (!wrap) return;

  const stages = [
    { id: 'Pending', label: 'Pending Brief', dot: 'var(--fy-hatch)', match: (s) => s === 'Pending' },
    { id: 'Generate', label: 'Queued for AI', dot: '#e8a317', match: (s) => s === 'Generate' },
    { id: 'Draft', label: 'AI Draft', dot: '#3b5bdb', match: (s) => s === 'Draft' },
    { id: 'Approved', label: 'Approved & Shipped', dot: 'var(--fy-600)', match: (s) => s === 'Approved' || s === 'Published' }
  ];

  wrap.innerHTML = stages.map((st) => {
    const colItems = items.filter((c) => st.match(c.status));
    const cardsHtml = colItems.length > 0
      ? colItems.map((item, idx) => renderKanbanCardHtml(item, idx)).join('')
      : `<p style="margin:0;border-radius:14px;padding:22px 12px;text-align:center;font-size:13px;color:var(--fy-faint);box-shadow:inset 0 0 0 1.5px var(--border);">Drop a card here</p>`;

    return `
      <section
        class="fy-kanban-col"
        data-stage="${st.id}"
        ondragover="handleKanbanDragOver(event)"
        ondragleave="handleKanbanDragLeave(event)"
        ondrop="handleKanbanDrop(event, '${st.id}')"
      >
        <div style="display:flex;align-items:center;gap:9px;padding:4px 4px 12px;">
          <span style="width:10px;height:10px;border-radius:50%;background:${st.dot};"></span>
          <h2 style="margin:0;font-size:15px;font-weight:600;">${st.label}</h2>
          <span style="margin-left:auto;min-width:28px;border-radius:999px;background:var(--card);padding:2px 8px;text-align:center;font-size:12px;font-weight:700;box-shadow:inset 0 0 0 1px var(--border);">${colItems.length}</span>
        </div>
        <div style="display:grid;grid-template-columns:minmax(0,1fr);gap:12px;align-content:start;flex:1;">
          ${cardsHtml}
        </div>
      </section>
    `;
  }).join('');
}

function renderKanbanCardHtml(item, idx) {
  const id = Number(item.id);
  const isGen = state.generatingIds.has(id);
  const hasIg = Boolean(item.output_ig_caption && item.output_ig_caption.trim());
  const hasTt = Boolean(item.output_tiktok_script && item.output_tiktok_script.trim());
  const progPct = ['Approved', 'Published'].includes(item.status) ? 100 : (hasIg && hasTt ? 80 : item.status === 'Generate' ? 30 : 10);
  const code = item.branch_id.slice(0, 3);
  const titleText = item.judul_konten || 'Campaign Post';

  return `
    <article
      class="fy-task-card ${isGen ? 'is-generating' : ''}"
      draggable="${canCreateOrEditContent() ? 'true' : 'false'}"
      ondragstart="handleKanbanDragStart(event, ${id})"
    >
      <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
        ${brandTagHtml(item.branch_brand)}
        <span style="font-size:11.5px;font-weight:700;color:var(--muted-foreground);">${escHtml(item.branch_id)}</span>
        ${canCreateOrEditContent() ? `
          <button type="button" onclick="openDistributeModal(${id})" title="Distribute to other branches" style="margin-left:auto;border:none;background:transparent;cursor:pointer;font-size:13px;padding:2px 5px;border-radius:6px;">📡</button>
          <button type="button" onclick="openContentModal(${id})" title="Edit brief" style="border:none;background:transparent;cursor:pointer;font-size:12.5px;padding:2px 5px;border-radius:6px;color:var(--muted-foreground);">✎</button>
        ` : ''}
      </div>

      <h3 onclick="openStudioModal(${id})" style="margin:9px 0 6px;font-size:15px;font-weight:650;line-height:1.3;cursor:pointer;">
        ${highlightText(titleText, state.query)}
      </h3>

      <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:8px;">
        ${pillarBadgeHtml(item.pillar_konten)}
        ${funnelBadgeHtml(item.funnel_stage)}
      </div>

      <p onclick="openStudioModal(${id})" style="margin:0 0 9px;font-size:12.5px;color:var(--muted-foreground);line-height:1.42;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;cursor:pointer;">
        ${highlightText(item.poin_utama_materi, state.query)}
      </p>

      ${item.custom_hashtags ? `
        <div style="margin-bottom:8px;font-size:11.5px;font-weight:600;color:var(--fy-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="${escHtml(item.custom_hashtags)}">
          ${highlightText(item.custom_hashtags, state.query)}
        </div>
      ` : ''}

      ${renderBriefConnectionsHtml(id)}

      <div style="height:6px;border-radius:999px;background:var(--muted);overflow:hidden;">
        <div style="height:100%;width:${progPct}%;border-radius:999px;background:var(--fy-600);transition:width 0.6s var(--e-out);"></div>
      </div>

      ${item.error_message ? `<div style="margin-top:8px;font-size:11.5px;color:var(--fy-rose);font-weight:600;">⚠️ ${escHtml(item.error_message)}</div>` : ''}

      <div style="margin-top:11px;display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted-foreground);">
        <span>📅 ${escHtml(item.tanggal_tayang)}</span>
        <span>• ${hasIg ? 'IG ✓' : 'IG –'} / ${hasTt ? 'TT ✓' : 'TT –'}</span>
        <span class="fy-avatar" style="margin-left:auto;width:28px;height:28px;background:${PASTEL_TINTS[idx % PASTEL_TINTS.length]};font-size:10px;">${escHtml(code)}</span>
      </div>

      <div style="margin-top:11px;padding-top:10px;border-top:1px solid var(--border);display:flex;gap:5px;">
        ${canCreateOrEditContent() ? `
          <button type="button" class="fy-btn-sm fy-primary" style="flex:1;height:32px;" ${isGen ? 'disabled' : ''} onclick="generateSingleRow(${id})">
            ${isGen ? '⏳...' : '⚡ AI'}
          </button>
          <button type="button" class="fy-btn-sm fy-ghost" style="height:32px;padding:0 10px;" title="Auto-Post this Brief" onclick="openAutopostModal(0, ${id})">🚀</button>
        ` : ''}
        <button type="button" class="fy-btn-sm fy-ghost" style="flex:1;height:32px;" onclick="openStudioModal(${id})">Studio</button>
      </div>
    </article>
  `;
}

function handleKanbanDragStart(e, id) {
  if (!canCreateOrEditContent()) return;
  state.draggedContentId = Number(id);
  e.dataTransfer.effectAllowed = 'move';
}
function handleKanbanDragOver(e) {
  if (!canCreateOrEditContent()) return;
  e.preventDefault();
  e.currentTarget.classList.add('drag-over');
}
function handleKanbanDragLeave(e) {
  e.currentTarget.classList.remove('drag-over');
}
async function handleKanbanDrop(e, targetStage) {
  e.preventDefault();
  e.currentTarget.classList.remove('drag-over');
  const id = state.draggedContentId;
  state.draggedContentId = null;
  if (!id) return;

  const item = state.contents.find((c) => Number(c.id) === Number(id));
  if (!item || item.status === targetStage) return;

  await quickChangeStatus(id, targetStage);
}

function renderBriefConnectionsHtml(briefId) {
  const ins = state.insights.filter((r) => Number(r.content_id) === Number(briefId));
  const posts = state.scheduledPosts.filter((p) => Number(p.content_id) === Number(briefId));
  if (ins.length === 0 && posts.length === 0) return '';

  const totalLeads = ins.reduce((acc, r) => acc + (Number(r.leads_count) || 0), 0);
  const totalSpk = ins.reduce((acc, r) => acc + (Number(r.spk_count) || 0), 0);

  return `
    <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:8px;">
      ${ins.length > 0 ? `<button type="button" class="fy-brief-link" onclick="jumpToBriefInsights(${briefId})" title="View linked published post analytics">📈 ${ins.length} Insight${ins.length === 1 ? '' : 's'} · ${totalLeads} Leads · ${totalSpk} SPK</button>` : ''}
      ${posts.length > 0 ? `<button type="button" class="fy-brief-link" onclick="switchView('autopost')" title="View Auto-Post queue">🚀 ${posts.length} Auto-Post</button>` : ''}
    </div>
  `;
}

function jumpToBriefInsights(briefId) {
  const ins = state.insights.find((r) => Number(r.content_id) === Number(briefId));
  if (ins && ins.post_date) {
    state.insightsMonth = String(ins.post_date).slice(0, 7);
    const mInp = document.getElementById('inpInsightsMonth');
    if (mInp) mInp.value = state.insightsMonth;
  }
  switchView('insights');
}

function renderContentTableMode(items) {
  const tbody = document.getElementById('tbodyContentRows');
  if (!tbody) return;

  if (items.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;padding:40px;color:var(--fy-faint);">No content briefs match your current filter.</td></tr>`;
    return;
  }

  const statuses = ['Pending', 'Generate', 'Draft', 'Approved', 'Published'];

  tbody.innerHTML = items.map((item, idx) => {
    const id = Number(item.id);
    const isGen = state.generatingIds.has(id);
    const checked = state.selectedIds.has(id);
    const hasIg = Boolean(item.output_ig_caption && item.output_ig_caption.trim());
    const hasTt = Boolean(item.output_tiktok_script && item.output_tiktok_script.trim());

    const opts = statuses.map((s) => `<option value="${s}" ${item.status === s ? 'selected' : ''}>${s}</option>`).join('');

    return `
      <tr class="${isGen ? 'is-generating' : ''}" style="--ri:${Math.min(idx, 12)};">
        <td><input type="checkbox" ${checked ? 'checked' : ''} onchange="toggleSelectOne(${id}, this.checked)" style="accent-color:var(--fy-700);"></td>
        <td style="min-width:165px;">
          <strong style="display:block;">${escHtml(item.tanggal_tayang)}</strong>
          <div style="margin-top:4px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <strong>${escHtml(item.branch_id)}</strong>
            ${brandTagHtml(item.branch_brand)}
          </div>
          <span style="font-size:12px;color:var(--fy-faint);">${escHtml(item.nama_cabang || '')}</span>
        </td>
        <td style="min-width:260px;max-width:350px;">
          <strong style="display:block;font-size:14px;margin-bottom:5px;">#${id} · ${highlightText(item.judul_konten || 'Campaign Post', state.query)}</strong>
          <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:6px;">
            ${pillarBadgeHtml(item.pillar_konten)}
            ${funnelBadgeHtml(item.funnel_stage)}
          </div>
          ${renderBriefConnectionsHtml(id)}
          <div style="font-size:13px;color:var(--muted-foreground);white-space:pre-line;">${highlightText(item.poin_utama_materi, state.query)}</div>
          ${item.custom_hashtags ? `<div style="margin-top:6px;font-size:11.5px;font-weight:600;color:var(--fy-text);">${highlightText(item.custom_hashtags, state.query)}</div>` : ''}
          ${item.error_message ? `<div style="margin-top:6px;font-size:12px;color:var(--fy-rose);">⚠️ ${escHtml(item.error_message)}</div>` : ''}
        </td>
        <td style="min-width:170px;">
          <div style="font-weight:600;font-size:13px;">🎯 ${escHtml(item.tujuan_cta)}</div>
          <button type="button" class="fy-chip" style="margin-top:6px;height:30px;font-size:11.5px;" onclick="copyRawContent(${id}, 'utm')">Copy UTM</button>
        </td>
        <td style="min-width:205px;max-width:260px;">
          ${hasIg
            ? `<div style="font-size:12.5px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:6px;">${escHtml(item.output_ig_caption)}</div>
               <button type="button" class="fy-chip" style="height:28px;font-size:11.5px;" onclick="copyRawContent(${id}, 'ig')">Copy IG</button>`
            : `<span style="font-size:12.5px;color:var(--fy-faint);font-style:italic;">Not generated yet</span>`}
        </td>
        <td style="min-width:205px;max-width:260px;">
          ${hasTt
            ? `<div style="font-size:12.5px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:6px;">${escHtml(item.output_tiktok_script)}</div>
               <button type="button" class="fy-chip" style="height:28px;font-size:11.5px;" onclick="copyRawContent(${id}, 'tiktok')">Copy Script</button>`
            : `<span style="font-size:12.5px;color:var(--fy-faint);font-style:italic;">Not generated yet</span>`}
        </td>
        <td>
          <select class="fy-input" ${!canCreateOrEditContent() ? 'disabled' : ''} style="height:34px;width:auto;padding:0 10px;font-size:12.5px;font-weight:600;" onchange="quickChangeStatus(${id}, this.value)">${opts}</select>
        </td>
        <td style="white-space:nowrap;">
          <div style="display:flex;gap:6px;">
            ${canCreateOrEditContent() ? `<button type="button" class="fy-btn-sm fy-primary" ${isGen ? 'disabled' : ''} onclick="generateSingleRow(${id})">⚡ AI</button>` : ''}
            <button type="button" class="fy-btn-sm fy-ghost" onclick="openStudioModal(${id})">Studio</button>
            ${canCreateOrEditContent() ? `
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openAutopostModal(0, ${id})" title="Auto-Post">🚀</button>
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openDistributeModal(${id})" title="Distribute">📡</button>
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openContentModal(${id})">✎</button>
              <button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteContentRow(${id})">✕</button>
            ` : ''}
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

function openContentModal(editId = 0) {
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" has read-only access`, true);
    return;
  }
  if (state.branches.length === 0) {
    sayToast('Please add at least one Branch before creating a content brief');
    openBranchModal();
    return;
  }

  document.getElementById('formContent')?.reset();
  const defaultCta = parseCsvList(state.workspace.cta_options)[0] || 'Learn More';
  const defaultPillar = parseCsvList(state.workspace.pillar_options)[0] || 'Product Showcase';
  const defaultFunnel = parseCsvList(state.workspace.funnel_options)[0] || 'TOFU (Awareness)';

  if (editId > 0) {
    const item = state.contents.find((c) => Number(c.id) === Number(editId));
    if (!item) return;
    document.getElementById('modalContentTitle').textContent = `Edit Brief #${item.id}`;
    document.getElementById('inpContentId').value = item.id;
    document.getElementById('inpJudulKonten').value = item.judul_konten || '';
    document.getElementById('inpTanggalTayang').value = item.tanggal_tayang;
    document.getElementById('inpBranchId').value = item.branch_id;
    document.getElementById('inpPillarKonten').value = item.pillar_konten || defaultPillar;
    document.getElementById('inpFunnelStage').value = item.funnel_stage || defaultFunnel;
    document.getElementById('inpSumberKonten').value = item.sumber_konten || '';
    document.getElementById('inpPoinMateri').value = item.poin_utama_materi || '';
    document.getElementById('inpCustomHashtags').value = item.custom_hashtags || '';
    document.getElementById('inpTujuanCta').value = item.tujuan_cta || defaultCta;
    document.getElementById('inpStatus').value = item.status || 'Generate';
  } else {
    document.getElementById('modalContentTitle').textContent = 'New Content Brief';
    document.getElementById('inpContentId').value = '0';
    document.getElementById('inpJudulKonten').value = '';
    document.getElementById('inpTanggalTayang').value = new Date().toISOString().slice(0, 10);
    document.getElementById('inpPillarKonten').value = defaultPillar;
    document.getElementById('inpFunnelStage').value = defaultFunnel;
    document.getElementById('inpTujuanCta').value = defaultCta;
    document.getElementById('inpStatus').value = 'Generate';
    document.getElementById('inpCustomHashtags').value = '';
    onContentBranchChange(true);
  }
  openModal('modalContent');
}

function onContentBranchChange(forceHashtagReset = false) {
  const bid = document.getElementById('inpBranchId')?.value || '';
  const b = state.branches.find((x) => x.branch_id === bid);

  const hashInp = document.getElementById('inpCustomHashtags');
  const isNew = Number(document.getElementById('inpContentId')?.value || 0) === 0;
  if (hashInp && b && (forceHashtagReset || isNew || !hashInp.value.trim())) {
    hashInp.value = b.hashtag_wajib || '';
  }
}

async function extractMaterialFromUrl() {
  const inp = document.getElementById('inpSumberKonten');
  const url = inp.value.trim();
  if (!url) {
    sayToast('Enter a campaign or article URL first', true);
    inp.focus();
    return;
  }
  const btn = document.getElementById('btnExtractUrl');
  btn.disabled = true;
  btn.textContent = '⏳ Extracting...';
  try {
    const res = await apiCall('extract_url', { url });
    const titleInp = document.getElementById('inpJudulKonten');
    if (titleInp && !titleInp.value.trim() && res.title) {
      titleInp.value = res.title;
    }
    const area = document.getElementById('inpPoinMateri');
    area.value = area.value.trim() ? `${area.value.trim()}\n\n${res.summary}` : res.summary;
    sayToast('Page highlights extracted into brief');
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    btn.disabled = false;
    btn.textContent = '✨ Extract URL';
  }
}

async function submitContentForm(event, generateNow = false) {
  if (event) event.preventDefault();
  const payload = {
    id: Number(document.getElementById('inpContentId').value || 0),
    judul_konten: document.getElementById('inpJudulKonten').value.trim(),
    tanggal_tayang: document.getElementById('inpTanggalTayang').value,
    branch_id: document.getElementById('inpBranchId').value,
    pillar_konten: document.getElementById('inpPillarKonten').value.trim() || 'Product Showcase',
    funnel_stage: document.getElementById('inpFunnelStage').value.trim() || 'TOFU (Awareness)',
    sumber_konten: document.getElementById('inpSumberKonten').value.trim(),
    poin_utama_materi: document.getElementById('inpPoinMateri').value.trim(),
    custom_hashtags: document.getElementById('inpCustomHashtags').value.trim(),
    tujuan_cta: document.getElementById('inpTujuanCta').value.trim() || 'Learn More',
    status: generateNow ? 'Generate' : document.getElementById('inpStatus').value,
    rebuild_utm: true
  };
  if (!payload.branch_id || !payload.judul_konten || !payload.poin_utama_materi) {
    sayToast('Content Title, Branch, and Brief Key Points are required', true);
    return;
  }
  try {
    const res = await apiCall('save_content', payload);
    upsertContent(res.item);
    closeModal('modalContent');
    populateDynamicControls();
    renderGlobalChrome();
    renderLicenseSettingsPane();
    renderDashboard();
    renderContentHub();
    sayToast(res.message);
    if (generateNow && res.item?.id) {
      await generateSingleRow(Number(res.item.id));
    }
  } catch (err) {
    sayToast(err.message, true);
  }
}

function upsertContent(item) {
  if (!item) return;
  const i = state.contents.findIndex((c) => Number(c.id) === Number(item.id));
  if (i >= 0) state.contents[i] = item;
  else state.contents.unshift(item);
}

async function quickChangeStatus(id, status) {
  try {
    await apiCall('update_status', { id, status });
    const item = state.contents.find((c) => Number(c.id) === Number(id));
    if (item) item.status = status;
    renderGlobalChrome();
    renderDashboard();
    renderContentHub();
    sayToast(`Stage updated to "${status}"`);
  } catch (err) {
    sayToast(err.message, true);
    renderContentHub();
  }
}

async function deleteContentRow(id) {
  const ok = await askConfirm('Delete Content Brief', `Permanently delete content brief #${id}?`, 'Delete');
  if (!ok) return;
  try {
    await apiCall('delete_content', { id });
    state.contents = state.contents.filter((c) => Number(c.id) !== Number(id));
    state.selectedIds.delete(Number(id));
    populateDynamicControls();
    renderGlobalChrome();
    renderLicenseSettingsPane();
    renderDashboard();
    renderContentHub();
    syncBulkBar();
    sayToast('Content brief deleted');
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function generateSingleRow(id) {
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" cannot run AI generation`, true);
    return false;
  }
  if (!state.settings.has_api_key) {
    sayToast('Please save your GEMINI_API_KEY in App Settings > Gemini API first', true);
    switchView('settings');
    switchSettingsTab('ai');
    return false;
  }

  state.generatingIds.add(Number(id));
  startEngineTimer();
  renderContentHub();

  try {
    const res = await apiCall('generate_single', { id });
    state.generatingIds.delete(Number(id));
    if (state.generatingIds.size === 0) stopEngineTimer();
    upsertContent(res.item);
    renderGlobalChrome();
    renderDashboard();
    renderContentHub();
    sayToast(`Brief #${id} generated by Gemini`);
    return true;
  } catch (err) {
    state.generatingIds.delete(Number(id));
    if (state.generatingIds.size === 0) stopEngineTimer();
    await loadBootstrapData();
    sayToast(err.message, true);
    return false;
  }
}

async function runGenerateQueue() {
  if (state.isGeneratingQueue) return;
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" has read-only access`, true);
    return;
  }

  if (!state.settings.has_api_key) {
    sayToast('Please configure GEMINI_API_KEY in App Settings > Gemini API first', true);
    switchView('settings');
    switchSettingsTab('ai');
    return;
  }

  const queue = state.contents.filter((c) => String(c.status).toLowerCase() === 'generate');
  if (queue.length === 0) {
    sayToast('No items currently marked as "Generate"');
    return;
  }

  state.isGeneratingQueue = true;
  startEngineTimer();

  const banner = document.getElementById('queueBanner');
  const lblTitle = document.getElementById('lblQueueTitle');
  const lblSub = document.getElementById('lblQueueSub');
  const bar = document.getElementById('barQueueFill');
  const dashDot = document.getElementById('dashQueueDot');
  const dashLbl = document.getElementById('lblDashRunQueue');

  if (banner) banner.style.display = 'flex';
  if (dashDot) dashDot.style.display = 'inline-block';

  let ok = 0;
  let fail = 0;

  for (let i = 0; i < queue.length; i++) {
    const item = queue[i];
    const id = Number(item.id);
    if (bar) bar.style.width = `${Math.max(10, Math.round((i / queue.length) * 100))}%`;
    if (lblTitle) lblTitle.textContent = `Processing AI Queue (${i + 1} of ${queue.length})...`;
    if (lblSub) lblSub.textContent = `${item.branch_id} · ${item.judul_konten || item.nama_cabang || ''}`;
    if (dashLbl) dashLbl.textContent = `Generating ${i + 1}/${queue.length}...`;

    state.generatingIds.add(id);
    renderContentHub();

    try {
      const res = await apiCall('generate_single', { id });
      upsertContent(res.item);
      ok++;
    } catch (err) {
      fail++;
      const t = state.contents.find((c) => Number(c.id) === id);
      if (t) t.error_message = err.message;
    } finally {
      state.generatingIds.delete(id);
    }

    renderGlobalChrome();
    renderDashboard();
    renderContentHub();
  }

  if (bar) bar.style.width = '100%';
  if (dashDot) dashDot.style.display = 'none';
  if (dashLbl) dashLbl.textContent = '⚡ Run AI Queue Now';
  stopEngineTimer();
  state.isGeneratingQueue = false;

  sayToast(`Queue complete: ${ok} succeeded, ${fail} failed`, fail > 0);
  setTimeout(() => {
    if (banner) banner.style.display = 'none';
  }, 3200);
}

// Bulk & Multi-Branch Distribution
function toggleSelectOne(id, checked) {
  if (checked) state.selectedIds.add(Number(id));
  else state.selectedIds.delete(Number(id));
  syncBulkBar();
}
function toggleSelectAll(checked) {
  getFilteredContentItems().forEach((c) => {
    if (checked) state.selectedIds.add(Number(c.id));
    else state.selectedIds.delete(Number(c.id));
  });
  renderContentHub();
  syncBulkBar();
}
function clearBulkSelection() {
  state.selectedIds.clear();
  renderContentHub();
  syncBulkBar();
}
function syncBulkBar() {
  const n = state.selectedIds.size;
  document.getElementById('lblBulkCount').textContent = n;
  document.getElementById('bulkBar')?.classList.toggle('visible', n > 0 && canCreateOrEditContent());
}
async function bulkSetStatus(status) {
  const ids = Array.from(state.selectedIds);
  if (!ids.length) return;
  try {
    const res = await apiCall('bulk_update_status', { ids, status });
    state.selectedIds.clear();
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}
async function bulkDeleteSelected() {
  const ids = Array.from(state.selectedIds);
  if (!ids.length) return;
  const ok = await askConfirm('Delete Selected Briefs', `Permanently delete ${ids.length} selected items?`, 'Delete');
  if (!ok) return;
  try {
    const res = await apiCall('bulk_delete', { ids });
    state.selectedIds.clear();
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

function openDistributeModal(sourceId) {
  const src = state.contents.find((c) => Number(c.id) === Number(sourceId));
  if (!src) return;
  const others = state.branches.filter((b) => b.branch_id !== src.branch_id);
  if (others.length === 0) {
    sayToast('Add more branches first to distribute briefs across branches', true);
    return;
  }

  document.getElementById('inpDistributeSourceId').value = src.id;
  document.getElementById('distributeChecklist').innerHTML = others
    .map((b) => `
      <label style="display:flex;align-items:center;gap:10px;padding:11px 13px;border-radius:14px;background:var(--muted);cursor:pointer;">
        <input type="checkbox" class="chk-dist" value="${escHtml(b.branch_id)}" style="accent-color:var(--fy-700);width:16px;height:16px;">
        <span>
          <strong style="display:block;font-size:13px;">${escHtml(b.branch_id)} · ${escHtml(b.brand)}</strong>
          <span style="font-size:11.5px;color:var(--fy-faint);">${escHtml(b.nama_cabang)}</span>
        </span>
      </label>
    `).join('');
  openModal('modalDistribute');
}

async function submitDistributeForm(e) {
  e.preventDefault();
  const id = Number(document.getElementById('inpDistributeSourceId').value || 0);
  const branchIds = Array.from(document.querySelectorAll('.chk-dist:checked')).map((c) => c.value);
  if (!branchIds.length) {
    sayToast('Select at least 1 target branch', true);
    return;
  }
  try {
    const res = await apiCall('duplicate_multi_branch', { id, branch_ids: branchIds });
    closeModal('modalDistribute');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

// ============================================================================
// 8. INSIGHTS MODULE: 1-MONTH ANALYTICS, INTERACTIVE CHARTS, MANUAL & AI
// ============================================================================

function getActiveInsightsMonth() {
  const inp = document.getElementById('inpInsightsMonth');
  if (inp && inp.value) {
    state.insightsMonth = inp.value;
  }
  return state.insightsMonth || new Date().toISOString().slice(0, 7);
}

function stepInsightsMonth(delta) {
  const cur = getActiveInsightsMonth();
  const [yStr, mStr] = cur.split('-');
  const d = new Date(Number(yStr), Number(mStr) - 1 + Number(delta), 1);
  const nextMonth = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  state.insightsMonth = nextMonth;
  const inp = document.getElementById('inpInsightsMonth');
  if (inp) inp.value = nextMonth;
  document.getElementById('insightsAiSummaryCard').style.display = 'none';
  renderInsightsView();
}

function setInsightsPlatformFilter(plat) {
  state.insightsPlatform = plat || 'all';
  document.querySelectorAll('#view-insights .fy-seg-btn[data-pfilter]').forEach((btn) => {
    btn.classList.toggle('active', btn.getAttribute('data-pfilter') === state.insightsPlatform);
  });
  renderInsightsView();
}

function getFilteredMonthlyInsights() {
  const month = getActiveInsightsMonth();
  const branchF = document.getElementById('selInsightsBranch')?.value || '';
  const platF = state.insightsPlatform;
  const q = state.query;

  return state.insights
    .filter((r) => {
      if (String(r.post_date || '').slice(0, 7) !== month) return false;
      if (platF !== 'all' && r.platform !== platF) return false;
      if (branchF && r.branch_id !== branchF) return false;
      if (q) {
        const hay = `${r.post_title} ${r.branch_id} ${r.brand} ${r.platform} ${r.pillar_konten} ${r.funnel_stage} ${r.notes}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    })
    .sort((a, b) => String(a.post_date).localeCompare(String(b.post_date)) || Number(a.id) - Number(b.id));
}

function renderInsightsView() {
  const rows = getFilteredMonthlyInsights();

  let totalViews = 0, igViews = 0, ttViews = 0;
  let igPosts = 0, ttPosts = 0;
  let totalEng = 0, igEng = 0, ttEng = 0;
  let igSaves = 0, ttSaves = 0;
  let totalClicks = 0, igClicks = 0, ttClicks = 0;
  let totalLeads = 0, igLeads = 0, ttLeads = 0;
  let totalSpk = 0, igSpk = 0, ttSpk = 0;
  let erSum = 0, igErSum = 0, ttErSum = 0;

  rows.forEach((r) => {
    const v = Number(r.views) || 0;
    const lk = Number(r.likes) || 0;
    const cm = Number(r.comments) || 0;
    const sh = Number(r.shares) || 0;
    const sv = Number(r.saves) || 0;
    const cl = Number(r.link_clicks) || 0;
    const ld = Number(r.leads_count) || 0;
    const spk = Number(r.spk_count) || 0;
    const er = Number(r.engagement_rate) || 0;
    const eng = lk + cm + sh + sv;
    const isTt = r.platform === 'TikTok';

    totalViews += v;
    totalEng += eng;
    totalClicks += cl;
    totalLeads += ld;
    totalSpk += spk;
    erSum += er;

    if (isTt) {
      ttPosts++; ttViews += v; ttEng += eng; ttSaves += sv; ttClicks += cl; ttLeads += ld; ttSpk += spk; ttErSum += er;
    } else {
      igPosts++; igViews += v; igEng += eng; igSaves += sv; igClicks += cl; igLeads += ld; igSpk += spk; igErSum += er;
    }
  });

  const avgEr = rows.length ? (erSum / rows.length).toFixed(2) : '0.00';
  const igAvgEr = igPosts ? (igErSum / igPosts).toFixed(2) : '0.00';
  const ttAvgEr = ttPosts ? (ttErSum / ttPosts).toFixed(2) : '0.00';
  const overallCvr = totalLeads > 0 ? ((totalSpk / totalLeads) * 100).toFixed(2) : (totalSpk > 0 ? '100.00' : '0.00');
  const clickToLeadRate = totalClicks > 0 ? ((totalLeads / totalClicks) * 100).toFixed(1) : '0.0';

  // 1. Update KPI Cards
  animateNumber('insKpiViews', totalViews);
  document.getElementById('insKpiViewsSub').textContent = `IG: ${formatCompact(igViews)} (${igPosts}) · TikTok: ${formatCompact(ttViews)} (${ttPosts})`;

  animateNumber('insKpiEngagements', totalEng);
  document.getElementById('insKpiEngagementsSub').textContent = `IG ${formatCompact(igEng)} / TT ${formatCompact(ttEng)}`;
  document.getElementById('insKpiEr').textContent = `${avgEr}% ER`;
  document.getElementById('insKpiErSub').textContent = `IG ${igAvgEr}% · TT ${ttAvgEr}%`;

  animateNumber('insKpiLeads', totalLeads);
  document.getElementById('insKpiClicks').textContent = formatNum(totalClicks);
  document.getElementById('insKpiClicksSub').textContent = `${clickToLeadRate}% Click→Lead`;

  animateNumber('insKpiSpk', totalSpk);
  document.getElementById('insKpiCvr').textContent = `${overallCvr}% CVR`;
  document.getElementById('insKpiSpkSub').textContent = `IG: ${igSpk} SPK (${igLeads} Leads) · TT: ${ttSpk} SPK (${ttLeads} Leads)`;

  // 1B. Render Full-Funnel Conversion Pipeline
  renderInsightsConversionPipeline(totalViews, totalClicks, totalLeads, totalSpk);

  // 2. Render Chart A: 1-Month Post Timeline Bar Chart
  renderInsightsTimelineChart(rows);

  // 3. Render Chart B: Platform Share Donut + Metric Comparison Bars
  renderInsightsPlatformComparison({
    totalPosts: rows.length,
    igPosts, ttPosts,
    totalViews, igViews, ttViews,
    igEng, ttEng,
    igSaves, ttSaves,
    igClicks, ttClicks,
    igLeads, ttLeads,
    igSpk, ttSpk,
    igAvgEr, ttAvgEr
  });

  // 4. Render Chart C & D: Content Pillar & Funnel Stage Breakdowns
  renderInsightsTaxonomyChart('insightsPillarChart', rows, 'pillar_konten', 'var(--fy-700)');
  renderInsightsTaxonomyChart('insightsFunnelChart', rows, 'funnel_stage', '#3b5bdb');

  // 5. Render Leaderboard Table
  renderInsightsTable(rows);
}

function renderInsightsConversionPipeline(views, clicks, leads, spk) {
  const el = document.getElementById('insightsConversionFunnelChart');
  if (!el) return;

  const ctr = views > 0 ? ((clicks / views) * 100).toFixed(2) : '0.00';
  const c2l = clicks > 0 ? ((leads / clicks) * 100).toFixed(1) : '0.0';
  const l2s = leads > 0 ? ((spk / leads) * 100).toFixed(2) : '0.00';

  const stages = [
    { step: '1. Total Views', val: formatNum(views), rate: '100% Top-of-Funnel', color: 'var(--fy-700)', pct: 100 },
    { step: '2. UTM Link Clicks', val: formatNum(clicks), rate: `${ctr}% View → Click`, color: '#3b5bdb', pct: views > 0 ? Math.max(14, Math.min(100, (clicks / views) * 900)) : 0 },
    { step: '3. Incoming Leads', val: formatNum(leads), rate: `${c2l}% Click → Lead`, color: '#d97706', pct: clicks > 0 ? Math.max(18, Math.min(100, (leads / clicks) * 280)) : 0 },
    { step: '4. Closed SPK / Deals', val: formatNum(spk), rate: `${l2s}% Lead → SPK CVR`, color: '#059669', pct: leads > 0 ? Math.max(22, Math.min(100, (spk / leads) * 180)) : 0 }
  ];

  el.innerHTML = stages.map((s) => `
    <div class="fy-conv-step">
      <span style="font-size:11.5px;font-weight:700;color:var(--muted-foreground);text-transform:uppercase;">${s.step}</span>
      <strong style="font-size:26px;letter-spacing:-0.03em;line-height:1.15;">${s.val}</strong>
      <div class="fy-hbar-track" style="height:6px;margin:4px 0;">
        <div class="fy-hbar-fill" style="width:${Math.round(s.pct)}%;background:${s.color};"></div>
      </div>
      <span style="font-size:11.5px;font-weight:700;color:${s.color};">${s.rate}</span>
    </div>
  `).join('');
}

function renderInsightsTimelineChart(rows) {
  const wrap = document.getElementById('insightsTimelineChart');
  const info = document.getElementById('insightsChartHoverInfo');
  if (!wrap) return;

  if (rows.length === 0) {
    wrap.innerHTML = `
      <div style="width:100%;height:200px;display:grid;place-items:center;text-align:center;color:var(--fy-faint);border-radius:16px;border:1.5px dashed var(--border);padding:20px;">
        <div>
          <strong style="display:block;color:var(--foreground);margin-bottom:4px;">No published post analytics logged for ${escHtml(getActiveInsightsMonth())}</strong>
          <span style="font-size:13px;">Click <strong>+ Log Post Metrics</strong> for manual entry or <strong>✨ AI Auto-Fill / Import</strong> to populate automatically.</span>
        </div>
      </div>
    `;
    if (info) info.textContent = '';
    return;
  }

  const maxViews = Math.max(...rows.map((r) => Number(r.views) || 0), 100);

  wrap.innerHTML = `
    <div style="width:100%;display:grid;grid-template-columns:repeat(${rows.length}, minmax(26px, 1fr));gap:10px;align-items:end;height:210px;padding-top:16px;">
      ${rows.map((r, i) => {
        const v = Number(r.views) || 0;
        const pct = Math.max(12, Math.round((v / maxViews) * 100));
        const isTt = r.platform === 'TikTok';
        const colorCss = isTt
          ? 'background:linear-gradient(180deg, var(--fy-600), var(--fy-800));'
          : 'background:linear-gradient(180deg, #f56040, #e1306c);';
        const day = String(r.post_date || '').slice(8, 10) || '--';
        return `
          <div style="height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:6px;min-width:0;">
            <span style="font-size:10.5px;font-weight:700;color:var(--muted-foreground);">${formatCompact(v)}</span>
            <button
              type="button"
              class="fy-focus"
              onmouseenter="inspectInsightBar(${r.id})"
              onfocus="inspectInsightBar(${r.id})"
              onclick="openInsightModal(${r.id})"
              title="${escHtml(r.post_date)} • ${escHtml(r.platform)} • ${escHtml(r.post_title)}"
              style="width:100%;max-width:44px;height:${pct}%;border:none;border-radius:12px 12px 6px 6px;cursor:pointer;${colorCss}animation:fyBarRise 0.75s var(--e-p4) backwards;animation-delay:${i * 45}ms;box-shadow:0 4px 12px rgb(0 0 0 / 0.08);"
            ></button>
            <span style="font-size:11px;font-weight:600;color:var(--fy-faint);white-space:nowrap;display:inline-flex;align-items:center;gap:4px;">${escHtml(day)} ${isTt ? ttIconHtml(11) : igIconHtml(11)}</span>
          </div>
        `;
      }).join('')}
    </div>
  `;

  inspectInsightBar(rows[rows.length - 1].id);
}

function inspectInsightBar(id) {
  const info = document.getElementById('insightsChartHoverInfo');
  if (!info) return;
  const r = state.insights.find((x) => Number(x.id) === Number(id));
  if (!r) return;
  info.innerHTML = `
    <span style="color:var(--foreground);">${escHtml(r.post_date)}</span> ·
    ${platformBadgeHtml(r.platform)}
    <strong>${escHtml(r.branch_id)}</strong> — "${escHtml(r.post_title)}" ·
    <span style="color:var(--fy-text);">${formatNum(r.views)} views · ${escHtml(r.engagement_rate)}% ER · ${formatNum(r.leads_count || 0)} Leads · ${formatNum(r.spk_count || 0)} SPK (${escHtml(r.conversion_rate || '0.00')}% CVR)</span>
  `;
}

function renderInsightsPlatformComparison(stats) {
  const donut = document.getElementById('insightsDonutRing');
  const totalEl = document.getElementById('donutTotalPosts');
  const legend = document.getElementById('insightsPlatformLegend');
  const bars = document.getElementById('insightsPlatformMetricBars');

  if (totalEl) totalEl.textContent = stats.totalPosts;

  const basisTotal = stats.totalViews > 0 ? stats.totalViews : stats.totalPosts;
  const igShare = basisTotal > 0
    ? Math.round(((stats.totalViews > 0 ? stats.igViews : stats.igPosts) / basisTotal) * 100)
    : 0;
  const ttShare = stats.totalPosts > 0 ? (100 - igShare) : 0;

  if (donut) {
    donut.style.background = stats.totalPosts > 0
      ? `conic-gradient(#e1306c 0% ${igShare}%, var(--fy-700) ${igShare}% 100%)`
      : 'var(--muted)';
  }

  if (legend) {
    legend.innerHTML = `
      <div style="padding:10px 12px;border-radius:14px;background:var(--muted);display:flex;align-items:center;justify-content:space-between;gap:8px;">
        <div>
          <strong style="font-size:13.5px;display:flex;align-items:center;gap:6px;"><span style="width:9px;height:9px;border-radius:50%;background:#e1306c;"></span>Instagram</strong>
          <span style="font-size:12px;color:var(--muted-foreground);">${stats.igPosts} posts · ${stats.igLeads} Leads · ${stats.igSpk} SPK</span>
        </div>
        <strong style="font-size:15px;">${igShare}%</strong>
      </div>
      <div style="padding:10px 12px;border-radius:14px;background:var(--muted);display:flex;align-items:center;justify-content:space-between;gap:8px;">
        <div>
          <strong style="font-size:13.5px;display:flex;align-items:center;gap:6px;"><span style="width:9px;height:9px;border-radius:50%;background:var(--fy-700);"></span>TikTok</strong>
          <span style="font-size:12px;color:var(--muted-foreground);">${stats.ttPosts} posts · ${stats.ttLeads} Leads · ${stats.ttSpk} SPK</span>
        </div>
        <strong style="font-size:15px;">${ttShare}%</strong>
      </div>
    `;
  }

  if (bars) {
    const metrics = [
      { label: 'Views', ig: stats.igViews, tt: stats.ttViews },
      { label: 'Engagements', ig: stats.igEng, tt: stats.ttEng },
      { label: 'UTM Clicks', ig: stats.igClicks, tt: stats.ttClicks },
      { label: 'Leads', ig: stats.igLeads, tt: stats.ttLeads },
      { label: 'Closed SPK', ig: stats.igSpk, tt: stats.ttSpk }
    ];

    bars.innerHTML = metrics.map((m) => {
      const sum = m.ig + m.tt;
      const igW = sum > 0 ? Math.round((m.ig / sum) * 100) : 50;
      const ttW = sum > 0 ? (100 - igW) : 50;
      return `
        <div style="display:grid;gap:4px;">
          <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:600;">
            <span style="color:#c13584;">IG ${formatCompact(m.ig)}</span>
            <span style="color:var(--muted-foreground);">${m.label}</span>
            <span style="color:var(--fy-text);">TT ${formatCompact(m.tt)}</span>
          </div>
          <div style="height:8px;border-radius:999px;overflow:hidden;display:flex;background:var(--muted);">
            <span style="width:${sum > 0 ? igW : 0}%;background:#e1306c;transition:width 0.5s var(--e-out);"></span>
            <span style="width:${sum > 0 ? ttW : 0}%;background:var(--fy-700);transition:width 0.5s var(--e-out);"></span>
          </div>
        </div>
      `;
    }).join('');
  }
}

function renderInsightsTaxonomyChart(containerId, rows, field, barColor) {
  const el = document.getElementById(containerId);
  if (!el) return;

  if (rows.length === 0) {
    el.innerHTML = `<div style="font-size:13px;color:var(--fy-faint);padding:16px 0;">No data for selected month/filter.</div>`;
    return;
  }

  const map = new Map();
  rows.forEach((r) => {
    const key = String(r[field] || 'Uncategorized').trim() || 'Uncategorized';
    const cur = map.get(key) || { key, views: 0, erSum: 0, count: 0, leads: 0, spk: 0 };
    cur.views += Number(r.views) || 0;
    cur.erSum += Number(r.engagement_rate) || 0;
    cur.leads += Number(r.leads_count) || 0;
    cur.spk += Number(r.spk_count) || 0;
    cur.count += 1;
    map.set(key, cur);
  });

  const sorted = Array.from(map.values()).sort((a, b) => b.views - a.views);
  const maxViews = Math.max(...sorted.map((s) => s.views), 1);

  el.innerHTML = sorted.map((s) => {
    const widthPct = Math.max(8, Math.round((s.views / maxViews) * 100));
    const avgEr = (s.erSum / s.count).toFixed(2);
    return `
      <div style="display:grid;gap:5px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:13px;">
          <strong style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${escHtml(s.key)}</strong>
          <span style="font-size:11.5px;color:var(--muted-foreground);white-space:nowrap;">
            <strong>${formatCompact(s.views)}</strong> views · <span style="color:var(--fy-text);font-weight:700;">${avgEr}% ER</span> · ${s.leads} Leads · <strong>${s.spk} SPK</strong>
          </span>
        </div>
        <div class="fy-hbar-track">
          <div class="fy-hbar-fill" style="width:${widthPct}%;background:${barColor};"></div>
        </div>
      </div>
    `;
  }).join('');
}

function renderInsightsTable(rows) {
  const tbody = document.getElementById('tbodyInsights');
  const countLbl = document.getElementById('lblInsightsRowCount');
  if (countLbl) countLbl.textContent = `${rows.length} published post${rows.length === 1 ? '' : 's'}`;
  if (!tbody) return;

  if (rows.length === 0) {
    tbody.innerHTML = `<tr><td colspan="10" style="text-align:center;padding:38px;color:var(--fy-faint);">No post analytics logged for this month yet. Use <strong>+ Log Post Metrics</strong> or <strong>✨ AI Auto-Fill / Import</strong>.</td></tr>`;
    return;
  }

  const descRows = [...rows].sort((a, b) => (Number(b.views) || 0) - (Number(a.views) || 0));

  tbody.innerHTML = descRows.map((r, i) => {
    const cid = Number(r.content_id || 0);
    const briefExists = cid > 0 && state.contents.some((c) => Number(c.id) === cid);
    const leads = Number(r.leads_count) || 0;
    const spk = Number(r.spk_count) || 0;
    const cvr = r.conversion_rate ?? (leads > 0 ? ((spk / leads) * 100).toFixed(2) : '0.00');

    return `
      <tr style="--ri:${Math.min(i, 12)};">
        <td style="white-space:nowrap;">
          <strong style="display:block;margin-bottom:4px;">${escHtml(r.post_date)}</strong>
          ${platformBadgeHtml(r.platform)}
        </td>
        <td style="min-width:130px;">
          <strong style="display:block;">${escHtml(r.branch_id)}</strong>
          <div style="margin-top:4px;">${brandTagHtml(r.brand)}</div>
        </td>
        <td style="min-width:250px;max-width:340px;">
          <strong style="display:block;font-size:14px;margin-bottom:5px;">${highlightText(r.post_title, state.query)}</strong>
          <div style="display:flex;flex-wrap:wrap;gap:5px;">
            ${briefExists
              ? `<button type="button" class="fy-brief-link" onclick="openStudioModal(${cid})" title="Open Connected Campaign Brief #${cid} in Content Studio">📝 Brief #${cid} ↗</button>`
              : `<span class="fy-meta-chip">Brief #${cid || '-'}</span>`}
            ${pillarBadgeHtml(r.pillar_konten)}
            ${funnelBadgeHtml(r.funnel_stage)}
          </div>
          ${r.notes ? `<div style="margin-top:5px;font-size:12px;color:var(--muted-foreground);">💡 ${escHtml(r.notes)}</div>` : ''}
        </td>
        <td style="white-space:nowrap;">
          <strong style="font-size:14px;">${formatNum(r.views)}</strong>
          <span style="display:block;font-size:12px;color:var(--fy-faint);">Reach: ${formatNum(r.reach)}</span>
        </td>
        <td style="white-space:nowrap;font-size:12px;">
          ❤️ ${formatNum(r.likes)} · 💬 ${formatNum(r.comments)}<br>
          🔁 ${formatNum(r.shares)} · 🔖 ${formatNum(r.saves)}
          <div style="margin-top:3px;"><span class="fy-tag fy-tag-accent" style="font-size:11px;padding:1px 7px;">${escHtml(r.engagement_rate)}% ER</span></div>
        </td>
        <td style="white-space:nowrap;font-weight:700;">🔗 ${formatNum(r.link_clicks)}</td>
        <td style="white-space:nowrap;"><strong style="font-size:14.5px;color:#b45309;">📥 ${formatNum(leads)}</strong></td>
        <td style="white-space:nowrap;"><strong style="font-size:14.5px;color:var(--fy-text);">📝 ${formatNum(spk)}</strong></td>
        <td style="white-space:nowrap;">
          <span class="fy-tag fy-tag-accent" style="font-size:12.5px;">${escHtml(cvr)}%</span>
        </td>
        <td style="white-space:nowrap;">
          ${canCreateOrEditContent() ? `
            <div style="display:flex;gap:6px;">
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openInsightModal(${r.id})">Edit</button>
              <button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteInsightRow(${r.id})">✕</button>
            </div>
          ` : '<span style="font-size:12px;color:var(--fy-faint);">View only</span>'}
        </td>
      </tr>
    `;
  }).join('');
}

function openInsightModal(editId = 0, prefillBriefId = 0) {
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" has read-only access`, true);
    return;
  }
  if (state.branches.length === 0) {
    sayToast('Please add at least one Branch first');
    openBranchModal();
    return;
  }

  const defaultPillar = parseCsvList(state.workspace.pillar_options)[0] || 'Product Showcase';
  const defaultFunnel = parseCsvList(state.workspace.funnel_options)[0] || 'TOFU (Awareness)';
  const activeMonth = getActiveInsightsMonth();

  if (editId > 0) {
    const r = state.insights.find((x) => Number(x.id) === Number(editId));
    if (!r) return;
    document.getElementById('modalInsightTitle').textContent = `Edit Post Metrics #${r.id}`;
    document.getElementById('inpInsightId').value = r.id;
    document.getElementById('selInsightFromContent').value = String(r.content_id || 0);
    document.getElementById('inpInsightDate').value = r.post_date;
    document.getElementById('inpInsightPlatform').value = r.platform || 'Instagram';
    document.getElementById('inpInsightBranch').value = r.branch_id;
    document.getElementById('inpInsightPostTitle').value = r.post_title || '';
    document.getElementById('inpInsightPillar').value = r.pillar_konten || defaultPillar;
    document.getElementById('inpInsightFunnel').value = r.funnel_stage || defaultFunnel;
    document.getElementById('inpInsViews').value = r.views || 0;
    document.getElementById('inpInsReach').value = r.reach || 0;
    document.getElementById('inpInsLikes').value = r.likes || 0;
    document.getElementById('inpInsComments').value = r.comments || 0;
    document.getElementById('inpInsShares').value = r.shares || 0;
    document.getElementById('inpInsSaves').value = r.saves || 0;
    document.getElementById('inpInsClicks').value = r.link_clicks || 0;
    document.getElementById('inpInsLeads').value = r.leads_count || 0;
    document.getElementById('inpInsSpk').value = r.spk_count || 0;
    document.getElementById('inpInsNotes').value = r.notes || '';
  } else {
    const todayIso = new Date().toISOString().slice(0, 10);
    const defaultDate = todayIso.startsWith(activeMonth) ? todayIso : `${activeMonth}-15`;
    document.getElementById('modalInsightTitle').textContent = 'Log Published Post Metrics';
    document.getElementById('inpInsightId').value = '0';
    document.getElementById('selInsightFromContent').value = prefillBriefId > 0 ? String(prefillBriefId) : '0';
    document.getElementById('inpInsightDate').value = defaultDate;
    document.getElementById('inpInsightPlatform').value = state.insightsPlatform === 'TikTok' ? 'TikTok' : 'Instagram';
    document.getElementById('inpInsightBranch').value = state.branches[0]?.branch_id || '';
    document.getElementById('inpInsightPostTitle').value = '';
    document.getElementById('inpInsightPillar').value = defaultPillar;
    document.getElementById('inpInsightFunnel').value = defaultFunnel;
    document.getElementById('inpInsViews').value = 0;
    document.getElementById('inpInsReach').value = 0;
    document.getElementById('inpInsLikes').value = 0;
    document.getElementById('inpInsComments').value = 0;
    document.getElementById('inpInsShares').value = 0;
    document.getElementById('inpInsSaves').value = 0;
    document.getElementById('inpInsClicks').value = 0;
    document.getElementById('inpInsLeads').value = 0;
    document.getElementById('inpInsSpk').value = 0;
    document.getElementById('inpInsNotes').value = '';
    if (prefillBriefId > 0) {
      prefillInsightFromContent(prefillBriefId);
    }
  }

  syncInsightBriefLockState();
  previewCalcEr();
  openModal('modalInsightManual');
}

function prefillInsightFromContent(contentId) {
  const cid = Number(contentId || 0);
  syncInsightBriefLockState();
  if (!cid) return;
  const item = state.contents.find((c) => Number(c.id) === cid);
  if (!item) return;

  document.getElementById('inpInsightDate').value = item.tanggal_tayang || document.getElementById('inpInsightDate').value;
  document.getElementById('inpInsightBranch').value = item.branch_id;
  document.getElementById('inpInsightPostTitle').value = item.judul_konten || String(item.poin_utama_materi || '').slice(0, 60);
  document.getElementById('inpInsightPillar').value = item.pillar_konten || 'Product Showcase';
  document.getElementById('inpInsightFunnel').value = item.funnel_stage || 'TOFU (Awareness)';
}

function syncInsightBriefLockState() {
  const cid = Number(document.getElementById('selInsightFromContent')?.value || 0);
  const locked = cid > 0;
  ['inpInsightPostTitle', 'inpInsightPillar', 'inpInsightFunnel'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.readOnly = locked;
  });
}

function previewCalcEr() {
  const views = Math.max(0, Number(document.getElementById('inpInsViews')?.value || 0));
  const reach = Math.max(0, Number(document.getElementById('inpInsReach')?.value || 0));
  const likes = Math.max(0, Number(document.getElementById('inpInsLikes')?.value || 0));
  const comments = Math.max(0, Number(document.getElementById('inpInsComments')?.value || 0));
  const shares = Math.max(0, Number(document.getElementById('inpInsShares')?.value || 0));
  const saves = Math.max(0, Number(document.getElementById('inpInsSaves')?.value || 0));
  const leads = Math.max(0, Number(document.getElementById('inpInsLeads')?.value || 0));
  const spk = Math.max(0, Number(document.getElementById('inpInsSpk')?.value || 0));

  const base = views > 0 ? views : reach;
  const er = base > 0 ? (((likes + comments + shares + saves) / base) * 100).toFixed(2) : '0.00';
  const cvr = leads > 0 ? ((spk / leads) * 100).toFixed(2) : (spk > 0 ? '100.00' : '0.00');

  const lblEr = document.getElementById('lblInsLiveEr');
  if (lblEr) lblEr.textContent = `${er}%`;
  const lblCvr = document.getElementById('lblInsLiveCvr');
  if (lblCvr) lblCvr.textContent = `${cvr}%`;
}

async function submitInsightForm(e) {
  e.preventDefault();
  const postDate = document.getElementById('inpInsightDate').value;
  try {
    const res = await apiCall('save_insight', {
      id: Number(document.getElementById('inpInsightId').value || 0),
      content_id: Number(document.getElementById('selInsightFromContent').value || 0),
      post_date: postDate,
      platform: document.getElementById('inpInsightPlatform').value,
      branch_id: document.getElementById('inpInsightBranch').value,
      post_title: document.getElementById('inpInsightPostTitle').value.trim(),
      pillar_konten: document.getElementById('inpInsightPillar').value.trim(),
      funnel_stage: document.getElementById('inpInsightFunnel').value.trim(),
      views: Number(document.getElementById('inpInsViews').value || 0),
      reach: Number(document.getElementById('inpInsReach').value || 0),
      likes: Number(document.getElementById('inpInsLikes').value || 0),
      comments: Number(document.getElementById('inpInsComments').value || 0),
      shares: Number(document.getElementById('inpInsShares').value || 0),
      saves: Number(document.getElementById('inpInsSaves').value || 0),
      link_clicks: Number(document.getElementById('inpInsClicks').value || 0),
      leads_count: Number(document.getElementById('inpInsLeads').value || 0),
      spk_count: Number(document.getElementById('inpInsSpk').value || 0),
      notes: document.getElementById('inpInsNotes').value.trim()
    });

    if (postDate && postDate.length >= 7) {
      state.insightsMonth = postDate.slice(0, 7);
      const mInp = document.getElementById('inpInsightsMonth');
      if (mInp) mInp.value = state.insightsMonth;
    }

    closeModal('modalInsightManual');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function deleteInsightRow(id) {
  const ok = await askConfirm('Delete Post Insight', 'Remove this post analytics record?', 'Delete');
  if (!ok) return;
  try {
    const res = await apiCall('delete_insight', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

function openAiInsightsModal() {
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" has read-only access`, true);
    return;
  }
  openModal('modalInsightAi');
}

async function runAiParseRawInsights() {
  if (!state.settings.has_api_key) {
    closeModal('modalInsightAi');
    sayToast('Please save your GEMINI_API_KEY in App Settings > Gemini API first', true);
    switchView('settings');
    switchSettingsTab('ai');
    return;
  }

  const rawText = document.getElementById('inpRawInsightsText').value.trim();
  if (!rawText) {
    sayToast('Paste raw analytics text or notes first', true);
    return;
  }

  const btn = document.getElementById('btnAiParseRaw');
  btn.disabled = true;
  btn.textContent = '⏳ Extracting with Gemini...';
  startEngineTimer();

  try {
    const res = await apiCall('ai_parse_insights', {
      raw_text: rawText,
      month: getActiveInsightsMonth()
    });
    document.getElementById('inpRawInsightsText').value = '';
    closeModal('modalInsightAi');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    stopEngineTimer();
    btn.disabled = false;
    btn.textContent = '✨ Extract & Save with AI';
  }
}

async function runAiProjectFromContent() {
  if (!state.settings.has_api_key) {
    closeModal('modalInsightAi');
    sayToast('Please save your GEMINI_API_KEY in App Settings > Gemini API first', true);
    switchView('settings');
    switchSettingsTab('ai');
    return;
  }

  const btn = document.getElementById('btnAiProjectContent');
  btn.disabled = true;
  btn.textContent = '⏳ Projecting Month...';
  startEngineTimer();

  try {
    const res = await apiCall('ai_project_insights', {
      month: getActiveInsightsMonth()
    });
    closeModal('modalInsightAi');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    stopEngineTimer();
    btn.disabled = false;
    btn.textContent = '⚡ Auto-Populate Month';
  }
}

async function runAiMonthlySummary() {
  if (!state.settings.has_api_key) {
    sayToast('Please save your GEMINI_API_KEY in App Settings > Gemini API first', true);
    switchView('settings');
    switchSettingsTab('ai');
    return;
  }

  const month = getActiveInsightsMonth();
  const monthRows = state.insights.filter((r) => String(r.post_date || '').slice(0, 7) === month);
  if (monthRows.length === 0) {
    sayToast(`No insights logged for ${month} to analyze yet`, true);
    return;
  }

  const btn = document.getElementById('btnAiMonthlySummary');
  btn.disabled = true;
  btn.innerHTML = '<span>⏳ Analyzing Month...</span>';
  startEngineTimer();

  try {
    const res = await apiCall('ai_summarize_insights', { month });
    const s = res.summary || {};
    document.getElementById('aiSumHeadline').textContent = s.headline || `Executive Summary (${month})`;
    document.getElementById('aiSumIg').textContent = s.instagram_insight || '-';
    document.getElementById('aiSumTt').textContent = s.tiktok_insight || '-';
    document.getElementById('aiSumWinner').textContent = s.pillar_funnel_winner || '-';

    const ul = document.getElementById('aiSumActions');
    const recs = Array.isArray(s.recommendations) ? s.recommendations : [];
    ul.innerHTML = recs.map((item) => `<li>${escHtml(item)}</li>`).join('');

    document.getElementById('insightsAiSummaryCard').style.display = 'block';
    sayToast('AI Monthly Executive Summary ready');
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    stopEngineTimer();
    btn.disabled = false;
    btn.innerHTML = '<span>🧠 AI Monthly Summary</span>';
  }
}

function exportMonthlyInsightsCsv() {
  const month = getActiveInsightsMonth();
  window.location.href = `api.php?action=export_insights_csv&month=${encodeURIComponent(month)}`;
}

// ============================================================================
// 9. STUDIO MODAL, SETTINGS & WEBSITE AUDIT
// ============================================================================

function openStudioModal(id) {
  const item = state.contents.find((c) => Number(c.id) === Number(id));
  if (!item) return;

  document.getElementById('studioContentId').value = item.id;
  document.getElementById('studioTitle').textContent = `#${item.id} · ${item.judul_konten || 'Campaign Brief'} (${item.branch_id})`;
  document.getElementById('studioSubtitle').textContent = `${item.pillar_konten || 'Product Showcase'} • ${item.funnel_stage || 'TOFU'} • Publish: ${item.tanggal_tayang} • CTA: ${item.tujuan_cta}`;
  document.getElementById('studioIgCaption').value = item.output_ig_caption || '';
  document.getElementById('studioTiktokScript').value = item.output_tiktok_script || '';
  document.getElementById('studioStatusSelect').value = item.status || 'Draft';
  document.getElementById('studioModelBadge').textContent = item.model_used ? `Model: ${item.model_used}` : '';

  const connBar = document.getElementById('studioConnectedBar');
  if (connBar) {
    const linkedIns = state.insights.filter((r) => Number(r.content_id) === Number(item.id));
    const linkedPosts = state.scheduledPosts.filter((p) => Number(p.content_id) === Number(item.id));
    if (linkedIns.length > 0 || linkedPosts.length > 0) {
      const views = linkedIns.reduce((a, r) => a + (Number(r.views) || 0), 0);
      const leads = linkedIns.reduce((a, r) => a + (Number(r.leads_count) || 0), 0);
      const spk = linkedIns.reduce((a, r) => a + (Number(r.spk_count) || 0), 0);
      connBar.style.display = 'block';
      connBar.innerHTML = `🔗 <strong>Connected Ecosystem:</strong> ${linkedPosts.length} Auto-Post record(s) · ${linkedIns.length} Published Insight(s) — <strong>${formatNum(views)} Views</strong>, <strong>${formatNum(leads)} Leads</strong>, <strong>${formatNum(spk)} SPK</strong>`;
    } else {
      connBar.style.display = 'none';
    }
  }

  document.getElementById('mockIgHandle').textContent = (item.ig_handle || '@brand').replace(/^@?/, '@');
  document.getElementById('mockIgLoc').textContent = `${item.nama_cabang || ''} · ${item.kota || ''}`;
  const branchObj = state.branches.find((b) => b.branch_id === item.branch_id);
  const logo = branchObj ? resolveBranchLogo(branchObj) : '';
  const mockAv = document.getElementById('mockIgAvatar');
  if (mockAv) {
    if (logo) mockAv.innerHTML = `<img src="${escHtml(logo)}" alt="" style="width:100%;height:100%;object-fit:cover;">`;
    else mockAv.textContent = getInitials(item.branch_brand || state.workspace.workspace_name);
  }

  updateStudioCounters();
  setStudioMode('edit');
  openModal('modalStudio');
}

function setStudioMode(mode) {
  const prev = mode === 'preview';
  document.getElementById('btnStudioEdit')?.classList.toggle('active', !prev);
  document.getElementById('btnStudioPreview')?.classList.toggle('active', prev);
  document.getElementById('studioPaneEditor').style.display = prev ? 'none' : 'grid';
  document.getElementById('studioPanePreview').style.display = prev ? 'grid' : 'none';
  if (prev) renderStudioMockups();
}

function updateStudioCounters() {
  const ig = document.getElementById('studioIgCaption').value || '';
  const tags = (ig.match(/#[\w]+/g) || []).length;
  document.getElementById('lblIgStats').textContent = `${ig.length} chars • ${tags} hashtags`;
}

function renderStudioMockups() {
  const ig = document.getElementById('studioIgCaption').value || '';
  const tt = document.getElementById('studioTiktokScript').value || '';

  document.getElementById('mockIgBody').innerHTML = ig.trim()
    ? escHtml(ig).replace(/(#[\w]+)/g, '<strong style="color:var(--fy-text);">$1</strong>')
    : '<em style="color:var(--fy-faint);">No Instagram caption generated yet</em>';

  const blocks = tt.trim()
    ? tt.split(/(?=\[[A-Z0-9\s\/\-&()]+\]:?)/gi).map((s) => s.trim()).filter(Boolean)
    : [];
  document.getElementById('mockTiktokBlocks').innerHTML = blocks.length
    ? blocks.map((b) => `<div style="background:var(--card);border-radius:14px;padding:12px 14px;box-shadow:inset 4px 0 0 var(--fy-600);white-space:pre-line;font-size:13.5px;">${escHtml(b)}</div>`).join('')
    : '<div style="color:var(--fy-faint);font-style:italic;">No TikTok script generated yet</div>';
}

async function regenerateFromStudio() {
  const id = Number(document.getElementById('studioContentId').value || 0);
  if (!id) return;
  const btn = document.getElementById('btnStudioRegen');
  btn.disabled = true;
  btn.textContent = '⏳ Writing with Gemini...';
  const ok = await generateSingleRow(id);
  btn.disabled = false;
  btn.textContent = '⚡ Regenerate with Gemini';
  if (ok) openStudioModal(id);
}

async function saveStudioEdits() {
  const id = Number(document.getElementById('studioContentId').value || 0);
  const item = state.contents.find((c) => Number(c.id) === id);
  if (!item) return;
  try {
    const res = await apiCall('save_content', {
      id: item.id,
      judul_konten: item.judul_konten || 'Campaign Post',
      pillar_konten: item.pillar_konten || 'Product Showcase',
      funnel_stage: item.funnel_stage || 'TOFU (Awareness)',
      custom_hashtags: item.custom_hashtags || '',
      tanggal_tayang: item.tanggal_tayang,
      branch_id: item.branch_id,
      sumber_konten: item.sumber_konten,
      poin_utama_materi: item.poin_utama_materi,
      tujuan_cta: item.tujuan_cta,
      utm_link_otomatis: item.utm_link_otomatis,
      output_ig_caption: document.getElementById('studioIgCaption').value,
      output_tiktok_script: document.getElementById('studioTiktokScript').value,
      status: document.getElementById('studioStatusSelect').value
    });
    upsertContent(res.item);
    closeModal('modalStudio');
    renderGlobalChrome();
    renderDashboard();
    renderContentHub();
    sayToast('Studio edits saved');
  } catch (err) {
    sayToast(err.message, true);
  }
}

function shareStudioToWhatsApp() {
  const id = Number(document.getElementById('studioContentId').value || 0);
  const item = state.contents.find((c) => Number(c.id) === id);
  if (!item) return;
  const msg = [
    `*SOCIAL CONTENT DRAFT — ${item.judul_konten || item.nama_cabang || item.branch_id}*`,
    `🏢 Branch: ${item.nama_cabang || item.branch_id}`,
    `🏛️ Pillar: ${item.pillar_konten || '-'} | 🎯 Funnel: ${item.funnel_stage || '-'}`,
    `📅 Publish Date: ${item.tanggal_tayang}`,
    '',
    '*INSTAGRAM CAPTION:*',
    document.getElementById('studioIgCaption').value.trim() || '-',
    '',
    '*TIKTOK / REELS SCRIPT:*',
    document.getElementById('studioTiktokScript').value.trim() || '-'
  ].join('\n');
  window.open(`https://wa.me/?text=${encodeURIComponent(msg)}`, '_blank', 'noopener');
}

function copyRawContent(id, type) {
  const item = state.contents.find((c) => Number(c.id) === Number(id));
  if (!item) return;
  const text = type === 'ig' ? item.output_ig_caption : type === 'tiktok' ? item.output_tiktok_script : item.utm_link_otomatis;
  if (!text || !text.trim()) {
    sayToast('Nothing to copy yet', true);
    return;
  }
  navigator.clipboard.writeText(text).then(() => sayToast('Copied to clipboard'));
}
function copyTextById(id, label) {
  const val = document.getElementById(id)?.value || '';
  if (!val.trim()) {
    sayToast(`${label} is empty`, true);
    return;
  }
  navigator.clipboard.writeText(val).then(() => sayToast(`${label} copied`));
}
function copyStudioUtm() {
  const txt = document.getElementById('studioUtmText')?.textContent || '';
  navigator.clipboard.writeText(txt).then(() => sayToast('UTM link copied'));
}

async function saveWorkspaceForm(e) {
  e.preventDefault();
  const btn = document.getElementById('btnSaveWorkspace');
  btn.textContent = 'Saving...';
  try {
    const res = await apiCall('save_workspace', {
      workspace_name: document.getElementById('inpWsName').value.trim(),
      workspace_tagline: document.getElementById('inpWsTagline').value.trim(),
      workspace_industry: document.getElementById('inpWsIndustry').value.trim(),
      app_logo_url: document.getElementById('inpAppLogoUrl').value.trim(),
      content_language: document.getElementById('inpContentLang').value.trim(),
      pillar_options: document.getElementById('inpPillarOptions').value.trim(),
      funnel_options: document.getElementById('inpFunnelOptions').value.trim(),
      cta_options: document.getElementById('inpCtaOptions').value.trim()
    });
    state.workspace = res.workspace;
    populateDynamicControls();
    renderGlobalChrome();
    btn.textContent = '✓ Saved';
    sayToast('Application settings updated');
    setTimeout(() => { btn.textContent = 'Save Application Settings'; }, 1600);
  } catch (err) {
    btn.textContent = 'Save Application Settings';
    sayToast(err.message, true);
  }
}

async function loadWorkspacePreset(preset, confirmMessage) {
  const ok = await askConfirm('Apply Starter Template', confirmMessage, 'Apply');
  if (!ok) return;
  try {
    const res = await apiCall('load_preset', { preset });
    state.contentFilter = 'all';
    state.selectedIds.clear();
    state.insightsMonthInitialized = false;
    document.getElementById('insightsAiSummaryCard').style.display = 'none';
    sayToast(res.message);
    await loadBootstrapData();
    switchView('dashboard');
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function fetchLiveGeminiModels() {
  const btn = document.getElementById('btnFetchModels');
  const typedKey = document.getElementById('inpApiKey').value.trim();
  btn.disabled = true;
  btn.textContent = '⏳ Checking...';
  try {
    const res = await apiCall('list_models', { gemini_api_key: typedKey });
    const models = res.models || [];
    if (!models.length) {
      sayToast('No generateContent models found on this key', true);
      return;
    }
    const sel = document.getElementById('selLiveModels');
    sel.innerHTML = models.map((m) => `<option value="${escHtml(m.id)}">${escHtml(m.id)} — ${escHtml(m.display_name)}</option>`).join('');
    document.getElementById('liveModelsWrap').style.display = 'flex';
    sayToast(`Loaded ${models.length} active Gemini models`);
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    btn.disabled = false;
    btn.textContent = '🔄 Fetch Active Models';
  }
}

async function saveSettingsForm(e) {
  e.preventDefault();
  const btn = document.getElementById('btnSaveSettings');
  btn.textContent = 'Saving...';
  try {
    const res = await apiCall('save_settings', {
      gemini_api_key: document.getElementById('inpApiKey').value.trim(),
      gemini_model: document.getElementById('inpGeminiModel').value.trim()
    });
    state.settings = res.settings;
    document.getElementById('inpApiKey').value = '';
    renderGlobalChrome();
    btn.textContent = '✓ Saved';
    sayToast('Gemini API configuration saved');
    setTimeout(() => { btn.textContent = 'Save API Configuration'; }, 1600);
  } catch (err) {
    btn.textContent = 'Save API Configuration';
    sayToast(err.message, true);
  }
}

// ============================================================================
// 10. STUDIO QUICK LAUNCHERS, PASSWORD & INTEGRATIONS CONFIG
// ============================================================================

function launchAutopostFromStudio() {
  const cid = Number(document.getElementById('studioContentId')?.value || 0);
  closeModal('modalStudio');
  openAutopostModal(0, cid);
}

function launchInsightFromStudio() {
  const cid = Number(document.getElementById('studioContentId')?.value || 0);
  closeModal('modalStudio');
  openInsightModal(0, cid);
}

function openChangePasswordModal() {
  toggleUserSwitcher(false);
  document.getElementById('inpCurPass').value = '';
  document.getElementById('inpNewPass').value = '';
  openModal('modalChangePassword');
}

async function submitChangePasswordForm(e) {
  e.preventDefault();
  try {
    const res = await apiCall('change_password', {
      current_password: document.getElementById('inpCurPass').value,
      new_password: document.getElementById('inpNewPass').value
    });
    closeModal('modalChangePassword');
    sayToast(res.message);
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function saveIntegrationsForm(e) {
  e.preventDefault();
  const btn = document.getElementById('btnSaveIntegrations');
  btn.textContent = 'Saving...';
  try {
    const rawAccess = document.getElementById('inpGdriveAccessToken').value.trim();
    const res = await apiCall('save_integrations', {
      gdrive_folder_id: document.getElementById('inpGdriveFolderId').value.trim(),
      gdrive_service_account_json: document.getElementById('inpGdriveSaJson').value.trim(),
      gdrive_client_id: document.getElementById('inpGdriveClientId').value.trim(),
      gdrive_client_secret: document.getElementById('inpGdriveClientSecret').value.trim(),
      gdrive_refresh_token: document.getElementById('inpGdriveClientId').value.trim() ? rawAccess : '',
      gdrive_access_token: !document.getElementById('inpGdriveClientId').value.trim() ? rawAccess : '',
      ig_business_id: document.getElementById('inpIgBusinessId').value.trim(),
      ig_access_token: document.getElementById('inpIgAccessToken').value.trim(),
      tiktok_access_token: document.getElementById('inpTiktokAccessToken').value.trim(),
      autopost_webhook_url: document.getElementById('inpAutopostWebhook').value.trim()
    });

    document.getElementById('inpGdriveSaJson').value = '';
    document.getElementById('inpGdriveClientSecret').value = '';
    document.getElementById('inpGdriveAccessToken').value = '';
    document.getElementById('inpIgAccessToken').value = '';
    document.getElementById('inpTiktokAccessToken').value = '';

    btn.textContent = '✓ Saved';
    sayToast(res.message);
    await loadBootstrapData();
    setTimeout(() => { btn.textContent = 'Save Integrations'; }, 1500);
  } catch (err) {
    btn.textContent = 'Save Integrations';
    sayToast(err.message, true);
  }
}

// ============================================================================
// 11. ASSET BANK (GOOGLE DRIVE API + CRUD + EXTERNAL BATCH SHARE LINKS)
// ============================================================================

function formatBytes(bytes) {
  const b = Number(bytes) || 0;
  if (b === 0) return 'Remote';
  if (b >= 1073741824) return `${(b / 1073741824).toFixed(2)} GB`;
  if (b >= 1048576) return `${(b / 1048576).toFixed(2)} MB`;
  if (b >= 1024) return `${(b / 1024).toFixed(1)} KB`;
  return `${b} B`;
}

function setAssetTypeFilter(type) {
  state.assetTypeFilter = type || 'all';
  document.querySelectorAll('#view-assets .fy-seg-btn[data-atype]').forEach((btn) => {
    btn.classList.toggle('active', btn.getAttribute('data-atype') === state.assetTypeFilter);
  });
  renderAssetsView();
}

function getFilteredAssets() {
  const brandF = document.getElementById('selAssetBrandFilter')?.value || '';
  const branchF = document.getElementById('selAssetBranchFilter')?.value || '';
  const typeF = state.assetTypeFilter;
  const q = state.query;

  return state.assets.filter((a) => {
    if (brandF && a.brand !== brandF) return false;
    if (branchF && a.branch_id !== branchF) return false;
    if (typeF !== 'all' && a.asset_type !== typeF) return false;
    if (q) {
      const hay = `${a.title} ${a.file_name} ${a.brand} ${a.branch_id} ${a.tags} ${a.description}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function syncAssetSelectionUi() {
  const count = state.selectedAssetIds.size;
  const lbl = document.getElementById('lblSelectedAssetsCount');
  if (lbl) lbl.textContent = count;
  const delBtn = document.getElementById('btnBatchDeleteAssets');
  if (delBtn) delBtn.style.display = (count > 0 && canCreateOrEditContent()) ? 'inline-flex' : 'none';
}

function toggleAssetSelect(id, checked) {
  if (checked) state.selectedAssetIds.add(Number(id));
  else state.selectedAssetIds.delete(Number(id));
  syncAssetSelectionUi();
  renderAssetsView();
}

function toggleSelectAllAssets(checked) {
  getFilteredAssets().forEach((a) => {
    if (checked) state.selectedAssetIds.add(Number(a.id));
    else state.selectedAssetIds.delete(Number(a.id));
  });
  syncAssetSelectionUi();
  renderAssetsView();
}

function renderAssetsView() {
  const gdBanner = document.getElementById('gdriveStatusBanner');
  const gd = state.integrations?.gdrive || {};
  if (gdBanner) {
    gdBanner.innerHTML = `
      <div>
        <strong style="font-size:14px;">${gd.configured ? '☁️ Google Drive API Connected' : '💾 Hybrid Local Vault Active (Google Drive API Optional)'}</strong>
        <span style="display:block;font-size:12.5px;color:var(--muted-foreground);">
          ${gd.configured
            ? `Mode: ${escHtml(gd.mode)} ${gd.client_email ? `(${escHtml(gd.client_email)})` : ''} ${gd.folder_id ? `• Folder: ${escHtml(gd.folder_id)}` : ''}`
            : 'Assets upload immediately to your local vault and can be shared externally with password & expiration. Connect Google Drive API in Settings anytime for cloud sync.'}
        </span>
      </div>
      <span class="fy-tag fy-tag-accent">${state.assets.length} Total Assets</span>
    `;
  }

  const grid = document.getElementById('assetsGrid');
  if (!grid) return;

  const list = getFilteredAssets();
  if (list.length === 0) {
    grid.innerHTML = `<div class="fy-card" style="grid-column:1/-1;text-align:center;padding:42px;color:var(--fy-faint);">No assets match your filter. Click <strong>📤 + Upload Asset(s)</strong> to add creative files.</div>`;
  } else {
    grid.innerHTML = list.map((a) => {
      const id = Number(a.id);
      const sel = state.selectedAssetIds.has(id);
      const thumb = a.thumbnail_url || a.file_path || '';
      const isImg = a.asset_type === 'Image' || /\.(jpg|jpeg|png|webp|gif|svg)(\?|$)/i.test(thumb) || thumb.includes('images.unsplash.com');
      const hasDrive = Boolean(a.gdrive_file_id || String(a.storage_provider || '').includes('Google Drive'));

      return `
        <article class="fy-asset-card ${sel ? 'is-selected' : ''}">
          <div class="fy-asset-thumb">
            ${thumb && isImg
              ? `<img src="${escHtml(thumb)}" alt="${escHtml(a.title)}" loading="lazy" onerror="this.style.display='none'">`
              : `<span style="font-size:40px;">${a.asset_type === 'Video' ? '🎬' : a.asset_type === 'Document' ? '📄' : '🎨'}</span>`}

            <label style="position:absolute;top:10px;left:10px;width:28px;height:28px;border-radius:8px;background:rgba(255,255,255,0.92);display:grid;place-items:center;cursor:pointer;box-shadow:0 2px 6px rgba(0,0,0,0.12);">
              <input type="checkbox" ${sel ? 'checked' : ''} onchange="toggleAssetSelect(${id}, this.checked)" style="width:16px;height:16px;accent-color:var(--fy-700);margin:0;">
            </label>

            <span class="fy-tag fy-tag-accent" style="position:absolute;top:10px;right:10px;backdrop-filter:blur(8px);">
              ${hasDrive ? '☁️ Drive' : '💾 Vault'} · ${escHtml(a.asset_type)}
            </span>
          </div>

          <div>
            <strong style="font-size:15.5px;display:block;line-height:1.3;">${highlightText(a.title, state.query)}</strong>
            <span style="font-size:11.5px;color:var(--fy-faint);display:block;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
              ${escHtml(a.file_name)} · ${formatBytes(a.file_size)}
            </span>
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:5px;">
            ${brandTagHtml(a.brand)}
            ${a.branch_id ? `<span class="fy-meta-chip">🏢 ${escHtml(a.branch_id)}</span>` : `<span class="fy-meta-chip">All Branches</span>`}
          </div>

          ${a.description ? `<p style="margin:0;font-size:12.5px;color:var(--muted-foreground);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${escHtml(a.description)}</p>` : ''}

          <div style="margin-top:auto;padding-top:10px;border-top:1px solid var(--border);display:flex;flex-wrap:wrap;gap:6px;">
            <button type="button" class="fy-btn-sm fy-primary" style="flex:1;" onclick="openShareAssetsModal(${id})">🔗 Share</button>
            ${canCreateOrEditContent() ? `
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openAutopostModal(0, 0, ${id})" title="Use in Auto-Post">🚀</button>
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openAssetEditModal(${id})" title="Rename / Edit">✏️</button>
              ${!hasDrive && gd.configured ? `<button type="button" class="fy-btn-sm fy-ghost" onclick="pushAssetToGdrive(${id})" title="Push to Google Drive">☁️</button>` : ''}
              ${a.gdrive_web_link ? `<a href="${escHtml(a.gdrive_web_link)}" target="_blank" rel="noopener" class="fy-btn-sm fy-ghost" style="text-decoration:none;" title="Open in Google Drive">↗</a>` : ''}
              <button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteSingleAsset(${id})" title="Delete">✕</button>
            ` : ''}
          </div>
        </article>
      `;
    }).join('');
  }

  renderShareLinksTable();
}

function renderShareLinksTable() {
  const tbody = document.getElementById('tbodyShareLinks');
  const lbl = document.getElementById('lblShareLinksCount');
  if (lbl) lbl.textContent = `${state.shareLinks.length} share link${state.shareLinks.length === 1 ? '' : 's'}`;
  if (!tbody) return;

  if (state.shareLinks.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:30px;color:var(--fy-faint);">No external share links created yet. Select one or multiple assets above and click <strong>🔗 Batch Share</strong>.</td></tr>`;
    return;
  }

  const nowMs = Date.now();
  tbody.innerHTML = state.shareLinks.map((s) => {
    const ids = JSON.parse(s.asset_ids_json || '[]');
    const url = `${state.shareBaseUrl}${s.share_token}`;
    const isRevoked = Number(s.is_revoked) === 1;
    const isExpired = Boolean(s.expires_at && new Date(s.expires_at.replace(' ', 'T')).getTime() < nowMs);

    const statusTag = isRevoked
      ? `<span class="fy-tag" style="background:var(--fy-rose-bg);color:var(--fy-rose);">Revoked</span>`
      : isExpired
      ? `<span class="fy-tag" style="background:var(--fy-amber-bg);color:var(--fy-amber);">Expired (${escHtml(s.expires_at)})</span>`
      : s.expires_at
      ? `<span class="fy-tag fy-tag-accent">Until ${escHtml(s.expires_at)}</span>`
      : `<span class="fy-meta-chip">♾️ No Expiry</span>`;

    return `
      <tr style="${isRevoked || isExpired ? 'opacity:0.65;' : ''}">
        <td>
          <strong>${escHtml(s.title)}</strong>
          <span style="display:block;font-size:11.5px;color:var(--fy-faint);">By ${escHtml(s.created_by || 'Admin')} · ${escHtml(s.created_at)}</span>
        </td>
        <td><span class="fy-meta-chip">${ids.length} file${ids.length === 1 ? '' : 's'}</span></td>
        <td>${Number(s.has_password) === 1 ? '<span class="fy-tag fy-tag-dual">🔒 Password</span>' : '<span class="fy-meta-chip">🔓 Public</span>'}</td>
        <td>${statusTag}</td>
        <td><strong>${formatNum(s.access_count)}</strong> views</td>
        <td style="max-width:240px;">
          <div style="display:flex;align-items:center;gap:6px;">
            <code style="font-size:11px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;">${escHtml(url)}</code>
            <button type="button" class="fy-chip" style="height:28px;font-size:11px;" onclick="navigator.clipboard.writeText('${escHtml(url)}').then(()=>sayToast('Share URL copied!'))">Copy</button>
            <a href="share.php?t=${encodeURIComponent(s.share_token)}" target="_blank" rel="noopener" class="fy-chip" style="height:28px;font-size:11px;text-decoration:none;">Open ↗</a>
          </div>
        </td>
        <td style="white-space:nowrap;">
          ${!isRevoked && canCreateOrEditContent() ? `<button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="revokeShareLink(${s.id})">Revoke</button>` : ''}
          ${canManageBrandsAndBranches() ? `<button type="button" class="fy-btn-sm fy-ghost" onclick="deleteShareLink(${s.id})">✕</button>` : ''}
        </td>
      </tr>
    `;
  }).join('');
}

function openAssetUploadModal() {
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" has read-only access`, true);
    return;
  }
  document.getElementById('inpAssetFiles').value = '';
  document.getElementById('inpAssetRemoteUrl').value = '';
  document.getElementById('inpAssetBrand').value = getDistinctBrands()[0] || 'General';
  document.getElementById('inpAssetBranch').value = '';
  document.getElementById('inpAssetTitle').value = '';
  document.getElementById('inpAssetTags').value = '';
  document.getElementById('inpAssetDesc').value = '';
  openModal('modalAssetUpload');
}

async function submitAssetUploadForm(e) {
  e.preventDefault();
  const filesInp = document.getElementById('inpAssetFiles');
  const remoteUrl = document.getElementById('inpAssetRemoteUrl').value.trim();
  if ((!filesInp.files || filesInp.files.length === 0) && !remoteUrl) {
    sayToast('Select at least one file or enter an asset URL', true);
    return;
  }

  const fd = new FormData();
  if (filesInp.files) {
    Array.from(filesInp.files).forEach((f) => fd.append('files[]', f));
  }
  fd.append('remote_url', remoteUrl);
  fd.append('brand', document.getElementById('inpAssetBrand').value.trim());
  fd.append('branch_id', document.getElementById('inpAssetBranch').value);
  fd.append('title', document.getElementById('inpAssetTitle').value.trim());
  fd.append('tags', document.getElementById('inpAssetTags').value.trim());
  fd.append('description', document.getElementById('inpAssetDesc').value.trim());
  if (document.getElementById('chkAssetSyncGdrive').checked) {
    fd.append('sync_gdrive', '1');
  }

  const btn = document.getElementById('btnSubmitAssetUpload');
  btn.disabled = true;
  btn.textContent = '⏳ Uploading...';

  try {
    const csrf = getCsrfToken();
    const res = await fetch('api.php?action=upload_asset', {
      method: 'POST',
      headers: csrf ? { 'X-CSRF-Token': csrf } : {},
      body: fd
    });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.error || 'Upload failed');
    closeModal('modalAssetUpload');
    sayToast(data.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Upload to Asset Bank';
  }
}

function openAssetEditModal(id) {
  const a = state.assets.find((x) => Number(x.id) === Number(id));
  if (!a) return;
  document.getElementById('inpEditAssetId').value = a.id;
  document.getElementById('inpEditAssetTitle').value = a.title || '';
  document.getElementById('inpEditAssetFileName').value = a.file_name || '';
  document.getElementById('inpEditAssetBrand').value = a.brand || '';
  document.getElementById('inpEditAssetBranch').value = a.branch_id || '';
  document.getElementById('inpEditAssetTags').value = a.tags || '';
  document.getElementById('inpEditAssetDesc').value = a.description || '';
  openModal('modalAssetEdit');
}

async function submitAssetEditForm(e) {
  e.preventDefault();
  try {
    const res = await apiCall('save_asset', {
      id: Number(document.getElementById('inpEditAssetId').value),
      title: document.getElementById('inpEditAssetTitle').value.trim(),
      file_name: document.getElementById('inpEditAssetFileName').value.trim(),
      brand: document.getElementById('inpEditAssetBrand').value.trim(),
      branch_id: document.getElementById('inpEditAssetBranch').value,
      tags: document.getElementById('inpEditAssetTags').value.trim(),
      description: document.getElementById('inpEditAssetDesc').value.trim()
    });
    closeModal('modalAssetEdit');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function pushAssetToGdrive(id) {
  try {
    sayToast('Syncing file to Google Drive...');
    const res = await apiCall('sync_asset_gdrive', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function pullFromGoogleDrive() {
  const btn = document.getElementById('btnPullGdrive');
  if (btn) { btn.disabled = true; btn.innerHTML = '<span>⏳ Syncing Drive...</span>'; }
  try {
    const res = await apiCall('pull_gdrive_assets', {});
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    if (btn) { btn.disabled = false; btn.innerHTML = '<span>☁️ Pull from Google Drive</span>'; }
  }
}

async function deleteSingleAsset(id) {
  const ok = await askConfirm('Delete Asset', 'Remove this asset from Asset Bank?', 'Delete');
  if (!ok) return;
  try {
    const res = await apiCall('delete_assets', { ids: [id], delete_from_gdrive: false });
    state.selectedAssetIds.delete(Number(id));
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function batchDeleteSelectedAssets() {
  const ids = Array.from(state.selectedAssetIds);
  if (!ids.length) return;
  const ok = await askConfirm('Batch Delete Assets', `Delete ${ids.length} selected asset(s)?`, 'Delete All');
  if (!ok) return;
  try {
    const res = await apiCall('delete_assets', { ids });
    state.selectedAssetIds.clear();
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

let pendingShareAssetIds = [];

function openShareAssetsModal(singleId = 0) {
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" cannot create external share links`, true);
    return;
  }
  if (singleId > 0) {
    pendingShareAssetIds = [Number(singleId)];
  } else {
    pendingShareAssetIds = Array.from(state.selectedAssetIds);
  }

  if (pendingShareAssetIds.length === 0) {
    sayToast('Select one or more assets (using the top-left checkbox on each card) to batch share', true);
    return;
  }

  const firstAsset = state.assets.find((a) => Number(a.id) === pendingShareAssetIds[0]);
  document.getElementById('shareAssetsCountPill').textContent = `📦 Sharing ${pendingShareAssetIds.length} selected asset${pendingShareAssetIds.length === 1 ? '' : 's'} via external portal link`;
  document.getElementById('inpShareTitle').value = pendingShareAssetIds.length === 1 && firstAsset
    ? firstAsset.title
    : `${state.workspace.workspace_name} Asset Pack (${pendingShareAssetIds.length} files)`;
  document.getElementById('selShareProtection').value = 'public';
  document.getElementById('wrapSharePassword').style.display = 'none';
  document.getElementById('inpSharePassword').value = '';
  document.getElementById('selShareExpiry').value = '7d';
  document.getElementById('wrapShareCustomExp').style.display = 'none';
  document.getElementById('shareResultBox').style.display = 'none';
  openModal('modalShareAssets');
}

async function submitShareAssetsForm(e) {
  e.preventDefault();
  const mode = document.getElementById('selShareProtection').value;
  const pw = mode === 'password' ? document.getElementById('inpSharePassword').value.trim() : '';
  if (mode === 'password' && !pw) {
    sayToast('Please enter a password for this protected share link', true);
    return;
  }

  try {
    const res = await apiCall('create_share_link', {
      asset_ids: pendingShareAssetIds,
      title: document.getElementById('inpShareTitle').value.trim(),
      password: pw,
      expiry_preset: document.getElementById('selShareExpiry').value,
      custom_expires_at: document.getElementById('inpShareCustomExp').value
    });

    document.getElementById('inpGeneratedShareUrl').value = res.share_url;
    document.getElementById('shareResultBox').style.display = 'flex';
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function revokeShareLink(id) {
  const ok = await askConfirm('Revoke Share Link', 'Immediately disable external access to this link?', 'Revoke');
  if (!ok) return;
  try {
    const res = await apiCall('revoke_share_link', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function deleteShareLink(id) {
  try {
    const res = await apiCall('delete_share_link', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

// ============================================================================
// 12. AUTO-POST MODULE (INSTAGRAM & TIKTOK — INSTANT & SCHEDULED)
// ============================================================================

function renderAutopostView() {
  const banner = document.getElementById('socialApiStatusBanner');
  const soc = state.integrations?.social || {};
  if (banner) {
    banner.innerHTML = `
      <div>
        <strong style="font-size:14px;">🚀 Publisher Mode: ${escHtml(soc.mode_label || 'Sandbox Simulation Ready')}</strong>
        <span style="display:block;font-size:12.5px;color:var(--muted-foreground);">
          Every published Auto-Post automatically marks its Content Hub brief as <strong>Published</strong> and logs a connected entry in <strong>Insights</strong>.
        </span>
      </div>
      <span class="fy-tag fy-tag-accent">${state.scheduledPosts.length} Total Jobs</span>
    `;
  }

  const q = state.query;
  const rows = state.scheduledPosts.filter((p) => !q || `${p.post_title} ${p.branch_id} ${p.brand} ${p.caption_ig} ${p.status}`.toLowerCase().includes(q));

  const schedCount = state.scheduledPosts.filter((p) => p.status === 'Scheduled').length;
  const pubCount = state.scheduledPosts.filter((p) => p.status === 'Published').length;
  const igSent = state.scheduledPosts.filter((p) => p.status === 'Published' && String(p.platforms_json).includes('Instagram')).length;
  const ttSent = state.scheduledPosts.filter((p) => p.status === 'Published' && String(p.platforms_json).includes('TikTok')).length;

  animateNumber('apKpiScheduled', schedCount);
  animateNumber('apKpiPublished', pubCount);
  animateNumber('apKpiIg', igSent);
  animateNumber('apKpiTt', ttSent);

  const countLbl = document.getElementById('lblAutopostCount');
  if (countLbl) countLbl.textContent = `${rows.length} post${rows.length === 1 ? '' : 's'}`;

  const tbody = document.getElementById('tbodyAutoposts');
  if (!tbody) return;

  if (rows.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:38px;color:var(--fy-faint);">No Auto-Post jobs yet. Click <strong>🚀 + Compose / Schedule Post</strong> or launch from any Content Hub brief.</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map((p, idx) => {
    let plats = [];
    try { plats = JSON.parse(p.platforms_json || '[]'); } catch (_) {}
    const cid = Number(p.content_id || 0);
    const briefExists = cid > 0 && state.contents.some((c) => Number(c.id) === cid);
    const statusBadge = p.status === 'Published'
      ? `<span class="fy-tag fy-tag-accent">✓ Published</span>`
      : p.status === 'Scheduled'
      ? `<span class="fy-tag" style="background:var(--fy-amber-bg);color:var(--fy-amber);">⏰ Scheduled</span>`
      : `<span class="fy-tag" style="background:var(--fy-rose-bg);color:var(--fy-rose);">${escHtml(p.status)}</span>`;

    return `
      <tr style="--ri:${Math.min(idx, 10)};">
        <td style="white-space:nowrap;">
          <span class="fy-meta-chip" style="margin-bottom:4px;">${p.publish_mode === 'Instant' ? '⚡ Instant' : '📅 Scheduled'}</span>
          <strong style="display:block;font-size:13px;">${escHtml(p.scheduled_at)}</strong>
        </td>
        <td>
          <strong style="display:block;margin-bottom:4px;">${escHtml(p.branch_id)} · ${escHtml(p.brand)}</strong>
          <div style="display:flex;gap:5px;flex-wrap:wrap;">
            ${plats.map((pl) => platformBadgeHtml(pl)).join('')}
          </div>
        </td>
        <td style="min-width:210px;">
          <strong style="display:block;font-size:14px;margin-bottom:5px;">${highlightText(p.post_title, q)}</strong>
          ${briefExists ? `<button type="button" class="fy-brief-link" onclick="openStudioModal(${cid})">📝 Brief #${cid} ↗</button>` : ''}
        </td>
        <td style="max-width:260px;">
          ${p.media_url ? `<a href="${escHtml(p.media_url)}" target="_blank" rel="noopener" style="font-size:12px;font-weight:600;color:var(--fy-text);text-decoration:none;display:block;margin-bottom:4px;">🖼️ Media (${escHtml(p.ig_media_type)}) ↗</a>` : ''}
          <div style="font-size:12px;color:var(--muted-foreground);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${escHtml(p.caption_ig || p.caption_tiktok || '-')}</div>
        </td>
        <td style="max-width:250px;">
          ${statusBadge}
          <div style="margin-top:4px;font-size:11.5px;color:var(--muted-foreground);">${escHtml(p.result_log || '')}</div>
        </td>
        <td style="white-space:nowrap;">
          ${canCreateOrEditContent() ? `
            <div style="display:flex;gap:6px;">
              ${p.status !== 'Published' ? `<button type="button" class="fy-btn-sm fy-primary" onclick="publishAutopostNow(${p.id})">⚡ Publish Now</button>` : ''}
              ${p.status === 'Scheduled' ? `<button type="button" class="fy-btn-sm fy-ghost" onclick="openAutopostModal(${p.id})">✎</button>` : ''}
              <button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteAutopostRow(${p.id})">✕</button>
            </div>
          ` : ''}
        </td>
      </tr>
    `;
  }).join('');
}

function openAutopostModal(editId = 0, prefillBriefId = 0, prefillAssetId = 0) {
  if (!canCreateOrEditContent()) {
    sayToast(`Role "${currentRole()}" has read-only access`, true);
    return;
  }
  if (state.branches.length === 0) {
    sayToast('Please add at least one Branch first');
    openBranchModal();
    return;
  }

  const nextHour = new Date(Date.now() + 3600 * 1000);
  const localIso = new Date(nextHour.getTime() - nextHour.getTimezoneOffset() * 60000).toISOString().slice(0, 16);

  if (editId > 0) {
    const p = state.scheduledPosts.find((x) => Number(x.id) === Number(editId));
    if (!p) return;
    let plats = [];
    try { plats = JSON.parse(p.platforms_json || '[]'); } catch (_) {}
    document.getElementById('modalAutopostTitle').textContent = `Edit Scheduled Post #${p.id}`;
    document.getElementById('inpAutopostId').value = p.id;
    document.getElementById('selAutopostBrief').value = String(p.content_id || 0);
    document.getElementById('inpAutopostBranch').value = p.branch_id;
    document.getElementById('inpAutopostTitle').value = p.post_title || '';
    document.getElementById('chkApIg').checked = plats.includes('Instagram');
    document.getElementById('chkApTt').checked = plats.includes('TikTok');
    document.getElementById('inpAutopostIgType').value = p.ig_media_type || 'REELS';
    document.getElementById('selAutopostAsset').value = String(p.asset_id || 0);
    document.getElementById('inpAutopostMediaUrl').value = p.media_url || '';
    document.getElementById('inpAutopostCaptionIg').value = p.caption_ig || '';
    document.getElementById('inpAutopostCaptionTt').value = p.caption_tiktok || '';
    document.getElementById('selAutopostMode').value = 'Scheduled';
    document.getElementById('wrapAutopostSchedTime').style.opacity = '1';
    document.getElementById('inpAutopostScheduledAt').value = String(p.scheduled_at || '').replace(' ', 'T').slice(0, 16) || localIso;
  } else {
    document.getElementById('modalAutopostTitle').textContent = '🚀 Auto-Post to Instagram & TikTok';
    document.getElementById('inpAutopostId').value = '0';
    document.getElementById('selAutopostBrief').value = prefillBriefId > 0 ? String(prefillBriefId) : '0';
    document.getElementById('inpAutopostBranch').value = state.branches[0]?.branch_id || '';
    document.getElementById('inpAutopostTitle').value = '';
    document.getElementById('chkApIg').checked = true;
    document.getElementById('chkApTt').checked = true;
    document.getElementById('inpAutopostIgType').value = 'REELS';
    document.getElementById('selAutopostAsset').value = prefillAssetId > 0 ? String(prefillAssetId) : '0';
    document.getElementById('inpAutopostMediaUrl').value = '';
    document.getElementById('inpAutopostCaptionIg').value = '';
    document.getElementById('inpAutopostCaptionTt').value = '';
    document.getElementById('selAutopostMode').value = 'Instant';
    document.getElementById('wrapAutopostSchedTime').style.opacity = '0.45';
    document.getElementById('inpAutopostScheduledAt').value = localIso;

    if (prefillBriefId > 0) prefillAutopostFromBrief(prefillBriefId);
    if (prefillAssetId > 0) onSelectAutopostAsset(prefillAssetId);
  }

  openModal('modalAutopost');
}

function prefillAutopostFromBrief(briefId) {
  const cid = Number(briefId || 0);
  if (!cid) return;
  const c = state.contents.find((x) => Number(x.id) === cid);
  if (!c) return;
  document.getElementById('inpAutopostBranch').value = c.branch_id;
  document.getElementById('inpAutopostTitle').value = c.judul_konten || 'Campaign Post';
  const fallbackCap = `${c.judul_konten || ''}\n\n${c.poin_utama_materi || ''}\n\n🔗 ${c.utm_link_otomatis || ''}\n\n${c.custom_hashtags || ''}`.trim();
  document.getElementById('inpAutopostCaptionIg').value = (c.output_ig_caption && c.output_ig_caption.trim()) ? c.output_ig_caption : fallbackCap;
  document.getElementById('inpAutopostCaptionTt').value = (c.output_tiktok_script && c.output_tiktok_script.trim())
    ? `${c.judul_konten || ''}\n${c.custom_hashtags || ''}`.trim()
    : document.getElementById('inpAutopostCaptionIg').value;
}

function onSelectAutopostAsset(assetId) {
  const aid = Number(assetId || 0);
  if (!aid) return;
  const a = state.assets.find((x) => Number(x.id) === aid);
  if (!a) return;
  document.getElementById('inpAutopostMediaUrl').value = a.file_path || a.gdrive_download_link || '';
  if (a.branch_id) document.getElementById('inpAutopostBranch').value = a.branch_id;
  if (!document.getElementById('inpAutopostTitle').value.trim()) {
    document.getElementById('inpAutopostTitle').value = a.title || '';
  }
  document.getElementById('inpAutopostIgType').value = a.asset_type === 'Video' ? 'REELS' : 'IMAGE';
}

async function submitAutopostForm(e) {
  e.preventDefault();
  const platforms = [];
  if (document.getElementById('chkApIg').checked) platforms.push('Instagram');
  if (document.getElementById('chkApTt').checked) platforms.push('TikTok');
  if (platforms.length === 0) {
    sayToast('Select at least one platform (Instagram or TikTok)', true);
    return;
  }

  const btn = document.getElementById('btnSubmitAutopost');
  btn.disabled = true;
  btn.textContent = '⏳ Processing...';

  try {
    const res = await apiCall('save_autopost', {
      id: Number(document.getElementById('inpAutopostId').value || 0),
      content_id: Number(document.getElementById('selAutopostBrief').value || 0),
      asset_id: Number(document.getElementById('selAutopostAsset').value || 0),
      branch_id: document.getElementById('inpAutopostBranch').value,
      post_title: document.getElementById('inpAutopostTitle').value.trim(),
      platforms,
      ig_media_type: document.getElementById('inpAutopostIgType').value,
      media_url: document.getElementById('inpAutopostMediaUrl').value.trim(),
      caption_ig: document.getElementById('inpAutopostCaptionIg').value.trim(),
      caption_tiktok: document.getElementById('inpAutopostCaptionTt').value.trim(),
      publish_mode: document.getElementById('selAutopostMode').value,
      scheduled_at: document.getElementById('inpAutopostScheduledAt').value
    });
    closeModal('modalAutopost');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    btn.disabled = false;
    btn.textContent = '🚀 Confirm Auto-Post';
  }
}

async function publishAutopostNow(id) {
  try {
    sayToast('Publishing post now...');
    const res = await apiCall('publish_autopost_now', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function runDueAutopostsNow() {
  try {
    const res = await apiCall('run_due_autoposts', {});
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function deleteAutopostRow(id) {
  const ok = await askConfirm('Remove Auto-Post', 'Delete this Auto-Post queue record?', 'Delete');
  if (!ok) return;
  try {
    const res = await apiCall('delete_autopost', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

// ============================================================================
// 13. CAMPAIGN PERFORMANCE (1-MONTH IG & TIKTOK + CPE + LEADERBOARD)
// ============================================================================

function formatRupiah(amount) {
  const num = Number(amount || 0);
  return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function setCampaignMonth(ym) {
  if (/^\d{4}-\d{2}$/.test(String(ym || ''))) {
    state.campaignMonth = ym;
    renderCampaignView();
  }
}

function stepCampaignMonth(delta) {
  const [yStr, mStr] = (state.campaignMonth || new Date().toISOString().slice(0, 7)).split('-');
  const d = new Date(Number(yStr), Number(mStr) - 1 + delta, 1);
  const nextYm = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  state.campaignMonth = nextYm;
  const inp = document.getElementById('inpCampaignMonth');
  if (inp) inp.value = nextYm;
  renderCampaignView();
}

function setCampaignPlatform(plat) {
  state.campaignPlatform = plat;
  document.querySelectorAll('[data-cplat]').forEach((b) => {
    b.classList.toggle('active', b.dataset.cplat === plat);
  });
  renderCampaignView();
}

function getFilteredCampaigns() {
  const ym = state.campaignMonth || new Date().toISOString().slice(0, 7);
  const plat = state.campaignPlatform || 'all';
  const branchFilter = String(document.getElementById('selCampaignBranchFilter')?.value || '').trim().toUpperCase();
  const q = (state.query || '').trim().toLowerCase();

  return (state.campaigns || []).filter((c) => {
    if (String(c.post_date || '').slice(0, 7) !== ym) return false;
    if (plat !== 'all' && String(c.platform) !== plat) return false;
    if (branchFilter !== '' && String(c.branch_id || '').toUpperCase() !== branchFilter) return false;
    if (q !== '') {
      const hay = `${c.branch_id || ''} ${c.nama_cabang || ''} ${c.branch_brand || ''} ${c.sales_name} ${c.post_title} ${c.platform} ${c.content_url} ${c.notes || ''}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
}

function renderCampaignView() {
  const monthInp = document.getElementById('inpCampaignMonth');
  if (monthInp && monthInp.value !== state.campaignMonth) {
    monthInp.value = state.campaignMonth;
  }

  // Populate sales datalist from existing campaign rows + workspace users
  const dl = document.getElementById('datalistSalesNames');
  if (dl) {
    const names = new Set();
    (state.campaigns || []).forEach((c) => { if (c.sales_name) names.add(String(c.sales_name).trim()); });
    (state.users || []).forEach((u) => { if (u.full_name) names.add(String(u.full_name).trim()); });
    dl.innerHTML = Array.from(names).sort().map((n) => `<option value="${escHtml(n)}"></option>`).join('');
  }

  const rows = getFilteredCampaigns();
  let sumLikes = 0, sumViews = 0, sumComments = 0, sumLeads = 0, sumSpend = 0;
  rows.forEach((r) => {
    sumLikes += Number(r.likes || 0);
    sumViews += Number(r.views || 0);
    sumComments += Number(r.comments || 0);
    sumLeads += Number(r.leads_count || 0);
    sumSpend += Number(r.ad_spend || 0);
  });
  const sumLvk = sumLikes + sumViews + sumComments;
  const sumLc = sumLikes + sumComments;
  const avgCpe = sumLc > 0 ? (sumSpend / sumLc) : 0;

  const [yy, mm] = (state.campaignMonth || '').split('-');
  const monthDate = (yy && mm) ? new Date(Number(yy), Number(mm) - 1, 1) : new Date();
  const monthLabel = monthDate.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });

  const elCount = document.getElementById('campKpiCount');
  if (!elCount) return;
  elCount.textContent = rows.length;
  document.getElementById('campKpiMonthLbl').textContent = `${monthLabel} · ${state.campaignPlatform === 'all' ? 'IG & TikTok' : state.campaignPlatform}`;
  document.getElementById('campKpiLvk').textContent = sumLvk.toLocaleString('id-ID');
  document.getElementById('campKpiLvkBreakdown').textContent = `${sumLikes.toLocaleString('id-ID')} Like · ${sumViews.toLocaleString('id-ID')} View · ${sumComments.toLocaleString('id-ID')} Komen`;
  document.getElementById('campKpiLeads').textContent = sumLeads.toLocaleString('id-ID');
  document.getElementById('campKpiSpend').textContent = formatRupiah(sumSpend);
  document.getElementById('campKpiAvgCpe').textContent = `Avg CPE: ${formatRupiah(avgCpe)}`;

  // 1. Leaderboard: 5 Besar CPE Terkecil (Like + Comment > 0, CPE = Spend / (Like + Comment))
  const cpeWrap = document.getElementById('campaignLeaderboardCpe');
  const top5Cpe = rows
    .map((r) => {
      const likes = Number(r.likes || 0);
      const comments = Number(r.comments || 0);
      const lc = likes + comments;
      const lvk = lc + Number(r.views || 0);
      const spend = Number(r.ad_spend || 0);
      const cpe = lc > 0 ? (spend / lc) : 0;
      return { ...r, lc, lvk, spend, calcCpe: cpe };
    })
    .filter((r) => r.lc > 0)
    .sort((a, b) => a.calcCpe - b.calcCpe || b.lc - a.lc)
    .slice(0, 5);

  if (cpeWrap) {
    if (top5Cpe.length === 0) {
      cpeWrap.innerHTML = `<p style="margin:6px 0;font-size:13px;color:var(--muted-foreground);">Belum ada konten dengan Like/Comment pada ${escHtml(monthLabel)}.</p>`;
    } else {
      cpeWrap.innerHTML = top5Cpe.map((r, idx) => {
        const medal = idx === 0 ? '🥇' : (idx === 1 ? '🥈' : (idx === 2 ? '🥉' : `#${idx + 1}`));
        const thumbHtml = r.thumbnail_url
          ? `<img src="${escHtml(r.thumbnail_url)}" alt="Reels Thumbnail" style="width:36px;height:64px;border-radius:8px;object-fit:cover;flex:none;border:1px solid var(--border);">`
          : `<div style="width:36px;height:64px;border-radius:8px;background:var(--fy-soft);color:var(--fy-text);display:grid;place-items:center;font-weight:700;font-size:11px;flex:none;">${escHtml(getInitials(r.sales_name))}</div>`;
        return `
          <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:14px;background:var(--muted);min-width:0;">
            <span style="width:26px;text-align:center;font-size:15px;font-weight:800;flex:none;">${medal}</span>
            ${thumbHtml}
            <div style="min-width:0;flex:1;">
              <strong style="display:block;font-size:13px;line-height:1.35;word-break:break-word;">${escHtml(r.sales_name)} · ${escHtml(r.post_title)}</strong>
              <span style="display:block;font-size:11.5px;color:var(--muted-foreground);margin-top:2px;">${r.branch_id ? escHtml(r.branch_id) + ' · ' : ''}${escHtml(r.platform)} · L+C: ${r.lc.toLocaleString('id-ID')} · Spend: ${formatRupiah(r.spend)}</span>
            </div>
            <div style="text-align:right;flex:none;">
              <span class="fy-tag fy-tag-accent">${formatRupiah(r.calcCpe)}</span>
              <span style="display:block;font-size:10.5px;color:var(--muted-foreground);margin-top:2px;">CPE</span>
            </div>
          </div>
        `;
      }).join('');
    }
  }

  // 2. Top 4 Creative (Akumulasi Like + View + Komen terbanyak per Sales)
  const creativeWrap = document.getElementById('campaignTopCreatives');
  const bySales = {};
  rows.forEach((r) => {
    const key = String(r.sales_name || 'Unknown').trim();
    if (!bySales[key]) {
      bySales[key] = { sales_name: key, count: 0, likes: 0, views: 0, comments: 0, lvk: 0, leads: 0, spend: 0 };
    }
    const l = Number(r.likes || 0);
    const v = Number(r.views || 0);
    const c = Number(r.comments || 0);
    bySales[key].count += 1;
    bySales[key].likes += l;
    bySales[key].views += v;
    bySales[key].comments += c;
    bySales[key].lvk += (l + v + c);
    bySales[key].leads += Number(r.leads_count || 0);
    bySales[key].spend += Number(r.ad_spend || 0);
  });

  const top4Creatives = Object.values(bySales)
    .sort((a, b) => b.lvk - a.lvk || b.leads - a.leads)
    .slice(0, 4);

  if (creativeWrap) {
    if (top4Creatives.length === 0) {
      creativeWrap.innerHTML = `<p style="margin:6px 0;font-size:13px;color:var(--muted-foreground);">Belum ada data creative pada ${escHtml(monthLabel)}.</p>`;
    } else {
      creativeWrap.innerHTML = top4Creatives.map((cr, idx) => `
        <div style="display:flex;align-items:center;gap:12px;padding:11px 13px;border-radius:14px;background:var(--muted);min-width:0;">
          <div style="width:34px;height:34px;border-radius:50%;background:var(--fy-800);color:#fff;display:grid;place-items:center;font-weight:800;font-size:13px;flex:none;">#${idx + 1}</div>
          <div style="min-width:0;flex:1;">
            <strong style="display:block;font-size:14px;line-height:1.3;word-break:break-word;">${escHtml(cr.sales_name)}</strong>
            <span style="display:block;font-size:11.5px;color:var(--muted-foreground);margin-top:2px;">${cr.count} konten · ${cr.likes.toLocaleString('id-ID')} Like · ${cr.views.toLocaleString('id-ID')} View · ${cr.comments.toLocaleString('id-ID')} Komen · ${cr.leads} Leads</span>
          </div>
          <div style="text-align:right;flex:none;">
            <strong style="display:block;font-size:15px;color:var(--fy-text);">${cr.lvk.toLocaleString('id-ID')}</strong>
            <span style="font-size:10.5px;color:var(--muted-foreground);">Total L+V+K</span>
          </div>
        </div>
      `).join('');
    }
  }

  // 3. Campaign Content Table
  document.getElementById('lblCampaignTableSub').textContent = `Performa konten bulan ${monthLabel}`;
  document.getElementById('lblCampaignCountChip').textContent = `${rows.length} konten`;
  const tbody = document.getElementById('tbodyCampaigns');
  if (!tbody) return;

  if (rows.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;color:var(--muted-foreground);padding:34px;">Belum ada konten campaign pada ${escHtml(monthLabel)}. Klik <strong>+ Input Konten</strong> untuk menambahkan.</td></tr>`;
    return;
  }

  const canEdit = canCreateOrEditContent();
  tbody.innerHTML = rows.map((r) => {
    const likes = Number(r.likes || 0);
    const views = Number(r.views || 0);
    const comments = Number(r.comments || 0);
    const lvk = likes + views + comments;
    const lc = likes + comments;
    const spend = Number(r.ad_spend || 0);
    const cpe = lc > 0 ? (spend / lc) : 0;
    const thumb = r.thumbnail_url
      ? `<img src="${escHtml(r.thumbnail_url)}" alt="Reels Thumbnail" style="width:45px;height:80px;border-radius:10px;object-fit:cover;flex:none;border:1px solid var(--border);">`
      : `<div style="width:45px;height:80px;border-radius:10px;background:var(--fy-soft);color:var(--fy-text);display:grid;place-items:center;font-weight:700;font-size:11px;flex:none;">${escHtml(r.platform === 'TikTok' ? 'TT' : 'IG')}</div>`;
    const platBadge = r.platform === 'TikTok'
      ? `<span class="fy-tag" style="background:rgba(15,23,42,0.08);color:var(--foreground);">TikTok</span>`
      : `<span class="fy-tag fy-tag-accent">Instagram</span>`;

    return `
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:11px;min-width:230px;">
            ${thumb}
            <div style="min-width:0;">
              <strong style="display:block;font-size:13.5px;line-height:1.35;word-break:break-word;">${escHtml(r.post_title)}</strong>
              <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:3px;font-size:11.5px;color:var(--muted-foreground);">
                ${r.branch_id ? `<span class="fy-tag" style="background:var(--muted);color:var(--foreground);">${escHtml(r.nama_cabang || r.branch_id)}</span>` : ''}
                ${platBadge}
                <span>${escHtml(r.post_date)}</span>
                <a href="${escHtml(r.content_url)}" target="_blank" rel="noopener" style="color:var(--fy-text);font-weight:600;text-decoration:none;">Buka Konten ↗</a>
              </div>
            </div>
          </div>
        </td>
        <td><strong>${escHtml(r.sales_name)}</strong></td>
        <td>
          <strong style="font-size:14px;">${lvk.toLocaleString('id-ID')}</strong>
          <div style="font-size:11.5px;color:var(--muted-foreground);white-space:nowrap;">👍 ${likes.toLocaleString('id-ID')} · 👁 ${views.toLocaleString('id-ID')} · 💬 ${comments.toLocaleString('id-ID')}</div>
        </td>
        <td><strong style="color:var(--fy-text);">${Number(r.leads_count || 0).toLocaleString('id-ID')}</strong></td>
        <td style="white-space:nowrap;">${formatRupiah(spend)}</td>
        <td style="white-space:nowrap;"><strong>${formatRupiah(cpe)}</strong></td>
        <td>
          ${canEdit ? `
            <div style="display:flex;gap:6px;">
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openCampaignModal(${Number(r.id)})">Edit</button>
              <button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteCampaign(${Number(r.id)})">Hapus</button>
            </div>
          ` : '<span style="font-size:12px;color:var(--muted-foreground);">View only</span>'}
        </td>
      </tr>
    `;
  }).join('');
}

function updateCampaignCpePreview() {
  const likes = Math.max(0, Number(document.getElementById('inpCampLikes')?.value || 0));
  const comments = Math.max(0, Number(document.getElementById('inpCampComments')?.value || 0));
  const spend = Math.max(0, Number(document.getElementById('inpCampSpend')?.value || 0));
  const totalLc = likes + comments;
  const cpe = totalLc > 0 ? (spend / totalLc) : 0;
  const lblLvk = document.getElementById('lblCampLvkPreview');
  const lblCpe = document.getElementById('lblCampCpePreview');
  if (lblLvk) lblLvk.textContent = `Total Like + Comment: ${totalLc.toLocaleString('id-ID')}`;
  if (lblCpe) lblCpe.textContent = formatRupiah(cpe);
}

function openCampaignModal(id = 0) {
  if (!canCreateOrEditContent()) {
    sayToast('Your role does not have permission to edit campaign contents.', true);
    return;
  }
  const item = id > 0 ? (state.campaigns || []).find((c) => Number(c.id) === Number(id)) : null;
  document.getElementById('lblCampaignModalTitle').textContent = item ? '✏️ Edit Konten Campaign' : '⭐ Input Konten Campaign';
  document.getElementById('inpCampId').value = item ? item.id : 0;
  document.getElementById('inpCampDate').value = item ? item.post_date : `${state.campaignMonth}-${String(new Date().getDate()).padStart(2, '0')}`;
  document.getElementById('inpCampBranch').value = item ? (item.branch_id || '') : (state.branches[0]?.branch_id || '');
  document.getElementById('inpCampPlatform').value = item ? item.platform : 'Instagram';
  document.getElementById('inpCampSales').value = item ? item.sales_name : '';
  document.getElementById('inpCampTitle').value = item ? item.post_title : '';
  document.getElementById('inpCampUrl').value = item ? item.content_url : '';
  document.getElementById('inpCampThumb').value = item ? (item.thumbnail_url || '') : '';
  document.getElementById('inpCampLikes').value = item ? Number(item.likes || 0) : 0;
  document.getElementById('inpCampViews').value = item ? Number(item.views || 0) : 0;
  document.getElementById('inpCampComments').value = item ? Number(item.comments || 0) : 0;
  document.getElementById('inpCampLeads').value = item ? Number(item.leads_count || 0) : 0;
  document.getElementById('inpCampSpend').value = item ? Number(item.ad_spend || 0) : 0;
  document.getElementById('inpCampNotes').value = item ? (item.notes || '') : '';
  refreshThumbPreview('previewCampThumb', item ? item.thumbnail_url : '', 'TH');
  updateCampaignCpePreview();
  openModal('modalCampaign');
}

async function submitCampaignForm(e) {
  e.preventDefault();
  const btn = document.getElementById('btnSaveCampaign');
  if (btn) btn.disabled = true;
  try {
    const payload = {
      id: Number(document.getElementById('inpCampId').value || 0),
      post_date: document.getElementById('inpCampDate').value,
      branch_id: document.getElementById('inpCampBranch').value,
      platform: document.getElementById('inpCampPlatform').value,
      sales_name: document.getElementById('inpCampSales').value.trim(),
      post_title: document.getElementById('inpCampTitle').value.trim(),
      content_url: document.getElementById('inpCampUrl').value.trim(),
      thumbnail_url: document.getElementById('inpCampThumb').value.trim(),
      likes: Number(document.getElementById('inpCampLikes').value || 0),
      views: Number(document.getElementById('inpCampViews').value || 0),
      comments: Number(document.getElementById('inpCampComments').value || 0),
      leads_count: Number(document.getElementById('inpCampLeads').value || 0),
      ad_spend: Number(document.getElementById('inpCampSpend').value || 0),
      notes: document.getElementById('inpCampNotes').value.trim()
    };
    const res = await apiCall('save_campaign', payload);
    closeModal('modalCampaign');
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    if (btn) btn.disabled = false;
  }
}

async function deleteCampaign(id) {
  const ok = await askConfirm('Hapus Konten Campaign', 'Yakin ingin menghapus data performa konten ini?', 'Hapus');
  if (!ok) return;
  try {
    const res = await apiCall('delete_campaign', { id });
    sayToast(res.message);
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  }
}

function exportCampaignsCsv() {
  const ym = state.campaignMonth || new Date().toISOString().slice(0, 7);
  window.location.href = `api.php?action=export_campaigns_csv&month=${encodeURIComponent(ym)}`;
}

// ============================================================================
// 15. AUTO-FETCH STATISTIK AUTO-POST (IG & TIKTOK)
// ============================================================================

async function syncAutopostMetrics() {
  const btn = document.getElementById('btnSyncAutopostMetrics');
  if (btn) btn.disabled = true;
  try {
    const res = await apiCall('sync_autopost_metrics', {});
    sayToast(res.message || 'Statistik Auto-Post berhasil disinkronkan.');
    await loadBootstrapData();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    if (btn) btn.disabled = false;
  }
}

// ============================================================================
// 16. CONTENT CALENDAR VIEW (SCHEDULED POSTS + CONTENT HUB)
// ============================================================================

function stepCalendarMonth(delta) {
  const cur = state.calendarMonth || new Date().toISOString().slice(0, 7);
  const [y, m] = cur.split('-').map(Number);
  const dt = new Date(y, m - 1 + delta, 1);
  const nextYm = `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}`;
  setCalendarMonth(nextYm);
}

function setCalendarMonth(ym) {
  if (/^\d{4}-\d{2}$/.test(String(ym || ''))) {
    state.calendarMonth = ym;
    renderCalendarView();
  }
}

function renderCalendarView() {
  const grid = document.getElementById('calendarGrid');
  if (!grid) return;

  const ym = state.calendarMonth || new Date().toISOString().slice(0, 7);
  const monthInp = document.getElementById('inpCalendarMonth');
  if (monthInp && monthInp.value !== ym) monthInp.value = ym;

  const brSel = document.getElementById('selCalendarBranchFilter');
  if (brSel) {
    const prev = brSel.value;
    brSel.innerHTML = '<option value="">All Branches</option>' +
      (state.branches || []).map((b) => `<option value="${escHtml(b.branch_id)}">${escHtml(b.nama_cabang)} (${escHtml(b.branch_id)})</option>`).join('');
    brSel.value = prev;
  }
  const branchFilter = (brSel?.value || '').toUpperCase();

  const [year, month] = ym.split('-').map(Number);
  const firstDay = new Date(year, month - 1, 1);
  const daysInMonth = new Date(year, month, 0).getDate();
  const startOffset = (firstDay.getDay() + 6) % 7; // Mon=0 .. Sun=6

  const eventsByDate = {};
  const addEvent = (dateStr, ev) => {
    const key = String(dateStr || '').slice(0, 10);
    if (!key.startsWith(ym)) return;
    if (!eventsByDate[key]) eventsByDate[key] = [];
    eventsByDate[key].push(ev);
  };

  (state.scheduledPosts || []).forEach((p) => {
    if (branchFilter && String(p.branch_id || '').toUpperCase() !== branchFilter) return;
    const dStr = p.published_at || p.scheduled_at || p.created_at;
    addEvent(dStr, {
      kind: 'autopost',
      id: p.id,
      platform: p.platform || 'Instagram',
      status: p.status || 'Scheduled',
      title: p.post_title || p.brief_title || 'Auto Post',
      branch: p.branch_id || ''
    });
  });

  (state.contents || []).forEach((c) => {
    if (branchFilter && String(c.branch_id || '').toUpperCase() !== branchFilter) return;
    addEvent(c.tanggal_posting, {
      kind: 'brief',
      id: c.id,
      platform: c.platform_target || 'Brief',
      status: c.status || 'Draft',
      title: c.judul_konten || 'Content Brief',
      branch: c.branch_id || ''
    });
  });

  const dayHeaders = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
  let html = '<div style="display:grid;grid-template-columns:repeat(7,minmax(130px,1fr));gap:8px;">';
  dayHeaders.forEach((d) => {
    html += `<div style="font-size:12px;font-weight:700;color:var(--muted-foreground);padding:6px 8px;text-align:center;">${d}</div>`;
  });

  for (let i = 0; i < startOffset; i++) {
    html += '<div style="min-height:108px;border-radius:12px;background:var(--fy-soft);opacity:0.45;"></div>';
  }

  const todayStr = new Date().toISOString().slice(0, 10);
  for (let day = 1; day <= daysInMonth; day++) {
    const dateKey = `${ym}-${String(day).padStart(2, '0')}`;
    const items = eventsByDate[dateKey] || [];
    const isToday = dateKey === todayStr;

    html += `<div style="min-height:112px;border:1px solid ${isToday ? 'var(--fy-text)' : 'var(--border)'};border-radius:12px;padding:8px;display:flex;flex-direction:column;gap:5px;background:var(--card);">`;
    html += `<div style="display:flex;justify-content:space-between;align-items:center;">
      <strong style="font-size:12.5px;${isToday ? 'color:var(--fy-text);' : ''}">${day}</strong>
      ${items.length ? `<span style="font-size:10.5px;color:var(--muted-foreground);">${items.length} item</span>` : ''}
    </div>`;

    items.slice(0, 4).forEach((ev) => {
      let bg = 'var(--fy-soft)';
      let color = 'var(--fy-text)';
      if (ev.kind === 'autopost') {
        if (ev.status === 'Published') {
          bg = 'var(--fy-green-bg, #dcfce7)';
          color = 'var(--fy-green, #166534)';
        } else if (ev.status === 'Failed') {
          bg = 'var(--fy-rose-bg)';
          color = 'var(--fy-rose)';
        } else {
          bg = 'var(--fy-amber-bg)';
          color = 'var(--fy-amber)';
        }
      }
      const icon = ev.kind === 'autopost' ? (ev.platform === 'TikTok' ? ttIconHtml(11) : igIconHtml(11)) : '📝';
      const clickHandler = ev.kind === 'autopost' ? `openAutopostModal(${Number(ev.id)})` : `openContentModal(${Number(ev.id)})`;
      html += `<button type="button" onclick="${clickHandler}" title="${escHtml(ev.title)}" style="text-align:left;border:none;border-radius:8px;padding:4px 6px;font-size:11px;line-height:1.25;background:${bg};color:${color};cursor:pointer;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
        ${icon} ${escHtml(ev.branch ? ev.branch + ': ' : '')}${escHtml(ev.title)}
      </button>`;
    });

    if (items.length > 4) {
      html += `<span style="font-size:10.5px;color:var(--muted-foreground);">+${items.length - 4} lainnya</span>`;
    }
    html += '</div>';
  }
  html += '</div>';
  grid.innerHTML = html;
}

// ============================================================================
// 17. WORKSPACE USER ACTIVITY AUDIT LOG
// ============================================================================

async function loadAuditLogs() {
  const tbody = document.getElementById('auditLogTableBody');
  if (tbody) {
    tbody.innerHTML = '<tr><td colspan="6" style="padding:18px;text-align:center;color:var(--muted-foreground);">Memuat log aktivitas...</td></tr>';
  }
  try {
    const res = await apiCall('get_audit_logs&limit=200');
    state.auditLogs = res.logs || [];
    renderAuditLogView();
  } catch (err) {
    if (tbody) {
      tbody.innerHTML = `<tr><td colspan="6" style="padding:18px;text-align:center;color:var(--fy-rose);">${escHtml(err.message)}</td></tr>`;
    }
  }
}

function renderAuditLogView() {
  const tbody = document.getElementById('auditLogTableBody');
  if (!tbody) return;
  const q = (document.getElementById('inpAuditLogSearch')?.value || '').trim().toLowerCase();
  const rows = (state.auditLogs || []).filter((r) => {
    if (!q) return true;
    const hay = `${r.user_name || ''} ${r.user_email || ''} ${r.user_role || ''} ${r.action || ''} ${r.summary || ''} ${r.ip_address || ''}`.toLowerCase();
    return hay.includes(q);
  });

  if (rows.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" style="padding:20px;text-align:center;color:var(--muted-foreground);">Belum ada catatan aktivitas yang cocok.</td></tr>';
    return;
  }

  tbody.innerHTML = rows.map((r) => `
    <tr style="border-bottom:1px solid var(--border);">
      <td style="padding:9px 8px;white-space:nowrap;font-size:12px;color:var(--muted-foreground);">${escHtml(r.created_at || '')}</td>
      <td style="padding:9px 8px;">
        <strong>${escHtml(r.user_name || 'System')}</strong>
        <div style="font-size:11px;color:var(--muted-foreground);">${escHtml(r.user_email || '')}</div>
      </td>
      <td style="padding:9px 8px;"><span class="fy-meta-chip">${escHtml(r.user_role || '-')}</span></td>
      <td style="padding:9px 8px;"><span class="fy-tag fy-tag-accent">${escHtml(r.action || '')}</span></td>
      <td style="padding:9px 8px;">${escHtml(r.summary || r.entity_type || '-')}</td>
      <td style="padding:9px 8px;font-size:12px;color:var(--muted-foreground);white-space:nowrap;">${escHtml(r.ip_address || '-')}</td>
    </tr>
  `).join('');
}

// ============================================================================
// 18. CAMPAIGN EXTERNAL REPORT SHARE LINKS (NO-LOGIN + PASSWORD + EXPIRY)
// ============================================================================

function openCampaignShareModal() {
  const ym = state.campaignMonth || new Date().toISOString().slice(0, 7);
  const mInp = document.getElementById('inpCampShareMonth');
  const tInp = document.getElementById('inpCampShareTitle');
  const pwInp = document.getElementById('inpCampSharePw');
  if (mInp) mInp.value = ym;
  if (tInp) tInp.value = `Laporan Performa Campaign ${ym}`;
  if (pwInp) pwInp.value = '';

  const brandSel = document.getElementById('selCampShareBrand');
  if (brandSel) {
    const brands = Array.from(new Set((state.branches || []).map((b) => b.brand).filter(Boolean)));
    brandSel.innerHTML = '<option value="">Semua Brand</option>' + brands.map((b) => `<option value="${escHtml(b)}">${escHtml(b)}</option>`).join('');
  }
  const brSel = document.getElementById('selCampShareBranch');
  if (brSel) {
    brSel.innerHTML = '<option value="">Semua Cabang</option>' +
      (state.branches || []).map((b) => `<option value="${escHtml(b.branch_id)}">${escHtml(b.nama_cabang)} (${escHtml(b.branch_id)})</option>`).join('');
  }

  renderCampaignShareLinks();
  openModal('modalCampaignShare');
}

async function submitCampaignShare(e) {
  e.preventDefault();
  const btn = document.getElementById('btnCreateCampShare');
  if (btn) btn.disabled = true;
  try {
    const res = await apiCall('create_campaign_share_link', {
      title: document.getElementById('inpCampShareTitle').value.trim(),
      month_key: document.getElementById('inpCampShareMonth').value,
      brand: document.getElementById('selCampShareBrand').value,
      branch_id: document.getElementById('selCampShareBranch').value,
      password: document.getElementById('inpCampSharePw').value,
      expiry_preset: document.getElementById('selCampShareExpiry').value,
      custom_expires_at: document.getElementById('inpCampShareCustomExp')?.value || ''
    });
    sayToast(res.message || 'Link laporan dibuat!');
    if (res.share_url && navigator.clipboard) {
      navigator.clipboard.writeText(res.share_url).catch(() => {});
    }
    await loadBootstrapData();
    renderCampaignShareLinks();
  } catch (err) {
    sayToast(err.message, true);
  } finally {
    if (btn) btn.disabled = false;
  }
}

function renderCampaignShareLinks() {
  const wrap = document.getElementById('campaignShareLinksList');
  if (!wrap) return;
  const links = state.campaignShareLinks || [];
  if (links.length === 0) {
    wrap.innerHTML = '<p style="margin:0;font-size:13px;color:var(--muted-foreground);">Belum ada link laporan eksternal yang dibuat.</p>';
    return;
  }

  const base = state.campaignReportBaseUrl || 'campaign_report.php?t=';
  wrap.innerHTML = links.map((l) => {
    const fullUrl = base + encodeURIComponent(l.share_token || '');
    const revoked = Number(l.is_revoked || 0) === 1;
    const hasPw = Number(l.has_password || 0) === 1;
    const expTxt = l.expires_at ? `Exp: ${escHtml(l.expires_at)}` : 'Tanpa batas waktu';
    return `
      <div style="border:1px solid var(--border);border-radius:12px;padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;${revoked ? 'opacity:0.55;' : ''}">
        <div style="min-width:0;flex:1;">
          <div style="font-weight:700;font-size:13px;">
            ${escHtml(l.title || '')}
            ${hasPw ? '<span class="fy-meta-chip" style="margin-left:6px;">🔒 Password</span>' : ''}
            ${revoked ? '<span class="fy-tag" style="margin-left:6px;background:var(--fy-rose-bg);color:var(--fy-rose);">Nonaktif</span>' : ''}
          </div>
          <div style="font-size:11.5px;color:var(--muted-foreground);margin-top:2px;">
            Periode: ${escHtml(l.month_key || '')}
            ${l.brand ? ' · Brand: ' + escHtml(l.brand) : ''}
            ${l.branch_id ? ' · Cabang: ' + escHtml(l.branch_id) : ''}
            · ${expTxt} · ${Number(l.access_count || 0)}x dibuka
          </div>
        </div>
        <div style="display:flex;gap:6px;flex:none;">
          ${!revoked ? `<button type="button" class="fy-btn-pill fy-ghost" style="height:32px;padding:0 10px;font-size:12px;" onclick="copyCampaignReportUrl('${escHtml(fullUrl)}')">📋 Copy</button>` : ''}
          ${!revoked ? `<a href="${escHtml(fullUrl)}" target="_blank" rel="noopener" class="fy-btn-pill fy-ghost" style="height:32px;padding:0 10px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;">↗ Buka</a>` : ''}
          ${!revoked ? `<button type="button" class="fy-btn-pill fy-ghost" style="height:32px;padding:0 10px;font-size:12px;color:var(--fy-rose);" onclick="revokeCampaignShareLink(${Number(l.id)})">Nonaktifkan</button>` : ''}
          <button type="button" class="fy-btn-pill fy-ghost" style="height:32px;padding:0 10px;font-size:12px;" onclick="deleteCampaignShareLink(${Number(l.id)})">🗑️</button>
        </div>
      </div>
    `;
  }).join('');
}

function copyCampaignReportUrl(url) {
  if (navigator.clipboard) {
    navigator.clipboard.writeText(url).then(() => sayToast('Link laporan disalin ke clipboard!')).catch(() => sayToast(url));
  } else {
    sayToast(url);
  }
}

async function revokeCampaignShareLink(id) {
  try {
    const res = await apiCall('revoke_campaign_share_link', { id });
    sayToast(res.message);
    await loadBootstrapData();
    renderCampaignShareLinks();
  } catch (err) {
    sayToast(err.message, true);
  }
}

async function deleteCampaignShareLink(id) {
  try {
    const res = await apiCall('delete_campaign_share_link', { id });
    sayToast(res.message);
    await loadBootstrapData();
    renderCampaignShareLinks();
  } catch (err) {
    sayToast(err.message, true);
  }
}
