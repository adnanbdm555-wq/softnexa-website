<?php
/* ============================================================
   SoftNexa Solutions — Autonomous AI Proposal-Ready Agent
   Detects high-intent / buying-signal WhatsApp leads automatically
   and prepares a tailored WhatsApp + Printable PDF Scope Proposal
   stored in `auto_proposals` ready for 1-click dispatch!
   ============================================================ */

require_once __DIR__ . '/config.php';

function init_auto_proposals_table() {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS auto_proposals (
            id INT AUTO_INCREMENT PRIMARY KEY,
            phone VARCHAR(60) NOT NULL,
            client_name VARCHAR(160) DEFAULT '',
            detected_service VARCHAR(180) DEFAULT '',
            currency VARCHAR(16) DEFAULT 'PKR',
            trigger_reason VARCHAR(200) DEFAULT '',
            whatsapp_pitch MEDIUMTEXT NOT NULL,
            full_proposal_html MEDIUMTEXT,
            status ENUM('ready','sent','dismissed') DEFAULT 'ready',
            sent_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_phone_created (phone, created_at),
            INDEX idx_status (status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    } catch (Exception $e) {
        error_log('init_auto_proposals_table error: ' . $e->getMessage());
    }
}

/**
 * Detects whether a WhatsApp client's conversation shows proposal-ready buying intent.
 * Returns a short reason string if ready, or '' if not ready yet.
 */
function detect_proposal_intent($latestMsg, $recentHistory = []) {
    $allUserText = trim((string)$latestMsg);
    $userTurns = 0;
    foreach ($recentHistory as $h) {
        if (($h['role'] ?? '') === 'user') {
            $userTurns++;
            $allUserText .= ' ' . (string)($h['content'] ?? '');
        }
    }
    $lowerLatest = mb_strtolower((string)$latestMsg);
    $lowerAll    = mb_strtolower($allUserText);

    // Never trigger on job/vacancy seekers or rejections
    if (preg_match('/\b(vacancy|vacancies|job|hiring|cv|resume|internship|not interested|no thanks|nahi chahiye|stop|unsubscribe)\b/i', $lowerAll)) {
        return '';
    }

    // High-intent explicit buying/quote/proposal signals
    if (preg_match('/\b(proposal|quote|quotation|estimate|package|packages|price|cost|charges|rate|budget|kharcha|kitna|kitne|pese|paise|blueprint|scope)\b/i', $lowerLatest)) {
        return 'Client asked for pricing / proposal / scope';
    }
    if (preg_match('/\b(live demo|demo chahiye|want a|banwana hai|banwana chahta|need a|looking for|wordpress|shopify|erp|pos|crm|whatsapp bot|ai bot|ai sales bot|ecommerce|e-commerce|website|mobile app|flutter|salon|clinic|restaurant|school)\b/i', $lowerLatest)) {
        return 'Client requested a specific software / demo';
    }
    if ($userTurns >= 2 && preg_match('/\b(interested|details|batao|batayein|start|meeting|call|branch|branches|products|orders|store|business|company)\b/i', $lowerAll)) {
        return 'Multi-turn engaged business lead';
    }
    return '';
}

function detect_currency_from_phone($phone) {
    $p = preg_replace('/[^0-9]/', '', (string)$phone);
    if (strpos($p, '971') === 0) return 'AED';
    if (strpos($p, '966') === 0) return 'SAR';
    if (strpos($p, '44') === 0)  return 'GBP';
    if (strpos($p, '1') === 0)   return 'USD';
    return 'PKR';
}

function generate_auto_proposal_for_phone($phone, $clientName = '', $recentHistory = [], $triggerReason = '', $forceNew = false) {
    init_auto_proposals_table();
    $cleanPhone = preg_replace('/[^0-9]/', '', (string)$phone);
    if ($cleanPhone === '' || strlen($cleanPhone) < 8) {
        return ['ok' => false, 'message' => 'Invalid phone number'];
    }

    // Prevent duplicate auto-proposals within 24 hours unless forced
    if (!$forceNew) {
        try {
            $chk = db()->prepare("SELECT id, status FROM auto_proposals WHERE phone = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) ORDER BY id DESC LIMIT 1");
            $chk->execute([$cleanPhone]);
            if ($chk->fetch()) {
                return ['ok' => true, 'skipped' => true, 'message' => 'Proposal already prepared within 24h'];
            }
        } catch (Exception $e) {}
    }

    // Load chat transcript from wa_messages if history wasn't passed
    if (empty($recentHistory)) {
        try {
            $st = db()->prepare("SELECT direction, message, name FROM wa_messages WHERE phone = ? ORDER BY id DESC LIMIT 14");
            $st->execute([$cleanPhone]);
            $rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
            foreach ($rows as $r) {
                if ($clientName === '' && $r['direction'] === 'in' && !empty($r['name'])) {
                    $clientName = $r['name'];
                }
                $recentHistory[] = [
                    'role'    => ($r['direction'] === 'in') ? 'user' : 'model',
                    'content' => (string)$r['message']
                ];
            }
        } catch (Exception $e) {}
    }

    if ($clientName === '' || strtolower($clientName) === 'whatsapp client') {
        $clientName = 'Valued Client';
    }

    $transcript = '';
    foreach ($recentHistory as $h) {
        $who = (($h['role'] ?? '') === 'user') ? 'Client' : 'SoftNexa AI';
        $transcript .= "{$who}: " . trim((string)($h['content'] ?? '')) . "\n";
    }
    if (trim($transcript) === '') {
        return ['ok' => false, 'message' => 'No chat history found for this number'];
    }

    $currency = detect_currency_from_phone($cleanPhone);
    $isPk     = ($currency === 'PKR');
    $langHint = $isPk
        ? 'Natural Pakistani Business Mix (crisp English headings/bullets with warm Roman Urdu greeting & closing)'
        : 'Executive, clean international English';

    $priceGuide = ($currency === 'PKR')
        ? 'Setup: PKR 95,000 – 185,000 (depends on final modules; 50% advance, 50% on launch) + Optional Monthly AI/Cloud Support Retainer: PKR 18,000 – 25,000/month'
        : (($currency === 'AED')
            ? 'Setup: AED 4,500 – 9,500 (50% kickoff, 50% launch) + Optional Monthly Support Retainer: AED 750 – 1,200/month'
            : 'Setup: USD 1,800 – 4,500 (50% kickoff, 50% launch) + Optional Monthly Support Retainer: USD 250 – 450/month');

    $systemPrompt = "You are SoftNexa Solutions' Senior Solutions Architect & Deal Closer (softnexasolution.com — Karachi, serving Pakistan, UAE, UK & USA).
Based on a real WhatsApp lead's chat transcript, prepare a ready-to-send custom Scope Proposal.

RETURN STRICT JSON ONLY with these exact keys:
{
  \"detected_service\": \"Short tailored project title (e.g., 24/7 WhatsApp AI Sales Bot + CRM or Multi-Branch Retail POS & ERP)\",
  \"whatsapp_pitch\": \"Ready-to-send WhatsApp proposal message (160-240 words, single *asterisks* for bold, NO **double stars**, clean emojis, includes: 1) Warm greeting to client, 2) 4 tailored deliverables/modules based on what they asked, 3) 2-3 week milestone timeline, 4) Suggested fixed investment range + optional monthly support retainer using {$priceGuide}, 5) Clear next step: 10-min Live Demo call at +92 335 5556290 or confirm 50% kickoff to start this week)\",
  \"full_proposal_html\": \"Clean executive HTML body (ONLY <h3>, <p>, <ul>, <li>, <table>, <tr>, <th>, <td>, <strong> — NO html/head/body/script tags) containing: Executive Summary, Tailored Scope & Modules, 3-Week Delivery Roadmap table, Investment & Payment Milestones ({$priceGuide}), and 100% Source Code Ownership Guarantee.\"
}

Language for whatsapp_pitch: {$langHint}.
Language for full_proposal_html: Clean executive English.
Always sound confident, consultative, and high-trust. Reference exact details the client mentioned in their chat!";

    $userPrompt = "Client Name: {$clientName}
Phone: +{$cleanPhone}
Currency: {$currency}
Trigger Reason: {$triggerReason}

WhatsApp Chat Transcript:
{$transcript}";

    $geminiKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
    $parsed    = null;

    if ($geminiKey !== '') {
        $models = array_values(array_unique(array_filter([
            trim((string)setting('gemini_working_model', '')),
            'v1beta/models/gemini-2.5-flash',
            'v1beta/models/gemini-2.0-flash',
            'v1beta/models/gemini-2.5-flash-lite'
        ])));
        $payload = json_encode([
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents'          => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
            'generationConfig'  => [
                'temperature'      => 0.55,
                'maxOutputTokens'  => 2400,
                'responseMimeType' => 'application/json'
            ]
        ]);

        foreach ($models as $ep) {
            $ch = curl_init("https://generativelanguage.googleapis.com/{$ep}:generateContent?key=" . urlencode($geminiKey));
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 22,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
            ]);
            $res  = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && $res) {
                $j = json_decode($res, true);
                $txt = trim((string)($j['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                if ($txt !== '') {
                    $txt = preg_replace('/^```(?:json)?\s*/i', '', $txt);
                    $txt = preg_replace('/\s*```$/', '', $txt);
                    $cand = json_decode($txt, true);
                    if (is_array($cand) && !empty($cand['whatsapp_pitch'])) {
                        $parsed = $cand;
                        break;
                    }
                }
            }
        }
    }

    // Fallback template if Gemini unavailable
    if (!$parsed) {
        $detSvc = 'Custom Business Software & 24/7 WhatsApp AI Automation';
        $waPitch = "Assalam-o-Alaikum *{$clientName}*! 👋\n\n"
            . "Aap ki inquiry ke mutabiq *SoftNexa Solutions* ne aap ke liye tailored *Scope Proposal* tayyar kar liya hai:\n\n"
            . "✅ *Core Modules:*\n"
            . "• Custom Dashboard & Admin Control Panel\n"
            . "• 24/7 Official Meta WhatsApp AI Automation (English + Roman Urdu + Voice Notes)\n"
            . "• Live CRM, Order/Lead Tracking & Automated Alerts\n"
            . "• Cloud Deployment, Security & Full Team Training\n\n"
            . "⚡ *Delivery Timeline:* 2–3 Weeks (weekly live staging demos)\n"
            . "💼 *Estimated Investment:* {$priceGuide}\n"
            . "🔒 *100% Custom Code Ownership* — zero per-user seat fees.\n\n"
            . "Kya hum aaj 10-min Live Demo call kar lein taake final scope lock karein? Direct Call: *+92 335 5556290* | Demos: https://softnexasolution.com/demos 🚀";
        $fullHtml = "<h3>Executive Proposal for " . htmlspecialchars($clientName) . "</h3>"
            . "<p>SoftNexa Solutions proposes a bespoke, cloud-hosted software and AI automation solution tailored to your operational workflows, delivered in 2–3 weeks with weekly live staging previews.</p>"
            . "<h3>Core Deliverables</h3><ul><li>Custom Web Portal &amp; Admin Dashboard</li><li>24/7 Official Meta WhatsApp AI Assistant &amp; CRM Sync</li><li>Role-based Staff Access &amp; Live Reporting</li><li>Cloud Deployment, SSL &amp; Post-Launch Support</li></ul>"
            . "<h3>Investment &amp; Terms</h3><p>{$priceGuide}. 100% source code ownership transferred upon completion.</p>";
    } else {
        $detSvc  = mb_substr(trim((string)($parsed['detected_service'] ?? 'Custom Software & AI Solution')), 0, 175);
        $waPitch = preg_replace('/\*\*(.+?)\*\*/s', '*$1*', trim((string)$parsed['whatsapp_pitch']));
        $fullHtml = trim((string)($parsed['full_proposal_html'] ?? ''));
        $fullHtml = preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $fullHtml);
    }

    $ins = db()->prepare("INSERT INTO auto_proposals (phone, client_name, detected_service, currency, trigger_reason, whatsapp_pitch, full_proposal_html, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'ready')");
    $ins->execute([$cleanPhone, mb_substr($clientName, 0, 155), $detSvc, $currency, mb_substr($triggerReason ?: 'Buying intent detected', 0, 195), $waPitch, $fullHtml]);
    $propId = (int)db()->lastInsertId();

    // Email admin alert so Adnan can review & 1-click send immediately
    try {
        $mailHtml = "<h2>🔥 Auto-Proposal Ready to Send!</h2>"
            . "<p><b>Client:</b> " . htmlspecialchars($clientName) . " (+{$cleanPhone})</p>"
            . "<p><b>Detected Project:</b> " . htmlspecialchars($detSvc) . "</p>"
            . "<p><b>Why Triggered:</b> " . htmlspecialchars($triggerReason) . "</p>"
            . "<pre style='background:#f8fafc;padding:14px;border-radius:10px;white-space:pre-wrap;font-family:sans-serif'>" . htmlspecialchars($waPitch) . "</pre>"
            . "<p><a href='https://softnexasolution.com/admin/whatsapp_bot.php#auto-proposals' style='display:inline-block;padding:10px 18px;background:#25D366;color:#fff;text-decoration:none;border-radius:8px;font-weight:bold'>Review &amp; 1-Click Send on WhatsApp &rarr;</a></p>";
        send_html_email(NOTIFY_EMAIL, "🔥 Proposal Auto-Ready: {$clientName} ({$detSvc})", $mailHtml);
    } catch (Exception $e) {}

    return [
        'ok'      => true,
        'id'      => $propId,
        'phone'   => $cleanPhone,
        'service' => $detSvc,
        'message' => "✅ Proposal ready for {$clientName} (+{$cleanPhone})"
    ];
}

function maybe_prepare_auto_proposal_for_chat($phone, $clientName, $latestMsg, $recentHistory = []) {
    try {
        if (setting('auto_proposal_enabled', '1') !== '1') return false;
        $reason = detect_proposal_intent($latestMsg, $recentHistory);
        if ($reason === '') return false;
        return generate_auto_proposal_for_phone($phone, $clientName, $recentHistory, $reason, false);
    } catch (Exception $e) {
        error_log('Auto-Proposal hook error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Scans the latest active WhatsApp conversations and auto-prepares proposals for any hot leads
 * that don't have a proposal yet (used by 1-click Admin scan button).
 */
function scan_and_prepare_hot_lead_proposals($maxToGenerate = 5) {
    init_auto_proposals_table();
    $created = [];
    try {
        $st = db()->query("SELECT phone, MAX(id) AS last_id FROM wa_messages WHERE direction = 'in' AND phone REGEXP '^[0-9]{9,15}$' GROUP BY phone ORDER BY last_id DESC LIMIT 20");
        $phones = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($phones as $row) {
            if (count($created) >= $maxToGenerate) break;
            $ph = $row['phone'];
            $chk = db()->prepare("SELECT id FROM auto_proposals WHERE phone = ? LIMIT 1");
            $chk->execute([$ph]);
            if ($chk->fetch()) continue;

            $hSt = db()->prepare("SELECT direction, message, name FROM wa_messages WHERE phone = ? ORDER BY id DESC LIMIT 10");
            $hSt->execute([$ph]);
            $msgs = array_reverse($hSt->fetchAll(PDO::FETCH_ASSOC));
            $hist = [];
            $cName = '';
            $latestIn = '';
            foreach ($msgs as $m) {
                if ($m['direction'] === 'in') {
                    if ($cName === '' && !empty($m['name'])) $cName = $m['name'];
                    $latestIn = (string)$m['message'];
                }
                $hist[] = ['role' => ($m['direction'] === 'in' ? 'user' : 'model'), 'content' => (string)$m['message']];
            }
            $reason = detect_proposal_intent($latestIn, $hist);
            if ($reason !== '') {
                $r = generate_auto_proposal_for_phone($ph, $cName, $hist, $reason, true);
                if (!empty($r['ok'])) $created[] = $r;
            }
        }
    } catch (Exception $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
    return ['ok' => true, 'count' => count($created), 'created' => $created];
}
