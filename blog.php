<?php
/* ============================================================
   SoftNexa Solutions — Server-Side Rendered SEO + AEO Blog
   Clean Routes:
     /blog        -> Blog Hub with Category Filters & Latest Guides
     /blog/<slug> -> Full SEO Article with Article + FAQPage Schema
   ============================================================ */
require_once __DIR__ . '/api/config.php';
if (!defined('SOFTNEXA_BLOG_INCLUDED')) define('SOFTNEXA_BLOG_INCLUDED', true);
require_once __DIR__ . '/api/cron_auto_blog.php';

init_blog_tables();

$slug = trim((string)($_GET['slug'] ?? ''));
$catFilter = trim((string)($_GET['category'] ?? ''));

// Auto-seed the very first blog post if the table is completely empty & auto-blog is enabled
try {
    $totalPublished = (int)db()->query("SELECT COUNT(*) FROM blog_posts WHERE status = 'published'")->fetchColumn();
    if ($totalPublished === 0 && setting('auto_blog_enabled', '1') === '1') {
        generate_and_publish_seo_blog('', true);
    }
} catch (Exception $e) {}

$post = null;
$related = [];
$posts = [];
$categories = [];

if ($slug !== '') {
    try {
        $st = db()->prepare("SELECT * FROM blog_posts WHERE slug = ? AND status = 'published' LIMIT 1");
        $st->execute([$slug]);
        $post = $st->fetch(PDO::FETCH_ASSOC);
        if ($post) {
            db()->prepare("UPDATE blog_posts SET views = views + 1 WHERE id = ?")->execute([$post['id']]);
            $post['views'] = (int)$post['views'] + 1;
            $rSt = db()->prepare("SELECT id, slug, title, category, read_minutes, published_at, excerpt FROM blog_posts WHERE status = 'published' AND id != ? ORDER BY published_at DESC LIMIT 3");
            $rSt->execute([$post['id']]);
            $related = $rSt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            http_response_code(404);
        }
    } catch (Exception $e) {
        http_response_code(500);
    }
} else {
    try {
        foreach (db()->query("SELECT DISTINCT category FROM blog_posts WHERE status = 'published' ORDER BY category ASC") as $c) {
            if (!empty($c['category'])) $categories[] = $c['category'];
        }
        if ($catFilter !== '') {
            $st = db()->prepare("SELECT id, slug, title, primary_keyword, category, region, excerpt, read_minutes, views, published_at FROM blog_posts WHERE status = 'published' AND category = ? ORDER BY published_at DESC LIMIT 60");
            $st->execute([$catFilter]);
            $posts = $st->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $posts = db()->query("SELECT id, slug, title, primary_keyword, category, region, excerpt, read_minutes, views, published_at FROM blog_posts WHERE status = 'published' ORDER BY published_at DESC LIMIT 60")->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {}
}

$pageTitle = $post
    ? ($post['title'] . ' | SoftNexa Solutions Blog')
    : 'SoftNexa Blog — AI WhatsApp Bots, Custom ERP, E-Commerce & Software Guides';
$pageDesc = $post
    ? ($post['meta_description'] ?: $post['excerpt'])
    : 'Daily expert guides on 24/7 WhatsApp AI Bots, Custom ERP/CRM/POS, E-Commerce Stores, and Mobile App Engineering for Pakistan, UAE, UK & USA businesses.';
$canonicalUrl = $post
    ? ('https://softnexasolution.com/blog/' . rawurlencode($post['slug']))
    : 'https://softnexasolution.com/blog';
$faqs = ($post && !empty($post['faq_json'])) ? (json_decode($post['faq_json'], true) ?: []) : [];

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?></title>
  <meta name="description" content="<?= h($pageDesc) ?>">
  <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
  <link rel="canonical" href="<?= h($canonicalUrl) ?>">
  <meta property="og:type" content="<?= $post ? 'article' : 'website' ?>">
  <meta property="og:title" content="<?= h($pageTitle) ?>">
  <meta property="og:description" content="<?= h($pageDesc) ?>">
  <meta property="og:url" content="<?= h($canonicalUrl) ?>">
  <meta property="og:site_name" content="SoftNexa Solutions">
  <meta property="og:image" content="https://softnexasolution.com/assets/og-image.jpg?v=2">
  <meta property="og:image:secure_url" content="https://softnexasolution.com/assets/og-image.jpg?v=2">
  <meta property="og:image:type" content="image/jpeg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= h($pageTitle) ?>">
  <meta name="twitter:description" content="<?= h($pageDesc) ?>">
  <meta name="twitter:image" content="https://softnexasolution.com/assets/og-image.jpg?v=2">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
  <link rel="icon" href="/assets/favicon-32.png">
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-4P1MGZ9W6B"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','G-4P1MGZ9W6B');</script>
  <!-- Meta Pixel Code -->
  <script>
  !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
  fbq('init','1097643503313381');
  fbq('track','PageView');
  <?php if ($post): ?>fbq('track','ViewContent',{content_name:<?= json_encode($post['title']) ?>,content_category:'blog'});<?php endif; ?>
  </script>
  <?php if ($post): ?>
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'Article',
      'headline' => $post['title'],
      'description' => $pageDesc,
      'keywords' => $post['primary_keyword'],
      'datePublished' => date('c', strtotime($post['published_at'])),
      'dateModified' => date('c', strtotime($post['published_at'])),
      'author' => ['@type' => 'Organization', 'name' => 'SoftNexa Solutions', 'url' => 'https://softnexasolution.com'],
      'publisher' => ['@type' => 'Organization', 'name' => 'SoftNexa Solutions', 'url' => 'https://softnexasolution.com'],
      'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl]
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
  </script>
  <?php if (!empty($faqs)): ?>
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'FAQPage',
      'mainEntity' => array_map(function($f){
          return [
              '@type' => 'Question',
              'name' => (string)($f['q'] ?? ''),
              'acceptedAnswer' => ['@type' => 'Answer', 'text' => (string)($f['a'] ?? '')]
          ];
      }, $faqs)
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
  </script>
  <?php endif; ?>
  <?php endif; ?>
  <style>
    :root{--bg:#F8FAFC;--ink:#0F172A;--muted:#475569;--iris:#6E4BFF;--cyan:#0284C7;--line:#E2E8F0;--card:#FFFFFF;--wa:#25D366}
    *{box-sizing:border-box}
    body{margin:0;font-family:'Inter',system-ui,sans-serif;background:var(--bg);color:var(--ink);line-height:1.68;-webkit-font-smoothing:antialiased}
    a{color:var(--iris)}
    .wrap{max-width:1120px;margin:0 auto;padding:0 20px}
    header{position:sticky;top:0;z-index:40;background:rgba(255,255,255,.92);backdrop-filter:blur(14px);border-bottom:1px solid var(--line)}
    .nav{display:flex;align-items:center;justify-content:space-between;height:66px;gap:14px}
    .brand{font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:1.25rem;text-decoration:none;color:var(--ink);display:flex;align-items:center;gap:8px}
    .brand .nx{color:var(--iris)}
    .navlinks{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
    .navlinks a{text-decoration:none;color:var(--muted);font-size:.9rem;font-weight:600}
    .navlinks a:hover,.navlinks a.active{color:var(--iris)}
    .btn{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;font-weight:700;font-size:.86rem;text-decoration:none;border:0;cursor:pointer;transition:.2s}
    .btn-primary{background:linear-gradient(120deg,var(--iris),var(--cyan));color:#fff !important;box-shadow:0 8px 22px -8px rgba(110,75,255,.55)}
    .btn-wa{background:var(--wa);color:#fff !important;box-shadow:0 8px 20px -8px rgba(37,211,102,.55)}
    .hero{padding:52px 0 36px;background:radial-gradient(circle at 12% 10%,rgba(110,75,255,.12),transparent 45%),radial-gradient(circle at 88% 20%,rgba(2,132,199,.10),transparent 42%)}
    .badge{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:rgba(110,75,255,.1);color:var(--iris);font-size:.76rem;font-weight:700;letter-spacing:.03em;text-transform:uppercase}
    h1{font-family:'Plus Jakarta Sans',sans-serif;font-size:clamp(1.85rem,4vw,2.85rem);line-height:1.15;margin:14px 0 12px;letter-spacing:-.02em}
    .lede{color:var(--muted);font-size:1.05rem;max-width:720px;margin:0}
    .cats{display:flex;gap:8px;flex-wrap:wrap;margin:24px 0 28px}
    .cat{padding:7px 14px;border-radius:999px;background:#fff;border:1px solid var(--line);text-decoration:none;color:var(--muted);font-size:.82rem;font-weight:600}
    .cat.active,.cat:hover{background:var(--iris);color:#fff;border-color:var(--iris)}
    .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:20px;margin-bottom:54px}
    .card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;display:flex;flex-direction:column;gap:10px;text-decoration:none;color:inherit;box-shadow:0 10px 26px -18px rgba(15,23,42,.25);transition:transform .2s,border-color .2s,box-shadow .2s}
    .card:hover{transform:translateY(-4px);border-color:var(--iris);box-shadow:0 18px 34px -16px rgba(110,75,255,.32)}
    .meta{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:.75rem;color:var(--muted);font-weight:600}
    .card h2{font-family:'Plus Jakarta Sans',sans-serif;font-size:1.18rem;line-height:1.3;margin:2px 0;color:var(--ink)}
    .card p{margin:0;font-size:.9rem;color:var(--muted);line-height:1.55;flex:1}
    .readmore{font-size:.84rem;font-weight:700;color:var(--iris);margin-top:4px}
    .article-wrap{max-width:820px;margin:0 auto;padding:36px 20px 64px}
    .crumb{font-size:.84rem;color:var(--muted);margin-bottom:14px}
    .crumb a{text-decoration:none;font-weight:600}
    .article-body{background:#fff;border:1px solid var(--line);border-radius:20px;padding:34px;box-shadow:0 12px 32px -20px rgba(15,23,42,.2)}
    .article-body h2{font-family:'Plus Jakarta Sans',sans-serif;font-size:1.45rem;margin:28px 0 10px;line-height:1.25}
    .article-body h3{font-family:'Plus Jakarta Sans',sans-serif;font-size:1.14rem;margin:20px 0 8px}
    .article-body p{margin:0 0 14px;color:#1E293B}
    .article-body ul,.article-body ol{padding-left:22px;margin:0 0 16px;color:#1E293B}
    .article-body li{margin-bottom:6px}
    .article-body table{width:100%;border-collapse:collapse;margin:18px 0;font-size:.9rem;display:block;overflow-x:auto}
    .article-body th,.article-body td{border:1px solid var(--line);padding:10px 12px;text-align:left}
    .article-body th{background:#F1F5F9;font-weight:700}
    .article-body blockquote{margin:18px 0;padding:14px 18px;border-left:4px solid var(--iris);background:rgba(110,75,255,.06);border-radius:0 12px 12px 0;color:#1E293B}
    .faq-box{margin-top:28px;background:#fff;border:1px solid var(--line);border-radius:20px;padding:26px}
    .faq-item{border-top:1px solid var(--line);padding:14px 0}
    .faq-item:first-of-type{border-top:0}
    .faq-item h3{margin:0 0 6px;font-size:1.02rem;color:var(--ink)}
    .faq-item p{margin:0;color:var(--muted);font-size:.92rem}
    .cta-box{margin-top:28px;padding:28px;border-radius:20px;background:linear-gradient(125deg,#0B0A1F,#1A1446,#0F254A);color:#fff;display:flex;flex-direction:column;gap:12px}
    .cta-box h3{margin:0;font-family:'Plus Jakarta Sans',sans-serif;font-size:1.35rem}
    .cta-box p{margin:0;color:#CBD5E1;font-size:.95rem}
    .cta-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:4px}
    footer{border-top:1px solid var(--line);padding:26px 0;text-align:center;color:var(--muted);font-size:.84rem;background:#fff}
    @media(max-width:680px){
      .navlinks a:not(.btn):not(.active){display:none}
      .article-body{padding:20px}
    }
  </style>
</head>
<body>
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=1097643503313381&ev=PageView&noscript=1" alt=""></noscript>
<header>
  <div class="wrap nav">
    <a class="brand" href="/">Soft<span class="nx">Nexa</span></a>
    <nav class="navlinks">
      <a href="/">Home</a>
      <a href="/demos">Live Demos</a>
      <a href="/pricing">Pricing</a>
      <a href="/blog" class="active">Blog</a>
      <a href="/brief">Client Brief</a>
      <a class="btn btn-wa" href="https://wa.me/923355556290?text=Hi%20SoftNexa%2C%20I%20read%20your%20blog%20and%20want%20to%20discuss%20a%20project" target="_blank" rel="noopener">💬 WhatsApp</a>
    </nav>
  </div>
</header>

<?php if ($slug !== '' && $post): ?>
  <main class="article-wrap">
    <div class="crumb"><a href="/">Home</a> / <a href="/blog">Blog</a> / <span><?= h($post['category']) ?></span></div>
    <span class="badge">✨ <?= h($post['category']) ?> · <?= h($post['region']) ?></span>
    <h1><?= h($post['title']) ?></h1>
    <div class="meta" style="margin-bottom:22px;justify-content:flex-start;gap:16px;flex-wrap:wrap">
      <span>📅 <?= date('M j, Y', strtotime($post['published_at'])) ?></span>
      <span>⏱ <?= (int)$post['read_minutes'] ?> min read</span>
      <span>🔑 <?= h($post['primary_keyword']) ?></span>
      <span>👁 <?= number_format((int)$post['views']) ?> views</span>
    </div>

    <article class="article-body">
      <?= $post['content_html'] ?>
    </article>

    <?php if (!empty($faqs)): ?>
    <section class="faq-box">
      <h2 style="margin:0 0 10px;font-family:'Plus Jakarta Sans',sans-serif;font-size:1.3rem">Frequently Asked Questions</h2>
      <?php foreach ($faqs as $f): ?>
        <div class="faq-item">
          <h3><?= h($f['q'] ?? '') ?></h3>
          <p><?= h($f['a'] ?? '') ?></p>
        </div>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="cta-box">
      <h3>Ready to Build This for Your Business in 2–3 Weeks?</h3>
      <p>SoftNexa Solutions delivers custom Web Apps, ERPs, E-Commerce Stores &amp; 24/7 Official Meta WhatsApp AI Bots with 100% code ownership and a Free 48-Hour Scope Blueprint.</p>
      <div class="cta-actions">
        <a class="btn btn-wa" href="https://wa.me/923355556290?text=<?= rawurlencode('Hi SoftNexa! I just read "' . $post['title'] . '" and want a Free 48-Hour Scope Blueprint.') ?>" target="_blank" rel="noopener">💬 Chat on WhatsApp (+92 335 5556290)</a>
        <a class="btn btn-primary" href="/brief">📋 2-Min Project Brief Form</a>
        <a class="btn" style="background:rgba(255,255,255,.12);color:#fff" href="/demos">⚡ Explore 54 Live Demos</a>
      </div>
    </section>

    <?php if (!empty($related)): ?>
    <section style="margin-top:36px">
      <h2 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:1.25rem;margin-bottom:14px">More SoftNexa Engineering Guides</h2>
      <div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(240px,1fr));margin-bottom:0">
        <?php foreach ($related as $r): ?>
          <a class="card" href="/blog/<?= rawurlencode($r['slug']) ?>">
            <div class="meta"><span><?= h($r['category']) ?></span><span><?= (int)$r['read_minutes'] ?> min</span></div>
            <h2 style="font-size:1rem"><?= h($r['title']) ?></h2>
            <span class="readmore">Read guide →</span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </main>

<?php elseif ($slug !== ''): ?>
  <main class="article-wrap" style="text-align:center;padding:80px 20px">
    <h1>Article Not Found</h1>
    <p class="lede" style="margin:0 auto 22px">This guide may have been moved. Browse all our latest AI, WhatsApp Bot &amp; Custom Software guides below.</p>
    <a class="btn btn-primary" href="/blog">← Back to SoftNexa Blog</a>
  </main>

<?php else: ?>
  <section class="hero">
    <div class="wrap">
      <span class="badge">🚀 Daily AI, Software &amp; Growth Insights</span>
      <h1>SoftNexa Engineering &amp; AI Blog</h1>
      <p class="lede">Actionable playbooks on 24/7 Official Meta WhatsApp AI Bots, Custom ERP/CRM/POS, E-Commerce Stores, and Software Architecture for Pakistan, UAE, UK &amp; USA founders.</p>
      <?php if (!empty($categories)): ?>
      <div class="cats">
        <a class="cat <?= $catFilter === '' ? 'active' : '' ?>" href="/blog">All Guides</a>
        <?php foreach ($categories as $c): ?>
          <a class="cat <?= $catFilter === $c ? 'active' : '' ?>" href="/blog?category=<?= rawurlencode($c) ?>"><?= h($c) ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <main class="wrap">
    <?php if (empty($posts)): ?>
      <div class="card" style="text-align:center;padding:40px;margin-bottom:48px">
        <h2>Fresh Daily Guides Are Publishing Soon!</h2>
        <p>Our Daily AI SEO Blog Agent publishes new high-intent guides automatically. Check back shortly or explore our live software demos.</p>
        <div style="margin-top:12px"><a class="btn btn-primary" href="/demos">Explore 54 Live Demos →</a></div>
      </div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($posts as $p): ?>
          <a class="card" href="/blog/<?= rawurlencode($p['slug']) ?>">
            <div class="meta">
              <span class="badge" style="padding:3px 9px;font-size:.68rem"><?= h($p['category']) ?></span>
              <span><?= date('M j, Y', strtotime($p['published_at'])) ?> · <?= (int)$p['read_minutes'] ?>m</span>
            </div>
            <h2><?= h($p['title']) ?></h2>
            <p><?= h($p['excerpt']) ?></p>
            <div class="meta" style="padding-top:6px;border-top:1px solid var(--line)">
              <span class="readmore" style="margin:0">Read full guide →</span>
              <span>👁 <?= number_format((int)$p['views']) ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
<?php endif; ?>

<footer>
  <div class="wrap">
    © <?= date('Y') ?> SoftNexa Solutions · Karachi, Pakistan (Serving PK · UAE · UK · USA) · <a href="/">Home</a> · <a href="/demos">Live Demos</a> · <a href="/brief">Free 48-Hr Brief</a> · <a href="/blog-sitemap.xml">Blog Sitemap</a>
  </div>
</footer>
</body>
</html>
