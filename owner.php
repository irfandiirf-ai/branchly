<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Env.php';
require_once __DIR__ . '/app/MasterDatabase.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Security.php';

use App\Auth;
use App\MasterDatabase;
use App\Security;

Security::sendHeaders();
Auth::startSession();

if (isset($_GET['logout'])) {
    Auth::logoutOwner();
    header('Location: owner.php');
    exit;
}

$isOwner = Auth::isOwnerLoggedIn();
$platform = MasterDatabase::getPlatformProfile();
$platformName = $platform['platform_name'] ?: 'Branchly';
$usingDefaultPw = MasterDatabase::getSetting('OWNER_USING_DEFAULT_PW', '1') === '1';
$ringSizes = [300, 372, 452, 542, 644, 758, 884, 1000];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Owner Console — <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php if (!$isOwner): ?>
  <link rel="stylesheet" href="assets/css/login.css?v=8.2">
</head>
<body>
<div id="flooPortal" class="floo-signin">
  <svg class="floo-defs" aria-hidden="true">
    <symbol id="floo-mail" viewBox="0 0 24 24">
      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
        <path d="M10 20H14C17.7712 20 19.6569 20 20.8284 18.8284C22 17.6569 22 15.7712 22 12C22 8.22876 22 6.34315 20.8284 5.17157C19.6569 4 17.7712 4 14 4H10C6.22876 4 4.34315 4 3.17157 5.17157C2 6.34315 2 8.22876 2 12C2 15.7712 2 17.6569 3.17157 18.8284C4.34315 20 6.22876 20 10 20Z" />
        <path d="M6 8L8.1589 9.79908C9.99553 11.3296 10.9139 12.0949 12 12.0949C13.0861 12.0949 14.0045 11.3296 15.8411 9.79908L18 8" />
      </g>
    </symbol>
    <symbol id="floo-lock" viewBox="0 0 24 24">
      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
        <path d="M8 22H16C18.8284 22 20.2426 22 21.1213 21.1213C22 20.2426 22 18.8284 22 16C22 13.1716 22 11.7574 21.1213 10.8787C20.2426 10 18.8284 10 16 10H8C5.17157 10 3.75736 10 2.87868 10.8787C2 11.7574 2 13.1716 2 16C2 18.8284 2 20.2426 2.87868 21.1213C3.75736 22 5.17157 22 8 22Z" />
        <path d="M12 14V18M6 10V8C6 4.68629 8.68629 2 12 2C15.3137 2 18 4.68629 18 8V10" />
      </g>
    </symbol>
    <symbol id="floo-arrow" viewBox="0 0 24 24">
      <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 12H20M14 18L20 12L14 6" />
    </symbol>
  </svg>

  <div class="glow"></div>
  <svg class="rings" viewBox="0 0 2000 2000" aria-hidden="true">
    <defs>
      <linearGradient id="floo-arc-gradient" gradientUnits="userSpaceOnUse" x1="300" y1="300" x2="1700" y2="1700">
        <stop stop-color="#02EEFF" />
        <stop offset=".55" stop-color="#7FA0FF" />
        <stop offset="1" stop-color="#4B64BF" />
      </linearGradient>
    </defs>
    <circle class="wave" cx="1000" cy="1000" r="300" />
    <?php foreach ($ringSizes as $index => $radius):
        $length = 9 + ($index % 3) * 5;
        $rest = 100 - $length;
        $offset = -(($index * 37) % 100);
        $dur = 38 + $index * 12;
        $delay = round(-$index * 7.3, 2);
        $revClass = ($index % 2 === 1) ? 'reverse' : '';
    ?>
      <circle class="base" cx="1000" cy="1000" r="<?= $radius ?>" />
      <circle class="arc <?= $revClass ?>" cx="1000" cy="1000" r="<?= $radius ?>" pathLength="100" stroke-dasharray="<?= $length ?> <?= $rest ?>" stroke-dashoffset="<?= $offset ?>" style="--duration: <?= $dur ?>s; animation-delay: <?= $delay ?>s;" />
    <?php endforeach; ?>
  </svg>

  <header class="top">
    <a href="owner.php" class="floo-brand-pill">
      <span style="padding:4px 9px;border-radius:8px;background:#0b0b0f;color:#fff;font-size:11px;font-weight:800;letter-spacing:0.06em;">OWNER</span>
      <span><?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?> Console</span>
    </a>
    <a href="login.php" class="join" style="text-decoration:none;">
      <span class="join-lbl">Portal Customer</span>
      <strong>Sign In →</strong>
    </a>
  </header>

  <main class="col">
    <div style="display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:999px;background:#0b0b0f;color:#fff;font-size:11px;font-weight:700;letter-spacing:0.06em;margin:0 auto 12px;">
      <span>🛡️ VENDOR &amp; LICENSE CONTROL</span>
    </div>
    <h1 class="rise">Owner Sign In.</h1>
    <p class="sub rise">Kelola Serial Number, lisensi customer, dan database terisolasi.</p>

    <div id="ownerAlert" class="floo-alert" role="alert"></div>

    <form onsubmit="submitOwnerLogin(event)" style="display:flex;flex-direction:column;">
      <label class="field rise">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-mail" /></svg>
        <input type="email" id="inpOwnerEmail" placeholder="Owner email" required autocomplete="email" autofocus>
      </label>
      <label class="field rise">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-lock" /></svg>
        <input type="password" id="inpOwnerPassword" placeholder="Password" required autocomplete="current-password">
      </label>
      <button id="btnOwnerLogin" class="primary rise" type="submit">
        <span id="lblOwnerLoginBtn">Masuk Owner Console</span>
        <svg viewBox="0 0 24 24"><use href="#floo-arrow" /></svg>
      </button>
    </form>
  </main>

  <footer class="foot">
    <span><?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?> — Owner License &amp; Tenant Manager</span>
    <nav>
      <a href="login.php">Customer Login</a>
      <a href="activate.php">Aktivasi Serial</a>
    </nav>
  </footer>
</div>
<script>
  async function submitOwnerLogin(e) {
    e.preventDefault();
    const alertEl = document.getElementById('ownerAlert');
    alertEl.className = 'floo-alert';
    const btn = document.getElementById('btnOwnerLogin');
    const lbl = document.getElementById('lblOwnerLoginBtn');
    btn.disabled = true;
    lbl.textContent = 'Memeriksa...';

    try {
      const res = await fetch('owner_api.php?action=owner_login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          email: document.getElementById('inpOwnerEmail').value.trim(),
          password: document.getElementById('inpOwnerPassword').value
        })
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.error || 'Login gagal');
      window.location.reload();
    } catch (err) {
      alertEl.textContent = err.message;
      alertEl.className = 'floo-alert is-error';
      btn.disabled = false;
      lbl.textContent = 'Masuk Owner Console';
    }
  }
</script>
</body>
</html>
<?php exit; endif; ?>

  <script>
    (function () {
      try {
        if (localStorage.getItem('branchly_theme') === 'dark') {
          document.documentElement.classList.add('fy-dark-html');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="assets/css/app.css?v=8.0">
  <style>
    .own-kpi-row {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 16px;
    }
    @media (max-width: 1120px) {
      .own-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 580px) {
      .own-kpi-row { grid-template-columns: 1fr; }
    }
    .own-bento-2 {
      display: grid;
      grid-template-columns: 1.05fr 1fr;
      gap: 16px;
      margin-top: 16px;
    }
    @media (max-width: 1020px) {
      .own-bento-2 { grid-template-columns: 1fr; }
    }
    .own-code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 12.5px;
      font-weight: 700;
      padding: 4px 8px;
      border-radius: 8px;
      background: var(--fy-soft);
      color: var(--fy-text);
      white-space: nowrap;
    }
    .own-table-wrap { overflow-x: auto; }
    .own-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13.5px;
    }
    .own-table th {
      text-align: left;
      padding: 11px 12px;
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--muted-foreground);
      border-bottom: 1px solid var(--border);
      white-space: nowrap;
    }
    .own-table td {
      padding: 13px 12px;
      border-bottom: 1px solid var(--border);
      vertical-align: middle;
    }
    .own-badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11.5px;
      font-weight: 700;
      white-space: nowrap;
    }
    .own-badge.is-green { background: var(--fy-soft); color: var(--fy-text); }
    .own-badge.is-blue { background: rgba(59, 130, 246, 0.14); color: #2563eb; }
    .own-badge.is-amber { background: var(--fy-amber-bg); color: var(--fy-amber); }
    .own-badge.is-red { background: var(--fy-rose-bg); color: var(--fy-rose); }
    .own-warn-banner {
      display: none;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      padding: 13px 18px;
      margin-bottom: 16px;
      border-radius: 18px;
      background: var(--fy-amber-bg);
      color: var(--fy-amber);
      font-size: 13.5px;
      font-weight: 600;
    }
  </style>
</head>
<body>

<div class="fy-root" id="fyRoot">
  <div class="fy-shell">

    <!-- LEFT FLOATING SIDEBAR ISLAND -->
    <aside class="fy-sidebar fy-scroll" aria-label="Owner Console Navigation">
      <div class="fy-logo-row" onclick="switchOwnerView('overview')" style="cursor:pointer;">
        <div style="width:40px;height:40px;border-radius:11px;display:grid;place-items:center;overflow:hidden;flex:none;">
          <svg viewBox="0 0 32 32" width="38" height="38" fill="none" stroke="currentColor" stroke-width="3.1" stroke-linecap="round" stroke-linejoin="round" style="color:var(--fy-mark);" aria-hidden="true">
            <rect x="3.5" y="3.5" width="25" height="25" rx="8.5" />
            <path d="M16 23.5v-9" />
            <path d="M16 16c0-4.2 2.9-6.9 7-6.9 0 4.2-2.9 6.9-7 6.9Z" />
            <path d="M16 19c0-3.3-2.3-5.4-5.6-5.4 0 3.3 2.3 5.4 5.6 5.4Z" />
          </svg>
        </div>
        <div style="min-width:0;flex:1;">
          <span id="lblOwnPlatformName" style="display:block;font-size:20px;font-weight:700;letter-spacing:-0.03em;line-height:1.15;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?></span>
          <span style="display:block;font-size:11.5px;color:var(--fy-faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Owner Control Hub</span>
        </div>
      </div>

      <div class="fy-nav-wrap" id="sidebarNavWrap">
        <span class="fy-rail-indicator" id="sidebarRailIndicator" aria-hidden="true"></span>

        <p class="fy-nav-group-label">License Hub</p>
        <ul class="fy-nav-list">
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in active" data-view="overview" onclick="switchOwnerView('overview')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>
              <span>Overview</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="serials" onclick="switchOwnerView('serials')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/></svg>
              <span>Serial Numbers</span>
              <span class="fy-nav-count" id="navAvailSerials">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="tenants" onclick="switchOwnerView('tenants')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01"/></svg>
              <span>Workspaces &amp; DB</span>
              <span id="navTotalTenants" style="margin-left:auto;font-size:12px;color:var(--fy-faint);">0</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="audit" onclick="switchOwnerView('audit')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
              <span>Audit Log</span>
            </button>
          </li>
        </ul>

        <p class="fy-nav-group-label" style="margin-top:18px;">Platform</p>
        <ul class="fy-nav-list">
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="branding" onclick="switchOwnerView('branding')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
              <span>Branding &amp; Order</span>
            </button>
          </li>
          <li>
            <button type="button" class="fy-nav-btn fy-focus-in" data-view="security" onclick="switchOwnerView('security')">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
              <span>Owner Security</span>
            </button>
          </li>
        </ul>
      </div>

      <!-- SWIRL SIDEBAR CARD -->
      <div class="fy-swirl" style="margin:auto 18px 0;border-radius:20px;padding:18px 16px 16px;">
        <span style="display:grid;width:28px;height:28px;place-items:center;border-radius:50%;background:#eef6f1;color:#071a10;">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m21 2-9.6 9.6"/></svg>
        </span>
        <p style="margin:12px 0 0;font-size:18px;font-weight:600;line-height:1.2;letter-spacing:-0.02em;">Serial Quota</p>
        <p style="margin:6px 0 0;font-size:12px;color:#b9d4c3;" id="sidebarSwirlSub">0 active · 0% used</p>
        <div style="margin-top:12px;height:6px;overflow:hidden;border-radius:999px;background:rgb(238 246 241 / 0.18);">
          <div id="sidebarSerialBar" style="height:100%;width:0%;border-radius:999px;background:#eef6f1;transition:width 0.8s var(--e-out);"></div>
        </div>
        <button type="button" onclick="switchOwnerView('serials')" style="margin-top:16px;width:100%;border:none;border-radius:999px;background:var(--fy-800);color:#eef6f1;padding:10px;font-family:inherit;font-size:13.5px;font-weight:600;cursor:pointer;transition:background 0.2s ease;">
          + Generate Serial
        </button>
      </div>
    </aside>

    <!-- MAIN COLUMN -->
    <div class="fy-main-col">

      <!-- FLOATING PILL TOPBAR -->
      <header class="fy-topbar">
        <form role="search" class="fy-search-wrap" onsubmit="event.preventDefault()">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input
            type="search"
            id="ownerGlobalSearch"
            class="fy-search-input"
            autocomplete="off"
            placeholder="Cari serial, workspace, email customer... (press /)"
            oninput="handleOwnerSearch(this.value)"
          >
        </form>

        <div style="margin-left:auto;display:flex;align-items:center;gap:10px;">
          <a href="landing.php" target="_blank" class="fy-chip fy-focus" style="text-decoration:none;display:none;" id="btnTopLanding">
            <span>🌐 Landing</span>
          </a>
          <a href="activate.php" target="_blank" class="fy-chip fy-focus" style="text-decoration:none;display:none;" id="btnTopActivate">
            <span>🔑 Aktivasi</span>
          </a>
          <a href="login.php" target="_blank" class="fy-chip fy-focus" style="text-decoration:none;display:none;" id="btnTopCustomerPortal">
            <span>🚪 Login</span>
          </a>
          <style>@media(min-width:980px){#btnTopLanding,#btnTopActivate,#btnTopCustomerPortal{display:inline-flex!important;}}</style>

          <button type="button" class="fy-circle-btn fy-focus" onclick="toggleTheme()" aria-label="Toggle Light or Dark Theme" title="Switch Theme">
            <svg id="iconSun" style="display:none;" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="5"/><path d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72 1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
            <svg id="iconMoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
          </button>

          <div style="position:relative;">
            <button type="button" id="btnOwnerPill" onclick="toggleOwnerMenu()" class="fy-focus" style="appearance:none;border:none;background:var(--card);display:flex;align-items:center;gap:10px;border-radius:999px;padding:4px 12px 4px 4px;cursor:pointer;text-align:left;box-shadow:var(--fy-shadow);">
              <span class="fy-user-photo" id="lblOwnerAvatar" style="width:38px;height:38px;background:var(--fy-soft);color:var(--fy-text);font-size:13px;box-shadow:none;">OW</span>
              <span style="display:none;" id="topbarOwnerMeta">
                <strong id="lblTopbarOwnerName" style="display:block;font-size:13.5px;line-height:1.2;color:var(--foreground);max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Platform Owner</strong>
                <span style="display:block;font-size:11.5px;color:var(--fy-text);font-weight:600;" id="lblOwnDbDriver">SQLITE</span>
              </span>
            </button>

            <div class="fy-tray-popover" id="ownerMenuPopover" role="dialog" aria-label="Owner Session">
              <div style="display:grid;gap:6px;margin-bottom:10px;">
                <strong style="font-size:14px;" id="lblPopOwnerName">Platform Owner</strong>
                <span style="font-size:12px;color:var(--muted-foreground);" id="lblPopOwnerEmail">owner@branchly.app</span>
              </div>
              <div style="display:flex;gap:8px;padding-top:10px;border-top:1px solid var(--border);">
                <button type="button" class="fy-btn-sm fy-ghost" style="flex:1;justify-content:center;" onclick="switchOwnerView('security');toggleOwnerMenu(false);">🛡️ Security</button>
                <a href="owner.php?logout=1" class="fy-btn-sm" style="flex:1;justify-content:center;text-decoration:none;background:var(--fy-rose-bg);color:var(--fy-rose);display:inline-flex;align-items:center;">🚪 Sign Out</a>
              </div>
            </div>
          </div>
        </div>
      </header>
      <style>@media(min-width:1180px){#topbarOwnerMeta{display:block!important;}}</style>

      <!-- FLOATING MAIN BOARD -->
      <main class="fy-board fy-scroll" id="mainBoard">

        <div id="defaultPwWarning" class="own-warn-banner">
          <span>⚠️ Anda masih menggunakan password default Owner. Demi keamanan komersial, segera ubah email &amp; password Anda.</span>
          <button type="button" class="fy-btn-sm" style="background:#92400e;color:#fff;" onclick="switchOwnerView('security')">Ganti Password Sekarang →</button>
        </div>

        <!-- VIEW 1: OVERVIEW -->
        <div id="view-overview" class="fy-view-pane active">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Owner Overview">Owner Overview</h1>
              <p class="fy-view-sub">Pantau aktivasi serial number, status lisensi customer, dan isolasi database dalam satu tempat.</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;">
              <button type="button" class="fy-btn-pill fy-primary fy-magnetic fy-focus" onclick="switchOwnerView('serials')">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Generate Serial</span>
              </button>
              <button type="button" class="fy-btn-pill fy-ghost fy-magnetic fy-focus" onclick="switchOwnerView('tenants')">
                <span>Kelola Workspaces</span>
              </button>
            </div>
          </div>

          <div class="own-kpi-row">
            <article class="fy-card fy-hero fy-lift" style="--stagger:0;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">Customer Workspaces</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="switchOwnerView('tenants')" aria-label="View Workspaces">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;" id="kpiTotalTenants">0</p>
              <p style="margin:0;font-size:12.5px;color:#b9e6cb;" id="kpiActiveSub">0 aktif dengan DB terpisah</p>
            </article>

            <article class="fy-card fy-lift" style="--stagger:1;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">Serial Tersedia</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="switchOwnerView('serials')" aria-label="View Serials">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;" id="kpiAvailSerials">0</p>
              <p style="margin:0;font-size:12.5px;color:var(--muted-foreground);">Siap dikirim ke customer baru</p>
            </article>

            <article class="fy-card fy-lift" style="--stagger:2;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">Serial Teraktivasi</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="switchOwnerView('serials')" aria-label="View Activated Serials">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;" id="kpiUsedSerials">0</p>
              <p style="margin:0;font-size:12.5px;color:var(--muted-foreground);">Sudah dipakai untuk aktivasi</p>
            </article>

            <article class="fy-card fy-lift" style="--stagger:3;display:flex;flex-direction:column;min-height:156px;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <h2 style="margin:0;font-size:16px;font-weight:500;">Suspended / Expired</h2>
                <button type="button" class="fy-stat-arrow fy-focus" onclick="switchOwnerView('tenants')" aria-label="View Blocked Workspaces">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="7 7 17 7 17 17"/></svg>
                </button>
              </div>
              <p style="margin:auto 0 8px;padding-top:12px;font-size:46px;font-weight:600;line-height:1;letter-spacing:-0.04em;color:var(--fy-rose);" id="kpiBlockedTenants">0</p>
              <p style="margin:0;font-size:12.5px;color:var(--muted-foreground);">Butuh perpanjangan atau reaktivasi</p>
            </article>
          </div>

          <div class="own-bento-2">
            <form class="fy-card" onsubmit="quickGenerateSerial(event)" style="display:grid;gap:13px;align-content:start;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <div>
                  <h2 style="margin:0;font-size:18px;font-weight:600;letter-spacing:-0.02em;">Quick Issue Serial</h2>
                  <p style="margin:3px 0 0;font-size:13px;color:var(--muted-foreground);">Buat 1 serial cepat saat customer baru order.</p>
                </div>
                <span class="fy-tag fy-tag-accent">Instant Key</span>
              </div>

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                  Paket / Plan
                  <input type="text" id="qGenPlan" class="fy-input" value="Pro Plan" required>
                </label>
                <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                  Masa Aktif
                  <select id="qGenDays" class="fy-input">
                    <option value="30">30 Hari</option>
                    <option value="90">90 Hari</option>
                    <option value="365" selected>1 Tahun (365 Hari)</option>
                    <option value="0">Lifetime</option>
                  </select>
                </label>
              </div>
              <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                Nama / Label Customer (Opsional)
                <input type="text" id="qGenCustomer" class="fy-input" placeholder="mis. PT Nusantara Digital">
              </label>
              <button type="submit" class="fy-btn-pill fy-primary" style="justify-self:start;">+ Buat &amp; Salin Serial</button>
            </form>

            <div class="fy-card" style="display:grid;gap:12px;align-content:start;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <h2 style="margin:0;font-size:18px;font-weight:600;letter-spacing:-0.02em;">Recent Workspaces</h2>
                <button type="button" class="fy-btn-sm fy-ghost" onclick="switchOwnerView('tenants')">Lihat Semua →</button>
              </div>
              <div id="overviewRecentTenants" style="display:grid;gap:8px;"></div>
            </div>
          </div>
        </div>

        <!-- VIEW 2: SERIAL NUMBERS -->
        <div id="view-serials" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Serial Numbers">Serial Numbers</h1>
              <p class="fy-view-sub">Generate serial number komersial dan bagikan link aktivasi ke customer baru.</p>
            </div>
          </div>

          <form class="fy-card" onsubmit="generateSerialsForm(event)" style="display:grid;gap:14px;margin-bottom:16px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;">
              <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                Nama Paket / Plan
                <input type="text" id="genPlanName" class="fy-input" value="Pro Plan" required>
              </label>
              <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                Masa Aktif
                <select id="genDurationPreset" class="fy-input" onchange="toggleCustomDuration()">
                  <option value="30">30 Hari (Trial / Bulanan)</option>
                  <option value="90">90 Hari (3 Bulan)</option>
                  <option value="365" selected>1 Tahun (365 Hari)</option>
                  <option value="0">Lifetime (Selamanya)</option>
                  <option value="custom">Custom Hari...</option>
                </select>
              </label>
              <label id="wrapGenCustomDays" style="display:none;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                Jumlah Hari (0 = Lifetime)
                <input type="number" id="genCustomDays" class="fy-input" min="0" value="180">
              </label>
              <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                Jumlah Serial (1–20)
                <input type="number" id="genCount" class="fy-input" min="1" max="20" value="1" required>
              </label>
              <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                Label Customer (Opsional)
                <input type="text" id="genCustomerLabel" class="fy-input" placeholder="mis. PT Maju Jaya">
              </label>
              <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
                Kontak / Order Ref (Opsional)
                <input type="text" id="genCustomerContact" class="fy-input" placeholder="WA / Invoice #">
              </label>
            </div>

            <div style="padding:12px 14px;border-radius:16px;background:var(--muted);display:grid;gap:10px;">
              <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                <span style="font-size:12.5px;font-weight:700;color:var(--foreground);">Kuota Paket (0 = Unlimited)</span>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <button type="button" class="fy-btn-sm fy-ghost" onclick="applyQuotaPreset(2,5,5,500,'Starter Plan')">Starter (2/5/5/500MB)</button>
                  <button type="button" class="fy-btn-sm fy-ghost" onclick="applyQuotaPreset(10,25,25,2048,'Pro Plan')">Pro (10/25/25/2GB)</button>
                  <button type="button" class="fy-btn-sm fy-ghost" onclick="applyQuotaPreset(0,0,0,0,'Enterprise Plan')">Unlimited</button>
                </div>
              </div>
              <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;">
                <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
                  Max Brands
                  <input type="number" id="genMaxBrands" class="fy-input" min="0" value="0">
                </label>
                <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
                  Max Branches
                  <input type="number" id="genMaxBranches" class="fy-input" min="0" value="0">
                </label>
                <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
                  Max Users
                  <input type="number" id="genMaxUsers" class="fy-input" min="0" value="0">
                </label>
                <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
                  Max Storage (MB)
                  <input type="number" id="genMaxStorageMb" class="fy-input" min="0" value="0">
                </label>
              </div>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
              <input type="text" id="genNotes" class="fy-input" style="flex:1;min-width:220px;" placeholder="Catatan internal (opsional)...">
              <button type="submit" class="fy-btn-pill fy-primary" id="btnGenSerials">+ Generate Serial Number</button>
            </div>
          </form>

          <div class="fy-card" style="display:grid;gap:14px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
              <h2 style="margin:0;font-size:17px;">Daftar Serial Numbers</h2>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <input type="search" id="serialSearch" class="fy-input" style="width:220px;height:38px;" placeholder="Cari serial / customer..." oninput="renderSerialsTable()">
                <select id="serialFilterStatus" class="fy-input" style="width:150px;height:38px;" onchange="renderSerialsTable()">
                  <option value="all">Semua Status</option>
                  <option value="available">Available</option>
                  <option value="activated">Activated</option>
                  <option value="revoked">Revoked</option>
                </select>
              </div>
            </div>

            <div class="own-table-wrap">
              <table class="own-table">
                <thead>
                  <tr>
                    <th>Serial Number</th>
                    <th>Plan &amp; Durasi</th>
                    <th>Customer / Catatan</th>
                    <th>Status</th>
                    <th>Dipakai Oleh</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody id="tbodySerials"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- VIEW 3: CUSTOMER WORKSPACES & DATABASES -->
        <div id="view-tenants" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Workspaces & DB">Workspaces &amp; Isolated DBs</h1>
              <p class="fy-view-sub">Setiap customer memiliki database dan folder upload terpisah. Kelola status, masa aktif, reset password, atau backup.</p>
            </div>
            <input type="search" id="tenantSearch" class="fy-input" style="width:260px;" placeholder="Cari workspace / email / kode..." oninput="renderTenantsTable()">
          </div>

          <div class="fy-card">
            <div class="own-table-wrap">
              <table class="own-table">
                <thead>
                  <tr>
                    <th>Workspace &amp; Kode</th>
                    <th>Admin Utama</th>
                    <th>Serial &amp; Plan</th>
                    <th>Database Terisolasi</th>
                    <th>Masa Aktif &amp; Status</th>
                    <th>Login Terakhir</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody id="tbodyTenants"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- VIEW 4: PLATFORM BRANDING & ORDER -->
        <div id="view-branding" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Branding & Order">Branding &amp; Order Link</h1>
              <p class="fy-view-sub">Atur identitas portal yang tampil di halaman Login dan Aktivasi Serial Number.</p>
            </div>
          </div>

          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(330px,1fr));gap:18px;align-items:start;">
            <form class="fy-card" onsubmit="savePlatformForm(event)" style="display:grid;gap:14px;">
              <div>
                <h2 style="margin:0;font-size:18px;font-weight:600;">Identitas Portal &amp; Cron</h2>
                <p style="margin:3px 0 0;font-size:13px;color:var(--muted-foreground);">Tampil di halaman Login, Aktivasi, dan Landing.</p>
              </div>
              <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                Nama Platform
                <input type="text" id="inpPlatName" class="fy-input" required>
              </label>
              <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                Tagline Portal
                <input type="text" id="inpPlatTagline" class="fy-input" required>
              </label>
              <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                URL Logo Platform (Opsional)
                <input type="text" id="inpPlatLogo" class="fy-input" placeholder="https://... atau path gambar">
              </label>
              <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                Link Order / WhatsApp Sales (Opsional)
                <input type="text" id="inpPlatContact" class="fy-input" placeholder="https://wa.me/628... atau link checkout">
              </label>
              <label style="display:flex;align-items:flex-start;gap:10px;padding:12px 14px;border-radius:14px;background:var(--muted);cursor:pointer;">
                <input type="checkbox" id="chkPublicLanding" style="margin-top:3px;accent-color:var(--fy-700);">
                <span style="font-size:13px;">
                  <strong style="display:block;color:var(--foreground);">Aktifkan Landing Page Publik di Root URL</strong>
                  Jika dicentang, pengunjung yang belum login ke <code>index.php</code> akan diarahkan ke <code>landing.php</code>.
                </span>
              </label>
              <div style="padding:12px 14px;border-radius:14px;background:var(--muted);display:grid;gap:6px;">
                <span style="font-size:12.5px;font-weight:700;color:var(--foreground);">Multi-Tenant Auto-Post Cron URL</span>
                <span style="font-size:12px;color:var(--muted-foreground);">Jalankan via Cron Job server (mis. setiap 5 menit).</span>
                <div style="display:flex;gap:8px;align-items:center;">
                  <input type="text" id="inpCronUrl" class="fy-input" readonly style="font-family:monospace;font-size:12px;height:36px;">
                  <button type="button" class="fy-btn-sm fy-ghost" onclick="copyText(document.getElementById('inpCronUrl').value, 'Cron URL disalin!')">Copy</button>
                </div>
              </div>
              <div>
                <button type="submit" class="fy-btn-pill fy-primary">Simpan Pengaturan Platform</button>
              </div>
            </form>

            <form class="fy-card" onsubmit="saveSmtpForm(event)" style="display:grid;gap:14px;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                <div>
                  <h2 style="margin:0;font-size:18px;font-weight:600;">Email SMTP (Lupa Password)</h2>
                  <p style="margin:3px 0 0;font-size:13px;color:var(--muted-foreground);">Gunakan Hostinger Email (<code>smtp.hostinger.com</code>) atau Gmail SMTP.</p>
                </div>
                <span class="own-badge is-amber" id="lblSmtpStatusBadge">Belum Diset</span>
              </div>
              <div style="display:grid;grid-template-columns:1fr 110px;gap:10px;">
                <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  SMTP Host
                  <input type="text" id="inpSmtpHost" class="fy-input" placeholder="smtp.hostinger.com">
                </label>
                <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  Port
                  <input type="number" id="inpSmtpPort" class="fy-input" value="465">
                </label>
              </div>
              <div style="display:grid;grid-template-columns:130px 1fr;gap:10px;">
                <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  Enkripsi
                  <select id="inpSmtpEnc" class="fy-input">
                    <option value="ssl">SSL (465)</option>
                    <option value="tls">TLS (587)</option>
                    <option value="none">None (25)</option>
                  </select>
                </label>
                <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  SMTP Username / Email
                  <input type="email" id="inpSmtpUser" class="fy-input" placeholder="noreply@irfdesign.id">
                </label>
              </div>
              <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                SMTP Password
                <input type="password" id="inpSmtpPass" class="fy-input" placeholder="Kosongkan jika tidak mengubah password tersimpan">
              </label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  From Email
                  <input type="email" id="inpSmtpFromEmail" class="fy-input" placeholder="noreply@irfdesign.id">
                </label>
                <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
                  From Name
                  <input type="text" id="inpSmtpFromName" class="fy-input" placeholder="Branchly Support">
                </label>
              </div>
              <div>
                <button type="submit" class="fy-btn-pill fy-primary">Simpan Konfigurasi SMTP</button>
              </div>
              <div style="padding-top:12px;border-top:1px solid var(--border);display:grid;gap:8px;">
                <span style="font-size:12.5px;font-weight:700;color:var(--muted-foreground);">Uji Pengiriman Email</span>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <input type="email" id="inpSmtpTestTo" class="fy-input" style="flex:1;min-width:190px;height:38px;" placeholder="Email tujuan test (mis. gmail Anda)">
                  <button type="button" class="fy-btn-sm fy-ghost" onclick="sendTestSmtpEmail()">Kirim Test Email</button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- VIEW 5: AUDIT LOG -->
        <div id="view-audit" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Audit Log">Owner Audit Log</h1>
              <p class="fy-view-sub">Riwayat penerbitan serial, aktivasi, perpanjangan, suspend, impersonasi, dan perubahan sistem.</p>
            </div>
            <input type="search" id="auditSearch" class="fy-input" style="width:240px;" placeholder="Cari aksi / actor / target..." oninput="renderAuditTable()">
          </div>
          <div class="fy-card">
            <div class="own-table-wrap">
              <table class="own-table">
                <thead>
                  <tr>
                    <th>Waktu</th>
                    <th>Actor</th>
                    <th>Aksi</th>
                    <th>Target</th>
                    <th>Detail</th>
                    <th>IP</th>
                  </tr>
                </thead>
                <tbody id="tbodyAuditLogs"></tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- VIEW 5: OWNER SECURITY -->
        <div id="view-security" class="fy-view-pane">
          <div class="fy-view-head">
            <div>
              <h1 class="fy-rise-h1" data-rise="Owner Security">Owner Security</h1>
              <p class="fy-view-sub">Perbarui nama, email login, dan password Owner Console Anda.</p>
            </div>
          </div>

          <form class="fy-card" onsubmit="saveOwnerCredsForm(event)" style="display:grid;gap:14px;max-width:680px;">
            <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
              Nama Owner
              <input type="text" id="inpOwnName" class="fy-input" required>
            </label>
            <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
              Email Owner
              <input type="email" id="inpOwnEmail" class="fy-input" required>
            </label>
            <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
              Password Saat Ini (Wajib untuk konfirmasi)
              <input type="password" id="inpOwnCurPw" class="fy-input" required>
            </label>
            <label style="display:grid;gap:5px;font-size:13px;font-weight:600;color:var(--muted-foreground);">
              Password Baru (Kosongkan jika tidak diubah, min. 8 karakter)
              <input type="password" id="inpOwnNewPw" class="fy-input" minlength="8">
            </label>
            <div>
              <button type="submit" class="fy-btn-pill fy-primary">Perbarui Kredensial Owner</button>
            </div>
          </form>

          <div class="fy-card" style="margin-top:20px;max-width:860px;display:grid;gap:14px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
              <div>
                <h2 style="margin:0;font-size:18px;">⏰ Cron Job &amp; Backup Otomatis Terjadwal</h2>
                <p style="margin:4px 0 0;font-size:13px;color:var(--muted-foreground);">
                  Menjalankan Auto-Post terjadwal, Auto-Fetch Statistik IG/TikTok, dan Backup Harian otomatis (retensi 14 arsip terbaru).
                </p>
              </div>
              <button type="button" class="fy-btn-pill fy-primary" id="btnOwnerRunBackup" onclick="runOwnerBackupNow()">📦 Buat Backup Sekarang</button>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;padding:12px;border-radius:12px;background:var(--fy-soft);font-size:12.5px;">
              <div><span style="color:var(--muted-foreground);display:block;">Cron Terakhir Jalan</span><strong id="lblCronLastRun">-</strong></div>
              <div><span style="color:var(--muted-foreground);display:block;">Sync Statistik Terakhir</span><strong id="lblCronLastSync">-</strong></div>
              <div><span style="color:var(--muted-foreground);display:block;">Backup Harian Terakhir</span><strong id="lblCronLastBackup">-</strong></div>
            </div>

            <div style="display:grid;gap:8px;font-size:12.5px;">
              <div>
                <strong>Perintah Crontab Linux (setiap 5 menit):</strong>
                <div style="display:flex;gap:8px;align-items:center;margin-top:4px;">
                  <code id="lblCronCrontab" style="flex:1;padding:8px 10px;border-radius:8px;background:var(--fy-soft);overflow-x:auto;">*/5 * * * * php cron.php >/dev/null 2>&1</code>
                  <button type="button" class="fy-btn-pill fy-ghost" style="height:34px;" onclick="copyText(document.getElementById('lblCronCrontab').textContent)">Copy</button>
                </div>
              </div>
              <div>
                <strong>Atau Trigger via HTTP Cron URL (cPanel / UptimeRobot / Cron-Job.org):</strong>
                <div style="display:flex;gap:8px;align-items:center;margin-top:4px;">
                  <code id="lblCronHttpUrl" style="flex:1;padding:8px 10px;border-radius:8px;background:var(--fy-soft);overflow-x:auto;">-</code>
                  <button type="button" class="fy-btn-pill fy-ghost" style="height:34px;" onclick="copyText(ownerState.cronUrl)">Copy</button>
                </div>
              </div>
            </div>

            <div>
              <strong style="font-size:13px;display:block;margin-bottom:8px;">Daftar Arsip Backup (storage/backups/)</strong>
              <div id="ownerBackupsList" style="display:grid;gap:8px;"></div>
            </div>
          </div>
        </div>

      </main>
    </div>
  </div>

  <!-- MOBILE FLOATING PILL DOCK -->
  <nav class="fy-mobile-dock" aria-label="Mobile Navigation">
    <div class="fy-mobile-dock-inner">
      <button type="button" class="fy-dock-btn active" data-mview="overview" onclick="switchOwnerView('overview')">
        <span>📊</span><span>Home</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="serials" onclick="switchOwnerView('serials')">
        <span>🔑</span><span>Serials</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="tenants" onclick="switchOwnerView('tenants')">
        <span>🏢</span><span>Clients</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="branding" onclick="switchOwnerView('branding')">
        <span>🏷️</span><span>Brand</span>
      </button>
      <button type="button" class="fy-dock-btn" data-mview="security" onclick="switchOwnerView('security')">
        <span>🛡️</span><span>Security</span>
      </button>
    </div>
  </nav>

<!-- MODAL: EDIT / EXTEND LICENSE -->
<div class="fy-modal-backdrop" id="modalEditLicense" onclick="if(event.target===this)closeModal('modalEditLicense')">
  <form class="fy-dialog fy-dialog-sm" onsubmit="submitEditLicense(event)">
    <div style="padding:22px 24px 10px;display:flex;align-items:center;justify-content:space-between;">
      <div>
        <h3 style="margin:0;font-size:18px;">Atur Lisensi Workspace</h3>
        <p id="lblEditLicTenant" style="margin:4px 0 0;font-size:13px;color:var(--muted-foreground);"></p>
      </div>
      <button type="button" class="fy-circle-btn" style="width:36px;height:36px;" onclick="closeModal('modalEditLicense')">✕</button>
    </div>
    <div style="padding:8px 24px 22px;display:grid;gap:14px;">
      <input type="hidden" id="editLicTenantId">
      <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
        Nama Paket / Plan
        <input type="text" id="editLicPlan" class="fy-input" required>
      </label>
      <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
        Perpanjang / Ubah Masa Aktif
        <select id="editLicPreset" class="fy-input" onchange="document.getElementById('wrapEditCustomDate').style.display=this.value==='custom'?'grid':'none'">
          <option value="">Biarkan tanggal saat ini</option>
          <option value="+30d">+30 Hari</option>
          <option value="+90d">+90 Hari</option>
          <option value="+365d">+1 Tahun (365 Hari)</option>
          <option value="lifetime">Ubah ke Lifetime (Selamanya)</option>
          <option value="custom">Pilih Tanggal Tertentu...</option>
        </select>
      </label>
      <label id="wrapEditCustomDate" style="display:none;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
        Tanggal Kedaluwarsa (YYYY-MM-DD)
        <input type="date" id="editLicCustomDate" class="fy-input">
      </label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
          Max Brands (0 = ∞)
          <input type="number" id="editLicMaxBrands" class="fy-input" min="0" value="0">
        </label>
        <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
          Max Branches (0 = ∞)
          <input type="number" id="editLicMaxBranches" class="fy-input" min="0" value="0">
        </label>
        <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
          Max Users (0 = ∞)
          <input type="number" id="editLicMaxUsers" class="fy-input" min="0" value="0">
        </label>
        <label style="display:grid;gap:4px;font-size:12px;font-weight:600;color:var(--muted-foreground);">
          Max Storage MB (0 = ∞)
          <input type="number" id="editLicMaxStorage" class="fy-input" min="0" value="0">
        </label>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="fy-btn-sm fy-ghost" onclick="closeModal('modalEditLicense')">Batal</button>
        <button type="submit" class="fy-btn-sm fy-primary">Simpan Lisensi</button>
      </div>
    </div>
  </form>
</div>

<!-- MODAL: RESET TENANT ADMIN PASSWORD -->
<div class="fy-modal-backdrop" id="modalResetPw" onclick="if(event.target===this)closeModal('modalResetPw')">
  <form class="fy-dialog fy-dialog-sm" onsubmit="submitResetTenantPw(event)">
    <div style="padding:22px 24px 10px;display:flex;align-items:center;justify-content:space-between;">
      <div>
        <h3 style="margin:0;font-size:18px;">Reset Password Admin</h3>
        <p id="lblResetPwTenant" style="margin:4px 0 0;font-size:13px;color:var(--muted-foreground);"></p>
      </div>
      <button type="button" class="fy-circle-btn" style="width:36px;height:36px;" onclick="closeModal('modalResetPw')">✕</button>
    </div>
    <div style="padding:8px 24px 22px;display:grid;gap:14px;">
      <input type="hidden" id="resetPwTenantId">
      <label style="display:grid;gap:5px;font-size:12.5px;font-weight:600;color:var(--muted-foreground);">
        Password Baru (min. 8 karakter)
        <input type="text" id="resetPwNewValue" class="fy-input" required minlength="8" placeholder="Masukkan password sementara baru">
      </label>
      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="fy-btn-sm fy-ghost" onclick="closeModal('modalResetPw')">Batal</button>
        <button type="submit" class="fy-btn-sm fy-primary">Reset Password</button>
      </div>
    </div>
  </form>
</div>

<div id="toastStack" class="fy-toast-stack"></div>
</div>

<script>
  const ownerState = {
    view: 'overview',
    theme: localStorage.getItem('branchly_theme') === 'dark' ? 'dark' : 'light',
    kpis: {},
    serials: [],
    tenants: [],
    auditLogs: [],
    platform: {},
    owner: {},
    activateBaseUrl: '',
    cronUrl: ''
  };

  function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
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
      setTimeout(() => el.remove(), 260);
    }, 3200);
  }

  function applyTheme(nextTheme) {
    ownerState.theme = nextTheme === 'dark' ? 'dark' : 'light';
    localStorage.setItem('branchly_theme', ownerState.theme);
    const isDark = ownerState.theme === 'dark';
    document.documentElement.classList.toggle('fy-dark-html', isDark);
    document.getElementById('fyRoot')?.classList.toggle('fy-dark', isDark);
    const sun = document.getElementById('iconSun');
    const moon = document.getElementById('iconMoon');
    if (sun && moon) {
      sun.style.display = isDark ? 'block' : 'none';
      moon.style.display = isDark ? 'none' : 'block';
    }
  }

  function toggleTheme() {
    applyTheme(ownerState.theme === 'dark' ? 'light' : 'dark');
  }

  function toggleOwnerMenu(force) {
    const pop = document.getElementById('ownerMenuPopover');
    if (!pop) return;
    const next = typeof force === 'boolean' ? force : !pop.classList.contains('open');
    pop.classList.toggle('open', next);
  }

  document.addEventListener('click', (e) => {
    const pop = document.getElementById('ownerMenuPopover');
    const btn = document.getElementById('btnOwnerPill');
    if (pop && btn && !pop.contains(e.target) && !btn.contains(e.target)) {
      pop.classList.remove('open');
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
      e.preventDefault();
      document.getElementById('ownerGlobalSearch')?.focus();
    }
  });

  function updateSidebarRail(view) {
    const activeBtn = document.querySelector(`.fy-nav-btn[data-view="${view}"]`);
    const rail = document.getElementById('sidebarRailIndicator');
    const wrap = document.getElementById('sidebarNavWrap');
    if (!activeBtn || !rail || !wrap) return;
    const top = activeBtn.offsetTop + 9;
    rail.style.transform = `translateY(${top}px)`;
    rail.style.opacity = '1';
  }

  function switchOwnerView(view) {
    ownerState.view = view;
    document.querySelectorAll('.fy-view-pane').forEach((el) => el.classList.remove('active'));
    document.getElementById(`view-${view}`)?.classList.add('active');
    document.querySelectorAll('.fy-nav-btn').forEach((btn) => btn.classList.toggle('active', btn.dataset.view === view));
    document.querySelectorAll('.fy-dock-btn').forEach((btn) => btn.classList.toggle('active', btn.dataset.mview === view));
    updateSidebarRail(view);
    document.getElementById('mainBoard')?.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function handleOwnerSearch(val) {
    const q = String(val || '');
    const sInp = document.getElementById('serialSearch');
    const tInp = document.getElementById('tenantSearch');
    if (sInp) sInp.value = q;
    if (tInp) tInp.value = q;
    renderSerialsTable();
    renderTenantsTable();
  }

  async function ownerApi(action, payload = null) {
    const opts = { method: payload ? 'POST' : 'GET', headers: {} };
    if (payload) {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      if (csrfMeta && csrfMeta.content) {
        opts.headers['X-CSRF-Token'] = csrfMeta.content;
      }
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(payload);
    }
    const res = await fetch(`owner_api.php?action=${encodeURIComponent(action)}`, opts);
    const data = await res.json();
    if (res.status === 401 || data.owner_auth_required) {
      window.location.reload();
      throw new Error('Session expired');
    }
    if (!res.ok || !data.ok) {
      throw new Error(data.error || 'Request failed');
    }
    return data;
  }

  function toggleCustomDuration() {
    const val = document.getElementById('genDurationPreset').value;
    document.getElementById('wrapGenCustomDays').style.display = val === 'custom' ? 'grid' : 'none';
  }

  function renderOwnerBackups() {
    const cs = ownerState.cronStatus || {};
    const lr = document.getElementById('lblCronLastRun');
    const ls = document.getElementById('lblCronLastSync');
    const lb = document.getElementById('lblCronLastBackup');
    const ct = document.getElementById('lblCronCrontab');
    const hu = document.getElementById('lblCronHttpUrl');
    if (lr) lr.textContent = cs.last_run_at || 'Belum pernah';
    if (ls) ls.textContent = cs.last_metrics_sync_at || 'Belum pernah';
    if (lb) lb.textContent = cs.last_backup_date ? `${cs.last_backup_date} (${cs.last_backup_file || ''})` : 'Belum pernah';
    if (ct && cs.cron_cli) ct.textContent = `*/5 * * * * ${cs.cron_cli} >/dev/null 2>&1`;
    if (hu && ownerState.cronUrl) hu.textContent = ownerState.cronUrl;

    const wrap = document.getElementById('ownerBackupsList');
    if (!wrap) return;
    const list = ownerState.backups || [];
    if (list.length === 0) {
      wrap.innerHTML = '<p style="margin:0;font-size:12.5px;color:var(--muted-foreground);">Belum ada arsip backup. Klik "Buat Backup Sekarang" atau tunggu cron harian.</p>';
      return;
    }
    wrap.innerHTML = list.map((b) => `
      <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid var(--border);border-radius:10px;flex-wrap:wrap;">
        <div style="font-size:13px;">
          <strong>${escHtml(b.filename)}</strong>
          <div style="font-size:11.5px;color:var(--muted-foreground);">${escHtml(b.created_at)} · ${formatBytes(b.size_bytes)}</div>
        </div>
        <div style="display:flex;gap:8px;">
          <a href="owner_api.php?action=download_system_backup&file=${encodeURIComponent(b.filename)}" class="fy-btn-pill fy-ghost" style="height:32px;padding:0 12px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;">📥 Download</a>
          <button type="button" class="fy-btn-pill fy-ghost" style="height:32px;padding:0 12px;font-size:12px;color:var(--fy-rose);" onclick="deleteOwnerBackup('${escHtml(b.filename)}')">🗑️</button>
        </div>
      </div>
    `).join('');
  }

  async function runOwnerBackupNow() {
    const btn = document.getElementById('btnOwnerRunBackup');
    if (btn) btn.disabled = true;
    try {
      const res = await ownerApi('owner_run_backup', {});
      ownerState.backups = res.backups || [];
      renderOwnerBackups();
      sayToast(res.message || 'Backup selesai!');
    } catch (err) {
      sayToast(err.message, true);
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  async function deleteOwnerBackup(filename) {
    try {
      const res = await ownerApi('owner_delete_backup', { filename });
      ownerState.backups = res.backups || [];
      renderOwnerBackups();
      sayToast(res.message || 'Backup dihapus.');
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  function formatBytes(bytes) {
    const b = Number(bytes || 0);
    if (b >= 1048576) return (b / 1048576).toFixed(2) + ' MB';
    if (b >= 1024) return (b / 1024).toFixed(1) + ' KB';
    return b + ' B';
  }

  async function copyText(text, label = 'Disalin ke clipboard!') {
    try {
      await navigator.clipboard.writeText(text);
      sayToast(label);
    } catch (_) {
      prompt('Salin teks berikut:', text);
    }
  }

  function closeModal(id) {
    document.getElementById(id)?.classList.remove('open');
  }

  async function loadOwnerBootstrap() {
    try {
      const data = await ownerApi('owner_bootstrap');
      ownerState.kpis = data.kpis || {};
      ownerState.serials = data.serials || [];
      ownerState.tenants = data.tenants || [];
      ownerState.auditLogs = data.audit_logs || [];
      ownerState.platform = data.platform || {};
      ownerState.owner = data.owner || {};
      ownerState.activateBaseUrl = data.activate_base_url || '';
      ownerState.cronUrl = data.cron_url || '';
      ownerState.backups = data.backups || [];
      ownerState.cronStatus = data.cron_status || {};
      renderOwnerBackups();

      document.getElementById('lblOwnPlatformName').textContent = ownerState.platform.platform_name || 'Branchly';
      document.getElementById('lblOwnDbDriver').textContent = (data.db_driver || 'SQLITE') + ' Engine';
      document.getElementById('lblTopbarOwnerName').textContent = ownerState.owner.full_name || 'Platform Owner';
      document.getElementById('lblPopOwnerName').textContent = ownerState.owner.full_name || 'Platform Owner';
      document.getElementById('lblPopOwnerEmail').textContent = ownerState.owner.email || '';
      const initials = String(ownerState.owner.full_name || 'OW').split(/\s+/).map((p) => p[0] || '').join('').slice(0, 2).toUpperCase() || 'OW';
      document.getElementById('lblOwnerAvatar').textContent = initials;

      document.getElementById('defaultPwWarning').style.display = data.using_default_password ? 'flex' : 'none';

      const totalT = Number(ownerState.kpis.total_tenants || 0);
      const activeT = Number(ownerState.kpis.active_tenants || 0);
      const blockedT = Number(ownerState.kpis.suspended_tenants || 0) + Number(ownerState.kpis.expired_tenants || 0);
      const availS = Number(ownerState.kpis.available_serials || 0);
      const usedS = Number(ownerState.kpis.activated_serials || 0);
      const totalS = Number(ownerState.kpis.total_serials || 0);
      const pctUsed = totalS > 0 ? Math.round((usedS / totalS) * 100) : 0;

      document.getElementById('kpiTotalTenants').textContent = totalT;
      document.getElementById('kpiActiveSub').textContent = `${activeT} aktif dengan DB terpisah`;
      document.getElementById('kpiAvailSerials').textContent = availS;
      document.getElementById('kpiUsedSerials').textContent = usedS;
      document.getElementById('kpiBlockedTenants').textContent = blockedT;

      document.getElementById('navAvailSerials').textContent = availS;
      document.getElementById('navTotalTenants').textContent = totalT;
      document.getElementById('sidebarSwirlSub').textContent = `${usedS} activated · ${pctUsed}% used`;
      document.getElementById('sidebarSerialBar').style.width = `${pctUsed}%`;

      document.getElementById('inpPlatName').value = ownerState.platform.platform_name || '';
      document.getElementById('inpPlatTagline').value = ownerState.platform.platform_tagline || '';
      document.getElementById('inpPlatLogo').value = ownerState.platform.platform_logo_url || '';
      document.getElementById('inpPlatContact').value = ownerState.platform.platform_order_contact || '';
      document.getElementById('chkPublicLanding').checked = String(ownerState.platform.public_landing_enabled || '0') === '1';
      document.getElementById('inpCronUrl').value = ownerState.cronUrl || '';

      const smtp = data.smtp || {};
      document.getElementById('inpSmtpHost').value = smtp.host || '';
      document.getElementById('inpSmtpPort').value = smtp.port || 465;
      document.getElementById('inpSmtpEnc').value = smtp.encryption || 'ssl';
      document.getElementById('inpSmtpUser').value = smtp.user || '';
      document.getElementById('inpSmtpPass').value = '';
      document.getElementById('inpSmtpPass').placeholder = smtp.has_password ? 'Password tersimpan (isi untuk mengganti)' : 'Password akun email';
      document.getElementById('inpSmtpFromEmail').value = smtp.from_email || '';
      document.getElementById('inpSmtpFromName').value = smtp.from_name || '';
      const smtpBadge = document.getElementById('lblSmtpStatusBadge');
      if (smtpBadge) {
        smtpBadge.textContent = smtp.configured ? 'SMTP Aktif' : 'Belum Diset';
        smtpBadge.className = 'own-badge ' + (smtp.configured ? 'is-green' : 'is-amber');
      }

      document.getElementById('inpOwnName').value = ownerState.owner.full_name || '';
      document.getElementById('inpOwnEmail').value = ownerState.owner.email || '';

      renderOverviewTenants();
      renderSerialsTable();
      renderTenantsTable();
      renderAuditTable();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  function renderOverviewTenants() {
    const wrap = document.getElementById('overviewRecentTenants');
    if (!wrap) return;
    const recent = ownerState.tenants.slice(0, 5);
    if (recent.length === 0) {
      wrap.innerHTML = '<p style="margin:8px 0;font-size:13px;color:var(--muted-foreground);">Belum ada workspace customer. Generate serial lalu aktivasi melalui halaman Aktivasi.</p>';
      return;
    }
    wrap.innerHTML = recent.map((t) => {
      const eff = String(t.effective_status || 'active').toLowerCase();
      const cls = eff === 'active' ? 'is-green' : (eff === 'expired' ? 'is-amber' : 'is-red');
      return `
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:14px;background:var(--muted);">
          <div style="min-width:0;">
            <strong style="display:block;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(t.workspace_name)}</strong>
            <span style="font-size:12px;color:var(--muted-foreground);">${esc(t.owner_email)} · ${esc(t.plan_name)}</span>
          </div>
          <span class="own-badge ${cls}">${esc(eff.toUpperCase())}</span>
        </div>
      `;
    }).join('');
  }

  function formatQuotaText(row) {
    const b = Number(row.max_brands || 0);
    const br = Number(row.max_branches || 0);
    const u = Number(row.max_users || 0);
    const s = Number(row.max_storage_mb || 0);
    if (b === 0 && br === 0 && u === 0 && s === 0) return 'Unlimited';
    return `${b || '∞'}B · ${br || '∞'}Cab · ${u || '∞'}U · ${s ? s + 'MB' : '∞'}`;
  }

  function applyQuotaPreset(b, br, u, s, planName) {
    document.getElementById('genMaxBrands').value = b;
    document.getElementById('genMaxBranches').value = br;
    document.getElementById('genMaxUsers').value = u;
    document.getElementById('genMaxStorageMb').value = s;
    if (planName) document.getElementById('genPlanName').value = planName;
  }

  function renderSerialsTable() {
    const tbody = document.getElementById('tbodySerials');
    const q = (document.getElementById('serialSearch').value || '').trim().toLowerCase();
    const stFilter = document.getElementById('serialFilterStatus').value;

    const rows = ownerState.serials.filter((s) => {
      if (stFilter !== 'all' && String(s.status).toLowerCase() !== stFilter) return false;
      if (q !== '') {
        const hay = `${s.serial_key} ${s.plan_name} ${s.customer_label} ${s.customer_contact} ${s.notes} ${s.tenant_workspace || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    if (rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--muted-foreground);padding:28px;">Belum ada serial number yang cocok.</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map((s) => {
      const st = String(s.status || 'available').toLowerCase();
      const badgeCls = st === 'available' ? 'is-green' : (st === 'activated' ? 'is-blue' : 'is-red');
      const activateLink = ownerState.activateBaseUrl + encodeURIComponent(s.serial_key);
      return `
        <tr>
          <td><span class="own-code">${esc(s.serial_key)}</span></td>
          <td>
            <strong>${esc(s.plan_name)}</strong><br>
            <span style="font-size:12px;color:var(--muted-foreground);">${esc(s.duration_label)} · ${esc(formatQuotaText(s))}</span>
          </td>
          <td>
            <div>${esc(s.customer_label || '-')}</div>
            <div style="font-size:12px;color:var(--muted-foreground);">${esc(s.customer_contact || s.notes || '')}</div>
          </td>
          <td><span class="own-badge ${badgeCls}">${esc(st.toUpperCase())}</span></td>
          <td>
            ${s.tenant_workspace ? `<strong>${esc(s.tenant_workspace)}</strong><br><span style="font-size:12px;color:var(--muted-foreground);">${esc(s.tenant_owner_email || '')}</span>` : '<span style="color:var(--muted-foreground);">—</span>'}
          </td>
          <td style="font-size:12px;color:var(--muted-foreground);white-space:nowrap;">${esc((s.created_at || '').slice(0, 16))}</td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="fy-btn-sm fy-ghost" onclick="copyText('${esc(s.serial_key)}', 'Serial number disalin!')">Copy</button>
              ${st === 'available' ? `<button type="button" class="fy-btn-sm fy-ghost" onclick="copyText('${esc(activateLink)}', 'Link aktivasi disalin!')">Copy Link</button>` : ''}
              ${st === 'available' ? `<button type="button" class="fy-btn-sm" style="background:var(--fy-amber-bg);color:var(--fy-amber);" onclick="revokeSerial(${s.id})">Revoke</button>` : ''}
              ${st !== 'activated' ? `<button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteSerial(${s.id})">Hapus</button>` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderTenantsTable() {
    const tbody = document.getElementById('tbodyTenants');
    const q = (document.getElementById('tenantSearch').value || '').trim().toLowerCase();

    const rows = ownerState.tenants.filter((t) => {
      if (q === '') return true;
      const hay = `${t.workspace_name} ${t.tenant_code} ${t.owner_name} ${t.owner_email} ${t.serial_key} ${t.db_name}`.toLowerCase();
      return hay.includes(q);
    });

    if (rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--muted-foreground);padding:28px;">Belum ada workspace customer yang terdaftar.</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map((t) => {
      const eff = String(t.effective_status || 'active').toLowerCase();
      const badgeCls = eff === 'active' ? 'is-green' : (eff === 'expired' ? 'is-amber' : 'is-red');
      const expText = t.is_lifetime
        ? 'Lifetime'
        : `${(t.expires_at || '').slice(0, 10)} (${t.days_remaining} hari lagi)`;
      const isActive = String(t.status || '').toLowerCase() === 'active';
      const isSqlite = String(t.db_driver || '').toLowerCase() === 'sqlite';

      return `
        <tr>
          <td>
            <strong>${esc(t.workspace_name)}</strong><br>
            <span class="own-code" style="font-size:11px;margin-top:3px;display:inline-block;">${esc(t.tenant_code)}</span>
          </td>
          <td>
            <div>${esc(t.owner_name)}</div>
            <div style="font-size:12px;color:var(--muted-foreground);">${esc(t.owner_email)}</div>
          </td>
          <td>
            <div><strong>${esc(t.plan_name)}</strong></div>
            <div style="font-size:11.5px;color:var(--muted-foreground);">${esc(t.serial_key)}</div>
            <div style="font-size:11px;color:var(--fy-text);font-weight:600;margin-top:2px;">Kuota: ${esc(formatQuotaText(t))}</div>
          </td>
          <td>
            <div><span class="own-badge is-blue">${esc(String(t.db_driver || '').toUpperCase())}</span></div>
            <div style="font-size:11.5px;color:var(--muted-foreground);margin-top:3px;">
              ${esc(t.db_name)}${isSqlite && t.db_size_bytes ? ` · ${formatBytes(t.db_size_bytes)}` : ''}
            </div>
          </td>
          <td>
            <span class="own-badge ${badgeCls}">${esc(eff.toUpperCase())}</span>
            <div style="font-size:12px;color:var(--muted-foreground);margin-top:4px;">${esc(expText)}</div>
          </td>
          <td style="font-size:12px;color:var(--muted-foreground);white-space:nowrap;">${esc((t.last_login_at || 'Belum login').slice(0, 16))}</td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              ${isActive ? `<button type="button" class="fy-btn-sm fy-primary" onclick="impersonateTenant(${t.id})">Masuk</button>` : ''}
              <button type="button" class="fy-btn-sm ${isActive ? '' : 'fy-primary'}" style="${isActive ? 'background:var(--fy-rose-bg);color:var(--fy-rose);' : ''}" onclick="toggleTenantStatus(${t.id})">
                ${isActive ? 'Suspend' : 'Aktifkan'}
              </button>
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openEditLicenseModal(${t.id})">Lisensi</button>
              <button type="button" class="fy-btn-sm fy-ghost" onclick="openResetPwModal(${t.id})">Reset PW</button>
              ${isSqlite ? `<a href="owner_api.php?action=download_tenant_db&tenant_id=${t.id}" class="fy-btn-sm fy-ghost" style="text-decoration:none;">Backup DB</a>` : ''}
              ${t.tenant_code !== 'legacy_default' ? `<button type="button" class="fy-btn-sm" style="background:var(--fy-rose-bg);color:var(--fy-rose);" onclick="deleteTenant(${t.id}, '${esc(t.workspace_name)}')">Hapus</button>` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  async function quickGenerateSerial(e) {
    e.preventDefault();
    try {
      const data = await ownerApi('generate_serials', {
        plan_name: document.getElementById('qGenPlan').value.trim(),
        duration_days: Number(document.getElementById('qGenDays').value || 365),
        count: 1,
        customer_label: document.getElementById('qGenCustomer').value.trim()
      });
      document.getElementById('qGenCustomer').value = '';
      if (data.created && data.created[0]) {
        await copyText(data.created[0].serial_key, `Serial ${data.created[0].serial_key} dibuat & disalin!`);
      } else {
        sayToast(data.message);
      }
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function generateSerialsForm(e) {
    e.preventDefault();
    const preset = document.getElementById('genDurationPreset').value;
    const durationDays = preset === 'custom'
      ? Number(document.getElementById('genCustomDays').value || 0)
      : Number(preset);

    try {
      const data = await ownerApi('generate_serials', {
        plan_name: document.getElementById('genPlanName').value.trim(),
        duration_days: durationDays,
        count: Number(document.getElementById('genCount').value || 1),
        max_brands: Number(document.getElementById('genMaxBrands').value || 0),
        max_branches: Number(document.getElementById('genMaxBranches').value || 0),
        max_users: Number(document.getElementById('genMaxUsers').value || 0),
        max_storage_mb: Number(document.getElementById('genMaxStorageMb').value || 0),
        customer_label: document.getElementById('genCustomerLabel').value.trim(),
        customer_contact: document.getElementById('genCustomerContact').value.trim(),
        notes: document.getElementById('genNotes').value.trim()
      });
      sayToast(data.message);
      if (data.created && data.created.length === 1) {
        copyText(data.created[0].serial_key, `Serial ${data.created[0].serial_key} dibuat & disalin!`);
      }
      document.getElementById('genCustomerLabel').value = '';
      document.getElementById('genCustomerContact').value = '';
      document.getElementById('genNotes').value = '';
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function revokeSerial(id) {
    if (!confirm('Cabut (revoke) serial number ini? Serial yang dicabut tidak dapat diaktivasi.')) return;
    try {
      const data = await ownerApi('revoke_serial', { id });
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function deleteSerial(id) {
    if (!confirm('Hapus permanen serial number ini?')) return;
    try {
      const data = await ownerApi('delete_serial', { id });
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function toggleTenantStatus(tenantId) {
    try {
      const data = await ownerApi('toggle_tenant_status', { tenant_id: tenantId });
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  function openEditLicenseModal(tenantId) {
    const t = ownerState.tenants.find((x) => Number(x.id) === Number(tenantId));
    if (!t) return;
    document.getElementById('editLicTenantId').value = t.id;
    document.getElementById('lblEditLicTenant').textContent = `${t.workspace_name} (${t.tenant_code})`;
    document.getElementById('editLicPlan').value = t.plan_name || 'Pro Plan';
    document.getElementById('editLicPreset').value = '';
    document.getElementById('wrapEditCustomDate').style.display = 'none';
    document.getElementById('editLicCustomDate').value = t.expires_at ? String(t.expires_at).slice(0, 10) : '';
    document.getElementById('editLicMaxBrands').value = Number(t.max_brands || 0);
    document.getElementById('editLicMaxBranches').value = Number(t.max_branches || 0);
    document.getElementById('editLicMaxUsers').value = Number(t.max_users || 0);
    document.getElementById('editLicMaxStorage').value = Number(t.max_storage_mb || 0);
    document.getElementById('modalEditLicense').classList.add('open');
  }

  async function submitEditLicense(e) {
    e.preventDefault();
    try {
      const data = await ownerApi('update_tenant_license', {
        tenant_id: Number(document.getElementById('editLicTenantId').value),
        plan_name: document.getElementById('editLicPlan').value.trim(),
        preset: document.getElementById('editLicPreset').value,
        expires_at: document.getElementById('editLicCustomDate').value,
        max_brands: Number(document.getElementById('editLicMaxBrands').value || 0),
        max_branches: Number(document.getElementById('editLicMaxBranches').value || 0),
        max_users: Number(document.getElementById('editLicMaxUsers').value || 0),
        max_storage_mb: Number(document.getElementById('editLicMaxStorage').value || 0)
      });
      closeModal('modalEditLicense');
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function impersonateTenant(tenantId) {
    try {
      const data = await ownerApi('impersonate_tenant', { tenant_id: tenantId });
      sayToast(data.message);
      window.open(data.redirect_url || 'index.php', '_blank');
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function deleteTenant(tenantId, workspaceName) {
    const typed = prompt(`PERINGATAN: Menghapus "${workspaceName}" akan menghapus PERMANEN database & semua file upload-nya.\nKetik HAPUS untuk konfirmasi:`);
    if (typed !== 'HAPUS') {
      if (typed !== null) sayToast('Penghapusan dibatalkan.', true);
      return;
    }
    try {
      const data = await ownerApi('delete_tenant', { tenant_id: tenantId });
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  function renderAuditTable() {
    const tbody = document.getElementById('tbodyAuditLogs');
    if (!tbody) return;
    const q = (document.getElementById('auditSearch')?.value || '').trim().toLowerCase();
    const rows = ownerState.auditLogs.filter((a) => {
      if (q === '') return true;
      return `${a.actor} ${a.action} ${a.target_label} ${a.details}`.toLowerCase().includes(q);
    });
    if (rows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--muted-foreground);padding:28px;">Belum ada catatan audit.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((a) => `
      <tr>
        <td style="font-size:12px;color:var(--muted-foreground);white-space:nowrap;">${esc((a.created_at || '').slice(0, 19))}</td>
        <td><strong>${esc(a.actor)}</strong></td>
        <td><span class="own-code">${esc(a.action)}</span></td>
        <td>${esc(a.target_label || '-')}</td>
        <td style="font-size:12.5px;color:var(--muted-foreground);">${esc(a.details || '')}</td>
        <td style="font-size:12px;color:var(--muted-foreground);">${esc(a.ip_address || '')}</td>
      </tr>
    `).join('');
  }

  function openResetPwModal(tenantId) {
    const t = ownerState.tenants.find((x) => Number(x.id) === Number(tenantId));
    if (!t) return;
    document.getElementById('resetPwTenantId').value = t.id;
    document.getElementById('lblResetPwTenant').textContent = `${t.workspace_name} — Admin: ${t.owner_email}`;
    document.getElementById('resetPwNewValue').value = '';
    document.getElementById('modalResetPw').classList.add('open');
  }

  async function submitResetTenantPw(e) {
    e.preventDefault();
    try {
      const data = await ownerApi('reset_tenant_password', {
        tenant_id: Number(document.getElementById('resetPwTenantId').value),
        new_password: document.getElementById('resetPwNewValue').value
      });
      closeModal('modalResetPw');
      sayToast(data.message);
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function savePlatformForm(e) {
    e.preventDefault();
    try {
      const data = await ownerApi('save_platform_settings', {
        platform_name: document.getElementById('inpPlatName').value.trim(),
        platform_tagline: document.getElementById('inpPlatTagline').value.trim(),
        platform_logo_url: document.getElementById('inpPlatLogo').value.trim(),
        platform_order_contact: document.getElementById('inpPlatContact').value.trim(),
        public_landing_enabled: document.getElementById('chkPublicLanding').checked
      });
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function saveOwnerCredsForm(e) {
    e.preventDefault();
    try {
      const data = await ownerApi('change_owner_credentials', {
        full_name: document.getElementById('inpOwnName').value.trim(),
        email: document.getElementById('inpOwnEmail').value.trim(),
        current_password: document.getElementById('inpOwnCurPw').value,
        new_password: document.getElementById('inpOwnNewPw').value
      });
      document.getElementById('inpOwnCurPw').value = '';
      document.getElementById('inpOwnNewPw').value = '';
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function saveSmtpForm(e) {
    e.preventDefault();
    try {
      const data = await ownerApi('save_smtp_settings', {
        smtp_host: document.getElementById('inpSmtpHost').value.trim(),
        smtp_port: Number(document.getElementById('inpSmtpPort').value || 465),
        smtp_encryption: document.getElementById('inpSmtpEnc').value,
        smtp_user: document.getElementById('inpSmtpUser').value.trim(),
        smtp_pass: document.getElementById('inpSmtpPass').value,
        smtp_from_email: document.getElementById('inpSmtpFromEmail').value.trim(),
        smtp_from_name: document.getElementById('inpSmtpFromName').value.trim()
      });
      sayToast(data.message);
      await loadOwnerBootstrap();
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  async function sendTestSmtpEmail() {
    const to = document.getElementById('inpSmtpTestTo').value.trim();
    if (!to) {
      sayToast('Masukkan email tujuan test terlebih dahulu.', true);
      return;
    }
    try {
      sayToast('Mengirim email test...');
      const data = await ownerApi('test_smtp_email', { to_email: to });
      sayToast(data.message);
    } catch (err) {
      sayToast(err.message, true);
    }
  }

  window.addEventListener('DOMContentLoaded', () => {
    applyTheme(ownerState.theme);
    updateSidebarRail('overview');
    loadOwnerBootstrap();
  });
</script>
</body>
</html>
