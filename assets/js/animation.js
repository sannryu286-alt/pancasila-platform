/* Selaras v2 - animasi berbasis scroll & pointer: reveal, counter, progress, parallax, sorot kursor */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Reveal bertahap
  var items = document.querySelectorAll('.reveal');
  items.forEach(function (el) { if (el.dataset.d) el.style.setProperty('--d', el.dataset.d + 'ms'); });
  if (!('IntersectionObserver' in window) || reduce) {
    items.forEach(function (el) { el.classList.add('in'); });
  } else {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: .12, rootMargin: '0px 0px -50px 0px' });
    items.forEach(function (el) { io.observe(el); });
  }

  // Counter (ease-out kuat agar terasa mahal)
  function count(el) {
    var end = parseInt(el.dataset.count, 10) || 0, t0 = null, dur = 1700;
    if (reduce) { el.textContent = end.toLocaleString('id-ID'); return; }
    function step(t) {
      if (!t0) t0 = t;
      var p = Math.min((t - t0) / dur, 1), eased = 1 - Math.pow(1 - p, 4);
      el.textContent = Math.round(end * eased).toLocaleString('id-ID');
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var counters = document.querySelectorAll('[data-count]');
  if ('IntersectionObserver' in window) {
    var co = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) { count(en.target); co.unobserve(en.target); } });
    }, { threshold: .5 });
    counters.forEach(function (c) { co.observe(c); });
  } else counters.forEach(count);

  // Progress bar
  document.querySelectorAll('[data-progress]').forEach(function (b) {
    var fill = b.querySelector('span'); if (!fill) return;
    var go = function () { fill.style.width = b.dataset.progress + '%'; };
    if ('IntersectionObserver' in window) {
      var po = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { go(); po.disconnect(); } });
      po.observe(b);
    } else go();
  });

  // Garis progres scroll + parallax lembut pada ornamen [data-parallax]
  var bar = document.getElementById('scrollProgress');
  var par = [].slice.call(document.querySelectorAll('[data-parallax]'));
  var ticking = false;
  function frame() {
    ticking = false;
    var y = window.scrollY, max = document.documentElement.scrollHeight - window.innerHeight;
    if (bar) bar.style.setProperty('--p', max > 0 ? Math.min(y / max, 1).toFixed(4) : 0);
    if (!reduce && y < window.innerHeight * 1.5) {
      par.forEach(function (el) { el.style.transform = 'translate3d(0,' + (y * parseFloat(el.dataset.parallax)).toFixed(1) + 'px,0)'; });
    }
  }
  function req() { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }
  window.addEventListener('scroll', req, { passive: true });
  window.addEventListener('resize', req);
  frame();

  // Sorot cahaya mengikuti kursor pada kartu (hanya perangkat dengan hover)
  if (!reduce && window.matchMedia('(hover:hover)').matches) {
    var raf = 0, tgt = null, ev = null;
    document.addEventListener('pointermove', function (e) {
      var t = e.target.closest && e.target.closest('.band,.card');
      if (!t) return;
      tgt = t; ev = e;
      if (!raf) raf = requestAnimationFrame(function () {
        raf = 0; var r = tgt.getBoundingClientRect();
        tgt.style.setProperty('--mx', ((ev.clientX - r.left) / r.width * 100).toFixed(1) + '%');
        tgt.style.setProperty('--my', ((ev.clientY - r.top) / r.height * 100).toFixed(1) + '%');
      });
    }, { passive: true });
  }
})();
