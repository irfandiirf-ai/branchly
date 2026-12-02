<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Env.php';
require_once __DIR__ . '/app/MasterDatabase.php';
require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/TenantManager.php';
require_once __DIR__ . '/app/SocialPublishService.php';

use App\Database;
use App\MasterDatabase;
use App\SocialPublishService;
use App\TenantManager;

$master = MasterDatabase::connection();

if (PHP_SAPI !== 'cli') {
    $expectedKey = MasterDatabase::getSetting('CRON_SECRET', '');
    $providedKey = trim((string) ($_GET['key'] ?? $_SERVER['HTTP_X_CRON_KEY'] ?? ''));
    if ($expectedKey === '' || !hash_equals($expectedKey, $providedKey)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'Invalid cron secret key.']);
        exit;
    }
    header('Content-Type: application/json; charset=UTF-8');
}

$now = date('Y-m-d H:i:s');
$tenants = $master->query("SELECT * FROM tenants WHERE LOWER(status) = 'active' ORDER BY id ASC")->fetchAll();

$tenantsChecked = 0;
$postsPublished = 0;
$errors = [];

foreach ($tenants as $tenant) {
    try {
        TenantManager::assertTenantLicenseValid($tenant);
    } catch (Throwable $e) {
        continue; // Skip expired tenants
    }

    $tenantsChecked++;
    $code = (string) $tenant['tenant_code'];

    try {
        Database::setTenant($code, (string) $tenant['db_name'], true);
        $pdo = Database::connection();

        $dueStmt = $pdo->prepare("SELECT * FROM scheduled_posts WHERE status = 'Scheduled' AND scheduled_at <= ? ORDER BY scheduled_at ASC LIMIT 10");
        $dueStmt->execute([$now]);
        $dueRows = $dueStmt->fetchAll();

        if ($dueRows === []) {
            continue;
        }

        $branchRows = $pdo->query('SELECT * FROM master_cabang ORDER BY branch_id ASC')->fetchAll();
        $branchesMap = [];
        foreach ($branchRows as $b) {
            $branchesMap[strtoupper((string) $b['branch_id'])] = $b;
        }

        foreach ($dueRows as $row) {
            $branch = $branchesMap[strtoupper((string) $row['branch_id'])] ?? [];
            $published = SocialPublishService::publishPost($pdo, $row, $branch);
            if (($published['status'] ?? '') === 'Published') {
                $postsPublished++;
                // Sync to content_insights if linked
                $contentId = (int) ($published['content_id'] ?? 0);
                $platforms = json_decode((string) ($published['platforms_json'] ?? '[]'), true);
                $platforms = is_array($platforms) ? $platforms : [];
                $urls = json_decode((string) ($published['external_urls_json'] ?? '{}'), true);
                $urls = is_array($urls) ? $urls : [];
                $postDate = substr((string) (($published['published_at'] ?? '') ?: $now), 0, 10);

                $exists = $pdo->prepare('SELECT COUNT(*) FROM content_insights WHERE content_id = ? AND platform = ? AND post_date = ?');
                $ins = $pdo->prepare("
                    INSERT INTO content_insights
                    (content_id, post_date, branch_id, brand, platform, post_title, pillar_konten, funnel_stage, post_url, views, reach, likes, comments, shares, saves, link_clicks, leads_count, spk_count, engagement_rate, conversion_rate, notes, source_mode, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, 'Product Showcase', 'TOFU (Awareness)', ?, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, 'Auto-Post', ?, ?)
                ");
                foreach ($platforms as $plat) {
                    if (!in_array($plat, ['Instagram', 'TikTok'], true)) {
                        continue;
                    }
                    $exists->execute([$contentId, $plat, $postDate]);
                    if ((int) $exists->fetchColumn() === 0) {
                        $ins->execute([
                            $contentId,
                            $postDate,
                            $published['branch_id'],
                            $published['brand'],
                            $plat,
                            $published['post_title'],
                            (string) ($urls[strtolower($plat)] ?? ''),
                            'Auto-Post #' . $published['id'] . ' published via multi-tenant cron.',
                            $now,
                            $now,
                        ]);
                    }
                }
            }
        }
    } catch (Throwable $err) {
        $errors[] = "{$code}: " . $err->getMessage();
    } finally {
        Database::resetConnection();
    }
}

echo json_encode([
    'ok' => true,
    'ran_at' => $now,
    'tenants_checked' => $tenantsChecked,
    'posts_published' => $postsPublished,
    'errors' => $errors,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . PHP_EOL;
