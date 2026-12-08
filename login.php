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
    Auth::logout();
    header('Location: login.php');
    exit;
}

if (Auth::isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$platform = MasterDatabase::getPlatformProfile();
$wsName = $platform['platform_name'] ?: 'Branchly';
$wsTagline = $platform['platform_tagline'] ?: 'AI Multi-Brand Content, Asset Bank & Auto-Post Hub';
$wsLogo = trim((string) ($platform['platform_logo_url'] ?? ''));
$orderContact = trim((string) ($platform['platform_order_contact'] ?? ''));
$licenseError = trim((string) ($_GET['license_error'] ?? ''));
$resetToken = trim((string) ($_GET['reset_token'] ?? ''));
$ringSizes = [300, 372, 452, 542, 644, 758, 884, 1000];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — <?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/login.css?v=8.2">
</head>
<body>

<div id="flooPortal" class="floo-signin">
  <!-- SVG icon definitions (floo-signin sprite) -->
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

    <symbol id="floo-eye" viewBox="0 0 24 24">
      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
        <path d="M12 4C7.81811 4 4.97196 6.49956 3.27489 8.70433C2.42496 9.80853 2 10.3606 2 12C2 13.6394 2.42496 14.1915 3.27489 15.2957C4.97196 17.5004 7.81811 20 12 20C16.1819 20 19.028 17.5004 20.7251 15.2957C21.575 14.1915 22 13.6394 22 12C22 10.3606 21.575 9.80853 20.7251 8.70433C19.028 6.49956 16.1819 4 12 4Z" />
        <path d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" />
      </g>
    </symbol>

    <symbol id="floo-arrow" viewBox="0 0 24 24">
      <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 12H20M14 18L20 12L14 6" />
    </symbol>
  </svg>

  <!-- Background portal -->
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

  <!-- Header -->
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

    <a href="activate.php" class="join" style="text-decoration:none;">
      <span class="join-lbl">Aktivasi Serial</span>
      <span style="padding:3px 9px;border-radius:999px;background:#0b0b0f;color:#fff;font-size:11.5px;">Baru</span>
    </a>
  </header>

  <!-- Sign-in Form -->
  <main class="col">
    <?php if ($wsLogo !== ''): ?>
      <img src="<?= htmlspecialchars($wsLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?>" class="mark rise" style="object-fit:cover;">
    <?php else: ?>
      <svg class="mark rise" viewBox="0 0 24 24" aria-label="<?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?>">
        <rect class="h2" width="24" height="24" rx="6.5" fill="#0B0B0F" />
        <path
          class="h1"
          fill="#FAFAFA"
          d="M10.94 19.31C10.67 19.27 10.4 19.05 10.31 18.81C10.27 18.7 10.27 18.57 10.26 16.59C10.25 14.3 10.26 14.41 10.12 14.3C9.95 14.17 9.79 14.18 9.49 14.36C9.18 14.54 8.71 14.77 8.49 14.84C7.94 15.02 7.7 15.04 6.47 15.03L5.46 15.02L5.31 14.96C5.15 14.88 4.99 14.72 4.91 14.56C4.86 14.45 4.86 14.42 4.85 13.63C4.84 12.68 4.85 12.62 5.02 12.41C5.1 12.31 5.16 12.26 5.3 12.19L5.48 12.1L6.55 12.09C7.47 12.08 7.64 12.07 7.76 12.04C8.19 11.91 8.59 11.59 8.77 11.23C8.89 10.98 8.9 10.93 8.92 9.98C8.94 9.04 8.96 8.85 9.07 8.39C9.57 6.42 11.37 4.9 13.55 4.6C13.92 4.55 14.81 4.55 15.09 4.59C15.61 4.67 15.74 4.71 16.14 4.88C16.66 5.1 17.03 5.4 17.34 5.86C17.55 6.18 17.65 6.41 17.76 6.86C17.9 7.4 17.9 7.17 17.9 11.95L17.9 18.73C17.9 19.05 17.63 19.31 17.3 19.31C17.04 19.28 16.78 19.23 16.53 19.15C15.45 18.8 14.78 18.01 14.58 16.85C14.55 16.63 14.54 16.29 14.53 12.39L14.52 8.17L14.47 8.06C14.4 7.91 14.21 7.74 14.08 7.69C13.7 7.56 13.17 7.67 12.79 7.96C12.53 8.16 12.35 8.44 12.25 8.81C12.18 9.06 12.18 9.69 12.24 9.94C12.33 10.3 12.45 10.65 12.61 10.94C12.69 11.11 12.84 11.4 12.93 11.57C13.02 11.75 13.16 12.06 13.24 12.26C13.45 12.79 13.53 13.11 13.61 13.68C13.64 13.91 13.64 18.66 13.61 18.78C13.58 18.9 13.46 19.07 13.36 19.14C13.14 19.28 13.11 19.3 12.87 19.32C12.58 19.34 11.08 19.34 10.94 19.31Z"
        />
      </svg>
    <?php endif; ?>

    <h1 class="rise" id="authHeading"><?= $resetToken !== '' ? 'Reset Password.' : 'Welcome back.' ?></h1>
    <p class="sub rise" id="authSub"><?= $resetToken !== '' ? 'Masukkan password baru minimal 8 karakter.' : htmlspecialchars($wsTagline, ENT_QUOTES, 'UTF-8') ?></p>

    <div id="authAlert" class="floo-alert<?= $licenseError !== '' ? ' is-error' : '' ?>" role="alert"><?= $licenseError !== '' ? htmlspecialchars($licenseError, ENT_QUOTES, 'UTF-8') : '' ?></div>

    <?php if ($resetToken !== ''): ?>
      <form id="resetForm" onsubmit="submitResetPassword(event)" style="display:flex;flex-direction:column;">
        <input type="hidden" id="inpResetToken" value="<?= htmlspecialchars($resetToken, ENT_QUOTES, 'UTF-8') ?>">
        <label class="field rise">
          <svg class="ic" viewBox="0 0 24 24"><use href="#floo-lock" /></svg>
          <input type="password" id="inpResetPass1" placeholder="Password baru (min. 8 karakter)" required minlength="8" autocomplete="new-password" autofocus>
        </label>
        <label class="field rise">
          <svg class="ic" viewBox="0 0 24 24"><use href="#floo-lock" /></svg>
          <input type="password" id="inpResetPass2" placeholder="Konfirmasi password baru" required minlength="8" autocomplete="new-password">
        </label>
        <button id="btnResetSubmit" class="primary rise" type="submit">
          <span id="lblResetBtn">Simpan Password Baru</span>
          <svg viewBox="0 0 24 24"><use href="#floo-arrow" /></svg>
        </button>
        <p style="margin:12px 0 0;text-align:center;font-size:12.5px;">
          <a href="login.php" style="color:#3650ad;font-weight:600;text-decoration:none;">← Kembali ke Sign In</a>
        </p>
      </form>
    <?php else: ?>
    <form id="authForm" onsubmit="submitAuthForm(event)" style="display:flex;flex-direction:column;">
      <label class="field rise">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-mail" /></svg>
        <input type="email" id="inpAuthEmail" placeholder="Email address" required autocomplete="email" autofocus>
      </label>

      <label class="field rise" id="wrapPasswordField">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-lock" /></svg>
        <input type="password" id="inpAuthPassword" placeholder="Password" required autocomplete="current-password">
        <button type="button" class="eye-btn" onclick="togglePasswordVisibility()" aria-label="Show or hide password">
          <svg class="ic eye" viewBox="0 0 24 24"><use href="#floo-eye" /></svg>
        </button>
      </label>

      <label class="field" id="wrapRenewSerial" style="display:none;">
        <svg class="ic" viewBox="0 0 24 24"><circle cx="7.5" cy="15.5" r="4.5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
        <input type="text" id="inpRenewSerial" placeholder="Serial Number Baru (BRCH-XXXX-XXXX-XXXX)" style="text-transform:uppercase;font-weight:700;letter-spacing:0.05em;">
      </label>

      <div id="wrapForgotRow" style="display:flex;justify-content:space-between;align-items:center;margin:-4px 0 14px;font-size:12.5px;">
        <a href="#forgot" onclick="setAuthMode(authMode === 'forgot' ? 'login' : 'forgot');return false;" id="lnkForgot" style="color:#525866;font-weight:600;text-decoration:none;">Lupa password?</a>
        <a href="#renew" onclick="setAuthMode(authMode === 'renew' ? 'login' : 'renew');return false;" id="lnkRenew" style="color:#3650ad;font-weight:600;text-decoration:none;">Perpanjang Lisensi?</a>
      </div>

      <button
        id="btnAuthSubmit"
        class="primary rise"
        type="submit"
        onpointerenter="if(event.pointerType==='mouse')document.getElementById('flooPortal').classList.add('is-hovering')"
        onpointerleave="document.getElementById('flooPortal').classList.remove('is-hovering')"
      >
        <span id="lblAuthBtn">Sign in</span>
        <svg viewBox="0 0 24 24"><use href="#floo-arrow" /></svg>
      </button>
    </form>
    <?php endif; ?>

    <div class="or rise"><i></i><span>Pelanggan Baru?</span><i></i></div>

    <a href="activate.php" class="soc rise" style="width:100%;text-decoration:none;">
      <span>🔑 Punya Serial Number? Aktivasi Workspace →</span>
    </a>

    <?php if ($orderContact !== ''): ?>
      <p style="margin:12px 0 0;text-align:center;font-size:12.5px;color:#64748b;">
        Belum punya serial number?
        <a href="<?= htmlspecialchars($orderContact, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="color:#3650ad;font-weight:600;text-decoration:none;">Order di sini</a>
      </p>
    <?php endif; ?>
  </main>

  <!-- Footer -->
  <footer class="foot">
    <span><?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?> — Multi-Brand Content, Asset Bank &amp; Auto-Post Hub</span>
    <nav>
      <a href="legal.php?tab=terms">Syarat &amp; Ketentuan</a>
      <a href="legal.php?tab=privacy">Privasi</a>
      <a href="landing.php">Fitur &amp; Harga</a>
      <a href="activate.php">Aktivasi Serial</a>
      <a href="owner.php">Owner Console</a>
    </nav>
  </footer>
</div>

<script>
  // Pointer parallax from pro-sign-in-animation (mouse/fine pointer only, idle-aware)
  (function initPortalParallax() {
    const portal = document.getElementById('flooPortal');
    if (!portal) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce), (hover: none), (pointer: coarse)').matches) return;

    let px = 0, py = 0, targetX = 0, targetY = 0, rafId = 0;

    function animate() {
      px += (targetX - px) * 0.05;
      py += (targetY - py) * 0.05;
      portal.style.setProperty('--tx', `${(px * -14).toFixed(2)}px`);
      portal.style.setProperty('--ty', `${(py * -10).toFixed(2)}px`);

      if (Math.abs(targetX - px) > 0.001 || Math.abs(targetY - py) > 0.001) {
        rafId = requestAnimationFrame(animate);
      } else {
        rafId = 0;
      }
    }

    window.addEventListener('pointermove', (event) => {
      if (event.pointerType && event.pointerType !== 'mouse') return;
      targetX = (event.clientX / window.innerWidth) * 2 - 1;
      targetY = (event.clientY / window.innerHeight) * 2 - 1;
      if (!rafId) {
        rafId = requestAnimationFrame(animate);
      }
    }, { passive: true });
  })();

  function showAlert(msg, isOk = false) {
    const el = document.getElementById('authAlert');
    el.textContent = msg;
    el.className = 'floo-alert ' + (isOk ? 'is-ok' : 'is-error');
  }

  function clearAlert() {
    const el = document.getElementById('authAlert');
    el.className = 'floo-alert';
    el.textContent = '';
  }

  function togglePasswordVisibility() {
    const inp = document.getElementById('inpAuthPassword');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    inp.focus();
  }

  let authMode = 'login'; // login | forgot | renew

  function setAuthMode(mode) {
    clearAlert();
    authMode = mode;
    const pwWrap = document.getElementById('wrapPasswordField');
    const pwInp = document.getElementById('inpAuthPassword');
    const renewWrap = document.getElementById('wrapRenewSerial');
    const renewInp = document.getElementById('inpRenewSerial');
    const heading = document.getElementById('authHeading');
    const sub = document.getElementById('authSub');
    const btnLbl = document.getElementById('lblAuthBtn');
    const lnkForgot = document.getElementById('lnkForgot');
    const lnkRenew = document.getElementById('lnkRenew');

    if (mode === 'forgot') {
      pwWrap.style.display = 'none';
      pwInp.required = false;
      renewWrap.style.display = 'none';
      renewInp.required = false;
      heading.textContent = 'Lupa Password?';
      sub.textContent = 'Masukkan email akun Anda untuk membuat link reset password.';
      btnLbl.textContent = 'Kirim Link Reset';
      lnkForgot.textContent = '← Kembali Sign In';
      lnkRenew.textContent = 'Perpanjang Lisensi?';
    } else if (mode === 'renew') {
      pwWrap.style.display = 'flex';
      pwInp.required = true;
      renewWrap.style.display = 'flex';
      renewInp.required = true;
      heading.textContent = 'Perpanjang Lisensi.';
      sub.textContent = 'Masukkan email, password, dan Serial Number baru untuk mengaktifkan kembali workspace Anda.';
      btnLbl.textContent = 'Perpanjang & Masuk';
      lnkForgot.textContent = 'Lupa password?';
      lnkRenew.textContent = '← Kembali Sign In';
    } else {
      pwWrap.style.display = 'flex';
      pwInp.required = true;
      renewWrap.style.display = 'none';
      renewInp.required = false;
      heading.textContent = 'Welcome back.';
      sub.textContent = <?= json_encode($wsTagline) ?>;
      btnLbl.textContent = 'Sign in';
      lnkForgot.textContent = 'Lupa password?';
      lnkRenew.textContent = 'Perpanjang Lisensi?';
    }
  }

  async function submitResetPassword(e) {
    e.preventDefault();
    clearAlert();
    const p1 = document.getElementById('inpResetPass1').value;
    const p2 = document.getElementById('inpResetPass2').value;
    if (p1 !== p2) {
      showAlert('Konfirmasi password tidak cocok.');
      return;
    }
    const btn = document.getElementById('btnResetSubmit');
    const lbl = document.getElementById('lblResetBtn');
    btn.disabled = true;
    lbl.textContent = 'Menyimpan...';
    try {
      const res = await fetch('api.php?action=auth_reset_password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          token: document.getElementById('inpResetToken').value,
          new_password: p1
        })
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.error || 'Reset password gagal');
      showAlert(data.message, true);
      setTimeout(() => { window.location.href = 'login.php'; }, 1200);
    } catch (err) {
      showAlert(err.message);
      btn.disabled = false;
      lbl.textContent = 'Simpan Password Baru';
    }
  }

  async function submitAuthForm(e) {
    e.preventDefault();
    clearAlert();
    const btn = document.getElementById('btnAuthSubmit');
    const lbl = document.getElementById('lblAuthBtn');
    btn.disabled = true;

    try {
      const email = document.getElementById('inpAuthEmail').value.trim();
      if (authMode === 'forgot') {
        lbl.textContent = 'Memproses...';
        const res = await fetch('api.php?action=auth_forgot_password', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.error || 'Gagal memproses reset');
        showAlert(data.message, true);
        btn.disabled = false;
        lbl.textContent = 'Kirim Link Reset';
        return;
      }

      if (authMode === 'renew') {
        lbl.textContent = 'Memperpanjang...';
        const res = await fetch('api.php?action=license_renew_by_login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            email,
            password: document.getElementById('inpAuthPassword').value,
            serial_key: document.getElementById('inpRenewSerial').value.trim().toUpperCase()
          })
        });
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.error || 'Perpanjangan gagal');
        window.location.href = 'index.php';
        return;
      }

      lbl.textContent = 'Signing in...';
      const payload = {
        email,
        password: document.getElementById('inpAuthPassword').value
      };

      const res = await fetch('api.php?action=auth_login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        throw new Error(data.error || 'Authentication failed');
      }
      window.location.href = 'index.php';
    } catch (err) {
      showAlert(err.message);
      btn.disabled = false;
      lbl.textContent = authMode === 'forgot' ? 'Kirim Link Reset' : (authMode === 'renew' ? 'Perpanjang & Masuk' : 'Sign in');
    }
  }
</script>
</body>
</html>
