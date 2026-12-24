/* ============================================================
   SoftNexa Live Demos 02 & 03:
   - /live-demos/websites/  (8 Interactive Mini-Sites + Device Switcher)
   - /live-demos/ecommerce/ (Dual Customer Store + Admin Ecosystem)
   ============================================================ */
(function () {
  'use strict';
  var esc = function (s) { return SXDemo.esc(s); };
  var pkr = function (n) { return SXDemo.fmtPKR(n); };

  /* ==================== 02. WEBSITES STUDIO ==================== */
  function initWebsites() {
    var root = document.getElementById('sx-root');
    var sites = [
      ['schoolerp', '🏫 School ERP Portal'],
      ['corporate', '🏛️ Corporate Website'],
      ['realestate', '🏢 Real Estate Portal'],
      ['education', '🎓 Education Portal'],
      ['restaurant', '🍽️ Restaurant Ordering'],
      ['booking', '📅 Salon/Clinic Booking'],
      ['portfolio', '✨ Creative Portfolio'],
      ['landing', '🚀 High-Converting Landing'],
      ['webapp', '⚡ Business Web App']
    ];
    var active = 'schoolerp';
    var viewport = '100%';
    var reFilter = 'All';
    var restCart = [];
    var portFilter = 'All';
    var schStudents = [
      { id: 1, name: 'Hamza Raza', cls: 'Grade 9', att: 'Present', fee: 'Paid', amt: 12500 },
      { id: 2, name: 'Fatima Noor', cls: 'Grade 10', att: 'Present', fee: 'Pending', amt: 14000 },
      { id: 3, name: 'Bilal Ahmed', cls: 'Grade 8', att: 'Absent', fee: 'Pending', amt: 11500 }
    ];

    function renderSiteBody() {
      if (active === 'schoolerp') {
        var paidCount = schStudents.filter(function (s) { return s.fee === 'Paid'; }).length;
        var presCount = schStudents.filter(function (s) { return s.att === 'Present'; }).length;
        return '<div style="display:grid;gap:12px">' +
          '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:8px"><b>🏫 SOFTNEXA SMART SCHOOL ERP</b><span class="sx-tag ok">Parents WhatsApp Sync</span></div>' +
          '<div class="sx-kpi-grid" style="margin:0">' +
            '<div class="sx-kpi" style="padding:10px 12px"><small>Students</small><b style="font-size:1.15rem">' + schStudents.length + '</b></div>' +
            '<div class="sx-kpi" style="padding:10px 12px"><small>Present Today</small><b style="font-size:1.15rem;color:var(--mint)">' + presCount + '/' + schStudents.length + '</b></div>' +
            '<div class="sx-kpi" style="padding:10px 12px"><small>Fees Paid</small><b style="font-size:1.15rem;color:var(--cyan)">' + paidCount + '/' + schStudents.length + '</b></div>' +
          '</div>' +
          '<div class="sx-grid2">' +
            '<div class="sx-card" style="display:grid;gap:8px"><h3 style="margin:0 0 4px">Student Attendance &amp; Fees</h3>' +
              schStudents.map(function (s) {
                return '<div style="padding:9px;border-radius:10px;background:rgba(255,255,255,.04);border:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;font-size:.78rem">' +
                  '<div><b>' + esc(s.name) + '</b><div style="color:var(--titanium);font-size:.72rem">' + esc(s.cls) + ' · ' + pkr(s.amt) + '</div></div>' +
                  '<div style="display:flex;gap:6px;flex-wrap:wrap">' +
                    '<button class="sx-tag ' + (s.att === 'Present' ? 'ok' : 'bad') + '" style="cursor:pointer" data-ws-att="' + s.id + '">' + s.att + '</button>' +
                    '<button class="sx-btn sx-btn-sm ' + (s.fee === 'Paid' ? 'sx-btn-ghost' : 'sx-btn-wa') + '" data-ws-fee="' + s.id + '">' + (s.fee === 'Paid' ? '✅ Paid' : '📲 Pay + Alert') + '</button>' +
                  '</div></div>';
              }).join('') +
            '</div>' +
            '<form id="ws-sch-add" class="sx-card" style="display:grid;gap:9px;align-content:start"><h3 style="margin:0">Quick Admission</h3>' +
              '<input class="sx-input" name="name" required placeholder="Student Full Name">' +
              '<input class="sx-input" name="cls" required placeholder="Class (e.g. Grade 7)" value="Grade 7">' +
              '<input class="sx-input" name="amt" type="number" value="12000" required placeholder="Monthly Fee PKR">' +
              '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Admit &amp; Generate Voucher</button>' +
            '</form>' +
          '</div></div>';
      }
      if (active === 'corporate') {
        return '<div style="display:grid;gap:16px">' +
          '<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--line);padding-bottom:10px"><b>APEX GLOBAL HOLDINGS</b><div style="display:flex;gap:12px;font-size:.78rem;color:var(--titanium)"><span>About</span><span>Services</span><span>Projects</span><span>Contact</span></div></div>' +
          '<div style="padding:24px;border-radius:14px;background:linear-gradient(125deg,#0B1A33,#131036);border:1px solid rgba(0,229,255,.25)">' +
            '<span class="sx-tag ok">ISO 9001 CERTIFIED</span><h2 style="margin:10px 0 8px">Enterprise Logistics &amp; Infrastructure Across MENA</h2><p style="color:var(--titanium);margin:0 0 14px">Operating 14 distribution hubs with real-time ERP visibility and 99.4% on-time fulfillment.</p>' +
            '<button class="sx-btn sx-btn-primary sx-btn-sm" onclick="SXDemo.toast(\'Scrolled to Corporate Inquiry Form!\')">Request Corporate Proposal</button></div>' +
          '<div class="sx-grid3"><div class="sx-card"><b>14+ Hubs</b><p style="font-size:.78rem;color:var(--titanium)">Karachi, Dubai &amp; Riyadh</p></div><div class="sx-card"><b>420+ Clients</b><p style="font-size:.78rem;color:var(--titanium)">Enterprise SLAs</p></div><div class="sx-card"><b>24/7 Ops</b><p style="font-size:.78rem;color:var(--titanium)">Live Tracking Portal</p></div></div>' +
          '<form class="sx-card sx-row" onsubmit="event.preventDefault();SXDemo.toast(\'✅ Corporate contact inquiry simulated!\');this.reset()"><input class="sx-input" style="flex:1" required placeholder="Your Name"><input class="sx-input" style="flex:1" required placeholder="Work Email"><button class="sx-btn sx-btn-cyan sx-btn-sm" type="submit">Send Inquiry</button></form></div>';
      }
      if (active === 'realestate') {
        var props = [
          { title: 'DHA Phase 8 Luxury Villa', loc: 'Karachi', price: 'PKR 11.5 Cr', beds: '5 Bed · 500 SqYd' },
          { title: 'Marina Skyline 2BR Residence', loc: 'Dubai', price: 'AED 2.1M', beds: '2 Bed · Sea View' },
          { title: 'Clifton Commercial Tower Floor', loc: 'Karachi', price: 'PKR 8.2 Cr', beds: '4,200 SqFt · Corner' },
          { title: 'Downtown Executive Suite', loc: 'Dubai', price: 'AED 1.65M', beds: '1 Bed · Burj View' }
        ].filter(function (p) { return reFilter === 'All' || p.loc === reFilter; });
        return '<div class="sx-row" style="justify-content:space-between;margin-bottom:14px"><b>ESTATEFLOW PROPERTIES</b><div class="sx-tabs" style="margin:0">' +
          ['All', 'Karachi', 'Dubai'].map(function (c) { return '<button class="sx-tab ' + (reFilter === c ? 'active' : '') + '" data-ref="' + c + '">' + c + '</button>'; }).join('') +
          '</div></div><div class="sx-grid2">' +
          props.map(function (p) {
            return '<div class="sx-card"><span class="sx-tag">' + p.loc + '</span><h3 style="margin-top:8px">' + p.title + '</h3><p style="color:var(--titanium);font-size:.8rem">' + p.beds + '</p><b style="color:var(--cyan)">' + p.price + '</b><div style="margin-top:10px"><button class="sx-btn sx-btn-primary sx-btn-sm" onclick="SXDemo.toast(\'📩 Brochure & viewing scheduled for ' + p.title + '!\')">Book Viewing</button></div></div>';
          }).join('') + '</div>';
      }
      if (active === 'education') {
        return '<div class="sx-grid2"><div class="sx-card"><h3>🎓 Courses &amp; Programs</h3>' +
          ['Full-Stack Engineering Bootcamp (12 Wks)', 'AI & Data Science Diploma', 'Cambridge O/A Levels Smart Campus'].map(function (c) {
            return '<div style="padding:10px;border-radius:8px;background:rgba(255,255,255,.04);margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;font-size:.82rem"><span>' + c + '</span><button class="sx-btn sx-btn-ghost sx-btn-sm" onclick="SXDemo.toast(\'Syllabus downloaded (demo)\')">Syllabus</button></div>';
          }).join('') + '</div>' +
          '<form class="sx-card" style="display:flex;flex-direction:column;gap:10px" onsubmit="event.preventDefault();SXDemo.toast(\'🎓 Admission application submitted (Demo)!\');this.reset()"><h3>Online Admission Form</h3><input class="sx-input" required placeholder="Student Full Name"><select class="sx-select"><option>Grade 9–10</option><option>AI Bootcamp</option><option>O/A Levels</option></select><input class="sx-input" required placeholder="Parent WhatsApp Number"><button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">Submit Admission</button></form></div>';
      }
      if (active === 'restaurant') {
        var menu = [
          { id: 1, name: 'Smoky Chicken Karahi (Full)', price: 2450 },
          { id: 2, name: 'Sindhi Mutton Biryani', price: 1150 },
          { id: 3, name: 'Truffle Smash Burger Combo', price: 1350 },
          { id: 4, name: 'Mint Margarita Pitcher', price: 750 }
        ];
        var tot = restCart.reduce(function (a, b) { return a + b.price; }, 0);
        return '<div class="sx-grid2"><div class="sx-card"><h3>🍽️ Direct Commission-Free Menu</h3>' +
          menu.map(function (m) {
            return '<div style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--line);font-size:.84rem"><span><b>' + m.name + '</b><br><small style="color:var(--cyan)">' + pkr(m.price) + '</small></span><button class="sx-btn sx-btn-primary sx-btn-sm" data-radd="' + m.id + '">+ Add</button></div>';
          }).join('') + '</div>' +
          '<div class="sx-card"><h3>Live Order Cart (' + restCart.length + ')</h3>' +
            (restCart.length ? restCart.map(function (x) { return '<div style="font-size:.8rem;padding:4px 0">• ' + x.name + ' — ' + pkr(x.price) + '</div>'; }).join('') : '<p style="color:var(--titanium);font-size:.82rem">Add dishes to test direct restaurant checkout.</p>') +
            '<div style="margin-top:12px;font-weight:800;color:var(--cyan)">Total: ' + pkr(tot) + ' (0% App Commission!)</div>' +
            '<button class="sx-btn sx-btn-wa sx-btn-sm" style="margin-top:10px;width:100%" id="r-order" ' + (restCart.length ? '' : 'disabled') + '>Confirm Demo Kitchen Order</button></div></div>';
      }
      if (active === 'booking') {
        return '<form class="sx-card" style="max-width:520px;margin:0 auto;display:grid;gap:12px" onsubmit="event.preventDefault();SXDemo.toast(\'📅 Appointment confirmed + WhatsApp reminder simulated!\');this.reset()"><h3>💅 Salon &amp; Clinic Instant Booking</h3>' +
          '<select class="sx-select"><option>Bridal Signature Makeup (PKR 35,000)</option><option>Dental Consultation &amp; Scaling (PKR 6,500)</option><option>HydraFacial Glow Session (PKR 8,000)</option></select>' +
          '<div class="sx-row"><input class="sx-input" style="flex:1" type="date" value="2026-12-28" required><select class="sx-select" style="flex:1"><option>11:00 AM</option><option>02:30 PM</option><option>05:00 PM</option><option>07:30 PM</option></select></div>' +
          '<input class="sx-input" required placeholder="Your Name &amp; WhatsApp"><button class="sx-btn sx-btn-primary" type="submit">Confirm Booking Slot</button></form>';
      }
      if (active === 'portfolio') {
        var works = [
          { t: 'FinEdge Banking UI', c: 'UI/UX' }, { t: 'Zara Crafts D2C', c: 'E-Commerce' },
          { t: 'MediCare Cloud Portal', c: 'SaaS' }, { t: 'Velocity AI Agents', c: 'SaaS' }
        ].filter(function (w) { return portFilter === 'All' || w.c === portFilter; });
        return '<div class="sx-tabs">' + ['All', 'UI/UX', 'E-Commerce', 'SaaS'].map(function (c) {
          return '<button class="sx-tab ' + (portFilter === c ? 'active' : '') + '" data-pf="' + c + '">' + c + '</button>';
        }).join('') + '</div><div class="sx-grid2">' + works.map(function (w) {
          return '<div class="sx-card"><span class="sx-tag">' + w.c + '</span><h3 style="margin-top:8px">' + w.t + '</h3><p style="font-size:.8rem;color:var(--titanium)">Delivered in 3 weeks with full design system &amp; custom code.</p><button class="sx-btn sx-btn-ghost sx-btn-sm" onclick="SXDemo.toast(\'Opened case study: ' + w.t + '\')">View Case Study →</button></div>';
        }).join('') + '</div>';
      }
      if (active === 'landing') {
        return '<div style="text-align:center;padding:24px;border-radius:16px;background:linear-gradient(135deg,rgba(8,123,255,.18),rgba(121,91,255,.18));border:1px solid rgba(0,229,255,.3)">' +
          '<span class="sx-badge-cyan">HIGH-CONVERSION FUNNEL</span><h2 style="margin:12px 0">Turn 3x More Ad Clicks Into Qualified WhatsApp Leads</h2>' +
          '<p style="color:var(--titanium);max-width:540px;margin:0 auto 16px">Sub-1.5s load speed, Meta Pixel conversion API, and instant AI qualification built for high-ROAS campaigns.</p>' +
          '<button class="sx-btn sx-btn-primary" onclick="SXDemo.openInquiry(\'Custom Website Development\')">🚀 Get This Landing Page Built</button></div>';
      }
      return '<div class="sx-card"><h3>⚡ Business Web Application Portal</h3><div class="sx-kpi-grid"><div class="sx-kpi"><small>Active Users</small><b>1,482</b></div><div class="sx-kpi"><small>API Uptime</small><b>99.98%</b></div><div class="sx-kpi"><small>Daily Tasks</small><b>3,910</b></div></div>' +
        '<button class="sx-btn sx-btn-cyan sx-btn-sm" onclick="SXDemo.toast(\'⚡ Real-time WebSocket sync simulated!\')">Trigger Live Sync</button></div>';
    }

    function render() {
      root.innerHTML =
        '<div class="sx-panel">' +
          '<div class="sx-panel-head"><div><h2>Interactive Website Showcase Studio</h2><small>Operate 8 live working mini-websites across Desktop, Tablet &amp; Mobile viewports</small></div>' +
            '<div class="sx-row">' +
              '<button class="sx-btn sx-btn-sm ' + (viewport === '100%' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-vp="100%">🖥 Desktop</button>' +
              '<button class="sx-btn sx-btn-sm ' + (viewport === '768px' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-vp="768px">📱 Tablet</button>' +
              '<button class="sx-btn sx-btn-sm ' + (viewport === '390px' ? 'sx-btn-primary' : 'sx-btn-ghost') + '" data-vp="390px">📲 Mobile</button>' +
              '<button class="sx-btn sx-btn-cyan sx-btn-sm" onclick="SXDemo.openInquiry(\'Custom Website Development\')">Request Custom Website</button>' +
            '</div></div>' +
          '<div class="sx-tabs">' + sites.map(function (s) {
            return '<button class="sx-tab ' + (active === s[0] ? 'active' : '') + '" data-site="' + s[0] + '">' + s[1] + '</button>';
          }).join('') + '</div>' +
          '<div class="sx-viewport-frame" data-vp-mode="' + (viewport === '390px' ? 'mobile' : (viewport === '768px' ? 'tablet' : 'desktop')) + '" style="width:' + viewport + ';max-width:100%">' +
            '<div class="sx-viewport-bar"><div class="sx-dots"><i style="background:#EF4444"></i><i style="background:#F59E0B"></i><i style="background:#10B981"></i></div><span class="sx-viewport-url">https://preview.softnexasolution.com/' + active + '</span><span class="sx-vp-live">LIVE INTERACTIVE</span></div>' +
            '<div class="sx-viewport-body" id="sx-site-body">' + renderSiteBody() + '</div>' +
          '</div>' +
        '</div>';

      root.querySelectorAll('[data-site]').forEach(function (b) { b.addEventListener('click', function () { active = b.getAttribute('data-site'); render(); }); });
      root.querySelectorAll('[data-vp]').forEach(function (b) { b.addEventListener('click', function () { viewport = b.getAttribute('data-vp'); render(); }); });
      root.querySelectorAll('[data-ref]').forEach(function (b) { b.addEventListener('click', function () { reFilter = b.getAttribute('data-ref'); render(); }); });
      root.querySelectorAll('[data-pf]').forEach(function (b) { b.addEventListener('click', function () { portFilter = b.getAttribute('data-pf'); render(); }); });
      root.querySelectorAll('[data-radd]').forEach(function (b) {
        b.addEventListener('click', function () {
          var id = Number(b.getAttribute('data-radd'));
          var map = { 1: { name: 'Smoky Chicken Karahi', price: 2450 }, 2: { name: 'Sindhi Mutton Biryani', price: 1150 }, 3: { name: 'Truffle Smash Burger', price: 1350 }, 4: { name: 'Mint Margarita', price: 750 } };
          restCart.push(map[id]); render();
        });
      });
      var ro = document.getElementById('r-order');
      if (ro) ro.addEventListener('click', function () { restCart = []; SXDemo.toast('🍽️ Order sent to Live Kitchen Display (Demo)!'); render(); });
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
          schStudents.forEach(function (s) { if (s.id === id && s.fee !== 'Paid') { s.fee = 'Paid'; SXDemo.toast('📲 Fee marked Paid + WhatsApp receipt alert simulated for ' + s.name); } });
          render();
        });
      });
      var wsa = document.getElementById('ws-sch-add');
      if (wsa) wsa.addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(wsa);
        schStudents.unshift({ id: Date.now(), name: fd.get('name'), cls: fd.get('cls'), att: 'Present', fee: 'Pending', amt: Number(fd.get('amt') || 12000) });
        SXDemo.toast('🎓 Student admitted & fee voucher generated!');
        render();
      });
    }
    render();
  }

  /* ==================== 03. E-COMMERCE ECOSYSTEM ==================== */
  function initEcommerce() {
    var root = document.getElementById('sx-root');
    var SEED = {
      products: [
        { id: 1, name: 'Titanium Smart Watch Pro', cat: 'Electronics', price: 14500, stock: 18, varOpt: 'Obsidian Black / 44mm' },
        { id: 2, name: 'Heritage Leather Weekender', cat: 'Fashion', price: 11900, stock: 9, varOpt: 'Espresso Brown' },
        { id: 3, name: 'Noise-Cancel ANC Earbuds', cat: 'Electronics', price: 8900, stock: 26, varOpt: 'Arctic White' },
        { id: 4, name: 'Artisan Oud Signature 100ml', cat: 'Fragrance', price: 6800, stock: 14, varOpt: 'Eau de Parfum' }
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
                return '<div class="sx-card" style="display:flex;flex-direction:column;gap:8px">' +
                  '<div style="display:flex;justify-content:space-between"><span class="sx-tag">' + esc(p.cat) + '</span><button style="background:none;border:0;cursor:pointer;font-size:1rem" data-ewish="' + p.id + '">' + (wished ? '❤️' : '🤍') + '</button></div>' +
                  '<b>' + esc(p.name) + '</b><small style="color:var(--titanium)">' + esc(p.varOpt) + ' · Stock: ' + p.stock + '</small>' +
                  '<div style="color:var(--cyan);font-weight:800">' + pkr(p.price) + '</div>' +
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
