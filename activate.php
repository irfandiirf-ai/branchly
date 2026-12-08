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

if (Auth::isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$platform = MasterDatabase::getPlatformProfile();
$wsName = $platform['platform_name'] ?: 'Branchly';
$wsLogo = trim((string) ($platform['platform_logo_url'] ?? ''));
$orderContact = trim((string) ($platform['platform_order_contact'] ?? ''));
$prefillSerial = preg_replace('/\s+/', '', strtoupper(trim((string) ($_GET['sn'] ?? ''))));
$ringSizes = [300, 372, 452, 542, 644, 758, 884, 1000];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aktivasi Workspace — <?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/login.css?v=8.2">
  <style>
    .floo-signin .col {
      max-width: 440px;
    }
    .act-steps {
      display: flex;
      align-items: center;
      gap: 8px;
      margin: 0 auto 16px;
      padding: 4px;
      border-radius: 999px;
      background: rgba(241, 245, 249, 0.9);
      box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.06);
    }
    .act-step-pill {
      flex: 1;
      text-align: center;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 11.5px;
      font-weight: 700;
      color: #64748b;
      transition: all 0.2s ease;
    }
    .act-step-pill.is-active {
      background: #0b0b0f;
      color: #ffffff;
    }
    .act-step-pill.is-done {
      background: #dcfce7;
      color: #166534;
    }
    .act-license-badge {
      display: none;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 11px 13px;
      margin-bottom: 14px;
      border-radius: 13px;
      background: linear-gradient(135deg, #ecfdf5 0%, #eff6ff 100%);
      border: 1px solid rgba(16, 185, 129, 0.25);
      font-size: 12.5px;
      color: #065f46;
    }
    .act-license-badge.is-visible {
      display: flex;
    }
    .act-check-row {
      display: flex;
      align-items: flex-start;
      gap: 9px;
      margin: 2px 0 14px;
      padding: 10px 12px;
      border-radius: 12px;
      background: #f8fafc;
      border: 1px solid rgba(15, 23, 42, 0.08);
      font-size: 12.5px;
      color: #475569;
      cursor: pointer;
    }
    .act-check-row input {
      margin-top: 2px;
      accent-color: #3650ad;
    }
    .act-serial-input {
      text-transform: uppercase;
      letter-spacing: 0.06em;
      font-weight: 700;
    }
    .act-change-btn {
      appearance: none;
      border: none;
      background: rgba(15, 23, 42, 0.08);
      color: #0f172a;
      border-radius: 999px;
      padding: 4px 10px;
      font-family: inherit;
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
    }
    .act-change-btn:hover {
      background: rgba(15, 23, 42, 0.14);
    }
  </style>
</head>
<body>

<div id="flooPortal" class="floo-signin">
  <svg class="floo-defs" aria-hidden="true">
    <symbol id="floo-key" viewBox="0 0 24 24">
      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6">
        <circle cx="7.5" cy="15.5" r="4.5" />
        <path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3" />
      </g>
    </symbol>
    <symbol id="floo-building" viewBox="0 0 24 24">
      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6">
        <path d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4" />
      </g>
    </symbol>
    <symbol id="floo-user" viewBox="0 0 24 24">
      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
        <circle cx="12" cy="8" r="4" />
        <path d="M4 20c1.8-3.4 4.7-5 8-5s6.2 1.6 8 5" />
      </g>
    </symbol>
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
    <circle class="wave wave-b" cx="1000" cy="1000" r="300" />
    <?php foreach ($ringSizes as $index => $radius):
        $length = 9 + ($index % 3) * 5;
        $rest = 100 - $length;
        $offset = -(($index * 37) % 100);
        $dur = 38 + $index * 12;
        $delay = round(-$index * 7.3, 2);
        $revClass = ($index % 2 === 1) ? 'reverse' : '';
    ?>
      <circle class="base" cx="1000" cy="1000" r="<?= $radius ?>" />
      <circle
        class="arc <?= $revClass ?>"
        cx="1000"
        cy="1000"
        r="<?= $radius ?>"
        pathLength="100"
        stroke-dasharray="<?= $length ?> <?= $rest ?>"
        stroke-dashoffset="<?= $offset ?>"
        style="--duration: <?= $dur ?>s; animation-delay: <?= $delay ?>s;"
      />
    <?php endforeach; ?>
  </svg>

  <header class="top">
    <a href="login.php" class="floo-brand-pill">
      <?php if ($wsLogo !== ''): ?>
        <img src="<?= htmlspecialchars($wsLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?>">
      <?php else: ?>
        <svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true">
          <rect width="24" height="24" rx="6.5" fill="#0B0B0F" />
          <path fill="#FAFAFA" d="M10.94 19.31C10.67 19.27 10.4 19.05 10.31 18.81C10.27 18.7 10.27 18.57 10.26 16.59C10.25 14.3 10.26 14.41 10.12 14.3C9.95 14.17 9.79 14.18 9.49 14.36C9.18 14.54 8.71 14.77 8.49 14.84C7.94 15.02 7.7 15.04 6.47 15.03L5.46 15.02L5.31 14.96C5.15 14.88 4.99 14.72 4.91 14.56C4.86 14.45 4.86 14.42 4.85 13.63C4.84 12.68 4.85 12.62 5.02 12.41C5.1 12.31 5.16 12.26 5.3 12.19L5.48 12.1L6.55 12.09C7.47 12.08 7.64 12.07 7.76 12.04C8.19 11.91 8.59 11.59 8.77 11.23C8.89 10.98 8.9 10.93 8.92 9.98C8.94 9.04 8.96 8.85 9.07 8.39C9.57 6.42 11.37 4.9 13.55 4.6C13.92 4.55 14.81 4.55 15.09 4.59C15.61 4.67 15.74 4.71 16.14 4.88C16.66 5.1 17.03 5.4 17.34 5.86C17.55 6.18 17.65 6.41 17.76 6.86C17.9 7.4 17.9 7.17 17.9 11.95L17.9 18.73C17.9 19.05 17.63 19.31 17.3 19.31C17.04 19.28 16.78 19.23 16.53 19.15C15.45 18.8 14.78 18.01 14.58 16.85C14.55 16.63 14.54 16.29 14.53 12.39L14.52 8.17L14.47 8.06C14.4 7.91 14.21 7.74 14.08 7.69C13.7 7.56 13.17 7.67 12.79 7.96C12.53 8.16 12.35 8.44 12.25 8.81C12.18 9.06 12.18 9.69 12.24 9.94C12.33 10.3 12.45 10.65 12.61 10.94C12.69 11.11 12.84 11.4 12.93 11.57C13.02 11.75 13.16 12.06 13.24 12.26C13.45 12.79 13.53 13.11 13.61 13.68C13.64 13.91 13.64 18.66 13.61 18.78C13.58 18.9 13.46 19.07 13.36 19.14C13.14 19.28 13.11 19.3 12.87 19.32C12.58 19.34 11.08 19.34 10.94 19.31Z" />
        </svg>
      <?php endif; ?>
      <span><?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?></span>
    </a>

    <a href="login.php" class="join" style="text-decoration:none;">
      <span class="join-lbl">Sudah aktivasi?</span>
      <strong>Masuk →</strong>
    </a>
  </header>

  <main class="col">
    <div class="act-steps">
      <div class="act-step-pill is-active" id="stepPill1">1. Cek Serial Number</div>
      <div class="act-step-pill" id="stepPill2">2. Setup Workspace</div>
    </div>

    <h1 class="rise" id="actHeading">Aktivasi Workspace.</h1>
    <p class="sub rise" id="actSub">Masukkan Serial Number Anda untuk membuat database khusus &amp; akun Admin pertama.</p>

    <div id="actAlert" class="floo-alert" role="alert"></div>

    <!-- Verified License Summary Badge -->
    <div id="actLicenseBadge" class="act-license-badge">
      <div>
        <strong id="lblVerifiedPlan" style="display:block;font-size:13px;">Pro Plan</strong>
        <span id="lblVerifiedSerial" style="font-size:11.5px;opacity:0.85;">BRCH-XXXX-XXXX-XXXX · 1 Tahun</span>
      </div>
      <button type="button" class="act-change-btn" onclick="resetToStep1()">Ganti Serial</button>
    </div>

    <!-- STEP 1: Verify Serial -->
    <form id="step1Form" onsubmit="verifySerial(event)" style="display:flex;flex-direction:column;">
      <label class="field rise">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-key" /></svg>
        <input
          type="text"
          id="inpSerialKey"
          class="act-serial-input"
          placeholder="BRCH-XXXX-XXXX-XXXX"
          value="<?= htmlspecialchars($prefillSerial, ENT_QUOTES, 'UTF-8') ?>"
          required
          autofocus
        >
      </label>

      <button
        id="btnCheckSerial"
        class="primary rise"
        type="submit"
        onpointerenter="document.getElementById('flooPortal').classList.add('is-hovering')"
        onpointerleave="document.getElementById('flooPortal').classList.remove('is-hovering')"
      >
        <span id="lblCheckBtn">Verifikasi Serial Number</span>
        <svg viewBox="0 0 24 24"><use href="#floo-arrow" /></svg>
      </button>
    </form>

    <!-- STEP 2: Provision Tenant DB & Admin -->
    <form id="step2Form" onsubmit="submitActivation(event)" style="display:none;flex-direction:column;">
      <label class="field">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-building" /></svg>
        <input type="text" id="inpWorkspaceName" placeholder="Nama Perusahaan / Workspace (mis. PT Maju Jaya)" required>
      </label>

      <label class="field">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-user" /></svg>
        <input type="text" id="inpAdminName" placeholder="Nama Lengkap Admin" required autocomplete="name">
      </label>

      <label class="field">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-mail" /></svg>
        <input type="email" id="inpAdminEmail" placeholder="Email Admin (untuk login)" required autocomplete="email">
      </label>

      <label class="field">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-lock" /></svg>
        <input type="password" id="inpAdminPass" placeholder="Password (min. 8 karakter)" required minlength="8" autocomplete="new-password">
      </label>

      <label class="field">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-lock" /></svg>
        <input type="password" id="inpAdminPassConfirm" placeholder="Konfirmasi Password" required minlength="8" autocomplete="new-password">
      </label>

      <label class="act-check-row">
        <input type="checkbox" id="chkSeedDemo">
        <span>
          <strong style="display:block;color:#0f172a;">Muat contoh data starter (template demo)</strong>
          Opsional: isi otomatis contoh brand, cabang, dan brief agar mudah dipelajari. Kosongkan jika ingin mulai dari nol.
        </span>
      </label>

      <button
        id="btnActivateSubmit"
        class="primary"
        type="submit"
        onpointerenter="document.getElementById('flooPortal').classList.add('is-hovering')"
        onpointerleave="document.getElementById('flooPortal').classList.remove('is-hovering')"
      >
        <span id="lblActivateBtn">Aktivasi &amp; Buat Database</span>
        <svg viewBox="0 0 24 24"><use href="#floo-arrow" /></svg>
      </button>
    </form>

    <div class="or rise"><i></i><span>Sudah Punya Akun?</span><i></i></div>
    <a href="login.php" class="soc rise" style="width:100%;text-decoration:none;">
      <span>← Kembali ke Halaman Sign In</span>
    </a>

    <?php if ($orderContact !== ''): ?>
      <p style="margin:12px 0 0;text-align:center;font-size:12.5px;color:#64748b;">
        Butuh Serial Number baru?
        <a href="<?= htmlspecialchars($orderContact, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="color:#3650ad;font-weight:600;text-decoration:none;">Hubungi Sales / Order</a>
      </p>
    <?php endif; ?>
  </main>

  <footer class="foot">
    <span><?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?> — Commercial Workspace Activation</span>
    <nav>
      <a href="legal.php?tab=terms">Syarat &amp; Ketentuan</a>
      <a href="legal.php?tab=privacy">Privasi</a>
      <a href="login.php">Sign In</a>
      <a href="owner.php">Owner Console</a>
    </nav>
  </footer>
</div>

<script>
  let verifiedSerial = '';

  (function initPortalParallax() {
    const portal = document.getElementById('flooPortal');
    if (!portal || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    let px = 0, py = 0, targetX = 0, targetY = 0;
    window.addEventListener('pointermove', (e) => {
      targetX = (e.clientX / window.innerWidth) * 2 - 1;
      targetY = (e.clientY / window.innerHeight) * 2 - 1;
    });
    function animate() {
      px += (targetX - px) * 0.05;
      py += (targetY - py) * 0.05;
      portal.style.setProperty('--tx', `${(px * -14).toFixed(2)}px`);
      portal.style.setProperty('--ty', `${(py * -10).toFixed(2)}px`);
      requestAnimationFrame(animate);
    }
    requestAnimationFrame(animate);
  })();

  function showAlert(msg, isOk = false) {
    const el = document.getElementById('actAlert');
    el.textContent = msg;
    el.className = 'floo-alert ' + (isOk ? 'is-ok' : 'is-error');
  }

  function clearAlert() {
    const el = document.getElementById('actAlert');
    el.className = 'floo-alert';
    el.textContent = '';
  }

  function resetToStep1() {
    clearAlert();
    verifiedSerial = '';
    document.getElementById('step1Form').style.display = 'flex';
    document.getElementById('step2Form').style.display = 'none';
    document.getElementById('actLicenseBadge').classList.remove('is-visible');
    document.getElementById('stepPill1').className = 'act-step-pill is-active';
    document.getElementById('stepPill2').className = 'act-step-pill';
    document.getElementById('actHeading').textContent = 'Aktivasi Workspace.';
    document.getElementById('actSub').textContent = 'Masukkan Serial Number Anda untuk membuat database khusus & akun Admin pertama.';
    document.getElementById('inpSerialKey').focus();
  }

  async function verifySerial(e) {
    if (e) e.preventDefault();
    clearAlert();
    const raw = document.getElementById('inpSerialKey').value.trim().toUpperCase();
    if (!raw) return;

    const btn = document.getElementById('btnCheckSerial');
    const lbl = document.getElementById('lblCheckBtn');
    btn.disabled = true;
    lbl.textContent = 'Memeriksa serial...';

    try {
      const res = await fetch('api.php?action=license_check', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ serial_key: raw })
      });
      const data = await res.json();
      if (!res.ok || !data.ok || !data.valid) {
        throw new Error(data.error || 'Serial Number tidak valid.');
      }

      verifiedSerial = data.serial_key;
      document.getElementById('lblVerifiedPlan').textContent = data.plan_name + (data.customer_label ? ` · ${data.customer_label}` : '');
      document.getElementById('lblVerifiedSerial').textContent = `${data.serial_key} · Masa Aktif: ${data.duration_label}`;
      document.getElementById('actLicenseBadge').classList.add('is-visible');

      document.getElementById('step1Form').style.display = 'none';
      document.getElementById('step2Form').style.display = 'flex';
      document.getElementById('stepPill1').className = 'act-step-pill is-done';
      document.getElementById('stepPill2').className = 'act-step-pill is-active';
      document.getElementById('actHeading').textContent = 'Setup Workspace Anda.';
      document.getElementById('actSub').textContent = 'Lengkapi data perusahaan & akun Super Admin untuk menyiapkan database terisolasi Anda.';

      if (data.customer_label && !document.getElementById('inpWorkspaceName').value) {
        document.getElementById('inpWorkspaceName').value = data.customer_label;
      }
      document.getElementById('inpWorkspaceName').focus();
    } catch (err) {
      showAlert(err.message);
    } finally {
      btn.disabled = false;
      lbl.textContent = 'Verifikasi Serial Number';
    }
  }

  async function submitActivation(e) {
    e.preventDefault();
    clearAlert();

    const pass = document.getElementById('inpAdminPass').value;
    const passConfirm = document.getElementById('inpAdminPassConfirm').value;
    if (pass !== passConfirm) {
      showAlert('Konfirmasi password tidak cocok.');
      return;
    }

    const btn = document.getElementById('btnActivateSubmit');
    const lbl = document.getElementById('lblActivateBtn');
    btn.disabled = true;
    lbl.textContent = 'Menyiapkan database...';

    try {
      const payload = {
        serial_key: verifiedSerial,
        workspace_name: document.getElementById('inpWorkspaceName').value.trim(),
        full_name: document.getElementById('inpAdminName').value.trim(),
        email: document.getElementById('inpAdminEmail').value.trim(),
        password: pass,
        seed_demo: document.getElementById('chkSeedDemo').checked
      };

      const res = await fetch('api.php?action=license_activate', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        throw new Error(data.error || 'Aktivasi gagal.');
      }

      showAlert(data.message || 'Aktivasi berhasil! Mengarahkan ke dashboard...', true);
      setTimeout(() => {
        window.location.href = 'index.php';
      }, 700);
    } catch (err) {
      showAlert(err.message);
      btn.disabled = false;
      lbl.textContent = 'Aktivasi & Buat Database';
    }
  }

  // Auto-verify if ?sn= is provided in URL
  window.addEventListener('DOMContentLoaded', () => {
    const pre = document.getElementById('inpSerialKey').value.trim();
    if (pre !== '') {
      verifySerial();
    }
  });
</script>
</body>
</html>
