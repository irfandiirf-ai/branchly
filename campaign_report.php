<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Env.php';
require_once __DIR__ . '/app/MasterDatabase.php';
require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/TenantManager.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Security.php';

use App\Auth;
use App\Database;
use App\MasterDatabase;
use App\Security;
use App\TenantManager;

Security::sendHeaders();
Auth::startSession();

$platform = MasterDatabase::getPlatformProfile();
$wsName = $platform['platform_name'] ?: 'Branchly';
$wsLogo = trim((string) ($platform['platform_logo_url'] ?? ''));

$token = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($_GET['t'] ?? ''));
$link = null;
$pdo = null;
$statusState = 'valid'; // valid | missing | revoked | expired | locked
$pwError = '';

if ($token === '') {
    $statusState = 'missing';
} else {
    $tenantCode = MasterDatabase::findShareLinkTenant($token);
    $tenant = $tenantCode ? MasterDatabase::findTenantByCode($tenantCode) : null;

    if (!$tenant) {
        $statusState = 'missing';
    } else {
        try {
            TenantManager::assertTenantLicenseValid($tenant);
        } catch (Throwable $e) {
            $statusState = 'revoked';
        }
    }

    if ($statusState === 'valid' && $tenant) {
        Database::setTenant((string) $tenant['tenant_code'], (string) $tenant['db_name'], true);
        $pdo = Database::connection();
        $ws = Database::getWorkspaceProfile();
        $wsName = $ws['workspace_name'] ?: $wsName;
        $wsLogo = trim((string) ($ws['app_logo_url'] ?? '')) ?: $wsLogo;

        $stmt = $pdo->prepare('SELECT * FROM campaign_share_links WHERE share_token = ? LIMIT 1');
        $stmt->execute([$token]);
        $link = $stmt->fetch();

        if (!$link) {
            $statusState = 'missing';
        } elseif ((int) ($link['is_revoked'] ?? 0) === 1) {
            $statusState = 'revoked';
        } elseif (!empty($link['expires_at']) && strtotime((string) $link['expires_at']) !== false && strtotime((string) $link['expires_at']) < time()) {
            $statusState = 'expired';
        } elseif ((int) ($link['has_password'] ?? 0) === 1) {
            $unlockedMap = $_SESSION['branchly_unlocked_campaign_shares'] ?? [];
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_password'])) {
                $rlKey = Security::clientIp() . '|' . $token;
                try {
                    Auth::verifyCsrfToken($_POST['_csrf'] ?? '');
                    Security::checkRateLimit('campaign_share_unlock', $rlKey, 6, 600);
                    $entered = (string) $_POST['report_password'];
                    if (password_verify($entered, (string) ($link['password_hash'] ?? ''))) {
                        Security::clearRateLimit('campaign_share_unlock', $rlKey);
                        $_SESSION['branchly_unlocked_campaign_shares'][$token] = true;
                        $unlockedMap[$token] = true;
                    } else {
                        Security::recordFailedAttempt('campaign_share_unlock', $rlKey, 6, 600, 900);
                        $pwError = 'Password salah. Silakan periksa kembali dengan pengirim laporan.';
                    }
                } catch (Throwable $rlErr) {
                    $pwError = $rlErr->getMessage();
                }
            }
            if (empty($unlockedMap[$token])) {
                $statusState = 'locked';
            }
        }
    }
}

$rows = [];
$summary = [
    'count' => 0,
    'spend' => 0.0,
    'lc' => 0,
    'views' => 0,
    'leads' => 0,
    'avg_cpe' => 0.0,
];
$topCpe = [];
$topCreative = [];

if ($statusState === 'valid' && $link && $pdo) {
    if (empty($_SESSION['branchly_counted_campaign_shares'][$token])) {
        $upd = $pdo->prepare('UPDATE campaign_share_links SET access_count = access_count + 1 WHERE id = ?');
        $upd->execute([(int) $link['id']]);
        $_SESSION['branchly_counted_campaign_shares'][$token] = true;
        $link['access_count'] = ((int) $link['access_count']) + 1;
    }

    $monthKey = (string) ($link['month_key'] ?? date('Y-m'));
    $filterBranch = strtoupper(trim((string) ($link['branch_id'] ?? '')));
    $filterBrand = trim((string) ($link['brand'] ?? ''));

    $sql = '
        SELECT c.*, m.brand AS branch_brand, m.nama_cabang, m.kota
        FROM campaign_contents c
        LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
        WHERE c.post_date LIKE ?
    ';
    $params = [$monthKey . '%'];

    if ($filterBranch !== '') {
        $sql .= ' AND UPPER(c.branch_id) = ?';
        $params[] = $filterBranch;
    }
    if ($filterBrand !== '') {
        $sql .= ' AND m.brand = ?';
        $params[] = $filterBrand;
    }
    $sql .= ' ORDER BY c.post_date DESC, c.id DESC';

    $q = $pdo->prepare($sql);
    $q->execute($params);
    $rows = $q->fetchAll() ?: [];

    foreach ($rows as $r) {
        $summary['count']++;
        $summary['spend'] += (float) ($r['ad_spend'] ?? 0);
        $summary['lc'] += (int) ($r['likes'] ?? 0) + (int) ($r['comments'] ?? 0);
        $summary['views'] += (int) ($r['views'] ?? 0);
        $summary['leads'] += (int) ($r['leads_count'] ?? 0);
    }
    $summary['avg_cpe'] = $summary['lc'] > 0 ? round($summary['spend'] / $summary['lc'], 2) : 0.0;

    $cpeCandidates = array_values(array_filter($rows, static function (array $r): bool {
        return ((int) ($r['likes'] ?? 0) + (int) ($r['comments'] ?? 0)) > 0;
    }));
    usort($cpeCandidates, static fn(array $a, array $b): int => (float) ($a['cpe'] ?? 0) <=> (float) ($b['cpe'] ?? 0));
    $topCpe = array_slice($cpeCandidates, 0, 5);

    $creativeCandidates = $rows;
    usort($creativeCandidates, static function (array $a, array $b): int {
        $scoreA = (int) ($a['likes'] ?? 0) + (int) ($a['views'] ?? 0) + (int) ($a['comments'] ?? 0);
        $scoreB = (int) ($b['likes'] ?? 0) + (int) ($b['views'] ?? 0) + (int) ($b['comments'] ?? 0);
        return $scoreB <=> $scoreA;
    });
    $topCreative = array_slice($creativeCandidates, 0, 4);
}

function fmtIdr(float $val): string
{
    return 'Rp ' . number_format(round($val), 0, ',', '.');
}

function fmtNum(int $val): string
{
    return number_format($val, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($link['title'] ?? 'Laporan Campaign', ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=8.5">
  <style>
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; padding: 0 !important; }
      .fy-card { box-shadow: none !important; border: 1px solid #e5e7eb !important; break-inside: avoid; }
    }
  </style>
</head>
<body class="fy-root" style="background:var(--background);color:var(--foreground);min-height:100dvh;padding:clamp(16px,3vw,36px);">

<div style="max-width:1180px;margin:0 auto;">
  <header class="fy-card" style="padding:16px 22px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:20px;">
    <div style="display:flex;align-items:center;gap:12px;">
      <?php if ($wsLogo !== ''): ?>
        <img src="<?= htmlspecialchars($wsLogo, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?>" style="width:40px;height:40px;border-radius:11px;object-fit:cover;">
      <?php else: ?>
        <div style="width:40px;height:40px;border-radius:11px;background:var(--fy-text);color:#fff;display:grid;place-items:center;font-weight:800;font-size:17px;">
          <?= htmlspecialchars(strtoupper(substr($wsName, 0, 1)), ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>
      <div>
        <strong style="display:block;font-size:16px;"><?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?></strong>
        <span style="font-size:12px;color:var(--muted-foreground);">External Campaign Performance Report (Read-Only)</span>
      </div>
    </div>

    <?php if ($statusState === 'valid' && $link): ?>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <span class="fy-meta-chip">📅 Periode: <?= htmlspecialchars((string) $link['month_key'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php if (!empty($link['expires_at'])): ?>
          <span class="fy-tag" style="background:var(--fy-amber-bg);color:var(--fy-amber);">⏳ Berlaku s/d: <?= htmlspecialchars((string) $link['expires_at'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php else: ?>
          <span class="fy-tag fy-tag-accent">♾️ Link Aktif</span>
        <?php endif; ?>
        <button type="button" class="fy-btn-pill fy-primary no-print" onclick="window.print()">🖨️ Cetak / PDF</button>
      </div>
    <?php endif; ?>
  </header>

  <?php if ($statusState === 'missing' || $statusState === 'revoked'): ?>
    <section class="fy-card" style="max-width:520px;margin:60px auto;text-align:center;padding:42px 28px;">
      <div style="font-size:42px;margin-bottom:10px;">🔗</div>
      <h1 style="margin:0 0 8px;font-size:24px;">Laporan Tidak Tersedia</h1>
      <p style="margin:0;color:var(--muted-foreground);font-size:14.5px;">Link laporan campaign ini tidak ditemukan atau telah dinonaktifkan oleh administrator workspace.</p>
    </section>

  <?php elseif ($statusState === 'expired'): ?>
    <section class="fy-card" style="max-width:520px;margin:60px auto;text-align:center;padding:42px 28px;">
      <div style="font-size:42px;margin-bottom:10px;">⌛</div>
      <h1 style="margin:0 0 8px;font-size:24px;">Masa Berlaku Link Habis</h1>
      <p style="margin:0;color:var(--muted-foreground);font-size:14.5px;">
        Akses ke <strong><?= htmlspecialchars((string) $link['title'], ENT_QUOTES, 'UTF-8') ?></strong> berakhir pada
        <strong><?= htmlspecialchars((string) $link['expires_at'], ENT_QUOTES, 'UTF-8') ?></strong>. Silakan minta link baru dari tim marketing.
      </p>
    </section>

  <?php elseif ($statusState === 'locked'): ?>
    <section class="fy-card" style="max-width:440px;margin:56px auto;padding:32px 28px;">
      <div style="text-align:center;margin-bottom:20px;">
        <div style="width:52px;height:52px;border-radius:16px;background:var(--fy-soft);color:var(--fy-text);display:grid;place-items:center;font-size:24px;margin:0 auto 12px;">🔒</div>
        <h1 style="margin:0;font-size:22px;">Laporan Dilindungi Password</h1>
        <p style="margin:6px 0 0;font-size:13.5px;color:var(--muted-foreground);">
          Masukkan password untuk melihat <strong><?= htmlspecialchars((string) $link['title'], ENT_QUOTES, 'UTF-8') ?></strong>.
        </p>
      </div>

      <?php if ($pwError !== ''): ?>
        <div style="margin-bottom:14px;padding:10px 12px;border-radius:12px;background:var(--fy-rose-bg);color:var(--fy-rose);font-size:13px;font-weight:600;">
          <?= htmlspecialchars($pwError, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form method="post" style="display:grid;gap:12px;">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="password" name="report_password" class="fy-input" placeholder="Masukkan password laporan..." required autofocus>
        <button type="submit" class="fy-btn-pill fy-primary" style="width:100%;justify-content:center;">Buka Laporan →</button>
      </form>
    </section>

  <?php else: ?>
    <div style="margin-bottom:20px;">
      <h1 style="margin:0;font-size:26px;letter-spacing:-0.03em;"><?= htmlspecialchars((string) $link['title'], ENT_QUOTES, 'UTF-8') ?></h1>
      <p style="margin:5px 0 0;font-size:13.5px;color:var(--muted-foreground);">
        Dibuat oleh <?= htmlspecialchars((string) ($link['created_by'] ?: $wsName), ENT_QUOTES, 'UTF-8') ?>
        <?php if (!empty($link['brand'])): ?> · Brand: <strong><?= htmlspecialchars((string) $link['brand'], ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?>
        <?php if (!empty($link['branch_id'])): ?> · Cabang: <strong><?= htmlspecialchars((string) $link['branch_id'], ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?>
        · Dilihat <?= (int) ($link['access_count'] ?? 0) ?>x
      </p>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:20px;">
      <div class="fy-card fy-hero" style="padding:16px;">
        <span style="font-size:12px;font-weight:600;opacity:0.9;">Total Konten</span>
        <strong style="display:block;font-size:26px;margin-top:4px;"><?= fmtNum($summary['count']) ?></strong>
      </div>
      <div class="fy-card" style="padding:16px;">
        <span style="font-size:12px;color:var(--muted-foreground);font-weight:600;">Total Ads Spend</span>
        <strong style="display:block;font-size:22px;margin-top:4px;"><?= fmtIdr($summary['spend']) ?></strong>
      </div>
      <div class="fy-card" style="padding:16px;">
        <span style="font-size:12px;color:var(--muted-foreground);font-weight:600;">Total Like + Comment</span>
        <strong style="display:block;font-size:24px;margin-top:4px;"><?= fmtNum($summary['lc']) ?></strong>
      </div>
      <div class="fy-card" style="padding:16px;">
        <span style="font-size:12px;color:var(--muted-foreground);font-weight:600;">Total Views</span>
        <strong style="display:block;font-size:24px;margin-top:4px;"><?= fmtNum($summary['views']) ?></strong>
      </div>
      <div class="fy-card" style="padding:16px;">
        <span style="font-size:12px;color:var(--muted-foreground);font-weight:600;">Total Leads</span>
        <strong style="display:block;font-size:24px;margin-top:4px;"><?= fmtNum($summary['leads']) ?></strong>
      </div>
      <div class="fy-card" style="padding:16px;">
        <span style="font-size:12px;color:var(--muted-foreground);font-weight:600;">Rata-rata CPE</span>
        <strong style="display:block;font-size:22px;margin-top:4px;"><?= fmtIdr($summary['avg_cpe']) ?></strong>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-bottom:20px;">
      <section class="fy-card" style="padding:18px;">
        <h2 style="margin:0 0 12px;font-size:16px;">🏆 Leaderboard CPE Terkecil (5 Besar)</h2>
        <?php if ($topCpe === []): ?>
          <p style="margin:0;color:var(--muted-foreground);font-size:13px;">Belum ada data CPE.</p>
        <?php else: ?>
          <div style="display:grid;gap:10px;">
            <?php foreach ($topCpe as $idx => $r): ?>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid var(--border);border-radius:12px;">
                <div style="min-width:0;">
                  <div style="font-weight:700;font-size:13.5px;">#<?= $idx + 1 ?> · <?= htmlspecialchars((string) $r['sales_name'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div style="font-size:12px;color:var(--muted-foreground);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    <?= htmlspecialchars((string) ($r['nama_cabang'] ?: $r['branch_id']), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $r['platform'], ENT_QUOTES, 'UTF-8') ?>
                  </div>
                </div>
                <div style="text-align:right;flex:none;">
                  <span class="fy-tag fy-tag-accent"><?= fmtIdr((float) $r['cpe']) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="fy-card" style="padding:18px;">
        <h2 style="margin:0 0 12px;font-size:16px;">🔥 4 Creative Teratas (Like + View + Comment)</h2>
        <?php if ($topCreative === []): ?>
          <p style="margin:0;color:var(--muted-foreground);font-size:13px;">Belum ada data creative.</p>
        <?php else: ?>
          <div style="display:grid;gap:10px;">
            <?php foreach ($topCreative as $idx => $r): ?>
              <?php $lvk = (int) $r['likes'] + (int) $r['views'] + (int) $r['comments']; ?>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid var(--border);border-radius:12px;">
                <div style="min-width:0;">
                  <div style="font-weight:700;font-size:13.5px;">#<?= $idx + 1 ?> · <?= htmlspecialchars((string) $r['sales_name'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div style="font-size:12px;color:var(--muted-foreground);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    <?= htmlspecialchars((string) ($r['nama_cabang'] ?: $r['branch_id']), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $r['post_title'], ENT_QUOTES, 'UTF-8') ?>
                  </div>
                </div>
                <div style="text-align:right;flex:none;">
                  <strong style="font-size:13.5px;"><?= fmtNum($lvk) ?></strong>
                  <div style="font-size:11px;color:var(--muted-foreground);">L+V+K</div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <section class="fy-card" style="padding:18px;overflow-x:auto;">
      <h2 style="margin:0 0 14px;font-size:16px;">📋 Detail Konten Campaign (<?= count($rows) ?> Konten)</h2>
      <?php if ($rows === []): ?>
        <p style="margin:0;color:var(--muted-foreground);font-size:13.5px;">Tidak ada konten campaign pada periode ini.</p>
      <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
          <thead>
            <tr style="text-align:left;border-bottom:1px solid var(--border);color:var(--muted-foreground);">
              <th style="padding:8px;">Tanggal</th>
              <th style="padding:8px;">Konten &amp; Cabang</th>
              <th style="padding:8px;">Sales</th>
              <th style="padding:8px;">L + V + K</th>
              <th style="padding:8px;">Leads</th>
              <th style="padding:8px;">Ads Spend</th>
              <th style="padding:8px;">CPE</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <?php
                $lvk = (int) $r['likes'] + (int) $r['views'] + (int) $r['comments'];
                $thumb = trim((string) ($r['thumbnail_url'] ?? ''));
              ?>
              <tr style="border-bottom:1px solid var(--border);">
                <td style="padding:10px 8px;white-space:nowrap;"><?= htmlspecialchars((string) $r['post_date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding:10px 8px;">
                  <div style="display:flex;align-items:center;gap:10px;">
                    <?php if ($thumb !== ''): ?>
                      <img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" alt="Thumb" style="width:36px;height:64px;border-radius:8px;object-fit:cover;flex:none;border:1px solid var(--border);">
                    <?php endif; ?>
                    <div>
                      <div style="font-weight:700;"><?= htmlspecialchars((string) $r['post_title'], ENT_QUOTES, 'UTF-8') ?></div>
                      <div style="font-size:11.5px;color:var(--muted-foreground);">
                        <?= htmlspecialchars((string) ($r['nama_cabang'] ?: $r['branch_id']), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $r['platform'], ENT_QUOTES, 'UTF-8') ?>
                        · <a href="<?= htmlspecialchars((string) $r['content_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Buka Konten ↗</a>
                      </div>
                    </div>
                  </div>
                </td>
                <td style="padding:10px 8px;"><?= htmlspecialchars((string) $r['sales_name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td style="padding:10px 8px;">
                  <strong><?= fmtNum($lvk) ?></strong>
                  <div style="font-size:11px;color:var(--muted-foreground);">👍 <?= fmtNum((int) $r['likes']) ?> · 👁 <?= fmtNum((int) $r['views']) ?> · 💬 <?= fmtNum((int) $r['comments']) ?></div>
                </td>
                <td style="padding:10px 8px;font-weight:700;"><?= fmtNum((int) $r['leads_count']) ?></td>
                <td style="padding:10px 8px;white-space:nowrap;"><?= fmtIdr((float) $r['ad_spend']) ?></td>
                <td style="padding:10px 8px;white-space:nowrap;"><strong><?= fmtIdr((float) $r['cpe']) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>

</body>
</html>
