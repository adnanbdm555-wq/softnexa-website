<?php
/* ============================================================
   SoftNexa Solutions — 24/7 Gemini AI Webhook for
   Facebook Messenger (SoftNexa Page) + Instagram DM (@adnan_promotion)
   Webhook URL: https://softnexasolution.com/api/meta_social_webhook.php
   Verify Token: softnexa_wa_bot_2026
   ============================================================ */
require_once __DIR__ . '/config.php';

init_whatsapp_tables();

$verifyToken = setting('wa_verify_token', 'softnexa_wa_bot_2026');

/* 1. META WEBHOOK VERIFICATION (GET) & LIVE TEST GATEWAY */
$isTest = false;
$channel = 'fb';
$senderId = '';
$msgText = '';
$msgId = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    if (isset($_GET['hub_mode']) || isset($_GET['hub.mode'])) {
        $mode      = $_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '';
        $token     = $_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '';
        $challenge = $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '';
        if ($mode === 'subscribe' && $token === $verifyToken) {
            http_response_code(200);
            header('Content-Type: text/plain');
            echo $challenge;
            exit;
        }
        http_response_code(403);
        echo 'Verification token mismatch';
        exit;
    } elseif (isset($_GET['query'])) {
        $isTest   = true;
        $channel  = (($_GET['channel'] ?? 'fb') === 'ig') ? 'ig' : 'fb';
        $senderId = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_GET['sender'] ?? 'test_user_1'));
        $msgText  = trim((string)$_GET['query']);
        $msgId    = 'test_' . bin2hex(random_bytes(5));
    } else {
        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'service' => 'SoftNexa Messenger & Instagram AI Webhook']);
        exit;
    }
}

$rawInput = '';
if (!$isTest) {
    $rawInput = (string)file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!is_array($data)) {
        http_response_code(200);
        echo json_encode(['status' => 'ignored_empty']);
        exit;
    }
    $obj = (string)($data['object'] ?? '');
    if ($obj === 'instagram') $channel = 'ig';
    elseif ($obj === 'page') $channel = 'fb';
    else {
        http_response_code(200);
        echo json_encode(['status' => 'ignored_object']);
        exit;
    }

    $event = $data['entry'][0]['messaging'][0] ?? null;
    if (!$event || empty($event['message']) || !empty($event['message']['is_echo'])) {
        http_response_code(200);
        echo json_encode(['status' => 'ignored_echo_or_delivery']);
        exit;
    }
    $senderId = (string)($event['sender']['id'] ?? '');
    $msgId    = (string)($event['message']['mid'] ?? ('ms_' . bin2hex(random_bytes(6))));
    $msgText  = trim((string)($event['message']['text'] ?? ''));

    if ($senderId === '' || $msgText === '') {
        http_response_code(200);
        echo json_encode(['status' => 'ignored_non_text']);
        exit;
    }
}

$threadKey = $channel . '_' . $senderId;
$channelLabel = ($channel === 'ig') ? 'Instagram DM' : 'FB Messenger';

// Deduplication
if ($msgId !== '' && !$isTest) {
    try {
        $chk = db()->prepare("SELECT id FROM wa_messages WHERE wa_msg_id = ? LIMIT 1");
        $chk->execute([$msgId]);
        if ($chk->fetch()) {
            http_response_code(200);
            echo json_encode(['status' => 'already_processed']);
            exit;
        }
    } catch (Exception $e) {}
}

// Log incoming message into unified wa_messages dashboard table
try {
    db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'in', ?, ?, 'received')")
        ->execute([$msgId, $threadKey, $channelLabel, $msgText, $rawInput]);
} catch (Exception $e) {}

// Check pause list
$paused = json_decode((string)setting('wa_paused_phones', '[]'), true);
if (!is_array($paused)) $paused = [];
if (in_array($threadKey, $paused)) {
    http_response_code(200);
    echo json_encode(['status' => 'chat_paused']);
    exit;
}

// Load last 8 turns for memory
$history = [];
try {
    $st = db()->prepare("SELECT direction, message FROM wa_messages WHERE phone = ? ORDER BY id DESC LIMIT 8");
    $st->execute([$threadKey]);
    foreach (array_reverse($st->fetchAll(PDO::FETCH_ASSOC)) as $r) {
        $history[] = ['role' => ($r['direction'] === 'in' ? 'user' : 'model'), 'content' => $r['message']];
    }
} catch (Exception $e) {}

// Opt-out guard
$msgLower = mb_strtolower($msgText);
if (preg_match('/\b(not interested|no thanks|nahi chahiye|nhe chahiye|stop|unsubscribe)\b/i', $msgLower)) {
    $paused[] = $threadKey;
    set_setting('wa_paused_phones', json_encode(array_values(array_unique($paused))));
    $aiReply = "No problem at all, thank you for your time! Wishing you great success with your business. 🙏";
    $llmUsed = false;
} else {
    $systemPrompt = "You are a consultant from the SoftNexa Solutions team (softnexasolution.com), Karachi, Pakistan, replying to a client on {$channelLabel}. Always represent yourself strictly as 'SoftNexa team' / 'SoftNexa Solutions' (NEVER mention any personal name like Adnan).

HOW REAL HUMANS REPLY ON SOCIAL DM (FOLLOW STRICTLY):
1. ULTRA-SHORT & PUNCHY: Reply in 1 to 2 short sentences MAX (under 35 words!). Never write long paragraphs or use **double stars**. At most 1 emoji.
2. Answer their exact message warmly and ask ONE easy follow-up question.
3. If they ask 'what services do you offer?' / 'or kia services hain?', list all 9 SoftNexa services briefly (Web Apps, Mobile Apps, Custom ERP/CRM/POS, E-Commerce, 24/7 AI WhatsApp Bots, Data Dashboards, UI/UX, Digital/Social Media Marketing, Cloud Support) + 54 live demos: https://softnexasolution.com/demos
4. Delivery: 2–3 weeks. Never quote fixed PKR/USD prices — offer a free 48-hour scope blueprint.
5. Whenever they seem interested or ask to discuss a project/pricing, or whenever you mention WhatsApp, ALWAYS include BOTH numbers explicitly: WhatsApp +92 335 5556290 and Direct Call +92 333 2321200 (NEVER mention WhatsApp without writing +92 335 5556290!).
6. Match their exact language (Roman Urdu, Urdu, or English).";

    $geminiKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
    $aiReply = '';
    $llmUsed = false;

    if ($geminiKey !== '') {
        $models = array_values(array_unique(array_filter([
            trim((string)setting('gemini_working_model', '')),
            'v1beta/models/gemini-3.5-flash-lite',
            'v1beta/models/gemini-3.8-flash',
            'v1beta/models/gemini-3-flash-preview'
        ])));
        $contents = [];
        foreach ($history as $h) {
            $t = trim((string)$h['content']);
            if ($t === '') continue;
            $role = ($h['role'] === 'model') ? 'model' : 'user';
            if (empty($contents) && $role === 'model') continue;
            $li = count($contents) - 1;
            if ($li >= 0 && $contents[$li]['role'] === $role) $contents[$li]['parts'][0]['text'] .= "\n" . $t;
            else $contents[] = ['role' => $role, 'parts' => [['text' => $t]]];
        }
        $li = count($contents) - 1;
        if ($li >= 0 && $contents[$li]['role'] === 'user') $contents[$li]['parts'][0]['text'] .= "\n" . $msgText;
        else $contents[] = ['role' => 'user', 'parts' => [['text' => $msgText]]];

        foreach ($models as $ep) {
            $payload = json_encode([
                'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents'          => $contents,
                'generationConfig'  => ['temperature' => 0.72, 'maxOutputTokens' => 2000]
            ]);
            $ch = curl_init("https://generativelanguage.googleapis.com/{$ep}:generateContent?key=" . urlencode($geminiKey));
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && $res) {
                $j = json_decode($res, true);
                $txt = trim((string)($j['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                if ($txt !== '') {
                    $aiReply = str_replace('**', '', $txt);
                    $llmUsed = true;
                    break;
                }
            }
        }
    }

    if ($aiReply === '') {
        $aiReply = "Assalam-o-Alaikum! SoftNexa Solutions mein khush aamdeed. Aap apne business ke liye kis cheez par kaam karwana chahte hain? Direct discussion ke liye WhatsApp +92 335 5556290 ya call +92 333 2321200 par bhi rabta kar sakte hain! 😊";
    }
}

// Log outgoing reply
try {
    db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'out', ?, ?, 'sent')")
        ->execute(['out_' . bin2hex(random_bytes(6)), $threadKey, 'SoftNexa AI', $aiReply, $channelLabel]);
} catch (Exception $e) {}

if ($isTest) {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'channel' => $channelLabel, 'reply' => $aiReply, 'llm_used' => $llmUsed]);
    exit;
}

// Resolve Page Access Token from Never-Expiring System User Token (cached)
$rawTok = trim((string)setting('fb_page_token', ''));
$pageTok = trim((string)setting('fb_resolved_page_token', ''));
if ($pageTok === '' && $rawTok !== '') {
    $chA = curl_init("https://graph.facebook.com/v21.0/me/accounts?fields=id,name,access_token&access_token=" . urlencode($rawTok));
    curl_setopt_array($chA, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_SSL_VERIFYPEER => false]);
    $aRes = json_decode((string)curl_exec($chA), true);
    curl_close($chA);
    $pageTok = !empty($aRes['data'][0]['access_token']) ? $aRes['data'][0]['access_token'] : $rawTok;
    if (!empty($aRes['data'][0]['access_token'])) {
        try { set_setting('fb_resolved_page_token', $pageTok); } catch (Exception $e) {}
    }
}

// Dispatch reply via Meta Send API (works for BOTH Messenger & Instagram DM!)
$sendOk = false;
if ($pageTok !== '') {
    $chS = curl_init("https://graph.facebook.com/v21.0/me/messages?access_token=" . urlencode($pageTok));
    curl_setopt_array($chS, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode([
            'recipient' => ['id' => $senderId],
            'message'   => ['text' => $aiReply]
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
    ]);
    $sRes = curl_exec($chS);
    $sCode = (int)curl_getinfo($chS, CURLINFO_HTTP_CODE);
    curl_close($chS);
    $sendOk = ($sCode >= 200 && $sCode < 300);
}

http_response_code(200);
header('Content-Type: application/json');
echo json_encode(['ok' => $sendOk, 'channel' => $channelLabel, 'reply' => $aiReply]);
exit;
