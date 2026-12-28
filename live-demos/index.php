<?php
/* ============================================================
   SoftNexa Solutions — Real-Time Interactive Demo Platform
   Routes:
     /live-demos/
     /live-demos/software/
     /live-demos/websites/
     /live-demos/ecommerce/
     /live-demos/ai-automation/
     /live-demos/mobile-apps/
     /live-demos/digital-marketing/
     /live-demos/design-studio/
     /live-demos/video-production/
   ============================================================ */
$rawApp = strtolower(trim((string)($_GET['app'] ?? '')));
$validApps = [
    ''                  => ['title' => 'Experience Technology in Action · SoftNexa Live Demos', 'desc' => 'Explore 8 real-time interactive software, website, e-commerce, AI automation, mobile app, digital marketing, design studio & video production demos by SoftNexa Solutions.', 'cta' => 'Start Your Project'],
    'software'          => ['title' => 'Business Management Software ERP Demo · SoftNexa', 'desc' => 'Interactive SaaS ERP demo with live CRM pipeline, HR, Finance, Inventory, POS invoicing, Projects Kanban, School ERP & Law Firm Management.', 'cta' => 'Build Similar Software'],
    'websites'          => ['title' => 'Interactive Website Showcase Studio · SoftNexa', 'desc' => 'Test 8 live interactive mini-websites (Corporate, Real Estate, Education, Restaurant, Booking, Portfolio, Landing Page, Web App) across Desktop, Tablet & Mobile.', 'cta' => 'Request Custom Website'],
    'ecommerce'         => ['title' => 'E-Commerce Store & Admin Ecosystem Demo · SoftNexa', 'desc' => 'Full interactive E-Commerce customer storefront and admin dashboard with cart, coupons, COD/courier simulation, inventory & analytics.', 'cta' => 'Get E-commerce Solution'],
    'ai-automation'     => ['title' => 'AI Automation Playground & Workflow Builder · SoftNexa', 'desc' => 'Interactive AI Customer Support, Lead Scorer, Sales Assistant, Email Generator, Visual Node Workflow Builder, WhatsApp Simulator & Voice AI.', 'cta' => 'Build AI Automation'],
    'mobile-apps'       => ['title' => '3D Smartphone Simulator · 7 Mobile App Demos · SoftNexa', 'desc' => 'Interactive 3D iPhone & Android simulator running 7 working mobile app demos: Shopping, Food Delivery, Ride Booking, Education, ERP, Healthcare & Support.', 'cta' => 'Develop Mobile App'],
    'digital-marketing' => ['title' => 'Digital Marketing Command Center Demo · SoftNexa', 'desc' => 'Interactive SEO Audit simulator, Google Ads & Meta Ads calculators, Social Calendar, Content Generator, Email Campaigns, Analytics & Funnel Builder.', 'cta' => 'Start Marketing Campaign'],
    'design-studio'     => ['title' => 'Interactive Creative Design Studio Demo · SoftNexa', 'desc' => 'Live editable Logo Studio, Brand Identity Kit, UI/UX Switcher, Social Post Designer, Ad Banner Studio, Color Palettes & Typography Explorer.', 'cta' => 'Request Design'],
    'video-production'  => ['title' => 'Video Production Showcase & Configurator · SoftNexa', 'desc' => 'Watch real SoftNexa video commercials & AI video ads across categories and configure your custom video production brief.', 'cta' => 'Produce My Video']
];
if (!array_key_exists($rawApp, $validApps)) {
    $rawApp = '';
}
$meta = $validApps[$rawApp];
$canonical = 'https://softnexasolution.com/live-demos/' . ($rawApp !== '' ? ($rawApp . '/') : '');
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($meta['title']) ?></title>
  <meta name="description" content="<?= h($meta['desc']) ?>">
  <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
  <link rel="canonical" href="<?= h($canonical) ?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= h($meta['title']) ?>">
  <meta property="og:description" content="<?= h($meta['desc']) ?>">
  <meta property="og:url" content="<?= h($canonical) ?>">
  <meta property="og:image" content="https://softnexasolution.com/assets/og-image.jpg?v=2">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="https://softnexasolution.com/assets/og-image.jpg?v=2">
  <link rel="icon" type="image/png" href="/assets/favicon-32.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/live-demos/assets/style.css?v=4">
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-4P1MGZ9W6B"></script>
  <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','G-4P1MGZ9W6B');</script>
  <script>
  !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
  fbq('init','1097643503313381');
  fbq('track','PageView');
  fbq('track','ViewContent',{content_name:<?= json_encode($meta['title']) ?>,content_category:'live_demos'});
  </script>
</head>
<body data-app="<?= h($rawApp) ?>">
<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=1097643503313381&ev=PageView&noscript=1" alt=""></noscript>

<!-- Animated Preloader -->
<div id="sx-loader" class="sx-loader" aria-hidden="true">
  <div class="sx-loader-core">
    <div class="sx-loader-ring"></div>
    <span>SoftNexa<small>LIVE SANDBOX</small></span>
  </div>
</div>

<!-- Three.js WebGL Ambient Canvas -->
<canvas id="sx-webgl" aria-hidden="true"></canvas>

<!-- Global Obsidian Command Topbar -->
<header class="sx-topbar">
  <div class="sx-top-left">
    <a class="sx-brand" href="/live-demos/">
      <img src="/assets/favicon-32.png" alt="SoftNexa" width="26" height="26">
      <span>Soft<b>Nexa</b></span>
      <span class="sx-pill-live"><i></i>LIVE DEMO</span>
    </a>
    <nav class="sx-top-nav" aria-label="Demo Navigation">
      <a href="/live-demos/" class="<?= $rawApp===''?'active':'' ?>">Hub</a>
      <a href="/live-demos/clinic-booking/">Clinic System</a>
      <a href="/live-demos/software/" class="<?= $rawApp==='software'?'active':'' ?>">Software</a>
      <a href="/live-demos/websites/" class="<?= $rawApp==='websites'?'active':'' ?>">Websites</a>
      <a href="/live-demos/ecommerce/" class="<?= $rawApp==='ecommerce'?'active':'' ?>">E-Commerce</a>
      <a href="/live-demos/ai-automation/" class="<?= $rawApp==='ai-automation'?'active':'' ?>">AI Lab</a>
      <a href="/live-demos/mobile-apps/" class="<?= $rawApp==='mobile-apps'?'active':'' ?>">Mobile Apps</a>
      <a href="/live-demos/digital-marketing/" class="<?= $rawApp==='digital-marketing'?'active':'' ?>">Marketing</a>
      <a href="/live-demos/design-studio/" class="<?= $rawApp==='design-studio'?'active':'' ?>">Design</a>
      <a href="/live-demos/video-production/" class="<?= $rawApp==='video-production'?'active':'' ?>">Video</a>
    </nav>
  </div>
  <div class="sx-top-right">
    <a class="sx-btn sx-btn-ghost sx-btn-sm" href="/" title="Back to SoftNexa Main Site">← Main Site</a>
    <button type="button" class="sx-btn sx-btn-ghost sx-btn-sm" id="sx-reset-demo" title="Reset all sample demo data">↺ Reset Demo</button>
    <button type="button" class="sx-btn sx-btn-primary sx-btn-sm" id="sx-open-inquiry" data-service="<?= h($meta['cta']) ?>">⚡ <?= h($meta['cta']) ?></button>
  </div>
</header>

<!-- Main Dynamic Application Container -->
<main id="sx-root" class="sx-main"></main>

<!-- Global Lead Capture Inquiry Modal (Wired to real /api/contact.php + WhatsApp) -->
<div id="sx-inquiry-modal" class="sx-modal" role="dialog" aria-modal="true" aria-labelledby="sx-inq-title">
  <div class="sx-modal-card">
    <div class="sx-modal-head">
      <div>
        <span class="sx-badge-cyan">FREE 48-HOUR SCOPE BLUEPRINT</span>
        <h3 id="sx-inq-title">Build This With SoftNexa Solutions</h3>
      </div>
      <button type="button" class="sx-icon-x" id="sx-close-inquiry" aria-label="Close">✕</button>
    </div>
    <form id="sx-inquiry-form" class="sx-form">
      <div class="sx-form-grid">
        <label><span>Your Name *</span><input type="text" name="name" required placeholder="e.g. Ali Raza"></label>
        <label><span>Business / Brand *</span><input type="text" name="company" required placeholder="e.g. Apex Trading Co."></label>
        <label><span>Email *</span><input type="email" name="email" required placeholder="you@company.com"></label>
        <label><span>WhatsApp / Phone *</span><input type="tel" name="phone" required placeholder="+92 300 1234567"></label>
      </div>
      <label><span>Selected Service</span>
        <select name="service" id="sx-inq-service">
          <option value="Custom Business Software / ERP">Custom Business Software / ERP</option>
          <option value="Custom Website Development">Custom Website Development</option>
          <option value="E-Commerce Ecosystem">E-Commerce Ecosystem</option>
          <option value="AI Automation & WhatsApp Bot">AI Automation &amp; WhatsApp Bot</option>
          <option value="Mobile App (iOS & Android)">Mobile App (iOS &amp; Android)</option>
          <option value="Digital Marketing & SEO">Digital Marketing &amp; SEO</option>
          <option value="Brand & UI/UX Design">Brand &amp; UI/UX Design</option>
          <option value="Video Production & AI Ads">Video Production &amp; AI Ads</option>
        </select>
      </label>
      <label><span>Project Requirements *</span>
        <textarea name="message" id="sx-inq-msg" rows="3" required placeholder="Tell us what you saw in the demo and what you'd like built for your business..."></textarea>
      </label>
      <div id="sx-inq-status" class="sx-form-status"></div>
      <div class="sx-modal-actions">
        <button type="submit" class="sx-btn sx-btn-primary">🚀 Submit Project Inquiry</button>
        <a id="sx-inq-wa" class="sx-btn sx-btn-wa" href="https://wa.me/923355556290?text=Hi%20SoftNexa%2C%20I%20just%20tried%20your%20Live%20Interactive%20Demo%20and%20want%20to%20build%20a%20similar%20system!" target="_blank" rel="noopener">💬 WhatsApp (+92 335 5556290)</a>
      </div>
    </form>
  </div>
</div>

<!-- Toast Container -->
<div id="sx-toasts" class="sx-toasts" aria-live="polite"></div>

<!-- Core Libraries (Three.js, GSAP, Chart.js) -->
<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>

<!-- SoftNexa Global Demo Engine + Modular Interactive Apps -->
<script src="/live-demos/assets/demo-engine.js?v=5" defer></script>
<?php if ($rawApp === 'software'): ?>
<script src="/live-demos/assets/app-software.js?v=4" defer></script>
<?php elseif ($rawApp === 'websites' || $rawApp === 'ecommerce'): ?>
<script src="/live-demos/assets/app-websites-ecom.js?v=4" defer></script>
<?php elseif ($rawApp === 'ai-automation' || $rawApp === 'mobile-apps'): ?>
<script src="/live-demos/assets/app-ai-mobile.js?v=4" defer></script>
<?php elseif ($rawApp === 'digital-marketing' || $rawApp === 'design-studio' || $rawApp === 'video-production'): ?>
<script src="/live-demos/assets/app-marketing-design-video.js?v=4" defer></script>
<?php endif; ?>
</body>
</html>
