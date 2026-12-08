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

        $stmt = $pdo->prepare('SELECT * FROM asset_share_links WHERE share_token = ? LIMIT 1');
        $stmt->execute([$token]);
        $link = $stmt->fetch();

        if (!$link) {
            $statusState = 'missing';
        } elseif ((int) ($link['is_revoked'] ?? 0) === 1) {
            $statusState = 'revoked';
        } elseif (!empty($link['expires_at']) && strtotime((string) $link['expires_at']) !== false && strtotime((string) $link['expires_at']) < time()) {
            $statusState = 'expired';
        } elseif ((int) ($link['has_password'] ?? 0) === 1) {
            $unlockedMap = $_SESSION['branchly_unlocked_shares'] ?? [];
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['share_password'])) {
                $rlKey = Security::clientIp() . '|' . $token;
                try {
                    Auth::verifyCsrfToken($_POST['_csrf'] ?? '');
                    Security::checkRateLimit('share_unlock', $rlKey, 6, 600);
                    $entered = (string) $_POST['share_password'];
                    if (password_verify($entered, (string) ($link['password_hash'] ?? ''))) {
                        Security::clearRateLimit('share_unlock', $rlKey);
                        $_SESSION['branchly_unlocked_shares'][$token] = true;
                        $unlockedMap[$token] = true;
                    } else {
                        Security::recordFailedAttempt('share_unlock', $rlKey, 6, 600, 900);
                        $pwError = 'Incorrect password. Please check with the sender and try again.';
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

$sharedAssets = [];
if ($statusState === 'valid' && $link && $pdo) {
    // Count view once per session
    if (empty($_SESSION['branchly_counted_shares'][$token])) {
        $upd = $pdo->prepare('UPDATE asset_share_links SET access_count = access_count + 1 WHERE id = ?');
        $upd->execute([(int) $link['id']]);
        $_SESSION['branchly_counted_shares'][$token] = true;
        $link['access_count'] = ((int) $link['access_count']) + 1;
    }

    $ids = json_decode((string) ($link['asset_ids_json'] ?? '[]'), true);
    $ids = is_array($ids) ? array_values(array_filter(array_map('intval', $ids), static fn(int $v): bool => $v > 0)) : [];

    if ($ids !== []) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $aStmt = $pdo->prepare("SELECT * FROM brand_assets WHERE id IN ({$placeholders}) ORDER BY id DESC");
        $aStmt->execute($ids);
        $sharedAssets = $aStmt->fetchAll();
    }

    // Handle direct asset file download
    if (isset($_GET['download'])) {
        $dlId = (int) $_GET['download'];
        $uploadsRootReal = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads');
        foreach ($sharedAssets as $asset) {
            if ((int) $asset['id'] === $dlId) {
                $fp = trim((string) ($asset['file_path'] ?? ''));
                if ($fp !== '' && !preg_match('#^https?://#i', $fp)) {
                    $absPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($fp, '/\\'));
                    $absReal = realpath($absPath);
                    if (
                        $absReal !== false
                        && $uploadsRootReal !== false
                        && str_starts_with(strtolower($absReal), strtolower($uploadsRootReal . DIRECTORY_SEPARATOR))
                        && is_file($absReal)
                    ) {
                        header('Content-Type: ' . ($asset['mime_type'] ?: 'application/octet-stream'));
                        header('Content-Disposition: attachment; filename="' . basename((string) $asset['file_name']) . '"');
                        header('Content-Length: ' . filesize($absReal));
                        readfile($absReal);
                        exit;
                    }
                }
                $remote = trim((string) ($asset['gdrive_download_link'] ?: $asset['gdrive_web_link'] ?: $fp));
                if ($remote !== '') {
                    $safeRemote = Security::sanitizeUrl($remote, false);
                    header('Location: ' . $safeRemote);
                    exit;
                }
            }
        }
    }
}

function formatShareBytes(int $bytes): string
{
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    }
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($link['title'] ?? 'Shared Assets', ENT_QUOTES, 'UTF-8') ?> — <?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css?v=8.0">
</head>
<body style="background:var(--background);color:var(--foreground);min-height:100dvh;padding:clamp(16px,3vw,36px);">

<div class="fy-root" style="min-height:auto;max-width:1160px;margin:0 auto;">
  <!-- Top Brand Header -->
  <header class="fy-card" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:22px;padding:18px 24px;">
    <div style="display:flex;align-items:center;gap:12px;">
      <?php if ($wsLogo !== ''): ?>
        <img src="<?= htmlspecialchars($wsLogo, ENT_QUOTES, 'UTF-8') ?>" alt="" style="width:42px;height:42px;border-radius:12px;object-fit:cover;">
      <?php else: ?>
        <div class="fy-logo-thumb" style="width:42px;height:42px;background:var(--fy-soft);">
          <?= htmlspecialchars(strtoupper(substr($wsName, 0, 2)), ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>
      <div>
        <strong style="font-size:18px;display:block;letter-spacing:-0.02em;"><?= htmlspecialchars($wsName, ENT_QUOTES, 'UTF-8') ?> — External Asset Portal</strong>
        <span style="font-size:12.5px;color:var(--muted-foreground);">Secure Brand &amp; Branch Asset Distribution</span>
      </div>
    </div>

    <?php if ($statusState === 'valid' && $link): ?>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <?php if (!empty($link['expires_at'])): ?>
          <span class="fy-tag" style="background:var(--fy-amber-bg);color:var(--fy-amber);">⏳ Expires: <?= htmlspecialchars((string) $link['expires_at'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php else: ?>
          <span class="fy-tag fy-tag-accent">♾️ Active Share Link</span>
        <?php endif; ?>
        <span class="fy-meta-chip"><?= count($sharedAssets) ?> Asset<?= count($sharedAssets) === 1 ? '' : 's' ?></span>
      </div>
    <?php endif; ?>
  </header>

  <?php if ($statusState === 'missing' || $statusState === 'revoked'): ?>
    <section class="fy-card" style="max-width:520px;margin:60px auto;text-align:center;padding:42px 28px;">
      <div style="font-size:42px;margin-bottom:10px;">🔗</div>
      <h1 style="margin:0 0 8px;font-size:24px;">Share Link Unavailable</h1>
      <p style="margin:0;color:var(--muted-foreground);font-size:14.5px;">This external asset link does not exist or has been revoked by the workspace administrator.</p>
    </section>

  <?php elseif ($statusState === 'expired'): ?>
    <section class="fy-card" style="max-width:520px;margin:60px auto;text-align:center;padding:42px 28px;">
      <div style="font-size:42px;margin-bottom:10px;">⌛</div>
      <h1 style="margin:0 0 8px;font-size:24px;">Share Link Expired</h1>
      <p style="margin:0;color:var(--muted-foreground);font-size:14.5px;">
        Access to <strong><?= htmlspecialchars((string) $link['title'], ENT_QUOTES, 'UTF-8') ?></strong> expired on
        <strong><?= htmlspecialchars((string) $link['expires_at'], ENT_QUOTES, 'UTF-8') ?></strong>. Please request a fresh link from the brand team.
      </p>
    </section>

  <?php elseif ($statusState === 'locked'): ?>
    <section class="fy-card" style="max-width:440px;margin:56px auto;padding:32px 28px;">
      <div style="text-align:center;margin-bottom:20px;">
        <div style="width:52px;height:52px;border-radius:16px;background:var(--fy-soft);color:var(--fy-text);display:grid;place-items:center;font-size:24px;margin:0 auto 12px;">🔒</div>
        <h1 style="margin:0;font-size:22px;">Password Protected Assets</h1>
        <p style="margin:6px 0 0;font-size:13.5px;color:var(--muted-foreground);">
          Enter the password to view &amp; download <strong><?= htmlspecialchars((string) $link['title'], ENT_QUOTES, 'UTF-8') ?></strong>.
        </p>
      </div>

      <?php if ($pwError !== ''): ?>
        <div style="margin-bottom:14px;padding:10px 12px;border-radius:12px;background:var(--fy-rose-bg);color:var(--fy-rose);font-size:13px;font-weight:600;">
          <?= htmlspecialchars($pwError, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form method="post" style="display:grid;gap:12px;">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="password" name="share_password" class="fy-input" placeholder="Enter share password..." required autofocus>
        <button type="submit" class="fy-btn-pill fy-primary" style="width:100%;justify-content:center;">Unlock Assets →</button>
      </form>
    </section>

  <?php else: ?>
    <div style="margin-bottom:20px;">
      <h1 style="margin:0;font-size:28px;letter-spacing:-0.03em;"><?= htmlspecialchars((string) $link['title'], ENT_QUOTES, 'UTF-8') ?></h1>
      <p style="margin:5px 0 0;font-size:14px;color:var(--muted-foreground);">
        Shared by <?= htmlspecialchars((string) ($link['created_by'] ?: $wsName), ENT_QUOTES, 'UTF-8') ?> · Click any file below to view or download high-resolution originals.
      </p>
    </div>

    <?php if ($sharedAssets === []): ?>
      <div class="fy-card" style="padding:40px;text-align:center;color:var(--fy-faint);">No assets remain in this collection.</div>
    <?php else: ?>
      <div class="fy-entity-grid">
        <?php foreach ($sharedAssets as $a):
            $thumb = trim((string) ($a['thumbnail_url'] ?: $a['file_path']));
            $isImg = strtolower((string) $a['asset_type']) === 'image' || preg_match('/\.(jpg|jpeg|png|webp|gif|svg)(\?|$)/i', $thumb);
        ?>
          <article class="fy-card" style="display:flex;flex-direction:column;gap:12px;padding:16px;">
            <div style="height:190px;border-radius:16px;background:var(--muted);overflow:hidden;position:relative;display:grid;place-items:center;">
              <?php if ($thumb !== '' && ($isImg || str_starts_with($thumb, 'http'))): ?>
                <img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $a['title'], ENT_QUOTES, 'UTF-8') ?>" style="width:100%;height:100%;object-fit:cover;">
              <?php else: ?>
                <span style="font-size:38px;">📁</span>
              <?php endif; ?>
              <span class="fy-tag fy-tag-accent" style="position:absolute;top:10px;left:10px;backdrop-filter:blur(8px);">
                <?= htmlspecialchars((string) $a['asset_type'], ENT_QUOTES, 'UTF-8') ?>
              </span>
            </div>

            <div>
              <strong style="font-size:16px;display:block;"><?= htmlspecialchars((string) $a['title'], ENT_QUOTES, 'UTF-8') ?></strong>
              <span style="font-size:12px;color:var(--fy-faint);">
                <?= htmlspecialchars((string) $a['file_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(formatShareBytes((int) $a['file_size']), ENT_QUOTES, 'UTF-8') ?>
              </span>
            </div>

            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <span class="fy-meta-chip">🏷️ <?= htmlspecialchars((string) $a['brand'], ENT_QUOTES, 'UTF-8') ?></span>
              <?php if (!empty($a['branch_id'])): ?>
                <span class="fy-meta-chip">🏢 <?= htmlspecialchars((string) $a['branch_id'], ENT_QUOTES, 'UTF-8') ?></span>
              <?php endif; ?>
            </div>

            <?php if (!empty($a['description'])): ?>
              <p style="margin:0;font-size:13px;color:var(--muted-foreground);"><?= htmlspecialchars((string) $a['description'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div style="margin-top:auto;padding-top:10px;border-top:1px solid var(--border);display:flex;gap:8px;flex-wrap:wrap;">
              <a href="share.php?t=<?= urlencode($token) ?>&amp;download=<?= (int) $a['id'] ?>" class="fy-btn-sm fy-primary" style="flex:1;justify-content:center;text-decoration:none;height:36px;">
                ⬇️ Download Asset
              </a>
              <?php if (!empty($a['gdrive_web_link'])): ?>
                <a href="<?= htmlspecialchars((string) $a['gdrive_web_link'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="fy-btn-sm fy-ghost" style="text-decoration:none;height:36px;">
                  ☁️ Drive ↗
                </a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

</body>
</html>
