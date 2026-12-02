<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Google Drive REST API v3 Integration Service
 * Supports:
 * 1) Google Service Account JSON Key (RS256 JWT -> OAuth2 Bearer Token)
 * 2) OAuth2 Refresh Token (Client ID + Client Secret + Refresh Token)
 * 3) Direct OAuth2 Access Token
 * Plus optional Root Folder ID for organizing Brand/Branch assets.
 */
final class GoogleDriveService
{
    private const DRIVE_FILES_API = 'https://www.googleapis.com/drive/v3/files';
    private const DRIVE_UPLOAD_API = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name,mimeType,size,webViewLink,webContentLink,thumbnailLink';
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    /**
     * @return array{configured: bool, mode: string, folder_id: string, client_email: string}
     */
    public static function getStatus(): array
    {
        $saJson = trim(Database::getSetting('GDRIVE_SERVICE_ACCOUNT_JSON', ''));
        $refreshToken = trim(Database::getSetting('GDRIVE_REFRESH_TOKEN', ''));
        $clientId = trim(Database::getSetting('GDRIVE_CLIENT_ID', ''));
        $accessToken = trim(Database::getSetting('GDRIVE_ACCESS_TOKEN', ''));
        $folderId = trim(Database::getSetting('GDRIVE_FOLDER_ID', ''));

        if ($saJson !== '') {
            $decoded = json_decode($saJson, true);
            if (is_array($decoded) && !empty($decoded['client_email']) && !empty($decoded['private_key'])) {
                return [
                    'configured' => true,
                    'mode' => 'Service Account',
                    'folder_id' => $folderId,
                    'client_email' => (string) $decoded['client_email'],
                ];
            }
        }

        if ($clientId !== '' && $refreshToken !== '') {
            return [
                'configured' => true,
                'mode' => 'OAuth2 Refresh Token',
                'folder_id' => $folderId,
                'client_email' => 'OAuth2 Connected',
            ];
        }

        if ($accessToken !== '') {
            return [
                'configured' => true,
                'mode' => 'OAuth2 Access Token',
                'folder_id' => $folderId,
                'client_email' => 'Bearer Token Active',
            ];
        }

        return [
            'configured' => false,
            'mode' => 'Local Vault (Google Drive API Not Configured)',
            'folder_id' => $folderId,
            'client_email' => '',
        ];
    }

    public static function resolveBearerToken(): string
    {
        // 1. Check Service Account JSON
        $saJson = trim(Database::getSetting('GDRIVE_SERVICE_ACCOUNT_JSON', ''));
        if ($saJson !== '') {
            $sa = json_decode($saJson, true);
            if (!is_array($sa) || empty($sa['client_email']) || empty($sa['private_key'])) {
                throw new RuntimeException('Invalid Google Service Account JSON in Google Drive settings.');
            }
            return self::exchangeServiceAccountJwt((string) $sa['client_email'], (string) $sa['private_key']);
        }

        // 2. Check OAuth2 Refresh Token
        $clientId = trim(Database::getSetting('GDRIVE_CLIENT_ID', ''));
        $clientSecret = trim(Database::getSetting('GDRIVE_CLIENT_SECRET', ''));
        $refreshToken = trim(Database::getSetting('GDRIVE_REFRESH_TOKEN', ''));
        if ($clientId !== '' && $clientSecret !== '' && $refreshToken !== '') {
            $postBody = http_build_query([
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);
            [$code, $resp, $err] = self::curlRequest(self::OAUTH_TOKEN_URL, 'POST', [
                'Content-Type: application/x-www-form-urlencoded',
            ], $postBody);

            if ($err !== '') {
                throw new RuntimeException('Google OAuth connection error: ' . $err);
            }
            $data = json_decode($resp, true);
            if ($code !== 200 || empty($data['access_token'])) {
                $msg = $data['error_description'] ?? $data['error'] ?? ('HTTP ' . $code);
                throw new RuntimeException('Google OAuth token refresh failed: ' . $msg);
            }
            return (string) $data['access_token'];
        }

        // 3. Direct Access Token
        $accessToken = trim(Database::getSetting('GDRIVE_ACCESS_TOKEN', ''));
        if ($accessToken !== '') {
            return $accessToken;
        }

        throw new RuntimeException('Google Drive API credentials are not configured yet. Open App Settings → Google Drive & Auto-Post API.');
    }

    /**
     * Uploads a local file to Google Drive v3 via multipart upload and makes it link-viewable if requested.
     *
     * @return array{id: string, webViewLink: string, webContentLink: string, thumbnailLink: string}
     */
    public static function uploadFile(
        string $localFilePath,
        string $fileName,
        string $mimeType,
        string $description = '',
        bool $makeAnyoneReader = true
    ): array {
        if (!is_file($localFilePath)) {
            throw new RuntimeException('Local asset file not found for Google Drive upload.');
        }

        $token = self::resolveBearerToken();
        $folderId = trim(Database::getSetting('GDRIVE_FOLDER_ID', ''));

        $meta = [
            'name' => $fileName,
            'description' => $description,
        ];
        if ($folderId !== '') {
            $meta['parents'] = [$folderId];
        }

        $boundary = 'branchly_gdrive_' . bin2hex(random_bytes(8));
        $fileBytes = (string) file_get_contents($localFilePath);

        $multipart = "--{$boundary}\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\r\n"
            . "--{$boundary}\r\n"
            . "Content-Type: {$mimeType}\r\n\r\n"
            . $fileBytes . "\r\n"
            . "--{$boundary}--";

        [$code, $resp, $err] = self::curlRequest(self::DRIVE_UPLOAD_API, 'POST', [
            'Authorization: Bearer ' . $token,
            'Content-Type: multipart/related; boundary=' . $boundary,
        ], $multipart);

        if ($err !== '') {
            throw new RuntimeException('Google Drive upload network error: ' . $err);
        }

        $decoded = json_decode($resp, true);
        if (!in_array($code, [200, 201], true) || !is_array($decoded) || empty($decoded['id'])) {
            $msg = $decoded['error']['message'] ?? ('HTTP ' . $code);
            throw new RuntimeException('Google Drive upload error: ' . $msg);
        }

        $fileId = (string) $decoded['id'];

        if ($makeAnyoneReader) {
            self::curlRequest(
                self::DRIVE_FILES_API . '/' . rawurlencode($fileId) . '/permissions',
                'POST',
                [
                    'Authorization: Bearer ' . $token,
                    'Content-Type: application/json',
                ],
                json_encode(['role' => 'reader', 'type' => 'anyone']) ?: '{}'
            );
        }

        return [
            'id' => $fileId,
            'webViewLink' => (string) ($decoded['webViewLink'] ?? "https://drive.google.com/file/d/{$fileId}/view"),
            'webContentLink' => (string) ($decoded['webContentLink'] ?? "https://drive.google.com/uc?export=download&id={$fileId}"),
            'thumbnailLink' => (string) ($decoded['thumbnailLink'] ?? ''),
        ];
    }

    public static function renameOrUpdateFile(string $fileId, string $newName, string $description = ''): void
    {
        $cleanId = trim($fileId);
        if ($cleanId === '' || !self::getStatus()['configured']) {
            return;
        }

        $token = self::resolveBearerToken();
        $payload = json_encode([
            'name' => $newName,
            'description' => $description,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        [$code, $resp, $err] = self::curlRequest(
            self::DRIVE_FILES_API . '/' . rawurlencode($cleanId),
            'PATCH',
            [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            $payload
        );

        if ($err !== '' || !in_array($code, [200, 204], true)) {
            $decoded = json_decode($resp, true);
            $msg = $decoded['error']['message'] ?? $err ?: ('HTTP ' . $code);
            throw new RuntimeException('Google Drive rename failed: ' . $msg);
        }
    }

    public static function deleteFile(string $fileId): void
    {
        $cleanId = trim($fileId);
        if ($cleanId === '' || !self::getStatus()['configured']) {
            return;
        }

        $token = self::resolveBearerToken();
        self::curlRequest(
            self::DRIVE_FILES_API . '/' . rawurlencode($cleanId),
            'DELETE',
            ['Authorization: Bearer ' . $token]
        );
    }

    /**
     * Lists files from the configured Google Drive folder (or root accessible files) for 1-click sync.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listRemoteFiles(int $pageSize = 30): array
    {
        $token = self::resolveBearerToken();
        $folderId = trim(Database::getSetting('GDRIVE_FOLDER_ID', ''));

        $qParts = ['trashed = false', "mimeType != 'application/vnd.google-apps.folder'"];
        if ($folderId !== '') {
            $escapedFolder = str_replace("'", "\\'", $folderId);
            $qParts[] = "'{$escapedFolder}' in parents";
        }

        $query = http_build_query([
            'q' => implode(' and ', $qParts),
            'pageSize' => max(1, min(100, $pageSize)),
            'fields' => 'files(id,name,mimeType,size,description,webViewLink,webContentLink,thumbnailLink,createdTime)',
            'orderBy' => 'modifiedTime desc',
        ]);

        [$code, $resp, $err] = self::curlRequest(
            self::DRIVE_FILES_API . '?' . $query,
            'GET',
            ['Authorization: Bearer ' . $token]
        );

        if ($err !== '') {
            throw new RuntimeException('Failed to connect to Google Drive API: ' . $err);
        }

        $decoded = json_decode($resp, true);
        if ($code !== 200 || !is_array($decoded)) {
            $msg = $decoded['error']['message'] ?? ('HTTP ' . $code);
            throw new RuntimeException('Google Drive list error: ' . $msg);
        }

        return is_array($decoded['files'] ?? null) ? $decoded['files'] : [];
    }

    public static function detectAssetType(string $mimeType, string $fileName = ''): string
    {
        $m = strtolower($mimeType);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (str_starts_with($m, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
            return 'Image';
        }
        if (str_starts_with($m, 'video/') || in_array($ext, ['mp4', 'mov', 'webm', 'mkv'], true)) {
            return 'Video';
        }
        if (in_array($ext, ['psd', 'ai', 'fig', 'sketch', 'eps'], true)) {
            return 'Design';
        }
        if (str_contains($m, 'pdf') || str_contains($m, 'document') || str_contains($m, 'presentation') || str_contains($m, 'sheet') || in_array($ext, ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'], true)) {
            return 'Document';
        }
        return 'Other';
    }

    private static function exchangeServiceAccountJwt(string $clientEmail, string $privateKey): string
    {
        $now = time();
        $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']) ?: '');
        $claim = self::base64UrlEncode(json_encode([
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/drive',
            'aud' => self::OAUTH_TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]) ?: '');

        $unsigned = $header . '.' . $claim;
        $signature = '';
        if (!openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Failed to sign Google Service Account JWT with private_key.');
        }

        $jwt = $unsigned . '.' . self::base64UrlEncode($signature);
        $body = http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        [$code, $resp, $err] = self::curlRequest(self::OAUTH_TOKEN_URL, 'POST', [
            'Content-Type: application/x-www-form-urlencoded',
        ], $body);

        if ($err !== '') {
            throw new RuntimeException('Google Service Account token request failed: ' . $err);
        }

        $data = json_decode($resp, true);
        if ($code !== 200 || empty($data['access_token'])) {
            $msg = $data['error_description'] ?? $data['error'] ?? ('HTTP ' . $code);
            throw new RuntimeException('Google Service Account auth error: ' . $msg);
        }

        return (string) $data['access_token'];
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * @param array<int, string> $headers
     * @return array{0: int, 1: string, 2: string}
     */
    private static function curlRequest(string $url, string $method = 'GET', array $headers = [], ?string $body = null): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return [0, '', 'Failed to initialize cURL.'];
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }

        $caPath = Env::get('CURL_CA_BUNDLE', '');
        if ($caPath !== '' && file_exists($caPath)) {
            $opts[CURLOPT_CAINFO] = $caPath;
        } elseif (stripos(PHP_OS_FAMILY, 'Windows') !== false && !ini_get('curl.cainfo') && !ini_get('openssl.cafile')) {
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
        }

        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [$code, is_string($resp) ? $resp : '', $err];
    }
}
