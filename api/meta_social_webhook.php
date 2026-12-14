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

    $event = null;
    $webhookPageId = '';
    $isComment = false;
    $commentId = '';
    $senderName = '';

    foreach (($data['entry'] ?? []) as $entryItem) {
        $entryPageId = (string)($entryItem['id'] ?? '');

        // 1. Direct Messenger / Instagram DM messages, postbacks (Get Started / Ad CTA), and referrals
        if (!empty($entryItem['messaging']) && is_array($entryItem['messaging'])) {
            foreach ($entryItem['messaging'] as $mItem) {
                $hasMsg      = !empty($mItem['message']) && empty($mItem['message']['is_echo']);
                $hasPostback = !empty($mItem['postback']);
                $hasReferral = !empty($mItem['referral']) && empty($mItem['message']);
                if ($hasMsg || $hasPostback || $hasReferral) {
                    $event = $mItem;
                    $webhookPageId = $entryPageId;
                    break 2;
                }
            }
        }

        // 2. Facebook Page Feed / Reel Comments & Instagram Comments
        if (!empty($entryItem['changes']) && is_array($entryItem['changes'])) {
            foreach ($entryItem['changes'] as $chItem) {
                $field = (string)($chItem['field'] ?? '');
                $val   = $chItem['value'] ?? [];

                // Facebook Post / Reel Comment (field: 'feed')
                if ($field === 'feed' && ($val['item'] ?? '') === 'comment' && ($val['verb'] ?? '') === 'add') {
                    $cId = (string)($val['comment_id'] ?? '');
                    $fromId = (string)($val['from']['id'] ?? '');
                    $myPageId = trim((string)setting('fb_page_id', ''));

                    // Prevent replying to ourselves
                    if ($fromId !== '' && ($fromId === $entryPageId || ($myPageId !== '' && $fromId === $myPageId))) {
                        continue;
                    }

                    $isComment     = true;
                    $channel       = 'fb';
                    $commentId     = $cId;
                    $senderId      = $fromId;
                    $senderName    = (string)($val['from']['name'] ?? 'Commenter');
                    $msgText       = trim((string)($val['message'] ?? ''));
                    $msgId         = 'cmt_' . ($cId !== '' ? $cId : bin2hex(random_bytes(6)));
                    $webhookPageId = $entryPageId;
                    break 2;
                }

                // Instagram Post / Reel Comment (field: 'comments')
                if ($field === 'comments') {
                    $cId = (string)($val['id'] ?? '');
                    $fromId = (string)($val['from']['id'] ?? '');
                    $myIgId = trim((string)setting('ig_user_id', ''));

                    // Prevent replying to our own Instagram replies (avoids reply loops)
                    if ($fromId !== '' && ($fromId === $entryPageId || ($myIgId !== '' && $fromId === $myIgId))) {
                        continue;
                    }

                    $isComment     = true;
                    $channel       = 'ig';
                    $commentId     = $cId;
                    $senderId      = $fromId;
                    $senderName    = (string)($val['from']['username'] ?? 'IG Commenter');
                    $msgText       = trim((string)($val['text'] ?? ''));
                    $msgId         = 'ig_cmt_' . ($cId !== '' ? $cId : bin2hex(random_bytes(6)));
                    $webhookPageId = $entryPageId;
                    break 2;
                }
            }
        }
    }

    if (!$isComment) {
        if (!$event) {
            http_response_code(200);
            echo json_encode(['status' => 'ignored_echo_or_delivery']);
            exit;
        }
        $senderId   = (string)($event['sender']['id'] ?? '');
        $msgId      = (string)($event['message']['mid'] ?? ('ms_' . bin2hex(random_bytes(6))));
        $msgText    = trim((string)($event['message']['text'] ?? ''));
        if ($msgText === '' && !empty($event['postback'])) {
            $msgText = trim((string)($event['postback']['title'] ?? $event['postback']['payload'] ?? 'Hi'));
        }
        if ($msgText === '' && !empty($event['referral'])) {
            $refAd   = trim((string)($event['referral']['ad_id'] ?? $event['referral']['ref'] ?? ''));
            $msgText = $refAd !== '' ? ('[Ad Referral] Hi, I saw your ad (' . $refAd . ')') : '[Ad Referral] Hi, I saw your ad';
        }
        $senderName = $channel === 'ig' ? 'Instagram User' : 'Messenger User';
    }

    if ($senderId === '' || $msgText === '') {
        http_response_code(200);
        echo json_encode(['status' => 'ignored_non_text']);
        exit;
    }
}

$threadKey = $isComment ? ('cmt_' . $commentId) : ($channel . '_' . $senderId);
$channelLabel = $isComment ? (($channel === 'ig') ? 'Instagram Reel/Post Comment' : 'FB Reel/Post Comment') : (($channel === 'ig') ? 'Instagram DM' : 'FB Messenger');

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
        ->execute([$msgId, $threadKey, $senderName ?: $channelLabel, $msgText, $rawInput]);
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
    if ($isComment) {
        $systemPrompt = "You are a senior tech consultant from the SoftNexa Solutions team (softnexasolution.com), Karachi, Pakistan, replying publicly to a user comment on our Facebook/Instagram Reel/Post. Always represent yourself strictly as 'SoftNexa team' / 'SoftNexa Solutions' (NEVER mention any personal name like Adnan).

HOW REAL EXPERT SOCIAL MANAGERS REPLY TO COMMENTS (FOLLOW STRICTLY):
1. ULTRA-CONCISE & HELPFUL: Reply in 1 to 2 clear, punchy sentences (under 30 words!). Never use **double stars** or markdown bold. At most 1 emoji.
2. Direct answers to frequent questions:
   - Location / Office ('Where is your office?'): SoftNexa is based in Karachi, Pakistan.
   - Tech stack (.NET, PHP/Laravel, Node.js, Python, React, Next.js, Cloud): We build custom web apps, ERPs, and mobile apps tailored to your requirements, hosted on secure, high-speed cloud infrastructure.
   - Pricing / Services: Custom development delivered in 2–3 weeks with free 48-hour scope blueprint.
3. Always invite them to WhatsApp: +92 335 5556290 or Call: +92 333 2321200 to discuss their requirements.
4. Match their exact language (English, Roman Urdu, or Urdu).";
    } else {
        $systemPrompt = "You are a consultant from the SoftNexa Solutions team (softnexasolution.com), Karachi, Pakistan, replying to a client on {$channelLabel}. Always represent yourself strictly as 'SoftNexa team' / 'SoftNexa Solutions' (NEVER mention any personal name like Adnan).

HOW REAL HUMANS REPLY ON SOCIAL DM (FOLLOW STRICTLY):
1. ULTRA-SHORT & PUNCHY: Reply in 1 to 2 short sentences MAX (under 35 words!). Never write long paragraphs or use **double stars**. At most 1 emoji.
2. Answer their exact message warmly and ask ONE easy follow-up question.
3. If they ask 'what services do you offer?' / 'or kia services hain?', list all 9 SoftNexa services briefly (Web Apps, Mobile Apps, Custom ERP/CRM/POS, E-Commerce, 24/7 AI WhatsApp Bots, Data Dashboards, UI/UX, Digital/Social Media Marketing, Cloud Support) + 54 live demos: https://softnexasolution.com/demos
4. Delivery: 2–3 weeks. Never quote fixed PKR/USD prices — offer a free 48-hour scope blueprint.
5. Whenever they seem interested or ask to discuss a project/pricing, or whenever you mention WhatsApp, ALWAYS include BOTH numbers explicitly: WhatsApp +92 335 5556290 and Direct Call +92 333 2321200 (NEVER mention WhatsApp without writing +92 335 5556290!).
6. Match their exact language (Roman Urdu, Urdu, or English).";
    }

    $geminiKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
    $aiReply = '';
    $llmUsed = false;

    if ($geminiKey !== '') {
        $models = array_values(array_unique(array_filter([
            trim((string)setting('gemini_working_model', '')),
            'v1beta/models/gemini-2.5-flash',
            'v1beta/models/gemini-2.0-flash',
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
        if ($isComment) {
            $aiReply = "Hello! We build custom web apps, ERPs, and software tailored to your needs. We are based in Karachi, Pakistan. Please WhatsApp us at +92 335 5556290 or call +92 333 2321200 to discuss your requirements!";
        } else {
            $aiReply = "Assalam-o-Alaikum! SoftNexa Solutions mein khush aamdeed. Aap apne business ke liye kis cheez par kaam karwana chahte hain? Direct discussion ke liye WhatsApp +92 335 5556290 ya call +92 333 2321200 par bhi rabta kar sakte hain! 😊";
        }
    }
}

if ($isTest) {
    // Log outgoing reply for test
    try {
        db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'out', ?, ?, 'sent')")
            ->execute(['out_' . bin2hex(random_bytes(6)), $threadKey, 'SoftNexa AI', $aiReply, $channelLabel]);
    } catch (Exception $e) {}
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'channel' => $channelLabel, 'reply' => $aiReply, 'llm_used' => $llmUsed]);
    exit;
}

// Helper to resolve Page Access Token from System User / User / Page Token
$resolvePageToken = function($rawTok, $targetPageId, $igAccountId = '') {
    if ($rawTok === '') return '';
    $chA = curl_init("https://graph.facebook.com/v21.0/me/accounts?fields=id,name,access_token,instagram_business_account{id}&access_token=" . urlencode($rawTok));
    curl_setopt_array($chA, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_SSL_VERIFYPEER => false]);
    $aRes = json_decode((string)curl_exec($chA), true);
    curl_close($chA);
    if (!empty($aRes['data']) && is_array($aRes['data'])) {
        $chosen = $aRes['data'][0];
        foreach ($aRes['data'] as $pg) {
            $pgId = (string)($pg['id'] ?? '');
            $pgIg = (string)($pg['instagram_business_account']['id'] ?? '');
            if ($igAccountId !== '' && $pgIg === $igAccountId) {
                $chosen = $pg;
                break;
            }
            if ($targetPageId !== '' && $targetPageId !== 'me' && $pgId === $targetPageId) {
                $chosen = $pg;
                break;
            }
        }
        if (!empty($chosen['access_token'])) {
            return $chosen['access_token'];
        }
    }
    return $rawTok;
};

// Helper to dispatch Graph API calls
$graphPost = function($url, $payload) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => is_array($payload) ? http_build_query($payload) : $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER     => is_array($payload) ? ['Content-Type: application/x-www-form-urlencoded'] : ['Content-Type: application/json']
    ]);
    $res  = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code >= 200 && $code < 300, $code, $res];
};

$sendMetaReply = function($tok, $recipientId, $text) use ($graphPost) {
    $url = "https://graph.facebook.com/v21.0/me/messages?access_token=" . urlencode($tok);
    $payload = json_encode([
        'messaging_type' => 'RESPONSE',
        'recipient'      => ['id' => $recipientId],
        'message'        => ['text' => $text]
    ]);
    return $graphPost($url, $payload);
};

$sendCommentReply = function($tok, $cId, $text, $chType) use ($graphPost) {
    if ($chType === 'ig') {
        $url = "https://graph.facebook.com/v21.0/" . urlencode($cId) . "/replies";
        return $graphPost($url, ['message' => $text, 'access_token' => $tok]);
    }
    // Facebook comment: Public reply
    $urlPub = "https://graph.facebook.com/v21.0/" . urlencode($cId) . "/comments";
    [$okPub, $codePub, $resPub] = $graphPost($urlPub, ['message' => $text, 'access_token' => $tok]);

    // Also send a Private Reply in Messenger (opens an inbox thread with the commenter).
    // Current Meta method: POST /me/messages with recipient.comment_id (old /private_replies is deprecated).
    $urlPriv = "https://graph.facebook.com/v21.0/me/messages?access_token=" . urlencode($tok);
    $privMsg = "Assalam o Alaikum! Aap ke comment ka shukriya 🙏\n\n" . $text
             . "\n\nDirect WhatsApp: +92 335 5556290 | Call: +92 333 2321200";
    $graphPost($urlPriv, json_encode([
        'recipient' => ['comment_id' => $cId],
        'message'   => ['text' => $privMsg]
    ]));

    return [$okPub, $codePub, $resPub];
};

$rawTok = trim((string)setting('fb_page_token', ''));
$igTargetId   = ($channel === 'ig' && $webhookPageId !== '') ? $webhookPageId : trim((string)setting('ig_user_id', ''));
$targetPageId = ($channel === 'fb' && $webhookPageId !== '') ? $webhookPageId : trim((string)setting('fb_page_id', ''));
$pageTok = trim((string)setting('fb_resolved_page_token', ''));

if ($pageTok === '' && $rawTok !== '') {
    $pageTok = $resolvePageToken($rawTok, $targetPageId, $igTargetId);
    if ($pageTok !== '' && $pageTok !== $rawTok) {
        try { set_setting('fb_resolved_page_token', $pageTok); } catch (Exception $e) {}
    }
}

// Dispatch reply
$sendOk = false;
$sCode = 0;
$sRes = '';

if ($pageTok !== '') {
    if ($isComment && $commentId !== '') {
        [$sendOk, $sCode, $sRes] = $sendCommentReply($pageTok, $commentId, $aiReply, $channel);
    } else {
        [$sendOk, $sCode, $sRes] = $sendMetaReply($pageTok, $senderId, $aiReply);
    }

    // If cached token failed (e.g. expired/stale), re-resolve from fb_page_token and retry once
    if (!$sendOk && $rawTok !== '') {
        $freshTok = $resolvePageToken($rawTok, $targetPageId, $igTargetId);
        if ($freshTok !== '' && $freshTok !== $pageTok) {
            $pageTok = $freshTok;
            try { set_setting('fb_resolved_page_token', $pageTok); } catch (Exception $e) {}
            if ($isComment && $commentId !== '') {
                [$sendOk, $sCode, $sRes] = $sendCommentReply($pageTok, $commentId, $aiReply, $channel);
            } else {
                [$sendOk, $sCode, $sRes] = $sendMetaReply($pageTok, $senderId, $aiReply);
            }
        }
    }
} else {
    $sRes = 'Missing fb_page_token in settings';
}

// Log outgoing reply with actual delivery status
try {
    $outStatus = $sendOk ? 'sent' : 'failed';
    $outMeta = $sendOk ? $channelLabel : ($channelLabel . ' | HTTP ' . $sCode . ': ' . mb_substr($sRes, 0, 500));
    db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'out', ?, ?, ?)")
        ->execute(['out_' . bin2hex(random_bytes(6)), $threadKey, 'SoftNexa AI', $aiReply, $outMeta, $outStatus]);
} catch (Exception $e) {}

http_response_code(200);
header('Content-Type: application/json');
$outJson = ['ok' => $sendOk, 'channel' => $channelLabel, 'reply' => $aiReply];
if (!$sendOk) {
    $outJson['meta_http'] = $sCode;
    $outJson['meta_error'] = json_decode($sRes, true) ?: $sRes;
}
echo json_encode($outJson);
exit;
