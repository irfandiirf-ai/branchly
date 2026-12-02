<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Env.php';
require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Auth.php';

use App\Auth;
use App\Database;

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

$pdo = Database::connection();
$ws = Database::getWorkspaceProfile();
$wsName = $ws['workspace_name'] ?: 'Branchly';
$wsTagline = $ws['workspace_tagline'] ?: 'Multi-Location Content & Asset Hub';
$wsLogo = trim((string) ($ws['app_logo_url'] ?? ''));

$demoUsers = $pdo->query("SELECT full_name, email, role FROM users WHERE LOWER(status) = 'active' ORDER BY id ASC LIMIT 4")->fetchAll();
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
  <link rel="stylesheet" href="assets/css/login.css?v=8.0">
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

    <symbol id="floo-user" viewBox="0 0 24 24">
      <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="1.5">
        <circle cx="12" cy="8" r="4" />
        <path d="M4 20c1.8-3.4 4.7-5 8-5s6.2 1.6 8 5" />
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

    <symbol id="floo-google" viewBox="0 0 24 24">
      <path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.9h5.4a4.6 4.6 0 0 1-2 3v2.6h3.3c1.9-1.8 2.9-4.4 2.9-7.5Z" />
      <path fill="#34A853" d="M12 22c2.7 0 5-.9 6.7-2.4l-3.3-2.6c-.9.6-2.1 1-3.4 1a5.9 5.9 0 0 1-5.5-4.1H3.1v2.7A10 10 0 0 0 12 22Z" />
      <path fill="#FBBC05" d="M6.5 13.9a6 6 0 0 1 0-3.8V7.4H3.1a10 10 0 0 0 0 9.2l3.4-2.7Z" />
      <path fill="#EA4335" d="M12 6c1.5 0 2.8.5 3.9 1.5l2.9-2.9A9.8 9.8 0 0 0 3.1 7.4l3.4 2.7A5.9 5.9 0 0 1 12 6Z" />
    </symbol>

    <symbol id="floo-facebook" viewBox="0 0 512 512">
      <path fill="#1877F2" d="M504 256C504 119 393 8 256 8S8 119 8 256c0 123.78 90.69 226.38 209.25 245V327.69h-63V256h63v-54.64c0-62.15 37-96.48 93.67-96.48 27.14 0 55.52 4.84 55.52 4.84v61h-31.28c-30.8 0-40.41 19.12-40.41 38.73V256h68.78l-11 71.69h-57.78V501C413.31 482.38 504 379.78 504 256z" />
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

    <div class="join">
      <span class="join-lbl" id="lblTopSwitch">New to <?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?>?</span>
      <a href="#register" id="btnToggleMode" onclick="toggleAuthMode(event)">
        <span id="lblToggleAction">Create account</span>
        <svg viewBox="0 0 24 24"><use href="#floo-arrow" /></svg>
      </a>
    </div>
  </header>

  <!-- Sign-in / Register Form -->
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

    <h1 class="rise" id="authHeading">Welcome back.</h1>
    <p class="sub rise" id="authSub"><?= htmlspecialchars($wsTagline, ENT_QUOTES, 'UTF-8') ?></p>

    <div id="authAlert" class="floo-alert" role="alert"></div>

    <form id="authForm" onsubmit="submitAuthForm(event)" style="display:flex;flex-direction:column;">
      <label class="field rise" id="wrapFullName" style="display:none;">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-user" /></svg>
        <input type="text" id="inpAuthName" placeholder="Full name" autocomplete="name">
      </label>

      <label class="field rise">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-mail" /></svg>
        <input type="email" id="inpAuthEmail" placeholder="Email address" required autocomplete="email" autofocus>
      </label>

      <label class="field rise">
        <svg class="ic" viewBox="0 0 24 24"><use href="#floo-lock" /></svg>
        <input type="password" id="inpAuthPassword" placeholder="Password" required autocomplete="current-password">
        <button type="button" class="eye-btn" onclick="togglePasswordVisibility()" aria-label="Show or hide password">
          <svg class="ic eye" viewBox="0 0 24 24"><use href="#floo-eye" /></svg>
        </button>
      </label>

      <div class="forgot-row rise" id="wrapForgotRow">
        <span style="color:#8b93a4;">Default pass: <code>admin123</code></span>
        <a class="forgot" href="#forgot" onclick="showForgotPasswordHint(event)">Forgot password?</a>
      </div>

      <button
        id="btnAuthSubmit"
        class="primary rise"
        type="submit"
        onpointerenter="document.getElementById('flooPortal').classList.add('is-hovering')"
        onpointerleave="document.getElementById('flooPortal').classList.remove('is-hovering')"
      >
        <span id="lblAuthBtn">Sign in</span>
        <svg viewBox="0 0 24 24"><use href="#floo-arrow" /></svg>
      </button>
    </form>

    <div class="or rise">
      <i></i>
      <span>or</span>
      <i></i>
    </div>

    <div class="floo-soc-grid rise">
      <button class="soc" type="button" onclick="ssoSignIn('Google')">
        <svg viewBox="0 0 24 24"><use href="#floo-google" /></svg>
        <span>Google</span>
      </button>

      <button class="soc" type="button" onclick="ssoSignIn('Facebook')">
        <svg viewBox="0 0 512 512"><use href="#floo-facebook" /></svg>
        <span>Facebook</span>
      </button>
    </div>

    <?php if (!empty($demoUsers)): ?>
      <div class="floo-demo-box rise">
        <div class="floo-demo-title">
          <span>Quick Role Sign-In</span>
          <span>1-Click Fill</span>
        </div>
        <div class="floo-demo-chips">
          <?php foreach ($demoUsers as $du): ?>
            <button
              type="button"
              class="floo-demo-chip"
              onclick="fillDemoAccount('<?= htmlspecialchars((string) $du['email'], ENT_QUOTES, 'UTF-8') ?>')"
              title="<?= htmlspecialchars((string) $du['full_name'] . ' (' . (string) $du['email'] . ')', ENT_QUOTES, 'UTF-8') ?>"
            >
              <?= htmlspecialchars((string) $du['role'], ENT_QUOTES, 'UTF-8') ?>
            </button>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <!-- Footer -->
  <footer class="foot">
    <span><?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?> — Multi-Brand Content, Asset Bank &amp; Auto-Post Hub</span>
    <nav>
      <a href="#terms" onclick="event.preventDefault()">Terms</a>
      <a href="#privacy" onclick="event.preventDefault()">Privacy</a>
    </nav>
  </footer>
</div>

<script>
  let authMode = 'login';

  // Pointer parallax from pro-sign-in-animation
  (function initPortalParallax() {
    const portal = document.getElementById('flooPortal');
    if (!portal) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    let px = 0, py = 0, targetX = 0, targetY = 0;

    window.addEventListener('pointermove', (event) => {
      targetX = (event.clientX / window.innerWidth) * 2 - 1;
      targetY = (event.clientY / window.innerHeight) * 2 - 1;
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

  function toggleAuthMode(e) {
    if (e) e.preventDefault();
    clearAlert();
    authMode = authMode === 'login' ? 'register' : 'login';
    const isReg = authMode === 'register';

    document.getElementById('wrapFullName').style.display = isReg ? 'flex' : 'none';
    document.getElementById('inpAuthName').required = isReg;
    document.getElementById('wrapForgotRow').style.display = isReg ? 'none' : 'flex';
    document.getElementById('authHeading').textContent = isReg ? 'Create account.' : 'Welcome back.';
    document.getElementById('lblAuthBtn').textContent = isReg ? 'Create account' : 'Sign in';
    document.getElementById('lblToggleAction').textContent = isReg ? 'Sign in instead' : 'Create account';
  }

  function showForgotPasswordHint(e) {
    e.preventDefault();
    showAlert('Demo accounts use password "admin123". A Super Admin can also reset any user password in Admin Dashboard → Users & Access.', true);
  }

  function fillDemoAccount(email) {
    if (authMode === 'register') toggleAuthMode();
    document.getElementById('inpAuthEmail').value = email;
    document.getElementById('inpAuthPassword').value = 'admin123';
    document.getElementById('authForm').requestSubmit();
  }

  async function ssoSignIn(provider) {
    clearAlert();
    const btn = document.getElementById('btnAuthSubmit');
    btn.disabled = true;
    try {
      const res = await fetch('api.php?action=auth_sso', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ provider })
      });
      const data = await res.json();
      if (!res.ok || !data.ok) throw new Error(data.error || 'SSO sign-in failed');
      window.location.href = 'index.php';
    } catch (err) {
      showAlert(err.message);
      btn.disabled = false;
    }
  }

  async function submitAuthForm(e) {
    e.preventDefault();
    clearAlert();
    const btn = document.getElementById('btnAuthSubmit');
    const lbl = document.getElementById('lblAuthBtn');
    btn.disabled = true;
    lbl.textContent = authMode === 'register' ? 'Creating account...' : 'Signing in...';

    try {
      const action = authMode === 'register' ? 'auth_register' : 'auth_login';
      const payload = {
        full_name: document.getElementById('inpAuthName').value.trim(),
        email: document.getElementById('inpAuthEmail').value.trim(),
        password: document.getElementById('inpAuthPassword').value
      };

      const res = await fetch(`api.php?action=${action}`, {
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
      lbl.textContent = authMode === 'register' ? 'Create account' : 'Sign in';
    }
  }
</script>
</body>
</html>
