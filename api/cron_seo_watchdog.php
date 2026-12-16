<?php
/* ============================================================
   SoftNexa Solutions — Autonomous Daily SEO + AEO + GEO Watchdog Agent
   Monitors every live landing page, clean SPA route, sitemap.xml,
   robots.txt, llms.txt (AI Search / GEO), JSON-LD Schema (AEO),
   UTF-8 charset, Meta Pixel (1097643503313381), and WhatsApp AI Bot.

   Hostinger Daily Cron URL (run once daily, e.g. 9:00 AM PKT):
     https://softnexasolution.com/api/cron_seo_watchdog.php?key=softnexa_seo_2026
   ============================================================ */
require_once __DIR__ . '/config.php';

define('SEO_WATCHDOG_CRON_KEY', 'softnexa_seo_2026');

function run_softnexa_seo_watchdog($sendAlerts = true) {
    $base = 'https://softnexasolution.com';
    $targets = [
        ['url' => $base . '/',                                   'type' => 'html', 'label' => 'Homepage (Main SPA)',        'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/industries',                         'type' => 'html', 'label' => 'Clean Route /industries',    'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/demos',                              'type' => 'html', 'label' => 'Clean Route /demos (54)',    'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/whatsapp-ai-bot.html',               'type' => 'html', 'label' => 'SEO Page: WhatsApp AI Bot',  'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/ecommerce-development.html',         'type' => 'html', 'label' => 'SEO Page: E-Commerce',       'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/custom-erp-software.html',           'type' => 'html', 'label' => 'SEO Page: Custom ERP/POS',   'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/dubai-software-agency.html',         'type' => 'html', 'label' => 'GEO Page: Dubai / UAE',      'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/uk-europe-software-agency.html',     'type' => 'html', 'label' => 'GEO Page: UK & Europe',      'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/usa-software-development-partner.html','type'=> 'html', 'label' => 'GEO Page: USA Partner',      'need_schema' => true,  'need_pixel' => true],
        ['url' => $base . '/sitemap.xml',                        'type' => 'xml',  'label' => 'XML Sitemap (SEO)',          'need_schema' => false, 'need_pixel' => false],
        ['url' => $base . '/blog',                               'type' => 'html', 'label' => 'SSR Daily AI Blog (/blog)',  'need_schema' => false, 'need_pixel' => true],
        ['url' => $base . '/blog-sitemap.xml',                   'type' => 'xml',  'label' => 'Dynamic Blog Sitemap',       'need_schema' => false, 'need_pixel' => false],
        ['url' => $base . '/robots.txt',                         'type' => 'txt',  'label' => 'Robots.txt (Crawlers)',      'need_schema' => false, 'need_pixel' => false],
        ['url' => $base . '/llms.txt',                           'type' => 'txt',  'label' => 'llms.txt (AI/GEO Engines)',  'need_schema' => false, 'need_pixel' => false]
    ];

    $checks = [];
    $issues = [];
    $passedCount = 0;

    foreach ($targets as $t) {
        $ch = curl_init($t['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_USERAGENT      => 'SoftNexa-SEO-Watchdog/1.0'
        ]);
        $t0   = microtime(true);
        $body = (string)curl_exec($ch);
        $ms   = (int)round((microtime(true) - $t0) * 1000);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $itemIssues = [];
        if ($code !== 200) {
            $itemIssues[] = "HTTP {$code}";
        } else {
            if ($t['type'] === 'html') {
                $top1k = substr($body, 0, 1024);
                if (stripos($top1k, 'utf-8') === false) $itemIssues[] = 'UTF-8 charset not in top 1KB';
                if (!preg_match('/<title>[^<]{5,}<\/title>/i', $body)) $itemIssues[] = 'Missing <title>';
                if (!preg_match('/name=["\']description["\']/i', $body)) $itemIssues[] = 'Missing meta description';
                if ($t['need_schema'] && stripos($body, 'application/ld+json') === false) $itemIssues[] = 'Missing JSON-LD Schema (AEO)';
                if ($t['need_pixel'] && strpos($body, '1097643503313381') === false) $itemIssues[] = 'Missing Meta Pixel';
            } elseif ($t['type'] === 'xml') {
                if (stripos($body, '<urlset') === false) $itemIssues[] = 'Invalid sitemap XML';
                if (strpos($body, '/#/') !== false) $itemIssues[] = 'Hash /#/ URLs found in sitemap';
            } elseif ($t['type'] === 'txt') {
                if (strlen(trim($body)) < 25) $itemIssues[] = 'File empty or too short';
            }
        }

        $ok = empty($itemIssues);
        if ($ok) $passedCount++;
        else $issues[] = $t['label'] . ': ' . implode(', ', $itemIssues);

        $checks[] = [
            'label'  => $t['label'],
            'url'    => $t['url'],
            'http'   => $code,
            'ms'     => $ms,
            'ok'     => $ok,
            'issues' => $itemIssues
        ];
    }

    // Check Gemini AI Key & WhatsApp Bot status
    $waEnabled = (setting('wa_bot_enabled', '1') === '1');
    $hasGemini = (trim((string)setting('gemini_api_key', '')) !== '');
    $hasWaTok  = (trim((string)setting('wa_token', '')) !== '');
    $botOk     = ($waEnabled && $hasGemini && $hasWaTok);
    if (!$botOk) $issues[] = 'WhatsApp AI Bot config incomplete (check Gemini Key / WA Token)';

    $total = count($targets) + 1;
    $score = (int)round((($passedCount + ($botOk ? 1 : 0)) / $total) * 100);

    $report = [
        'ok'           => empty($issues),
        'score'        => $score,
        'passed'       => $passedCount + ($botOk ? 1 : 0),
        'total'        => $total,
        'checked_at'   => date('Y-m-d H:i:s') . ' PKT',
        'bot_ok'       => $botOk,
        'issues'       => $issues,
        'checks'       => $checks
    ];

    try {
        set_setting('seo_watchdog_last_report', json_encode($report));
        set_setting('seo_watchdog_last_run', $report['checked_at']);
        set_setting('seo_watchdog_last_score', (string)$score);
    } catch (Exception $e) {}

    // Send alert ONLY if issues detected (or if daily WhatsApp digest is enabled)
    if ($sendAlerts && !empty($issues)) {
        $issueLines = implode("\n• ", $issues);
        $alertTxt = "⚠️ *SoftNexa Daily SEO/AEO/GEO Watchdog Alert*\nScore: *{$score}/100*\n\nIssues Found:\n• {$issueLines}\n\nCheck Admin Panel: https://softnexasolution.com/admin/agency_agents.php";
        try {
            send_meta_whatsapp_message('923355556290', $alertTxt);
        } catch (Exception $e) {}
        try {
            send_html_email(NOTIFY_EMAIL, "⚠️ SoftNexa SEO/AEO/GEO Alert (Score: {$score}/100)", "<pre>" . htmlspecialchars($alertTxt) . "</pre>");
        } catch (Exception $e) {}
    }

    return $report;
}

if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Content-Type: application/json; charset=utf-8');
    $reqKey = trim((string)($_GET['key'] ?? ''));
    if ($reqKey !== SEO_WATCHDOG_CRON_KEY) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid watchdog cron key']);
        exit;
    }
    echo json_encode(run_softnexa_seo_watchdog(true));
    exit;
}
