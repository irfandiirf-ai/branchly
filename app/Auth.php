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
            session_name('BRANCHLY_SESS');
            session_set_cookie_params([
                'lifetime' => 86400 * 7,
                'path' => '/',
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
        return !empty($_SESSION['branchly_user_id']) && (int) $_SESSION['branchly_user_id'] > 0;
    }

    public static function loggedInUserId(): int
    {
        if (PHP_SAPI === 'cli') {
            return (int) Database::getSetting('ACTIVE_USER_ID', '1');
        }
        self::startSession();
        return isset($_SESSION['branchly_user_id']) ? (int) $_SESSION['branchly_user_id'] : 0;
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

    /**
     * Verifies credentials and returns user row or throws RuntimeException.
     *
     * @return array<string, mixed>
     */
    public static function attempt(PDO $pdo, string $email, string $password): array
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
            // Backfill fallback if legacy row had no password hash yet
            $defaultPass = 'admin123';
            $hash = password_hash($defaultPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([$hash, (int) $user['id']]);
        }

        if (!password_verify($password, $hash)) {
            throw new \RuntimeException('Invalid email address or password.');
        }

        self::loginUser((int) $user['id']);
        unset($user['password_hash']);

        return $user;
    }
}
