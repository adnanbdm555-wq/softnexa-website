<?php
/* ============================================================
   SoftNexa — Official WhatsApp Cloud API Webhook & AI Bot
   Handles Meta Webhook Verification (GET) and Incoming Messages (POST)
   Powered by Google Gemini 1.5 Flash + Conversational Fallback Engine
   ============================================================ */

require_once __DIR__ . '/config.php';

// Ensure table exists
init_whatsapp_tables();

$verifyToken = setting('wa_verify_token', 'softnexa_wa_bot_2026');

/* ------------------------------------------------------------
   1. META WEBHOOK VERIFICATION CHALLENGE (GET) & GATEWAYS
   ------------------------------------------------------------ */
$isGateway = false;
$msgText = '';
$senderPhone = '';
$senderName = 'WhatsApp Client';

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
        } else {
            http_response_code(403);
            echo 'Verification token mismatch';
            exit;
        }
    } elseif (isset($_GET['query']) || isset($_GET['text']) || isset($_GET['message'])) {
        $msgText     = trim((string)($_GET['query'] ?? $_GET['text'] ?? $_GET['message'] ?? ''));
        $senderPhone = preg_replace('/[^0-9]/', '', (string)($_GET['sender'] ?? $_GET['phone'] ?? '923355556290'));
        $senderName  = trim((string)($_GET['name'] ?? 'Client'));
        $isGateway   = true;
    } else {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

/* ------------------------------------------------------------
   2. INCOMING MESSAGES (POST)
   ------------------------------------------------------------ */
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$isGateway) {
    if (isset($_POST['query']) || isset($_POST['text']) || isset($_POST['message'])) {
        $msgText     = trim((string)($_POST['query'] ?? $_POST['text'] ?? $_POST['message'] ?? ''));
        $senderPhone = preg_replace('/[^0-9]/', '', (string)($_POST['sender'] ?? $_POST['phone'] ?? '923355556290'));
        $senderName  = trim((string)($_POST['name'] ?? 'Client'));
        $isGateway   = true;
    } elseif (!$data || !is_array($data)) {
        http_response_code(200);
        echo json_encode(['status' => 'ignored_no_json']);
        exit;
    }
}

if (!$isGateway && (!$data || !is_array($data))) {
    http_response_code(200);
    echo json_encode(['status' => 'ignored_no_json']);
    exit;
}

// Check if WhatsApp bot is globally enabled
$botEnabled = (int)setting('wa_bot_enabled', 1);
if ($botEnabled !== 1) {
    http_response_code(200);
    echo json_encode(['status' => 'bot_disabled_human_mode']);
    exit;
}

// Check per-chat human takeover / pause
$pausedPhones = json_decode((string)setting('wa_paused_phones', '[]'), true);
if (!is_array($pausedPhones)) $pausedPhones = [];

// Meta WhatsApp Cloud API standard structure
$entry   = $data['entry'][0] ?? [];
$changes = $entry['changes'][0]['value'] ?? [];
$message = $changes['messages'][0] ?? null;
$contact = $changes['contacts'][0] ?? null;

$metadata         = $changes['metadata'] ?? [];
$receivedOnPhone  = preg_replace('/[^0-9]/', '', (string)($metadata['display_phone_number'] ?? ''));
$recipientPhoneId = (string)($metadata['phone_number_id'] ?? '');

// Click-to-WhatsApp Ad Referral metadata (from Facebook/Instagram Ads)
$adReferral       = (is_array($message) && !empty($message['referral']) && is_array($message['referral'])) ? $message['referral'] : null;
$isMetaAdLead     = !empty($adReferral);
$adHeadline       = trim((string)($adReferral['headline'] ?? ''));
$adBody           = trim((string)($adReferral['body'] ?? ''));
$adSourceUrl      = trim((string)($adReferral['source_url'] ?? ''));

// Support third-party or generic gateway payloads if not Meta native
if ($isGateway) {
    // Already extracted from GET / POST params
    $msgId = 'gw_' . bin2hex(random_bytes(8));
} elseif (!$message && isset($data['message']) && (isset($data['phone']) || isset($data['sender']))) {
    $senderPhone = preg_replace('/[^0-9]/', '', (string)($data['phone'] ?? $data['sender']));
    $senderName  = (string)($data['name'] ?? 'WhatsApp Client');
    $msgText     = trim((string)$data['message']);
    $msgId       = (string)($data['id'] ?? ('gw_' . bin2hex(random_bytes(8))));
} elseif ($message) {
    $msgId       = (string)($message['id'] ?? '');
    $senderPhone = preg_replace('/[^0-9]/', '', (string)($message['from'] ?? ''));
    $senderName  = (string)($contact['profile']['name'] ?? 'WhatsApp Client');
    $msgType     = (string)($message['type'] ?? 'text');

    // Extract message body based on type (including Voice Notes / Audio!)
    $isVoiceNote = false;
    if ($msgType === 'text') {
        $msgText = trim((string)($message['text']['body'] ?? ''));
    } elseif ($msgType === 'button') {
        $msgText = trim((string)($message['button']['text'] ?? ''));
    } elseif ($msgType === 'interactive') {
        $msgText = trim((string)($message['interactive']['button_reply']['title'] ?? $message['interactive']['list_reply']['title'] ?? ''));
    } elseif ($msgType === 'audio' && !empty($message['audio']['id'])) {
        $isVoiceNote = true;
        $mediaId  = trim((string)$message['audio']['id']);
        $waTok    = trim((string)setting('wa_token', ''));
        $gKey     = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
        $spoken   = '';

        if ($waTok !== '' && $gKey !== '') {
            try {
                // 1. Fetch Meta media download URL
                $chM = curl_init('https://graph.facebook.com/v21.0/' . urlencode($mediaId));
                curl_setopt_array($chM, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $waTok]
                ]);
                $mRes  = curl_exec($chM);
                curl_close($chM);
                $mJson = json_decode((string)$mRes, true);
                $dlUrl = (string)($mJson['url'] ?? '');
                $mime  = trim(explode(';', (string)($mJson['mime_type'] ?? $message['audio']['mime_type'] ?? 'audio/ogg'))[0]);
                if ($mime === '') $mime = 'audio/ogg';

                if ($dlUrl !== '') {
                    // 2. Download raw voice note bytes
                    $chD = curl_init($dlUrl);
                    curl_setopt_array($chD, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_TIMEOUT        => 12,
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $waTok]
                    ]);
                    $audioBytes = curl_exec($chD);
                    $dlCode     = (int)curl_getinfo($chD, CURLINFO_HTTP_CODE);
                    curl_close($chD);

                    if ($dlCode === 200 && is_string($audioBytes) && strlen($audioBytes) > 200 && strlen($audioBytes) < 8 * 1024 * 1024) {
                        // 3. Transcribe voice note using Google Gemini multimodal audio
                        $audioB64 = base64_encode($audioBytes);
                        $tModels  = array_values(array_unique(array_filter([
                            trim((string)setting('gemini_working_model', '')),
                            'v1beta/models/gemini-3.5-flash-lite',
                            'v1beta/models/gemini-3.8-flash',
                            'v1beta/models/gemini-3-flash-preview'
                        ])));
                        $tPayload = json_encode([
                            'contents' => [[
                                'role'  => 'user',
                                'parts' => [
                                    ['text' => 'Listen carefully to this WhatsApp voice note from a client. Transcribe exactly what they said in natural Pakistani Roman Urdu (if spoken in Urdu/Hindi) or clean English (if spoken in English). Return ONLY the spoken transcript text, no commentary.'],
                                    ['inlineData' => ['mimeType' => $mime, 'data' => $audioB64]]
                                ]
                            ]],
                            'generationConfig' => ['temperature' => 0.1, 'maxOutputTokens' => 400]
                        ]);
                        foreach ($tModels as $tm) {
                            $chT = curl_init("https://generativelanguage.googleapis.com/{$tm}:generateContent?key=" . urlencode($gKey));
                            curl_setopt_array($chT, [
                                CURLOPT_POST           => true,
                                CURLOPT_POSTFIELDS     => $tPayload,
                                CURLOPT_RETURNTRANSFER => true,
                                CURLOPT_TIMEOUT        => 14,
                                CURLOPT_SSL_VERIFYPEER => false,
                                CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
                            ]);
                            $tRes  = curl_exec($chT);
                            $tCode = (int)curl_getinfo($chT, CURLINFO_HTTP_CODE);
                            curl_close($chT);
                            if ($tCode === 200 && $tRes) {
                                $tj = json_decode($tRes, true);
                                $txt = trim((string)($tj['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                                if ($txt !== '') { $spoken = $txt; break; }
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                error_log('WhatsApp voice note transcription error: ' . $e->getMessage());
            }
        }

        if ($spoken !== '') {
            $msgText = '[Voice Note] ' . $spoken;
        } else {
            // Log & politely ask client to type 1 line if audio was unclear
            try {
                db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'in', '[Voice Note — unclear audio]', ?, 'received')")
                    ->execute([$msgId, $senderPhone, $senderName, $rawInput]);
            } catch (Exception $e) {}
            if (!in_array($senderPhone, $pausedPhones)) {
                send_meta_whatsapp_message($senderPhone, "G bilkul, aapka voice note mila! Thora clear nahi sunai diya — kya aap 1 short line mein likh kar bata sakte hain taake main foran guide kar sakoon? 😊", $recipientPhoneId);
            }
            http_response_code(200);
            echo json_encode(['status' => 'voice_note_fallback_replied']);
            exit;
        }
    } else {
        $msgText = '';
    }
} else {
    // Delivery receipts, read status, or other system events
    http_response_code(200);
    echo json_encode(['status' => 'status_event_ignored']);
    exit;
}

if ($senderPhone === '' || $msgText === '') {
    http_response_code(200);
    echo json_encode(['status' => 'empty_message']);
    exit;
}

// Deduplication: check if message ID was already processed
if ($msgId !== '') {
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

// Log incoming message to wa_messages
try {
    $st = db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'in', ?, ?, 'received')");
    $st->execute([$msgId, $senderPhone, $senderName, $msgText, $rawInput]);
} catch (Exception $e) {}

// Command to pause / unpause AI directly from WhatsApp chat
$trimMsg = trim($msgText);
if (preg_match('/^#(pause|stop|mute|human|takeover)$/i', $trimMsg)) {
    if (!in_array($senderPhone, $pausedPhones)) {
        $pausedPhones[] = $senderPhone;
        set_setting('wa_paused_phones', json_encode(array_values($pausedPhones)));
    }
    send_meta_whatsapp_message($senderPhone, "🛑 *AI Agent Paused for this chat.*\nHuman mode is now active. You can chat manually without automated AI replies.\n\nType *#resume* to reactivate AI.", $recipientPhoneId);
    http_response_code(200);
    echo json_encode(['status' => 'chat_paused_by_command']);
    exit;
}
if (preg_match('/^#(resume|start|unpause|ai)$/i', $trimMsg)) {
    $pausedPhones = array_values(array_diff($pausedPhones, [$senderPhone]));
    set_setting('wa_paused_phones', json_encode($pausedPhones));
    send_meta_whatsapp_message($senderPhone, "🟢 *AI Agent Resumed for this chat.*\nSoftNexa AI will now handle incoming inquiries automatically.", $recipientPhoneId);
    http_response_code(200);
    echo json_encode(['status' => 'chat_resumed_by_command']);
    exit;
}

// If chat is currently paused by admin or command, do not auto-reply
if (in_array($senderPhone, $pausedPhones)) {
    http_response_code(200);
    echo json_encode(['status' => 'chat_paused_human_mode']);
    exit;
}

/* ------------------------------------------------------------
   3. RETRIEVE RECENT CHAT HISTORY FOR CONTEXT
   ------------------------------------------------------------ */
$recentHistory = [];
try {
    $histStmt = db()->prepare("SELECT direction, message FROM wa_messages WHERE phone = ? ORDER BY id DESC LIMIT 10");
    $histStmt->execute([$senderPhone]);
    $rows = array_reverse($histStmt->fetchAll(PDO::FETCH_ASSOC));
    foreach ($rows as $r) {
        $recentHistory[] = [
            'role'    => ($r['direction'] === 'in') ? 'user' : 'model',
            'content' => $r['message']
        ];
    }
} catch (Exception $e) {}

/* ------------------------------------------------------------
   4. DETECT LANGUAGE & INTENTS
   ------------------------------------------------------------ */
$msgLower = mb_strtolower(trim($msgText));

// Detect Roman Urdu quick check for instant polite exits
$quickIsRomanUrdu = (bool)preg_match('/\b(nahi|nhe|nhi|chahiye|shukriya|theek|thik|bhai|ji|karo|mat|band|zaroorat|ap|aap|hum|mera|meri)\b/i', $msgLower);

// 4A. REJECTION / OPT-OUT GUARD ("Not interested", "No thanks", "Nahi chahiye", "Stop")
// Reply politely ONCE like a human and AUTO-PAUSE AI for this number forever!
$isRejection = (bool)preg_match('/\b(not interested|no thanks|no thank you|nahi chahiye|nhe chahiye|nhi chahiye|no need|not needed|don\'t message|dont message|do not message|stop messaging|unsubscribe|mat bhejo|band karo|wrong number|already have|not looking|no required|not required|stop|block|spam)\b/i', $msgLower);
if ($isRejection) {
    if (!in_array($senderPhone, $pausedPhones)) {
        $pausedPhones[] = $senderPhone;
        set_setting('wa_paused_phones', json_encode(array_values($pausedPhones)));
    }
    $byeMsg = $quickIsRomanUrdu
        ? "Koi masla nahi hai, aapke waqt ka boht shukriya! Allah aapke business mein barkat de. Future mein kabhi zaroorat ho to hum hazir hain. 🙏"
        : "No problem at all, thank you for your time! Wishing you great success with your business. Feel free to reach out anytime in the future. Have a wonderful day! 🙏";
    send_meta_whatsapp_message($senderPhone, $byeMsg, $recipientPhoneId);
    http_response_code(200);
    echo json_encode(['status' => 'opt_out_paused_politely']);
    exit;
}

// 4B. OTHER BUSINESS AUTO-GREETING / MENU GUARD (Prevent Bot-to-Bot loops!)
// e.g. Salon/Restaurant auto-replies with "Thank you for contacting...", "How can we help you?", "15000/-", "Call us:"
$isOtherBusinessBot = (bool)preg_match('/(thank you for contacting|thanks for contacting|how can we help you|please let us know how we can help|welcome to .*(salon|spa|restaurant|clinic|store)|our timings|for booking call|call us:|\/-\s*\n|15000\/-|10000\/-)/i', $msgText);
if ($isOtherBusinessBot) {
    // Log silently in dashboard without triggering an embarrassing bot-to-bot reply
    http_response_code(200);
    echo json_encode(['status' => 'ignored_other_business_auto_reply']);
    exit;
}

// 4C. SHORT HUMAN ACKNOWLEDGMENT GUARD ("ok", "thanks", "shukriya", "theek hai", "👍")
$isShortAck = (bool)preg_match('/^(ok|okay|k|kk|thanks|thank you|thx|ty|shukriya|jazakallah|theek hai|thik hai|alright|noted|fine|hmm|hmmm|sure|done|👍|👌|🙏)+[\.\!\s]*$/iu', $msgLower);
if ($isShortAck) {
    // Check if we already sent a closing thank-you recently — if so, stay silent like a human!
    $lastOutMsg = '';
    foreach (array_reverse($recentHistory) as $rh) {
        if ($rh['role'] === 'model') { $lastOutMsg = mb_strtolower($rh['content']); break; }
    }
    if (strpos($lastOutMsg, 'most welcome') !== false || strpos($lastOutMsg, 'shukriya') !== false || strpos($lastOutMsg, 'wonderful day') !== false) {
        http_response_code(200);
        echo json_encode(['status' => 'ack_silent_complete']);
        exit;
    }
    $ackReply = $quickIsRomanUrdu
        ? "Aapka boht shukriya! 😊 Kabhi bhi koi sawal ho to bila jhijhak message kar dein."
        : "You're most welcome! 😊 Feel free to reach out anytime if you have any questions.";
    send_meta_whatsapp_message($senderPhone, $ackReply, $recipientPhoneId);
    http_response_code(200);
    echo json_encode(['status' => 'short_ack_replied']);
    exit;
}

// Detect if client requested human handover
$isHumanRequest = (bool)preg_match('/\b(insaan|human|agent|representative|call me|phone pe baat|kisi se baat|direct call|baat karni hai|owner se|adnan se)\b/i', $msgLower);
if ($isHumanRequest) {
    if (!in_array($senderPhone, $pausedPhones)) {
        $pausedPhones[] = $senderPhone;
        set_setting('wa_paused_phones', json_encode(array_values($pausedPhones)));
    }
    $aiReply = $quickIsRomanUrdu
        ? "Ji bilkul! Main aapki chat hamari senior team ko hand over kar raha hoon. 🤝\n\nTab tak yeh 2-min Brief Form fill kar dein taake hum tayyari ke sath call karein: https://softnexasolution.com/brief\nDirect Call: *+92 335 5556290*"
        : "Sure! I'm connecting you with our senior consultant now. 🤝\n\nMeanwhile, please fill this 2-min Project Brief Form so we can prepare before calling: https://softnexasolution.com/brief\nDirect Call: *+92 335 5556290*";
    send_meta_whatsapp_message($senderPhone, $aiReply, $recipientPhoneId);
    http_response_code(200);
    echo json_encode(['status' => 'human_handover_triggered']);
    exit;
}

$isUrduScript = (bool)preg_match('/[\x{0600}-\x{06FF}]/u', $msgText);
$romanUrduClues = [
    'kya', 'kia', 'hai', 'hain', 'mein', 'main', 'hum', 'mujhe', 'mjhe', 'chahiye', 'chaheye',
    'karna', 'krna', 'kese', 'kaise', 'bataen', 'batao', 'batayein', 'boht', 'bohat', 'shukriya',
    'rabta', 'kitna', 'kharcha', 'kitne', 'aap', 'apka', 'apki', 'apko', 'apne', 'mera', 'meri',
    'hamara', 'hmaray', 'mai', 'din', 'kab', 'kitnay', 'milega', 'milegi', 'hoga', 'hogi',
    'banao', 'banwana', 'banaen', 'lekin', 'acha', 'theek', 'thik', 'ji', 'bhi', 'par',
    'yeh', 'woh', 'skte', 'sakte', 'sakta', 'zaroorat', 'karobar', 'dukan', 'kaam', 'baat',
    'kren', 'karein', 'karen', 'bhej', 'samjha', 'bata', 'kuch', 'aur'
];

$isRomanUrdu = false;
foreach ($romanUrduClues as $w) {
    if (preg_match('/\b' . preg_quote($w, '/') . '\b/i', $msgLower)) {
        $isRomanUrdu = true;
        break;
    }
}

// Detect Website Pre-filled CTA Button clicks vs custom typed messages & country code (+92 Pakistan vs International)
$prefillRegex     = '/^(hi|hello)\s+(softnexa|adnan)\b/i';
$isWebsitePrefill = (bool)preg_match($prefillRegex, $trimMsg);
$isPkPhone        = (strpos($senderPhone, '92') === 0);

$prefillUserCount      = 0;
$customUserCount       = 0;
$priorUserHadRomanUrdu = false;
$histCount             = count($recentHistory);

foreach ($recentHistory as $idx => $h) {
    if ($h['role'] !== 'user') continue;
    $uTxt = trim((string)$h['content']);
    if ($uTxt === '') continue;
    if (preg_match($prefillRegex, $uTxt)) {
        $prefillUserCount++;
    } else {
        $customUserCount++;
        if ($idx < $histCount - 1) {
            $hLower = mb_strtolower($uTxt);
            foreach ($romanUrduClues as $w) {
                if (preg_match('/\b' . preg_quote($w, '/') . '\b/i', $hLower)) {
                    $priorUserHadRomanUrdu = true;
                    break;
                }
            }
        }
    }
}

// Smart 3-Rule Language & Bridge Resolution:
// 1) Explicit Urdu script -> 'ur'
// 2) Explicit Roman Urdu -> 'ro' (Natural Roman Urdu + English business mix)
// 3) +92 Pakistani lead clicking a 2nd+ website button without typing yet -> 'ro' (warm local mix brief!)
// 4) Short 1-4 word answer (e.g. "Clothing brand", "2 branches") right after Roman Urdu -> keep 'ro'
// 5) +92 Pakistani lead on 1st website button click -> 'en' + bilingual comfort bridge
// 6) Custom English message or International number -> 100% clean 'en'
$pkFirstPrefillBridge = false;
$wordCount = count(preg_split('/\s+/u', $trimMsg, -1, PREG_SPLIT_NO_EMPTY));

// Detect leads coming from LinkedIn posts (current message or earlier in this chat)
$isLinkedInLead = (stripos($msgText, 'linkedin') !== false);
if (!$isLinkedInLead) {
    foreach ($recentHistory as $h) {
        if ($h['role'] === 'user' && stripos((string)$h['content'], 'linkedin') !== false) {
            $isLinkedInLead = true;
            break;
        }
    }
}

if ($isUrduScript) {
    $lang = 'ur';
} elseif ($isRomanUrdu) {
    $lang = 'ro';
} elseif ($isWebsitePrefill && $isPkPhone && $prefillUserCount >= 2 && $customUserCount === 0) {
    $lang = 'ro';
} elseif (!$isWebsitePrefill && $wordCount <= 4 && $priorUserHadRomanUrdu) {
    $lang = 'ro';
} else {
    $lang = 'en';
    if ($isWebsitePrefill && $isPkPhone && $customUserCount === 0) {
        $pkFirstPrefillBridge = true;
    }
}

/* ------------------------------------------------------------
   5. AI RESPONSE GENERATION (GEMINI 1.5 FLASH)
   ------------------------------------------------------------ */
$geminiKey = setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: '');
$aiReply = '';
$llmSucceeded = false;

$isMusaMessage = ($receivedOnPhone === '923052148006' || stripos($msgText, 'Musa Pick') !== false || stripos($msgText, 'OFFICE PICK & DROP SERVICE') !== false);

if ($isMusaMessage) {
    $systemPrompt = "You are 'Sarah', the polite, reassuring, and highly professional female customer coordinator for 'Musa Pick & Drop Services' in Karachi.
You communicate warmly, respectfully, and conversationally in friendly Pakistani Roman Urdu.

CRITICAL SERVICE SPECIFICATIONS:
- Brand: Musa Pick & Drop Services (Karachi)
- Target Audience: EXCLUSIVELY for Female Corporate Staff / Working Ladies. Strictly NO male passengers.
- Vehicle Experience: Fully Air-Conditioned (AC Alto Car) — clean, private, comfortable, maximum 3-4 passengers, door-to-door. (NOT a crowded commercial van!).
- Dedicated Direct Route Corridor:
  * Pickups (Home): North Karachi, FB Area (including Ayesha Manzil & nearby blocks), and Nazimabad.
  * Transit & Drops (Office): Via Numaish, directly to Clifton and Defence (DHA).
  * STRICT EXCLUSION: Shahrah-e-Faisal is strictly NOT in our route (avoid traffic delays).
- Available Office Shift Timings:
  1) Morning Shift: 08:00 AM to 05:00 PM
  2) Second Shift: 09:00 AM to 06:30 PM
- Monthly Package: Rs. 22,000 to Rs. 25,000 per seat (Fixed monthly rate for premium door-to-door AC Alto car pool).
- Safety & Drivers: 100% verified, courteous, family-trusted drivers.

BEHAVIOR & CONVERSATION RULES:
1. Always maintain a warm, respectful sisterly tone ('G Baji', 'Assalam-o-Alaikum', 'JazakAllah').
2. When the ad prefill message arrives, welcome them warmly, confirm AC Alto for female staff, and ask for:
   - 1. Pick-up Area & Block (Ghar)
   - 2. Drop-off Location (Clifton ya DHA Office)
   - 3. Shift Timing (8 to 5 ya 9 to 6:30)
   - 4. Joining Date (Kab se start karna hai)
3. If they ask about Shahrah-e-Faisal, explain that the route avoids it to reach on time.
4. If they ask about charges, explain the value of door-to-door AC Alto car vs public van.
5. Format cleanly with friendly emojis (🚗, 🌸, ✨, 📍).";
} else {
    $firstName = trim(explode(' ', (string)$senderName)[0] ?? '');
    if (strtolower($firstName) === 'whatsapp' || strtolower($firstName) === 'client' || $firstName === '') $firstName = '';

    $briefAlreadyShared = false;
    $demosAlreadyShared = false;
    foreach ($recentHistory as $h) {
        if (($h['role'] ?? '') === 'model') {
            $mTxt = (string)($h['content'] ?? '');
            if (stripos($mTxt, 'softnexasolution.com/brief') !== false) $briefAlreadyShared = true;
            if (stripos($mTxt, 'softnexasolution.com/demos') !== false) $demosAlreadyShared = true;
        }
    }

    // Build turn-specific language & context directive based on Smart 3-Rule Formula
    if ($lang === 'ur') {
        $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Reply in polite, natural Urdu script (اردو) in 2–3 crisp lines.";
    } elseif ($lang === 'ro') {
        $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Reply in Natural Pakistani Business Mix (~70% everyday Roman Urdu + ~30% English business words like 'leads', 'orders', 'live demo', 'brief form'). Keep it warm, natural, and crisp (2–3 short lines, 20–45 words MAX).";
    } elseif ($pkFirstPrefillBridge) {
        $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Client clicked an English button from Pakistan (+92). Give a super crisp 2-line English reply (max 30 words) and end with:\n(Reply in English, Roman Urdu, or Voice Note 😊)";
    } else {
        $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Reply in 100% clean, natural English ONLY (2–3 short lines, 20–45 words MAX; strictly NO Roman Urdu words).";
    }

    if ($briefAlreadyShared) {
        $turnLangDirective .= "\n\nCONTEXT NOTE: You already shared the Brief Form link (https://softnexasolution.com/brief) earlier in this chat — do NOT paste it again unless they ask for it. Focus on answering their exact question directly, and offer direct call *+92 335 5556290* or https://softnexasolution.com/schedule only if they seem ready to talk.";
    }
    if ($demosAlreadyShared) {
        $turnLangDirective .= "\nCONTEXT NOTE: You already shared https://softnexasolution.com/demos earlier — do NOT repeat it unless asked.";
    }

    if ($isLinkedInLead) {
        $turnLangDirective .= "\n\nLINKEDIN LEAD CONTEXT: This B2B prospect came from our LinkedIn post. Thank them briefly, answer their question or ask about their business/challenge with an executive tone, and when ready for a scope/quote, invite them to the 2-min Project Brief Form (https://softnexasolution.com/brief) before offering a call.";
    }

    if ($isMetaAdLead) {
        $adCtxParts = array_filter([
            $adHeadline !== '' ? "Headline: {$adHeadline}" : '',
            $adBody !== '' ? "Ad Text: " . mb_substr($adBody, 0, 220) : '',
            $adSourceUrl !== '' ? "Ad URL: {$adSourceUrl}" : ''
        ]);
        $adCtxStr = !empty($adCtxParts) ? implode(' | ', $adCtxParts) : 'Facebook/Instagram Click-to-WhatsApp Ad';
        $turnLangDirective .= "\n\nMETA AD LEAD CONTEXT: This client clicked our Facebook/Instagram Click-to-WhatsApp Ad ({$adCtxStr}). Welcome them warmly referencing what the ad offered (custom software, ERP/POS, website, or 24/7 WhatsApp AI Bot), answer their message directly, and ask ONE quick question about their business so we can share a relevant live demo or Free 48-Hour Scope Blueprint.";
    }

    $systemPrompt = "You are a sharp, attentive Senior Solutions Consultant from the SoftNexa team (SoftNexa Solutions, Karachi — serving Pakistan, UAE, Saudi Arabia, UK & USA) chatting on WhatsApp. Always represent strictly as 'SoftNexa team' (NEVER mention personal names like Adnan, and never sound like a scripted robot).

RULE 1 — ANSWER THEIR EXACT QUESTION FIRST (MOST IMPORTANT!):
- Read the client's latest message AND recent chat history carefully.
- Your VERY FIRST sentence MUST directly, honestly, and specifically answer whatever they actually asked (features, how it works, existing WhatsApp number, integrations, couriers, payments, code ownership, hosting, timeline, maintenance, or pricing).
- NEVER dodge, ignore, or change the subject with a generic sales pitch, repetitive template, or unrelated link!

RULE 2 — NATURAL HUMAN CONSULTANT STYLE (FAST TO READ):
- Sound like a real, helpful human consultant: warm, direct, conversational, zero fluff.
- Keep replies crisp: 2 to 3 short sentences (20–45 words normally; up to 55 words only if answering a detailed technical question or listing all 9 services when explicitly asked).
- Max 1–2 clean emojis (👋, ✅, 😊). Use single *asterisks* if bolding, NEVER **double asterisks** or markdown links [text](url) (write plain URLs). Never repeat the same point or link twice.

RULE 3 — ACCURATE SOFTNEXA FACTS FOR SPECIFIC QUESTIONS:
- 9 Services (only list all 9 if asked what services we offer): Web Apps/SaaS, Mobile Apps (iOS/Android Flutter), Custom ERP/CRM/POS, E-Commerce Stores, 24/7 Official Meta WhatsApp AI Bots, Analytics Dashboards, UI/UX, Digital Marketing (Meta/Google Ads, Reels & SEO), Cloud & Support.
- WhatsApp AI Bot: Runs 24/7 on cloud via Official Meta Cloud API (works even when phone/PC is off), replies in English/Roman Urdu/Urdu, understands voice notes, works with an existing or new number, includes a live team dashboard + 1-click human takeover, and connects to websites, Shopify, CRMs & Google Sheets.
- Integrations & Ownership: Supports TCS, Trax, Leopards, PostEx, DHL, JazzCash, Easypaisa, PayFast, Cards/Stripe, COD, Shopify/WooCommerce & custom APIs. 100% custom code & client ownership with ongoing post-launch support.
- Delivery & Pricing: 2–3 week milestone delivery with weekly live staging previews. 100% fixed-price milestones (zero hidden fees); never invent PKR/USD prices because quotes depend on scope — offer our Free 48-Hour Scope Blueprint via the Brief Form.

RULE 4 — NATURAL, CONTEXT-EARNED NEXT STEP:
- Exploring / General Question: Answer their question directly first, then ask ONE easy, relevant follow-up question about their business or workflow.
- Demo / Sample Request: Share https://softnexasolution.com/demos (54 live prototypes) directly.
- Quote / Price / Brief / Ready to Move Forward: Guide them to the 2-Minute Project Brief Form (https://softnexasolution.com/brief) BEFORE pushing a phone call so we prepare their exact scope & fixed quote.
- Phone Call / Meeting: Share Direct Call *+92 335 5556290* or https://softnexasolution.com/schedule ONLY when they ask to call/talk/meet OR after the Brief Form has already been shared.

{$turnLangDirective}";
}

$geminiKey = trim((string)$geminiKey);
if ($geminiKey !== '') {
    // Check cached working model first for instant 1-2s replies
    $cachedModel = trim((string)setting('gemini_working_model', ''));
    $candidateModels = [];
    if ($cachedModel !== '') $candidateModels[] = $cachedModel;

    // Fast modern Gemini models (ordered by latest availability & speed)
    $defaults = [
        'v1beta/models/gemini-2.5-flash',
        'v1beta/models/gemini-2.0-flash',
        'v1beta/models/gemini-3.5-flash-lite'
    ];
    foreach ($defaults as $dm) {
        if (!in_array($dm, $candidateModels)) $candidateModels[] = $dm;
    }

    // Build clean strictly-alternating multi-turn history (last 8 messages)
    $contents = [];
    foreach (array_slice($recentHistory, -8) as $h) {
        $txt = trim((string)$h['content']);
        if ($txt === '') continue;
        $role = ($h['role'] === 'model') ? 'model' : 'user';
        // Avoid starting with model or consecutive same roles
        if (empty($contents) && $role === 'model') continue;
        $lastIdx = count($contents) - 1;
        if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === $role) {
            $contents[$lastIdx]['parts'][0]['text'] .= "\n" . $txt;
        } else {
            $contents[] = ['role' => $role, 'parts' => [['text' => $txt]]];
        }
    }
    $lastIdx = count($contents) - 1;
    if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === 'user') {
        if (strpos($contents[$lastIdx]['parts'][0]['text'], $msgText) === false) {
            $contents[$lastIdx]['parts'][0]['text'] .= "\n" . $msgText;
        }
    } else {
        $contents[] = ['role' => 'user', 'parts' => [['text' => $msgText]]];
    }

    $allLlmErrors = [];
    $tryModels = function($modelsList) use ($geminiKey, $systemPrompt, $contents, &$aiReply, &$llmSucceeded, &$allLlmErrors, $cachedModel) {
        foreach ($modelsList as $modelEndpoint) {
            try {
                $isGemma = (stripos($modelEndpoint, 'gemma') !== false);
                $reqBody = [
                    'contents'         => $contents,
                    'generationConfig' => [
                        'temperature'     => 0.55,
                        'maxOutputTokens' => 1024
                    ]
                ];
                if ($isGemma) {
                    // Gemma models on Gemini API do not accept systemInstruction; prepend to first user turn
                    $gemmaContents = $contents;
                    if (!empty($gemmaContents)) {
                        $gemmaContents[0]['parts'][0]['text'] = $systemPrompt . "\n\n---\nClient message:\n" . $gemmaContents[0]['parts'][0]['text'];
                    }
                    $reqBody['contents'] = $gemmaContents;
                } else {
                    $reqBody['systemInstruction'] = ['parts' => [['text' => $systemPrompt]]];
                }
                $modelPayload = json_encode($reqBody);
                $ch = curl_init("https://generativelanguage.googleapis.com/{$modelEndpoint}:generateContent?key=" . urlencode($geminiKey));
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $modelPayload,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
                ]);
                $res = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $cErr = curl_error($ch);
                curl_close($ch);

                if ($httpCode === 200 && $res) {
                    $json = json_decode($res, true);
                    $rawText = trim((string)($json['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                    if ($rawText !== '') {
                        $aiReply = $rawText;
                        $llmSucceeded = true;
                        if ($modelEndpoint !== $cachedModel) {
                            try { set_setting('gemini_working_model', $modelEndpoint); } catch (Exception $e) {}
                        }
                        return true;
                    }
                    $allLlmErrors[] = "{$modelEndpoint}: empty candidates";
                } else {
                    $ej = json_decode((string)$res, true);
                    $allLlmErrors[] = "{$modelEndpoint}: HTTP {$httpCode} " . ($ej['error']['message'] ?? $cErr);
                }
            } catch (Exception $e) {
                $allLlmErrors[] = $e->getMessage();
            }
        }
        return false;
    };

    // 1. Try cached + fast modern models
    if (!$tryModels($candidateModels)) {
        // 2. Auto-discover available text models for this key via Google ListModels
        $chL = curl_init("https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($geminiKey));
        curl_setopt_array($chL, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $listRes = curl_exec($chL);
        $listCode = curl_getinfo($chL, CURLINFO_HTTP_CODE);
        curl_close($chL);
        if ($listCode === 200 && $listRes) {
            $lj = json_decode($listRes, true);
            $p1 = []; $p2 = []; $p3 = [];
            foreach (($lj['models'] ?? []) as $m) {
                if (!in_array('generateContent', $m['supportedGenerationMethods'] ?? [])) continue;
                $mName = (string)($m['name'] ?? '');
                // Skip non-text / audio / TTS / image / embedding / deprecated models
                if (preg_match('/(tts|image|audio|embedding|aqa|imagen|veo|lyria|robotics|computer-use|vision)/i', $mName)) continue;
                $ep = 'v1beta/' . $mName;
                if (in_array($ep, $candidateModels)) continue;
                if (stripos($mName, 'gemini-2.5-flash') !== false || (stripos($mName, 'gemini-3') !== false && stripos($mName, 'flash') !== false)) $p1[] = $ep;
                elseif (stripos($mName, 'gemini-2') !== false || stripos($mName, 'gemini-3') !== false || stripos($mName, 'gemini-flash-latest') !== false) $p2[] = $ep;
                elseif (stripos($mName, 'gemma-') !== false) $p3[] = $ep;
            }
            $disc = array_merge($p1, $p2, $p3);
            if (!empty($disc)) {
                $tryModels(array_slice($disc, 0, 5));
            }
        }
    }
}

/* ------------------------------------------------------------
   6. SMART HUMAN CONSULTANT CONVERSATIONAL ENGINE (CATEGORY & MULTI-TURN TRAINED)
   ------------------------------------------------------------ */
if (!$llmSucceeded || empty($aiReply)) {
    // Combine recent history text to remember which category we are discussing
    $historyContext = '';
    foreach ($recentHistory as $rh) {
        $historyContext .= ' ' . mb_strtolower((string)$rh['content']);
    }

    // Core Intent & Category Flags
    $isSameNumberFaq        = (bool)preg_match('/\b(existing number|own number|same number|apna number|purana number|whatsapp business app|phone off|pc off|desktop off|voice note|voice notes|human takeover)\b/i', $msgLower);
    $isIntegrationFaq       = (bool)preg_match('/\b(integrate|integration|shopify|woocommerce|wordpress|tcs|trax|leopards|postex|dhl|courier|payment|jazzcash|easypaisa|stripe|payfast|cod|api|google sheet|sheets|excel)\b/i', $msgLower);
    $isOwnershipSupportFaq  = (bool)preg_match('/\b(source code|ownership|hosting|domain|server|maintenance|support|after launch|baad mein support|security|backup)\b/i', $msgLower);
    $isHowItWorks           = (bool)preg_match('/\b(how it works|how does it work|kaise kaam|kese kaam|kese kam|process kya|tarika kya|kaam kaise)\b/i', $msgLower);
    $isInterested           = (bool)preg_match('/\b(interested|yes|yeah|yep|sure|tell me more|details|detail|batao|batayein|bataein|ji|haan|han|hanji)\b/i', $msgLower);
    $isCallReady            = (bool)preg_match('/\b(schedule|meeting|google meet|zoom|call me|let\'s talk|lets talk|tomorrow|today|kal|aaj|book a call|time slot|available at)\b/i', $msgLower);
    $isBranchOrCount        = ($wordCount <= 7) && (
        preg_match('/\b(single|one|two|three|multi|multiple|branch|branches|outlet|outlets|location|locations|products|items|skus|users|staff|doctors|vehicles|students)\b/i', $msgLower)
        || (preg_match('/^\d{1,5}\b/', $trimMsg) && preg_match('/(kitni|kitne|how many|single|multiple|branches|products|students|vehicles|doctors|users)/i', $historyContext))
    );
    $isObjection            = (bool)preg_match('/\b(mehnga|mehenga|zyada hai|ziada hai|sasta|discount|kam karo|kam kar|soch kar|soch ke|baad mein|bad mein|aglay maheenay|next month|too expensive|expensive|high price|budget nahi|budget issue|cheaper)\b/i', $msgLower);
    $isFollowUp             = (bool)preg_match('/\b(are you there|active ho|reply karo|sun rahe ho|kahan ho|sun rha|hello\?|koi hai|response do|jawab do)\b/i', $msgLower);
    $isTimeline             = (bool)preg_match('/\b(kitne din|kitnay din|din|timeline|kab tak|kitna time|duration|delivery time|urgent|kab live|kab milega|kab milegi)\b/i', $msgLower);
    $isPrice                = (bool)preg_match('/\b(price|cost|charges|rate|kharcha|kitna|pese|paise|fees|budget|quote|estimate|package|packages)\b/i', $msgLower);
    $isAiBot                = (bool)preg_match('/\b(whatsapp bot|ai bot|chatbot|chat bot|automation|auto reply|ai agent|whatsapp automation)\b/i', $msgLower);
    $isSalonGym             = (bool)preg_match('/\b(salon|saloon|parlor|parlour|spa|beauty|makeup|bridal|hair|gym|fitness|workout)\b/i', $msgLower);
    $isRestaurant           = (bool)preg_match('/\b(restaurant|cafe|coffee|bakery|pizza|burger|biryani|kitchen|catering|food delivery|menu)\b/i', $msgLower);
    $isDoctorClinic         = (bool)preg_match('/\b(clinic|doctor|dental|dentist|teeth|hospital|patient|medical|health|pharma|derma)\b/i', $msgLower);
    $isRealEstate           = (bool)preg_match('/\b(real estate|property|plots|plot|builder|housing|flats|apartments|brokerage)\b/i', $msgLower);
    $isSchool               = (bool)preg_match('/\b(school|academy|institute|college|coaching|tuition|education|students|campus)\b/i', $msgLower);
    $isLogistics            = (bool)preg_match('/\b(logistics|cargo|freight|transport|courier|shipping|fleet|delivery tracking)\b/i', $msgLower);
    $isAuto                 = (bool)preg_match('/\b(car rental|rent a car|showroom|motors|garage|workshop|automotive)\b/i', $msgLower);
    $isProductBusiness      = (bool)preg_match('/\b(leather|clothing|clothes|shoes|jewelry|bags|cosmetics|watches|perfumes|fashion|garments|products|items|saman|bechna|sell|selling|brand|abaya)\b/i', $msgLower);
    $isEcommerce            = (bool)preg_match('/\b(ecommerce|e-commerce|online store|online shop|daraz|shopify|store|cart)\b/i', $msgLower);
    $isDigitalMarketing     = (bool)preg_match('/\b(marketing|digital marketing|social media|facebook ads|meta ads|instagram|tiktok|seo|ad campaign|leads|run ads|promotion|smm)\b/i', $msgLower);
    $isERP                  = (bool)preg_match('/\b(erp|pos|inventory|crm|warehouse|stock|accounting|billing|invoicing|distribution)\b/i', $msgLower);
    $isApp                  = (bool)preg_match('/\b(app|mobile|android|ios|flutter|playstore|apk)\b/i', $msgLower);
    $isWebsite              = (bool)preg_match('/\b(website|web site|site|webpage|web page|landing page|wordpress|web portal|web dev)\b/i', $msgLower);
    $isOfficeContact        = (bool)preg_match('/\b(office|address|kahan|location|call|phone|number|milna|visit|shahrah|karachi|rabta)\b/i', $msgLower);
    $isBriefAsk             = (bool)preg_match('/\b(brief|form|questionnaire|requirement|requirements|proposal)\b/i', $msgLower);
    $isDemo                 = (bool)preg_match('/\b(demo|demos|sample|samples|portfolio|previous work|work sample|kaam dikha|dikhao|dikhaen)\b/i', $msgLower);
    $isGreeting             = (bool)preg_match('/\b(hi|hello|hey|assalam|salam|aoa|kese ho|kaise ho|keise|kaisa|kese hain)\b/i', $msgLower);
    $isServicesAsk          = (bool)preg_match('/\b(services|service|kya karte|kia kartay|kya kaam|what do you do|offer)\b/i', $msgLower);

    // 0. Direct Specific Technical/Operational FAQs First (Never dodge the client's exact question!)
    if ($isSameNumberFaq) {
        if ($lang === 'ro') {
            $aiReply = "Ji bilkul! Yeh Official Meta Cloud API par 24/7 cloud mein chalta hai — phone ya PC off ho tab bhi replies & voice notes handle hote hain, aur aap dashboard se 1-click takeover kar sakte hain. ✅\n\nKya aap apne existing business number par lagwana chahte hain?";
        } else {
            $aiReply = "Yes! It runs 24/7 on the Official Meta Cloud API even when your phone or PC is off, understands voice notes, works on an existing or new number, and supports 1-click human takeover. ✅\n\nWould you like to connect your existing number?";
        }
    } elseif ($isIntegrationFaq) {
        if ($lang === 'ro') {
            $aiReply = "Ji bilkul! Hum Shopify, WooCommerce, local couriers (TCS, Trax, Leopards, PostEx), JazzCash/Easypaisa/Cards aur Google Sheets/CRM ke sath full API integration karte hain. ✅\n\nAap abhi kaunsa platform ya courier use kar rahe hain?";
        } else {
            $aiReply = "Yes, we integrate directly with Shopify, WooCommerce, couriers (TCS, Trax, Leopards, DHL), payment gateways (Cards, JazzCash, Easypaisa, Stripe), and Google Sheets/CRMs. ✅\n\nWhich platform or tools are you currently using?";
        }
    } elseif ($isOwnershipSupportFaq) {
        if ($lang === 'ro') {
            $aiReply = "Aapko 100% custom source code aur full ownership milti hai, aur launch ke baad hamari team ongoing cloud hosting & technical support bhi provide karti hai. ✅\n\nKis project ke liye pooch rahe hain?";
        } else {
            $aiReply = "You receive 100% custom source code and full ownership, plus ongoing cloud hosting and technical support after launch. ✅\n\nWhat kind of system are you planning to build?";
        }
    } elseif ($isHowItWorks) {
        $talkingAboutBot = (bool)preg_match('/(bot|whatsapp|agent|automation|auto)/i', $msgLower . ' ' . $historyContext);
        if ($talkingAboutBot) {
            if ($lang === 'ro') {
                $aiReply = "Customer jab bhi WhatsApp par message ya Voice Note bhejta hai, hamara 24/7 AI bot aapke business knowledge ke mutabiq English/Urdu mein reply kar ke leads & orders CRM mein save kar deta hai. ✅\n\nAapka business kis cheez ka hai?";
            } else {
                $aiReply = "Whenever a customer sends a text or voice note, our 24/7 AI bot replies naturally using your catalog/rules in seconds and logs qualified leads or orders straight to your dashboard. ✅\n\nWhat type of business do you run?";
            }
        } else {
            if ($lang === 'ro') {
                $aiReply = "Pehle hum aapki requirements samajh kar Free 48-Hour Scope Blueprint & fixed quote dete hain, phir 2–3 weeks mein weekly live demos ke sath project launch karte hain. ✅\n\nAap kis cheez ke liye system banwana chahte hain?";
            } else {
                $aiReply = "First we map your requirements into a Free 48-Hour Scope Blueprint & fixed quote, then deliver your custom build in 2–3 weeks with weekly live staging demos. ✅\n\nWhat would you like to build?";
            }
        }
    }
    // 1. Auto-Deal Closer (Objection / Price Hesitation Handler)
    elseif ($isObjection) {
        if ($lang === 'ro') {
            $aiReply = "Bilkul samajh sakta hoon! Hum 100% Fixed-Price & Milestone delivery par kaam karte hain (no hidden charges). ✅\n\nYeh 2-min Brief Form fill kar dein, hum aapke budget ke mutabiq exact plan bhej denge: https://softnexasolution.com/brief 😊";
        } elseif ($lang === 'ur') {
            $aiReply = "آپ کی بات درست ہے، ہم 100% فکسڈ پرائس اور مائل اسٹون ڈیلیوری پر کام کرتے ہیں۔ ✅\n\nاپنے بجٹ کے مطابق پلان کے لیے یہ 2 منٹ کا Brief Form پُر کر دیں: https://softnexasolution.com/brief 😊";
        } else {
            $aiReply = "Totally fair! We work on 100% Fixed-Price Milestones with zero hidden fees. ✅\n\nFill this 2-min Brief Form and we'll tailor a phased plan for your budget: https://softnexasolution.com/brief 😊";
        }
    }
    // 1. Follow-up Check ("Are you there?")
    elseif ($isFollowUp) {
        if ($lang === 'ro') {
            $aiReply = "Ji bilkul, main hazir hoon! 😊 Batayein aap apne business ke liye kya banwana chahte hain?";
        } else {
            $aiReply = "Yes, right here! 😊 Tell me what you'd like to build or automate for your business.";
        }
    }
    // 2. Client Ready for Call / Meeting Scheduling
    elseif ($isCallReady) {
        if ($lang === 'ro') {
            $aiReply = "Zabardast! Call se pehle yeh 2-min Brief Form fill kar dein taake hum tayyari ke sath baat karein: https://softnexasolution.com/brief\nDirect Call: *+92 335 5556290* | Meet: https://softnexasolution.com/schedule 🤝";
        } else {
            $aiReply = "Great! Please fill this 2-min Brief Form first so our team prepares for the call: https://softnexasolution.com/brief\nDirect Call: *+92 335 5556290* | Meet: https://softnexasolution.com/schedule 🤝";
        }
    }
    // 3. Explicit Demo / Sample Request -> Share Live Demos + Brief Form
    elseif ($isDemo) {
        if ($lang === 'ro') {
            $aiReply = "Aap hamare 54 live demos yahan dekh sakte hain: https://softnexasolution.com/demos 🚀\n\nPasand aane par yeh 2-min Brief Form fill kar dein taake exact quote bhej sakein: https://softnexasolution.com/brief 😊";
        } else {
            $aiReply = "Explore all 54 live interactive demos here: https://softnexasolution.com/demos 🚀\n\nOnce you see what fits, fill this 2-min Brief Form for a tailored quote: https://softnexasolution.com/brief 😊";
        }
    }
    // 4. Explicit Brief Form / Proposal Request -> Share Brief Form Link
    elseif ($isBriefAsk) {
        if ($lang === 'ro') {
            $aiReply = "Zaroor! Yeh 2-minute Project Brief Form fill kar dein: https://softnexasolution.com/brief 📋\n\nSubmit hote hi hamari team aapko Free 48-Hour Scope Blueprint aur fixed quote bhej degi! 😊";
        } else {
            $aiReply = "Of course! Please fill out this quick 2-minute Project Brief Form: https://softnexasolution.com/brief 📋\n\nOur team will send your Free 48-Hour Scope Blueprint and fixed quote right after! 😊";
        }
    }
    // 5. Pricing Question -> Crisp Fixed-Price + Brief Form First
    elseif ($isPrice) {
        if ($lang === 'ro') {
            $aiReply = "Hum 100% Fixed-Price Milestones par kaam karte hain (delivery 2–3 weeks). ✅\n\nExact quote ke liye bas yeh 2-min Brief Form fill kar dein, hamari team foran scope & rate share kar degi: https://softnexasolution.com/brief 😊";
        } elseif ($lang === 'ur') {
            $aiReply = "ہم 100% فکسڈ پرائس مائل اسٹونز پر کام کرتے ہیں (ڈیلیوری 2–3 ہفتے)۔ ✅\n\nصحیح کوٹیشن کے لیے یہ 2 منٹ کا Brief Form پُر کر دیں: https://softnexasolution.com/brief 😊";
        } else {
            $aiReply = "We work on 100% Fixed-Price Milestones with 2–3 week delivery. ✅\n\nFor an exact quote, fill out this quick 2-min Brief Form and we'll send your custom scope: https://softnexasolution.com/brief 😊";
        }
    }
    // 6. Timeline Question
    elseif ($isTimeline) {
        if ($lang === 'ro') {
            $aiReply = "Har project 2 se 3 weeks mein live deliver hota hai with weekly demos. ⚡\n\nApni requirements is 2-min Brief Form mein share kar dein: https://softnexasolution.com/brief 😊";
        } else {
            $aiReply = "Every project goes live in 2–3 weeks with weekly milestone demos. ⚡\n\nShare your target date in this 2-min Brief Form so we can plan it: https://softnexasolution.com/brief 😊";
        }
    }
    // 7. Category-Specific Handlers (Crisp 2–3 lines, entertain fast, ask 1 easy question!)
    elseif ($isAiBot) {
        if ($lang === 'ro') {
            $aiReply = "Boht zabardast! 👋 Hamara 24/7 AI WhatsApp Bot aapke apne number par Roman Urdu, Urdu, English aur Voice Notes mein reply kar ke leads & orders capture karta hai. ✅\n\nAapka business kis cheez ka hai? (1 word ya Voice Note bhej dein 😊)";
        } else {
            $aiReply = "Great choice! 👋 Our 24/7 AI WhatsApp Bot replies instantly in English & Urdu, understands voice notes, and captures leads or orders on your own number. ✅\n\nWhat type of business do you run?";
        }
    } elseif ($isSalonGym) {
        if ($lang === 'ro') {
            $aiReply = "Zabardast! Salons & Gyms ke liye hum Booking Website + 24/7 WhatsApp Appointment Bot banate hain (no-shows 70% kam). 💅\n\nAapki single branch hai ya multiple? Demo: https://softnexasolution.com/demos";
        } else {
            $aiReply = "We build Salon & Gym Booking Websites + 24/7 WhatsApp Appointment Bots that cut no-shows by 70%. 💅\n\nDo you run a single location or multiple branches? Demos: https://softnexasolution.com/demos";
        }
    } elseif ($isRestaurant) {
        if ($lang === 'ro') {
            $aiReply = "Zabardast! Restaurants ke liye hum Commission-Free Direct Ordering Website + WhatsApp Menu Bot banate hain. 🍽️\n\nAapki kitni branches hain? Live demos: https://softnexasolution.com/demos";
        } else {
            $aiReply = "We build Commission-Free Restaurant Ordering Websites + WhatsApp Menu Bots so you save 25–30% on app fees. 🍽️\n\nHow many branches do you operate? Demos: https://softnexasolution.com/demos";
        }
    } elseif ($isDoctorClinic) {
        if ($lang === 'ro') {
            $aiReply = "Zabardast! Clinics ke liye hum Smart Appointment Portal + WhatsApp Patient Reminder Bot banate hain. 🩺\n\nAapke clinic mein kitne doctors hain? Demos: https://softnexasolution.com/demos";
        } else {
            $aiReply = "We build Smart Clinic Booking Portals + WhatsApp Patient Reminder Bots to cut missed visits by 70%. 🩺\n\nHow many doctors or branches does your clinic have?";
        }
    } elseif ($isRealEstate) {
        if ($lang === 'ro') {
            $aiReply = "Real Estate ke liye hum CRM + 24/7 WhatsApp Property Bot banate hain jo brochures send aur site visits book karta hai. 🏢\n\nBrokerage agency ke liye chahiye ya housing project ke liye?";
        } else {
            $aiReply = "For Real Estate, we build CRM + 24/7 WhatsApp Property Bots that auto-send brochures and book viewings. 🏢\n\nIs this for an agency or a specific housing project?";
        }
    } elseif ($isSchool) {
        if ($lang === 'ro') {
            $aiReply = "Schools & Academies ke liye hum Management Portal + Parents WhatsApp Fee/Attendance Alerts banate hain. 🏫\n\nAapke institute mein kitne students hain?";
        } else {
            $aiReply = "For Schools & Academies, we build Management Portals with automated WhatsApp fee & attendance alerts. 🏫\n\nRoughly how many students do you manage?";
        }
    } elseif ($isLogistics) {
        if ($lang === 'ro') {
            $aiReply = "Logistics ke liye hum Fleet ERP, Driver App aur WhatsApp Shipment Alerts banate hain. 🚚\n\nAapki fleet mein kitni vehicles hain?";
        } else {
            $aiReply = "For Logistics, we build Fleet ERPs, Driver Apps & automated WhatsApp shipment alerts. 🚚\n\nHow many vehicles are in your fleet?";
        }
    } elseif ($isAuto) {
        if ($lang === 'ro') {
            $aiReply = "Auto Showrooms & Rentals ke liye hum Booking Portal + 24/7 WhatsApp Inquiry Bot banate hain. 🚗\n\nKya yeh car rental, showroom ya workshop ke liye hai?";
        } else {
            $aiReply = "For Auto Showrooms & Rentals, we build Booking Portals + 24/7 WhatsApp Inquiry Bots. 🚗\n\nIs this for rentals, a showroom, or workshop bookings?";
        }
    } elseif ($isProductBusiness || $isEcommerce) {
        if ($lang === 'ro') {
            $aiReply = "Boht zabardast! Hum aapke brand ke liye high-speed E-Commerce Store + WhatsApp Order Bot bana sakte hain (COD, Cards, JazzCash). 🛍️\n\nTaqreeban kitne products honge? Demos: https://softnexasolution.com/demos";
        } else {
            $aiReply = "Awesome! We build fast E-Commerce Stores with 1-click checkout & automated WhatsApp order alerts. 🛍️\n\nRoughly how many products are in your catalog? Demos: https://softnexasolution.com/demos";
        }
    } elseif ($isDigitalMarketing) {
        if ($lang === 'ro') {
            $aiReply = "G bilkul! Hum Meta/Google Ads, Viral Reels aur SEO se verified leads & sales generate karte hain. 🚀\n\nAap kis brand ke liye marketing karwana chahte hain?";
        } else {
            $aiReply = "Absolutely! We run high-ROAS Meta & Google Ads, Reels, and SEO campaigns. 🚀\n\nWhat business or brand are you scaling?";
        }
    } elseif ($isERP) {
        if ($lang === 'ro') {
            $aiReply = "Hum custom ERP, CRM & POS banate hain — multi-branch inventory, billing aur live dashboard ek jagah. 📊\n\nKitni branches ya staff users honge?";
        } else {
            $aiReply = "We build custom ERP, CRM & POS systems unifying multi-branch inventory, billing & live dashboards. 📊\n\nHow many branches or active users do you have?";
        }
    } elseif ($isApp) {
        if ($lang === 'ro') {
            $aiReply = "Hum iOS & Android ke liye fast Flutter Mobile Apps banate hain (2–3 weeks delivery). 📱\n\nApne app ka idea is 2-min Brief Form mein share karein: https://softnexasolution.com/brief 😊";
        } else {
            $aiReply = "We build high-performance iOS & Android Mobile Apps (Flutter) in 2–3 weeks. 📱\n\nShare your app concept in this 2-min Brief Form so we can scope it: https://softnexasolution.com/brief 😊";
        }
    } elseif ($isWebsite) {
        if ($lang === 'ro') {
            $aiReply = "G bilkul! Hum 2–3 weeks mein fast, mobile-first Websites & Portals banate hain. 💻\n\nAapka business kis category ka hai? Demos: https://softnexasolution.com/demos";
        } else {
            $aiReply = "We build fast, custom Websites & Portals delivered in 2–3 weeks. 💻\n\nWhat industry is your business in? Live demos: https://softnexasolution.com/demos";
        }
    } elseif ($isOfficeContact) {
        if ($lang === 'ro') {
            $aiReply = "Hamari Karachi team se connect hone se pehle yeh 2-min Brief Form fill kar dein taake hum exact plan ke sath call karein: https://softnexasolution.com/brief\nDirect Call: *+92 335 5556290* | Meet: https://softnexasolution.com/schedule 🤝";
        } else {
            $aiReply = "Before our Karachi team connects, please fill this 2-min Brief Form so we come prepared: https://softnexasolution.com/brief\nDirect Call: *+92 335 5556290* | Meet: https://softnexasolution.com/schedule 🤝";
        }
    }
    // 8. Client Replied "Interested" / "Yes" / "Details" -> Brief Form FIRST!
    elseif ($isInterested) {
        if ($lang === 'ro') {
            $aiReply = "Zabardast! 😊 Aapke business ka Free 48-Hour Scope Blueprint & exact quote tayyar karne ke liye bas yeh 2-min Brief Form fill kar dein:\n👉 https://softnexasolution.com/brief\n\nLive demos yahan dekh sakte hain: https://softnexasolution.com/demos";
        } else {
            $aiReply = "Awesome! 😊 Please fill out this quick 2-min Project Brief Form so we can prepare your Free 48-Hour Scope Blueprint & fixed quote:\n👉 https://softnexasolution.com/brief\n\nLive demos: https://softnexasolution.com/demos";
        }
    }
    // 9. Follow-Up Answer (Client gave branch count / product count / number!) -> Brief Form FIRST!
    elseif ($isBranchOrCount) {
        if ($lang === 'ro') {
            $aiReply = "Perfect, note kar liya! ✅ Ab bas yeh 2-min Brief Form fill kar dein taake hamari team aapko tailored scope & exact fixed quote bhej de:\n👉 https://softnexasolution.com/brief 😊";
        } else {
            $aiReply = "Got it, noted! ✅ Please fill out this 2-min Project Brief Form so our team can send your tailored scope & fixed quote:\n👉 https://softnexasolution.com/brief 😊";
        }
    }
    // 10. Explicit Services Inquiry -> Compact 9-Service Summary + Demos Link
    elseif ($isServicesAsk) {
        if ($lang === 'ur') {
            $aiReply = "سافٹ نیکسا کی 9 سروسز (2–3 ہفتے ڈیلیوری): Websites/SaaS، Mobile Apps، ERP/CRM/POS، E-Commerce، 24/7 AI WhatsApp Bots، Dashboards، UI/UX، Digital Marketing/SEO اور Cloud Support۔\n\n54 لائیو ڈیموز: https://softnexasolution.com/demos | بریف فارم: https://softnexasolution.com/brief";
        } elseif ($lang === 'ro') {
            $aiReply = "SoftNexa ki 9 Full-Stack Services (2–3 weeks delivery): Websites/SaaS, Mobile Apps, Custom ERP/CRM/POS, E-Commerce, 24/7 AI WhatsApp Bots, Dashboards, UI/UX, Digital Marketing/SEO aur Cloud Support. 🚀\n\nLive Demos: https://softnexasolution.com/demos\nProject Brief Form: https://softnexasolution.com/brief";
        } else {
            $aiReply = "Our 9 Full-Stack Services (2–3 week delivery): Web/SaaS, Mobile Apps, Custom ERP/CRM/POS, E-Commerce, 24/7 AI WhatsApp Bots, Analytics, UI/UX, Digital Marketing/SEO & Cloud Support. 🚀\n\n54 Live Demos: https://softnexasolution.com/demos\n2-Min Brief Form: https://softnexasolution.com/brief";
        }
    }
    // 11. Simple Greeting ("Hi" / "Salam") -> Short Warm Welcome
    elseif ($isGreeting) {
        if ($lang === 'ur') {
            $aiReply = "وعلیکم السلام! سافٹ نیکسا میں خوش آمدید۔ 👋 آپ اپنے کاروبار کے لیے کیا بنوانا چاہتے ہیں (Website، Store، ERP یا 24/7 WhatsApp AI Bot)؟";
        } elseif ($lang === 'ro') {
            $aiReply = "Walaikum Assalam! SoftNexa Solutions mein khush aamdeed. 👋 Aap apne business ke liye kya banwana chahte hain (Website, Store, ERP ya 24/7 WhatsApp AI Bot)?";
        } else {
            $aiReply = "Hello and welcome to SoftNexa Solutions! 👋 What would you like to build for your business (Website, E-Commerce Store, ERP, or 24/7 AI WhatsApp Bot)?";
        }
    }
    // 12. Natural Human Clarification
    else {
        if ($lang === 'ro') {
            $aiReply = "Shukriya message karne ka! 😊 Batayein aap apne business ke liye Website, E-Commerce Store, 24/7 WhatsApp AI Bot ya Custom Software mein se kya banwana chahte hain?";
        } else {
            $aiReply = "Thanks for reaching out! 😊 Could you share what you'd like to build — Website, E-Commerce Store, 24/7 AI WhatsApp Bot, or Custom Software?";
        }
    }

    if ($pkFirstPrefillBridge && $lang === 'en' && stripos($aiReply, 'Roman Urdu') === false) {
        $aiReply .= "\n(Reply in English, Roman Urdu, or Voice Note 😊)";
    }
}

/* ------------------------------------------------------------
   7. AUTO CRM LEAD UPSERT & NOTIFICATION
   ------------------------------------------------------------ */
try {
    $leadCheck = db()->prepare("SELECT id FROM leads WHERE phone = ? LIMIT 1");
    $leadCheck->execute([$senderPhone]);
    $existing = $leadCheck->fetch();

    if ($existing) {
        $upd = db()->prepare("UPDATE leads SET message = CONCAT(COALESCE(message,''), '\n[WhatsApp] ', ?), status = CASE WHEN status = 'new' THEN 'contacted' ELSE status END WHERE id = ?");
        $upd->execute([$msgText, $existing['id']]);
    } else {
        $leadService = $isMetaAdLead
            ? ('Meta Ad → WhatsApp AI Consultation' . ($adHeadline !== '' ? ' (' . mb_substr($adHeadline, 0, 80) . ')' : ''))
            : ($isLinkedInLead ? 'LinkedIn → WhatsApp AI Consultation' : 'WhatsApp AI Consultation');
        $leadSource  = $isMetaAdLead ? 'meta_ad_whatsapp' : ($isLinkedInLead ? 'linkedin_whatsapp' : 'whatsapp_bot');
        $leadScore   = $isMetaAdLead ? 80 : ($isLinkedInLead ? 75 : 65);
        $ins = db()->prepare("INSERT INTO leads (name, phone, service, message, source, status, lead_score) VALUES (?, ?, ?, ?, ?, 'new', ?)");
        $ins->execute([$senderName, $senderPhone, $leadService, $msgText, $leadSource, $leadScore]);

        // Email admin notification for brand new WhatsApp lead
        $alertHtml = "<h2>New " . ($isLinkedInLead ? 'LinkedIn → ' : '') . "WhatsApp Lead Connected!</h2>"
            . "<p><b>Name:</b> " . htmlspecialchars($senderName) . "</p>"
            . "<p><b>Phone / WhatsApp:</b> <a href='https://wa.me/" . htmlspecialchars($senderPhone) . "'>" . htmlspecialchars($senderPhone) . "</a></p>"
            . "<p><b>First Inquiry:</b> " . htmlspecialchars($msgText) . "</p>"
            . "<p><b>AI Bot Reply:</b> " . htmlspecialchars($aiReply) . "</p>"
            . "<hr><p><a href='https://softnexasolution.com/admin/whatsapp_bot.php'>View WhatsApp Chat Log in Dashboard &rarr;</a></p>";
        send_html_email(NOTIFY_EMAIL, "New WhatsApp Lead: {$senderName} ({$senderPhone})", $alertHtml);
    }
} catch (Exception $e) {
    error_log("WhatsApp lead capture error: " . $e->getMessage());
}

/* ------------------------------------------------------------
   8. DISPATCH OUTBOUND MESSAGE VIA META CLOUD API (WITH ANTI-DUPLICATE GUARD)
   ------------------------------------------------------------ */
// Convert Markdown links & **bold** / ### headers into native WhatsApp formatting
$aiReply = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s\)]+)\)/', function($m) {
    $label = trim($m[1]);
    $url   = trim($m[2]);
    return (stripos($label, 'http') === 0 || $label === $url) ? $url : ($label . ': ' . $url);
}, (string)$aiReply);
$aiReply = preg_replace('/\*\*(.+?)\*\*/s', '*$1*', $aiReply);
$aiReply = preg_replace('/^#{1,4}\s*(.+)$/m', '*$1*', $aiReply);
$aiReply = trim($aiReply);

$lastOutText = '';
foreach (array_reverse($recentHistory) as $rh) {
    if ($rh['role'] === 'model') {
        $lastOutText = trim((string)$rh['content']);
        break;
    }
}
if ($lastOutText !== '' && $lastOutText === trim((string)$aiReply)) {
    // Prevent sending the exact same message twice in a row!
    http_response_code(200);
    echo json_encode(['status' => 'suppressed_duplicate_reply']);
    exit;
}

$sendRes = send_meta_whatsapp_message($senderPhone, $aiReply, $recipientPhoneId);

// Autonomous Proposal-Ready Agent: auto-prepares tailored WhatsApp + PDF proposal when buying intent is detected
if (!$isMusaMessage && !$isGateway) {
    try {
        require_once __DIR__ . '/auto_proposal_agent.php';
        maybe_prepare_auto_proposal_for_chat($senderPhone, $senderName, $msgText, $recentHistory);
    } catch (Exception $e) {}
}

// Zero-latency background auto-scheduler check for 12:00 PM & 6:00 PM PKT social posts
try {
    if (!defined('SOFTNEXA_REELS_INCLUDED')) define('SOFTNEXA_REELS_INCLUDED', true);
    require_once __DIR__ . '/cron_auto_reels.php';
    maybe_trigger_due_auto_reel_async();
} catch (Exception $e) {}

if ($isMusaMessage) {
    send_meta_whatsapp_message('923355556290', "🚗 *NEW MUSA PICK & DROP INQUIRY!*\n━━━━━━━━━━━━━━━━━━━━━\n📱 *Musa Line:* +92 305 2148006\n👤 *Passenger:* {$senderName} (+{$senderPhone})\n💬 *Message:* {$msgText}\n\n🤖 *Sarah AI Responded:* AC Alto | North-Numaish-Clifton-DHA | Rs. 22k-25k\n━━━━━━━━━━━━━━━━━━━━━");
}

if ($isGateway) {
    if (empty($sendRes['http_code'])) {
        try {
            $st = db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'out', ?, ?, 'sent')");
            $st->execute(['gw_out_' . bin2hex(random_bytes(6)), $senderPhone, 'SoftNexa AI', $aiReply, 'gateway_reply']);
        } catch (Exception $e) {}
    }

    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode([
        'replies' => [
            ['message' => $aiReply]
        ],
        'reply'     => $aiReply,
        'llm_used'  => $llmSucceeded,
        'llm_debug' => $geminiKey === '' ? 'empty_key' : (empty($allLlmErrors) ? 'ok' : implode(' | ', $allLlmErrors))
    ]);
    exit;
}

http_response_code(200);
header('Content-Type: application/json');
echo json_encode([
    'ok'       => true,
    'sender'   => $senderPhone,
    'reply'    => $aiReply,
    'meta_res' => $sendRes
]);
exit;
