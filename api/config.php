<?php
/* ============================================================
   SoftNexa — core config & helpers
   Edit the DB block below after creating the database in hPanel.
   ============================================================ */

define('DB_HOST', 'localhost');
define('DB_NAME', 'u142683284_softnexa');
define('DB_USER', 'u142683284_admin');
define('DB_PASS', '@Softnexa123');

define('NOTIFY_EMAIL', 'info@softnexasolution.com, adnanbdm555@gmail.com');   // where new leads are emailed
define('MAIL_FROM',    'marketing@softnexasolution.com');
define('SITE_NAME',    'SoftNexa');
define('ADMIN_TITLE',  'SoftNexa Control');

date_default_timezone_set('Asia/Karachi');

/* fallback for hosts without the mbstring extension */
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null) { return $len === null ? substr($s, $start) : substr($s, $start, $len); }
}

function db($forceReconnect = false) {
    static $pdo = null;
    static $lastPing = 0;

    if ($forceReconnect) {
        $pdo = null;
    } elseif ($pdo !== null && (time() - $lastPing) >= 10) {
        // Hostinger shared MySQL closes idle connections after ~15-30s (e.g. during video uploads / API polling)
        try {
            $pdo->query('SELECT 1');
            $lastPing = time();
        } catch (Exception $e) {
            $pdo = null;
        }
    }

    if ($pdo === null) {
        try {
            $pdoOpts = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false
            ];
            try {
                $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $pdoOpts);
            } catch (PDOException $sockEx) {
                // CLI cron fallback if 'localhost' Unix socket differs from PHP-FPM socket
                if (DB_HOST === 'localhost') {
                    $pdo = new PDO('mysql:host=127.0.0.1;dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $pdoOpts);
                } else {
                    throw $sockEx;
                }
            }
            $lastPing = time();
            // Auto create tables if not exists
            static $checked = false;
            if (!$checked) {
                $checked = true;
                $res = $pdo->query("SHOW TABLES LIKE 'admins'");
                $hasAdmins = $res && $res->rowCount() > 0;
                $resBriefs = $pdo->query("SHOW TABLES LIKE 'briefs'");
                $hasBriefs = $resBriefs && $resBriefs->rowCount() > 0;
                if (!$hasAdmins || !$hasBriefs) {
                    $sqlFile = __DIR__ . '/db.sql';
                    if (file_exists($sqlFile)) {
                        $rawSql = file_get_contents($sqlFile);
                        $queries = preg_split('/;\s*[\r\n]+/', $rawSql);
                        foreach ($queries as $q) {
                            $q = trim($q);
                            if ($q !== '') {
                                try { $pdo->exec($q); } catch (Exception $ex) {}
                            }
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            if (php_sapi_name() !== 'cli' && (strpos($_SERVER['REQUEST_URI'] ?? '', '/admin') !== false || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin') !== false)) {
                die('<div style="font-family:sans-serif;padding:30px;background:#151234;color:#fff;border-radius:16px;margin:40px auto;max-width:600px;border:1px solid #FF4D8D;box-shadow:0 20px 50px rgba(0,0,0,0.5)">
                    <h2 style="color:#FF4D8D;margin-top:0">Database Setup Notice</h2>
                    <p style="color:#F4F2FF;line-height:1.6">' . htmlspecialchars($e->getMessage()) . '</p>
                    <p style="color:#A49DD4;font-size:14px">Please check your database name and password in <code>api/config.php</code> or in Hostinger hPanel.</p>
                </div>');
            }
            throw $e;
        }
    } else {
        $lastPing = time();
    }
    return $pdo;
}

/* ---------- request helpers ---------- */
function json_input() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;
    return is_array($data) ? $data : [];
}
function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data);
    exit;
}
function f($arr, $key, $max = 500) {
    $v = isset($arr[$key]) ? trim((string)$arr[$key]) : '';
    return mb_substr($v, 0, $max);
}
function client_ip() {
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = explode(',', $_SERVER[$k])[0];
            return mb_substr(trim($ip), 0, 45);
        }
    }
    return '';
}
function country_code() {
    return !empty($_SERVER['HTTP_CF_IPCOUNTRY']) ? mb_substr($_SERVER['HTTP_CF_IPCOUNTRY'], 0, 2) : '';
}
function device_type($ua) {
    $ua = strtolower($ua);
    if (strpos($ua, 'ipad') !== false || strpos($ua, 'tablet') !== false) return 'tablet';
    if (strpos($ua, 'mobi') !== false || strpos($ua, 'android') !== false) return 'mobile';
    return 'desktop';
}
function ref_host($ref) {
    if (!$ref) return 'direct';
    $h = parse_url($ref, PHP_URL_HOST);
    if (!$h) return 'direct';
    $h = preg_replace('/^www\./', '', $h);
    if ($h === ($_SERVER['HTTP_HOST'] ?? '')) return 'direct';
    return mb_substr($h, 0, 120);
}

/* ---------- settings ---------- */
function setting($key, $default = null) {
    if (!isset($GLOBALS['__sx_settings_cache']) || !is_array($GLOBALS['__sx_settings_cache'])) {
        $GLOBALS['__sx_settings_cache'] = [];
        try {
            foreach (db()->query('SELECT k, v FROM settings') as $r) {
                $GLOBALS['__sx_settings_cache'][$r['k']] = $r['v'];
            }
        } catch (Exception $e) {
            $GLOBALS['__sx_settings_cache'] = [];
        }
    }
    $cache = $GLOBALS['__sx_settings_cache'];
    $val = array_key_exists($key, $cache) ? $cache[$key] : $default;
    if ($key === 'notify_email') {
        if (empty($val) || strpos($val, 'softnexa.solutions') !== false) {
            $val = NOTIFY_EMAIL;
        } elseif (strpos($val, 'adnanbdm555@gmail.com') === false) {
            $val .= ', adnanbdm555@gmail.com';
        }
    }
    if ($key === 'wa_phone_id' && empty($val)) $val = '437769600795348';
    if ($key === 'wa_waba_id' && empty($val)) $val = '3789402937785482';
    $latestWaToken = 'EAAeIJS2vcIgBSyza2zjL8lSFoKOb9dZCmejBeONGCBKjWMLF9WHgrxUAwkKfiFJeFUV8N3FzZBoc7kj5YV1dmhOLWdFOqrXsIkRoAi4t7OWufi02pTAIVrzt8gpZBeS5mHeTV9zI4laOjJNZBZArZC0MNxi0FZAB65EDbh4WzRlG9xaGTEWwME5DQoCa8PndAZDZD';
    if ($key === 'wa_token' && empty($val)) {
        $val = $latestWaToken;
    }
    if ($key === 'wa_verify_token' && empty($val)) $val = 'softnexa_wa_bot_2026';
    if ($key === 'wa_bot_enabled' && $val === null) $val = '1';
    return $val;
}
function set_setting($key, $val) {
    try {
        $st = db()->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
        $st->execute([$key, $val]);
    } catch (PDOException $e) {
        $st = db(true)->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
        $st->execute([$key, $val]);
    }
    if (isset($GLOBALS['__sx_settings_cache']) && is_array($GLOBALS['__sx_settings_cache'])) {
        $GLOBALS['__sx_settings_cache'][$key] = (string)$val;
    }
}

/* ---------- lead scoring (server-side, never trust the browser) ---------- */
function score_lead($d) {
    $score = 0;
    $team = strtolower(f($d, 'team'));
    if (strpos($team, '200') !== false)      $score += 30;
    elseif (strpos($team, '51') !== false)   $score += 24;
    elseif (strpos($team, '11') !== false)   $score += 16;
    else                                     $score += 8;

    $urg = strtolower(f($d, 'urgency'));
    if (strpos($urg, 'soon as') !== false)   $score += 30;
    elseif (strpos($urg, '1') !== false)     $score += 18;
    else                                     $score += 6;

    $mods = array_filter(array_map('trim', explode(';', f($d, 'modules', 1000))));
    $score += min(20, count($mods) * 4);

    $probs = array_filter(array_map('trim', explode(';', f($d, 'problems', 1000))));
    $score += min(12, count($probs) * 3);

    $email = strtolower(f($d, 'email'));
    $free = ['gmail.', 'yahoo.', 'hotmail.', 'outlook.', 'proton.'];
    $isFree = false;
    foreach ($free as $x) if (strpos($email, $x) !== false) $isFree = true;
    if ($email && !$isFree) $score += 8;          // work email is a buying signal
    if (f($d, 'phone')) $score += 4;
    if (f($d, 'company')) $score += 4;

    return max(0, min(100, $score));
}

/* ---------- simple rate limiting ---------- */
function rate_ok($bucket, $limit, $seconds) {
    try {
        $ip = client_ip();
        $st = db()->prepare('SELECT COUNT(*) c FROM rate_hits WHERE bucket=? AND ip=? AND created_at > (NOW() - INTERVAL ? SECOND)');
        $st->execute([$bucket, $ip, $seconds]);
        $c = (int)$st->fetch()['c'];
        db()->prepare('INSERT INTO rate_hits (bucket, ip) VALUES (?,?)')->execute([$bucket, $ip]);
        if (rand(1, 50) === 1) db()->query('DELETE FROM rate_hits WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        return $c < $limit;
    } catch (Exception $e) { return true; }
}

/* ---------- Premium Responsive HTML Email Template ---------- */
function render_lead_email($data) {
    $title      = htmlspecialchars($data['title'] ?? 'New Notification');
    $badge      = htmlspecialchars($data['badge'] ?? 'New Lead');
    $badgeColor = $data['badge_color'] ?? '#6E4BFF';
    $name       = htmlspecialchars($data['name'] ?? 'Anonymous');
    $company    = htmlspecialchars($data['company'] ?? '');
    $email      = htmlspecialchars($data['email'] ?? '');
    $phone      = htmlspecialchars($data['phone'] ?? '');
    $items      = $data['items'] ?? [];
    $message    = $data['message'] ?? '';
    $ctaUrl     = htmlspecialchars($data['cta_url'] ?? '');
    $ctaText    = htmlspecialchars($data['cta_text'] ?? 'Open in Admin Dashboard');
    $meta       = $data['meta'] ?? [];
    $date       = date('d M Y, h:i A') . ' PKT';

    $itemsHtml = '';
    foreach ($items as $label => $val) {
        if ($val === '' || $val === null) continue;
        $labelEsc = htmlspecialchars($label);
        $valEsc   = nl2br(htmlspecialchars($val));
        $itemsHtml .= '
        <tr>
          <td style="padding:10px 14px;font-size:12px;color:#8B8AA5;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;width:34%;vertical-align:top;border-bottom:1px solid #1E1D36;">' . $labelEsc . '</td>
          <td style="padding:10px 14px;font-size:14px;color:#F0EEFF;font-weight:500;vertical-align:top;border-bottom:1px solid #1E1D36;">' . $valEsc . '</td>
        </tr>';
    }

    $messageBlock = '';
    if (!empty($message)) {
        $messageBlock = '
        <div style="margin-top:20px;padding:16px 18px;background:#15142E;border-left:4px solid #6E4BFF;border-radius:8px;">
          <div style="font-size:11px;font-weight:700;color:#9E99D4;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:6px;">Requirement / Message:</div>
          <div style="font-size:14px;line-height:1.6;color:#FFFFFF;white-space:pre-wrap;">' . nl2br(htmlspecialchars($message)) . '</div>
        </div>';
    }

    $ctaBlock = '';
    if ($ctaUrl !== '') {
        $ctaBlock = '
        <div style="text-align:center;margin-top:26px;margin-bottom:8px;">
          <a href="' . $ctaUrl . '" target="_blank" style="display:inline-block;background:linear-gradient(135deg,#6E4BFF 0%,#8A6BFF 100%);color:#FFFFFF;text-decoration:none;font-weight:600;font-size:14px;padding:12px 28px;border-radius:8px;box-shadow:0 4px 14px rgba(110,75,255,0.4);">
            ' . $ctaText . ' &rarr;
          </a>
        </div>';
    }

    $metaHtml = '';
    if (!empty($meta)) {
        $metaPieces = [];
        foreach ($meta as $k => $v) {
            if ($v) $metaPieces[] = htmlspecialchars($k . ': ' . $v);
        }
        $metaHtml = implode(' &nbsp;•&nbsp; ', $metaPieces);
    }

    return '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>' . $title . '</title>
</head>
<body style="margin:0;padding:0;background-color:#070617;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#F0EEFF;-webkit-font-smoothing:antialiased;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#070617;padding:32px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#100F26;border:1px solid #23223D;border-radius:14px;overflow:hidden;box-shadow:0 12px 40px rgba(0,0,0,0.5);">
          
          <!-- Top Accent Bar -->
          <tr>
            <td height="4" style="background:linear-gradient(90deg,#6E4BFF 0%,#1FD3F0 50%,#6E4BFF 100%);"></td>
          </tr>

          <!-- Header -->
          <tr>
            <td style="padding:24px 28px 18px 28px;border-bottom:1px solid #1C1B33;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td>
                    <span style="font-size:22px;font-weight:800;color:#FFFFFF;letter-spacing:-0.5px;">Soft<span style="color:#1FD3F0;">Nexa</span></span>
                    <span style="display:inline-block;margin-left:8px;font-size:11px;color:#8B8AA5;font-weight:500;">Lead Notification</span>
                  </td>
                  <td align="right">
                    <span style="display:inline-block;padding:5px 12px;background:' . $badgeColor . ';color:#FFFFFF;font-size:11px;font-weight:700;border-radius:20px;text-transform:uppercase;letter-spacing:0.6px;">
                      ' . $badge . '
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Hero Name Block -->
          <tr>
            <td style="padding:22px 28px 12px 28px;">
              <h1 style="margin:0;font-size:22px;font-weight:700;color:#FFFFFF;line-height:1.3;">' . $name . ($company ? ' <span style="font-size:16px;font-weight:400;color:#9E99D4;">(' . $company . ')</span>' : '') . '</h1>
              <div style="margin-top:8px;font-size:13px;color:#8B8AA5;">
                ' . ($email ? '<a href="mailto:' . $email . '" style="color:#1FD3F0;text-decoration:none;margin-right:14px;font-weight:500;">✉ ' . $email . '</a>' : '') . '
                ' . ($phone ? '<a href="tel:' . $phone . '" style="color:#A799FF;text-decoration:none;font-weight:500;">📞 ' . $phone . '</a>' : '') . '
              </div>
            </td>
          </tr>

          <!-- Details Table -->
          <tr>
            <td style="padding:8px 28px 22px 28px;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-top:8px;background:#0C0B1E;border-radius:8px;overflow:hidden;border:1px solid #232238;">
                ' . $itemsHtml . '
              </table>
              ' . $messageBlock . '
              ' . $ctaBlock . '
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="padding:18px 28px;background:#090818;border-top:1px solid #1C1B33;text-align:center;">
              <div style="font-size:12px;color:#787694;margin-bottom:6px;">
                ' . $metaHtml . '
              </div>
              <div style="font-size:11px;color:#5A5872;">
                Sent automatically by <strong>SoftNexa Lead Engine</strong> • ' . $date . '
              </div>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>';
}

/* ---------- Customer Confirmation / Receipt Email Template ---------- */
function render_customer_confirmation_email($data) {
    $name     = htmlspecialchars($data['name'] ?? 'there');
    $service  = htmlspecialchars($data['service'] ?? 'Custom Software Engineering');
    $estimate = htmlspecialchars($data['estimate'] ?? '');
    $timeline = htmlspecialchars($data['timeline'] ?? '');
    $modules  = htmlspecialchars($data['modules'] ?? '');
    $message  = $data['message'] ?? '';
    $source   = htmlspecialchars($data['source'] ?? '');
    $date     = date('d M Y, h:i A') . ' PKT';

    $summaryRows = '';
    if ($service) {
        $summaryRows .= '<tr><td style="padding:10px 14px;font-size:12px;color:#8B8AA5;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;width:34%;border-bottom:1px solid #1E1D36;">Service / Project</td><td style="padding:10px 14px;font-size:14px;color:#F0EEFF;font-weight:500;border-bottom:1px solid #1E1D36;">' . $service . '</td></tr>';
    }
    if ($estimate) {
        $summaryRows .= '<tr><td style="padding:10px 14px;font-size:12px;color:#8B8AA5;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;width:34%;border-bottom:1px solid #1E1D36;">Estimated Scope</td><td style="padding:10px 14px;font-size:14px;color:#F0EEFF;font-weight:500;border-bottom:1px solid #1E1D36;">' . $estimate . '</td></tr>';
    }
    if ($timeline) {
        $summaryRows .= '<tr><td style="padding:10px 14px;font-size:12px;color:#8B8AA5;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;width:34%;border-bottom:1px solid #1E1D36;">Target Timeline</td><td style="padding:10px 14px;font-size:14px;color:#F0EEFF;font-weight:500;border-bottom:1px solid #1E1D36;">' . $timeline . '</td></tr>';
    }
    if ($modules) {
        $summaryRows .= '<tr><td style="padding:10px 14px;font-size:12px;color:#8B8AA5;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;width:34%;border-bottom:1px solid #1E1D36;">Key Features</td><td style="padding:10px 14px;font-size:14px;color:#F0EEFF;font-weight:500;border-bottom:1px solid #1E1D36;">' . nl2br($modules) . '</td></tr>';
    }

    $msgHtml = '';
    if (!empty($message)) {
        $msgHtml = '
        <div style="margin-top:16px;padding:14px 16px;background:#15142E;border-left:4px solid #1FD3F0;border-radius:8px;">
          <div style="font-size:11px;font-weight:700;color:#9E99D4;text-transform:uppercase;letter-spacing:0.8px;margin-bottom:6px;">Submitted Requirement:</div>
          <div style="font-size:13px;line-height:1.6;color:#E0DEFA;white-space:pre-wrap;">' . nl2br(htmlspecialchars($message)) . '</div>
        </div>';
    }

    return '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>We Received Your Project Inquiry — SoftNexa</title>
</head>
<body style="margin:0;padding:0;background-color:#070617;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#F0EEFF;-webkit-font-smoothing:antialiased;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#070617;padding:32px 12px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#100F26;border:1px solid #23223D;border-radius:14px;overflow:hidden;box-shadow:0 12px 40px rgba(0,0,0,0.5);">
          
          <!-- Top Gradient Accent -->
          <tr>
            <td height="4" style="background:linear-gradient(90deg,#6E4BFF 0%,#1FD3F0 50%,#6E4BFF 100%);"></td>
          </tr>

          <!-- Header -->
          <tr>
            <td style="padding:24px 28px 18px 28px;border-bottom:1px solid #1C1B33;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td>
                    <span style="font-size:24px;font-weight:800;color:#FFFFFF;letter-spacing:-0.5px;">Soft<span style="color:#1FD3F0;">Nexa</span></span>
                    <span style="display:inline-block;margin-left:8px;font-size:11px;color:#8B8AA5;font-weight:500;">Solutions Engineering</span>
                  </td>
                  <td align="right">
                    <span style="display:inline-block;padding:5px 12px;background:#10B981;color:#FFFFFF;font-size:11px;font-weight:700;border-radius:20px;text-transform:uppercase;letter-spacing:0.6px;">
                      ✓ Received
                    </span>
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Greeting & Main Message -->
          <tr>
            <td style="padding:26px 28px 16px 28px;">
              <h1 style="margin:0 0 12px 0;font-size:22px;font-weight:700;color:#FFFFFF;line-height:1.3;">
                Hi ' . $name . ', we\'ve received your project requirements!
              </h1>
              <p style="margin:0 0 14px 0;font-size:14px;line-height:1.65;color:#D4D1F0;">
                Thank you for reaching out to <strong>SoftNexa</strong>. Our lead software engineering architects are currently reviewing your project details.
              </p>
              <p style="margin:0;font-size:14px;line-height:1.65;color:#A9A6CA;">
                We build bespoke enterprise software, high-scale web/mobile applications, and autonomous AI systems with a <strong>100% Fixed-Price Guarantee</strong> (no hidden hourly billing). You can expect a tailored scope blueprint and quotation within <strong>24 to 48 hours</strong>.
              </p>
            </td>
          </tr>

          <!-- Submitted Summary Block -->
          <tr>
            <td style="padding:8px 28px 22px 28px;">
              <div style="font-size:12px;font-weight:700;color:#1FD3F0;text-transform:uppercase;letter-spacing:0.7px;margin-bottom:8px;">
                Summary of Your Submission:
              </div>
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;background:#0C0B1E;border-radius:8px;overflow:hidden;border:1px solid #232238;">
                ' . $summaryRows . '
              </table>
              ' . $msgHtml . '
            </td>
          </tr>

          <!-- What Happens Next 3 Steps -->
          <tr>
            <td style="padding:0 28px 24px 28px;">
              <div style="background:#13122E;border:1px solid #252345;border-radius:10px;padding:18px 20px;">
                <div style="font-size:13px;font-weight:700;color:#FFFFFF;margin-bottom:12px;">What Happens Next:</div>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td style="padding:6px 0;vertical-align:top;width:24px;color:#1FD3F0;font-weight:800;">1.</td>
                    <td style="padding:6px 0;font-size:13px;line-height:1.5;color:#E0DEFA;"><strong>Architecture Review:</strong> Our engineering leads analyze your features, required tech stack, and workflows.</td>
                  </tr>
                  <tr>
                    <td style="padding:6px 0;vertical-align:top;width:24px;color:#1FD3F0;font-weight:800;">2.</td>
                    <td style="padding:6px 0;font-size:13px;line-height:1.5;color:#E0DEFA;"><strong>48-Hour Scope Blueprint:</strong> You receive an exact architectural roadmap with sprint milestones.</td>
                  </tr>
                  <tr>
                    <td style="padding:6px 0;vertical-align:top;width:24px;color:#1FD3F0;font-weight:800;">3.</td>
                    <td style="padding:6px 0;font-size:13px;line-height:1.5;color:#E0DEFA;"><strong>Fixed-Price Execution:</strong> Delivery begins with milestone staging links and zero hourly surprises.</td>
                  </tr>
                </table>
              </div>
            </td>
          </tr>

          <!-- Urgent Contact / Direct Support CTA -->
          <tr>
            <td style="padding:0 28px 28px 28px;text-align:center;">
              <div style="font-size:13px;color:#8B8AA5;margin-bottom:12px;">
                Need an immediate consultation or have additional questions?
              </div>
              <a href="https://wa.me/923355556290?text=Hello%20SoftNexa,%20I%20just%20submitted%20an%20inquiry%20on%20your%20website" target="_blank" style="display:inline-block;background:#25D366;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:13px;padding:10px 22px;border-radius:7px;margin-right:8px;box-shadow:0 3px 12px rgba(37,211,102,0.35);">
                💬 WhatsApp: +92 335 5556290
              </a>
              <a href="mailto:info@softnexasolution.com" style="display:inline-block;background:linear-gradient(135deg,#6E4BFF 0%,#8A6BFF 100%);color:#FFFFFF;text-decoration:none;font-weight:600;font-size:13px;padding:10px 22px;border-radius:7px;box-shadow:0 3px 12px rgba(110,75,255,0.35);">
                Reply to this Email &rarr;
              </a>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="padding:20px 28px;background:#090818;border-top:1px solid #1C1B33;text-align:center;">
              <div style="font-size:12px;color:#8B8AA5;margin-bottom:6px;">
                SoftNexa Solutions • Karachi, Pakistan • WhatsApp: +92 335 5556290
              </div>
              <div style="font-size:11px;color:#5A5872;">
                Official Website: <a href="https://softnexasolution.com" style="color:#1FD3F0;text-decoration:none;">softnexasolution.com</a> • <a href="mailto:info@softnexasolution.com" style="color:#1FD3F0;text-decoration:none;">info@softnexasolution.com</a>
              </div>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>';
}

function send_html_email($to, $subject, $htmlBody, $replyTo = '') {
    $from = defined('MAIL_FROM') ? MAIL_FROM : 'marketing@softnexasolution.com';
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: SoftNexa <$from>\r\n";
    if ($replyTo) {
        $headers .= "Reply-To: $replyTo\r\n";
    }
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    $recipients = is_array($to) ? $to : array_map('trim', explode(',', $to));
    $success = true;
    foreach ($recipients as $recipient) {
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $ok = @mail($recipient, $subject, $htmlBody, $headers);
            if (!$ok) $success = false;
        }
    }
    return $success;
}

/* ---------- WhatsApp Cloud API Client & Table Helpers ---------- */
function init_whatsapp_tables() {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS wa_messages (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            wa_msg_id VARCHAR(100) UNIQUE,
            phone VARCHAR(50) NOT NULL,
            name VARCHAR(120),
            direction ENUM('in','out') NOT NULL,
            message TEXT NOT NULL,
            raw_payload TEXT,
            status VARCHAR(40) DEFAULT 'delivered',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (phone), INDEX (created_at), INDEX (direction)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {
        error_log("init_whatsapp_tables error: " . $e->getMessage());
    }
}

function send_meta_whatsapp_message($toPhone, $messageText, $customPhoneId = null) {
    init_whatsapp_tables();
    $phoneId     = trim((string)($customPhoneId ?: setting('wa_phone_id', '')));
    $accessToken = trim((string)setting('wa_token', ''));

    // Normalize phone number (strip +, spaces, dashes, leading zeroes)
    $cleanPhone = preg_replace('/[^0-9]/', '', (string)$toPhone);
    if (strpos($cleanPhone, '03') === 0) {
        $cleanPhone = '92' . substr($cleanPhone, 1);
    }

    if (empty($phoneId) || empty($accessToken) || empty($cleanPhone) || empty($messageText)) {
        return ['ok' => false, 'error' => 'Missing Phone ID, Access Token or recipient phone'];
    }

    $url = 'https://graph.facebook.com/v21.0/' . urlencode($phoneId) . '/messages';
    $payload = [
        'messaging_product' => 'whatsapp',
        'recipient_type'    => 'individual',
        'to'                => $cleanPhone,
        'type'              => 'text',
        'text'              => [
            'preview_url' => true,
            'body'        => $messageText
        ]
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ]
    ]);

    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    $jsonRes = json_decode((string)$res, true);
    $isOk = ($httpCode >= 200 && $httpCode < 300 && !empty($jsonRes['messages'][0]['id']));

    // Log outbound message to database
    try {
        $outMsgId = $jsonRes['messages'][0]['id'] ?? ('out_' . bin2hex(random_bytes(8)));
        $st = db()->prepare("INSERT INTO wa_messages (wa_msg_id, phone, name, direction, message, raw_payload, status) VALUES (?, ?, ?, 'out', ?, ?, ?)");
        $st->execute([
            $outMsgId,
            $cleanPhone,
            'SoftNexa AI',
            $messageText,
            $res,
            $isOk ? 'sent' : 'failed'
        ]);
    } catch (Exception $e) {}

    return [
        'ok'        => $isOk,
        'http_code' => $httpCode,
        'response'  => $jsonRes ?: $res,
        'curl_err'  => $curlErr
    ];
}
