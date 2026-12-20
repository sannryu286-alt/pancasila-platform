/* Selaras - kuis: satu soal per layar, timer mundur, navigasi titik, kirim otomatis saat waktu habis */
(function () {
  'use strict';
  var form = document.getElementById('quizForm');
  if (!form) return;
  var steps = [].slice.call(form.querySelectorAll('.q-step'));
  var total = steps.length, cur = 0;
  var prev = document.getElementById('qPrev'), next = document.getElementById('qNext'), fin = document.getElementById('qFinish');
  var nowEl = document.getElementById('qNow'), timeEl = document.getElementById('qTime'), timerBox = document.getElementById('qTimer');
  var note = document.getElementById('qNote'), dots = document.getElementById('qDots');
  var bar = document.querySelector('#qProg span');
  var left = parseInt(form.dataset.remaining, 10) || 0, warned = false, submitted = false;

  steps.forEach(function (s, i) {
    var b = document.createElement('button');
    b.type = 'button'; b.textContent = i + 1; b.setAttribute('aria-label', 'Soal ' + (i + 1));
    b.addEventListener('click', function () { show(i); });
    dots.appendChild(b);
  });
  var dotEls = [].slice.call(dots.children);

  function answered(i) { return !!steps[i].querySelector('input:checked'); }
  function countAnswered() { return steps.filter(function (_, i) { return answered(i); }).length; }
  function show(i) {
    cur = Math.max(0, Math.min(total - 1, i));
    steps.forEach(function (s, k) { s.classList.toggle('is-active', k === cur); });
    nowEl.textContent = cur + 1;
    prev.disabled = cur === 0;
    next.hidden = cur === total - 1;
    fin.hidden = cur !== total - 1;
    note.textContent = '';
    paint();
  }
  function paint() {
    dotEls.forEach(function (d, k) {
      d.classList.toggle('is-cur', k === cur);
      d.classList.toggle('is-done', answered(k));
    });
    [].forEach.call(form.querySelectorAll('.opt'), function (l) { l.classList.toggle('sel', l.querySelector('input').checked); }); // cadangan bagi browser tanpa :has()
    if (bar) bar.style.width = Math.round(countAnswered() / total * 100) + '%';
  }
  function send() { if (submitted) return; submitted = true; form.submit(); }
  function fmt(s) { return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); }

  prev.addEventListener('click', function () { show(cur - 1); });
  next.addEventListener('click', function () { show(cur + 1); });
  var confirmed = false;
  fin.addEventListener('click', function () {
    var rest = total - countAnswered();
    if (rest > 0 && !confirmed) {
      confirmed = true;
      note.textContent = 'Masih ada ' + rest + ' soal belum dijawab. Tekan "Kirim jawaban" sekali lagi untuk tetap mengirim.';
      return;
    }
    send();
  });
  form.addEventListener('change', function () { confirmed = false; paint(); });
  // Pintasan keyboard: tombol 1-4 atau A-D memilih jawaban pada soal aktif
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    var map = { '1': 0, '2': 1, '3': 2, '4': 3, a: 0, b: 1, c: 2, d: 3 };
    var idx = map[e.key.toLowerCase()];
    if (idx === undefined) return;
    var radios = steps[cur].querySelectorAll('input[type=radio]');
    if (radios[idx]) { radios[idx].checked = true; paint(); }
  });

  function tick() {
    timeEl.textContent = fmt(Math.max(left, 0));
    if (left <= 60 && !warned) { warned = true; timerBox.classList.add('warn'); if (window.toast) window.toast('Sisa waktu 1 menit.', 'warn'); }
    if (left <= 0) { note.textContent = 'Waktu habis. Jawabanmu dikirim otomatis…'; send(); return; }
    left--; setTimeout(tick, 1000);
  }
  show(0); tick();
})();
