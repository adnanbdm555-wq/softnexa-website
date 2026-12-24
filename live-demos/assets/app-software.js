/* ============================================================
   SoftNexa Live Demo 01 — COMPLETE BUSINESS MANAGEMENT SOFTWARE
   Route: /live-demos/software/
   Modules: Dashboard, CRM, HR, Finance, Inventory, POS, Projects,
            School Management, Law Firm Management, Reports, Settings
   ============================================================ */
(function () {
  'use strict';

  var SEED = {
    company: 'SoftNexa Enterprise Suite',
    currency: 'PKR',
    leads: [
      { id: 1, name: 'Tariq Mehmood', company: 'Al-Noor Textiles', owner: 'Adnan', value: 240000, stage: 'Proposal' },
      { id: 2, name: 'Dr. Sana Malik', company: 'SmileCare Dental', owner: 'Bilal', value: 145000, stage: 'Qualified' },
      { id: 3, name: 'Kamran Siddiqui', company: 'Metro Builders', owner: 'Adnan', value: 380000, stage: 'Negotiation' },
      { id: 4, name: 'Hina Farooq', company: 'Glow Studio Salon', owner: 'Ayesha', value: 95000, stage: 'Won' }
    ],
    employees: [
      { id: 1, name: 'Adnan Karim', role: 'Solutions Architect', dept: 'Engineering', salary: 220000, attendance: 'Present', leave: 'None' },
      { id: 2, name: 'Bilal Ahmed', role: 'Full-Stack Lead', dept: 'Engineering', salary: 165000, attendance: 'Present', leave: 'None' },
      { id: 3, name: 'Ayesha Khan', role: 'Account Executive', dept: 'Sales', salary: 110000, attendance: 'Present', leave: 'Pending (2d)' },
      { id: 4, name: 'Usman Tariq', role: 'QA & DevOps', dept: 'Engineering', salary: 125000, attendance: 'Absent', leave: 'Approved' }
    ],
    txns: [
      { id: 1, date: '2026-12-20', desc: 'ERP Milestone #1 — Al-Noor Textiles', type: 'Income', amount: 240000 },
      { id: 2, date: '2026-12-21', desc: 'Cloud Servers & Meta API Hosting', type: 'Expense', amount: 42000 },
      { id: 3, date: '2026-12-22', desc: 'WhatsApp AI Bot Setup — Glow Studio', type: 'Income', amount: 95000 },
      { id: 4, date: '2026-12-23', desc: 'Team Payroll & Office Utilities', type: 'Expense', amount: 185000 }
    ],
    products: [
      { id: 1, sku: 'POS-101', name: 'Thermal Receipt Printer', cat: 'Hardware', price: 18500, stock: 14 },
      { id: 2, sku: 'POS-102', name: 'Barcode Scanner Pro', cat: 'Hardware', price: 9500, stock: 4 },
      { id: 3, sku: 'SFT-201', name: 'WhatsApp AI Bot License', cat: 'Software', price: 85000, stock: 50 },
      { id: 4, sku: 'SFT-202', name: 'Multi-Branch POS Terminal', cat: 'Software', price: 45000, stock: 22 },
      { id: 5, sku: 'HW-301', name: 'Biometric Attendance Device', cat: 'Hardware', price: 24000, stock: 3 }
    ],
    projects: [
      { id: 1, title: 'Distribution ERP v2', client: 'Al-Noor', owner: 'Bilal', due: '2026-12-30', stage: 'In Progress' },
      { id: 2, title: 'Clinic WhatsApp Bot', client: 'SmileCare', owner: 'Adnan', due: '2026-12-28', stage: 'Review' },
      { id: 3, title: 'D2C Storefront + COD', client: 'Zara Crafts', owner: 'Ayesha', due: '2027-01-05', stage: 'Backlog' },
      { id: 4, title: 'Salon Booking Portal', client: 'Glow Studio', owner: 'Usman', due: '2026-12-22', stage: 'Done' }
    ],
    students: [
      { id: 1, roll: 'SN-1001', name: 'Hamza Raza', grade: 'Grade 9', attendance: 'Present', fee: 12500, feeStatus: 'Paid', exam: '92% (A+)' },
      { id: 2, roll: 'SN-1002', name: 'Fatima Noor', grade: 'Grade 10', attendance: 'Present', fee: 14000, feeStatus: 'Pending', exam: '88% (A)' },
      { id: 3, roll: 'SN-1003', name: 'Zainab Ali', grade: 'Grade 8', attendance: 'Absent', fee: 11500, feeStatus: 'Pending', exam: '84% (A)' }
    ],
    cases: [
      { id: 1, code: 'LF-2026-08', client: 'Karachi Logistics Pvt', title: 'Commercial Freight Dispute', court: 'Sindh High Court', hearing: '2026-12-29', docs: 'Affidavit Filed', fee: 180000, status: 'Active' },
      { id: 2, code: 'LF-2026-14', client: 'M. Aslam Properties', title: 'Title Deed & Conveyance', court: 'Civil Court South', hearing: '2027-01-04', docs: 'Draft Ready', fee: 95000, status: 'Review' }
    ],
    logs: ['System initialized with isolated sample records']
  };

  var state = SXDemo.load('software_erp', SEED);
  var activeTab = 'dashboard';
  var crmSearch = '';
  var invFilter = 'All';
  var posCart = [];
  var posDiscount = 5;
  var posTax = 13;
  var chartInst = null;

  function save() { SXDemo.save('software_erp', state); }
  function log(msg) {
    state.logs.unshift(new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' — ' + msg);
    if (state.logs.length > 20) state.logs.pop();
    save();
  }
  function fmt(n) { return state.currency === 'USD' ? SXDemo.fmtUSD(Math.round(n / 278)) : SXDemo.fmtPKR(n); }
  function esc(s) { return SXDemo.esc(s); }

  var MENU = [
    ['dashboard', '📊 Dashboard'],
    ['crm', '🤝 CRM Pipeline'],
    ['hr', '👥 HR Management'],
    ['finance', '💰 Finance & P&L'],
    ['inventory', '📦 Inventory'],
    ['pos', '🧾 POS & Invoice'],
    ['projects', '📌 Projects Kanban'],
    ['school', '🎓 School Management'],
    ['law', '⚖️ Law Firm Mgmt'],
    ['reports', '📈 Reports'],
    ['settings', '⚙️ Settings']
  ];

  function render() {
    var root = document.getElementById('sx-root');
    if (!root) return;
    var side = MENU.map(function (m) {
      return '<button type="button" class="sx-side-btn ' + (activeTab === m[0] ? 'active' : '') + '" data-tab="' + m[0] + '">' + m[1] + '</button>';
    }).join('');

    root.innerHTML =
      '<div class="sx-shell">' +
        '<aside class="sx-sidebar">' +
          '<div class="sx-side-title">' + esc(state.company) + '</div>' +
          side +
          '<div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--line)">' +
            '<button type="button" class="sx-btn sx-btn-primary sx-btn-sm" style="width:100%" onclick="SXDemo.openInquiry(\'Custom Business Software / ERP\')">🚀 Build Similar Software</button>' +
          '</div>' +
        '</aside>' +
        '<section class="sx-panel" id="sx-erp-view"></section>' +
      '</div>';

    root.querySelectorAll('[data-tab]').forEach(function (b) {
      b.addEventListener('click', function () {
        activeTab = b.getAttribute('data-tab');
        render();
      });
    });

    var view = document.getElementById('sx-erp-view');
    if (activeTab === 'dashboard') renderDashboard(view);
    else if (activeTab === 'crm') renderCRM(view);
    else if (activeTab === 'hr') renderHR(view);
    else if (activeTab === 'finance') renderFinance(view);
    else if (activeTab === 'inventory') renderInventory(view);
    else if (activeTab === 'pos') renderPOS(view);
    else if (activeTab === 'projects') renderProjects(view);
    else if (activeTab === 'school') renderSchool(view);
    else if (activeTab === 'law') renderLaw(view);
    else if (activeTab === 'reports') renderReports(view);
    else if (activeTab === 'settings') renderSettings(view);
  }

  function renderDashboard(el) {
    var rev = state.txns.filter(function (t) { return t.type === 'Income'; }).reduce(function (a, b) { return a + Number(b.amount); }, 0);
    var exp = state.txns.filter(function (t) { return t.type === 'Expense'; }).reduce(function (a, b) { return a + Number(b.amount); }, 0);
    var lowStock = state.products.filter(function (p) { return p.stock <= 5; }).length;
    el.innerHTML =
      '<div class="sx-demo-banner" style="background-image:url(\'/assets/services/custom-software.jpg\')">' +
        '<span class="sx-tag ok">● LIVE SAAS ERP SANDBOX · 0 PER-USER SEAT FEES</span>' +
        '<h2>' + esc(state.company) + ' — Command Center</h2>' +
        '<p>Every lead, invoice, HR payroll, school fee, or inventory adjustment updates this dashboard in real time.</p>' +
      '</div>' +
      '<div class="sx-kpi-grid">' +
        '<div class="sx-kpi"><small>Total Revenue</small><b>' + fmt(rev) + '</b><span>▲ Live Ledger</span></div>' +
        '<div class="sx-kpi"><small>Total Expenses</small><b>' + fmt(exp) + '</b><span style="color:var(--amber)">Net: ' + fmt(rev - exp) + '</span></div>' +
        '<div class="sx-kpi"><small>Active CRM Leads</small><b>' + state.leads.length + '</b><span>Pipeline Active</span></div>' +
        '<div class="sx-kpi"><small>Total Employees</small><b>' + state.employees.length + '</b><span>HR Synced</span></div>' +
        '<div class="sx-kpi"><small>Low Stock Alerts</small><b>' + lowStock + '</b><span style="color:' + (lowStock ? 'var(--rose)' : 'var(--mint)') + '">' + (lowStock ? 'Restock needed' : 'Healthy') + '</span></div>' +
        '<div class="sx-kpi"><small>Active Projects</small><b>' + state.projects.filter(function (p) { return p.stage !== 'Done'; }).length + '</b><span>Kanban Live</span></div>' +
      '</div>' +
      '<div class="sx-grid2">' +
        '<div class="sx-card"><h3>Monthly Revenue vs Expenses</h3><canvas id="sx-erp-chart" height="190"></canvas></div>' +
        '<div class="sx-card"><h3>Live Activity Log</h3><div style="display:flex;flex-direction:column;gap:8px;max-height:220px;overflow-y:auto">' +
          state.logs.map(function (l) { return '<div style="padding:8px 10px;border-radius:8px;background:rgba(255,255,255,.04);font-size:.78rem;color:var(--titanium)">' + esc(l) + '</div>'; }).join('') +
        '</div></div>' +
      '</div>';

    if (typeof Chart !== 'undefined') {
      if (chartInst) chartInst.destroy();
      var ctx = document.getElementById('sx-erp-chart');
      if (ctx) {
        chartInst = new Chart(ctx, {
          type: 'bar',
          data: {
            labels: ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec (Live)'],
            datasets: [
              { label: 'Revenue', data: [210000, 265000, 290000, 315000, 360000, rev], backgroundColor: 'rgba(0,229,255,0.75)', borderRadius: 6 },
              { label: 'Expenses', data: [145000, 160000, 175000, 180000, 195000, exp], backgroundColor: 'rgba(121,91,255,0.7)', borderRadius: 6 }
            ]
          },
          options: { plugins: { legend: { labels: { color: '#B9C5D3' } } }, scales: { x: { ticks: { color: '#B9C5D3' } }, y: { ticks: { color: '#B9C5D3' } } } }
        });
      }
    }
  }

  function renderCRM(el) {
    var stages = ['New', 'Qualified', 'Proposal', 'Negotiation', 'Won'];
    var filtered = state.leads.filter(function (l) {
      return !crmSearch || (l.name + ' ' + l.company + ' ' + l.owner).toLowerCase().indexOf(crmSearch.toLowerCase()) > -1;
    });
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>CRM Sales Pipeline</h2><small>Add leads, search customers, assign owners &amp; move deals across stages</small></div>' +
      '<input class="sx-input" style="max-width:240px" id="crm-q" placeholder="Search leads..." value="' + esc(crmSearch) + '"></div>' +
      '<form id="crm-add" class="sx-row" style="margin-bottom:14px">' +
        '<input class="sx-input" style="flex:1;min-width:140px" name="name" required placeholder="Lead Name">' +
        '<input class="sx-input" style="flex:1;min-width:140px" name="company" required placeholder="Company">' +
        '<input class="sx-input" style="width:120px" name="value" type="number" required placeholder="Value PKR">' +
        '<select class="sx-select" style="width:120px" name="owner"><option>Adnan</option><option>Bilal</option><option>Ayesha</option></select>' +
        '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Add Lead</button>' +
      '</form>' +
      '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>Lead</th><th>Company</th><th>Owner</th><th>Deal Value</th><th>Stage</th><th>Actions</th></tr></thead><tbody>' +
      filtered.map(function (l) {
        var opts = stages.map(function (s) { return '<option ' + (l.stage === s ? 'selected' : '') + '>' + s + '</option>'; }).join('');
        return '<tr><td><b>' + esc(l.name) + '</b></td><td>' + esc(l.company) + '</td><td>' + esc(l.owner) + '</td><td>' + fmt(l.value) + '</td>' +
          '<td><select class="sx-select" style="padding:4px 8px;width:130px" data-crm-stage="' + l.id + '">' + opts + '</select></td>' +
          '<td><button class="sx-btn sx-btn-danger sx-btn-sm" data-crm-del="' + l.id + '">Delete</button></td></tr>';
      }).join('') +
      '</tbody></table></div>';

    document.getElementById('crm-q').addEventListener('input', function (e) { crmSearch = e.target.value; renderCRM(el); });
    document.getElementById('crm-add').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.leads.unshift({ id: Date.now(), name: fd.get('name'), company: fd.get('company'), owner: fd.get('owner'), value: Number(fd.get('value') || 50000), stage: 'New' });
      log('CRM Lead added: ' + fd.get('name'));
      SXDemo.toast('✅ New CRM lead added!');
      renderCRM(el);
    });
    el.querySelectorAll('[data-crm-stage]').forEach(function (s) {
      s.addEventListener('change', function () {
        var id = Number(s.getAttribute('data-crm-stage'));
        state.leads.forEach(function (l) { if (l.id === id) l.stage = s.value; });
        log('CRM lead stage updated to ' + s.value);
        SXDemo.toast('Lead moved to ' + s.value);
      });
    });
    el.querySelectorAll('[data-crm-del]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-crm-del'));
        state.leads = state.leads.filter(function (l) { return l.id !== id; });
        log('CRM lead deleted');
        renderCRM(el);
      });
    });
  }

  function renderHR(el) {
    var payroll = state.employees.reduce(function (a, b) { return a + Number(b.salary); }, 0);
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>HR &amp; Payroll Management</h2><small>Employee directory, live attendance toggle, leave approvals &amp; payroll simulation</small></div>' +
      '<button class="sx-btn sx-btn-cyan sx-btn-sm" id="hr-run-pay">💸 Run Monthly Payroll (' + fmt(payroll) + ')</button></div>' +
      '<form id="hr-add" class="sx-row" style="margin-bottom:14px">' +
        '<input class="sx-input" style="flex:1;min-width:140px" name="name" required placeholder="Employee Name">' +
        '<input class="sx-input" style="flex:1;min-width:130px" name="role" required placeholder="Role">' +
        '<input class="sx-input" style="width:130px" name="salary" type="number" required placeholder="Salary PKR">' +
        '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Add Employee</button>' +
      '</form>' +
      '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>Name</th><th>Role</th><th>Salary</th><th>Attendance</th><th>Leave Request</th></tr></thead><tbody>' +
      state.employees.map(function (emp) {
        return '<tr><td><b>' + esc(emp.name) + '</b></td><td>' + esc(emp.role) + '</td><td>' + fmt(emp.salary) + '</td>' +
          '<td><button class="sx-tag ' + (emp.attendance === 'Present' ? 'ok' : 'bad') + '" style="cursor:pointer" data-hr-att="' + emp.id + '">' + emp.attendance + ' (Toggle)</button></td>' +
          '<td>' + (emp.leave.indexOf('Pending') === 0 ? '<button class="sx-btn sx-btn-ghost sx-btn-sm" data-hr-lv="' + emp.id + '">Approve ' + esc(emp.leave) + '</button>' : '<span class="sx-tag">' + esc(emp.leave) + '</span>') + '</td></tr>';
      }).join('') +
      '</tbody></table></div>';

    document.getElementById('hr-add').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.employees.push({ id: Date.now(), name: fd.get('name'), role: fd.get('role'), dept: 'Operations', salary: Number(fd.get('salary') || 80000), attendance: 'Present', leave: 'None' });
      log('HR Employee hired: ' + fd.get('name'));
      SXDemo.toast('✅ Employee added to HR directory');
      renderHR(el);
    });
    document.getElementById('hr-run-pay').addEventListener('click', function () {
      state.txns.unshift({ id: Date.now(), date: new Date().toISOString().slice(0, 10), desc: 'Simulated Monthly Payroll (' + state.employees.length + ' staff)', type: 'Expense', amount: payroll });
      log('Payroll processed: ' + fmt(payroll));
      SXDemo.toast('💸 Payroll posted to Finance Ledger!');
    });
    el.querySelectorAll('[data-hr-att]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-hr-att'));
        state.employees.forEach(function (e) { if (e.id === id) e.attendance = e.attendance === 'Present' ? 'Absent' : 'Present'; });
        save(); renderHR(el);
      });
    });
    el.querySelectorAll('[data-hr-lv]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-hr-lv'));
        state.employees.forEach(function (e) { if (e.id === id) e.leave = 'Approved'; });
        log('Leave request approved'); SXDemo.toast('✅ Leave approved'); renderHR(el);
      });
    });
  }

  function renderFinance(el) {
    var inc = state.txns.filter(function (t) { return t.type === 'Income'; }).reduce(function (a, b) { return a + Number(b.amount); }, 0);
    var exp = state.txns.filter(function (t) { return t.type === 'Expense'; }).reduce(function (a, b) { return a + Number(b.amount); }, 0);
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>Finance &amp; Profit / Loss Ledger</h2><small>Record income &amp; expenses with instant P&amp;L calculation</small></div></div>' +
      '<div class="sx-kpi-grid">' +
        '<div class="sx-kpi"><small>Total Income</small><b>' + fmt(inc) + '</b></div>' +
        '<div class="sx-kpi"><small>Total Expenses</small><b>' + fmt(exp) + '</b></div>' +
        '<div class="sx-kpi"><small>Net Profit</small><b style="color:' + (inc >= exp ? 'var(--mint)' : 'var(--rose)') + '">' + fmt(inc - exp) + '</b></div>' +
      '</div>' +
      '<form id="fin-add" class="sx-row" style="margin-bottom:14px">' +
        '<input class="sx-input" style="flex:2;min-width:180px" name="desc" required placeholder="Transaction description">' +
        '<select class="sx-select" style="width:120px" name="type"><option>Income</option><option>Expense</option></select>' +
        '<input class="sx-input" style="width:140px" name="amount" type="number" required placeholder="Amount PKR">' +
        '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Record</button>' +
      '</form>' +
      '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>Date</th><th>Description</th><th>Type</th><th>Amount</th></tr></thead><tbody>' +
      state.txns.map(function (t) {
        return '<tr><td>' + esc(t.date) + '</td><td>' + esc(t.desc) + '</td><td><span class="sx-tag ' + (t.type === 'Income' ? 'ok' : 'bad') + '">' + t.type + '</span></td><td><b>' + fmt(t.amount) + '</b></td></tr>';
      }).join('') +
      '</tbody></table></div>';

    document.getElementById('fin-add').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.txns.unshift({ id: Date.now(), date: new Date().toISOString().slice(0, 10), desc: fd.get('desc'), type: fd.get('type'), amount: Number(fd.get('amount') || 0) });
      log('Finance ' + fd.get('type') + ': ' + fd.get('desc'));
      SXDemo.toast('✅ Transaction recorded!');
      renderFinance(el);
    });
  }

  function renderInventory(el) {
    var cats = ['All', 'Hardware', 'Software'];
    var list = state.products.filter(function (p) { return invFilter === 'All' || p.cat === invFilter; });
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>Inventory &amp; Stock Control</h2><small>Real-time Stock In / Stock Out with automatic low-stock alerts</small></div>' +
      '<div class="sx-tabs" style="margin:0">' + cats.map(function (c) { return '<button class="sx-tab ' + (invFilter === c ? 'active' : '') + '" data-icat="' + c + '">' + c + '</button>'; }).join('') + '</div></div>' +
      '<form id="inv-add" class="sx-row" style="margin-bottom:14px">' +
        '<input class="sx-input" style="flex:1;min-width:150px" name="name" required placeholder="Product Name">' +
        '<select class="sx-select" style="width:120px" name="cat"><option>Hardware</option><option>Software</option></select>' +
        '<input class="sx-input" style="width:120px" name="price" type="number" required placeholder="Price PKR">' +
        '<input class="sx-input" style="width:90px" name="stock" type="number" required placeholder="Qty">' +
        '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Add Product</button>' +
      '</form>' +
      '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>SKU</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Quick Adjust</th></tr></thead><tbody>' +
      list.map(function (p) {
        return '<tr><td style="font-family:var(--mono)">' + esc(p.sku) + '</td><td><b>' + esc(p.name) + '</b></td><td>' + esc(p.cat) + '</td><td>' + fmt(p.price) + '</td>' +
          '<td><span class="sx-tag ' + (p.stock <= 5 ? 'bad' : 'ok') + '">' + p.stock + (p.stock <= 5 ? ' Low!' : ' In Stock') + '</span></td>' +
          '<td><button class="sx-btn sx-btn-ghost sx-btn-sm" data-stk-in="' + p.id + '">+5 In</button> <button class="sx-btn sx-btn-ghost sx-btn-sm" data-stk-out="' + p.id + '">-1 Out</button></td></tr>';
      }).join('') +
      '</tbody></table></div>';

    el.querySelectorAll('[data-icat]').forEach(function (b) { b.addEventListener('click', function () { invFilter = b.getAttribute('data-icat'); renderInventory(el); }); });
    document.getElementById('inv-add').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.products.unshift({ id: Date.now(), sku: 'SKU-' + Math.floor(100 + Math.random() * 899), name: fd.get('name'), cat: fd.get('cat'), price: Number(fd.get('price')), stock: Number(fd.get('stock')) });
      log('Inventory item added: ' + fd.get('name')); SXDemo.toast('✅ Product added'); renderInventory(el);
    });
    el.querySelectorAll('[data-stk-in]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-stk-in'));
        state.products.forEach(function (p) { if (p.id === id) p.stock += 5; });
        save(); renderInventory(el);
      });
    });
    el.querySelectorAll('[data-stk-out]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-stk-out'));
        state.products.forEach(function (p) { if (p.id === id && p.stock > 0) p.stock -= 1; });
        save(); renderInventory(el);
      });
    });
  }

  function renderPOS(el) {
    var sub = posCart.reduce(function (a, i) { return a + i.price * i.qty; }, 0);
    var disc = Math.round(sub * (posDiscount / 100));
    var tax = Math.round((sub - disc) * (posTax / 100));
    var grand = sub - disc + tax;

    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>Point of Sale (POS) &amp; Demo Invoicing</h2><small>Click items to add to cart — checkout auto-updates Inventory &amp; Finance Ledger!</small></div></div>' +
      '<div class="sx-grid2">' +
        '<div class="sx-card"><h3>Product Catalog</h3><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px">' +
          state.products.map(function (p) {
            return '<div style="padding:12px;border-radius:10px;background:rgba(255,255,255,.04);border:1px solid var(--line);display:flex;flex-direction:column;gap:6px">' +
              '<b style="font-size:.84rem">' + esc(p.name) + '</b>' +
              '<span style="color:var(--cyan);font-weight:700;font-size:.82rem">' + fmt(p.price) + '</span>' +
              '<small style="color:var(--titanium)">Stock: ' + p.stock + '</small>' +
              '<button class="sx-btn sx-btn-primary sx-btn-sm" data-pos-add="' + p.id + '" ' + (p.stock < 1 ? 'disabled' : '') + '>+ Add to Cart</button>' +
            '</div>';
          }).join('') +
        '</div></div>' +
        '<div class="sx-card"><h3>Live Cart &amp; Invoice</h3>' +
          (posCart.length === 0 ? '<p style="color:var(--titanium);font-size:.84rem">Click any product on the left to start billing.</p>' :
            posCart.map(function (c) {
              return '<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--line);font-size:.82rem">' +
                '<span><b>' + esc(c.name) + '</b> × ' + c.qty + '</span>' +
                '<span>' + fmt(c.price * c.qty) + ' <button class="sx-btn sx-btn-ghost sx-btn-sm" data-pos-rm="' + c.id + '">×</button></span>' +
              '</div>';
            }).join('')) +
          '<div class="sx-row" style="margin-top:12px">' +
            '<label style="font-size:.74rem;color:var(--titanium)">Discount %<input class="sx-input" style="width:76px" id="pos-disc" type="number" value="' + posDiscount + '"></label>' +
            '<label style="font-size:.74rem;color:var(--titanium)">Tax %<input class="sx-input" style="width:76px" id="pos-tax" type="number" value="' + posTax + '"></label>' +
          '</div>' +
          '<div style="margin-top:12px;padding:12px;border-radius:10px;background:rgba(0,229,255,.07);border:1px solid rgba(0,229,255,.25);font-size:.84rem;display:grid;gap:4px">' +
            '<div style="display:flex;justify-content:space-between"><span>Subtotal</span><b>' + fmt(sub) + '</b></div>' +
            '<div style="display:flex;justify-content:space-between"><span>Discount (' + posDiscount + '%)</span><span>-' + fmt(disc) + '</span></div>' +
            '<div style="display:flex;justify-content:space-between"><span>Tax (' + posTax + '%)</span><span>+' + fmt(tax) + '</span></div>' +
            '<div style="display:flex;justify-content:space-between;font-size:1.05rem;color:var(--cyan);padding-top:6px;border-top:1px solid var(--line)"><b>Grand Total</b><b>' + fmt(grand) + '</b></div>' +
          '</div>' +
          '<button class="sx-btn sx-btn-cyan" style="width:100%;margin-top:12px" id="pos-inv" ' + (posCart.length === 0 ? 'disabled' : '') + '>🧾 Generate Demo Invoice &amp; Sync ERP</button>' +
          '<div id="pos-receipt" style="margin-top:10px"></div>' +
        '</div>' +
      '</div>';

    el.querySelectorAll('[data-pos-add]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-pos-add'));
        var p = state.products.find(function (x) { return x.id === id; });
        if (!p || p.stock < 1) return;
        var ex = posCart.find(function (x) { return x.id === id; });
        if (ex) ex.qty++; else posCart.push({ id: p.id, name: p.name, price: p.price, qty: 1 });
        renderPOS(el);
      });
    });
    el.querySelectorAll('[data-pos-rm]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-pos-rm'));
        posCart = posCart.filter(function (x) { return x.id !== id; });
        renderPOS(el);
      });
    });
    document.getElementById('pos-disc').addEventListener('change', function (e) { posDiscount = Math.max(0, Math.min(50, Number(e.target.value) || 0)); renderPOS(el); });
    document.getElementById('pos-tax').addEventListener('change', function (e) { posTax = Math.max(0, Math.min(30, Number(e.target.value) || 0)); renderPOS(el); });
    document.getElementById('pos-inv').addEventListener('click', function () {
      var invNo = 'INV-' + Math.floor(10000 + Math.random() * 89999);
      posCart.forEach(function (c) {
        state.products.forEach(function (p) { if (p.id === c.id) p.stock = Math.max(0, p.stock - c.qty); });
      });
      state.txns.unshift({ id: Date.now(), date: new Date().toISOString().slice(0, 10), desc: 'POS Sale ' + invNo, type: 'Income', amount: grand });
      log('POS Invoice ' + invNo + ' generated (' + fmt(grand) + ')');
      posCart = [];
      SXDemo.toast('🧾 Invoice ' + invNo + ' generated & synced to Finance + Inventory!');
      renderPOS(el);
      var rc = document.getElementById('pos-receipt');
      if (rc) rc.innerHTML = '<div class="sx-tag ok">✅ Demo Invoice ' + invNo + ' Paid (' + fmt(grand) + ') — Stock &amp; Revenue updated!</div>';
    });
  }

  function renderProjects(el) {
    var cols = ['Backlog', 'In Progress', 'Review', 'Done'];
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>Project Management Kanban</h2><small>Create tasks &amp; advance deliverables across stages</small></div></div>' +
      '<form id="prj-add" class="sx-row" style="margin-bottom:14px">' +
        '<input class="sx-input" style="flex:1;min-width:160px" name="title" required placeholder="Task / Project Title">' +
        '<input class="sx-input" style="width:140px" name="client" required placeholder="Client">' +
        '<input class="sx-input" style="width:140px" name="due" type="date" value="2027-01-10">' +
        '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Add Task</button>' +
      '</form>' +
      '<div class="sx-kanban">' +
        cols.map(function (col) {
          var items = state.projects.filter(function (p) { return p.stage === col; });
          return '<div class="sx-kcol"><h4>' + col + ' <span>' + items.length + '</span></h4>' +
            items.map(function (p) {
              var nextIdx = (cols.indexOf(col) + 1) % cols.length;
              return '<div class="sx-kitem"><b>' + esc(p.title) + '</b><div style="color:var(--titanium);font-size:.72rem;margin:4px 0">' + esc(p.client) + ' · Due ' + esc(p.due) + '</div>' +
                '<button class="sx-btn sx-btn-ghost sx-btn-sm" data-prj-mv="' + p.id + '" data-next="' + cols[nextIdx] + '">Move → ' + cols[nextIdx] + '</button></div>';
            }).join('') +
          '</div>';
        }).join('') +
      '</div>';

    document.getElementById('prj-add').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.projects.unshift({ id: Date.now(), title: fd.get('title'), client: fd.get('client'), owner: 'Adnan', due: fd.get('due'), stage: 'Backlog' });
      log('Project task created: ' + fd.get('title')); renderProjects(el);
    });
    el.querySelectorAll('[data-prj-mv]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-prj-mv'));
        var nx = b.getAttribute('data-next');
        state.projects.forEach(function (p) { if (p.id === id) p.stage = nx; });
        log('Project moved to ' + nx); renderProjects(el);
      });
    });
  }

  function renderSchool(el) {
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>School &amp; Academy Management ERP</h2><small>Admissions, attendance, automated WhatsApp fee alerts &amp; exam results</small></div></div>' +
      '<form id="sch-add" class="sx-row" style="margin-bottom:14px">' +
        '<input class="sx-input" style="flex:1;min-width:150px" name="name" required placeholder="Student Name">' +
        '<input class="sx-input" style="width:120px" name="grade" required placeholder="Grade 10">' +
        '<input class="sx-input" style="width:120px" name="fee" type="number" value="12500">' +
        '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Admit Student</button>' +
      '</form>' +
      '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>Roll #</th><th>Student</th><th>Class</th><th>Attendance</th><th>Fee Status</th><th>Exam</th><th>Action</th></tr></thead><tbody>' +
      state.students.map(function (s) {
        return '<tr><td style="font-family:var(--mono)">' + esc(s.roll) + '</td><td><b>' + esc(s.name) + '</b></td><td>' + esc(s.grade) + '</td>' +
          '<td><button class="sx-tag ' + (s.attendance === 'Present' ? 'ok' : 'bad') + '" style="cursor:pointer" data-sch-att="' + s.id + '">' + s.attendance + '</button></td>' +
          '<td><span class="sx-tag ' + (s.feeStatus === 'Paid' ? 'ok' : 'warn') + '">' + s.feeStatus + ' (' + fmt(s.fee) + ')</span></td>' +
          '<td>' + esc(s.exam) + '</td>' +
          '<td><button class="sx-btn sx-btn-ghost sx-btn-sm" data-sch-fee="' + s.id + '">' + (s.feeStatus === 'Paid' ? 'Receipt' : 'Mark Paid + Alert') + '</button></td></tr>';
      }).join('') +
      '</tbody></table></div>';

    document.getElementById('sch-add').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.students.unshift({ id: Date.now(), roll: 'SN-' + Math.floor(1004 + Math.random() * 899), name: fd.get('name'), grade: fd.get('grade'), attendance: 'Present', fee: Number(fd.get('fee') || 12000), feeStatus: 'Pending', exam: 'New' });
      log('Student admitted: ' + fd.get('name')); SXDemo.toast('🎓 New student admitted!'); renderSchool(el);
    });
    el.querySelectorAll('[data-sch-att]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-sch-att'));
        state.students.forEach(function (s) { if (s.id === id) s.attendance = s.attendance === 'Present' ? 'Absent' : 'Present'; });
        save(); renderSchool(el);
      });
    });
    el.querySelectorAll('[data-sch-fee]').forEach(function (b) {
      b.addEventListener('click', function () {
        var id = Number(b.getAttribute('data-sch-fee'));
        state.students.forEach(function (s) {
          if (s.id === id && s.feeStatus !== 'Paid') {
            s.feeStatus = 'Paid';
            state.txns.unshift({ id: Date.now(), date: new Date().toISOString().slice(0, 10), desc: 'School Fee — ' + s.name, type: 'Income', amount: s.fee });
            SXDemo.toast('✅ Fee marked Paid & WhatsApp receipt simulated for ' + s.name);
          }
        });
        save(); renderSchool(el);
      });
    });
  }

  function renderLaw(el) {
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>Law Firm Case &amp; Hearing Management</h2><small>Client cases, court hearing calendar, legal documents &amp; retainer billing</small></div></div>' +
      '<form id="law-add" class="sx-row" style="margin-bottom:14px">' +
        '<input class="sx-input" style="flex:1;min-width:140px" name="client" required placeholder="Client Name">' +
        '<input class="sx-input" style="flex:1;min-width:150px" name="title" required placeholder="Case Title">' +
        '<input class="sx-input" style="width:140px" name="hearing" type="date" value="2027-01-12">' +
        '<button class="sx-btn sx-btn-primary sx-btn-sm" type="submit">+ Add Case</button>' +
      '</form>' +
      '<div class="sx-table-wrap"><table class="sx-table"><thead><tr><th>Case #</th><th>Client</th><th>Matter</th><th>Next Hearing</th><th>Documents</th><th>Retainer</th></tr></thead><tbody>' +
      state.cases.map(function (c) {
        return '<tr><td style="font-family:var(--mono)">' + esc(c.code) + '</td><td><b>' + esc(c.client) + '</b></td><td>' + esc(c.title) + '<br><small style="color:var(--titanium)">' + esc(c.court) + '</small></td><td><span class="sx-tag warn">' + esc(c.hearing) + '</span></td><td>' + esc(c.docs) + '</td><td>' + fmt(c.fee) + '</td></tr>';
      }).join('') +
      '</tbody></table></div>';

    document.getElementById('law-add').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.cases.unshift({ id: Date.now(), code: 'LF-2026-' + Math.floor(20 + Math.random() * 79), client: fd.get('client'), title: fd.get('title'), court: 'High Court', hearing: fd.get('hearing'), docs: 'Petition Uploaded', fee: 120000, status: 'Active' });
      log('Law case opened: ' + fd.get('title')); SXDemo.toast('⚖️ Case added to Hearing Calendar'); renderLaw(el);
    });
  }

  function renderReports(el) {
    var totalPipeline = state.leads.reduce(function (a, b) { return a + Number(b.value); }, 0);
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>Unified Executive Reports</h2><small>Cross-module KPI snapshot ready for board meetings</small></div>' +
      '<button class="sx-btn sx-btn-cyan sx-btn-sm" id="rep-csv">⬇ Export Demo CSV</button></div>' +
      '<div class="sx-kpi-grid">' +
        '<div class="sx-kpi"><small>CRM Pipeline Value</small><b>' + fmt(totalPipeline) + '</b></div>' +
        '<div class="sx-kpi"><small>Enrolled Students</small><b>' + state.students.length + '</b></div>' +
        '<div class="sx-kpi"><small>Active Legal Cases</small><b>' + state.cases.length + '</b></div>' +
        '<div class="sx-kpi"><small>SKUs Tracked</small><b>' + state.products.length + '</b></div>' +
      '</div>';
    document.getElementById('rep-csv').addEventListener('click', function () {
      var csv = 'Date,Description,Type,Amount\n' + state.txns.map(function (t) { return [t.date, '"' + t.desc + '"', t.type, t.amount].join(','); }).join('\n');
      var a = document.createElement('a');
      a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
      a.download = 'softnexa-erp-demo-report.csv';
      a.click();
      SXDemo.toast('📥 Executive CSV exported!');
    });
  }

  function renderSettings(el) {
    el.innerHTML =
      '<div class="sx-panel-head"><div><h2>Workspace Settings</h2><small>Customize demo company name &amp; currency live</small></div></div>' +
      '<form id="set-frm" class="sx-card" style="max-width:460px;display:flex;flex-direction:column;gap:12px">' +
        '<label style="font-size:.8rem;color:var(--titanium)">Company Name<input class="sx-input" name="company" value="' + esc(state.company) + '"></label>' +
        '<label style="font-size:.8rem;color:var(--titanium)">Display Currency<select class="sx-select" name="currency"><option ' + (state.currency === 'PKR' ? 'selected' : '') + '>PKR</option><option ' + (state.currency === 'USD' ? 'selected' : '') + '>USD</option></select></label>' +
        '<button class="sx-btn sx-btn-primary" type="submit">Save Workspace Settings</button>' +
      '</form>';
    document.getElementById('set-frm').addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(e.target);
      state.company = fd.get('company') || 'SoftNexa Enterprise Suite';
      state.currency = fd.get('currency') || 'PKR';
      save(); SXDemo.toast('✅ Settings updated live!'); render();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (document.body.getAttribute('data-app') === 'software') render();
  });
})();
