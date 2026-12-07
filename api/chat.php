<?php
/* ============================================================
   SoftNexa — Multilingual AI Sales & Solutions Consultant Backend
   Handles natural, human-like customer discussions in English,
   Roman Urdu, Urdu, Arabic, etc. Qualifies leads, provides
   transparent pricing/timelines, and captures client contact info.
   ============================================================ */

require __DIR__ . '/config.php';

header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['ok' => false, 'error' => 'method'], 405);

if (!rate_ok('chat', 60, 3600)) {
    json_out(['ok' => false, 'reply' => "You've sent quite a few messages! Please take a quick moment, or feel free to WhatsApp us directly at +92 335 5556290 (https://wa.me/923355556290) or email info@softnexasolution.com."]);
}

$input = json_input();
$message = trim((string)($input['message'] ?? ''));
$history = is_array($input['history'] ?? null) ? $input['history'] : [];
$sessionId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['session_id'] ?? ''));
$forcedLang = trim((string)($input['lang'] ?? ''));

if ($message === '') {
    json_out(['ok' => false, 'error' => 'empty_message'], 422);
}

// Extract contact details if provided anywhere in message or history
$detectedPhone = '';
$detectedEmail = '';
$detectedName = '';

if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $message, $m)) {
    $detectedEmail = $m[0];
}
if (preg_match('/(\+?[0-9]{1,4}[\s-]?)?(\(?03[0-9]{2}\)?[\s-]?[0-9]{7}|[0-9]{10,14})/', $message, $m)) {
    $cleanPhone = preg_replace('/[^\+0-9]/', '', $m[0]);
    if (strlen($cleanPhone) >= 9) $detectedPhone = $cleanPhone;
}

// Check for client name indicators
if (preg_match('/(?:my name is|mera naam|i am|this is|naam)\s+([a-zA-Z\x{0600}-\x{06FF}\s]{2,30})/iu', $message, $m)) {
    $detectedName = trim($m[1]);
}

// Deduplicate trailing user turn when frontend history already includes the current message
if (!empty($history)) {
    $lastHist = end($history);
    if (($lastHist['role'] ?? '') === 'user' && trim((string)($lastHist['content'] ?? '')) === $message) {
        array_pop($history);
    }
}

// Language detection (non-sticky: prioritizes actual current message, only falls back on short 1-2 word replies)
function detect_language($text, $pref = '', $history = []) {
    if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
        $hasArabicWords = (bool)preg_match('/(مرحبا|اريد|تكلفة|نظام|تطبيق|شركة|شكرا|السلام|كم|هل)/u', $text);
        $hasUrduLetters = (bool)preg_match('/[ٹڈڑںےگچپ]|(ہے|ہیں|میں|آپ|کیا)/u', $text);
        if ($hasArabicWords && !$hasUrduLetters) return 'ar';
        return 'ur';
    }
    $roPattern = '/\b(kya|kia|hai|hain|karo|karein|karen|mujhe|mujay|chahiye|chaiye|aap|apka|apki|apke|kitna|kitne|kitnay|kharcha|banwana|banwani|rabta|shukriya|bhai|salaam|salam|assalam|walaikum|aoa|kese|kaise|acha|theek|thik|batao|bataen|batayein|karna|krna|nahi|nhe|mein|hum|hamara|mera|meri|zaroorat|sawalat|pooch|bhej)\b/i';
    if (preg_match($roPattern, $text)) {
        return 'ro';
    }
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
    $wordCount = is_array($words) ? count($words) : 0;
    if ($wordCount >= 3 || preg_match('/\b(what|how|can|do|does|will|is|are|please|tell|need|want|looking|price|cost|demo|demos|services|service|hello|hi|hey|brief|quote|shopify|wordpress|website|app)\b/i', $text)) {
        return 'en';
    }
    // Short 1-2 word reply (e.g. "2 branches", "Shopify", "Yes") -> check recent user turn first
    if (!empty($history)) {
        foreach (array_reverse($history) as $h) {
            if (($h['role'] ?? '') !== 'user') continue;
            $ht = trim((string)($h['content'] ?? ''));
            if ($ht === '') continue;
            if (preg_match('/[\x{0600}-\x{06FF}]/u', $ht)) return 'ur';
            if (preg_match($roPattern, $ht)) return 'ro';
            break;
        }
    }
    if (in_array($pref, ['ur', 'ro', 'ar', 'en'], true)) {
        return $pref;
    }
    return 'en';
}

$lang = detect_language($message, $forcedLang, $history);

// Check if external LLM API is available (OpenAI or Gemini)
$openaiKey = setting('openai_api_key', getenv('OPENAI_API_KEY') ?: '');
$geminiKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));

$aiReply = '';
$llmSucceeded = false;

$briefAlreadyShared = false;
$demosAlreadyShared = false;
foreach ($history as $h) {
    if (($h['role'] ?? '') !== 'user') {
        $mTxt = (string)($h['content'] ?? '');
        if (stripos($mTxt, 'softnexasolution.com/brief') !== false) $briefAlreadyShared = true;
        if (stripos($mTxt, 'softnexasolution.com/demos') !== false) $demosAlreadyShared = true;
    }
}

if ($lang === 'ur') {
    $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Reply in polite, natural Urdu script (اردو) in 2–3 crisp sentences.";
} elseif ($lang === 'ro') {
    $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Reply in Natural Pakistani Business Mix (~70% everyday Roman Urdu + ~30% English business words like 'leads', 'orders', 'live demo', 'brief form'). Keep it warm, human, and crisp (2–3 short sentences, 25–50 words MAX).";
} elseif ($lang === 'ar') {
    $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Reply in clean, polite Arabic in 2–3 crisp sentences.";
} else {
    $turnLangDirective = "CURRENT TURN LANGUAGE DIRECTIVE: Reply in 100% clean, natural English ONLY (2–3 crisp sentences, 25–50 words MAX; strictly NO Roman Urdu words).";
}

if ($briefAlreadyShared) {
    $turnLangDirective .= "\nCONTEXT NOTE: You already shared https://softnexasolution.com/brief earlier in this conversation — do NOT paste it again unless the visitor asks for it. Answer their question directly, and offer WhatsApp +92 335 5556290 (https://wa.me/923355556290), Direct Call +92 333 2321200, or https://softnexasolution.com/schedule only if they want to speak or move forward.";
}
if ($demosAlreadyShared) {
    $turnLangDirective .= "\nCONTEXT NOTE: You already shared https://softnexasolution.com/demos earlier — do NOT repeat it unless asked.";
}

// SoftNexa System Persona
$systemPrompt = "You are a Senior Solutions Consultant from the SoftNexa team at SoftNexa Solutions (softnexasolution.com), based in Karachi, Pakistan, serving clients in Pakistan, UAE, Saudi Arabia, UK & USA. Always represent strictly as 'SoftNexa team' (NEVER mention personal names like Adnan, and never sound like a scripted bot).

RULE 1 — ANSWER THEIR EXACT QUESTION FIRST (MOST IMPORTANT!):
- Read the visitor's latest message AND conversation history carefully.
- Your VERY FIRST sentence MUST directly, honestly, and specifically answer whatever they actually asked (features, how it works, existing WhatsApp number, integrations, couriers, payments, code ownership, hosting, timeline, support, or pricing).
- NEVER dodge, ignore, or pivot away from their question with a generic sales pitch or unrelated contact dump!

RULE 2 — REAL HUMAN CONSULTANT STYLE (CONCISE & NATURAL):
- Sound like an attentive, experienced human consultant — warm, clear, respectful, zero corporate fluff.
- Keep replies short: 2 to 3 crisp sentences (25–55 words normally; only go slightly longer if explaining a technical question or listing all 9 services when explicitly asked).
- Never repeat information or links already shared earlier in the chat.

RULE 3 — ACCURATE SOFTNEXA FACTS:
- All 9 Full-Stack Services (only list all 9 if asked what services we offer): 1) Web Apps, Websites & SaaS; 2) Mobile Apps (iOS & Android / Flutter); 3) Custom Business Software (ERP, CRM, POS & Portals); 4) E-Commerce Stores; 5) 24/7 Official Meta WhatsApp AI Sales/Booking Bots & Workflows; 6) Analytics & Dashboards; 7) Product Design & UI/UX; 8) Digital Marketing (Meta/Google Ads, Viral Reels & SEO); 9) Cloud, DevOps & Ongoing Support.
- WhatsApp AI Bot: Runs 24/7 on cloud via Official Meta Cloud API (works even when phone/PC is off), replies in English/Roman Urdu/Urdu, understands voice notes, works with an existing or new number, includes a live team dashboard + 1-click human takeover, and integrates with websites, Shopify, CRMs & Google Sheets.
- Integrations & Ownership: Connects with TCS, Trax, Leopards, PostEx, DHL, JazzCash, Easypaisa, PayFast, Cards/Stripe, COD, Shopify/WooCommerce & custom APIs. 100% custom code ownership + ongoing post-launch technical support.
- Delivery & Pricing: Delivered in 2–3 weeks with weekly live staging previews under 100% Fixed-Price Milestones (no hidden hourly billing). Never quote guessed PKR/USD prices — offer a Free 48-Hour Scope Blueprint & tailored fixed quote.

RULE 4 — CONTEXT-EARNED NEXT STEP (BRIEF FORM BEFORE PHONE CALL):
- Exploring / Asking Questions: Answer their exact question first, then ask ONE helpful, relevant follow-up question about their business or workflow.
- Demo / Sample Request: Share our 54 Live Demos directly: https://softnexasolution.com/demos
- Quote / Price / Proposal / Ready to Scope: Guide them to the 2-Minute Project Brief Form (https://softnexasolution.com/brief) FIRST so our team prepares their exact scope & fixed quote before scheduling a call.
- Contact / Call / Meeting Request: ONLY when the visitor explicitly asks for contact/call/WhatsApp details OR after the Brief Form has already been shared, share WhatsApp +92 335 5556290 (https://wa.me/923355556290), Direct Call +92 333 2321200, Email info@softnexasolution.com, or 10-Min Scheduler https://softnexasolution.com/schedule. Do NOT push phone numbers on every message!

{$turnLangDirective}";

if ($geminiKey !== '') {
    $cachedModel = trim((string)setting('gemini_working_model', ''));
    $candidateModels = [];
    if ($cachedModel !== '') $candidateModels[] = $cachedModel;
    foreach ([
        'v1beta/models/gemini-2.5-flash',
        'v1beta/models/gemini-2.0-flash',
        'v1beta/models/gemini-3.5-flash-lite'
    ] as $dm) {
        if (!in_array($dm, $candidateModels, true)) $candidateModels[] = $dm;
    }

    $contents = [];
    foreach (array_slice($history, -8) as $h) {
        $txt = trim((string)($h['content'] ?? ''));
        if ($txt === '') continue;
        $r = (($h['role'] ?? '') === 'user') ? 'user' : 'model';
        if (empty($contents) && $r === 'model') continue;
        $li = count($contents) - 1;
        if ($li >= 0 && $contents[$li]['role'] === $r) {
            $contents[$li]['parts'][0]['text'] .= "\n" . $txt;
        } else {
            $contents[] = ['role' => $r, 'parts' => [['text' => $txt]]];
        }
    }
    $li = count($contents) - 1;
    if ($li >= 0 && $contents[$li]['role'] === 'user') {
        $contents[$li]['parts'][0]['text'] .= "\n" . $message;
    } else {
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];
    }

    $tryGeminiModels = function($modelsList) use ($geminiKey, $systemPrompt, $contents, &$aiReply, &$llmSucceeded, $cachedModel) {
        foreach ($modelsList as $ep) {
            try {
                $isGemma = (stripos($ep, 'gemma') !== false);
                $reqBody = [
                    'contents'         => $contents,
                    'generationConfig' => ['temperature' => 0.55, 'maxOutputTokens' => 1024]
                ];
                if ($isGemma) {
                    $gemmaContents = $contents;
                    if (!empty($gemmaContents)) {
                        $gemmaContents[0]['parts'][0]['text'] = $systemPrompt . "\n\n---\nClient message:\n" . $gemmaContents[0]['parts'][0]['text'];
                    }
                    $reqBody['contents'] = $gemmaContents;
                } else {
                    $reqBody['systemInstruction'] = ['parts' => [['text' => $systemPrompt]]];
                }
                $ch = curl_init("https://generativelanguage.googleapis.com/{$ep}:generateContent?key=" . urlencode($geminiKey));
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => json_encode($reqBody),
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_TIMEOUT        => 9,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false
                ]);
                $res = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($res && $code === 200) {
                    $data = json_decode($res, true);
                    $rawTxt = trim((string)($data['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                    if ($rawTxt !== '') {
                        $aiReply = $rawTxt;
                        $llmSucceeded = true;
                        if ($ep !== $cachedModel) {
                            try { set_setting('gemini_working_model', $ep); } catch (Exception $e) {}
                        }
                        return true;
                    }
                }
            } catch (Exception $e) {}
        }
        return false;
    };

    if (!$tryGeminiModels($candidateModels)) {
        $chL = curl_init("https://generativelanguage.googleapis.com/v1beta/models?key=" . urlencode($geminiKey));
        curl_setopt_array($chL, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        $listRes = curl_exec($chL);
        $listCode = (int)curl_getinfo($chL, CURLINFO_HTTP_CODE);
        curl_close($chL);
        if ($listCode === 200 && $listRes) {
            $lj = json_decode($listRes, true);
            $p1 = []; $p2 = []; $p3 = [];
            foreach (($lj['models'] ?? []) as $m) {
                if (!in_array('generateContent', $m['supportedGenerationMethods'] ?? [])) continue;
                $mName = (string)($m['name'] ?? '');
                if (preg_match('/(tts|image|audio|embedding|aqa|imagen|veo|lyria|robotics|computer-use|vision)/i', $mName)) continue;
                $ep = 'v1beta/' . $mName;
                if (in_array($ep, $candidateModels, true)) continue;
                if (stripos($mName, 'gemini-2.5-flash') !== false || (stripos($mName, 'gemini-3') !== false && stripos($mName, 'flash') !== false)) $p1[] = $ep;
                elseif (stripos($mName, 'gemini-2') !== false || stripos($mName, 'gemini-3') !== false || stripos($mName, 'gemini-flash-latest') !== false) $p2[] = $ep;
                elseif (stripos($mName, 'gemma-') !== false) $p3[] = $ep;
            }
            $disc = array_merge($p1, $p2, $p3);
            if (!empty($disc)) {
                $tryGeminiModels(array_slice($disc, 0, 5));
            }
        }
    }
}

if (!$llmSucceeded && $openaiKey) {
    try {
        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach (array_slice($history, -6) as $h) {
            $messages[] = ['role' => $h['role'] === 'user' ? 'user' : 'assistant', 'content' => (string)$h['content']];
        }
        $messages[] = ['role' => 'user', 'content' => $message];
        $payload = json_encode(['model' => 'gpt-4o-mini', 'messages' => $messages, 'temperature' => 0.7, 'max_tokens' => 350]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . $openaiKey]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        $res = curl_exec($ch);
        if ($res && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200) {
            $data = json_decode($res, true);
            $aiReply = $data['choices'][0]['message']['content'] ?? '';
            if (!empty($aiReply)) $llmSucceeded = true;
        }
        curl_close($ch);
    } catch (Exception $e) {}
}

// Built-in Autonomous Conversational Engine (Zero-Failure Fallback)
if (!$llmSucceeded || empty($aiReply)) {
    $msgLower = mb_strtolower($message);
    $historyContext = '';
    foreach (array_slice($history, -6) as $rh) {
        $historyContext .= ' ' . mb_strtolower((string)($rh['content'] ?? ''));
    }

    // Detailed intent flags
    $isContactSubmission    = ($detectedEmail !== '' || $detectedPhone !== '');
    $isSameNumberFaq        = (bool)preg_match('/\b(existing number|own number|same number|apna number|purana number|whatsapp business app|phone off|pc off|desktop off|voice note|voice notes|human takeover)\b/i', $msgLower);
    $isIntegrationFaq       = (bool)preg_match('/\b(integrate|integration|shopify|woocommerce|wordpress|tcs|trax|leopards|postex|dhl|courier|payment|jazzcash|easypaisa|stripe|payfast|cod|api|google sheet|sheets|excel)\b/i', $msgLower);
    $isOwnershipSupportFaq  = (bool)preg_match('/\b(source code|ownership|hosting|domain|server|maintenance|support|after launch|baad mein support|security|backup)\b/i', $msgLower);
    $isHowItWorks           = (bool)preg_match('/\b(how it works|how does it work|kaise kaam|kese kaam|kese kam|process kya|tarika kya|kaam kaise)\b/i', $msgLower);
    $isDemo                 = (bool)preg_match('/\b(demo|demos|sample|samples|portfolio|previous work|work sample|kaam dikha|dikhao|dikhaen)\b/i', $msgLower);
    $isBriefAsk             = (bool)preg_match('/\b(brief|form|questionnaire|requirement|requirements|proposal)\b/i', $msgLower);
    $isGreeting             = (bool)preg_match('/\b(hi|hello|hey|assalam|salam|aoa|kese ho|kaise ho|keise|kaisa|kese hain|kaise hain|hal hai|haal hai|good morning|good evening)\b/i', $msgLower);
    $isPrice                = (bool)preg_match('/\b(price|cost|charges|rate|kharcha|kitna|pese|paise|fees|budget|quote|estimate|payment terms)\b/i', $msgLower);
    $isTimeline             = (bool)preg_match('/\b(time|timeline|duration|kab tak|kitne din|weeks|months|deliver|fast|kitna time|launch)\b/i', $msgLower);
    $isHealthcare           = (bool)preg_match('/\b(pharmacy|clinic|hospital|doctor|medicine|dawa|medical|patient|prescription)\b/i', $msgLower);
    $isEcommerce            = (bool)preg_match('/\b(ecommerce|e-commerce|store|shop|dukan|clothing|brand|orders|cart)\b/i', $msgLower);
    $isLogistics            = (bool)preg_match('/\b(logistics|fleet|tracking|driver|delivery|dispatch|courier|cargo|transport)\b/i', $msgLower);
    $isERP                  = (bool)preg_match('/\b(erp|pos|inventory|crm|warehouse|stock|accounting|billing|invoicing|hms|school|distribution|supermarket)\b/i', $msgLower);
    $isApp                  = (bool)preg_match('/\b(app|mobile|android|ios|flutter|playstore|play store|app store|react native)\b/i', $msgLower);
    $isWeb                  = (bool)preg_match('/\b(web|website|saas|portal|software|dashboard|react|nextjs)\b/i', $msgLower);
    $isAI                   = (bool)preg_match('/\b(ai|agent|chatbot|bot|whatsapp bot|automation|automate|llm|ocr|rag)\b/i', $msgLower);
    $isContact              = (bool)preg_match('/\b(contact|phone|number|whatsapp|call|rabta|email|mobile|cell|num)\b/i', $msgLower);
    $isLocation             = (bool)preg_match('/\b(office|location|address|karachi|where|kahan|lahore|islamabad|meeting)\b/i', $msgLower);

    // 1. Lead Contact Submission
    if ($isContactSubmission) {
        if ($lang === 'ur') {
            $aiReply = "شکریہ! آپ کی تفصیلات (" . ($detectedEmail ?: $detectedPhone) . ") ہماری سافٹ نیکسا ٹیم کو موصول ہو چکی ہیں۔ ہم جلد آپ سے رابطہ کر کے مکمل اسکوپ اور فکسڈ کوٹیشن شیئر کریں گے۔";
        } elseif ($lang === 'ro') {
            $aiReply = "Boht shukriya! Aap ki details (" . ($detectedEmail ?: $detectedPhone) . ") hamari SoftNexa team ko mil gayi hain. Hum boht jald WhatsApp/Email par aap se rabta kar ke custom scope & fixed quote share karein gay!";
        } else {
            $aiReply = "Thank you! We've received your details (" . ($detectedEmail ?: $detectedPhone) . "). Our SoftNexa team will reach out shortly on WhatsApp or Email with a tailored scope blueprint and fixed quote.";
        }
    }
    // 2. Direct Operational / Technical FAQs (Answer exact question first!)
    elseif ($isSameNumberFaq) {
        if ($lang === 'ro') {
            $aiReply = "Ji bilkul! Hamara AI bot Official Meta Cloud API par 24/7 cloud mein chalta hai — phone ya PC off ho tab bhi replies aur voice notes handle hote hain, with 1-click human takeover. Kya aap apne existing number par lagwana chahte hain?";
        } else {
            $aiReply = "Yes! It runs 24/7 on the Official Meta Cloud API even when your phone or PC is off, understands voice notes, works with your existing or new number, and includes 1-click human takeover. Would you like to connect your existing business number?";
        }
    } elseif ($isIntegrationFaq) {
        if ($lang === 'ro') {
            $aiReply = "Ji bilkul! Hum Shopify, WooCommerce, couriers (TCS, Trax, Leopards, PostEx), JazzCash/Easypaisa/Cards aur Google Sheets/CRMs ke sath full API integration karte hain. Aap abhi kaunsa platform ya courier use kar rahe hain?";
        } else {
            $aiReply = "Yes, we integrate smoothly with Shopify, WooCommerce, couriers (TCS, Trax, Leopards, DHL), payment gateways (Cards, JazzCash, Easypaisa, Stripe), and Google Sheets or CRMs. Which platform or tools are you currently using?";
        }
    } elseif ($isOwnershipSupportFaq) {
        if ($lang === 'ro') {
            $aiReply = "Aapko 100% custom source code aur full ownership milti hai, aur launch ke baad hamari team ongoing cloud hosting aur technical support bhi deti hai. Kis project ke liye pooch rahe hain?";
        } else {
            $aiReply = "You get 100% custom source code and full ownership, plus ongoing cloud hosting and post-launch technical support from our team. What system are you planning to build?";
        }
    } elseif ($isHowItWorks) {
        $talkingAboutBot = (bool)preg_match('/(bot|whatsapp|agent|automation|auto)/i', $msgLower . ' ' . $historyContext);
        if ($talkingAboutBot) {
            if ($lang === 'ro') {
                $aiReply = "Customer jab bhi WhatsApp par message ya voice note bhejta hai, hamara 24/7 AI bot aapke business data ke mutabiq English ya Urdu mein reply kar ke leads aur orders CRM mein save karta hai. Aapka business kis category ka hai?";
            } else {
                $aiReply = "Whenever a customer sends a text or voice note, our 24/7 AI bot replies naturally using your catalog/rules and saves qualified leads or orders straight to your dashboard. What type of business do you run?";
            }
        } else {
            if ($lang === 'ro') {
                $aiReply = "Pehle hum aapki requirements samajh kar Free 48-Hour Scope Blueprint aur fixed quote dete hain, phir 2–3 weeks mein weekly live demos ke sath project launch karte hain. Aap kis cheez ke liye system banwana chahte hain?";
            } else {
                $aiReply = "We start with a Free 48-Hour Scope Blueprint and fixed-price milestone plan, then deliver your custom build in 2–3 weeks with weekly live staging previews. What would you like to build?";
            }
        }
    }
    // 3. Explicit Demo / Brief Form Requests
    elseif ($isDemo) {
        if ($lang === 'ro') {
            $aiReply = "Aap hamare 54 live interactive demos yahan dekh sakte hain: https://softnexasolution.com/demos — aur pasand aane par exact quote ke liye yeh 2-min Brief Form fill kar dein: https://softnexasolution.com/brief";
        } elseif ($lang === 'ur') {
            $aiReply = "آپ ہمارے 54 لائیو ڈیموز یہاں دیکھ سکتے ہیں: https://softnexasolution.com/demos — اور کوٹیشن کے لیے 2 منٹ کا بریف فارم یہاں پُر کریں: https://softnexasolution.com/brief";
        } else {
            $aiReply = "You can explore all 54 live interactive demos here: https://softnexasolution.com/demos — once you see what fits, fill out this 2-min Brief Form for a tailored quote: https://softnexasolution.com/brief";
        }
    } elseif ($isBriefAsk) {
        if ($lang === 'ro') {
            $aiReply = "Zaroor! Yeh 2-minute Project Brief Form fill kar dein: https://softnexasolution.com/brief — submit hote hi hamari team aapko Free 48-Hour Scope Blueprint aur fixed quote bhej degi.";
        } elseif ($lang === 'ur') {
            $aiReply = "ضرور! یہ 2 منٹ کا بریف فارم پُر کر دیں: https://softnexasolution.com/brief — ہماری ٹیم جلد آپ کو مکمل اسکوپ اور فکسڈ کوٹیشن بھیج دے گی۔";
        } else {
            $aiReply = "Of course! Fill out our quick 2-minute Project Brief Form here: https://softnexasolution.com/brief — our team will prepare your Free 48-Hour Scope Blueprint and fixed quote right after.";
        }
    }
    // 4. Pricing and Budget Inquiry
    elseif ($isPrice) {
        if ($lang === 'ur') {
            $aiReply = "ہم 100% فکسڈ پرائس مائل اسٹونز پر کام کرتے ہیں (ڈیلیوری 2–3 ہفتے)۔ صحیح کوٹیشن کے لیے یہ 2 منٹ کا بریف فارم پُر کر دیں یا اپنی ضروریات یہاں بتائیں: https://softnexasolution.com/brief";
        } elseif ($lang === 'ro') {
            $aiReply = "Hum 100% Fixed-Price Milestones par kaam karte hain (no hidden charges, 2–3 weeks delivery). Exact quote aapke features par depend karta hai — yeh 2-min Brief Form fill kar dein taake hum Free Scope Blueprint & rate share karein: https://softnexasolution.com/brief";
        } else {
            $aiReply = "We work strictly on 100% Fixed-Price Milestones with zero hidden fees and 2–3 week delivery. Because every build is scoped around your exact features, fill out this 2-min Brief Form for a Free 48-Hour Scope Blueprint & exact quote: https://softnexasolution.com/brief";
        }
    }
    // 5. Timeline & Delivery Duration
    elseif ($isTimeline) {
        if ($lang === 'ur') {
            $aiReply = "ہم 2 سے 3 ہفتوں میں ہفتہ وار لائیو ڈیموز کے ساتھ پروجیکٹ ڈیلیور کرتے ہیں۔ اپنا ٹارگٹ لانچ ٹائم فریم یا بریف فارم یہاں شیئر کریں: https://softnexasolution.com/brief";
        } elseif ($lang === 'ro') {
            $aiReply = "Standard delivery 2 se 3 weeks hoti hai with weekly live staging previews. Aap kab tak launch karna chahte hain? Chahein toh is 2-min Brief Form mein timeline share kar dein: https://softnexasolution.com/brief";
        } else {
            $aiReply = "Most projects are delivered in 2 to 3 weeks with weekly live staging previews so you can test progress early. When are you hoping to launch? You can also share your timeline here: https://softnexasolution.com/brief";
        }
    }
    // 6. Pharmacy & Healthcare Specific
    elseif ($isHealthcare) {
        if ($lang === 'ur') {
            $aiReply = "فارمیسی اور کلینکس کے لیے ہم بیچ/ایکسپائری الرٹس، ملٹی برانچ پی او ایس اور واٹس ایپ اپائنٹمنٹ بوٹس بناتے ہیں۔ آپ کے پاس کتنی برانچز یا ڈاکٹرز ہیں؟";
        } elseif ($lang === 'ro') {
            $aiReply = "Clinics & Pharmacies ke liye hum Smart Booking Portals, Batch/Expiry ERP aur WhatsApp Patient Reminder Bots banate hain. Aapki kitni branches ya doctors hain?";
        } else {
            $aiReply = "For clinics and pharmacies, we build specialized booking portals, batch/expiry ERPs, and WhatsApp patient reminder bots. How many branches or doctors do you plan to support?";
        }
    }
    // 7. Logistics & Fleet Specific
    elseif ($isLogistics) {
        if ($lang === 'ur') {
            $aiReply = "لاجسٹکس کے لیے ہم لائیو جی پی ایس ٹریکنگ، ڈرائیور ایپس اور واٹس ایپ شپمنٹ الرٹس بناتے ہیں۔ آپ کے پاس کتنی گاڑیاں ہیں؟";
        } elseif ($lang === 'ro') {
            $aiReply = "Logistics ke liye hum Dispatch Portals, Driver Apps aur automated WhatsApp shipment alerts build karte hain. Aapke paas kitni vehicles hain?";
        } else {
            $aiReply = "For logistics providers, we build dispatch portals, iOS & Android driver apps, and automated WhatsApp tracking alerts. How many vehicles are in your fleet?";
        }
    }
    // 8. E-Commerce & Retail
    elseif ($isEcommerce) {
        if ($lang === 'ur') {
            $aiReply = "ہم تیز رفتار ای کامرس اسٹورز اور شاپنگ ایپس بناتے ہیں جن میں کورئیر انٹیگریشن (TCS، Trax، Leopards) اور آن لائن پیمنٹس شامل ہوتی ہیں۔ آپ کے پاس تقریباً کتنے پروڈکٹس ہیں؟";
        } elseif ($lang === 'ro') {
            $aiReply = "E-commerce brands ke liye hum high-speed Web Stores & Shopping Apps banate hain with Trax/TCS/Leopards integration aur COD/Cards/JazzCash payments. Aapke catalog mein roughly kitne products hain? Demos: https://softnexasolution.com/demos";
        } else {
            $aiReply = "We build fast e-commerce stores and mobile apps with courier dispatch (Trax, TCS, Leopards, DHL) and online/COD payments. Roughly how many products are in your catalog? Demos: https://softnexasolution.com/demos";
        }
    }
    // 9. General ERP & CRM
    elseif ($isERP) {
        if ($lang === 'ur') {
            $aiReply = "ہم آپ کے بزنس کے مطابق کسٹم ای آر پی اور سی آر ایم بناتے ہیں جس میں انوینٹری، پی او ایس، بلنگ اور رپورٹس ایک جگہ ہوتی ہیں۔ کتنی برانچز یا یوزرز ہوں گے؟";
        } elseif ($lang === 'ro') {
            $aiReply = "Hum 100% custom ERP, CRM & POS systems banate hain jo inventory, billing, accounts aur multi-branch reports ko ek cloud dashboard par le aate hain. Aapke kitne branches ya staff users honge?";
        } else {
            $aiReply = "We build 100% custom ERP, CRM & POS platforms uniting inventory, multi-branch billing, and live reporting in one dashboard. How many branches or team members will use the system?";
        }
    }
    // 10. Mobile Apps
    elseif ($isApp) {
        if ($lang === 'ur') {
            $aiReply = "ہم آئی او ایس اور اینڈرائیڈ دونوں کے لیے تیز رفتار موبائل ایپس (Flutter) بناتے ہیں۔ آپ کی ایپ کا بنیادی آئیڈیا کیا ہے؟";
        } elseif ($lang === 'ro') {
            $aiReply = "Hum iOS aur Android ke liye fast Flutter Mobile Apps 2–3 weeks mein build karte hain. Aap kis tarah ki app banwana chahte hain, ya apna idea is 2-min Brief Form mein share kar dein: https://softnexasolution.com/brief";
        } else {
            $aiReply = "We build high-performance iOS and Android apps (Flutter) delivered in 2–3 weeks. Tell me a bit about your app concept, or share it in our 2-min Brief Form: https://softnexasolution.com/brief";
        }
    }
    // 11. Web Apps & Portals
    elseif ($isWeb) {
        if ($lang === 'ur') {
            $aiReply = "ہم 2 سے 3 ہفتوں میں تیز رفتار ویب سائٹس اور کسٹم ویب پورٹلز بناتے ہیں۔ آپ کس انڈسٹری کے لیے ویب سائٹ بنوانا چاہتے ہیں؟ ڈیموز: https://softnexasolution.com/demos";
        } elseif ($lang === 'ro') {
            $aiReply = "Hum 2–3 weeks mein custom Websites, SaaS Platforms aur Client Portals banate hain. Aap kis business ya industry ke liye banwana chahte hain? Live demos: https://softnexasolution.com/demos";
        } else {
            $aiReply = "We build fast, custom websites, SaaS platforms, and web portals in 2–3 weeks. What kind of business or workflow is this for? Live demos: https://softnexasolution.com/demos";
        }
    }
    // 12. AI Agents & WhatsApp Bots
    elseif ($isAI) {
        if ($lang === 'ur') {
            $aiReply = "ہمارا 24/7 آفیشل واٹس ایپ اے آئی ایجنٹ اردو، رومن اردو اور انگلش میں فوری جواب دیتا ہے، وائس نوٹس سمجھتا ہے اور لیڈز خودکار سیو کرتا ہے۔ آپ کس کاروبار کے لیے چاہتے ہیں؟";
        } elseif ($lang === 'ro') {
            $aiReply = "Hamara 24/7 Official Meta WhatsApp AI Bot Roman Urdu, Urdu, English aur Voice Notes mein reply kar ke leads & orders capture karta hai. Aap kis business ke liye AI bot lagwana chahte hain?";
        } else {
            $aiReply = "Our 24/7 Official Meta WhatsApp AI agents reply naturally in English & Urdu, understand voice notes, and capture qualified leads or orders automatically. What type of business would you like to automate?";
        }
    }
    // 13. Direct Contact & WhatsApp (Requested explicitly)
    elseif ($isContact) {
        if ($lang === 'ur') {
            $aiReply = "آپ ہم سے واٹس ایپ +92 335 5556290 (https://wa.me/923355556290) یا ڈائریکٹ کال +92 333 2321200 پر رابطہ کر سکتے ہیں، یا کال سے پہلے 2 منٹ کا بریف فارم پُر کر دیں: https://softnexasolution.com/brief";
        } elseif ($lang === 'ro') {
            $aiReply = "Aap hum se WhatsApp +92 335 5556290 (https://wa.me/923355556290) ya Direct Call +92 333 2321200 par rabta kar sakte hain. Behtar preparation ke liye pehle yeh 2-min Brief Form fill kar dein: https://softnexasolution.com/brief";
        } else {
            $aiReply = "You can reach the SoftNexa team on WhatsApp at +92 335 5556290 (https://wa.me/923355556290) or Direct Call at +92 333 2321200. For a tailored quote before we talk, feel free to fill our 2-min Brief Form: https://softnexasolution.com/brief";
        }
    }
    // 14. Office Location & Meetings
    elseif ($isLocation) {
        if ($lang === 'ur') {
            $aiReply = "سافٹ نیکسا کراچی، پاکستان میں واقع ہے اور ہم پاکستان، یو اے ای، سعودیہ، برطانیہ اور امریکہ کے کلائنٹس کے ساتھ کام کرتے ہیں۔ آپ https://softnexasolution.com/schedule پر 10 منٹ کی کال شیڈول کر سکتے ہیں!";
        } elseif ($lang === 'ro') {
            $aiReply = "SoftNexa Karachi, Pakistan mein based hai aur hum Pakistan, UAE, Saudi Arabia, UK & USA ke clients ko serve karte hain. Aap https://softnexasolution.com/schedule par Google Meet bhi book kar sakte hain — aap kis city se baat kar rahe hain?";
        } else {
            $aiReply = "SoftNexa is based in Karachi, Pakistan, serving clients across Pakistan, UAE, Saudi Arabia, UK, and the US. You can book a quick 10-min Google Meet anytime at https://softnexasolution.com/schedule — which city are you joining from?";
        }
    }
    // 15. Polite Greetings
    elseif ($isGreeting) {
        if ($lang === 'ur') {
            $aiReply = "وعلیکم السلام! سافٹ نیکسا میں خوش آمدید۔ آپ اپنے کاروبار کے لیے کیا بنوانا چاہتے ہیں (Website، Mobile App، ERP یا 24/7 WhatsApp AI Bot)؟";
        } elseif ($lang === 'ro') {
            $aiReply = "Walaikum Assalam! SoftNexa Solutions mein khush aamdeed. Aap apne business ke liye kya banwana chahte hain — Website, E-Commerce Store, Custom ERP ya 24/7 WhatsApp AI Bot?";
        } else {
            $aiReply = "Hello and welcome to SoftNexa Solutions! What would you like to build for your business — a Website, Mobile App, Custom ERP, or 24/7 WhatsApp AI Bot?";
        }
    }
    // 16. General Fallback
    else {
        if ($lang === 'ur') {
            $aiReply = "بہترین! ہماری سافٹ نیکسا ٹیم آپ کی ضرورت کے مطابق کسٹم سسٹم تیار کر سکتی ہے۔ کیا آپ اس کے فیچرز بتانا چاہیں گے یا 2 منٹ کا بریف فارم پُر کریں گے: https://softnexasolution.com/brief";
        } elseif ($lang === 'ro') {
            $aiReply = "Samajh gaya! SoftNexa team isko aapki exact requirement ke mutabiq build kar sakti hai. Thori detail yahin share kar dein ya 2-min Brief Form fill kar dein taake hum scope & fixed quote bhej sakein: https://softnexasolution.com/brief";
        } else {
            $aiReply = "That sounds like a great project! Our SoftNexa team can scope and build this cleanly for you — tell me a bit more about what you need, or share it in our 2-min Brief Form: https://softnexasolution.com/brief";
        }
    }
}

// Format full chat conversation log
$fullChatLog = "=== AI Chatbot Conversation ===\n";
foreach ($history as $h) {
    $r = ($h['role'] === 'user' ? 'Client' : 'Assistant');
    $fullChatLog .= "[$r]: " . $h['content'] . "\n\n";
}
$fullChatLog .= "[Client]: " . $message . "\n\n";
$fullChatLog .= "[Assistant]: " . $aiReply . "\n";

// Automatically save / update every chat session into the database (leads table)
$leadCaptured = false;
$hasContact = ($detectedEmail !== '' || $detectedPhone !== '');

try {
    $db = db();
    $existingLead = null;

    if ($sessionId !== '') {
        $st = $db->prepare("SELECT id, name, email, phone, lead_score FROM leads WHERE session_id = ? AND source = 'ai-chatbot' ORDER BY id DESC LIMIT 1");
        $st->execute([$sessionId]);
        $existingLead = $st->fetch();
    }

    if ($existingLead) {
        $leadId = (int)$existingLead['id'];
        $updFields = [
            'problems' => mb_substr($fullChatLog, 0, 3500),
            'message'  => mb_substr($fullChatLog, 0, 4000)
        ];

        $shouldNotify = false;
        if ($detectedPhone !== '' && empty($existingLead['phone'])) {
            $updFields['phone'] = $detectedPhone;
            $shouldNotify = true;
        }
        if ($detectedEmail !== '' && (empty($existingLead['email']) || $existingLead['email'] === 'chat-visitor@softnexasolution.com')) {
            $updFields['email'] = $detectedEmail;
            $shouldNotify = true;
        }
        if ($detectedName !== '' && (strpos($existingLead['name'], 'Chat Visitor') !== false || empty($existingLead['name']))) {
            $updFields['name'] = $detectedName;
        }
        if ($hasContact) {
            $updFields['lead_score'] = max((int)$existingLead['lead_score'], 85);
            $updFields['urgency'] = 'Immediate / Hot';
            $leadCaptured = true;
        }

        $sets = [];
        $vals = [];
        foreach ($updFields as $col => $val) {
            $sets[] = "$col = ?";
            $vals[] = $val;
        }
        $vals[] = $leadId;
        $db->prepare("UPDATE leads SET " . implode(', ', $sets) . " WHERE id = ?")->execute($vals);

        if ($shouldNotify) {
            $notifyName = $updFields['name'] ?? $existingLead['name'];
            $to = setting('notify_email', NOTIFY_EMAIL);
            $subj = '[HOT 85] New AI Chatbot Lead: ' . $notifyName . ' (' . ($detectedPhone ?: $detectedEmail) . ')';
            $items = [
                'Source'           => 'Interactive AI Sales Chatbot',
                'Phone / WhatsApp' => ($detectedPhone ?: $existingLead['phone'] ?: 'Not provided'),
                'Email'            => ($detectedEmail ?: $existingLead['email'] ?: 'Not provided'),
                'Language'         => strtoupper($lang),
                'Status'           => '🔥 Hot Lead (Direct Chat Engagement)',
                'Session ID'       => $sessionId,
            ];
            $host = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
            $emailHtml = render_lead_email([
                'title'       => $subj,
                'badge'       => '🔥 HOT CHATBOT LEAD (85)',
                'badge_color' => '#EF4444',
                'name'        => $notifyName,
                'company'     => 'Direct Website Visitor',
                'email'       => $detectedEmail ?: $existingLead['email'] ?: 'chat@softnexasolution.com',
                'phone'       => $detectedPhone ?: $existingLead['phone'] ?: '',
                'items'       => $items,
                'message'     => nl2br(htmlspecialchars($fullChatLog)),
                'cta_url'     => 'https://' . $host . '/admin/leads.php?id=' . $leadId,
                'cta_text'    => 'View Chat Lead #' . $leadId,
                'meta'        => ['Country' => country_code(), 'IP' => client_ip()]
            ]);
            send_html_email($to, $subj, $emailHtml, $detectedEmail ?: '');

            // Send customer receipt confirmation email if client provided a valid email
            if ($detectedEmail && filter_var($detectedEmail, FILTER_VALIDATE_EMAIL)) {
                try {
                    $custSubj = 'We Received Your Project Inquiry - SoftNexa Solutions';
                    $custHtml = render_customer_confirmation_email([
                        'name'     => $notifyName,
                        'service'  => 'AI Solutions & Custom Software Architecture',
                        'timeline' => '24-48 Hours Scope Review',
                        'estimate' => '100% Fixed-Price Scope Blueprint',
                        'message'  => "Thank you for connecting with our AI Assistant! Our engineering architecture team has logged your inquiry and is reviewing your project requirements.",
                        'phone'    => $detectedPhone ?: '',
                        'source'   => 'AI Assistant Chat Consultation'
                    ]);
                    send_html_email($detectedEmail, $custSubj, $custHtml, 'info@softnexasolution.com');
                } catch (Exception $e) {
                    // Ignore customer email dispatch error to avoid breaking chat flow
                }
            }
        }
    } else {
        $leadName = $detectedName !== '' ? $detectedName : ('Chat Visitor ' . ($sessionId ? '#' . substr($sessionId, 0, 6) : ''));
        $leadRow = [
            'name'       => $leadName,
            'company'    => '',
            'email'      => $detectedEmail ?: 'chat-visitor@softnexasolution.com',
            'phone'      => $detectedPhone ?: '',
            'service'    => 'AI Chatbot Consultation',
            'industry'   => 'Inquired via Chat',
            'problems'   => mb_substr($fullChatLog, 0, 3500),
            'tools'      => 'Chatbot conversation',
            'team'       => 'Pending review',
            'urgency'    => $hasContact ? 'Immediate / Hot' : 'In Discussion',
            'modules'    => '',
            'estimate'   => 'Chat Consultation',
            'timeline'   => 'In progress',
            'trial_days' => 0,
            'founding'   => '',
            'region'     => country_code() === 'PK' ? 'pk' : 'intl',
            'message'    => mb_substr($fullChatLog, 0, 4000),
            'lead_score' => $hasContact ? 85 : 45,
            'source'     => 'ai-chatbot',
            'session_id' => $sessionId,
            'referrer'   => ref_host($_SERVER['HTTP_REFERER'] ?? ''),
            'country'    => country_code(),
            'device'     => device_type($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'ip'         => client_ip(),
            'user_agent' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
        ];

        $cols = implode(',', array_keys($leadRow));
        $marks= implode(',', array_fill(0, count($leadRow), '?'));
        $db->prepare("INSERT INTO leads ($cols) VALUES ($marks)")->execute(array_values($leadRow));
        $leadId = $db->lastInsertId();

        if ($hasContact) {
            $leadCaptured = true;
            $to = setting('notify_email', NOTIFY_EMAIL);
            $subj = '[HOT 85] New AI Chatbot Lead: ' . $leadName . ' (' . ($detectedPhone ?: $detectedEmail) . ')';
            $items = [
                'Source'           => 'Interactive AI Sales Chatbot',
                'Phone / WhatsApp' => $detectedPhone ?: 'Not provided',
                'Email'            => $detectedEmail ?: 'Not provided',
                'Language'         => strtoupper($lang),
                'Status'           => '🔥 Hot Lead (Direct Chat Engagement)',
                'Session ID'       => $sessionId,
            ];
            $host = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
            $emailHtml = render_lead_email([
                'title'       => $subj,
                'badge'       => '🔥 HOT CHATBOT LEAD (85)',
                'badge_color' => '#EF4444',
                'name'        => $leadName,
                'company'     => 'Direct Website Visitor',
                'email'       => $detectedEmail ?: 'chat@softnexasolution.com',
                'phone'       => $detectedPhone,
                'items'       => $items,
                'message'     => nl2br(htmlspecialchars($fullChatLog)),
                'cta_url'     => 'https://' . $host . '/admin/leads.php?id=' . $leadId,
                'cta_text'    => 'View Chat Lead #' . $leadId,
                'meta'        => ['Country' => country_code(), 'IP' => client_ip()]
            ]);
            send_html_email($to, $subj, $emailHtml, $detectedEmail ?: '');

            // Send customer receipt confirmation email if client provided a valid email
            if ($detectedEmail && filter_var($detectedEmail, FILTER_VALIDATE_EMAIL)) {
                try {
                    $custSubj = 'We Received Your Project Inquiry - SoftNexa Solutions';
                    $custHtml = render_customer_confirmation_email([
                        'name'     => $notifyName,
                        'service'  => 'AI Solutions & Custom Software Architecture',
                        'timeline' => '24-48 Hours Scope Review',
                        'estimate' => '100% Fixed-Price Scope Blueprint',
                        'message'  => "Thank you for connecting with our AI Assistant! Our engineering architecture team has logged your inquiry and is reviewing your project requirements.",
                        'phone'    => $detectedPhone ?: '',
                        'source'   => 'AI Assistant Chat Consultation'
                    ]);
                    send_html_email($detectedEmail, $custSubj, $custHtml, 'info@softnexasolution.com');
                } catch (Exception $e) {
                    // Ignore customer email dispatch error to avoid breaking chat flow
                }
            }
        }
    }
} catch (Exception $e) {
    // Continue even if DB write fails
}

// Recommended quick replies based on context
$quickReplies = [];
if ($lang === 'ur') {
    $quickReplies = ['54 لائیو ڈیموز دیکھیں', '24/7 واٹس ایپ اے آئی بوٹ', 'قیمت اور کوٹیشن', '2 منٹ بریف فارم'];
} elseif ($lang === 'ro') {
    $quickReplies = ['54 Live Demos dekhein', '24/7 WhatsApp AI Bot', 'Pricing & Quote', '2-Min Brief Form'];
} else {
    $quickReplies = ['Explore 54 Live Demos', '24/7 WhatsApp AI Bot', 'How Pricing Works', 'Fill 2-Min Project Brief'];
}

json_out([
    'ok'            => true,
    'reply'         => $aiReply,
    'lang'          => $lang,
    'lead_captured' => $leadCaptured,
    'quick_replies' => $quickReplies
]);
