/* ============================================================
   SoftNexa Live Demos 02 & 03:
   - /live-demos/websites/  (8 Interactive Mini-Sites + Device Switcher)
   - /live-demos/ecommerce/ (Dual Customer Store + Admin Ecosystem)
   ============================================================ */
(function () {
  'use strict';
  var esc = function (s) { return SXDemo.esc(s); };
  var pkr = function (n) { return SXDemo.fmtPKR(n); };

  /* ==================== 02. WEBSITES STUDIO (REAL BRANDED MINI-SITES) ==================== */
  function initWebsites() {
    var root = document.getElementById('sx-root');
    var sites = [
      ['schoolerp', '🏫 School ERP Portal'],
      ['restaurant', '🍽️ Restaurant Bistro'],
      ['realestate', '🏢 Real Estate Portal'],
      ['booking', '💅 Salon & Clinic'],
      ['corporate', '🏛️ Corporate Enterprise'],
      ['education', '🎓 Academy & Courses'],
      ['portfolio', '✨ Agency Portfolio'],
      ['landing', '🚀 SaaS Landing'],
      ['webapp', '⚡ Cloud Web App']
    ];
    var active = 'schoolerp';
    var viewport = '100%';
    var isFull = false;
    var customBrand = '';
    var reFilter = 'All';
    var reDown = 25;
    var restCat = 'All';
    var restCart = [];
    var restOrderStep = '';
    var bookSlot = '02:30 PM';
    var bookConfirmed = '';
    var portFilter = 'All';
    var schStudents = [
      { id: 1, name: 'Hamza Raza', cls: 'Grade 9-A', att: 'Present', fee: 'Paid', amt: 12500 },
      { id: 2, name: 'Fatima Noor', cls: 'Grade 10-B', att: 'Present', fee: 'Pending', amt: 14000 },
      { id: 3, name: 'Bilal Ahmed', cls: 'Grade 8-A', att: 'Absent', fee: 'Pending', amt: 11500 }
    ];

    function bName(def) { return customBrand.trim() !== '' ? customBrand.trim() : def; }

    function renderSiteBody() {
      if (active === 'schoolerp') {
        var bn = bName('Beacon Smart Academy');
        var paidCount = schStudents.filter(function (s) { return s.fee === 'Paid'; }).length;
        var presCount = schStudents.filter(function (s) { return s.att === 'Present'; }).length;
        var pct = Math.round((presCount / Math.max(1, schStudents.length)) * 100);
        return '<div class="ms-site ms-light">' +
          '<div class="ms-nav"><span class="ms-brand" style="color:#4338CA">🏫 ' + esc(bn) + '</span><div class="ms-links"><span>Dashboard</span><span>Admissions</span><span>Fee Challans</span><span>Parents App</span></div><span class="sx-tag ok" style="background:#DCFCE7;color:#15803D;border-color:#86EFAC">WhatsApp Sync ON</span></div>' +
          '<div class="ms-hero" style="background-image:url(\'/assets/industries/education.jpg\')">' +
            '<span class="sx-tag" style="background:rgba(79,70,229,.85);color:#fff;border:0">CAMPUS MANAGEMENT PORTAL · 2026</span>' +
            '<h2>' + esc(bn) + ' — Zero Paperwork Campus ERP</h2>' +
            '<p>Automated attendance, instant fee challans, parent WhatsApp alerts &amp; 1-click report cards.</p>' +
          '</div>' +
          '<div class="ms-body">' +
            '<div class="sx-grid3">' +
              '<div class="ms-card"><small class="ms-mut" style="font-weight:700;font-size:.7rem;text-transform:uppercase">Total Students</small><div style="font-family:var(--disp);font-size:1.4rem;font-weight:800;color:#4338CA">' + schStudents.length + '</div></div>' +
              '<div class="ms-card"><small class="ms-mut" style="font-weight:700;font-size:.7rem;text-transform:uppercase">Today Attendance</small><div style="font-family:var(--disp);font-size:1.4rem;font-weight:800;color:#059669">' + pct + '%</div><div style="height:6px;border-radius:99px;background:#E2E8F0;margin-top:6px;overflow:hidden"><div style="height:100%;width:' + pct + '%;background:#10B981"></div></div></div>' +
              '<div class="ms-card"><small class="ms-mut" style="font-weight:700;font-size:.7rem;text-transform:uppercase">Fees Collected</small><div style="font-family:var(--disp);font-size:1.4rem;font-weight:800;color:#0284C7">' + paidCount + ' / ' + schStudents.length + '</div></div>' +
            '</div>' +
            '<div class="sx-grid2">' +
              '<div class="ms-card" style="display:grid;gap:8px"><b style="font-size:.92rem">Live Attendance &amp; Fee Challans</b>' +
                schStudents.map(function (s) {
                  return '<div style="padding:10px;border-radius:10px;background:#F8FAFC;border:1px solid #E2E8F0;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;font-size:.8rem">' +
                    '<div><b>' + esc(s.name) + '</b><div class="ms-mut" style="font-size:.72rem">' + esc(s.cls) + ' · ' + pkr(s.amt) + '</div></div>' +
                    '<div style="display:flex;gap:6px;flex-wrap:wrap">' +
                      '<button style="padding:4px 9px;border-radius:99px;border:0;font-size:.72rem;font-weight:700;cursor:pointer;background:' + (s.att === 'Present' ? '#DCFCE7;color:#15803D' : '#FFE4E6;color:#BE123C') + '" data-ws-att="' + s.id + '">' + s.att + '</button>' +
                      '<button class="sx-btn sx-btn-sm ' + (s.fee === 'Paid' ? 'sx-btn-ghost' : 'sx-btn-wa') + '" style="' + (s.fee === 'Paid' ? 'background:#E2E8F0;color:#334155' : '') + '" data-ws-fee="' + s.id + '">' + (s.fee === 'Paid' ? '✅ Paid' : '📲 Pay + WA Alert') + '</button>' +
                    '</div></div>';
                }).join('') +
              '</div>' +
              '<form id="ws-sch-add" class="ms-card" style="display:grid;gap:9px;align-content:start"><b style="font-size:.92rem">Online Admission &amp; Voucher</b>' +
                '<input class="ms-inp" name="name" required placeholder="Student Full Name">' +
                '<input class="ms-inp" name="cls" required placeholder="Class (e.g. Grade 7-A)" value="Grade 7-A">' +
                '<input class="ms-inp" name="amt" type="number" value="12500" required>' +
                '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Admit Student &amp; Send Challan</button>' +
              '</form>' +
            '</div>' +
          '</div></div>';
      }
      if (active === 'restaurant') {
        var rbn = bName('Saffron Grill & Bistro');
        var menu = [
          { id: 1, name: 'Smoky Peshawari Karahi', cat: 'Desi', rate: '4.9', price: 2450 },
          { id: 2, name: 'Royal Mutton Biryani', cat: 'Desi', rate: '4.8', price: 1150 },
          { id: 3, name: 'Truffle Smash Burger', cat: 'Fast Food', rate: '4.9', price: 1350 },
          { id: 4, name: 'Mint Margarita Pitcher', cat: 'Drinks', rate: '4.7', price: 750 }
        ].filter(function (m) { return restCat === 'All' || m.cat === restCat; });
        var tot = restCart.reduce(function (a, b) { return a + b.price; }, 0);
        return '<div class="ms-site ms-bistro">' +
          '<div class="ms-nav"><span class="ms-brand" style="color:#F59E0B">🍽️ ' + esc(rbn) + '</span><div class="ms-links"><span>Menu</span><span>Branches</span><span>Table Booking</span></div><span class="sx-tag warn">0% App Commission</span></div>' +
          '<div class="ms-hero" style="background-image:url(\'/assets/industries/restaurants-and-f-and-b.jpg\')">' +
            '<span class="sx-tag warn">DIRECT ONLINE ORDERING · LIVE KITCHEN</span>' +
            '<h2>' + esc(rbn) + ' — Fresh to Your Door in 30 Mins</h2>' +
            '<p>Order directly from our kitchen with instant WhatsApp status updates and loyalty rewards.</p>' +
          '</div>' +
          '<div class="ms-body">' +
            '<div class="sx-tabs" style="margin:0">' + ['All', 'Desi', 'Fast Food', 'Drinks'].map(function (c) {
              return '<button class="sx-tab ' + (restCat === c ? 'active' : '') + '" data-rcat="' + c + '">' + c + '</button>';
            }).join('') + '</div>' +
            '<div class="sx-grid2">' +
              '<div style="display:grid;gap:8px">' +
                menu.map(function (m) {
                  return '<div class="ms-card" style="display:flex;justify-content:space-between;align-items:center;gap:10px">' +
                    '<div><b>' + m.name + '</b><div class="ms-mut" style="font-size:.74rem">⭐ ' + m.rate + ' · ' + m.cat + '</div><b style="color:#F59E0B;font-size:.86rem">' + pkr(m.price) + '</b></div>' +
                    '<button class="sx-btn sx-btn-primary sx-btn-sm" style="background:linear-gradient(120deg,#D97706,#F59E0B);color:#120E0B" data-radd="' + m.id + '">+ Add</button></div>';
                }).join('') +
              '</div>' +
              '<div class="ms-card" style="display:grid;gap:8px;align-content:start"><b style="color:#F59E0B">🛒 Your Order (' + restCart.length + ' items)</b>' +
                (restCart.length ? restCart.map(function (x) { return '<div style="display:flex;justify-content:space-between;font-size:.8rem;padding:4px 0;border-bottom:1px solid rgba(255,255,255,.08)"><span>' + x.name + '</span><b>' + pkr(x.price) + '</b></div>'; }).join('') : '<p class="ms-mut" style="font-size:.8rem;margin:0">Tap + Add on any dish to test live ordering.</p>') +
                '<div style="font-weight:800;font-size:1rem;color:#F59E0B">Total: ' + pkr(tot) + '</div>' +
                '<button class="sx-btn sx-btn-wa sx-btn-sm" id="r-order" ' + (restCart.length ? '' : 'disabled') + '>🔥 Send to Live Kitchen</button>' +
                (restOrderStep ? '<div style="padding:9px;border-radius:8px;background:rgba(16,185,129,.16);border:1px solid rgba(16,185,129,.4);font-size:.78rem;color:#6EE7B7">' + restOrderStep + '</div>' : '') +
              '</div>' +
            '</div>' +
          '</div></div>';
      }
      if (active === 'realestate') {
        var pbn = bName('Emaar & DHA Prime Realty');
        var props = [
          { title: 'DHA Phase 8 Corner Villa', loc: 'Karachi', price: 115000000, label: 'PKR 11.5 Cr', beds: '5 Bed · 500 SqYd' },
          { title: 'Dubai Marina 2BR Residence', loc: 'Dubai', price: 158000000, label: 'AED 2.1M', beds: '2 Bed · Sea View' },
          { title: 'Clifton Executive Tower Floor', loc: 'Karachi', price: 82000000, label: 'PKR 8.2 Cr', beds: '4,200 SqFt · Commercial' }
        ].filter(function (p) { return reFilter === 'All' || p.loc === reFilter; });
        var samplePrice = 45000000;
        var monthly = Math.round((samplePrice * (1 - reDown / 100)) / 36);
        return '<div class="ms-site ms-light">' +
          '<div class="ms-nav"><span class="ms-brand" style="color:#047857">🏢 ' + esc(pbn) + '</span><div class="ms-links"><span>Buy</span><span>Off-Plan</span><span>Installments</span></div>' +
            '<div class="sx-tabs" style="margin:0">' + ['All', 'Karachi', 'Dubai'].map(function (c) { return '<button class="sx-tab ' + (reFilter === c ? 'active' : '') + '" style="padding:4px 10px;font-size:.72rem" data-ref="' + c + '">' + c + '</button>'; }).join('') + '</div></div>' +
          '<div class="ms-hero" style="background-image:url(\'/assets/industries/construction-and-real-estate.jpg\')">' +
            '<span class="sx-tag ok">VERIFIED LUXURY LISTINGS</span><h2>' + esc(pbn) + ' — Luxury Residences &amp; Commercials</h2><p>Filter verified properties, calculate 36-month payment plans &amp; book private site visits.</p></div>' +
          '<div class="ms-body">' +
            '<div class="sx-grid3">' +
              props.map(function (p) {
                return '<div class="ms-card"><span class="sx-tag ok" style="background:#ECFDF5;color:#047857;border-color:#A7F3D0">' + p.loc + '</span><h3 style="margin:8px 0 4px;font-size:.94rem">' + p.title + '</h3><div class="ms-mut" style="font-size:.76rem">' + p.beds + '</div><div style="font-weight:800;color:#047857;margin:6px 0">' + p.label + '</div><button class="sx-btn sx-btn-primary sx-btn-sm" style="background:#047857;width:100%" onclick="SXDemo.toast(\'📩 Floorplan & site visit booked for ' + p.title + '!\')">Book Viewing</button></div>';
              }).join('') +
            '</div>' +
            '<div class="ms-card" style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap">' +
              '<div style="flex:1;min-width:200px"><b>Live 36-Month Installment Calculator (PKR 4.5 Cr Unit)</b><div class="ms-mut" style="font-size:.78rem">Down Payment: <b>' + reDown + '%</b></div><input type="range" id="re-down" min="10" max="50" step="5" value="' + reDown + '" style="width:100%"></div>' +
              '<div style="text-align:right"><small class="ms-mut">Est. Monthly Installment</small><div style="font-family:var(--disp);font-size:1.3rem;font-weight:800;color:#047857">' + pkr(monthly) + ' / mo</div></div>' +
            '</div>' +
          '</div></div>';
      }
      if (active === 'booking') {
        var sbn = bName('Aurelia Salon & Aesthetic Clinic');
        return '<div class="ms-site ms-rose">' +
          '<div class="ms-nav"><span class="ms-brand" style="color:#BE185D">💅 ' + esc(sbn) + '</span><div class="ms-links"><span>Treatments</span><span>Specialists</span><span>Reviews 4.9★</span></div></div>' +
          '<div class="ms-hero" style="background-image:url(\'/assets/industries/healthcare.jpg\')">' +
            '<span class="sx-tag" style="background:#BE185D;color:#fff;border:0">70% FEWER NO-SHOWS · WHATSAPP REMINDERS</span>' +
            '<h2>' + esc(sbn) + ' — Instant Online Booking</h2><p>Pick your treatment &amp; time slot to get an instant digital booking pass.</p></div>' +
          '<div class="ms-body">' +
            '<form id="bk-frm" class="ms-card" style="display:grid;gap:11px;max-width:560px;margin:0 auto;width:100%">' +
              '<select class="ms-inp" name="svc"><option>Signature Bridal Glow &amp; Makeup (PKR 35,000)</option><option>HydraFacial MD + Skin Analysis (PKR 8,500)</option><option>Dental Whitening Consultation (PKR 12,000)</option></select>' +
              '<div><small class="ms-mut" style="font-weight:700;display:block;margin-bottom:6px">Choose Available Slot:</small><div style="display:flex;gap:8px;flex-wrap:wrap">' +
                ['11:00 AM', '01:00 PM', '02:30 PM', '05:00 PM', '07:30 PM'].map(function (sl) {
                  return '<button type="button" class="ms-slot ' + (bookSlot === sl ? 'on' : '') + '" data-bslot="' + sl + '">' + sl + '</button>';
                }).join('') +
              '</div></div>' +
              '<input class="ms-inp" name="cname" required placeholder="Your Full Name &amp; WhatsApp">' +
              '<button class="sx-btn sx-btn-primary" style="background:linear-gradient(120deg,#BE185D,#EC4899)" type="submit">✨ Confirm Appointment (' + bookSlot + ')</button>' +
              (bookConfirmed ? '<div style="padding:10px;border-radius:10px;background:#FDF2F8;border:1px solid #F472B6;color:#9D174D;font-size:.82rem;font-weight:700">' + esc(bookConfirmed) + '</div>' : '') +
            '</form>' +
          '</div></div>';
      }
      if (active === 'corporate') {
        var cbn = bName('Apex Global Logistics & Holdings');
        return '<div class="ms-site ms-light">' +
          '<div class="ms-nav"><span class="ms-brand" style="color:#0F172A">🏛️ ' + esc(cbn) + '</span><div class="ms-links"><span>About</span><span>Solutions</span><span>Global Hubs</span><span>Contact</span></div></div>' +
          '<div class="ms-hero" style="background-image:url(\'/assets/industries/manufacturing.jpg\')">' +
            '<span class="sx-tag ok">ISO 9001 · ENTERPRISE PARTNER</span><h2>' + esc(cbn) + '</h2><p>Operating 14 regional hubs across Pakistan, UAE &amp; UK with 99.4% SLA delivery accuracy.</p></div>' +
          '<div class="ms-body">' +
            '<div class="sx-grid3"><div class="ms-card"><b>14+ Hubs</b><div class="ms-mut" style="font-size:.78rem">Karachi · Dubai · London</div></div><div class="ms-card"><b>420+ Clients</b><div class="ms-mut" style="font-size:.78rem">Enterprise Supply Chain</div></div><div class="ms-card"><b>99.4% SLA</b><div class="ms-mut" style="font-size:.78rem">Live Cloud Telemetry</div></div></div>' +
            '<form class="ms-card sx-row" onsubmit="event.preventDefault();SXDemo.toast(\'✅ Corporate RFP inquiry sent!\');this.reset()"><input class="ms-inp" style="flex:1" required placeholder="Executive Name"><input class="ms-inp" style="flex:1" required placeholder="Corporate Email"><button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">Request RFP</button></form>' +
          '</div></div>';
      }
      if (active === 'education') {
        var ebn = bName('NextGen Tech Institute');
        return '<div class="ms-site ms-light">' +
          '<div class="ms-nav"><span class="ms-brand" style="color:#0284C7">🎓 ' + esc(ebn) + '</span><div class="ms-links"><span>Programs</span><span>Admissions</span><span>Portal</span></div></div>' +
          '<div class="ms-body"><div class="sx-grid2">' +
            '<div class="ms-card"><b style="display:block;margin-bottom:8px">Featured 2026 Programs</b>' +
              ['Full-Stack Engineering (12 Wks)', 'Applied AI & Automation', 'Digital Growth & Meta Ads'].map(function (c) {
                return '<div style="padding:9px;border-radius:8px;background:#F8FAFC;border:1px solid #E2E8F0;margin-bottom:7px;display:flex;justify-content:space-between;align-items:center;font-size:.8rem"><span>' + c + '</span><button class="sx-btn sx-btn-primary sx-btn-sm" onclick="SXDemo.toast(\'Syllabus opened!\')">Apply</button></div>';
              }).join('') + '</div>' +
            '<form class="ms-card" style="display:grid;gap:9px" onsubmit="event.preventDefault();SXDemo.toast(\'🎓 Admission form submitted!\');this.reset()"><b>Fast-Track Admission</b><input class="ms-inp" required placeholder="Student Name"><input class="ms-inp" required placeholder="WhatsApp Number"><button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">Submit Application</button></form>' +
          '</div></div></div>';
      }
      if (active === 'portfolio') {
        var works = [
          { t: 'FinEdge Banking App', c: 'UI/UX' }, { t: 'Zara Crafts D2C', c: 'E-Commerce' },
          { t: 'MediCare Cloud EHR', c: 'SaaS' }, { t: 'Velocity AI Agents', c: 'SaaS' }
        ].filter(function (w) { return portFilter === 'All' || w.c === portFilter; });
        return '<div class="ms-site ms-light"><div class="ms-nav"><span class="ms-brand">✨ ' + esc(bName('SoftNexa Studio')) + '</span><div class="sx-tabs" style="margin:0">' +
          ['All', 'UI/UX', 'E-Commerce', 'SaaS'].map(function (c) { return '<button class="sx-tab ' + (portFilter === c ? 'active' : '') + '" style="padding:4px 10px;font-size:.72rem" data-pf="' + c + '">' + c + '</button>'; }).join('') +
          '</div></div><div class="ms-body"><div class="sx-grid2">' +
          works.map(function (w) { return '<div class="ms-card"><span class="sx-tag">' + w.c + '</span><h3 style="margin:8px 0 4px;font-size:.96rem">' + w.t + '</h3><p class="ms-mut" style="font-size:.78rem;margin:0 0 8px">Delivered in 3 weeks with full brand system &amp; custom code.</p><button class="sx-btn sx-btn-primary sx-btn-sm" onclick="SXDemo.toast(\'Opened case study: ' + w.t + '\')">View Case Study →</button></div>'; }).join('') +
          '</div></div></div>';
      }
      if (active === 'landing') {
        return '<div class="ms-site ms-light"><div class="ms-hero" style="background-image:url(\'/assets/services/ecommerce.jpg\');text-align:center;padding:40px 20px">' +
          '<span class="sx-badge-cyan">HIGH-ROAS FUNNEL</span><h2>' + esc(bName('Your Brand')) + ' — Convert 3x More Ad Clicks Into WhatsApp Sales</h2>' +
          '<p style="margin:0 auto 14px">Sub-1.5s mobile load speed, Meta Pixel CAPI tracking &amp; instant AI lead qualification.</p>' +
          '<button class="sx-btn sx-btn-wa" onclick="SXDemo.openInquiry(\'Custom Website Development\')">💬 Launch My High-Converting Site</button></div></div>';
      }
      return '<div class="ms-site ms-light"><div class="ms-nav"><span class="ms-brand">⚡ ' + esc(bName('CloudOps Portal')) + '</span><span class="sx-tag ok">99.98% Uptime</span></div>' +
        '<div class="ms-body"><div class="sx-grid3"><div class="ms-card"><small class="ms-mut">Active Users</small><div style="font-size:1.4rem;font-weight:800;color:#4338CA">1,482</div></div><div class="ms-card"><small class="ms-mut">API Latency</small><div style="font-size:1.4rem;font-weight:800;color:#059669">42 ms</div></div><div class="ms-card"><small class="ms-mut">Tasks Today</small><div style="font-size:1.4rem;font-weight:800;color:#0284C7">3,910</div></div></div></div></div>';
    }

    function render() {
      root.innerHTML =
        '<div class="sx-panel">' +
          '<div class="sx-panel-head"><div><h2>Interactive Website Showcase Studio</h2><small>9 real branded mini-websites — type any client\'s brand name to rebrand the live preview instantly!</small></div>' +
            '<div class="sx-row">' +
              '<input class="sx-input" id="ws-brand" style="width:200px;padding:6px 10px;font-size:.78rem" placeholder="Type client brand name..." value="' + esc(customBrand) + '">' +
              '<button class="sx-btn sx-btn-sm ' + (viewport === '100%' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-vp="100%">🖥 Desktop</button>' +
              '<button class="sx-btn sx-btn-sm ' + (viewport === '768px' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-vp="768px">📱 Tablet</button>' +
              '<button class="sx-btn sx-btn-sm ' + (viewport === '390px' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-vp="390px">📲 Mobile</button>' +
              '<button class="sx-btn sx-btn-sm sx-btn-ghost" id="ws-full">' + (isFull ? '✕ Exit Full' : '⛶ Fullscreen') + '</button>' +
              '<button class="sx-btn sx-btn-cyan sx-btn-sm" onclick="SXDemo.openInquiry(\'Custom Website Development\')">Request Website</button>' +
            '</div></div>' +
          '<div class="sx-tabs">' + sites.map(function (s) {
            return '<button class="sx-tab ' + (active === s[0] ? 'active' : '') + '" data-site="' + s[0] + '">' + s[1] + '</button>';
          }).join('') + '</div>' +
          '<div class="sx-viewport-frame ' + (isFull ? 'is-full' : '') + '" data-vp-mode="' + (viewport === '390px' ? 'mobile' : (viewport === '768px' ? 'tablet' : 'desktop')) + '" style="width:' + viewport + ';max-width:100%">' +
            '<div class="sx-viewport-bar"><div class="sx-dots"><i style="background:#EF4444"></i><i style="background:#F59E0B"></i><i style="background:#10B981"></i></div><span class="sx-viewport-url">https://' + (customBrand.trim() ? customBrand.trim().toLowerCase().replace(/[^a-z0-9]+/g, '') : 'preview.softnexasolution') + '.com/' + active + '</span>' + (isFull ? '<button class="sx-btn sx-btn-ghost sx-btn-sm" id="ws-full-x">✕ Close</button>' : '<span class="sx-vp-live">LIVE INTERACTIVE</span>') + '</div>' +
            '<div class="sx-viewport-body" id="sx-site-body">' + renderSiteBody() + '</div>' +
          '</div>' +
        '</div>';

      var bi = document.getElementById('ws-brand');
      if (bi) bi.addEventListener('input', function (e) {
        customBrand = e.target.value;
        var pos = bi.selectionStart;
        render();
        var bi2 = document.getElementById('ws-brand');
        if (bi2) { bi2.focus(); bi2.setSelectionRange(pos, pos); }
      });
      var fb = document.getElementById('ws-full'); if (fb) fb.addEventListener('click', function () { isFull = !isFull; render(); });
      var fbx = document.getElementById('ws-full-x'); if (fbx) fbx.addEventListener('click', function () { isFull = false; render(); });
      root.querySelectorAll('[data-site]').forEach(function (b) { b.addEventListener('click', function () { active = b.getAttribute('data-site'); render(); }); });
      root.querySelectorAll('[data-vp]').forEach(function (b) { b.addEventListener('click', function () { viewport = b.getAttribute('data-vp'); isFull = false; render(); }); });
      root.querySelectorAll('[data-ref]').forEach(function (b) { b.addEventListener('click', function () { reFilter = b.getAttribute('data-ref'); render(); }); });
      root.querySelectorAll('[data-pf]').forEach(function (b) { b.addEventListener('click', function () { portFilter = b.getAttribute('data-pf'); render(); }); });
      root.querySelectorAll('[data-rcat]').forEach(function (b) { b.addEventListener('click', function () { restCat = b.getAttribute('data-rcat'); render(); }); });
      root.querySelectorAll('[data-bslot]').forEach(function (b) { b.addEventListener('click', function () { bookSlot = b.getAttribute('data-bslot'); render(); }); });
      var red = document.getElementById('re-down'); if (red) red.addEventListener('input', function (e) { reDown = Number(e.target.value); render(); });
      var bkf = document.getElementById('bk-frm');
      if (bkf) bkf.addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(bkf);
        bookConfirmed = '✅ Pass Confirmed for ' + fd.get('cname') + ' at ' + bookSlot + ' (' + fd.get('svc') + ') — WhatsApp reminder scheduled!';
        SXDemo.toast('💅 Booking pass generated!');
        render();
      });
      root.querySelectorAll('[data-radd]').forEach(function (b) {
        b.addEventListener('click', function () {
          var id = Number(b.getAttribute('data-radd'));
          var map = { 1: { name: 'Smoky Peshawari Karahi', price: 2450 }, 2: { name: 'Royal Mutton Biryani', price: 1150 }, 3: { name: 'Truffle Smash Burger', price: 1350 }, 4: { name: 'Mint Margarita Pitcher', price: 750 } };
          restCart.push(map[id]); render();
        });
      });
      var ro = document.getElementById('r-order');
      if (ro) ro.addEventListener('click', function () {
        var oid = '#' + Math.floor(1040 + Math.random() * 89);
        restCart = [];
        restOrderStep = '🔥 Order ' + oid + ' Confirmed → Live Kitchen Preparing (ETA: 22 mins)';
        SXDemo.toast('🍽️ Order ' + oid + ' sent to Live Kitchen Display!');
        render();
      });
      root.querySelectorAll('[data-ws-att]').forEach(function (b) {
        b.addEventListener('click', function () {
          var id = Number(b.getAttribute('data-ws-att'));
          schStudents.forEach(function (s) { if (s.id === id) s.att = s.att === 'Present' ? 'Absent' : 'Present'; });
          render();
        });
      });
      root.querySelectorAll('[data-ws-fee]').forEach(function (b) {
        b.addEventListener('click', function () {
          var id = Number(b.getAttribute('data-ws-fee'));
          schStudents.forEach(function (s) { if (s.id === id && s.fee !== 'Paid') { s.fee = 'Paid'; SXDemo.toast('📲 Fee marked Paid + WhatsApp receipt alert sent for ' + s.name); } });
          render();
        });
      });
      var wsa = document.getElementById('ws-sch-add');
      if (wsa) wsa.addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(wsa);
        schStudents.unshift({ id: Date.now(), name: fd.get('name'), cls: fd.get('cls'), att: 'Present', fee: 'Pending', amt: Number(fd.get('amt') || 12500) });
        SXDemo.toast('🎓 Student admitted & fee challan generated!');
        render();
      });
    }
    render();
  }

  /* ==================== 03. E-COMMERCE ECOSYSTEM ==================== */
  function initEcommerce() {
    var root = document.getElementById('sx-root');
    var SEED = {
      storeName: 'SoftNexa Luxury Store',
      products: [
        { id: 1, name: 'Titanium Smart Watch Pro', cat: 'Electronics', price: 14500, stock: 18, varOpt: 'Obsidian Black · 44mm', rate: '4.9', img: '/assets/services/mobile-apps.jpg' },
        { id: 2, name: 'Heritage Leather Weekender', cat: 'Fashion', price: 11900, stock: 9, varOpt: 'Espresso Brown · Full-Grain', rate: '4.8', img: '/assets/industries/consumer-brands.jpg' },
        { id: 3, name: 'Noise-Cancel ANC Earbuds', cat: 'Electronics', price: 8900, stock: 26, varOpt: 'Arctic White · 36h Battery', rate: '4.9', img: '/assets/services/ai-automation.jpg' },
        { id: 4, name: 'Artisan Oud Signature 100ml', cat: 'Fragrance', price: 6800, stock: 14, varOpt: 'Eau de Parfum · Gift Box', rate: '5.0', img: '/assets/services/ecommerce.jpg' }
      ],
      orders: [
        { id: 'ORD-9041', customer: 'Bilal Tariq', total: 14750, method: 'COD', courier: 'PostEx', status: 'Shipped' },
        { id: 'ORD-9042', customer: 'Ayesha Siddiqui', total: 18700, method: 'Online Card (Demo)', courier: 'TCS', status: 'Delivered' }
      ],
      wishlist: []
    };
    var st = SXDemo.load('ecommerce_eco', SEED);
    var mode = 'store'; // 'store' | 'admin'
    var q = '';
    var cat = 'All';
    var cart = [];
    var coupon = '';
    var courier = 'PostEx';
    var payMethod = 'COD';

    function save() { SXDemo.save('ecommerce_eco', st); }

    function render() {
      var sub = cart.reduce(function (a, i) { return a + i.price * i.qty; }, 0);
      var discRate = coupon.toUpperCase() === 'VIP20' ? 0.2 : (coupon.toUpperCase() === 'SOFT10' ? 0.1 : 0);
      var disc = Math.round(sub * discRate);
      var ship = sub > 0 ? (courier === 'TCS' ? 350 : (courier === 'Trax' ? 280 : 250)) : 0;
      var total = sub - disc + ship;

      var topBar =
        '<div class="sx-panel-head"><div><h2>E-Commerce Ecosystem (Storefront + Admin ERP)</h2><small>Place a demo order in Customer Store — watch it appear instantly in Admin Orders &amp; Revenue!</small></div>' +
          '<div class="sx-row">' +
            '<button class="sx-btn sx-btn-sm ' + (mode === 'store' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-em="store">🛍️ Customer Store (' + cart.length + ')</button>' +
            '<button class="sx-btn sx-btn-sm ' + (mode === 'admin' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-em="admin">📊 Admin Dashboard (' + st.orders.length + ' Orders)</button>' +
            '<button class="sx-btn sx-btn-cyan sx-btn-sm" onclick="SXDemo.openInquiry(\'E-Commerce Ecosystem\')">Get E-commerce Solution</button>' +
          '</div></div>';

      if (mode === 'store') {
        var filtered = st.products.filter(function (p) {
          return (cat === 'All' || p.cat === cat) && (!q || p.name.toLowerCase().indexOf(q.toLowerCase()) > -1);
        });
        root.innerHTML = '<div class="sx-panel">' + topBar +
          '<div class="sx-demo-banner" style="background-image:url(\'/assets/services/ecommerce.jpg\')">' +
            '<span class="sx-tag ok">⚡ SUB-2S BRANDED D2C STORE · ZERO SHOPIFY FEES</span>' +
            '<h2>' + esc(st.storeName || 'SoftNexa Luxury Store') + '</h2>' +
            '<p>Try coupons <code>SOFT10</code> or <code>VIP20</code>, select PostEx/TCS/Trax COD, and watch your order appear live in the Admin Dashboard.</p>' +
          '</div>' +
          '<div class="sx-row" style="justify-content:space-between;margin-bottom:14px">' +
            '<div class="sx-tabs" style="margin:0">' + ['All', 'Electronics', 'Fashion', 'Fragrance'].map(function (c) {
              return '<button class="sx-tab ' + (cat === c ? 'active' : '') + '" data-ecat="' + c + '">' + c + '</button>';
            }).join('') + '</div>' +
            '<input class="sx-input" style="max-width:240px" id="ec-q" placeholder="Search products..." value="' + esc(q) + '">' +
          '</div>' +
          '<div class="sx-grid2">' +
            '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px">' +
              filtered.map(function (p) {
                var wished = st.wishlist.indexOf(p.id) > -1;
                var img = p.img || '/assets/services/ecommerce.jpg';
                return '<div class="sx-card" style="display:flex;flex-direction:column;gap:8px;padding:12px">' +
                  '<img class="sx-prod-thumb" src="' + img + '" alt="' + esc(p.name) + '" loading="lazy">' +
                  '<div style="display:flex;justify-content:space-between;align-items:center"><span class="sx-tag">' + esc(p.cat) + ' · ⭐ ' + (p.rate || '4.9') + '</span><button style="background:none;border:0;cursor:pointer;font-size:1rem" data-ewish="' + p.id + '">' + (wished ? '❤️' : '🤍') + '</button></div>' +
                  '<b>' + esc(p.name) + '</b><small style="color:var(--titanium)">' + esc(p.varOpt) + ' · Stock: ' + p.stock + '</small>' +
                  '<div style="color:var(--cyan);font-weight:800;font-size:.96rem">' + pkr(p.price) + '</div>' +
                  '<button class="sx-btn sx-btn-primary sx-btn-sm" data-eadd="' + p.id + '" ' + (p.stock < 1 ? 'disabled' : '') + '>+ Add to Cart</button>' +
                '</div>';
              }).join('') +
            '</div>' +
            '<div class="sx-card"><h3>🛒 Live Checkout Simulator (Demo Only)</h3>' +
              (cart.length === 0 ? '<p style="color:var(--titanium);font-size:.82rem">Add items from the catalog. Try coupons <code>SOFT10</code> or <code>VIP20</code>!</p>' :
                cart.map(function (c) {
                  return '<div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line);font-size:.82rem"><span>' + esc(c.name) + ' × ' + c.qty + '</span><span>' + pkr(c.price * c.qty) + '</span></div>';
                }).join('')) +
              '<div class="sx-row" style="margin-top:10px">' +
                '<input class="sx-input" style="flex:1" id="ec-coup" placeholder="Coupon (SOFT10 or VIP20)" value="' + esc(coupon) + '">' +
                '<select class="sx-select" style="width:120px" id="ec-cour"><option ' + (courier === 'PostEx' ? 'selected' : '') + '>PostEx</option><option ' + (courier === 'TCS' ? 'selected' : '') + '>TCS</option><option ' + (courier === 'Trax' ? 'selected' : '') + '>Trax</option></select>' +
                '<select class="sx-select" style="width:130px" id="ec-pay"><option ' + (payMethod === 'COD' ? 'selected' : '') + '>COD</option><option ' + (payMethod === 'Online Card (Demo)' ? 'selected' : '') + '>Online Card (Demo)</option></select>' +
              '</div>' +
              '<div style="margin-top:10px;padding:10px;border-radius:10px;background:rgba(0,229,255,.07);font-size:.82rem;display:grid;gap:4px">' +
                '<div style="display:flex;justify-content:space-between"><span>Subtotal</span><b>' + pkr(sub) + '</b></div>' +
                '<div style="display:flex;justify-content:space-between"><span>Coupon Discount</span><span style="color:var(--mint)">-' + pkr(disc) + '</span></div>' +
                '<div style="display:flex;justify-content:space-between"><span>Courier (' + courier + ')</span><span>' + pkr(ship) + '</span></div>' +
                '<div style="display:flex;justify-content:space-between;color:var(--cyan);font-size:1rem;padding-top:4px;border-top:1px solid var(--line)"><b>Total</b><b>' + pkr(total) + '</b></div>' +
              '</div>' +
              '<input class="sx-input" id="ec-cname" style="margin-top:10px" placeholder="Customer Name (for demo order)" value="Zainab Malik">' +
              '<button class="sx-btn sx-btn-cyan" style="width:100%;margin-top:10px" id="ec-place" ' + (cart.length === 0 ? 'disabled' : '') + '>✅ Place Simulated Order (No Real Payment)</button>' +
            '</div>' +
          '</div></div>';

        document.getElementById('ec-q').addEventListener('input', function (e) { q = e.target.value; render(); });
        document.getElementById('ec-coup').addEventListener('change', function (e) { coupon = e.target.value.trim(); render(); });
        document.getElementById('ec-cour').addEventListener('change', function (e) { courier = e.target.value; render(); });
        document.getElementById('ec-pay').addEventListener('change', function (e) { payMethod = e.target.value; render(); });
        root.querySelectorAll('[data-ecat]').forEach(function (b) { b.addEventListener('click', function () { cat = b.getAttribute('data-ecat'); render(); }); });
        root.querySelectorAll('[data-ewish]').forEach(function (b) {
          b.addEventListener('click', function () {
            var id = Number(b.getAttribute('data-ewish'));
            var i = st.wishlist.indexOf(id);
            if (i > -1) st.wishlist.splice(i, 1); else st.wishlist.push(id);
            save(); render();
          });
        });
        root.querySelectorAll('[data-eadd]').forEach(function (b) {
          b.addEventListener('click', function () {
            var id = Number(b.getAttribute('data-eadd'));
            var p = st.products.find(function (x) { return x.id === id; });
            if (!p || p.stock < 1) return;
            var ex = cart.find(function (x) { return x.id === id; });
            if (ex) ex.qty++; else cart.push({ id: p.id, name: p.name, price: p.price, qty: 1 });
            render();
          });
        });
        document.getElementById('ec-place').addEventListener('click', function () {
          var oid = 'ORD-' + Math.floor(9100 + Math.random() * 899);
          var cname = (document.getElementById('ec-cname').value || 'Demo Customer').trim();
          cart.forEach(function (c) { st.products.forEach(function (p) { if (p.id === c.id) p.stock = Math.max(0, p.stock - c.qty); }); });
          st.orders.unshift({ id: oid, customer: cname, total: total, method: payMethod, courier: courier, status: 'Processing' });
          save(); cart = [];
          SXDemo.toast('🎉 Demo Order ' + oid + ' placed! Switch to Admin Dashboard to manage it.');
          render();
        });
      } else {
        var totalRev = st.orders.reduce(function (a, b) { return a + Number(b.total); }, 0);
        root.innerHTML = '<div class="sx-panel">' + topBar +
          '<div class="sx-kpi-grid">' +
            '<div class="sx-kpi"><small>Store Revenue</small><b>' + pkr(totalRev) + '</b></div>' +
            '<div class="sx-kpi"><small>Total Orders</small><b>' + st.orders.length + '</b></div>' +
            '<div class="sx-kpi"><small>Catalog SKUs</small><b>' + st.products.length + '</b></div>' +
            '<div class="sx-kpi"><small>Active Coupons</small><b>SOFT10 · VIP20</b></div>' +
          '</div>' +
          '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>Order #</th><th>Customer</th><th>Payment</th><th>Courier</th><th>Total</th><th>Status / Returns</th></tr></thead><tbody>' +
          st.orders.map(function (o) {
            return '<tr><td style="font-family:var(--mono)">' + esc(o.id) + '</td><td><b>' + esc(o.customer) + '</b></td><td>' + esc(o.method) + '</td><td>' + esc(o.courier) + '</td><td>' + pkr(o.total) + '</td>' +
              '<td><select class="sx-select" style="padding:4px 8px;width:140px" data-ost="' + o.id + '">' +
              ['Processing', 'Shipped', 'Delivered', 'Return Requested'].map(function (s) { return '<option ' + (o.status === s ? 'selected' : '') + '>' + s + '</option>'; }).join('') +
              '</select></td></tr>';
          }).join('') +
          '</tbody></table></div></div>';
        root.querySelectorAll('[data-ost]').forEach(function (sel) {
          sel.addEventListener('change', function () {
            var oid = sel.getAttribute('data-ost');
            st.orders.forEach(function (o) { if (o.id === oid) o.status = sel.value; });
            save(); SXDemo.toast('📦 Order ' + oid + ' updated to ' + sel.value);
          });
        });
      }
      root.querySelectorAll('[data-em]').forEach(function (b) { b.addEventListener('click', function () { mode = b.getAttribute('data-em'); render(); }); });
    }
    render();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var app = document.body.getAttribute('data-app');
    if (app === 'websites') initWebsites();
    if (app === 'ecommerce') initEcommerce();
  });
})();
