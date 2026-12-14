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

  /* ---------- Contact form ---------- */
  var form = document.querySelector('.cform');
  if (form) {
    var params = new URLSearchParams(location.search);
    if (params.get('subject') === 'purchase') {
      var sel = form.querySelector('#c-subject');
      if (sel) sel.value = 'طلب شراء مطبوعات';
    }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = null;
      form.querySelectorAll('[required]').forEach(function (f) {
        var ok = f.value.trim() !== '' && (f.type !== 'email' || /\S+@\S+\.\S+/.test(f.value));
        f.setAttribute('aria-invalid', ok ? 'false' : 'true');
        f.style.borderColor = ok ? '' : '#B4232F';
        if (!ok && !bad) bad = f;
      });
      if (bad) { bad.focus(); return; }
      form.querySelector('.form-ok').hidden = false;
      form.reset();
    });
  }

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

  /* ---------- Purchase form ---------- */
  var pform = document.querySelector('.pform');
  if (pform) {
    var sel = pform.querySelector('#p-book');
    var box = document.querySelector('[data-order]');
    var showBook = function () {
      var o = sel.options[sel.selectedIndex];
      var img = box.querySelector('img');
      if (!o || !o.value) { img.hidden = true; return; }
      img.src = o.getAttribute('data-img'); img.alt = ''; img.hidden = false;
      box.querySelector('[data-o-title]').textContent = o.textContent;
      box.querySelector('[data-o-author]').textContent = o.getAttribute('data-author');
      var price = o.getAttribute('data-price');
      box.querySelector('[data-o-price]').textContent = price ? 'السعر: ' + price : 'يُحدَّد السعر عند تأكيد الطلب';
    };
    var want = new URLSearchParams(location.search).get('book');
    if (want) sel.value = want;
    sel.addEventListener('change', showBook);
    showBook();
    var file = pform.querySelector('#p-file');
    file.addEventListener('change', function () {
      var t = pform.querySelector('.up-text b');
      t.textContent = file.files.length ? file.files[0].name : 'اختر صورة أو ملف PDF';
    });
    pform.addEventListener('submit', function (e) {
      e.preventDefault();
      var bad = null;
      pform.querySelectorAll('[required]').forEach(function (f) {
        var ok = f.value.trim() !== '' && (f.type !== 'email' || /\S+@\S+\.\S+/.test(f.value));
        f.setAttribute('aria-invalid', ok ? 'false' : 'true');
        f.style.borderColor = ok ? '' : '#B4232F';
        if (!ok && !bad) bad = f;
      });
      if (bad) { bad.focus(); return; }
      pform.querySelector('.form-ok').hidden = false;
    });
  }
  document.querySelectorAll('.copy[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var done = function () { var m = b.closest('.bank-card').querySelector('.copied'); if (m) { m.hidden = false; setTimeout(function () { m.hidden = true; }, 2000); } };
      if (navigator.clipboard) navigator.clipboard.writeText(b.getAttribute('data-copy')).then(done, done); else done();
    });
  });

  /* ---------- Header search → information center ---------- */
  var base = /\/en\/[^\/]*$/.test(location.pathname) ? '../' : '';
  document.querySelectorAll('.util .search input').forEach(function (inp) {
    inp.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && inp.value.trim()) location.href = base + 'library.html?q=' + encodeURIComponent(inp.value.trim());
    });
  });

  /* ---------- Information center search ---------- */
  var libData = document.getElementById('lib-data');
  if (libData) {
    var rows = JSON.parse(libData.textContent);
    var norm = function (t) {
      return (t || '').replace(/[ً-ْـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ى/g, 'ي').replace(/ة/g, 'ه').toLowerCase();
    };
    rows.forEach(function (r) { r._all = norm([r.t, r.s, r.a, r.p].join(' ')); });
    var form = document.querySelector('.lib-form');
    var quick = form.querySelector('.lib-quick'), adv = form.querySelector('.lib-adv');
    var list = document.querySelector('[data-lib-results]');
    var line = document.querySelector('[data-lib-line]');
    var empty = document.querySelector('[data-lib-empty]');
    var tabs = document.querySelectorAll('.lib-tab');
    var esc = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    var icon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 5.5C4.5 4.3 8 4.3 12 6.5c4-2.2 7.5-2.2 10-1v13c-2.5-1.2-6-1.2-10 1-4-2.2-7.5-2.2-10-1z"></path><path d="M12 6.5v13"></path></svg>';
    var mark = function (text, words) {
      var out = esc(text);
      words.forEach(function (w) { if (w.length > 1 && out.indexOf(w) !== -1) out = out.split(w).join('<mark>' + w + '</mark>'); });
      return out;
    };
    function setTab(mode) {
      form.setAttribute('data-mode', mode);
      quick.hidden = mode !== 'quick'; adv.hidden = mode !== 'adv';
      tabs.forEach(function (t) { var on = t.getAttribute('data-tab') === mode; t.classList.toggle('on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
    }
    tabs.forEach(function (t) { t.addEventListener('click', function () { setTab(t.getAttribute('data-tab')); }); });
    function run(label, test, words) {
      var hits = rows.filter(test);
      line.innerHTML = 'كلمة البحث ( <b>' + esc(label) + '</b> ) — عدد النتائج ( <b>' + hits.length + '</b> )';
      list.innerHTML = hits.map(function (r) {
        var meta = [];
        if (r.s) meta.push('<span><b>الموضوع:</b> ' + mark(r.s, words) + '</span>');
        if (r.a) meta.push('<span><b>المؤلف:</b> ' + mark(r.a, words) + '</span>');
        meta.push('<span><b>الناشر:</b> ' + esc(r.p) + '</span>');
        if (r.y) meta.push('<span><b>السنة:</b> ' + esc(r.y) + '</span>');
        return '<li class="card lib-item"><span class="li-ic">' + icon + '</span><div><h3><a href="' + r.u + '">' + mark(r.t, words) + '</a></h3><div class="li-meta">' + meta.join('') + '</div></div><span class="li-kind">' + esc(r.k) + '</span></li>';
      }).join('');
      empty.classList.toggle('show', hits.length === 0);
    }
    var stem = function (w) {
      w = norm(w).replace(/^(وال|بال|فال|كال|ال|لل)/, '');
      if (w.length > 4) w = w.replace(/(يات|ات|ين|ون|يه)$/, '');
      if (w.length > 2) w = w.replace(/ه$/, '');
      return w;
    };
    function quickSearch(q) {
      var words = q.trim().split(/\s+/).filter(Boolean);
      var nw = words.map(stem).filter(function (w) { return w.length > 1; });
      run(q.trim(), function (r) { return nw.every(function (w) { return r._all.indexOf(w) !== -1; }); }, words);
    }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (form.getAttribute('data-mode') === 'quick') {
        var q = form.q.value.trim(); if (q) quickSearch(q); return;
      }
      var f = { s: form.subject.value.trim(), a: form.author.value.trim(), t: form.title.value.trim(), p: form.publisher.value.trim() };
      var used = Object.keys(f).filter(function (k) { return f[k]; });
      if (!used.length) return;
      var words = used.map(function (k) { return f[k]; });
      run(words.join('، '), function (r) { return used.every(function (k) { return norm(r[k]).indexOf(norm(f[k])) !== -1; }); }, words);
    });
    document.querySelectorAll('[data-topic]').forEach(function (b) {
      b.addEventListener('click', function () { setTab('quick'); form.q.value = b.getAttribute('data-topic'); quickSearch(form.q.value); });
    });
    var q0 = new URLSearchParams(location.search).get('q');
    if (q0) { form.q.value = q0; quickSearch(q0); }
  }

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
    function go(i) {
      if (i < 0 || i >= n) return;
      cur = i;
      img.classList.add('loading');
      img.onload = function () { img.classList.remove('loading'); };
      img.src = srcs[i];
      img.alt = 'الصفحة ' + (i + 1) + ' من قصة ' + title;
      count.textContent = 'الصفحة ' + (i + 1) + ' من ' + n;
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
      if (e.key === 'ArrowLeft') { go(cur + 1); e.preventDefault(); }   /* Arabic: left = forward */
      if (e.key === 'ArrowRight') { go(cur - 1); e.preventDefault(); }
    });
    var sx = null;
    reader.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    reader.addEventListener('touchend', function (e) {
      if (sx === null) return; var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 50) go(dx > 0 ? cur + 1 : cur - 1); sx = null;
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

/* ---------- Server-side list search (news): results update while typing ----------
   <form data-live-search> is a normal GET form (Enter works without JS). While typing, the page for the
   new query is fetched and its [data-live-part] blocks replace the current ones; the URL follows. */
document.querySelectorAll('form[data-live-search]').forEach(function (form) {
  var input = form.querySelector('input[name="q"]');
  var timer, ctrl;
  if (!input) return;
  input.addEventListener('input', function () {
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
    }, 350);
  });
});
