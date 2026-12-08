<?php

declare(strict_types=1);

namespace App;

use DOMDocument;
use DOMXPath;
use RuntimeException;

final class GeminiService
{
    private const API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models';
    public const DEFAULT_MODEL = 'gemini-2.5-flash';

    /**
     * Generates strictly separated ig_caption and tiktok_script using Gemini Structured JSON Output,
     * incorporating Content Title, Content Pillar, Marketing Funnel Stage, and Custom Hashtags.
     *
     * @param array<string, mixed> $row
     * @param array<string, mixed> $branch
     * @param array<string, array<string, mixed>> $guidelinesMap
     * @param array<string, string> $workspace
     * @return array{ig_caption: string, tiktok_script: string, resolved_brand: string, model_used: string}
     */
    public static function generateSocialContent(
        array $row,
        array $branch,
        array $guidelinesMap,
        array $workspace,
        string $apiKey,
        string $model
    ): array {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            throw new RuntimeException(
                'GEMINI_API_KEY is not configured yet. Open App Settings > Gemini API & Model to save your API key.'
            );
        }

        $cleanModel = preg_replace('#^models/#i', '', trim($model)) ?: self::DEFAULT_MODEL;
        $poinMateri = trim((string) ($row['poin_utama_materi'] ?? ''));
        if ($poinMateri === '') {
            throw new RuntimeException('Key Material / Brief Points cannot be empty.');
        }

        $judulKonten = trim((string) ($row['judul_konten'] ?? '')) ?: 'Campaign Feature';
        $pillarKonten = trim((string) ($row['pillar_konten'] ?? '')) ?: 'Product Showcase';
        $funnelStage = trim((string) ($row['funnel_stage'] ?? '')) ?: 'TOFU (Awareness)';
        $customHashtags = trim((string) ($row['custom_hashtags'] ?? ''));
        $branchHashtags = trim((string) ($branch['hashtag_wajib'] ?? ''));
        $combinedHashtags = trim($customHashtags !== '' ? $customHashtags : $branchHashtags);

        $sumberKonten = trim((string) ($row['sumber_konten'] ?? ''));
        $tujuanCta = trim((string) ($row['tujuan_cta'] ?? 'Learn More'));
        $tanggalTayang = trim((string) ($row['tanggal_tayang'] ?? date('Y-m-d')));
        $rawWa = trim((string) ($branch['whatsapp_url'] ?? ''));
        $waNumber = '';
        if ($rawWa !== '') {
            if (preg_match('/(?:wa\.me\/|phone=)(\d{6,20})/i', $rawWa, $m)) {
                $waNumber = $m[1];
            } else {
                $waNumber = preg_replace('/\D+/', '', $rawWa) ?: $rawWa;
            }
        }

        $workspaceName = $workspace['workspace_name'] ?? 'Brand Hub';
        $industryContext = $workspace['workspace_industry'] ?? 'Multi-Location Brand Network';
        $outputLanguage = $workspace['content_language'] ?? 'English';

        $brandContext = self::resolveBrandContext($branch, $judulKonten . ' ' . $poinMateri, $sumberKonten, $guidelinesMap);

        $systemInstruction = implode("\n", [
            "You are the Lead Social Media Strategist & Copywriter for {$workspaceName} ({$industryContext}).",
            'LANGUAGE RULE (STRICT):',
            '- Write `ig_caption` strictly in polished, natural ENGLISH.',
            '- Write `tiktok_script` strictly in natural, engaging BAHASA INDONESIA (Indonesian).',
            'Your task is to produce TWO completely separate, ready-to-publish assets from the campaign brief:',
            '1. `ig_caption`: A polished Instagram feed/reel caption (in English).',
            '2. `tiktok_script`: A 30–45 second TikTok / Instagram Reels production script (in Bahasa Indonesia).',
            '',
            'STRICT BRAND GUARDRAILS:',
            $brandContext['instruction_block'],
            '',
            'STRATEGIC PILLAR & FUNNEL ALIGNMENT:',
            "- Content Pillar: {$pillarKonten} — structure the storytelling angle around this pillar.",
            "- Marketing Funnel Stage: {$funnelStage} — calibrate hook curiosity, depth of proof, and CTA urgency specifically for this stage of the buyer journey.",
            '',
            'REQUIREMENTS FOR `ig_caption` (ENGLISH ONLY):',
            '- Language: Polished, premium English.',
            '- Keep the caption CONCISE, REFINED, and EXCLUSIVE (maximum 2–3 short, punchy paragraphs, roughly 45–80 words excluding hashtags). Avoid wordy filler or overly long explanations—every sentence must feel curated and premium.',
            '- Open with a sleek, compelling 1-line Hook inspired by the Content Title ("' . $judulKonten . '") tailored to ' . $branch['kota'] . '.',
            '- Naturally weave in 1–2 mandatory brand keywords without sounding repetitive.',
            '- Close with a crisp Call-To-Action (CTA) driving "' . $tujuanCta . '" at ' . $branch['nama_cabang'] . ', mention the Instagram handle (' . (($branch['ig_handle'] ?? '') ?: '-') . ')' . ($waNumber !== '' ? ', and invite audience to contact WhatsApp ' . $waNumber : '') . '. NEVER include any website URL, bio link, or UTM tracking link.',
            '- Place 4–5 clean, relevant hashtags on the final line (' . ($combinedHashtags ?: '#BrandCampaign') . ').',
            '',
            'REQUIREMENTS FOR `tiktok_script` (BAHASA INDONESIA ONLY):',
            '- Language: Natural, conversational Bahasa Indonesia (easy to speak on camera, engaging, and persuasive).',
            '- Keep the script SHORT, PUNCHY, and FAST-PACED (15–25 seconds total, around 40–65 spoken words). Use 1 crisp line per block—no long paragraphs.',
            '- Structure the script into crisp production blocks aligned with "' . $pillarKonten . '" & "' . $funnelStage . '":',
            '  [HOOK 0-3s]: 1 short scroll-stopping spoken line + visual.',
            '  [VISUAL / SHOT LIST]: 2–3 brief bullet shots (max 1 line each).',
            '  [VOICEOVER (VO)]: Concise spoken narration (max 3–4 short sentences).',
            '  [ON-SCREEN TEXT]: 2–3 punchy short phrases.',
            '  [CLOSING & CTA]: 1 crisp closing line directing viewers to ' . $branch['nama_cabang'] . ($waNumber !== '' ? ' via WhatsApp ' . $waNumber : '') . ' (no website/URL links).',
            '- NEVER merge the Instagram caption inside `tiktok_script` or vice versa.',
        ]);

        $userPrompt = implode("\n", [
            'Generate the social media content package for this brief:',
            '- Content Title: ' . $judulKonten,
            '- Content Pillar: ' . $pillarKonten,
            '- Funnel Stage: ' . $funnelStage,
            '- Publish Date: ' . ($tanggalTayang ?: 'Upcoming'),
            '- Branch Code: ' . $branch['branch_id'],
            '- Active Brand Focus: ' . $brandContext['resolved_brand'],
            '- Branch Name: ' . $branch['nama_cabang'],
            '- City / Region: ' . $branch['kota'],
            '- Branch Address / Location: ' . (($branch['alamat_lokasi'] ?? '') ?: $branch['kota']),
            '- Branch-Specific Guideline & Focus: ' . (($branch['fokus_konten'] ?? '') ?: '-'),
            '- Instagram Handle: ' . (($branch['ig_handle'] ?? '') ?: (($branch['instagram_url'] ?? '') ?: '-')),
            '- TikTok Handle: ' . (($branch['tiktok_handle'] ?? '') ?: (($branch['tiktok_url'] ?? '') ?: '-')),
            '- Source / Reference URL: ' . ($sumberKonten ?: '-'),
            '- Key Brief & Material Points: ' . $poinMateri,
            '- Target CTA: ' . $tujuanCta,
            '- Branch WhatsApp Contact (No URL/Link): ' . ($waNumber !== '' ? $waNumber : '-'),
            '- Target Hashtags: ' . ($combinedHashtags ?: '#Brand'),
            '- Output Language Rule: ig_caption = English | tiktok_script = Bahasa Indonesia',
        ]);

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $userPrompt]],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'ig_caption' => [
                            'type' => 'STRING',
                            'description' => 'Concise, exclusive Instagram caption in ENGLISH (45-80 words, 2-3 short paragraphs): sleek Hook, refined value proposition, crisp CTA + WhatsApp contact number (strictly no website URLs or links), and 4-5 hashtags.',
                        ],
                        'tiktok_script' => [
                            'type' => 'STRING',
                            'description' => 'Short, punchy TikTok/Reels script in BAHASA INDONESIA (15-25s, ~40-65 spoken words): [HOOK 0-3s], [VISUAL / SHOT LIST], [VOICEOVER (VO)], [ON-SCREEN TEXT], and [CLOSING & CTA] with WhatsApp contact (no URLs).',
                        ],
                    ],
                    'required' => ['ig_caption', 'tiktok_script'],
                ],
            ],
        ];

        $endpoint = self::API_BASE . '/' . rawurlencode($cleanModel) . ':generateContent';
        $rawJsonText = self::postGeminiWithRetry($endpoint, $cleanKey, $payload, $cleanModel);
        $parsed = self::decodeStructuredResponse($rawJsonText);

        $igCaption = trim((string) ($parsed['ig_caption'] ?? ''));
        $tiktokScript = trim((string) ($parsed['tiktok_script'] ?? ''));

        if ($igCaption === '' || $tiktokScript === '') {
            throw new RuntimeException('Gemini response did not return both ig_caption and tiktok_script.');
        }

        return [
            'ig_caption' => $igCaption,
            'tiktok_script' => $tiktokScript,
            'resolved_brand' => $brandContext['resolved_brand'],
            'model_used' => $cleanModel,
        ];
    }

    /**
     * AI Smart Analytics Parser: turns raw pasted social analytics notes, CSV snippets, or chat reports
     * into structured monthly post insight records for Instagram & TikTok.
     *
     * @param array<int, array<string, mixed>> $branches
     * @return array<int, array<string, mixed>>
     */
    public static function parseRawInsightsWithAi(
        string $rawText,
        array $branches,
        string $targetMonth,
        string $apiKey,
        string $model
    ): array {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            throw new RuntimeException('Please configure GEMINI_API_KEY in App Settings > Gemini API first.');
        }
        $cleanText = trim($rawText);
        if ($cleanText === '') {
            throw new RuntimeException('Paste your raw analytics report or post metrics text first.');
        }

        $cleanModel = preg_replace('#^models/#i', '', trim($model)) ?: self::DEFAULT_MODEL;
        $branchSummary = array_map(
            static fn(array $b): string => "{$b['branch_id']} ({$b['nama_cabang']} - {$b['brand']}, {$b['kota']})",
            $branches
        );
        $defaultBranchId = (string) ($branches[0]['branch_id'] ?? 'MAIN');

        $prompt = implode("\n", [
            'Extract structured social media post analytics from the user-provided raw report below.',
            "Target Month context: {$targetMonth} (use YYYY-MM-DD dates within {$targetMonth} if exact day is unspecified).",
            'Available Branches (match branch_id as closely as possible, or use ' . $defaultBranchId . ' if unspecified):',
            implode('; ', $branchSummary),
            '',
            'Allowed Platforms: "Instagram" or "TikTok" (normalize IG/Reels to "Instagram" and TT/TikTok to "TikTok").',
            'Convert shorthand numbers accurately (e.g. 18.4K -> 18400, 1.2M -> 1200000). If reach is missing, estimate ~80% of views.',
            'Also extract incoming Leads (leads_count) and closed orders / SPK (spk_count) if mentioned (default to 0 if not mentioned).',
            '',
            'RAW REPORT INPUT:',
            $cleanText,
        ]);

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'items' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'post_date' => ['type' => 'STRING', 'description' => 'YYYY-MM-DD'],
                                    'branch_id' => ['type' => 'STRING'],
                                    'platform' => ['type' => 'STRING', 'description' => 'Instagram or TikTok'],
                                    'post_title' => ['type' => 'STRING'],
                                    'pillar_konten' => ['type' => 'STRING'],
                                    'funnel_stage' => ['type' => 'STRING'],
                                    'views' => ['type' => 'INTEGER'],
                                    'reach' => ['type' => 'INTEGER'],
                                    'likes' => ['type' => 'INTEGER'],
                                    'comments' => ['type' => 'INTEGER'],
                                    'shares' => ['type' => 'INTEGER'],
                                    'saves' => ['type' => 'INTEGER'],
                                    'link_clicks' => ['type' => 'INTEGER'],
                                    'leads_count' => ['type' => 'INTEGER', 'description' => 'Incoming leads generated'],
                                    'spk_count' => ['type' => 'INTEGER', 'description' => 'Closed deals / SPK orders'],
                                    'notes' => ['type' => 'STRING'],
                                ],
                                'required' => ['post_date', 'branch_id', 'platform', 'post_title', 'views', 'reach', 'likes', 'comments', 'shares', 'saves', 'link_clicks', 'leads_count', 'spk_count'],
                            ],
                        ],
                    ],
                    'required' => ['items'],
                ],
            ],
        ];

        $endpoint = self::API_BASE . '/' . rawurlencode($cleanModel) . ':generateContent';
        $rawJson = self::postGeminiWithRetry($endpoint, $cleanKey, $payload, $cleanModel);
        $decoded = self::decodeStructuredResponse($rawJson);

        return is_array($decoded['items'] ?? null) ? $decoded['items'] : [];
    }

    /**
     * AI Auto-Projection from Content Hub: takes Published/Approved/Draft content items in the workspace
     * and generates realistic platform-specific (Instagram & TikTok) monthly performance insights via Gemini.
     *
     * @param array<int, array<string, mixed>> $contentItems
     * @param array<string, string> $workspace
     * @return array<int, array<string, mixed>>
     */
    public static function projectInsightsFromContentWithAi(
        array $contentItems,
        string $targetMonth,
        array $workspace,
        string $apiKey,
        string $model
    ): array {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            throw new RuntimeException('Please configure GEMINI_API_KEY in App Settings > Gemini API first.');
        }
        if ($contentItems === []) {
            throw new RuntimeException('No content items available in Content Hub to project insights from.');
        }

        $cleanModel = preg_replace('#^models/#i', '', trim($model)) ?: self::DEFAULT_MODEL;
        $briefLines = [];
        foreach (array_slice($contentItems, 0, 8) as $idx => $c) {
            $day = str_pad((string) min(28, ($idx * 3) + 2), 2, '0', STR_PAD_LEFT);
            $briefLines[] = sprintf(
                "- Content #%d | Suggested Date: %s-%s | Branch: %s (%s) | Title: %s | Pillar: %s | Funnel: %s | Brief: %s",
                (int) $c['id'],
                $targetMonth,
                $day,
                $c['branch_id'],
                $c['branch_brand'] ?? '',
                ($c['judul_konten'] ?? '') ?: 'Campaign Post',
                ($c['pillar_konten'] ?? '') ?: 'Product Showcase',
                ($c['funnel_stage'] ?? '') ?: 'TOFU (Awareness)',
                mb_substr((string) $c['poin_utama_materi'], 0, 140)
            );
        }

        $prompt = implode("\n", [
            "You are a Social Media Data Analyst for {$workspace['workspace_name']} ({$workspace['workspace_industry']}).",
            "Generate realistic 1-month performance analytics for {$targetMonth} across BOTH \"Instagram\" and \"TikTok\" based on the following Content Hub campaigns.",
            'Reflect natural platform dynamics (e.g. TikTok typically achieves higher raw top-of-funnel video views & shares; Instagram achieves strong saves & BOFU link clicks) and align metrics (including incoming leads_count and closed spk_count deals) with each item\'s Pillar & Funnel stage.',
            '',
            'CAMPAIGNS:',
            implode("\n", $briefLines),
        ]);

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.5,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'items' => [
                            'type' => 'ARRAY',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'content_id' => ['type' => 'INTEGER'],
                                    'post_date' => ['type' => 'STRING'],
                                    'branch_id' => ['type' => 'STRING'],
                                    'platform' => ['type' => 'STRING'],
                                    'post_title' => ['type' => 'STRING'],
                                    'pillar_konten' => ['type' => 'STRING'],
                                    'funnel_stage' => ['type' => 'STRING'],
                                    'views' => ['type' => 'INTEGER'],
                                    'reach' => ['type' => 'INTEGER'],
                                    'likes' => ['type' => 'INTEGER'],
                                    'comments' => ['type' => 'INTEGER'],
                                    'shares' => ['type' => 'INTEGER'],
                                    'saves' => ['type' => 'INTEGER'],
                                    'link_clicks' => ['type' => 'INTEGER'],
                                    'leads_count' => ['type' => 'INTEGER'],
                                    'spk_count' => ['type' => 'INTEGER'],
                                    'notes' => ['type' => 'STRING'],
                                ],
                                'required' => ['post_date', 'branch_id', 'platform', 'post_title', 'pillar_konten', 'funnel_stage', 'views', 'reach', 'likes', 'comments', 'shares', 'saves', 'link_clicks', 'leads_count', 'spk_count', 'notes'],
                            ],
                        ],
                    ],
                    'required' => ['items'],
                ],
            ],
        ];

        $endpoint = self::API_BASE . '/' . rawurlencode($cleanModel) . ':generateContent';
        $rawJson = self::postGeminiWithRetry($endpoint, $cleanKey, $payload, $cleanModel);
        $decoded = self::decodeStructuredResponse($rawJson);

        return is_array($decoded['items'] ?? null) ? $decoded['items'] : [];
    }

    /**
     * AI Executive Monthly Insights Strategist: analyzes 1 month of Instagram & TikTok posts
     * and returns key takeaways + next-month recommendations.
     *
     * @param array<int, array<string, mixed>> $insights
     * @param array<string, string> $workspace
     * @return array<string, mixed>
     */
    public static function generateMonthlyInsightsSummary(
        string $month,
        array $insights,
        array $workspace,
        string $apiKey,
        string $model
    ): array {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            throw new RuntimeException('Please configure GEMINI_API_KEY in App Settings > Gemini API first.');
        }
        if ($insights === []) {
            throw new RuntimeException('No insights logged for ' . $month . ' yet.');
        }

        $cleanModel = preg_replace('#^models/#i', '', trim($model)) ?: self::DEFAULT_MODEL;
        $lines = [];
        foreach (array_slice($insights, 0, 30) as $r) {
            $lines[] = sprintf(
                "[%s | %s | %s] \"%s\" | Pillar: %s | Funnel: %s | Views: %d | Clicks: %d | Leads: %d | SPK: %d | ER: %s%% | CVR: %s%%",
                $r['post_date'],
                $r['platform'],
                $r['branch_id'],
                $r['post_title'],
                $r['pillar_konten'],
                $r['funnel_stage'],
                (int) $r['views'],
                (int) $r['link_clicks'],
                (int) ($r['leads_count'] ?? 0),
                (int) ($r['spk_count'] ?? 0),
                $r['engagement_rate'],
                $r['conversion_rate'] ?? '0.00'
            );
        }

        $prompt = implode("\n", [
            "You are the Head of Performance Analytics for {$workspace['workspace_name']} ({$workspace['workspace_industry']}).",
            "Write your executive analysis in {$workspace['content_language']}.",
            "Analyze the published content performance (Views, ER%, Leads, SPK closed orders, and Lead-to-SPK Conversion Rate) for month {$month} across platforms:",
            implode("\n", $lines),
        ]);

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.4,
                'responseMimeType' => 'application/json',
                'responseSchema' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'headline' => ['type' => 'STRING', 'description' => 'One punchy executive headline summarizing the month.'],
                        'instagram_insight' => ['type' => 'STRING', 'description' => 'Concise evaluation of Instagram performance & top content drivers.'],
                        'tiktok_insight' => ['type' => 'STRING', 'description' => 'Concise evaluation of TikTok performance & retention/reach drivers.'],
                        'pillar_funnel_winner' => ['type' => 'STRING', 'description' => 'Which Content Pillar and Funnel stage performed best and why.'],
                        'recommendations' => [
                            'type' => 'ARRAY',
                            'items' => ['type' => 'STRING'],
                            'description' => '3 concrete, actionable recommendations for next month.',
                        ],
                    ],
                    'required' => ['headline', 'instagram_insight', 'tiktok_insight', 'pillar_funnel_winner', 'recommendations'],
                ],
            ],
        ];

        $endpoint = self::API_BASE . '/' . rawurlencode($cleanModel) . ':generateContent';
        $rawJson = self::postGeminiWithRetry($endpoint, $cleanKey, $payload, $cleanModel);
        return self::decodeStructuredResponse($rawJson);
    }

    /**
     * @return array<int, array{id: string, display_name: string, description: string}>
     */
    public static function listAvailableModels(string $apiKey): array
    {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            throw new RuntimeException('Please enter or save your GEMINI_API_KEY first to fetch available models.');
        }

        [$status, $body, $curlErr] = self::executeCurl(self::API_BASE . '?pageSize=100', 'GET', [
            'x-goog-api-key: ' . $cleanKey,
        ]);

        if ($curlErr !== '') {
            throw new RuntimeException('Failed to reach Gemini API server: ' . $curlErr);
        }

        $decoded = json_decode($body, true);
        if ($status !== 200 || !is_array($decoded)) {
            $errMsg = $decoded['error']['message'] ?? ('HTTP ' . $status);
            throw new RuntimeException('Failed to list models: ' . $errMsg);
        }

        $models = [];
        foreach (($decoded['models'] ?? []) as $m) {
            $methods = $m['supportedGenerationMethods'] ?? [];
            $rawName = (string) ($m['name'] ?? '');
            if (!in_array('generateContent', $methods, true) || !str_contains(strtolower($rawName), 'gemini')) {
                continue;
            }
            $id = preg_replace('#^models/#i', '', $rawName) ?: $rawName;
            $models[] = [
                'id' => $id,
                'display_name' => (string) ($m['displayName'] ?? $id),
                'description' => (string) ($m['description'] ?? ''),
            ];
        }

        return $models;
    }

    /**
     * @return array{title: string, summary: string}
     */
    public static function extractUrlSummary(string $url): array
    {
        $cleanUrl = trim($url);
        if (!filter_var($cleanUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Invalid URL format. Please include https:// or http://');
        }

        $scheme = strtolower((string) parse_url($cleanUrl, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('Only HTTP and HTTPS URLs are supported.');
        }

        [$status, $html, $curlErr] = self::executeCurl($cleanUrl, 'GET', [
            'Accept: text/html,application/xhtml+xml',
            'Accept-Language: en-US,en;q=0.9,id;q=0.8',
        ], null, 20);

        if ($curlErr !== '') {
            throw new RuntimeException('Could not connect to URL: ' . $curlErr);
        }
        if ($status >= 400 || trim($html) === '') {
            throw new RuntimeException('Page returned HTTP ' . $status . ' or empty body.');
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        $xpath = new DOMXPath($dom);

        $title = '';
        $titleNodes = $xpath->query('//title');
        if ($titleNodes && $titleNodes->length > 0) {
            $title = trim(preg_replace('/\s+/', ' ', $titleNodes->item(0)->textContent ?? '') ?? '');
        }

        $metaDesc = '';
        $metaNodes = $xpath->query('//meta[@name="description" or @property="og:description"]/@content');
        if ($metaNodes && $metaNodes->length > 0) {
            $metaDesc = trim(preg_replace('/\s+/', ' ', $metaNodes->item(0)->nodeValue ?? '') ?? '');
        }

        $headings = [];
        $hNodes = $xpath->query('//h1 | //h2');
        if ($hNodes) {
            foreach ($hNodes as $node) {
                $txt = trim(preg_replace('/\s+/', ' ', $node->textContent ?? '') ?? '');
                if ($txt !== '' && mb_strlen($txt) > 4 && count($headings) < 5) {
                    $headings[] = $txt;
                }
            }
        }

        $paragraphs = [];
        $pNodes = $xpath->query('//main//p | //article//p | //p');
        if ($pNodes) {
            foreach ($pNodes as $node) {
                $txt = trim(preg_replace('/\s+/', ' ', $node->textContent ?? '') ?? '');
                if (mb_strlen($txt) >= 40 && count($paragraphs) < 4) {
                    $paragraphs[] = $txt;
                }
            }
        }
        libxml_clear_errors();

        $pieces = [];
        if ($title !== '') {
            $pieces[] = 'Page Title: ' . $title;
        }
        if ($metaDesc !== '') {
            $pieces[] = 'Summary: ' . $metaDesc;
        }
        if ($headings !== []) {
            $pieces[] = 'Key Highlights: ' . implode(' | ', array_unique($headings));
        }
        if ($paragraphs !== []) {
            $pieces[] = 'Details: ' . implode(' ', array_slice(array_unique($paragraphs), 0, 3));
        }

        if ($pieces === []) {
            throw new RuntimeException('Page loaded successfully, but no readable text blocks were found.');
        }

        return [
            'title' => $title,
            'summary' => implode("\n", $pieces),
        ];
    }

    /**
     * @return array{status_http: int, response_time_ms: int, promo_berakhir: string, catatan_audit: string}
     */
    public static function auditWebPage(string $url): array
    {
        require_once __DIR__ . '/Security.php';
        $cleanUrl = Security::assertSafePublicUrl($url);

        $start = microtime(true);
        [$status, $html, $curlErr] = self::executeCurl($cleanUrl, 'GET', [
            'Accept: text/html,application/xhtml+xml',
        ], null, 15, false);
        $elapsedMs = (int) round((microtime(true) - $start) * 1000);

        if ($curlErr !== '') {
            return [
                'status_http' => 0,
                'response_time_ms' => $elapsedMs,
                'promo_berakhir' => '-',
                'catatan_audit' => 'Connection failed: ' . $curlErr,
            ];
        }

        $promoExpiry = '-';
        $notes = [];

        if ($status >= 200 && $status < 300) {
            $notes[] = 'Page healthy & reachable';
        } elseif ($status >= 300 && $status < 400) {
            $notes[] = 'Redirect detected';
        } elseif ($status === 404) {
            $notes[] = 'Page not found (404 Broken Link)';
        } else {
            $notes[] = 'Server attention needed (HTTP ' . $status . ')';
        }

        if ($html !== '') {
            if (preg_match('/(?:valid\s+(?:until|through)|offer\s+ends|expires\s+on|berlaku\s+(?:hingga|sampai)|sampai\s+dengan)\s*[:\-]?\s*([A-Za-z]+\s+[0-9]{1,2},?\s+20[2-9][0-9]|[0-9]{1,2}\s+[A-Za-z]+\s+20[2-9][0-9]|[0-9]{1,2}[\/\-][0-9]{1,2}[\/\-]20[2-9][0-9])/iu', strip_tags($html), $matches)) {
                $promoExpiry = trim($matches[1]);
                $notes[] = 'Promo end date detected';
            }
            if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $tMatch)) {
                $pageTitle = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($tMatch[1]))) ?? '');
                if ($pageTitle !== '') {
                    $notes[] = 'Title: ' . mb_substr($pageTitle, 0, 80);
                }
            }
        }

        return [
            'status_http' => $status,
            'response_time_ms' => $elapsedMs,
            'promo_berakhir' => $promoExpiry,
            'catatan_audit' => implode(' • ', $notes),
        ];
    }

    /**
     * @param array<string, mixed> $branch
     * @param array<string, array<string, mixed>> $guidelinesMap
     * @return array{resolved_brand: string, instruction_block: string}
     */
    private static function resolveBrandContext(
        array $branch,
        string $poinMateri,
        string $sumberKonten,
        array $guidelinesMap
    ): array {
        $rawBrand = strtoupper(trim((string) ($branch['brand'] ?? '')));
        $combinedInput = strtoupper($poinMateri . ' ' . $sumberKonten);

        $subBrands = array_values(array_filter(array_map(
            static fn(string $part): string => trim($part),
            preg_split('/\s*(?:&|\/|\+|×|\bx\b)\s*/i', $rawBrand) ?: []
        )));

        $isMultiBrand = count($subBrands) > 1;
        $targetKey = $rawBrand;

        if ($isMultiBrand) {
            $matchedSubBrands = [];
            foreach ($subBrands as $sb) {
                if (!isset($guidelinesMap[$sb])) {
                    continue;
                }
                $keywords = array_filter(array_map('trim', explode(',', strtoupper((string) ($guidelinesMap[$sb]['kata_kunci_wajib'] ?? '')))));
                $needles = array_merge([$sb], $keywords);
                foreach ($needles as $needle) {
                    if ($needle !== '' && str_contains($combinedInput, $needle)) {
                        $matchedSubBrands[$sb] = true;
                        break;
                    }
                }
            }

            if (count($matchedSubBrands) === 1) {
                $onlyBrand = (string) array_key_first($matchedSubBrands);
                $targetKey = $onlyBrand;
            }
        }

        if (isset($guidelinesMap[$targetKey])) {
            $g = $guidelinesMap[$targetKey];
            $label = (string) $g['brand'];
            if ($isMultiBrand && $targetKey !== $rawBrand) {
                $label .= ' (Multi-Brand Branch: ' . $branch['nama_cabang'] . ')';
            }
            return [
                'resolved_brand' => $label,
                'instruction_block' => self::formatGuideline($g),
            ];
        }

        if ($isMultiBrand) {
            $blocks = [];
            $foundNames = [];
            foreach ($subBrands as $sb) {
                if (isset($guidelinesMap[$sb])) {
                    $foundNames[] = $guidelinesMap[$sb]['brand'];
                    $blocks[] = "--- {$guidelinesMap[$sb]['brand']} GUIDELINES ---\n" . self::formatGuideline($guidelinesMap[$sb]);
                }
            }
            if ($blocks !== []) {
                return [
                    'resolved_brand' => implode(' & ', $foundNames) . ' (Multi-Brand)',
                    'instruction_block' => "This branch represents multiple brands. Harmonize their guidelines appropriately:\n" . implode("\n", $blocks),
                ];
            }
        }

        return [
            'resolved_brand' => (string) ($branch['brand'] ?: 'General Brand'),
            'instruction_block' => implode("\n", [
                '- Brand: ' . ($branch['brand'] ?: 'Brand'),
                '- Persona & Tone: Professional, engaging, clear, and tailored to local audience in ' . ($branch['kota'] ?? 'the city') . '.',
                '- Local Focus: ' . ($branch['fokus_konten'] ?? 'Customer experience and value'),
            ]),
        ];
    }

    /**
     * @param array<string, mixed> $g
     */
    private static function formatGuideline(array $g): string
    {
        return implode("\n", [
            '- Brand: ' . ($g['brand'] ?? ''),
            '- Persona & Tone: ' . ($g['persona_tone'] ?? ''),
            '- Mandatory Keywords: ' . ($g['kata_kunci_wajib'] ?? ''),
            '- Guardrails / Restrictions: ' . ($g['larangan_aturan'] ?? ''),
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function postGeminiWithRetry(string $endpoint, string $apiKey, array $payload, string $model): string
    {
        $maxRetries = 3;
        $jsonPayload = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $lastError = 'Failed to reach Gemini API.';

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            [$status, $responseBody, $curlErr] = self::executeCurl(
                $endpoint,
                'POST',
                [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $apiKey,
                ],
                $jsonPayload,
                60
            );

            if ($curlErr !== '') {
                $lastError = 'Network / cURL error: ' . $curlErr;
                if ($attempt < $maxRetries) {
                    usleep(1200000 * $attempt);
                    continue;
                }
                throw new RuntimeException($lastError);
            }

            $decoded = json_decode($responseBody, true);

            if ($status === 200 && is_array($decoded)) {
                $candidates = $decoded['candidates'] ?? [];
                if ($candidates === []) {
                    $blockReason = $decoded['promptFeedback']['blockReason'] ?? 'Empty model output.';
                    throw new RuntimeException('Generation blocked or empty: ' . $blockReason);
                }

                $first = $candidates[0];
                $parts = $first['content']['parts'] ?? [];
                $textChunks = [];
                foreach ($parts as $p) {
                    if (isset($p['text'])) {
                        $textChunks[] = (string) $p['text'];
                    }
                }
                $combined = trim(implode('', $textChunks));
                if ($combined === '') {
                    throw new RuntimeException('Gemini API returned empty text.');
                }
                return $combined;
            }

            $apiMsg = is_array($decoded) && isset($decoded['error']['message'])
                ? (string) $decoded['error']['message']
                : trim($responseBody);

            if ($status === 404) {
                throw new RuntimeException(
                    'Model "' . $model . '" was not found (HTTP 404). Open App Settings > Fetch Active Models to select a valid model ID.'
                );
            }

            $lastError = 'Gemini API HTTP ' . $status . ': ' . $apiMsg;
            if (in_array($status, [429, 500, 502, 503, 504], true) && $attempt < $maxRetries) {
                usleep(1500000 * $attempt);
                continue;
            }

            throw new RuntimeException($lastError);
        }

        throw new RuntimeException($lastError);
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodeStructuredResponse(string $rawText): array
    {
        $clean = trim($rawText);
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
        $clean = trim($clean);

        $decoded = json_decode($clean, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($clean, '{');
        $end = strrpos($clean, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $sub = substr($clean, $start, $end - $start + 1);
            $fallback = json_decode($sub, true);
            if (is_array($fallback)) {
                return $fallback;
            }
        }

        throw new RuntimeException('Failed to parse structured JSON response from Gemini API.');
    }

    /**
     * @param array<int, string> $headers
     * @return array{0: int, 1: string, 2: string}
     */
    private static function executeCurl(
        string $url,
        string $method = 'GET',
        array $headers = [],
        ?string $body = null,
        int $timeoutSec = 45,
        bool $allowRedirects = true
    ): array {
        $ch = curl_init($url);
        if ($ch === false) {
            return [0, '', 'Failed to initialize PHP cURL extension.'];
        }

        $isGeminiApi = str_contains($url, 'generativelanguage.googleapis.com');
        $userAgent = $isGeminiApi
            ? 'BranchlyHub/6.0 (Gemini-REST-Client)'
            : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => $allowRedirects,
            CURLOPT_MAXREDIRS => $allowRedirects ? 5 : 0,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_ENCODING => '',
        ];

        if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }

        if (!$isGeminiApi && defined('CURL_HTTP_VERSION_1_1')) {
            $opts[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_1_1;
        }

        $iniCa = (string) ini_get('curl.cainfo');
        $iniOssl = (string) ini_get('openssl.cafile');
        if (($iniCa === '' || !is_file($iniCa)) && ($iniOssl === '' || !is_file($iniOssl))) {
            $candidateCerts = [
                'C:\\laragon\\etc\\ssl\\cacert.pem',
                'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
                'C:\\xampp\\perl\\vendor\\lib\\Mozilla\\CA\\cacert.pem',
            ];
            foreach ($candidateCerts as $certPath) {
                if (is_file($certPath)) {
                    $opts[CURLOPT_CAINFO] = $certPath;
                    break;
                }
            }
        }

        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || $response === false) {
            return [$status, '', $error !== '' ? $error : ('cURL error #' . $errno)];
        }

        return [$status, (string) $response, ''];
    }
}
