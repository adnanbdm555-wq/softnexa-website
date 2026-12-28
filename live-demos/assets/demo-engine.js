/* ============================================================
   SoftNexa Global Demo Data Engine, WebGL 3D Portal & Hub
   ============================================================ */
(function () {
  'use strict';

  var STORAGE_PREFIX = 'sx_livedemo_v1_';

  window.SXDemo = {
    esc: function (s) {
      return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    },
    fmtPKR: function (n) {
      return 'PKR ' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
    },
    fmtUSD: function (n) {
      return '$' + Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
    },
    load: function (key, fallback) {
      try {
        var raw = localStorage.getItem(STORAGE_PREFIX + key);
        if (raw) return JSON.parse(raw);
      } catch (e) {}
      return JSON.parse(JSON.stringify(fallback));
    },
    save: function (key, val) {
      try {
        localStorage.setItem(STORAGE_PREFIX + key, JSON.stringify(val));
      } catch (e) {}
    },
    resetAll: function () {
      try {
        Object.keys(localStorage).forEach(function (k) {
          if (k.indexOf(STORAGE_PREFIX) === 0) localStorage.removeItem(k);
        });
      } catch (e) {}
      SXDemo.toast('↺ Demo data reset to fresh sample records!');
      setTimeout(function () { location.reload(); }, 500);
    },
    toast: function (msg) {
      var box = document.getElementById('sx-toasts');
      if (!box) return;
      var el = document.createElement('div');
      el.className = 'sx-toast';
      el.textContent = msg;
      box.appendChild(el);
      setTimeout(function () { el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 250); }, 3200);
    },
    openInquiry: function (serviceName, prefillMsg) {
      var modal = document.getElementById('sx-inquiry-modal');
      if (!modal) return;
      var sel = document.getElementById('sx-inq-service');
      var msg = document.getElementById('sx-inq-msg');
      var wa  = document.getElementById('sx-inq-wa');
      if (sel && serviceName) {
        for (var i = 0; i < sel.options.length; i++) {
          if (sel.options[i].value.toLowerCase().indexOf(serviceName.toLowerCase().slice(0, 6)) > -1) {
            sel.selectedIndex = i; break;
          }
        }
      }
      if (msg && prefillMsg) msg.value = prefillMsg;
      if (wa) {
        var wt = 'Hi SoftNexa! I just tested your "' + (serviceName || 'Live Demo') + '" sandbox and want a Free 48-Hour Scope Blueprint.';
        wa.href = 'https://wa.me/923355556290?text=' + encodeURIComponent(wt);
      }
      modal.classList.add('open');
    }
  };

  /* Three.js Ambient Titanium/Cyan Particle Field */
  function initWebGL() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (typeof THREE === 'undefined') return;
    var canvas = document.getElementById('sx-webgl');
    if (!canvas) return;
    try {
      var renderer = new THREE.WebGLRenderer({ canvas: canvas, alpha: true, antialias: false, powerPreference: 'low-power' });
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
      renderer.setSize(window.innerWidth, window.innerHeight);
      var scene = new THREE.Scene();
      var camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 1, 1000);
      camera.position.z = 220;

      var count = window.innerWidth < 768 ? 140 : 320;
      var geo = new THREE.BufferGeometry();
      var pos = new Float32Array(count * 3);
      var col = new Float32Array(count * 3);
      var c1 = new THREE.Color('#00E5FF'), c2 = new THREE.Color('#087BFF'), c3 = new THREE.Color('#795BFF');
      for (var i = 0; i < count; i++) {
        pos[i * 3] = (Math.random() - 0.5) * 520;
        pos[i * 3 + 1] = (Math.random() - 0.5) * 340;
        pos[i * 3 + 2] = (Math.random() - 0.5) * 260;
        var cc = i % 3 === 0 ? c1 : (i % 3 === 1 ? c2 : c3);
        col[i * 3] = cc.r; col[i * 3 + 1] = cc.g; col[i * 3 + 2] = cc.b;
      }
      geo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
      geo.setAttribute('color', new THREE.BufferAttribute(col, 3));
      var mat = new THREE.PointsMaterial({ size: 2.4, vertexColors: true, transparent: true, opacity: 0.72 });
      var pts = new THREE.Points(geo, mat);
      scene.add(pts);

      var raf = function () {
        requestAnimationFrame(raf);
        pts.rotation.y += 0.00075;
        pts.rotation.x += 0.00025;
        renderer.render(scene, camera);
      };
      raf();
      window.addEventListener('resize', function () {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
      });
    } catch (e) {}
  }

  /* Main Demo Center Hub (/live-demos/) */
  function renderHub() {
    var root = document.getElementById('sx-root');
    if (!root) return;
    var cards = [
      { slug: 'clinic-booking', ico: '🏥', title: 'CLINIC PATIENT SYSTEM', tag: 'Booking + Bank Transfer', desc: 'Interactive Clinic Booking Platform: Transparent consultation fees, live token slips, bank transfer receipt verification, printable QR codes & Clinic Desk.', bars: [70, 86, 78, 94, 88, 98] },
      { slug: 'software', ico: '🏢', title: 'SOFTWARE', tag: '8 Live ERP Modules', desc: 'Complete Business Management SaaS: CRM Pipeline, HR, Finance P&L, Inventory, POS Invoicing, Projects Kanban, School ERP & Law Firm Management.', bars: [45, 72, 58, 92, 81, 96] },
      { slug: 'websites', ico: '🌐', title: 'WEBSITES', tag: '8 Interactive Sites', desc: 'Test 8 working mini-websites (Corporate, Real Estate, Education, Restaurant, Booking, Portfolio, Landing Page, Web App) with Desktop/Tablet/Mobile switcher.', bars: [60, 84, 70, 88, 95, 78] },
      { slug: 'ecommerce', ico: '🛍️', title: 'E-COMMERCE', tag: 'Store + Admin ERP', desc: 'Full dual-interface E-Commerce ecosystem: Customer Storefront (search, cart, coupons, checkout) synced live with Admin Revenue, Inventory & COD Orders.', bars: [55, 68, 90, 74, 86, 98] },
      { slug: 'ai-automation', ico: '🤖', title: 'AI AUTOMATION', tag: '8 AI Modules + Flow', desc: 'AI Support Chat, Lead Scorer, Sales Assistant, Email Generator, Drag-and-Run Visual Workflow Builder, WhatsApp Simulator, Doc Extractor & Voice AI.', bars: [80, 95, 65, 92, 88, 100] },
      { slug: 'mobile-apps', ico: '📱', title: 'MOBILE APPS', tag: '3D Phone · 7 Apps', desc: 'Interactive 3D iPhone & Android simulator running 7 working apps: Shopping, Food Delivery, Ride Booking, Education, Business ERP, Healthcare & Support.', bars: [62, 78, 85, 72, 91, 84] },
      { slug: 'digital-marketing', ico: '📈', title: 'DIGITAL MARKETING', tag: '8 Live Calculators', desc: 'Marketing Command Center with SEO Audit simulator, Google & Meta Ads calculators, Social Calendar, Caption Generator, Email Builder, ROI & Funnel.', bars: [50, 70, 82, 94, 79, 92] },
      { slug: 'design-studio', ico: '🎨', title: 'DESIGN STUDIO', tag: '7 Live Editors', desc: 'Interactive Creative Studio: live editable Logo Studio, Brand Guidelines, UI/UX Layout Switcher, Social Post Designer, Ad Banner, Palettes & Typography.', bars: [75, 62, 88, 96, 80, 89] },
      { slug: 'video-production', ico: '🎬', title: 'VIDEO PRODUCTION', tag: 'Real Reels + Config', desc: 'Cinematic showcase of real SoftNexa video commercials & AI ads with category filters, full-screen player & Interactive Video Project Configurator.', bars: [68, 90, 76, 84, 97, 92] }
    ];

    root.innerHTML =
      '<section class="sx-hub-hero">' +
        '<span class="sx-badge-cyan">⚡ OBSIDIAN INTERACTIVE SANDBOX · ZERO SIGN-UP</span>' +
        '<h1>EXPERIENCE TECHNOLOGY IN ACTION</h1>' +
        '<p>Explore. Interact. Experience. Discover What SoftNexa Can Build — real working dashboards, live calculators, 3D mobile apps, AI workflows, and real video demos.</p>' +
        '<div class="sx-hub-stats">' +
          '<div class="sx-hub-stat"><b>8</b><span>Interactive Platforms</span></div>' +
          '<div class="sx-hub-stat"><b>50+</b><span>Working Modules</span></div>' +
          '<div class="sx-hub-stat"><b>2–3 Wks</b><span>Fixed-Price Delivery</span></div>' +
          '<div class="sx-hub-stat"><b>100%</b><span>Code Ownership</span></div>' +
        '</div>' +
      '</section>' +
      '<section class="sx-hub-grid" id="sx-hub-grid">' +
        cards.map(function (c) {
          var barsHtml = c.bars.map(function (h, idx) {
            return '<i style="height:' + h + '%;animation-delay:' + (idx * 0.25) + 's"></i>';
          }).join('');
          return '<article class="sx-hub-card" data-tilt>' +
            '<div class="sx-hub-card-top">' +
              '<div class="sx-hub-ico">' + c.ico + '</div>' +
              '<span class="sx-pill-live"><i></i>' + c.tag + '</span>' +
            '</div>' +
            '<div class="sx-hub-preview">' +
              '<div style="display:flex;justify-content:space-between;font-family:var(--mono);font-size:.68rem;color:var(--titanium)"><span>/live-demos/' + c.slug + '/</span><span style="color:var(--mint)">● READY</span></div>' +
              '<div class="sx-hub-bars">' + barsHtml + '</div>' +
            '</div>' +
            '<h2>' + c.title + '</h2>' +
            '<p>' + c.desc + '</p>' +
            '<div class="sx-hub-actions">' +
              '<a class="sx-btn sx-btn-primary" style="flex:1" href="/live-demos/' + c.slug + '/">Explore Demo →</a>' +
              '<button type="button" class="sx-btn sx-btn-ghost sx-btn-sm" onclick="SXDemo.openInquiry(\'' + c.title + '\')">Quote</button>' +
            '</div>' +
          '</article>';
        }).join('') +
      '</section>';

    // 3D Tilt on hover
    document.querySelectorAll('[data-tilt]').forEach(function (card) {
      card.addEventListener('mousemove', function (e) {
        var r = card.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - 0.5;
        var y = (e.clientY - r.top) / r.height - 0.5;
        card.style.transform = 'rotateY(' + (x * 10) + 'deg) rotateX(' + (-y * 10) + 'deg) translateY(-4px)';
      });
      card.addEventListener('mouseleave', function () {
        card.style.transform = '';
      });
    });

    if (typeof gsap !== 'undefined') {
      gsap.from('.sx-hub-card', { y: 26, opacity: 0, duration: 0.6, stagger: 0.06, ease: 'power3.out' });
    }
  }

  /* Wire Global Topbar & Inquiry Modal */
  function initGlobalUI() {
    var resetBtn = document.getElementById('sx-reset-demo');
    if (resetBtn) resetBtn.addEventListener('click', SXDemo.resetAll);

    var openBtn = document.getElementById('sx-open-inquiry');
    if (openBtn) openBtn.addEventListener('click', function () {
      SXDemo.openInquiry(openBtn.getAttribute('data-service') || 'Custom Software');
    });

    var modal = document.getElementById('sx-inquiry-modal');
    var closeBtn = document.getElementById('sx-close-inquiry');
    if (closeBtn && modal) closeBtn.addEventListener('click', function () { modal.classList.remove('open'); });
    if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('open'); });

    var form = document.getElementById('sx-inquiry-form');
    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var st = document.getElementById('sx-inq-status');
        st.style.color = '#00E5FF';
        st.textContent = 'Sending project inquiry...';
        var fd = new FormData(form);
        var payload = {
          name: fd.get('name'),
          company: fd.get('company'),
          email: fd.get('email'),
          phone: fd.get('phone'),
          service: fd.get('service'),
          message: '[Live Demo Platform] ' + fd.get('message'),
          source: 'live_demos_' + (document.body.getAttribute('data-app') || 'hub')
        };
        fetch('/api/contact.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            if (j && (j.ok || j.success || j.id)) {
              st.style.color = '#10B981';
              st.textContent = '✅ Inquiry received! Our senior architect will contact you within 24 hours.';
              SXDemo.toast('✅ Project inquiry submitted to SoftNexa!');
              form.reset();
            } else {
              st.style.color = '#F59E0B';
              st.textContent = 'Saved! For instant reply, click WhatsApp below.';
            }
          })
          .catch(function () {
            st.style.color = '#F59E0B';
            st.textContent = 'Network note — click the green WhatsApp button below for instant response!';
          });
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initGlobalUI();
    initWebGL();
    var app = document.body.getAttribute('data-app') || '';
    if (app === '') renderHub();
    setTimeout(function () {
      var ld = document.getElementById('sx-loader');
      if (ld) ld.classList.add('done');
    }, 280);
  });
})();
