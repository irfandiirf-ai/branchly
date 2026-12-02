<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class Mailer
{
    /**
     * @return array<string, mixed>
     */
    public static function getConfig(): array
    {
        Env::load();
        $host = trim(MasterDatabase::getSetting('SMTP_HOST', Env::get('SMTP_HOST', '')));
        $port = (int) (MasterDatabase::getSetting('SMTP_PORT', Env::get('SMTP_PORT', '465')) ?: 465);
        $enc = strtolower(trim(MasterDatabase::getSetting('SMTP_ENCRYPTION', Env::get('SMTP_ENCRYPTION', 'ssl'))));
        if (!in_array($enc, ['ssl', 'tls', 'none'], true)) {
            $enc = 'ssl';
        }
        $user = trim(MasterDatabase::getSetting('SMTP_USER', Env::get('SMTP_USER', '')));
        $pass = MasterDatabase::getSetting('SMTP_PASS', Env::get('SMTP_PASS', ''));
        $fromEmail = trim(MasterDatabase::getSetting('SMTP_FROM_EMAIL', Env::get('SMTP_FROM_EMAIL', '')));
        if ($fromEmail === '') {
            $fromEmail = $user;
        }
        $fromName = trim(MasterDatabase::getSetting('SMTP_FROM_NAME', Env::get('SMTP_FROM_NAME', '')));
        if ($fromName === '') {
            $fromName = MasterDatabase::getSetting('PLATFORM_NAME', 'Branchly') ?: 'Branchly';
        }

        return [
            'configured' => ($host !== '' && $user !== '' && $pass !== '' && $fromEmail !== ''),
            'host' => $host,
            'port' => $port > 0 ? $port : 465,
            'encryption' => $enc,
            'user' => $user,
            'pass' => $pass,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
        ];
    }

    public static function send(string $toEmail, string $subject, string $htmlBody, string $plainBody = ''): bool
    {
        $cfg = self::getConfig();
        $cleanTo = trim($toEmail);
        if (!filter_var($cleanTo, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Alamat email tujuan tidak valid.');
        }

        if (!$cfg['configured']) {
            $from = $cfg['from_email'] ?: 'noreply@localhost';
            $headers = "MIME-Version: 1.0\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "From: {$cfg['from_name']} <{$from}>\r\n";
            return @mail($cleanTo, $subject, $htmlBody, $headers);
        }

        self::sendViaSmtp($cfg, $cleanTo, $subject, $htmlBody, $plainBody);
        return true;
    }

    /**
     * @param array<string, mixed> $cfg
     */
    private static function sendViaSmtp(array $cfg, string $to, string $subject, string $htmlBody, string $plainBody): void
    {
        $host = (string) $cfg['host'];
        $port = (int) $cfg['port'];
        $enc = (string) $cfg['encryption'];
        $user = (string) $cfg['user'];
        $pass = (string) $cfg['pass'];
        $fromEmail = (string) $cfg['from_email'];
        $fromName = (string) $cfg['from_name'];

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if ($fp === false) {
            throw new RuntimeException("Gagal terhubung ke SMTP {$host}:{$port} — {$errstr} ({$errno})");
        }

        stream_set_timeout($fp, 15);

        try {
            self::expectCode($fp, [220], 'SMTP greeting');
            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
            self::sendCmd($fp, "EHLO {$ehloHost}", [250], 'EHLO');

            if ($enc === 'tls') {
                self::sendCmd($fp, 'STARTTLS', [220], 'STARTTLS');
                $cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoOk !== true) {
                    throw new RuntimeException('Gagal mengaktifkan enkripsi STARTTLS.');
                }
                self::sendCmd($fp, "EHLO {$ehloHost}", [250], 'EHLO after STARTTLS');
            }

            self::sendCmd($fp, 'AUTH LOGIN', [334], 'AUTH LOGIN');
            self::sendCmd($fp, base64_encode($user), [334], 'SMTP Username');
            self::sendCmd($fp, base64_encode($pass), [235], 'SMTP Password');

            self::sendCmd($fp, "MAIL FROM:<{$fromEmail}>", [250], 'MAIL FROM');
            self::sendCmd($fp, "RCPT TO:<{$to}>", [250, 251], 'RCPT TO');
            self::sendCmd($fp, 'DATA', [354], 'DATA');

            $boundary = 'brch_' . bin2hex(random_bytes(8));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $plain = $plainBody !== '' ? $plainBody : strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody));

            $message = "Date: " . date('r') . "\r\n"
                . "From: {$encodedFromName} <{$fromEmail}>\r\n"
                . "To: <{$to}>\r\n"
                . "Subject: {$encodedSubject}\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n"
                . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plain)) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--{$boundary}--\r\n";

            // Dot-stuffing per RFC 5321
            $message = preg_replace('/^\./m', '..', $message) ?? $message;
            fwrite($fp, $message . "\r\n.\r\n");
            self::expectCode($fp, [250], 'SMTP message body');
            self::sendCmd($fp, 'QUIT', [221, 250], 'QUIT');
        } finally {
            @fclose($fp);
        }
    }

    /**
     * @param resource $fp
     * @param array<int, int> $expected
     */
    private static function sendCmd($fp, string $cmd, array $expected, string $stage): string
    {
        fwrite($fp, $cmd . "\r\n");
        return self::expectCode($fp, $expected, $stage);
    }

    /**
     * @param resource $fp
     * @param array<int, int> $expected
     */
    private static function expectCode($fp, array $expected, string $stage): string
    {
        $response = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new RuntimeException("SMTP error on {$stage}: " . trim($response ?: 'No response'));
        }
        return $response;
    }
}
