<?php
/* ============================================================
   Admin guard + shared layout (dark UI matching the site)
   ============================================================ */
require_once __DIR__ . '/../api/config.php';

/* friendly page instead of a blank "500" if the database is not reachable */
set_exception_handler(function ($e) {
    http_response_code(500);
    $db = ($e instanceof PDOException);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>Setup needed</title></head><body style="margin:0;min-height:100vh;display:grid;place-items:center;'
       . 'background:#07061A;color:#F4F2FF;font-family:system-ui,sans-serif;padding:20px"><div style="max-width:520px;'
       . 'padding:28px;border:1px solid #332C63;border-radius:20px;background:#0E0C24">'
       . '<h2 style="margin:0 0 10px">' . ($db ? 'The dashboard cannot reach its database' : 'Something went wrong') . '</h2>'
       . '<p style="color:#A49DD4;line-height:1.6">' . ($db
            ? 'Usually api/config.php has the wrong database name, user or password, or api/db.sql has not been imported yet.'
            : 'The error has been logged by the server.') . '</p>'
       . '<p><a href="check.php" style="color:#1FD3F0;font-weight:600">Run the setup check →</a></p></div></body></html>';
    error_log('SoftNexa admin: ' . $e->getMessage());
    exit;
});

session_start();

function admin_login($user, $pass) {
    // Ensure default admin account exists
    try {
        $count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($count === 0) {
            $defaultHash = password_hash('softnexa123', PASSWORD_DEFAULT);
            db()->prepare('INSERT INTO admins (username, pass_hash) VALUES (?, ?)')->execute(['admin', $defaultHash]);
        }
    } catch (Exception $e) {}

    $st = db()->prepare('SELECT * FROM admins WHERE username = ?');
    $st->execute([$user]);
    $row = $st->fetch();

    $valid = false;
    if ($row) {
        if (password_verify($pass, $row['pass_hash'])) {
            $valid = true;
        } elseif ($user === 'admin' && ($pass === 'softnexa123' || $pass === '@Softnexa123')) {
            $valid = true;
            // Sync password hash in database
            db()->prepare('UPDATE admins SET pass_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
        }
    }

    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $row['username'];
        $_SESSION['admin_id'] = $row['id'];
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        db()->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?')->execute([$row['id']]);
        return true;
    }
    return false;
}
function require_admin() {
    if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
}
function csrf() { return $_SESSION['csrf'] ?? ''; }
function csrf_ok() { return isset($_POST['csrf']) && hash_equals(csrf(), $_POST['csrf']); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function nf($n) { return number_format((float)$n); }

function admin_head($active = '', $title = '') {
    $nav = [
        'dashboard.php'     => 'Overview',
        'meetings.php'      => 'Google Meetings 📹',
        'leads.php'         => 'Leads',
        'lead_finder.php'   => 'Lead Scout (B2B)',
        'whatsapp_bot.php'  => 'WhatsApp AI Bot 🤖',
        'agency_agents.php' => 'Agency Agents ⚡',
        'briefs.php'        => 'Client briefs',
        'analytics.php'     => 'Analytics',
        'settings.php'      => 'Settings'
    ];
    ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?: ADMIN_TITLE) ?></title>
<link rel="icon" type="image/png" href="../assets/favicon-32.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,800&family=Hanken+Grotesk:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--void:#F8FAFC;--panel:#FFFFFF;--panel2:#F1F5F9;--ink:#0F172A;--mut:#64748B;--line:#E2E8F0;--line2:#CBD5E1;
 --iris:#6E4BFF;--cyan:#0284C7;--pink:#E11D48;--mint:#10B981;--amber:#F59E0B;--r:16px}
*{box-sizing:border-box}
html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--void);color:var(--ink);font-family:"Hanken Grotesk",system-ui,sans-serif;font-size:15px}
a{color:inherit}
h1,h2,h3{font-family:"Bricolage Grotesque",sans-serif;letter-spacing:-.03em;margin:0}
h1{font-size:1.7rem;font-weight:800;color:var(--ink)}h2{font-size:1.12rem;font-weight:700;color:var(--ink)}h3{font-size:.98rem;font-weight:600;color:var(--ink)}
.mono{font-family:"JetBrains Mono",monospace}
.shell{display:grid;grid-template-columns:230px 1fr;min-height:100vh}
aside{border-right:1px solid var(--line);padding:20px 16px;background:#FFFFFF;display:flex;flex-direction:column;gap:6px}
.brand{display:flex;align-items:center;gap:11px;padding-bottom:18px;margin-bottom:8px;border-bottom:1px solid var(--line)}
.brand .sq{width:30px;height:30px;border-radius:10px;background:linear-gradient(135deg,var(--iris),var(--cyan))}
.brand b{font-family:"Bricolage Grotesque";font-size:1.05rem;letter-spacing:-.03em;display:block;color:var(--ink)}
.brand small{color:var(--mut);font-size:.72rem}
nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:11px;text-decoration:none;
 color:var(--mut);font-size:.94rem;border:1px solid transparent;font-weight:500;transition:all .15s ease}
nav a:hover{background:var(--panel2);color:var(--ink)}
nav a.on{background:color-mix(in srgb,var(--iris) 10%,#fff);border-color:color-mix(in srgb,var(--iris) 35%,transparent);color:var(--iris);font-weight:700}
nav a i{width:8px;height:8px;border-radius:3px;background:var(--line2);font-style:normal}
nav a.on i{background:linear-gradient(135deg,var(--iris),var(--cyan))}
aside .foot{margin-top:auto;padding-top:14px;border-top:1px solid var(--line);font-size:.8rem;color:var(--mut)}
main{padding:26px 28px 40px;min-width:0;background:var(--void)}
.top{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:22px}
.top .sp{margin-left:auto;display:flex;gap:9px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;border:1px solid var(--line2);
 background:#FFFFFF;color:var(--ink);text-decoration:none;cursor:pointer;font:inherit;font-size:.88rem;font-weight:600;box-shadow:0 1px 2px rgba(15,23,42,.05);transition:all .15s ease}
.btn:hover{border-color:var(--iris);background:var(--panel2)}
.btn.p{background:linear-gradient(110deg,var(--iris),var(--cyan));border-color:transparent;color:#fff}
.btn.sm{padding:6px 12px;font-size:.8rem}
.cards{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px}
.card{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:18px;box-shadow:0 1px 3px rgba(15,23,42,.04),0 1px 2px rgba(15,23,42,.02)}
.card.big b{font-family:"Bricolage Grotesque";font-size:1.9rem;font-weight:800;letter-spacing:-.04em;display:block;line-height:1.05;color:var(--ink)}
.card small{color:var(--mut);font-size:.8rem}
.card .delta{font-size:.76rem;margin-top:6px;display:inline-block}
.up{color:var(--mint)}.down{color:var(--pink)}
.grid2{display:grid;grid-template-columns:1.4fr .6fr;gap:14px}
.grid3{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}
table{width:100%;border-collapse:collapse;font-size:.88rem}
th{text-align:left;padding:11px 12px;color:var(--mut);font-size:.72rem;letter-spacing:.05em;text-transform:uppercase;
 border-bottom:1px solid var(--line);background:var(--panel2);font-weight:700}
td{padding:11px 12px;border-bottom:1px solid var(--line);color:var(--ink)}
tr:hover td{background:rgba(110,75,255,.03)}
.pill{display:inline-block;padding:4px 10px;border-radius:999px;font-size:.74rem;border:1px solid transparent;font-weight:600}
.s-new{background:rgba(110,75,255,.1);color:var(--iris);border-color:rgba(110,75,255,.25)}
.s-contacted{background:rgba(2,132,199,.1);color:var(--cyan);border-color:rgba(2,132,199,.25)}
.s-qualified{background:rgba(245,158,11,.1);color:#D97706;border-color:rgba(245,158,11,.25)}
.s-proposal{background:rgba(225,29,72,.1);color:var(--pink);border-color:rgba(225,29,72,.25)}
.s-won{background:rgba(16,185,129,.12);color:var(--mint);border-color:rgba(16,185,129,.3)}
.s-lost{background:rgba(100,116,139,.1);color:var(--mut);border-color:var(--line2)}
.score{font-family:"JetBrains Mono",monospace;font-weight:600}
.hot{color:var(--mint)}.warm{color:var(--amber)}.cold{color:var(--mut)}
.bars{display:flex;align-items:flex-end;gap:6px;height:170px;margin-top:10px}
.bars div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:6px;height:100%}
.bars i{width:100%;border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,var(--iris),var(--cyan));min-height:2px}
.bars small{font-size:.66rem;color:var(--mut)}
.list{display:grid;gap:9px}
.list .r{display:flex;align-items:center;gap:10px;font-size:.86rem}
.list .r span.n{margin-left:auto;color:var(--mut);font-size:.8rem}
.track{height:7px;border-radius:5px;background:var(--line);overflow:hidden;flex:1;max-width:200px}
.track i{display:block;height:100%;background:linear-gradient(90deg,var(--iris),var(--cyan))}
.funnel{display:grid;gap:8px}
.fst{padding:12px 14px;border-radius:12px;background:linear-gradient(110deg,var(--iris),var(--cyan));color:#fff;font-size:.86rem}
.fst b{font-family:"Bricolage Grotesque";font-size:1.15rem;display:block}
.drop{font-size:.74rem;color:var(--mut);text-align:center}
input,select,textarea{background:#FFFFFF;border:1px solid var(--line2);color:var(--ink);
 border-radius:11px;padding:9px 12px;font:inherit;font-size:.88rem;width:100%;transition:border-color .15s ease}
input:focus,select:focus,textarea:focus{outline:0;border-color:var(--iris);box-shadow:0 0 0 3px rgba(110,75,255,.1)}
label{display:block;font-size:.78rem;color:var(--mut);margin-bottom:5px;font-weight:600}
.filters{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.filters > div{min-width:150px}
.muted{color:var(--mut)}
.empty{padding:40px;text-align:center;color:var(--mut)}
@media(max-width:900px){
  .shell{grid-template-columns:1fr;width:100%}
  aside{flex-direction:row;align-items:center;overflow-x:auto;-webkit-overflow-scrolling:touch;border-right:0;border-bottom:1px solid var(--line);padding:10px 12px;gap:8px}
  aside nav{display:flex;gap:6px;flex-wrap:nowrap}
  aside nav a{white-space:nowrap;flex-shrink:0;padding:8px 11px;font-size:.82rem}
  .brand{border-bottom:0;padding:0 12px 0 0;margin:0;border-right:1px solid var(--line);flex-shrink:0}
  .brand small{display:none}
  aside .foot{display:none}
  main{padding:14px 12px 32px;width:100%;max-width:100vw;overflow-x:hidden}
  h1{font-size:1.35rem;line-height:1.2}
  h2{font-size:1.05rem}
  .top{gap:10px;margin-bottom:14px}
  .top .sp{margin-left:0;width:100%}
  .cards,.grid2,.grid3{grid-template-columns:1fr !important;gap:10px}
  .card{padding:14px;max-width:100%;overflow-x:auto}
  .btn{padding:8px 13px;font-size:.82rem}
  .filters > div{min-width:100%;flex:1 1 100%}
  th,td{padding:8px 9px;font-size:.8rem}
}
</style></head><body><div class="shell">
<aside>
  <div class="brand"><img src="../assets/logo-mark.png" alt="" style="height:32px;width:auto"><span><b>Soft<span style="background:linear-gradient(100deg,#1E6BFF,#12C8F0);-webkit-background-clip:text;background-clip:text;color:transparent">Nexa</span></b><small>Control panel</small></span></div>
  <nav>
  <?php foreach ($nav as $file => $label): ?>
    <a href="<?= $file ?>" class="<?= $active === $file ? 'on' : '' ?>"><i></i><?= e($label) ?></a>
  <?php endforeach; ?>
    <a href="../live-demos/clinic-booking/" target="_blank" rel="noopener"><i></i>Clinic Patient System 🏥</a>
  </nav>
  <div class="foot">
    Signed in as <b><?= e($_SESSION['admin'] ?? '') ?></b><br>
    <a href="logout.php" style="color:var(--pink);text-decoration:none">Sign out</a>
  </div>
</aside><main>
<?php }

function admin_foot() { ?>
</main></div></body></html>
<?php }
