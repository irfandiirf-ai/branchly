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

$platform = MasterDatabase::getPlatformProfile();
$name = $platform['platform_name'] ?: 'Branchly';
$tagline = $platform['platform_tagline'] ?: 'AI Multi-Brand Content, Asset Bank & Auto-Post Hub';
$logo = trim((string) ($platform['platform_logo_url'] ?? ''));
$orderUrl = trim((string) ($platform['platform_order_contact'] ?? ''));
$waNumber = '6288214395809';
if (preg_match('/(?:wa\.me\/|phone=)(\d{9,16})/', $orderUrl, $waMatch)) {
    $waNumber = $waMatch[1];
}
$buildPlanWaUrl = static function (string $planName) use ($waNumber, $name): string {
    $msg = "Halo Admin {$name}, saya tertarik untuk order paket *{$planName}*. Mohon informasi harga dan serial number aktivasinya.";
    return 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($msg);
};
$isLoggedIn = Auth::isLoggedIn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; }
    :root {
      --bg: #eef1ee;
      --card: #ffffff;
      --ink: #0f1712;
      --muted: #5a655e;
      --border: #dfe5e0;
      --accent: #1d7347;
      --accent-dark: #0e3d24;
      --soft: #e6f3ec;
    }
    body {
      margin: 0;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
      background: radial-gradient(circle at 15% 10%, #ffffff 0%, var(--bg) 60%);
      color: var(--ink);
      line-height: 1.55;
      -webkit-font-smoothing: antialiased;
    }
    .wrap {
      max-width: 1180px;
      margin: 0 auto;
      padding: 20px clamp(16px, 3vw, 32px) 60px;
    }
    .nav {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
      padding: 12px 20px;
      background: rgba(255, 255, 255, 0.88);
      backdrop-filter: blur(12px);
      border: 1px solid var(--border);
      border-radius: 999px;
      position: sticky;
      top: 14px;
      z-index: 20;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      color: var(--ink);
      font-weight: 800;
      font-size: 18px;
      letter-spacing: -0.02em;
    }
    .nav-actions {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 10px 18px;
      border-radius: 999px;
      font-size: 13.5px;
      font-weight: 700;
      text-decoration: none;
      border: 1px solid var(--border);
      background: #fff;
      color: var(--ink);
      transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .btn:hover { transform: translateY(-1px); box-shadow: 0 8px 20px -10px rgba(15, 23, 18, 0.25); }
    .btn-primary {
      background: linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%);
      color: #fff;
      border-color: transparent;
    }
    .hero {
      text-align: center;
      padding: clamp(44px, 7vw, 84px) 12px 48px;
      max-width: 820px;
      margin: 0 auto;
    }
    .pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 14px;
      border-radius: 999px;
      background: var(--soft);
      color: var(--accent-dark);
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 18px;
    }
    .hero h1 {
      margin: 0;
      font-size: clamp(32px, 5.2vw, 54px);
      line-height: 1.08;
      letter-spacing: -0.04em;
    }
    .hero p {
      margin: 18px auto 28px;
      font-size: clamp(15px, 2vw, 18px);
      color: var(--muted);
      max-width: 640px;
    }
    .hero-cta {
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .section-title {
      text-align: center;
      margin: 48px 0 26px;
    }
    .section-title h2 {
      margin: 0;
      font-size: clamp(24px, 3.2vw, 34px);
      letter-spacing: -0.03em;
    }
    .section-title p {
      margin: 8px 0 0;
      color: var(--muted);
      font-size: 15px;
    }
    .grid-3 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 16px;
    }
    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 24px;
      padding: 24px;
      box-shadow: 0 8px 26px -18px rgba(15, 23, 18, 0.25);
    }
    .card-icon {
      width: 44px;
      height: 44px;
      border-radius: 14px;
      background: var(--soft);
      display: grid;
      place-items: center;
      font-size: 20px;
      margin-bottom: 14px;
    }
    .card h3 {
      margin: 0 0 8px;
      font-size: 18px;
      letter-spacing: -0.02em;
    }
    .card p {
      margin: 0;
      font-size: 14px;
      color: var(--muted);
    }
    .price-card {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    .price-card.featured {
      background: linear-gradient(155deg, var(--accent-dark) 0%, #092114 100%);
      color: #f4fbf7;
      border-color: transparent;
    }
    .price-card.featured p, .price-card.featured li {
      color: #c9e2d3;
    }
    .price-list {
      margin: 0;
      padding-left: 18px;
      display: grid;
      gap: 8px;
      font-size: 13.5px;
      color: var(--muted);
      flex: 1;
    }
    .foot {
      margin-top: 64px;
      padding-top: 22px;
      border-top: 1px solid var(--border);
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 12px;
      font-size: 13px;
      color: var(--muted);
    }
    .foot a {
      color: var(--ink);
      text-decoration: none;
      font-weight: 600;
    }
  </style>
</head>
<body>
<div class="wrap">
  <header class="nav">
    <a href="landing.php" class="brand">
      <?php if ($logo !== ''): ?>
        <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:32px;height:32px;border-radius:9px;object-fit:cover;">
      <?php else: ?>
        <span style="width:32px;height:32px;border-radius:9px;background:var(--accent-dark);color:#fff;display:grid;place-items:center;font-size:14px;">B</span>
      <?php endif; ?>
      <span><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
    </a>

    <div class="nav-actions">
      <a href="#pricing" class="btn">Paket &amp; Harga</a>
      <a href="activate.php" class="btn">🔑 Aktivasi Serial</a>
      <?php if ($isLoggedIn): ?>
        <a href="index.php" class="btn btn-primary">Buka Dashboard →</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-primary">Sign In →</a>
      <?php endif; ?>
    </div>
  </header>

  <section class="hero">
    <span class="pill">✨ Multi-Brand AI Content, Asset Bank &amp; Auto-Post SaaS</span>
    <h1>Satu Hub Terpadu untuk Konten, Aset, Auto-Post &amp; Konversi Cabang.</h1>
    <p><?= htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') ?>. Setiap perusahaan mendapatkan database terisolasi, manajemen multi-cabang, dan analitik performa hingga closing SPK.</p>
    <div class="hero-cta">
      <?php if ($orderUrl !== ''): ?>
        <a href="<?= htmlspecialchars($orderUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn btn-primary" style="padding:13px 26px;font-size:15px;">Order Serial Number →</a>
      <?php endif; ?>
      <a href="activate.php" class="btn <?= $orderUrl === '' ? 'btn-primary' : '' ?>" style="padding:13px 26px;font-size:15px;">🔑 Aktivasi Serial Sekarang</a>
      <a href="login.php" class="btn" style="padding:13px 24px;font-size:15px;">Masuk ke Workspace</a>
    </div>
  </section>

  <div class="section-title">
    <h2>Semua Modul dalam Satu Ekosistem</h2>
    <p>Dirancang untuk bisnis multi-lokasi, showroom, retail, F&amp;B, dan agensi.</p>
  </div>

  <section class="grid-3">
    <article class="card">
      <div class="card-icon">🤖</div>
      <h3>AI Content Studio</h3>
      <p>Generate caption Instagram &amp; script TikTok otomatis sesuai persona brand, pilar konten, funnel stage, dan link UTM cabang.</p>
    </article>
    <article class="card">
      <div class="card-icon">📁</div>
      <h3>Asset Bank &amp; Share Portal</h3>
      <p>Simpan aset kreatif per brand/cabang, sinkron ke Google Drive v3, dan bagikan link eksternal berpassword atau kedaluwarsa otomatis.</p>
    </article>
    <article class="card">
      <div class="card-icon">🚀</div>
      <h3>Instagram &amp; TikTok Auto-Post</h3>
      <p>Jadwalkan atau terbitkan langsung ke Instagram (Feed/Reels/Story) dan TikTok dari brief Content Hub dan Asset Bank.</p>
    </article>
    <article class="card">
      <div class="card-icon">📈</div>
      <h3>1-Month Insights &amp; SPK</h3>
      <p>Lacak Views, Reach, Engagement, UTM Clicks, Incoming Leads, hingga Closed SPK dan Conversion Rate per cabang.</p>
    </article>
    <article class="card">
      <div class="card-icon">🌐</div>
      <h3>Website &amp; Promo Audit</h3>
      <p>Pantau status HTTP, response time, dan masa berlaku promo landing page setiap brand secara berkala.</p>
    </article>
    <article class="card">
      <div class="card-icon">🗄️</div>
      <h3>Database Terisolasi per Customer</h3>
      <p>Aktivasi 1-klik dengan Serial Number langsung membuatkan database &amp; folder upload khusus untuk perusahaan Anda.</p>
    </article>
  </section>

  <div class="section-title" id="pricing">
    <h2>Pilih Paket Sesuai Skala Bisnis</h2>
    <p>Dapatkan Serial Number setelah order, lalu aktivasi instan dalam hitungan detik.</p>
  </div>

  <section class="grid-3">
    <article class="card price-card">
      <div>
        <span class="pill" style="margin-bottom:8px;">Starter</span>
        <h3 style="font-size:24px;">Starter Plan</h3>
        <p>Untuk bisnis yang baru mulai mengelola beberapa cabang.</p>
      </div>
      <ul class="price-list">
        <li>Database &amp; Storage terisolasi</li>
        <li>Hingga 2 Brand &amp; 5 Cabang</li>
        <li>Hingga 5 User Tim</li>
        <li>AI Content Hub + Insights</li>
      </ul>
      <a href="<?= htmlspecialchars($buildPlanWaUrl('Starter Plan'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn" style="width:100%;">Pilih Starter</a>
    </article>

    <article class="card price-card featured">
      <div>
        <span class="pill" style="margin-bottom:8px;background:rgba(255,255,255,0.16);color:#fff;">Paling Populer</span>
        <h3 style="font-size:24px;">Pro Plan</h3>
        <p>Untuk jaringan multi-cabang dengan tim marketing aktif.</p>
      </div>
      <ul class="price-list">
        <li>Database &amp; Storage terisolasi</li>
        <li>Hingga 10 Brand &amp; 25 Cabang</li>
        <li>Hingga 25 User Tim</li>
        <li>Auto-Post IG/TikTok + Google Drive + Share Link</li>
      </ul>
      <a href="<?= htmlspecialchars($buildPlanWaUrl('Pro Plan'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn" style="width:100%;background:#eef6f1;color:#092114;border:none;">Pilih Pro Plan →</a>
    </article>

    <article class="card price-card">
      <div>
        <span class="pill" style="margin-bottom:8px;">Enterprise</span>
        <h3 style="font-size:24px;">Enterprise / Lifetime</h3>
        <p>Skala korporasi &amp; grup dealership tanpa batas ketat.</p>
      </div>
      <ul class="price-list">
        <li>Database &amp; Storage terisolasi</li>
        <li>Unlimited Brand, Cabang &amp; User</li>
        <li>Prioritas Support &amp; Custom Branding</li>
        <li>Opsi Lisensi Tahunan atau Lifetime</li>
      </ul>
      <a href="<?= htmlspecialchars($buildPlanWaUrl('Enterprise / Lifetime'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="btn" style="width:100%;">Hubungi Sales</a>
    </article>
  </section>

  <footer class="foot">
    <span>&copy; <?= date('Y') ?> <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>. All rights reserved.</span>
    <div style="display:flex;gap:16px;flex-wrap:wrap;">
      <a href="legal.php?tab=terms">Syarat &amp; Ketentuan</a>
      <a href="legal.php?tab=privacy">Kebijakan Privasi</a>
      <a href="login.php">Sign In</a>
      <a href="activate.php">Aktivasi Serial</a>
      <a href="owner.php">Owner Console</a>
    </div>
  </footer>
</div>
</body>
</html>
