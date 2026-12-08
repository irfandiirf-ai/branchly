<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Env.php';
require_once __DIR__ . '/app/MasterDatabase.php';
require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Mailer.php';
require_once __DIR__ . '/app/TenantManager.php';
require_once __DIR__ . '/app/GeminiService.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Security.php';
require_once __DIR__ . '/app/GoogleDriveService.php';
require_once __DIR__ . '/app/SocialPublishService.php';

use App\Auth;
use App\Database;
use App\GeminiService;
use App\GoogleDriveService;
use App\MasterDatabase;
use App\Security;
use App\SocialPublishService;
use App\TenantManager;

Security::sendHeaders();
Auth::startSession();

$action = trim((string) ($_GET['action'] ?? 'bootstrap'));

// ---------------------------------------------------------------------------
// AUTHENTICATION GATE — every action except sign-in / activation endpoints requires a session
// ---------------------------------------------------------------------------
$publicActions = [
    'auth_login',
    'auth_register',
    'auth_sso',
    'auth_status',
    'auth_logout',
    'auth_forgot_password',
    'auth_reset_password',
    'license_check',
    'license_activate',
    'license_renew_by_login',
];
if (!in_array($action, $publicActions, true) && !Auth::isLoggedIn()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'ok' => false,
        'auth_required' => true,
        'error' => 'Your session has expired. Please sign in again.',
    ]);
    exit;
}

// Direct CSV download for Content Hub
if ($action === 'export_csv') {
    try {
        TenantManager::bootSessionTenant();
        $pdo = Database::connection();
        $ws = Database::getWorkspaceProfile();
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', $ws['workspace_name'] ?: 'Branchly') ?: 'Branchly';

        $rows = $pdo->query("
            SELECT
                c.id,
                c.tanggal_tayang,
                c.branch_id,
                m.brand,
                m.nama_cabang,
                c.judul_konten,
                c.pillar_konten,
                c.funnel_stage,
                c.custom_hashtags,
                c.sumber_konten,
                c.poin_utama_materi,
                c.tujuan_cta,
                c.utm_link_otomatis,
                c.output_ig_caption,
                c.output_tiktok_script,
                c.status,
                c.model_used,
                c.updated_at
            FROM content_generator c
            LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
            ORDER BY c.tanggal_tayang DESC, c.id DESC
        ")->fetchAll();

        $filename = $slug . '_Content_Export_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID', 'Publish_Date', 'Branch_Code', 'Brand', 'Branch_Name',
                'Content_Title', 'Content_Pillar', 'Funnel_Stage', 'Hashtags',
                'Source_URL', 'Brief_Key_Points', 'Target_CTA', 'Auto_UTM_Link',
                'Output_IG_Caption', 'Output_TikTok_Script', 'Status', 'AI_Model', 'Updated_At',
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['id'],
                    $r['tanggal_tayang'],
                    $r['branch_id'],
                    $r['brand'] ?? '',
                    $r['nama_cabang'] ?? '',
                    $r['judul_konten'] ?? '',
                    $r['pillar_konten'] ?? '',
                    $r['funnel_stage'] ?? '',
                    $r['custom_hashtags'] ?? '',
                    $r['sumber_konten'],
                    $r['poin_utama_materi'],
                    $r['tujuan_cta'],
                    $r['utm_link_otomatis'],
                    $r['output_ig_caption'],
                    $r['output_tiktok_script'],
                    $r['status'],
                    $r['model_used'],
                    $r['updated_at'],
                ]);
            }
            fclose($out);
        }
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Failed to export CSV: ' . $e->getMessage();
        exit;
    }
}

// Direct CSV download for Monthly Insights
if ($action === 'export_insights_csv') {
    try {
        TenantManager::bootSessionTenant();
        $pdo = Database::connection();
        $ws = Database::getWorkspaceProfile();
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', $ws['workspace_name'] ?: 'Branchly') ?: 'Branchly';
        $month = preg_replace('/[^0-9\-]/', '', (string) ($_GET['month'] ?? date('Y-m'))) ?: date('Y-m');

        $stmt = $pdo->prepare('SELECT * FROM content_insights WHERE SUBSTR(post_date, 1, 7) = ? ORDER BY post_date ASC, id ASC');
        $stmt->execute([$month]);
        $rows = $stmt->fetchAll();

        $filename = "{$slug}_Insights_{$month}.csv";
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID', 'Post_Date', 'Platform', 'Branch_Code', 'Brand', 'Post_Title',
                'Content_Pillar', 'Funnel_Stage', 'Views', 'Reach', 'Likes',
                'Comments', 'Shares', 'Saves', 'Link_Clicks', 'Leads', 'SPK', 'Conversion_Rate_Pct',
                'Engagement_Rate_Pct', 'Linked_Brief_ID', 'Source_Mode', 'Notes',
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['id'], $r['post_date'], $r['platform'], $r['branch_id'], $r['brand'], $r['post_title'],
                    $r['pillar_konten'], $r['funnel_stage'], $r['views'], $r['reach'], $r['likes'],
                    $r['comments'], $r['shares'], $r['saves'], $r['link_clicks'], $r['leads_count'] ?? 0, $r['spk_count'] ?? 0,
                    $r['conversion_rate'] ?? 0, $r['engagement_rate'], $r['content_id'] ?? 0, $r['source_mode'], $r['notes'],
                ]);
            }
            fclose($out);
        }
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Failed to export Insights CSV: ' . $e->getMessage();
        exit;
    }
}

// Direct CSV download for Campaign Performance
if ($action === 'export_campaigns_csv') {
    try {
        TenantManager::bootSessionTenant();
        $pdo = Database::connection();
        $ws = Database::getWorkspaceProfile();
        $slug = preg_replace('/[^A-Za-z0-9_-]/', '_', $ws['workspace_name'] ?: 'Branchly') ?: 'Branchly';
        $month = preg_replace('/[^0-9\-]/', '', (string) ($_GET['month'] ?? date('Y-m'))) ?: date('Y-m');

        $stmt = $pdo->prepare('
            SELECT c.*, m.brand AS branch_brand, m.nama_cabang
            FROM campaign_contents c
            LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
            WHERE SUBSTR(c.post_date, 1, 7) = ?
            ORDER BY c.post_date DESC, c.id DESC
        ');
        $stmt->execute([$month]);
        $rows = $stmt->fetchAll();

        $filename = "{$slug}_Campaign_{$month}.csv";
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'wb');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID', 'Date', 'Branch_Code', 'Brand', 'Branch_Name', 'Platform', 'Sales_Name', 'Title', 'Content_URL',
                'Thumbnail_URL', 'Likes', 'Views', 'Comments', 'Total_L_V_K',
                'Leads', 'Ad_Spend', 'CPE', 'Notes',
            ]);
            foreach ($rows as $r) {
                $totalLvk = (int) $r['likes'] + (int) $r['views'] + (int) $r['comments'];
                fputcsv($out, [
                    $r['id'], $r['post_date'], $r['branch_id'] ?? '', $r['branch_brand'] ?? '', $r['nama_cabang'] ?? '',
                    $r['platform'], $r['sales_name'],
                    $r['post_title'], $r['content_url'], $r['thumbnail_url'],
                    $r['likes'], $r['views'], $r['comments'], $totalLvk,
                    $r['leads_count'], $r['ad_spend'], $r['cpe'], $r['notes'] ?? '',
                ]);
            }
            fclose($out);
        }
        exit;
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Failed to export Campaign CSV: ' . $e->getMessage();
        exit;
    }
}

header('Content-Type: application/json; charset=UTF-8');

/**
 * @return array<string, mixed>
 */
function readJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

/**
 * @param array<string, mixed> $payload
 */
function respondJson(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function maskApiKey(string $key): string
{
    $k = trim($key);
    if ($k === '') {
        return '';
    }
    if (strlen($k) <= 10) {
        return str_repeat('•', strlen($k));
    }
    return substr($k, 0, 6) . '••••••••' . substr($k, -4);
}

/**
 * @param array<int, string> $allowedRoles
 */
function requireRole(PDO $pdo, array $allowedRoles): void
{
    $user = Database::getActiveUser($pdo);
    $role = (string) ($user['role'] ?? 'Viewer');
    if (!in_array($role, $allowedRoles, true)) {
        throw new RuntimeException(
            "Access denied: your current role ({$role}) does not have permission for this action."
        );
    }
}

function currentUserName(PDO $pdo): string
{
    $u = Database::getActiveUser($pdo);
    return (string) ($u['full_name'] ?? 'System');
}

function auditLog(PDO $pdo, string $action, string $entityType, string $entityId = '', string $summary = ''): void
{
    $u = Database::getActiveUser($pdo);
    Database::logWorkspaceAudit($pdo, $u, $action, $entityType, $entityId, $summary, Security::clientIp());
}

function resolveShareExpiry(string $expiryPreset, string $customRaw = ''): string
{
    if ($expiryPreset === '1h') {
        return date('Y-m-d H:i:s', strtotime('+1 hour'));
    }
    if ($expiryPreset === '24h') {
        return date('Y-m-d H:i:s', strtotime('+24 hours'));
    }
    if ($expiryPreset === '7d') {
        return date('Y-m-d H:i:s', strtotime('+7 days'));
    }
    if ($expiryPreset === '30d') {
        return date('Y-m-d H:i:s', strtotime('+30 days'));
    }
    if ($expiryPreset === 'custom') {
        $rawExp = trim($customRaw);
        if ($rawExp === '' || strtotime($rawExp) === false) {
            throw new RuntimeException('Please pick a valid custom expiration date & time.');
        }
        return date('Y-m-d H:i:s', strtotime($rawExp));
    }
    return '';
}

function appBaseUrl(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/api.php'))), '/');
    return $scheme . '://' . $host . $dir;
}

/**
 * After an Auto-Post is published, create zero-metric Insight rows per platform linked to the same brief,
 * so the Published Posts Breakdown is always connected to its brief and ready for metric updates.
 *
 * @param array<string, mixed> $post
 */
function syncPublishedPostToInsights(PDO $pdo, array $post): void
{
    if (($post['status'] ?? '') !== 'Published') {
        return;
    }
    $contentId = (int) ($post['content_id'] ?? 0);
    $brief = null;
    if ($contentId > 0) {
        $bStmt = $pdo->prepare('SELECT * FROM content_generator WHERE id = ? LIMIT 1');
        $bStmt->execute([$contentId]);
        $brief = $bStmt->fetch() ?: null;
    }

    $platforms = json_decode((string) ($post['platforms_json'] ?? '[]'), true);
    $platforms = is_array($platforms) ? $platforms : [];
    $urls = json_decode((string) ($post['external_urls_json'] ?? '{}'), true);
    $urls = is_array($urls) ? $urls : [];
    $postDate = substr((string) (($post['published_at'] ?? '') ?: date('Y-m-d H:i:s')), 0, 10);
    $now = date('Y-m-d H:i:s');

    $exists = $pdo->prepare('SELECT COUNT(*) FROM content_insights WHERE content_id = ? AND platform = ? AND post_date = ?');
    $ins = $pdo->prepare("
        INSERT INTO content_insights
        (content_id, post_date, branch_id, brand, platform, post_title, pillar_konten, funnel_stage, post_url, views, reach, likes, comments, shares, saves, link_clicks, leads_count, spk_count, engagement_rate, conversion_rate, notes, source_mode, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, ?, 'Auto-Post', ?, ?)
    ");

    foreach ($platforms as $plat) {
        if (!in_array($plat, ['Instagram', 'TikTok'], true)) {
            continue;
        }
        $exists->execute([$contentId, $plat, $postDate]);
        if ((int) $exists->fetchColumn() > 0) {
            continue;
        }
        $ins->execute([
            $contentId,
            $postDate,
            $post['branch_id'],
            $post['brand'],
            $plat,
            $brief['judul_konten'] ?? $post['post_title'],
            $brief['pillar_konten'] ?? 'Product Showcase',
            $brief['funnel_stage'] ?? 'TOFU (Awareness)',
            (string) ($urls[strtolower($plat)] ?? ''),
            'Auto-Post #' . $post['id'] . ' published — update metrics, leads & SPK when available.',
            $now,
            $now,
        ]);
    }
}

/**
 * @param array<string, array<string, mixed>> $branchesMap
 */
function runDueScheduledPosts(PDO $pdo, array $branchesMap): int
{
    $stmt = $pdo->prepare("SELECT * FROM scheduled_posts WHERE status = 'Scheduled' AND scheduled_at <= ? ORDER BY scheduled_at ASC LIMIT 10");
    $stmt->execute([date('Y-m-d H:i:s')]);
    $count = 0;
    foreach ($stmt->fetchAll() as $row) {
        $branch = $branchesMap[strtoupper((string) $row['branch_id'])] ?? [];
        $published = SocialPublishService::publishPost($pdo, $row, $branch);
        syncPublishedPostToInsights($pdo, $published);
        $count++;
    }
    return $count;
}

/**
 * @return array<string, array<string, mixed>>
 */
function fetchBranchesMap(PDO $pdo): array
{
    $rows = $pdo->query('SELECT * FROM master_cabang ORDER BY branch_id ASC')->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $map[strtoupper((string) $r['branch_id'])] = $r;
    }
    return $map;
}

/**
 * @return array<string, array<string, mixed>>
 */
function fetchGuidelinesMap(PDO $pdo): array
{
    $rows = $pdo->query('SELECT * FROM brand_guidelines ORDER BY id ASC')->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $map[strtoupper(trim((string) $r['brand']))] = $r;
    }
    return $map;
}

/**
 * @param array<string, array<string, mixed>> $branchesMap
 * @param array<string, array<string, mixed>> $guidelinesMap
 * @param array<string, string> $workspace
 * @return array<string, mixed>
 */
function processSingleContentItem(
    PDO $pdo,
    int $id,
    array $branchesMap,
    array $guidelinesMap,
    array $workspace,
    string $apiKey,
    string $model
): array {
    $stmt = $pdo->prepare('SELECT * FROM content_generator WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        throw new RuntimeException('Content item #' . $id . ' was not found.');
    }

    $branchId = strtoupper(trim((string) $row['branch_id']));
    if (!isset($branchesMap[$branchId])) {
        throw new RuntimeException('Branch "' . $branchId . '" does not exist in Branches.');
    }
    $branch = $branchesMap[$branchId];

    $utmLink = trim((string) ($row['utm_link_otomatis'] ?? ''));
    if ($utmLink === '') {
        $utmLink = Database::buildUtmLink((string) $branch['url_landing_page'], $branchId, $workspace['default_domain'] ?? null);
        $row['utm_link_otomatis'] = $utmLink;
    }

    try {
        $ai = GeminiService::generateSocialContent($row, $branch, $guidelinesMap, $workspace, $apiKey, $model);
        $now = date('Y-m-d H:i:s');

        $upd = $pdo->prepare("
            UPDATE content_generator
            SET utm_link_otomatis = ?,
                output_ig_caption = ?,
                output_tiktok_script = ?,
                status = 'Draft',
                model_used = ?,
                error_message = '',
                updated_at = ?
            WHERE id = ?
        ");
        $upd->execute([
            $utmLink,
            $ai['ig_caption'],
            $ai['tiktok_script'],
            $ai['model_used'],
            $now,
            $id,
        ]);

        $refresh = $pdo->prepare("
            SELECT c.*, m.brand AS branch_brand, m.nama_cabang, m.kota, m.ig_handle, m.tiktok_handle, m.logo_url AS branch_logo_url
            FROM content_generator c
            LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
            WHERE c.id = ?
        ");
        $refresh->execute([$id]);

        return [
            'success' => true,
            'item' => $refresh->fetch(),
            'resolved_brand' => $ai['resolved_brand'],
        ];
    } catch (Throwable $err) {
        $now = date('Y-m-d H:i:s');
        $errStmt = $pdo->prepare('UPDATE content_generator SET error_message = ?, updated_at = ? WHERE id = ?');
        $errStmt->execute([$err->getMessage(), $now, $id]);
        throw $err;
    }
}

try {
    $input = readJsonInput();

    // Public actions run before any tenant DB connection is opened
    if (in_array($action, $publicActions, true)) {
        switch ($action) {
            case 'auth_status': {
                respondJson([
                    'ok' => true,
                    'logged_in' => Auth::isLoggedIn(),
                    'tenant_code' => Auth::loggedInTenantCode(),
                ]);
            }

            case 'auth_logout': {
                Auth::logout();
                respondJson(['ok' => true, 'message' => 'Signed out.']);
            }

            case 'license_check': {
                $rlKey = Security::clientIp();
                Security::checkRateLimit('license_check', $rlKey, 12, 600);
                try {
                    $serial = (string) ($input['serial_key'] ?? $_GET['serial_key'] ?? '');
                    $res = TenantManager::checkSerialKey($serial);
                    Security::clearRateLimit('license_check', $rlKey);
                    respondJson(array_merge(['ok' => true], $res));
                } catch (Throwable $e) {
                    Security::recordFailedAttempt('license_check', $rlKey, 12, 600, 900);
                    throw $e;
                }
            }

            case 'license_activate': {
                $res = TenantManager::activateSerial($input);
                Auth::loginTenantUser((int) $res['user']['id'], $res['tenant']);
                MasterDatabase::touchTenantLastLogin((int) $res['tenant']['id']);
                respondJson([
                    'ok' => true,
                    'message' => 'Workspace berhasil diaktivasi! Mengarahkan ke dashboard...',
                    'user' => $res['user'],
                    'license' => $res['license'],
                ]);
            }

            case 'auth_login': {
                $email = strtolower(trim((string) ($input['email'] ?? '')));
                $password = (string) ($input['password'] ?? '');
                if ($email === '' || $password === '') {
                    throw new RuntimeException('Please enter both your email address and password.');
                }

                $rlKey = Security::clientIp() . '|' . $email;
                Security::checkRateLimit('auth_login', $rlKey, 5, 600);

                try {
                    $tenant = MasterDatabase::findTenantByEmail($email);
                    if (!$tenant) {
                        throw new RuntimeException('Invalid email address or password.');
                    }

                    TenantManager::assertTenantLicenseValid($tenant);
                    Database::setTenant((string) $tenant['tenant_code'], (string) $tenant['db_name'], true);
                    $tenantPdo = Database::connection();

                    $user = Auth::attempt($tenantPdo, $email, $password, $tenant);
                    Security::clearRateLimit('auth_login', $rlKey);
                    MasterDatabase::touchTenantLastLogin((int) $tenant['id']);

                    respondJson([
                        'ok' => true,
                        'message' => 'Welcome back, ' . $user['full_name'] . '!',
                        'user' => $user,
                        'license' => TenantManager::buildLicenseSummary($tenant),
                    ]);
                } catch (Throwable $e) {
                    Security::recordFailedAttempt('auth_login', $rlKey, 5, 600, 900);
                    throw $e;
                }
            }

            case 'auth_register': {
                throw new RuntimeException(
                    'Pendaftaran mandiri dinonaktifkan. Pelanggan baru dapat mengaktivasi workspace dengan Serial Number melalui halaman Aktivasi, atau hubungi Super Admin workspace Anda.'
                );
            }

            case 'auth_sso': {
                $provider = trim((string) ($input['provider'] ?? 'Google'));
                throw new RuntimeException(
                    "{$provider} single sign-on is not configured for this workspace yet. Please sign in with your email and password."
                );
            }

            case 'auth_forgot_password': {
                $rlKey = Security::clientIp();
                Security::checkRateLimit('forgot_pw', $rlKey, 5, 600);
                Security::recordFailedAttempt('forgot_pw', $rlKey, 5, 600, 900);

                $email = strtolower(trim((string) ($input['email'] ?? '')));
                TenantManager::createPasswordResetRequest($email, appBaseUrl());
                respondJson([
                    'ok' => true,
                    'message' => 'Jika email terdaftar dan workspace aktif, link reset password telah dibuat & dikirim (berlaku 30 menit). Jika server belum memiliki SMTP, hubungi Owner untuk mendapatkan link reset.',
                ]);
            }

            case 'auth_reset_password': {
                $token = (string) ($input['token'] ?? '');
                $newPw = (string) ($input['new_password'] ?? '');
                TenantManager::completePasswordReset($token, $newPw);
                respondJson([
                    'ok' => true,
                    'message' => 'Password berhasil diperbarui! Silakan masuk dengan password baru Anda.',
                ]);
            }

            case 'license_renew_by_login': {
                $email = strtolower(trim((string) ($input['email'] ?? '')));
                $password = (string) ($input['password'] ?? '');
                $serial = (string) ($input['serial_key'] ?? '');
                if ($email === '' || $password === '' || trim($serial) === '') {
                    throw new RuntimeException('Email, password, dan Serial Number baru wajib diisi.');
                }

                $rlKey = Security::clientIp() . '|' . $email;
                Security::checkRateLimit('license_renew', $rlKey, 5, 600);

                try {
                    $tenant = MasterDatabase::findTenantByEmail($email);
                    if (!$tenant) {
                        throw new RuntimeException('Email atau password tidak valid.');
                    }
                    if (strtolower((string) ($tenant['status'] ?? 'active')) === 'suspended') {
                        throw new RuntimeException('Workspace Anda sedang disuspend. Hubungi Owner layanan.');
                    }

                    Database::setTenant((string) $tenant['tenant_code'], (string) $tenant['db_name'], true);
                    $tenantPdo = Database::connection();
                    $user = Auth::attempt($tenantPdo, $email, $password, null);

                    $res = TenantManager::redeemRenewalSerial((int) $tenant['id'], $serial, $email);
                    Security::clearRateLimit('license_renew', $rlKey);
                    Auth::loginTenantUser((int) $user['id'], $res['tenant']);
                    MasterDatabase::touchTenantLastLogin((int) $res['tenant']['id']);

                    respondJson([
                        'ok' => true,
                        'message' => 'Lisensi workspace berhasil diperpanjang! Mengarahkan ke dashboard...',
                        'user' => $user,
                        'license' => $res['license'],
                    ]);
                } catch (Throwable $e) {
                    Security::recordFailedAttempt('license_renew', $rlKey, 5, 600, 900);
                    throw $e;
                }
            }
        }
    }

    try {
        $activeTenant = TenantManager::bootSessionTenant();
    } catch (\PDOException $dbErr) {
        respondJson([
            'ok' => false,
            'error' => 'Database sementara sibuk. Silakan coba lagi.',
        ], 503);
    } catch (Throwable $licenseErr) {
        Auth::logout();
        respondJson([
            'ok' => false,
            'auth_required' => true,
            'license_blocked' => true,
            'error' => $licenseErr->getMessage(),
        ], 403);
    }

    $pdo = Database::connection();

    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
        $csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['_csrf'] ?? $_POST['_csrf'] ?? '');
        Auth::verifyCsrfToken($csrfHeader);
    }

    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    switch ($action) {
        case 'bootstrap': {
            // Auto-execute any due scheduled posts on each dashboard load (lightweight cron fallback)
            try {
                runDueScheduledPosts($pdo, fetchBranchesMap($pdo));
            } catch (Throwable $cronErr) {
                // non-fatal
            }

            $branches = $pdo->query('SELECT * FROM master_cabang ORDER BY branch_id ASC')->fetchAll();
            foreach ($branches as &$br) {
                $br['has_ig_token'] = trim((string) ($br['ig_access_token'] ?? '')) !== '';
                $br['has_tiktok_token'] = trim((string) ($br['tiktok_access_token'] ?? '')) !== '';
                unset($br['ig_access_token'], $br['tiktok_access_token']);
            }
            unset($br);
            $guidelines = $pdo->query('SELECT * FROM brand_guidelines ORDER BY id ASC')->fetchAll();
            $users = $pdo->query('SELECT id, full_name, email, job_title, photo_url, role, status, created_at FROM users ORDER BY id ASC')->fetchAll();
            $contents = $pdo->query("
                SELECT c.*, m.brand AS branch_brand, m.nama_cabang, m.kota, m.ig_handle, m.tiktok_handle, m.logo_url AS branch_logo_url
                FROM content_generator c
                LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
                ORDER BY c.id DESC
            ")->fetchAll();
            $insights = $pdo->query('
                SELECT i.*, c.judul_konten AS brief_title, c.status AS brief_status, c.tanggal_tayang AS brief_date
                FROM content_insights i
                LEFT JOIN content_generator c ON c.id = i.content_id
                ORDER BY i.post_date ASC, i.id ASC
            ')->fetchAll();
            $audits = $pdo->query('SELECT * FROM website_audit_log ORDER BY id DESC')->fetchAll();
            $assets = $pdo->query('SELECT * FROM brand_assets ORDER BY id DESC')->fetchAll();
            $shareLinks = $pdo->query('SELECT id, share_token, title, asset_ids_json, has_password, expires_at, access_count, is_revoked, created_by, created_at FROM asset_share_links ORDER BY id DESC')->fetchAll();
            $scheduledPosts = $pdo->query('
                SELECT p.*, c.judul_konten AS brief_title, c.status AS brief_status
                FROM scheduled_posts p
                LEFT JOIN content_generator c ON c.id = p.content_id
                ORDER BY p.scheduled_at DESC, p.id DESC
            ')->fetchAll();
            $campaigns = $pdo->query('
                SELECT c.*, m.brand AS branch_brand, m.nama_cabang, m.kota
                FROM campaign_contents c
                LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
                ORDER BY c.post_date DESC, c.id DESC
            ')->fetchAll();
            $campaignShareLinks = $pdo->query('
                SELECT id, share_token, title, month_key, branch_id, brand, has_password, expires_at, is_revoked, access_count, created_by, created_at
                FROM campaign_share_links
                ORDER BY id DESC
            ')->fetchAll();

            $apiKey = Database::getSetting('GEMINI_API_KEY', '');
            $model = Database::getSetting('GEMINI_MODEL', GeminiService::DEFAULT_MODEL);
            $gdrive = GoogleDriveService::getStatus();
            $social = SocialPublishService::getIntegrationStatus();

            respondJson([
                'ok' => true,
                'workspace' => Database::getWorkspaceProfile(),
                'license' => TenantManager::buildLicenseSummary($activeTenant, $pdo),
                'active_user' => Database::getActiveUser($pdo),
                'users' => $users,
                'branches' => $branches,
                'guidelines' => $guidelines,
                'contents' => $contents,
                'insights' => $insights,
                'audits' => $audits,
                'assets' => $assets,
                'share_links' => $shareLinks,
                'scheduled_posts' => $scheduledPosts,
                'campaigns' => $campaigns,
                'campaign_share_links' => $campaignShareLinks,
                'share_base_url' => appBaseUrl() . '/share.php?t=',
                'campaign_report_base_url' => appBaseUrl() . '/campaign_report.php?t=',
                'integrations' => [
                    'gdrive' => $gdrive,
                    'social' => $social,
                    'gdrive_folder_id' => Database::getSetting('GDRIVE_FOLDER_ID', ''),
                    'gdrive_client_id' => Database::getSetting('GDRIVE_CLIENT_ID', ''),
                    'has_gdrive_sa' => trim(Database::getSetting('GDRIVE_SERVICE_ACCOUNT_JSON', '')) !== '',
                    'has_gdrive_refresh' => trim(Database::getSetting('GDRIVE_REFRESH_TOKEN', '')) !== '',
                    'has_gdrive_access' => trim(Database::getSetting('GDRIVE_ACCESS_TOKEN', '')) !== '',
                    'ig_business_id' => Database::getSetting('IG_BUSINESS_ID', ''),
                    'has_ig_token' => trim(Database::getSetting('IG_ACCESS_TOKEN', '')) !== '',
                    'has_tiktok_token' => trim(Database::getSetting('TIKTOK_ACCESS_TOKEN', '')) !== '',
                    'autopost_webhook_url' => Database::getSetting('AUTOPOST_WEBHOOK_URL', ''),
                ],
                'settings' => [
                    'has_api_key' => trim($apiKey) !== '',
                    'masked_api_key' => maskApiKey($apiKey),
                    'gemini_model' => $model !== '' ? $model : GeminiService::DEFAULT_MODEL,
                    'db_driver' => strtoupper((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)),
                ],
            ]);
        }

        // ====================================================================
        // AUTHENTICATION: LOGIN, REGISTER, LOGOUT, CHANGE PASSWORD
        // ====================================================================
        case 'auth_status': {
            respondJson([
                'ok' => true,
                'logged_in' => Auth::isLoggedIn(),
            ]);
        }

        case 'auth_login': {
            $user = Auth::attempt($pdo, (string) ($input['email'] ?? ''), (string) ($input['password'] ?? ''));
            respondJson([
                'ok' => true,
                'message' => 'Welcome back, ' . $user['full_name'] . '!',
                'user' => $user,
            ]);
        }

        case 'auth_register': {
            if (Database::getSetting('ALLOW_REGISTRATION', '1') !== '1') {
                throw new RuntimeException('Self-registration is disabled. Please ask your Super Admin for an account.');
            }
            $fullName = trim((string) ($input['full_name'] ?? ''));
            $email = strtolower(trim((string) ($input['email'] ?? '')));
            $password = (string) ($input['password'] ?? '');

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Please enter your full name and a valid email address.');
            }
            if (strlen($password) < 8) {
                throw new RuntimeException('Password must be at least 8 characters long.');
            }
            $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = ?');
            $dup->execute([$email]);
            if ((int) $dup->fetchColumn() > 0) {
                throw new RuntimeException('An account with this email already exists. Please sign in instead.');
            }

            $ins = $pdo->prepare("
                INSERT INTO users (full_name, email, password_hash, job_title, photo_url, role, status, created_at)
                VALUES (?, ?, ?, 'Team Member', '', 'Viewer', 'Active', ?)
            ");
            $ins->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
            Auth::loginUser((int) $pdo->lastInsertId());

            respondJson([
                'ok' => true,
                'message' => 'Account created. You have Viewer access until a Super Admin upgrades your role.',
            ]);
        }

        case 'auth_sso': {
            $provider = trim((string) ($input['provider'] ?? 'Google'));
            throw new RuntimeException(
                "{$provider} single sign-on is not configured for this workspace yet. Please sign in with your email and password."
            );
        }

        case 'auth_logout': {
            Auth::logout();
            respondJson(['ok' => true, 'message' => 'Signed out.']);
        }

        case 'change_password': {
            $me = Database::getActiveUser($pdo);
            $current = (string) ($input['current_password'] ?? '');
            $new = (string) ($input['new_password'] ?? '');
            if (strlen($new) < 8) {
                throw new RuntimeException('New password must be at least 8 characters long.');
            }
            $hStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $hStmt->execute([(int) $me['id']]);
            $hash = (string) ($hStmt->fetchColumn() ?: '');
            if ($hash !== '' && !password_verify($current, $hash)) {
                throw new RuntimeException('Your current password is incorrect.');
            }
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($new, PASSWORD_DEFAULT), (int) $me['id']]);
            respondJson(['ok' => true, 'message' => 'Password updated successfully.']);
        }

        // ====================================================================
        // SECURE IMAGE / LOGO UPLOAD
        // ====================================================================
        case 'upload_media': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
                throw new RuntimeException('No image file uploaded.');
            }

            $file = $_FILES['file'];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('File upload failed (error code ' . (int) ($file['error'] ?? -1) . ').');
            }

            $maxBytes = 3 * 1024 * 1024;
            if (($file['size'] ?? 0) > $maxBytes) {
                throw new RuntimeException('Image size must be 3 MB or less.');
            }
            TenantManager::assertQuotaAvailable($pdo, $activeTenant, 'storage', (int) ($file['size'] ?? 0));

            $tmpPath = (string) $file['tmp_name'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($tmpPath);

            $allowedMimes = [
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];

            if (!isset($allowedMimes[$mime])) {
                throw new RuntimeException('Unsupported format. Please upload PNG, JPG, WEBP, or GIF.');
            }

            $paths = TenantManager::uploadPaths((string) $activeTenant['tenant_code']);
            $uploadDir = $paths['media_dir_abs'];
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('Could not create uploads directory.');
            }

            $ext = $allowedMimes[$mime];
            $safeName = 'media_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
            $destPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;

            if (!move_uploaded_file($tmpPath, $destPath)) {
                throw new RuntimeException('Failed to save uploaded image.');
            }

            respondJson([
                'ok' => true,
                'url' => $paths['media_rel_prefix'] . $safeName,
                'message' => 'Image uploaded successfully.',
            ]);
        }

        // ====================================================================
        // ADMIN: APP BRANDING & WORKSPACE CONFIGURATION
        // ====================================================================
        case 'save_workspace': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            $wsName = trim((string) ($input['workspace_name'] ?? '')) ?: 'Branchly';
            $wsTagline = trim((string) ($input['workspace_tagline'] ?? '')) ?: 'Multi-Location Content & Web Hub';
            $wsIndustry = trim((string) ($input['workspace_industry'] ?? '')) ?: 'Multi-Brand Retail & Showroom Network';
            $appLogo = Security::sanitizeUrl((string) ($input['app_logo_url'] ?? ''), true);
            $defDomain = Security::sanitizeUrl((string) ($input['default_domain'] ?? '') ?: 'https://example.com', false);
            $lang = trim((string) ($input['content_language'] ?? '')) ?: 'English';
            $ctas = trim((string) ($input['cta_options'] ?? '')) ?: 'Learn More, Book Now, Claim Offer, Contact Branch';
            $pillars = trim((string) ($input['pillar_options'] ?? '')) ?: 'Product Showcase, Educational, Brand Storytelling, Promotional Offer, Community & Lifestyle, Social Proof';
            $funnels = trim((string) ($input['funnel_options'] ?? '')) ?: 'TOFU (Awareness), MOFU (Consideration), BOFU (Conversion), Retention & Loyalty';

            Database::setSetting('WORKSPACE_NAME', $wsName);
            Database::setSetting('WORKSPACE_TAGLINE', $wsTagline);
            Database::setSetting('WORKSPACE_INDUSTRY', $wsIndustry);
            Database::setSetting('APP_LOGO_URL', $appLogo);
            Database::setSetting('DEFAULT_DOMAIN', $defDomain);
            Database::setSetting('CONTENT_LANGUAGE', $lang);
            Database::setSetting('CTA_OPTIONS', $ctas);
            Database::setSetting('PILLAR_OPTIONS', $pillars);
            Database::setSetting('FUNNEL_OPTIONS', $funnels);
            MasterDatabase::updateTenantWorkspaceName((int) $activeTenant['id'], $wsName);
            auditLog($pdo, 'save_workspace', 'workspace', (string) $activeTenant['id'], "Update workspace {$wsName}");

            respondJson([
                'ok' => true,
                'message' => 'Application name & workspace identity updated.',
                'workspace' => Database::getWorkspaceProfile(),
            ]);
        }

        case 'load_preset': {
            requireRole($pdo, ['Super Admin']);

            $preset = trim((string) ($input['preset'] ?? 'generic'));
            $allowed = ['generic', 'plaza_auto', 'hospitality', 'blank'];
            if (!in_array($preset, $allowed, true)) {
                throw new RuntimeException('Unknown workspace preset.');
            }

            Database::applyPreset($pdo, $preset, true);

            respondJson([
                'ok' => true,
                'message' => $preset === 'blank'
                    ? 'Workspace cleared — ready for your custom brand setup.'
                    : 'Starter template loaded successfully.',
            ]);
        }

        case 'redeem_renewal_serial': {
            requireRole($pdo, ['Super Admin']);
            $serial = (string) ($input['serial_key'] ?? '');
            $res = TenantManager::redeemRenewalSerial((int) $activeTenant['id'], $serial, currentUserName($pdo));
            respondJson([
                'ok' => true,
                'message' => 'Lisensi berhasil diperpanjang / diperbarui!',
                'license' => TenantManager::buildLicenseSummary($res['tenant'], $pdo),
            ]);
        }

        case 'save_settings': {
            requireRole($pdo, ['Super Admin']);

            $newKey = isset($input['gemini_api_key']) ? trim((string) $input['gemini_api_key']) : null;
            $clearKey = !empty($input['clear_api_key']);
            $newModel = trim((string) ($input['gemini_model'] ?? GeminiService::DEFAULT_MODEL));
            $newModel = preg_replace('#^models/#i', '', $newModel) ?: GeminiService::DEFAULT_MODEL;

            if ($clearKey) {
                Database::setSetting('GEMINI_API_KEY', '');
            } elseif ($newKey !== null && $newKey !== '') {
                Database::setSetting('GEMINI_API_KEY', $newKey);
            }

            Database::setSetting('GEMINI_MODEL', $newModel);
            $savedKey = Database::getSetting('GEMINI_API_KEY', '');

            respondJson([
                'ok' => true,
                'message' => 'Gemini API configuration saved.',
                'settings' => [
                    'has_api_key' => trim($savedKey) !== '',
                    'masked_api_key' => maskApiKey($savedKey),
                    'gemini_model' => $newModel,
                    'db_driver' => strtoupper((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)),
                ],
            ]);
        }

        case 'list_models': {
            $candidateKey = trim((string) ($input['gemini_api_key'] ?? ''));
            if ($candidateKey === '') {
                $candidateKey = Database::getSetting('GEMINI_API_KEY', '');
            }
            $models = GeminiService::listAvailableModels($candidateKey);
            respondJson([
                'ok' => true,
                'models' => $models,
            ]);
        }

        // ====================================================================
        // ADMIN: USERS & ACCESS CONTROL
        // ====================================================================
        case 'switch_user': {
            // With real authentication, switching session = Super Admin impersonation (preview another role)
            requireRole($pdo, ['Super Admin']);
            $userId = (int) ($input['user_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT id, full_name, email, role, status FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            if (!$u) {
                throw new RuntimeException('Selected user was not found.');
            }
            if (strtolower((string) ($u['status'] ?? 'active')) !== 'active') {
                throw new RuntimeException('Cannot switch into an Inactive user account.');
            }

            Auth::loginUser($userId);

            respondJson([
                'ok' => true,
                'message' => "Now signed in as {$u['full_name']} ({$u['role']}).",
                'active_user' => $u,
            ]);
        }

        case 'save_user': {
            requireRole($pdo, ['Super Admin']);

            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $fullName = trim((string) ($input['full_name'] ?? ''));
            $email = strtolower(trim((string) ($input['email'] ?? '')));
            $jobTitle = trim((string) ($input['job_title'] ?? ''));
            $photoUrl = Security::sanitizeUrl((string) ($input['photo_url'] ?? ''), true);
            $role = trim((string) ($input['role'] ?? 'Content Creator'));
            $status = trim((string) ($input['status'] ?? 'Active'));
            $newPassword = (string) ($input['password'] ?? '');

            $allowedRoles = ['Super Admin', 'Brand Manager', 'Content Creator', 'Viewer'];
            if (!in_array($role, $allowedRoles, true)) {
                $role = 'Content Creator';
            }
            $status = ($status === 'Inactive') ? 'Inactive' : 'Active';

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Full Name and a valid Email address are required.');
            }
            if ($newPassword !== '' && strlen($newPassword) < 8) {
                throw new RuntimeException('Password must be at least 8 characters long.');
            }
            if ($id === 0 && $newPassword === '') {
                throw new RuntimeException('Please set an initial sign-in password for the new user.');
            }

            if ($id > 0) {
                $oldStmt = $pdo->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
                $oldStmt->execute([$id]);
                $oldEmail = strtolower(trim((string) ($oldStmt->fetchColumn() ?: '')));

                $dupLocal = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = ? AND id != ?');
                $dupLocal->execute([$email, $id]);
                if ((int) $dupLocal->fetchColumn() > 0) {
                    throw new RuntimeException('Another user in this workspace already uses this email address.');
                }

                if ($role !== 'Super Admin' || $status !== 'Active') {
                    $adminCountStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'Super Admin' AND status = 'Active' AND id != ?");
                    $adminCountStmt->execute([$id]);
                    if ((int) $adminCountStmt->fetchColumn() === 0) {
                        throw new RuntimeException('At least one Active Super Admin must remain in the system.');
                    }
                }

                MasterDatabase::registerUserEmail(
                    $email,
                    (int) $activeTenant['id'],
                    (string) $activeTenant['tenant_code'],
                    $role
                );

                $upd = $pdo->prepare('
                    UPDATE users
                    SET full_name = ?, email = ?, job_title = ?, photo_url = ?, role = ?, status = ?
                    WHERE id = ?
                ');
                $upd->execute([$fullName, $email, $jobTitle, $photoUrl, $role, $status, $id]);

                if ($oldEmail !== '' && $oldEmail !== $email) {
                    MasterDatabase::removeUserEmail($oldEmail);
                }

                if ($newPassword !== '') {
                    $pw = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $pw->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
                }
            } else {
                TenantManager::assertQuotaAvailable($pdo, $activeTenant, 'users');

                $dupLocal = $pdo->prepare('SELECT COUNT(*) FROM users WHERE LOWER(email) = ?');
                $dupLocal->execute([$email]);
                if ((int) $dupLocal->fetchColumn() > 0) {
                    throw new RuntimeException('A user with this email already exists in this workspace.');
                }

                MasterDatabase::registerUserEmail(
                    $email,
                    (int) $activeTenant['id'],
                    (string) $activeTenant['tenant_code'],
                    $role
                );

                $ins = $pdo->prepare('
                    INSERT INTO users (full_name, email, password_hash, job_title, photo_url, role, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $ins->execute([$fullName, $email, password_hash($newPassword, PASSWORD_DEFAULT), $jobTitle, $photoUrl, $role, $status, date('Y-m-d H:i:s')]);
            }

            respondJson([
                'ok' => true,
                'message' => $id > 0 ? "User {$fullName} updated." : "User {$fullName} created.",
            ]);
        }

        case 'delete_user': {
            requireRole($pdo, ['Super Admin']);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid user ID.');
            }

            $activeUser = Database::getActiveUser($pdo);
            if ((int) ($activeUser['id'] ?? 0) === $id) {
                throw new RuntimeException('You cannot delete the currently active user session.');
            }

            $adminCountStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'Super Admin' AND status = 'Active' AND id != ?");
            $adminCountStmt->execute([$id]);
            if ((int) $adminCountStmt->fetchColumn() === 0) {
                throw new RuntimeException('Cannot delete the last Super Admin.');
            }

            $delStmt = $pdo->prepare('SELECT email FROM users WHERE id = ? LIMIT 1');
            $delStmt->execute([$id]);
            $deletedEmail = (string) ($delStmt->fetchColumn() ?: '');

            $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $del->execute([$id]);

            if ($deletedEmail !== '') {
                MasterDatabase::removeUserEmail($deletedEmail);
            }

            respondJson([
                'ok' => true,
                'message' => 'User deleted.',
            ]);
        }

        // ====================================================================
        // ADMIN: BRANDS CRUD
        // ====================================================================
        case 'save_guideline': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $brand = trim((string) ($input['brand'] ?? ''));
            $logoUrl = trim((string) ($input['logo_url'] ?? ''));
            $hqLocation = trim((string) ($input['hq_location'] ?? ''));
            $websiteUrl = trim((string) ($input['website_url'] ?? ''));
            $igUrl = trim((string) ($input['instagram_url'] ?? ''));
            $ttUrl = trim((string) ($input['tiktok_url'] ?? ''));
            $personaTone = trim((string) ($input['persona_tone'] ?? ''));
            $kataKunci = trim((string) ($input['kata_kunci_wajib'] ?? ''));
            $larangan = trim((string) ($input['larangan_aturan'] ?? ''));

            if ($brand === '' || $personaTone === '' || $kataKunci === '') {
                throw new RuntimeException('Brand Name, Persona & Tone, and Mandatory Keywords are required.');
            }

            if ($id > 0) {
                $oldStmt = $pdo->prepare('SELECT brand FROM brand_guidelines WHERE id = ? LIMIT 1');
                $oldStmt->execute([$id]);
                $oldBrand = (string) ($oldStmt->fetchColumn() ?: '');

                $upd = $pdo->prepare('
                    UPDATE brand_guidelines
                    SET brand = ?, logo_url = ?, hq_location = ?, website_url = ?,
                        instagram_url = ?, tiktok_url = ?, persona_tone = ?, kata_kunci_wajib = ?, larangan_aturan = ?
                    WHERE id = ?
                ');
                $upd->execute([$brand, $logoUrl, $hqLocation, $websiteUrl, $igUrl, $ttUrl, $personaTone, $kataKunci, $larangan, $id]);

                if ($oldBrand !== '' && $oldBrand !== $brand) {
                    $cascade = $pdo->prepare('UPDATE master_cabang SET brand = ? WHERE brand = ?');
                    $cascade->execute([$brand, $oldBrand]);
                }
            } else {
                TenantManager::assertQuotaAvailable($pdo, $activeTenant, 'brands');

                $ins = $pdo->prepare('
                    INSERT INTO brand_guidelines
                    (brand, logo_url, hq_location, website_url, instagram_url, tiktok_url, persona_tone, kata_kunci_wajib, larangan_aturan)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $ins->execute([$brand, $logoUrl, $hqLocation, $websiteUrl, $igUrl, $ttUrl, $personaTone, $kataKunci, $larangan]);
            }

            respondJson([
                'ok' => true,
                'message' => "Brand \"{$brand}\" saved successfully.",
            ]);
        }

        case 'delete_guideline': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid Brand ID.');
            }
            $del = $pdo->prepare('DELETE FROM brand_guidelines WHERE id = ?');
            $del->execute([$id]);

            respondJson([
                'ok' => true,
                'message' => 'Brand deleted.',
            ]);
        }

        // ====================================================================
        // ADMIN: BRANCHES CRUD
        // ====================================================================
        case 'save_branch': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            $branchId = strtoupper(preg_replace('/[^A-Za-z0-9\-_]/', '', trim((string) ($input['branch_id'] ?? ''))) ?: '');
            $brand = trim((string) ($input['brand'] ?? ''));
            $namaCabang = trim((string) ($input['nama_cabang'] ?? ''));
            $logoUrl = Security::sanitizeUrl((string) ($input['logo_url'] ?? ''), true);
            $kota = trim((string) ($input['kota'] ?? ''));
            $alamatLokasi = trim((string) ($input['alamat_lokasi'] ?? ''));
            $igHandle = trim((string) ($input['ig_handle'] ?? ''));
            $igUrl = Security::sanitizeUrl((string) ($input['instagram_url'] ?? ''), false);
            $tiktokHandle = trim((string) ($input['tiktok_handle'] ?? ''));
            $ttUrl = Security::sanitizeUrl((string) ($input['tiktok_url'] ?? ''), false);
            $rawWa = trim((string) ($input['whatsapp_url'] ?? ''));
            if ($rawWa === '') {
                $waUrl = '';
            } elseif (preg_match('#^https?://#i', $rawWa)) {
                $waUrl = Security::sanitizeUrl($rawWa, false);
            } else {
                $digits = preg_replace('/\D+/', '', $rawWa) ?: '';
                if ($digits === '' || strlen($digits) < 6 || strlen($digits) > 20) {
                    throw new RuntimeException('Nomor WhatsApp tidak valid (gunakan angka 6-20 digit, misal 081310551752 atau 6281310551752).');
                }
                $waUrl = $digits;
            }
            $hashtagWajib = trim((string) ($input['hashtag_wajib'] ?? ''));
            $urlLanding = Security::sanitizeUrl((string) ($input['url_landing_page'] ?? ''), false);
            $fokusKonten = trim((string) ($input['fokus_konten'] ?? ''));

            if ($branchId === '' || $brand === '' || $namaCabang === '' || $kota === '') {
                throw new RuntimeException('Branch Code, Brand, Branch Name, and City are required.');
            }

            $check = $pdo->prepare('SELECT COUNT(*) FROM master_cabang WHERE branch_id = ?');
            $check->execute([$branchId]);
            $exists = (int) $check->fetchColumn() > 0;

            if ($exists) {
                $upd = $pdo->prepare('
                    UPDATE master_cabang
                    SET brand = ?, nama_cabang = ?, logo_url = ?, kota = ?, alamat_lokasi = ?,
                        ig_handle = ?, instagram_url = ?, tiktok_handle = ?, tiktok_url = ?, whatsapp_url = ?,
                        hashtag_wajib = ?, url_landing_page = ?, fokus_konten = ?
                    WHERE branch_id = ?
                ');
                $upd->execute([
                    $brand, $namaCabang, $logoUrl, $kota, $alamatLokasi,
                    $igHandle, $igUrl, $tiktokHandle, $ttUrl, $waUrl,
                    $hashtagWajib, $urlLanding, $fokusKonten, $branchId,
                ]);
            } else {
                TenantManager::assertQuotaAvailable($pdo, $activeTenant, 'branches');

                $ins = $pdo->prepare('
                    INSERT INTO master_cabang
                    (branch_id, brand, nama_cabang, logo_url, kota, alamat_lokasi, ig_handle, instagram_url, tiktok_handle, tiktok_url, whatsapp_url, hashtag_wajib, url_landing_page, fokus_konten)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $ins->execute([
                    $branchId, $brand, $namaCabang, $logoUrl, $kota, $alamatLokasi,
                    $igHandle, $igUrl, $tiktokHandle, $ttUrl, $waUrl,
                    $hashtagWajib, $urlLanding, $fokusKonten,
                ]);
            }

            $ws = Database::getWorkspaceProfile();
            $newUtm = Database::buildUtmLink($urlLanding, $branchId, $ws['default_domain']);

            // Optional per-branch Auto-Post credentials (blank = keep existing)
            $igBizId = trim((string) ($input['ig_business_id'] ?? ''));
            $igTok = trim((string) ($input['ig_access_token'] ?? ''));
            $ttTok = trim((string) ($input['tiktok_access_token'] ?? ''));
            $credUpd = $pdo->prepare('UPDATE master_cabang SET ig_business_id = ? WHERE branch_id = ?');
            $credUpd->execute([$igBizId, $branchId]);
            if ($igTok !== '') {
                $t = $pdo->prepare('UPDATE master_cabang SET ig_access_token = ? WHERE branch_id = ?');
                $t->execute([$igTok, $branchId]);
            }
            if ($ttTok !== '') {
                $t = $pdo->prepare('UPDATE master_cabang SET tiktok_access_token = ? WHERE branch_id = ?');
                $t->execute([$ttTok, $branchId]);
            }
            $syncUtm = $pdo->prepare("
                UPDATE content_generator
                SET utm_link_otomatis = ?
                WHERE branch_id = ? AND status IN ('Pending', 'Generate')
            ");
            $syncUtm->execute([$newUtm, $branchId]);

            respondJson([
                'ok' => true,
                'message' => $exists ? "Branch {$branchId} updated." : "Branch {$branchId} created.",
            ]);
        }

        case 'delete_branch': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            $branchId = strtoupper(trim((string) ($input['branch_id'] ?? '')));
            if ($branchId === '') {
                throw new RuntimeException('Invalid Branch Code.');
            }
            $usedCheck = $pdo->prepare('SELECT COUNT(*) FROM content_generator WHERE branch_id = ?');
            $usedCheck->execute([$branchId]);
            if ((int) $usedCheck->fetchColumn() > 0) {
                throw new RuntimeException("Branch {$branchId} still has briefs in Content Hub. Remove or reassign them first.");
            }
            $del = $pdo->prepare('DELETE FROM master_cabang WHERE branch_id = ?');
            $del->execute([$branchId]);

            respondJson([
                'ok' => true,
                'message' => "Branch {$branchId} deleted.",
            ]);
        }

        // ====================================================================
        // CONTENT GENERATOR CRUD & AI EXECUTION (WITH TITLE, PILLAR, FUNNEL, HASHTAGS)
        // ====================================================================
        case 'save_content': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $tanggalTayang = trim((string) ($input['tanggal_tayang'] ?? date('Y-m-d')));
            $branchId = strtoupper(trim((string) ($input['branch_id'] ?? '')));
            $judulKonten = trim((string) ($input['judul_konten'] ?? ''));
            $pillarKonten = trim((string) ($input['pillar_konten'] ?? 'Product Showcase')) ?: 'Product Showcase';
            $funnelStage = trim((string) ($input['funnel_stage'] ?? 'TOFU (Awareness)')) ?: 'TOFU (Awareness)';
            $customHashtags = trim((string) ($input['custom_hashtags'] ?? ''));
            $sumberKonten = trim((string) ($input['sumber_konten'] ?? ''));
            $poinMateri = trim((string) ($input['poin_utama_materi'] ?? ''));
            $tujuanCta = trim((string) ($input['tujuan_cta'] ?? 'Learn More'));
            $status = trim((string) ($input['status'] ?? 'Generate'));
            $allowedStatuses = ['Pending', 'Generate', 'Draft', 'Approved', 'Published'];
            if (!in_array($status, $allowedStatuses, true)) {
                $status = 'Pending';
            }

            if ($branchId === '' || $judulKonten === '' || $poinMateri === '') {
                throw new RuntimeException('Branch, Content Title, and Brief Key Points are required.');
            }

            $branchStmt = $pdo->prepare('SELECT * FROM master_cabang WHERE branch_id = ? LIMIT 1');
            $branchStmt->execute([$branchId]);
            $branch = $branchStmt->fetch();
            if (!$branch) {
                throw new RuntimeException('Branch "' . $branchId . '" was not found.');
            }

            if ($customHashtags === '') {
                $customHashtags = (string) ($branch['hashtag_wajib'] ?? '');
            }

            $ws = Database::getWorkspaceProfile();
            $customUtm = trim((string) ($input['utm_link_otomatis'] ?? ''));
            $autoRebuildUtm = !empty($input['rebuild_utm']) || $customUtm === '';
            $utmLink = $autoRebuildUtm
                ? Database::buildUtmLink((string) $branch['url_landing_page'], $branchId, $ws['default_domain'])
                : $customUtm;

            $now = date('Y-m-d H:i:s');

            if ($id > 0) {
                $hasOutputEdit = array_key_exists('output_ig_caption', $input) || array_key_exists('output_tiktok_script', $input);
                if ($hasOutputEdit) {
                    $upd = $pdo->prepare("
                        UPDATE content_generator
                        SET tanggal_tayang = ?, branch_id = ?, judul_konten = ?, pillar_konten = ?,
                            funnel_stage = ?, custom_hashtags = ?, sumber_konten = ?, poin_utama_materi = ?,
                            tujuan_cta = ?, utm_link_otomatis = ?, output_ig_caption = ?, output_tiktok_script = ?,
                            status = ?, error_message = '', updated_at = ?
                        WHERE id = ?
                    ");
                    $upd->execute([
                        $tanggalTayang,
                        $branchId,
                        $judulKonten,
                        $pillarKonten,
                        $funnelStage,
                        $customHashtags,
                        $sumberKonten,
                        $poinMateri,
                        $tujuanCta,
                        $utmLink,
                        (string) ($input['output_ig_caption'] ?? ''),
                        (string) ($input['output_tiktok_script'] ?? ''),
                        $status,
                        $now,
                        $id,
                    ]);
                } else {
                    $upd = $pdo->prepare("
                        UPDATE content_generator
                        SET tanggal_tayang = ?, branch_id = ?, judul_konten = ?, pillar_konten = ?,
                            funnel_stage = ?, custom_hashtags = ?, sumber_konten = ?, poin_utama_materi = ?,
                            tujuan_cta = ?, utm_link_otomatis = ?, status = ?, error_message = '', updated_at = ?
                        WHERE id = ?
                    ");
                    $upd->execute([
                        $tanggalTayang,
                        $branchId,
                        $judulKonten,
                        $pillarKonten,
                        $funnelStage,
                        $customHashtags,
                        $sumberKonten,
                        $poinMateri,
                        $tujuanCta,
                        $utmLink,
                        $status,
                        $now,
                        $id,
                    ]);
                }
                $savedId = $id;

                // Keep all linked Insights & Auto-Post rows synchronized with this brief
                $syncIns = $pdo->prepare('
                    UPDATE content_insights
                    SET branch_id = ?, brand = ?, post_title = ?, pillar_konten = ?, funnel_stage = ?, updated_at = ?
                    WHERE content_id = ?
                ');
                $syncIns->execute([$branchId, (string) $branch['brand'], $judulKonten, $pillarKonten, $funnelStage, $now, $id]);

                $syncPost = $pdo->prepare('
                    UPDATE scheduled_posts
                    SET branch_id = ?, brand = ?, post_title = ?, updated_at = ?
                    WHERE content_id = ? AND status = \'Scheduled\'
                ');
                $syncPost->execute([$branchId, (string) $branch['brand'], $judulKonten, $now, $id]);
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO content_generator
                    (tanggal_tayang, branch_id, judul_konten, pillar_konten, funnel_stage, custom_hashtags, sumber_konten, poin_utama_materi, tujuan_cta, utm_link_otomatis, output_ig_caption, output_tiktok_script, status, model_used, error_message, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '', ?, ?)
                ");
                $ins->execute([
                    $tanggalTayang,
                    $branchId,
                    $judulKonten,
                    $pillarKonten,
                    $funnelStage,
                    $customHashtags,
                    $sumberKonten,
                    $poinMateri,
                    $tujuanCta,
                    $utmLink,
                    (string) ($input['output_ig_caption'] ?? ''),
                    (string) ($input['output_tiktok_script'] ?? ''),
                    $status,
                    $now,
                    $now,
                ]);
                $savedId = (int) $pdo->lastInsertId();
            }

            $itemStmt = $pdo->prepare("
                SELECT c.*, m.brand AS branch_brand, m.nama_cabang, m.kota, m.ig_handle, m.tiktok_handle, m.logo_url AS branch_logo_url
                FROM content_generator c
                LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
                WHERE c.id = ?
            ");
            $itemStmt->execute([$savedId]);

            respondJson([
                'ok' => true,
                'message' => $id > 0 ? 'Content brief updated.' : 'New content brief added.',
                'item' => $itemStmt->fetch(),
            ]);
        }

        case 'update_status': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = (int) ($input['id'] ?? 0);
            $status = trim((string) ($input['status'] ?? ''));
            $allowedStatuses = ['Pending', 'Generate', 'Draft', 'Approved', 'Published'];
            if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
                throw new RuntimeException('Invalid content ID or status.');
            }

            if (in_array($status, ['Approved', 'Published'], true)) {
                requireRole($pdo, ['Super Admin', 'Brand Manager']);
            }

            $upd = $pdo->prepare('UPDATE content_generator SET status = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$status, date('Y-m-d H:i:s'), $id]);

            respondJson([
                'ok' => true,
                'message' => 'Stage updated to ' . $status,
            ]);
        }

        case 'delete_content': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid content ID.');
            }
            $del = $pdo->prepare('DELETE FROM content_generator WHERE id = ?');
            $del->execute([$id]);

            respondJson([
                'ok' => true,
                'message' => 'Content brief deleted.',
            ]);
        }

        case 'bulk_update_status': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $ids = is_array($input['ids'] ?? null) ? array_map('intval', $input['ids']) : [];
            $ids = array_values(array_filter($ids, static fn(int $v): bool => $v > 0));
            $status = trim((string) ($input['status'] ?? ''));
            $allowedStatuses = ['Pending', 'Generate', 'Draft', 'Approved', 'Published'];

            if ($ids === [] || !in_array($status, $allowedStatuses, true)) {
                throw new RuntimeException('Select at least 1 item and a valid stage.');
            }

            if (in_array($status, ['Approved', 'Published'], true)) {
                requireRole($pdo, ['Super Admin', 'Brand Manager']);
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $params = array_merge([$status, date('Y-m-d H:i:s')], $ids);
            $upd = $pdo->prepare("UPDATE content_generator SET status = ?, updated_at = ? WHERE id IN ({$placeholders})");
            $upd->execute($params);

            respondJson([
                'ok' => true,
                'message' => count($ids) . ' items moved to ' . $status . '.',
            ]);
        }

        case 'bulk_delete': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            $ids = is_array($input['ids'] ?? null) ? array_map('intval', $input['ids']) : [];
            $ids = array_values(array_filter($ids, static fn(int $v): bool => $v > 0));
            if ($ids === []) {
                throw new RuntimeException('Select at least 1 item to delete.');
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $del = $pdo->prepare("DELETE FROM content_generator WHERE id IN ({$placeholders})");
            $del->execute($ids);

            respondJson([
                'ok' => true,
                'message' => count($ids) . ' items deleted.',
            ]);
        }

        case 'duplicate_multi_branch': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $sourceId = (int) ($input['id'] ?? 0);
            $targetBranches = is_array($input['branch_ids'] ?? null) ? $input['branch_ids'] : [];
            if ($sourceId <= 0 || $targetBranches === []) {
                throw new RuntimeException('Select a source brief and at least 1 target branch.');
            }

            $srcStmt = $pdo->prepare('SELECT * FROM content_generator WHERE id = ? LIMIT 1');
            $srcStmt->execute([$sourceId]);
            $src = $srcStmt->fetch();
            if (!$src) {
                throw new RuntimeException('Source brief not found.');
            }

            $ws = Database::getWorkspaceProfile();
            $branchesMap = fetchBranchesMap($pdo);
            $now = date('Y-m-d H:i:s');
            $ins = $pdo->prepare("
                INSERT INTO content_generator
                (tanggal_tayang, branch_id, judul_konten, pillar_konten, funnel_stage, custom_hashtags, sumber_konten, poin_utama_materi, tujuan_cta, utm_link_otomatis, output_ig_caption, output_tiktok_script, status, model_used, error_message, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '', 'Generate', '', '', ?, ?)
            ");

            $createdCount = 0;
            foreach ($targetBranches as $rawBid) {
                $bid = strtoupper(trim((string) $rawBid));
                if (!isset($branchesMap[$bid])) {
                    continue;
                }
                $b = $branchesMap[$bid];
                $utm = Database::buildUtmLink((string) $b['url_landing_page'], $bid, $ws['default_domain']);
                $branchTags = trim((string) ($b['hashtag_wajib'] ?? '')) ?: (string) ($src['custom_hashtags'] ?? '');
                $ins->execute([
                    $src['tanggal_tayang'],
                    $bid,
                    $src['judul_konten'],
                    $src['pillar_konten'],
                    $src['funnel_stage'],
                    $branchTags,
                    $src['sumber_konten'],
                    $src['poin_utama_materi'],
                    $src['tujuan_cta'],
                    $utm,
                    $now,
                    $now,
                ]);
                $createdCount++;
            }

            respondJson([
                'ok' => true,
                'created' => $createdCount,
                'message' => "Brief distributed to {$createdCount} branches (Status: Generate).",
            ]);
        }

        case 'generate_single': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(120);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid content ID.');
            }

            $apiKey = Database::getSetting('GEMINI_API_KEY', '');
            $model = Database::getSetting('GEMINI_MODEL', GeminiService::DEFAULT_MODEL);
            $workspace = Database::getWorkspaceProfile();
            $branchesMap = fetchBranchesMap($pdo);
            $guidelinesMap = fetchGuidelinesMap($pdo);

            $result = processSingleContentItem($pdo, $id, $branchesMap, $guidelinesMap, $workspace, $apiKey, $model);

            respondJson([
                'ok' => true,
                'message' => 'Generated for ' . $result['resolved_brand'],
                'item' => $result['item'],
            ]);
        }

        case 'generate_queue': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(300);

            $apiKey = Database::getSetting('GEMINI_API_KEY', '');
            if (trim($apiKey) === '') {
                throw new RuntimeException(
                    'GEMINI_API_KEY is missing. Open App Settings > Gemini API & Model first.'
                );
            }
            $model = Database::getSetting('GEMINI_MODEL', GeminiService::DEFAULT_MODEL);
            $workspace = Database::getWorkspaceProfile();
            $branchesMap = fetchBranchesMap($pdo);
            $guidelinesMap = fetchGuidelinesMap($pdo);

            $queueRows = $pdo->query("SELECT id FROM content_generator WHERE LOWER(status) = 'generate' ORDER BY id ASC")->fetchAll();
            if ($queueRows === []) {
                respondJson([
                    'ok' => true,
                    'processed' => 0,
                    'succeeded' => 0,
                    'failed' => 0,
                    'errors' => [],
                    'message' => 'No items currently marked as "Generate".',
                ]);
            }

            $succeeded = 0;
            $failed = 0;
            $errors = [];

            foreach ($queueRows as $q) {
                $rowId = (int) $q['id'];
                try {
                    processSingleContentItem($pdo, $rowId, $branchesMap, $guidelinesMap, $workspace, $apiKey, $model);
                    $succeeded++;
                } catch (Throwable $rowErr) {
                    $failed++;
                    $errors[] = '#' . $rowId . ': ' . $rowErr->getMessage();
                }
            }

            respondJson([
                'ok' => true,
                'processed' => count($queueRows),
                'succeeded' => $succeeded,
                'failed' => $failed,
                'errors' => $errors,
                'message' => "Queue complete: {$succeeded} succeeded, {$failed} failed.",
            ]);
        }

        case 'extract_url': {
            $url = trim((string) ($input['url'] ?? ''));
            $extracted = GeminiService::extractUrlSummary($url);
            respondJson([
                'ok' => true,
                'title' => $extracted['title'],
                'summary' => $extracted['summary'],
            ]);
        }

        // ====================================================================
        // INSIGHTS MODULE: MANUAL CRUD + AI AUTO-PARSE + AI PROJECTION + AI SUMMARY
        // ====================================================================
        case 'save_insight': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $contentId = isset($input['content_id']) ? (int) $input['content_id'] : 0;
            $postDate = trim((string) ($input['post_date'] ?? date('Y-m-d')));
            $branchId = strtoupper(trim((string) ($input['branch_id'] ?? '')));
            $platform = trim((string) ($input['platform'] ?? 'Instagram'));
            if (!in_array($platform, ['Instagram', 'TikTok'], true)) {
                $platform = 'Instagram';
            }
            $postTitle = trim((string) ($input['post_title'] ?? ''));
            $pillar = trim((string) ($input['pillar_konten'] ?? 'Product Showcase')) ?: 'Product Showcase';
            $funnel = trim((string) ($input['funnel_stage'] ?? 'TOFU (Awareness)')) ?: 'TOFU (Awareness)';
            $postUrl = trim((string) ($input['post_url'] ?? ''));

            $views = max(0, (int) ($input['views'] ?? 0));
            $reach = max(0, (int) ($input['reach'] ?? 0));
            $likes = max(0, (int) ($input['likes'] ?? 0));
            $comments = max(0, (int) ($input['comments'] ?? 0));
            $shares = max(0, (int) ($input['shares'] ?? 0));
            $saves = max(0, (int) ($input['saves'] ?? 0));
            $linkClicks = max(0, (int) ($input['link_clicks'] ?? 0));
            $leads = max(0, (int) ($input['leads_count'] ?? 0));
            $spk = max(0, (int) ($input['spk_count'] ?? 0));
            $notes = trim((string) ($input['notes'] ?? ''));

            if ($spk > $leads && $leads > 0) {
                throw new RuntimeException('SPK count cannot be greater than the number of Leads.');
            }

            // Single source of truth: a linked brief dictates branch, title, pillar & funnel
            if ($contentId > 0) {
                $bStmt = $pdo->prepare('SELECT * FROM content_generator WHERE id = ? LIMIT 1');
                $bStmt->execute([$contentId]);
                $brief = $bStmt->fetch();
                if (!$brief) {
                    throw new RuntimeException('The selected Content Hub brief no longer exists.');
                }
                $branchId = strtoupper((string) $brief['branch_id']);
                $postTitle = (string) ($brief['judul_konten'] ?: $postTitle);
                $pillar = (string) ($brief['pillar_konten'] ?: $pillar);
                $funnel = (string) ($brief['funnel_stage'] ?: $funnel);
            }

            if ($branchId === '' || $postTitle === '') {
                throw new RuntimeException('Branch and Post Title are required.');
            }

            // No brief selected → auto-create (or match) a Published brief so the post is always connected
            $contentId = Database::ensureBrief($pdo, $contentId, [
                'branch_id' => $branchId,
                'title' => $postTitle,
                'pillar' => $pillar,
                'funnel' => $funnel,
                'date' => $postDate,
                'notes' => $notes,
                'platform' => $platform,
            ], 'Published');

            // Mark the linked brief as Published (it has live performance data now)
            $pubUpd = $pdo->prepare("UPDATE content_generator SET status = 'Published', updated_at = ? WHERE id = ? AND status != 'Published'");
            $pubUpd->execute([date('Y-m-d H:i:s'), $contentId]);

            $branchesMap = fetchBranchesMap($pdo);
            $brand = isset($branchesMap[$branchId]) ? (string) $branchesMap[$branchId]['brand'] : 'General';
            $er = Database::calcEngagementRate($views, $reach, $likes, $comments, $shares, $saves);
            $cvr = Database::calcConversionRate($leads, $spk);
            $now = date('Y-m-d H:i:s');

            if ($id > 0) {
                $upd = $pdo->prepare('
                    UPDATE content_insights
                    SET content_id = ?, post_date = ?, branch_id = ?, brand = ?, platform = ?, post_title = ?,
                        pillar_konten = ?, funnel_stage = ?, post_url = ?, views = ?, reach = ?, likes = ?,
                        comments = ?, shares = ?, saves = ?, link_clicks = ?, leads_count = ?, spk_count = ?,
                        engagement_rate = ?, conversion_rate = ?, notes = ?, updated_at = ?
                    WHERE id = ?
                ');
                $upd->execute([
                    $contentId, $postDate, $branchId, $brand, $platform, $postTitle,
                    $pillar, $funnel, $postUrl, $views, $reach, $likes,
                    $comments, $shares, $saves, $linkClicks, $leads, $spk,
                    $er, $cvr, $notes, $now, $id,
                ]);
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO content_insights
                    (content_id, post_date, branch_id, brand, platform, post_title, pillar_konten, funnel_stage, post_url, views, reach, likes, comments, shares, saves, link_clicks, leads_count, spk_count, engagement_rate, conversion_rate, notes, source_mode, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Manual', ?, ?)
                ");
                $ins->execute([
                    $contentId, $postDate, $branchId, $brand, $platform, $postTitle,
                    $pillar, $funnel, $postUrl, $views, $reach, $likes,
                    $comments, $shares, $saves, $linkClicks, $leads, $spk, $er, $cvr, $notes, $now, $now,
                ]);
            }

            respondJson([
                'ok' => true,
                'content_id' => $contentId,
                'message' => ($id > 0 ? 'Post insight updated' : 'Post insight logged') . " & linked to brief #{$contentId}.",
            ]);
        }

        case 'delete_insight': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid insight ID.');
            }
            $del = $pdo->prepare('DELETE FROM content_insights WHERE id = ?');
            $del->execute([$id]);

            respondJson([
                'ok' => true,
                'message' => 'Insight record deleted.',
            ]);
        }

        // ====================================================================
        // CAMPAIGN MODULE: MONTHLY CONTENT PERFORMANCE (IG & TIKTOK + CPE + SALES)
        // ====================================================================
        case 'save_campaign': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $postDate = trim((string) ($input['post_date'] ?? date('Y-m-d')));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $postDate)) {
                $postDate = date('Y-m-d');
            }
            $branchId = strtoupper(trim((string) ($input['branch_id'] ?? '')));
            $platform = trim((string) ($input['platform'] ?? 'Instagram'));
            if (!in_array($platform, ['Instagram', 'TikTok'], true)) {
                $platform = 'Instagram';
            }
            $postTitle = trim((string) ($input['post_title'] ?? ''));
            $contentUrl = trim((string) ($input['content_url'] ?? ''));
            $thumbnailUrl = trim((string) ($input['thumbnail_url'] ?? ''));
            $likes = max(0, (int) ($input['likes'] ?? 0));
            $views = max(0, (int) ($input['views'] ?? 0));
            $comments = max(0, (int) ($input['comments'] ?? 0));
            $leadsCount = max(0, (int) ($input['leads_count'] ?? 0));
            $adSpend = max(0.0, round((float) ($input['ad_spend'] ?? 0), 2));
            $salesName = trim((string) ($input['sales_name'] ?? ''));
            $notes = trim((string) ($input['notes'] ?? ''));

            if ($branchId === '') {
                throw new RuntimeException('Branch / Cabang wajib dipilih.');
            }
            if ($contentUrl === '') {
                throw new RuntimeException('Link Konten wajib diisi.');
            }
            $contentUrl = Security::sanitizeUrl($contentUrl, false);
            if ($thumbnailUrl !== '') {
                $thumbnailUrl = Security::sanitizeUrl($thumbnailUrl, true);
            }
            if ($salesName === '') {
                throw new RuntimeException('Nama Sales pembuat konten wajib diisi.');
            }
            if ($postTitle === '') {
                $postTitle = "{$branchId} · {$platform} — {$salesName}";
            }

            $cpe = Database::calcCpe($adSpend, $likes, $comments);
            $now = date('Y-m-d H:i:s');

            if ($id > 0) {
                $upd = $pdo->prepare('
                    UPDATE campaign_contents
                    SET post_date = ?, branch_id = ?, platform = ?, post_title = ?, content_url = ?, thumbnail_url = ?,
                        likes = ?, views = ?, comments = ?, leads_count = ?, ad_spend = ?, cpe = ?,
                        sales_name = ?, notes = ?, updated_at = ?
                    WHERE id = ?
                ');
                $upd->execute([
                    $postDate, $branchId, $platform, $postTitle, $contentUrl, $thumbnailUrl,
                    $likes, $views, $comments, $leadsCount, $adSpend, $cpe,
                    $salesName, $notes, $now, $id,
                ]);
            } else {
                $ins = $pdo->prepare('
                    INSERT INTO campaign_contents
                    (post_date, branch_id, platform, post_title, content_url, thumbnail_url, likes, views, comments, leads_count, ad_spend, cpe, sales_name, notes, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $ins->execute([
                    $postDate, $branchId, $platform, $postTitle, $contentUrl, $thumbnailUrl,
                    $likes, $views, $comments, $leadsCount, $adSpend, $cpe,
                    $salesName, $notes, $now, $now,
                ]);
            }

            auditLog($pdo, 'save_campaign', 'campaign', (string) $id, "{$branchId} · {$platform} — {$postTitle}");

            respondJson([
                'ok' => true,
                'message' => $id > 0 ? 'Data konten campaign diperbarui.' : 'Konten campaign berhasil ditambahkan.',
            ]);
        }

        case 'delete_campaign': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid campaign content ID.');
            }
            $del = $pdo->prepare('DELETE FROM campaign_contents WHERE id = ?');
            $del->execute([$id]);
            auditLog($pdo, 'delete_campaign', 'campaign', (string) $id, 'Menghapus data konten campaign');

            respondJson([
                'ok' => true,
                'message' => 'Konten campaign dihapus.',
            ]);
        }

        case 'ai_parse_insights': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(120);

            $rawText = trim((string) ($input['raw_text'] ?? ''));
            $month = preg_replace('/[^0-9\-]/', '', (string) ($input['month'] ?? date('Y-m'))) ?: date('Y-m');
            $apiKey = Database::getSetting('GEMINI_API_KEY', '');
            $model = Database::getSetting('GEMINI_MODEL', GeminiService::DEFAULT_MODEL);

            $branches = $pdo->query('SELECT * FROM master_cabang ORDER BY branch_id ASC')->fetchAll();
            if ($branches === []) {
                throw new RuntimeException('Please add at least 1 Branch before importing insights.');
            }
            $branchesMap = fetchBranchesMap($pdo);
            $fallbackBranch = $branches[0];

            $extracted = GeminiService::parseRawInsightsWithAi($rawText, $branches, $month, $apiKey, $model);
            if ($extracted === []) {
                throw new RuntimeException('AI could not find structured post metrics in the provided text.');
            }

            $now = date('Y-m-d H:i:s');
            $ins = $pdo->prepare("
                INSERT INTO content_insights
                (content_id, post_date, branch_id, brand, platform, post_title, pillar_konten, funnel_stage, post_url, views, reach, likes, comments, shares, saves, link_clicks, leads_count, spk_count, engagement_rate, conversion_rate, notes, source_mode, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'AI Parsed', ?, ?)
            ");

            $inserted = 0;
            foreach ($extracted as $item) {
                $bid = strtoupper(trim((string) ($item['branch_id'] ?? '')));
                $bObj = $branchesMap[$bid] ?? $fallbackBranch;
                $plat = stripos((string) ($item['platform'] ?? ''), 'tik') !== false ? 'TikTok' : 'Instagram';
                $pDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($item['post_date'] ?? ''))
                    ? (string) $item['post_date']
                    : ($month . '-15');

                $postTitle = trim((string) ($item['post_title'] ?? 'Campaign Post')) ?: 'Campaign Post';
                $pillar = trim((string) ($item['pillar_konten'] ?? 'Product Showcase')) ?: 'Product Showcase';
                $funnel = trim((string) ($item['funnel_stage'] ?? 'TOFU (Awareness)')) ?: 'TOFU (Awareness)';
                $notes = trim((string) ($item['notes'] ?? 'Extracted via Gemini AI'));

                $views = max(0, (int) ($item['views'] ?? 0));
                $reach = max(0, (int) ($item['reach'] ?? 0));
                $likes = max(0, (int) ($item['likes'] ?? 0));
                $comments = max(0, (int) ($item['comments'] ?? 0));
                $shares = max(0, (int) ($item['shares'] ?? 0));
                $saves = max(0, (int) ($item['saves'] ?? 0));
                $clicks = max(0, (int) ($item['link_clicks'] ?? 0));
                $leads = max(0, (int) ($item['leads_count'] ?? 0));
                $spk = max(0, min($leads > 0 ? $leads : 999999, (int) ($item['spk_count'] ?? 0)));
                $er = Database::calcEngagementRate($views, $reach, $likes, $comments, $shares, $saves);
                $cvr = Database::calcConversionRate($leads, $spk);

                $linkedBriefId = Database::ensureBrief($pdo, 0, [
                    'branch_id' => $bObj['branch_id'],
                    'title' => $postTitle,
                    'pillar' => $pillar,
                    'funnel' => $funnel,
                    'date' => $pDate,
                    'notes' => $notes,
                    'platform' => $plat,
                ], 'Published');

                $ins->execute([
                    $linkedBriefId,
                    $pDate,
                    $bObj['branch_id'],
                    $bObj['brand'],
                    $plat,
                    $postTitle,
                    $pillar,
                    $funnel,
                    $views, $reach, $likes, $comments, $shares, $saves, $clicks, $leads, $spk, $er, $cvr,
                    $notes,
                    $now, $now,
                ]);
                $inserted++;
            }

            respondJson([
                'ok' => true,
                'inserted' => $inserted,
                'message' => "AI extracted and linked {$inserted} post analytics record(s) to Content Hub briefs!",
            ]);
        }

        case 'ai_project_insights': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(120);

            $month = preg_replace('/[^0-9\-]/', '', (string) ($input['month'] ?? date('Y-m'))) ?: date('Y-m');
            $apiKey = Database::getSetting('GEMINI_API_KEY', '');
            $model = Database::getSetting('GEMINI_MODEL', GeminiService::DEFAULT_MODEL);
            $workspace = Database::getWorkspaceProfile();

            $contents = $pdo->query("
                SELECT c.*, m.brand AS branch_brand
                FROM content_generator c
                LEFT JOIN master_cabang m ON m.branch_id = c.branch_id
                ORDER BY CASE WHEN c.status IN ('Published', 'Approved', 'Draft') THEN 0 ELSE 1 END, c.id DESC
                LIMIT 8
            ")->fetchAll();

            $branchesMap = fetchBranchesMap($pdo);
            if ($branchesMap === []) {
                throw new RuntimeException('Please add at least 1 Branch first.');
            }
            $fallbackBranch = reset($branchesMap);

            $projected = GeminiService::projectInsightsFromContentWithAi($contents, $month, $workspace, $apiKey, $model);
            if ($projected === []) {
                throw new RuntimeException('AI returned no projected insights.');
            }

            $now = date('Y-m-d H:i:s');
            $ins = $pdo->prepare("
                INSERT INTO content_insights
                (content_id, post_date, branch_id, brand, platform, post_title, pillar_konten, funnel_stage, post_url, views, reach, likes, comments, shares, saves, link_clicks, leads_count, spk_count, engagement_rate, conversion_rate, notes, source_mode, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'AI Projected', ?, ?)
            ");

            $inserted = 0;
            foreach ($projected as $item) {
                $bid = strtoupper(trim((string) ($item['branch_id'] ?? '')));
                $bObj = $branchesMap[$bid] ?? $fallbackBranch;
                $plat = stripos((string) ($item['platform'] ?? ''), 'tik') !== false ? 'TikTok' : 'Instagram';
                $pDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($item['post_date'] ?? ''))
                    ? (string) $item['post_date']
                    : ($month . '-12');
                if (substr($pDate, 0, 7) !== $month) {
                    $pDate = $month . substr($pDate, 7);
                }

                $postTitle = trim((string) ($item['post_title'] ?? 'Campaign Post')) ?: 'Campaign Post';
                $pillar = trim((string) ($item['pillar_konten'] ?? 'Product Showcase')) ?: 'Product Showcase';
                $funnel = trim((string) ($item['funnel_stage'] ?? 'TOFU (Awareness)')) ?: 'TOFU (Awareness)';
                $notes = trim((string) ($item['notes'] ?? 'AI-simulated monthly benchmark'));

                $views = max(0, (int) ($item['views'] ?? 0));
                $reach = max(0, (int) ($item['reach'] ?? 0));
                $likes = max(0, (int) ($item['likes'] ?? 0));
                $comments = max(0, (int) ($item['comments'] ?? 0));
                $shares = max(0, (int) ($item['shares'] ?? 0));
                $saves = max(0, (int) ($item['saves'] ?? 0));
                $clicks = max(0, (int) ($item['link_clicks'] ?? 0));
                $leads = max(0, (int) ($item['leads_count'] ?? 0));
                $spk = max(0, min($leads > 0 ? $leads : 999999, (int) ($item['spk_count'] ?? 0)));
                $er = Database::calcEngagementRate($views, $reach, $likes, $comments, $shares, $saves);
                $cvr = Database::calcConversionRate($leads, $spk);

                $linkedBriefId = Database::ensureBrief($pdo, (int) ($item['content_id'] ?? 0), [
                    'branch_id' => $bObj['branch_id'],
                    'title' => $postTitle,
                    'pillar' => $pillar,
                    'funnel' => $funnel,
                    'date' => $pDate,
                    'notes' => $notes,
                    'platform' => $plat,
                ], 'Published');

                $ins->execute([
                    $linkedBriefId,
                    $pDate,
                    $bObj['branch_id'],
                    $bObj['brand'],
                    $plat,
                    $postTitle,
                    $pillar,
                    $funnel,
                    $views, $reach, $likes, $comments, $shares, $saves, $clicks, $leads, $spk, $er, $cvr,
                    $notes,
                    $now, $now,
                ]);
                $inserted++;
            }

            respondJson([
                'ok' => true,
                'inserted' => $inserted,
                'message' => "AI generated & linked {$inserted} platform analytics records for {$month}!",
            ]);
        }

        case 'ai_summarize_insights': {
            @set_time_limit(90);
            $month = preg_replace('/[^0-9\-]/', '', (string) ($input['month'] ?? date('Y-m'))) ?: date('Y-m');
            $apiKey = Database::getSetting('GEMINI_API_KEY', '');
            $model = Database::getSetting('GEMINI_MODEL', GeminiService::DEFAULT_MODEL);
            $workspace = Database::getWorkspaceProfile();

            $stmt = $pdo->prepare('SELECT * FROM content_insights WHERE SUBSTR(post_date, 1, 7) = ? ORDER BY post_date ASC');
            $stmt->execute([$month]);
            $rows = $stmt->fetchAll();

            $summary = GeminiService::generateMonthlyInsightsSummary($month, $rows, $workspace, $apiKey, $model);

            respondJson([
                'ok' => true,
                'summary' => $summary,
            ]);
        }

        // ====================================================================
        // INTEGRATIONS CONFIG: GOOGLE DRIVE API + AUTO-POST (IG & TIKTOK)
        // ====================================================================
        case 'save_integrations': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            if (array_key_exists('gdrive_folder_id', $input)) {
                Database::setSetting('GDRIVE_FOLDER_ID', trim((string) $input['gdrive_folder_id']));
            }
            if (array_key_exists('gdrive_client_id', $input)) {
                Database::setSetting('GDRIVE_CLIENT_ID', trim((string) $input['gdrive_client_id']));
            }
            if (!empty($input['gdrive_client_secret'])) {
                Database::setSetting('GDRIVE_CLIENT_SECRET', trim((string) $input['gdrive_client_secret']));
            }
            if (!empty($input['gdrive_refresh_token'])) {
                Database::setSetting('GDRIVE_REFRESH_TOKEN', trim((string) $input['gdrive_refresh_token']));
            }
            if (!empty($input['gdrive_access_token'])) {
                Database::setSetting('GDRIVE_ACCESS_TOKEN', trim((string) $input['gdrive_access_token']));
            }
            if (!empty($input['gdrive_service_account_json'])) {
                Database::setSetting('GDRIVE_SERVICE_ACCOUNT_JSON', trim((string) $input['gdrive_service_account_json']));
            }
            if (!empty($input['clear_gdrive_credentials'])) {
                Database::setSetting('GDRIVE_SERVICE_ACCOUNT_JSON', '');
                Database::setSetting('GDRIVE_REFRESH_TOKEN', '');
                Database::setSetting('GDRIVE_ACCESS_TOKEN', '');
            }

            if (array_key_exists('ig_business_id', $input)) {
                Database::setSetting('IG_BUSINESS_ID', trim((string) $input['ig_business_id']));
            }
            if (!empty($input['ig_access_token'])) {
                Database::setSetting('IG_ACCESS_TOKEN', trim((string) $input['ig_access_token']));
            }
            if (!empty($input['tiktok_access_token'])) {
                Database::setSetting('TIKTOK_ACCESS_TOKEN', trim((string) $input['tiktok_access_token']));
            }
            if (array_key_exists('autopost_webhook_url', $input)) {
                Database::setSetting('AUTOPOST_WEBHOOK_URL', trim((string) $input['autopost_webhook_url']));
            }
            if (!empty($input['clear_social_tokens'])) {
                Database::setSetting('IG_ACCESS_TOKEN', '');
                Database::setSetting('TIKTOK_ACCESS_TOKEN', '');
            }

            respondJson([
                'ok' => true,
                'message' => 'Google Drive & Social Auto-Post API settings saved.',
                'gdrive' => GoogleDriveService::getStatus(),
                'social' => SocialPublishService::getIntegrationStatus(),
            ]);
        }

        // ====================================================================
        // ASSET BANK (GOOGLE DRIVE API + LOCAL VAULT + BATCH SHARE LINKS)
        // ====================================================================
        case 'upload_asset': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(180);

            $brand = trim((string) ($_POST['brand'] ?? $input['brand'] ?? 'General')) ?: 'General';
            $branchId = strtoupper(trim((string) ($_POST['branch_id'] ?? $input['branch_id'] ?? '')));
            $customTitle = trim((string) ($_POST['title'] ?? $input['title'] ?? ''));
            $tags = trim((string) ($_POST['tags'] ?? $input['tags'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? $input['description'] ?? ''));
            $syncGdrive = !empty($_POST['sync_gdrive']) || !empty($input['sync_gdrive']);
            $remoteUrl = trim((string) ($_POST['remote_url'] ?? $input['remote_url'] ?? ''));
            if ($remoteUrl !== '') {
                $remoteUrl = Security::sanitizeUrl($remoteUrl, false);
            }
            $uploader = currentUserName($pdo);
            $now = date('Y-m-d H:i:s');

            $paths = TenantManager::uploadPaths((string) $activeTenant['tenant_code']);
            $assetDir = $paths['asset_dir_abs'];
            if (!is_dir($assetDir) && !mkdir($assetDir, 0775, true) && !is_dir($assetDir)) {
                throw new RuntimeException('Failed to create tenant assets upload directory.');
            }

            $ins = $pdo->prepare('
                INSERT INTO brand_assets
                (title, file_name, file_path, mime_type, file_size, asset_type, brand, branch_id, tags, description, storage_provider, gdrive_file_id, gdrive_web_link, gdrive_download_link, thumbnail_url, uploaded_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');

            $uploadedCount = 0;
            $gdriveWarnings = [];

            // Normalize $_FILES['files'] (multi) or $_FILES['file'] (single)
            $filesList = [];
            if (isset($_FILES['files']) && is_array($_FILES['files']['name'])) {
                $totalF = count($_FILES['files']['name']);
                for ($i = 0; $i < $totalF; $i++) {
                    if (($_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                        $filesList[] = [
                            'name' => (string) $_FILES['files']['name'][$i],
                            'tmp_name' => (string) $_FILES['files']['tmp_name'][$i],
                            'size' => (int) $_FILES['files']['size'][$i],
                        ];
                    }
                }
            } elseif (isset($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $filesList[] = [
                    'name' => (string) $_FILES['file']['name'],
                    'tmp_name' => (string) $_FILES['file']['tmp_name'],
                    'size' => (int) $_FILES['file']['size'],
                ];
            }

            if ($filesList !== []) {
                $totalIncomingBytes = 0;
                foreach ($filesList as $fItem) {
                    $totalIncomingBytes += (int) ($fItem['size'] ?? 0);
                }
                TenantManager::assertQuotaAvailable($pdo, $activeTenant, 'storage', $totalIncomingBytes);

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $blockedExts = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'cgi', 'pl', 'htaccess'];

                foreach ($filesList as $idx => $f) {
                    if ($f['size'] > 60 * 1024 * 1024) {
                        throw new RuntimeException("File \"{$f['name']}\" exceeds the 60 MB upload limit.");
                    }
                    $origName = basename($f['name']);
                    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    if (in_array($ext, $blockedExts, true)) {
                        throw new RuntimeException("File extension .{$ext} is not permitted.");
                    }

                    $mime = (string) ($finfo->file($f['tmp_name']) ?: 'application/octet-stream');
                    $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'bin';
                    $storedName = 'asset_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $safeExt;
                    $destAbs = $assetDir . DIRECTORY_SEPARATOR . $storedName;

                    if (!move_uploaded_file($f['tmp_name'], $destAbs)) {
                        throw new RuntimeException("Failed to save uploaded file \"{$origName}\".");
                    }

                    $relPath = $paths['asset_rel_prefix'] . $storedName;
                    $assetType = GoogleDriveService::detectAssetType($mime, $origName);
                    $title = ($customTitle !== '' && count($filesList) === 1)
                        ? $customTitle
                        : (pathinfo($origName, PATHINFO_FILENAME) ?: $origName);
                    $thumb = $assetType === 'Image' ? $relPath : '';

                    $provider = 'Local Vault';
                    $gdId = '';
                    $gdWeb = '';
                    $gdDl = '';

                    if ($syncGdrive && GoogleDriveService::getStatus()['configured']) {
                        try {
                            $gd = GoogleDriveService::uploadFile($destAbs, $origName, $mime, $description);
                            $gdId = $gd['id'];
                            $gdWeb = $gd['webViewLink'];
                            $gdDl = $gd['webContentLink'];
                            if ($thumb === '' && $gd['thumbnailLink'] !== '') {
                                $thumb = $gd['thumbnailLink'];
                            }
                            $provider = 'Google Drive + Local';
                        } catch (Throwable $gdErr) {
                            $gdriveWarnings[] = $origName . ': ' . $gdErr->getMessage();
                        }
                    }

                    $ins->execute([
                        $title, $origName, $relPath, $mime, $f['size'], $assetType,
                        $brand, $branchId, $tags, $description,
                        $provider, $gdId, $gdWeb, $gdDl, $thumb, $uploader, $now, $now,
                    ]);
                    $uploadedCount++;
                }
            } elseif ($remoteUrl !== '' && filter_var($remoteUrl, FILTER_VALIDATE_URL)) {
                $baseName = basename((string) parse_url($remoteUrl, PHP_URL_PATH)) ?: 'remote-asset';
                $assetType = GoogleDriveService::detectAssetType('', $baseName);
                $isDriveUrl = stripos($remoteUrl, 'drive.google.com') !== false;
                $gdId = '';
                if ($isDriveUrl && preg_match('#/d/([a-zA-Z0-9_-]+)#', $remoteUrl, $m)) {
                    $gdId = $m[1];
                }
                $ins->execute([
                    $customTitle ?: $baseName,
                    $baseName,
                    $remoteUrl,
                    $assetType === 'Video' ? 'video/mp4' : 'image/jpeg',
                    0,
                    $assetType,
                    $brand,
                    $branchId,
                    $tags,
                    $description,
                    $isDriveUrl ? 'Google Drive' : 'External URL',
                    $gdId,
                    $isDriveUrl ? $remoteUrl : '',
                    $remoteUrl,
                    $remoteUrl,
                    $uploader,
                    $now,
                    $now,
                ]);
                $uploadedCount++;
            } else {
                throw new RuntimeException('Please select at least one file to upload or provide a valid asset URL.');
            }

            $msg = "Uploaded {$uploadedCount} asset(s) to Asset Bank.";
            if ($gdriveWarnings !== []) {
                $msg .= ' (Saved locally; Google Drive note: ' . implode('; ', $gdriveWarnings) . ')';
            }

            respondJson([
                'ok' => true,
                'uploaded' => $uploadedCount,
                'message' => $msg,
            ]);
        }

        case 'save_asset': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid asset ID.');
            }

            $curStmt = $pdo->prepare('SELECT * FROM brand_assets WHERE id = ? LIMIT 1');
            $curStmt->execute([$id]);
            $cur = $curStmt->fetch();
            if (!$cur) {
                throw new RuntimeException('Asset not found.');
            }

            $title = trim((string) ($input['title'] ?? '')) ?: (string) $cur['title'];
            $fileName = trim((string) ($input['file_name'] ?? '')) ?: (string) $cur['file_name'];
            $brand = trim((string) ($input['brand'] ?? '')) ?: (string) $cur['brand'];
            $branchId = strtoupper(trim((string) ($input['branch_id'] ?? '')));
            $tags = trim((string) ($input['tags'] ?? ''));
            $description = trim((string) ($input['description'] ?? ''));

            if (!empty($cur['gdrive_file_id']) && GoogleDriveService::getStatus()['configured']) {
                try {
                    GoogleDriveService::renameOrUpdateFile((string) $cur['gdrive_file_id'], $fileName, $description);
                } catch (Throwable $gdErr) {
                    // Continue local update even if Drive metadata sync fails
                }
            }

            $upd = $pdo->prepare('
                UPDATE brand_assets
                SET title = ?, file_name = ?, brand = ?, branch_id = ?, tags = ?, description = ?, updated_at = ?
                WHERE id = ?
            ');
            $upd->execute([$title, $fileName, $brand, $branchId, $tags, $description, date('Y-m-d H:i:s'), $id]);

            respondJson([
                'ok' => true,
                'message' => "Asset \"{$title}\" updated.",
            ]);
        }

        case 'sync_asset_gdrive': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(120);

            $id = (int) ($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM brand_assets WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $asset = $stmt->fetch();
            if (!$asset) {
                throw new RuntimeException('Asset not found.');
            }

            $fp = (string) ($asset['file_path'] ?? '');
            if ($fp === '' || preg_match('#^https?://#i', $fp)) {
                throw new RuntimeException('Only locally stored uploaded files can be pushed directly to Google Drive.');
            }

            $absPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($fp, '/\\'));
            $gd = GoogleDriveService::uploadFile(
                $absPath,
                (string) $asset['file_name'],
                (string) ($asset['mime_type'] ?: 'application/octet-stream'),
                (string) ($asset['description'] ?? '')
            );

            $upd = $pdo->prepare("
                UPDATE brand_assets
                SET storage_provider = 'Google Drive + Local',
                    gdrive_file_id = ?,
                    gdrive_web_link = ?,
                    gdrive_download_link = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $upd->execute([$gd['id'], $gd['webViewLink'], $gd['webContentLink'], date('Y-m-d H:i:s'), $id]);

            respondJson([
                'ok' => true,
                'message' => 'Asset synced to Google Drive!',
            ]);
        }

        case 'pull_gdrive_assets': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(120);

            $remoteFiles = GoogleDriveService::listRemoteFiles(40);
            $defaultBrand = (string) ($pdo->query('SELECT brand FROM brand_guidelines ORDER BY id ASC LIMIT 1')->fetchColumn() ?: 'General');
            $existingIds = $pdo->query("SELECT gdrive_file_id FROM brand_assets WHERE gdrive_file_id != ''")->fetchAll(PDO::FETCH_COLUMN);
            $existingMap = array_flip($existingIds ?: []);

            $ins = $pdo->prepare("
                INSERT INTO brand_assets
                (title, file_name, file_path, mime_type, file_size, asset_type, brand, branch_id, tags, description, storage_provider, gdrive_file_id, gdrive_web_link, gdrive_download_link, thumbnail_url, uploaded_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, '', 'google-drive-sync', ?, 'Google Drive', ?, ?, ?, ?, ?, ?, ?)
            ");

            $imported = 0;
            $now = date('Y-m-d H:i:s');
            $uploader = currentUserName($pdo);

            foreach ($remoteFiles as $rf) {
                $gid = (string) ($rf['id'] ?? '');
                if ($gid === '' || isset($existingMap[$gid])) {
                    continue;
                }
                $name = (string) ($rf['name'] ?? 'Drive Asset');
                $mime = (string) ($rf['mimeType'] ?? 'application/octet-stream');
                $size = (int) ($rf['size'] ?? 0);
                $type = GoogleDriveService::detectAssetType($mime, $name);
                $web = (string) ($rf['webViewLink'] ?? "https://drive.google.com/file/d/{$gid}/view");
                $dl = (string) ($rf['webContentLink'] ?? "https://drive.google.com/uc?export=download&id={$gid}");
                $thumb = (string) ($rf['thumbnailLink'] ?? '');

                $ins->execute([
                    pathinfo($name, PATHINFO_FILENAME) ?: $name,
                    $name,
                    $dl,
                    $mime,
                    $size,
                    $type,
                    $defaultBrand,
                    (string) ($rf['description'] ?? 'Synced from Google Drive'),
                    $gid,
                    $web,
                    $dl,
                    $thumb,
                    $uploader,
                    $now,
                    $now,
                ]);
                $imported++;
            }

            respondJson([
                'ok' => true,
                'imported' => $imported,
                'message' => $imported > 0
                    ? "Imported {$imported} new file(s) from Google Drive."
                    : 'Asset Bank is already up to date with your Google Drive folder.',
            ]);
        }

        case 'delete_assets': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $ids = is_array($input['ids'] ?? null) ? array_map('intval', $input['ids']) : [(int) ($input['id'] ?? 0)];
            $ids = array_values(array_filter($ids, static fn(int $v): bool => $v > 0));
            if ($ids === []) {
                throw new RuntimeException('Select at least one asset to delete.');
            }
            $deleteDrive = !empty($input['delete_from_gdrive']);

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rowsStmt = $pdo->prepare("SELECT * FROM brand_assets WHERE id IN ({$placeholders})");
            $rowsStmt->execute($ids);

            $paths = TenantManager::uploadPaths((string) $activeTenant['tenant_code']);
            $tenantRootReal = realpath($paths['tenant_root_abs']);

            foreach ($rowsStmt->fetchAll() as $a) {
                $fp = (string) ($a['file_path'] ?? '');
                if ($fp !== '' && !preg_match('#^https?://#i', $fp)) {
                    $abs = __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($fp, '/\\'));
                    $absReal = realpath($abs);
                    if (
                        $absReal !== false
                        && $tenantRootReal !== false
                        && str_starts_with(strtolower($absReal), strtolower($tenantRootReal . DIRECTORY_SEPARATOR))
                        && is_file($absReal)
                    ) {
                        @unlink($absReal);
                    }
                }
                if ($deleteDrive && !empty($a['gdrive_file_id'])) {
                    try {
                        GoogleDriveService::deleteFile((string) $a['gdrive_file_id']);
                    } catch (Throwable $gdErr) {
                        // non-fatal
                    }
                }
            }

            $del = $pdo->prepare("DELETE FROM brand_assets WHERE id IN ({$placeholders})");
            $del->execute($ids);

            respondJson([
                'ok' => true,
                'message' => count($ids) . ' asset(s) deleted.',
            ]);
        }

        case 'create_share_link': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $assetIds = is_array($input['asset_ids'] ?? null) ? array_map('intval', $input['asset_ids']) : [];
            $assetIds = array_values(array_unique(array_filter($assetIds, static fn(int $v): bool => $v > 0)));
            if ($assetIds === []) {
                throw new RuntimeException('Select at least 1 asset to share.');
            }

            $title = trim((string) ($input['title'] ?? '')) ?: (count($assetIds) . ' Shared Brand Asset(s)');
            $password = (string) ($input['password'] ?? '');
            $hasPassword = trim($password) !== '' ? 1 : 0;
            $passwordHash = $hasPassword ? password_hash($password, PASSWORD_DEFAULT) : '';

            $expiryPreset = trim((string) ($input['expiry_preset'] ?? '7d'));
            $expiresAt = resolveShareExpiry($expiryPreset, (string) ($input['custom_expires_at'] ?? ''));

            $token = bin2hex(random_bytes(16));
            $now = date('Y-m-d H:i:s');

            $ins = $pdo->prepare('
                INSERT INTO asset_share_links
                (share_token, title, asset_ids_json, has_password, password_hash, expires_at, access_count, is_revoked, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 0, 0, ?, ?)
            ');
            $ins->execute([
                $token,
                $title,
                json_encode($assetIds),
                $hasPassword,
                $passwordHash,
                $expiresAt,
                currentUserName($pdo),
                $now,
            ]);

            MasterDatabase::registerShareToken($token, (string) $activeTenant['tenant_code']);
            auditLog($pdo, 'create_share_link', 'asset_share_link', $token, "Buat share link aset: {$title}");

            $shareUrl = appBaseUrl() . '/share.php?t=' . $token;

            respondJson([
                'ok' => true,
                'share_token' => $token,
                'share_url' => $shareUrl,
                'message' => 'External share link created!',
            ]);
        }

        case 'revoke_share_link': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid share link ID.');
            }
            $upd = $pdo->prepare('UPDATE asset_share_links SET is_revoked = 1 WHERE id = ?');
            $upd->execute([$id]);
            auditLog($pdo, 'revoke_share_link', 'asset_share_link', (string) $id, 'Menonaktifkan share link aset');
            respondJson(['ok' => true, 'message' => 'External share link revoked immediately.']);
        }

        case 'delete_share_link': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);
            $id = (int) ($input['id'] ?? 0);
            $tokStmt = $pdo->prepare('SELECT share_token FROM asset_share_links WHERE id = ? LIMIT 1');
            $tokStmt->execute([$id]);
            $tok = (string) ($tokStmt->fetchColumn() ?: '');

            $del = $pdo->prepare('DELETE FROM asset_share_links WHERE id = ?');
            $del->execute([$id]);
            if ($tok !== '') {
                MasterDatabase::removeShareToken($tok);
            }
            auditLog($pdo, 'delete_share_link', 'asset_share_link', (string) $id, 'Menghapus share link aset');
            respondJson(['ok' => true, 'message' => 'Share link record deleted.']);
        }

        // ====================================================================
        // CAMPAIGN EXTERNAL REPORT SHARE LINKS
        // ====================================================================
        case 'create_campaign_share_link': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $monthKey = trim((string) ($input['month_key'] ?? date('Y-m')));
            if (!preg_match('/^\d{4}-\d{2}$/', $monthKey)) {
                $monthKey = date('Y-m');
            }
            $branchId = strtoupper(trim((string) ($input['branch_id'] ?? '')));
            $brand = trim((string) ($input['brand'] ?? ''));
            $title = trim((string) ($input['title'] ?? '')) ?: ('Laporan Campaign ' . $monthKey);
            $password = (string) ($input['password'] ?? '');
            $hasPassword = trim($password) !== '' ? 1 : 0;
            $passwordHash = $hasPassword ? password_hash($password, PASSWORD_DEFAULT) : '';
            $expiryPreset = trim((string) ($input['expiry_preset'] ?? '7d'));
            $expiresAt = resolveShareExpiry($expiryPreset, (string) ($input['custom_expires_at'] ?? ''));

            $token = 'cmp_' . bin2hex(random_bytes(14));
            $now = date('Y-m-d H:i:s');

            $ins = $pdo->prepare('
                INSERT INTO campaign_share_links
                (share_token, title, month_key, branch_id, brand, has_password, password_hash, expires_at, is_revoked, access_count, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)
            ');
            $ins->execute([
                $token,
                $title,
                $monthKey,
                $branchId,
                $brand,
                $hasPassword,
                $passwordHash,
                $expiresAt,
                currentUserName($pdo),
                $now,
            ]);

            MasterDatabase::registerShareToken($token, (string) $activeTenant['tenant_code']);
            auditLog($pdo, 'create_share_link', 'asset_share_link', $token, "Buat share link aset: {$title}");
            auditLog($pdo, 'create_campaign_share_link', 'campaign_report', $token, "Buat link laporan {$title} ({$monthKey})");

            respondJson([
                'ok' => true,
                'share_token' => $token,
                'share_url' => appBaseUrl() . '/campaign_report.php?t=' . $token,
                'message' => 'Link laporan eksternal Campaign berhasil dibuat!',
            ]);
        }

        case 'revoke_campaign_share_link': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid campaign report link ID.');
            }
            $upd = $pdo->prepare('UPDATE campaign_share_links SET is_revoked = 1 WHERE id = ?');
            $upd->execute([$id]);
            auditLog($pdo, 'revoke_campaign_share_link', 'campaign_report', (string) $id, 'Menonaktifkan link laporan campaign');
            respondJson(['ok' => true, 'message' => 'Link laporan Campaign berhasil dinonaktifkan.']);
        }

        case 'delete_campaign_share_link': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);
            $id = (int) ($input['id'] ?? 0);
            $tokStmt = $pdo->prepare('SELECT share_token FROM campaign_share_links WHERE id = ? LIMIT 1');
            $tokStmt->execute([$id]);
            $tok = (string) ($tokStmt->fetchColumn() ?: '');

            $del = $pdo->prepare('DELETE FROM campaign_share_links WHERE id = ?');
            $del->execute([$id]);
            if ($tok !== '') {
                MasterDatabase::removeShareToken($tok);
            }
            auditLog($pdo, 'delete_campaign_share_link', 'campaign_report', (string) $id, 'Menghapus link laporan campaign');
            respondJson(['ok' => true, 'message' => 'Link laporan Campaign dihapus.']);
        }

        // ====================================================================
        // AUTO-POST METRICS SYNC & WORKSPACE AUDIT LOG
        // ====================================================================
        case 'sync_autopost_metrics': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            $stats = SocialPublishService::syncPublishedMetrics($pdo, fetchBranchesMap($pdo));
            auditLog(
                $pdo,
                'sync_autopost_metrics',
                'autopost',
                '',
                "Sync {$stats['synced_count']} post (Live: {$stats['live_count']}, Sim: {$stats['sim_count']})"
            );
            respondJson([
                'ok' => true,
                'stats' => $stats,
                'message' => "Sinkronisasi selesai: {$stats['synced_count']} postingan diproses ({$stats['insights_updated']} Insights, {$stats['campaigns_updated']} Campaign diperbarui).",
            ]);
        }

        case 'get_audit_logs': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);
            $limit = max(20, min(500, (int) ($_GET['limit'] ?? $input['limit'] ?? 200)));
            $stmt = $pdo->prepare('SELECT * FROM workspace_audit_logs ORDER BY id DESC LIMIT ?');
            $stmt->execute([$limit]);
            respondJson([
                'ok' => true,
                'logs' => $stmt->fetchAll(),
            ]);
        }

        // ====================================================================
        // AUTO-POST (INSTAGRAM & TIKTOK — INSTANT & SCHEDULED QUEUE)
        // ====================================================================
        case 'save_autopost': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(120);

            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $contentId = isset($input['content_id']) ? (int) $input['content_id'] : 0;
            $assetId = isset($input['asset_id']) ? (int) $input['asset_id'] : 0;
            $branchId = strtoupper(trim((string) ($input['branch_id'] ?? '')));
            $postTitle = trim((string) ($input['post_title'] ?? ''));
            $platforms = is_array($input['platforms'] ?? null) ? array_values($input['platforms']) : ['Instagram'];
            $platforms = array_values(array_intersect($platforms, ['Instagram', 'TikTok']));
            if ($platforms === []) {
                throw new RuntimeException('Select at least one platform (Instagram or TikTok).');
            }

            $igMediaType = strtoupper(trim((string) ($input['ig_media_type'] ?? 'REELS')));
            if (!in_array($igMediaType, ['IMAGE', 'REELS', 'STORIES'], true)) {
                $igMediaType = 'REELS';
            }

            $mediaUrl = trim((string) ($input['media_url'] ?? ''));
            if ($assetId > 0 && $mediaUrl === '') {
                $aStmt = $pdo->prepare('SELECT file_path, gdrive_download_link FROM brand_assets WHERE id = ? LIMIT 1');
                $aStmt->execute([$assetId]);
                $aRow = $aStmt->fetch();
                if ($aRow) {
                    $mediaUrl = (string) ($aRow['file_path'] ?: $aRow['gdrive_download_link']);
                }
            }

            $captionIg = trim((string) ($input['caption_ig'] ?? ''));
            $captionTt = trim((string) ($input['caption_tiktok'] ?? '')) ?: $captionIg;
            $publishMode = (($input['publish_mode'] ?? 'Scheduled') === 'Instant') ? 'Instant' : 'Scheduled';
            $rawSched = trim((string) ($input['scheduled_at'] ?? ''));
            $scheduledAt = ($publishMode === 'Instant' || $rawSched === '' || strtotime($rawSched) === false)
                ? date('Y-m-d H:i:s')
                : date('Y-m-d H:i:s', strtotime($rawSched));

            $branchesMap = fetchBranchesMap($pdo);
            if ($contentId > 0) {
                $cStmt = $pdo->prepare('SELECT * FROM content_generator WHERE id = ? LIMIT 1');
                $cStmt->execute([$contentId]);
                $brief = $cStmt->fetch();
                if ($brief) {
                    $branchId = strtoupper((string) $brief['branch_id']);
                    if ($postTitle === '') {
                        $postTitle = (string) $brief['judul_konten'];
                    }
                }
            }

            if ($branchId === '' || !isset($branchesMap[$branchId])) {
                throw new RuntimeException('Please select a valid target Branch.');
            }
            if ($postTitle === '') {
                throw new RuntimeException('Post Title is required.');
            }

            $branch = $branchesMap[$branchId];
            $contentId = Database::ensureBrief($pdo, $contentId, [
                'branch_id' => $branchId,
                'title' => $postTitle,
                'date' => substr($scheduledAt, 0, 10),
                'caption' => $captionIg,
            ], $publishMode === 'Instant' ? 'Published' : 'Approved');

            $now = date('Y-m-d H:i:s');
            if ($id > 0) {
                $upd = $pdo->prepare("
                    UPDATE scheduled_posts
                    SET content_id = ?, asset_id = ?, branch_id = ?, brand = ?, post_title = ?,
                        platforms_json = ?, ig_media_type = ?, media_url = ?, caption_ig = ?, caption_tiktok = ?,
                        publish_mode = ?, scheduled_at = ?, status = 'Scheduled', updated_at = ?
                    WHERE id = ?
                ");
                $upd->execute([
                    $contentId, $assetId, $branchId, $branch['brand'], $postTitle,
                    json_encode($platforms), $igMediaType, $mediaUrl, $captionIg, $captionTt,
                    $publishMode, $scheduledAt, $now, $id,
                ]);
                $postId = $id;
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO scheduled_posts
                    (content_id, asset_id, branch_id, brand, post_title, platforms_json, ig_media_type, media_url, caption_ig, caption_tiktok, publish_mode, scheduled_at, status, ig_post_id, tiktok_publish_id, external_urls_json, result_log, created_by, published_at, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Scheduled', '', '', '{}', 'Queued for publishing', ?, '', ?, ?)
                ");
                $ins->execute([
                    $contentId, $assetId, $branchId, $branch['brand'], $postTitle,
                    json_encode($platforms), $igMediaType, $mediaUrl, $captionIg, $captionTt,
                    $publishMode, $scheduledAt, currentUserName($pdo), $now, $now,
                ]);
                $postId = (int) $pdo->lastInsertId();
            }

            if ($publishMode === 'Instant') {
                $rowStmt = $pdo->prepare('SELECT * FROM scheduled_posts WHERE id = ? LIMIT 1');
                $rowStmt->execute([$postId]);
                $postRow = $rowStmt->fetch();
                $published = SocialPublishService::publishPost($pdo, $postRow, $branch);
                syncPublishedPostToInsights($pdo, $published);

                respondJson([
                    'ok' => true,
                    'post' => $published,
                    'message' => 'Instant Auto-Post dispatched: ' . ($published['result_log'] ?? 'Published'),
                ]);
            }

            respondJson([
                'ok' => true,
                'message' => "Auto-Post scheduled for {$scheduledAt} (" . implode(' & ', $platforms) . ").",
            ]);
        }

        case 'publish_autopost_now': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            @set_time_limit(120);

            $id = (int) ($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM scheduled_posts WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $post = $stmt->fetch();
            if (!$post) {
                throw new RuntimeException('Scheduled post not found.');
            }

            $branchesMap = fetchBranchesMap($pdo);
            $branch = $branchesMap[strtoupper((string) $post['branch_id'])] ?? [];
            $published = SocialPublishService::publishPost($pdo, $post, $branch);
            syncPublishedPostToInsights($pdo, $published);

            respondJson([
                'ok' => true,
                'post' => $published,
                'message' => 'Published now: ' . ($published['result_log'] ?? 'Done'),
            ]);
        }

        case 'run_due_autoposts': {
            $count = runDueScheduledPosts($pdo, fetchBranchesMap($pdo));
            respondJson([
                'ok' => true,
                'processed' => $count,
                'message' => $count > 0
                    ? "Published {$count} due scheduled post(s)!"
                    : 'No scheduled posts are due yet.',
            ]);
        }

        case 'delete_autopost': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);
            $id = (int) ($input['id'] ?? 0);
            $del = $pdo->prepare('DELETE FROM scheduled_posts WHERE id = ?');
            $del->execute([$id]);
            respondJson(['ok' => true, 'message' => 'Auto-Post entry removed.']);
        }

        // ====================================================================
        // WEBSITE AUDIT LOG & HEALTH CHECKER
        // ====================================================================
        case 'save_audit': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $url = Security::sanitizeUrl((string) ($input['url_halaman'] ?? ''), false);
            $brand = trim((string) ($input['brand'] ?? 'General'));
            $promoBerakhir = trim((string) ($input['promo_berakhir'] ?? '-')) ?: '-';

            if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Please enter a valid URL starting with https:// or http://');
            }

            $ins = $pdo->prepare("
                INSERT INTO website_audit_log (url_halaman, brand, status_http, response_time_ms, promo_berakhir, catatan_audit, terakhir_dicek)
                VALUES (?, ?, 0, 0, ?, 'Not checked yet', '')
            ");
            $ins->execute([$url, $brand, $promoBerakhir]);

            respondJson([
                'ok' => true,
                'message' => 'URL added to Website Audit Log.',
            ]);
        }

        case 'sync_branch_urls': {
            requireRole($pdo, ['Super Admin', 'Brand Manager', 'Content Creator']);

            $branches = $pdo->query('SELECT branch_id, brand, url_landing_page FROM master_cabang')->fetchAll();
            $existingUrls = $pdo->query('SELECT LOWER(url_halaman) FROM website_audit_log')->fetchAll(PDO::FETCH_COLUMN);
            $existingLookup = array_flip($existingUrls ?: []);

            $added = 0;
            $ins = $pdo->prepare("
                INSERT INTO website_audit_log (url_halaman, brand, status_http, response_time_ms, promo_berakhir, catatan_audit, terakhir_dicek)
                VALUES (?, ?, 0, 0, '-', ?, '')
            ");
            foreach ($branches as $b) {
                $url = trim((string) $b['url_landing_page']);
                if ($url === '' || isset($existingLookup[strtolower($url)])) {
                    continue;
                }
                $ins->execute([$url, $b['brand'], 'Landing page for ' . $b['branch_id']]);
                $existingLookup[strtolower($url)] = true;
                $added++;
            }

            respondJson([
                'ok' => true,
                'message' => $added > 0
                    ? "Imported {$added} branch landing page URLs."
                    : 'All branch landing page URLs are already listed.',
            ]);
        }

        case 'run_audit': {
            @set_time_limit(120);
            $id = isset($input['id']) ? (int) $input['id'] : 0;
            $targets = [];

            if ($id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM website_audit_log WHERE id = ?');
                $stmt->execute([$id]);
                $row = $stmt->fetch();
                if ($row) {
                    $targets[] = $row;
                }
            } else {
                $targets = $pdo->query('SELECT * FROM website_audit_log ORDER BY id ASC')->fetchAll();
            }

            if ($targets === []) {
                throw new RuntimeException('No URLs available to check.');
            }

            $upd = $pdo->prepare('
                UPDATE website_audit_log
                SET status_http = ?, response_time_ms = ?, promo_berakhir = ?, catatan_audit = ?, terakhir_dicek = ?
                WHERE id = ?
            ');

            $now = date('Y-m-d H:i:s');
            foreach ($targets as $t) {
                $check = GeminiService::auditWebPage((string) $t['url_halaman']);
                $promoVal = ($check['promo_berakhir'] !== '-') ? $check['promo_berakhir'] : ((string) $t['promo_berakhir'] ?: '-');
                $upd->execute([
                    $check['status_http'],
                    $check['response_time_ms'],
                    $promoVal,
                    $check['catatan_audit'],
                    $now,
                    (int) $t['id'],
                ]);
            }

            respondJson([
                'ok' => true,
                'message' => 'Health audit completed for ' . count($targets) . ' page(s).',
            ]);
        }

        case 'delete_audit': {
            requireRole($pdo, ['Super Admin', 'Brand Manager']);

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid audit log ID.');
            }
            $del = $pdo->prepare('DELETE FROM website_audit_log WHERE id = ?');
            $del->execute([$id]);

            respondJson([
                'ok' => true,
                'message' => 'URL removed from audit log.',
            ]);
        }

        default:
            respondJson(['ok' => false, 'error' => 'Unknown API action: ' . $action], 400);
    }
} catch (Throwable $e) {
    respondJson([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 400);
}
