<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/app/Env.php';
require_once __DIR__ . '/app/MasterDatabase.php';
require_once __DIR__ . '/app/Database.php';
require_once __DIR__ . '/app/Mailer.php';
require_once __DIR__ . '/app/TenantManager.php';
require_once __DIR__ . '/app/Auth.php';
require_once __DIR__ . '/app/Security.php';
require_once __DIR__ . '/app/BackupService.php';

use App\Auth;
use App\BackupService;
use App\Database;
use App\Env;
use App\Mailer;
use App\MasterDatabase;
use App\Security;
use App\TenantManager;

Security::sendHeaders();
Auth::startSession();

$action = trim((string) ($_GET['action'] ?? 'owner_bootstrap'));
$publicOwnerActions = ['owner_login', 'owner_logout', 'owner_status'];

if (!in_array($action, $publicOwnerActions, true) && !Auth::isOwnerLoggedIn()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'ok' => false,
        'owner_auth_required' => true,
        'error' => 'Owner session expired. Please sign in again.',
    ]);
    exit;
}

// Direct SQLite backup download for a specific tenant
if ($action === 'download_tenant_db') {
    try {
        $tenantId = (int) ($_GET['tenant_id'] ?? 0);
        $tenant = MasterDatabase::findTenantById($tenantId);
        if (!$tenant) {
            throw new RuntimeException('Workspace not found.');
        }
        if (strtolower((string) ($tenant['db_driver'] ?? 'sqlite')) !== 'sqlite') {
            throw new RuntimeException('Direct file download is only available for SQLite tenant databases.');
        }

        $storageRoot = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'storage');
        $relDb = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) ($tenant['db_name'] ?? '')), DIRECTORY_SEPARATOR);
        $absDb = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . $relDb);

        if (
            $storageRoot === false
            || $absDb === false
            || !str_starts_with(strtolower($absDb), strtolower($storageRoot . DIRECTORY_SEPARATOR))
            || !is_file($absDb)
        ) {
            throw new RuntimeException('Tenant SQLite file not found on disk.');
        }

        $slug = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $tenant['tenant_code']) ?: 'tenant';
        $filename = $slug . '_backup_' . date('Ymd_His') . '.sqlite';

        header('Content-Type: application/x-sqlite3');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($absDb));
        readfile($absDb);
        exit;
    } catch (Throwable $e) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Backup failed: ' . $e->getMessage();
        exit;
    }
}

// Direct ZIP backup download for full system backup
if ($action === 'download_system_backup') {
    try {
        $file = (string) ($_GET['file'] ?? '');
        $path = BackupService::resolveBackupPath($file);
        $mime = str_ends_with($path, '.zip') ? 'application/zip' : (str_ends_with($path, '.gz') ? 'application/gzip' : 'application/x-tar');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    } catch (Throwable $e) {
        http_response_code(400);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Download failed: ' . $e->getMessage();
        exit;
    }
}

header('Content-Type: application/json; charset=UTF-8');

/**
 * @return array<string, mixed>
 */
function readOwnerJson(): array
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
function respondOwnerJson(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ownerBaseUrl(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/owner_api.php'))), '/');
    return $scheme . '://' . $host . $dir;
}

try {
    $master = MasterDatabase::connection();
    $input = readOwnerJson();

    if (
        !in_array($action, $publicOwnerActions, true)
        && strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST'
    ) {
        $csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['_csrf'] ?? $_POST['_csrf'] ?? '');
        Auth::verifyCsrfToken($csrfHeader);
    }

    switch ($action) {
        case 'owner_status': {
            respondOwnerJson([
                'ok' => true,
                'logged_in' => Auth::isOwnerLoggedIn(),
                'owner' => Auth::isOwnerLoggedIn() ? Auth::ownerProfile() : null,
            ]);
        }

        case 'owner_login': {
            $email = strtolower(trim((string) ($input['email'] ?? '')));
            $password = (string) ($input['password'] ?? '');
            if ($email === '' || $password === '') {
                throw new RuntimeException('Email and password are required.');
            }

            $rlKey = Security::clientIp() . '|' . $email;
            Security::checkRateLimit('owner_login', $rlKey, 5, 600);

            $stmt = $master->prepare('SELECT * FROM owner_accounts WHERE LOWER(email) = ? LIMIT 1');
            $stmt->execute([$email]);
            $owner = $stmt->fetch();

            if (!$owner || !password_verify($password, (string) ($owner['password_hash'] ?? ''))) {
                Security::recordFailedAttempt('owner_login', $rlKey, 5, 600, 900);
                throw new RuntimeException('Invalid owner email or password.');
            }

            Security::clearRateLimit('owner_login', $rlKey);
            Auth::loginOwner($owner);
            respondOwnerJson([
                'ok' => true,
                'message' => 'Signed in to Owner Console.',
                'owner' => Auth::ownerProfile(),
            ]);
        }

        case 'owner_logout': {
            Auth::logoutOwner();
            respondOwnerJson(['ok' => true, 'message' => 'Owner signed out.']);
        }

        case 'owner_bootstrap': {
            $serialRows = $master->query('
                SELECT l.*, t.workspace_name AS tenant_workspace, t.tenant_code, t.owner_email AS tenant_owner_email, t.status AS tenant_status
                FROM license_keys l
                LEFT JOIN tenants t ON t.id = l.tenant_id
                ORDER BY l.id DESC
            ')->fetchAll();

            $serials = [];
            $serialCounts = ['available' => 0, 'activated' => 0, 'revoked' => 0];
            foreach ($serialRows as $s) {
                $st = strtolower((string) ($s['status'] ?? 'available'));
                if (isset($serialCounts[$st])) {
                    $serialCounts[$st]++;
                }
                $s['duration_label'] = TenantManager::formatDurationLabel((int) ($s['duration_days'] ?? 0));
                $serials[] = $s;
            }

            $tenantRows = $master->query('SELECT * FROM tenants ORDER BY id DESC')->fetchAll();
            $tenants = [];
            $tenantCounts = ['active' => 0, 'suspended' => 0, 'expired' => 0];
            $storageRoot = __DIR__ . DIRECTORY_SEPARATOR . 'storage';

            foreach ($tenantRows as $t) {
                $summary = TenantManager::buildLicenseSummary($t);
                $eff = (string) $summary['effective_status'];
                if (isset($tenantCounts[$eff])) {
                    $tenantCounts[$eff]++;
                }

                $dbSizeBytes = 0;
                if (strtolower((string) ($t['db_driver'] ?? 'sqlite')) === 'sqlite') {
                    $rel = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) ($t['db_name'] ?? '')), DIRECTORY_SEPARATOR);
                    $abs = $storageRoot . DIRECTORY_SEPARATOR . $rel;
                    if ($rel !== '' && is_file($abs)) {
                        $dbSizeBytes = (int) filesize($abs);
                    }
                }

                $t['effective_status'] = $eff;
                $t['is_lifetime'] = $summary['is_lifetime'];
                $t['days_remaining'] = $summary['days_remaining'];
                $t['db_size_bytes'] = $dbSizeBytes;
                $tenants[] = $t;
            }

            Env::load();
            $driver = strtoupper(Env::get('DB_CONNECTION', 'sqlite'));
            $auditLogs = $master->query('SELECT * FROM owner_audit_logs ORDER BY id DESC LIMIT 120')->fetchAll();
            $cronSecret = MasterDatabase::getSetting('CRON_SECRET', '');
            $smtpCfg = Mailer::getConfig();

            respondOwnerJson([
                'ok' => true,
                'kpis' => [
                    'total_tenants' => count($tenants),
                    'active_tenants' => $tenantCounts['active'],
                    'suspended_tenants' => $tenantCounts['suspended'],
                    'expired_tenants' => $tenantCounts['expired'],
                    'total_serials' => count($serials),
                    'available_serials' => $serialCounts['available'],
                    'activated_serials' => $serialCounts['activated'],
                    'revoked_serials' => $serialCounts['revoked'],
                ],
                'serials' => $serials,
                'tenants' => $tenants,
                'audit_logs' => $auditLogs,
                'platform' => MasterDatabase::getPlatformProfile(),
                'smtp' => [
                    'configured' => $smtpCfg['configured'],
                    'host' => $smtpCfg['host'],
                    'port' => $smtpCfg['port'],
                    'encryption' => $smtpCfg['encryption'],
                    'user' => $smtpCfg['user'],
                    'has_password' => $smtpCfg['pass'] !== '',
                    'from_email' => $smtpCfg['from_email'],
                    'from_name' => $smtpCfg['from_name'],
                ],
                'owner' => Auth::ownerProfile(),
                'using_default_password' => MasterDatabase::getSetting('OWNER_USING_DEFAULT_PW', '1') === '1',
                'db_driver' => $driver,
                'activate_base_url' => ownerBaseUrl() . '/activate.php?sn=',
                'cron_url' => ownerBaseUrl() . '/cron.php?key=' . rawurlencode($cronSecret),
                'backups' => BackupService::listBackups(),
                'cron_status' => [
                    'last_run_at' => MasterDatabase::getSetting('LAST_CRON_RUN_AT', ''),
                    'last_metrics_sync_at' => MasterDatabase::getSetting('LAST_METRICS_SYNC_AT', ''),
                    'last_backup_date' => MasterDatabase::getSetting('LAST_AUTO_BACKUP_DATE', ''),
                    'last_backup_file' => MasterDatabase::getSetting('LAST_AUTO_BACKUP_FILE', ''),
                    'cron_cli' => 'php ' . __DIR__ . DIRECTORY_SEPARATOR . 'cron.php',
                ],
            ]);
        }

        case 'generate_serials': {
            $created = TenantManager::createSerialKeys([
                'count' => (int) ($input['count'] ?? 1),
                'plan_name' => (string) ($input['plan_name'] ?? 'Pro Plan'),
                'duration_days' => (int) ($input['duration_days'] ?? 365),
                'max_brands' => (int) ($input['max_brands'] ?? 0),
                'max_branches' => (int) ($input['max_branches'] ?? 0),
                'max_users' => (int) ($input['max_users'] ?? 0),
                'max_storage_mb' => (int) ($input['max_storage_mb'] ?? 0),
                'customer_label' => (string) ($input['customer_label'] ?? ''),
                'customer_contact' => (string) ($input['customer_contact'] ?? ''),
                'notes' => (string) ($input['notes'] ?? ''),
            ]);

            $ownerEmail = (string) (Auth::ownerProfile()['email'] ?? 'Owner');
            MasterDatabase::logAudit(
                $ownerEmail,
                'generate_serials',
                'serial',
                count($created) . ' key(s)',
                'Plan: ' . ($input['plan_name'] ?? 'Pro Plan') . ', Keys: ' . implode(', ', array_column($created, 'serial_key'))
            );

            respondOwnerJson([
                'ok' => true,
                'message' => count($created) . ' serial number berhasil dibuat.',
                'created' => $created,
            ]);
        }

        case 'revoke_serial': {
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid serial ID.');
            }
            $chk = $master->prepare('SELECT status FROM license_keys WHERE id = ? LIMIT 1');
            $chk->execute([$id]);
            $st = $chk->fetchColumn();
            if ($st === false) {
                throw new RuntimeException('Serial not found.');
            }
            if (strtolower((string) $st) === 'activated') {
                throw new RuntimeException('Serial sudah diaktivasi. Untuk menonaktifkan customer, gunakan Suspend pada tab Workspaces.');
            }

            $upd = $master->prepare("UPDATE license_keys SET status = 'revoked', updated_at = ? WHERE id = ?");
            $upd->execute([date('Y-m-d H:i:s'), $id]);

            MasterDatabase::logAudit((string) (Auth::ownerProfile()['email'] ?? 'Owner'), 'revoke_serial', 'serial', '#' . $id, '');

            respondOwnerJson(['ok' => true, 'message' => 'Serial number revoked.']);
        }

        case 'delete_serial': {
            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid serial ID.');
            }
            $chk = $master->prepare('SELECT status FROM license_keys WHERE id = ? LIMIT 1');
            $chk->execute([$id]);
            $st = $chk->fetchColumn();
            if ($st === false) {
                throw new RuntimeException('Serial not found.');
            }
            if (strtolower((string) $st) === 'activated') {
                throw new RuntimeException('Serial yang sudah diaktivasi tidak dapat dihapus.');
            }

            $del = $master->prepare('DELETE FROM license_keys WHERE id = ?');
            $del->execute([$id]);

            MasterDatabase::logAudit((string) (Auth::ownerProfile()['email'] ?? 'Owner'), 'delete_serial', 'serial', '#' . $id, '');

            respondOwnerJson(['ok' => true, 'message' => 'Serial number deleted.']);
        }

        case 'toggle_tenant_status': {
            $tenantId = (int) ($input['tenant_id'] ?? 0);
            $tenant = MasterDatabase::findTenantById($tenantId);
            if (!$tenant) {
                throw new RuntimeException('Workspace not found.');
            }
            $current = strtolower((string) ($tenant['status'] ?? 'active'));
            $next = $current === 'active' ? 'suspended' : 'active';

            $upd = $master->prepare('UPDATE tenants SET status = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$next, date('Y-m-d H:i:s'), $tenantId]);

            MasterDatabase::logAudit(
                (string) (Auth::ownerProfile()['email'] ?? 'Owner'),
                'toggle_tenant_status',
                'tenant',
                (string) $tenant['workspace_name'],
                "Status changed to {$next}"
            );

            respondOwnerJson([
                'ok' => true,
                'status' => $next,
                'message' => $next === 'active'
                    ? "Workspace \"{$tenant['workspace_name']}\" diaktifkan kembali."
                    : "Workspace \"{$tenant['workspace_name']}\" disuspend.",
            ]);
        }

        case 'update_tenant_license': {
            $tenantId = (int) ($input['tenant_id'] ?? 0);
            $tenant = MasterDatabase::findTenantById($tenantId);
            if (!$tenant) {
                throw new RuntimeException('Workspace not found.');
            }

            $planName = trim((string) ($input['plan_name'] ?? $tenant['plan_name'])) ?: 'Pro Plan';
            $preset = trim((string) ($input['preset'] ?? ''));
            $customDate = trim((string) ($input['expires_at'] ?? ''));
            $newExpiresAt = (string) ($tenant['expires_at'] ?? '');

            $baseTs = time();
            if (!empty($tenant['expires_at'])) {
                $existingTs = strtotime((string) $tenant['expires_at']);
                if ($existingTs !== false && $existingTs > $baseTs) {
                    $baseTs = $existingTs;
                }
            }

            if ($preset === 'lifetime') {
                $newExpiresAt = '';
            } elseif ($preset === '+30d') {
                $newExpiresAt = date('Y-m-d H:i:s', strtotime('+30 days', $baseTs));
            } elseif ($preset === '+90d') {
                $newExpiresAt = date('Y-m-d H:i:s', strtotime('+90 days', $baseTs));
            } elseif ($preset === '+365d') {
                $newExpiresAt = date('Y-m-d H:i:s', strtotime('+365 days', $baseTs));
            } elseif ($preset === 'custom') {
                if ($customDate === '') {
                    $newExpiresAt = '';
                } else {
                    $ts = strtotime($customDate . (strlen($customDate) === 10 ? ' 23:59:59' : ''));
                    if ($ts === false) {
                        throw new RuntimeException('Format tanggal kedaluwarsa tidak valid.');
                    }
                    $newExpiresAt = date('Y-m-d H:i:s', $ts);
                }
            }

            $maxBrands = max(0, (int) ($input['max_brands'] ?? $tenant['max_brands'] ?? 0));
            $maxBranches = max(0, (int) ($input['max_branches'] ?? $tenant['max_branches'] ?? 0));
            $maxUsers = max(0, (int) ($input['max_users'] ?? $tenant['max_users'] ?? 0));
            $maxStorageMb = max(0, (int) ($input['max_storage_mb'] ?? $tenant['max_storage_mb'] ?? 0));

            $upd = $master->prepare('UPDATE tenants SET plan_name = ?, max_brands = ?, max_branches = ?, max_users = ?, max_storage_mb = ?, expires_at = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$planName, $maxBrands, $maxBranches, $maxUsers, $maxStorageMb, $newExpiresAt, date('Y-m-d H:i:s'), $tenantId]);

            MasterDatabase::logAudit(
                (string) (Auth::ownerProfile()['email'] ?? 'Owner'),
                'update_tenant_license',
                'tenant',
                (string) $tenant['workspace_name'],
                "Plan: {$planName}, Expires: " . ($newExpiresAt ?: 'Lifetime')
            );

            respondOwnerJson([
                'ok' => true,
                'message' => "Lisensi \"{$tenant['workspace_name']}\" diperbarui.",
            ]);
        }

        case 'delete_tenant': {
            $tenantId = (int) ($input['tenant_id'] ?? 0);
            $res = TenantManager::deleteTenantPermanently($tenantId, (string) (Auth::ownerProfile()['email'] ?? 'Owner'));
            respondOwnerJson([
                'ok' => true,
                'message' => "Workspace \"{$res['workspace_name']}\" beserta database & file uploadnya telah dihapus permanen.",
            ]);
        }

        case 'impersonate_tenant': {
            $tenantId = (int) ($input['tenant_id'] ?? 0);
            $tenant = MasterDatabase::findTenantById($tenantId);
            if (!$tenant) {
                throw new RuntimeException('Workspace tidak ditemukan.');
            }
            TenantManager::assertTenantLicenseValid($tenant);

            Database::setTenant((string) $tenant['tenant_code'], (string) $tenant['db_name'], true);
            $pdo = Database::connection();
            $admin = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'Super Admin' AND LOWER(status) = 'active' ORDER BY id ASC LIMIT 1")->fetch();
            if (!$admin) {
                $admin = $pdo->query("SELECT id, full_name, email FROM users WHERE LOWER(status) = 'active' ORDER BY id ASC LIMIT 1")->fetch();
            }
            if (!$admin) {
                throw new RuntimeException('Tidak ada user aktif di workspace ini.');
            }

            Auth::loginTenantUser((int) $admin['id'], $tenant);
            MasterDatabase::logAudit(
                (string) (Auth::ownerProfile()['email'] ?? 'Owner'),
                'impersonate_tenant',
                'tenant',
                (string) $tenant['workspace_name'],
                "Entered as {$admin['email']}"
            );

            respondOwnerJson([
                'ok' => true,
                'redirect_url' => 'index.php',
                'message' => "Masuk ke workspace \"{$tenant['workspace_name']}\" sebagai {$admin['full_name']}.",
            ]);
        }

        case 'reset_tenant_password': {
            $tenantId = (int) ($input['tenant_id'] ?? 0);
            $newPassword = (string) ($input['new_password'] ?? '');
            $res = TenantManager::resetTenantAdminPassword($tenantId, $newPassword);
            MasterDatabase::logAudit(
                (string) (Auth::ownerProfile()['email'] ?? 'Owner'),
                'reset_tenant_password',
                'tenant',
                $res['email'],
                "Tenant #{$tenantId}"
            );

            respondOwnerJson([
                'ok' => true,
                'message' => "Password admin ({$res['email']}) berhasil direset.",
            ]);
        }

        case 'save_platform_settings': {
            $name = trim((string) ($input['platform_name'] ?? 'Branchly')) ?: 'Branchly';
            $tagline = trim((string) ($input['platform_tagline'] ?? 'AI Multi-Brand Content, Asset Bank & Auto-Post Hub'));
            $logo = Security::sanitizeUrl((string) ($input['platform_logo_url'] ?? ''), true);
            $contact = Security::sanitizeUrl((string) ($input['platform_order_contact'] ?? ''), false);
            $publicLanding = !empty($input['public_landing_enabled']) ? '1' : '0';

            MasterDatabase::setSetting('PLATFORM_NAME', $name);
            MasterDatabase::setSetting('PLATFORM_TAGLINE', $tagline);
            MasterDatabase::setSetting('PLATFORM_LOGO_URL', $logo);
            MasterDatabase::setSetting('PLATFORM_ORDER_CONTACT', $contact);
            MasterDatabase::setSetting('PUBLIC_LANDING_ENABLED', $publicLanding);

            MasterDatabase::logAudit((string) (Auth::ownerProfile()['email'] ?? 'Owner'), 'save_platform_settings', 'platform', $name, "Landing: {$publicLanding}");

            respondOwnerJson([
                'ok' => true,
                'message' => 'Pengaturan platform disimpan.',
                'platform' => MasterDatabase::getPlatformProfile(),
            ]);
        }

        case 'save_smtp_settings': {
            $host = trim((string) ($input['smtp_host'] ?? ''));
            $port = max(1, (int) ($input['smtp_port'] ?? 465));
            $enc = strtolower(trim((string) ($input['smtp_encryption'] ?? 'ssl')));
            if (!in_array($enc, ['ssl', 'tls', 'none'], true)) {
                $enc = 'ssl';
            }
            $user = trim((string) ($input['smtp_user'] ?? ''));
            $pass = (string) ($input['smtp_pass'] ?? '');
            $fromEmail = trim((string) ($input['smtp_from_email'] ?? '')) ?: $user;
            $fromName = trim((string) ($input['smtp_from_name'] ?? ''));

            MasterDatabase::setSetting('SMTP_HOST', $host);
            MasterDatabase::setSetting('SMTP_PORT', (string) $port);
            MasterDatabase::setSetting('SMTP_ENCRYPTION', $enc);
            MasterDatabase::setSetting('SMTP_USER', $user);
            if ($pass !== '') {
                MasterDatabase::setSetting('SMTP_PASS', $pass);
            }
            MasterDatabase::setSetting('SMTP_FROM_EMAIL', $fromEmail);
            MasterDatabase::setSetting('SMTP_FROM_NAME', $fromName);

            MasterDatabase::logAudit((string) (Auth::ownerProfile()['email'] ?? 'Owner'), 'save_smtp_settings', 'platform', $host, "User: {$user}");

            respondOwnerJson([
                'ok' => true,
                'message' => 'Konfigurasi SMTP Email disimpan.',
            ]);
        }

        case 'test_smtp_email': {
            $to = trim((string) ($input['to_email'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Masukkan alamat email tujuan test yang valid.');
            }
            $plat = MasterDatabase::getPlatformProfile();
            $platName = $plat['platform_name'] ?: 'Branchly';
            Mailer::send(
                $to,
                "[{$platName}] Test Konfigurasi SMTP Berhasil",
                "<div style=\"font-family:Arial,sans-serif;padding:20px;\"><h3>SMTP {$platName} Aktif!</h3><p>Email ini membuktikan bahwa pengaturan SMTP Anda sudah berhasil mengirim email untuk fitur Lupa Password.</p></div>"
            );
            respondOwnerJson([
                'ok' => true,
                'message' => "Email test berhasil dikirim ke {$to}! Cek Inbox / Spam.",
            ]);
        }

        case 'change_owner_credentials': {
            $ownerId = Auth::ownerId();
            $currentPw = (string) ($input['current_password'] ?? '');
            $fullName = trim((string) ($input['full_name'] ?? ''));
            $email = strtolower(trim((string) ($input['email'] ?? '')));
            $newPw = (string) ($input['new_password'] ?? '');

            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Nama lengkap dan email owner yang valid wajib diisi.');
            }

            $stmt = $master->prepare('SELECT * FROM owner_accounts WHERE id = ? LIMIT 1');
            $stmt->execute([$ownerId]);
            $owner = $stmt->fetch();
            if (!$owner || !password_verify($currentPw, (string) ($owner['password_hash'] ?? ''))) {
                throw new RuntimeException('Password saat ini salah.');
            }

            $dup = $master->prepare('SELECT COUNT(*) FROM owner_accounts WHERE LOWER(email) = ? AND id != ?');
            $dup->execute([$email, $ownerId]);
            if ((int) $dup->fetchColumn() > 0) {
                throw new RuntimeException('Email tersebut sudah dipakai akun owner lain.');
            }

            $now = date('Y-m-d H:i:s');
            if ($newPw !== '') {
                if (strlen($newPw) < 8) {
                    throw new RuntimeException('Password baru minimal harus 8 karakter.');
                }
                $upd = $master->prepare('UPDATE owner_accounts SET full_name = ?, email = ?, password_hash = ?, updated_at = ? WHERE id = ?');
                $upd->execute([$fullName, $email, password_hash($newPw, PASSWORD_DEFAULT), $now, $ownerId]);
            } else {
                $upd = $master->prepare('UPDATE owner_accounts SET full_name = ?, email = ?, updated_at = ? WHERE id = ?');
                $upd->execute([$fullName, $email, $now, $ownerId]);
            }

            MasterDatabase::setSetting('OWNER_USING_DEFAULT_PW', '0');
            MasterDatabase::logAudit($email, 'change_owner_credentials', 'owner', $email, '');

            $refresh = $master->prepare('SELECT * FROM owner_accounts WHERE id = ? LIMIT 1');
            $refresh->execute([$ownerId]);
            $updatedOwner = $refresh->fetch();
            if ($updatedOwner) {
                Auth::loginOwner($updatedOwner);
            }

            respondOwnerJson([
                'ok' => true,
                'message' => 'Kredensial Owner berhasil diperbarui.',
                'owner' => Auth::ownerProfile(),
            ]);
        }

        case 'owner_run_backup': {
            $res = BackupService::createBackup(true);
            MasterDatabase::setSetting('LAST_AUTO_BACKUP_DATE', date('Y-m-d'));
            MasterDatabase::setSetting('LAST_AUTO_BACKUP_FILE', $res['filename']);
            MasterDatabase::logAudit(
                (string) (Auth::ownerProfile()['email'] ?? 'Owner'),
                'owner_run_backup',
                'backup',
                $res['filename'],
                "Files: {$res['files_count']}"
            );
            respondOwnerJson([
                'ok' => true,
                'backup' => $res,
                'backups' => BackupService::listBackups(),
                'message' => "Backup {$res['filename']} berhasil dibuat ({$res['files_count']} file).",
            ]);
        }

        case 'owner_delete_backup': {
            $file = (string) ($input['filename'] ?? '');
            BackupService::deleteBackup($file);
            MasterDatabase::logAudit(
                (string) (Auth::ownerProfile()['email'] ?? 'Owner'),
                'owner_delete_backup',
                'backup',
                $file,
                ''
            );
            respondOwnerJson([
                'ok' => true,
                'backups' => BackupService::listBackups(),
                'message' => "Backup {$file} berhasil dihapus.",
            ]);
        }

        default:
            throw new RuntimeException("Unknown owner action: {$action}");
    }
} catch (Throwable $e) {
    respondOwnerJson([
        'ok' => false,
        'error' => $e->getMessage(),
    ], 400);
}
