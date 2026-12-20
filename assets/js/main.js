/* Selaras v2 - interaksi inti */
(function () {
  'use strict';
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Toast
  var box = document.getElementById('toasts');
  window.toast = function (msg, type) {
    if (!box) return;
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'info');
    t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 420); }, 4600);
  };
  if (box && box.dataset.flash) {
    try { JSON.parse(box.dataset.flash).forEach(function (f, i) { setTimeout(function () { window.toast(f.msg, f.type); }, 1300 + i * 300); }); } catch (e) {}
  }

  // Pecah judul menjadi kata-kata bertopeng untuk animasi pembuka
  document.querySelectorAll('[data-split], .page-hero h1').forEach(function (h) {
    var i = 0;
    (function walk(node) {
      [].slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 3) {
          var frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(function (part) {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
            var w = document.createElement('span'); w.className = 'w';
            var inner = document.createElement('span'); inner.className = 'wi'; inner.style.setProperty('--i', i++); inner.textContent = part;
            w.appendChild(inner); frag.appendChild(w);
          });
          node.replaceChild(frag, n);
        } else if (n.nodeType === 1) walk(n);
      });
    })(h);
  });

  // Tirai: dipakai saat pindah halaman; preloader hanya sekali per sesi
  var curtain = document.getElementById('curtain');
  var pre = document.getElementById('preloader');
  var started = false;
  function start() {
    if (started) return; started = true;
    root.classList.add('ready');
    try { sessionStorage.setItem('seen', '1'); } catch (e) {}
  }
  function liftCurtain() {
    if (!curtain) { start(); return; }
    root.classList.remove('curtain-on');
    curtain.classList.add('exit');
    setTimeout(start, 350);
    setTimeout(function () {
      curtain.classList.remove('exit'); curtain.classList.add('reset');
      requestAnimationFrame(function () { requestAnimationFrame(function () { curtain.classList.remove('reset'); }); });
    }, 900);
  }
  function boot() {
    if (root.classList.contains('curtain-on')) { liftCurtain(); return; }
    if (pre && !root.classList.contains('no-pre')) {
      pre.classList.add('done');
      setTimeout(start, 650);
    } else start();
  }
  if (document.readyState === 'complete') setTimeout(boot, 350);
  else window.addEventListener('load', function () { setTimeout(boot, 350); });
  setTimeout(function () { if (!started) { if (pre) pre.classList.add('done'); root.classList.remove('curtain-on'); start(); } }, 3000);

  // Navbar: bayangan saat scroll + menu mobile
  var nav = document.getElementById('navbar');
  var onScroll = function () { if (nav) nav.classList.toggle('scrolled', window.scrollY > 8); };
  onScroll(); window.addEventListener('scroll', onScroll, { passive: true });
  var tg = document.getElementById('navToggle'), menu = document.getElementById('navMenu');
  if (tg && menu) {
    tg.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      tg.setAttribute('aria-expanded', open);
      tg.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { menu.classList.remove('open'); tg.setAttribute('aria-expanded', 'false'); } });
  }

  // Transisi antarhalaman: tirai naik menutup layar, lalu pindah
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
    if (a.target === '_blank' || a.hasAttribute('download') || a.origin !== location.origin) return;
    if (a.pathname === location.pathname && a.search === location.search) return;
    e.preventDefault();
    if (menu) menu.classList.remove('open');
    try { sessionStorage.setItem('curtain', '1'); } catch (x) {}
    if (reduce || !curtain) { location.href = a.href; return; }
    curtain.classList.add('cover');
    setTimeout(function () { location.href = a.href; }, 620);
  });
  window.addEventListener('pageshow', function (e) {
    if (e.persisted && curtain) { curtain.classList.remove('cover'); curtain.classList.add('reset'); root.classList.remove('curtain-on'); start(); }
  });

  // Tabs generik: [data-tabs] > [role=tab] + [role=tabpanel]
  document.querySelectorAll('[data-tabs]').forEach(function (rootEl) {
    var tabs = [].slice.call(rootEl.querySelectorAll('[role=tab]'));
    var useHash = rootEl.hasAttribute('data-hash');
    function show(id, push) {
      tabs.forEach(function (t) {
        var on = t.getAttribute('aria-controls') === id;
        t.setAttribute('aria-selected', on);
        t.tabIndex = on ? 0 : -1;
        var p = document.getElementById(t.getAttribute('aria-controls'));
        if (p) p.classList.toggle('is-active', on);
      });
      if (useHash && push) history.replaceState(null, '', '#' + id);
    }
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { show(t.getAttribute('aria-controls'), true); });
      t.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowDown' || e.key === 'ArrowRight' ? 1 : e.key === 'ArrowUp' || e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return; e.preventDefault();
        var n = tabs[(i + d + tabs.length) % tabs.length]; n.focus(); n.click();
      });
    });
    var start0 = useHash && location.hash && document.getElementById(location.hash.slice(1)) ? location.hash.slice(1) : tabs[0].getAttribute('aria-controls');
    show(start0, false);
  });

  // Kartu lima sila di beranda: buka satu, tutup yang lain
  var bands = document.querySelectorAll('.band');
  if (bands.length) {
    var openBand = function (b) { bands.forEach(function (x) { x.classList.toggle('is-open', x === b); }); };
    openBand(bands[2]);
    bands.forEach(function (b) {
      b.addEventListener('mouseenter', function () { if (window.matchMedia('(hover:hover)').matches) openBand(b); });
      b.addEventListener('focus', function () { openBand(b); });
      b.addEventListener('click', function (e) { if (!b.classList.contains('is-open')) { e.preventDefault(); e.stopPropagation(); openBand(b); } });
    });
  }

  // Form: tampil/sembunyi password + cegah kirim ganda
  document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var i = document.getElementById(btn.dataset.togglePass);
      var show = i.type === 'password'; i.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
    });
  });
  document.querySelectorAll('form[data-once]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var b = f.querySelector('button[type=submit]');
      if (b) { b.disabled = true; b.textContent = 'Memproses…'; }
    });
  });

  // Konfirmasi sebelum aksi berisiko (hapus, sembunyikan, dsb.)
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.matches && f.matches('form[data-confirm]') && !window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
  });
})();
