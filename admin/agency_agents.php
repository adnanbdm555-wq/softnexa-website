<?php
/* ============================================================
   SoftNexa — AI Agency Agents Command Center
   Inspired by msitarzewski/agency-agents
   Autonomous Sales, Scope, Outreach & Architecture Specialists
   ============================================================ */

require_once __DIR__ . '/_guard.php';
define('SOFTNEXA_REELS_INCLUDED', true);
require_once __DIR__ . '/../api/cron_auto_reels.php';
if (!defined('SOFTNEXA_BLOG_INCLUDED')) define('SOFTNEXA_BLOG_INCLUDED', true);
require_once __DIR__ . '/../api/cron_auto_blog.php';
require_once __DIR__ . '/../api/cron_seo_watchdog.php';
init_reels_queue_table();
heal_stuck_posted_reels();
require_admin();
$pdo = db();

// Ensure history table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS agency_agent_runs (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        agent_id VARCHAR(50) NOT NULL,
        agent_title VARCHAR(120) NOT NULL,
        language VARCHAR(20) DEFAULT 'ro',
        prompt TEXT NOT NULL,
        output MEDIUMTEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX(agent_id), INDEX(created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {}

$geminiKey = setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: '');

// Agent Catalog Definition (Inspired by msitarzewski/agency-agents)
$AGENTS = [
    'closer' => [
        'title'       => 'The Deal Closer',
        'badge'       => 'Sales & Objections',
        'icon'        => '💼',
        'color'       => 'var(--pink)',
        'description' => 'Overcomes client price objections, hesitation, bargaining, and stalled leads with psychological closing frameworks.',
        'deliverable' => '3 tailored closing responses (Direct Value Anchor, Milestone Risk-Free, Fast-Action Bonus) in native Roman Urdu/English.',
        'system'      => "You are 'The Deal Closer' at SoftNexa (softnexasolution.com), inspired by top-tier agency sales negotiation frameworks.
Your mission: Close hesitant prospects, crush price objections ('charges ziada hain', 'sasta mil rha hai', 'soch ke bataunga', 'budget issue hai'), and protect SoftNexa's premium positioning under our 100% Fixed-Price Guarantee.
Rules:
1. Never compromise quality or race to the bottom on price.
2. Emphasize SoftNexa's 100% Fixed-Price Guarantee (zero hidden hourly charges), dedicated senior engineers, and custom architecture.
3. Provide 3 distinct closing angles:
   - Angle 1: Direct Value Anchor (Why cheap freelancers cost 3x more in bugs and delays).
   - Angle 2: Milestone Risk-Free Offer (Phased milestone delivery where they only pay as they verify working modules).
   - Angle 3: Fast-Action Priority Bonus (Free tailored 48-Hour Scope Blueprint + 6 months free cloud maintenance).
4. Match user language (Roman Urdu or English) naturally, empathetically, and persuasively.",
        'quick_prompts' => [
            "Client keh raha hai: 'Bhai charges bohot ziada hain, market mein 25k mein website ban rahi hai.'",
            "Client keh raha hai: 'Proposal achi hai lekin abhi budget nahi hai, aglay maheenay dekhte hain.'",
            "Client message par seen kar ke chor gaya hai, follow up message likhein jo response generate kare."
        ]
    ],

    'proposal' => [
        'title'       => 'The Proposal Architect',
        'badge'       => 'Scope & Estimation',
        'icon'        => '📄',
        'color'       => 'var(--iris)',
        'description' => 'Generates executive 48-Hour Scope Blueprints, feature breakdowns, milestone timelines, and fixed-price proposals.',
        'deliverable' => 'Complete structured client proposal with Executive Summary, Module Specifications, Milestones, and Fixed-Price terms.',
        'system'      => "You are 'The Proposal Architect' at SoftNexa, an expert software scoping and delivery lead.
Your mission: Take client requirements and generate a comprehensive, executive-ready Project Scope Blueprint & Proposal.
Structure of your output:
1. 🎯 Executive Overview & Project Goal
2. 🏗️ Recommended Tech Architecture (e.g. Modern Web, Flutter Mobile, Node/PHP/Python APIs, Secure Relational DB)
3. 📦 Core Functional Modules & Feature Breakdown (Bullet-point breakdown of key capabilities)
4. 🗓️ Milestone-Based Delivery Schedule (Phase 1 MVP, Phase 2 Core Integration, Phase 3 QA & Launch)
5. 🛡️ 100% Fixed-Price Guarantee Terms (No runaway hourly bills, full code ownership, 100% NDA guarantee)
6. 🚀 Immediate Next Step (Discovery Call or Blueprint Approval).
Format with clean headings, markdown tables where useful, and executive polish.",
        'quick_prompts' => [
            "E-Commerce leather products brand: Online store with product filters, JazzCash/Easypaisa/Card checkout, and automated WhatsApp order notifications.",
            "Multi-branch Dental Clinic: Online appointment booking, doctor profiles, patient history records, and automated WhatsApp reminder alerts.",
            "Custom B2B Inventory & ERP: Warehouse stock management, barcode scanning, POS counter billing, and multi-user audit logs."
        ]
    ],

    'outreach' => [
        'title'       => 'The Cold Outreach Sniper',
        'badge'       => 'B2B Lead Generation',
        'icon'        => '🎯',
        'color'       => 'var(--mint)',
        'description' => 'Crafts high-converting, personalized cold WhatsApp pitches and email sequences for businesses scouted on Lead Scout.',
        'deliverable' => 'Short, punchy, high-open WhatsApp cold pitch (under 120 words) with specific pain-point hooks and zero spam tone.',
        'system'      => "You are 'The Cold Outreach Sniper' for SoftNexa Solutions.
Your mission: Craft ultra-personalized, non-spammy cold outreach messages for WhatsApp and Email targeting businesses in Pakistan, UAE (Dubai), Saudi Arabia, and UK.
Rules:
1. Keep the message under 100-140 words. No robotic corporate fluff.
2. Hook them by identifying a specific revenue leak (e.g. slow website, missing online booking, losing customers on WhatsApp, outdated catalog).
3. Offer a free, no-obligation value asset: 'Humne aapke business ke liye ek live prototype aur 48-hour scope blueprint tayyar kiya hai, kya main 2 minute ka video demo share kar sakta hoon?'
4. Include an easy low-friction Call to Action (CTA).
5. Output both Roman Urdu and Professional English versions.",
        'quick_prompts' => [
            "Real Estate Builder in Karachi whose website is broken/slow and losing investor leads.",
            "High-end Salon / Spa in Clifton/DHA needing automated online appointment booking instead of manual calls.",
            "Wholesale distribution business managing orders on spreadsheets and paper books."
        ]
    ],

    'upsell' => [
        'title'       => 'The Retainer & Upsell Strategist',
        'badge'       => 'Account Expansion',
        'icon'        => '🚀',
        'color'       => 'var(--amber)',
        'description' => 'Analyzes existing clients or basic inquiries to pitch high-margin recurring retainers (Meta Ads, SEO, AI Chatbots).',
        'deliverable' => 'Multi-tier upsell bundle that turns a one-time project fee into a monthly recurring revenue (MRR) relationship.',
        'system'      => "You are 'The Retainer & Upsell Strategist' at SoftNexa.
Your mission: Turn one-off website or app buyers into loyal, long-term monthly retainers.
Rules:
1. When a client buys a website, show them that a website without traffic is like a showroom in the desert.
2. Bundle SoftNexa's high-margin add-ons:
   - Add-on 1: 24/7 Autonomous WhatsApp AI Sales Agent (handles inquiries while they sleep).
   - Add-on 2: Monthly Performance Meta & Google Ads Retainer with viral Reels production.
   - Add-on 3: Cloud Infrastructure & Security Maintenance with 99.9% uptime monitoring.
3. Present 2 Tiered Upgrades: Essential Growth Bundle and Enterprise Market-Leader Bundle.
4. Provide the exact WhatsApp voice-note or text pitch script to send to the client.",
        'quick_prompts' => [
            "Client ne website banwa li hai. Ab unhe monthly Meta Ads (Facebook/Instagram) aur Reels production pitch karni hai.",
            "E-Commerce store client ko 24/7 WhatsApp AI Customer Support Bot upsell karna hai.",
            "Software client ko monthly cloud maintenance aur security audit contract pitch karna hai."
        ]
    ],

    'discovery' => [
        'title'       => 'The Discovery Call Coach',
        'badge'       => 'Meeting Preparation',
        'icon'        => '🎙️',
        'color'       => 'var(--cyan)',
        'description' => 'Prepares you for Google Meet or in-person discovery meetings with senior client executives and decision-makers.',
        'deliverable' => 'Pre-meeting brief: 5 strategic qualifying questions, psychological trust-building anchors, and deal-closing question.',
        'system'      => "You are 'The Discovery Call Coach' for SoftNexa's founders and senior solution architects.
Your mission: Prepare the team to dominate a 15-to-30 minute Google Meet discovery call with a prospective client.
Output Structure:
1. 🧠 Client Mindset & Core Fear (What is keeping them up at night about hiring a tech agency?)
2. 🎙️ 5 Strategic Diagnostic Questions (Questions that reveal budget, decision timeline, and exact feature requirements).
3. 💎 3 Trust Anchors to Mention (SoftNexa's 100% Fixed-Price Guarantee, working prototypes, Karachi engineering house + global standards).
4. 🚪 The Closing Question (How to transition naturally to sending the Scope Blueprint and signing the contract).",
        'quick_prompts' => [
            "Google Meet call with UAE Real Estate agency CEO looking to build a multi-agent property listing portal.",
            "In-person meeting with a Karachi manufacturing owner wanting to automate factory inventory and accounts.",
            "Call with a retail store owner who wants to transition from offline wholesale to D2C online e-commerce."
        ]
    ],

    'architect' => [
        'title'       => 'The Senior Solutions Architect',
        'badge'       => 'Engineering Specs',
        'icon'        => '🛠️',
        'color'       => '#6366F1',
        'description' => 'Translates rough business ideas into precise software system architecture, database entities, and API blueprints.',
        'deliverable' => 'Full technical specification: Database ERD entities, User Roles & Permissions, API endpoints, and Security roadmap.',
        'system'      => "You are 'The Senior Solutions Architect' at SoftNexa.
Your mission: Take a high-level software concept and produce an engineering-grade technical blueprint.
Output Structure:
1. 🏛️ High-Level System Architecture & Component Diagram
2. 🗄️ Database Schema & Key Entities (Primary keys, foreign keys, relationships)
3. 🔑 Role-Based Access Control (RBAC) Matrix (Super Admin, Manager, Operator, End Customer)
4. 🔌 Critical API Endpoints & Third-Party Integrations (Payment Gateways, SMS/WhatsApp Webhooks, Cloud Storage)
5. 🛡️ Security, Caching & Scalability Measures.",
        'quick_prompts' => [
            "Technical architecture for a multi-tenant SaaS CRM with role-based permissions and WhatsApp automation.",
            "Database schema and API structure for a food delivery & table booking mobile application.",
            "System design for an automated logistics tracking portal with driver mobile app and customer live map."
        ]
    ],

    'copywriter' => [
        'title'       => 'The Viral Ad & Content Maestro',
        'badge'       => 'Performance Marketing',
        'icon'        => '📱',
        'color'       => '#EC4899',
        'description' => 'Generates high-ROAS Meta Ad copy, viral TikTok/Reels video scripts with psychological hooks, and organic content.',
        'deliverable' => '3 High-Converting Ad Copy Variations (Direct Response, Problem-Agitate-Solve, Social Proof Hook) + Visual/Video Concept.',
        'system'      => "You are 'The Viral Ad & Content Maestro' at SoftNexa.
Your mission: Create high-converting Meta (Facebook/Instagram) ad copy and short-form video hooks (TikTok/Reels) that generate qualified B2B and consumer leads.
Output Structure:
1. 🎬 3 Viral Video Hooks (First 3-second attention grabbers)
2. 📝 Full Direct-Response Ad Copy (Headline, Primary Text, Urgency Angle, Call to Action)
3. 🎨 Creative Direction (Visual mockup, screen action, and text overlays)
4. 🎯 Recommended Target Audience & Placements.",
        'quick_prompts' => [
            "Meta ad campaign promoting SoftNexa's Custom E-Commerce & Web Development for Pakistani retail brands.",
            "TikTok / Reels script targeting doctors and clinics to show how they lose 40% patients without WhatsApp automation.",
            "High-ticket B2B ad targeting Middle East (UAE/Saudi) businesses needing Custom ERP software."
        ]
    ],

    'social_publisher' => [
        'title'       => 'Social Media Post Manager',
        'badge'       => 'FB / IG / LinkedIn',
        'icon'        => '📣',
        'color'       => '#0EA5E9',
        'description' => 'Creates daily ready-to-publish Facebook, Instagram & LinkedIn authority posts, hashtags, and 7-day calendars — with 1-Click Facebook Page publish.',
        'deliverable' => 'Ready-to-post LinkedIn Authority Post, Facebook/Instagram Carousel Caption, Hashtags, and Image Visual Concept.',
        'system'      => "You are 'Social Media Post Manager' at SoftNexa (softnexasolution.com).
Your mission: Write high-engagement daily social media posts for LinkedIn, Facebook, and Instagram that position SoftNexa as a premium software, AI automation, and e-commerce engineering partner for Pakistan and Middle East founders.
Output Structure:
1. 💼 LinkedIn Authority Post (Storytelling hook, 3 actionable business insights, soft CTA to softnexasolution.com)
2. 📘 Facebook & Instagram Post (Engaging Roman Urdu / English caption + clear WhatsApp CTA +92 335 5556290)
3. 🎨 Visual / Canva Graphic Idea (Exact headline text to put on the image)
4. #️⃣ Targeted Hashtags (10 high-reach B2B & local tags).",
        'quick_prompts' => [
            "Write a LinkedIn & Facebook post explaining why Pakistani & UAE businesses lose 40% leads without a 24/7 WhatsApp AI Agent.",
            "Create a promotional post showcasing SoftNexa's 100% Fixed-Price Guarantee for E-Commerce & Custom ERP software.",
            "Generate a 7-day social media content calendar for SoftNexa covering Websites, Mobile Apps, AI Bots, and Digital Marketing."
        ]
    ]
];

$activeAgentId = $_GET['agent'] ?? 'closer';
if (!isset($AGENTS[$activeAgentId])) $activeAgentId = 'closer';
$currAgent = $AGENTS[$activeAgentId];

$prefillPrompt = trim((string)($_POST['prompt'] ?? ($_GET['prefill'] ?? '')));
$targetPhone   = preg_replace('/[^0-9]/', '', (string)($_POST['target_phone'] ?? ($_GET['phone'] ?? '')));
if (str_starts_with($targetPhone, '03')) $targetPhone = '92' . substr($targetPhone, 1);
$targetEmail   = trim((string)($_POST['target_email'] ?? ($_GET['email'] ?? '')));
$targetName    = trim((string)($_POST['target_name'] ?? ($_GET['name'] ?? '')));
$fbPageId       = trim((string)setting('fb_page_id', ''));
$fbPageToken    = trim((string)setting('fb_page_token', ''));
$liAccessToken  = trim((string)setting('li_access_token', ''));
$liAuthorUrn    = trim((string)setting('li_author_urn', ''));
$liClientId     = trim((string)setting('li_client_id', ''));
$liClientSecret = trim((string)setting('li_client_secret', ''));
$liProfileName  = trim((string)setting('li_profile_name', ''));

$resultText = '';
$resultSource = '';
$runNotice = '';
$runError = '';
$historyList = [];

// LinkedIn AI Reply Drafter state
$liReplyIn    = '';
$liReplyCtx   = '';
$liReplyGoal  = 'auto';
$liReplyDraft = '';

function draft_linkedin_ai_reply($clientMsg, $context, $goal) {
    $goals = [
        'auto'     => 'Read the conversation stage and choose the best next step (qualify, answer, handle objection, or book a call).',
        'qualify'  => 'Ask 1-2 sharp qualifying questions about their business, current problem, and timeline.',
        'call'     => 'Move them to a quick 15-minute discovery call (WhatsApp/Call +92 333 2321200 or https://softnexasolution.com/schedule).',
        'price'    => 'They asked about price: explain we work on fixed-price milestones, offer the free 48-hour scope blueprint, and ask 2 scoping questions instead of quoting a number.',
        'followup' => 'They went quiet: write a short, non-pushy follow-up that adds value and re-opens the conversation.',
        'objection'=> 'Handle their objection (price, timing, trust, already have a vendor) calmly with proof points, then propose a low-risk next step.'
    ];
    $goalText = $goals[$goal] ?? $goals['auto'];

    $prompt = "You are the senior business consultant of SoftNexa Solutions (Karachi, Pakistan — serving Pakistan, UAE, UK & USA). You reply to prospects in LinkedIn direct messages and your job is to move the deal forward.
SoftNexa offers: custom software, web apps & websites, e-commerce stores, mobile apps, ERP/CRM/POS, 24/7 AI WhatsApp sales & booking agents, AI automation, and digital marketing. Delivery in 2-3 weeks, fixed-price milestones, free 48-hour scope blueprint, 54 live demos at https://softnexasolution.com/demos.

Prospect's LinkedIn message (may include earlier chat):
\"\"\"" . $clientMsg . "\"\"\"
" . ($context !== '' ? "Extra context about the prospect: {$context}
" : '') . "
Goal for this reply: {$goalText}

Rules:
- Reply in the SAME language the prospect used (English, or Roman Urdu if they wrote Roman Urdu).
- Sound like a real human founder-to-founder message on LinkedIn: warm, confident, concise (40-90 words), no hype.
- Plain text only. No markdown, no ** stars, no hashtags, max 1 emoji.
- Never invent fake case studies or prices.
- End with ONE clear question or next step.
- Sign off simply as: SoftNexa Team
Return ONLY the reply text.";

    $geminiKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
    if ($geminiKey !== '') {
        $models = array_values(array_unique(array_filter([
            trim((string)setting('gemini_working_model', '')),
            'v1beta/models/gemini-2.5-flash',
            'v1beta/models/gemini-2.0-flash'
        ])));
        foreach ($models as $ep) {
            $ch = curl_init("https://generativelanguage.googleapis.com/{$ep}:generateContent?key=" . urlencode($geminiKey));
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode([
                    'contents'         => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['temperature' => 0.6, 'maxOutputTokens' => 1200]
                ]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
            ]);
            $res  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && $res) {
                $j   = json_decode($res, true);
                $txt = trim((string)($j['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                if ($txt !== '') return str_replace('**', '', $txt);
            }
        }
    }

    return "Thanks for reaching out! It would be great to understand your business a bit better. What does your company do, and what is the main challenge you want to solve right now (more leads, faster customer replies, or automating operations)?\n\nOnce I know that, I can share a free 48-hour scope blueprint or a quick 15-minute walkthrough of a relevant live demo.\n\nSoftNexa Team";
}

// Handle LinkedIn 1-Click OAuth Callback (?li_oauth=callback&code=...)
if (($_GET['li_oauth'] ?? '') === 'callback') {
    $oauthState = (string)($_GET['state'] ?? '');
    $savedState = (string)($_SESSION['li_oauth_state'] ?? '');
    if (!empty($_GET['error'])) {
        $runError = 'LinkedIn OAuth Error: ' . trim((string)($_GET['error_description'] ?? $_GET['error']));
    } elseif ($oauthState === '' || $savedState === '' || !hash_equals($savedState, $oauthState)) {
        $runError = 'LinkedIn OAuth state mismatch — please click 1-Click LinkedIn Login again.';
    } elseif (!empty($_GET['code']) && $liClientId !== '' && $liClientSecret !== '') {
        $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'https://';
        $host  = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
        $redir = $proto . $host . '/admin/agency_agents.php?li_oauth=callback';

        $tokRes = linkedin_http_request('https://www.linkedin.com/oauth/v2/accessToken', 'POST', http_build_query([
            'grant_type'    => 'authorization_code',
            'code'          => trim((string)$_GET['code']),
            'redirect_uri'  => $redir,
            'client_id'     => $liClientId,
            'client_secret' => $liClientSecret
        ]), ['Content-Type: application/x-www-form-urlencoded'], 20);

        if ($tokRes['code'] === 200 && !empty($tokRes['json']['access_token'])) {
            $liAccessToken = trim((string)$tokRes['json']['access_token']);
            set_setting('li_access_token', $liAccessToken);
            if (!empty($tokRes['json']['expires_in'])) {
                set_setting('li_token_expires_at', (string)(time() + (int)$tokRes['json']['expires_in']));
            }
            if (!empty($tokRes['json']['refresh_token'])) {
                set_setting('li_refresh_token', trim((string)$tokRes['json']['refresh_token']));
            }
            $who = resolve_linkedin_author_urn($liAccessToken, $liAuthorUrn);
            if (!empty($who['ok'])) {
                $liProfileName = trim((string)setting('li_profile_name', $who['label']));
                $runNotice = '💼 LinkedIn Connected Successfully: ' . $who['label'] . '!';
            } else {
                $runNotice = '💼 LinkedIn Access Token saved! Note: ' . ($who['error'] ?? '');
            }
        } else {
            $runError = 'LinkedIn Token Exchange Failed: ' . ($tokRes['json']['error_description'] ?? $tokRes['body'] ?? 'Unknown error');
        }
    }
}

// TikTok Settings (@softnexasolution)
$ttClientKey    = trim((string)setting('tt_client_key', ''));
$ttClientSecret = trim((string)setting('tt_client_secret', ''));
$ttAccessToken  = trim((string)setting('tt_access_token', ''));
$ttRefreshToken = trim((string)setting('tt_refresh_token', ''));
$ttPrivacy      = trim((string)setting('tt_privacy_level', 'PUBLIC_TO_EVERYONE')) ?: 'PUBLIC_TO_EVERYONE';
$ttHandle       = trim((string)setting('tt_handle', 'softnexasolution')) ?: 'softnexasolution';
$ttDisplayName  = trim((string)setting('tt_display_name', ''));
$ttAvatarUrl    = trim((string)setting('tt_avatar_url', ''));

// Handle TikTok 1-Click OAuth Callback (?tt_oauth=callback&code=...)
if (($_GET['tt_oauth'] ?? '') === 'callback') {
    $oauthState = (string)($_GET['state'] ?? '');
    $savedState = (string)($_SESSION['tt_oauth_state'] ?? '');
    if (!empty($_GET['error'])) {
        $runError = 'TikTok OAuth Error: ' . trim((string)($_GET['error_description'] ?? $_GET['error']));
    } elseif ($oauthState === '' || $savedState === '' || !hash_equals($savedState, $oauthState)) {
        $runError = 'TikTok OAuth state mismatch — please click 1-Click Connect TikTok again.';
    } elseif (!empty($_GET['code']) && $ttClientKey !== '' && $ttClientSecret !== '') {
        $host  = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
        $redir = 'https://' . $host . '/admin/tiktok_callback.php';
        $tokRes = tiktok_http_request('https://open.tiktokapis.com/v2/oauth/token/', 'POST', [
            'client_key'    => $ttClientKey,
            'client_secret' => $ttClientSecret,
            'code'          => trim((string)$_GET['code']),
            'grant_type'    => 'authorization_code',
            'redirect_uri'  => $redir
        ], ['Content-Type: application/x-www-form-urlencoded'], 25);

        if (!empty($tokRes['json']['access_token'])) {
            $ttAccessToken = trim((string)$tokRes['json']['access_token']);
            set_setting('tt_access_token', $ttAccessToken);
            if (!empty($tokRes['json']['refresh_token'])) {
                $ttRefreshToken = trim((string)$tokRes['json']['refresh_token']);
                set_setting('tt_refresh_token', $ttRefreshToken);
            }
            // Fetch TikTok profile info via Login Kit user.info.basic scope
            $uInfo = tiktok_fetch_user_info($ttAccessToken);
            if (!empty($uInfo['ok'])) {
                if (!empty($uInfo['display_name'])) {
                    $ttDisplayName = $uInfo['display_name'];
                    set_setting('tt_display_name', $ttDisplayName);
                }
                if (!empty($uInfo['avatar_url'])) {
                    $ttAvatarUrl = $uInfo['avatar_url'];
                    set_setting('tt_avatar_url', $ttAvatarUrl);
                }
            }
            $whoTt = $ttDisplayName !== '' ? ($ttDisplayName . ' / @' . $ttHandle) : ('@' . $ttHandle);
            $runNotice = '🎵 TikTok Connected Successfully (' . $whoTt . ')! Daily Auto-Reels will now auto-publish to TikTok too.';
        } else {
            $runError = 'TikTok Token Exchange Failed: ' . ($tokRes['json']['error_description'] ?? $tokRes['json']['message'] ?? $tokRes['raw'] ?? 'Unknown error');
        }
    }
}

// Helper: Discover working Gemini models via Google ListModels API
function discover_gemini_models($key) {
    $key = trim($key);
    if (empty($key)) return ['models' => [], 'error' => 'API Key is empty'];
    
    $endpoints = [
        'v1beta' => "https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($key),
        'v1'     => "https://generativelanguage.googleapis.com/v1/models?key=" . urlencode($key)
    ];
    
    $discovered = [];
    $lastErr = '';
    
    foreach ($endpoints as $version => $url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($code === 200 && $res) {
            $json = json_decode($res, true);
            if (!empty($json['models']) && is_array($json['models'])) {
                foreach ($json['models'] as $m) {
                    $methods = $m['supportedGenerationMethods'] ?? [];
                    if (in_array('generateContent', $methods)) {
                        $discovered[] = $version . '/' . $m['name'];
                    }
                }
            }
        } else {
            $json = json_decode($res, true);
            if (!empty($json['error']['message'])) {
                $lastErr = $json['error']['message'];
            } else {
                $lastErr = "HTTP status $code";
            }
        }
    }
    
    return [
        'models' => array_values(array_unique($discovered)),
        'error'  => $lastErr
    ];
}

// Helper: Built-In SoftNexa Native Agency Intelligence Engine (Zero-Failure Fallback)
function generate_native_agency_deliverable($agentId, $prompt, $lang = 'ro') {
    $p = trim($prompt);
    
    if ($agentId === 'closer') {
        if ($lang === 'en') {
            return "🎯 THE DEAL CLOSER — HIGH-CONVERSION SALES DELIVERABLE

[Context / Objection Analyzed: \"$p\"]

────────────────────────────────────────────
ANGLE 1: DIRECT VALUE ANCHOR (Quality & Risk Mitigation)
────────────────────────────────────────────
\"I completely understand keeping an eye on budget. The reason SoftNexa operates at this tier is because we build dedicated, enterprise-grade architecture tailored to your specific workflows — with a 100% Fixed-Price Guarantee. 

Cheap template freelancers or low-cost agencies often cut corners on database security, scalability, and clean code, which typically results in 3x more spending later on bug fixes and rewrites. With us, you get a senior engineering team, milestone demos, and a system built to scale without surprise hourly fees.\"

────────────────────────────────────────────
ANGLE 2: MILESTONE RISK-FREE DELIVERY (De-risking the Decision)
────────────────────────────────────────────
\"To make this 100% risk-free for your business, you don't pay for the entire project upfront. We break the entire delivery into transparent milestones:
• Milestone 1: Live Interactive Architecture & UI Prototype Approval
• Milestone 2: Core Database & Payment/WhatsApp Integrations Testing
• Milestone 3: Full QA, Deployment & Final Handover

You only release milestone payments as you verify working modules on our staging server. That way, the risk is completely on our shoulders to deliver exactly what was agreed upon.\"

────────────────────────────────────────────
ANGLE 3: FAST-ACTION PRIORITY BONUS (Closing the Deal Now)
────────────────────────────────────────────
\"If we confirm the scope and kickoff this week, I will personally add two high-value bonuses at zero additional cost:
1. Free 48-Hour Tailored Scope & ERD System Blueprint (worth Rs. 35,000).
2. 6 Months of Free Cloud Infrastructure Maintenance, Daily Backups & 99.9% Uptime SLA.

Can we schedule a quick 10-minute discovery call tomorrow at 3:00 PM to finalize your blueprint?\"";
        } elseif ($lang === 'ur') {
            return "🎯 دی ڈیل کلوزر — سیلز کلوزنگ فریم ورک

[معاملہ / اعتراض: \"$p\"]

────────────────────────────────────────────
زاویہ ۱: کوالٹی اور حقیقی ویلیو اینکر (ارزاں سروسز کے پوشیدہ نقصانات)
────────────────────────────────────────────
\"آپ کا بجٹ کا محتاط ہونا بالکل بجا ہے۔ سافٹ نیکسا کا مقصد صرف ویب سائٹ دینا نہیں بلکہ آپ کے کاروبار کے لیے منافع بخش کسٹم سسٹم بنانا ہے۔ مارکیٹ میں سستے ٹیمپلیٹس والے بعد میں بگس اور دوبارہ بنانے میں 3 گنا زیادہ خرچہ کروا دیتے ہیں۔ ہمارے ساتھ آپ کو 100% فکسڈ پرائس گارنٹی اور سینئر انجینئرز کی سپورٹ ملتی ہے۔\"

────────────────────────────────────────────
زاویہ ۲: مائل اسٹون رسک فری آفر (بے خوف شراکت داری)
────────────────────────────────────────────
\"ہم آپ کے اعتماد کو ترجیح دیتے ہیں، اس لیے ساری ادائیگی پیشگی نہیں ہوگی:
• فیز ۱: لائیو پروٹو ٹائپ اور ڈیزائن کی تصدیق
• فیز ۲: کور فیچرز اور پیمنٹ گیٹ وے انٹیگریشن
• فیز ۳: حتمی ٹیسٹنگ اور لائیو ڈیپلائمنٹ

آپ ہر فیز کو ورکنگ حالت میں دیکھ کر مطمئن ہو کر اگلا مرحلہ کلیئر کریں گے۔\"

────────────────────────────────────────────
زاویہ ۳: فوری فیصلہ بونس (فاسٹ ایکشن بونس)
────────────────────────────────────────────
\"اگر ہم اسی ہفتے پراجیکٹ فائنل کرتے ہیں تو ہم آپ کو دو اہم بونس مفت شامل کر کے دیں گے:
۱۔ مکمل 48-گھنٹے کا کسٹم اسکوپ بلیو پرنٹ
۲۔ 6 ماہ کی مفت کلاؤڈ مینٹیننس اور سیکیورٹی مانیٹرنگ

کیا کل سہ پہر 3 بجے ایک مختصر 10 منٹ کی ڈسکوری کال کر لیں تاکہ بلیو پرنٹ شیئر کریں؟\"";
        } else {
            return "🎯 THE DEAL CLOSER — HIGH-CONVERSION SALES DELIVERABLE

[Client Objection / Lead Context: \"$p\"]

────────────────────────────────────────────
ANGLE 1: DIRECT VALUE ANCHOR (Quality vs Cheap Freelancers)
────────────────────────────────────────────
\"Bhai aapki baat bilkul samajh aati hai, budget har business ke liye bohot zaroori hota hai. Lekin market mein 25k ya cheap rates par jo websites milti hain wo generic pre-made templates hoti hain jo mobile par slow hoti hain, bugs aate hain aur payment security weak hoti hai — aakhir mein client ka 3 guna ziada paisa aur waqt zaya ho jata hai. 

SoftNexa mein hum 100% Fixed-Price Guarantee par bespoke, custom code develop karte hain. Senior engineers aapke business ke mutabiq architecture banate hain, jis se aapki sales aur customer trust 10x improve hota hai.\"

────────────────────────────────────────────
ANGLE 2: MILESTONE RISK-FREE DELIVERY (Zero Risk Phasing)
────────────────────────────────────────────
\"Aapka risk zero karne ke liye hum poori payment ek sath nahi lete. Hum project ko 3 safe milestones mein divide karte hain:
• Milestone 1: Live Interactive UI/UX Prototype verification
• Milestone 2: Core Database & Payment Gateway (Cards/JazzCash/Easypaisa) integration
• Milestone 3: Final QA, Testing & Live Production Handover

Aap har milestone ko khud live test kar ke verify karenge, tabhi milestone payment release hogi. Poora control aapke hath mein rehta hai.\"

────────────────────────────────────────────
ANGLE 3: FAST-ACTION PRIORITY BONUS (Closing The Deal Today)
────────────────────────────────────────────
\"Agar hum is project ko is week kickoff karte hain, to main apni team se baat kar ke aapko do exclusive upgrades compliment de sakta hoon:
1. Free 48-Hour Tailored Scope Blueprint & System Architecture (Worth Rs. 35,000).
2. 6 Months Free Cloud Infrastructure Maintenance, Daily Database Backups & Priority WhatsApp Support.

Aap batayein, kya kal 3:00 PM par 10-minute ki quick Google Meet ya phone call kar lein taake scope freeze kar lein?\"";
        }
    }
    
    if ($agentId === 'proposal') {
        return "📄 THE PROPOSAL ARCHITECT — EXECUTIVE SCOPE BLUEPRINT

[Project Brief: \"$p\"]

────────────────────────────────────────────
1. 🎯 EXECUTIVE SUMMARY & BUSINESS OBJECTIVES
────────────────────────────────────────────
SoftNexa proposes a custom, scalable digital infrastructure designed to eliminate operational friction, automate customer engagement, and maximize conversion rates for the client.

Key Objectives:
• Rapid load times (<1.5s) with mobile-first architecture.
• Direct automation for lead capture and payment/order fulfillment.
• Zero technical debt with modern, maintainable code standards.

────────────────────────────────────────────
2. 🏗️ RECOMMENDED TECHNICAL ARCHITECTURE
────────────────────────────────────────────
• Frontend Layer: High-performance modern web framework, fully responsive across iOS & Android devices.
• API & Logic Engine: RESTful endpoints with strict JWT authentication and rate limiting.
• Database Engine: Relational MySQL/PostgreSQL schema with optimized indexing and foreign key constraints.
• Integrations: Automated WhatsApp Webhook notifications + Payment Gateways (Cards, Local Wallets).
• Cloud & Security: HTTPS/TLS encryption, daily automated cloud backups, 99.9% uptime SLA.

────────────────────────────────────────────
3. 📦 CORE FUNCTIONAL MODULES & FEATURES
────────────────────────────────────────────
• Module A (User & Client Interface): Modern catalog/service pages, intelligent search & filters, fast checkout/booking.
• Module B (Administrative Command Center): Real-time analytics dashboard, lead/order tracking, inventory/booking management.
• Module C (Autonomous Communication Layer): Automated WhatsApp & Email transaction receipts and status updates.
• Module D (Security & RBAC): Granular permissions for Super Admin, Manager, and Operators.

────────────────────────────────────────────
4. 🗓️ 3-PHASE MILESTONE DELIVERY SCHEDULE
────────────────────────────────────────────
• Milestone 1 (Week 1): Architecture Blueprint, Database ERD & High-Fidelity Interactive UI Prototypes.
• Milestone 2 (Week 2-3): Core Engine Programming, Gateway Integrations, and Client Review Session.
• Milestone 3 (Week 4): End-to-End Stress Testing, Security Audit, Production Deployment & Staff Training.

────────────────────────────────────────────
5. 🛡️ SOFTNEXA 100% FIXED-PRICE GUARANTEE
────────────────────────────────────────────
• Fixed Investment: Exact agreed fee with zero hidden hourly overages.
• 100% IP & Code Ownership: Full source code, database rights, and deployment assets transferred to the client.
• Post-Launch Support: 60 days of complimentary bug warranty and SLA monitoring.

────────────────────────────────────────────
6. 🚀 NEXT IMMEDIATE ACTION
────────────────────────────────────────────
Approve this Scope Blueprint to schedule the technical onboarding call and initiate Milestone 1.";
    }
    
    if ($agentId === 'outreach') {
        return "🎯 THE COLD OUTREACH SNIPER — B2B ACQUISITION ASSET

[Target Prospect Context: \"$p\"]

────────────────────────────────────────────
ASSET 1: DIRECT WHATSAPP CONVERSATION HOOK (High Reply Rate)
────────────────────────────────────────────
\"Assalam-o-Alaikum [Client Name]! 🌸
Mera naam [Your Name] hai SoftNexa se.

Maine aapke brand ki digital presence review ki aur aapka product line bohot impressive hai. Lekin humne dekha ke aapka checkout/booking flow kaafi manual hai jiski wajah se estimated 35-40% visitors drop ho jate hain.

Humne aapke business ke liye ek live interactive prototype aur 48-Hour Scope Blueprint tayyar kiya hai jo WhatsApp order notifications aur instant payments automate karta hai.

Kya main aapke sath 2 minute ka quick screen demo share kar sakta hoon?\"

────────────────────────────────────────────
ASSET 2: HIGH-EXECUTIVE COLD EMAIL SEQUENCE
────────────────────────────────────────────
Subject: Quick idea for [Business Name]'s digital operations

Hi [First Name],

I was reviewing [Business Name]'s online presence and noticed your strong market momentum. However, I also spotted a friction point in your current online customer workflow that is likely costing you qualified leads and repeat orders every week.

At SoftNexa, we build custom high-converting web applications and autonomous WhatsApp workflows for leading retail and service brands in Karachi and the GCC.

Under our 100% Fixed-Price Guarantee, we architected a quick interactive prototype specifically showing how [Business Name] can:
1. Capture and convert inbound visitors into paying clients 24/7.
2. Automate payment collections and real-time WhatsApp order tracking.
3. Save 20+ hours per week of manual administrative data entry.

Would you be open to a 5-minute video walkthrough or a quick discovery chat this Thursday at 3:00 PM?

Best regards,
Lead Solutions Architect | SoftNexa
Direct: +92 335 5556290 | softnexasolution.com

────────────────────────────────────────────
ASSET 3: 48-HOUR FOLLOW-UP PING
────────────────────────────────────────────
\"Hi [First Name], following up on my previous note. We just finalized an e-commerce automation for a similar brand that increased checkout completion by 42% in 3 weeks. Would love to share the blueprint with your team whenever convenient!\"";
    }
    
    if ($agentId === 'upsell') {
        return "🚀 THE RETAINER & UPSELL STRATEGIST — ACCOUNT EXPANSION

[Client Inquiry / Core Service: \"$p\"]

────────────────────────────────────────────
PSYCHOLOGICAL UPSELL ANCHOR
────────────────────────────────────────────
\"Building a world-class website or custom software is step one — but launching without high-converting traffic and automated customer capture is like opening a luxury showroom in the desert. To turn your software into a continuous revenue generator, SoftNexa provides two dedicated monthly retainer bundles.\"

────────────────────────────────────────────
TIER 1: THE ESSENTIAL GROWTH RETAINER (Monthly)
────────────────────────────────────────────
• 24/7 WhatsApp AI Customer Support & Lead Capture Agent.
• Performance Cloud Infrastructure & 99.9% Uptime Monitoring with daily database backups.
• Monthly Technical SEO Maintenance & Speed Optimization.
• 10 Hours of Dedicated Engineering for ongoing feature requests and UI tweaks.

────────────────────────────────────────────
TIER 2: THE MARKET LEADER SCALE BUNDLE (Monthly)
────────────────────────────────────────────
• Everything in Tier 1 PLUS:
• Full-funnel Meta & Google Ads Campaign Management (High-ROAS retargeting).
• 8 Monthly Viral Video Scripts (TikTok & Instagram Reels) crafted for your brand.
• Bi-weekly Strategy & Conversion Rate Optimization (CRO) review with Senior Engineers.
• Dedicated Priority Emergency SLA (<2 hour response time).

────────────────────────────────────────────
EXACT WHATSAPP PITCH SCRIPT TO CLIENT
────────────────────────────────────────────
\"Bhai, website ka core development bohot zabardast chal raha hai aur hum schedule par hain! 

Ek cheez jo main strongly suggest karunga: jab platform live ho to traffic aur inquiries aate hi foran respond hona bohot zaroori hota hai. Humne aapke system ke sath ek 24/7 Autonomous WhatsApp AI Agent model integrate karne ka plan banaya hai jo raat ko bhi client inquiries handle karega aur direct orders book karega.

Iske sath hum monthly cloud maintenance aur Meta Ads management ka dedicated retainer bundle provide kar rahe hain taake aapka poora focus business operations par rahe aur tech hum handle karein. Kya main iska brief share kar doon?\"";
    }
    
    if ($agentId === 'discovery') {
        return "🎙️ THE DISCOVERY CALL COACH — EXECUTIVE PREPARATION BRIEF

[Discovery Call Context: \"$p\"]

────────────────────────────────────────────
1. 🧠 PROSPECT'S CORE FEAR & SKEPTICISM
────────────────────────────────────────────
The prospect has likely experienced burned timelines, runaway hourly invoices, or broken freelancer promises in the past. Their primary fear is paying money and ending up with an unfinished or buggy product. Your tone must project calm engineering certainty, extreme transparency, and zero sales pushiness.

────────────────────────────────────────────
2. 🎙️ 5 STRATEGIC DIAGNOSTIC QUESTIONS
────────────────────────────────────────────
1. \"What is currently the single biggest bottleneck in your day-to-day workflow that this system must solve?\"
2. \"If we look back 90 days from today and say this project was a massive success, what exact metric or outcome will prove that?\"
3. \"Who are the different users interacting with the platform, and what does the end customer journey look like from discovery to payment?\"
4. \"Do you have a specific launch deadline or milestone you are targeting for this rollout?\"
5. \"In terms of decision-making, who else on your executive leadership team will be joining us for the final blueprint sign-off?\"

────────────────────────────────────────────
3. 💎 3 TRUST ANCHORS TO CITE DURING THE CALL
────────────────────────────────────────────
• Anchor 1: SoftNexa 100% Fixed-Price Guarantee — \"We never charge hourly fees or send surprise invoices. We scope thoroughly and commit to a fixed investment.\"
• Anchor 2: Milestone-Gated Delivery — \"You only approve payments as you verify working modules on our staging server.\"
• Anchor 3: Karachi Tech Hub + Global Standards — \"We are headquartered in Karachi, Pakistan with enterprise-grade global engineering standards.\"

────────────────────────────────────────────
4. 🚪 THE DEAL-CLOSING TRANSITION QUESTION
────────────────────────────────────────────
\"Based on everything you've shared today, we have the exact architecture to solve this. How about our team drafts a tailored 48-Hour Scope Blueprint with wireframe flows and milestone pricing, and we reconnect on Thursday to review it together?\"";
    }
    
    if ($agentId === 'architect') {
        return "🛠️ THE SENIOR SOLUTIONS ARCHITECT — TECHNICAL BLUEPRINT

[System Concept / Requirements: \"$p\"]

────────────────────────────────────────────
1. 🏛️ SYSTEM ARCHITECTURE & TOPOLOGY
────────────────────────────────────────────
Client Tier (Web/Mobile) ──HTTPS──> Cloudflare Edge / Reverse Proxy
                                         │
                                   Load Balancer
                                         │
                        Application Cluster (PHP 8.2 / Node.js)
                                  │               │
                            Redis Cache     MySQL / Postgres DB
                                  │
                   Third-Party APIs (Meta WhatsApp, Payments, S3)

────────────────────────────────────────────
2. 🗄️ CORE DATABASE ENTITIES & RELATIONS
────────────────────────────────────────────
• Users (id, full_name, email, phone, role, password_hash, created_at)
• Businesses / Accounts (id, account_name, plan, status, settings_json)
• Transactions / Orders (id, user_id, amount, currency, status, gateway_ref, created_at)
• Audit_Logs (id, actor_id, event_type, ip_address, payload, timestamp)
• Indexes: Primary Keys on all IDs, Composite index on (user_id, status), Fulltext index on search queries.

────────────────────────────────────────────
3. 🔑 ROLE-BASED ACCESS CONTROL (RBAC) MATRIX
────────────────────────────────────────────
• Super Admin: Full system control, audit logs, billing management, environment configurations.
• Operations Manager: View/Edit business records, manage orders, generate reports.
• Frontline Agent / Operator: Read-only access to customer briefs, input interaction logs.
• End Customer: Profile management, authenticated self-service portal, view transactions.

────────────────────────────────────────────
4. 🔌 CRITICAL API ENDPOINTS & WEBHOOKS
────────────────────────────────────────────
• POST /api/v1/auth/login & /refresh — Secure JWT generation.
• GET /api/v1/records?status=active — Paginated, filtered collection.
• POST /api/v1/webhook/whatsapp — Inbound Meta Cloud API message parser.
• POST /api/v1/payments/verify — Webhook validation with HMAC SHA-256 signature check.

────────────────────────────────────────────
5. 🛡️ SECURITY & PRODUCTION HARDENING
────────────────────────────────────────────
• Strict SQL Injection prevention via PDO prepared statements with Emulated Prepares disabled.
• CSRF Token validation on all state-changing POST requests.
• Content Security Policy (CSP) & X-Frame-Options headers enabled.
• Automated daily database snapshots with encrypted off-site cloud replication.";
    }
    
    if ($agentId === 'viral_ads' || $agentId === 'copywriter') {
        return "📱 THE VIRAL AD & CONTENT MAESTRO — PERFORMANCE MARKETING

[Marketing Brief / Offer: \"$p\"]

────────────────────────────────────────────
1. 🎯 HIGH-ROAS META AD COPY (Facebook & Instagram)
────────────────────────────────────────────
[PRIMARY TEXT]:
Most businesses in Pakistan lose 40% of their qualified customer inquiries simply because their website is slow, confusing, or takes hours to respond on WhatsApp.

At SoftNexa, we build lightning-fast custom websites, high-converting e-commerce stores, and autonomous WhatsApp AI agents that close sales while you sleep. 

✅ 100% Fixed-Price Guarantee (Zero surprise bills).
✅ 5-7 Day Fast-Track Delivery.
✅ Integrated with JazzCash, Easypaisa & Credit Card payments.

Stop letting manual workflows slow down your growth. Tap below to get your free 48-Hour Project Scope Blueprint today!

[HEADLINE]: Build Software That Generates Revenue — 100% Fixed-Price Guarantee 🚀
[CTA BUTTON]: Get Quote / Learn More
[DISPLAY LINK]: softnexasolution.com

────────────────────────────────────────────
2. 🎬 30-SECOND VIRAL REELS / TIKTOK VIDEO SCRIPT
────────────────────────────────────────────
[0:00 - 0:03 HOOK]:
(Visual: Fast cut of frustrating slow website loading icon or stack of paper accounts)
Host: \"Yeh aik ghalti aapke business se hazaron rupay rozana chheen rahi hai!\"

[0:03 - 0:12 PROBLEM]:
(Visual: Split screen showing customer messaging a business and getting no reply for 4 hours)
Host: \"Customer aapki ad dekh kar aata hai, lekin agar checkout mushkil ho ya WhatsApp par foran jawab na mile — wo competitor ke paas chala jata hai!\"

[0:12 - 0:22 SOLUTION]:
(Visual: Screen recording showing sleek SoftNexa custom dashboard and instant WhatsApp AI auto-reply)
Host: \"SoftNexa aapke business ke liye bespoke e-commerce store aur 24/7 WhatsApp AI bot tayyar karta hai jo automatically clients ko handle karta hai!\"

[0:22 - 0:30 CTA]:
(Visual: Text overlay with softnexasolution.com and +92 335 5556290)
Host: \"Abhi bio mein link par click karein aur apna free 48-Hour Scope Blueprint hasil karein!\"

────────────────────────────────────────────
3. 🎯 TARGET AUDIENCE & PLACEMENT BLUEPRINT
────────────────────────────────────────────
• Location: Pakistan (Karachi, Lahore, Islamabad) + GCC Expat Business Owners (UAE, Saudi Arabia).
• Age: 24 - 55 | Interests: Entrepreneurship, E-commerce, Small business owners, Shopify, Retail.
• Placements: Advantage+ Placements (Priority: Instagram Reels, Facebook Feed, Instagram Stories).";
    }

    if ($agentId === 'social_publisher') {
        return "📣 SOCIAL MEDIA POST MANAGER — READY TO PUBLISH

[Post Topic / Brief: \"$p\"]

────────────────────────────────────────────
1. 💼 LINKEDIN AUTHORITY POST (Copy & Post)
────────────────────────────────────────────
Every week, we speak with founders in Dubai, Riyadh, and Karachi who spend thousands on ads — yet lose 40% of their leads before a single sales call happens.

Why? Because buyers today don't wait 4 hours for a reply.

Here are 3 systems every high-growth business needs in 2026:
1️⃣ A sub-2-second custom web/e-commerce platform built for mobile conversion.
2️⃣ A 24/7 Autonomous WhatsApp AI Consultant that qualifies leads in English, Urdu & Arabic while your team sleeps.
3️⃣ Automated CRM & milestone workflows that eliminate spreadsheet chaos.

At SoftNexa, we engineer all three under our 100% Fixed-Price Guarantee — zero surprise hourly billing, full code ownership.

Want a complimentary 48-Hour Scope Blueprint for your business?
Comment \"BLUEPRINT\" or visit: https://softnexasolution.com

#SoftwareDevelopment #AIAutomation #WhatsAppBot #DubaiBusiness #KarachiTech #EcommerceGrowth #SoftNexa

────────────────────────────────────────────
2. 📘 FACEBOOK & INSTAGRAM POST CAPTION
────────────────────────────────────────────
Kya aapka business bhi late WhatsApp replies ki wajah se clients lose kar raha hai? 🚀

SoftNexa aapke liye build karta hai:
✅ High-Converting Custom Websites & E-Commerce Stores
✅ 24/7 Autonomous WhatsApp AI Sales Bot (Roman Urdu + English)
✅ Custom ERP, POS & Mobile Apps (iOS & Android)
✅ 100% Fixed-Price Guarantee — Koi hidden charges nahi!

Apne project ka Free 48-Hour Scope Blueprint hasil karne ke liye abhi message karein:
📲 WhatsApp: +92 335 5556290
🌐 Website: https://softnexasolution.com

#SoftNexa #WebDevelopmentPakistan #WhatsAppAI #EcommercePakistan #DigitalTransformation #DubaiStartups

────────────────────────────────────────────
3. 🎨 VISUAL / CANVA GRAPHIC TEXT IDEA
────────────────────────────────────────────
Headline: \"STOP LOSING LEADS WHILE YOU SLEEP\"
Subtext: \"24/7 WhatsApp AI Agent + Custom High-Speed Store by SoftNexa\"
Footer: \"softnexasolution.com | +92 335 5556290\"";
    }
    
    return "✅ SOFTNEXA DELIVERABLE FOR: " . $prompt;
}

// Handle Settings or Agent Run POST
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_ok()) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_gemini_key') {
        $newKey = trim((string)($_POST['gemini_api_key'] ?? ''));
        set_setting('gemini_api_key', $newKey);
        $geminiKey = $newKey;
        $runNotice = 'Google Gemini API Key updated successfully!';
    } elseif ($action === 'save_fb_settings') {
        $fbPageId    = trim((string)($_POST['fb_page_id'] ?? ''));
        $fbPageToken = trim((string)($_POST['fb_page_token'] ?? ''));
        set_setting('fb_page_id', $fbPageId);
        set_setting('fb_page_token', $fbPageToken);
        set_setting('fb_resolved_page_token', '');
        $runNotice = '📘 Facebook Page Auto-Publish settings saved successfully!';
    } elseif ($action === 'save_li_settings') {
        $liAccessToken  = trim((string)($_POST['li_access_token'] ?? ''));
        $liAuthorUrn    = trim((string)($_POST['li_author_urn'] ?? ''));
        $liClientId     = trim((string)($_POST['li_client_id'] ?? $liClientId));
        $liClientSecret = trim((string)($_POST['li_client_secret'] ?? $liClientSecret));
        set_setting('li_access_token', $liAccessToken);
        set_setting('li_author_urn', $liAuthorUrn);
        set_setting('li_client_id', $liClientId);
        set_setting('li_client_secret', $liClientSecret);

        if ($liAccessToken !== '') {
            $who = resolve_linkedin_author_urn($liAccessToken, $liAuthorUrn);
            if (!empty($who['ok'])) {
                $liProfileName = trim((string)setting('li_profile_name', $who['label']));
                $runNotice = '💼 LinkedIn Connected & Verified: ' . $who['label'] . '!';
            } else {
                $runError = '💼 LinkedIn Token saved, lekin verification warning: ' . ($who['error'] ?? 'Check scopes');
            }
        } else {
            $runNotice = '💼 LinkedIn settings updated (Access Token cleared / OAuth credentials saved).';
        }
    } elseif ($action === 'start_li_oauth') {
        $liClientId     = trim((string)($_POST['li_client_id'] ?? $liClientId));
        $liClientSecret = trim((string)($_POST['li_client_secret'] ?? $liClientSecret));
        $liAuthorUrn    = trim((string)($_POST['li_author_urn'] ?? $liAuthorUrn));
        set_setting('li_client_id', $liClientId);
        set_setting('li_client_secret', $liClientSecret);
        set_setting('li_author_urn', $liAuthorUrn);

        if ($liClientId === '' || $liClientSecret === '') {
            $runError = '1-Click OAuth ke liye pehle LinkedIn Client ID aur Client Secret enter karein (ya seedha LinkedIn Token Generator se Access Token paste kar dein).';
        } else {
            $state = bin2hex(random_bytes(12));
            $_SESSION['li_oauth_state'] = $state;
            $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'https://';
            $host  = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
            $redir = $proto . $host . '/admin/agency_agents.php?li_oauth=callback';
            // Request OpenID + Personal Share (+ Org Share if numeric Company Page ID was entered)
            $scopes = 'openid profile w_member_social';
            if ($liAuthorUrn !== '' && (preg_match('/^\d+$/', $liAuthorUrn) || strpos($liAuthorUrn, 'urn:li:organization:') === 0)) {
                $scopes .= ' w_organization_social';
            }
            $authUrl = 'https://www.linkedin.com/oauth/v2/authorization?' . http_build_query([
                'response_type' => 'code',
                'client_id'     => $liClientId,
                'redirect_uri'  => $redir,
                'state'         => $state,
                'scope'         => $scopes
            ]);
            header('Location: ' . $authUrl);
            exit;
        }
    } elseif ($action === 'save_tt_settings') {
        $ttClientKey    = trim((string)($_POST['tt_client_key'] ?? $ttClientKey));
        $ttClientSecret = trim((string)($_POST['tt_client_secret'] ?? $ttClientSecret));
        $ttAccessToken  = trim((string)($_POST['tt_access_token'] ?? ''));
        $ttRefreshToken = trim((string)($_POST['tt_refresh_token'] ?? $ttRefreshToken));
        $ttPrivacy      = trim((string)($_POST['tt_privacy_level'] ?? 'PUBLIC_TO_EVERYONE')) ?: 'PUBLIC_TO_EVERYONE';
        $ttHandle       = ltrim(trim((string)($_POST['tt_handle'] ?? 'softnexasolution')), '@') ?: 'softnexasolution';
        set_setting('tt_client_key', $ttClientKey);
        set_setting('tt_client_secret', $ttClientSecret);
        set_setting('tt_access_token', $ttAccessToken);
        set_setting('tt_refresh_token', $ttRefreshToken);
        set_setting('tt_privacy_level', $ttPrivacy);
        set_setting('tt_handle', $ttHandle);
        $runNotice = $ttAccessToken !== ''
            ? '🎵 TikTok Auto-Publish settings saved (@' . $ttHandle . ')! Ab Auto-Reels TikTok par bhi post hongi.'
            : '🎵 TikTok credentials saved (@' . $ttHandle . '). Ab 1-Click Connect TikTok ya Access Token add karein.';
    } elseif ($action === 'start_tt_oauth') {
        $ttClientKey    = trim((string)($_POST['tt_client_key'] ?? $ttClientKey));
        $ttClientSecret = trim((string)($_POST['tt_client_secret'] ?? $ttClientSecret));
        set_setting('tt_client_key', $ttClientKey);
        set_setting('tt_client_secret', $ttClientSecret);
        if ($ttClientKey === '' || $ttClientSecret === '') {
            $runError = '1-Click TikTok OAuth ke liye pehle TikTok Developer Portal se Client Key aur Client Secret enter karein.';
        } else {
            $state = bin2hex(random_bytes(12));
            $_SESSION['tt_oauth_state'] = $state;
            $host  = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
            $redir = 'https://' . $host . '/admin/tiktok_callback.php';
            $authUrl = 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query([
                'client_key'    => $ttClientKey,
                'scope'         => 'user.info.basic,video.publish,video.upload',
                'response_type' => 'code',
                'redirect_uri'  => $redir,
                'state'         => $state
            ]);
            header('Location: ' . $authUrl);
            exit;
        }
    } elseif ($action === 'draft_linkedin_reply') {
        $liReplyIn   = trim((string)($_POST['li_client_msg'] ?? ''));
        $liReplyCtx  = trim((string)($_POST['li_context'] ?? ''));
        $liReplyGoal = trim((string)($_POST['li_goal'] ?? 'auto'));
        if ($liReplyIn === '') {
            $runError = 'Pehle client ka LinkedIn message paste karein.';
        } else {
            $liReplyDraft = draft_linkedin_ai_reply(mb_substr($liReplyIn, 0, 4000), mb_substr($liReplyCtx, 0, 500), $liReplyGoal);
        }
    } elseif ($action === 'save_reels_settings') {
        set_setting('auto_reels_enabled', isset($_POST['auto_reels_enabled']) ? '1' : '0');
        set_setting('auto_reels_loop', isset($_POST['auto_reels_loop']) ? '1' : '0');
        $s1 = trim((string)($_POST['auto_reels_slot1'] ?? '12:00'));
        $s2 = trim((string)($_POST['auto_reels_slot2'] ?? '18:00'));
        set_setting('auto_reels_slot1', preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s1) ? $s1 : '12:00');
        set_setting('auto_reels_slot2', ($s2 === '' || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s2)) ? $s2 : '18:00');
        $runNotice = '🎬 Daily Auto-Reels schedule settings saved! (Slots: ' . setting('auto_reels_slot1', '12:00') . ($s2 !== '' ? (' & ' . setting('auto_reels_slot2', '18:00')) : '') . ' PKT)';
    } elseif ($action === 'upload_reel_queue') {
        $rTitle   = trim((string)($_POST['reel_title'] ?? 'SoftNexa AI & Software Solutions'));
        $rCaption = trim((string)($_POST['reel_caption'] ?? ''));
        $rUrl     = trim((string)($_POST['reel_video_url'] ?? ''));

        $fileErr = (int)($_FILES['reel_file']['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($fileErr === UPLOAD_ERR_INI_SIZE || $fileErr === UPLOAD_ERR_FORM_SIZE) {
            $runError = 'Video file PHP upload size limit se bari hai — 10-20s ki compressed MP4 (under 30 MB) select karein.';
        } elseif (!empty($_FILES['reel_file']['tmp_name']) && is_uploaded_file($_FILES['reel_file']['tmp_name'])) {
            $ext = strtolower(pathinfo((string)$_FILES['reel_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['mp4', 'mov'])) {
                $runError = 'Sirf .MP4 ya .MOV video upload karein.';
            } else {
                $fname = 'reel_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                // Primary persistent folder OUTSIDE public_html so Hostinger Git Deploys NEVER delete uploaded videos!
                $persistDir = dirname(__DIR__, 2) . '/reels_storage';
                $fallbackDir = __DIR__ . '/../uploads/reels';
                if (!is_dir($persistDir)) @mkdir($persistDir, 0755, true);
                if (!is_dir($fallbackDir)) @mkdir($fallbackDir, 0755, true);

                $savedPath = '';
                if (is_dir($persistDir) && is_writable($persistDir) && @move_uploaded_file($_FILES['reel_file']['tmp_name'], $persistDir . '/' . $fname)) {
                    $savedPath = $persistDir . '/' . $fname;
                    @copy($savedPath, $fallbackDir . '/' . $fname);
                } elseif (@move_uploaded_file($_FILES['reel_file']['tmp_name'], $fallbackDir . '/' . $fname)) {
                    $savedPath = $fallbackDir . '/' . $fname;
                }

                if ($savedPath !== '' && is_file($savedPath) && filesize($savedPath) > 1024) {
                    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'https://';
                    $host  = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
                    $rUrl  = $proto . $host . '/api/reel_media.php?f=' . rawurlencode($fname);
                } else {
                    $runError = 'Server par video file save nahi ho saki.';
                }
            }
        }
        if (empty($runError)) {
            if ($rUrl === '' || !preg_match('/^https?:\/\//i', $rUrl)) {
                $runError = 'MP4 video file select karein ya valid public https:// MP4 video URL paste karein.';
            } else {
                db()->prepare("INSERT INTO social_reels_queue (title, video_url, caption, status) VALUES (?, ?, ?, 'queued')")
                    ->execute([$rTitle ?: 'SoftNexa Video', $rUrl, $rCaption]);
                $runNotice = '🎬 Video persistent storage aur Queue mein safe ho gayi! Ab "🚀 Publish Next Video Now" dabayein (ya 6:00 AM Cron khud post kar dega).';
            }
        }
    } elseif ($action === 'run_seo_watchdog_now') {
        $wdRep = run_softnexa_seo_watchdog(false);
        if (!empty($wdRep['ok'])) {
            $runNotice = "🛡️ Daily SEO + AEO + GEO Watchdog Audit Passed: {$wdRep['score']}/100 ({$wdRep['passed']}/{$wdRep['total']} checks green — UTF-8, Schema, Meta Pixel, Sitemap, llms.txt & AI Bot all healthy!)";
        } else {
            $runError = "🛡️ Watchdog Score {$wdRep['score']}/100 — Issues: " . implode(' | ', $wdRep['issues']);
        }
    } elseif ($action === 'save_auto_blog_settings') {
        set_setting('auto_blog_enabled', isset($_POST['auto_blog_enabled']) ? '1' : '0');
        $runNotice = '✍️ Daily AI SEO Blog Agent setting saved (' . (isset($_POST['auto_blog_enabled']) ? 'Auto Daily ON' : 'Paused') . ')!';
    } elseif ($action === 'run_auto_blog_now') {
        $bTopic = trim((string)($_POST['blog_custom_topic'] ?? ''));
        $bRes   = generate_and_publish_seo_blog($bTopic, true);
        if (!empty($bRes['ok'])) {
            $runNotice = $bRes['message'];
        } else {
            $runError = 'Blog generation error: ' . ($bRes['message'] ?? 'Unknown error');
        }
    } elseif ($action === 'delete_blog_post') {
        $delBid = (int)($_POST['blog_id'] ?? 0);
        if ($delBid > 0) {
            init_blog_tables();
            db()->prepare("DELETE FROM blog_posts WHERE id = ?")->execute([$delBid]);
            $runNotice = '🗑️ Blog post deleted.';
        }
    } elseif ($action === 'generate_gbp_review_reply') {
        $revName = trim((string)($_POST['gbp_reviewer_name'] ?? 'Valued Client'));
        $revStars = max(1, min(5, (int)($_POST['gbp_stars'] ?? 5)));
        $revText = trim((string)($_POST['gbp_review_text'] ?? ''));
        $gKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
        $gbpReply = '';
        if ($gKey !== '') {
            $gPrompt = "You are Adnan from SoftNexa Solutions (Karachi, Pakistan — custom software, websites, ERP/POS & 24/7 WhatsApp AI Bots).
Write a warm, authentic, concise Google Business Profile owner reply (2 to 4 sentences, 35-65 words, NO markdown **stars**, max 1 emoji) to this Google review:
- Reviewer Name: {$revName}
- Rating: {$revStars}/5 stars
- Review Text: " . ($revText !== '' ? $revText : '(Star-only rating with no comment)') . "

RULES:
1. Thank {$revName} warmly by name.
2. If 4-5 stars: naturally include 1 relevant local SEO phrase (like 'SoftNexa Solutions team in Karachi' or 'custom software & WhatsApp AI automation') without sounding spammy.
3. If 1-3 stars: apologize sincerely, stay calm and professional, and invite them to resolve it directly on WhatsApp/Call +92 335 5556290.
4. Match the reviewer's language (English or Roman Urdu).";
            $gModels = array_values(array_unique(array_filter([
                trim((string)setting('gemini_working_model', '')),
                'v1beta/models/gemini-2.5-flash',
                'v1beta/models/gemini-2.0-flash',
                'v1beta/models/gemini-2.5-flash-lite'
            ])));
            $gPayload = json_encode([
                'contents' => [['role' => 'user', 'parts' => [['text' => $gPrompt]]]],
                'generationConfig' => ['temperature' => 0.65, 'maxOutputTokens' => 300]
            ]);
            foreach ($gModels as $gm) {
                $chG = curl_init("https://generativelanguage.googleapis.com/{$gm}:generateContent?key=" . urlencode($gKey));
                curl_setopt_array($chG, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $gPayload,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 14,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json']
                ]);
                $gRes = curl_exec($chG);
                $gCode = (int)curl_getinfo($chG, CURLINFO_HTTP_CODE);
                curl_close($chG);
                if ($gCode === 200 && $gRes) {
                    $gj = json_decode($gRes, true);
                    $gt = trim((string)($gj['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                    if ($gt !== '') { $gbpReply = str_replace('**', '', $gt); break; }
                }
            }
        }
        if ($gbpReply === '') {
            $gbpReply = $revStars >= 4
                ? "Thank you so much, {$revName}, for the wonderful {$revStars}-star review! The entire SoftNexa Solutions team in Karachi truly appreciates your trust in our custom software and AI automation work. We are always here whenever your business needs us — feel free to reach out anytime at +92 335 5556290! 🙏"
                : "Thank you for sharing your feedback, {$revName}. We sincerely apologize if your experience fell short of expectations. Please reach out directly to our management team on WhatsApp/Call at +92 335 5556290 so we can make this right for you immediately.";
        }
        $gbpGeneratedReply = $gbpReply;
        $runNotice = '⭐ Google Review SEO Reply ready! Copy kar ke Google Business Profile par paste kar dein.';
    } elseif ($action === 'run_auto_reel_now') {
        $pubRes = publish_next_auto_reel(true, (int)($_POST['reel_id'] ?? 0));
        if (!empty($pubRes['ok'])) {
            $runNotice = $pubRes['message'];
        } else {
            $runError = $pubRes['message'];
        }
    } elseif ($action === 'publish_li_only') {
        $rid = (int)($_POST['reel_id'] ?? 0);
        $liOnlyRes = publish_reel_linkedin_only($rid);
        if (!empty($liOnlyRes['ok'])) {
            $runNotice = $liOnlyRes['message'];
        } else {
            $runError = $liOnlyRes['message'];
        }
    } elseif ($action === 'run_li_page_backfill_now') {
        $bfRes = publish_next_linkedin_page_backfill();
        if (!empty($bfRes['ok'])) {
            $runNotice = $bfRes['message'];
        } else {
            $runError = $bfRes['message'];
        }
    } elseif ($action === 'publish_ig_only') {
        $rid = (int)($_POST['reel_id'] ?? 0);
        $igOnlyRes = publish_reel_ig_only($rid);
        if (!empty($igOnlyRes['ok'])) {
            $runNotice = $igOnlyRes['message'];
        } else {
            $runError = $igOnlyRes['message'];
        }
    } elseif ($action === 'publish_tt_only') {
        $rid = (int)($_POST['reel_id'] ?? 0);
        if (empty($_POST['tt_confirm_publish'])) {
            $runError = '⚠️ Please review TikTok posting settings and check the confirmation box before publishing.';
        } else {
            $ttOpts = [
                'caption'         => trim((string)($_POST['tt_caption'] ?? '')),
                'privacy_level'   => trim((string)($_POST['tt_privacy_level'] ?? 'SELF_ONLY')),
                'post_mode'       => trim((string)($_POST['tt_post_mode'] ?? 'direct')),
                'disable_comment' => empty($_POST['tt_allow_comment']),
                'disable_duet'    => empty($_POST['tt_allow_duet']),
                'disable_stitch'  => empty($_POST['tt_allow_stitch']),
            ];
            $ttOnlyRes = publish_reel_tiktok_only($rid, $ttOpts);
            if (!empty($ttOnlyRes['ok'])) {
                $runNotice = $ttOnlyRes['message'];
            } else {
                $runError = $ttOnlyRes['message'];
            }
        }
    } elseif ($action === 'requeue_reel') {
        $rid = (int)($_POST['reel_id'] ?? 0);
        if ($rid > 0) {
            db()->prepare("UPDATE social_reels_queue SET status = 'queued', fb_video_id = '', ig_media_id = '', li_post_id = '', tt_publish_id = '', last_error = '' WHERE id = ?")->execute([$rid]);
            $runNotice = '🔄 Reel dobara Queue mein daal di gayi!';
        }
    } elseif ($action === 'delete_reel') {
        $rid = (int)($_POST['reel_id'] ?? 0);
        if ($rid > 0) {
            db()->prepare("DELETE FROM social_reels_queue WHERE id = ?")->execute([$rid]);
            $runNotice = '🗑️ Reel queue se delete kar di gayi.';
        }
    } elseif ($action === 'publish_fb_post') {
        $postMessage = trim((string)($_POST['post_message'] ?? ''));
        if (empty($fbPageId) || empty($fbPageToken)) {
            $runError = 'Facebook Page ID aur Page Access Token pehle "⚙️ Key & Social Settings" mein save karein.';
        } elseif (empty($postMessage)) {
            $runError = 'Post content khali hai.';
        } else {
            $ch = curl_init("https://graph.facebook.com/v20.0/" . urlencode($fbPageId) . "/feed");
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query(['message' => $postMessage, 'access_token' => $fbPageToken]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            $fbRes = curl_exec($ch);
            $fbCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $fbJson = json_decode((string)$fbRes, true);
            if ($fbCode === 200 && !empty($fbJson['id'])) {
                $runNotice = '🎉 Facebook Page par post live publish ho gayi! Post ID: ' . $fbJson['id'];
            } else {
                $runError = 'Facebook Publish Error: ' . ($fbJson['error']['message'] ?? "HTTP $fbCode");
            }
            $resultText = $postMessage;
            $resultSource = 'Published / Drafted Content';
        }
    } elseif ($action === 'publish_fb_photo') {
        $posterDataUrl = trim((string)($_POST['poster_data_url'] ?? ''));
        $postCaption   = trim((string)($_POST['post_caption'] ?? ''));
        if (empty($fbPageId) || empty($fbPageToken)) {
            $runError = 'Facebook Page ID aur Page Access Token pehle "⚙️ Key & Social Settings" mein save karein.';
        } elseif (!preg_match('/^data:image\/(png|jpeg|jpg);base64,/', $posterDataUrl)) {
            $runError = 'Valid poster image generate nahi hui.';
        } else {
            $rawB64 = preg_replace('/^data:image\/\w+;base64,/', '', $posterDataUrl);
            $imgBytes = base64_decode($rawB64);
            $tmpPath = sys_get_temp_dir() . '/softnexa_poster_' . time() . '.png';
            if ($imgBytes && @file_put_contents($tmpPath, $imgBytes)) {
                $ch = curl_init("https://graph.facebook.com/v20.0/" . urlencode($fbPageId) . "/photos");
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => [
                        'caption'      => $postCaption,
                        'access_token' => $fbPageToken,
                        'source'       => new CURLFile($tmpPath, 'image/png', 'softnexa-poster.png')
                    ],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 25,
                    CURLOPT_SSL_VERIFYPEER => false
                ]);
                $fbRes = curl_exec($ch);
                $fbCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                @unlink($tmpPath);
                $fbJson = json_decode((string)$fbRes, true);
                if ($fbCode === 200 && !empty($fbJson['id'])) {
                    $runNotice = '🎉 SoftNexa HD Poster + Caption aapke Facebook Page par live publish ho gaya! Photo ID: ' . $fbJson['id'];
                } else {
                    $runError = 'Facebook Photo Publish Error: ' . ($fbJson['error']['message'] ?? "HTTP $fbCode");
                }
            } else {
                $runError = 'Temporary poster file create nahi ho saki.';
            }
            if (!empty($postCaption)) {
                $resultText = $postCaption;
                $resultSource = 'Facebook Photo Post';
            }
        }
    } elseif ($action === 'send_wa_deliverable') {
        $sendPhone = preg_replace('/[^0-9]/', '', (string)($_POST['target_phone'] ?? ''));
        $sendBody  = trim((string)($_POST['wa_message'] ?? ''));
        if (strlen($sendPhone) >= 10 && !empty($sendBody)) {
            $waRes = send_meta_whatsapp_message($sendPhone, mb_substr($sendBody, 0, 3800));
            if (!empty($waRes['ok'])) {
                $runNotice = "✅ Reply directly delivered to client (+{$sendPhone}) via WhatsApp Cloud API!";
            } else {
                $runError = 'WhatsApp Cloud API Error: ' . json_encode($waRes['response'] ?? $waRes['error'] ?? 'Unknown error');
            }
            $resultText = $sendBody;
            $resultSource = 'Sent to +' . $sendPhone;
        } else {
            $runError = 'Valid target phone number required to send directly.';
        }
    } elseif ($action === 'send_email_deliverable') {
        $toEmail = trim((string)($_POST['target_email'] ?? ''));
        $toName  = trim((string)($_POST['target_name'] ?? 'Partner'));
        $bodyTxt = trim((string)($_POST['email_message'] ?? ''));
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            $runError = 'Valid email address required to dispatch directly.';
        } elseif (empty($bodyTxt)) {
            $runError = 'Email body is empty.';
        } else {
            $subj = "SoftNexa Proposal & Strategy for " . ($toName ?: 'Your Business');
            $hdrs = "From: SoftNexa Solutions <" . MAIL_FROM . ">\r\nReply-To: " . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
            if (@mail($toEmail, $subj, $bodyTxt . "\n\n---\nSoftNexa Solutions | +92 335 5556290 | https://softnexasolution.com", $hdrs)) {
                $runNotice = "✅ AI Deliverable successfully emailed to {$toEmail}!";
            } else {
                $runError = "Email server error sending to {$toEmail}.";
            }
            $resultText = $bodyTxt;
            $resultSource = 'Emailed to ' . $toEmail;
        }
    } elseif ($action === 'test_gemini') {
        $discovery = discover_gemini_models($geminiKey);
        if (!empty($discovery['models'])) {
            $runNotice = '✅ Google Gemini Connected! Available models: ' . implode(', ', array_slice($discovery['models'], 0, 5));
        } else {
            $runError = 'Google API Check: ' . ($discovery['error'] ?: 'No compatible models found for this key.');
        }
    } elseif ($action === 'run_agent') {
        $selectedAgentId = $_POST['agent_id'] ?? 'closer';
        $userPrompt      = trim($_POST['prompt'] ?? '');
        $langPreference  = $_POST['lang'] ?? 'ro';
        
        if (isset($AGENTS[$selectedAgentId])) {
            $activeAgentId = $selectedAgentId;
            $currAgent     = $AGENTS[$activeAgentId];
        }

        if (empty($userPrompt)) {
            $runError = 'Please enter project details or a client question for the agent to analyze.';
        } else {
            // Build full agent prompt
            $langInstruction = "Provide the entire response in natural, fluent, professional Pakistani Roman Urdu.";
            if ($langPreference === 'en') {
                $langInstruction = "Provide the entire response in clear, executive, high-level English.";
            } elseif ($langPreference === 'ur') {
                $langInstruction = "Provide the entire response in formal, polished Urdu script.";
            }

            $fullSystemPrompt = $currAgent['system'] . "\n\nCRITICAL LANGUAGE INSTRUCTION: " . $langInstruction;

            $payload = json_encode([
                'contents' => [
                    ['role' => 'user', 'parts' => [['text' => $fullSystemPrompt]]],
                    ['role' => 'model', 'parts' => [['text' => "Understood. I am initialized as " . $currAgent['title'] . ". I will follow all rules and output high-converting deliverables."]]],
                    ['role' => 'user', 'parts' => [['text' => $userPrompt]]]
                ],
                'generationConfig' => [
                    'temperature'     => 0.7,
                    'maxOutputTokens' => 1500
                ]
            ]);

            $callSucceeded = false;
            $lastErrMsg = '';
            $cleanKey = trim($geminiKey);

            if (!empty($cleanKey)) {
                // Dynamically discover what models this key supports
                $discoveredInfo = discover_gemini_models($cleanKey);
                $candidateModels = $discoveredInfo['models'];
                
                // If discovery was empty or had error, still try modern endpoints
                if (empty($candidateModels)) {
                    $candidateModels = [
                        'v1beta/models/gemini-2.0-flash',
                        'v1/models/gemini-1.5-flash',
                        'v1beta/models/gemini-1.5-flash',
                        'v1beta/models/gemini-1.5-pro'
                    ];
                    $lastErrMsg = $discoveredInfo['error'] ?: 'No models returned';
                }

                foreach ($candidateModels as $modelEndpoint) {
                    try {
                        $url = "https://generativelanguage.googleapis.com/{$modelEndpoint}:generateContent?key=" . urlencode($cleanKey);
                        $ch = curl_init($url);
                        curl_setopt_array($ch, [
                            CURLOPT_POST           => true,
                            CURLOPT_POSTFIELDS     => $payload,
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_TIMEOUT        => 20,
                            CURLOPT_SSL_VERIFYPEER => false,
                            CURLOPT_SSL_VERIFYHOST => false,
                            CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
                        ]);

                        $res = curl_exec($ch);
                        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);

                        if ($httpCode === 200 && $res) {
                            $json = json_decode($res, true);
                            $parsedText = trim($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
                            if (!empty($parsedText)) {
                                $resultText = $parsedText;
                                $resultSource = 'Google Gemini AI (' . $modelEndpoint . ')';
                                $callSucceeded = true;
                                break; // Stop on first successful model
                            }
                        } else {
                            $jsonErr = json_decode($res, true);
                            $lastErrMsg = $jsonErr['error']['message'] ?? "HTTP $httpCode";
                        }
                    } catch (Exception $e) {
                        $lastErrMsg = $e->getMessage();
                    }
                }
            } else {
                $lastErrMsg = 'API key not configured';
            }

            // ZERO FAILURE GUARANTEE: If Gemini fails, generate via Native Framework immediately!
            if (!$callSucceeded || empty($resultText)) {
                $resultText = generate_native_agency_deliverable($activeAgentId, $userPrompt, $langPreference);
                $resultSource = 'SoftNexa Agency Framework';
                if (!empty($lastErrMsg)) {
                    $runNotice = "Deliverable generated seamlessly via SoftNexa Built-In Agency Intelligence. (Google Gemini Note: " . htmlspecialchars($lastErrMsg) . ")";
                }
            }

            // Save run in database
            try {
                $ins = $pdo->prepare("INSERT INTO agency_agent_runs (agent_id, agent_title, language, prompt, output) VALUES (?, ?, ?, ?, ?)");
                $ins->execute([$activeAgentId, $currAgent['title'], $langPreference, $userPrompt, $resultText]);
            } catch (Exception $e) {}
        }
    }
}

// Fetch recent agent runs
try {
    $st = $pdo->query("SELECT * FROM agency_agent_runs ORDER BY id DESC LIMIT 10");
    $historyList = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Unified Live Automation Queues (Lead Scout + CRM Leads + Client Briefs + WhatsApp AI Bot)
$hubScraped = [];
$hubLeads   = [];
$hubBriefs  = [];
$hubWaChats = [];

try {
    $hubScraped = $pdo->query("SELECT id, source_type, city, name, company, phone, email, website, address FROM scraped_leads ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

try {
    $hubLeads = $pdo->query("SELECT id, name, company, email, phone, service, industry, message, status, created_at FROM leads ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

try {
    $hubBriefs = $pdo->query("SELECT id, name, company, email, phone, city, project_type, features, budget, timeline, goal, status, created_at FROM briefs ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

try {
    $hubWaChats = $pdo->query("SELECT id, phone, name, message, created_at FROM wa_messages WHERE direction = 'in' ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

admin_head('agency_agents.php', 'Agency Agents Squad · ' . ADMIN_TITLE);
?>

<style>
.squad-hero {
  background: linear-gradient(135deg, rgba(110,75,255,.08) 0%, rgba(2,132,199,.06) 100%);
  border: 1px solid var(--line);
  border-radius: var(--r);
  padding: 22px 26px;
  margin-bottom: 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px;
}
.agent-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 14px;
  margin-bottom: 24px;
}
.agent-card {
  background: var(--panel);
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 16px;
  text-decoration: none;
  color: inherit;
  transition: all .18s ease;
  display: flex;
  flex-direction: column;
  position: relative;
  cursor: pointer;
}
.agent-card:hover {
  transform: translateY(-2px);
  border-color: var(--iris);
  box-shadow: 0 8px 24px -10px rgba(110,75,255,.2);
}
.agent-card.active {
  border-color: var(--iris);
  background: linear-gradient(180deg, var(--panel) 0%, rgba(110,75,255,.04) 100%);
  box-shadow: 0 0 0 2px var(--iris);
}
.agent-icon {
  font-size: 1.8rem;
  margin-bottom: 8px;
}
.agent-name {
  font-family: "Bricolage Grotesque", sans-serif;
  font-weight: 700;
  font-size: 1.05rem;
  margin-bottom: 4px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.agent-desc {
  font-size: .82rem;
  color: var(--mut);
  line-height: 1.4;
  margin-bottom: 12px;
  flex: 1;
}
.quick-pill {
  background: var(--panel2);
  border: 1px solid var(--line2);
  color: var(--ink);
  font-size: .78rem;
  padding: 6px 12px;
  border-radius: 8px;
  cursor: pointer;
  text-align: left;
  line-height: 1.35;
  transition: all .15s ease;
  width: 100%;
}
.quick-pill:hover {
  background: rgba(110,75,255,.1);
  border-color: var(--iris);
  color: var(--iris);
}
.workspace-grid {
  display: grid;
  grid-template-columns: 1.1fr .9fr;
  gap: 20px;
}
.visual-studio-grid {
  display: grid;
  grid-template-columns: 1.1fr .9fr;
  gap: 22px;
  align-items: start;
}
@media(max-width:960px){
  .workspace-grid, .visual-studio-grid { grid-template-columns: 1fr !important; gap: 14px; }
  .squad-hero { padding: 14px 16px; }
  .agent-grid { grid-template-columns: 1fr !important; gap: 10px; }
  .hub-tab-panel { grid-template-columns: 1fr !important; }
  .output-box { padding: 14px; font-size: .86rem; }
}
.output-box {
  background: #090818;
  color: #F8FAFC;
  border-radius: 14px;
  padding: 22px;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  font-size: .92rem;
  line-height: 1.65;
  white-space: pre-wrap;
  word-break: break-word;
  max-height: 600px;
  overflow-y: auto;
  border: 1px solid rgba(110,75,255,.3);
  box-shadow: inset 0 2px 10px rgba(0,0,0,.5);
}
</style>

<!-- Top Hero Banner -->
<div class="squad-hero">
  <div>
    <h1 style="margin:0 0 6px;font-family:'Bricolage Grotesque',sans-serif;font-size:1.6rem;display:flex;align-items:center;gap:10px">
      <span>⚡</span> <span>SoftNexa AI Agency Squad</span>
    </h1>
    <span style="color:var(--mut);font-size:.88rem">
      Autonomous Sales Closers, Technical Proposal Architects & Outreach Specialists — Inspired by <code>msitarzewski/agency-agents</code>.
    </span>
  </div>
  <div style="display:flex;gap:10px;align-items:center">
    <button type="button" class="btn" onclick="toggleKeySettings()" style="background:rgba(255,255,255,.07);font-size:.82rem">
      ⚙️ Key & Social Settings
    </button>
    <span class="pill s-won" style="font-weight:700">🟢 <?= count($AGENTS) ?> Active Personas</span>
    <a href="https://github.com/msitarzewski/agency-agents" target="_blank" rel="noopener" class="btn" style="background:rgba(255,255,255,.07)">
      Repo Specs ↗
    </a>
  </div>
</div>

<!-- Quick Gemini Key & Facebook Page Publish Settings (Collapsible) -->
<div id="key-panel" class="card" style="display:none;margin-bottom:16px;border:1px solid var(--iris);background:rgba(110,75,255,.04)">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
    <h3 style="margin:0;font-size:1rem;display:flex;align-items:center;gap:6px">
      <span>🔑</span> <span>AI Brain (Gemini) & Facebook Page Auto-Publish Settings</span>
    </h3>
    <button type="button" onclick="toggleKeySettings()" class="btn" style="padding:2px 8px;font-size:.8rem">&times;</button>
  </div>
  <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="save_gemini_key">
    <input type="text" name="gemini_api_key" value="<?= e($geminiKey) ?>" placeholder="AIzaSy... (Get free key from aistudio.google.com)" style="flex:1;min-width:260px;font-family:monospace;font-size:.85rem;padding:8px 12px">
    <button type="submit" class="btn p" style="padding:8px 16px;font-size:.85rem">💾 Save Gemini Key</button>
  </form>
  <form method="post" style="margin-top:10px;display:inline-block">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="test_gemini">
    <button type="submit" class="btn" style="padding:6px 14px;font-size:.8rem;background:rgba(2,132,199,.1);color:var(--cyan);border:1px solid var(--cyan)">
      🧪 Test Key & Check Supported Models
    </button>
  </form>

  <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
  <div style="font-size:.82rem;font-weight:700;margin-bottom:8px">📘 Facebook Page + 📸 Instagram Reels Auto-Publish (Meta Graph API)</div>
  <form method="post" autocomplete="off" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="save_fb_settings">
    <input type="text" name="fb_page_id" autocomplete="off" value="<?= e($fbPageId) ?>" placeholder="Facebook Page ID (use: me)" style="width:220px;font-family:monospace;font-size:.82rem;padding:8px 12px">
    <input type="password" name="fb_page_token" autocomplete="new-password" value="<?= e($fbPageToken) ?>" placeholder="Never-Expiring Page Token (pages_manage_posts + instagram_content_publish)" style="flex:1;min-width:240px;font-family:monospace;font-size:.82rem;padding:8px 12px">
    <button type="submit" class="btn" style="padding:8px 14px;font-size:.82rem;background:#1877F2;color:#fff;border:0">💾 Save FB + IG</button>
  </form>

  <hr style="border:0;border-top:1px solid var(--line);margin:14px 0">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px">
    <div style="font-size:.82rem;font-weight:700">
      💼 LinkedIn Auto-Video Publish (Personal Profile ya Company Page)
      <?php if ($liAccessToken !== ''): ?>
        <span style="margin-left:6px;font-size:.72rem;padding:2px 8px;border-radius:99px;background:rgba(16,185,129,.15);color:#059669">🟢 Connected<?= $liProfileName ? ': ' . e($liProfileName) : '' ?></span>
      <?php endif; ?>
    </div>
    <a href="https://www.linkedin.com/developers/tools/oauth/token-generator" target="_blank" rel="noopener" style="font-size:.76rem;color:#0A66C2;font-weight:700;text-decoration:none">
      🔑 Open LinkedIn 30-Sec Token Generator ↗
    </a>
  </div>
  <form method="post" autocomplete="off" style="display:grid;gap:8px">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
      <input type="text" name="li_author_urn" autocomplete="off" value="<?= e($liAuthorUrn) ?>" placeholder="Blank = Personal Profile (ya Company Page ID e.g. 104829102)" style="width:290px;font-family:monospace;font-size:.8rem;padding:8px 12px">
      <input type="password" name="li_access_token" autocomplete="new-password" value="<?= e($liAccessToken) ?>" placeholder="LinkedIn OAuth Access Token (AQV... — scopes: openid, profile, w_member_social)" style="flex:1;min-width:260px;font-family:monospace;font-size:.8rem;padding:8px 12px">
      <button type="submit" name="action" value="save_li_settings" class="btn" style="padding:8px 14px;font-size:.82rem;background:#0A66C2;color:#fff;border:0;font-weight:700">💾 Save &amp; Verify LinkedIn</button>
    </div>
    <details style="font-size:.77rem;color:var(--mut);margin-top:2px">
      <summary style="cursor:pointer;font-weight:600;color:#0A66C2">Optional: 1-Click Browser OAuth Login (Client ID &amp; Secret)</summary>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:8px;padding:8px;border-radius:8px;background:rgba(10,102,194,.05)">
        <input type="text" name="li_client_id" value="<?= e($liClientId) ?>" placeholder="LinkedIn Client ID" style="width:190px;font-family:monospace;font-size:.78rem;padding:6px 10px">
        <input type="password" name="li_client_secret" autocomplete="new-password" value="<?= e($liClientSecret) ?>" placeholder="LinkedIn Client Secret" style="width:220px;font-family:monospace;font-size:.78rem;padding:6px 10px">
        <button type="submit" name="action" value="start_li_oauth" class="btn sm" style="background:#0A66C2;color:#fff;border:0;padding:6px 12px;font-weight:700">🔗 1-Click Connect LinkedIn</button>
        <span style="font-size:.72rem">Redirect URL: <code style="user-select:all">https://softnexasolution.com/admin/agency_agents.php?li_oauth=callback</code></span>
      </div>
    </details>
  </form>
  <hr style="border:0;border-top:1px dashed var(--line);margin:14px 0">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px">
    <div style="font-size:.82rem;font-weight:700">
      🎵 TikTok Auto-Video Publish (<a href="https://www.tiktok.com/@<?= e($ttHandle) ?>?lang=en" target="_blank" rel="noopener" style="color:var(--ink);text-decoration:underline">@<?= e($ttHandle) ?> ↗</a>)
      <?php if ($ttAccessToken !== ''): ?>
        <span style="margin-left:6px;font-size:.72rem;padding:2px 8px;border-radius:99px;background:rgba(16,185,129,.15);color:#059669">🟢 Connected: @<?= e($ttHandle) ?></span>
      <?php else: ?>
        <span style="margin-left:6px;font-size:.72rem;padding:2px 8px;border-radius:99px;background:rgba(245,158,11,.15);color:#d97706">⏳ Connect TikTok API Key</span>
      <?php endif; ?>
    </div>
    <a href="https://developers.tiktok.com/apps/" target="_blank" rel="noopener" style="font-size:.76rem;color:#0E0C24;font-weight:700;text-decoration:none">
      🔑 Open TikTok Developer Portal ↗
    </a>
  </div>
  <form method="post" autocomplete="off" style="display:grid;gap:8px">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
      <input type="text" name="tt_handle" value="<?= e($ttHandle) ?>" placeholder="softnexasolution" style="width:170px;font-family:monospace;font-size:.8rem;padding:8px 12px">
      <input type="password" name="tt_access_token" autocomplete="new-password" value="<?= e($ttAccessToken) ?>" placeholder="TikTok OAuth Access Token (act... — scopes: video.publish, video.upload)" style="flex:1;min-width:240px;font-family:monospace;font-size:.8rem;padding:8px 12px">
      <select name="tt_privacy_level" style="width:175px;font-size:.8rem;padding:8px 10px">
        <option value="PUBLIC_TO_EVERYONE" <?= $ttPrivacy==='PUBLIC_TO_EVERYONE'?'selected':'' ?>>🌍 Public (Everyone)</option>
        <option value="SELF_ONLY" <?= $ttPrivacy==='SELF_ONLY'?'selected':'' ?>>🔒 Private / Draft Test</option>
      </select>
      <button type="submit" name="action" value="save_tt_settings" class="btn" style="padding:8px 14px;font-size:.82rem;background:#0E0C24;color:#fff;border:0;font-weight:700">💾 Save TikTok</button>
    </div>
    <details style="font-size:.77rem;color:var(--mut);margin-top:2px" open>
      <summary style="cursor:pointer;font-weight:600;color:#0E0C24">1-Click TikTok OAuth Login (Client Key &amp; Client Secret)</summary>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:8px;padding:8px;border-radius:8px;background:rgba(14,12,36,.05)">
        <input type="text" name="tt_client_key" value="<?= e($ttClientKey) ?>" placeholder="TikTok Client Key" style="width:190px;font-family:monospace;font-size:.78rem;padding:6px 10px">
        <input type="password" name="tt_client_secret" autocomplete="new-password" value="<?= e($ttClientSecret) ?>" placeholder="TikTok Client Secret" style="width:210px;font-family:monospace;font-size:.78rem;padding:6px 10px">
        <input type="password" name="tt_refresh_token" autocomplete="new-password" value="<?= e($ttRefreshToken) ?>" placeholder="Refresh Token (auto-saved)" style="width:185px;font-family:monospace;font-size:.78rem;padding:6px 10px">
        <button type="submit" name="action" value="start_tt_oauth" class="btn sm" style="background:#0E0C24;color:#fff;border:0;padding:6px 12px;font-weight:700">🔗 1-Click Connect TikTok</button>
        <span style="font-size:.72rem">Redirect URI: <code style="user-select:all">https://softnexasolution.com/admin/tiktok_callback.php</code></span>
      </div>
    </details>
  </form>
</div>

<?php
$reelsQueue = [];
try {
    $reelsQueue = db()->query("SELECT * FROM social_reels_queue ORDER BY FIELD(status,'queued','failed','posted'), CASE WHEN status='queued' THEN id ELSE -id END ASC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
$autoReelsOn   = (setting('auto_reels_enabled', '1') === '1');
$autoReelsLoop = (setting('auto_reels_loop', '1') === '1');
$reelSlot1     = setting('auto_reels_slot1', '12:00');
$reelSlot2     = setting('auto_reels_slot2', '18:00');
$lastReelRun   = setting('auto_reels_last_run', 'Not run yet');
$lastCronPing  = setting('auto_reels_last_cron_ping', 'No cron ping yet');
$liTargetBadge = 'LinkedIn Ready';
if ($liAccessToken !== '') {
    if ($liAuthorUrn !== '' && (preg_match('/^\d+$/', $liAuthorUrn) || stripos($liAuthorUrn, 'organization:') !== false)) {
        $liTargetBadge = 'LinkedIn: Company Page';
    } elseif ($liProfileName !== '') {
        $liTargetBadge = 'LinkedIn: ' . $liProfileName . ' (Personal)';
    }
}
?>

<?php
$wdReportJson = setting('seo_watchdog_last_report', '');
$wdReport = $wdReportJson ? json_decode($wdReportJson, true) : null;
$wdScore  = (int)setting('seo_watchdog_last_score', '0');
$wdLast   = setting('seo_watchdog_last_run', 'Not run yet');
?>

<!-- DAILY SEO + AEO + GEO + SITE HEALTH WATCHDOG AGENT -->
<div class="card" style="margin-bottom:20px;border:1.5px solid rgba(16,185,129,.35);background:linear-gradient(135deg,rgba(16,185,129,.04) 0%,rgba(2,132,199,.04) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
    <div>
      <h2 style="margin:0;font-size:1.06rem;display:flex;align-items:center;gap:8px">
        <span>🛡️</span> <span>Daily SEO + AEO + GEO + Pixel Watchdog Agent</span>
        <?php if ($wdReport): ?>
          <span style="font-size:.74rem;padding:2px 9px;border-radius:99px;font-weight:700;background:<?= $wdScore >= 95 ? 'rgba(16,185,129,.15);color:#059669' : 'rgba(225,29,72,.15);color:#e11d48' ?>">
            Score: <?= $wdScore ?>/100
          </span>
        <?php endif; ?>
      </h2>
      <span style="font-size:.79rem;color:var(--mut)">Har roz khud saare <b>12 URLs (Homepage, Clean Routes, 6 SEO/GEO Pages, Sitemap, Robots, llms.txt)</b>, <b>JSON-LD Schema (AEO)</b>, <b>UTF-8</b>, <b>Meta Pixel</b> aur <b>WhatsApp AI Bot</b> check karta hai — koi masla ho to foran WhatsApp + Email alert bhejta hai! | Last Audit: <b><?= e($wdLast) ?></b></span>
    </div>
    <form method="post" style="margin:0">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <input type="hidden" name="action" value="run_seo_watchdog_now">
      <button type="submit" class="btn sm" style="background:linear-gradient(135deg,#059669,#0284c7);color:#fff;border:0;padding:7px 14px;font-weight:700">🔍 Run Full Live SEO/AEO/GEO Audit Now</button>
    </form>
  </div>
  <div style="font-size:.75rem;color:var(--mut);padding:7px 10px;border-radius:8px;background:rgba(15,23,42,.04);margin-bottom:<?= !empty($wdReport['checks']) ? '10px' : '0' ?>">
    ⏰ <b>Hostinger Daily Watchdog Cron URL:</b> <code style="user-select:all;color:#059669">https://softnexasolution.com/api/cron_seo_watchdog.php?key=softnexa_seo_2026</code>
  </div>
  <?php if (!empty($wdReport['checks'])): ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px">
    <?php foreach ($wdReport['checks'] as $ck): ?>
      <div style="padding:7px 10px;border-radius:8px;border:1px solid <?= !empty($ck['ok']) ? 'rgba(16,185,129,.3)' : 'rgba(225,29,72,.4)' ?>;background:rgba(255,255,255,.7);font-size:.76rem">
        <div style="font-weight:700;display:flex;justify-content:space-between;gap:6px">
          <span><?= !empty($ck['ok']) ? '✅' : '⚠️' ?> <?= e($ck['label']) ?></span>
          <span style="color:var(--mut);font-weight:500"><?= (int)$ck['http'] ?> · <?= (int)$ck['ms'] ?>ms</span>
        </div>
        <?php if (!empty($ck['issues'])): ?>
          <div style="color:#e11d48;margin-top:3px"><?= e(implode(', ', $ck['issues'])) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php
init_blog_tables();
$autoBlogOn   = (setting('auto_blog_enabled', '1') === '1');
$lastBlogRun  = setting('auto_blog_last_run', 'Not run yet');
$blogRows     = [];
$totalBlogs   = 0;
try {
    $totalBlogs = (int)db()->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'")->fetchColumn();
    $blogRows   = db()->query("SELECT id, slug, title, primary_keyword, category, views, published_at FROM blog_posts ORDER BY id DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!-- DAILY AUTONOMOUS AI SEO + AEO BLOG AGENT -->
<div class="card" style="margin-bottom:20px;border:1.5px solid rgba(110,75,255,.35);background:linear-gradient(135deg,rgba(110,75,255,.04) 0%,rgba(2,132,199,.04) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
    <div>
      <h2 style="margin:0;font-size:1.06rem;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <span>✍️</span> <span>Daily AI SEO + AEO Blog Auto-Publisher</span>
        <span style="font-size:.74rem;padding:2px 9px;border-radius:99px;font-weight:700;background:<?= $autoBlogOn ? 'rgba(16,185,129,.15);color:#059669' : 'rgba(225,29,72,.15);color:#e11d48' ?>">
          <?= $autoBlogOn ? ('🟢 Auto Daily ON · ' . $totalBlogs . ' Live Posts') : '⏸️ Paused' ?>
        </span>
      </h2>
      <span style="font-size:.79rem;color:var(--mut)">Har roz trending Pakistan + UAE + UK + USA software/AI keywords par <b>1,000+ word SEO + FAQPage Schema blog post</b> khud likh kar <a href="/blog" target="_blank" style="color:var(--iris);font-weight:700">/blog</a> par publish karta hai! | Last Post: <b><?= e($lastBlogRun) ?></b></span>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <form method="post" style="margin:0;display:inline-flex;align-items:center;gap:6px">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="action" value="save_auto_blog_settings">
        <label style="font-size:.78rem;font-weight:600;display:inline-flex;align-items:center;gap:4px;cursor:pointer">
          <input type="checkbox" name="auto_blog_enabled" <?= $autoBlogOn ? 'checked' : '' ?>> Daily Auto ON
        </label>
        <button type="submit" class="btn sm" style="padding:5px 10px;font-size:.75rem">Save</button>
      </form>
      <a href="/blog" target="_blank" class="btn sm" style="padding:6px 12px;font-size:.76rem;text-decoration:none">🌐 View Live Blog ↗</a>
      <a href="/blog-sitemap.xml" target="_blank" class="btn sm" style="padding:6px 12px;font-size:.76rem;text-decoration:none">🗺️ Blog Sitemap</a>
    </div>
  </div>

  <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="run_auto_blog_now">
    <input type="text" name="blog_custom_topic" placeholder="Optional custom trending keyword/topic (blank = agent auto-picks trending topic)" style="flex:1;min-width:240px;padding:8px 12px;border-radius:10px;border:1px solid var(--line);font-size:.82rem">
    <button type="submit" class="btn sm" style="background:linear-gradient(135deg,#6E4BFF,#0284C7);color:#fff;border:0;padding:8px 16px;font-weight:700">✍️ Write &amp; Publish SEO Blog Now</button>
  </form>

  <div style="font-size:.75rem;color:var(--mut);padding:7px 10px;border-radius:8px;background:rgba(15,23,42,.04);margin-bottom:<?= !empty($blogRows) ? '10px' : '0' ?>">
    ⏰ <b>Hostinger Daily Blog Cron URL:</b> <code style="user-select:all;color:var(--iris)">https://softnexasolution.com/api/cron_auto_blog.php?key=softnexa_blog_2026</code>
    <span style="margin-left:8px">(Also auto-triggered daily by <code>api/seo_cron.php</code>!)</span>
  </div>

  <?php if (!empty($blogRows)): ?>
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:8px">
    <?php foreach ($blogRows as $br): ?>
      <div style="padding:9px 11px;border-radius:10px;border:1px solid var(--line);background:rgba(255,255,255,.78);display:flex;flex-direction:column;gap:5px;font-size:.78rem">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px">
          <span style="font-size:.68rem;font-weight:700;padding:2px 7px;border-radius:99px;background:rgba(110,75,255,.1);color:var(--iris)"><?= e($br['category']) ?></span>
          <span style="color:var(--mut);font-size:.7rem"><?= date('M j, Y', strtotime($br['published_at'])) ?> · 👁 <?= (int)$br['views'] ?></span>
        </div>
        <a href="/blog/<?= rawurlencode($br['slug']) ?>" target="_blank" style="font-weight:700;color:var(--ink);text-decoration:none;line-height:1.3"><?= e($br['title']) ?> ↗</a>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-top:2px">
          <span style="color:var(--mut);font-size:.7rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">🔑 <?= e($br['primary_keyword']) ?></span>
          <form method="post" style="margin:0" onsubmit="return confirm('Delete this blog post?')">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="delete_blog_post">
            <input type="hidden" name="blog_id" value="<?= (int)$br['id'] ?>">
            <button type="submit" style="background:none;border:0;color:#e11d48;font-size:.72rem;cursor:pointer;font-weight:700">Delete</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- ⭐ GOOGLE BUSINESS PROFILE REVIEW REPLY AI AGENT -->
<div class="card" id="gbp-review-agent" style="margin-bottom:20px;border:1.5px solid rgba(245,158,11,.4);background:linear-gradient(135deg,rgba(245,158,11,.05) 0%,rgba(110,75,255,.04) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
    <div>
      <h2 style="margin:0;font-size:1.06rem;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <span>⭐</span> <span>Google Business Profile Review Reply AI Agent</span>
        <span style="font-size:.74rem;padding:2px 9px;border-radius:99px;font-weight:700;background:rgba(245,158,11,.16);color:#b45309">Local SEO Boost</span>
      </h2>
      <span style="font-size:.79rem;color:var(--mut)">Koi bhi Google Review paste karein — AI 2 second mein warm, <b>Local-SEO-optimized owner reply</b> (Karachi, Custom Software, WhatsApp AI Bot keywords ke sath) tayyar kar dega!</span>
    </div>
    <a href="https://business.google.com/" target="_blank" rel="noopener" class="btn sm" style="padding:6px 12px;font-size:.76rem;text-decoration:none">📍 Open Google Profile ↗</a>
  </div>
  <form method="post" style="display:grid;grid-template-columns:1fr 120px 2fr auto;gap:8px;align-items:end;margin-bottom:<?= !empty($gbpGeneratedReply) ? '10px' : '0' ?>">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="generate_gbp_review_reply">
    <div>
      <label style="display:block;font-size:.72rem;font-weight:700;margin-bottom:3px">Reviewer Name</label>
      <input type="text" name="gbp_reviewer_name" value="<?= e($_POST['gbp_reviewer_name'] ?? '') ?>" placeholder="e.g. Ali Khan" style="width:100%;padding:7px 10px;border-radius:8px;border:1px solid var(--line);font-size:.82rem">
    </div>
    <div>
      <label style="display:block;font-size:.72rem;font-weight:700;margin-bottom:3px">Stars</label>
      <select name="gbp_stars" style="width:100%;padding:7px 8px;border-radius:8px;border:1px solid var(--line);font-size:.82rem">
        <option value="5" <?= (($_POST['gbp_stars'] ?? '5') == '5') ? 'selected' : '' ?>>⭐⭐⭐⭐⭐ 5</option>
        <option value="4" <?= (($_POST['gbp_stars'] ?? '') == '4') ? 'selected' : '' ?>>⭐⭐⭐⭐ 4</option>
        <option value="3" <?= (($_POST['gbp_stars'] ?? '') == '3') ? 'selected' : '' ?>>⭐⭐⭐ 3</option>
        <option value="2" <?= (($_POST['gbp_stars'] ?? '') == '2') ? 'selected' : '' ?>>⭐⭐ 2</option>
        <option value="1" <?= (($_POST['gbp_stars'] ?? '') == '1') ? 'selected' : '' ?>>⭐ 1</option>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:.72rem;font-weight:700;margin-bottom:3px">Google Review Text (optional for star-only)</label>
      <input type="text" name="gbp_review_text" value="<?= e($_POST['gbp_review_text'] ?? '') ?>" placeholder="Client ka Google review yahan paste karein..." style="width:100%;padding:7px 10px;border-radius:8px;border:1px solid var(--line);font-size:.82rem">
    </div>
    <button type="submit" class="btn sm" style="background:linear-gradient(135deg,#d97706,#6E4BFF);color:#fff;border:0;padding:8px 14px;font-weight:700;white-space:nowrap">✨ Draft Reply</button>
  </form>
  <?php if (!empty($gbpGeneratedReply)): ?>
  <div style="padding:10px 12px;border-radius:10px;background:rgba(255,255,255,.85);border:1px solid rgba(245,158,11,.4)">
    <textarea id="gbp-reply-out" rows="3" style="width:100%;border:0;background:transparent;font-family:inherit;font-size:.84rem;line-height:1.45;resize:vertical"><?= e($gbpGeneratedReply) ?></textarea>
    <div style="display:flex;justify-content:flex-end;margin-top:6px">
      <button type="button" class="btn sm" style="background:#059669;color:#fff;border:0;padding:6px 14px;font-weight:700" onclick="navigator.clipboard.writeText(document.getElementById('gbp-reply-out').value);this.textContent='✅ Copied! Paste on Google'">📋 Copy Owner Reply</button>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- DAILY AUTO-VIDEO & REELS ENGINE (FACEBOOK + INSTAGRAM + LINKEDIN) -->
<div class="card" style="margin-bottom:20px;border:1.5px solid rgba(10,102,194,.35);background:linear-gradient(135deg,rgba(24,119,242,.04) 0%,rgba(225,48,108,.04) 50%,rgba(10,102,194,.05) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
    <div>
      <h2 style="margin:0;font-size:1.08rem;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <span>🎬</span> <span>Daily Auto-Video Engine (Facebook + Instagram + LinkedIn)</span>
        <button type="button" onclick="document.getElementById('key-panel').style.display='block';document.getElementById('key-panel').scrollIntoView({behavior:'smooth'});" style="cursor:pointer;border:0;font-size:.71rem;padding:2px 8px;border-radius:99px;font-weight:700;background:<?= $fbPageToken !== '' ? 'rgba(16,185,129,.15);color:#059669' : 'rgba(245,158,11,.16);color:#b45309' ?>">
          <?= $fbPageToken !== '' ? '🟢 FB + IG Ready' : '⚙️ Connect FB + IG' ?>
        </button>
        <button type="button" onclick="document.getElementById('key-panel').style.display='block';document.getElementById('key-panel').scrollIntoView({behavior:'smooth'});" style="cursor:pointer;border:0;font-size:.71rem;padding:2px 8px;border-radius:99px;font-weight:700;background:<?= $liAccessToken !== '' ? 'rgba(10,102,194,.15);color:#0A66C2' : 'rgba(245,158,11,.16);color:#b45309' ?>">
          <?= $liAccessToken !== '' ? ('🟢 ' . e($liTargetBadge)) : '⚙️ Connect LinkedIn' ?>
        </button>
      </h2>
      <span style="font-size:.8rem;color:var(--mut)">10–20 second ki MP4 videos queue mein daal dein — server khud rozana <b><?= e($reelSlot1) ?><?= $reelSlot2 !== '' ? (' &amp; ' . e($reelSlot2)) : '' ?> PKT</b> par (desktop PC off hone par bhi!) <b>Facebook + Instagram + LinkedIn</b> teeno par publish karega! | Last Run: <b><?= e($lastReelRun) ?></b> | Cron Ping: <b><?= e($lastCronPing) ?></b></span>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <form method="post" style="display:inline-flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="action" value="save_reels_settings">
        <label style="font-size:.76rem;display:inline-flex;align-items:center;gap:4px;cursor:pointer">
          <input type="checkbox" name="auto_reels_enabled" <?= $autoReelsOn ? 'checked' : '' ?>> Auto ON
        </label>
        <label style="font-size:.76rem;display:inline-flex;align-items:center;gap:4px;cursor:pointer">
          <input type="checkbox" name="auto_reels_loop" <?= $autoReelsLoop ? 'checked' : '' ?>> Loop
        </label>
        <label style="font-size:.74rem;display:inline-flex;align-items:center;gap:3px;color:var(--mut)">
          ⏰1:<input type="time" name="auto_reels_slot1" value="<?= e($reelSlot1) ?>" style="padding:2px 5px;font-size:.74rem;border-radius:6px;border:1px solid var(--line)">
        </label>
        <label style="font-size:.74rem;display:inline-flex;align-items:center;gap:3px;color:var(--mut)">
          ⏰2:<input type="time" name="auto_reels_slot2" value="<?= e($reelSlot2) ?>" style="padding:2px 5px;font-size:.74rem;border-radius:6px;border:1px solid var(--line)">
        </label>
        <button type="submit" class="btn sm" style="padding:5px 10px;font-size:.76rem">Save</button>
      </form>
      <form method="post" style="margin:0">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="action" value="run_auto_reel_now">
        <button type="submit" class="btn sm" style="background:linear-gradient(135deg,#1877F2,#E1306C,#0A66C2);color:#fff;border:0;padding:7px 14px;font-weight:700">🚀 Publish Next Video Now (FB + IG + LI)</button>
      </form>
      <?php
        $liIsCompanyPage = ($liAccessToken !== '' && $liAuthorUrn !== '' && (preg_match('/^\d+$/', $liAuthorUrn) || stripos($liAuthorUrn, 'organization:') !== false));
        $liPageBackfillLeft = 0;
        if ($liIsCompanyPage) {
            foreach ($reelsQueue as $rqTmp) {
                if (($rqTmp['status'] ?? '') === 'posted' && empty($rqTmp['li_page_post_id'])) $liPageBackfillLeft++;
            }
        }
      ?>
      <?php if ($liIsCompanyPage && $liPageBackfillLeft > 0): ?>
      <form method="post" style="margin:0">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="action" value="run_li_page_backfill_now">
        <button type="submit" class="btn sm" style="background:#0A66C2;color:#fff;border:0;padding:7px 12px;font-weight:700" title="Posts 1 oldest already-posted video to SoftNexa LinkedIn Company Page ONLY (no FB/IG duplicate)">🏢 Post Old Video → LI Page Only (<?= (int)$liPageBackfillLeft ?> left)</button>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <details style="margin-bottom:12px;padding:9px 12px;border-radius:10px;background:rgba(10,102,194,.05);border:1px solid rgba(10,102,194,.2);font-size:.79rem;line-height:1.55">
    <summary style="cursor:pointer;font-weight:700;color:#0A66C2">📖 2-Minute Setup Guide (LinkedIn + Facebook + Instagram Auto-Posting Kaise Chalayein)</summary>
    <div style="margin-top:8px;display:grid;gap:6px;color:var(--ink)">
      <div><b>1️⃣ LinkedIn Connect (2 Mins):</b> <a href="https://www.linkedin.com/developers/apps/new" target="_blank" rel="noopener" style="color:#0A66C2;font-weight:700">linkedin.com/developers/apps/new</a> par free app banayein &rarr; <b>Products</b> tab mein <i>"Share on LinkedIn"</i> aur <i>"Sign In with LinkedIn using OpenID Connect"</i> Request/Enable karein &rarr; phir <a href="https://www.linkedin.com/developers/tools/oauth/token-generator" target="_blank" rel="noopener" style="color:#0A66C2;font-weight:700">OAuth Token Generator</a> khol kar scopes (<code>openid</code>, <code>profile</code>, <code>w_member_social</code>) tick karein aur Access Token copy kar ke upar <b>⚙️ Key &amp; Social Settings</b> mein save kar dein! <i>(Company Page par post karne ke liye "Advertising API / Community Management API" se <code>w_organization_social</code> le kar Company Page ID daal dein).</i></div>
      <div><b>2️⃣ Facebook + Instagram Connect:</b> Apna Never-Expiring Meta Page Token (scopes: <code>pages_manage_posts</code>, <code>pages_show_list</code>, <code>instagram_basic</code>, <code>instagram_content_publish</code>) upar <b>⚙️ Key &amp; Social Settings</b> mein save karein (Instagram Business account aapke FB Page se linked hona chahiye).</div>
      <div><b>3️⃣ Daily Auto-Schedule (Hostinger Cron):</b> Hostinger <b>hPanel &rarr; Advanced &rarr; Cron Jobs &rarr; Type: Custom / Curl</b> mein rozana 1 dafa (maslan dopahar 12:00 PM) neeche diya gaya Cron URL set kar dein — rozana 1 queued 10–20s video khud teeno platforms par post ho jayegi!</div>
    </div>
  </details>

  <form method="post" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;align-items:end;padding:12px;border-radius:10px;background:rgba(255,255,255,.6);border:1px solid var(--line);margin-bottom:12px">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="upload_reel_queue">
    <div>
      <label style="display:block;font-size:.74rem;font-weight:700;margin-bottom:4px">Video Topic / Title *</label>
      <input type="text" name="reel_title" required placeholder="e.g. 24/7 AI WhatsApp Sales Bot Demo" style="width:100%;padding:7px 10px;font-size:.82rem">
    </div>
    <div>
      <label style="display:block;font-size:.74rem;font-weight:700;margin-bottom:4px">Upload 10–20s MP4 Video (9:16)</label>
      <input type="file" name="reel_file" accept=".mp4,.mov,video/mp4" style="width:100%;padding:5px;font-size:.78rem">
    </div>
    <div>
      <label style="display:block;font-size:.74rem;font-weight:700;margin-bottom:4px">Ya Direct MP4 URL (Optional)</label>
      <input type="url" name="reel_video_url" placeholder="https://.../video.mp4" style="width:100%;padding:7px 10px;font-size:.8rem">
    </div>
    <div>
      <label style="display:block;font-size:.74rem;font-weight:700;margin-bottom:4px">Caption (Blank = Gemini AI Auto)</label>
      <input type="text" name="reel_caption" placeholder="Khali chhor dein = FB/IG + LinkedIn AI captions" style="width:100%;padding:7px 10px;font-size:.82rem">
    </div>
    <div>
      <button type="submit" class="btn p" style="width:100%;padding:8px 12px;font-size:.82rem">➕ Add Video to Queue</button>
    </div>
  </form>

  <div style="font-size:.76rem;color:var(--mut);margin-bottom:10px;padding:8px 10px;border-radius:8px;background:rgba(15,23,42,.04);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
    <span>⏰ <b>Hostinger Daily Cron URL:</b> <code style="user-select:all;color:var(--iris)">https://softnexasolution.com/api/cron_auto_reels.php?key=softnexa_reels_2026</code></span>
    <span>Queue: <b><?= count($reelsQueue) ?></b> Videos</span>
  </div>

  <?php if (!empty($reelsQueue)): ?>
  <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:.8rem">
      <thead>
        <tr style="text-align:left;border-bottom:1px solid var(--line);color:var(--mut)">
          <th style="padding:6px">Title</th>
          <th style="padding:6px">Status</th>
          <th style="padding:6px">FB / IG / LinkedIn IDs &amp; Notes</th>
          <th style="padding:6px;text-align:right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($reelsQueue as $rq): ?>
        <tr style="border-bottom:1px solid var(--line)">
          <td style="padding:7px 6px">
            <b><?= e($rq['title']) ?></b><br>
            <a href="<?= e($rq['video_url']) ?>" target="_blank" style="font-size:.73rem;color:var(--cyan)">▶ Preview MP4</a>
          </td>
          <td style="padding:7px 6px">
            <?php if ($rq['status'] === 'posted'): ?>
              <span style="background:rgba(16,185,129,.15);color:#059669;padding:2px 8px;border-radius:99px;font-weight:700;font-size:.72rem">✅ Posted</span>
            <?php elseif ($rq['status'] === 'failed'): ?>
              <span style="background:rgba(225,29,72,.15);color:#e11d48;padding:2px 8px;border-radius:99px;font-weight:700;font-size:.72rem">⚠️ Failed</span>
            <?php else: ?>
              <span style="background:rgba(110,75,255,.15);color:var(--iris);padding:2px 8px;border-radius:99px;font-weight:700;font-size:.72rem">⏳ Queued</span>
            <?php endif; ?>
          </td>
          <td style="padding:7px 6px;font-size:.74rem;color:var(--mut);max-width:360px">
            <?php if (!empty($rq['fb_video_id'])): ?><div>📘 FB: <a href="https://www.facebook.com/<?= rawurlencode($rq['fb_video_id']) ?>" target="_blank" rel="noopener" style="color:#1877F2;text-decoration:underline"><code><?= e($rq['fb_video_id']) ?></code> ↗</a></div><?php endif; ?>
            <?php if (!empty($rq['ig_media_id'])): ?><div>📸 IG: <code><?= e($rq['ig_media_id']) ?></code></div><?php endif; ?>
            <?php if (!empty($rq['li_post_id'])): ?><div>💼 LI: <a href="https://www.linkedin.com/feed/update/<?= rawurlencode($rq['li_post_id']) ?>" target="_blank" rel="noopener" style="color:#0A66C2;text-decoration:underline"><code><?= e($rq['li_post_id']) ?></code> ↗</a></div><?php endif; ?>
            <?php if (!empty($rq['li_page_post_id'])): ?><div>🏢 LI Page: <a href="https://www.linkedin.com/feed/update/<?= rawurlencode($rq['li_page_post_id']) ?>" target="_blank" rel="noopener" style="color:#059669;text-decoration:underline"><code><?= e($rq['li_page_post_id']) ?></code> ↗</a></div><?php endif; ?>
            <?php if (!empty($rq['tt_publish_id'])): ?><div>🎵 TikTok: <a href="https://www.tiktok.com/@<?= e($ttHandle) ?>?lang=en" target="_blank" rel="noopener" style="color:#0E0C24;text-decoration:underline"><code><?= e($rq['tt_publish_id']) ?></code> ↗</a></div><?php endif; ?>
            <?php if (!empty($rq['last_error'])): ?><div style="color:#d97706"><?= e($rq['last_error']) ?></div><?php endif; ?>
          </td>
          <td style="padding:7px 6px;text-align:right;white-space:nowrap">
            <?php if ($rq['status'] === 'queued'): ?>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <input type="hidden" name="action" value="run_auto_reel_now">
                <input type="hidden" name="reel_id" value="<?= (int)$rq['id'] ?>">
                <button type="submit" class="btn sm" style="padding:3px 8px;font-size:.72rem;background:linear-gradient(135deg,#1877F2,#0A66C2);color:#fff;border:0">🚀 Post This</button>
              </form>
            <?php else: ?>
              <?php if (empty($rq['ig_media_id']) && $fbPageToken !== ''): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                  <input type="hidden" name="action" value="publish_ig_only">
                  <input type="hidden" name="reel_id" value="<?= (int)$rq['id'] ?>">
                  <button type="submit" class="btn sm" style="padding:3px 8px;font-size:.72rem;background:#E1306C;color:#fff;border:0">📸 Post IG</button>
                </form>
              <?php endif; ?>
              <?php if ((empty($rq['li_post_id']) || ($liIsCompanyPage && empty($rq['li_page_post_id']))) && $liAccessToken !== ''): ?>
                <form method="post" style="display:inline">
                  <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                  <input type="hidden" name="action" value="publish_li_only">
                  <input type="hidden" name="reel_id" value="<?= (int)$rq['id'] ?>">
                  <button type="submit" class="btn sm" style="padding:3px 8px;font-size:.72rem;background:#0A66C2;color:#fff;border:0"><?= $liIsCompanyPage ? '🏢 Post LI Page' : '💼 Post LI' ?></button>
                </form>
              <?php endif; ?>
              <?php if ($ttAccessToken !== ''): ?>
                <button type="button" class="btn sm" style="padding:3px 8px;font-size:.72rem;background:#0E0C24;color:#fff;border:0"
                  onclick="openTikTokPublishModal(<?= (int)$rq['id'] ?>, <?= htmlspecialchars(json_encode((string)$rq['title']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode((string)($rq['caption'] ?: $rq['title'])), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode((string)$rq['video_url']), ENT_QUOTES, 'UTF-8') ?>)">
                  🎵 <?= empty($rq['tt_publish_id']) ? 'Post TikTok' : 'Re-Post TikTok' ?>
                </button>
              <?php endif; ?>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <input type="hidden" name="action" value="requeue_reel">
                <input type="hidden" name="reel_id" value="<?= (int)$rq['id'] ?>">
                <button type="submit" class="btn sm" style="padding:3px 8px;font-size:.72rem">🔄 Re-Queue</button>
              </form>
            <?php endif; ?>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this Reel from queue?')">
              <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
              <input type="hidden" name="action" value="delete_reel">
              <input type="hidden" name="reel_id" value="<?= (int)$rq['id'] ?>">
              <button type="submit" class="btn sm" style="padding:3px 8px;font-size:.72rem;color:#e11d48">🗑️</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- LINKEDIN AI REPLY DRAFTER (Copy-paste deal closer for LinkedIn DMs) -->
<div id="li-reply-card" class="card" style="margin-bottom:20px;border:1.5px solid rgba(10,102,194,.35);background:linear-gradient(135deg,rgba(10,102,194,.05) 0%,rgba(255,255,255,0) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
    <div>
      <h2 style="margin:0;font-size:1.08rem;display:flex;align-items:center;gap:8px">
        <span>💼</span> <span>LinkedIn AI Reply Drafter (Deal Closer)</span>
      </h2>
      <span style="font-size:.8rem;color:var(--mut)">Client ka LinkedIn message yahan paste karein — AI foran deal-closing reply likh dega. Aap usay copy kar ke LinkedIn par khud bhej dein (account 100% safe).</span>
    </div>
    <a href="https://www.linkedin.com/messaging/" target="_blank" rel="noopener" class="btn sm" style="background:#0A66C2;color:#fff;border:0;padding:6px 12px;font-weight:700;text-decoration:none">Open LinkedIn Messages ↗</a>
  </div>
  <form method="post" action="#li-reply-card" style="display:grid;gap:10px">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="action" value="draft_linkedin_reply">
    <textarea name="li_client_msg" rows="4" required placeholder="Client ka LinkedIn message (ya poori chat) yahan paste karein..." style="width:100%;padding:9px 12px;font-size:.85rem"><?= e($liReplyIn) ?></textarea>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
      <input type="text" name="li_context" value="<?= e($liReplyCtx) ?>" placeholder="Optional: client kaun hai? (e.g. CEO of a Dubai real estate firm)" style="flex:1;min-width:240px;padding:8px 12px;font-size:.82rem">
      <select name="li_goal" style="padding:8px 10px;font-size:.82rem">
        <?php
        $liGoalOpts = ['auto' => '🎯 Auto (best next step)', 'qualify' => '❓ Qualify the lead', 'call' => '📞 Book a call', 'price' => '💰 Price question', 'objection' => '🛡️ Handle objection', 'followup' => '🔁 Follow-up (no reply)'];
        foreach ($liGoalOpts as $gk => $gl): ?>
          <option value="<?= e($gk) ?>" <?= $liReplyGoal === $gk ? 'selected' : '' ?>><?= e($gl) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn" style="background:#0A66C2;color:#fff;border:0;padding:8px 16px;font-weight:700">✨ Draft Reply</button>
    </div>
  </form>
  <?php if ($liReplyDraft !== ''): ?>
    <div style="margin-top:12px;padding:12px 14px;border-radius:10px;background:#fff;border:1px solid rgba(10,102,194,.3)">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
        <b style="font-size:.82rem;color:#0A66C2">✅ Ready-to-send LinkedIn reply</b>
        <button type="button" class="btn sm" style="padding:4px 10px;font-size:.76rem" onclick="navigator.clipboard.writeText(document.getElementById('li-reply-out').innerText).then(()=>{this.textContent='Copied ✓';setTimeout(()=>this.textContent='📋 Copy',2000)})">📋 Copy</button>
      </div>
      <div id="li-reply-out" style="white-space:pre-wrap;font-size:.86rem;line-height:1.55;color:var(--ink)"><?= e($liReplyDraft) ?></div>
    </div>
  <?php endif; ?>
</div>

<?php if ($runNotice): ?>
  <div class="card" style="border-color:var(--cyan);background:rgba(2,132,199,.1);color:var(--cyan);font-weight:600;margin-bottom:16px">
    ℹ️ <?= e($runNotice) ?>
  </div>
<?php endif; ?>

<?php if ($runError): ?>
  <div class="card" style="border-color:var(--pink);background:rgba(225,29,72,.1);color:var(--pink);font-weight:600;margin-bottom:16px">
    ⚠️ <?= e($runError) ?>
  </div>
<?php endif; ?>

<!-- UNIFIED AUTOMATION HUB: Lead Scout + CRM Leads + Client Briefs + WhatsApp AI Bot -->
<div class="card" style="margin-bottom:22px;border:1.5px solid rgba(110,75,255,.3);background:linear-gradient(180deg,rgba(110,75,255,.04) 0%,rgba(255,255,255,0) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
    <div>
      <h2 style="margin:0;font-size:1.12rem;display:flex;align-items:center;gap:8px">
        <span>🚀</span> <span>Unified Live Automation Hub (All Leads, Briefs & WhatsApp Chats)</span>
      </h2>
      <span style="font-size:.8rem;color:var(--mut)">Kisi bhi lead, brief ya WhatsApp chat par <b>⚡ 1-Click Auto-Run</b> dabayein — Agent khud select hokar ready-to-send pitch / proposal bana dega!</span>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <button type="button" class="btn sm hub-tab-btn" data-tab="hub-scraped" onclick="switchHubTab('hub-scraped', this)" style="background:var(--iris);color:#fff;border:0">
        🔥 Lead Scout (<?= count($hubScraped) ?>)
      </button>
      <button type="button" class="btn sm hub-tab-btn" data-tab="hub-leads" onclick="switchHubTab('hub-leads', this)">
        📥 CRM Leads (<?= count($hubLeads) ?>)
      </button>
      <button type="button" class="btn sm hub-tab-btn" data-tab="hub-briefs" onclick="switchHubTab('hub-briefs', this)">
        📋 Client Briefs (<?= count($hubBriefs) ?>)
      </button>
      <button type="button" class="btn sm hub-tab-btn" data-tab="hub-wa" onclick="switchHubTab('hub-wa', this)">
        🤖 WhatsApp Chats (<?= count($hubWaChats) ?>)
      </button>
    </div>
  </div>

  <!-- Tab 1: Scraped Leads (Lead Scout) -->
  <div id="hub-scraped" class="hub-tab-panel" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:10px;max-height:260px;overflow-y:auto;padding-right:4px">
    <?php if (empty($hubScraped)): ?>
      <div style="grid-column:1/-1;color:var(--mut);font-size:.85rem;padding:12px">Abhi koi live scraped lead nahi hai. <a href="lead_finder.php" style="color:var(--iris);font-weight:700">Lead Scout</a> se Google Maps / LinkedIn scrape karein to yahan auto-show honge.</div>
    <?php else: foreach ($hubScraped as $s):
      $sPhone = preg_replace('/[^0-9]/', '', (string)$s['phone']);
      if (str_starts_with($sPhone, '03')) $sPhone = '92' . substr($sPhone, 1);
      $sPrompt = "Live Scraped Business: " . $s['company'] . " (" . $s['address'] . "). Website: " . ($s['website'] ?: 'None — needs website & automation') . ". Write a tailored cold outreach pitch for their exact industry.";
    ?>
      <div style="background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:10px 12px;display:flex;flex-direction:column;justify-content:space-between;gap:8px">
        <div>
          <div style="font-weight:700;font-size:.88rem;color:var(--ink)"><?= e($s['company']) ?></div>
          <div style="font-size:.75rem;color:var(--mut)"><?= e($s['city']) ?> · <?= e($s['phone'] ?: ($s['email'] ?: 'LinkedIn/Web')) ?></div>
        </div>
        <div style="display:flex;gap:6px">
          <form method="post" style="margin:0;flex:1">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="outreach">
            <input type="hidden" name="lang" value="en">
            <input type="hidden" name="target_phone" value="<?= e($sPhone) ?>">
            <input type="hidden" name="target_email" value="<?= e($s['email']) ?>">
            <input type="hidden" name="target_name" value="<?= e($s['company']) ?>">
            <input type="hidden" name="prompt" value="<?= e($sPrompt) ?>">
            <button type="submit" class="btn p" style="width:100%;justify-content:center;padding:5px 8px;font-size:.74rem">⚡ Auto-Pitch</button>
          </form>
          <form method="post" style="margin:0">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="proposal">
            <input type="hidden" name="lang" value="en">
            <input type="hidden" name="target_phone" value="<?= e($sPhone) ?>">
            <input type="hidden" name="target_email" value="<?= e($s['email']) ?>">
            <input type="hidden" name="target_name" value="<?= e($s['company']) ?>">
            <input type="hidden" name="prompt" value="<?= e($sPrompt) ?>">
            <button type="submit" class="btn" style="padding:5px 8px;font-size:.74rem">📄 Proposal</button>
          </form>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Tab 2: CRM Leads -->
  <div id="hub-leads" class="hub-tab-panel" style="display:none;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:10px;max-height:260px;overflow-y:auto;padding-right:4px">
    <?php if (empty($hubLeads)): ?>
      <div style="grid-column:1/-1;color:var(--mut);font-size:.85rem;padding:12px">Abhi koi CRM lead nahi hai.</div>
    <?php else: foreach ($hubLeads as $l):
      $lPhone = preg_replace('/[^0-9]/', '', (string)$l['phone']);
      if (str_starts_with($lPhone, '03')) $lPhone = '92' . substr($lPhone, 1);
      $lName = $l['company'] ?: ($l['name'] ?: 'CRM Lead');
      $lPrompt = "CRM Lead: {$lName} ({$l['industry']}). Interested in: {$l['service']}. Details: " . mb_substr((string)$l['message'], 0, 260);
    ?>
      <div style="background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:10px 12px;display:flex;flex-direction:column;justify-content:space-between;gap:8px">
        <div>
          <div style="font-weight:700;font-size:.88rem;color:var(--ink)"><?= e($lName) ?> <span class="pill" style="font-size:.66rem"><?= e($l['status']) ?></span></div>
          <div style="font-size:.75rem;color:var(--mut)"><?= e($l['service'] ?: $l['industry']) ?> · <?= e($l['phone'] ?: $l['email']) ?></div>
        </div>
        <div style="display:flex;gap:6px">
          <form method="post" style="margin:0;flex:1">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="proposal">
            <input type="hidden" name="lang" value="ro">
            <input type="hidden" name="target_phone" value="<?= e($lPhone) ?>">
            <input type="hidden" name="target_email" value="<?= e($l['email']) ?>">
            <input type="hidden" name="target_name" value="<?= e($lName) ?>">
            <input type="hidden" name="prompt" value="<?= e($lPrompt) ?>">
            <button type="submit" class="btn p" style="width:100%;justify-content:center;padding:5px 8px;font-size:.74rem">📄 Auto-Proposal</button>
          </form>
          <form method="post" style="margin:0">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="closer">
            <input type="hidden" name="lang" value="ro">
            <input type="hidden" name="target_phone" value="<?= e($lPhone) ?>">
            <input type="hidden" name="target_email" value="<?= e($l['email']) ?>">
            <input type="hidden" name="target_name" value="<?= e($lName) ?>">
            <input type="hidden" name="prompt" value="<?= e($lPrompt) ?>">
            <button type="submit" class="btn" style="padding:5px 8px;font-size:.74rem">💼 Closer</button>
          </form>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Tab 3: Client Briefs -->
  <div id="hub-briefs" class="hub-tab-panel" style="display:none;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:10px;max-height:260px;overflow-y:auto;padding-right:4px">
    <?php if (empty($hubBriefs)): ?>
      <div style="grid-column:1/-1;color:var(--mut);font-size:.85rem;padding:12px">Abhi koi Client Brief submit nahi hua.</div>
    <?php else: foreach ($hubBriefs as $b):
      $bPhone = preg_replace('/[^0-9]/', '', (string)$b['phone']);
      if (str_starts_with($bPhone, '03')) $bPhone = '92' . substr($bPhone, 1);
      $bName = $b['company'] ?: ($b['name'] ?: 'Client Brief');
      $bPrompt = "Client Project Brief from {$bName} ({$b['city']}). Type: {$b['project_type']}. Budget: {$b['budget']}. Timeline: {$b['timeline']}. Features: {$b['features']}. Goal: {$b['goal']}";
    ?>
      <div style="background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:10px 12px;display:flex;flex-direction:column;justify-content:space-between;gap:8px">
        <div>
          <div style="font-weight:700;font-size:.88rem;color:var(--ink)"><?= e($bName) ?></div>
          <div style="font-size:.75rem;color:var(--mut)"><?= e($b['project_type']) ?> · Budget: <?= e($b['budget'] ?: 'TBD') ?></div>
        </div>
        <div style="display:flex;gap:6px">
          <form method="post" style="margin:0;flex:1">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="proposal">
            <input type="hidden" name="lang" value="en">
            <input type="hidden" name="target_phone" value="<?= e($bPhone) ?>">
            <input type="hidden" name="target_email" value="<?= e($b['email']) ?>">
            <input type="hidden" name="target_name" value="<?= e($bName) ?>">
            <input type="hidden" name="prompt" value="<?= e($bPrompt) ?>">
            <button type="submit" class="btn p" style="width:100%;justify-content:center;padding:5px 8px;font-size:.74rem">📄 48h Blueprint</button>
          </form>
          <form method="post" style="margin:0">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="architect">
            <input type="hidden" name="lang" value="en">
            <input type="hidden" name="target_phone" value="<?= e($bPhone) ?>">
            <input type="hidden" name="target_email" value="<?= e($b['email']) ?>">
            <input type="hidden" name="target_name" value="<?= e($bName) ?>">
            <input type="hidden" name="prompt" value="<?= e($bPrompt) ?>">
            <button type="submit" class="btn" style="padding:5px 8px;font-size:.74rem">🛠️ Tech Spec</button>
          </form>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <!-- Tab 4: WhatsApp AI Bot Chats -->
  <div id="hub-wa" class="hub-tab-panel" style="display:none;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:10px;max-height:260px;overflow-y:auto;padding-right:4px">
    <?php if (empty($hubWaChats)): ?>
      <div style="grid-column:1/-1;color:var(--mut);font-size:.85rem;padding:12px">Abhi koi incoming WhatsApp message nahi aaya.</div>
    <?php else: foreach ($hubWaChats as $w):
      $wName = $w['name'] ?: ('+' . $w['phone']);
      $wPrompt = "WhatsApp Client ({$wName}, +{$w['phone']}) just messaged: \"" . $w['message'] . "\". Craft the highest-converting reply to move them to a discovery call or deal close.";
    ?>
      <div style="background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:10px 12px;display:flex;flex-direction:column;justify-content:space-between;gap:8px">
        <div>
          <div style="font-weight:700;font-size:.88rem;color:var(--ink)"><?= e($wName) ?> <span style="font-size:.72rem;color:var(--cyan);font-family:monospace">+<?= e($w['phone']) ?></span></div>
          <div style="font-size:.76rem;color:var(--mut);margin-top:2px">"<?= e(mb_strimwidth($w['message'], 0, 85, '...')) ?>"</div>
        </div>
        <div style="display:flex;gap:6px">
          <form method="post" style="margin:0;flex:1">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="closer">
            <input type="hidden" name="lang" value="ro">
            <input type="hidden" name="target_phone" value="<?= e($w['phone']) ?>">
            <input type="hidden" name="target_name" value="<?= e($wName) ?>">
            <input type="hidden" name="prompt" value="<?= e($wPrompt) ?>">
            <button type="submit" class="btn p" style="width:100%;justify-content:center;padding:5px 8px;font-size:.74rem">💼 Auto-Close Reply</button>
          </form>
          <form method="post" style="margin:0">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="run_agent">
            <input type="hidden" name="agent_id" value="proposal">
            <input type="hidden" name="lang" value="ro">
            <input type="hidden" name="target_phone" value="<?= e($w['phone']) ?>">
            <input type="hidden" name="target_name" value="<?= e($wName) ?>">
            <input type="hidden" name="prompt" value="<?= e($wPrompt) ?>">
            <button type="submit" class="btn" style="padding:5px 8px;font-size:.74rem">📄 Proposal</button>
          </form>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<!-- Agent Selection Carousel Grid -->
<div class="agent-grid">
  <?php foreach ($AGENTS as $id => $a): ?>
    <a href="?agent=<?= urlencode($id) ?>" class="agent-card <?= $activeAgentId === $id ? 'active' : '' ?>">
      <div style="display:flex;justify-content:space-between;align-items:flex-start">
        <div class="agent-icon"><?= $a['icon'] ?></div>
        <span class="pill" style="font-size:.7rem;padding:3px 8px;background:rgba(110,75,255,.1);color:var(--iris)">
          <?= e($a['badge']) ?>
        </span>
      </div>
      <div class="agent-name"><?= e($a['title']) ?></div>
      <div class="agent-desc"><?= e($a['description']) ?></div>
      <div style="font-size:.72rem;font-weight:600;color:var(--iris);display:flex;align-items:center;gap:4px">
        <span>Launch Agent</span> &rarr;
      </div>
    </a>
  <?php endforeach; ?>
</div>

<!-- Active Agent Interactive Workspace -->
<div class="workspace-grid">

  <!-- Left: Input & Prompt Area -->
  <div class="card" style="border:1px solid var(--line);box-shadow:0 4px 20px -8px rgba(0,0,0,.06)">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--line)">
      <div style="font-size:2.2rem"><?= $currAgent['icon'] ?></div>
      <div>
        <h2 style="margin:0;font-size:1.25rem"><?= e($currAgent['title']) ?></h2>
        <span style="font-size:.82rem;color:var(--mut)"><?= e($currAgent['deliverable']) ?></span>
      </div>
    </div>

    <!-- 1-Click Template Quick Prompts -->
    <div style="margin-bottom:18px">
      <label style="font-size:.78rem;font-weight:700;color:var(--mut);text-transform:uppercase;letter-spacing:.5px;display:block;margin-bottom:8px">
        ⚡ 1-Click Quick Prompts (Click to Fill):
      </label>
      <div style="display:grid;gap:6px">
        <?php foreach ($currAgent['quick_prompts'] as $qp): ?>
          <button type="button" class="quick-pill" data-prompt="<?= e($qp) ?>" onclick="fillPrompt(this)">
            💬 <?= e($qp) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Prompt Submission Form -->
    <form method="post" id="agent-form" style="display:grid;gap:14px">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <input type="hidden" name="action" value="run_agent">
      <input type="hidden" name="agent_id" value="<?= e($activeAgentId) ?>">
      <?php if ($targetPhone || $targetEmail): ?>
        <input type="hidden" name="target_phone" value="<?= e($targetPhone) ?>">
        <input type="hidden" name="target_email" value="<?= e($targetEmail) ?>">
        <input type="hidden" name="target_name" value="<?= e($targetName) ?>">
        <div style="background:rgba(37,211,102,.1);border:1px solid rgba(37,211,102,.35);color:#059669;padding:8px 12px;border-radius:8px;font-size:.82rem;font-weight:600">
          🎯 Linked Client: <b><?= e($targetName ?: 'Prospect') ?></b>
          <?= $targetPhone ? ' · 📱 +' . e($targetPhone) : '' ?>
          <?= $targetEmail ? ' · ✉️ ' . e($targetEmail) : '' ?>
        </div>
      <?php endif; ?>

      <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
          <label style="font-weight:700">Project Context, Lead Details, or Client Objection:</label>
          <span style="font-size:.75rem;color:var(--mut)">Gemini AI + SoftNexa Native Engine</span>
        </div>
        <textarea name="prompt" id="prompt-input" rows="6" placeholder="Paste the client's message, business industry, or project requirements here..." required style="font-size:.88rem;line-height:1.5"><?= e($prefillPrompt) ?></textarea>
      </div>

      <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
        <div>
          <label style="font-size:.82rem;font-weight:600">Response Language:</label>
          <select name="lang" style="padding:8px 12px;font-size:.85rem;font-weight:600">
            <option value="ro" <?= (($_POST['lang'] ?? '') === 'ro') ? 'selected' : '' ?>>Pakistani Roman Urdu (Recommended)</option>
            <option value="en" <?= (($_POST['lang'] ?? '') === 'en') ? 'selected' : '' ?>>Executive English</option>
            <option value="ur" <?= (($_POST['lang'] ?? '') === 'ur') ? 'selected' : '' ?>>Formal Urdu Script</option>
          </select>
        </div>

        <div style="flex:1;display:flex;justify-content:flex-end;align-items:flex-end">
          <button type="submit" id="submit-btn" class="btn p" style="padding:11px 26px;font-weight:700;font-size:.95rem;background:linear-gradient(135deg,#6E4BFF 0%,#0284C7 100%);box-shadow:0 4px 14px rgba(110,75,255,.35);border:0">
            ⚡ Run <?= e($currAgent['title']) ?>
          </button>
        </div>
      </div>
    </form>
  </div>

  <!-- Right: Deliverable & Output Display Area -->
  <div class="card" style="border:1px solid var(--line);box-shadow:0 4px 20px -8px rgba(0,0,0,.06);display:flex;flex-direction:column">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--line);flex-wrap:wrap;gap:8px">
      <div>
        <h3 style="margin:0;font-size:1.05rem;display:flex;align-items:center;gap:6px">
          <span>📋</span> <span>Agent Deliverable Output</span>
        </h3>
        <?php if (!empty($resultSource)): ?>
          <span style="font-size:.72rem;font-weight:700;color:var(--iris);display:inline-block;margin-top:2px">
            ⚡ Powered by <?= e($resultSource) ?>
          </span>
        <?php endif; ?>
      </div>
      <?php if (!empty($resultText)): ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <button type="button" class="btn" onclick="copyOutput(this)" style="padding:6px 12px;font-size:.78rem;background:rgba(110,75,255,.1);color:var(--iris);border:1px solid var(--iris)">
            📋 Copy
          </button>
          <button type="button" class="btn" onclick="openWhatsAppShare()" style="padding:6px 12px;font-size:.78rem;background:#25D366;color:#fff;border:0">
            💬 Share WA
          </button>
          <?php if ($targetPhone): ?>
            <form method="post" style="margin:0;display:inline-block">
              <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
              <input type="hidden" name="action" value="send_wa_deliverable">
              <input type="hidden" name="target_phone" value="<?= e($targetPhone) ?>">
              <input type="hidden" name="wa_message" value="<?= e($resultText) ?>">
              <button type="submit" class="btn" style="padding:6px 12px;font-size:.78rem;background:#059669;color:#fff;border:0;font-weight:700">
                🚀 Send Direct to +<?= e($targetPhone) ?>
              </button>
            </form>
          <?php endif; ?>
          <?php if ($targetEmail && filter_var($targetEmail, FILTER_VALIDATE_EMAIL)): ?>
            <form method="post" style="margin:0;display:inline-block">
              <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
              <input type="hidden" name="action" value="send_email_deliverable">
              <input type="hidden" name="target_email" value="<?= e($targetEmail) ?>">
              <input type="hidden" name="target_name" value="<?= e($targetName) ?>">
              <input type="hidden" name="email_message" value="<?= e($resultText) ?>">
              <button type="submit" class="btn" style="padding:6px 12px;font-size:.78rem;background:#0284C7;color:#fff;border:0;font-weight:700">
                ✉️ Email <?= e($targetEmail) ?>
              </button>
            </form>
          <?php endif; ?>
          <?php if ($activeAgentId === 'social_publisher' || $activeAgentId === 'copywriter'): ?>
            <form method="post" style="margin:0;display:inline-block" onsubmit="return confirm('Publish this content directly to your Facebook Page?')">
              <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
              <input type="hidden" name="action" value="publish_fb_post">
              <input type="hidden" name="post_message" value="<?= e($resultText) ?>">
              <button type="submit" class="btn" style="padding:6px 12px;font-size:.78rem;background:#1877F2;color:#fff;border:0;font-weight:700">
                📘 Publish to FB Page
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($resultText)): ?>
      <div class="output-box" id="result-output"><?= e($resultText) ?></div>
    <?php else: ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 20px;text-align:center;color:var(--mut)">
        <div style="font-size:3rem;margin-bottom:12px"><?= $currAgent['icon'] ?></div>
        <b style="color:var(--ink);font-size:1.05rem;margin-bottom:6px"><?= e($currAgent['title']) ?> is ready.</b>
        <p style="font-size:.85rem;max-width:340px;margin:0 0 16px">
          Select a quick prompt or paste client details on the left, then click <b>Run Agent</b> to generate your high-converting deliverable.
        </p>
      </div>
    <?php endif; ?>
  </div>

</div>

<!-- BUILT-IN SOFTNEXA HD POSTER & 12-SEC ANIMATED REEL VIDEO STUDIO (100% FREE, NO CANVA NEEDED) -->
<div class="card" id="visual-studio-card" style="margin-top:24px;border:1.5px solid rgba(110,75,255,.35);background:linear-gradient(135deg,rgba(110,75,255,.04) 0%,rgba(2,132,199,.04) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--line)">
    <div>
      <h2 style="margin:0;font-size:1.2rem;display:flex;align-items:center;gap:8px">
        <span>🎨</span> <span>SoftNexa HD Poster & Animated Reel Video Studio</span>
      </h2>
      <span style="font-size:.82rem;color:var(--mut)">100% Free Built-In Generator — 1080×1080 HD Branded Poster (PNG) + 12-Sec Animated Vertical Reel Video + 1-Click Facebook Page Image Publish!</span>
    </div>
    <span class="pill s-won" style="font-size:.76rem">✨ Zero Canva / Zero Paid API</span>
  </div>

  <div class="visual-studio-grid">
    <!-- Left: Controls -->
    <div style="display:grid;gap:12px">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div>
          <label style="font-size:.78rem;font-weight:700;color:var(--mut);display:block;margin-bottom:4px">Brand Theme</label>
          <select id="vs-theme" onchange="renderSoftNexaPoster()" style="width:100%;padding:8px 10px;font-size:.84rem;font-weight:600">
            <option value="iris">Midnight Iris Luxury (Purple & Navy)</option>
            <option value="cyan">Enterprise Ocean (Deep Blue & Cyan)</option>
            <option value="gold">Executive Slate & Gold</option>
          </select>
        </div>
        <div>
          <label style="font-size:.78rem;font-weight:700;color:var(--mut);display:block;margin-bottom:4px">Top Badge</label>
          <input type="text" id="vs-badge" value="100% FIXED-PRICE GUARANTEE" oninput="renderSoftNexaPoster()" style="width:100%;padding:8px 10px;font-size:.84rem">
        </div>
      </div>

      <div>
        <label style="font-size:.78rem;font-weight:700;color:var(--mut);display:block;margin-bottom:4px">Bold Headline (Poster & Slide 1 Hook)</label>
        <input type="text" id="vs-headline" value="STOP LOSING LEADS WHILE YOU SLEEP" oninput="renderSoftNexaPoster()" style="width:100%;padding:9px 12px;font-size:.9rem;font-weight:700">
      </div>

      <div>
        <label style="font-size:.78rem;font-weight:700;color:var(--mut);display:block;margin-bottom:4px">Subheadline</label>
        <input type="text" id="vs-sub" value="24/7 AI WhatsApp Sales Bot + Custom High-Converting Store" oninput="renderSoftNexaPoster()" style="width:100%;padding:8px 12px;font-size:.85rem">
      </div>

      <div style="display:grid;gap:6px">
        <label style="font-size:.78rem;font-weight:700;color:var(--mut)">3 Highlight Points (Poster & Slide 2 Services)</label>
        <input type="text" id="vs-b1" value="🤖 24/7 AI WhatsApp Sales & Booking Automation" oninput="renderSoftNexaPoster()" style="width:100%;padding:7px 10px;font-size:.82rem">
        <input type="text" id="vs-b2" value="🛍️ Custom Websites & E-Commerce (Cards / COD / Alerts)" oninput="renderSoftNexaPoster()" style="width:100%;padding:7px 10px;font-size:.82rem">
        <input type="text" id="vs-b3" value="📊 Custom ERP, Mobile Apps & High-ROAS Marketing" oninput="renderSoftNexaPoster()" style="width:100%;padding:7px 10px;font-size:.82rem">
      </div>

      <div>
        <label style="font-size:.78rem;font-weight:700;color:var(--mut);display:block;margin-bottom:4px">Facebook / Social Caption (Auto-filled from Agent Output)</label>
        <textarea id="vs-caption" rows="3" style="width:100%;font-size:.82rem;line-height:1.4" placeholder="Caption for your Facebook Page Photo Post..."><?= e($resultText ? mb_substr($resultText, 0, 1200) : "🚀 Stop losing 40% of your leads to slow replies!\n\nSoftNexa builds 24/7 AI WhatsApp Sales Bots, High-Converting Websites, E-Commerce Stores & Custom ERPs under our 100% Fixed-Price Guarantee.\n\n🌐 Live Demos: https://softnexasolution.com/#/demos\n📲 WhatsApp: +92 335 5556290\n\n#SoftNexa #WhatsAppAI #WebDevelopment #Ecommerce #DubaiBusiness #KarachiTech") ?></textarea>
      </div>

      <!-- Action Buttons -->
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px">
        <button type="button" onclick="downloadPosterPNG()" class="btn p" style="padding:9px 16px;font-size:.84rem;background:linear-gradient(120deg,#6E4BFF,#0284C7);border:0">
          ⬇️ Download HD Poster (PNG)
        </button>
        <button type="button" id="reel-btn" onclick="generateAnimatedReelVideo()" class="btn" style="padding:9px 16px;font-size:.84rem;background:linear-gradient(120deg,#EC4899,#9333EA);color:#fff;border:0;font-weight:700">
          🎬 Render 12-Sec Animated Reel Video
        </button>
        <form method="post" id="fb-photo-form" style="margin:0;display:inline-block" onsubmit="return prepareFbPhotoPublish()">
          <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
          <input type="hidden" name="action" value="publish_fb_photo">
          <input type="hidden" name="poster_data_url" id="fb-poster-data">
          <input type="hidden" name="post_caption" id="fb-poster-caption">
          <button type="submit" class="btn" style="padding:9px 16px;font-size:.84rem;background:#1877F2;color:#fff;border:0;font-weight:700">
            📘 Publish Poster + Caption to FB Page
          </button>
        </form>
      </div>
      <div id="reel-status" style="font-size:.8rem;color:var(--iris);font-weight:600;min-height:18px"></div>
    </div>

    <!-- Right: Live 1080x1080 Canvas Preview -->
    <div style="display:flex;flex-direction:column;align-items:center;gap:10px">
      <canvas id="softnexa-poster-canvas" width="1080" height="1080" style="width:100%;max-width:380px;aspect-ratio:1/1;border-radius:14px;box-shadow:0 16px 40px rgba(0,0,0,.35);border:1px solid rgba(110,75,255,.4)"></canvas>
      <canvas id="softnexa-reel-canvas" width="720" height="1280" style="display:none"></canvas>
      <span style="font-size:.76rem;color:var(--mut)">Live 1080×1080 HD Preview — Ready for Instagram, Facebook, LinkedIn & WhatsApp Status</span>
    </div>
  </div>
</div>

<!-- Recent Agency Agent Runs Log -->
<?php if (!empty($historyList)): ?>
  <div class="card" style="margin-top:24px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <h2 style="margin:0;font-size:1.15rem;display:flex;align-items:center;gap:8px">
        <span>🕒</span> <span>Recent Agent Deliverables History</span>
      </h2>
      <span class="muted" style="font-size:.82rem">Stored automatically for your records</span>
    </div>

    <div style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <th>Time</th>
            <th>Agent</th>
            <th>Input Brief</th>
            <th>Generated Deliverable Preview</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($historyList as $h): ?>
            <tr>
              <td style="white-space:nowrap;font-size:.78rem;color:var(--mut)">
                <?= e(date('M j, g:i a', strtotime($h['created_at']))) ?>
              </td>
              <td><b><?= e($h['agent_title']) ?></b></td>
              <td style="max-width:260px;font-size:.82rem;line-height:1.4">
                <?= e(mb_strimwidth($h['prompt'], 0, 90, '...')) ?>
              </td>
              <td style="max-width:440px;font-size:.82rem;line-height:1.4;color:var(--mut)">
                <?= e(mb_strimwidth($h['output'], 0, 140, '...')) ?>
              </td>
              <td style="white-space:nowrap">
                <button type="button" class="btn" style="padding:4px 10px;font-size:.75rem" data-title="<?= e($h['agent_title']) ?>" data-prompt="<?= e($h['prompt']) ?>" data-output="<?= e($h['output']) ?>" onclick="viewHistoryItem(this)">
                  👁️ View Full
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<!-- Modal for Viewing Full History Item -->
<div id="history-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;place-items:center;padding:20px">
  <div style="background:var(--panel);border-radius:16px;max-width:760px;width:100%;max-height:85vh;display:flex;flex-direction:column;box-shadow:0 20px 60px rgba(0,0,0,.4);border:1px solid var(--line)">
    <div style="padding:16px 22px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center">
      <h3 id="modal-agent-title" style="margin:0;font-size:1.15rem"></h3>
      <button onclick="closeHistoryModal()" class="btn" style="padding:4px 12px;font-size:1.1rem">&times;</button>
    </div>
    <div style="padding:18px 22px;overflow-y:auto;flex:1">
      <div style="font-size:.82rem;font-weight:700;color:var(--mut);margin-bottom:6px">INPUT BRIEF:</div>
      <div id="modal-prompt" style="background:var(--panel2);padding:10px 14px;border-radius:8px;font-size:.85rem;margin-bottom:14px;line-height:1.4"></div>
      <div style="font-size:.82rem;font-weight:700;color:var(--mut);margin-bottom:6px">GENERATED DELIVERABLE:</div>
      <div id="modal-output" class="output-box" style="max-height:360px"></div>
    </div>
    <div style="padding:14px 22px;border-top:1px solid var(--line);display:flex;justify-content:flex-end;gap:10px">
      <button onclick="copyModalOutput(this)" class="btn p" style="padding:8px 18px;font-size:.85rem">📋 Copy Deliverable</button>
      <button onclick="closeHistoryModal()" class="btn" style="padding:8px 16px;font-size:.85rem">Close</button>
    </div>
  </div>
</div>

<script>
function switchHubTab(tabId, btn) {
  document.querySelectorAll('.hub-tab-panel').forEach(function(p) { p.style.display = 'none'; });
  document.querySelectorAll('.hub-tab-btn').forEach(function(b) {
    b.style.background = '';
    b.style.color = '';
    b.style.border = '';
  });
  var target = document.getElementById(tabId);
  if (target) target.style.display = 'grid';
  if (btn) {
    btn.style.background = 'var(--iris)';
    btn.style.color = '#fff';
    btn.style.border = '0';
  }
}

function toggleKeySettings() {
  var p = document.getElementById('key-panel');
  if (p) p.style.display = (p.style.display === 'none' || p.style.display === '') ? 'block' : 'none';
}

function fillPrompt(btnOrText) {
  var text = (typeof btnOrText === 'string') ? btnOrText : btnOrText.getAttribute('data-prompt');
  var el = document.getElementById('prompt-input');
  if (el && text) {
    el.value = text;
    el.focus();
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
}

function copyOutput(btn) {
  var el = document.getElementById('result-output');
  if (!el) return;
  navigator.clipboard.writeText(el.innerText || el.textContent).then(function() {
    var orig = btn.innerText;
    btn.innerText = 'Copied! ✓';
    setTimeout(function() { btn.innerText = orig; }, 2000);
  });
}

function openWhatsAppShare() {
  var el = document.getElementById('result-output');
  if (!el) return;
  var txt = el.innerText || el.textContent;
  var phone = <?= json_encode($targetPhone) ?>;
  var base = phone ? ('https://wa.me/' + phone + '?text=') : 'https://wa.me/?text=';
  window.open(base + encodeURIComponent(txt.substring(0, 3500)), '_blank');
}

function viewHistoryItem(btn) {
  var title = btn.getAttribute('data-title') || '';
  var prompt = btn.getAttribute('data-prompt') || '';
  var output = btn.getAttribute('data-output') || '';
  document.getElementById('modal-agent-title').innerText = title;
  document.getElementById('modal-prompt').innerText = prompt;
  document.getElementById('modal-output').innerText = output;
  document.getElementById('history-modal').style.display = 'grid';
}

function closeHistoryModal() {
  document.getElementById('history-modal').style.display = 'none';
}

function copyModalOutput(btn) {
  var el = document.getElementById('modal-output');
  if (!el) return;
  navigator.clipboard.writeText(el.innerText || el.textContent).then(function() {
    var orig = btn.innerText;
    btn.innerText = 'Copied! ✓';
    setTimeout(function() { btn.innerText = orig; }, 2000);
  });
}

// ============================================================
// SOFTNEXA HD POSTER (1080x1080) & 12-SEC ANIMATED REEL STUDIO
// ============================================================
function wrapCanvasText(ctx, text, x, y, maxWidth, lineHeight) {
  var words = String(text || '').split(' ');
  var line = '';
  var curY = y;
  for (var n = 0; n < words.length; n++) {
    var testLine = line + words[n] + ' ';
    if (ctx.measureText(testLine).width > maxWidth && n > 0) {
      ctx.fillText(line.trim(), x, curY);
      line = words[n] + ' ';
      curY += lineHeight;
    } else {
      line = testLine;
    }
  }
  if (line.trim()) {
    ctx.fillText(line.trim(), x, curY);
    curY += lineHeight;
  }
  return curY;
}

function getStudioThemeColors(theme) {
  if (theme === 'cyan') return { bg1: '#071426', bg2: '#0B2F52', accent: '#06B6D4', accent2: '#3B82F6', pill: 'rgba(6,182,212,.22)' };
  if (theme === 'gold') return { bg1: '#0F1117', bg2: '#1F2430', accent: '#F59E0B', accent2: '#FBBF24', pill: 'rgba(245,158,11,.22)' };
  return { bg1: '#090818', bg2: '#1E1548', accent: '#7C5CFF', accent2: '#06B6D4', pill: 'rgba(124,92,255,.24)' };
}

function renderSoftNexaPoster() {
  var canvas = document.getElementById('softnexa-poster-canvas');
  if (!canvas) return;
  var ctx = canvas.getContext('2d');
  var W = 1080, H = 1080;
  var theme = (document.getElementById('vs-theme') || {}).value || 'iris';
  var badge = (document.getElementById('vs-badge') || {}).value || '100% FIXED-PRICE GUARANTEE';
  var headline = (document.getElementById('vs-headline') || {}).value || 'STOP LOSING LEADS WHILE YOU SLEEP';
  var sub = (document.getElementById('vs-sub') || {}).value || '';
  var b1 = (document.getElementById('vs-b1') || {}).value || '';
  var b2 = (document.getElementById('vs-b2') || {}).value || '';
  var b3 = (document.getElementById('vs-b3') || {}).value || '';
  var C = getStudioThemeColors(theme);

  // Background gradient
  var grad = ctx.createLinearGradient(0, 0, W, H);
  grad.addColorStop(0, C.bg1);
  grad.addColorStop(1, C.bg2);
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, W, H);

  // Glow orbs
  var g1 = ctx.createRadialGradient(920, 140, 20, 920, 140, 380);
  g1.addColorStop(0, C.accent + '55');
  g1.addColorStop(1, 'rgba(0,0,0,0)');
  ctx.fillStyle = g1;
  ctx.fillRect(0, 0, W, H);

  var g2 = ctx.createRadialGradient(140, 940, 20, 140, 940, 340);
  g2.addColorStop(0, C.accent2 + '40');
  g2.addColorStop(1, 'rgba(0,0,0,0)');
  ctx.fillStyle = g2;
  ctx.fillRect(0, 0, W, H);

  // Brand Header
  ctx.fillStyle = '#FFFFFF';
  ctx.font = '800 42px system-ui, -apple-system, sans-serif';
  ctx.fillText('⚡ SOFTNEXA SOLUTIONS', 80, 115);

  // Top Badge Pill
  ctx.font = '700 24px system-ui, -apple-system, sans-serif';
  var bw = ctx.measureText(badge.toUpperCase()).width + 52;
  ctx.fillStyle = C.pill;
  ctx.beginPath();
  ctx.roundRect(80, 155, bw, 52, 26);
  ctx.fill();
  ctx.strokeStyle = C.accent;
  ctx.lineWidth = 2;
  ctx.stroke();
  ctx.fillStyle = '#FFFFFF';
  ctx.fillText(badge.toUpperCase(), 106, 189);

  // Main Headline
  ctx.fillStyle = '#FFFFFF';
  ctx.font = '900 72px system-ui, -apple-system, sans-serif';
  var nextY = wrapCanvasText(ctx, headline, 80, 300, 920, 86);

  // Subheadline
  ctx.fillStyle = '#CBD5E1';
  ctx.font = '500 32px system-ui, -apple-system, sans-serif';
  nextY = wrapCanvasText(ctx, sub, 80, nextY + 18, 920, 44);

  // Service Cards Box
  var cardY = Math.max(nextY + 30, 560);
  ctx.fillStyle = 'rgba(255,255,255,0.06)';
  ctx.beginPath();
  ctx.roundRect(80, cardY, 920, 260, 24);
  ctx.fill();
  ctx.strokeStyle = 'rgba(255,255,255,0.14)';
  ctx.lineWidth = 2;
  ctx.stroke();

  ctx.fillStyle = '#F8FAFC';
  ctx.font = '600 30px system-ui, -apple-system, sans-serif';
  ctx.fillText(b1, 116, cardY + 68);
  ctx.fillText(b2, 116, cardY + 142);
  ctx.fillText(b3, 116, cardY + 216);

  // Bottom CTA Bar
  var barGrad = ctx.createLinearGradient(80, 920, 1000, 920);
  barGrad.addColorStop(0, C.accent);
  barGrad.addColorStop(1, C.accent2);
  ctx.fillStyle = barGrad;
  ctx.beginPath();
  ctx.roundRect(80, 905, 920, 98, 22);
  ctx.fill();

  ctx.fillStyle = '#FFFFFF';
  ctx.font = '800 32px system-ui, -apple-system, sans-serif';
  ctx.fillText('🌐 softnexasolution.com   |   📲 +92 335 5556290', 124, 965);
}

function downloadPosterPNG() {
  renderSoftNexaPoster();
  var canvas = document.getElementById('softnexa-poster-canvas');
  var link = document.createElement('a');
  link.download = 'softnexa-poster-' + Date.now() + '.png';
  link.href = canvas.toDataURL('image/png');
  link.click();
}

function prepareFbPhotoPublish() {
  renderSoftNexaPoster();
  var canvas = document.getElementById('softnexa-poster-canvas');
  var cap = (document.getElementById('vs-caption') || {}).value || '';
  document.getElementById('fb-poster-data').value = canvas.toDataURL('image/png');
  document.getElementById('fb-poster-caption').value = cap;
  return confirm('Publish this 1080x1080 HD Poster + Caption directly to your Facebook Page?');
}

function generateAnimatedReelVideo() {
  var canvas = document.getElementById('softnexa-reel-canvas');
  var statusEl = document.getElementById('reel-status');
  var btn = document.getElementById('reel-btn');
  if (!canvas || typeof MediaRecorder === 'undefined') {
    alert('Your browser does not support video recording. Please use Chrome or Edge.');
    return;
  }

  var theme = (document.getElementById('vs-theme') || {}).value || 'iris';
  var badge = (document.getElementById('vs-badge') || {}).value || '100% FIXED-PRICE GUARANTEE';
  var headline = (document.getElementById('vs-headline') || {}).value || 'STOP LOSING LEADS WHILE YOU SLEEP';
  var sub = (document.getElementById('vs-sub') || {}).value || '';
  var b1 = (document.getElementById('vs-b1') || {}).value || '';
  var b2 = (document.getElementById('vs-b2') || {}).value || '';
  var b3 = (document.getElementById('vs-b3') || {}).value || '';
  var C = getStudioThemeColors(theme);

  var ctx = canvas.getContext('2d');
  var W = 720, H = 1280;
  var stream = canvas.captureStream(30);
  var mime = MediaRecorder.isTypeSupported('video/webm;codecs=vp9') ? 'video/webm;codecs=vp9' : 'video/webm';
  var recorder = new MediaRecorder(stream, { mimeType: mime, videoBitsPerSecond: 3500000 });
  var chunks = [];

  recorder.ondataavailable = function(e) { if (e.data.size > 0) chunks.push(e.data); };
  recorder.onstop = function() {
    var blob = new Blob(chunks, { type: 'video/webm' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'softnexa-reel-' + Date.now() + '.webm';
    a.click();
    statusEl.innerText = '✅ 12-Second Vertical Reel Video downloaded! Upload directly to Instagram Reels, TikTok, Facebook Reels or WhatsApp Status.';
    btn.disabled = false;
    btn.innerText = '🎬 Render 12-Sec Animated Reel Video';
  };

  btn.disabled = true;
  btn.innerText = '⏳ Rendering 12s Reel...';
  recorder.start();

  var startTime = performance.now();
  var totalMs = 12000;

  function drawFrame(now) {
    var elapsed = now - startTime;
    var pct = Math.min(elapsed / totalMs, 1);
    statusEl.innerText = '🎬 Recording Animated Vertical Reel: ' + Math.round(pct * 100) + '% (' + Math.ceil((totalMs - elapsed) / 1000) + 's left)...';

    // Animated BG
    var grad = ctx.createLinearGradient(0, 0, W, H);
    grad.addColorStop(0, C.bg1);
    grad.addColorStop(1, C.bg2);
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, W, H);

    // Floating Accent Orb
    var orbY = 300 + Math.sin(elapsed / 900) * 120;
    var og = ctx.createRadialGradient(W * 0.7, orbY, 10, W * 0.7, orbY, 320);
    og.addColorStop(0, C.accent + '66');
    og.addColorStop(1, 'rgba(0,0,0,0)');
    ctx.fillStyle = og;
    ctx.fillRect(0, 0, W, H);

    // Top Brand Logo
    ctx.fillStyle = '#FFFFFF';
    ctx.font = '800 34px system-ui, sans-serif';
    ctx.fillText('⚡ SOFTNEXA SOLUTIONS', 56, 110);

    // Progress Bar Top
    ctx.fillStyle = 'rgba(255,255,255,0.18)';
    ctx.fillRect(56, 52, W - 112, 6);
    ctx.fillStyle = C.accent2;
    ctx.fillRect(56, 52, (W - 112) * pct, 6);

    if (elapsed < 4000) {
      // SLIDE 1: HOOK
      var t = Math.min(elapsed / 600, 1);
      ctx.globalAlpha = t;
      ctx.fillStyle = C.accent2;
      ctx.font = '800 24px system-ui, sans-serif';
      ctx.fillText(badge.toUpperCase(), 56, 360);
      ctx.fillStyle = '#FFFFFF';
      ctx.font = '900 62px system-ui, sans-serif';
      var ny = wrapCanvasText(ctx, headline, 56, 450, W - 112, 74);
      ctx.fillStyle = '#CBD5E1';
      ctx.font = '500 30px system-ui, sans-serif';
      wrapCanvasText(ctx, sub, 56, ny + 30, W - 112, 42);
      ctx.globalAlpha = 1;
    } else if (elapsed < 8500) {
      // SLIDE 2: TOP SERVICES
      var t2 = Math.min((elapsed - 4000) / 600, 1);
      ctx.globalAlpha = t2;
      ctx.fillStyle = C.accent2;
      ctx.font = '800 26px system-ui, sans-serif';
      ctx.fillText('WHAT SOFTNEXA BUILDS FOR YOU', 56, 290);
      var items = [b1, b2, b3];
      items.forEach(function(item, idx) {
        var iy = 360 + idx * 185;
        ctx.fillStyle = 'rgba(255,255,255,0.08)';
        ctx.beginPath();
        ctx.roundRect(56, iy, W - 112, 145, 22);
        ctx.fill();
        ctx.strokeStyle = C.accent;
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.fillStyle = '#FFFFFF';
        ctx.font = '700 28px system-ui, sans-serif';
        wrapCanvasText(ctx, item, 84, iy + 62, W - 168, 40);
      });
      ctx.globalAlpha = 1;
    } else {
      // SLIDE 3: CTA
      var t3 = Math.min((elapsed - 8500) / 600, 1);
      ctx.globalAlpha = t3;
      ctx.fillStyle = '#FFFFFF';
      ctx.font = '900 58px system-ui, sans-serif';
      wrapCanvasText(ctx, 'GET YOUR FREE 48-HOUR SCOPE BLUEPRINT', 56, 400, W - 112, 72);

      var bGrad = ctx.createLinearGradient(56, 700, W - 56, 700);
      bGrad.addColorStop(0, C.accent);
      bGrad.addColorStop(1, C.accent2);
      ctx.fillStyle = bGrad;
      ctx.beginPath();
      ctx.roundRect(56, 680, W - 112, 130, 26);
      ctx.fill();

      ctx.fillStyle = '#FFFFFF';
      ctx.font = '800 34px system-ui, sans-serif';
      ctx.fillText('📲 WhatsApp: +92 335 5556290', 96, 756);

      ctx.fillStyle = '#CBD5E1';
      ctx.font = '700 30px system-ui, sans-serif';
      ctx.fillText('🌐 softnexasolution.com/#/demos', 110, 880);
      ctx.globalAlpha = 1;
    }

    if (elapsed < totalMs) {
      requestAnimationFrame(drawFrame);
    } else {
      recorder.stop();
    }
  }
  requestAnimationFrame(drawFrame);
}

// Auto-render poster on page load
window.addEventListener('DOMContentLoaded', renderSoftNexaPoster);
</script>

<!-- TikTok User-Controlled Posting Settings & Confirmation Modal (TikTok UX Guidelines Compliant) -->
<div id="ttPublishModal" style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(14,12,36,.72);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:16px">
  <div style="width:100%;max-width:540px;max-height:92vh;overflow-y:auto;background:#fff;color:#0f172a;border-radius:16px;box-shadow:0 24px 64px rgba(0,0,0,.35);border:1px solid #e2e8f0">
    <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #e2e8f0;background:#0E0C24;color:#fff;border-radius:15px 15px 0 0">
      <div style="display:flex;align-items:center;gap:10px">
        <?php if ($ttAvatarUrl !== ''): ?>
          <img src="<?= e($ttAvatarUrl) ?>" alt="TikTok Creator" style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid #25f4ee">
        <?php endif; ?>
        <div>
          <div style="font-weight:800;font-size:.95rem">🎵 Publish Video to TikTok</div>
          <div style="font-size:.75rem;color:#cbd5e1">Posting as: <strong><?= e($ttDisplayName !== '' ? ($ttDisplayName . ' (@' . $ttHandle . ')') : ('@' . $ttHandle)) ?></strong></div>
        </div>
      </div>
      <button type="button" onclick="closeTikTokPublishModal()" style="background:rgba(255,255,255,.15);border:0;color:#fff;width:30px;height:30px;border-radius:50%;font-size:18px;cursor:pointer">&times;</button>
    </div>

    <form method="post" id="ttPublishForm" style="padding:16px 18px;display:flex;flex-direction:column;gap:12px">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <input type="hidden" name="action" value="publish_tt_only">
      <input type="hidden" name="reel_id" id="ttModalReelId" value="">

      <div style="display:flex;gap:12px;align-items:flex-start;background:#f8fafc;padding:10px;border-radius:10px;border:1px solid #e2e8f0">
        <video id="ttModalPreview" controls playsinline muted style="width:92px;height:92px;border-radius:8px;background:#000;object-fit:cover;flex-shrink:0"></video>
        <div style="flex:1;min-width:0">
          <div style="font-size:.75rem;color:#64748b;font-weight:600;text-transform:uppercase">Selected Video</div>
          <div id="ttModalTitle" style="font-weight:700;font-size:.88rem;color:#0f172a;margin-top:2px"></div>
          <div style="font-size:.74rem;color:#059669;margin-top:4px">Upload method: Direct <code>FILE_UPLOAD</code> (TikTok Content Posting API v2)</div>
        </div>
      </div>

      <div>
        <label style="display:block;font-size:.8rem;font-weight:700;margin-bottom:4px">Caption / Video Title</label>
        <textarea name="tt_caption" id="ttModalCaption" rows="3" required style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.82rem;font-family:inherit;resize:vertical"></textarea>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
        <div>
          <label style="display:block;font-size:.8rem;font-weight:700;margin-bottom:4px">Publish Mode <span style="color:#ef4444">*</span></label>
          <select name="tt_post_mode" id="ttModalMode" onchange="updateTikTokSubmitState()" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.82rem">
            <option value="direct">Direct Post (video.publish)</option>
            <option value="inbox">Send to Creator Inbox Draft (video.upload)</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:.8rem;font-weight:700;margin-bottom:4px">Who can view this video? <span style="color:#ef4444">*</span></label>
          <select name="tt_privacy_level" id="ttModalPrivacy" required onchange="updateTikTokSubmitState()" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:.82rem">
            <option value="">-- Select Privacy Level --</option>
            <option value="SELF_ONLY">Only Me (Private / Sandbox)</option>
            <option value="PUBLIC_TO_EVERYONE">Public (Everyone)</option>
            <option value="MUTUAL_FOLLOW_FRIENDS">Friends (Mutual Followers)</option>
            <option value="FOLLOWER_OF_CREATOR">Followers</option>
          </select>
        </div>
      </div>

      <div style="background:#f8fafc;padding:10px 12px;border-radius:10px;border:1px solid #e2e8f0">
        <div style="font-size:.78rem;font-weight:700;margin-bottom:6px">Allow users to (Interaction Settings):</div>
        <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:.82rem">
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer">
            <input type="checkbox" name="tt_allow_comment" value="1"> Comment
          </label>
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer">
            <input type="checkbox" name="tt_allow_duet" value="1"> Duet
          </label>
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer">
            <input type="checkbox" name="tt_allow_stitch" value="1"> Stitch
          </label>
        </div>
      </div>

      <label style="display:flex;align-items:flex-start;gap:8px;font-size:.78rem;color:#334155;background:#fefce8;border:1px solid #fde047;padding:10px 12px;border-radius:10px;cursor:pointer">
        <input type="checkbox" name="tt_confirm_publish" id="ttModalConfirm" value="1" required onchange="updateTikTokSubmitState()" style="margin-top:2px">
        <span>By posting, you agree to <a href="https://www.tiktok.com/legal/page/global/music-usage-confirmation/en" target="_blank" rel="noopener" style="color:#2563eb;text-decoration:underline">TikTok's Music Usage Confirmation</a> and confirm publishing/uploading this video to your connected TikTok account.</span>
      </label>

      <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:4px">
        <button type="button" onclick="closeTikTokPublishModal()" class="btn" style="padding:8px 14px;font-size:.82rem;background:#e2e8f0;color:#0f172a;border:0">Cancel</button>
        <button type="submit" id="ttModalSubmitBtn" disabled class="btn" style="padding:8px 16px;font-size:.82rem;background:#0E0C24;color:#fff;border:0;font-weight:700;opacity:.5;cursor:not-allowed">🎵 Confirm &amp; Publish to TikTok</button>
      </div>
    </form>
  </div>
</div>

<script>
function openTikTokPublishModal(reelId, title, caption, videoUrl) {
  var m = document.getElementById('ttPublishModal');
  if (!m) return;
  document.getElementById('ttModalReelId').value = reelId;
  document.getElementById('ttModalTitle').textContent = title || 'TikTok Video';
  document.getElementById('ttModalCaption').value = caption || title || '';
  var v = document.getElementById('ttModalPreview');
  if (v) { v.src = videoUrl || ''; try { v.load(); } catch(e){} }
  document.getElementById('ttModalPrivacy').value = '';
  document.getElementById('ttModalConfirm').checked = false;
  updateTikTokSubmitState();
  m.style.display = 'flex';
}
function closeTikTokPublishModal() {
  var m = document.getElementById('ttPublishModal');
  if (m) m.style.display = 'none';
  var v = document.getElementById('ttModalPreview');
  if (v) { try { v.pause(); } catch(e){} }
}
function updateTikTokSubmitState() {
  var priv = document.getElementById('ttModalPrivacy').value;
  var conf = document.getElementById('ttModalConfirm').checked;
  var btn  = document.getElementById('ttModalSubmitBtn');
  var ready = (priv !== '' && conf);
  btn.disabled = !ready;
  btn.style.opacity = ready ? '1' : '.5';
  btn.style.cursor = ready ? 'pointer' : 'not-allowed';
}
document.getElementById('ttPublishForm').addEventListener('submit', function() {
  var btn = document.getElementById('ttModalSubmitBtn');
  if (btn) { btn.disabled = true; btn.textContent = '⏳ Uploading to TikTok...'; }
});
</script>
