/* ============================================================
   SoftNexa Live Demos 04 & 05:
   - /live-demos/ai-automation/ (8 AI Modules + Visual Workflow Builder)
   - /live-demos/mobile-apps/   (3D iPhone/Android Simulator + 7 Apps)
   ============================================================ */
(function () {
  'use strict';
  var esc = function (s) { return SXDemo.esc(s); };

  /* ==================== 04. AI AUTOMATION PLAYGROUND ==================== */
  function initAI() {
    var root = document.getElementById('sx-root');
    var mods = [
      ['support', '💬 AI Customer Support'],
      ['leadgen', '🎯 AI Lead Scorer'],
      ['sales', '🛍️ AI Sales Assistant'],
      ['email', '✉️ AI Email Assistant'],
      ['workflow', '🔗 Visual Workflow Builder'],
      ['whatsapp', '📲 WhatsApp Simulator'],
      ['docs', '📄 AI Document Extractor'],
      ['voice', '🎙️ Browser Voice AI']
    ];
    var active = 'support';
    var chatMsgs = [
      { r: 'ai', t: 'Hello! I am SoftNexa AI Support. Ask about 2–3 week software delivery, WhatsApp AI bots, ERPs, or try a quick scenario below.' }
    ];
    var waMsgs = [
      { r: 'in', t: 'Assalam-o-Alaikum, mujhe apne restaurant ke liye ordering system + WhatsApp bot chahiye.' },
      { r: 'out', t: 'Walaikum Assalam! [Simulated Preview] Hum commission-free Restaurant Ordering + 24/7 WhatsApp Bot 2–3 weeks mein deliver karte hain. Aap ki kitni branches hain?' }
    ];

    function renderMod(el) {
      if (active === 'support') {
        el.innerHTML =
          '<div class="sx-demo-banner" style="background-image:url(\'/assets/services/ai-automation.jpg\')">' +
            '<span class="sx-tag ok">● LIVE GEMINI AI CORE · 2s RESPONSE ENGINE</span>' +
            '<h2>AI Customer Support &amp; Sales Consultant</h2>' +
            '<p>Ask real questions in English or Roman Urdu — connected to SoftNexa\'s live AI backend with labeled fallback.</p>' +
          '</div>' +
          '<div class="sx-tabs">' +
            ['How fast do you deliver an ERP?', 'Does the WhatsApp bot understand Urdu?', 'Do I own 100% source code?'].map(function (q) {
              return '<button class="sx-tab" data-aiq="' + esc(q) + '">' + esc(q) + '</button>';
            }).join('') +
          '</div>' +
          '<div id="ai-log" class="sx-card" style="height:290px;overflow-y:auto;display:flex;flex-direction:column;gap:10px;margin-bottom:12px">' +
            chatMsgs.map(function (m) {
              var isU = m.r === 'user';
              return '<div style="align-self:' + (isU ? 'flex-end' : 'flex-start') + ';max-width:78%;padding:10px 13px;border-radius:14px;font-size:.84rem;background:' + (isU ? 'linear-gradient(120deg,var(--blue),var(--violet))' : 'rgba(255,255,255,.07)') + '">' + esc(m.t) + '</div>';
            }).join('') +
          '</div>' +
          '<form id="ai-frm" class="sx-row"><input class="sx-input" style="flex:1" id="ai-inp" required placeholder="Ask anything about SoftNexa software, pricing or AI bots..."><button class="sx-btn sx-btn-primary" type="submit">Send →</button></form>';

        var sendQ = function (text) {
          chatMsgs.push({ r: 'user', t: text });
          renderMod(el);
          fetch('/api/chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: text, history: [] })
          }).then(function (r) { return r.json(); }).then(function (j) {
            var rep = (j && (j.reply || j.message)) ? j.reply || j.message : '[Simulated AI] SoftNexa delivers custom software, ERPs & 24/7 WhatsApp AI Bots in 2–3 weeks with 100% code ownership. WhatsApp +92 335 5556290 for a Free 48-Hour Scope Blueprint!';
            chatMsgs.push({ r: 'ai', t: rep });
            renderMod(el);
          }).catch(function () {
            chatMsgs.push({ r: 'ai', t: '[Simulated AI] Great question! We deliver custom ERPs, websites & 24/7 WhatsApp AI Bots in 2–3 weeks under fixed-price milestones with 100% source code ownership.' });
            renderMod(el);
          });
        };
        document.getElementById('ai-frm').addEventListener('submit', function (e) {
          e.preventDefault();
          var v = document.getElementById('ai-inp').value.trim();
          if (v) sendQ(v);
        });
        el.querySelectorAll('[data-aiq]').forEach(function (b) { b.addEventListener('click', function () { sendQ(b.getAttribute('data-aiq')); }); });
        var lg = document.getElementById('ai-log'); if (lg) lg.scrollTop = lg.scrollHeight;
      } else if (active === 'leadgen') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>AI Lead Qualification &amp; Scoring Engine</h2><small>Test how our AI qualifies, scores (0–100), and routes incoming leads in real time</small></div></div>' +
          '<div class="sx-grid2">' +
            '<form id="lg-frm" class="sx-card" style="display:grid;gap:10px">' +
              '<input class="sx-input" name="name" required placeholder="Lead Name (e.g. Tariq Mahmood)" value="Tariq Mahmood">' +
              '<select class="sx-select" name="industry"><option value="ERP / Multi-Branch">Multi-Branch ERP / POS</option><option value="WhatsApp AI Bot">24/7 WhatsApp AI Bot</option><option value="E-Commerce Store">E-Commerce Store</option></select>' +
              '<select class="sx-select" name="budget"><option value="high">Budget: PKR 200k+ / $1,500+</option><option value="mid">Budget: PKR 80k–200k</option><option value="low">Exploring / Researching</option></select>' +
              '<select class="sx-select" name="urgency"><option value="now">Start This Week</option><option value="month">Within 30 Days</option></select>' +
              '<button class="sx-btn sx-btn-primary" type="submit">⚡ Run AI Lead Qualification</button></form>' +
            '<div id="lg-out" class="sx-card"><p style="color:var(--titanium);font-size:.84rem">Submit the form to see instant AI lead score, category &amp; sales owner routing.</p></div>' +
          '</div>';
        document.getElementById('lg-frm').addEventListener('submit', function (e) {
          e.preventDefault();
          var fd = new FormData(e.target);
          var score = 55 + (fd.get('budget') === 'high' ? 30 : (fd.get('budget') === 'mid' ? 18 : 5)) + (fd.get('urgency') === 'now' ? 13 : 5);
          var tier = score >= 85 ? '🔥 HOT ENTERPRISE LEAD' : (score >= 70 ? '⚡ WARM QUALIFIED' : '🧊 NURTURE');
          var rep = score >= 85 ? 'Senior Solutions Architect (Adnan)' : 'Sales Consultant (Ayesha)';
          document.getElementById('lg-out').innerHTML =
            '<span class="sx-tag ok">[Simulated AI Classification]</span>' +
            '<h3 style="margin:10px 0 4px">' + esc(fd.get('name')) + ' — Score: ' + score + '/100</h3>' +
            '<div style="color:var(--cyan);font-weight:800;margin-bottom:8px">' + tier + '</div>' +
            '<p style="font-size:.82rem;color:var(--titanium)"><b>Category:</b> ' + esc(fd.get('industry')) + '<br><b>Assigned Owner:</b> ' + rep + '<br><b>Auto Action:</b> Scope Proposal drafted + 10-Min Demo Call link queued.</p>';
        });
      } else if (active === 'sales') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>AI Product Sales Assistant</h2><small>Select a solution &amp; get instant ROI recommendations (Simulated)</small></div></div>' +
          '<div class="sx-grid3">' +
            [['24/7 WhatsApp AI Bot', 'Replies in 2s in English/Urdu + Voice Notes. Cuts missed leads by 80%.', 'PKR 85k–140k'],
             ['Multi-Branch Retail POS & ERP', 'Unifies inventory, billing & accounts with 0 per-user fees.', 'PKR 150k–280k'],
             ['School ERP + Parents Bot', 'Admissions, fee vouchers & automated WhatsApp fee alerts.', 'PKR 120k–220k']].map(function (p) {
              return '<div class="sx-card"><h3>' + p[0] + '</h3><p style="font-size:.8rem;color:var(--titanium)">' + p[1] + '</p><b style="color:var(--cyan)">' + p[2] + '</b><div style="margin-top:10px"><button class="sx-btn sx-btn-primary sx-btn-sm" onclick="SXDemo.openInquiry(\'' + p[0] + '\')">Simulate Purchase / Quote</button></div></div>';
            }).join('') +
          '</div>';
      } else if (active === 'email') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>AI Business Email Assistant</h2><small>Generate executive sales, follow-up, or proposal emails in 1 click (Simulated)</small></div></div>' +
          '<div class="sx-grid2">' +
            '<form id="em-frm" class="sx-card" style="display:grid;gap:10px">' +
              '<input class="sx-input" name="to" required value="Sarah Ahmed (CEO, Glow Studio)" placeholder="Recipient">' +
              '<select class="sx-select" name="purpose"><option>Project Proposal Follow-Up</option><option>10-Min Live Demo Invitation</option><option>Cold B2B Outreach</option></select>' +
              '<select class="sx-select" name="tone"><option>Executive &amp; Warm</option><option>Direct &amp; Concise</option></select>' +
              '<textarea class="sx-textarea" name="info" rows="2">24/7 WhatsApp Appointment Bot delivered in 2 weeks with fixed price</textarea>' +
              '<button class="sx-btn sx-btn-primary" type="submit">✨ Generate Sample Email</button></form>' +
            '<div class="sx-card"><h3>Generated Email Preview</h3><pre id="em-out" style="white-space:pre-wrap;font-family:var(--font);font-size:.82rem;color:var(--titanium);margin:0">Fill the inputs on the left and click Generate.</pre></div>' +
          '</div>';
        document.getElementById('em-frm').addEventListener('submit', function (e) {
          e.preventDefault();
          var fd = new FormData(e.target);
          document.getElementById('em-out').textContent =
            '[Simulated AI Email — ' + fd.get('tone') + ']\n\nSubject: ' + fd.get('purpose') + ' — SoftNexa Solutions\n\nHi ' + fd.get('to') + ',\n\nHope you are having a great week! Following up regarding: ' + fd.get('info') + '.\n\nWe have prepared a live interactive prototype so you can see the exact workflow in under 10 minutes. Reply with a convenient time or message us directly on WhatsApp (+92 335 5556290).\n\nBest regards,\nSoftNexa Solutions Engineering Team';
        });
      } else if (active === 'workflow') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Visual AI Workflow Builder</h2><small>Drag any node to rearrange, then click Run Workflow to watch live execution logs!</small></div>' +
            '<button class="sx-btn sx-btn-cyan sx-btn-sm" id="wf-run">▶ Run Workflow Simulation</button></div>' +
          '<div class="sx-wf-canvas" id="wf-canvas">' +
            '<div class="sx-wf-node" data-wfn="0" style="left:16px;top:36px"><b>1. ⚡ Trigger</b><br><small style="color:var(--titanium)">New Meta Ad Lead</small></div>' +
            '<div class="sx-wf-node" data-wfn="1" style="left:210px;top:36px"><b>2. 📋 Form Submit</b><br><small style="color:var(--titanium)">Extract Phone + Need</small></div>' +
            '<div class="sx-wf-node" data-wfn="2" style="left:404px;top:36px"><b>3. 🤖 AI Processing</b><br><small style="color:var(--titanium)">Gemini Score + Scope</small></div>' +
            '<div class="sx-wf-node" data-wfn="3" style="left:110px;top:175px"><b>4. 🔀 Condition</b><br><small style="color:var(--titanium)">Score ≥ 80 (HOT)</small></div>' +
            '<div class="sx-wf-node" data-wfn="4" style="left:310px;top:175px"><b>5. 🗄️ Database + Mail</b><br><small style="color:var(--titanium)">CRM + Owner Alert</small></div>' +
          '</div>' +
          '<div class="sx-card" style="margin-top:12px"><h3>Execution Logs</h3><div id="wf-logs" style="font-family:var(--mono);font-size:.76rem;color:var(--mint)">Ready. Click "▶ Run Workflow Simulation" above.</div></div>';

        // Make nodes draggable
        el.querySelectorAll('.sx-wf-node').forEach(function (node) {
          node.addEventListener('mousedown', function (e) {
            var startX = e.clientX - node.offsetLeft, startY = e.clientY - node.offsetTop;
            function onMove(ev) { node.style.left = Math.max(0, ev.clientX - startX) + 'px'; node.style.top = Math.max(0, ev.clientY - startY) + 'px'; }
            function onUp() { document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); }
            document.addEventListener('mousemove', onMove);
            document.addEventListener('mouseup', onUp);
          });
        });
        document.getElementById('wf-run').addEventListener('click', function () {
          var steps = [
            '00:00.1 [TRIGGER] Meta Click-to-WhatsApp Ad lead received (+92 316 8421829)',
            '00:00.4 [FORM] Parsed intent: "Multi-Branch Retail POS + Live Demo"',
            '00:00.9 [AI CORE] Gemini classified lead score = 92/100 (HOT BUYER)',
            '00:01.2 [CONDITION] Branch TRUE (Score >= 80) -> Fast-Track Proposal',
            '00:01.6 [DB + NOTIFY] Saved to CRM + Proposal drafted + Owner notified ✅'
          ];
          var logBox = document.getElementById('wf-logs');
          logBox.innerHTML = '';
          var nodes = el.querySelectorAll('.sx-wf-node');
          nodes.forEach(function (n) { n.classList.remove('active-run'); });
          steps.forEach(function (txt, idx) {
            setTimeout(function () {
              if (nodes[idx]) nodes[idx].classList.add('active-run');
              logBox.innerHTML += '<div>' + esc(txt) + '</div>';
            }, idx * 450);
          });
        });
      } else if (active === 'whatsapp') {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>WhatsApp Automation Simulator</h2><small>Simulated WhatsApp interface (does not send real WhatsApp messages)</small></div><span class="sx-tag warn">Simulated Preview</span></div>' +
          '<div class="sx-card" style="max-width:540px;margin:0 auto;background:#0B141A;border-color:rgba(37,211,102,.35)">' +
            '<div style="padding-bottom:10px;border-bottom:1px solid rgba(255,255,255,.1);display:flex;justify-content:space-between;align-items:center"><b>🤖 SoftNexa AI Bot (Simulated)</b><span class="sx-tag ok">Online</span></div>' +
            '<div style="height:260px;overflow-y:auto;padding:12px 0;display:flex;flex-direction:column;gap:8px">' +
              waMsgs.map(function (m) {
                var isOut = m.r === 'out';
                return '<div style="align-self:' + (isOut ? 'flex-end' : 'flex-start') + ';max-width:82%;padding:9px 12px;border-radius:12px;font-size:.82rem;background:' + (isOut ? '#005C4B' : '#202C33') + '">' + esc(m.t) + '</div>';
              }).join('') +
            '</div>' +
            '<form id="wa-sim-f" class="sx-row"><input class="sx-input" style="flex:1" id="wa-sim-i" required placeholder="Type a simulated customer message (e.g. Price kitna hai?)"><button class="sx-btn sx-btn-wa sx-btn-sm" type="submit">Send</button></form>' +
          '</div>';
        document.getElementById('wa-sim-f').addEventListener('submit', function (e) {
          e.preventDefault();
          var v = document.getElementById('wa-sim-i').value.trim();
          if (!v) return;
          waMsgs.push({ r: 'in', t: v });
          waMsgs.push({ r: 'out', t: '[Simulated AI Reply] Shukriya! Hum 100% Fixed-Price Milestones par 2–3 weeks mein deliver karte hain. Aap ka Free 48-Hour Scope Blueprint + Live Demo book karne ke liye WhatsApp +92 335 5556290 par connect karein! 🚀' });
          renderMod(el);
        });
      } else if (active === 'docs') {
        var sampleDocs = {
          invoice: { title: 'Supplier Invoice #INV-8842.pdf', fields: { Vendor: 'Karachi Steel Corp', InvoiceNo: 'INV-8842', Total: 'PKR 485,000', Tax18: 'PKR 87,300', DueDate: '2026-12-31', ERPStatus: 'Matched to PO-441 ✅' } },
          lab: { title: 'Patient Lab Report #LAB-310.pdf', fields: { Patient: 'Zainab Tariq', Test: 'Complete Blood Count (CBC)', Hb: '13.2 g/dL (Normal)', Doctor: 'Dr. Sana Malik', Alert: 'Auto-synced to Clinic EHR ✅' } },
          contract: { title: 'DHA Property Lease Agreement.pdf', fields: { Tenant: 'Apex Trading Pvt Ltd', Property: 'Clifton Block 4 Office', Rent: 'PKR 320,000 / mo', Term: '24 Months', RenewalAlert: 'Set 60 days prior ✅' } }
        };
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>AI Document OCR &amp; Field Extractor</h2><small>Click any supplied demo document to extract structured ERP fields instantly</small></div></div>' +
          '<div class="sx-tabs">' +
            '<button class="sx-tab active" data-doc="invoice">🧾 Supplier Invoice</button>' +
            '<button class="sx-tab" data-doc="lab">🩺 Medical Lab Report</button>' +
            '<button class="sx-tab" data-doc="contract">🏢 Real Estate Contract</button>' +
          '</div><div id="doc-out" class="sx-card"></div>';
        function showDoc(k) {
          var d = sampleDocs[k];
          document.getElementById('doc-out').innerHTML = '<span class="sx-tag ok">[Simulated OCR Extraction] ' + esc(d.title) + '</span><div class="sx-grid2" style="margin-top:12px">' +
            Object.keys(d.fields).map(function (fk) { return '<div style="padding:10px;border-radius:10px;background:rgba(255,255,255,.04)"><small style="color:var(--titanium)">' + fk + '</small><div style="font-weight:700;color:var(--cyan)">' + esc(d.fields[fk]) + '</div></div>'; }).join('') +
          '</div>';
        }
        showDoc('invoice');
        el.querySelectorAll('[data-doc]').forEach(function (b) {
          b.addEventListener('click', function () {
            el.querySelectorAll('[data-doc]').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active');
            showDoc(b.getAttribute('data-doc'));
          });
        });
      } else {
        el.innerHTML =
          '<div class="sx-panel-head"><div><h2>Browser Voice AI Interface</h2><small>Uses your browser Speech Recognition &amp; Speech Synthesis where supported</small></div></div>' +
          '<div class="sx-card" style="text-align:center;padding:30px">' +
            '<div style="font-size:2.4rem;margin-bottom:10px">🎙️</div>' +
            '<p id="v-status" style="color:var(--titanium)">Click the button below to test voice interaction (or hear a spoken AI demo reply).</p>' +
            '<div class="sx-row" style="justify-content:center;margin-top:12px">' +
              '<button class="sx-btn sx-btn-primary" id="v-listen">🎙️ Start Voice Input</button>' +
              '<button class="sx-btn sx-btn-cyan" id="v-speak">🔊 Play AI Voice Greeting</button>' +
            '</div>' +
          '</div>';
        document.getElementById('v-speak').addEventListener('click', function () {
          var txt = 'Welcome to SoftNexa Solutions! We build custom software, ERPs, and 24/7 AI WhatsApp agents in 2 to 3 weeks.';
          if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            window.speechSynthesis.speak(new SpeechSynthesisUtterance(txt));
            document.getElementById('v-status').textContent = '🔊 Speaking: "' + txt + '"';
          } else {
            document.getElementById('v-status').textContent = 'Browser speech synthesis unavailable — text: ' + txt;
          }
        });
        document.getElementById('v-listen').addEventListener('click', function () {
          var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
          if (!SR) { document.getElementById('v-status').textContent = 'SpeechRecognition is supported in Chrome/Edge desktop. Click "Play AI Voice Greeting" to test audio output!'; return; }
          var rec = new SR();
          rec.lang = 'en-US';
          document.getElementById('v-status').textContent = '🎧 Listening... speak now!';
          rec.onresult = function (ev) {
            var said = ev.results[0][0].transcript;
            document.getElementById('v-status').textContent = 'You said: "' + said + '" → [Simulated AI] Ready to scope this for your business in 48 hours!';
          };
          rec.start();
        });
      }
    }

    function render() {
      root.innerHTML =
        '<div class="sx-shell">' +
          '<aside class="sx-sidebar"><div class="sx-side-title">AI Automation Lab</div>' +
            mods.map(function (m) { return '<button class="sx-side-btn ' + (active === m[0] ? 'active' : '') + '" data-aim="' + m[0] + '">' + m[1] + '</button>'; }).join('') +
            '<div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--line)"><button class="sx-btn sx-btn-primary sx-btn-sm" style="width:100%" onclick="SXDemo.openInquiry(\'AI Automation & WhatsApp Bot\')">🤖 Build AI Automation</button></div>' +
          '</aside>' +
          '<section class="sx-panel" id="sx-ai-view"></section>' +
        '</div>';
      root.querySelectorAll('[data-aim]').forEach(function (b) { b.addEventListener('click', function () { active = b.getAttribute('data-aim'); render(); }); });
      renderMod(document.getElementById('sx-ai-view'));
    }
    render();
  }

  /* ==================== 05. 3D SMARTPHONE SIMULATOR ==================== */
  function initMobile() {
    var root = document.getElementById('sx-root');
    var apps = [
      ['shop', '🛍️ Shopping App'],
      ['food', '🍔 Food Delivery'],
      ['ride', '🚗 Ride Booking'],
      ['edu', '🎓 Education App'],
      ['biz', '📊 Business ERP'],
      ['health', '🩺 Healthcare App'],
      ['support', '💬 Customer Service']
    ];
    var active = 'shop';
    var os = 'iphone';
    var tilt3d = true;
    var cartCount = 2;
    var rideStatus = 'Ready to Book';

    function appScreen() {
      var heroMap = {
        shop: ['/assets/services/ecommerce.jpg', 'SoftNexa Luxury Shop', 'Flash Sale · Free Express Delivery'],
        food: ['/assets/industries/restaurants-and-f-and-b.jpg', 'BiteNow Direct', '0% Commission · Live Kitchen'],
        ride: ['/assets/industries/logistics-and-transport.jpg', 'SwiftRide AC', 'Verified Drivers · Live GPS'],
        edu: ['/assets/industries/education.jpg', 'SmartCampus App', 'Attendance · Fee Alerts · Results'],
        biz: ['/assets/services/data-dashboards.jpg', 'CEO Mobile ERP', 'Live Sales & Instant Approvals'],
        health: ['/assets/industries/healthcare.jpg', 'MediFlow Clinic', '1-Tap Appointments · EHR'],
        support: ['/assets/services/ai-automation.jpg', 'SoftNexa AI Desk', '24/7 Instant AI Resolution']
      };
      var hm = heroMap[active] || heroMap.shop;
      var status = '<div class="sx-phone-status"><span>9:41</span><span>' + (os === 'iphone' ? '5G · 🔋 98%' : 'LTE · 🔋 96%') + '</span></div>';
      var hero = '<div class="sx-phone-hero" style="background-image:url(\'' + hm[0] + '\')"><div><b style="font-size:.9rem;display:block;color:#fff">' + hm[1] + '</b><small style="font-size:.66rem;color:#93C5FD">' + hm[2] + '</small></div></div>';
      var tabs = '<div class="sx-phone-tabs"><span class="on">🏠<br>Home</span><span>🔍<br>Explore</span><span>⚡<br>Live</span><span>👤<br>Profile</span></div>';
      var body = '';
      if (active === 'shop') {
        body = '<div style="display:flex;justify-content:space-between;align-items:center"><b>Featured Deals</b><span class="sx-tag ok">🛒 ' + cartCount + '</span></div>' +
          '<div class="sx-card" style="padding:11px"><b>Titanium Smart Watch Pro</b><div style="color:var(--cyan);font-weight:700;font-size:.84rem">PKR 14,500 · ⭐ 4.9</div><button class="sx-btn sx-btn-primary sx-btn-sm" style="margin-top:7px;width:100%" id="m-add">+ Add to Cart</button></div>' +
          '<div class="sx-card" style="padding:11px"><b>ANC Wireless Earbuds</b><div style="color:var(--cyan);font-weight:700;font-size:.84rem">PKR 8,900 · ⭐ 4.8</div><button class="sx-btn sx-btn-wa sx-btn-sm" style="margin-top:7px;width:100%" onclick="SXDemo.toast(\'Checkout simulated in Flutter App!\')">1-Tap Express Checkout</button></div>';
      } else if (active === 'food') {
        body = '<div class="sx-card" style="padding:11px"><b>Smoky Chicken Karahi</b><small style="color:var(--titanium);display:block">25 mins · ⭐ 4.9 · 0% Commission</small><button class="sx-btn sx-btn-wa sx-btn-sm" style="margin-top:8px;width:100%" onclick="SXDemo.toast(\'🍽️ Order sent to Kitchen + Live Rider Tracking!\')">Order Now · PKR 2,450</button></div>' +
          '<div class="sx-card" style="padding:11px"><b>Live Rider ETA</b><div style="color:var(--mint);font-weight:700;font-size:.82rem">🛵 12 mins away (DHA Phase 6)</div></div>';
      } else if (active === 'ride') {
        body = '<div class="sx-card" style="padding:11px"><small style="color:var(--titanium)">Pickup: Clifton Block 4 → Drop: Shahrah-e-Faisal</small><div style="color:var(--cyan);font-weight:800;margin:8px 0">AC Car · PKR 680 · 4 mins</div><div class="sx-tag ok" style="margin-bottom:8px">' + rideStatus + '</div><button class="sx-btn sx-btn-primary sx-btn-sm" style="width:100%" id="m-ride">Book AC Ride Now</button></div>';
      } else if (active === 'edu') {
        body = '<div class="sx-card" style="padding:11px"><b>Attendance: 96%</b><div style="color:var(--mint);font-size:.78rem">Fee Voucher: Paid ✅</div></div>' +
          '<div class="sx-card" style="padding:11px"><b>Next Live Class</b><div style="font-size:.8rem;color:var(--titanium)">AI &amp; Python Lab · 11:30 AM</div><button class="sx-btn sx-btn-cyan sx-btn-sm" style="margin-top:8px;width:100%" onclick="SXDemo.toast(\'Joined virtual classroom (Demo)!\')">Join Class</button></div>';
      } else if (active === 'biz') {
        body = '<div class="sx-kpi" style="padding:10px"><small>Today Revenue</small><b style="font-size:1.15rem;color:var(--mint)">PKR 342,500</b></div>' +
          '<div class="sx-card" style="padding:11px"><b>Pending Approvals (2)</b><button class="sx-btn sx-btn-primary sx-btn-sm" style="margin-top:8px;width:100%" onclick="SXDemo.toast(\'✅ Purchase Order #PO-882 approved!\')">Approve PO #882</button></div>';
      } else if (active === 'health') {
        body = '<div class="sx-card" style="padding:11px"><b>Dr. Sana Malik (Dental)</b><small style="color:var(--titanium);display:block">Next Slot: Today 4:30 PM · ⭐ 4.9</small><button class="sx-btn sx-btn-primary sx-btn-sm" style="margin-top:8px;width:100%" onclick="SXDemo.toast(\'🩺 Appointment booked + WhatsApp reminder set!\')">Book Appointment</button></div>';
      } else {
        body = '<div class="sx-card" style="padding:11px"><b>Ticket #TK-2094</b><div style="font-size:.78rem;color:var(--mint)">AI Resolved in 8 seconds ✅</div><button class="sx-btn sx-btn-ghost sx-btn-sm" style="margin-top:8px;width:100%" onclick="SXDemo.toast(\'Live agent chat opened!\')">Start New Ticket</button></div>';
      }
      return status + hero + body + tabs;
    }

    function render() {
      root.innerHTML =
        '<div class="sx-panel">' +
          '<div class="sx-panel-head"><div><h2>Interactive 3D Smartphone Simulator</h2><small>Operate 7 native Flutter iOS &amp; Android app prototypes directly inside the 3D device</small></div>' +
            '<div class="sx-row">' +
              '<button class="sx-btn sx-btn-sm ' + (os === 'iphone' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-os="iphone">🍎 iPhone Frame</button>' +
              '<button class="sx-btn sx-btn-sm ' + (os === 'android' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-os="android">🤖 Android Frame</button>' +
              '<button class="sx-btn sx-btn-sm sx-btn-ghost" id="m-tilt">' + (tilt3d ? '3D Tilt: ON' : '3D Tilt: OFF') + '</button>' +
              '<button class="sx-btn sx-btn-cyan sx-btn-sm" onclick="SXDemo.openInquiry(\'Mobile App (iOS & Android)\')">Develop Mobile App</button>' +
            '</div></div>' +
          '<div class="sx-phone-stage">' +
            '<div class="sx-sidebar" style="position:static">' +
              '<div class="sx-side-title">7 Mobile Apps</div>' +
              apps.map(function (a) { return '<button class="sx-side-btn ' + (active === a[0] ? 'active' : '') + '" data-mapp="' + a[0] + '">' + a[1] + '</button>'; }).join('') +
            '</div>' +
            '<div class="sx-phone-wrap">' +
              '<div class="sx-phone ' + (os === 'android' ? 'android' : '') + '" style="' + (tilt3d ? 'transform:rotateY(-8deg) rotateX(4deg)' : '') + '">' +
                '<div class="sx-phone-notch"></div>' +
                '<div class="sx-phone-screen">' + appScreen() + '</div>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</div>';

      root.querySelectorAll('[data-mapp]').forEach(function (b) { b.addEventListener('click', function () { active = b.getAttribute('data-mapp'); render(); }); });
      root.querySelectorAll('[data-os]').forEach(function (b) { b.addEventListener('click', function () { os = b.getAttribute('data-os'); render(); }); });
      document.getElementById('m-tilt').addEventListener('click', function () { tilt3d = !tilt3d; render(); });
      var ma = document.getElementById('m-add'); if (ma) ma.addEventListener('click', function () { cartCount++; SXDemo.toast('🛒 Added to mobile cart!'); render(); });
      var mr = document.getElementById('m-ride'); if (mr) mr.addEventListener('click', function () { rideStatus = 'Driver Assigned: Toyota Corolla (3m away) ✅'; SXDemo.toast('🚗 Ride confirmed!'); render(); });
    }
    render();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var app = document.body.getAttribute('data-app');
    if (app === 'ai-automation') initAI();
    if (app === 'mobile-apps') initMobile();
  });
})();
