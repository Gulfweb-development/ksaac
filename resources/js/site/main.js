(function () {
  'use strict';

  var site = document.querySelector('.site');
  var rtl = (document.documentElement.getAttribute('dir') || 'rtl') !== 'ltr';
  var dirSign = rtl ? 1 : -1;
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Hero slideshow ---------- */
  var hs = document.querySelector('.hs');
  if (hs) {
    var track = hs.querySelector('.slides');
    var slides = hs.querySelectorAll('.slide');
    var dots = hs.querySelectorAll('.dot');
    var counter = hs.querySelector('.sctr');
    var pauseBtn = hs.querySelector('[data-action="pause"]');
    var total = slides.length;
    var current = 0;
    var paused = false;
    var timer = null;

    function show(i) {
      current = (i + total) % total;
      track.style.transform = 'translateX(' + (dirSign * current * 100) + '%)';
      for (var k = 0; k < total; k++) {
        var on = k === current;
        slides[k].classList.toggle('on', on);
        slides[k].setAttribute('aria-hidden', on ? 'false' : 'true');
        if (dots[k]) {
          dots[k].classList.toggle('on', on);
          dots[k].setAttribute('aria-current', on ? 'true' : 'false');
        }
      }
      if (counter) counter.textContent = '0' + (current + 1) + ' / 0' + total;
    }

    function start() {
      stop();
      if (!paused && !reduceMotion) timer = setInterval(function () { show(current + 1); }, 5500);
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }

    hs.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-action]');
      if (!btn) return;
      var a = btn.getAttribute('data-action');
      if (a === 'next') { show(current + 1); start(); }
      else if (a === 'prev') { show(current - 1); start(); }
      else if (a === 'go') { show(parseInt(btn.getAttribute('data-i'), 10) || 0); start(); }
      else if (a === 'pause') {
        paused = !paused;
        btn.querySelector('.ic-play').hidden = !paused;
        btn.querySelector('.ic-pause').hidden = paused;
        btn.setAttribute('aria-label', paused ? (rtl ? 'تشغيل العرض' : 'Play slideshow') : (rtl ? 'إيقاف العرض مؤقتاً' : 'Pause slideshow'));
        paused ? stop() : start();
      }
    });

    /* swipe on touch screens */
    var x0 = null;
    hs.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    hs.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 50) { show((dx > 0) === rtl ? current + 1 : current - 1); start(); }
      x0 = null;
    });

    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
    show(0);
    start();
  }

  /* ---------- Advanced search panel ---------- */
  var advBtn = document.querySelector('.adv-btn');
  var advPanel = document.querySelector('.adv-panel');
  function setAdv(open) {
    if (!advPanel) return;
    advPanel.hidden = !open;
    advBtn.classList.toggle('on', open);
    advBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { var f = advPanel.querySelector('input'); if (f) f.focus(); }
  }
  document.querySelectorAll('[data-action="adv"]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.stopPropagation(); setAdv(advPanel.hidden); });
  });
  document.addEventListener('click', function (e) {
    if (advPanel && !advPanel.hidden && !e.target.closest('.adv')) setAdv(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && advPanel && !advPanel.hidden) { setAdv(false); advBtn.focus(); }
  });
  document.querySelectorAll('form[data-action="nosubmit"]').forEach(function (f) {
    f.addEventListener('submit', function (e) { e.preventDefault(); });
  });

  /* ---------- Newsletter ---------- */
  var nlForm = document.querySelector('form[data-action="subscribe"]');
  if (nlForm) {
    nlForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var ok = document.querySelector('.nl-ok');
      if (ok) ok.hidden = false;
      nlForm.reset();
    });
  }

  /* ---------- Mobile menu ---------- */
  var menuBtn = document.querySelector('.menu-btn');
  if (menuBtn && site) {
    menuBtn.setAttribute('aria-expanded', 'false');
    menuBtn.addEventListener('click', function () {
      var open = !site.classList.contains('nav-open');
      site.classList.toggle('nav-open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuBtn.setAttribute('aria-label', open ? (rtl ? 'إغلاق القائمة' : 'Close menu') : (rtl ? 'فتح القائمة' : 'Open menu'));
    });
  }
  /* ---------- Kids stories: dots follow the swipe position ---------- */
  var row = document.querySelector('.stories');
  var sdots = document.querySelectorAll('.story-dots span');
  if (row && sdots.length) {
    var cards = row.querySelectorAll('.story');
    row.addEventListener('scroll', function () {
      var box = row.getBoundingClientRect(), best = 0, bestD = Infinity;
      for (var k = 0; k < cards.length; k++) {
        var r = cards[k].getBoundingClientRect();
        var d = rtl ? Math.abs(r.right - (box.right - 22)) : Math.abs(r.left - (box.left + 22));
        if (d < bestD) { bestD = d; best = k; }
      }
      for (var n = 0; n < sdots.length; n++) sdots[n].classList.toggle('on', n === best);
    }, { passive: true });
  }
})();
