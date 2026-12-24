/* ============================================================
   SoftNexa Live Demos 06, 07 & 08:
   - /live-demos/digital-marketing/ (8 Marketing Calculators & Tools)
   - /live-demos/design-studio/     (7 Live Editable Design Studios)
   - /live-demos/video-production/  (Real SoftNexa MP4s + Configurator)
   ============================================================ */
(function () {
  'use strict';
  var esc = function (s) { return SXDemo.esc(s); };
  var pkr = function (n) { return SXDemo.fmtPKR(n); };

  /* ==================== 06. DIGITAL MARKETING COMMAND CENTER ==================== */
  function initMarketing() {
    var root = document.getElementById('sx-root');
    var mods = [
      ['seo', '🔍 SEO Audit Sim'],
      ['gads', '🎯 Google Ads Calc'],
      ['mads', '📣 Meta Ads Sim'],
      ['social', '📅 Social Calendar'],
      ['content', '✍️ Content Generator'],
      ['email', '📧 Email Marketing'],
      ['roi', '📊 Analytics & ROI'],
      ['funnel', '🚀 Lead Funnel']
    ];
    var active = 'seo';
    var calPosts = SXDemo.load('mkt_cal', [
      { day: 'Mon 12:00 PM', platform: 'FB + IG + LinkedIn', title: 'School ERP 14s Voiceover Reel', status: 'Scheduled' },
      { day: 'Wed 06:00 PM', platform: 'Instagram Reels', title: '24/7 WhatsApp AI Bot Live Demo', status: 'Scheduled' },
      { day: 'Fri 07:00 PM', platform: 'LinkedIn', title: 'Custom ERP vs Excel Case Study', status: 'Published' }
    ]);

    function renderMod(el) {
      if (active === 'seo') {
        el.innerHTML =
          '<div class="sx-demo-banner" style="background-image:url(\'/assets/services/data-dashboards.jpg\')">' +
            '<span class="sx-tag warn">SAMPLE SEO + AEO AUDIT SIMULATION</span>' +
            '<h2>Growth &amp; AI Search Command Center</h2>' +
            '<p>Preview SEO scores, Google &amp; Meta Ads calculators, Social Calendars, and real ROI projections.</p>' +
          '</div>' +
          '<form id="seo-f" class="sx-row" style="margin-bottom:14px"><input class="sx-input" style="flex:1" id="seo-u" value="https://yourbusiness.com" required><button class="sx-btn sx-btn-primary" type="submit">Run Sample SEO Audit</button></form>' +
          '<div id="seo-out" class="sx-grid2">' +
            '<div class="sx-card"><h3>Simulated SEO Score: <span style="color:var(--mint)">86 / 100</span></h3><p style="font-size:.82rem;color:var(--titanium)">✅ HTTPS &amp; Mobile Responsive<br>✅ Clean URLs &amp; Sitemap XML<br>⚠️ Missing FAQPage JSON-LD Schema (AEO)<br>⚠️ Images need WebP compression</p></div>' +
            '<div class="sx-card"><h3>Top Priority Recommendations</h3><ul style="margin:0;padding-left:18px;font-size:.82rem;color:var(--titanium)"><li>Add <code>llms.txt</code> + FAQPage Schema for ChatGPT &amp; Perplexity AI Search</li><li>Optimize title tags to 55–62 chars</li><li>Deploy weekly high-intent local SEO blog guides</li></ul></div>' +
          '</div>';
        document.getElementById('seo-f').addEventListener('submit', function (e) {
          e.preventDefault();
          var u = document.getElementById('seo-u').value.trim();
          SXDemo.toast('🔍 Sample SEO report generated for ' + u);
        });
      } else if (active === 'gads') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Google Ads ROI &amp; Click Calculator</h2><small>Adjust daily budget &amp; CPC to calculate real monthly traffic and leads</small></div></div>' +
          '<div class="sx-grid2">' +
            '<div class="sx-card" style="display:grid;gap:10px">' +
              '<label style="font-size:.8rem;color:var(--titanium)">Daily Budget (PKR): <b id="ga-bv">5,000</b><input type="range" id="ga-b" min="1000" max="50000" step="500" value="5000" style="width:100%"></label>' +
              '<label style="font-size:.8rem;color:var(--titanium)">Avg CPC (PKR): <b id="ga-cv">45</b><input type="range" id="ga-c" min="15" max="200" step="5" value="45" style="width:100%"></label>' +
              '<label style="font-size:.8rem;color:var(--titanium)">Landing Page Conv. Rate (%): <b id="ga-rv">8%</b><input type="range" id="ga-r" min="2" max="20" step="1" value="8" style="width:100%"></label>' +
            '</div>' +
            '<div class="sx-card" id="ga-out"></div>' +
          '</div>';
        function calcGA() {
          var b = Number(document.getElementById('ga-b').value), c = Number(document.getElementById('ga-c').value), r = Number(document.getElementById('ga-r').value);
          document.getElementById('ga-bv').textContent = b.toLocaleString();
          document.getElementById('ga-cv').textContent = c;
          document.getElementById('ga-rv').textContent = r + '%';
          var mSpend = b * 30, clicks = Math.round(mSpend / c), leads = Math.max(1, Math.round(clicks * (r / 100))), cpl = Math.round(mSpend / leads);
          document.getElementById('ga-out').innerHTML =
            '<h3>Projected 30-Day Performance</h3><div class="sx-kpi-grid" style="margin:0">' +
            '<div class="sx-kpi"><small>Monthly Spend</small><b>' + pkr(mSpend) + '</b></div>' +
            '<div class="sx-kpi"><small>Est. Clicks</small><b>' + clicks.toLocaleString() + '</b></div>' +
            '<div class="sx-kpi"><small>Est. Leads</small><b style="color:var(--mint)">' + leads + '</b></div>' +
            '<div class="sx-kpi"><small>Est. Cost / Lead</small><b style="color:var(--cyan)">' + pkr(cpl) + '</b></div></div>';
        }
        ['ga-b', 'ga-c', 'ga-r'].forEach(function (id) { document.getElementById(id).addEventListener('input', calcGA); });
        calcGA();
      } else if (active === 'mads') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Meta Ads (Facebook + Instagram) Simulator</h2><small>Live ad creative preview + Click-to-WhatsApp lead projection</small></div></div>' +
          '<div class="sx-grid2">' +
            '<div class="sx-card" style="display:grid;gap:10px">' +
              '<input class="sx-input" id="ma-h" value="24/7 WhatsApp AI Bot — Free Live Demo">' +
              '<input class="sx-input" id="ma-b" type="number" value="1000" placeholder="Daily Budget PKR">' +
              '<select class="sx-select" id="ma-p"><option>Facebook + Instagram Reels</option><option>Instagram Only</option><option>Facebook Feed Only</option></select>' +
            '</div>' +
            '<div class="sx-card" id="ma-out"></div>' +
          '</div>';
        function calcMA() {
          var h = document.getElementById('ma-h').value || 'Your Ad Headline', b = Math.max(300, Number(document.getElementById('ma-b').value) || 1000);
          var reach = Math.round(b * 3.8 * 30), convs = Math.round((b * 30) / 135);
          document.getElementById('ma-out').innerHTML =
            '<span class="sx-tag ok">Sponsored Preview</span><h3 style="margin:8px 0">' + esc(h) + '</h3>' +
            '<p style="font-size:.82rem;color:var(--titanium)">Est. 30-Day Reach: <b>' + reach.toLocaleString() + '</b><br>Est. WhatsApp Conversations: <b style="color:var(--mint)">' + convs + ' / month</b> (avg ~PKR 135/lead)</p>' +
            '<button class="sx-btn sx-btn-wa sx-btn-sm" onclick="SXDemo.openInquiry(\'Digital Marketing & SEO\')">Launch Real Campaign</button>';
        }
        ['ma-h', 'ma-b', 'ma-p'].forEach(function (id) { document.getElementById(id).addEventListener('input', calcMA); });
        calcMA();
      } else if (active === 'social') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Social Media Publishing Calendar</h2><small>Schedule demo posts across Facebook, Instagram &amp; LinkedIn</small></div></div>' +
          '<form id="sc-f" class="sx-row" style="margin-bottom:14px">' +
            '<input class="sx-input" style="flex:1" name="title" required placeholder="Post Title / Reel Topic">' +
            '<input class="sx-input" style="width:150px" name="day" value="Sat 06:00 PM" required>' +
            '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Schedule Post</button></form>' +
          '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>Slot</th><th>Channels</th><th>Post / Reel</th><th>Status</th></tr></thead><tbody>' +
          calPosts.map(function (c) { return '<tr><td>' + esc(c.day) + '</td><td>' + esc(c.platform) + '</td><td><b>' + esc(c.title) + '</b></td><td><span class="sx-tag ok">' + esc(c.status) + '</span></td></tr>'; }).join('') +
          '</tbody></table></div>';
        document.getElementById('sc-f').addEventListener('submit', function (e) {
          e.preventDefault();
          var fd = new FormData(e.target);
          calPosts.unshift({ day: fd.get('day'), platform: 'FB + IG + LinkedIn', title: fd.get('title'), status: 'Scheduled' });
          SXDemo.save('mkt_cal', calPosts); SXDemo.toast('📅 Post scheduled in calendar!'); renderMod(el);
        });
      } else if (active === 'content') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>AI Caption &amp; Hashtag Generator</h2><small>Generate scroll-stopping social copy for your niche</small></div></div>' +
          '<div class="sx-row" style="margin-bottom:12px"><input class="sx-input" style="flex:1" id="cg-t" value="School ERP with WhatsApp Fee Reminders"><button class="sx-btn sx-btn-primary" id="cg-go">✨ Generate Caption</button></div>' +
          '<div class="sx-card"><pre id="cg-out" style="white-space:pre-wrap;font-family:var(--font);font-size:.84rem;color:var(--titanium);margin:0">Click Generate to create a ready-to-post caption + hashtags.</pre></div>';
        document.getElementById('cg-go').addEventListener('click', function () {
          var t = document.getElementById('cg-t').value.trim() || 'Business Automation';
          document.getElementById('cg-out').textContent = '🚀 Still managing ' + t + ' manually on registers & Excel?\n\nSoftNexa Solutions automates your entire workflow in 2–3 weeks with a 100% Fixed-Price Guarantee.\n\n📲 Free Live Demo on WhatsApp: +92 335 5556290\n🌐 softnexasolution.com/demos\n\n#SoftNexa #BusinessAutomation #ERP #AI #Pakistan #Dubai #Growth';
        });
      } else if (active === 'email') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Email Campaign Builder &amp; Analytics Sim</h2><small>Segment audience &amp; preview open/click projections</small></div></div>' +
          '<div class="sx-kpi-grid"><div class="sx-kpi"><small>Segment Size</small><b>2,450 B2B</b></div><div class="sx-kpi"><small>Est. Open Rate</small><b style="color:var(--mint)">34.8%</b></div><div class="sx-kpi"><small>Est. Click Rate</small><b style="color:var(--cyan)">6.2%</b></div></div>' +
          '<button class="sx-btn sx-btn-primary" onclick="SXDemo.toast(\'📧 Simulated B2B Email Campaign dispatched to 2,450 contacts!\')">▶ Simulate Campaign Dispatch</button>';
      } else if (active === 'roi') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Marketing ROI &amp; Profit Calculator</h2><small>Real math: calculate net profit from your ad spend &amp; closing rate</small></div></div>' +
          '<div class="sx-grid2">' +
            '<div class="sx-card" style="display:grid;gap:10px">' +
              '<label style="font-size:.8rem;color:var(--titanium)">Monthly Ad Spend (PKR)<input class="sx-input" id="r-sp" type="number" value="30000"></label>' +
              '<label style="font-size:.8rem;color:var(--titanium)">Avg Deal Value (PKR)<input class="sx-input" id="r-dv" type="number" value="150000"></label>' +
              '<label style="font-size:.8rem;color:var(--titanium)">Deals Closed / Month<input class="sx-input" id="r-dc" type="number" value="4"></label>' +
            '</div>' +
            '<div class="sx-card" id="r-out"></div>' +
          '</div>';
        function calcROI() {
          var sp = Math.max(1, Number(document.getElementById('r-sp').value) || 30000), dv = Number(document.getElementById('r-dv').value) || 150000, dc = Number(document.getElementById('r-dc').value) || 4;
          var rev = dv * dc, net = rev - sp, roas = (rev / sp).toFixed(1);
          document.getElementById('r-out').innerHTML = '<h3>Calculated Monthly Return</h3><div class="sx-kpi-grid" style="margin:0"><div class="sx-kpi"><small>Gross Revenue</small><b style="color:var(--mint)">' + pkr(rev) + '</b></div><div class="sx-kpi"><small>Net Profit</small><b style="color:var(--cyan)">' + pkr(net) + '</b></div><div class="sx-kpi"><small>ROAS Multiple</small><b>' + roas + 'x</b></div></div>';
        }
        ['r-sp', 'r-dv', 'r-dc'].forEach(function (id) { document.getElementById(id).addEventListener('input', calcROI); });
        calcROI();
      } else {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Lead Generation Funnel Visualizer</h2><small>Interactive conversion stages from Ad Impression to Closed Revenue</small></div></div>' +
          '<div style="display:grid;gap:10px;max-width:620px">' +
            [['1. Ad Impressions', '25,000', '100%', '#087BFF'],
             ['2. Video Views / Clicks', '1,850 (7.4%)', '72%', '#00E5FF'],
             ['3. WhatsApp AI Conversations', '210', '46%', '#795BFF'],
             ['4. Live Demo Calls Booked', '38', '28%', '#10B981'],
             ['5. Closed Projects', '9 Clients', '16%', '#25D366']].map(function (s) {
              return '<div style="background:rgba(255,255,255,.04);padding:10px 14px;border-radius:10px;border-left:4px solid ' + s[3] + ';display:flex;justify-content:space-between"><b>' + s[0] + '</b><span style="color:var(--cyan);font-weight:800">' + s[1] + '</span></div>';
            }).join('') +
          '</div>';
      }
    }

    function render() {
      root.innerHTML =
        '<div class="sx-shell">' +
          '<aside class="sx-sidebar"><div class="sx-side-title">Marketing Command</div>' +
            mods.map(function (m) { return '<button class="sx-side-btn ' + (active === m[0] ? 'active' : '') + '" data-mm="' + m[0] + '">' + m[1] + '</button>'; }).join('') +
            '<div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--line)"><button class="sx-btn sx-btn-primary sx-btn-sm" style="width:100%" onclick="SXDemo.openInquiry(\'Digital Marketing & SEO\')">🚀 Start Marketing Campaign</button></div>' +
          '</aside><section class="sx-panel" id="sx-mkt-view"></section></div>';
      root.querySelectorAll('[data-mm]').forEach(function (b) { b.addEventListener('click', function () { active = b.getAttribute('data-mm'); render(); }); });
      renderMod(document.getElementById('sx-mkt-view'));
    }
    render();
  }

  /* ==================== 07. CREATIVE DESIGN STUDIO ==================== */
  function initDesign() {
    var root = document.getElementById('sx-root');
    var brand = 'SOFTNEXA', tag = 'BUILD · AUTOMATE · GROW', accent = '#00E5FF', bg = '#0B111B', layout = 'obsidian';
    var palettes = [
      { name: 'Obsidian Cyan', colors: ['#05070B', '#101A28', '#087BFF', '#00E5FF'] },
      { name: 'Royal Violet', colors: ['#0B071A', '#1B143D', '#6E4BFF', '#EC4899'] },
      { name: 'Emerald Gold', colors: ['#04130E', '#0D2920', '#10B981', '#F59E0B'] }
    ];

    function render() {
      root.innerHTML =
        '<div class="sx-panel">' +
          '<div class="sx-panel-head"><div><h2>Interactive Creative Design Studio</h2><small>Live Logo Studio, Brand Identity Kit, Social Post Designer, UI/UX Switcher &amp; Palettes</small></div>' +
            '<button class="sx-btn sx-btn-cyan sx-btn-sm" onclick="SXDemo.openInquiry(\'Brand & UI/UX Design\')">🎨 Request Design</button></div>' +
          '<div class="sx-grid2">' +
            '<div class="sx-card" style="display:grid;gap:12px">' +
              '<h3>1. Live Logo &amp; Brand Controls</h3>' +
              '<input class="sx-input" id="ds-name" value="' + esc(brand) + '" placeholder="Brand Name">' +
              '<input class="sx-input" id="ds-tag" value="' + esc(tag) + '" placeholder="Tagline">' +
              '<div class="sx-row">' +
                '<label style="font-size:.76rem;color:var(--titanium)">Accent Color <input type="color" id="ds-acc" value="' + accent + '"></label>' +
                '<label style="font-size:.76rem;color:var(--titanium)">Background <input type="color" id="ds-bg" value="' + bg + '"></label>' +
                '<select class="sx-select" style="width:150px" id="ds-lay"><option value="obsidian" ' + (layout === 'obsidian' ? 'selected' : '') + '>Obsidian Dark UI</option><option value="minimal" ' + (layout === 'minimal' ? 'selected' : '') + '>Minimal Glass UI</option></select>' +
              '</div>' +
              '<h3>2. Color Palette Explorer (Click to Apply)</h3>' +
              '<div style="display:grid;gap:8px">' +
                palettes.map(function (p, i) {
                  return '<div style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:10px;background:rgba(255,255,255,.04);cursor:pointer" data-pal="' + i + '"><span style="font-size:.82rem;font-weight:700">' + p.name + '</span><div style="display:flex;gap:6px">' + p.colors.map(function (c) { return '<span style="width:22px;height:22px;border-radius:6px;background:' + c + ';border:1px solid rgba(255,255,255,.25)"></span>'; }).join('') + '</div></div>';
                }).join('') +
              '</div>' +
            '</div>' +
            '<div style="display:grid;gap:14px">' +
              '<div class="sx-card" style="background:' + bg + ';border:2px solid ' + accent + ';text-align:center;padding:34px 20px">' +
                '<div style="display:inline-grid;place-items:center;width:62px;height:62px;border-radius:18px;background:linear-gradient(135deg,' + accent + ',#795BFF);font-family:var(--disp);font-weight:800;font-size:1.7rem;color:#05070B;margin-bottom:10px">' + esc(brand.slice(0, 1)) + '</div>' +
                '<div style="font-family:var(--disp);font-size:1.7rem;font-weight:800;letter-spacing:.06em;color:#fff">' + esc(brand) + '</div>' +
                '<div style="font-size:.76rem;letter-spacing:.18em;color:' + accent + ';margin-top:4px">' + esc(tag) + '</div>' +
              '</div>' +
              '<div class="sx-card" style="border-left:4px solid ' + accent + '">' +
                '<span class="sx-tag">Social Banner &amp; Typography Preview</span>' +
                '<h3 style="margin:8px 0 4px;font-family:var(--disp)">' + esc(brand) + ' — Next-Gen Digital Experience</h3>' +
                '<p style="margin:0;font-size:.82rem;color:var(--titanium)">Display: <b>Plus Jakarta Sans 800</b> · Body: <b>Inter 500</b> · Accent: <code>' + accent + '</code></p>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</div>';

      document.getElementById('ds-name').addEventListener('input', function (e) { brand = e.target.value || 'BRAND'; render(); });
      document.getElementById('ds-tag').addEventListener('input', function (e) { tag = e.target.value; render(); });
      document.getElementById('ds-acc').addEventListener('input', function (e) { accent = e.target.value; render(); });
      document.getElementById('ds-bg').addEventListener('input', function (e) { bg = e.target.value; render(); });
      document.getElementById('ds-lay').addEventListener('change', function (e) { layout = e.target.value; render(); });
      root.querySelectorAll('[data-pal]').forEach(function (el) {
        el.addEventListener('click', function () {
          var p = palettes[Number(el.getAttribute('data-pal'))];
          bg = p.colors[1]; accent = p.colors[3];
          SXDemo.toast('🎨 Applied palette: ' + p.name);
          render();
        });
      });
    }
    render();
  }

  /* ==================== 08. VIDEO PRODUCTION SHOWCASE ==================== */
  function initVideo() {
    var root = document.getElementById('sx-root');
    // ONLY real verified SoftNexa MP4 assets!
    var videos = [
      { title: 'Custom Software — Multi-Branch ERP', cat: 'Product Commercials', url: '/assets/work/videos/softnexa-01-custom-software-voiceover.mp4' },
      { title: 'E-Commerce COD & Courier Automation', cat: 'AI Video Ads', url: '/assets/work/videos/softnexa-02-ecommerce-voiceover.mp4' },
      { title: 'Mobile Apps for Field Teams', cat: 'Product Commercials', url: '/assets/work/videos/softnexa-03-mobile-apps-voiceover.mp4' },
      { title: 'Web Apps — Every Branch, One Record', cat: 'Corporate Videos', url: '/assets/work/videos/softnexa-04-web-apps-voiceover.mp4' },
      { title: 'AI Invoice OCR & Auto-Posting', cat: 'AI Video Ads', url: '/assets/work/videos/softnexa-05-ai-automation-voiceover.mp4' },
      { title: 'Executive Live Dashboards', cat: 'Motion Graphics', url: '/assets/work/videos/softnexa-06-data-dashboards-voiceover.mp4' },
      { title: 'Healthcare Clinic & Lab System', cat: 'Explainer Videos', url: '/assets/industries/videos/softnexa-04-healthcare-8s.mp4' },
      { title: 'School & Education ERP', cat: 'Explainer Videos', url: '/assets/industries/videos/softnexa-05-education-8s.mp4' },
      { title: 'Restaurant & F&B POS', cat: 'Product Commercials', url: '/assets/industries/videos/softnexa-09-restaurants-fnb-8s.mp4' }
    ];
    var cat = 'All';

    function render() {
      var list = videos.filter(function (v) { return cat === 'All' || v.cat === cat; });
      root.innerHTML =
        '<div class="sx-panel">' +
          '<div class="sx-demo-banner" style="background-image:url(\'/assets/industries/agencies-and-media.jpg\')">' +
            '<span class="sx-tag ok">100% REAL SOFTNEXA VIDEO PRODUCTIONS</span>' +
            '<h2>Cinematic Commercials, AI Video Ads &amp; Motion Graphics</h2>' +
            '<p>Watch real client-ready voiceover commercials &amp; configure your custom video production brief below.</p>' +
          '</div>' +
          '<div class="sx-panel-head"><div><h2>Video Gallery &amp; Configurator</h2><small>Filter by category, play with full sound, or build your custom brief</small></div>' +
            '<button class="sx-btn sx-btn-cyan sx-btn-sm" onclick="SXDemo.openInquiry(\'Video Production & AI Ads\')">🎬 Produce My Video</button></div>' +
          '<div class="sx-tabs">' + ['All', 'AI Video Ads', 'Product Commercials', 'Corporate Videos', 'Motion Graphics', 'Explainer Videos'].map(function (c) {
            return '<button class="sx-tab ' + (cat === c ? 'active' : '') + '" data-vc="' + c + '">' + c + '</button>';
          }).join('') + '</div>' +
          '<div class="sx-grid3" style="margin-bottom:22px">' +
            list.map(function (v) {
              return '<div class="sx-card" style="padding:10px;display:flex;flex-direction:column;gap:8px">' +
                '<div style="position:relative;aspect-ratio:1/1;border-radius:10px;overflow:hidden;background:#020408"><video controls playsinline preload="metadata" style="width:100%;height:100%;object-fit:contain" src="' + v.url + '#t=0.5"></video></div>' +
                '<span class="sx-tag">' + esc(v.cat) + '</span><b style="font-size:.86rem">' + esc(v.title) + '</b></div>';
            }).join('') +
          '</div>' +
          '<div class="sx-card"><h3>🎬 Interactive Video Project Configurator</h3>' +
            '<form id="vp-cfg" class="sx-grid3" style="margin-top:10px">' +
              '<label style="font-size:.78rem;color:var(--titanium)">Video Type<select class="sx-select" name="type"><option>AI Voiceover Ad</option><option>Product Commercial</option><option>3D / Motion Explainer</option><option>Corporate Brand Film</option></select></label>' +
              '<label style="font-size:.78rem;color:var(--titanium)">Duration<select class="sx-select" name="dur"><option>15 Seconds (Reel/Ad)</option><option>30 Seconds</option><option>60–90 Seconds Explainer</option></select></label>' +
              '<label style="font-size:.78rem;color:var(--titanium)">Aspect Ratio<select class="sx-select" name="ratio"><option>1:1 Square + 9:16 Reels</option><option>9:16 Vertical (TikTok/Reels)</option><option>16:9 Widescreen (YouTube/Web)</option></select></label>' +
              '<label style="font-size:.78rem;color:var(--titanium)">Voice-Over<select class="sx-select" name="vo"><option>Urdu / Roman Urdu Studio VO</option><option>English (US/UK) VO</option><option>Arabic + English Bilingual</option></select></label>' +
              '<label style="font-size:.78rem;color:var(--titanium)">Style<select class="sx-select" name="style"><option>Futuristic Tech / UI Motion</option><option>3D Product Animation</option><option>UGC Founder Style</option></select></label>' +
              '<div style="display:flex;align-items:flex-end"><button class="sx-btn sx-btn-primary" style="width:100%" type="submit">Generate Video Brief &amp; Quote →</button></div>' +
            '</form></div>' +
        '</div>';

      root.querySelectorAll('[data-vc]').forEach(function (b) { b.addEventListener('click', function () { cat = b.getAttribute('data-vc'); render(); }); });
      document.getElementById('vp-cfg').addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(e.target);
        var brief = 'Video Production Brief: ' + fd.get('type') + ' | Duration: ' + fd.get('dur') + ' | Ratio: ' + fd.get('ratio') + ' | VO: ' + fd.get('vo') + ' | Style: ' + fd.get('style');
        SXDemo.openInquiry('Video Production & AI Ads', brief);
      });
    }
    render();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var app = document.body.getAttribute('data-app');
    if (app === 'digital-marketing') initMarketing();
    if (app === 'design-studio') initDesign();
    if (app === 'video-production') initVideo();
  });
})();
