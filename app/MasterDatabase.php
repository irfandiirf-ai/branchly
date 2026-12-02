<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class MasterDatabase
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        Env::load();
        $driver = strtolower(Env::get('DB_CONNECTION', 'sqlite'));

        if ($driver === 'mysql') {
            $host = Env::get('DB_HOST', '127.0.0.1');
            $port = Env::get('DB_PORT', '3306');
            $rawDb = Env::get('DB_MASTER_DATABASE', '');
            if ($rawDb === '') {
                $rawDb = Env::get('DB_DATABASE', 'branchly_master');
            }
            $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $rawDb) ?: 'branchly_master';
            $user = Env::get('DB_USERNAME', 'root');
            $pass = Env::get('DB_PASSWORD', '');

            $serverPdo = new PDO(
                "mysql:host={$host};port={$port};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
            $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } else {
            $storageDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
            if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
                throw new RuntimeException('Failed to create storage directory for Master SQLite database.');
            }
            $dbPath = $storageDir . DIRECTORY_SEPARATOR . 'master.sqlite';
            $pdo = new PDO('sqlite:' . $dbPath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA foreign_keys = ON');
        }

        self::$pdo = $pdo;
        self::migrateAndSeed($pdo);

        return self::$pdo;
    }

    public static function resetConnection(): void
    {
        self::$pdo = null;
    }

    private static function migrateAndSeed(PDO $pdo): void
    {
        $isMysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $autoId = $isMysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        // 1. Owner / Vendor Accounts
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS owner_accounts (
                id {$autoId},
                full_name VARCHAR(120) NOT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        // 2. Commercial Serial Numbers / License Keys
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS license_keys (
                id {$autoId},
                serial_key VARCHAR(64) NOT NULL UNIQUE,
                plan_name VARCHAR(80) NOT NULL DEFAULT 'Pro Plan',
                duration_days INT NOT NULL DEFAULT 365,
                max_brands INT NOT NULL DEFAULT 0,
                max_branches INT NOT NULL DEFAULT 0,
                max_users INT NOT NULL DEFAULT 0,
                max_storage_mb INT NOT NULL DEFAULT 0,
                customer_label VARCHAR(150) DEFAULT '',
                customer_contact VARCHAR(150) DEFAULT '',
                notes TEXT,
                status VARCHAR(20) NOT NULL DEFAULT 'available',
                tenant_id INT DEFAULT 0,
                created_at VARCHAR(30) NOT NULL,
                activated_at VARCHAR(30) DEFAULT '',
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        self::ensureColumn($pdo, 'license_keys', 'max_brands', 'INT NOT NULL DEFAULT 0');
        self::ensureColumn($pdo, 'license_keys', 'max_branches', 'INT NOT NULL DEFAULT 0');
        self::ensureColumn($pdo, 'license_keys', 'max_users', 'INT NOT NULL DEFAULT 0');
        self::ensureColumn($pdo, 'license_keys', 'max_storage_mb', 'INT NOT NULL DEFAULT 0');

        // 3. Provisioned Customer Tenants (Each with its own DB)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tenants (
                id {$autoId},
                tenant_code VARCHAR(40) NOT NULL UNIQUE,
                workspace_name VARCHAR(150) NOT NULL,
                owner_name VARCHAR(120) NOT NULL,
                owner_email VARCHAR(150) NOT NULL,
                serial_key VARCHAR(64) NOT NULL,
                plan_name VARCHAR(80) NOT NULL DEFAULT 'Pro Plan',
                max_brands INT NOT NULL DEFAULT 0,
                max_branches INT NOT NULL DEFAULT 0,
                max_users INT NOT NULL DEFAULT 0,
                max_storage_mb INT NOT NULL DEFAULT 0,
                db_driver VARCHAR(20) NOT NULL DEFAULT 'sqlite',
                db_name VARCHAR(160) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                expires_at VARCHAR(30) DEFAULT '',
                activated_at VARCHAR(30) NOT NULL,
                last_login_at VARCHAR(30) DEFAULT '',
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        self::ensureColumn($pdo, 'tenants', 'max_brands', 'INT NOT NULL DEFAULT 0');
        self::ensureColumn($pdo, 'tenants', 'max_branches', 'INT NOT NULL DEFAULT 0');
        self::ensureColumn($pdo, 'tenants', 'max_users', 'INT NOT NULL DEFAULT 0');
        self::ensureColumn($pdo, 'tenants', 'max_storage_mb', 'INT NOT NULL DEFAULT 0');

        // 4. Global User Email -> Tenant Directory (for email-only auto-routed login)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tenant_user_directory (
                email VARCHAR(150) PRIMARY KEY,
                tenant_id INT NOT NULL,
                tenant_code VARCHAR(40) NOT NULL,
                role VARCHAR(40) NOT NULL DEFAULT 'Viewer',
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        // 5. Global Share Token -> Tenant Directory
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS share_link_directory (
                share_token VARCHAR(80) PRIMARY KEY,
                tenant_code VARCHAR(40) NOT NULL,
                created_at VARCHAR(30) NOT NULL
            )
        ");

        // 6. Platform / Master Settings
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS master_settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        // 7. Owner & License Audit Logs
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS owner_audit_logs (
                id {$autoId},
                actor VARCHAR(150) NOT NULL,
                action VARCHAR(80) NOT NULL,
                target_type VARCHAR(40) DEFAULT '',
                target_label VARCHAR(180) DEFAULT '',
                details TEXT,
                ip_address VARCHAR(60) DEFAULT '',
                created_at VARCHAR(30) NOT NULL
            )
        ");

        // 8. Customer Password Reset Tokens
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_reset_tokens (
                id {$autoId},
                token_hash VARCHAR(128) NOT NULL UNIQUE,
                email VARCHAR(150) NOT NULL,
                tenant_id INT NOT NULL,
                tenant_code VARCHAR(40) NOT NULL,
                expires_at VARCHAR(30) NOT NULL,
                used_at VARCHAR(30) DEFAULT '',
                created_at VARCHAR(30) NOT NULL
            )
        ");

        self::seedDefaultsIfEmpty($pdo);
        self::syncLegacySqliteIfPresent($pdo);
    }

    private static function ensureColumn(PDO $pdo, string $table, string $column, string $definition): void
    {
        $isMysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        if ($isMysql) {
            $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
            $stmt->execute([$column]);
            if (!$stmt->fetch()) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        } else {
            $cols = $pdo->query("PRAGMA table_info({$table})")->fetchAll();
            foreach ($cols as $c) {
                if (strcasecmp((string) $c['name'], $column) === 0) {
                    return;
                }
            }
            $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        }
    }

    private static function seedDefaultsIfEmpty(PDO $pdo): void
    {
        $now = date('Y-m-d H:i:s');

        $ownerCount = (int) $pdo->query('SELECT COUNT(*) FROM owner_accounts')->fetchColumn();
        if ($ownerCount === 0) {
            Env::load();
            $ownerEmail = strtolower(trim(Env::get('OWNER_EMAIL', 'owner@branchly.app'))) ?: 'owner@branchly.app';
            $ownerPass = Env::get('OWNER_PASSWORD', 'owner123456');
            if ($ownerPass === '') {
                $ownerPass = 'owner123456';
            }

            $ins = $pdo->prepare('
                INSERT INTO owner_accounts (full_name, email, password_hash, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?)
            ');
            $ins->execute([
                'Platform Owner',
                $ownerEmail,
                password_hash($ownerPass, PASSWORD_DEFAULT),
                $now,
                $now,
            ]);
        }

        $defaults = [
            'PLATFORM_NAME' => 'Branchly',
            'PLATFORM_TAGLINE' => 'AI Multi-Brand Content, Asset Bank & Auto-Post Hub',
            'PLATFORM_LOGO_URL' => '',
            'PLATFORM_ORDER_CONTACT' => '',
            'PUBLIC_LANDING_ENABLED' => '0',
            'CRON_SECRET' => bin2hex(random_bytes(16)),
            'OWNER_USING_DEFAULT_PW' => Env::get('OWNER_PASSWORD', '') === '' ? '1' : '0',
        ];

        $chk = $pdo->prepare('SELECT COUNT(*) FROM master_settings WHERE setting_key = ?');
        $insSet = $pdo->prepare('INSERT INTO master_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)');
        foreach ($defaults as $k => $v) {
            $chk->execute([$k]);
            if ((int) $chk->fetchColumn() === 0) {
                $insSet->execute([$k, $v, $now]);
            }
        }
    }

    private static function syncLegacySqliteIfPresent(PDO $master): void
    {
        $driver = (string) $master->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'sqlite') {
            return;
        }

        $legacyPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'branchly.sqlite';
        if (!is_file($legacyPath)) {
            return;
        }

        $tenantCount = (int) $master->query('SELECT COUNT(*) FROM tenants')->fetchColumn();
        if ($tenantCount > 0) {
            return;
        }

        try {
            $legacyPdo = new PDO('sqlite:' . $legacyPath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            $now = date('Y-m-d H:i:s');
            $workspaceName = 'Branchly';
            $ownerName = 'Admin User';
            $ownerEmail = 'admin@branchly.app';

            $hasSettings = (bool) $legacyPdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='app_settings'")->fetchColumn();
            if ($hasSettings) {
                $wsStmt = $legacyPdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = 'WORKSPACE_NAME' LIMIT 1");
                $wsStmt->execute();
                $wsVal = trim((string) ($wsStmt->fetchColumn() ?: ''));
                if ($wsVal !== '') {
                    $workspaceName = $wsVal;
                }
            }

            $users = [];
            $hasUsers = (bool) $legacyPdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
            if ($hasUsers) {
                $users = $legacyPdo->query('SELECT full_name, email, role FROM users ORDER BY id ASC')->fetchAll();
                foreach ($users as $u) {
                    if (strcasecmp((string) ($u['role'] ?? ''), 'Super Admin') === 0) {
                        $ownerName = (string) ($u['full_name'] ?: $ownerName);
                        $ownerEmail = strtolower(trim((string) ($u['email'] ?: $ownerEmail)));
                        break;
                    }
                }
                if ($ownerEmail === 'admin@branchly.app' && isset($users[0])) {
                    $ownerName = (string) ($users[0]['full_name'] ?: $ownerName);
                    $ownerEmail = strtolower(trim((string) ($users[0]['email'] ?: $ownerEmail)));
                }
            }

            $insTenant = $master->prepare('
                INSERT INTO tenants
                (tenant_code, workspace_name, owner_name, owner_email, serial_key, plan_name, db_driver, db_name, status, expires_at, activated_at, last_login_at, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insTenant->execute([
                'legacy_default',
                $workspaceName,
                $ownerName,
                $ownerEmail,
                'LEGACY-DEFAULT',
                'Legacy Workspace',
                'sqlite',
                'branchly.sqlite',
                'active',
                '',
                $now,
                '',
                $now,
                $now,
            ]);
            $tenantId = (int) $master->lastInsertId();

            if ($users !== []) {
                $insDir = $master->prepare('
                    INSERT OR REPLACE INTO tenant_user_directory (email, tenant_id, tenant_code, role, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                foreach ($users as $u) {
                    $em = strtolower(trim((string) ($u['email'] ?? '')));
                    if ($em !== '') {
                        $insDir->execute([$em, $tenantId, 'legacy_default', (string) ($u['role'] ?? 'Viewer'), $now, $now]);
                    }
                }
            }

            $hasShares = (bool) $legacyPdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='asset_share_links'")->fetchColumn();
            if ($hasShares) {
                $tokens = $legacyPdo->query('SELECT share_token FROM asset_share_links')->fetchAll();
                $insShare = $master->prepare('
                    INSERT OR REPLACE INTO share_link_directory (share_token, tenant_code, created_at)
                    VALUES (?, ?, ?)
                ');
                foreach ($tokens as $t) {
                    $tok = trim((string) ($t['share_token'] ?? ''));
                    if ($tok !== '') {
                        $insShare->execute([$tok, 'legacy_default', $now]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal if legacy sqlite cannot be read
        }
    }

    public static function getSetting(string $key, string $default = ''): string
    {
        $pdo = self::connection();
        $stmt = $pdo->prepare('SELECT setting_value FROM master_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if ($row && array_key_exists('setting_value', $row) && $row['setting_value'] !== null) {
            $val = (string) $row['setting_value'];
            if ($val !== '' || $default === '') {
                return $val;
            }
        }
        return $default;
    }

    public static function setSetting(string $key, string $value): void
    {
        $pdo = self::connection();
        $now = date('Y-m-d H:i:s');
        $chk = $pdo->prepare('SELECT COUNT(*) FROM master_settings WHERE setting_key = ?');
        $chk->execute([$key]);
        if ((int) $chk->fetchColumn() > 0) {
            $upd = $pdo->prepare('UPDATE master_settings SET setting_value = ?, updated_at = ? WHERE setting_key = ?');
            $upd->execute([$value, $now, $key]);
        } else {
            $ins = $pdo->prepare('INSERT INTO master_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)');
            $ins->execute([$key, $value, $now]);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function getPlatformProfile(): array
    {
        return [
            'platform_name' => self::getSetting('PLATFORM_NAME', 'Branchly'),
            'platform_tagline' => self::getSetting('PLATFORM_TAGLINE', 'AI Multi-Brand Content, Asset Bank & Auto-Post Hub'),
            'platform_logo_url' => self::getSetting('PLATFORM_LOGO_URL', ''),
            'platform_order_contact' => self::getSetting('PLATFORM_ORDER_CONTACT', ''),
            'public_landing_enabled' => self::getSetting('PUBLIC_LANDING_ENABLED', '0'),
        ];
    }

    public static function logAudit(string $actor, string $action, string $targetType = '', string $targetLabel = '', string $details = ''): void
    {
        try {
            $pdo = self::connection();
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? (PHP_SAPI === 'cli' ? 'CLI' : ''));
            $ins = $pdo->prepare('
                INSERT INTO owner_audit_logs (actor, action, target_type, target_label, details, ip_address, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                substr(trim($actor) ?: 'System', 0, 150),
                substr(trim($action), 0, 80),
                substr(trim($targetType), 0, 40),
                substr(trim($targetLabel), 0, 180),
                $details,
                substr($ip, 0, 60),
                date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Non-fatal audit logging
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findTenantByEmail(string $email): ?array
    {
        $clean = strtolower(trim($email));
        if ($clean === '') {
            return null;
        }
        $pdo = self::connection();
        $stmt = $pdo->prepare('
            SELECT t.*
            FROM tenant_user_directory d
            INNER JOIN tenants t ON t.id = d.tenant_id
            WHERE LOWER(d.email) = ?
            LIMIT 1
        ');
        $stmt->execute([$clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findTenantByCode(string $tenantCode): ?array
    {
        $clean = trim($tenantCode);
        if ($clean === '') {
            return null;
        }
        $pdo = self::connection();
        $stmt = $pdo->prepare('SELECT * FROM tenants WHERE tenant_code = ? LIMIT 1');
        $stmt->execute([$clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findTenantById(int $tenantId): ?array
    {
        if ($tenantId <= 0) {
            return null;
        }
        $pdo = self::connection();
        $stmt = $pdo->prepare('SELECT * FROM tenants WHERE id = ? LIMIT 1');
        $stmt->execute([$tenantId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function registerUserEmail(string $email, int $tenantId, string $tenantCode, string $role = 'Viewer'): void
    {
        $clean = strtolower(trim($email));
        if ($clean === '' || $tenantId <= 0 || $tenantCode === '') {
            return;
        }
        $pdo = self::connection();
        $now = date('Y-m-d H:i:s');

        $chk = $pdo->prepare('SELECT tenant_id FROM tenant_user_directory WHERE LOWER(email) = ? LIMIT 1');
        $chk->execute([$clean]);
        $existingTenantId = $chk->fetchColumn();

        if ($existingTenantId !== false) {
            if ((int) $existingTenantId !== $tenantId) {
                throw new RuntimeException('This email address is already registered in another workspace.');
            }
            $upd = $pdo->prepare('UPDATE tenant_user_directory SET tenant_code = ?, role = ?, updated_at = ? WHERE LOWER(email) = ?');
            $upd->execute([$tenantCode, $role, $now, $clean]);
            return;
        }

        $ins = $pdo->prepare('
            INSERT INTO tenant_user_directory (email, tenant_id, tenant_code, role, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([$clean, $tenantId, $tenantCode, $role, $now, $now]);
    }

    public static function removeUserEmail(string $email): void
    {
        $clean = strtolower(trim($email));
        if ($clean === '') {
            return;
        }
        $pdo = self::connection();
        $del = $pdo->prepare('DELETE FROM tenant_user_directory WHERE LOWER(email) = ?');
        $del->execute([$clean]);
    }

    public static function updateTenantWorkspaceName(int $tenantId, string $workspaceName): void
    {
        if ($tenantId <= 0) {
            return;
        }
        $pdo = self::connection();
        $upd = $pdo->prepare('UPDATE tenants SET workspace_name = ?, updated_at = ? WHERE id = ?');
        $upd->execute([trim($workspaceName) ?: 'Branchly', date('Y-m-d H:i:s'), $tenantId]);
    }

    public static function touchTenantLastLogin(int $tenantId): void
    {
        if ($tenantId <= 0) {
            return;
        }
        $pdo = self::connection();
        $now = date('Y-m-d H:i:s');
        $upd = $pdo->prepare('UPDATE tenants SET last_login_at = ?, updated_at = ? WHERE id = ?');
        $upd->execute([$now, $now, $tenantId]);
    }

    public static function registerShareToken(string $token, string $tenantCode): void
    {
        $cleanToken = trim($token);
        $cleanCode = trim($tenantCode);
        if ($cleanToken === '' || $cleanCode === '') {
            return;
        }
        $pdo = self::connection();
        $chk = $pdo->prepare('SELECT COUNT(*) FROM share_link_directory WHERE share_token = ?');
        $chk->execute([$cleanToken]);
        if ((int) $chk->fetchColumn() > 0) {
            $upd = $pdo->prepare('UPDATE share_link_directory SET tenant_code = ? WHERE share_token = ?');
            $upd->execute([$cleanCode, $cleanToken]);
            return;
        }
        $ins = $pdo->prepare('INSERT INTO share_link_directory (share_token, tenant_code, created_at) VALUES (?, ?, ?)');
        $ins->execute([$cleanToken, $cleanCode, date('Y-m-d H:i:s')]);
    }

    public static function removeShareToken(string $token): void
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return;
        }
        $pdo = self::connection();
        $del = $pdo->prepare('DELETE FROM share_link_directory WHERE share_token = ?');
        $del->execute([$cleanToken]);
    }

    public static function findShareLinkTenant(string $token): ?string
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return null;
        }
        $pdo = self::connection();
        $stmt = $pdo->prepare('SELECT tenant_code FROM share_link_directory WHERE share_token = ? LIMIT 1');
        $stmt->execute([$cleanToken]);
        $code = $stmt->fetchColumn();
        return $code ? (string) $code : null;
    }
}
