<?php
/* ============================================================
   SoftNexa — Official WhatsApp AI Cloud API Bot Control Center
   Configure Meta Cloud API, Monitor Live Transcripts, Test Sender
   ============================================================ */

require_once __DIR__ . '/_guard.php';
require_admin();
require_once __DIR__ . '/../api/auto_proposal_agent.php';

init_whatsapp_tables();
init_auto_proposals_table();

// Branded Printable PDF Proposal View (?print_proposal=ID)
if (!empty($_GET['print_proposal'])) {
    $pid = (int)$_GET['print_proposal'];
    $pSt = db()->prepare("SELECT * FROM auto_proposals WHERE id = ? LIMIT 1");
    $pSt->execute([$pid]);
    $pr = $pSt->fetch(PDO::FETCH_ASSOC);
    if (!$pr) { die('Proposal not found.'); }
    ?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>SoftNexa Proposal — <?= e($pr['client_name']) ?></title>
    <style>
      body{font-family:'Segoe UI',system-ui,sans-serif;color:#0F172A;max-width:820px;margin:28px auto;padding:0 24px;line-height:1.65}
      .hd{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #6E4BFF;padding-bottom:16px;margin-bottom:22px}
      .brand{font-size:1.6rem;font-weight:800;color:#0F172A}.brand span{color:#6E4BFF}
      .meta{text-align:right;font-size:.86rem;color:#475569}
      h3{color:#1E1B4B;margin:22px 0 8px;border-left:4px solid #6E4BFF;padding-left:10px}
      table{width:100%;border-collapse:collapse;margin:14px 0;font-size:.9rem}
      th,td{border:1px solid #CBD5E1;padding:9px 12px;text-align:left}th{background:#F1F5F9}
      .ft{margin-top:30px;padding:16px;border-radius:12px;background:#F8FAFC;border:1px solid #E2E8F0;font-size:.86rem;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px}
      @media print{.noprint{display:none!important}body{margin:0}}
    </style></head><body>
    <div class="noprint" style="margin-bottom:16px;display:flex;gap:10px">
      <button onclick="window.print()" style="padding:9px 18px;border:0;border-radius:8px;background:#6E4BFF;color:#fff;font-weight:700;cursor:pointer">🖨️ Print / Save as PDF</button>
      <a href="whatsapp_bot.php#auto-proposals" style="padding:9px 14px;border-radius:8px;background:#E2E8F0;color:#0F172A;text-decoration:none;font-weight:600">← Back to Dashboard</a>
    </div>
    <div class="hd">
      <div><div class="brand">Soft<span>Nexa</span> Solutions</div><div style="font-size:.86rem;color:#475569">Custom Software · ERP/POS · 24/7 WhatsApp AI Agents</div></div>
      <div class="meta"><b>Prepared For:</b> <?= e($pr['client_name']) ?><br><b>WhatsApp:</b> +<?= e($pr['phone']) ?><br><b>Date:</b> <?= date('M j, Y', strtotime($pr['created_at'])) ?></div>
    </div>
    <div style="padding:12px 16px;border-radius:10px;background:#EEF2FF;border:1px solid #C7D2FE;margin-bottom:18px">
      <b>Project Scope:</b> <?= e($pr['detected_service']) ?> &nbsp;|&nbsp; <b>Currency:</b> <?= e($pr['currency']) ?>
    </div>
    <?= $pr['full_proposal_html'] ?: ('<pre style="white-space:pre-wrap;font-family:inherit">' . e($pr['whatsapp_pitch']) . '</pre>') ?>
    <div class="ft">
      <div><b>SoftNexa Solutions</b> · Karachi, Pakistan (PK · UAE · UK · USA)</div>
      <div><b>WhatsApp:</b> +92 335 5556290 &nbsp;|&nbsp; <b>Call:</b> +92 333 2321200 &nbsp;|&nbsp; softnexasolution.com</div>
    </div></body></html><?php
    exit;
}

$msg = '';
$err = '';
$testResult = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!csrf_ok()) {
        $err = 'Session expired — please reload and try again.';
    } elseif (($_POST['action'] ?? '') === 'save_settings') {
        set_setting('wa_bot_enabled', isset($_POST['wa_bot_enabled']) ? '1' : '0');
        set_setting('wa_verify_token', trim((string)($_POST['wa_verify_token'] ?? 'softnexa_wa_bot_2026')));
        set_setting('wa_phone_id', trim((string)($_POST['wa_phone_id'] ?? '')));
        set_setting('wa_waba_id', trim((string)($_POST['wa_waba_id'] ?? '')));
        set_setting('wa_token', trim((string)($_POST['wa_token'] ?? '')));
        if (isset($_POST['gemini_api_key'])) {
            set_setting('gemini_api_key', trim((string)$_POST['gemini_api_key']));
        }
        $msg = 'WhatsApp Cloud API settings saved successfully!';
    } elseif (($_POST['action'] ?? '') === 'send_test') {
        $testPhone = trim((string)($_POST['test_phone'] ?? ''));
        $testText  = trim((string)($_POST['test_message'] ?? ''));
        if (empty($testPhone) || empty($testText)) {
            $err = 'Please provide both destination phone and test message.';
        } else {
            $testResult = send_meta_whatsapp_message($testPhone, $testText);
            if (!empty($testResult['ok'])) {
                $msg = '✅ Test WhatsApp message delivered successfully to ' . htmlspecialchars($testPhone) . '!';
            } else {
                $err = '❌ Failed to send WhatsApp message. Meta API error: ' . htmlspecialchars(json_encode($testResult['response'] ?? $testResult['error'] ?? 'Unknown error'));
            }
        }
    } elseif (($_POST['action'] ?? '') === 'toggle_chat_pause') {
        $targetPhone = preg_replace('/[^0-9]/', '', (string)($_POST['phone'] ?? ''));
        if ($targetPhone) {
            $pausedPhones = json_decode((string)setting('wa_paused_phones', '[]'), true);
            if (!is_array($pausedPhones)) $pausedPhones = [];
            if (in_array($targetPhone, $pausedPhones)) {
                $pausedPhones = array_values(array_diff($pausedPhones, [$targetPhone]));
                $msg = '🟢 AI Bot resumed for +' . $targetPhone . '!';
            } else {
                $pausedPhones[] = $targetPhone;
                $msg = '🛑 AI Bot paused for +' . $targetPhone . ' (Human Mode Active).';
            }
            set_setting('wa_paused_phones', json_encode(array_values($pausedPhones)));
        }
    } elseif (($_POST['action'] ?? '') === 'toggle_auto_proposal') {
        $en = isset($_POST['auto_proposal_enabled']) ? '1' : '0';
        set_setting('auto_proposal_enabled', $en);
        $msg = $en === '1' ? '🟢 Auto-Proposal AI Agent is now ACTIVE!' : '⏸️ Auto-Proposal AI Agent paused.';
    } elseif (($_POST['action'] ?? '') === 'scan_hot_proposals') {
        $sc = scan_and_prepare_hot_lead_proposals(5);
        if (!empty($sc['ok'])) {
            $cnt = (int)($sc['count'] ?? 0);
            $msg = $cnt > 0
                ? ("🔥 {$cnt} naye Hot Leads ke liye Custom Proposals auto-ready ho gaye hain! Neeche review kar ke 1-click Send karein.")
                : '✅ Sab recent hot leads ke proposals already ready hain (koi naya un-drafted hot lead nahi mila).';
        } else {
            $err = 'Scan error: ' . ($sc['message'] ?? 'Unknown');
        }
    } elseif (($_POST['action'] ?? '') === 'send_auto_proposal') {
        $pid  = (int)($_POST['proposal_id'] ?? 0);
        $text = trim((string)($_POST['whatsapp_pitch'] ?? ''));
        $pSt  = db()->prepare("SELECT * FROM auto_proposals WHERE id = ? LIMIT 1");
        $pSt->execute([$pid]);
        $pr = $pSt->fetch(PDO::FETCH_ASSOC);
        if ($pr && $text !== '') {
            $res = send_meta_whatsapp_message($pr['phone'], $text);
            if (!empty($res['ok'])) {
                db()->prepare("UPDATE auto_proposals SET whatsapp_pitch = ?, status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$text, $pid]);
                $msg = '🚀 Proposal successfully sent on WhatsApp to ' . htmlspecialchars($pr['client_name'] . ' (+' . $pr['phone'] . ')') . '!';
            } else {
                $err = '❌ WhatsApp send failed: ' . htmlspecialchars(json_encode($res['response'] ?? $res['error'] ?? 'Unknown'));
            }
        }
    } elseif (($_POST['action'] ?? '') === 'dismiss_auto_proposal') {
        $pid = (int)($_POST['proposal_id'] ?? 0);
        if ($pid > 0) {
            db()->prepare("UPDATE auto_proposals SET status = 'dismissed' WHERE id = ?")->execute([$pid]);
            $msg = 'Proposal dismissed.';
        }
    }
}

// Current settings
$botEnabled   = (int)setting('wa_bot_enabled', 1);
$verifyToken  = setting('wa_verify_token', 'softnexa_wa_bot_2026');
$phoneId      = setting('wa_phone_id', '');
$wabaId       = setting('wa_waba_id', '');
$waToken      = setting('wa_token', '');
$geminiKey    = setting('gemini_api_key', '');

// Webhook full URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'https://';
$host = $_SERVER['HTTP_HOST'] ?? 'softnexasolution.com';
$webhookUrl = $protocol . $host . '/api/whatsapp_webhook.php';

// Stats
$totalIn = 0;
$totalOut = 0;
$recentChats = [];
try {
    $totalIn = (int)db()->query("SELECT COUNT(*) FROM wa_messages WHERE direction = 'in'")->fetchColumn();
    $totalOut = (int)db()->query("SELECT COUNT(*) FROM wa_messages WHERE direction = 'out'")->fetchColumn();
    $st = db()->query("SELECT * FROM wa_messages ORDER BY id DESC LIMIT 50");
    $recentChats = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Auto-Proposals list
$autoPropOn = (setting('auto_proposal_enabled', '1') === '1');
$autoProposals = [];
$readyPropCount = 0;
try {
    $readyPropCount = (int)db()->query("SELECT COUNT(*) FROM auto_proposals WHERE status = 'ready'")->fetchColumn();
    $autoProposals = db()->query("SELECT * FROM auto_proposals WHERE status IN ('ready','sent') ORDER BY FIELD(status,'ready','sent'), id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

admin_head('whatsapp_bot.php', 'WhatsApp AI Bot · ' . ADMIN_TITLE);
?>

<div class="top">
  <div>
    <h1>WhatsApp AI Cloud API Bot</h1>
    <span class="muted">24/7 Autonomous AI Consultant for Meta WhatsApp Business</span>
  </div>
  <div style="display:flex;gap:10px;align-items:center">
    <span class="pill <?= $botEnabled ? 's-won' : 's-lost' ?>" style="font-weight:700;font-size:.85rem;padding:6px 14px">
      <?= $botEnabled ? '🟢 Bot Active & Listening' : '🔴 Bot Paused (Human Takeover)' ?>
    </span>
    <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener" class="btn" style="background:rgba(255,255,255,.07)">
      Meta App Dashboard ↗
    </a>
  </div>
</div>

<?php if ($msg): ?>
  <div class="card" style="border-color:var(--mint);background:rgba(22,199,132,.1);margin-bottom:14px;color:var(--mint);font-weight:600">
    <?= e($msg) ?>
  </div>
<?php endif; ?>

<?php if ($err): ?>
  <div class="card" style="border-color:var(--pink);background:rgba(255,77,141,.1);margin-bottom:14px;color:var(--pink);font-weight:600">
    <?= e($err) ?>
  </div>
<?php endif; ?>

<!-- Quick Metrics KPI Row -->
<div class="cards" style="margin-bottom:18px">
  <div class="card stat">
    <h3>Incoming WhatsApp Messages</h3>
    <div class="v" style="color:var(--cyan)"><?= nf($totalIn) ?></div>
    <div class="sub">Inquiries from clients</div>
  </div>
  <div class="card stat">
    <h3>AI Bot Automated Replies</h3>
    <div class="v" style="color:var(--mint)"><?= nf($totalOut) ?></div>
    <div class="sub">Delivered via Meta Cloud API</div>
  </div>
  <div class="card stat">
    <h3>Official Business Phone</h3>
    <div class="v" style="font-size:1.4rem;color:var(--iris)">+92 335 5556290</div>
    <div class="sub">Direct SoftNexa line</div>
  </div>
</div>

<div class="grid2" style="grid-template-columns:1.2fr .8fr;gap:18px">
  
  <!-- Left Column: Settings & Configuration -->
  <div style="display:grid;gap:18px">
    
    <!-- Meta Webhook Configuration -->
    <div class="card">
      <h2 style="margin-bottom:6px">1. Meta Webhook Connection</h2>
      <p class="muted" style="font-size:.82rem;margin-top:0">
        Copy these two values and paste them into your <b>Meta Developer Portal &rarr; WhatsApp &rarr; Configuration &rarr; Webhook</b>.
      </p>

      <div style="display:grid;gap:12px;margin-top:14px">
        <div>
          <label style="font-weight:600">Callback URL (Webhook Endpoint)</label>
          <div style="display:flex;gap:8px">
            <input type="text" id="wh-url" value="<?= e($webhookUrl) ?>" readonly style="background:var(--panel2);border:1px solid var(--line2);color:var(--cyan);font-family:monospace;font-weight:600">
            <button type="button" class="btn" onclick="copyField('wh-url', this)" style="white-space:nowrap">Copy URL</button>
          </div>
        </div>

        <div>
          <label style="font-weight:600">Verify Token</label>
          <div style="display:flex;gap:8px">
            <input type="text" id="wh-token" value="<?= e($verifyToken) ?>" readonly style="background:var(--panel2);border:1px solid var(--line2);color:var(--mint);font-family:monospace;font-weight:600">
            <button type="button" class="btn" onclick="copyField('wh-token', this)" style="white-space:nowrap">Copy Token</button>
          </div>
        </div>
      </div>
    </div>

    <!-- API Credentials Form -->
    <form class="card" method="post" style="display:grid;gap:14px">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <input type="hidden" name="action" value="save_settings">

      <h2 style="margin-bottom:4px">2. Meta Cloud API Credentials</h2>
      <span class="muted" style="font-size:.82rem">Required for the bot to send automated replies back to clients via WhatsApp Cloud API.</span>

      <label style="display:flex;gap:10px;align-items:center;background:var(--panel2);padding:10px 14px;border-radius:10px;border:1px solid var(--line);cursor:pointer">
        <input type="checkbox" name="wa_bot_enabled" value="1" style="width:auto" <?= $botEnabled ? 'checked' : '' ?>>
        <span style="font-weight:600;color:var(--ink)">Enable Autonomous AI WhatsApp Bot (Uncheck to pause and handle manually)</span>
      </label>

      <div class="grid3" style="grid-template-columns:1fr 1fr;gap:12px">
        <div>
          <label>WhatsApp Phone Number ID</label>
          <input type="text" name="wa_phone_id" value="<?= e($phoneId) ?>" placeholder="e.g. 109384729104859" style="font-family:monospace">
          <small class="muted" style="font-size:.72rem">Found in Meta &rarr; WhatsApp &rarr; API Setup</small>
        </div>
        <div>
          <label>WhatsApp Business Account ID (WABA)</label>
          <input type="text" name="wa_waba_id" value="<?= e($wabaId) ?>" placeholder="e.g. 103948572910482" style="font-family:monospace">
          <small class="muted" style="font-size:.72rem">From your Meta Business Manager</small>
        </div>
      </div>

      <div>
        <label>Meta Permanent System User Access Token</label>
        <textarea name="wa_token" rows="3" placeholder="EAABw..." style="font-family:monospace;font-size:.82rem"><?= e($waToken) ?></textarea>
        <small class="muted" style="font-size:.72rem">Generated from Business Settings &rarr; System Users with <code>whatsapp_business_messaging</code> permission.</small>
      </div>

      <div>
        <label>Google Gemini API Key (For Smart AI Reasoning)</label>
        <input type="password" name="gemini_api_key" value="<?= e($geminiKey) ?>" placeholder="AIzaSy..." style="font-family:monospace">
        <small class="muted" style="font-size:.72rem">Bot will automatically fallback to high-conversion rules if empty.</small>
      </div>

      <div>
        <label>Custom Webhook Verify Token (Optional)</label>
        <input type="text" name="wa_verify_token" value="<?= e($verifyToken) ?>" style="font-family:monospace">
      </div>

      <div>
        <button class="btn p" style="padding:10px 24px;font-weight:700">💾 Save WhatsApp Settings</button>
      </div>
    </form>

  </div>

  <!-- Right Column: Live Test Sender & Quick Walkthrough -->
  <div style="display:grid;gap:18px">

    <!-- 1-Click WhatsApp Live Test Tool -->
    <form class="card" method="post" style="display:grid;gap:12px;border:1px solid rgba(37,211,102,.35)">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <input type="hidden" name="action" value="send_test">

      <h2 style="margin-bottom:2px;display:flex;align-items:center;gap:8px">
        <span>🚀</span> <span>Live WhatsApp Message Test</span>
      </h2>
      <p class="muted" style="font-size:.82rem;margin-top:0">
        Send a real-time WhatsApp message to verify your Meta Access Token and Phone Number ID.
      </p>

      <div>
        <label>Recipient Phone Number (with Country Code)</label>
        <input type="text" name="test_phone" value="923355556290" placeholder="e.g. 923355556290" style="font-weight:600;color:var(--mint)">
      </div>

      <div>
        <label>Message Text</label>
        <textarea name="test_message" rows="3" style="font-size:.85rem">Assalam o Alaikum! This is a live automated test message from SoftNexa AI Cloud API Bot. ⚡</textarea>
      </div>

      <div>
        <button class="btn" style="background:#25D366;color:#fff;font-weight:700;width:100%;padding:10px 16px;border:0">
          💬 Send Test Message Now
        </button>
      </div>

      <?php if ($testResult): ?>
        <div style="background:var(--panel2);border:1px solid var(--line2);color:var(--ink);border-radius:8px;padding:10px;font-size:.75rem;font-family:monospace;max-height:160px;overflow-y:auto">
          <?= e(json_encode($testResult, JSON_PRETTY_PRINT)) ?>
        </div>
      <?php endif; ?>
    </form>

    <!-- Meta Cloud API Setup Walkthrough -->
    <div class="card">
      <h2 style="margin-bottom:10px">4-Step Setup Guide (Roman Urdu)</h2>
      
      <div class="list" style="gap:14px">
        <div style="display:flex;gap:10px;align-items:flex-start">
          <span style="background:var(--iris);color:#fff;width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:.75rem;flex:none">1</span>
          <div style="font-size:.82rem;line-height:1.4">
            <b>Meta Developer Account:</b> <a href="https://developers.facebook.com" target="_blank" rel="noopener" style="color:var(--cyan)">developers.facebook.com</a> par ja kar <b>"Create App"</b> karein aur Type <b>"Business"</b> select karein.
          </div>
        </div>

        <div style="display:flex;gap:10px;align-items:flex-start">
          <span style="background:var(--iris);color:#fff;width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:.75rem;flex:none">2</span>
          <div style="font-size:.82rem;line-height:1.4">
            <b>WhatsApp Product Add Karein:</b> App dashboard mein WhatsApp add karein. <b>"API Setup"</b> page par aapko <b>Phone Number ID</b> mil jaye gi (yahan paste karein).
          </div>
        </div>

        <div style="display:flex;gap:10px;align-items:flex-start">
          <span style="background:var(--iris);color:#fff;width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:.75rem;flex:none">3</span>
          <div style="font-size:.82rem;line-height:1.4">
            <b>Webhook Subscribe:</b> WhatsApp &rarr; <b>Configuration</b> mein ja kar hamara <b>Callback URL</b> aur <b>Verify Token</b> paste karein aur <code>messages</code> field ko subscribe tick kar dein.
          </div>
        </div>

        <div style="display:flex;gap:10px;align-items:flex-start">
          <span style="background:var(--iris);color:#fff;width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:.75rem;flex:none">4</span>
          <div style="font-size:.82rem;line-height:1.4">
            <b>Permanent Token:</b> Meta Business Settings mein <b>System Users</b> create karein aur <code>whatsapp_business_messaging</code> permission ke sath permanent token generate kar ke yahan save kar dein!
          </div>
        </div>
      </div>
    </div>

  </div>

</div>

<!-- 🔥 AUTONOMOUS AI PROPOSAL-READY AGENT PANEL -->
<div class="card" id="auto-proposals" style="margin-top:20px;border:1.5px solid rgba(110,75,255,.4);background:linear-gradient(135deg,rgba(110,75,255,.05) 0%,rgba(37,211,102,.04) 100%)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
    <div>
      <h2 style="margin:0 0 4px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <span>📄🔥 Auto-Ready Client Proposals (AI Proposal Agent)</span>
        <span class="pill <?= $readyPropCount > 0 ? 's-won' : '' ?>" style="font-size:.74rem;padding:3px 10px">
          <?= $readyPropCount ?> Ready to Send
        </span>
      </h2>
      <span class="muted" style="font-size:.82rem">Jab bhi koi WhatsApp client buying intent / demo / quote / software requirement dikhata hai, AI agent uski poori chat parh kar <b>custom WhatsApp + PDF Proposal khud tayyar</b> kar deta hai — bas review karein aur 1-click Send!</span>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <form method="post" style="margin:0;display:inline-flex;align-items:center;gap:6px">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="action" value="toggle_auto_proposal">
        <label style="font-size:.8rem;font-weight:600;display:inline-flex;align-items:center;gap:4px;cursor:pointer">
          <input type="checkbox" name="auto_proposal_enabled" <?= $autoPropOn ? 'checked' : '' ?> onchange="this.form.submit()"> Auto-Detect ON
        </label>
      </form>
      <form method="post" style="margin:0">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
        <input type="hidden" name="action" value="scan_hot_proposals">
        <button type="submit" class="btn" style="background:linear-gradient(135deg,#6E4BFF,#0284C7);color:#fff;border:0;padding:7px 14px;font-size:.8rem;font-weight:700">🤖 Scan Recent Hot Leads &amp; Draft Proposals Now</button>
      </form>
    </div>
  </div>

  <?php if (empty($autoProposals)): ?>
    <div class="empty" style="padding:20px">
      Abhi koi Auto-Proposal queue mein nahi hai. Upar <b>"🤖 Scan Recent Hot Leads &amp; Draft Proposals Now"</b> click karein taake aap ke existing hot WhatsApp leads ke proposals foran ready ho jayein!
    </div>
  <?php else: ?>
    <div style="display:grid;gap:14px">
      <?php foreach ($autoProposals as $ap): ?>
        <div style="padding:14px;border-radius:12px;border:1px solid <?= $ap['status'] === 'ready' ? 'rgba(110,75,255,.45)' : 'var(--line)' ?>;background:rgba(255,255,255,.04)">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px">
            <div>
              <b style="font-size:.95rem"><?= e($ap['client_name']) ?></b>
              <a href="https://wa.me/<?= e($ap['phone']) ?>" target="_blank" rel="noopener" style="margin-left:6px;color:var(--cyan);font-family:monospace;font-size:.82rem;text-decoration:none">+<?= e($ap['phone']) ?></a>
              <span style="margin-left:8px;font-size:.74rem;padding:2px 8px;border-radius:99px;background:rgba(110,75,255,.15);color:var(--iris);font-weight:700"><?= e($ap['detected_service']) ?> (<?= e($ap['currency']) ?>)</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;font-size:.76rem">
              <span style="color:var(--mut)"><?= e($ap['trigger_reason']) ?> · <?= e(date('M j, g:i a', strtotime($ap['created_at']))) ?></span>
              <?php if ($ap['status'] === 'sent'): ?>
                <span class="pill s-won" style="font-size:.72rem;padding:2px 9px">✅ Sent <?= $ap['sent_at'] ? date('M j, g:i a', strtotime($ap['sent_at'])) : '' ?></span>
              <?php else: ?>
                <span class="pill" style="font-size:.72rem;padding:2px 9px;background:rgba(245,158,11,.18);color:#d97706">🔥 Ready to Send</span>
              <?php endif; ?>
            </div>
          </div>

          <form method="post" style="margin:0">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="send_auto_proposal">
            <input type="hidden" name="proposal_id" value="<?= (int)$ap['id'] ?>">
            <textarea name="whatsapp_pitch" rows="7" style="width:100%;padding:10px 12px;border-radius:10px;border:1px solid var(--line);font-family:inherit;font-size:.83rem;line-height:1.45;resize:vertical;margin-bottom:8px"><?= e($ap['whatsapp_pitch']) ?></textarea>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
              <button type="submit" class="btn" style="background:#25D366;color:#fff;border:0;padding:7px 16px;font-size:.82rem;font-weight:700">
                <?= $ap['status'] === 'sent' ? '🔄 Resend Proposal on WhatsApp' : '🚀 1-Click Send Proposal on WhatsApp' ?>
              </button>
              <a href="whatsapp_bot.php?print_proposal=<?= (int)$ap['id'] ?>" target="_blank" class="btn" style="padding:7px 13px;font-size:.8rem;text-decoration:none">🖨️ View / Print PDF Proposal</a>
              <button type="submit" name="action" value="dismiss_auto_proposal" class="btn" style="padding:7px 11px;font-size:.78rem;background:rgba(225,29,72,.1);color:#e11d48;border:1px solid rgba(225,29,72,.25);margin-left:auto" onclick="return confirm('Dismiss this proposal?')">Dismiss</button>
            </div>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Live WhatsApp Conversation Transcripts -->
<div class="card" style="margin-top:20px">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0 0 4px">Recent WhatsApp Conversations</h2>
      <span class="muted" style="font-size:.82rem">Real-time log of incoming queries and AI bot replies</span>
    </div>
    <button onclick="location.reload()" class="btn" style="padding:6px 14px;font-size:.82rem">🔄 Refresh Log</button>
  </div>

  <?php if (empty($recentChats)): ?>
    <div class="empty">
      No WhatsApp messages received yet. Once clients message your WhatsApp number, live chat logs will appear here!
    </div>
  <?php else: ?>
    <div style="overflow-x:auto">
      <table>
        <thead>
          <tr>
            <th>Time</th>
            <th>Client</th>
            <th>Phone</th>
            <th>Type</th>
            <th>Message</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentChats as $c): ?>
            <tr>
              <td style="white-space:nowrap;font-size:.78rem;color:var(--mut)">
                <?= e(date('M j, g:i a', strtotime($c['created_at']))) ?>
              </td>
              <td><b><?= e($c['name'] ?: 'WhatsApp Client') ?></b></td>
              <td>
                <a href="https://wa.me/<?= e($c['phone']) ?>" target="_blank" rel="noopener" style="color:var(--cyan);text-decoration:none;font-family:monospace;font-weight:600">
                  +<?= e($c['phone']) ?>
                </a>
              </td>
              <td>
                <span class="pill <?= $c['direction'] === 'in' ? 's-contacted' : 's-won' ?>">
                  <?= $c['direction'] === 'in' ? '📥 Incoming' : '📤 AI Bot' ?>
                </span>
              </td>
              <td style="max-width:440px;line-height:1.4;font-size:.85rem">
                <?= nl2br(e($c['message'])) ?>
                <?php if ($c['direction'] === 'out' && ($c['status'] ?? '') === 'failed'): ?>
                  <div style="margin-top:6px;padding:6px 8px;border-radius:8px;background:rgba(220,38,38,.08);color:#dc2626;font-size:.75rem;font-family:monospace;word-break:break-all">
                    ❌ Not delivered: <?= e(mb_substr((string)($c['raw_payload'] ?? ''), 0, 400)) ?>
                  </div>
                <?php elseif ($c['direction'] === 'out' && ($c['status'] ?? '') === 'sent'): ?>
                  <div style="margin-top:4px;color:#059669;font-size:.74rem">✅ Delivered</div>
                <?php endif; ?>
              </td>
              <td style="white-space:nowrap">
                <?php
                $pausedList = json_decode((string)setting('wa_paused_phones', '[]'), true);
                if (!is_array($pausedList)) $pausedList = [];
                $isChatPaused = in_array($c['phone'], $pausedList);
                ?>
                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
                  <?php if ($c['direction'] === 'in'): ?>
                    <a href="agency_agents.php?agent=closer&phone=<?= urlencode($c['phone']) ?>&prefill=<?= urlencode('WhatsApp Client (' . ($c['name'] ?: '+' . $c['phone']) . ') says: ' . $c['message']) ?>" class="btn" style="padding:4px 8px;font-size:.74rem;background:rgba(110,75,255,.14);color:var(--iris);border:1px solid var(--iris)" title="Draft Closing Reply with The Deal Closer AI Agent">
                      💼 Closer
                    </a>
                    <a href="agency_agents.php?agent=proposal&phone=<?= urlencode($c['phone']) ?>&prefill=<?= urlencode('WhatsApp Client (' . ($c['name'] ?: '+' . $c['phone']) . ') project inquiry: ' . $c['message']) ?>" class="btn" style="padding:4px 8px;font-size:.74rem;background:rgba(2,132,199,.14);color:var(--cyan);border:1px solid var(--cyan)" title="Generate Scope Proposal with The Proposal Architect">
                      📄 Proposal
                    </a>
                  <?php endif; ?>
                  <form method="post" style="display:inline;margin:0">
                    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                    <input type="hidden" name="action" value="toggle_chat_pause">
                    <input type="hidden" name="phone" value="<?= e($c['phone']) ?>">
                    <button type="submit" class="btn" style="padding:4px 8px;font-size:.74rem;background:<?= $isChatPaused ? 'rgba(37,211,102,.15);color:#25D366;border:1px solid #25D366' : 'rgba(255,77,141,.15);color:#ff4d8d;border:1px solid #ff4d8d' ?>" title="<?= $isChatPaused ? 'Click to resume AI auto replies' : 'Click to pause AI (take over chat manually)' ?>">
                      <?= $isChatPaused ? '🟢 Resume AI' : '🛑 Pause AI' ?>
                    </button>
                  </form>
                  <a href="https://wa.me/<?= e($c['phone']) ?>" target="_blank" rel="noopener" class="btn" style="padding:4px 10px;font-size:.76rem;background:#25D366;color:#fff;border:0" title="Take over chat on WhatsApp Web">
                    💬 Chat Live
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
function copyField(id, btn) {
  var el = document.getElementById(id);
  if (!el) return;
  el.select();
  navigator.clipboard.writeText(el.value).then(function() {
    var orig = btn.textContent;
    btn.textContent = 'Copied! ✓';
    btn.style.color = '#10B981';
    setTimeout(function() {
      btn.textContent = orig;
      btn.style.color = '';
    }, 2000);
  });
}
</script>

<?php admin_foot(); ?>
