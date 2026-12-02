<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

/**
 * Automated Social Publisher for Instagram (Meta Graph API v21.0) & TikTok (Content Posting API v2)
 * Supports:
 * - Instant Publishing & Scheduled Queue Execution
 * - Direct Meta Graph API / TikTok Direct Post API
 * - Custom Webhook Bridge (Make / n8n / Zapier / MAS Asset Bank Webhook)
 * - Built-in Sandbox Simulation Mode when live tokens are not yet configured
 */
final class SocialPublishService
{
    private const IG_GRAPH_BASE = 'https://graph.facebook.com/v21.0';
    private const TIKTOK_INIT_URL = 'https://open.tiktokapis.com/v2/post/publish/video/init/';

    /**
     * @return array{ig_configured: bool, tiktok_configured: bool, webhook_configured: bool, mode_label: string}
     */
    public static function getIntegrationStatus(): array
    {
        $igId = trim(Database::getSetting('IG_BUSINESS_ID', ''));
        $igToken = trim(Database::getSetting('IG_ACCESS_TOKEN', ''));
        $ttToken = trim(Database::getSetting('TIKTOK_ACCESS_TOKEN', ''));
        $webhook = trim(Database::getSetting('AUTOPOST_WEBHOOK_URL', ''));

        $igOk = $igId !== '' && $igToken !== '';
        $ttOk = $ttToken !== '';
        $whOk = $webhook !== '';

        $modes = [];
        if ($igOk) {
            $modes[] = 'IG Graph API';
        }
        if ($ttOk) {
            $modes[] = 'TikTok API';
        }
        if ($whOk) {
            $modes[] = 'Webhook Bridge';
        }

        return [
            'ig_configured' => $igOk,
            'tiktok_configured' => $ttOk,
            'webhook_configured' => $whOk,
            'mode_label' => $modes !== [] ? implode(' + ', $modes) : 'Sandbox Simulation (Ready — Add Tokens in Settings for Live API)',
        ];
    }

    /**
     * Publishes a scheduled_posts row immediately to selected platforms (Instagram, TikTok).
     *
     * @param array<string, mixed> $post
     * @param array<string, mixed> $branch
     * @return array<string, mixed>
     */
    public static function publishPost(PDO $pdo, array $post, array $branch = []): array
    {
        $postId = (int) ($post['id'] ?? 0);
        if ($postId <= 0) {
            throw new RuntimeException('Invalid scheduled post ID.');
        }

        $platforms = json_decode((string) ($post['platforms_json'] ?? '[]'), true);
        if (!is_array($platforms) || $platforms === []) {
            $platforms = ['Instagram'];
        }

        $mediaUrl = self::resolvePublicMediaUrl((string) ($post['media_url'] ?? ''));
        $igMediaType = strtoupper(trim((string) ($post['ig_media_type'] ?? 'IMAGE')));
        $captionIg = trim((string) ($post['caption_ig'] ?? ''));
        $captionTt = trim((string) ($post['caption_tiktok'] ?? '')) ?: $captionIg;

        // Resolve branch-specific credentials first, then global workspace settings
        $igBizId = trim((string) ($branch['ig_business_id'] ?? '')) ?: trim(Database::getSetting('IG_BUSINESS_ID', ''));
        $igToken = trim((string) ($branch['ig_access_token'] ?? '')) ?: trim(Database::getSetting('IG_ACCESS_TOKEN', ''));
        $ttToken = trim((string) ($branch['tiktok_access_token'] ?? '')) ?: trim(Database::getSetting('TIKTOK_ACCESS_TOKEN', ''));
        $webhookUrl = trim(Database::getSetting('AUTOPOST_WEBHOOK_URL', ''));

        $logs = [];
        $igPostId = (string) ($post['ig_post_id'] ?? '');
        $ttPubId = (string) ($post['tiktok_publish_id'] ?? '');
        $extUrls = [];
        $hasFailure = false;

        foreach ($platforms as $plat) {
            if ($plat === 'Instagram') {
                try {
                    if ($igBizId !== '' && $igToken !== '') {
                        if ($mediaUrl === '' || !preg_match('#^https?://#i', $mediaUrl)) {
                            throw new RuntimeException('Instagram Graph API requires a publicly reachable HTTPS media URL.');
                        }
                        $res = self::publishToInstagramGraph($igBizId, $igToken, $mediaUrl, $captionIg, $igMediaType);
                        $igPostId = $res['id'];
                        $extUrls['instagram'] = $res['permalink'];
                        $logs[] = "Instagram Graph API: Published ({$igPostId})";
                    } elseif ($webhookUrl !== '') {
                        $res = self::dispatchWebhook($webhookUrl, 'Instagram', $post, $branch, $mediaUrl, $captionIg);
                        $igPostId = $res['id'];
                        $logs[] = "Instagram via Webhook: Dispatched ({$igPostId})";
                    } else {
                        $igPostId = 'IG_SIM_' . strtoupper(bin2hex(random_bytes(4)));
                        $extUrls['instagram'] = (string) ($branch['instagram_url'] ?? 'https://instagram.com');
                        $logs[] = "Instagram [Sandbox Mode]: Simulated publish ({$igPostId})";
                    }
                } catch (\Throwable $e) {
                    $hasFailure = true;
                    $logs[] = 'Instagram Error: ' . $e->getMessage();
                }
            }

            if ($plat === 'TikTok') {
                try {
                    if ($ttToken !== '') {
                        if ($mediaUrl === '' || !preg_match('#^https?://#i', $mediaUrl)) {
                            throw new RuntimeException('TikTok Content Posting API requires a publicly reachable HTTPS video URL.');
                        }
                        $res = self::publishToTikTokApi($ttToken, $mediaUrl, $captionTt);
                        $ttPubId = $res['publish_id'];
                        $extUrls['tiktok'] = (string) ($branch['tiktok_url'] ?? 'https://tiktok.com');
                        $logs[] = "TikTok Direct API: Published ({$ttPubId})";
                    } elseif ($webhookUrl !== '') {
                        $res = self::dispatchWebhook($webhookUrl, 'TikTok', $post, $branch, $mediaUrl, $captionTt);
                        $ttPubId = $res['id'];
                        $logs[] = "TikTok via Webhook: Dispatched ({$ttPubId})";
                    } else {
                        $ttPubId = 'TT_SIM_' . strtoupper(bin2hex(random_bytes(4)));
                        $extUrls['tiktok'] = (string) ($branch['tiktok_url'] ?? 'https://tiktok.com');
                        $logs[] = "TikTok [Sandbox Mode]: Simulated publish ({$ttPubId})";
                    }
                } catch (\Throwable $e) {
                    $hasFailure = true;
                    $logs[] = 'TikTok Error: ' . $e->getMessage();
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $finalStatus = ($hasFailure && $igPostId === '' && $ttPubId === '') ? 'Failed' : 'Published';
        $publishedAt = $finalStatus === 'Published' ? $now : '';
        $logStr = implode(' | ', $logs);

        $upd = $pdo->prepare('
            UPDATE scheduled_posts
            SET status = ?, ig_post_id = ?, tiktok_publish_id = ?, external_urls_json = ?,
                result_log = ?, published_at = ?, updated_at = ?
            WHERE id = ?
        ');
        $upd->execute([
            $finalStatus,
            $igPostId,
            $ttPubId,
            json_encode($extUrls, JSON_UNESCAPED_SLASHES),
            $logStr,
            $publishedAt,
            $now,
            $postId,
        ]);

        // Sync linked Content Hub brief status to Published
        $contentId = (int) ($post['content_id'] ?? 0);
        if ($finalStatus === 'Published' && $contentId > 0) {
            $cUpd = $pdo->prepare("UPDATE content_generator SET status = 'Published', updated_at = ? WHERE id = ?");
            $cUpd->execute([$now, $contentId]);
        }

        $refresh = $pdo->prepare('SELECT * FROM scheduled_posts WHERE id = ? LIMIT 1');
        $refresh->execute([$postId]);

        return $refresh->fetch() ?: $post;
    }

    /**
     * Automatically processes any Scheduled posts whose scheduled_at <= current timestamp.
     *
     * @param array<string, array<string, mixed>> $branchesMap
     */
    public static function processDueScheduledPosts(PDO $pdo, array $branchesMap): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $pdo->prepare("SELECT * FROM scheduled_posts WHERE status = 'Scheduled' AND scheduled_at <= ? ORDER BY scheduled_at ASC LIMIT 10");
        $stmt->execute([$now]);
        $dueRows = $stmt->fetchAll();

        $processed = 0;
        foreach ($dueRows as $row) {
            $bid = strtoupper((string) ($row['branch_id'] ?? ''));
            $branch = $branchesMap[$bid] ?? [];
            self::publishPost($pdo, $row, $branch);
            $processed++;
        }

        return $processed;
    }

    private static function resolvePublicMediaUrl(string $rawUrl): string
    {
        $clean = trim($rawUrl);
        if ($clean === '' || preg_match('#^https?://#i', $clean)) {
            return $clean;
        }
        $domain = rtrim(Database::getSetting('DEFAULT_DOMAIN', ''), '/');
        if ($domain !== '' && !str_contains($domain, 'example.com')) {
            return $domain . '/' . ltrim($clean, '/');
        }
        return $clean;
    }

    /**
     * @return array{id: string, permalink: string}
     */
    private static function publishToInstagramGraph(
        string $igBizId,
        string $accessToken,
        string $mediaUrl,
        string $caption,
        string $mediaType
    ): array {
        $isVideo = in_array($mediaType, ['REELS', 'VIDEO'], true) || preg_match('/\.(mp4|mov)(\?|$)/i', $mediaUrl);
        $containerParams = [
            'caption' => $caption,
            'access_token' => $accessToken,
        ];

        if ($mediaType === 'STORIES') {
            $containerParams['media_type'] = 'STORIES';
            $containerParams[$isVideo ? 'video_url' : 'image_url'] = $mediaUrl;
        } elseif ($isVideo) {
            $containerParams['media_type'] = 'REELS';
            $containerParams['video_url'] = $mediaUrl;
        } else {
            $containerParams['image_url'] = $mediaUrl;
        }

        [$code, $resp, $err] = self::curlPostForm(
            self::IG_GRAPH_BASE . '/' . rawurlencode($igBizId) . '/media',
            $containerParams
        );

        if ($err !== '') {
            throw new RuntimeException($err);
        }
        $data = json_decode($resp, true);
        if ($code !== 200 || empty($data['id'])) {
            $msg = $data['error']['message'] ?? ('HTTP ' . $code);
            throw new RuntimeException($msg);
        }

        $creationId = (string) $data['id'];

        // Publish container
        [$pCode, $pResp, $pErr] = self::curlPostForm(
            self::IG_GRAPH_BASE . '/' . rawurlencode($igBizId) . '/media_publish',
            [
                'creation_id' => $creationId,
                'access_token' => $accessToken,
            ]
        );

        if ($pErr !== '') {
            throw new RuntimeException($pErr);
        }
        $pData = json_decode($pResp, true);
        if ($pCode !== 200 || empty($pData['id'])) {
            $msg = $pData['error']['message'] ?? ('HTTP ' . $pCode);
            throw new RuntimeException('Container created (' . $creationId . '), publish step returned: ' . $msg);
        }

        return [
            'id' => (string) $pData['id'],
            'permalink' => 'https://instagram.com',
        ];
    }

    /**
     * @return array{publish_id: string}
     */
    private static function publishToTikTokApi(string $accessToken, string $videoUrl, string $caption): array
    {
        $payload = json_encode([
            'post_info' => [
                'title' => mb_substr($caption, 0, 2100),
                'privacy_level' => 'PUBLIC_TO_EVERYONE',
                'disable_duet' => false,
                'disable_comment' => false,
                'disable_stitch' => false,
            ],
            'source_info' => [
                'source' => 'PULL_FROM_URL',
                'video_url' => $videoUrl,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $ch = curl_init(self::TIKTOK_INIT_URL);
        if ($ch === false) {
            throw new RuntimeException('cURL init failed.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json; charset=UTF-8',
            ],
            CURLOPT_TIMEOUT => 45,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err !== '') {
            throw new RuntimeException($err);
        }

        $decoded = json_decode(is_string($resp) ? $resp : '', true);
        if ($code !== 200 || !is_array($decoded) || !empty($decoded['error']['code']) && $decoded['error']['code'] !== 'ok') {
            $msg = $decoded['error']['message'] ?? ('HTTP ' . $code);
            throw new RuntimeException($msg);
        }

        return [
            'publish_id' => (string) ($decoded['data']['publish_id'] ?? ('TT_' . time())),
        ];
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $branch
     * @return array{id: string}
     */
    private static function dispatchWebhook(
        string $webhookUrl,
        string $platform,
        array $post,
        array $branch,
        string $mediaUrl,
        string $caption
    ): array {
        $payload = json_encode([
            'event' => 'autopost.publish',
            'platform' => $platform,
            'branch_id' => $post['branch_id'],
            'brand' => $post['brand'],
            'branch_name' => $branch['nama_cabang'] ?? '',
            'ig_handle' => $branch['ig_handle'] ?? '',
            'tiktok_handle' => $branch['tiktok_handle'] ?? '',
            'post_title' => $post['post_title'],
            'media_type' => $post['ig_media_type'],
            'media_url' => $mediaUrl,
            'caption' => $caption,
            'scheduled_at' => $post['scheduled_at'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $ch = curl_init($webhookUrl);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize webhook cURL.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err !== '' || $code >= 400) {
            throw new RuntimeException($err !== '' ? $err : ('Webhook HTTP ' . $code . ': ' . substr((string) $resp, 0, 120)));
        }

        return ['id' => 'WH_' . strtoupper(bin2hex(random_bytes(3)))];
    }

    /**
     * @param array<string, string> $fields
     * @return array{0: int, 1: string, 2: string}
     */
    private static function curlPostForm(string $url, array $fields): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return [0, '', 'Failed to init cURL'];
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_TIMEOUT => 45,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [$code, is_string($resp) ? $resp : '', $err];
    }
}
