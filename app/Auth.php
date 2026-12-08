<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Auth
{
    public static function startSession(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

            @ini_set('session.gc_maxlifetime', (string) (86400 * 7));
            session_name('BRANCHLY_SESS');
            session_set_cookie_params([
                'lifetime' => 86400 * 7,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function isLoggedIn(): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }
        self::startSession();
        return !empty($_SESSION['branchly_user_id'])
            && (int) $_SESSION['branchly_user_id'] > 0
            && !empty($_SESSION['branchly_tenant_code']);
    }

    public static function loggedInUserId(): int
    {
        if (PHP_SAPI === 'cli') {
            return (int) Database::getSetting('ACTIVE_USER_ID', '1');
        }
        self::startSession();
        return isset($_SESSION['branchly_user_id']) ? (int) $_SESSION['branchly_user_id'] : 0;
    }

    public static function loggedInTenantId(): int
    {
        if (PHP_SAPI === 'cli') {
            return 0;
        }
        self::startSession();
        return isset($_SESSION['branchly_tenant_id']) ? (int) $_SESSION['branchly_tenant_id'] : 0;
    }

    public static function loggedInTenantCode(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }
        self::startSession();
        return isset($_SESSION['branchly_tenant_code']) ? (string) $_SESSION['branchly_tenant_code'] : '';
    }

    public static function loggedInTenantDb(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }
        self::startSession();
        return isset($_SESSION['branchly_tenant_db']) ? (string) $_SESSION['branchly_tenant_db'] : '';
    }

    /**
     * @param array<string, mixed> $tenant
     */
    public static function loginTenantUser(int $userId, array $tenant): void
    {
        self::startSession();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['branchly_user_id'] = $userId;
            $_SESSION['branchly_tenant_id'] = (int) ($tenant['id'] ?? 0);
            $_SESSION['branchly_tenant_code'] = (string) ($tenant['tenant_code'] ?? '');
            $_SESSION['branchly_tenant_db'] = (string) ($tenant['db_name'] ?? '');
            $_SESSION['branchly_login_at'] = time();
        }
        Database::setSetting('ACTIVE_USER_ID', (string) $userId);
    }

    public static function loginUser(int $userId): void
    {
        self::startSession();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['branchly_user_id'] = $userId;
            $_SESSION['branchly_login_at'] = time();
        }
        Database::setSetting('ACTIVE_USER_ID', (string) $userId);
    }

    public static function logout(): void
    {
        self::startSession();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            unset(
                $_SESSION['branchly_user_id'],
                $_SESSION['branchly_tenant_id'],
                $_SESSION['branchly_tenant_code'],
                $_SESSION['branchly_tenant_db'],
                $_SESSION['branchly_login_at']
            );
            if (!self::isOwnerLoggedIn()) {
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $params['path'] ?? '/',
                        $params['domain'] ?? '',
                        (bool) ($params['secure'] ?? false),
                        (bool) ($params['httponly'] ?? true)
                    );
                }
                session_destroy();
            }
        }
    }

    public static function isOwnerLoggedIn(): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }
        self::startSession();
        return !empty($_SESSION['branchly_owner_id']) && (int) $_SESSION['branchly_owner_id'] > 0;
    }

    public static function ownerId(): int
    {
        if (PHP_SAPI === 'cli') {
            return 1;
        }
        self::startSession();
        return isset($_SESSION['branchly_owner_id']) ? (int) $_SESSION['branchly_owner_id'] : 0;
    }

    /**
     * @return array<string, mixed>
     */
    public static function ownerProfile(): array
    {
        self::startSession();
        return [
            'id' => self::ownerId(),
            'email' => (string) ($_SESSION['branchly_owner_email'] ?? ''),
            'full_name' => (string) ($_SESSION['branchly_owner_name'] ?? 'Platform Owner'),
        ];
    }

    /**
     * @param array<string, mixed> $owner
     */
    public static function loginOwner(array $owner): void
    {
        self::startSession();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['branchly_owner_id'] = (int) ($owner['id'] ?? 0);
            $_SESSION['branchly_owner_email'] = (string) ($owner['email'] ?? '');
            $_SESSION['branchly_owner_name'] = (string) ($owner['full_name'] ?? 'Platform Owner');
        }
    }

    public static function logoutOwner(): void
    {
        self::startSession();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            unset(
                $_SESSION['branchly_owner_id'],
                $_SESSION['branchly_owner_email'],
                $_SESSION['branchly_owner_name']
            );
            if (!self::isLoggedIn()) {
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $params['path'] ?? '/',
                        $params['domain'] ?? '',
                        (bool) ($params['secure'] ?? false),
                        (bool) ($params['httponly'] ?? true)
                    );
                }
                session_destroy();
            }
        }
    }

    /**
     * Verifies credentials and returns user row or throws RuntimeException.
     *
     * @param array<string, mixed>|null $tenant
     * @return array<string, mixed>
     */
    public static function attempt(PDO $pdo, string $email, string $password, ?array $tenant = null): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || $password === '') {
            throw new \RuntimeException('Please enter both your email address and password.');
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$cleanEmail]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new \RuntimeException('Invalid email address or password.');
        }

        if (strtolower((string) ($user['status'] ?? 'Active')) === 'inactive') {
            throw new \RuntimeException('This account is currently inactive. Please contact your Super Admin.');
        }

        $hash = (string) ($user['password_hash'] ?? '');
        if ($hash === '') {
            $defaultPass = 'admin123';
            $hash = password_hash($defaultPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$hash, (int) $user['id']]);
        }

        if (!password_verify($password, $hash)) {
            throw new \RuntimeException('Invalid email address or password.');
        }

        if ($tenant !== null) {
            self::loginTenantUser((int) $user['id'], $tenant);
        } else {
            self::loginUser((int) $user['id']);
        }
        unset($user['password_hash']);

        return $user;
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['branchly_csrf']) || !is_string($_SESSION['branchly_csrf'])) {
            $_SESSION['branchly_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['branchly_csrf'];
    }

    public static function verifyCsrfToken(?string $token): void
    {
        $expected = self::csrfToken();
        $provided = trim((string) $token);
        if ($provided === '' || !hash_equals($expected, $provided)) {
            throw new \RuntimeException('Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.');
        }
    }
}
