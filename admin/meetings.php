<?php
require_once __DIR__ . '/_guard.php';
require_admin();

$pdo = db();
$notice = '';
$error  = '';
$lastSent = null;

function sx_save_setting($k, $v) {
    $st = db()->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    $st->execute([$k, $v]);
    if (isset($GLOBALS['__sx_settings_cache']) && is_array($GLOBALS['__sx_settings_cache'])) {
        $GLOBALS['__sx_settings_cache'][$k] = $v;
    }
}

function sx_norm_phone($p) {
    $d = preg_replace('/[^0-9]/', '', (string)$p);
    if (strlen($d) === 11 && strpos($d, '03') === 0) {
        $d = '92' . substr($d, 1);
    }
    return $d;
}

function sx_resolve_meet_link($custom, $defaultUrl, $name) {
    $c = trim((string)$custom);
    if ($c !== '' && preg_match('#^https?://#i', $c)) return $c;
    $def = trim((string)$defaultUrl);
    if ($def !== '' && preg_match('#^https?://#i', $def)) return $def;
    $slug = preg_replace('/[^A-Za-z0-9]/', '', ucwords(strtolower(substr((string)$name, 0, 14))));
    return 'https://meet.jit.si/SoftNexa-' . ($slug ?: 'Client') . '-' . substr(md5(uniqid('', true)), 0, 6);
}

$defaultMeetUrl = trim((string)setting('default_google_meet_url', ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $error = 'Session expired. Please refresh and try again.';
    } else {
        $act = $_POST['act'] ?? '';

        /* 1. Save Permanent Default Google Meet Link */
        if ($act === 'save_meet_url') {
            $url = trim((string)($_POST['default_google_meet_url'] ?? ''));
            if ($url !== '' && !preg_match('#^https?://#i', $url)) {
                $error = 'Please enter a valid URL starting with https:// (e.g. https://meet.google.com/xxx-yyyy-zzz).';
            } else {
                try {
                    sx_save_setting('default_google_meet_url', $url);
                    $defaultMeetUrl = $url;
                    $notice = $url !== ''
                        ? 'Default Google Meet link saved! Every customer meeting will now automatically use this live link.'
                        : 'Default link cleared — system will auto-generate instant live video rooms.';
                } catch (Exception $e) {
                    $error = 'Could not save setting: ' . $e->getMessage();
                }
            }
        }

        /* 2. Schedule & Auto-Send Customer Meeting */
        if ($act === 'send_meeting') {
            $name     = trim((string)($_POST['name'] ?? ''));
            $company  = trim((string)($_POST['company'] ?? ''));
            $phone    = trim((string)($_POST['phone'] ?? ''));
            $email    = trim((string)($_POST['email'] ?? ''));
            $timeMode = trim((string)($_POST['time_mode'] ?? 'fixed'));
            if (!in_array($timeMode, ['fixed', 'instant', 'flexible'], true)) $timeMode = 'fixed';
            $date     = trim((string)($_POST['date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
            $timeSlot = trim((string)($_POST['time_slot'] ?? '15:00')) ?: '15:00';
            $timezone = trim((string)($_POST['timezone'] ?? 'Asia/Karachi')) ?: 'Asia/Karachi';
            $topic    = trim((string)($_POST['topic'] ?? 'Live Software Demo & Discovery Call')) ?: 'Live Software Demo & Discovery Call';
            $notes    = trim((string)($_POST['notes'] ?? ''));
            $customLk = trim((string)($_POST['custom_meet_link'] ?? ''));

            if ($name === '' || $phone === '') {
                $error = 'Customer Name and WhatsApp Number are required.';
            } else {
                $meetLink = sx_resolve_meet_link($customLk, $defaultMeetUrl, $name);
                $cleanPhone = sx_norm_phone($phone);

                $startTs = ($timeMode === 'fixed') ? (strtotime("$date $timeSlot") ?: time()) : time();
                $startDT = gmdate('Ymd\THis\Z', $startTs);
                $endDT   = gmdate('Ymd\THis\Z', $startTs + 1800);
                if ($timeMode === 'instant') {
                    $niceDate = 'Today (' . date('d M Y') . ')';
                    $niceTime = 'Live Now / Instant Join';
                    $whenLine = "Live Now — Join Anytime Today";
                } elseif ($timeMode === 'flexible') {
                    $niceDate = 'Flexible (To Be Confirmed)';
                    $niceTime = 'At Your Convenience';
                    $whenLine = "Flexible — Please reply with your preferred time";
                } else {
                    $niceTime = date('g:i A', $startTs);
                    $niceDate = date('D, d M Y', $startTs);
                    $whenLine = "{$niceDate} at {$niceTime} ({$timezone})";
                }

                $calDetails = "SoftNexa Live Meeting & Software Demo\n\n"
                    . "Client: {$name}" . ($company ? " ({$company})" : "") . "\n"
                    . "Topic: {$topic}\n"
                    . "Join Meeting: {$meetLink}\n\n"
                    . "WhatsApp Support: +92 335 5556290\n"
                    . "SoftNexa Solutions — https://softnexasolution.com";

                $calUrl = "https://calendar.google.com/calendar/render?action=TEMPLATE"
                    . "&text=" . urlencode("SoftNexa Meeting: " . ($company ?: $name))
                    . "&dates={$startDT}/{$endDT}"
                    . "&details=" . urlencode($calDetails)
                    . "&location=" . urlencode($meetLink);

                // Save in leads CRM
                $leadId = 0;
                try {
                    $msgBody = "📅 [ONLINE GOOGLE MEET SCHEDULED]\n"
                        . "Schedule: {$whenLine}\n"
                        . "Topic: {$topic}\n"
                        . "Meet Link: {$meetLink}\n"
                        . ($notes ? "Notes: {$notes}" : "");
                    $st = $pdo->prepare("
                        INSERT INTO leads (name, company, email, phone, service, problems, status, lead_score, source, message, region, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, 'meeting_scheduled', 95, 'google_meet_scheduler', ?, ?, NOW())
                    ");
                    $st->execute([
                        $name,
                        $company ?: 'Direct Client',
                        $email,
                        $phone,
                        'Google Meet: ' . $topic,
                        $whenLine,
                        $msgBody,
                        $timezone
                    ]);
                    $leadId = (int)$pdo->lastInsertId();
                } catch (Exception $e) {
                    error_log('admin/meetings.php save error: ' . $e->getMessage());
                }

                // Auto-send WhatsApp to Customer via Meta WhatsApp Cloud API
                $waIntro = $timeMode === 'instant'
                    ? "Your live online meeting room with *SoftNexa Solutions* is ready *right now*! Tap the link below to join live."
                    : ($timeMode === 'flexible'
                        ? "Here is your direct *SoftNexa Solutions* meeting link. Please reply with your preferred day & time so we can join live with you!"
                        : "Your live online meeting with *SoftNexa Solutions* is confirmed.");

                $clientMsg = "Assalam-o-Alaikum {$name}! ✨\n\n"
                    . "{$waIntro}\n\n"
                    . "🎯 *Topic:* {$topic}\n"
                    . "🗓️ *Schedule:* {$whenLine}\n"
                    . "🔗 *Join Live Meeting:* {$meetLink}\n"
                    . ($timeMode === 'fixed' ? "📅 *Add to Calendar:* {$calUrl}\n" : "")
                    . "\n"
                    . ($notes ? "📝 *Note:* {$notes}\n\n" : "")
                    . "Looking forward to speaking with you!\n— Team SoftNexa Solutions";

                $waClientRes = ['ok' => false, 'error' => 'No phone'];
                if ($cleanPhone !== '') {
                    $waClientRes = send_meta_whatsapp_message($cleanPhone, $clientMsg);
                }

                // Auto-alert Owner on WhatsApp
                $ownerMsg = "📅 *MEETING LINK SENT FROM DASHBOARD*\n"
                    . "👤 *Client:* {$name}" . ($company ? " ({$company})" : "") . "\n"
                    . "📱 *Phone:* {$phone}\n"
                    . "🗓️ *When:* {$whenLine}\n"
                    . "🎯 *Topic:* {$topic}\n"
                    . "🔗 *Live Link:* {$meetLink}";
                send_meta_whatsapp_message('923355556290', $ownerMsg);

                // Auto-send HTML Email to Customer (if email provided) + Admin copy
                $emailSent = false;
                $emailSubj = "📅 Live Meeting Link: {$topic} — {$whenLine}";
                $emailHtml = "<div style='font-family:system-ui,sans-serif;max-width:560px;padding:24px;border:1px solid #e2e8f0;border-radius:14px'>"
                    . "<h2 style='margin:0 0 12px;color:#0f172a'>" . ($timeMode === 'instant' ? 'Your Live Meeting is Ready Now' : ($timeMode === 'flexible' ? 'Your Direct Meeting Link (Flexible Time)' : 'Your Online Meeting is Confirmed')) . "</h2>"
                    . "<p style='color:#475569'>Assalam-o-Alaikum <b>" . e($name) . "</b>,</p>"
                    . "<p style='color:#475569'>Your live meeting with <b>SoftNexa Solutions</b> is ready:</p>"
                    . "<p><b>Topic:</b> " . e($topic) . "<br>"
                    . "<b>Schedule:</b> " . e($whenLine) . "</p>"
                    . "<p style='margin:20px 0'><a href='" . e($meetLink) . "' style='display:inline-block;padding:12px 22px;background:#2563eb;color:#fff;text-decoration:none;border-radius:10px;font-weight:700'>🎥 Join Live Meeting</a></p>"
                    . "<p style='font-size:14px;color:#475569'>Direct Link: <a href='" . e($meetLink) . "'>" . e($meetLink) . "</a>"
                    . ($timeMode === 'fixed' ? "<br><a href='" . e($calUrl) . "'>📅 Add to Google Calendar</a>" : "")
                    . "</p><hr style='border:0;border-top:1px solid #e2e8f0;margin:20px 0'>"
                    . "<p style='font-size:13px;color:#64748b'>SoftNexa Solutions · WhatsApp: +92 335 5556290</p></div>";

                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $emailSent = (bool)send_html_email($email, $emailSubj, $emailHtml, setting('notify_email', NOTIFY_EMAIL));
                }
                send_html_email(setting('notify_email', NOTIFY_EMAIL), "[Admin Copy] " . $emailSubj, $emailHtml, $email);

                $waWebFallback = 'https://wa.me/' . $cleanPhone . '?text=' . rawurlencode($clientMsg);
                $lastSent = [
                    'name'       => $name,
                    'phone'      => $phone,
                    'email'      => $email,
                    'meet_link'  => $meetLink,
                    'cal_url'    => $calUrl,
                    'wa_ok'      => (bool)($waClientRes['ok'] ?? false),
                    'wa_err'     => (string)($waClientRes['error'] ?? ''),
                    'email_ok'   => $emailSent,
                    'wa_web'     => $waWebFallback,
                    'invite_txt' => $clientMsg,
                    'lead_id'    => $leadId
                ];
                $notice = 'Meeting scheduled! Live link generated and dispatched.';
            }
        }
    }
}

/* Fetch recent scheduled meetings */
$meetings = [];
try {
    $st = $pdo->query("SELECT * FROM leads WHERE status = 'meeting_scheduled' OR source = 'google_meet_scheduler' ORDER BY created_at DESC LIMIT 30");
    $meetings = $st->fetchAll();
} catch (Exception $e) {}

admin_head('meetings.php', 'Google Meetings · ' . ADMIN_TITLE);
?>
<div class="top">
  <div>
    <h1>Google Meetings 📹</h1>
    <span class="muted">Auto-send live Google Meet links to customers via WhatsApp &amp; Email</span>
  </div>
  <div class="sp">
    <a class="btn sm" href="https://meet.new" target="_blank" rel="noopener">➕ Create New Google Meet</a>
    <a class="btn sm" href="../live-demos/clinic-booking/" target="_blank" rel="noopener">🏥 Clinic Demo</a>
  </div>
</div>

<?php if ($notice): ?>
  <div class="card" style="margin-bottom:14px;border-color:rgba(16,185,129,.45);background:rgba(16,185,129,.08);color:#065f46;font-weight:600">
    ✅ <?= e($notice) ?>
  </div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="card" style="margin-bottom:14px;border-color:rgba(225,29,72,.4);background:rgba(225,29,72,.07);color:#9f1239;font-weight:600">
    ⚠️ <?= e($error) ?>
  </div>
<?php endif; ?>

<?php if ($lastSent): ?>
<div class="card" style="margin-bottom:16px;border-color:rgba(37,99,235,.4);background:linear-gradient(110deg,rgba(37,99,235,.06),rgba(14,165,233,.05))">
  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
    <div>
      <span class="pill s-won">Live Meeting Ready for <?= e($lastSent['name']) ?></span>
      <h2 style="margin-top:6px"><a href="<?= e($lastSent['meet_link']) ?>" target="_blank" rel="noopener" style="color:var(--iris)"><?= e($lastSent['meet_link']) ?></a></h2>
      <p class="muted" style="font-size:.84rem;margin:6px 0 0">
        WhatsApp Auto-API: <b><?= $lastSent['wa_ok'] ? '✅ Sent Automatically' : '⚠️ Fallback needed (' . e($lastSent['wa_err'] ?: '24h window') . ')' ?></b> ·
        Email Invite: <b><?= $lastSent['email'] ? ($lastSent['email_ok'] ? '✅ Sent' : '⚠️ Check SMTP') : 'No email entered' ?></b>
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn p sm" href="<?= e($lastSent['meet_link']) ?>" target="_blank" rel="noopener">🎥 Start Live Meeting</a>
      <a class="btn sm" href="<?= e($lastSent['wa_web']) ?>" target="_blank" rel="noopener" style="background:#10b981;color:#fff;border-color:#10b981">💬 Open in WhatsApp</a>
      <a class="btn sm" href="<?= e($lastSent['cal_url']) ?>" target="_blank" rel="noopener">📅 Add to Calendar</a>
      <button type="button" class="btn sm" onclick="navigator.clipboard&&navigator.clipboard.writeText(<?= json_encode($lastSent['invite_txt']) ?>).then(()=>{this.textContent='✓ Copied!';setTimeout(()=>{this.textContent='📋 Copy Invite'},2000)})">📋 Copy Invite</button>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- 1. Default Permanent Google Meet Room Setup -->
<div class="card" style="margin-bottom:16px">
  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px">
    <div>
      <h2>1. Permanent Google Meet Room Link (1-Time Setup)</h2>
      <p class="muted" style="font-size:.84rem;margin:4px 0 0">
        Click <b>Create New Google Meet</b> (<code>meet.new</code>), copy your real Google Meet link, and save it here once. Both the Dashboard and Website scheduler will automatically send this real live Google Meet link to every customer.
      </p>
    </div>
    <a class="btn sm" href="https://meet.new" target="_blank" rel="noopener">🔗 Open meet.new</a>
  </div>
  <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="act" value="save_meet_url">
    <div style="flex:1 1 340px">
      <label for="def_meet">Default Live Google Meet URL</label>
      <input id="def_meet" type="url" name="default_google_meet_url" value="<?= e($defaultMeetUrl) ?>" placeholder="https://meet.google.com/abc-defg-hij (leave blank for auto instant video room)">
    </div>
    <button type="submit" class="btn p sm" style="height:40px">💾 Save Default Link</button>
  </form>
</div>

<!-- 2. Quick Auto-Schedule & Send Form -->
<div class="card" style="margin-bottom:16px">
  <h2 style="margin-bottom:12px">2. Schedule &amp; Auto-Send Meeting to Customer</h2>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="act" value="send_meeting">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px">
      <div>
        <label>Customer Name *</label>
        <input type="text" name="name" required placeholder="e.g. Dr. Ahmed / Client Name">
      </div>
      <div>
        <label>Clinic / Company</label>
        <input type="text" name="company" placeholder="e.g. CarePoint Clinic">
      </div>
      <div>
        <label>WhatsApp Number *</label>
        <input type="tel" name="phone" required placeholder="03001234567 or 923001234567">
      </div>
      <div>
        <label>Customer Email (Optional)</label>
        <input type="email" name="email" placeholder="client@example.com">
      </div>
      <div>
        <label>Time Option *</label>
        <select name="time_mode" id="sx_time_mode" onchange="var fx=document.getElementById('sx_fixed_wrap');fx.style.opacity=this.value==='fixed'?'1':'.45';">
          <option value="fixed" selected>📅 Fixed Date &amp; Time (Client told us)</option>
          <option value="instant">⚡ Live Now / Instant Call (Join Now)</option>
          <option value="flexible">🕒 Flexible — Client Will Tell Time</option>
        </select>
      </div>
      <div>
        <label>Topic</label>
        <input type="text" name="topic" value="Live Software Demo — Clinic Patient System">
      </div>
    </div>
    <div id="sx_fixed_wrap" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-top:12px;transition:opacity .15s">
      <div>
        <label>Meeting Date</label>
        <input type="date" name="date" id="sx_m_date" value="<?= date('Y-m-d') ?>">
      </div>
      <div>
        <label>Meeting Time</label>
        <input type="time" name="time_slot" id="sx_m_time" value="<?= date('H:i', strtotime('+30 minutes')) ?>">
      </div>
      <div>
        <label>Timezone</label>
        <select name="timezone">
          <option value="Asia/Karachi" selected>Pakistan (PKT)</option>
          <option value="Asia/Dubai">UAE / Dubai (GST)</option>
          <option value="Asia/Riyadh">Saudi Arabia (AST)</option>
          <option value="Europe/London">UK (GMT/BST)</option>
          <option value="America/New_York">USA Eastern (EST)</option>
        </select>
      </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;align-items:center">
      <span class="muted" style="font-size:.78rem">Quick pick:</span>
      <button type="button" class="btn sm" onclick="document.getElementById('sx_time_mode').value='instant';document.getElementById('sx_time_mode').onchange()">⚡ Live Now</button>
      <button type="button" class="btn sm" onclick="var d=new Date(Date.now()+30*60000);document.getElementById('sx_time_mode').value='fixed';document.getElementById('sx_time_mode').onchange();document.getElementById('sx_m_date').value=d.toISOString().slice(0,10);document.getElementById('sx_m_time').value=d.toTimeString().slice(0,5)">+30 Min</button>
      <button type="button" class="btn sm" onclick="var d=new Date(Date.now()+60*60000);document.getElementById('sx_time_mode').value='fixed';document.getElementById('sx_time_mode').onchange();document.getElementById('sx_m_date').value=d.toISOString().slice(0,10);document.getElementById('sx_m_time').value=d.toTimeString().slice(0,5)">+1 Hour</button>
      <button type="button" class="btn sm" onclick="document.getElementById('sx_time_mode').value='flexible';document.getElementById('sx_time_mode').onchange()">🕒 Client Picks Time</button>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px">
      <div>
        <label>Meeting Link (Auto-uses your saved Google Meet URL if blank)</label>
        <input type="url" name="custom_meet_link" value="<?= e($defaultMeetUrl) ?>" placeholder="Auto-filled from Default Link or instant live room">
      </div>
      <div>
        <label>Optional Note / Demo Link to Include</label>
        <input type="text" name="notes" placeholder="e.g. Live Demo: https://softnexasolution.com/live-demos/clinic-booking/">
      </div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
      <button type="submit" class="btn p">🚀 Auto-Send Meeting Link (WhatsApp + Email)</button>
      <span class="muted" style="font-size:.8rem">Saves to Leads CRM, sends WhatsApp Cloud API + Email, and gives 1-click Live Join.</span>
    </div>
  </form>
</div>

<!-- 3. Scheduled Meetings History -->
<div class="card">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
    <h2>Scheduled Customer Meetings (<?= count($meetings) ?>)</h2>
    <a class="btn sm" href="leads.php">All Leads</a>
  </div>
  <table>
    <thead>
      <tr><th>Scheduled</th><th>Customer</th><th>Topic &amp; Slot</th><th>Meeting Link</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($meetings as $m):
      $meetUrl = '';
      if (preg_match('#https?://[^\s<>"\']+#', (string)$m['message'], $mm)) {
          $meetUrl = $mm[0];
      }
      $wp = sx_norm_phone($m['phone']);
      $waText = rawurlencode("Assalam-o-Alaikum {$m['name']}, reminder for our live meeting with SoftNexa Solutions:\n" . ($meetUrl ? "Join Live: {$meetUrl}" : "Please reply to confirm."));
    ?>
      <tr>
        <td class="muted"><?= date('d M, H:i', strtotime($m['created_at'])) ?></td>
        <td>
          <b><?= e($m['name']) ?></b>
          <?= $m['company'] ? '<br><span class="muted">' . e($m['company']) . '</span>' : '' ?>
          <br><span class="muted"><?= e($m['phone']) ?></span>
        </td>
        <td>
          <b><?= e(str_replace('Google Meet: ', '', (string)$m['service'])) ?></b>
          <br><span class="muted"><?= e($m['problems']) ?></span>
        </td>
        <td>
          <?php if ($meetUrl): ?>
            <a href="<?= e($meetUrl) ?>" target="_blank" rel="noopener" style="color:var(--iris);font-weight:600;word-break:break-all"><?= e($meetUrl) ?></a>
          <?php else: ?>
            <span class="muted">—</span>
          <?php endif; ?>
        </td>
        <td style="white-space:nowrap">
          <?php if ($meetUrl): ?>
            <a class="btn p sm" href="<?= e($meetUrl) ?>" target="_blank" rel="noopener">🎥 Join</a>
          <?php endif; ?>
          <?php if ($wp): ?>
            <a class="btn sm" href="https://wa.me/<?= e($wp) ?>?text=<?= $waText ?>" target="_blank" rel="noopener">💬 WA</a>
          <?php endif; ?>
          <a class="btn sm" href="leads.php?id=<?= (int)$m['id'] ?>">View</a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$meetings): ?>
      <tr><td colspan="5" class="empty">No customer meetings scheduled yet — use the form above to auto-send your first live Google Meet!</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot();
