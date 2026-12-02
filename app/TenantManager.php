<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;
use Throwable;

final class TenantManager
{
    public static function normalizeSerial(string $raw): string
    {
        return preg_replace('/\s+/', '', strtoupper(trim($raw))) ?: '';
    }

    public static function sanitizeTenantCode(string $code): string
    {
        return preg_replace('/[^a-zA-Z0-9_-]/', '', trim($code)) ?: '';
    }

    public static function generateSerialKey(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $len = strlen($alphabet);
        $segments = [];
        for ($s = 0; $s < 3; $s++) {
            $part = '';
            for ($i = 0; $i < 4; $i++) {
                $part .= $alphabet[random_int(0, $len - 1)];
            }
            $segments[] = $part;
        }
        return 'BRCH-' . implode('-', $segments);
    }

    public static function formatDurationLabel(int $durationDays): string
    {
        if ($durationDays <= 0) {
            return 'Lifetime';
        }
        if ($durationDays === 365) {
            return '1 Tahun (365 Hari)';
        }
        if ($durationDays === 30) {
            return '30 Hari';
        }
        if ($durationDays === 90) {
            return '90 Hari';
        }
        return $durationDays . ' Hari';
    }

    /**
     * @param array<string, mixed> $opts
     * @return array<int, array<string, mixed>>
     */
    public static function createSerialKeys(array $opts): array
    {
        $count = max(1, min(50, (int) ($opts['count'] ?? 1)));
        $planName = trim((string) ($opts['plan_name'] ?? 'Pro Plan')) ?: 'Pro Plan';
        $durationDays = max(0, (int) ($opts['duration_days'] ?? 365));
        $maxBrands = max(0, (int) ($opts['max_brands'] ?? 0));
        $maxBranches = max(0, (int) ($opts['max_branches'] ?? 0));
        $maxUsers = max(0, (int) ($opts['max_users'] ?? 0));
        $maxStorageMb = max(0, (int) ($opts['max_storage_mb'] ?? 0));
        $customerLabel = trim((string) ($opts['customer_label'] ?? ''));
        $customerContact = trim((string) ($opts['customer_contact'] ?? ''));
        $notes = trim((string) ($opts['notes'] ?? ''));

        $master = MasterDatabase::connection();
        $now = date('Y-m-d H:i:s');
        $created = [];

        $chk = $master->prepare('SELECT COUNT(*) FROM license_keys WHERE serial_key = ?');
        $ins = $master->prepare('
            INSERT INTO license_keys
            (serial_key, plan_name, duration_days, max_brands, max_branches, max_users, max_storage_mb, customer_label, customer_contact, notes, status, tenant_id, created_at, activated_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)
        ');

        for ($i = 0; $i < $count; $i++) {
            $serial = '';
            for ($attempt = 0; $attempt < 15; $attempt++) {
                $candidate = self::generateSerialKey();
                $chk->execute([$candidate]);
                if ((int) $chk->fetchColumn() === 0) {
                    $serial = $candidate;
                    break;
                }
            }
            if ($serial === '') {
                throw new RuntimeException('Failed to generate a unique serial number.');
            }

            $ins->execute([
                $serial,
                $planName,
                $durationDays,
                $maxBrands,
                $maxBranches,
                $maxUsers,
                $maxStorageMb,
                $customerLabel,
                $customerContact,
                $notes,
                'available',
                $now,
                '',
                $now,
            ]);

            $created[] = [
                'id' => (int) $master->lastInsertId(),
                'serial_key' => $serial,
                'plan_name' => $planName,
                'duration_days' => $durationDays,
                'duration_label' => self::formatDurationLabel($durationDays),
                'max_brands' => $maxBrands,
                'max_branches' => $maxBranches,
                'max_users' => $maxUsers,
                'max_storage_mb' => $maxStorageMb,
                'customer_label' => $customerLabel,
                'customer_contact' => $customerContact,
                'notes' => $notes,
                'status' => 'available',
                'created_at' => $now,
            ];
        }

        return $created;
    }

    /**
     * @return array<string, mixed>
     */
    public static function checkSerialKey(string $serial): array
    {
        $clean = self::normalizeSerial($serial);
        if ($clean === '') {
            return [
                'valid' => false,
                'status' => 'invalid',
                'serial_key' => '',
                'error' => 'Silakan masukkan Serial Number terlebih dahulu.',
            ];
        }

        $master = MasterDatabase::connection();
        $stmt = $master->prepare('SELECT * FROM license_keys WHERE UPPER(serial_key) = ? LIMIT 1');
        $stmt->execute([$clean]);
        $row = $stmt->fetch();

        if (!$row) {
            return [
                'valid' => false,
                'status' => 'not_found',
                'serial_key' => $clean,
                'error' => 'Serial Number tidak ditemukan. Pastikan format dan huruf/angka sudah benar.',
            ];
        }

        $status = strtolower((string) ($row['status'] ?? ''));
        if ($status === 'activated') {
            return [
                'valid' => false,
                'status' => 'activated',
                'serial_key' => (string) $row['serial_key'],
                'error' => 'Serial Number ini sudah pernah diaktivasi oleh workspace lain.',
            ];
        }
        if ($status !== 'available') {
            return [
                'valid' => false,
                'status' => $status ?: 'revoked',
                'serial_key' => (string) $row['serial_key'],
                'error' => 'Serial Number ini sudah dicabut (revoked) dan tidak dapat digunakan.',
            ];
        }

        $days = (int) ($row['duration_days'] ?? 0);

        return [
            'valid' => true,
            'status' => 'available',
            'serial_key' => (string) $row['serial_key'],
            'plan_name' => (string) ($row['plan_name'] ?: 'Pro Plan'),
            'duration_days' => $days,
            'duration_label' => self::formatDurationLabel($days),
            'max_brands' => (int) ($row['max_brands'] ?? 0),
            'max_branches' => (int) ($row['max_branches'] ?? 0),
            'max_users' => (int) ($row['max_users'] ?? 0),
            'max_storage_mb' => (int) ($row['max_storage_mb'] ?? 0),
            'customer_label' => (string) ($row['customer_label'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $tenant
     */
    public static function assertTenantLicenseValid(array $tenant): void
    {
        $status = strtolower(trim((string) ($tenant['status'] ?? 'active')));
        if ($status === 'suspended') {
            throw new RuntimeException('Lisensi workspace Anda sedang dinonaktifkan (Suspended). Silakan hubungi administrator layanan.');
        }
        if ($status !== 'active') {
            throw new RuntimeException('Status lisensi workspace Anda tidak aktif (' . $status . ').');
        }

        $expiresAt = trim((string) ($tenant['expires_at'] ?? ''));
        if ($expiresAt !== '') {
            $expTs = strtotime($expiresAt);
            if ($expTs !== false && $expTs < time()) {
                throw new RuntimeException(
                    'Masa aktif lisensi workspace Anda telah berakhir pada ' . date('d M Y H:i', $expTs) . '. Silakan hubungi penyedia layanan untuk perpanjangan.'
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $tenant
     * @return array<string, mixed>
     */
    public static function buildLicenseSummary(array $tenant, ?PDO $tenantPdo = null): array
    {
        $status = strtolower(trim((string) ($tenant['status'] ?? 'active')));
        $expiresAt = trim((string) ($tenant['expires_at'] ?? ''));
        $isLifetime = $expiresAt === '';
        $daysRemaining = null;
        $effectiveStatus = $status;

        if (!$isLifetime) {
            $expTs = strtotime($expiresAt);
            if ($expTs !== false) {
                $diff = $expTs - time();
                if ($diff < 0) {
                    $daysRemaining = 0;
                    if ($status === 'active') {
                        $effectiveStatus = 'expired';
                    }
                } else {
                    $daysRemaining = (int) ceil($diff / 86400);
                }
            }
        }

        $quotas = [
            'max_brands' => max(0, (int) ($tenant['max_brands'] ?? 0)),
            'max_branches' => max(0, (int) ($tenant['max_branches'] ?? 0)),
            'max_users' => max(0, (int) ($tenant['max_users'] ?? 0)),
            'max_storage_mb' => max(0, (int) ($tenant['max_storage_mb'] ?? 0)),
        ];

        $usage = null;
        if ($tenantPdo !== null) {
            $usedBytes = (int) ($tenantPdo->query('SELECT COALESCE(SUM(file_size), 0) FROM brand_assets')->fetchColumn() ?: 0);
            $usage = [
                'brands' => (int) $tenantPdo->query('SELECT COUNT(*) FROM brand_guidelines')->fetchColumn(),
                'branches' => (int) $tenantPdo->query('SELECT COUNT(*) FROM master_cabang')->fetchColumn(),
                'users' => (int) $tenantPdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
                'storage_mb' => round($usedBytes / 1048576, 2),
                'storage_bytes' => $usedBytes,
            ];
        }

        return [
            'tenant_id' => (int) ($tenant['id'] ?? 0),
            'tenant_code' => (string) ($tenant['tenant_code'] ?? ''),
            'workspace_name' => (string) ($tenant['workspace_name'] ?? 'Branchly'),
            'plan_name' => (string) ($tenant['plan_name'] ?? 'Pro Plan'),
            'serial_key' => (string) ($tenant['serial_key'] ?? ''),
            'status' => $status,
            'effective_status' => $effectiveStatus,
            'expires_at' => $expiresAt,
            'is_lifetime' => $isLifetime,
            'days_remaining' => $daysRemaining,
            'db_driver' => strtoupper((string) ($tenant['db_driver'] ?? 'sqlite')),
            'db_name' => (string) ($tenant['db_name'] ?? ''),
            'activated_at' => (string) ($tenant['activated_at'] ?? ''),
            'quotas' => $quotas,
            'usage' => $usage,
        ];
    }

    /**
     * @param array<string, mixed> $tenant
     */
    public static function assertQuotaAvailable(PDO $tenantPdo, array $tenant, string $resource, int $extraBytes = 0): void
    {
        $limits = [
            'brands' => max(0, (int) ($tenant['max_brands'] ?? 0)),
            'branches' => max(0, (int) ($tenant['max_branches'] ?? 0)),
            'users' => max(0, (int) ($tenant['max_users'] ?? 0)),
            'storage' => max(0, (int) ($tenant['max_storage_mb'] ?? 0)),
        ];

        $limit = $limits[$resource] ?? 0;
        if ($limit <= 0) {
            return; // 0 = unlimited
        }

        if ($resource === 'brands') {
            $cur = (int) $tenantPdo->query('SELECT COUNT(*) FROM brand_guidelines')->fetchColumn();
            if ($cur >= $limit) {
                throw new RuntimeException("Kuota Brand paket {$tenant['plan_name']} telah mencapai batas ({$cur}/{$limit}). Upgrade paket Anda untuk menambah brand.");
            }
        } elseif ($resource === 'branches') {
            $cur = (int) $tenantPdo->query('SELECT COUNT(*) FROM master_cabang')->fetchColumn();
            if ($cur >= $limit) {
                throw new RuntimeException("Kuota Branch/Cabang paket {$tenant['plan_name']} telah mencapai batas ({$cur}/{$limit}). Upgrade paket Anda untuk menambah cabang.");
            }
        } elseif ($resource === 'users') {
            $cur = (int) $tenantPdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($cur >= $limit) {
                throw new RuntimeException("Kuota User paket {$tenant['plan_name']} telah mencapai batas ({$cur}/{$limit}). Upgrade paket Anda untuk menambah user.");
            }
        } elseif ($resource === 'storage') {
            $usedBytes = (int) ($tenantPdo->query('SELECT COALESCE(SUM(file_size), 0) FROM brand_assets')->fetchColumn() ?: 0);
            $limitBytes = $limit * 1048576;
            if (($usedBytes + max(0, $extraBytes)) > $limitBytes) {
                $usedMb = round($usedBytes / 1048576, 1);
                throw new RuntimeException("Kuota Storage Asset Bank paket {$tenant['plan_name']} penuh ({$usedMb} MB / {$limit} MB). Hapus file lama atau upgrade paket Anda.");
            }
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function activateSerial(array $payload): array
    {
        $serial = self::normalizeSerial((string) ($payload['serial_key'] ?? ''));
        $workspaceName = trim((string) ($payload['workspace_name'] ?? ''));
        $fullName = trim((string) ($payload['full_name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = (string) ($payload['password'] ?? '');
        $seedDemo = !empty($payload['seed_demo']);

        if ($serial === '') {
            throw new RuntimeException('Serial Number wajib diisi.');
        }
        if ($workspaceName === '') {
            throw new RuntimeException('Nama Workspace / Perusahaan wajib diisi.');
        }
        if ($fullName === '') {
            throw new RuntimeException('Nama Lengkap Admin wajib diisi.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Alamat email tidak valid.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Password minimal harus 8 karakter.');
        }

        $master = MasterDatabase::connection();

        // Ensure email is globally unique before claiming a serial
        $dupEmail = $master->prepare('SELECT COUNT(*) FROM tenant_user_directory WHERE LOWER(email) = ?');
        $dupEmail->execute([$email]);
        if ((int) $dupEmail->fetchColumn() > 0) {
            throw new RuntimeException('Email ini sudah terdaftar di workspace lain. Gunakan email lain atau masuk melalui halaman Login.');
        }

        $check = self::checkSerialKey($serial);
        if (!$check['valid']) {
            throw new RuntimeException((string) ($check['error'] ?? 'Serial Number tidak valid.'));
        }

        $keyStmt = $master->prepare('SELECT * FROM license_keys WHERE UPPER(serial_key) = ? LIMIT 1');
        $keyStmt->execute([$serial]);
        $licenseRow = $keyStmt->fetch();
        if (!$licenseRow) {
            throw new RuntimeException('Serial Number tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $licenseId = (int) $licenseRow['id'];

        // Atomically claim the serial key so concurrent requests cannot double-activate
        $claim = $master->prepare("UPDATE license_keys SET status = 'activating', updated_at = ? WHERE id = ? AND status = 'available'");
        $claim->execute([$now, $licenseId]);
        if ($claim->rowCount() !== 1) {
            throw new RuntimeException('Serial Number sedang atau sudah diaktivasi.');
        }

        $tenantId = 0;
        $tenantCode = '';
        $dbName = '';
        $prevCode = Database::getTenantCode();
        $prevDb = Database::getDbName();
        $prevSkip = Database::getSkipDemoSeed();

        Env::load();
        $driver = strtolower(Env::get('DB_CONNECTION', 'sqlite')) === 'mysql' ? 'mysql' : 'sqlite';

        try {
            // Generate unique tenant_code (max 28 chars, lowercase alphanumeric + underscore)
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $workspaceName) ?: 'ws');
            $slug = trim($slug, '_');
            $slug = substr($slug !== '' ? $slug : 'ws', 0, 14);
            $chkCode = $master->prepare('SELECT COUNT(*) FROM tenants WHERE tenant_code = ?');
            for ($i = 0; $i < 15; $i++) {
                $candidate = 't_' . $slug . '_' . bin2hex(random_bytes(3));
                $candidate = substr($candidate, 0, 28);
                $chkCode->execute([$candidate]);
                if ((int) $chkCode->fetchColumn() === 0) {
                    $tenantCode = $candidate;
                    break;
                }
            }
            if ($tenantCode === '') {
                throw new RuntimeException('Gagal membuat kode tenant unik.');
            }

            if ($driver === 'mysql') {
                $prefix = preg_replace('/[^a-zA-Z0-9_]/', '', Env::get('DB_TENANT_PREFIX', 'branchly_')) ?: 'branchly_';
                $dbName = $prefix . $tenantCode;
            } else {
                $dbName = 'tenants/' . $tenantCode . '.sqlite';
            }

            $durationDays = (int) ($licenseRow['duration_days'] ?? 0);
            $expiresAt = $durationDays > 0 ? date('Y-m-d H:i:s', strtotime("+{$durationDays} days")) : '';
            $planName = (string) ($licenseRow['plan_name'] ?: 'Pro Plan');

            $insTenant = $master->prepare('
                INSERT INTO tenants
                (tenant_code, workspace_name, owner_name, owner_email, serial_key, plan_name, max_brands, max_branches, max_users, max_storage_mb, db_driver, db_name, status, expires_at, activated_at, last_login_at, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insTenant->execute([
                $tenantCode,
                $workspaceName,
                $fullName,
                $email,
                (string) $licenseRow['serial_key'],
                $planName,
                max(0, (int) ($licenseRow['max_brands'] ?? 0)),
                max(0, (int) ($licenseRow['max_branches'] ?? 0)),
                max(0, (int) ($licenseRow['max_users'] ?? 0)),
                max(0, (int) ($licenseRow['max_storage_mb'] ?? 0)),
                $driver,
                $dbName,
                'active',
                $expiresAt,
                $now,
                $now,
                $now,
                $now,
            ]);
            $tenantId = (int) $master->lastInsertId();

            $finalizeKey = $master->prepare("UPDATE license_keys SET status = 'activated', tenant_id = ?, activated_at = ?, updated_at = ? WHERE id = ?");
            $finalizeKey->execute([$tenantId, $now, $now, $licenseId]);

            MasterDatabase::registerUserEmail($email, $tenantId, $tenantCode, 'Super Admin');

            // Provision isolated tenant database
            Database::setTenant($tenantCode, $dbName, true);
            $tenantPdo = Database::connection();

            $insUser = $tenantPdo->prepare('
                INSERT INTO users (full_name, email, password_hash, job_title, photo_url, role, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $insUser->execute([
                $fullName,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                'Workspace Owner',
                '',
                'Super Admin',
                'Active',
                $now,
            ]);
            $adminId = (int) $tenantPdo->lastInsertId();

            if ($seedDemo) {
                Database::applyPreset($tenantPdo, 'generic', false);
            }

            Database::setSetting('WORKSPACE_NAME', $workspaceName);
            Database::setSetting('WORKSPACE_TAGLINE', 'Multi-Location Content & Asset Hub');
            Database::setSetting('ACTIVE_USER_ID', (string) $adminId);
            Database::setSetting('ALLOW_REGISTRATION', '0');
            Database::setSetting('INITIALIZED_V8', '1');

            // Provision isolated upload directories
            $paths = self::uploadPaths($tenantCode);
            if (!is_dir($paths['media_dir_abs'])) {
                @mkdir($paths['media_dir_abs'], 0775, true);
            }
            if (!is_dir($paths['asset_dir_abs'])) {
                @mkdir($paths['asset_dir_abs'], 0775, true);
            }

            $uStmt = $tenantPdo->prepare('SELECT id, full_name, email, job_title, photo_url, role, status, created_at FROM users WHERE id = ? LIMIT 1');
            $uStmt->execute([$adminId]);
            $userRow = $uStmt->fetch() ?: [
                'id' => $adminId,
                'full_name' => $fullName,
                'email' => $email,
                'role' => 'Super Admin',
                'status' => 'Active',
            ];

            $tenantRow = MasterDatabase::findTenantById($tenantId);
            if (!$tenantRow) {
                throw new RuntimeException('Tenant record missing after activation.');
            }

            MasterDatabase::logAudit($email, 'activate_serial', 'tenant', $workspaceName, "Serial: {$licenseRow['serial_key']} ({$planName})");

            return [
                'tenant' => $tenantRow,
                'user' => $userRow,
                'license' => self::buildLicenseSummary($tenantRow, $tenantPdo),
            ];
        } catch (Throwable $e) {
            // Rollback Master DB claims and partial SQLite file
            try {
                $master->prepare("UPDATE license_keys SET status = 'available', tenant_id = 0, activated_at = '', updated_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $licenseId]);
                if ($tenantId > 0) {
                    $master->prepare('DELETE FROM tenant_user_directory WHERE tenant_id = ?')->execute([$tenantId]);
                    $master->prepare('DELETE FROM tenants WHERE id = ?')->execute([$tenantId]);
                } else {
                    $master->prepare('DELETE FROM tenant_user_directory WHERE LOWER(email) = ?')->execute([$email]);
                }
            } catch (Throwable $ignored) {
            }

            if ($driver === 'sqlite' && $tenantCode !== '') {
                Database::resetConnection();
                $partialPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tenants' . DIRECTORY_SEPARATOR . $tenantCode . '.sqlite';
                foreach (['', '-wal', '-shm'] as $suffix) {
                    if (is_file($partialPath . $suffix)) {
                        @unlink($partialPath . $suffix);
                    }
                }
            }

            Database::setTenant($prevCode, $prevDb, $prevSkip);
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function bootSessionTenant(): array
    {
        $tenantCode = Auth::loggedInTenantCode();

        if ($tenantCode === '' && PHP_SAPI === 'cli') {
            $master = MasterDatabase::connection();
            $fallback = $master->query("SELECT * FROM tenants WHERE status = 'active' ORDER BY id ASC LIMIT 1")->fetch();
            if ($fallback) {
                $tenantCode = (string) $fallback['tenant_code'];
            }
        }

        if ($tenantCode === '') {
            throw new RuntimeException('Sesi workspace tidak ditemukan. Silakan login kembali.');
        }

        $tenant = MasterDatabase::findTenantByCode($tenantCode);
        if (!$tenant) {
            throw new RuntimeException('Data workspace tidak ditemukan. Silakan login kembali.');
        }

        self::assertTenantLicenseValid($tenant);
        Database::setTenant((string) $tenant['tenant_code'], (string) $tenant['db_name'], true);

        return $tenant;
    }

    /**
     * @return array{tenant_root_abs: string, media_dir_abs: string, media_rel_prefix: string, asset_dir_abs: string, asset_rel_prefix: string}
     */
    public static function uploadPaths(?string $tenantCode = null): array
    {
        $rootUploads = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
        $code = self::sanitizeTenantCode((string) ($tenantCode ?? Database::getTenantCode() ?? ''));

        if ($code === '' || $code === 'legacy_default') {
            return [
                'tenant_root_abs' => $rootUploads,
                'media_dir_abs' => $rootUploads,
                'media_rel_prefix' => 'uploads/',
                'asset_dir_abs' => $rootUploads . DIRECTORY_SEPARATOR . 'assets',
                'asset_rel_prefix' => 'uploads/assets/',
            ];
        }

        $tenantRoot = $rootUploads . DIRECTORY_SEPARATOR . 'tenants' . DIRECTORY_SEPARATOR . $code;
        return [
            'tenant_root_abs' => $tenantRoot,
            'media_dir_abs' => $tenantRoot,
            'media_rel_prefix' => 'uploads/tenants/' . $code . '/',
            'asset_dir_abs' => $tenantRoot . DIRECTORY_SEPARATOR . 'assets',
            'asset_rel_prefix' => 'uploads/tenants/' . $code . '/assets/',
        ];
    }

    /**
     * @return array{email: string, full_name: string}
     */
    public static function resetTenantAdminPassword(int $tenantId, string $newPassword): array
    {
        if (strlen($newPassword) < 8) {
            throw new RuntimeException('Password baru minimal harus 8 karakter.');
        }

        $tenant = MasterDatabase::findTenantById($tenantId);
        if (!$tenant) {
            throw new RuntimeException('Workspace tidak ditemukan.');
        }

        $prevCode = Database::getTenantCode();
        $prevDb = Database::getDbName();
        $prevSkip = Database::getSkipDemoSeed();

        try {
            Database::setTenant((string) $tenant['tenant_code'], (string) $tenant['db_name'], true);
            $pdo = Database::connection();

            $ownerEmail = strtolower(trim((string) ($tenant['owner_email'] ?? '')));
            $user = null;
            if ($ownerEmail !== '') {
                $stmt = $pdo->prepare('SELECT id, full_name, email FROM users WHERE LOWER(email) = ? LIMIT 1');
                $stmt->execute([$ownerEmail]);
                $user = $stmt->fetch() ?: null;
            }
            if (!$user) {
                $user = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'Super Admin' ORDER BY id ASC LIMIT 1")->fetch() ?: null;
            }
            if (!$user) {
                $user = $pdo->query('SELECT id, full_name, email FROM users ORDER BY id ASC LIMIT 1')->fetch() ?: null;
            }
            if (!$user) {
                throw new RuntimeException('Tidak ada akun user di database workspace ini.');
            }

            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $user['id']]);

            return [
                'email' => (string) $user['email'],
                'full_name' => (string) $user['full_name'],
            ];
        } finally {
            Database::setTenant($prevCode, $prevDb, $prevSkip);
            Database::resetConnection();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function redeemRenewalSerial(int $tenantId, string $serial, string $actorEmail = 'Customer'): array
    {
        $clean = self::normalizeSerial($serial);
        $check = self::checkSerialKey($clean);
        if (!$check['valid']) {
            throw new RuntimeException((string) ($check['error'] ?? 'Serial Number tidak valid.'));
        }

        $tenant = MasterDatabase::findTenantById($tenantId);
        if (!$tenant) {
            throw new RuntimeException('Workspace tidak ditemukan.');
        }

        $master = MasterDatabase::connection();
        $stmt = $master->prepare('SELECT * FROM license_keys WHERE UPPER(serial_key) = ? LIMIT 1');
        $stmt->execute([$clean]);
        $licenseRow = $stmt->fetch();
        if (!$licenseRow) {
            throw new RuntimeException('Serial Number tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $licenseId = (int) $licenseRow['id'];
        $claim = $master->prepare("UPDATE license_keys SET status = 'activated', tenant_id = ?, activated_at = ?, updated_at = ? WHERE id = ? AND status = 'available'");
        $claim->execute([$tenantId, $now, $now, $licenseId]);
        if ($claim->rowCount() !== 1) {
            throw new RuntimeException('Serial Number sedang atau sudah diaktivasi.');
        }

        $durationDays = (int) ($licenseRow['duration_days'] ?? 0);
        if ($durationDays <= 0) {
            $newExpiresAt = '';
        } else {
            $baseTs = time();
            $curExp = trim((string) ($tenant['expires_at'] ?? ''));
            if ($curExp !== '') {
                $curTs = strtotime($curExp);
                if ($curTs !== false && $curTs > $baseTs) {
                    $baseTs = $curTs;
                }
            }
            $newExpiresAt = date('Y-m-d H:i:s', strtotime("+{$durationDays} days", $baseTs));
        }

        $upd = $master->prepare("
            UPDATE tenants
            SET serial_key = ?, plan_name = ?, max_brands = ?, max_branches = ?, max_users = ?, max_storage_mb = ?,
                status = 'active', expires_at = ?, updated_at = ?
            WHERE id = ?
        ");
        $upd->execute([
            (string) $licenseRow['serial_key'],
            (string) ($licenseRow['plan_name'] ?: 'Pro Plan'),
            max(0, (int) ($licenseRow['max_brands'] ?? 0)),
            max(0, (int) ($licenseRow['max_branches'] ?? 0)),
            max(0, (int) ($licenseRow['max_users'] ?? 0)),
            max(0, (int) ($licenseRow['max_storage_mb'] ?? 0)),
            $newExpiresAt,
            $now,
            $tenantId,
        ]);

        MasterDatabase::logAudit(
            $actorEmail,
            'redeem_renewal',
            'tenant',
            (string) $tenant['workspace_name'],
            "Serial: {$licenseRow['serial_key']}, Plan: {$licenseRow['plan_name']}"
        );

        $updated = MasterDatabase::findTenantById($tenantId) ?: $tenant;
        return [
            'tenant' => $updated,
            'license' => self::buildLicenseSummary($updated),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function deleteTenantPermanently(int $tenantId, string $actorEmail = 'Owner'): array
    {
        $tenant = MasterDatabase::findTenantById($tenantId);
        if (!$tenant) {
            throw new RuntimeException('Workspace tidak ditemukan.');
        }
        $code = (string) ($tenant['tenant_code'] ?? '');
        if ($code === 'legacy_default') {
            throw new RuntimeException('Workspace legacy_default tidak dapat dihapus permanen dari panel ini.');
        }

        $master = MasterDatabase::connection();
        $now = date('Y-m-d H:i:s');

        $master->prepare('DELETE FROM password_reset_tokens WHERE tenant_id = ?')->execute([$tenantId]);
        $master->prepare('DELETE FROM tenant_user_directory WHERE tenant_id = ?')->execute([$tenantId]);
        $master->prepare('DELETE FROM share_link_directory WHERE tenant_code = ?')->execute([$code]);
        $master->prepare("UPDATE license_keys SET status = 'revoked', tenant_id = 0, updated_at = ? WHERE tenant_id = ?")->execute([$now, $tenantId]);
        $master->prepare('DELETE FROM tenants WHERE id = ?')->execute([$tenantId]);

        // Delete isolated database
        $driver = strtolower((string) ($tenant['db_driver'] ?? 'sqlite'));
        $dbName = (string) ($tenant['db_name'] ?? '');
        if ($driver === 'mysql') {
            $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '', $dbName);
            if ($safeDb !== '') {
                Env::load();
                $host = Env::get('DB_HOST', '127.0.0.1');
                $port = Env::get('DB_PORT', '3306');
                $user = Env::get('DB_USERNAME', 'root');
                $pass = Env::get('DB_PASSWORD', '');
                try {
                    $srv = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    ]);
                    $srv->exec("DROP DATABASE IF EXISTS `{$safeDb}`");
                } catch (Throwable $ignored) {
                }
            }
        } else {
            $storageRoot = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage');
            $rel = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $dbName), DIRECTORY_SEPARATOR);
            $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . $rel;
            $absDirReal = realpath(dirname($abs));
            if ($storageRoot !== false && $absDirReal !== false && str_starts_with(strtolower($absDirReal), strtolower($storageRoot))) {
                foreach (['', '-wal', '-shm'] as $suf) {
                    if (is_file($abs . $suf)) {
                        @unlink($abs . $suf);
                    }
                }
            }
        }

        // Recursively delete isolated upload directory
        $safeCode = self::sanitizeTenantCode($code);
        if ($safeCode !== '') {
            $uploadsTenantsRoot = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tenants');
            $targetDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tenants' . DIRECTORY_SEPARATOR . $safeCode;
            $targetReal = realpath($targetDir);
            if ($uploadsTenantsRoot !== false && $targetReal !== false && str_starts_with(strtolower($targetReal), strtolower($uploadsTenantsRoot . DIRECTORY_SEPARATOR))) {
                self::deleteDirRecursive($targetReal);
            }
        }

        MasterDatabase::logAudit(
            $actorEmail,
            'delete_tenant',
            'tenant',
            (string) $tenant['workspace_name'],
            "Deleted tenant {$code} ({$tenant['owner_email']})"
        );

        return ['deleted_code' => $code, 'workspace_name' => (string) $tenant['workspace_name']];
    }

    private static function deleteDirRecursive(string $dir): void
    {
        $items = @scandir($dir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                self::deleteDirRecursive($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    /**
     * @return array<string, mixed>
     */
    public static function createPasswordResetRequest(string $email, string $baseUrl): array
    {
        $clean = strtolower(trim($email));
        if (!filter_var($clean, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Silakan masukkan alamat email yang valid.');
        }

        $tenant = MasterDatabase::findTenantByEmail($clean);
        if (!$tenant) {
            return ['sent' => false];
        }

        try {
            self::assertTenantLicenseValid($tenant);
        } catch (Throwable $e) {
            return ['sent' => false];
        }

        $master = MasterDatabase::connection();
        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        $master->prepare("DELETE FROM password_reset_tokens WHERE LOWER(email) = ? OR expires_at < ?")->execute([$clean, $now]);
        $ins = $master->prepare('
            INSERT INTO password_reset_tokens (token_hash, email, tenant_id, tenant_code, expires_at, used_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $tokenHash,
            $clean,
            (int) $tenant['id'],
            (string) $tenant['tenant_code'],
            $expiresAt,
            '',
            $now,
        ]);

        $resetUrl = rtrim($baseUrl, '/') . '/login.php?reset_token=' . $rawToken;
        $platform = MasterDatabase::getPlatformProfile();
        $platName = $platform['platform_name'] ?: 'Branchly';
        $subject = "[{$platName}] Reset Password Akun Anda";
        $plainBody = "Halo,\n\nKami menerima permintaan reset password untuk akun {$clean} di workspace {$tenant['workspace_name']}.\n\nKlik link berikut untuk membuat password baru (berlaku 30 menit):\n{$resetUrl}\n\nJika Anda tidak merasa meminta reset ini, abaikan email ini.\n";
        $safePlat = htmlspecialchars($platName, ENT_QUOTES, 'UTF-8');
        $safeWs = htmlspecialchars((string) $tenant['workspace_name'], ENT_QUOTES, 'UTF-8');
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
        $htmlBody = "
            <div style=\"font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e5e7eb;border-radius:16px;\">
              <h2 style=\"margin:0 0 12px;color:#0f172a;\">{$safePlat} — Reset Password</h2>
              <p style=\"color:#475569;font-size:14px;line-height:1.6;\">Kami menerima permintaan reset password untuk akun <strong>{$clean}</strong> di workspace <strong>{$safeWs}</strong>.</p>
              <p style=\"margin:22px 0;\">
                <a href=\"{$safeUrl}\" style=\"display:inline-block;padding:12px 22px;background:#1d7347;color:#ffffff;text-decoration:none;border-radius:999px;font-weight:700;font-size:14px;\">Buat Password Baru</a>
              </p>
              <p style=\"color:#64748b;font-size:12.5px;line-height:1.5;\">Link berlaku selama 30 menit. Jika tombol tidak berfungsi, salin URL berikut:<br><span style=\"word-break:break-all;\">{$safeUrl}</span></p>
            </div>
        ";
        try {
            Mailer::send($clean, $subject, $htmlBody, $plainBody);
        } catch (Throwable $mailErr) {
            MasterDatabase::logAudit($clean, 'password_reset_mail_error', 'user', $clean, $mailErr->getMessage());
        }

        MasterDatabase::logAudit($clean, 'request_password_reset', 'user', $clean, "Workspace: {$tenant['workspace_name']}");

        return [
            'sent' => true,
            'reset_url' => $resetUrl,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * @return array{email: string}
     */
    public static function completePasswordReset(string $rawToken, string $newPassword): array
    {
        $cleanToken = trim($rawToken);
        if ($cleanToken === '') {
            throw new RuntimeException('Token reset password tidak valid.');
        }
        if (strlen($newPassword) < 8) {
            throw new RuntimeException('Password baru minimal harus 8 karakter.');
        }

        $master = MasterDatabase::connection();
        $tokenHash = hash('sha256', $cleanToken);
        $stmt = $master->prepare('SELECT * FROM password_reset_tokens WHERE token_hash = ? LIMIT 1');
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();

        if (!$row || trim((string) ($row['used_at'] ?? '')) !== '') {
            throw new RuntimeException('Link reset password tidak valid atau sudah pernah digunakan.');
        }
        if (strtotime((string) $row['expires_at']) < time()) {
            throw new RuntimeException('Link reset password sudah kedaluwarsa. Silakan ajukan ulang.');
        }

        $tenant = MasterDatabase::findTenantById((int) $row['tenant_id']);
        if (!$tenant) {
            throw new RuntimeException('Workspace tidak ditemukan.');
        }
        self::assertTenantLicenseValid($tenant);

        $prevCode = Database::getTenantCode();
        $prevDb = Database::getDbName();
        $prevSkip = Database::getSkipDemoSeed();

        try {
            Database::setTenant((string) $tenant['tenant_code'], (string) $tenant['db_name'], true);
            $pdo = Database::connection();
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE LOWER(email) = ?');
            $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), strtolower((string) $row['email'])]);
            if ($upd->rowCount() === 0) {
                throw new RuntimeException('Akun user tidak ditemukan di workspace ini.');
            }

            $master->prepare('UPDATE password_reset_tokens SET used_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), (int) $row['id']]);
            MasterDatabase::logAudit((string) $row['email'], 'complete_password_reset', 'user', (string) $row['email'], "Workspace: {$tenant['workspace_name']}");

            return ['email' => (string) $row['email']];
        } finally {
            Database::setTenant($prevCode, $prevDb, $prevSkip);
            Database::resetConnection();
        }
    }
}
