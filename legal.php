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
$platformName = $platform['platform_name'] ?: 'Branchly';
$platformLogo = trim((string) ($platform['platform_logo_url'] ?? ''));
$orderContact = trim((string) ($platform['platform_order_contact'] ?? ''));
$tab = ($_GET['tab'] ?? 'terms') === 'privacy' ? 'privacy' : 'terms';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $tab === 'privacy' ? 'Kebijakan Privasi' : 'Syarat &amp; Ketentuan' ?> — <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=8.5">
</head>
<body class="fy-root" style="background:var(--background);color:var(--foreground);min-height:100dvh;padding:clamp(16px,3vw,36px);">

<div style="max-width:920px;margin:0 auto;">
  <header class="fy-card" style="padding:16px 22px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:20px;">
    <a href="landing.php" style="display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;">
      <?php if ($platformLogo !== ''): ?>
        <img src="<?= htmlspecialchars($platformLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?>" style="width:38px;height:38px;border-radius:10px;object-fit:cover;">
      <?php else: ?>
        <div style="width:38px;height:38px;border-radius:10px;background:var(--fy-text);color:#fff;display:grid;place-items:center;font-weight:800;font-size:16px;">
          <?= htmlspecialchars(strtoupper(substr($platformName, 0, 1)), ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>
      <div>
        <strong style="display:block;font-size:16px;"><?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?></strong>
        <span style="font-size:12px;color:var(--muted-foreground);">Dokumen Legal &amp; Kepatuhan Layanan</span>
      </div>
    </a>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="legal.php?tab=terms" class="fy-btn-pill <?= $tab === 'terms' ? 'fy-primary' : 'fy-ghost' ?>" style="text-decoration:none;">📜 Syarat &amp; Ketentuan</a>
      <a href="legal.php?tab=privacy" class="fy-btn-pill <?= $tab === 'privacy' ? 'fy-primary' : 'fy-ghost' ?>" style="text-decoration:none;">🔒 Kebijakan Privasi</a>
      <a href="login.php" class="fy-btn-pill fy-ghost" style="text-decoration:none;">Masuk →</a>
    </div>
  </header>

  <main class="fy-card" style="padding:clamp(22px,3vw,36px);line-height:1.7;">
    <?php if ($tab === 'terms'): ?>
      <h1 style="margin:0 0 6px;font-size:26px;letter-spacing:-0.02em;">Syarat &amp; Ketentuan Layanan</h1>
      <p style="margin:0 0 22px;font-size:13px;color:var(--muted-foreground);">Terakhir diperbarui: <?= date('d M Y') ?> · Berlaku untuk seluruh pengguna platform <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?></p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">1. Ruang Lingkup Layanan</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?> menyediakan platform manajemen konten multi-cabang, kalender tayang, analitik performa campaign, penyimpanan aset, serta integrasi AI &amp; media sosial berbasis lisensi Serial Number per workspace (tenant).
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">2. Lisensi, Masa Aktif &amp; Perpanjangan</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        Setiap Serial Number hanya berlaku untuk 1 (satu) workspace sesuai durasi paket yang dipilih (30 hari, 90 hari, 1 tahun, atau Lifetime). Jika masa aktif berakhir, akses dashboard akan dikunci sementara hingga dilakukan perpanjangan lisensi, tanpa menghapus data workspace selama masa retensi.
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">3. Tanggung Jawab Konten &amp; Integrasi API Pihak Ketiga</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        Pelanggan bertanggung jawab penuh atas materi konten, kredensial API pihak ketiga (Google Gemini, Google Drive, Meta Instagram Graph API, TikTok API), serta kepatuhan terhadap kebijakan masing-masing platform tersebut.
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">4. Penggunaan yang Dilarang</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        Pengguna dilarang melakukan percobaan peretasan, bypass autentikasi/lisensi, spamming otomatis, pemindaian jaringan internal (SSRF), atau mengunggah file berbahaya ke sistem. Pelanggaran dapat berakibat suspensi permanen atas workspace terkait.
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">5. Dukungan &amp; Kontak</h2>
      <p style="margin:0;font-size:14px;color:var(--muted-foreground);">
        Pertanyaan terkait lisensi atau bantuan teknis dapat menghubungi tim resmi <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?><?php if ($orderContact !== ''): ?> melalui <a href="<?= htmlspecialchars($orderContact, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">kontak resmi</a><?php endif; ?>.
      </p>

    <?php else: ?>
      <h1 style="margin:0 0 6px;font-size:26px;letter-spacing:-0.02em;">Kebijakan Privasi &amp; Perlindungan Data</h1>
      <p style="margin:0 0 22px;font-size:13px;color:var(--muted-foreground);">Terakhir diperbarui: <?= date('d M Y') ?> · Komitmen kerahasiaan data di <?= htmlspecialchars($platformName, ENT_QUOTES, 'UTF-8') ?></p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">1. Isolasi Data Antar-Pelanggan (Multi-Tenant Isolation)</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        Setiap workspace pelanggan memiliki database dan direktori upload yang terpisah secara fisik/logis dari pelanggan lainnya. Data cabang, konten, leads, maupun aset brand Anda tidak dapat diakses oleh tenant lain.
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">2. Data yang Dikumpulkan</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        Kami menyimpan informasi akun (nama, email, role, hash password terenkripsi bcrypt), data operasional workspace (cabang, konten, metrik campaign, aset media), serta log aktivitas &amp; keamanan (alamat IP untuk proteksi brute-force dan audit trail).
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">3. Keamanan &amp; Enkripsi</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        Password pengguna di-hash menggunakan algoritma standar industri (`password_hash`). Sesi dilindungi dengan cookie `HttpOnly`, proteksi CSRF token, pembatasan percobaan login (rate limiting), serta pencadangan data (backup) terjadwal.
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">4. Berbagi Data Eksternal (Share Link &amp; Laporan Campaign)</h2>
      <p style="margin:0 0 12px;font-size:14px;color:var(--muted-foreground);">
        Tautan eksternal (`share.php` dan `campaign_report.php`) hanya dapat diakses oleh pihak yang memiliki token unik dan password (jika diaktifkan), serta dapat dinonaktifkan atau dibatasi masa berlakunya kapan saja oleh admin workspace.
      </p>

      <h2 style="font-size:16.5px;margin:18px 0 6px;">5. Retensi &amp; Penghapusan Data</h2>
      <p style="margin:0;font-size:14px;color:var(--muted-foreground);">
        Pelanggan berhak meminta ekspor backup database workspace atau penghapusan data permanen setelah masa berlangganan berakhir dengan menghubungi administrator platform.
      </p>
    <?php endif; ?>
  </main>
</div>

</body>
</html>
