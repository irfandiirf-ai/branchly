<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $activeTenantCode = null;
    private static ?string $activeDbName = null;
    private static bool $skipDemoSeed = false;

    public static function setTenant(?string $tenantCode, ?string $dbName = null, bool $skipDemoSeed = false): void
    {
        $cleanCode = $tenantCode !== null ? (preg_replace('/[^a-zA-Z0-9_-]/', '', trim($tenantCode)) ?: '') : null;
        if ($cleanCode === '') {
            $cleanCode = null;
        }
        $cleanDb = $dbName !== null ? trim($dbName) : null;
        if ($cleanDb === '') {
            $cleanDb = null;
        }

        if (
            self::$activeTenantCode !== $cleanCode
            || self::$activeDbName !== $cleanDb
            || self::$skipDemoSeed !== $skipDemoSeed
        ) {
            self::$pdo = null;
        }

        self::$activeTenantCode = $cleanCode;
        self::$activeDbName = $cleanDb;
        self::$skipDemoSeed = $skipDemoSeed;
    }

    public static function getTenantCode(): ?string
    {
        return self::$activeTenantCode;
    }

    public static function getDbName(): ?string
    {
        return self::$activeDbName;
    }

    public static function getSkipDemoSeed(): bool
    {
        return self::$skipDemoSeed;
    }

    public static function resetConnection(): void
    {
        self::$pdo = null;
    }

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $tenantCode = self::$activeTenantCode;
        $tenantDbName = self::$activeDbName;
        if ($tenantCode === null && class_exists(Auth::class)) {
            $sessCode = Auth::loggedInTenantCode();
            if ($sessCode !== '') {
                $tenantCode = preg_replace('/[^a-zA-Z0-9_-]/', '', $sessCode) ?: null;
                $sessDb = Auth::loggedInTenantDb();
                if ($sessDb !== '') {
                    $tenantDbName = $sessDb;
                }
            }
        }

        Env::load();
        $driver = strtolower(Env::get('DB_CONNECTION', 'sqlite'));

        if ($driver === 'mysql') {
            $host = Env::get('DB_HOST', '127.0.0.1');
            $port = Env::get('DB_PORT', '3306');
            if ($tenantDbName !== null && $tenantDbName !== '') {
                $rawDb = $tenantDbName;
            } elseif ($tenantCode !== null && $tenantCode !== '') {
                $prefix = Env::get('DB_TENANT_PREFIX', 'branchly_');
                $rawDb = $prefix . $tenantCode;
            } else {
                $rawDb = Env::get('DB_DATABASE', 'branchly_hub');
            }
            $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', $rawDb) ?: 'branchly_hub';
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
                throw new RuntimeException('Failed to create storage directory for SQLite database.');
            }
            $tenantsDir = $storageDir . DIRECTORY_SEPARATOR . 'tenants';
            if (!is_dir($tenantsDir)) {
                @mkdir($tenantsDir, 0775, true);
            }
            $htaccessPath = $tenantsDir . DIRECTORY_SEPARATOR . '.htaccess';
            if (is_dir($tenantsDir) && !is_file($htaccessPath)) {
                @file_put_contents($htaccessPath, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
            }

            if ($tenantDbName !== null && $tenantDbName !== '') {
                $rel = ltrim(str_replace('\\', '/', $tenantDbName), '/');
                if (str_contains($rel, '..') || !preg_match('/^[a-zA-Z0-9_.\-\/]+$/', $rel)) {
                    throw new RuntimeException('Invalid tenant database path.');
                }
                $dbPath = $storageDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                $parentDir = dirname($dbPath);
                if (!is_dir($parentDir) && !mkdir($parentDir, 0775, true) && !is_dir($parentDir)) {
                    throw new RuntimeException('Failed to create tenant database directory.');
                }
            } elseif ($tenantCode !== null && $tenantCode !== '') {
                $dbPath = $tenantsDir . DIRECTORY_SEPARATOR . $tenantCode . '.sqlite';
            } else {
                $dbPath = $storageDir . DIRECTORY_SEPARATOR . 'branchly.sqlite';
            }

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

    private static function migrateAndSeed(PDO $pdo): void
    {
        $isMysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $autoId = $isMysql ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        // 1. Brands
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS brand_guidelines (
                id {$autoId},
                brand VARCHAR(80) NOT NULL UNIQUE,
                logo_url VARCHAR(500) DEFAULT '',
                hq_location VARCHAR(150) DEFAULT '',
                website_url VARCHAR(500) DEFAULT '',
                instagram_url VARCHAR(300) DEFAULT '',
                tiktok_url VARCHAR(300) DEFAULT '',
                persona_tone TEXT NOT NULL,
                kata_kunci_wajib TEXT NOT NULL,
                larangan_aturan TEXT NOT NULL
            )
        ");

        self::ensureColumn($pdo, 'brand_guidelines', 'logo_url', "VARCHAR(500) DEFAULT ''");
        self::ensureColumn($pdo, 'brand_guidelines', 'hq_location', "VARCHAR(150) DEFAULT ''");
        self::ensureColumn($pdo, 'brand_guidelines', 'website_url', "VARCHAR(500) DEFAULT ''");
        self::ensureColumn($pdo, 'brand_guidelines', 'instagram_url', "VARCHAR(300) DEFAULT ''");
        self::ensureColumn($pdo, 'brand_guidelines', 'tiktok_url', "VARCHAR(300) DEFAULT ''");

        // 2. Branches (+ Optional Per-Branch IG/TikTok API Credentials)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS master_cabang (
                branch_id VARCHAR(32) PRIMARY KEY,
                brand VARCHAR(80) NOT NULL,
                nama_cabang VARCHAR(150) NOT NULL,
                logo_url VARCHAR(500) DEFAULT '',
                kota VARCHAR(100) NOT NULL,
                alamat_lokasi VARCHAR(300) DEFAULT '',
                ig_handle VARCHAR(100) DEFAULT '',
                instagram_url VARCHAR(300) DEFAULT '',
                tiktok_handle VARCHAR(100) DEFAULT '',
                tiktok_url VARCHAR(300) DEFAULT '',
                whatsapp_url VARCHAR(300) DEFAULT '',
                hashtag_wajib TEXT,
                url_landing_page VARCHAR(500) NOT NULL,
                fokus_konten TEXT,
                ig_business_id VARCHAR(100) DEFAULT '',
                ig_access_token TEXT,
                tiktok_access_token TEXT
            )
        ");

        self::ensureColumn($pdo, 'master_cabang', 'logo_url', "VARCHAR(500) DEFAULT ''");
        self::ensureColumn($pdo, 'master_cabang', 'alamat_lokasi', "VARCHAR(300) DEFAULT ''");
        self::ensureColumn($pdo, 'master_cabang', 'instagram_url', "VARCHAR(300) DEFAULT ''");
        self::ensureColumn($pdo, 'master_cabang', 'tiktok_url', "VARCHAR(300) DEFAULT ''");
        self::ensureColumn($pdo, 'master_cabang', 'whatsapp_url', "VARCHAR(300) DEFAULT ''");
        self::ensureColumn($pdo, 'master_cabang', 'ig_business_id', "VARCHAR(100) DEFAULT ''");
        self::ensureColumn($pdo, 'master_cabang', 'ig_access_token', 'TEXT');
        self::ensureColumn($pdo, 'master_cabang', 'tiktok_access_token', 'TEXT');

        // 3. Users & Auth Credentials
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id {$autoId},
                full_name VARCHAR(120) NOT NULL,
                email VARCHAR(150) NOT NULL UNIQUE,
                password_hash VARCHAR(255) DEFAULT '',
                job_title VARCHAR(120) DEFAULT '',
                photo_url VARCHAR(500) DEFAULT '',
                role VARCHAR(40) NOT NULL DEFAULT 'Content Creator',
                status VARCHAR(20) NOT NULL DEFAULT 'Active',
                created_at VARCHAR(30) NOT NULL
            )
        ");

        self::ensureColumn($pdo, 'users', 'password_hash', "VARCHAR(255) DEFAULT ''");

        // 4. Content Generator (Title, Pillar, Funnel, Hashtags)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS content_generator (
                id {$autoId},
                tanggal_tayang VARCHAR(20) NOT NULL,
                branch_id VARCHAR(32) NOT NULL,
                judul_konten VARCHAR(200) DEFAULT '',
                pillar_konten VARCHAR(100) DEFAULT 'Product Showcase',
                funnel_stage VARCHAR(80) DEFAULT 'TOFU (Awareness)',
                custom_hashtags TEXT,
                sumber_konten VARCHAR(500) DEFAULT '',
                poin_utama_materi TEXT NOT NULL,
                tujuan_cta VARCHAR(100) NOT NULL,
                utm_link_otomatis VARCHAR(600) NOT NULL,
                output_ig_caption TEXT,
                output_tiktok_script TEXT,
                status VARCHAR(30) NOT NULL DEFAULT 'Pending',
                model_used VARCHAR(100) DEFAULT '',
                error_message TEXT,
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        self::ensureColumn($pdo, 'content_generator', 'judul_konten', "VARCHAR(200) DEFAULT ''");
        self::ensureColumn($pdo, 'content_generator', 'pillar_konten', "VARCHAR(100) DEFAULT 'Product Showcase'");
        self::ensureColumn($pdo, 'content_generator', 'funnel_stage', "VARCHAR(80) DEFAULT 'TOFU (Awareness)'");
        self::ensureColumn($pdo, 'content_generator', 'custom_hashtags', 'TEXT');

        // 5. Monthly Published Content Insights (+ Leads, SPK & Conversion Rate)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS content_insights (
                id {$autoId},
                content_id INT DEFAULT 0,
                post_date VARCHAR(20) NOT NULL,
                branch_id VARCHAR(32) NOT NULL,
                brand VARCHAR(80) NOT NULL,
                platform VARCHAR(40) NOT NULL,
                post_title VARCHAR(200) NOT NULL,
                pillar_konten VARCHAR(100) DEFAULT 'Product Showcase',
                funnel_stage VARCHAR(80) DEFAULT 'TOFU (Awareness)',
                post_url VARCHAR(500) DEFAULT '',
                views INT DEFAULT 0,
                reach INT DEFAULT 0,
                likes INT DEFAULT 0,
                comments INT DEFAULT 0,
                shares INT DEFAULT 0,
                saves INT DEFAULT 0,
                link_clicks INT DEFAULT 0,
                leads_count INT DEFAULT 0,
                spk_count INT DEFAULT 0,
                engagement_rate DECIMAL(6,2) DEFAULT 0,
                conversion_rate DECIMAL(6,2) DEFAULT 0,
                notes TEXT,
                source_mode VARCHAR(20) DEFAULT 'Manual',
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        self::ensureColumn($pdo, 'content_insights', 'leads_count', 'INT DEFAULT 0');
        self::ensureColumn($pdo, 'content_insights', 'spk_count', 'INT DEFAULT 0');
        self::ensureColumn($pdo, 'content_insights', 'conversion_rate', 'DECIMAL(6,2) DEFAULT 0');

        // 6. Bank Assets (Google Drive API + Local Hybrid Vault)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS brand_assets (
                id {$autoId},
                title VARCHAR(220) NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_path VARCHAR(500) DEFAULT '',
                mime_type VARCHAR(120) DEFAULT 'application/octet-stream',
                file_size BIGINT DEFAULT 0,
                asset_type VARCHAR(40) DEFAULT 'Image',
                brand VARCHAR(80) NOT NULL,
                branch_id VARCHAR(32) DEFAULT '',
                tags TEXT,
                description TEXT,
                storage_provider VARCHAR(40) DEFAULT 'Local Vault',
                gdrive_file_id VARCHAR(160) DEFAULT '',
                gdrive_web_link VARCHAR(500) DEFAULT '',
                gdrive_download_link VARCHAR(500) DEFAULT '',
                thumbnail_url VARCHAR(500) DEFAULT '',
                uploaded_by VARCHAR(120) DEFAULT '',
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        // 7. External Batch Asset Share Links (Optional Password & Expiration Time)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS asset_share_links (
                id {$autoId},
                share_token VARCHAR(80) NOT NULL UNIQUE,
                title VARCHAR(220) NOT NULL,
                asset_ids_json TEXT NOT NULL,
                has_password INT DEFAULT 0,
                password_hash VARCHAR(255) DEFAULT '',
                expires_at VARCHAR(30) DEFAULT '',
                access_count INT DEFAULT 0,
                is_revoked INT DEFAULT 0,
                created_by VARCHAR(120) DEFAULT '',
                created_at VARCHAR(30) NOT NULL
            )
        ");

        // 8. Auto-Post Scheduler & Instant Publisher (Instagram & TikTok)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS scheduled_posts (
                id {$autoId},
                content_id INT DEFAULT 0,
                asset_id INT DEFAULT 0,
                branch_id VARCHAR(32) NOT NULL,
                brand VARCHAR(80) NOT NULL,
                post_title VARCHAR(200) NOT NULL,
                platforms_json VARCHAR(120) NOT NULL,
                ig_media_type VARCHAR(30) DEFAULT 'REELS',
                media_url VARCHAR(500) DEFAULT '',
                caption_ig TEXT,
                caption_tiktok TEXT,
                publish_mode VARCHAR(20) DEFAULT 'Scheduled',
                scheduled_at VARCHAR(30) NOT NULL,
                status VARCHAR(30) DEFAULT 'Scheduled',
                ig_post_id VARCHAR(120) DEFAULT '',
                tiktok_publish_id VARCHAR(120) DEFAULT '',
                external_urls_json TEXT,
                result_log TEXT,
                created_by VARCHAR(120) DEFAULT '',
                published_at VARCHAR(30) DEFAULT '',
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        // 9. Website Audit Log
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS website_audit_log (
                id {$autoId},
                url_halaman VARCHAR(500) NOT NULL,
                brand VARCHAR(80) NOT NULL,
                status_http INT DEFAULT 0,
                response_time_ms INT DEFAULT 0,
                promo_berakhir VARCHAR(120) DEFAULT '-',
                catatan_audit TEXT,
                terakhir_dicek VARCHAR(30) DEFAULT ''
            )
        ");

        // 10. App & Workspace Settings
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS app_settings (
                setting_key VARCHAR(100) PRIMARY KEY,
                setting_value TEXT,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        // 11. Campaign Content Performance (Monthly IG & TikTok + Ads Spend + CPE + Sales)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS campaign_contents (
                id {$autoId},
                post_date VARCHAR(20) NOT NULL,
                branch_id VARCHAR(32) DEFAULT '',
                platform VARCHAR(30) NOT NULL DEFAULT 'Instagram',
                post_title VARCHAR(200) DEFAULT '',
                content_url VARCHAR(500) NOT NULL,
                thumbnail_url VARCHAR(500) DEFAULT '',
                likes INT DEFAULT 0,
                views INT DEFAULT 0,
                comments INT DEFAULT 0,
                leads_count INT DEFAULT 0,
                ad_spend DECIMAL(14,2) DEFAULT 0,
                cpe DECIMAL(14,2) DEFAULT 0,
                sales_name VARCHAR(120) NOT NULL,
                notes TEXT,
                created_at VARCHAR(30) NOT NULL,
                updated_at VARCHAR(30) NOT NULL
            )
        ");

        self::ensureColumn($pdo, 'campaign_contents', 'branch_id', "VARCHAR(32) DEFAULT ''");

        // 12. External Campaign Report Share Links
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS campaign_share_links (
                id {$autoId},
                share_token VARCHAR(80) UNIQUE NOT NULL,
                title VARCHAR(180) NOT NULL,
                month_key VARCHAR(16) NOT NULL,
                branch_id VARCHAR(32) DEFAULT '',
                brand VARCHAR(80) DEFAULT '',
                has_password TINYINT(1) DEFAULT 0,
                password_hash VARCHAR(255) DEFAULT '',
                expires_at VARCHAR(30) DEFAULT '',
                is_revoked TINYINT(1) DEFAULT 0,
                access_count INT DEFAULT 0,
                created_by VARCHAR(100) DEFAULT '',
                created_at VARCHAR(30) NOT NULL
            )
        ");

        // 13. Per-Workspace User Activity Audit Log
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS workspace_audit_logs (
                id {$autoId},
                user_id INT DEFAULT 0,
                user_name VARCHAR(120) DEFAULT '',
                user_email VARCHAR(160) DEFAULT '',
                user_role VARCHAR(60) DEFAULT '',
                action VARCHAR(80) NOT NULL,
                entity_type VARCHAR(80) DEFAULT '',
                entity_id VARCHAR(80) DEFAULT '',
                summary TEXT,
                ip_address VARCHAR(64) DEFAULT '',
                created_at VARCHAR(30) NOT NULL
            )
        ");

        // Upgrade & seed V8
        $initCheck = $pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = 'INITIALIZED_V8' LIMIT 1");
        $initCheck->execute();
        if (!$initCheck->fetchColumn()) {
            if (!self::$skipDemoSeed) {
                $hasAnyBrand = (int) $pdo->query('SELECT COUNT(*) FROM brand_guidelines')->fetchColumn() > 0;
                if (!$hasAnyBrand) {
                    self::applyPreset($pdo, 'generic', false);
                } else {
                    self::seedDefaultUsersIfEmpty($pdo);

                    // Backfill default password hash ('admin123') on existing users if missing
                    $defaultHash = password_hash('admin123', PASSWORD_DEFAULT);
                    $uRows = $pdo->query("SELECT id, password_hash FROM users")->fetchAll();
                    $uUpd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    foreach ($uRows as $ur) {
                        if (trim((string) ($ur['password_hash'] ?? '')) === '') {
                            $uUpd->execute([$defaultHash, (int) $ur['id']]);
                        }
                    }

                    // Backfill realistic Leads, SPK & Conversion Rate on existing insights if 0
                    self::seedSampleMonthlyInsightsIfEmpty($pdo);
                    $insRows = $pdo->query('SELECT id, funnel_stage, link_clicks, leads_count, spk_count FROM content_insights')->fetchAll();
                    $insUpd = $pdo->prepare('UPDATE content_insights SET leads_count = ?, spk_count = ?, conversion_rate = ? WHERE id = ?');
                    foreach ($insRows as $idx => $ir) {
                        $curLeads = (int) ($ir['leads_count'] ?? 0);
                        $curSpk = (int) ($ir['spk_count'] ?? 0);
                        if ($curLeads === 0 && $curSpk === 0) {
                            $clicks = max(10, (int) ($ir['link_clicks'] ?? 80));
                            $isBofu = stripos((string) $ir['funnel_stage'], 'bofu') !== false || stripos((string) $ir['funnel_stage'], 'conver') !== false;
                            $isMofu = stripos((string) $ir['funnel_stage'], 'mofu') !== false || stripos((string) $ir['funnel_stage'], 'consider') !== false;
                            $leadMult = $isBofu ? 0.095 : ($isMofu ? 0.068 : 0.042);
                            $spkMult = $isBofu ? 0.28 : ($isMofu ? 0.19 : 0.12);

                            $leads = max(3, (int) round($clicks * $leadMult) + ($idx % 3));
                            $spk = max(1, (int) round($leads * $spkMult));
                            $cvr = self::calcConversionRate($leads, $spk);
                            $insUpd->execute([$leads, $spk, $cvr, (int) $ir['id']]);
                        }
                    }

                    self::seedSampleAssetsIfEmpty($pdo);
                    self::seedSampleScheduledPostsIfEmpty($pdo);
                }
            }
            self::setSettingWithPdo($pdo, 'INITIALIZED_V8', '1');
        }

        // Always keep Insights & Auto-Posts connected to a Content Hub brief
        self::linkOrphanRecordsToBriefs($pdo);
    }

    /**
     * Returns a valid content_generator.id for the given data. Re-uses the provided ID if it exists,
     * otherwise matches by branch + title, otherwise creates a new brief so every record stays connected.
     *
     * @param array<string, mixed> $d keys: branch_id, title, pillar, funnel, date, notes, platform, caption
     */
    public static function ensureBrief(PDO $pdo, int $contentId, array $d, string $statusIfNew = 'Published'): int
    {
        if ($contentId > 0) {
            $chk = $pdo->prepare('SELECT id FROM content_generator WHERE id = ? LIMIT 1');
            $chk->execute([$contentId]);
            if ($chk->fetchColumn()) {
                return $contentId;
            }
        }

        $branchId = strtoupper(trim((string) ($d['branch_id'] ?? '')));
        $title = trim((string) ($d['title'] ?? '')) ?: 'Campaign Post';

        if ($branchId !== '') {
            $match = $pdo->prepare('SELECT id FROM content_generator WHERE branch_id = ? AND LOWER(judul_konten) = LOWER(?) ORDER BY id DESC LIMIT 1');
            $match->execute([$branchId, $title]);
            $foundId = (int) ($match->fetchColumn() ?: 0);
            if ($foundId > 0) {
                return $foundId;
            }
        }

        $bStmt = $pdo->prepare('SELECT * FROM master_cabang WHERE branch_id = ? LIMIT 1');
        $bStmt->execute([$branchId]);
        $branch = $bStmt->fetch();
        if (!$branch) {
            $branch = $pdo->query('SELECT * FROM master_cabang ORDER BY branch_id ASC LIMIT 1')->fetch();
            if (!$branch) {
                return 0;
            }
            $branchId = (string) $branch['branch_id'];
        }

        $ctaList = array_values(array_filter(array_map('trim', explode(',', self::getSetting('CTA_OPTIONS', 'Learn More')))));
        $now = date('Y-m-d H:i:s');
        $platform = trim((string) ($d['platform'] ?? ''));
        $notes = trim((string) ($d['notes'] ?? ''));
        $brief = $notes !== ''
            ? $notes
            : ('Published ' . ($platform !== '' ? $platform . ' ' : '') . 'post: ' . $title . ' (auto-linked brief).');

        $caption = (string) ($d['caption'] ?? '');
        $ins = $pdo->prepare("
            INSERT INTO content_generator
            (tanggal_tayang, branch_id, judul_konten, pillar_konten, funnel_stage, custom_hashtags, sumber_konten, poin_utama_materi, tujuan_cta, utm_link_otomatis, output_ig_caption, output_tiktok_script, status, model_used, error_message, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, '', ?, ?, ?, ?, '', ?, '', '', ?, ?)
        ");
        $ins->execute([
            trim((string) ($d['date'] ?? '')) ?: date('Y-m-d'),
            $branchId,
            $title,
            trim((string) ($d['pillar'] ?? '')) ?: 'Product Showcase',
            trim((string) ($d['funnel'] ?? '')) ?: 'TOFU (Awareness)',
            (string) ($branch['hashtag_wajib'] ?? ''),
            $brief,
            $ctaList[0] ?? 'Learn More',
            self::buildUtmLink((string) $branch['url_landing_page'], $branchId, self::getSetting('DEFAULT_DOMAIN', '')),
            $caption,
            $statusIfNew,
            $now,
            $now,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Links any orphan Insight rows (and Auto-Post rows) to an existing or newly created brief.
     */
    public static function linkOrphanRecordsToBriefs(PDO $pdo): void
    {
        $orphans = $pdo->query('
            SELECT i.* FROM content_insights i
            LEFT JOIN content_generator c ON c.id = i.content_id
            WHERE c.id IS NULL
            ORDER BY i.post_date ASC, i.id ASC
        ')->fetchAll();

        if ($orphans !== []) {
            $upd = $pdo->prepare('UPDATE content_insights SET content_id = ? WHERE id = ?');
            foreach ($orphans as $o) {
                $cid = self::ensureBrief($pdo, 0, [
                    'branch_id' => $o['branch_id'],
                    'title' => $o['post_title'],
                    'pillar' => $o['pillar_konten'],
                    'funnel' => $o['funnel_stage'],
                    'date' => $o['post_date'],
                    'notes' => $o['notes'],
                    'platform' => $o['platform'],
                ], 'Published');
                if ($cid > 0) {
                    $upd->execute([$cid, (int) $o['id']]);
                }
            }
        }

        $postOrphans = $pdo->query('
            SELECT p.* FROM scheduled_posts p
            LEFT JOIN content_generator c ON c.id = p.content_id
            WHERE c.id IS NULL
        ')->fetchAll();

        if ($postOrphans !== []) {
            $pUpd = $pdo->prepare('UPDATE scheduled_posts SET content_id = ? WHERE id = ?');
            foreach ($postOrphans as $p) {
                $cid = self::ensureBrief($pdo, 0, [
                    'branch_id' => $p['branch_id'],
                    'title' => $p['post_title'],
                    'date' => substr((string) $p['scheduled_at'], 0, 10),
                    'caption' => $p['caption_ig'],
                ], $p['status'] === 'Published' ? 'Published' : 'Approved');
                if ($cid > 0) {
                    $pUpd->execute([$cid, (int) $p['id']]);
                }
            }
        }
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

    private static function seedDefaultUsersIfEmpty(PDO $pdo): void
    {
        $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($userCount > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $defaultHash = password_hash('admin123', PASSWORD_DEFAULT);

        $seedUsers = [
            [
                'Alex Morgan',
                'alex@branchly.app',
                $defaultHash,
                'Head of Brand & Digital',
                'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&q=80',
                'Super Admin',
                'Active',
                $now,
            ],
            [
                'Mateo Silva',
                'mateo@branchly.app',
                $defaultHash,
                'Regional Brand Manager',
                'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=200&q=80',
                'Brand Manager',
                'Active',
                $now,
            ],
            [
                'Hana Kobayashi',
                'hana@branchly.app',
                $defaultHash,
                'Social Content Specialist',
                'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=200&q=80',
                'Content Creator',
                'Active',
                $now,
            ],
            [
                'Owen Mercer',
                'owen@branchly.app',
                $defaultHash,
                'Branch Marketing Coordinator',
                'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=200&q=80',
                'Viewer',
                'Active',
                $now,
            ],
        ];

        $uStmt = $pdo->prepare('
            INSERT INTO users (full_name, email, password_hash, job_title, photo_url, role, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($seedUsers as $u) {
            $uStmt->execute($u);
        }

        $firstId = (string) $pdo->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
        if ($firstId !== '') {
            self::setSettingWithPdo($pdo, 'ACTIVE_USER_ID', $firstId);
        }
    }

    public static function calcEngagementRate(int $views, int $reach, int $likes, int $comments, int $shares, int $saves): float
    {
        $denom = max($views, $reach, 1);
        $engagements = $likes + $comments + $shares + $saves;
        return round(($engagements / $denom) * 100, 2);
    }

    public static function calcConversionRate(int $leads, int $spk): float
    {
        if ($leads > 0) {
            return round(($spk / $leads) * 100, 2);
        }
        return $spk > 0 ? 100.0 : 0.0;
    }

    public static function calcCpe(float $adSpend, int $likes, int $comments): float
    {
        $totalInteractions = max(0, $likes) + max(0, $comments);
        if ($totalInteractions <= 0) {
            return 0.0;
        }
        return round(max(0.0, $adSpend) / $totalInteractions, 2);
    }

    private static function seedSampleMonthlyInsightsIfEmpty(PDO $pdo): void
    {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM content_insights')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $branches = $pdo->query('SELECT branch_id, brand, nama_cabang FROM master_cabang ORDER BY branch_id ASC')->fetchAll();
        if ($branches === []) {
            return;
        }

        $ym = date('Y-m');
        $now = date('Y-m-d H:i:s');
        $b0 = $branches[0];
        $b1 = $branches[1] ?? $branches[0];
        $b2 = $branches[2] ?? $branches[0];

        $seedInsights = [
            // [day, branchRow, platform, title, pillar, funnel, views, reach, likes, comments, shares, saves, clicks, leads, spk, notes]
            ['02', $b0, 'Instagram', 'Flagship Seasonal Capsule Reveal', 'Product Showcase', 'TOFU (Awareness)', 24800, 19400, 1420, 86, 210, 390, 185, 14, 3, 'Strong save-to-reach ratio from carousel lookbook'],
            ['03', $b0, 'TikTok', 'Behind-the-Scenes Craftsmanship Tour', 'Brand Storytelling', 'TOFU (Awareness)', 64200, 51000, 4850, 192, 640, 810, 240, 18, 3, '3-second tactile hook drove 68% retention past 5s'],
            ['07', $b1, 'Instagram', '3 Key Features You Missed Guide', 'Educational', 'MOFU (Consideration)', 18900, 15200, 980, 74, 145, 520, 215, 19, 4, 'Educational carousel generated high saves & DMs'],
            ['09', $b1, 'TikTok', 'Real-World Performance Stress Test', 'Product Showcase', 'MOFU (Consideration)', 82500, 68900, 6920, 318, 920, 1140, 430, 31, 7, 'Viral organic reach across local metro audience'],
            ['14', $b2, 'Instagram', 'Private Weekend Booking Offer', 'Promotional Offer', 'BOFU (Conversion)', 15400, 12800, 760, 58, 95, 280, 395, 42, 12, 'Highest direct UTM lead & SPK conversion rate this month'],
            ['16', $b2, 'TikTok', 'Weekend Experience Walkthrough POV', 'Community & Lifestyle', 'BOFU (Conversion)', 47300, 39100, 3410, 144, 410, 590, 310, 29, 8, 'Strong showroom check-in inquiries & closed SPKs'],
            ['21', $b0, 'Instagram', 'Client Stories & Community Recap', 'Social Proof', 'Retention & Loyalty', 21600, 17300, 1340, 112, 180, 310, 165, 12, 3, 'High referral inquiries from returning customers'],
            ['24', $b1, 'TikTok', '60-Second Expert Q&A Session', 'Educational', 'MOFU (Consideration)', 53800, 44200, 4120, 226, 505, 760, 290, 22, 5, 'Steady profile visits & qualified WhatsApp leads'],
        ];

        $ins = $pdo->prepare('
            INSERT INTO content_insights
            (content_id, post_date, branch_id, brand, platform, post_title, pillar_konten, funnel_stage, post_url, views, reach, likes, comments, shares, saves, link_clicks, leads_count, spk_count, engagement_rate, conversion_rate, notes, source_mode, created_at, updated_at)
            VALUES (0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');

        foreach ($seedInsights as $s) {
            $er = self::calcEngagementRate($s[6], $s[7], $s[8], $s[9], $s[10], $s[11]);
            $cvr = self::calcConversionRate($s[13], $s[14]);
            $ins->execute([
                "{$ym}-{$s[0]}",
                $s[1]['branch_id'],
                $s[1]['brand'],
                $s[2],
                $s[3],
                $s[4],
                $s[5],
                '',
                $s[6],
                $s[7],
                $s[8],
                $s[9],
                $s[10],
                $s[11],
                $s[12],
                $s[13],
                $s[14],
                $er,
                $cvr,
                $s[15],
                'Seed',
                $now,
                $now,
            ]);
        }
    }

    private static function seedSampleAssetsIfEmpty(PDO $pdo): void
    {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM brand_assets')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $branches = $pdo->query('SELECT branch_id, brand, nama_cabang FROM master_cabang ORDER BY branch_id ASC')->fetchAll();
        if ($branches === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $b0 = $branches[0];
        $b1 = $branches[1] ?? $branches[0];
        $b2 = $branches[2] ?? $branches[0];

        $seeds = [
            [
                'Flagship Showroom Hero Key Visual',
                'flagship-hero-kv-4k.jpg',
                'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=900&q=80',
                'image/jpeg',
                4280000,
                'Image',
                $b0['brand'],
                $b0['branch_id'],
                'hero, key-visual, showroom, campaign',
                'High-resolution hero photography approved for Instagram Feed & press releases.',
            ],
            [
                'Vertical Reels Teaser — Product Reveal',
                'product-reveal-reel-9x16.mp4',
                'https://images.unsplash.com/photo-1492691527719-9d1e07e534b4?auto=format&fit=crop&w=900&q=80',
                'video/mp4',
                18650000,
                'Video',
                $b0['brand'],
                $b0['branch_id'],
                'reels, tiktok, 9x16, vertical-video',
                '15-second vertical master cut ready for Instagram Reels & TikTok Auto-Post.',
            ],
            [
                'Editorial Detail & Craftsmanship Macro',
                'craftsmanship-detail-01.jpg',
                'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80',
                'image/jpeg',
                3120000,
                'Image',
                $b1['brand'],
                $b1['branch_id'],
                'carousel, product, macro, texture',
                'Close-up product studio shot for educational MOFU carousels.',
            ],
            [
                'Brand Identity & Typography Deck 2026',
                'brand-guidelines-deck-2026.pdf',
                'https://images.unsplash.com/photo-1586281380349-632531db7ed4?auto=format&fit=crop&w=900&q=80',
                'application/pdf',
                9450000,
                'Document',
                $b1['brand'],
                '',
                'guideline, pdf, logo-pack, agency',
                'Official brand book for external creative agencies and regional branch partners.',
            ],
            [
                'Weekend Private Preview Event Banner',
                'weekend-preview-story-template.png',
                'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=900&q=80',
                'image/png',
                2740000,
                'Design',
                $b2['brand'],
                $b2['branch_id'],
                'story, event, rsvp, bofu',
                'Editable campaign creative for local branch RSVP announcements.',
            ],
        ];

        $ins = $pdo->prepare("
            INSERT INTO brand_assets
            (title, file_name, file_path, mime_type, file_size, asset_type, brand, branch_id, tags, description, storage_provider, gdrive_file_id, gdrive_web_link, gdrive_download_link, thumbnail_url, uploaded_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Local Vault', '', '', '', ?, 'Alex Morgan', ?, ?)
        ");

        foreach ($seeds as $s) {
            $ins->execute([
                $s[0], $s[1], $s[2], $s[3], $s[4], $s[5],
                $s[6], $s[7], $s[8], $s[9], $s[2], $now, $now,
            ]);
        }
    }

    private static function seedSampleScheduledPostsIfEmpty(PDO $pdo): void
    {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM scheduled_posts')->fetchColumn();
        if ($count > 0) {
            return;
        }

        $branches = $pdo->query('SELECT branch_id, brand, nama_cabang, hashtag_wajib, url_landing_page FROM master_cabang ORDER BY branch_id ASC')->fetchAll();
        if ($branches === []) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $b0 = $branches[0];
        $b1 = $branches[1] ?? $branches[0];

        $ins = $pdo->prepare("
            INSERT INTO scheduled_posts
            (content_id, asset_id, branch_id, brand, post_title, platforms_json, ig_media_type, media_url, caption_ig, caption_tiktok, publish_mode, scheduled_at, status, ig_post_id, tiktok_publish_id, external_urls_json, result_log, created_by, published_at, created_at, updated_at)
            VALUES (0, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Alex Morgan', ?, ?, ?)
        ");

        $ins->execute([
            $b0['branch_id'],
            $b0['brand'],
            'Flagship Seasonal Launch Reel',
            json_encode(['Instagram', 'TikTok']),
            'REELS',
            'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=900&q=80',
            "Step inside {$b0['nama_cabang']} — discover our latest seasonal arrival crafted for modern living.\n\nBook your private experience via our bio link.\n\n{$b0['hashtag_wajib']}",
            "[HOOK 0-3s]: First look inside {$b0['nama_cabang']}! ✨\n[CAPTION]: Tap link in bio to reserve your slot. {$b0['hashtag_wajib']}",
            'Instant',
            date('Y-m-d H:i:s', strtotime('-1 day')),
            'Published',
            'IG_MEDIA_17984210',
            'TT_PUB_8841209',
            json_encode(['instagram' => 'https://instagram.com', 'tiktok' => 'https://tiktok.com']),
            'Published simultaneously to Instagram Reels & TikTok.',
            date('Y-m-d H:i:s', strtotime('-1 day')),
            $now,
            $now,
        ]);

        $ins->execute([
            $b1['branch_id'],
            $b1['brand'],
            'Weekend Exclusive Appointment Drop',
            json_encode(['Instagram', 'TikTok']),
            'IMAGE',
            'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80',
            "Weekend private consultation slots are now open at {$b1['nama_cabang']}.\n\nReserve early through our official link.\n\n{$b1['hashtag_wajib']}",
            "Weekend slots open at {$b1['nama_cabang']} — secure yours today! {$b1['hashtag_wajib']}",
            'Scheduled',
            date('Y-m-d 18:00:00', strtotime('+1 day')),
            'Scheduled',
            '',
            '',
            '{}',
            'Queued for automated scheduled publishing.',
            '',
            $now,
            $now,
        ]);
    }

    /**
     * Applies a starter workspace preset or clears data for a fresh brand setup.
     */
    public static function applyPreset(PDO $pdo, string $preset, bool $clearExisting = true): void
    {
        if ($clearExisting) {
            $pdo->exec('DELETE FROM scheduled_posts');
            $pdo->exec('DELETE FROM asset_share_links');
            $pdo->exec('DELETE FROM brand_assets');
            $pdo->exec('DELETE FROM content_insights');
            $pdo->exec('DELETE FROM content_generator');
            $pdo->exec('DELETE FROM website_audit_log');
            $pdo->exec('DELETE FROM master_cabang');
            $pdo->exec('DELETE FROM brand_guidelines');
        }

        self::seedDefaultUsersIfEmpty($pdo);

        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $nextTwo = date('Y-m-d', strtotime('+2 days'));

        if ($preset === 'blank') {
            self::setSettingWithPdo($pdo, 'WORKSPACE_NAME', 'My Brand Hub');
            self::setSettingWithPdo($pdo, 'WORKSPACE_TAGLINE', 'Multi-Location Content & Web Hub');
            self::setSettingWithPdo($pdo, 'WORKSPACE_INDUSTRY', 'Retail & Digital Marketing');
            self::setSettingWithPdo($pdo, 'APP_LOGO_URL', '');
            self::setSettingWithPdo($pdo, 'DEFAULT_DOMAIN', 'https://example.com');
            self::setSettingWithPdo($pdo, 'CONTENT_LANGUAGE', 'English');
            self::setSettingWithPdo($pdo, 'CTA_OPTIONS', 'Learn More, Book Now, Get Offer, Contact Us, Visit Store');
            return;
        }

        if ($preset === 'plaza_auto') {
            self::setSettingWithPdo($pdo, 'WORKSPACE_NAME', 'Plaza Auto');
            self::setSettingWithPdo($pdo, 'WORKSPACE_TAGLINE', 'BMW & MINI Automation Hub');
            self::setSettingWithPdo($pdo, 'WORKSPACE_INDUSTRY', 'Authorized Luxury Automotive Dealership (BMW & MINI)');
            self::setSettingWithPdo($pdo, 'DEFAULT_DOMAIN', 'https://www.plazaauto.co.id');
            self::setSettingWithPdo($pdo, 'CONTENT_LANGUAGE', 'English');
            self::setSettingWithPdo($pdo, 'CTA_OPTIONS', 'Book Test Drive, Credit Simulation, Get OTR Price, Book Service, Register for Event, RSVP Now, Visit Exhibition Booth, Claim Event Promo');

            $guidelines = [
                ['BMW', '', 'Munich / Jakarta HQ', 'https://www.plazabmw.com', 'https://instagram.com/plazabmw', 'https://tiktok.com/@plazabmw', 'Refined, authoritative, innovative, focused on modern luxury and precision engineering.', 'Sheer Driving Pleasure, Luxury, Innovation, Dynamic, Executive', 'Avoid overly casual slang or cheap discount framing (use exclusive ownership program or tailored offer instead).'],
                ['MINI', '', 'Oxford / Jakarta HQ', 'https://www.mini.co.id', 'https://instagram.com/plazamini', 'https://tiktok.com/@plazamini', 'Playful, iconic, expressive, energetic, yet unmistakably premium urban lifestyle.', 'Go-Kart Feeling, Big Love, Iconic, Urban, Charismatic', 'Avoid stiff corporate jargon; preserve MINI unmistakable design personality and wit.'],
                ['BMW & MINI', '', 'Jakarta & Surabaya Flagships', 'https://www.plazaauto.co.id', 'https://instagram.com/plazabmw', 'https://tiktok.com/@plazamini', 'Seamless harmony between executive luxury (BMW) and charismatic urban lifestyle (MINI) under one flagship destination.', 'Sheer Driving Pleasure, Luxury, Go-Kart Feeling, Big Love, Iconic', 'Never use bargain-basement language; balance executive authority for BMW with vibrant energy for MINI.'],
            ];

            $branches = [
                ['MINI-SNP', 'MINI', 'Plaza MINI Senopati', '', 'South Jakarta', 'Jl. Senopati No. 53, Kebayoran Baru, South Jakarta', '@plazamini', 'https://instagram.com/plazamini', '@plazamini', 'https://tiktok.com/@plazamini', 'https://wa.me/6281110001', '#PlazaMINI #PlazaMINISenopati #MINIIndonesia #BigLove', 'https://www.mini.co.id/plaza-mini-senopati', 'Flagship MINI lifestyle hub: emphasize community drives, bespoke customization & test drives.'],
                ['DUAL-PI', 'BMW & MINI', 'BMW MINI Plaza Pondok Indah', '', 'South Jakarta', 'Jl. Sultan Iskandar Muda No. 99, Pondok Indah, South Jakarta', '@plazabmw', 'https://instagram.com/plazabmw', '@plazabmw', 'https://tiktok.com/@plazabmw', 'https://wa.me/6281110002', '#BMWPlaza #PlazaMINI #PondokIndah #SheerDrivingPleasure #BigLove', 'https://www.plazabmw.com/pondok-indah', 'Dual-Brand Flagship Showroom & Certified Workshop for South Jakarta executives & families.'],
                ['MINI-KBJ', 'MINI', 'Plaza MINI Kebon Jeruk', '', 'West Jakarta', 'Jl. Panjang Arteri Kelapa Dua No. 8, Kebon Jeruk, West Jakarta', '@plazamini', 'https://instagram.com/plazamini', '@plazamini', 'https://tiktok.com/@plazamini', 'https://wa.me/6281110003', '#PlazaMINI #PlazaMINIKebonJeruk #GoKartFeeling', 'https://www.mini.co.id/plaza-mini-kebon-jeruk', 'West Jakarta Sales, Service & Spareparts hub with fast-track maintenance & test drives.'],
                ['MINI-SRP', 'MINI', 'Plaza MINI Serpong', '', 'Tangerang / BSD', 'Jl. Gading Serpong Boulevard, Tangerang', '@plazamini', 'https://instagram.com/plazamini', '@plazamini', 'https://tiktok.com/@plazamini', 'https://wa.me/6281110004', '#PlazaMINI #PlazaMINISerpong #BigLove', 'https://www.mini.co.id/plaza-mini-serpong', 'BSD & Serpong modern urban community hub, weekend coffee pop-ups & EV test drives.'],
                ['MINI-BDG', 'MINI', 'Plaza MINI Bandung', '', 'Bandung', 'Jl. Pelajar Pejuang 45 No. 110, Bandung', '@plazamini.bdg', 'https://instagram.com/plazamini.bdg', '@plazamini', 'https://tiktok.com/@plazamini', 'https://wa.me/6281110005', '#PlazaMINI #PlazaMINIBandung #BigLove', 'https://www.mini.co.id/plaza-mini-bandung', 'West Java creative & highland touring community hub.'],
                ['DUAL-SBY', 'BMW & MINI', 'BMW & MINI Plaza Surabaya', '', 'Surabaya', 'Jl. Arjuno No. 152, Sawahan, Surabaya', '@plazabmw', 'https://instagram.com/plazabmw', '@plazamini.sby', 'https://tiktok.com/@plazamini.sby', 'https://wa.me/6281110006', '#BMWPlazaSurabaya #PlazaMINISurabaya #SheerDrivingPleasure', 'https://www.plazabmw.com/surabaya-arjuno', 'East Java Dual-Brand Regional Headquarters & Aftersales Center.'],
                ['MINI-HRM', 'MINI', 'Plaza MINI HR Muhammad', '', 'Surabaya', 'Jl. Mayjen HR. Muhammad No. 28, West Surabaya', '@plazamini.sby', 'https://instagram.com/plazamini.sby', '@plazamini.sby', 'https://tiktok.com/@plazamini.sby', 'https://wa.me/6281110007', '#PlazaMINI #PlazaMINIHRMuhammad #BigLove', 'https://www.mini.co.id/plaza-mini-hr-muhammad', 'West Surabaya lifestyle showroom tailored for young entrepreneurs.'],
            ];

            $samples = [
                [$today, 'MINI-SNP', 'All-Electric MINI Cooper Senopati Launch', 'Product Showcase', 'TOFU (Awareness)', '#PlazaMINI #PlazaMINISenopati #AllElectricMINI #BigLove', 'https://www.mini.co.id/en_ID/home/range/all-electric-mini-cooper.html', 'Launch of the All-Electric MINI Cooper at Plaza MINI Senopati. Up to 402 km WLTP range, industry-first circular OLED display, MINI Experience Modes, and exclusive weekend test drive slots.', 'Book Test Drive', 'Generate'],
                [$tomorrow, 'DUAL-PI', 'New BMW X5 M Sport Exclusive Program', 'Promotional Offer', 'BOFU (Conversion)', '#BMWPlaza #PondokIndah #BMWX5 #SheerDrivingPleasure', 'https://www.plazabmw.com/pondok-indah/bmw-x5', 'The New BMW X5 xDrive40i M Sport now on display at BMW MINI Plaza Pondok Indah. 381 hp 3.0L TwinPower Turbo with 48V Mild Hybrid, BMW Curved Display, and 0% ownership financing program up to 3 years.', 'Credit Simulation', 'Generate'],
                [$nextTwo, 'MINI-BDG', '24-Point Pre-Roadtrip MINI Clinic', 'Educational', 'MOFU (Consideration)', '#PlazaMINIBandung #MINIService #BigLove #Bandung', 'https://www.mini.co.id/plaza-mini-bandung/service', 'Seasonal 24-Point Complimentary Inspection at Plaza MINI Bandung certified workshop ahead of long weekend road trips. Genuine MINI parts with 2-year warranty.', 'Book Service', 'Pending'],
            ];

            $audits = [
                ['https://www.mini.co.id', 'MINI'],
                ['https://www.bmw.co.id', 'BMW'],
            ];
        } elseif ($preset === 'hospitality') {
            self::setSettingWithPdo($pdo, 'WORKSPACE_NAME', 'Kanso Roasters');
            self::setSettingWithPdo($pdo, 'WORKSPACE_TAGLINE', 'Specialty Coffee & Bakery Hub');
            self::setSettingWithPdo($pdo, 'WORKSPACE_INDUSTRY', 'Specialty Coffee Roastery & Artisanal Bakery Chain');
            self::setSettingWithPdo($pdo, 'DEFAULT_DOMAIN', 'https://kansocoffee.example.com');
            self::setSettingWithPdo($pdo, 'CONTENT_LANGUAGE', 'English');
            self::setSettingWithPdo($pdo, 'CTA_OPTIONS', 'Order Ahead, Reserve Table, Claim Morning Bundle, Join Tasting, Visit Roastery');

            $guidelines = [
                ['Kanso Coffee', '', 'Melbourne / Tokyo', 'https://kansocoffee.example.com', 'https://instagram.com/kansocoffee', 'https://tiktok.com/@kansocoffee', 'Calm, sensory, craft-focused, warm minimalist hospitality without pretension.', 'Single-Origin, Slow Pour, Hand-Roasted, Clarity, Ritual', 'Avoid loud fast-food hype or artificial urgency; emphasize origin story and flavor notes.'],
                ['Kanso Bakehouse', '', 'Copenhagen / Melbourne', 'https://kansobakehouse.example.com', 'https://instagram.com/kansobakehouse', 'https://tiktok.com/@kansocoffee', 'Warm, tactile, inviting, celebrating freshly baked craftsmanship and slow fermentation.', '48-Hour Sourdough, Cultured Butter, Golden Crust, Artisanal, Fresh Batch', 'Avoid generic supermarket bakery phrasing; highlight texture, aroma, and morning warmth.'],
            ];

            $branches = [
                ['KNS-DTN', 'Kanso Coffee', 'Kanso Flagship Roastery Downtown', '', 'Central District', '88 Collins Way, Central District', '@kansocoffee', 'https://instagram.com/kansocoffee', '@kansocoffee', 'https://tiktok.com/@kansocoffee', '', '#KansoCoffee #SlowPour #SpecialtyRoast', 'https://kansocoffee.example.com/downtown', 'Single-Origin Pour Over bar, public cupping sessions & calm acoustic mornings.'],
                ['KNS-BKR', 'Kanso Bakehouse', 'Kanso Artisanal Bakehouse West', '', 'West Quarter', '14 Linden Lane, West Quarter', '@kansobakehouse', 'https://instagram.com/kansobakehouse', '@kansocoffee', 'https://tiktok.com/@kansocoffee', '', '#KansoBakehouse #SourdoughDaily #MorningRitual', 'https://kansocoffee.example.com/west-bakehouse', 'Open-deck stone hearth oven, warm laminated pastries & weekend brunch.'],
                ['KNS-HBR', 'Kanso Coffee & Kanso Bakehouse', 'Kanso Harbor Pavilion', '', 'Waterfront', 'Pier 4 Promenade, Waterfront', '@kansocoffee', 'https://instagram.com/kansocoffee', '@kansocoffee', 'https://tiktok.com/@kansocoffee', '', '#KansoHarbor #CoffeeAndCrumb #SlowMornings', 'https://kansocoffee.example.com/harbor', 'Dual Roastery & Bakehouse sunlit waterfront terrace.'],
            ];

            $samples = [
                [$today, 'KNS-DTN', 'Ethiopia Gesha Micro-Lot Cupping', 'Educational', 'TOFU (Awareness)', '#KansoCoffee #EthiopiaGesha #SlowPour', 'https://kansocoffee.example.com/downtown/ethiopia-gesha', 'Limited harvest Ethiopia Gesha Washed filter release: jasmine aroma, white peach sweetness, and bergamot finish. Complimentary tasting flight this Saturday at 10 AM.', 'Join Tasting', 'Generate'],
                [$tomorrow, 'KNS-BKR', 'Weekend Cardamom Knot Morning Bundle', 'Promotional Offer', 'BOFU (Conversion)', '#KansoBakehouse #CardamomKnot #MorningRitual', 'https://kansocoffee.example.com/west-bakehouse/cardamom-knot', 'Weekend batch of Swedish Cardamom Knots & Roasted Pistachio Croissants baked fresh at 7 AM, paired with oat flat white morning bundle.', 'Claim Morning Bundle', 'Generate'],
            ];

            $audits = [
                ['https://example.com', 'Kanso Coffee'],
            ];
        } else {
            self::setSettingWithPdo($pdo, 'WORKSPACE_NAME', 'Branchly');
            self::setSettingWithPdo($pdo, 'WORKSPACE_TAGLINE', 'Multi-Location Content & Web Hub');
            self::setSettingWithPdo($pdo, 'WORKSPACE_INDUSTRY', 'Multi-Brand Retail, Lifestyle & Showroom Network');
            self::setSettingWithPdo($pdo, 'DEFAULT_DOMAIN', 'https://brandhub.example.com');
            self::setSettingWithPdo($pdo, 'CONTENT_LANGUAGE', 'English');
            self::setSettingWithPdo($pdo, 'CTA_OPTIONS', 'Book Experience, Explore Collection, Request Quote, Claim Offer, Book Service');

            $guidelines = [
                ['Aura Studio', '', 'New York, USA', 'https://aurastudio.example.com', 'https://instagram.com/aurastudio', 'https://tiktok.com/@aurastudio', 'Calm, architectural, refined, tactile, speaking with understated confidence and modern clarity.', 'Architectural, Timeless, Crafted, Effortless, Curated', 'Avoid pushy flash-sale hype, ALL-CAPS shouting, or cluttered emoji spam.'],
                ['Veloce Lab', '', 'London, UK', 'https://velocelab.example.com', 'https://instagram.com/velocelab', 'https://tiktok.com/@velocelab', 'Energetic, technical, kinetic, empowering urban athletes with crisp performance insights.', 'Engineered Motion, Precision, Ultralight, Momentum, Stride', 'Avoid vague buzzwords without concrete performance benefits; keep sentences punchy.'],
                ['Aura Studio & Veloce Lab', '', 'Singapore Regional HQ', 'https://example.com/orchard', 'https://instagram.com/aurastudio.sg', 'https://tiktok.com/@velocelab.sg', 'Balanced fusion of architectural lifestyle elegance (Aura) and kinetic technical performance (Veloce).', 'Design Meets Motion, Curated, Precision, Flagship, Crafted', 'Maintain clear distinction between lifestyle poise and technical innovation without sounding fragmented.'],
            ];

            $branches = [
                ['NYC-SOHO', 'Aura Studio', 'Aura Flagship SoHo', '', 'New York', '112 Mercer St, SoHo, New York, NY 10012', '@aurastudio', 'https://instagram.com/aurastudio', '@aurastudio', 'https://tiktok.com/@aurastudio', '', '#AuraStudio #AuraSoHo #MindfulDesign', 'https://example.com/locations/soho', 'Flagship Concept Store: highlight architectural fitting suites, private styling & seasonal launches.'],
                ['LDN-SHD', 'Veloce Lab', 'Veloce Performance Shoreditch', '', 'London', '48 Redchurch St, Shoreditch, London E2 7DP', '@velocelab', 'https://instagram.com/velocelab', '@velocelab', 'https://tiktok.com/@velocelab', '', '#VeloceLab #Shoreditch #EngineeredMotion', 'https://example.com/locations/shoreditch', 'East London Run Club hub, 3D gait analysis lab & technical footwear trials.'],
                ['SGP-ORC', 'Aura Studio & Veloce Lab', 'Aura × Veloce Orchard Atrium', '', 'Singapore', '290 Orchard Rd, Level 2 Atrium, Singapore', '@aurastudio.sg', 'https://instagram.com/aurastudio.sg', '@velocelab.sg', 'https://tiktok.com/@velocelab.sg', '', '#AuraVeloce #OrchardRoad #DesignMeetsMotion', 'https://example.com/locations/orchard', 'Dual-Brand Regional Flagship combining quiet luxury lounge & performance studio.'],
                ['TYO-AOY', 'Aura Studio', 'Aura Aoyama House', '', 'Tokyo', '5-7-21 Minami-Aoyama, Minato-ku, Tokyo', '@aurastudio.jp', 'https://instagram.com/aurastudio.jp', '@aurastudio.jp', 'https://tiktok.com/@aurastudio.jp', '', '#AuraTokyo #Aoyama #QuietLuxury', 'https://example.com/locations/aoyama', 'Numbered Japan-exclusive capsule drops & bespoke tailoring appointments.'],
            ];

            $samples = [
                [$today, 'NYC-SOHO', 'Autumn Merino Capsule Reveal', 'Product Showcase', 'TOFU (Awareness)', '#AuraStudio #AuraSoHo #MindfulDesign #QuietLuxury', 'https://example.com/collections/autumn-merino', 'New Autumn Merino Capsule arrives at Aura Flagship SoHo. Breathable 17.5-micron superfine wool, modular layering silhouettes, and private styling appointments all weekend.', 'Book Experience', 'Generate'],
                [$tomorrow, 'LDN-SHD', 'Carbon Stride 2 Gait Lab Sessions', 'Educational', 'MOFU (Consideration)', '#VeloceLab #Shoreditch #EngineeredMotion #RunLondon', 'https://example.com/veloce/carbon-stride-2', 'Introducing Carbon Stride 2 at Veloce Performance Shoreditch: 185g race weight, dual-density supercritical foam, and gait analysis lab sessions every Thursday evening.', 'Book Experience', 'Generate'],
                [$nextTwo, 'SGP-ORC', 'Orchard Atrium Members Preview RSVP', 'Promotional Offer', 'BOFU (Conversion)', '#AuraVeloce #OrchardRoad #DesignMeetsMotion', 'https://example.com/locations/orchard/opening', 'Private members preview at our new dual-brand Orchard Atrium flagship. Complimentary espresso bar, custom monogramming, and launch gift with RSVP.', 'Claim Offer', 'Pending'],
            ];

            $audits = [
                ['https://example.com', 'Aura Studio'],
            ];
        }

        $gStmt = $pdo->prepare('
            INSERT INTO brand_guidelines
            (brand, logo_url, hq_location, website_url, instagram_url, tiktok_url, persona_tone, kata_kunci_wajib, larangan_aturan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($guidelines as $g) {
            $gStmt->execute($g);
        }

        $bStmt = $pdo->prepare('
            INSERT INTO master_cabang
            (branch_id, brand, nama_cabang, logo_url, kota, alamat_lokasi, ig_handle, instagram_url, tiktok_handle, tiktok_url, whatsapp_url, hashtag_wajib, url_landing_page, fokus_konten)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($branches as $b) {
            $bStmt->execute($b);
        }

        $branchUrlLookup = [];
        foreach ($branches as $b) {
            $branchUrlLookup[$b[0]] = $b[12];
        }

        $cStmt = $pdo->prepare("
            INSERT INTO content_generator
            (tanggal_tayang, branch_id, judul_konten, pillar_konten, funnel_stage, custom_hashtags, sumber_konten, poin_utama_materi, tujuan_cta, utm_link_otomatis, output_ig_caption, output_tiktok_script, status, model_used, error_message, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '', ?, '', '', ?, ?)
        ");
        foreach ($samples as $s) {
            $utm = self::buildUtmLink($branchUrlLookup[$s[1]] ?? 'https://example.com', $s[1]);
            $cStmt->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7], $s[8], $utm, $s[9], $now, $now]);
        }

        $aStmt = $pdo->prepare("
            INSERT INTO website_audit_log
            (url_halaman, brand, status_http, response_time_ms, promo_berakhir, catatan_audit, terakhir_dicek)
            VALUES (?, ?, 0, 0, '-', 'Not checked yet — click Check to audit live status.', '')
        ");
        foreach ($audits as $a) {
            $aStmt->execute($a);
        }

        self::seedSampleMonthlyInsightsIfEmpty($pdo);
        self::seedSampleAssetsIfEmpty($pdo);
        self::seedSampleScheduledPostsIfEmpty($pdo);
        self::linkOrphanRecordsToBriefs($pdo);
    }

    public static function buildUtmLink(string $landingUrl, string $branchId, ?string $fallbackDomain = null): string
    {
        $defaultUrl = $fallbackDomain ?: 'https://example.com';
        $base = rtrim(trim($landingUrl !== '' ? $landingUrl : $defaultUrl), '/');
        $sep = str_contains($base, '?') ? '&' : '?';
        return $base . $sep . 'utm_source=social&utm_medium=ig_tiktok&utm_campaign=' . rawurlencode(strtoupper(trim($branchId)));
    }

    public static function getSetting(string $key, string $default = ''): string
    {
        $pdo = self::connection();
        $stmt = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();

        if ($row && array_key_exists('setting_value', $row) && $row['setting_value'] !== null) {
            $val = (string) $row['setting_value'];
            if ($val !== '' || $default === '') {
                return $val;
            }
        }

        return Env::get($key, $default);
    }

    public static function setSetting(string $key, string $value): void
    {
        self::setSettingWithPdo(self::connection(), $key, $value);
    }

    private static function setSettingWithPdo(PDO $pdo, string $key, string $value): void
    {
        $now = date('Y-m-d H:i:s');
        $existsStmt = $pdo->prepare('SELECT COUNT(*) FROM app_settings WHERE setting_key = ?');
        $existsStmt->execute([$key]);
        $exists = (int) $existsStmt->fetchColumn() > 0;

        if ($exists) {
            $upd = $pdo->prepare('UPDATE app_settings SET setting_value = ?, updated_at = ? WHERE setting_key = ?');
            $upd->execute([$value, $now, $key]);
        } else {
            $ins = $pdo->prepare('INSERT INTO app_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)');
            $ins->execute([$key, $value, $now]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function getActiveUser(PDO $pdo): array
    {
        $sessId = class_exists(Auth::class) ? Auth::loggedInUserId() : 0;
        $activeId = $sessId > 0 ? $sessId : (int) self::getSetting('ACTIVE_USER_ID', '0');

        if ($activeId > 0) {
            $stmt = $pdo->prepare('SELECT id, full_name, email, job_title, photo_url, role, status, created_at FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$activeId]);
            $u = $stmt->fetch();
            if ($u) {
                return $u;
            }
        }

        $fallback = $pdo->query('SELECT id, full_name, email, job_title, photo_url, role, status, created_at FROM users ORDER BY id ASC LIMIT 1')->fetch();
        if ($fallback) {
            return $fallback;
        }

        return [
            'id' => 0,
            'full_name' => 'Admin User',
            'email' => 'admin@branchly.app',
            'job_title' => 'Administrator',
            'photo_url' => '',
            'role' => 'Super Admin',
            'status' => 'Active',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function getWorkspaceProfile(): array
    {
        return [
            'workspace_name' => self::getSetting('WORKSPACE_NAME', 'Branchly'),
            'workspace_tagline' => self::getSetting('WORKSPACE_TAGLINE', 'Multi-Location Content & Web Hub'),
            'workspace_industry' => self::getSetting('WORKSPACE_INDUSTRY', 'Multi-Brand Retail & Showroom Network'),
            'app_logo_url' => self::getSetting('APP_LOGO_URL', ''),
            'default_domain' => self::getSetting('DEFAULT_DOMAIN', 'https://example.com'),
            'content_language' => self::getSetting('CONTENT_LANGUAGE', 'English'),
            'cta_options' => self::getSetting('CTA_OPTIONS', 'Book Experience, Explore Collection, Request Quote, Claim Offer, Book Service'),
            'pillar_options' => self::getSetting('PILLAR_OPTIONS', 'Product Showcase, Educational, Brand Storytelling, Promotional Offer, Community & Lifestyle, Social Proof'),
            'funnel_options' => self::getSetting('FUNNEL_OPTIONS', 'TOFU (Awareness), MOFU (Consideration), BOFU (Conversion), Retention & Loyalty'),
        ];
    }

    /**
     * Record a user action in the tenant's workspace_audit_logs table.
     *
     * @param array<string, mixed> $user
     */
    public static function logWorkspaceAudit(
        PDO $pdo,
        array $user,
        string $action,
        string $entityType = '',
        string $entityId = '',
        string $summary = '',
        string $ipAddress = ''
    ): void {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO workspace_audit_logs
                (user_id, user_name, user_email, user_role, action, entity_type, entity_id, summary, ip_address, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                (int) ($user['id'] ?? 0),
                mb_substr(trim((string) ($user['full_name'] ?? 'System')), 0, 120),
                mb_substr(trim((string) ($user['email'] ?? '')), 0, 160),
                mb_substr(trim((string) ($user['role'] ?? '')), 0, 60),
                mb_substr(trim($action), 0, 80),
                mb_substr(trim($entityType), 0, 80),
                mb_substr(trim($entityId), 0, 80),
                mb_substr(trim($summary), 0, 1000),
                mb_substr(trim($ipAddress), 0, 64),
                date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Audit logging should not break primary workflow
        }
    }
}
