<?php
/* ============================================================
   SoftNexa Solutions — 24/7 Autonomous Daily AI SEO Blog Agent
   Generates & publishes 1 high-intent SEO + AEO + GEO blog post daily
   using Google Gemini API, stored safely in MySQL (`blog_posts`).
   Hostinger Cron URL:
   https://softnexasolution.com/api/cron_auto_blog.php?key=softnexa_blog_2026
   ============================================================ */

require_once __DIR__ . '/config.php';

if (!defined('AUTO_BLOG_CRON_KEY')) {
    define('AUTO_BLOG_CRON_KEY', 'softnexa_blog_2026');
}

function init_blog_tables() {
    static $ready = false;
    if ($ready) return;
    $ready = true;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS blog_posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(190) NOT NULL UNIQUE,
            title VARCHAR(255) NOT NULL,
            meta_description VARCHAR(320) DEFAULT '',
            primary_keyword VARCHAR(180) DEFAULT '',
            category VARCHAR(80) DEFAULT 'AI & Software',
            region VARCHAR(80) DEFAULT 'Pakistan & Global',
            excerpt TEXT,
            content_html MEDIUMTEXT NOT NULL,
            faq_json TEXT,
            read_minutes TINYINT UNSIGNED DEFAULT 5,
            views INT UNSIGNED DEFAULT 0,
            status ENUM('published','draft') DEFAULT 'published',
            published_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_status_pub (status, published_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    } catch (Exception $e) {
        error_log('init_blog_tables error: ' . $e->getMessage());
    }
}

function sx_blog_slugify($text) {
    $text = strtolower(trim((string)$text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string)$text, '-');
    if ($text === '') $text = 'softnexa-guide-' . date('Ymd');
    return mb_substr($text, 0, 140);
}

function sx_blog_trending_topics() {
    return [
        /* High-Intent Competitor Comparison ("vs" / "Alternative") Keywords */
        ['keyword' => 'Odoo vs Custom ERP Software in Pakistan & UAE: Total Cost & ROI (2026)', 'category' => 'Competitor Comparison', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'WATI vs ManyChat vs Official Meta WhatsApp Cloud API: Save 80% Fees', 'category' => 'WhatsApp AI Bots', 'region' => 'Pakistan, UAE & Global'],
        ['keyword' => 'Shopify vs WooCommerce vs Custom E-Commerce Store in Pakistan (Zero Commission)', 'category' => 'Competitor Comparison', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Oladoc & Practo Alternative: Custom Clinic Booking & Bank Transfer Software', 'category' => 'Clinic Software', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Foodpanda Commission Alternative: Direct Restaurant Ordering Website & WhatsApp POS', 'category' => 'Restaurant POS', 'region' => 'Pakistan & UK'],
        ['keyword' => 'HubSpot & Zoho CRM Alternative: Custom AI CRM with Built-in WhatsApp Automation', 'category' => 'Competitor Comparison', 'region' => 'Global'],
        ['keyword' => 'SAP Business One vs Custom Cloud ERP for Growing SMEs in Dubai, UK & USA', 'category' => 'Custom ERP', 'region' => 'UAE, UK & USA'],
        ['keyword' => 'Calendly Alternative for Clinics & Salons with IBAN Bank Transfer Verification', 'category' => 'Clinic Software', 'region' => 'Pakistan, UAE & UK'],
        /* Trending 2026 Semantic & Viral AI Growth Keywords */
        ['keyword' => 'AI Agents for Small Business Automation: Complete 2026 Playbook & ROI', 'category' => 'AI Automation', 'region' => 'Global'],
        ['keyword' => 'How to Build a 24/7 AI Receptionist on WhatsApp for Clinics & Agencies', 'category' => 'WhatsApp AI Bots', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'TikTok, Instagram Reels & Facebook Ads to WhatsApp AI Sales Funnel Automation', 'category' => 'Social Growth', 'region' => 'Pakistan & Global'],
        ['keyword' => 'Clinic Consultation Fees & Bank Transfer Receipt Verification Software Guide', 'category' => 'Clinic Software', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'WhatsApp AI Chatbot for Business in Pakistan', 'category' => 'WhatsApp AI Bots', 'region' => 'Pakistan'],
        ['keyword' => 'Best Restaurant POS & Direct Ordering System in Karachi', 'category' => 'Restaurant POS', 'region' => 'Karachi, Pakistan'],
        ['keyword' => 'Official Meta WhatsApp Cloud API Setup & Pricing Guide', 'category' => 'WhatsApp AI Bots', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'School ERP Software with Parents WhatsApp Fee Alerts', 'category' => 'School ERP', 'region' => 'Pakistan'],
        ['keyword' => 'Salon & Beauty Parlour Booking Software to Cut No-Shows', 'category' => 'Salon & Clinic', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Clinic & Hospital Appointment Management System with WhatsApp Bot', 'category' => 'Salon & Clinic', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Custom E-Commerce Store vs Shopify in Pakistan (JazzCash, COD & Couriers)', 'category' => 'E-Commerce', 'region' => 'Pakistan'],
        ['keyword' => 'Custom ERP vs Off-the-Shelf Software: ROI Guide for Growing SMEs', 'category' => 'Custom ERP', 'region' => 'Global'],
        ['keyword' => 'How 24/7 AI Sales Agents Capture Leads from Click-to-WhatsApp Meta Ads', 'category' => 'AI Automation', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Real Estate CRM & WhatsApp Property Bot for Agencies in Dubai & Karachi', 'category' => 'CRM & ERP', 'region' => 'UAE & Pakistan'],
        ['keyword' => 'Multi-Branch Retail POS & Live Inventory Software Without Per-User Fees', 'category' => 'Custom ERP', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Flutter Mobile App Development Cost & 3-Week MVP Roadmap', 'category' => 'Mobile Apps', 'region' => 'UK, USA & UAE'],
        ['keyword' => 'Commission-Free Food Ordering Website for Restaurants: Save 25% App Fees', 'category' => 'Restaurant POS', 'region' => 'Pakistan & UK'],
        ['keyword' => 'How to Automate Urdu & Roman Urdu Customer Support on WhatsApp with AI', 'category' => 'WhatsApp AI Bots', 'region' => 'Pakistan'],
        ['keyword' => 'Logistics & Fleet Management ERP with Real-Time WhatsApp Tracking', 'category' => 'Custom ERP', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Why Fast-Growing UK & USA Startups Hire Dedicated Software Teams in 2026', 'category' => 'Global Engineering', 'region' => 'UK & USA'],
        ['keyword' => 'WhatsApp Voice Note AI Transcription for Sales & Order Automation', 'category' => 'AI Automation', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'Complete Guide to Integrating TCS, Leopards, Trax & PostEx in E-Commerce', 'category' => 'E-Commerce', 'region' => 'Pakistan'],
        ['keyword' => 'Bilingual Arabic & English SaaS Web App Architecture for UAE Businesses', 'category' => 'Global Engineering', 'region' => 'Dubai, UAE'],
        ['keyword' => 'How to Turn Facebook, Instagram, LinkedIn & TikTok Traffic into WhatsApp Leads', 'category' => 'AI Automation', 'region' => 'Pakistan & Global'],
        ['keyword' => 'Custom HR, Payroll & Biometric Attendance ERP for Companies in Pakistan', 'category' => 'Custom ERP', 'region' => 'Pakistan'],
        ['keyword' => 'Dental & Aesthetic Clinic CRM: Automating Follow-Ups & Repeat Visits', 'category' => 'Salon & Clinic', 'region' => 'UAE & UK'],
        ['keyword' => 'Wholesale & Distribution ERP Software for Multi-Warehouse Businesses', 'category' => 'Custom ERP', 'region' => 'Pakistan & UAE'],
        ['keyword' => 'High-Converting Landing Page & Meta Pixel Tracking Blueprint for Agencies', 'category' => 'Digital Growth', 'region' => 'Global']
    ];
}

function sx_blog_call_gemini($systemPrompt, $userPrompt) {
    $geminiKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
    if ($geminiKey === '') return ['ok' => false, 'error' => 'Missing gemini_api_key in settings'];

    $models = array_values(array_unique(array_filter([
        trim((string)setting('gemini_working_model', '')),
        'v1beta/models/gemini-2.5-flash',
        'v1beta/models/gemini-2.0-flash',
        'v1beta/models/gemini-2.5-flash-lite',
        'v1beta/models/gemini-flash-latest'
    ])));

    $payload = json_encode([
        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents'          => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
        'generationConfig'  => [
            'temperature'      => 0.65,
            'maxOutputTokens'  => 4096,
            'responseMimeType' => 'application/json'
        ]
    ]);

    $lastErr = 'Unknown error';
    foreach ($models as $ep) {
        $ch = curl_init("https://generativelanguage.googleapis.com/{$ep}:generateContent?key=" . urlencode($geminiKey));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 38,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
        ]);
        $res  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cErr = curl_error($ch);
        curl_close($ch);

        if ($code === 200 && $res) {
            $j   = json_decode($res, true);
            $txt = trim((string)($j['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            if ($txt !== '') {
                // Strip markdown json fences if any
                $txt = preg_replace('/^```(?:json)?\s*/i', '', $txt);
                $txt = preg_replace('/\s*```$/', '', $txt);
                $parsed = json_decode($txt, true);
                if (is_array($parsed) && !empty($parsed['title']) && !empty($parsed['content_html'])) {
                    try { set_setting('gemini_working_model', $ep); } catch (Exception $e) {}
                    return ['ok' => true, 'data' => $parsed, 'model' => $ep];
                }
                $lastErr = "{$ep}: invalid JSON structure";
            }
        } else {
            $ej = json_decode((string)$res, true);
            $lastErr = "{$ep}: HTTP {$code} " . ($ej['error']['message'] ?? $cErr);
        }
    }
    return ['ok' => false, 'error' => $lastErr];
}

function generate_and_publish_seo_blog($customTopic = '', $forceRun = false) {
    init_blog_tables();
    $today = date('Y-m-d');

    if (!$forceRun) {
        if (setting('auto_blog_enabled', '1') !== '1') {
            return ['ok' => false, 'skipped' => true, 'message' => 'Daily Auto-Blog is paused in Admin Settings.'];
        }
        $lastDate = trim((string)setting('auto_blog_last_date', ''));
        if ($lastDate === $today) {
            return ['ok' => true, 'skipped' => true, 'message' => "Today's SEO blog ({$today}) is already published."];
        }
    }

    // Fetch already covered keywords/titles to avoid duplicates
    $existingKeywords = [];
    $existingTitles   = [];
    try {
        foreach (db()->query("SELECT primary_keyword, title FROM blog_posts ORDER BY id DESC LIMIT 120") as $r) {
            $existingKeywords[] = mb_strtolower(trim((string)$r['primary_keyword']));
            $existingTitles[]   = trim((string)$r['title']);
        }
    } catch (Exception $e) {}

    $chosenKeyword  = trim((string)$customTopic);
    $chosenCategory = 'AI & Software';
    $chosenRegion   = 'Pakistan, UAE, UK & USA';

    if ($chosenKeyword === '') {
        $pool = sx_blog_trending_topics();
        foreach ($pool as $t) {
            if (!in_array(mb_strtolower($t['keyword']), $existingKeywords, true)) {
                $chosenKeyword  = $t['keyword'];
                $chosenCategory = $t['category'];
                $chosenRegion   = $t['region'];
                break;
            }
        }
        if ($chosenKeyword === '') {
            $chosenKeyword  = 'Trending AI Automation & Custom Software Growth Strategies for Businesses (' . date('F Y') . ')';
            $chosenCategory = 'AI Automation';
        }
    }

    $year = date('Y');
    $avoidList = !empty($existingTitles) ? implode(' | ', array_slice($existingTitles, 0, 12)) : 'None';

    $systemPrompt = "You are a Senior Technical SEO, AEO (Answer Engine Optimization), and Software Architecture Editor at SoftNexa Solutions (https://softnexasolution.com — Karachi, Pakistan; serving Pakistan, UAE/Dubai, UK & USA).
Write authoritative, practical, deeply helpful, non-fluffy business technology articles that rank #1 on Google Search and get cited by ChatGPT, Perplexity, and Google AI Overviews.

STRICT OUTPUT FORMAT: Return ONLY a valid JSON object with these exact keys:
{
  \"title\": \"Compelling SEO title (52-64 chars, includes primary keyword and {$year} where natural)\",
  \"slug\": \"clean-lowercase-url-slug\",
  \"meta_description\": \"Click-worthy meta description (140-158 chars, includes keyword & benefit)\",
  \"primary_keyword\": \"Main target keyword\",
  \"category\": \"Short category name (2-3 words)\",
  \"excerpt\": \"2-sentence crisp summary for blog cards (max 210 chars)\",
  \"read_minutes\": 6,
  \"content_html\": \"Clean semantic HTML using ONLY <h2>, <h3>, <p>, <ul>, <li>, <strong>, <table>, <thead>, <tbody>, <tr>, <th>, <td>, <blockquote>, <a href='...'>. NO <h1>, NO <html>/<body>/<style>/<script> tags.\",
  \"faqs\": [
    {\"q\": \"High-intent question users ask Google/AI?\", \"a\": \"Direct, factual 2-3 sentence answer.\"}
  ]
}

CONTENT QUALITY RULES:
1. Length: 1,000 to 1,400 words of real, actionable insights — zero generic filler!
2. Semantic & Competitor SEO: Naturally weave 12-18 semantically related LSI entities, long-tail buyer keywords, and honest competitor comparisons (e.g., Odoo, SAP, Shopify, WATI, ManyChat, Oladoc, Foodpanda, HubSpot) where relevant to the topic.
3. Structure: Direct 40-60 word AEO answer paragraph at the top (optimized for Google AI Overview & Featured Snippets), 4-5 keyword-rich <h2> sections, at least 1 clean comparison <table> (e.g., Competitor SaaS vs Custom Built / ROI / Pricing), bulleted checklists, and practical local + global context (Pakistan PKR/JazzCash/Raast/COD/TCS, UAE AED/Dubai, UK/USA standards).
4. Natural internal links (use 3-4 naturally inside paragraphs):
   - <a href=\"/live-demos/\">Interactive Live Software Demos</a>
   - <a href=\"/live-demos/clinic-booking/\">Clinic Patient Booking &amp; Bank Transfer Demo</a>
   - <a href=\"/whatsapp-ai-bot.html\">24/7 Official Meta WhatsApp AI Bot</a>
   - <a href=\"/custom-erp-software.html\">Custom ERP, CRM &amp; POS Systems</a>
   - <a href=\"/brief\">Free 48-Hour Scope Blueprint</a>
5. Include 5 realistic, high-intent FAQs in the \"faqs\" array targeting \"People Also Ask\" queries.
6. Mention SoftNexa Solutions naturally as the engineering partner (2–3 week delivery, 100% custom code ownership, WhatsApp +92 335 5556290). Never invent fake client names or fake stats.";

    $userPrompt = "Write today's flagship SEO + AEO + GEO blog post targeting:
- Primary Topic / Keyword: {$chosenKeyword}
- Category: {$chosenCategory}
- Target Region: {$chosenRegion}
- Date: {$today}
- Existing recent titles (DO NOT repeat these): {$avoidList}

Make it genuinely useful for business owners, founders, and operations managers searching for this solution right now.";

    $ai = sx_blog_call_gemini($systemPrompt, $userPrompt);

    if (!$ai['ok']) {
        return ['ok' => false, 'message' => 'Gemini generation failed: ' . ($ai['error'] ?? 'Unknown error')];
    }

    $d = $ai['data'];
    $title   = mb_substr(trim((string)($d['title'] ?? $chosenKeyword)), 0, 250);
    $baseSlug = sx_blog_slugify(!empty($d['slug']) ? $d['slug'] : $title);
    $slug    = $baseSlug;

    // Ensure slug uniqueness
    $chk = db()->prepare("SELECT id FROM blog_posts WHERE slug = ? LIMIT 1");
    $n = 2;
    while (true) {
        $chk->execute([$slug]);
        if (!$chk->fetch()) break;
        $slug = mb_substr($baseSlug, 0, 130) . '-' . $n;
        $n++;
    }

    $metaDesc = mb_substr(trim((string)($d['meta_description'] ?? '')), 0, 310);
    $pKw      = mb_substr(trim((string)($d['primary_keyword'] ?? $chosenKeyword)), 0, 175);
    $cat      = mb_substr(trim((string)($d['category'] ?? $chosenCategory)), 0, 75);
    $excerpt  = trim((string)($d['excerpt'] ?? $metaDesc));
    $html     = trim((string)($d['content_html'] ?? ''));
    // Strip any unsafe tags just in case
    $html     = preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $html);
    $readMin  = max(3, min(15, (int)($d['read_minutes'] ?? ceil(str_word_count(strip_tags($html)) / 200))));
    $faqs     = (isset($d['faqs']) && is_array($d['faqs'])) ? array_slice($d['faqs'], 0, 6) : [];
    $faqJson  = json_encode($faqs, JSON_UNESCAPED_UNICODE);

    $ins = db()->prepare("INSERT INTO blog_posts
        (slug, title, meta_description, primary_keyword, category, region, excerpt, content_html, faq_json, read_minutes, status, published_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'published', NOW())");
    $ins->execute([$slug, $title, $metaDesc, $pKw, $cat, $chosenRegion, $excerpt, $html, $faqJson, $readMin]);
    $newId = (int)db()->lastInsertId();

    try {
        set_setting('auto_blog_last_date', $today);
        set_setting('auto_blog_last_run', date('Y-m-d H:i:s') . ' PKT');
        set_setting('auto_blog_last_title', $title);
    } catch (Exception $e) {}

    // Refresh sitemap.xml lastmod timestamp automatically
    $smFile = dirname(__DIR__) . '/sitemap.xml';
    if (is_file($smFile) && is_writable($smFile)) {
        $sm = (string)file_get_contents($smFile);
        $smUp = preg_replace('/<lastmod>\d{4}-\d{2}-\d{2}<\/lastmod>/', '<lastmod>' . $today . '</lastmod>', $sm);
        if ($smUp && $smUp !== $sm) @file_put_contents($smFile, $smUp);
    }

    return [
        'ok'      => true,
        'id'      => $newId,
        'slug'    => $slug,
        'title'   => $title,
        'url'     => 'https://softnexasolution.com/blog/' . $slug,
        'model'   => $ai['model'] ?? '',
        'message' => "✅ Published: \"{$title}\" → /blog/{$slug}"
    ];
}

// Direct Cron / HTTP / CLI execution
if (!defined('SOFTNEXA_BLOG_INCLUDED')) {
    $isCli = (php_sapi_name() === 'cli');
    $key   = $_GET['key'] ?? ($_SERVER['argv'][1] ?? '');
    if (!$isCli && $key !== AUTO_BLOG_CRON_KEY) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Unauthorized cron key']);
        exit;
    }

    $force = (!$isCli && (($_GET['force'] ?? '') === '1'));
    $topic = !$isCli ? trim((string)($_GET['topic'] ?? '')) : '';
    try { set_setting('auto_blog_last_cron_ping', date('Y-m-d H:i:s') . ' PKT'); } catch (Exception $e) {}

    $res = generate_and_publish_seo_blog($topic, $force);
    if (!$isCli) header('Content-Type: application/json; charset=utf-8');
    echo json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}
