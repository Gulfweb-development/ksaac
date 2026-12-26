/* KSAAC — inner-page behaviour: list filters, contact form, share buttons. */
(function () {
  'use strict';

  /* ---------- Filter + search + sort (publications, news, events) ---------- */
  document.querySelectorAll('[data-filter-scope]').forEach(function (scope) {
    var list = scope.querySelector('[data-items]');
    var items = Array.prototype.slice.call(scope.querySelectorAll('[data-items] [data-cat]'));
    var chips = scope.querySelectorAll('.fchip, .catbtn');
    var input = scope.querySelector('[data-search-input]');
    var sort = scope.querySelector('[data-sort]');
    var empty = scope.querySelector('[data-empty]');
    var line = scope.querySelector('[data-result-line]');
    var clear = scope.querySelector('.clear-filters');
    var total = items.length;
    var unit = line ? line.textContent.replace(/^عرض\s+\d+\s+/, '') : '';
    var current = 'all';

    function apply() {
      var q = input ? input.value.trim() : '';
      var shown = 0;
      items.forEach(function (el) {
        var okCat = current === 'all' || el.getAttribute('data-cat') === current;
        var okQ = !q || (el.getAttribute('data-search') || '').indexOf(q) !== -1;
        var show = okCat && okQ;
        el.hidden = !show;
        if (show) shown++;
      });
      if (empty) empty.classList.toggle('show', shown === 0);
      if (line) line.textContent = shown === total ? 'عرض ' + total + ' ' + unit : 'نتائج: ' + shown + ' من ' + total;
      if (clear) clear.hidden = current === 'all' && !q;
    }

    function order() {
      if (!sort || !list) return;
      var how = sort.value;
      var sorted = items.slice().sort(function (a, b) {
        if (how === 'title') return (a.getAttribute('data-title') || '').localeCompare(b.getAttribute('data-title') || '', 'ar');
        var ya = +a.getAttribute('data-year') || 0, yb = +b.getAttribute('data-year') || 0;
        if (!ya || !yb) return (yb ? 1 : 0) - (ya ? 1 : 0); /* undated items always go last */
        return how === 'oldest' ? ya - yb : yb - ya;
      });
      sorted.forEach(function (el) { list.appendChild(el); });
    }

    chips.forEach(function (c) {
      c.setAttribute('aria-pressed', c.classList.contains('on') ? 'true' : 'false');
      c.addEventListener('click', function () {
        current = c.getAttribute('data-filter');
        chips.forEach(function (x) {
          var on = x === c;
          x.classList.toggle('on', on);
          x.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        apply();
      });
    });
    if (input) input.addEventListener('input', apply);
    if (sort) sort.addEventListener('change', order);
    scope.querySelectorAll('[data-reset]').forEach(function (r) {
      r.addEventListener('click', function () {
        if (input) input.value = '';
        if (chips[0]) chips[0].click(); else apply();
      });
    });
    order();
    apply();
  });

  /* ---------- Share buttons ---------- */
  var url = encodeURIComponent(location.href);
  var title = encodeURIComponent(document.title);
  var targets = {
    x: 'https://twitter.com/intent/tweet?url=' + url + '&text=' + title,
    facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + url,
    whatsapp: 'https://wa.me/?text=' + title + '%20' + url,
    linkedin: 'https://www.linkedin.com/sharing/share-offsite/?url=' + url
  };
  document.querySelectorAll('[data-share]').forEach(function (b) {
    var k = b.getAttribute('data-share');
    if (targets[k]) { b.href = targets[k]; b.target = '_blank'; b.rel = 'noopener'; return; }
    if (k === 'copy') b.addEventListener('click', function () {
      var done = function () { var m = b.parentNode.querySelector('.copied'); if (m) { m.hidden = false; setTimeout(function () { m.hidden = true; }, 2500); } };
      if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(done, done); else done();
    });
  });

  /* Purchase form: Livewire component site.purchase-form (book summary, upload name, validation). */
  document.querySelectorAll('.copy[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var done = function () { var m = b.closest('.bank-card').querySelector('.copied'); if (m) { m.hidden = false; setTimeout(function () { m.hidden = true; }, 2000); } };
      if (navigator.clipboard) navigator.clipboard.writeText(b.getAttribute('data-copy')).then(done, done); else done();
    });
  });

  /* ---------- Header search → information center ---------- */
  document.querySelectorAll('.util .search input').forEach(function (inp) {
    inp.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && inp.value.trim()) location.href = (document.documentElement.lang === 'en' ? '/en' : '') + '/library?q=' + encodeURIComponent(inp.value.trim());
    });
  });

  /* ---------- Story reader ---------- */
  var reader = document.querySelector('[data-reader]');
  if (reader) {
    var thumbs = Array.prototype.slice.call(reader.querySelectorAll('.rthumb'));
    var srcs = thumbs.map(function (t) { return t.querySelector('img').getAttribute('src'); });
    var img = reader.querySelector('[data-r-img]');
    var count = reader.querySelector('[data-r-count]');
    var bar = reader.querySelector('[data-r-bar]');
    var prev = reader.querySelector('[data-r="prev"]'), next = reader.querySelector('[data-r="next"]');
    var title = reader.getAttribute('aria-label');
    var cur = 0, n = srcs.length;
    var fwd = getComputedStyle(reader).direction === 'rtl' ? 1 : -1;
    function go(i) {
      if (i < 0 || i >= n) return;
      cur = i;
      img.classList.add('loading');
      img.onload = function () { img.classList.remove('loading'); };
      img.src = srcs[i];
      img.alt = (reader.getAttribute('data-alt') || 'الصفحة :page من قصة :title').replace(':page', i + 1).replace(':title', title);
      count.textContent = (reader.getAttribute('data-count') || 'الصفحة :page من :total').replace(':page', i + 1).replace(':total', n);
      bar.style.width = ((i + 1) / n * 100) + '%';
      prev.disabled = i === 0; next.disabled = i === n - 1;
      thumbs.forEach(function (t, k) { t.classList.toggle('on', k === i); if (k === i) t.setAttribute('aria-current', 'page'); else t.removeAttribute('aria-current'); });
      thumbs[i].scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
      if (i + 1 < n) { var pre = new Image(); pre.src = srcs[i + 1]; }
    }
    prev.addEventListener('click', function () { go(cur - 1); });
    next.addEventListener('click', function () { go(cur + 1); });
    thumbs.forEach(function (t, k) { t.addEventListener('click', function () { go(k); }); });
    document.addEventListener('keydown', function (e) {
      if (/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
      if (e.key === 'ArrowLeft') { go(cur + fwd); e.preventDefault(); }   /* RTL: left = forward */
      if (e.key === 'ArrowRight') { go(cur - fwd); e.preventDefault(); }
    });
    var sx = null;
    reader.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    reader.addEventListener('touchend', function (e) {
      if (sx === null) return; var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 50) go(dx > 0 ? cur + fwd : cur - fwd); sx = null;
    });
    var full = reader.querySelector('[data-r="full"]');
    if (full) full.addEventListener('click', function () {
      if (document.fullscreenElement) document.exitFullscreen(); else if (reader.requestFullscreen) reader.requestFullscreen();
    });
    go(0);
  }
})();

/* ---------- Print button (details pages) ---------- */
document.querySelectorAll('[data-print]').forEach(function (b) {
  b.addEventListener('click', function () { window.print(); });
});

/* ---------- Hero slides: hidden slides can't take keyboard focus ---------- */
(function () {
  var slides = document.querySelectorAll('.hs .slide');
  if (!slides.length) return;
  var sync = function (s) { if (s.getAttribute('aria-hidden') === 'true') s.setAttribute('inert', ''); else s.removeAttribute('inert'); };
  slides.forEach(function (s) {
    sync(s);
    new MutationObserver(function () { sync(s); }).observe(s, { attributes: true, attributeFilter: ['aria-hidden'] });
  });
})();

/* ---------- Server-side list search (news, publications): results update while typing ----------
   <form data-live-search> is a normal GET form (Enter works without JS). While typing in q (or changing a
   <select>, e.g. sort), the page for the new query is fetched and its [data-live-part] blocks replace the current ones; the URL follows. */
document.querySelectorAll('form[data-live-search]').forEach(function (form) {
  var timer, ctrl;
  function update(delay) {
    clearTimeout(timer);
    timer = setTimeout(function () {
      var params = new URLSearchParams(new FormData(form));
      if (!params.get('q')) params.delete('q');
      var url = form.action + (params.toString() ? '?' + params : '');
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      fetch(url, { signal: ctrl.signal })
        .then(function (r) { return r.text(); })
        .then(function (html) {
          var next = new DOMParser().parseFromString(html, 'text/html');
          document.querySelectorAll('[data-live-part]').forEach(function (part) {
            var fresh = next.querySelector('[data-live-part="' + part.getAttribute('data-live-part') + '"]');
            if (fresh) part.replaceWith(fresh);
          });
          history.replaceState(null, '', url);
        })
        .catch(function () {});
    }, delay);
  }
  form.addEventListener('input', function (e) { if (e.target.name === 'q') update(350); });
  form.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT') update(0); });
});
