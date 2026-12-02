<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Env.php';
require_once __DIR__ . '/app/MasterDatabase.php';
require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/TenantManager.php';
require_once __DIR__ . '/app/Auth.php';

\App\Auth::startSession();
if (!\App\Auth::isLoggedIn()) {
    $showLanding = \App\MasterDatabase::getSetting('PUBLIC_LANDING_ENABLED', '0') === '1';
    header('Location: ' . ($showLanding ? 'landing.php' : 'login.php'));
    exit;
}

try {
    \App\TenantManager::bootSessionTenant();
} catch (\Throwable $licenseErr) {
    \App\Auth::logout();
    header('Location: login.php?license_error=' . rawurlencode($licenseErr->getMessage()));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Branchly — AI Multi-Brand &amp; Branch Hub</title>
  <script>
    (function () {
      try {
        if (localStorage.getItem('branchly_theme') === 'dark') {
          document.documentElement.classList.add('fy-dark-html');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=8.0">
</head>
<body>

<div class="fy-root" id="fyRoot">
  <div class="fy-shell">

    <!-- ===================================================================
         LEFT FLOATING SIDEBAR ISLAND (rounded-[26px])
         =================================================================== -->
    <aside class="fy-sidebar fy-scroll" aria-label="Primary Navigation">
      <div class="fy-logo-row" style="cursor:pointer;" onclick="openQuickRenameModal()" title="Click to customize Application Name & Logo">
        <div id="sidebarAppLogoWrap" style="width:40px;height:40px;border-radius:11px;display:grid;place-items:center;overflow:hidden;flex:none;">
          <svg viewBox="0 0 32 32" width="38" height="38" fill="none" stroke="currentColor" stroke-width="3.1" stroke-linecap="round" stroke-linejoin="round" style="color:var(--fy-mark);" aria-hidden="true">
            <rect x="3.5" y="3.5" width="25" height="25" rx="8.5" />
            <path d="M16 23.5v-9" />
            <path d="M16 16c0-4.2 2.9-6.9 7-6.9 0 4.2-2.9 6.9-7 6.9Z" />
            <path d="M16 19c0-3.3-2.3-5.4-5.6-5.4 0 3.3 2.3 5.4 5.6 5.4Z" />
          </svg>
        </div>
        <div style="min-width:0;flex:1;">
          <div style="display:flex;align-items:center;gap:6px;">
            <span id="lblSidebarWorkspace" style="display:block;font-size:20px;font-weight:700;letter-spacing:-0.03em;line-height:1.15;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Branchly</span>
            <span style="font-size:11px;color:var(--fy-faint);" title="Edit App Name">✎</span>
          </div>
          <span id="lblSidebarTagline" style="display:block;font-size:11.5px;color:var(--fy-faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Content &amp; Web Hub</span>
        </div>
      </div>

      <div class="fy-nav-wrap" id="sidebarNavWrap">
        <span class="fy-rail-indicator" id="sidebarRailIndicator" aria-hidden="true"></span>

        <p class="fy-nav-group-label">Workspace</p>
        <ul class="fy-nav-list">
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in active" data-view="dashboard" onclick="switchView('dashboard')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
              <span>Dashboard</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="content" onclick="switchView('content')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
              <span>Content Hub</span>
              <span class="fy-nav-count" id="navQueueBadge">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="autopost" onclick="switchView('autopost')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
              <span>Auto Post</span>
              <span id="navCountAutopost" style="margin-left:auto;font-size:12px;color:var(--fy-faint);">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="assets" onclick="switchView('assets')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
              <span>Asset Bank</span>
              <span id="navCountAssets" style="margin-left:auto;font-size:12px;color:var(--fy-faint);">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="insights" onclick="switchView('insights')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
              <span>Insights</span>
              <span id="navCountInsights" style="margin-left:auto;font-size:12px;color:var(--fy-faint);">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="audit" onclick="switchView('audit')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
              <span>Website Audit</span>
            </button>
          </li>
        </ul>

        <p class="fy-nav-group-label" style="margin-top:18px;">Admin Dashboard</p>
        <ul class="fy-nav-list">
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="guidelines" onclick="switchView('guidelines')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
              <span>Brands</span>
              <span id="navCountBrands" style="margin-left:auto;font-size:12px;color:var(--fy-faint);">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="branches" onclick="switchView('branches')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
              <span>Branches</span>
              <span id="navCountBranches" style="margin-left:auto;font-size:12px;color:var(--fy-faint);">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="users" onclick="switchView('users')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              <span>Users &amp; Access</span>
              <span id="navCountUsers" style="margin-left:auto;font-size:12px;color:var(--fy-faint);">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="settings" onclick="switchView('settings')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
              <span>App Settings</span>
            </button>
          </li>
        </ul>
      </div>

      <!-- FERNLY SWIRL SIDEBAR CARD -->
      <div class="fy-swirl" style="margin:auto 18px 0;border-radius:20px;padding:18px 16px 16px;">
        <span style="display:grid;width:28px;height:28px;place-items:center;border-radius:50%;background:#eef6f1;color:#071a10;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
        </span>
        <p style="margin:12px 0 0;font-size:18px;font-weight:600;line-height:1.2;letter-spacing:-0.02em;">AI Content Queue</p>
        <p style="margin:6px 0 0;font-size:12px;color:#b9d4c3;" id="sidebarSwirlSub">0 queued · 0% shipped</p>
        <div style="margin-top:12px;height:6px;overflow:hidden;border-radius:999px;background:rgb(238 246 241 / 0.18);">
          <div id="sidebarSprintBar" style="height:100%;width:0%;border-radius:999px;background:#eef6f1;transition:width 0.8s var(--e-out);"></div>
        </div>
        <button type="button" onclick="runGenerateQueue()" style="margin-top:16px;width:100%;border:none;border-radius:999px;background:var(--fy-800);color:#eef6f1;padding:10px;font-family:inherit;font-size:13.5px;font-weight:600;cursor:pointer;transition:background 0.2s ease;">
          Run AI Queue
        </button>
      </div>
    </aside>

    <!-- ===================================================================
         MAIN COLUMN (FLOATING PILL HEADER + FLOATING BOARD)
         =================================================================== -->
    <div class="fy-main-col">

      <!-- FLOATING PILL TOPBAR -->
      <header class="fy-topbar">
        <form role="search" class="fy-search-wrap" onsubmit="event.preventDefault()">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input
            type="search"
            id="globalSearchInput"
            class="fy-search-input"
            autocomplete="off"
            placeholder="Search titles, pillars, funnels, branches... (press /)"
            oninput="handleGlobalSearch(this.value)"
          >
        </form>

        <div style="margin-left:auto;display:flex;align-items:center;gap:10px;">
          <button type="button" class="fy-chip fy-focus" onclick="openQuickRenameModal()" title="Edit Custom Application Name & Logo" style="display:none;" id="btnTopRenameApp">
            <span>✎ Rename App</span>
          </button>
          <style>@media(min-width:900px){#btnTopRenameApp{display:inline-flex!important;}}</style>

          <button type="button" class="fy-circle-btn fy-focus" onclick="toggleTheme()" aria-label="Toggle Light or Dark Theme" title="Switch Theme">
            <svg id="iconSun" style="display:none;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="5"/><path d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72 1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
            <svg id="iconMoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
          </button>

          <div style="position:relative;">
            <button type="button" id="btnTrayBell" class="fy-circle-btn fy-focus" onclick="toggleStatusTray()" aria-label="System & AI Status">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
              <span id="bellDot" style="position:absolute;right:12px;top:11px;width:8px;height:8px;border-radius:50%;background:var(--fy-rose);box-shadow:0 0 0 2px var(--card);"></span>
            </button>

            <div class="fy-tray-popover" id="statusTrayPopover" role="dialog" aria-label="Workspace & AI Status">
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                <strong style="font-size:15px;">System &amp; AI Status</strong>
                <button type="button" onclick="switchView('settings');switchSettingsTab('ai');toggleStatusTray(false);" style="border:none;background:none;color:var(--fy-text);font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;">Configure AI →</button>
              </div>
              <div id="trayStatusItems" style="display:grid;gap:8px;"></div>
            </div>
          </div>

          <!-- Active User Pill & Session Role Switcher -->
          <div style="position:relative;">
            <button type="button" id="btnUserPill" onclick="toggleUserSwitcher()" class="fy-focus" style="appearance:none;border:none;background:var(--card);display:flex;align-items:center;gap:10px;border-radius:999px;padding:4px 12px 4px 4px;cursor:pointer;text-align:left;box-shadow:var(--fy-shadow);">
              <span class="fy-user-photo" id="topbarUserAvatar" style="width:38px;height:38px;background:#f4c9b4;font-size:13px;box-shadow:none;">AM</span>
              <span style="display:none;" id="topbarProfileMeta">
                <strong id="lblTopbarUserName" style="display:block;font-size:13.5px;line-height:1.2;color:var(--foreground);max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Alex Morgan</strong>
                <span style="display:block;font-size:11.5px;color:var(--fy-text);font-weight:600;" id="lblTopbarUserRole">Super Admin</span>
              </span>
            </button>

            <div class="fy-tray-popover" id="userSwitcherPopover" role="dialog" aria-label="Account & Session">
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                <strong style="font-size:14.5px;">Account &amp; Session</strong>
                <button type="button" onclick="switchView('users');toggleUserSwitcher(false);" style="border:none;background:none;color:var(--fy-text);font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;">Manage Users →</button>
              </div>
              <div id="userSwitcherWrap">
                <p style="margin:0 0 8px;font-size:12px;color:var(--muted-foreground);">Super Admin Role Preview Switcher:</p>
                <div id="userSwitcherList" style="display:grid;gap:6px;max-height:220px;overflow-y:auto;margin-bottom:10px;"></div>
              </div>
              <div style="display:flex;gap:8px;padding-top:10px;border-top:1px solid var(--border);">
                <button type="button" class="fy-btn-sm fy-ghost" style="flex:1;justify-content:center;" onclick="openChangePasswordModal()">🔑 Password</button>
                <a href="login.php?logout=1" class="fy-btn-sm" style="flex:1;justify-content:center;text-decoration:none;background:var(--fy-rose-bg);color:var(--fy-rose);display:inline-flex;align-items:center;">🚪 Sign Out</a>
              </div>
            </div>
          </div>
        </div>
      </header>
      <style>@media(min-width:1180px){#topbarProfileMeta{display:block!important;}}</style>

      <!-- =================================================================
           FLOATING MAIN BOARD (rounded-[26px])
           ================================================================= -->
      <main class="fy-board fy-scroll" id="mainBoard">

        <!-- ===============================================================
             VIEW 1: DASHBOARD (FERNLY 12-COL BENTO GRID)
             =============================================================== -->
        <div id="view-dashboard" class="fy-view-pane active">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Dashboard">Dashboard</h1>
              <p class="fy-view-sub" id="lblDashboardSub">Everything your brands and branches are shipping, in one calm place.</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
              <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openContentModal()">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>New Brief</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-magnetic fy-focus" onclick="switchView('insights')">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                <span>Monthly Insights</span>
              </button>
            </div>
          </div>

          <div class="fy-grid">
            <article class="fy-card fy-hero fy-lift" style="grid-area:s1;--stagger:0;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">Total Briefs</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="switchView('content')" aria-label="Open Content Hub">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;" id="statTotal">0</p>
              <p style="margin:0;font-size:12.5px;color:#b9e6cb;display:flex;align-items:center;gap:7px;">
                <span style="display:inline-flex;align-items:center;padding:1px 6px;border-radius:5px;font-size:10.5px;box-shadow:inset 0 0 0 1px currentColor;" id="statTotalBranchesTag">0 Branches</span>
                <span id="statTotalBrandsSub">Across active brands</span>
              </p>
            </article>

            <article class="fy-card fy-lift" style="grid-area:s2;--stagger:1;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">Shipped &amp; Ready</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="filterAndOpenContent('all')" aria-label="View Approved Content">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;" id="statEnded">0</p>
              <p style="margin:0;font-size:12.5px;color:var(--muted-foreground);">Approved &amp; Published posts</p>
            </article>

            <article class="fy-card fy-lift" style="grid-area:s3;--stagger:2;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">AI Drafts</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="filterAndOpenContent('all')" aria-label="Review Drafts">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;" id="statRunning">0</p>
              <p style="margin:0;font-size:12.5px;color:var(--muted-foreground);">IG Captions &amp; TikTok scripts ready</p>
            </article>

            <article class="fy-card fy-lift" style="grid-area:s4;--stagger:3;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">Queued for AI</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="filterAndOpenContent('Generate')" aria-label="Open AI Queue">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;" id="statPending">0</p>
              <p style="margin:0;font-size:12.5px;color:var(--fy-text);font-weight:500;">Awaiting Gemini generation</p>
            </article>

            <section class="fy-card" id="barsCardEl" style="grid-area:an;--stagger:4;display:flex;flex-direction:column;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <h2 class="fy-card-h2">Branch Content Volume</h2>
                <span style="font-size:12px;color:var(--fy-faint);" id="lblBarsLocationsCount">Active Branches</span>
              </div>
              <ol id="branchBarsList" style="list-style:none;padding:0;margin:22px 0 0;display:grid;min-height:168px;flex:1;gap:10px;"></ol>
              <div id="barsTooltip" class="fy-stem" style="pointer-events:none;position:absolute;left:0;top:0;z-index:4;white-space:nowrap;border-radius:7px;background:var(--card);padding:3px 9px;font-size:11.5px;font-weight:700;box-shadow:0 0 0 1px var(--border),0 6px 16px -8px rgb(19 26 21 / 0.35);transition:transform 0.38s var(--e-out),opacity 0.25s ease;opacity:0;"></div>
            </section>

            <section class="fy-card" style="grid-area:re;--stagger:5;display:flex;flex-direction:column;">
              <h2 class="fy-card-h2">Up Next in Queue</h2>
              <p id="spotlightQueueTitle" style="margin:18px 0 0;font-size:20px;font-weight:600;line-height:1.22;letter-spacing:-0.025em;color:var(--fy-text);">Loading queue...</p>
              <p id="spotlightQueueMeta" style="margin:8px 0 20px;font-size:13.5px;color:var(--muted-foreground);">Scheduled campaign</p>
              <button type="button" id="btnDashRunQueue" onclick="runGenerateQueue()" class="fy-btn-pill fy-primary fy-focus" style="margin-top:auto;width:100%;">
                <span id="dashQueueDot" style="display:none;width:9px;height:9px;border-radius:50%;background:#fff;animation:fyPulseLive 0.7s infinite alternate;"></span>
                <span id="lblDashRunQueue">⚡ Run AI Queue Now</span>
              </button>
            </section>

            <div class="fy-side">
              <section class="fy-card fy-grow" style="grid-area:pr;--stagger:6;display:flex;flex-direction:column;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                  <h2 class="fy-card-h2">Branches</h2>
                  <button type="button" class="fy-chip fy-focus" onclick="switchView('branches')">Manage</button>
                </div>
                <ul id="dashBranchList" class="fy-scroll" style="list-style:none;padding:0 4px 0 0;margin:16px 0 0;display:grid;gap:14px;max-height:244px;overflow-y:auto;"></ul>
              </section>

              <section class="fy-swirl" style="grid-area:tr;min-height:200px;display:flex;flex-direction:column;border-radius:20px;padding:20px;box-shadow:var(--fy-shadow);">
                <div style="display:flex;align-items:center;justify-content:space-between;">
                  <h2 style="margin:0;font-size:18px;font-weight:500;letter-spacing:-0.02em;">AI Session Timer</h2>
                  <span style="font-size:11.5px;color:#b9d4c3;" id="swirlModelTag">gemini-2.5-flash</span>
                </div>
                <p id="swirlTimerDisplay" style="margin:auto 0 0;padding-top:12px;text-align:center;font-size:40px;font-weight:600;letter-spacing:-0.02em;">00:00:00</p>
                <div style="margin-top:14px;display:flex;justify-content:center;gap:14px;">
                  <button type="button" onclick="runGenerateQueue()" aria-label="Run AI Queue" title="Run AI Queue" style="width:50px;height:50px;border-radius:50%;border:none;background:#f1f8f3;color:var(--fy-950);display:grid;place-items:center;cursor:pointer;transition:transform 0.2s var(--e-out);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                  </button>
                  <button type="button" onclick="switchView('settings');switchSettingsTab('ai');" aria-label="AI Model Settings" title="Gemini API & Model Settings" style="width:50px;height:50px;border-radius:50%;border:none;background:rgb(241 248 243 / 0.16);color:#f1f8f3;display:grid;place-items:center;cursor:pointer;transition:transform 0.2s var(--e-out);">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                  </button>
                </div>
              </section>
            </div>

            <section class="fy-card" style="grid-area:tm;--stagger:7;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <h2 class="fy-card-h2">Team &amp; Access Roles</h2>
                <button type="button" class="fy-chip fy-focus" onclick="switchView('users')">Manage Users</button>
              </div>
              <ul id="dashUsersList" style="list-style:none;padding:0;margin:16px 0 0;display:grid;gap:12px;"></ul>
            </section>

            <section class="fy-card" style="grid-area:pg;--stagger:8;display:flex;flex-direction:column;">
              <h2 class="fy-card-h2">Pipeline Progress</h2>
              <div style="position:relative;margin:12px auto 0;width:100%;max-width:290px;flex:1;display:grid;place-items:end;">
                <svg viewBox="0 0 260 142" style="width:100%;height:auto;overflow:visible;" aria-hidden="true">
                  <defs>
                    <pattern id="fyGaugeHatch" patternUnits="userSpaceOnUse" width="8" height="8">
                      <rect width="8" height="8" style="fill:var(--card)" />
                      <path d="M-2 2l4-4M0 8l8-8M6 10l4-4" style="stroke:var(--fy-hatch);stroke-width:2;" />
                    </pattern>
                  </defs>
                  <path d="M32 120a98 98 0 0 1 196 0" pathLength="100" fill="none" stroke-width="44" stroke-linecap="round" style="stroke:var(--muted);" />
                  <path id="gaugeArcPending" d="M32 120a98 98 0 0 1 196 0" pathLength="100" fill="none" stroke-width="44" stroke-linecap="round" style="stroke:url(#fyGaugeHatch);transition:stroke-dasharray 1.1s var(--e-inout),stroke-dashoffset 1.1s var(--e-inout);" stroke-dasharray="0 100" />
                  <path id="gaugeArcDraft" d="M32 120a98 98 0 0 1 196 0" pathLength="100" fill="none" stroke-width="44" stroke-linecap="round" style="stroke:var(--fy-strong);transition:stroke-dasharray 1.1s var(--e-inout),stroke-dashoffset 1.1s var(--e-inout);" stroke-dasharray="0 100" />
                  <path id="gaugeArcDone" d="M32 120a98 98 0 0 1 196 0" pathLength="100" fill="none" stroke-width="44" stroke-linecap="round" style="stroke:var(--fy-700);transition:stroke-dasharray 1.1s var(--e-inout),stroke-dashoffset 1.1s var(--e-inout);" stroke-dasharray="0 100" />
                </svg>
                <p style="position:absolute;inset-inline:0;bottom:0;margin:0;display:grid;justify-items:center;">
                  <span id="gaugePctText" style="font-size:44px;font-weight:600;line-height:1;letter-spacing:-0.05em;">0%</span>
                  <span style="margin-top:4px;font-size:13px;color:var(--muted-foreground);">Content Generated</span>
                </p>
              </div>
              <ul style="list-style:none;padding:0;margin:20px 0 0;display:flex;flex-wrap:wrap;justify-content:center;gap:8px 16px;font-size:13px;color:var(--muted-foreground);">
                <li style="display:inline-flex;align-items:center;gap:8px;"><span style="width:14px;height:14px;border-radius:50%;background:var(--fy-700);"></span>Shipped</li>
                <li style="display:inline-flex;align-items:center;gap:8px;"><span style="width:14px;height:14px;border-radius:50%;background:var(--fy-strong);"></span>AI Draft</li>
                <li style="display:inline-flex;align-items:center;gap:8px;"><span class="fy-sw-hatch" style="width:14px;height:14px;border-radius:50%;"></span>Queued</li>
              </ul>
            </section>
          </div>
        </div>

        <!-- ===============================================================
             VIEW 2: CONTENT HUB (WITH TITLE, PILLAR, FUNNEL, HASHTAGS)
             =============================================================== -->
        <div id="view-content" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Content Hub">Content Hub</h1>
              <p class="fy-view-sub">Plan by Content Title, Content Pillar, Funnel Stage &amp; Hashtags — then generate IG &amp; TikTok copy with AI.</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
              <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openContentModal()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>New Brief</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-magnetic fy-focus" onclick="runGenerateQueue()">
                <span>⚡ Run Queue (<span id="lblContentQueueCount">0</span>)</span>
              </button>
              <a href="api.php?action=export_csv" class="fy-btn-pill fy-ghost fy-focus">Export CSV</a>
            </div>
          </div>

          <div style="margin-bottom:16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
            <div class="fy-seg-group fy-noscroll" id="dynamicBrandFilterBar" role="group" aria-label="Filter by Brand or Queue"></div>

            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <select id="selBranchFilter" class="fy-input" style="height:40px;width:auto;border-radius:999px;background:var(--card);border:none;box-shadow:var(--fy-shadow);padding:0 16px;" onchange="renderContentHub()">
                <option value="">All Branches</option>
              </select>

              <div class="fy-seg-group fy-noscroll" role="group" aria-label="Display Mode">
                <button type="button" class="fy-seg-btn active" id="btnModeKanban" onclick="setContentDisplayMode('kanban')">Kanban</button>
                <button type="button" class="fy-seg-btn" id="btnModeTable" onclick="setContentDisplayMode('table')">Table</button>
              </div>
            </div>
          </div>

          <div id="queueBanner" class="fy-card" style="display:none;margin-bottom:16px;padding:14px 20px;align-items:center;justify-content:space-between;gap:16px;background:var(--fy-soft);">
            <div>
              <strong id="lblQueueTitle">Processing AI queue...</strong>
              <div id="lblQueueSub" style="font-size:12.5px;color:var(--muted-foreground);">Connecting to Gemini API</div>
            </div>
            <div style="flex:1;max-width:340px;height:8px;border-radius:999px;background:var(--border);overflow:hidden;">
              <div id="barQueueFill" style="height:100%;width:0%;border-radius:999px;background:var(--fy-700);transition:width 0.35s var(--e-out);"></div>
            </div>
          </div>

          <div id="contentKanbanWrap" class="fy-kanban fy-scroll"></div>

          <div id="contentTableWrap" class="fy-card" style="display:none;padding:0;overflow:hidden;">
            <div class="fy-table-wrap">
              <table class="fy-table">
                <thead>
                  <tr>
                    <th style="width:36px;"><input type="checkbox" id="chkAllTable" onchange="toggleSelectAll(this.checked)" style="accent-color:var(--fy-700);"></th>
                    <th>Schedule &amp; Branch</th>
                    <th>Title, Pillar, Funnel &amp; Hashtags</th>
                    <th>CTA &amp; Auto-UTM</th>
                    <th>IG Caption (Separate)</th>
                    <th>TikTok Script (Separate)</th>
                    <th>Stage</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="tbodyContentRows"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ===============================================================
             VIEW 3: INSIGHTS (1-MONTH ANALYTICS PER PLATFORM + CHARTS + MANUAL/AI)
             =============================================================== -->
        <div id="view-insights" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Insights">Insights</h1>
              <p class="fy-view-sub">1-Month published content analytics across Instagram &amp; TikTok — enter manually or auto-populate with AI.</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
              <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openInsightModal()">
                <span>✍️ + Log Post Metrics</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-magnetic fy-focus" onclick="openAiInsightsModal()">
                <span>✨ AI Auto-Fill / Import</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" id="btnAiMonthlySummary" onclick="runAiMonthlySummary()">
                <span>🧠 AI Monthly Summary</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" onclick="exportMonthlyInsightsCsv()">
                <span>Export CSV</span>
              </button>
            </div>
          </div>

          <!-- Month Picker & Platform / Branch Filter Bar -->
          <div style="margin-bottom:16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
              <div style="display:inline-flex;align-items:center;gap:6px;background:var(--card);padding:4px 8px;border-radius:999px;box-shadow:var(--fy-shadow);">
                <button type="button" class="fy-circle-btn" style="width:32px;height:32px;background:var(--muted);" onclick="stepInsightsMonth(-1)" title="Previous Month">◀</button>
                <input type="month" id="inpInsightsMonth" class="fy-input" style="height:34px;width:auto;border:none;background:transparent;padding:0 8px;font-weight:700;" onchange="renderInsightsView()">
                <button type="button" class="fy-circle-btn" style="width:32px;height:32px;background:var(--muted);" onclick="stepInsightsMonth(1)" title="Next Month">▶</button>
              </div>

              <div class="fy-seg-group fy-noscroll" role="group" aria-label="Platform Filter">
                <button type="button" class="fy-seg-btn active" data-pfilter="all" onclick="setInsightsPlatformFilter('all')">All Platforms</button>
                <button type="button" class="fy-seg-btn" data-pfilter="Instagram" onclick="setInsightsPlatformFilter('Instagram')">📸 Instagram</button>
                <button type="button" class="fy-seg-btn" data-pfilter="TikTok" onclick="setInsightsPlatformFilter('TikTok')">🎬 TikTok</button>
              </div>
            </div>

            <select id="selInsightsBranch" class="fy-input" style="height:40px;width:auto;border-radius:999px;background:var(--card);border:none;box-shadow:var(--fy-shadow);padding:0 16px;" onchange="renderInsightsView()">
              <option value="">All Branches</option>
            </select>
          </div>

          <!-- AI Executive Monthly Summary Card (appears on demand) -->
          <section id="insightsAiSummaryCard" class="fy-card fy-swirl" style="display:none;margin-bottom:18px;padding:22px;">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
              <div>
                <span style="font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#b9d4c3;">🧠 Gemini Monthly Executive Analysis</span>
                <h2 id="aiSumHeadline" style="margin:6px 0 0;font-size:21px;font-weight:600;letter-spacing:-0.02em;color:#fff;"></h2>
              </div>
              <button type="button" onclick="document.getElementById('insightsAiSummaryCard').style.display='none'" style="border:none;background:rgb(255 255 255 / 0.14);color:#fff;width:32px;height:32px;border-radius:50%;cursor:pointer;">✕</button>
            </div>
            <div style="margin-top:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
              <div style="background:rgb(255 255 255 / 0.1);border-radius:14px;padding:12px 14px;font-size:13.5px;">
                <strong style="display:block;margin-bottom:4px;">📸 Instagram Takeaway</strong>
                <span id="aiSumIg" style="color:#e2f1e8;"></span>
              </div>
              <div style="background:rgb(255 255 255 / 0.1);border-radius:14px;padding:12px 14px;font-size:13.5px;">
                <strong style="display:block;margin-bottom:4px;">🎬 TikTok Takeaway</strong>
                <span id="aiSumTt" style="color:#e2f1e8;"></span>
              </div>
              <div style="background:rgb(255 255 255 / 0.1);border-radius:14px;padding:12px 14px;font-size:13.5px;">
                <strong style="display:block;margin-bottom:4px;">🏆 Winning Pillar &amp; Funnel</strong>
                <span id="aiSumWinner" style="color:#e2f1e8;"></span>
              </div>
            </div>
            <div style="margin-top:14px;">
              <strong style="font-size:13px;display:block;margin-bottom:6px;">Next-Month Action Plan:</strong>
              <ul id="aiSumActions" style="margin:0;padding-left:18px;font-size:13.5px;color:#eef6f1;display:grid;gap:4px;"></ul>
            </div>
          </section>

          <!-- Monthly KPI Cards (Views, Engagements, ER%, UTM Clicks, Leads, SPK, Conversion Rate) -->
          <div class="fy-insights-kpis">
            <article class="fy-card fy-hero fy-lift" style="--stagger:0;">
              <div style="font-size:13.5px;font-weight:500;">Monthly Views</div>
              <div id="insKpiViews" style="font-size:34px;font-weight:600;letter-spacing:-0.04em;margin:8px 0 6px;line-height:1;">0</div>
              <div id="insKpiViewsSub" style="font-size:12px;color:#b9e6cb;">IG: 0 · TikTok: 0</div>
            </article>

            <article class="fy-card fy-lift" style="--stagger:1;">
              <div style="font-size:13.5px;font-weight:500;color:var(--muted-foreground);">Total Engagements &amp; ER</div>
              <div id="insKpiEngagements" style="font-size:34px;font-weight:600;letter-spacing:-0.04em;margin:8px 0 6px;line-height:1;">0</div>
              <div style="font-size:12px;color:var(--muted-foreground);"><span id="insKpiEr" style="color:var(--fy-text);font-weight:700;">0%</span> · <span id="insKpiErSub">Avg ER</span> · <span id="insKpiEngagementsSub"></span></div>
            </article>

            <article class="fy-card fy-lift" style="--stagger:2;">
              <div style="font-size:13.5px;font-weight:500;color:var(--muted-foreground);">Incoming Leads &amp; Clicks</div>
              <div id="insKpiLeads" style="font-size:34px;font-weight:600;letter-spacing:-0.04em;margin:8px 0 6px;line-height:1;">0</div>
              <div id="insKpiLeadsSub" style="font-size:12px;color:var(--muted-foreground);">From <strong id="insKpiClicks">0</strong> UTM clicks (<span id="insKpiClicksSub">0%</span>)</div>
            </article>

            <article class="fy-card fy-lift" style="--stagger:3;">
              <div style="font-size:13.5px;font-weight:500;color:var(--muted-foreground);">Closed SPK &amp; Conv. Rate</div>
              <div style="display:flex;align-items:baseline;gap:10px;margin:8px 0 6px;">
                <span id="insKpiSpk" style="font-size:34px;font-weight:600;letter-spacing:-0.04em;line-height:1;">0</span>
                <span id="insKpiCvr" class="fy-tag fy-tag-accent" style="font-size:13px;">0.00% CVR</span>
              </div>
              <div id="insKpiSpkSub" style="font-size:12px;color:var(--fy-text);font-weight:600;">Lead → SPK Closing Rate</div>
            </article>
          </div>

          <!-- Full-Funnel Conversion Flow (Views -> UTM Clicks -> Leads -> SPK) -->
          <section class="fy-card" style="margin-bottom:18px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
              <div>
                <h2 class="fy-card-h2">Content-to-SPK Conversion Pipeline</h2>
                <span style="font-size:12.5px;color:var(--fy-faint);">End-to-end attribution across all published briefs in the selected month</span>
              </div>
            </div>
            <div id="insightsConversionFunnelChart" class="fy-conv-steps"></div>
          </section>

          <!-- Interactive Charts Row 1: Timeline Chart + Platform Split Donut -->
          <div class="fy-insights-charts">
            <!-- Chart A: 1-Month Post Timeline & Platform Bar/SVG Chart -->
            <section class="fy-card" style="display:flex;flex-direction:column;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                <div>
                  <h2 class="fy-card-h2">1-Month Post Views Timeline (Instagram vs TikTok)</h2>
                  <span style="font-size:12.5px;color:var(--fy-faint);">Hover any post bar to inspect exact date, platform, title &amp; ER%</span>
                </div>
                <div style="display:flex;gap:14px;font-size:12.5px;font-weight:600;">
                  <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:#e1306c;"></span>Instagram</span>
                  <span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:10px;height:10px;border-radius:50%;background:var(--fy-700);"></span>TikTok</span>
                </div>
              </div>
              <div id="insightsTimelineChart" style="min-height:220px;flex:1;display:flex;align-items:flex-end;"></div>
              <div id="insightsChartHoverInfo" style="margin-top:10px;min-height:22px;font-size:12.5px;color:var(--muted-foreground);font-weight:600;"></div>
            </section>

            <!-- Chart B: Platform Share Donut + Head-to-Head Comparison -->
            <section class="fy-card" style="display:flex;flex-direction:column;gap:16px;">
              <h2 class="fy-card-h2">Platform Comparison</h2>
              <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
                <div class="fy-donut-ring" id="insightsDonutRing">
                  <div class="fy-donut-hole">
                    <strong id="donutTotalPosts" style="font-size:22px;line-height:1;">0</strong>
                    <span style="font-size:11px;color:var(--fy-faint);">Posts</span>
                  </div>
                </div>
                <div id="insightsPlatformLegend" style="flex:1;min-width:160px;display:grid;gap:10px;"></div>
              </div>
              <div id="insightsPlatformMetricBars" style="display:grid;gap:10px;padding-top:8px;border-top:1px solid var(--border);"></div>
            </section>
          </div>

          <!-- Interactive Charts Row 2: Content Pillar Breakdown & Funnel Breakdown -->
          <div class="fy-insights-charts">
            <section class="fy-card">
              <h2 class="fy-card-h2" style="margin-bottom:14px;">Performance by Content Pillar</h2>
              <div id="insightsPillarChart" style="display:grid;gap:12px;"></div>
            </section>

            <section class="fy-card">
              <h2 class="fy-card-h2" style="margin-bottom:14px;">Performance by Funnel Stage</h2>
              <div id="insightsFunnelChart" style="display:grid;gap:12px;"></div>
            </section>
          </div>

          <!-- Monthly Published Posts Leaderboard Table (Connected to Content Hub Briefs) -->
          <div class="fy-card" style="padding:0;overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
              <div>
                <strong style="font-size:16px;">Published Posts Breakdown (Connected to Briefs)</strong>
                <span style="display:block;font-size:12px;color:var(--fy-faint);">Every post is linked to its Content Hub brief — click any <strong>📝 Brief #ID</strong> badge to inspect or edit the campaign brief &amp; copy.</span>
              </div>
              <span id="lblInsightsRowCount" style="font-size:12.5px;color:var(--fy-faint);">0 posts</span>
            </div>
            <div class="fy-table-wrap">
              <table class="fy-table">
                <thead>
                  <tr>
                    <th>Date &amp; Platform</th>
                    <th>Branch &amp; Brand</th>
                    <th>Post Title, Linked Brief, Pillar &amp; Funnel</th>
                    <th>Views &amp; Reach</th>
                    <th>Engagements &amp; ER%</th>
                    <th>Clicks</th>
                    <th>Leads</th>
                    <th>SPK</th>
                    <th>Conv. Rate</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="tbodyInsights"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ===============================================================
             VIEW 3B: AUTO POST (INSTAGRAM & TIKTOK — INSTANT & SCHEDULED)
             =============================================================== -->
        <div id="view-autopost" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Auto Post">Auto Post</h1>
              <p class="fy-view-sub">Publish instantly or schedule Instagram (Feed, Reels, Story) &amp; TikTok posts directly from your Content Hub briefs and Asset Bank.</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
              <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openAutopostModal()">
                <span>🚀 + Compose / Schedule Post</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" onclick="runDueAutopostsNow()">
                <span>⚡ Run Due Queue</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" onclick="switchView('settings');switchSettingsTab('integrations');">
                <span>⚙️ Social API Config</span>
              </button>
            </div>
          </div>

          <div id="socialApiStatusBanner" class="fy-card" style="margin-bottom:16px;padding:14px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;background:var(--fy-soft);"></div>

          <div class="fy-insights-kpis">
            <article class="fy-card fy-hero">
              <div style="font-size:13.5px;">Scheduled Queue</div>
              <div id="apKpiScheduled" style="font-size:34px;font-weight:600;margin:8px 0 4px;">0</div>
              <div style="font-size:12px;color:#b9e6cb;">Awaiting scheduled time</div>
            </article>
            <article class="fy-card">
              <div style="font-size:13.5px;color:var(--muted-foreground);">Published Live</div>
              <div id="apKpiPublished" style="font-size:34px;font-weight:600;margin:8px 0 4px;">0</div>
              <div style="font-size:12px;color:var(--fy-text);font-weight:600;">Auto-linked to Insights</div>
            </article>
            <article class="fy-card">
              <div style="font-size:13.5px;color:var(--muted-foreground);">Instagram Sent</div>
              <div id="apKpiIg" style="font-size:34px;font-weight:600;margin:8px 0 4px;">0</div>
              <div style="font-size:12px;color:var(--muted-foreground);">Feed, Reels &amp; Stories</div>
            </article>
            <article class="fy-card">
              <div style="font-size:13.5px;color:var(--muted-foreground);">TikTok Sent</div>
              <div id="apKpiTt" style="font-size:34px;font-weight:600;margin:8px 0 4px;">0</div>
              <div style="font-size:12px;color:var(--muted-foreground);">Short-form video posts</div>
            </article>
          </div>

          <div class="fy-card" style="padding:0;overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
              <strong style="font-size:16px;">Scheduled &amp; Instant Publishing Queue</strong>
              <span id="lblAutopostCount" style="font-size:12.5px;color:var(--fy-faint);">0 items</span>
            </div>
            <div class="fy-table-wrap">
              <table class="fy-table">
                <thead>
                  <tr>
                    <th>Mode &amp; Schedule</th>
                    <th>Branch &amp; Platforms</th>
                    <th>Post Title &amp; Linked Brief</th>
                    <th>Media &amp; Captions</th>
                    <th>Status &amp; Dispatch Log</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="tbodyAutoposts"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ===============================================================
             VIEW 3C: ASSET BANK (GOOGLE DRIVE API + EXTERNAL BATCH SHARE)
             =============================================================== -->
        <div id="view-assets" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Asset Bank">Asset Bank</h1>
              <p class="fy-view-sub">Centralized Brand &amp; Branch creative vault integrated with Google Drive API — upload, rename, delete &amp; batch-share externally with password and expiration controls.</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
              <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openAssetUploadModal()">
                <span>📤 + Upload Asset(s)</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-magnetic fy-focus" id="btnBatchShareTop" onclick="openShareAssetsModal()">
                <span>🔗 Batch Share (<span id="lblSelectedAssetsCount">0</span>)</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" id="btnPullGdrive" onclick="pullFromGoogleDrive()">
                <span>☁️ Pull from Google Drive</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" onclick="switchView('settings');switchSettingsTab('integrations');">
                <span>⚙️ Drive API</span>
              </button>
            </div>
          </div>

          <div id="gdriveStatusBanner" class="fy-card" style="margin-bottom:16px;padding:14px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;background:var(--fy-soft);"></div>

          <!-- Asset Filter & Batch Selection Bar -->
          <div style="margin-bottom:16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <label class="fy-chip" style="height:40px;cursor:pointer;">
                <input type="checkbox" id="chkSelectAllAssets" onchange="toggleSelectAllAssets(this.checked)" style="accent-color:var(--fy-700);">
                <span>Select All</span>
              </label>

              <div class="fy-seg-group fy-noscroll" role="group" aria-label="Asset Type Filter">
                <button type="button" class="fy-seg-btn active" data-atype="all" onclick="setAssetTypeFilter('all')">All</button>
                <button type="button" class="fy-seg-btn" data-atype="Image" onclick="setAssetTypeFilter('Image')">🖼️ Images</button>
                <button type="button" class="fy-seg-btn" data-atype="Video" onclick="setAssetTypeFilter('Video')">🎬 Videos</button>
                <button type="button" class="fy-seg-btn" data-atype="Document" onclick="setAssetTypeFilter('Document')">📄 Docs</button>
                <button type="button" class="fy-seg-btn" data-atype="Design" onclick="setAssetTypeFilter('Design')">🎨 Design</button>
              </div>
            </div>

            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
              <select id="selAssetBrandFilter" class="fy-input" style="height:40px;width:auto;border-radius:999px;background:var(--card);border:none;box-shadow:var(--fy-shadow);padding:0 14px;" onchange="renderAssetsView()">
                <option value="">All Brands</option>
              </select>
              <select id="selAssetBranchFilter" class="fy-input" style="height:40px;width:auto;border-radius:999px;background:var(--card);border:none;box-shadow:var(--fy-shadow);padding:0 14px;" onchange="renderAssetsView()">
                <option value="">All Branches</option>
              </select>
              <button type="button" id="btnBatchDeleteAssets" class="fy-btn-sm" style="display:none;height:38px;padding:0 14px;background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="batchDeleteSelectedAssets()">🗑️ Delete Selected</button>
            </div>
          </div>

          <!-- Assets Grid -->
          <div id="assetsGrid" class="fy-entity-grid" style="margin-bottom:24px;"></div>

          <!-- External Share Links Manager -->
          <div class="fy-card" style="padding:0;overflow:hidden;">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
              <div>
                <strong style="font-size:16px;">External Share Links (Public &amp; Password-Protected)</strong>
                <span style="display:block;font-size:12px;color:var(--fy-faint);">Track external partner/agency share links, password protection, time expiration, and download views.</span>
              </div>
              <span id="lblShareLinksCount" style="font-size:12.5px;color:var(--fy-faint);">0 links</span>
            </div>
            <div class="fy-table-wrap">
              <table class="fy-table">
                <thead>
                  <tr>
                    <th>Collection Title</th>
                    <th>Assets</th>
                    <th>Protection</th>
                    <th>Time Limit / Expires</th>
                    <th>Views</th>
                    <th>External Link</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="tbodyShareLinks"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ===============================================================
             VIEW 4: ADMIN — BRANDS CRUD
             =============================================================== -->
        <div id="view-guidelines" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Brands">Brands</h1>
              <p class="fy-view-sub">Manage each Brand with its logo, HQ location, website, social links, and AI brand guidelines.</p>
            </div>
            <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openGuidelineModal()">+ Add Brand</button>
          </div>

          <div id="guidelinesGrid" class="fy-entity-grid"></div>
        </div>

        <!-- ===============================================================
             VIEW 5: ADMIN — BRANCHES CRUD
             =============================================================== -->
        <div id="view-branches" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Branches">Branches</h1>
              <p class="fy-view-sub">Manage every Branch with its logo, full location, website &amp; UTM link, social media links, and local brand guideline.</p>
            </div>
            <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openBranchModal()">+ Add Branch</button>
          </div>

          <div id="branchesGrid" class="fy-entity-grid"></div>
        </div>

        <!-- ===============================================================
             VIEW 6: ADMIN — USERS & ACCESS RIGHTS CRUD
             =============================================================== -->
        <div id="view-users" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Users & Access">Users &amp; Access</h1>
              <p class="fy-view-sub">Manage team members, profile photos, and Role-Based Access Control (`Super Admin`, `Brand Manager`, `Content Creator`, `Viewer`).</p>
            </div>
            <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="openUserModal()">+ Add User</button>
          </div>

          <div class="fy-card" style="margin-bottom:16px;padding:16px 20px;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
            <div>
              <span class="fy-role-badge fy-role-super">Super Admin</span>
              <p style="margin:6px 0 0;font-size:12.5px;color:var(--muted-foreground);">Full access: App Name/Logo, Users, Brands, Branches, AI Config &amp; Approvals.</p>
            </div>
            <div>
              <span class="fy-role-badge fy-role-manager">Brand Manager</span>
              <p style="margin:6px 0 0;font-size:12.5px;color:var(--muted-foreground);">Manage App Branding, CRUD Brands &amp; Branches, Generate &amp; Approve Content.</p>
            </div>
            <div>
              <span class="fy-role-badge fy-role-creator">Content Creator</span>
              <p style="margin:6px 0 0;font-size:12.5px;color:var(--muted-foreground);">Create Briefs, Log Insights, Run Gemini AI Queue, and Edit Studio Drafts.</p>
            </div>
            <div>
              <span class="fy-role-badge fy-role-viewer">Viewer</span>
              <p style="margin:6px 0 0;font-size:12.5px;color:var(--muted-foreground);">Read-only access to browse dashboards, Insights charts, and copy captions.</p>
            </div>
          </div>

          <div id="usersGrid" class="fy-entity-grid"></div>
        </div>

        <!-- ===============================================================
             VIEW 7: WEBSITE AUDIT LOG
             =============================================================== -->
        <div id="view-audit" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Website Audit">Website Audit</h1>
              <p class="fy-view-sub">Monitor branch landing page HTTP health, server response latency, and campaign expiration dates.</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
              <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" id="btnRunAllAudit" onclick="runAuditCheck(0)">🩺 Check All Pages</button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" onclick="syncBranchLandingPages()">Import Branch URLs</button>
              <button type="button" class="fy-btn-pill fy-ghost fy-focus" onclick="openAuditModal()">+ Add URL</button>
            </div>
          </div>

          <div class="fy-card" style="padding:0;overflow:hidden;">
            <div class="fy-table-wrap">
              <table class="fy-table">
                <thead>
                  <tr>
                    <th>Page URL</th>
                    <th>Brand</th>
                    <th>HTTP Status</th>
                    <th>Latency</th>
                    <th>Promo Ends</th>
                    <th>Audit Notes</th>
                    <th>Last Checked</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="tbodyAudit"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- ===============================================================
             VIEW 8: ADMIN — APP SETTINGS
             =============================================================== -->
        <div id="view-settings" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="App Settings">App Settings</h1>
              <p class="fy-view-sub">Edit your custom Application Name &amp; Logo, configure Pillars/Funnels, connect Gemini API, or load starter presets.</p>
            </div>
          </div>

          <div class="fy-set">
            <div class="fy-card" style="padding:10px;">
              <div role="tablist" style="display:flex;flex-direction:column;gap:4px;">
                <button type="button" class="fy-seg-btn active" id="setTabBtnWorkspace" style="text-align:left;justify-content:flex-start;height:44px;" onclick="switchSettingsTab('workspace')">🏷️ App Name &amp; Taxonomy</button>
                <button type="button" class="fy-seg-btn" id="setTabBtnAi" style="text-align:left;justify-content:flex-start;height:44px;" onclick="switchSettingsTab('ai')">🤖 Gemini API &amp; Model</button>
                <button type="button" class="fy-seg-btn" id="setTabBtnIntegrations" style="text-align:left;justify-content:flex-start;height:44px;" onclick="switchSettingsTab('integrations')">☁️ Drive &amp; Auto-Post API</button>
                <button type="button" class="fy-seg-btn" id="setTabBtnLook" style="text-align:left;justify-content:flex-start;height:44px;" onclick="switchSettingsTab('look')">🎨 Appearance</button>
                <button type="button" class="fy-seg-btn" id="setTabBtnPresets" style="text-align:left;justify-content:flex-start;height:44px;" onclick="switchSettingsTab('presets')">📦 Starter Templates</button>
                <button type="button" class="fy-seg-btn" id="setTabBtnLicense" style="text-align:left;justify-content:flex-start;height:44px;" onclick="switchSettingsTab('license')">🔑 License &amp; Plan</button>
              </div>
            </div>

            <div class="fy-card" style="min-height:420px;">
              <form id="settingsPaneWorkspace" onsubmit="saveWorkspaceForm(event)" style="display:grid;gap:15px;">
                <div>
                  <h2 style="margin:0;font-size:20px;font-weight:600;letter-spacing:-0.02em;">Custom Application Name &amp; Content Taxonomy</h2>
                  <p style="margin:4px 0 0;font-size:14px;color:var(--muted-foreground);">Personalize your Application Name, Logo, Content Pillars, Funnel Stages, CTAs, and AI Output Language.</p>
                </div>

                <div class="fy-media-box">
                  <div class="fy-logo-thumb" id="previewAppLogo">BR</div>
                  <div style="flex:1;min-width:0;display:grid;gap:6px;">
                    <span style="font-size:13px;font-weight:600;">Application Logo (Optional)</span>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                      <input type="text" id="inpAppLogoUrl" class="fy-input" style="flex:1;height:38px;font-size:13px;" placeholder="Upload image or paste logo URL..." oninput="refreshThumbPreview('previewAppLogo', this.value, document.getElementById('inpWsName').value)">
                      <label class="fy-chip" style="height:38px;cursor:pointer;">
                        <span>📤 Upload Logo</span>
                        <input type="file" accept="image/*" style="display:none;" onchange="handleMediaUpload(this, 'inpAppLogoUrl', 'previewAppLogo')">
                      </label>
                    </div>
                  </div>
                </div>

                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;">
                  <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                    Application Name
                    <input type="text" id="inpWsName" class="fy-input" required>
                  </label>
                  <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                    Application Subtitle / Tagline
                    <input type="text" id="inpWsTagline" class="fy-input" required>
                  </label>
                  <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                    AI Copy Output Language
                    <input type="text" id="inpContentLang" class="fy-input" list="datalistLanguages" required>
                    <datalist id="datalistLanguages">
                      <option value="English"></option>
                      <option value="Bahasa Indonesia"></option>
                      <option value="Bilingual (English & Bahasa Indonesia)"></option>
                      <option value="Spanish"></option>
                      <option value="Japanese"></option>
                    </datalist>
                  </label>
                  <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                    Default Website Domain (UTM Fallback)
                    <input type="url" id="inpDefaultDomain" class="fy-input" required>
                  </label>
                </div>

                <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  Industry &amp; Business Context (Injected into Gemini AI System Prompt)
                  <input type="text" id="inpWsIndustry" class="fy-input" required>
                </label>

                <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  Content Pillars (comma-separated)
                  <input type="text" id="inpPillarOptions" class="fy-input" required>
                </label>

                <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  Marketing Funnel Stages (comma-separated)
                  <input type="text" id="inpFunnelOptions" class="fy-input" required>
                </label>

                <label style="display:grid;gap:6px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  Custom CTA Presets (comma-separated)
                  <input type="text" id="inpCtaOptions" class="fy-input" required>
                </label>

                <div style="display:flex;justify-content:flex-end;margin-top:6px;">
                  <button type="submit" id="btnSaveWorkspace" class="fy-btn-pill fy-primary fy-focus">Save Application Settings</button>
                </div>
              </form>

              <form id="settingsPaneAi" onsubmit="saveSettingsForm(event)" style="display:none;gap:18px;">
                <div>
                  <h2 style="margin:0;font-size:20px;font-weight:600;letter-spacing:-0.02em;">Gemini API Connection</h2>
                  <p style="margin:4px 0 0;font-size:14px;color:var(--muted-foreground);">Stored locally in your database (`app_settings`). Powers Content Generation &amp; AI Insights.</p>
                </div>

                <label style="display:grid;gap:6px;font-size:13.5px;font-weight:600;color:var(--muted-foreground);">
                  GEMINI_API_KEY
                  <input type="password" id="inpApiKey" class="fy-input" placeholder="Paste new Gemini API Key (leave blank to keep existing key)">
                  <span id="lblSavedKeyHint" style="font-size:12.5px;font-weight:500;color:var(--fy-text);"></span>
                </label>

                <label style="display:grid;gap:6px;font-size:13.5px;font-weight:600;color:var(--muted-foreground);">
                  Active Gemini Model
                  <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="text" id="inpGeminiModel" class="fy-input" style="flex:1;min-width:220px;" list="datalistModels" required placeholder="gemini-2.5-flash">
                    <button type="button" id="btnFetchModels" class="fy-btn-pill fy-ghost" style="height:46px;padding:0 18px;" onclick="fetchLiveGeminiModels()">🔄 Fetch Active Models</button>
                  </div>
                  <datalist id="datalistModels">
                    <option value="gemini-2.5-flash">Fast &amp; efficient for daily social content</option>
                    <option value="gemini-2.5-pro">Deep reasoning for flagship campaigns &amp; analytics</option>
                    <option value="gemini-2.5-flash-lite">High-throughput lightweight generation</option>
                  </datalist>
                </label>

                <div id="liveModelsWrap" style="display:none;gap:6px;flex-direction:column;">
                  <span style="font-size:13px;font-weight:600;color:var(--muted-foreground);">Select from models available on your API key:</span>
                  <select id="selLiveModels" class="fy-input" onchange="document.getElementById('inpGeminiModel').value = this.value"></select>
                </div>

                <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                  <button type="submit" id="btnSaveSettings" class="fy-btn-pill fy-primary fy-focus">Save API Configuration</button>
                </div>
              </form>

              <form id="settingsPaneIntegrations" onsubmit="saveIntegrationsForm(event)" style="display:none;gap:16px;">
                <div>
                  <h2 style="margin:0;font-size:20px;font-weight:600;letter-spacing:-0.02em;">Google Drive API &amp; Social Auto-Post API</h2>
                  <p style="margin:4px 0 0;font-size:13.5px;color:var(--muted-foreground);">Connect Google Drive API v3 for cloud Asset Bank sync, and Meta Graph API / TikTok Content Posting API (or Webhook) for live Auto-Post.</p>
                </div>

                <div style="padding:14px 16px;border-radius:16px;background:var(--muted);display:grid;gap:12px;">
                  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                    <strong>☁️ Google Drive API v3 (Asset Bank)</strong>
                    <span id="lblGdriveCfgBadge" class="fy-meta-chip">Local Vault</span>
                  </div>
                  <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                    Target Google Drive Folder ID (Optional — e.g. `1AbCdEfGhIjKlMnOpQrStUv`)
                    <input type="text" id="inpGdriveFolderId" class="fy-input" style="height:40px;" placeholder="Paste shared Google Drive Folder ID">
                  </label>
                  <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                    Option A — Google Service Account JSON Key (Recommended for Server-to-Server)
                    <textarea id="inpGdriveSaJson" class="fy-textarea" rows="3" placeholder='Paste {"type":"service_account","client_email":"...","private_key":"..."} (leave blank to keep existing)'></textarea>
                  </label>
                  <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;">
                    <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">Option B — OAuth Client ID<input type="text" id="inpGdriveClientId" class="fy-input" style="height:38px;"></label>
                    <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">OAuth Client Secret<input type="password" id="inpGdriveClientSecret" class="fy-input" style="height:38px;" placeholder="Keep existing if blank"></label>
                    <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">OAuth Refresh / Access Token<input type="password" id="inpGdriveAccessToken" class="fy-input" style="height:38px;" placeholder="Bearer or Refresh Token"></label>
                  </div>
                </div>

                <div style="padding:14px 16px;border-radius:16px;background:var(--muted);display:grid;gap:12px;">
                  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                    <strong>🚀 Instagram Graph API &amp; TikTok Direct Post API</strong>
                    <span id="lblSocialCfgBadge" class="fy-meta-chip">Sandbox Ready</span>
                  </div>
                  <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
                    <label style="display:grid;gap:4px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">Default IG Business Account ID<input type="text" id="inpIgBusinessId" class="fy-input" style="height:40px;" placeholder="e.g. 17841400000000"></label>
                    <label style="display:grid;gap:4px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">Default IG Graph Access Token<input type="password" id="inpIgAccessToken" class="fy-input" style="height:40px;" placeholder="Leave blank to keep existing"></label>
                    <label style="display:grid;gap:4px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">Default TikTok Access Token<input type="password" id="inpTiktokAccessToken" class="fy-input" style="height:40px;" placeholder="Leave blank to keep existing"></label>
                    <label style="display:grid;gap:4px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">Optional Auto-Post Webhook Bridge URL<input type="url" id="inpAutopostWebhook" class="fy-input" style="height:40px;" placeholder="https://hook.eu1.make.com/... or n8n webhook"></label>
                  </div>
                </div>

                <div style="display:flex;justify-content:flex-end;">
                  <button type="submit" id="btnSaveIntegrations" class="fy-btn-pill fy-primary fy-focus">Save Integrations</button>
                </div>
              </form>

              <div id="settingsPaneLook" style="display:none;gap:26px;flex-direction:column;">
                <div>
                  <h2 style="margin:0;font-size:20px;font-weight:600;letter-spacing:-0.02em;">Appearance</h2>
                  <p style="margin:4px 0 0;font-size:14px;color:var(--muted-foreground);">The theme and accent dynamically re-tint the entire workspace via `color-mix`.</p>
                </div>

                <div>
                  <p style="margin:0 0 12px;font-size:13.5px;font-weight:600;color:var(--muted-foreground);">Theme</p>
                  <div style="display:flex;flex-wrap:wrap;gap:10px;">
                    <button type="button" class="fy-radio-pill" id="pillThemeLight" onclick="applyTheme('light')">
                      <span style="width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:var(--card);">☀️</span>
                      <span>Light</span>
                    </button>
                    <button type="button" class="fy-radio-pill" id="pillThemeDark" onclick="applyTheme('dark')">
                      <span style="width:28px;height:28px;border-radius:50%;display:grid;place-items:center;background:var(--card);">🌙</span>
                      <span>Dark</span>
                    </button>
                  </div>
                </div>

                <div>
                  <p style="margin:0 0 12px;font-size:13.5px;font-weight:600;color:var(--muted-foreground);">Workspace Accent</p>
                  <div style="display:flex;flex-wrap:wrap;gap:10px;" id="accentSwatchesWrap"></div>
                </div>
              </div>

              <div id="settingsPanePresets" style="display:none;gap:16px;flex-direction:column;">
                <div>
                  <h2 style="margin:0;font-size:20px;font-weight:600;letter-spacing:-0.02em;">Starter Templates &amp; Clean Slate</h2>
                  <p style="margin:4px 0 0;font-size:14px;color:var(--muted-foreground);">Load an industry preset (including sample Monthly Insights) or start completely blank.</p>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                  <div style="padding:16px;border-radius:16px;background:var(--muted);display:flex;flex-direction:column;gap:8px;">
                    <strong>✨ Blank Workspace</strong>
                    <span style="font-size:13px;color:var(--muted-foreground);flex:1;">Clears demo brands, branches, briefs, and insights so you can start fresh.</span>
                    <button type="button" class="fy-btn-sm fy-ghost" onclick="loadWorkspacePreset('blank', 'Clear demo brands, branches, briefs, and insights to start blank?')">Start Blank</button>
                  </div>

                  <div style="padding:16px;border-radius:16px;background:var(--muted);display:flex;flex-direction:column;gap:8px;">
                    <strong>🛍️ Retail &amp; Apparel</strong>
                    <span style="font-size:13px;color:var(--muted-foreground);flex:1;">Global flagship stores (Aura Studio &amp; Veloce Lab) + sample monthly analytics.</span>
                    <button type="button" class="fy-btn-sm fy-ghost" onclick="loadWorkspacePreset('generic', 'Load the Retail & Apparel showcase preset?')">Load Retail Preset</button>
                  </div>

                  <div style="padding:16px;border-radius:16px;background:var(--muted);display:flex;flex-direction:column;gap:8px;">
                    <strong>☕ Coffee &amp; Hospitality</strong>
                    <span style="font-size:13px;color:var(--muted-foreground);flex:1;">Specialty roastery &amp; bakehouse outlets (Kanso Roasters).</span>
                    <button type="button" class="fy-btn-sm fy-ghost" onclick="loadWorkspacePreset('hospitality', 'Load the Coffee & Hospitality preset?')">Load F&amp;B Preset</button>
                  </div>

                  <div style="padding:16px;border-radius:16px;background:var(--muted);display:flex;flex-direction:column;gap:8px;">
                    <strong>🚗 Automotive Dealerships</strong>
                    <span style="font-size:13px;color:var(--muted-foreground);flex:1;">7 showroom network (Plaza Auto — BMW &amp; MINI) with full branches &amp; insights.</span>
                    <button type="button" class="fy-btn-sm fy-ghost" onclick="loadWorkspacePreset('plaza_auto', 'Load the Plaza Auto (BMW & MINI) dealership preset?')">Load Automotive Preset</button>
                  </div>
                </div>
              </div>

              <div id="settingsPaneLicense" style="display:none;gap:16px;align-content:start;"></div>
            </div>
          </div>
        </div>

      </main>
    </div>
  </div>

  <!-- DYNAMIC DATALISTS -->
  <datalist id="datalistDynamicBrands"></datalist>
  <datalist id="datalistDynamicPillars"></datalist>
  <datalist id="datalistDynamicFunnels"></datalist>
  <datalist id="datalistDynamicCtas"></datalist>

  <!-- MOBILE FLOATING PILL DOCK -->
  <nav class="fy-mobile-dock" aria-label="Mobile Navigation">
    <div class="fy-mobile-dock-inner">
      <button type="button" class="fy-dock-btn active" data-mview="dashboard" onclick="switchView('dashboard')">
        <span>📊</span><span>Home</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="content" onclick="switchView('content')">
        <span>📝</span><span>Content</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="autopost" onclick="switchView('autopost')">
        <span>🚀</span><span>Post</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="assets" onclick="switchView('assets')">
        <span>📁</span><span>Assets</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="insights" onclick="switchView('insights')">
        <span>📈</span><span>Insights</span>
      </button>
    </div>
  </nav>

  <!-- FLOATING BULK SELECTION BAR -->
  <div class="fy-bulk-pill" id="bulkBar">
    <span style="font-size:13px;font-weight:700;"><span id="lblBulkCount">0</span> selected</span>
    <button type="button" class="fy-btn-sm" style="background:#eef6f1;color:var(--fy-950);" onclick="bulkSetStatus('Generate')">Queue AI</button>
    <button type="button" class="fy-btn-sm" style="background:rgb(255 255 255 / 0.16);color:#fff;" onclick="bulkSetStatus('Approved')">Approve</button>
    <button type="button" class="fy-btn-sm" style="background:#d63a3a;color:#fff;" onclick="bulkDeleteSelected()">Delete</button>
    <button type="button" class="fy-btn-sm" style="background:transparent;color:#b9d4c3;" onclick="clearBulkSelection()">Clear</button>
  </div>

  <!-- =====================================================================
       DIALOG 0: QUICK RENAME APPLICATION & LOGO MODAL
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalQuickRename">
    <form class="fy-dialog fy-dialog-sm" onsubmit="submitQuickRenameForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:20px;font-weight:600;">Customize Application Name</h2>
        <button type="button" class="fy-circle-btn" style="width:34px;height:34px;background:var(--muted);" onclick="closeModal('modalQuickRename')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;display:grid;gap:12px;">
        <div class="fy-media-box">
          <div class="fy-logo-thumb" id="previewQuickAppLogo">BR</div>
          <div style="flex:1;min-width:0;display:grid;gap:6px;">
            <span style="font-size:12.5px;font-weight:600;">App Logo</span>
            <div style="display:flex;gap:6px;">
              <input type="text" id="inpQuickAppLogo" class="fy-input" style="height:36px;font-size:12.5px;flex:1;" placeholder="Logo URL or upload..." oninput="refreshThumbPreview('previewQuickAppLogo', this.value, document.getElementById('inpQuickAppName').value)">
              <label class="fy-chip" style="height:36px;padding:0 11px;font-size:12px;cursor:pointer;">
                <span>📤</span>
                <input type="file" accept="image/*" style="display:none;" onchange="handleMediaUpload(this, 'inpQuickAppLogo', 'previewQuickAppLogo')">
              </label>
            </div>
          </div>
        </div>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Application Name
          <input type="text" id="inpQuickAppName" class="fy-input" required placeholder="e.g. Lumina Hub">
        </label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Subtitle / Tagline
          <input type="text" id="inpQuickAppTagline" class="fy-input" required placeholder="Multi-Branch Content Hub">
        </label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalQuickRename')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Save Name</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 1: NEW / EDIT CONTENT BRIEF (WITH TITLE, PILLAR, FUNNEL, HASHTAGS)
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalContent">
    <form class="fy-dialog" id="formContent" onsubmit="submitContentForm(event, false)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 id="modalContentTitle" style="margin:0;font-size:21px;font-weight:600;letter-spacing:-0.03em;">New Content Brief</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalContent')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:12px;">
        <input type="hidden" id="inpContentId" value="0">

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Content Title
          <input type="text" id="inpJudulKonten" class="fy-input" required placeholder="e.g. Autumn Merino Capsule Reveal">
        </label>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Publish Date
            <input type="date" id="inpTanggalTayang" class="fy-input" required>
          </label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Target Branch
            <select id="inpBranchId" class="fy-input" required onchange="onContentBranchChange()"></select>
          </label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Content Pillar
            <input type="text" id="inpPillarKonten" class="fy-input" list="datalistDynamicPillars" required placeholder="Product Showcase">
          </label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Marketing Funnel
            <input type="text" id="inpFunnelStage" class="fy-input" list="datalistDynamicFunnels" required placeholder="TOFU (Awareness)">
          </label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Source URL (Product, Campaign, or Article Page)
          <div style="display:flex;gap:8px;">
            <input type="url" id="inpSumberKonten" class="fy-input" style="flex:1;" placeholder="https://yourbrand.com/campaign...">
            <button type="button" id="btnExtractUrl" class="fy-chip" style="height:46px;padding:0 16px;" onclick="extractMaterialFromUrl()">✨ Extract URL</button>
          </div>
        </label>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Brief &amp; Key Talking Points
          <textarea id="inpPoinMateri" class="fy-textarea" rows="3" required placeholder="Describe the product launch, promotion terms, pricing, or local branch event..."></textarea>
        </label>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Hashtags (Pre-filled from Branch, customizable per post)
          <input type="text" id="inpCustomHashtags" class="fy-input" placeholder="#BrandName #CampaignTag #City">
        </label>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Target Call-To-Action (CTA)
            <input type="text" id="inpTujuanCta" class="fy-input" list="datalistDynamicCtas" required placeholder="e.g. Book Experience">
          </label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Initial Stage
            <select id="inpStatus" class="fy-input">
              <option value="Generate">Generate (Queue for AI)</option>
              <option value="Pending">Pending</option>
              <option value="Draft">Draft</option>
              <option value="Approved">Approved</option>
              <option value="Published">Published</option>
            </select>
          </label>
        </div>

        <label style="display:grid;gap:5px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
          Auto-Generated UTM Link
          <input type="text" id="inpUtmPreview" class="fy-input" style="height:38px;font-family:monospace;font-size:11.5px;" readonly>
        </label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalContent')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-ghost" style="height:42px;">Save Brief</button>
        <button type="button" class="fy-btn-pill fy-primary" style="height:42px;" onclick="submitContentForm(event, true)">⚡ Save &amp; Generate Now</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 2: AI CONTENT STUDIO
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalStudio">
    <div class="fy-dialog fy-dialog-xl">
      <div style="padding:20px 24px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div>
          <h2 id="studioTitle" style="margin:0;font-size:21px;font-weight:600;letter-spacing:-0.025em;">AI Content Studio</h2>
          <p id="studioSubtitle" style="margin:2px 0 0;font-size:13px;color:var(--muted-foreground);"></p>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <div class="fy-seg-group" style="box-shadow:inset 0 0 0 1px var(--border);">
            <button type="button" class="fy-seg-btn active" id="btnStudioEdit" style="height:34px;padding:0 14px;" onclick="setStudioMode('edit')">Editor</button>
            <button type="button" class="fy-seg-btn" id="btnStudioPreview" style="height:34px;padding:0 14px;" onclick="setStudioMode('preview')">Visual Preview</button>
          </div>
          <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalStudio')">✕</button>
        </div>
      </div>

      <div style="padding:18px 24px;overflow-y:auto;">
        <input type="hidden" id="studioContentId" value="0">

        <div style="margin-bottom:14px;padding:10px 14px;border-radius:14px;background:var(--muted);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
          <div style="font-size:12.5px;min-width:0;">
            <strong>Branch UTM:</strong>
            <code id="studioUtmText" style="margin-left:6px;color:var(--fy-text);word-break:break-all;"></code>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="fy-chip" style="height:32px;font-size:12px;" onclick="copyStudioUtm()">Copy UTM</button>
            <button type="button" class="fy-chip" style="height:32px;font-size:12px;" onclick="shareStudioToWhatsApp()">Share via WhatsApp</button>
            <button type="button" class="fy-chip" style="height:32px;font-size:12px;background:var(--fy-soft);color:var(--fy-text);" onclick="launchAutopostFromStudio()">🚀 Auto-Post</button>
            <button type="button" class="fy-chip" style="height:32px;font-size:12px;" onclick="launchInsightFromStudio()">📈 Log Metrics</button>
          </div>
        </div>

        <div id="studioConnectedBar" style="margin-bottom:14px;display:none;padding:10px 14px;border-radius:14px;background:var(--fy-soft);font-size:12.5px;"></div>

        <div class="fy-studio-grid" id="studioPaneEditor">
          <div style="background:var(--muted);border-radius:18px;padding:16px;display:flex;flex-direction:column;gap:10px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
              <div>
                <strong style="font-size:14.5px;">📸 Instagram Caption</strong>
                <div id="lblIgStats" style="font-size:12px;color:var(--fy-faint);">0 chars • 0 hashtags</div>
              </div>
              <button type="button" class="fy-chip" style="height:32px;font-size:12px;" onclick="copyTextById('studioIgCaption', 'Instagram Caption')">Copy IG</button>
            </div>
            <textarea id="studioIgCaption" class="fy-textarea" style="background:var(--card);" rows="14" oninput="updateStudioCounters()" placeholder="No Instagram caption generated yet..."></textarea>
          </div>

          <div style="background:var(--muted);border-radius:18px;padding:16px;display:flex;flex-direction:column;gap:10px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
              <div>
                <strong style="font-size:14.5px;">🎬 TikTok / Reels Script</strong>
                <div style="font-size:12px;color:var(--fy-faint);">Hook 0-3s • Visuals • Voiceover • On-Screen</div>
              </div>
              <button type="button" class="fy-chip" style="height:32px;font-size:12px;" onclick="copyTextById('studioTiktokScript', 'TikTok Script')">Copy Script</button>
            </div>
            <textarea id="studioTiktokScript" class="fy-textarea" style="background:var(--card);" rows="14" placeholder="No TikTok script generated yet..."></textarea>
          </div>
        </div>

        <div class="fy-studio-grid" id="studioPanePreview" style="display:none;">
          <div style="background:var(--muted);border-radius:18px;padding:16px;">
            <strong style="display:block;margin-bottom:10px;">Instagram Post Mockup</strong>
            <div style="background:var(--card);border-radius:16px;padding:16px;box-shadow:var(--fy-shadow);">
              <div style="display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid var(--border);margin-bottom:12px;">
                <span class="fy-avatar" id="mockIgAvatar" style="width:36px;height:36px;background:#cdeccf;font-size:12px;overflow:hidden;">BR</span>
                <div>
                  <strong id="mockIgHandle" style="display:block;font-size:13.5px;">@brandhandle</strong>
                  <span id="mockIgLoc" style="font-size:11.5px;color:var(--fy-faint);">City</span>
                </div>
              </div>
              <div id="mockIgBody" style="font-size:13.5px;line-height:1.6;white-space:pre-line;max-height:340px;overflow-y:auto;"></div>
            </div>
          </div>

          <div style="background:var(--muted);border-radius:18px;padding:16px;">
            <strong style="display:block;margin-bottom:10px;">TikTok / Reels Storyboard</strong>
            <div id="mockTiktokBlocks" style="display:grid;gap:10px;max-height:410px;overflow-y:auto;"></div>
          </div>
        </div>
      </div>

      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:10px;">
          <button type="button" id="btnStudioRegen" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="regenerateFromStudio()">⚡ Regenerate with Gemini</button>
          <span id="studioModelBadge" style="font-size:12.5px;color:var(--fy-faint);"></span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <select id="studioStatusSelect" class="fy-input" style="height:42px;width:auto;">
            <option value="Pending">Pending</option>
            <option value="Generate">Generate</option>
            <option value="Draft">Draft</option>
            <option value="Approved">Approved</option>
            <option value="Published">Published</option>
          </select>
          <button type="button" class="fy-btn-pill fy-primary" style="height:42px;" onclick="saveStudioEdits()">Save Changes</button>
        </div>
      </div>
    </div>
  </div>

  <!-- =====================================================================
       DIALOG 3: DISTRIBUTE BRIEF ACROSS BRANCHES
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalDistribute">
    <form class="fy-dialog" onsubmit="submitDistributeForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:21px;font-weight:600;">📡 Distribute to Other Branches</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalDistribute')">✕</button>
      </div>
      <div style="padding:4px 24px 20px;overflow-y:auto;">
        <input type="hidden" id="inpDistributeSourceId" value="0">
        <p style="margin:0 0 14px;font-size:14px;color:var(--muted-foreground);">Clone this campaign brief (including Title, Pillar &amp; Funnel) across selected branches with localized hashtags &amp; UTM links.</p>
        <div id="distributeChecklist" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px;"></div>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalDistribute')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Clone to Selected</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 4: INSIGHTS — MANUAL POST METRICS ENTRY / EDIT
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalInsightManual">
    <form class="fy-dialog" onsubmit="submitInsightForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 id="modalInsightTitle" style="margin:0;font-size:21px;font-weight:600;">Log Published Post Metrics</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalInsightManual')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:12px;">
        <input type="hidden" id="inpInsightId" value="0">

        <label style="display:grid;gap:5px;font-size:12.5px;font-weight:700;color:var(--fy-text);padding:10px 12px;border-radius:14px;background:var(--fy-soft);">
          Connected Content Hub Brief (Single Source of Truth)
          <select id="selInsightFromContent" class="fy-input" style="height:40px;background:var(--card);" onchange="prefillInsightFromContent(this.value)">
            <option value="0">✨ Auto-Create &amp; Link New Published Brief from Details Below</option>
          </select>
        </label>

        <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Post Date
            <input type="date" id="inpInsightDate" class="fy-input" required>
          </label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Platform
            <select id="inpInsightPlatform" class="fy-input" required>
              <option value="Instagram">Instagram</option>
              <option value="TikTok">TikTok</option>
            </select>
          </label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Branch
            <select id="inpInsightBranch" class="fy-input" required></select>
          </label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Post / Content Title
          <input type="text" id="inpInsightPostTitle" class="fy-input" required placeholder="e.g. Autumn Merino Capsule Reveal">
        </label>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Content Pillar
            <input type="text" id="inpInsightPillar" class="fy-input" list="datalistDynamicPillars" required>
          </label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Funnel Stage
            <input type="text" id="inpInsightFunnel" class="fy-input" list="datalistDynamicFunnels" required>
          </label>
        </div>

        <div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;">
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">Views<input type="number" min="0" id="inpInsViews" class="fy-input" style="height:40px;" value="0" oninput="previewCalcEr()"></label>
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">Reach<input type="number" min="0" id="inpInsReach" class="fy-input" style="height:40px;" value="0" oninput="previewCalcEr()"></label>
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">Likes<input type="number" min="0" id="inpInsLikes" class="fy-input" style="height:40px;" value="0" oninput="previewCalcEr()"></label>
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">Comments<input type="number" min="0" id="inpInsComments" class="fy-input" style="height:40px;" value="0" oninput="previewCalcEr()"></label>
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">Shares<input type="number" min="0" id="inpInsShares" class="fy-input" style="height:40px;" value="0" oninput="previewCalcEr()"></label>
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">Saves<input type="number" min="0" id="inpInsSaves" class="fy-input" style="height:40px;" value="0" oninput="previewCalcEr()"></label>
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">UTM Clicks<input type="number" min="0" id="inpInsClicks" class="fy-input" style="height:40px;" value="0" oninput="previewCalcEr()"></label>
          <div style="display:grid;gap:4px;font-size:12px;font-weight:700;color:var(--fy-text);">
            <span>Auto ER %</span>
            <div id="lblInsLiveEr" style="height:40px;border-radius:12px;background:var(--fy-soft);display:grid;place-items:center;font-size:14px;">0.00%</div>
          </div>
        </div>

        <!-- Leads, SPK & Conversion Rate Row -->
        <div style="padding:12px 14px;border-radius:14px;background:var(--muted);display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;">
          <label style="display:grid;gap:4px;font-size:12.5px;font-weight:700;color:var(--foreground);">
            📥 Incoming Leads
            <input type="number" min="0" id="inpInsLeads" class="fy-input" style="height:40px;background:var(--card);" value="0" oninput="previewCalcEr()">
          </label>
          <label style="display:grid;gap:4px;font-size:12.5px;font-weight:700;color:var(--foreground);">
            📝 Closed SPK / Orders
            <input type="number" min="0" id="inpInsSpk" class="fy-input" style="height:40px;background:var(--card);" value="0" oninput="previewCalcEr()">
          </label>
          <div style="display:grid;gap:4px;font-size:12.5px;font-weight:700;color:var(--fy-text);">
            <span>Lead → SPK Conv. Rate</span>
            <div id="lblInsLiveCvr" style="height:40px;border-radius:12px;background:var(--fy-soft);display:grid;place-items:center;font-size:14px;">0.00%</div>
          </div>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Performance Takeaway / Notes (Optional)
          <input type="text" id="inpInsNotes" class="fy-input" placeholder="e.g. Carousel hook drove strong save rate">
        </label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalInsightManual')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Save Metrics</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 5: INSIGHTS — AI AUTO-FILL / SMART PARSER & PROJECTION
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalInsightAi">
    <div class="fy-dialog">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:21px;font-weight:600;">✨ AI Insights Automation</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalInsightAi')">✕</button>
      </div>
      <div style="padding:6px 24px 22px;overflow-y:auto;display:grid;gap:18px;">
        <!-- Mode 1: Smart Paste Parser -->
        <div style="padding:16px;border-radius:18px;background:var(--muted);display:grid;gap:10px;">
          <div>
            <strong style="font-size:15px;">1. AI Smart Report Parser (Paste Any Raw Text)</strong>
            <p style="margin:3px 0 0;font-size:13px;color:var(--muted-foreground);">Paste messy analytics notes from Instagram Insights, TikTok Studio, spreadsheets, or branch WhatsApp messages — Gemini AI will extract &amp; structure every post automatically.</p>
          </div>
          <textarea id="inpRawInsightsText" class="fy-textarea" style="background:var(--card);" rows="4" placeholder="Example: Dec 5 NYC-SOHO IG Reel 'Winter Coat Styling' got 31.2K views, 1,850 likes, 92 comments, 410 saves, 160 shares, 230 clicks. TikTok version hit 74K views, 5,600 likes, 210 comments, 690 shares, 520 saves, 180 clicks..."></textarea>
          <div style="display:flex;justify-content:flex-end;">
            <button type="button" class="fy-btn-pill fy-primary" style="height:40px;" id="btnAiParseRaw" onclick="runAiParseRawInsights()">✨ Extract &amp; Save with AI</button>
          </div>
        </div>

        <!-- Mode 2: Auto-Generate from Content Hub -->
        <div style="padding:16px;border-radius:18px;background:var(--fy-soft);display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
          <div style="flex:1;min-width:220px;">
            <strong style="font-size:15px;">2. Auto-Generate Monthly Benchmarks from Content Hub</strong>
            <p style="margin:3px 0 0;font-size:13px;color:var(--muted-foreground);">Let Gemini AI evaluate your Content Hub briefs (Pillar, Funnel &amp; Platform) and populate realistic Instagram &amp; TikTok monthly benchmark analytics.</p>
          </div>
          <button type="button" class="fy-btn-pill fy-ghost" style="height:40px;" id="btnAiProjectContent" onclick="runAiProjectFromContent()">⚡ Auto-Populate Month</button>
        </div>
      </div>
    </div>
  </div>

  <!-- =====================================================================
       DIALOG 6: ADMIN — BRAND CRUD
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalGuideline">
    <form class="fy-dialog" onsubmit="submitGuidelineForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 id="modalGuidelineTitle" style="margin:0;font-size:21px;font-weight:600;">Brand Profile &amp; Guidelines</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalGuideline')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:12px;">
        <input type="hidden" id="inpGuidelineId" value="0">

        <div class="fy-media-box">
          <div class="fy-logo-thumb" id="previewBrandLogo">BR</div>
          <div style="flex:1;min-width:0;display:grid;gap:6px;">
            <span style="font-size:12.5px;font-weight:600;">Brand Logo</span>
            <div style="display:flex;gap:8px;">
              <input type="text" id="inpBrandLogoUrl" class="fy-input" style="height:38px;font-size:12.5px;flex:1;" placeholder="Upload image or paste logo URL..." oninput="refreshThumbPreview('previewBrandLogo', this.value, document.getElementById('inpGuidelineBrand').value)">
              <label class="fy-chip" style="height:38px;cursor:pointer;">
                <span>📤 Upload</span>
                <input type="file" accept="image/*" style="display:none;" onchange="handleMediaUpload(this, 'inpBrandLogoUrl', 'previewBrandLogo')">
              </label>
            </div>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Brand Name<input type="text" id="inpGuidelineBrand" class="fy-input" required></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">HQ / Primary Location<input type="text" id="inpBrandLocation" class="fy-input" required></label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Official Brand Website<input type="url" id="inpBrandWebsite" class="fy-input" required></label>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Instagram URL<input type="url" id="inpBrandIgUrl" class="fy-input"></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">TikTok URL<input type="url" id="inpBrandTtUrl" class="fy-input"></label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Brand Guideline — Persona &amp; Tone<textarea id="inpGuidelinePersona" class="fy-textarea" rows="2" required></textarea></label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Mandatory Keywords (comma-separated)<input type="text" id="inpGuidelineKeywords" class="fy-input" required></label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Guardrails &amp; Restrictions<textarea id="inpGuidelineRules" class="fy-textarea" rows="2" required></textarea></label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalGuideline')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Save Brand</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 7: ADMIN — BRANCH CRUD
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalBranch">
    <form class="fy-dialog" onsubmit="submitBranchForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 id="modalBranchTitle" style="margin:0;font-size:21px;font-weight:600;">Branch Profile</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalBranch')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:12px;">
        <div class="fy-media-box">
          <div class="fy-logo-thumb" id="previewBranchLogo">BR</div>
          <div style="flex:1;min-width:0;display:grid;gap:6px;">
            <span style="font-size:12.5px;font-weight:600;">Branch Logo (Optional — inherits Brand logo if blank)</span>
            <div style="display:flex;gap:8px;">
              <input type="text" id="inpBranchLogoUrl" class="fy-input" style="height:38px;font-size:12.5px;flex:1;" placeholder="Upload branch logo or paste URL..." oninput="refreshThumbPreview('previewBranchLogo', this.value, document.getElementById('inpMasterNama').value)">
              <label class="fy-chip" style="height:38px;cursor:pointer;">
                <span>📤 Upload</span>
                <input type="file" accept="image/*" style="display:none;" onchange="handleMediaUpload(this, 'inpBranchLogoUrl', 'previewBranchLogo')">
              </label>
            </div>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Branch Code<input type="text" id="inpMasterBranchId" class="fy-input" required></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Brand<input type="text" id="inpMasterBrand" class="fy-input" list="datalistDynamicBrands" required></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Branch Name<input type="text" id="inpMasterNama" class="fy-input" required></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">City / Region<input type="text" id="inpMasterKota" class="fy-input" required></label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Full Branch Address / Location<input type="text" id="inpMasterAlamat" class="fy-input" required></label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Branch Website / Landing Page URL<input type="url" id="inpMasterLanding" class="fy-input" required></label>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Instagram Handle<input type="text" id="inpMasterIg" class="fy-input"></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Instagram URL<input type="url" id="inpMasterIgUrl" class="fy-input"></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">TikTok Handle<input type="text" id="inpMasterTiktok" class="fy-input"></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">TikTok URL<input type="url" id="inpMasterTiktokUrl" class="fy-input"></label>
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">WhatsApp / Contact URL<input type="url" id="inpMasterWaUrl" class="fy-input"></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Mandatory Branch Hashtags<input type="text" id="inpMasterHashtag" class="fy-input"></label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Branch Brand Guideline &amp; Local Focus<textarea id="inpMasterFokus" class="fy-textarea" rows="2" required></textarea></label>

        <details style="padding:10px 12px;border-radius:14px;background:var(--muted);font-size:12.5px;">
          <summary style="cursor:pointer;font-weight:700;">Optional: Branch-Specific Auto-Post API Tokens (Overrides Global)</summary>
          <div style="margin-top:10px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;">
            <label style="display:grid;gap:4px;font-weight:600;">IG Business ID<input type="text" id="inpBranchIgBizId" class="fy-input" style="height:36px;font-size:12px;"></label>
            <label style="display:grid;gap:4px;font-weight:600;">IG Access Token<input type="password" id="inpBranchIgToken" class="fy-input" style="height:36px;font-size:12px;" placeholder="Keep existing if blank"></label>
            <label style="display:grid;gap:4px;font-weight:600;">TikTok Token<input type="password" id="inpBranchTtToken" class="fy-input" style="height:36px;font-size:12px;" placeholder="Keep existing if blank"></label>
          </div>
        </details>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalBranch')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Save Branch</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 8: ADMIN — USER & ACCESS RIGHTS CRUD
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalUser">
    <form class="fy-dialog" onsubmit="submitUserForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 id="modalUserTitle" style="margin:0;font-size:21px;font-weight:600;">Team Member &amp; Access</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalUser')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:12px;">
        <input type="hidden" id="inpUserId" value="0">

        <div class="fy-media-box">
          <div class="fy-user-photo" id="previewUserPhoto" style="background:#f4c9b4;">US</div>
          <div style="flex:1;min-width:0;display:grid;gap:6px;">
            <span style="font-size:12.5px;font-weight:600;">Profile Photo</span>
            <div style="display:flex;gap:8px;">
              <input type="text" id="inpUserPhotoUrl" class="fy-input" style="height:38px;font-size:12.5px;flex:1;" placeholder="Upload photo or paste avatar URL..." oninput="refreshThumbPreview('previewUserPhoto', this.value, document.getElementById('inpUserFullName').value)">
              <label class="fy-chip" style="height:38px;cursor:pointer;">
                <span>📤 Upload</span>
                <input type="file" accept="image/*" style="display:none;" onchange="handleMediaUpload(this, 'inpUserPhotoUrl', 'previewUserPhoto')">
              </label>
            </div>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Full Name<input type="text" id="inpUserFullName" class="fy-input" required></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Email Address<input type="email" id="inpUserEmail" class="fy-input" required></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Job Title<input type="text" id="inpUserJobTitle" class="fy-input"></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Status<select id="inpUserStatus" class="fy-input"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          <span id="lblUserPasswordHint">Sign-In Password (min 8 chars)</span>
          <input type="password" id="inpUserPassword" class="fy-input" placeholder="Set password (leave blank when editing to keep current)">
        </label>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Access Role (Permissions)
          <select id="inpUserRole" class="fy-input" required>
            <option value="Super Admin">Super Admin — Full System, Users, Brands, Branches &amp; AI Settings</option>
            <option value="Brand Manager">Brand Manager — App Branding, Brands, Branches &amp; Content Approval</option>
            <option value="Content Creator">Content Creator — Create Briefs, Asset Bank, Auto-Post, Insights &amp; AI</option>
            <option value="Viewer">Viewer — Read-Only Preview &amp; Copy</option>
          </select>
        </label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalUser')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Save User</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 9: ADD AUDIT URL
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalAudit">
    <form class="fy-dialog fy-dialog-sm" onsubmit="submitAuditForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:21px;font-weight:600;">Add Page to Audit</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalAudit')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;display:grid;gap:12px;">
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Page URL<input type="url" id="inpAuditUrl" class="fy-input" required></label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Brand<input type="text" id="inpAuditBrand" class="fy-input" list="datalistDynamicBrands" required></label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Promo End Date (Optional)<input type="text" id="inpAuditPromo" class="fy-input"></label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalAudit')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Add Page</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 10: ASSET BANK — UPLOAD ASSET(S) (GOOGLE DRIVE + LOCAL)
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalAssetUpload">
    <form class="fy-dialog" onsubmit="submitAssetUploadForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:21px;font-weight:600;">📤 Upload Brand / Branch Assets</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalAssetUpload')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:12px;">
        <div class="fy-media-box" style="flex-direction:column;align-items:stretch;gap:8px;">
          <strong style="font-size:13.5px;">Select Files (Images, Videos, PDFs, Design Files — Multiple Allowed)</strong>
          <input type="file" id="inpAssetFiles" multiple class="fy-input" style="height:auto;padding:10px;">
          <span style="font-size:12px;color:var(--fy-faint);">Or paste an external / Google Drive URL below if linking a remote asset:</span>
          <input type="url" id="inpAssetRemoteUrl" class="fy-input" style="height:38px;" placeholder="https://drive.google.com/file/d/... or https://...">
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Brand<input type="text" id="inpAssetBrand" class="fy-input" list="datalistDynamicBrands" required></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Branch (Optional)<select id="inpAssetBranch" class="fy-input"><option value="">— All Branches (Brand-Wide) —</option></select></label>
        </div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Asset Display Title (Optional — auto-named if uploading multiple)<input type="text" id="inpAssetTitle" class="fy-input" placeholder="e.g. Q4 Showroom Hero Key Visual"></label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Tags (comma-separated)<input type="text" id="inpAssetTags" class="fy-input" placeholder="hero, reels, showroom, logo"></label>
        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Usage Notes / Description<textarea id="inpAssetDesc" class="fy-textarea" rows="2" placeholder="Approved creative guidelines or campaign context..."></textarea></label>

        <label style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:14px;background:var(--fy-soft);cursor:pointer;font-size:13px;font-weight:600;">
          <input type="checkbox" id="chkAssetSyncGdrive" checked style="width:17px;height:17px;accent-color:var(--fy-700);">
          <span>☁️ Automatically upload &amp; sync to Google Drive (when Google Drive API is connected)</span>
        </label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalAssetUpload')">Cancel</button>
        <button type="submit" id="btnSubmitAssetUpload" class="fy-btn-pill fy-primary" style="height:42px;">Upload to Asset Bank</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 11: ASSET BANK — RENAME / EDIT ASSET
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalAssetEdit">
    <form class="fy-dialog fy-dialog-sm" onsubmit="submitAssetEditForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:20px;font-weight:600;">✏️ Rename &amp; Edit Asset</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalAssetEdit')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;display:grid;gap:11px;">
        <input type="hidden" id="inpEditAssetId" value="0">
        <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Display Title<input type="text" id="inpEditAssetTitle" class="fy-input" required></label>
        <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">File Name (Synced to Google Drive if linked)<input type="text" id="inpEditAssetFileName" class="fy-input" required></label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Brand<input type="text" id="inpEditAssetBrand" class="fy-input" list="datalistDynamicBrands" required></label>
          <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Branch<select id="inpEditAssetBranch" class="fy-input"><option value="">Brand-Wide</option></select></label>
        </div>
        <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Tags<input type="text" id="inpEditAssetTags" class="fy-input"></label>
        <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Description<textarea id="inpEditAssetDesc" class="fy-textarea" rows="2"></textarea></label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalAssetEdit')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Save Changes</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 12: ASSET BANK — EXTERNAL BATCH SHARE LINK (PASSWORD + EXPIRY)
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalShareAssets">
    <form class="fy-dialog" onsubmit="submitShareAssetsForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:21px;font-weight:600;">🔗 Share Assets with External Partners</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalShareAssets')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:13px;">
        <div id="shareAssetsCountPill" style="padding:10px 14px;border-radius:14px;background:var(--fy-soft);font-size:13px;font-weight:700;color:var(--fy-text);"></div>

        <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Share Collection Title
          <input type="text" id="inpShareTitle" class="fy-input" required placeholder="e.g. Agency Press &amp; Reels Kit — December">
        </label>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Access Protection
            <select id="selShareProtection" class="fy-input" onchange="document.getElementById('wrapSharePassword').style.display = this.value === 'password' ? 'grid' : 'none'">
              <option value="public">🔓 Public Link (No Password)</option>
              <option value="password">🔒 Password Protected</option>
            </select>
          </label>

          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
            Expiration Time Limit
            <select id="selShareExpiry" class="fy-input" onchange="document.getElementById('wrapShareCustomExp').style.display = this.value === 'custom' ? 'grid' : 'none'">
              <option value="24h">24 Hours</option>
              <option value="7d" selected>7 Days</option>
              <option value="30d">30 Days</option>
              <option value="1h">1 Hour</option>
              <option value="custom">Custom Date &amp; Time</option>
              <option value="never">No Expiration</option>
            </select>
          </label>
        </div>

        <label id="wrapSharePassword" style="display:none;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Set Share Password (Required for external recipient)
          <input type="text" id="inpSharePassword" class="fy-input" placeholder="e.g. BrandKit2026!">
        </label>

        <label id="wrapShareCustomExp" style="display:none;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
          Custom Expiration Date &amp; Time
          <input type="datetime-local" id="inpShareCustomExp" class="fy-input">
        </label>

        <div id="shareResultBox" style="display:none;padding:14px;border-radius:16px;background:var(--muted);gap:8px;flex-direction:column;">
          <strong style="font-size:13px;color:var(--fy-text);">✅ External Share Link Ready:</strong>
          <div style="display:flex;gap:8px;">
            <input type="text" id="inpGeneratedShareUrl" class="fy-input" style="height:40px;flex:1;font-family:monospace;font-size:12.5px;" readonly>
            <button type="button" class="fy-btn-sm fy-primary" style="height:40px;padding:0 16px;" onclick="copyTextById('inpGeneratedShareUrl', 'External Share URL')">Copy Link</button>
          </div>
        </div>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalShareAssets')">Close</button>
        <button type="submit" id="btnCreateShareLink" class="fy-btn-pill fy-primary" style="height:42px;">Generate Share Link</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 13: AUTO POST — INSTANT & SCHEDULED IG / TIKTOK COMPOSER
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalAutopost">
    <form class="fy-dialog" onsubmit="submitAutopostForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 id="modalAutopostTitle" style="margin:0;font-size:21px;font-weight:600;">🚀 Auto-Post to Instagram &amp; TikTok</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalAutopost')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;overflow-y:auto;display:grid;gap:12px;">
        <input type="hidden" id="inpAutopostId" value="0">

        <label style="display:grid;gap:5px;font-size:12.5px;font-weight:700;color:var(--fy-text);padding:10px 12px;border-radius:14px;background:var(--fy-soft);">
          Connected Content Hub Brief (Auto-fills Branch, Title &amp; AI Captions)
          <select id="selAutopostBrief" class="fy-input" style="height:40px;background:var(--card);" onchange="prefillAutopostFromBrief(this.value)">
            <option value="0">✨ Create &amp; Link New Brief Automatically</option>
          </select>
        </label>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Target Branch<select id="inpAutopostBranch" class="fy-input" required></select></label>
          <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Post Title<input type="text" id="inpAutopostTitle" class="fy-input" required placeholder="e.g. Weekend Launch Reel"></label>
        </div>

        <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:10px;">
          <div style="padding:10px 12px;border-radius:14px;background:var(--muted);display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <strong style="font-size:12.5px;">Platforms:</strong>
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;cursor:pointer;">
              <input type="checkbox" id="chkApIg" checked style="accent-color:#e1306c;width:16px;height:16px;"> 📸 Instagram
            </label>
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;cursor:pointer;">
              <input type="checkbox" id="chkApTt" checked style="accent-color:var(--fy-700);width:16px;height:16px;"> 🎬 TikTok
            </label>
          </div>
          <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
            IG Format
            <select id="inpAutopostIgType" class="fy-input" style="height:42px;">
              <option value="REELS">Reels / Video</option>
              <option value="IMAGE">Feed Photo</option>
              <option value="STORIES">Instagram Story</option>
            </select>
          </label>
        </div>

        <div style="padding:12px;border-radius:14px;background:var(--muted);display:grid;gap:8px;">
          <label style="display:grid;gap:4px;font-size:12.5px;font-weight:600;">
            Attach Creative from Asset Bank (or Upload / Paste URL)
            <select id="selAutopostAsset" class="fy-input" style="height:38px;background:var(--card);" onchange="onSelectAutopostAsset(this.value)">
              <option value="0">— Custom Upload / Direct Media URL —</option>
            </select>
          </label>
          <div style="display:flex;gap:8px;">
            <input type="text" id="inpAutopostMediaUrl" class="fy-input" style="height:38px;flex:1;background:var(--card);font-size:12.5px;" placeholder="https://... or upload photo/video">
            <label class="fy-chip" style="height:38px;cursor:pointer;">
              <span>📤 Upload</span>
              <input type="file" accept="image/*,video/*" style="display:none;" onchange="handleMediaUpload(this, 'inpAutopostMediaUrl', '')">
            </label>
          </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
          <label style="display:grid;gap:4px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
            📸 Instagram Caption
            <textarea id="inpAutopostCaptionIg" class="fy-textarea" rows="4" placeholder="Instagram caption + hashtags..."></textarea>
          </label>
          <label style="display:grid;gap:4px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
            🎬 TikTok Caption
            <textarea id="inpAutopostCaptionTt" class="fy-textarea" rows="4" placeholder="TikTok caption (defaults to IG caption if blank)..."></textarea>
          </label>
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;align-items:end;">
          <label style="display:grid;gap:4px;font-size:13px;font-weight:700;color:var(--foreground);">
            Publishing Mode
            <select id="selAutopostMode" class="fy-input" onchange="document.getElementById('wrapAutopostSchedTime').style.opacity = this.value === 'Scheduled' ? '1' : '0.45'">
              <option value="Instant">⚡ Publish Instantly Now</option>
              <option value="Scheduled">📅 Schedule Date &amp; Time</option>
            </select>
          </label>
          <label id="wrapAutopostSchedTime" style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);opacity:0.45;">
            Scheduled Date &amp; Time
            <input type="datetime-local" id="inpAutopostScheduledAt" class="fy-input">
          </label>
        </div>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalAutopost')">Cancel</button>
        <button type="submit" id="btnSubmitAutopost" class="fy-btn-pill fy-primary" style="height:42px;">🚀 Confirm Auto-Post</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 14: CHANGE OWN PASSWORD
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalChangePassword">
    <form class="fy-dialog fy-dialog-sm" onsubmit="submitChangePasswordForm(event)">
      <div style="padding:22px 24px 12px;display:flex;align-items:center;justify-content:space-between;">
        <h2 style="margin:0;font-size:20px;font-weight:600;">🔑 Change Sign-In Password</h2>
        <button type="button" class="fy-circle-btn" style="width:36px;height:36px;background:var(--muted);" onclick="closeModal('modalChangePassword')">✕</button>
      </div>
      <div style="padding:6px 24px 20px;display:grid;gap:12px;">
        <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">Current Password<input type="password" id="inpCurPass" class="fy-input" required></label>
        <label style="display:grid;gap:4px;font-size:13px;font-weight:600;color:var(--muted-foreground);">New Password (min 8 chars)<input type="password" id="inpNewPass" class="fy-input" minlength="8" required></label>
      </div>
      <div style="padding:14px 24px 20px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="closeModal('modalChangePassword')">Cancel</button>
        <button type="submit" class="fy-btn-pill fy-primary" style="height:42px;">Update Password</button>
      </div>
    </form>
  </div>

  <!-- =====================================================================
       DIALOG 15: CONFIRMATION DIALOG
       ===================================================================== -->
  <div class="fy-modal-backdrop" id="modalConfirm">
    <div class="fy-dialog fy-dialog-sm" style="padding:24px;">
      <h2 id="confirmTitle" style="margin:0;font-size:21px;font-weight:600;">Confirm Action</h2>
      <p id="confirmMsg" style="margin:10px 0 22px;color:var(--muted-foreground);font-size:14.5px;"></p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="fy-btn-pill fy-ghost" style="height:42px;" onclick="resolveConfirm(false)">Cancel</button>
        <button type="button" id="btnConfirmOk" class="fy-btn-pill fy-primary" style="height:42px;" onclick="resolveConfirm(true)">Confirm</button>
      </div>
    </div>
  </div>

  <!-- CENTERED PILL TOAST -->
  <div class="fy-toast-wrap" id="toastStack" aria-live="polite"></div>

</div>

<script src="assets/js/app.js?v=8.0"></script>
</body>
</html>
