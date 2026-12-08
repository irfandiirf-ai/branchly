<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

class Security
{
    private static bool $rateLimitTableReady = false;

    /**
     * Send standard HTTP security headers for web responses.
     */
    public static function sendHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    }

    /**
     * Return a safe client IP address for rate-limiting buckets.
     */
    public static function clientIp(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if ($remote !== '' && filter_var($remote, FILTER_VALIDATE_IP)) {
            return $remote;
        }
        return '0.0.0.0';
    }

    /**
     * Throw RuntimeException if the bucket+identifier is currently rate-limited.
     */
    public static function checkRateLimit(
        string $bucket,
        string $identifier,
        int $maxAttempts = 5,
        int $windowSeconds = 600
    ): void {
        $pdo = self::rateLimitPdo();
        $key = self::rateKey($bucket, $identifier);
        $now = time();

        $stmt = $pdo->prepare('SELECT attempts, window_start, blocked_until FROM rate_limits WHERE rate_key = :k');
        $stmt->execute([':k' => $key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return;
        }

        $blockedUntil = (int) $row['blocked_until'];
        if ($blockedUntil > $now) {
            $waitSec = $blockedUntil - $now;
            $waitMin = max(1, (int) ceil($waitSec / 60));
            throw new RuntimeException("Terlalu banyak percobaan. Silakan coba lagi dalam {$waitMin} menit.");
        }

        $windowStart = (int) $row['window_start'];
        if (($now - $windowStart) > $windowSeconds) {
            self::clearRateLimit($bucket, $identifier);
        }
    }

    /**
     * Record a failed attempt and lock out if threshold is reached.
     */
    public static function recordFailedAttempt(
        string $bucket,
        string $identifier,
        int $maxAttempts = 5,
        int $windowSeconds = 600,
        int $blockSeconds = 900
    ): void {
        $pdo = self::rateLimitPdo();
        $key = self::rateKey($bucket, $identifier);
        $now = time();

        $stmt = $pdo->prepare('SELECT attempts, window_start, blocked_until FROM rate_limits WHERE rate_key = :k');
        $stmt->execute([':k' => $key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $attempts = 1;
        $windowStart = $now;
        $blockedUntil = 0;

        if ($row) {
            $prevWindowStart = (int) $row['window_start'];
            if (($now - $prevWindowStart) <= $windowSeconds) {
                $attempts = (int) $row['attempts'] + 1;
                $windowStart = $prevWindowStart;
            }
            if ($attempts >= $maxAttempts) {
                $blockedUntil = $now + $blockSeconds;
            }
            $upd = $pdo->prepare(
                'UPDATE rate_limits SET attempts = :a, window_start = :w, blocked_until = :b WHERE rate_key = :k'
            );
            $upd->execute([
                ':a' => $attempts,
                ':w' => $windowStart,
                ':b' => $blockedUntil,
                ':k' => $key,
            ]);
            return;
        }

        if ($attempts >= $maxAttempts) {
            $blockedUntil = $now + $blockSeconds;
        }
        $ins = $pdo->prepare(
            'INSERT INTO rate_limits (rate_key, attempts, window_start, blocked_until) VALUES (:k, :a, :w, :b)'
        );
        $ins->execute([
            ':k' => $key,
            ':a' => $attempts,
            ':w' => $windowStart,
            ':b' => $blockedUntil,
        ]);
    }

    /**
     * Clear recorded failed attempts after a successful action.
     */
    public static function clearRateLimit(string $bucket, string $identifier): void
    {
        $pdo = self::rateLimitPdo();
        $stmt = $pdo->prepare('DELETE FROM rate_limits WHERE rate_key = :k');
        $stmt->execute([':k' => self::rateKey($bucket, $identifier)]);
    }

    /**
     * Validate that a URL is a public http/https endpoint and does not resolve to private/loopback/reserved IPs.
     */
    public static function assertSafePublicUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            throw new RuntimeException('URL tidak boleh kosong.');
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts)) {
            throw new RuntimeException('Format URL tidak valid.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('URL hanya boleh menggunakan protokol http:// atau https://.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('URL tidak boleh mengandung kredensial.');
        }

        if (
            $host === 'localhost'
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.localhost')
        ) {
            throw new RuntimeException('URL host lokal/internal tidak diizinkan.');
        }

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $resolved = @gethostbynamel($host);
            if (is_array($resolved)) {
                $ips = $resolved;
            }
            if (function_exists('dns_get_record')) {
                $aaaa = @dns_get_record($host, DNS_AAAA);
                if (is_array($aaaa)) {
                    foreach ($aaaa as $rec) {
                        if (!empty($rec['ipv6'])) {
                            $ips[] = (string) $rec['ipv6'];
                        }
                    }
                }
            }
        }

        if ($ips === []) {
            throw new RuntimeException('Host URL tidak dapat di-resolve.');
        }

        foreach ($ips as $ip) {
            $isPublic = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if ($isPublic === false) {
                throw new RuntimeException('Akses ke alamat IP privat, loopback, atau reserved tidak diizinkan.');
            }
        }

        return $trimmed;
    }

    /**
     * Validate and sanitize a stored URL, rejecting dangerous schemes like javascript:, data:, or vbscript:.
     */
    public static function sanitizeUrl(string $url, bool $allowRelativeUploads = false): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed)) {
            throw new RuntimeException('URL mengandung karakter tidak valid.');
        }

        if ($allowRelativeUploads) {
            $normalized = ltrim($trimmed, '/');
            if (str_starts_with($normalized, 'uploads/') && !str_contains($normalized, '..')) {
                return $normalized;
            }
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts)) {
            throw new RuntimeException('Format URL tidak valid.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = trim((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('URL harus menggunakan protokol http:// atau https://.');
        }

        return $trimmed;
    }

    private static function rateKey(string $bucket, string $identifier): string
    {
        return hash('sha256', $bucket . '|' . strtolower(trim($identifier)));
    }

    private static function rateLimitPdo(): PDO
    {
        $pdo = MasterDatabase::connection();
        if (!self::$rateLimitTableReady) {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS rate_limits (
                    rate_key VARCHAR(191) PRIMARY KEY,
                    attempts INT NOT NULL DEFAULT 0,
                    window_start INT NOT NULL DEFAULT 0,
                    blocked_until INT NOT NULL DEFAULT 0
                )'
            );
            self::$rateLimitTableReady = true;
        }
        return $pdo;
    }
}
